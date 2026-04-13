<?php
session_start();
include("dbconnect.php");

// Define logAdminAction function if not exists
if (!function_exists('logAdminAction')) {
    function logAdminAction($conn, $user_id, $action_type, $description) {
        // Check if audit_logs table exists
        $checkTable = $conn->query("SHOW TABLES LIKE 'audit_logs'");
        if ($checkTable->num_rows == 0) {
            $createTable = "CREATE TABLE audit_logs (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                action_type VARCHAR(50),
                description TEXT,
                ip_address VARCHAR(45),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            )";
            $conn->query($createTable);
        }
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $action_type, $description, $ip);
        $stmt->execute();
    }
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details with trial information
$userQuery = "SELECT u.*, r.role_name, t.tier_name, t.price,
              DATEDIFF(u.trial_end, CURDATE()) as trial_days_left,
              CASE 
                WHEN u.trial_end >= CURDATE() THEN 'active'
                ELSE 'expired'
              END as trial_status
              FROM users u
              JOIN roles r ON u.role_id = r.role_id
              JOIN subscription_tiers t ON u.tier_id = t.tier_id
              WHERE u.user_id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userResult = $stmt->get_result();

if ($userResult && mysqli_num_rows($userResult) == 1) {
    $user = mysqli_fetch_assoc($userResult);
} else {
    // fallback in case user not found
    $user = [
        'user_id' => $user_id,
        'username' => 'User Name',
        'email' => 'user@example.com',
        'profile_image' => 'images/default-avatar.png',
        'tier_name' => 'TRIAL',
        'trial_days_left' => 30,
        'trial_status' => 'active'
    ];
}

// Get Gravatar image based on email
function getGravatarUrl($email, $size = 80) {
    $hash = md5(strtolower(trim($email)));
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=mp";
}

// Check and create necessary tables
$tables = [
    'user_budgets' => "CREATE TABLE IF NOT EXISTS user_budgets (
        budget_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        monthly_income DECIMAL(12,2) DEFAULT 0,
        monthly_budget DECIMAL(12,2) DEFAULT 0,
        alert_threshold INT DEFAULT 80,
        budget_period DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, budget_period)
    )",
    'mpesa_tokens' => "CREATE TABLE IF NOT EXISTS mpesa_tokens (
        token_id INT AUTO_INCREMENT PRIMARY KEY,
        access_token TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (expires_at)
    )",
    'mpesa_transactions' => "CREATE TABLE IF NOT EXISTS mpesa_transactions (
        mpesa_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        transaction_id VARCHAR(50) UNIQUE NOT NULL,
        transaction_type VARCHAR(50),
        transaction_time DATETIME,
        amount DECIMAL(12,2),
        business_shortcode VARCHAR(20),
        bill_ref_number VARCHAR(50),
        invoice_number VARCHAR(50),
        phone_number VARCHAR(15),
        first_name VARCHAR(50),
        middle_name VARCHAR(50),
        last_name VARCHAR(50),
        account_balance DECIMAL(12,2),
        raw_response JSON,
        synced_to_expenses TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, transaction_time),
        INDEX (transaction_id),
        INDEX (synced_to_expenses)
    )",
    'user_mpesa_settings' => "CREATE TABLE IF NOT EXISTS user_mpesa_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        phone_number VARCHAR(15),
        auto_sync TINYINT DEFAULT 1,
        sync_frequency ENUM('hourly', 'daily', 'manual') DEFAULT 'daily',
        last_sync DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id)
    )",
    'admin_messages' => "CREATE TABLE IF NOT EXISTS admin_messages (
        message_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
        admin_reply TEXT,
        replied_at DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, status),
        INDEX (created_at)
    )"
];

foreach ($tables as $tableName => $createSQL) {
    $checkTable = $conn->query("SHOW TABLES LIKE '$tableName'");
    if ($checkTable->num_rows == 0) {
        $conn->query($createSQL);
    }
}

// Get user's monthly income and budget settings
$budgetQuery = "SELECT monthly_income, monthly_budget, alert_threshold 
                FROM user_budgets 
                WHERE user_id = ? AND budget_period >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($budgetQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$budgetResult = $stmt->get_result();
$budget = $budgetResult->fetch_assoc();

$monthly_income = $budget['monthly_income'] ?? 0;
$monthly_budget = $budget['monthly_budget'] ?? 0;
$alert_threshold = $budget['alert_threshold'] ?? 80;

// Get user's M-PESA settings
$mpesaSettingsQuery = "SELECT * FROM user_mpesa_settings WHERE user_id = ?";
$stmt = $conn->prepare($mpesaSettingsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mpesaSettingsResult = $stmt->get_result();
$mpesaSettings = $mpesaSettingsResult->fetch_assoc();

$mpesa_phone = $mpesaSettings['phone_number'] ?? '';
$mpesa_auto_sync = $mpesaSettings['auto_sync'] ?? 1;
$mpesa_frequency = $mpesaSettings['sync_frequency'] ?? 'daily';

// Fetch expenses with category details
$expensesQuery = "
SELECT e.expense_id,
       e.amount,
       e.description,
       e.expense_date,
       e.receipt,
       e.source,
       c.name AS category,
       c.category_id
FROM expenses e
JOIN categories c ON e.category_id = c.category_id
WHERE e.user_id = ?
ORDER BY e.expense_date DESC
LIMIT 50";
$stmt = $conn->prepare($expensesQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$expensesResult = $stmt->get_result();

// Fetch transactions (MPESA & BANK)
$transactionsQuery = "
SELECT * FROM transactions 
WHERE user_id = ? 
ORDER BY transaction_date DESC 
LIMIT 50";
$stmt = $conn->prepare($transactionsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactionsResult = $stmt->get_result();

// Calculate comprehensive statistics
$statsQuery = "SELECT 
    COALESCE(SUM(amount), 0) AS total_expenses,
    COALESCE(SUM(CASE WHEN DATE(expense_date) = CURDATE() THEN amount ELSE 0 END), 0) AS daily_expenses,
    COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) 
        AND YEAR(expense_date) = YEAR(CURDATE()) 
        THEN amount ELSE 0 END), 0) AS monthly_expenses,
    COALESCE(SUM(CASE WHEN YEAR(expense_date) = YEAR(CURDATE()) 
        THEN amount ELSE 0 END), 0) AS yearly_expenses,
    COALESCE(MAX(amount), 0) AS highest_expense,
    COALESCE(AVG(amount), 0) AS average_expense,
    COUNT(*) AS total_transactions,
    COALESCE(SUM(CASE WHEN c.name IN ('Food & Dining', 'Groceries', 'Utilities', 'Housing', 'Healthcare', 'Insurance')
        THEN e.amount ELSE 0 END), 0) AS essential_spending,
    COALESCE(SUM(CASE WHEN c.name IN ('Entertainment', 'Travel', 'Shopping', 'Personal Care')
        THEN e.amount ELSE 0 END), 0) AS discretionary_spending
FROM expenses e
LEFT JOIN categories c ON e.category_id = c.category_id
WHERE e.user_id = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$statsResult = $stmt->get_result();
$stats = $statsResult->fetch_assoc();

// Calculate budget health
$budget_used_percent = $monthly_budget > 0 ? ($stats['monthly_expenses'] / $monthly_budget) * 100 : 0;
$savings_rate = $monthly_income > 0 ? (($monthly_income - $stats['monthly_expenses']) / $monthly_income) * 100 : 0;

// Get category breakdown for pie chart
$categoryQuery = "
SELECT c.name AS category, 
       COALESCE(SUM(e.amount), 0) AS total
FROM categories c
LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ?
GROUP BY c.category_id
HAVING total > 0
ORDER BY total DESC";
$stmt = $conn->prepare($categoryQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categoryResult = $stmt->get_result();

$pieLabels = [];
$pieData = [];
while($row = $categoryResult->fetch_assoc()) {
    $pieLabels[] = $row['category'];
    $pieData[] = $row['total'];
}

// Get daily trend for last 30 days
$trendQuery = "
SELECT DATE(expense_date) as date,
       COALESCE(SUM(amount), 0) as daily_total,
       COUNT(*) as transaction_count
FROM expenses
WHERE user_id = ? 
  AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(expense_date)
ORDER BY date ASC";
$stmt = $conn->prepare($trendQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$trendResult = $stmt->get_result();

$trend_labels = [];
$trend_data = [];
$trend_counts = [];

while($row = $trendResult->fetch_assoc()) {
    $trend_labels[] = date('M d', strtotime($row['date']));
    $trend_data[] = $row['daily_total'];
    $trend_counts[] = $row['transaction_count'];
}

// Get spending insights by day of week
$insightsQuery = "
SELECT 
    DAYOFWEEK(expense_date) as day_num,
    AVG(amount) as avg_spend,
    COUNT(*) as frequency
FROM expenses
WHERE user_id = ?
GROUP BY DAYOFWEEK(expense_date)
ORDER BY day_num";
$stmt = $conn->prepare($insightsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$insightsResult = $stmt->get_result();

$day_names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$day_spending = array_fill(0, 7, 0);

while($row = $insightsResult->fetch_assoc()) {
    $day_index = $row['day_num'] - 1;
    if($day_index >= 0 && $day_index < 7) {
        $day_spending[$day_index] = $row['avg_spend'];
    }
}

// Check for budget alerts
$alerts = [];
if ($monthly_budget > 0 && $budget_used_percent >= $alert_threshold) {
    $alerts[] = [
        'type' => 'warning',
        'message' => "You've used " . round($budget_used_percent) . "% of your monthly budget!"
    ];
}
if ($stats['daily_expenses'] > $stats['average_expense'] * 1.5 && $stats['average_expense'] > 0) {
    $alerts[] = [
        'type' => 'info',
        'message' => "Today's spending is higher than your average. Consider reviewing."
    ];
}

// Get notifications
$notificationQuery = "
SELECT * FROM notifications 
WHERE user_id = ?
ORDER BY created_at DESC
LIMIT 10";
$stmt = $conn->prepare($notificationQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notificationResult = $stmt->get_result();

$unreadQuery = "
SELECT COUNT(*) AS unread_count 
FROM notifications 
WHERE user_id = ? AND read_status = 0";
$stmt = $conn->prepare($unreadQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unreadResult = $stmt->get_result();
$unread = $unreadResult->fetch_assoc()['unread_count'] ?? 0;

// Get categories for dropdown
$categoriesQuery = "SELECT category_id, name FROM categories ORDER BY name";
$categoriesResult = $conn->query($categoriesQuery);

// Ensure upload directory exists
$upload_dir = "uploads/receipts/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to get report data based on period
function getReportData($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        COUNT(*) as transaction_count,
        COALESCE(SUM(amount), 0) as total_amount,
        COALESCE(AVG(amount), 0) as average_amount,
        COALESCE(MAX(amount), 0) as max_amount,
        COALESCE(MIN(amount), 0) as min_amount,
        COALESCE(SUM(CASE WHEN source = 'MPESA' THEN amount ELSE 0 END), 0) as mpesa_total,
        COALESCE(SUM(CASE WHEN source = 'BANK' THEN amount ELSE 0 END), 0) as bank_total,
        COALESCE(SUM(CASE WHEN source = 'MANUAL' THEN amount ELSE 0 END), 0) as manual_total
    FROM expenses 
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Function to get category breakdown for reports
function getReportCategories($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        c.name as category,
        COALESCE(SUM(e.amount), 0) as total,
        COUNT(*) as count
    FROM categories c
    LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ? AND e.expense_date BETWEEN ? AND ?
    GROUP BY c.category_id
    HAVING total > 0
    ORDER BY total DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result();
}

// Function to get daily breakdown for reports
function getReportDaily($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        DATE(expense_date) as date,
        COALESCE(SUM(amount), 0) as daily_total,
        COUNT(*) as transaction_count
    FROM expenses
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?
    GROUP BY DATE(expense_date)
    ORDER BY date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result();
}

// Helper function to get category name
function getCategoryName($conn, $category_id) {
    $stmt = $conn->prepare("SELECT name FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['name'] ?? 'Unknown';
}

// Helper function for time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $time);
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    switch($_POST['action']) {
        case 'add_expense':
            $category_id = intval($_POST['category_id']);
            $amount = floatval($_POST['amount']);
            $description = $conn->real_escape_string($_POST['description']);
            $expense_date = $_POST['expense_date'];
            
            $receipt_path = null;
            if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
                $target_dir = "uploads/receipts/";
                $file_extension = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
                $filename = time() . '_' . uniqid() . '.' . $file_extension;
                $receipt_path = $target_dir . $filename;
                
                if (move_uploaded_file($_FILES['receipt']['tmp_name'], $receipt_path)) {
                    $receipt_path = str_replace('\\', '/', $receipt_path);
                } else {
                    $receipt_path = null;
                }
            }
            
            $stmt = $conn->prepare("INSERT INTO expenses (user_id, category_id, amount, description, expense_date, receipt, source) VALUES (?, ?, ?, ?, ?, ?, 'MANUAL')");
            $stmt->bind_param("iidsss", $user_id, $category_id, $amount, $description, $expense_date, $receipt_path);
            
            if ($stmt->execute()) {
                if ($amount > $stats['average_expense'] * 2 && $stats['average_expense'] > 0) {
                    $notify_msg = "Large expense of KES " . number_format($amount, 2) . " recorded.";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $notify_msg);
                    $notify->execute();
                }
                
                $new_monthly = $stats['monthly_expenses'] + $amount;
                if ($monthly_budget > 0 && ($new_monthly / $monthly_budget * 100) >= $alert_threshold) {
                    $alert_msg = "You're approaching your monthly budget limit!";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $alert_msg);
                    $notify->execute();
                }
                
                logAdminAction($conn, $user_id, "ADD_EXPENSE", "Added expense: KES " . number_format($amount, 2) . " for " . $description);
                
                // Get updated totals
                $newStatsQuery = "SELECT COALESCE(SUM(amount), 0) as total_expenses, COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_expenses FROM expenses WHERE user_id = ?";
                $stmt2 = $conn->prepare($newStatsQuery);
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $newStats = $stmt2->get_result()->fetch_assoc();
                
                $response['success'] = true;
                $response['message'] = 'Expense added successfully';
                $response['new_total'] = $newStats['total_expenses'];
                $response['new_monthly'] = $newStats['monthly_expenses'];
                $response['expense'] = [
                    'id' => $stmt->insert_id,
                    'date' => date('M d, Y', strtotime($expense_date)),
                    'category' => getCategoryName($conn, $category_id),
                    'description' => $description,
                    'amount' => number_format($amount, 2),
                    'source' => 'MANUAL'
                ];
            }
            break;
            
        case 'delete_expense':
            $expense_id = intval($_POST['expense_id']);
            
            $getExpense = $conn->prepare("SELECT amount, description, receipt FROM expenses WHERE expense_id = ? AND user_id = ?");
            $getExpense->bind_param("ii", $expense_id, $user_id);
            $getExpense->execute();
            $expenseData = $getExpense->get_result()->fetch_assoc();
            
            if ($expenseData['receipt'] && file_exists($expenseData['receipt'])) {
                unlink($expenseData['receipt']);
            }
            
            $stmt = $conn->prepare("DELETE FROM expenses WHERE expense_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $expense_id, $user_id);
            if ($stmt->execute()) {
                logAdminAction($conn, $user_id, "DELETE_EXPENSE", "Deleted expense: KES " . number_format($expenseData['amount'], 2) . " for " . $expenseData['description']);
                
                // Get updated totals
                $newStatsQuery = "SELECT COALESCE(SUM(amount), 0) as total_expenses, COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_expenses FROM expenses WHERE user_id = ?";
                $stmt2 = $conn->prepare($newStatsQuery);
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $newStats = $stmt2->get_result()->fetch_assoc();
                
                $response['success'] = true;
                $response['message'] = 'Expense deleted successfully';
                $response['new_total'] = $newStats['total_expenses'];
                $response['new_monthly'] = $newStats['monthly_expenses'];
            }
            break;
            
        case 'delete_account':
            $password = $_POST['password'];
            
            $passQuery = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
            $passQuery->bind_param("i", $user_id);
            $passQuery->execute();
            $passResult = $passQuery->get_result();
            $userData = $passResult->fetch_assoc();
            
            if (password_verify($password, $userData['password_hash'])) {
                logAdminAction($conn, $user_id, "DELETE_ACCOUNT", "User deleted their own account");
                
                $deleteStmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
                $deleteStmt->bind_param("i", $user_id);
                
                if ($deleteStmt->execute()) {
                    session_destroy();
                    $response['success'] = true;
                    $response['message'] = 'Account deleted successfully';
                    $response['redirect'] = 'login.php';
                } else {
                    $response['message'] = 'Error deleting account';
                }
            } else {
                $response['message'] = 'Incorrect password';
            }
            break;
            
        case 'sync_transactions':
            $source = $_POST['source'];
            
            if ($source == 'MPESA') {
                // Include the mpesa_sync handler
                if (!file_exists('mpesa_sync.php')) {
                    $response['message'] = 'M-PESA sync handler not found';
                    break;
                }
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/mpesa_sync.php');
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'action' => 'sync_mpesa',
                    'phone_number' => $_POST['phone_number'] ?? $mpesa_phone
                ]));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                
                $result = curl_exec($ch);
                $curl_error = curl_error($ch);
                curl_close($ch);
                
                if ($curl_error) {
                    $response['message'] = 'CURL Error: ' . $curl_error;
                    break;
                }
                
                $response = json_decode($result, true);
                if (!$response) {
                    $response = ['success' => false, 'message' => 'Error syncing M-PESA: Invalid response'];
                }
            } else {
                // Bank sync code
                $sample_transactions = [
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)],
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)],
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)]
                ];
                
                $success_count = 0;
                foreach ($sample_transactions as $trans) {
                    $reference = $trans['ref'];
                    $amount = $trans['amount'];
                    $transaction_date = date('Y-m-d H:i:s', strtotime('-' . rand(1, 10) . ' minutes'));
                    
                    $stmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->bind_param("isiss", $user_id, $reference, $amount, $transaction_date, $source);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    }
                }
                
                if ($success_count > 0) {
                    $notify_msg = "$success_count new $source transactions synced.";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $notify_msg);
                    $notify->execute();
                    
                    $response['success'] = true;
                    $response['message'] = "$success_count $source transactions synced successfully";
                    $response['reload'] = true;
                } else {
                    $response['message'] = 'No new transactions found';
                }
            }
            break;
            
        case 'export_pdf':
            if (!file_exists('tcpdf/tcpdf.php')) {
                $response['message'] = 'PDF library not found';
                echo json_encode($response);
                exit();
            }
            
            require_once('tcpdf/tcpdf.php');
            
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            $pdf->SetCreator('ExpenseTrack Pro');
            $pdf->SetAuthor($user['username']);
            $pdf->SetTitle('Expense Report - ' . date('Y-m-d'));
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->AddPage();
            
            $pdf->SetFont('helvetica', 'B', 20);
            $pdf->Cell(0, 20, 'Expense Report', 0, 1, 'C');
            $pdf->Ln(5);
            
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 10, 'User: ' . $user['username'], 0, 1);
            $pdf->Cell(0, 10, 'Email: ' . $user['email'], 0, 1);
            $pdf->Cell(0, 10, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1);
            $pdf->Ln(10);
            
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, 'Summary', 0, 1);
            $pdf->SetFont('helvetica', '', 11);
            $pdf->Cell(0, 8, 'Total Expenses: KES ' . number_format($stats['total_expenses'], 2), 0, 1);
            $pdf->Cell(0, 8, 'Monthly Expenses: KES ' . number_format($stats['monthly_expenses'], 2), 0, 1);
            $pdf->Cell(0, 8, 'Average Expense: KES ' . number_format($stats['average_expense'], 2), 0, 1);
            $pdf->Cell(0, 8, 'Total Transactions: ' . $stats['total_transactions'], 0, 1);
            $pdf->Ln(10);
            
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, 'Expense Details', 0, 1);
            
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(40, 8, 'Date', 1, 0, 'C', true);
            $pdf->Cell(50, 8, 'Category', 1, 0, 'C', true);
            $pdf->Cell(60, 8, 'Description', 1, 0, 'C', true);
            $pdf->Cell(40, 8, 'Amount', 1, 1, 'C', true);
            
            $pdf->SetFont('helvetica', '', 9);
            mysqli_data_seek($expensesResult, 0);
            while($exp = mysqli_fetch_assoc($expensesResult)) {
                $pdf->Cell(40, 7, date('Y-m-d', strtotime($exp['expense_date'])), 1);
                $pdf->Cell(50, 7, $exp['category'], 1);
                $pdf->Cell(60, 7, substr($exp['description'], 0, 30), 1);
                $pdf->Cell(40, 7, 'KES ' . number_format($exp['amount'], 2), 1, 1, 'R');
            }
            
            $pdfContent = $pdf->Output('expense_report.pdf', 'S');
            
            $response['success'] = true;
            $response['pdf'] = base64_encode($pdfContent);
            break;
            
        case 'export_csv':
            $filename = 'expenses_' . date('Y-m-d') . '.csv';
            
            $output = fopen('php://temp', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, ['Date', 'Category', 'Description', 'Amount (KES)', 'Source']);
            
            mysqli_data_seek($expensesResult, 0);
            while($exp = mysqli_fetch_assoc($expensesResult)) {
                fputcsv($output, [
                    $exp['expense_date'],
                    $exp['category'],
                    $exp['description'],
                    $exp['amount'],
                    $exp['source']
                ]);
            }
            
            rewind($output);
            $csv = stream_get_contents($output);
            fclose($output);
            
            $response['success'] = true;
            $response['csv'] = base64_encode($csv);
            $response['filename'] = $filename;
            break;
            
        case 'mark_notification_read':
            $notif_id = intval($_POST['notification_id']);
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE notification_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $notif_id, $user_id);
            $stmt->execute();
            $response['success'] = true;
            break;
            
        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $response['success'] = true;
            $response['message'] = 'All notifications marked as read';
            $response['reload'] = true;
            break;
            
        case 'update_budget':
            $monthly_income = floatval($_POST['monthly_income']);
            $monthly_budget = floatval($_POST['monthly_budget']);
            $alert_threshold = intval($_POST['alert_threshold']);
            $budget_period = date('Y-m-01');
            
            $checkBudget = $conn->prepare("SELECT budget_id FROM user_budgets WHERE user_id = ? AND budget_period = ?");
            $checkBudget->bind_param("is", $user_id, $budget_period);
            $checkBudget->execute();
            $existing = $checkBudget->get_result();
            
            if ($existing->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE user_budgets SET monthly_income = ?, monthly_budget = ?, alert_threshold = ? WHERE user_id = ? AND budget_period = ?");
                $stmt->bind_param("ddiis", $monthly_income, $monthly_budget, $alert_threshold, $user_id, $budget_period);
            } else {
                $stmt = $conn->prepare("INSERT INTO user_budgets (user_id, monthly_income, monthly_budget, alert_threshold, budget_period) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iddis", $user_id, $monthly_income, $monthly_budget, $alert_threshold, $budget_period);
            }
            
            if ($stmt->execute()) {
                logAdminAction($conn, $user_id, "UPDATE_BUDGET", "Updated budget: Income KES $monthly_income, Budget KES $monthly_budget");
                
                $response['success'] = true;
                $response['message'] = 'Budget updated successfully';
                $response['new_income'] = $monthly_income;
                $response['new_budget'] = $monthly_budget;
            }
            break;
            
        case 'update_mpesa_settings':
            $phone = $_POST['phone_number'] ?? '';
            $auto_sync = isset($_POST['auto_sync']) ? intval($_POST['auto_sync']) : 1;
            $frequency = $_POST['sync_frequency'] ?? 'daily';
            
            // Check if settings exist
            $checkSettings = $conn->prepare("SELECT setting_id FROM user_mpesa_settings WHERE user_id = ?");
            $checkSettings->bind_param("i", $user_id);
            $checkSettings->execute();
            $exists = $checkSettings->get_result()->fetch_assoc();
            
            if ($exists) {
                $updateQuery = "UPDATE user_mpesa_settings SET phone_number = ?, auto_sync = ?, sync_frequency = ? WHERE user_id = ?";
                $stmt = $conn->prepare($updateQuery);
                $stmt->bind_param("sisi", $phone, $auto_sync, $frequency, $user_id);
            } else {
                $insertQuery = "INSERT INTO user_mpesa_settings (user_id, phone_number, auto_sync, sync_frequency) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                $stmt->bind_param("isis", $user_id, $phone, $auto_sync, $frequency);
            }
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'M-PESA settings updated';
                $response['phone'] = $phone;
            } else {
                $response['message'] = 'Error updating settings';
            }
            break;
            
        case 'send_admin_message':
            $subject = $conn->real_escape_string($_POST['subject']);
            $message = $conn->real_escape_string($_POST['message']);
            
            $stmt = $conn->prepare("INSERT INTO admin_messages (user_id, subject, message) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $subject, $message);
            
            if ($stmt->execute()) {
                // Create notification for admin (you can create an admin_notifications table)
                $response['success'] = true;
                $response['message'] = 'Message sent to admin successfully';
            } else {
                $response['message'] = 'Error sending message';
            }
            break;

        case 'generate_report':
            $period = $_POST['period'];
            $format = $_POST['format'];
            
            // Set date range based on period
            $end_date = date('Y-m-d');
            switch($period) {
                case 'weekly':
                    $start_date = date('Y-m-d', strtotime('-7 days'));
                    $period_name = 'Weekly Report';
                    break;
                case 'monthly':
                    $start_date = date('Y-m-01');
                    $period_name = 'Monthly Report';
                    break;
                case 'yearly':
                    $start_date = date('Y-01-01');
                    $period_name = 'Yearly Report';
                    break;
                case 'custom':
                    $start_date = $_POST['start_date'];
                    $end_date = $_POST['end_date'];
                    $period_name = 'Custom Report';
                    break;
                default:
                    $start_date = date('Y-m-01');
                    $period_name = 'Monthly Report';
            }
            
            // Get report data
            $report_summary = getReportData($conn, $user_id, $start_date, $end_date);
            $categories = getReportCategories($conn, $user_id, $start_date, $end_date);
            $daily_data = getReportDaily($conn, $user_id, $start_date, $end_date);
            
            if ($format == 'pdf') {
                // Generate PDF report
                if (!file_exists('tcpdf/tcpdf.php')) {
                    $response['message'] = 'PDF library not found';
                    break;
                }
                
                require_once('tcpdf/tcpdf.php');
                
                $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
                $pdf->SetCreator('ExpenseTrack Pro');
                $pdf->SetAuthor($user['username']);
                $pdf->SetTitle("$period_name - " . date('Y-m-d'));
                $pdf->setPrintHeader(false);
                $pdf->setPrintFooter(false);
                $pdf->AddPage();
                
                // Title
                $pdf->SetFont('helvetica', 'B', 20);
                $pdf->Cell(0, 20, $period_name, 0, 1, 'C');
                $pdf->Ln(5);
                
                // Date Range
                $pdf->SetFont('helvetica', '', 11);
                $pdf->Cell(0, 10, "Period: " . date('M d, Y', strtotime($start_date)) . " - " . date('M d, Y', strtotime($end_date)), 0, 1, 'C');
                $pdf->Ln(10);
                
                // Summary
                $pdf->SetFont('helvetica', 'B', 14);
                $pdf->Cell(0, 10, 'Summary', 0, 1);
                $pdf->SetFont('helvetica', '', 11);
                $pdf->Cell(0, 8, 'Total Transactions: ' . $report_summary['transaction_count'], 0, 1);
                $pdf->Cell(0, 8, 'Total Amount: KES ' . number_format($report_summary['total_amount'], 2), 0, 1);
                $pdf->Cell(0, 8, 'Average Amount: KES ' . number_format($report_summary['average_amount'], 2), 0, 1);
                $pdf->Cell(0, 8, 'Highest Expense: KES ' . number_format($report_summary['max_amount'], 2), 0, 1);
                $pdf->Cell(0, 8, 'Lowest Expense: KES ' . number_format($report_summary['min_amount'], 2), 0, 1);
                $pdf->Ln(5);
                
                // Source Breakdown
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, 'Payment Methods', 0, 1);
                $pdf->SetFont('helvetica', '', 11);
                $pdf->Cell(0, 8, 'MPESA: KES ' . number_format($report_summary['mpesa_total'], 2), 0, 1);
                $pdf->Cell(0, 8, 'Bank: KES ' . number_format($report_summary['bank_total'], 2), 0, 1);
                $pdf->Cell(0, 8, 'Manual: KES ' . number_format($report_summary['manual_total'], 2), 0, 1);
                $pdf->Ln(10);
                
                // Category Breakdown
                $pdf->SetFont('helvetica', 'B', 14);
                $pdf->Cell(0, 10, 'Category Breakdown', 0, 1);
                
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->SetFillColor(240, 240, 240);
                $pdf->Cell(80, 8, 'Category', 1, 0, 'L', true);
                $pdf->Cell(50, 8, 'Amount', 1, 0, 'R', true);
                $pdf->Cell(50, 8, 'Transactions', 1, 1, 'R', true);
                
                $pdf->SetFont('helvetica', '', 9);
                while($cat = $categories->fetch_assoc()) {
                    $pdf->Cell(80, 7, $cat['category'], 1);
                    $pdf->Cell(50, 7, 'KES ' . number_format($cat['total'], 2), 1, 0, 'R');
                    $pdf->Cell(50, 7, $cat['count'], 1, 1, 'R');
                }
                
                $pdfContent = $pdf->Output('expense_report.pdf', 'S');
                $response['success'] = true;
                $response['pdf'] = base64_encode($pdfContent);
                $response['filename'] = strtolower(str_replace(' ', '_', $period_name)) . '_' . date('Y-m-d') . '.pdf';
                
            } elseif ($format == 'csv') {
                // Generate CSV
                $filename = strtolower(str_replace(' ', '_', $period_name)) . '_' . date('Y-m-d') . '.csv';
                
                $output = fopen('php://temp', 'w');
                fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Summary Section
                fputcsv($output, ['EXPENSE REPORT', $period_name]);
                fputcsv($output, ['Period', date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date))]);
                fputcsv($output, []);
                fputcsv($output, ['SUMMARY']);
                fputcsv($output, ['Total Transactions', $report_summary['transaction_count']]);
                fputcsv($output, ['Total Amount', 'KES ' . number_format($report_summary['total_amount'], 2)]);
                fputcsv($output, ['Average Amount', 'KES ' . number_format($report_summary['average_amount'], 2)]);
                fputcsv($output, ['Highest Expense', 'KES ' . number_format($report_summary['max_amount'], 2)]);
                fputcsv($output, ['Lowest Expense', 'KES ' . number_format($report_summary['min_amount'], 2)]);
                fputcsv($output, []);
                
                // Payment Methods
                fputcsv($output, ['PAYMENT METHODS']);
                fputcsv($output, ['MPESA Total', 'KES ' . number_format($report_summary['mpesa_total'], 2)]);
                fputcsv($output, ['Bank Total', 'KES ' . number_format($report_summary['bank_total'], 2)]);
                fputcsv($output, ['Manual Total', 'KES ' . number_format($report_summary['manual_total'], 2)]);
                fputcsv($output, []);
                
                // Category Breakdown
                fputcsv($output, ['CATEGORY BREAKDOWN']);
                fputcsv($output, ['Category', 'Amount', 'Transactions']);
                
                mysqli_data_seek($categories, 0);
                while($cat = $categories->fetch_assoc()) {
                    fputcsv($output, [
                        $cat['category'],
                        'KES ' . number_format($cat['total'], 2),
                        $cat['count']
                    ]);
                }
                fputcsv($output, []);
                
                // Daily Breakdown
                fputcsv($output, ['DAILY BREAKDOWN']);
                fputcsv($output, ['Date', 'Amount', 'Transactions']);
                
                mysqli_data_seek($daily_data, 0);
                while($day = $daily_data->fetch_assoc()) {
                    fputcsv($output, [
                        date('Y-m-d', strtotime($day['date'])),
                        'KES ' . number_format($day['daily_total'], 2),
                        $day['transaction_count']
                    ]);
                }
                
                rewind($output);
                $csv = stream_get_contents($output);
                fclose($output);
                
                $response['success'] = true;
                $response['csv'] = base64_encode($csv);
                $response['filename'] = $filename;
            }
            break;
    }
    
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Expense Tracker - SME Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Toastr Notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --info: #4cc9f0;
            --dark: #1e293b;
            --light: #f8fafc;
            --gray: #64748b;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: var(--dark);
            overflow-x: hidden;
        }

        /* Header */
        header {
            background: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo h1 {
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            cursor: pointer;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        /* Trial Banner */
        .trial-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.5s ease;
        }

        .trial-banner.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .trial-days {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .days-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .upgrade-btn {
            background: white;
            color: var(--primary);
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .upgrade-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Notification Bell */
        .notification-container {
            position: relative;
        }

        .notification-bell {
            background: none;
            border: none;
            font-size: 1.3rem;
            cursor: pointer;
            position: relative;
            color: var(--gray);
        }

        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 50%;
            min-width: 18px;
            text-align: center;
        }

        .notification-panel {
            position: absolute;
            right: 0;
            top: 40px;
            width: 320px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: none;
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-panel.show {
            display: block;
            animation: slideIn 0.3s ease;
        }

        .notification-header {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .notification-item:hover {
            background: #f8fafc;
        }

        .notification-item.unread {
            background: #e8f0fe;
            border-left: 3px solid var(--primary);
        }

        .notification-time {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 0.25rem;
        }

        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: none;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: background 0.3s ease;
        }

        .profile-btn:hover {
            background: #f1f5f9;
        }

        .avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
        }

        .dropdown-content {
            position: absolute;
            right: 0;
            top: 50px;
            width: 280px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: none;
            z-index: 1000;
        }

        .dropdown-content.show {
            display: block;
            animation: slideIn 0.3s ease;
        }

        .profile-info {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .avatar-large {
            width: 50px;
            height: 50px;
            border-radius: 50%;
        }

        .profile-info div {
            display: flex;
            flex-direction: column;
        }

        .profile-info strong {
            font-size: 1rem;
        }

        .profile-info span {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .dropdown-content a {
            display: block;
            padding: 0.75rem 1.5rem;
            color: var(--dark);
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .dropdown-content a:hover {
            background: #f8fafc;
        }

        .dropdown-content .delete-account {
            color: var(--danger);
            border-top: 1px solid #e2e8f0;
        }

        .dropdown-content .delete-account:hover {
            background: #fee2e2;
        }

        /* Container */
        .container {
            display: flex;
            min-height: calc(100vh - 120px);
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            padding: 2rem 1rem;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 1rem;
            color: var(--gray);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .sidebar a:hover {
            background: #e8f0fe;
            color: var(--primary);
            transform: translateX(5px);
        }

        .sidebar a.active {
            background: var(--primary);
            color: white;
        }

        .sidebar a i {
            width: 20px;
        }

        .sidebar .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            margin-bottom: 2rem;
            background: #f8fafc;
            border-radius: 12px;
        }

        .sidebar .user-profile img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
        }

        /* Main Content */
        .main {
            flex: 1;
            padding: 2rem;
            overflow-x: hidden;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: var(--gray);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-header h3 {
            font-size: 0.9rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            background: rgba(67, 97, 238, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }

        .trend-up { color: var(--success); }
        .trend-down { color: var(--danger); }

        /* Income Card */
        .income-card {
            background: linear-gradient(135deg, var(--success), #0a9e7a);
            color: white;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .income-info h3 {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        .income-info .amount {
            font-size: 2.5rem;
            font-weight: 700;
        }

        .income-btn {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .income-btn:hover {
            background: white;
            color: var(--success);
        }

        /* Budget Health Card */
        .budget-health {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
        }

        .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: #e2e8f0;
            border-radius: 5px;
            overflow: hidden;
            margin: 1rem 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 5px;
            transition: width 0.3s ease;
        }

        .budget-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .budget-stat {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
        }

        .budget-stat .label {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 0.25rem;
        }

        .budget-stat .value {
            font-size: 1.25rem;
            font-weight: 600;
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Alerts */
        .alerts-container {
            margin-bottom: 1.5rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        .alert.warning {
            background: #fff3cd;
            color: #856404;
        }

        .alert.info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .alert i {
            font-size: 1.2rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        .btn-info:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-export {
            background: #9c88ff;
            color: white;
        }

        .btn-export:hover {
            background: #8c78ff;
            transform: translateY(-2px);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: popIn 0.3s ease;
        }

        .modal-content h2 {
            margin-bottom: 1.5rem;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .modal-actions button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-actions button[type="submit"] {
            background: var(--primary);
            color: white;
        }

        .modal-actions button[type="button"] {
            background: #e2e8f0;
            color: var(--dark);
        }

        .modal-actions button[type="button"].btn-danger {
            background: var(--danger);
            color: white;
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .table-header {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: #f8fafc;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }

        .search-box input {
            border: none;
            background: none;
            outline: none;
            padding: 0.25rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--gray);
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        tr:hover {
            background: #f8fafc;
        }

        .expense-actions {
            display: flex;
            gap: 0.5rem;
        }

        .expense-actions button {
            padding: 0.25rem 0.75rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }

        .expense-actions .delete {
            background: #ef476f;
            color: white;
        }

        .expense-actions .delete:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }

        .sync-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .sync-badge.success {
            background: #d1fae5;
            color: #065f46;
        }

        .sync-badge.pending {
            background: #fee2e2;
            color: #991b1b;
        }

        .sync-badge.info {
            background: #cff4fc;
            color: #055160;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Insights Section */
        .insights-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .insight-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        .insight-card h3 {
            margin-bottom: 1rem;
            font-size: 1rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .insight-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .insight-tip {
            color: var(--gray);
            font-size: 0.9rem;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        /* Category List */
        .category-list {
            list-style: none;
        }

        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .category-item:last-child {
            border-bottom: none;
        }

        .category-name {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .color-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .category-percent {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .category-amount {
            font-weight: 600;
        }

        /* Animations */
        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes popIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                position: fixed;
                bottom: 0;
                left: 0;
                padding: 1rem;
                z-index: 100;
            }
            
            .main {
                padding: 1rem;
                margin-bottom: 80px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .budget-stats {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
            
            .income-card {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
        }

        /* Report Generator Styles */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .report-card h4 {
            color: var(--primary);
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .quick-report-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }

        .quick-report-buttons .btn {
            width: 100%;
            padding: 0.6rem;
            font-size: 0.9rem;
        }

        .date-range-picker {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .date-range-picker input {
            padding: 0.6rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .stats-mini-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1.5rem;
            border-radius: 16px;
        }

        .stats-mini-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .stats-mini-item:last-child {
            border-bottom: none;
        }

        /* Message Form Styles */
        .message-form {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 12px;
        }

        .message-form textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        .message-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        /* Upgrade Banner */
        .upgrade-banner {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            margin-top: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .upgrade-banner h3 {
            color: white;
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }

        .upgrade-banner p {
            opacity: 0.9;
            margin: 0;
        }

        .upgrade-link {
            background: white;
            color: var(--danger);
            padding: 0.75rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .upgrade-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Chart Grid Enhancement */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }

        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-report-buttons {
                grid-template-columns: 1fr;
            }
            
            .upgrade-banner {
                flex-direction: column;
                text-align: center;
            }
        }

        /* Tooltip styles */
        .tooltip {
            position: fixed;
            background: var(--dark);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-size: 0.85rem;
            z-index: 9999;
            pointer-events: none;
            animation: fadeIn 0.2s ease;
        }

        .tooltip::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            border-width: 5px 5px 0;
            border-style: solid;
            border-color: var(--dark) transparent transparent;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gray);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--dark);
        }

        /* Print styles */
        @media print {
            .sidebar,
            .header-actions,
            .action-buttons,
            .income-btn,
            .btn,
            .modal,
            .trial-banner {
                display: none !important;
            }

            .main {
                margin: 0;
                padding: 0;
            }

            .stat-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            table {
                break-inside: auto;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }

        /* Loading skeleton animation */
        .skeleton {
            background: linear-gradient(
                90deg,
                #f0f0f0 25%,
                #e0e0e0 50%,
                #f0f0f0 75%
            );
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% {
                background-position: 200% 0;
            }
            100% {
                background-position: -200% 0;
            }
        }

        /* Empty states */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .empty-state p {
            margin-bottom: 1.5rem;
        }

        /* Success animation */
        @keyframes checkmark {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
            }
        }

        .success-checkmark {
            color: var(--success);
            animation: checkmark 0.5s ease;
        }

        /* Error shake animation */
        @keyframes shake {
            0%, 100% {
                transform: translateX(0);
            }
            10%, 30%, 50%, 70%, 90% {
                transform: translateX(-5px);
            }
            20%, 40%, 60%, 80% {
                transform: translateX(5px);
            }
        }

        .error-shake {
            animation: shake 0.5s ease;
        }

        /* Card hover effects */
        .stat-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }

        /* Button press effect */
        .btn:active {
            transform: scale(0.95);
        }

        /* Focus styles for accessibility */
        .btn:focus,
        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        /* Responsive table */
        @media (max-width: 768px) {
            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo" onclick="window.location.href='sme_dashboard.php'">
            <h1>ExpenseTrack Pro</h1>
        </div>
        
        <div class="header-actions">
            <!-- Notifications -->
            <div class="notification-container">
                <button class="notification-bell" onclick="toggleNotifications()" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <?php if($unread > 0): ?>
                        <span class="notification-count" id="notificationCount"><?php echo $unread; ?></span>
                    <?php endif; ?>
                </button>
                
                <div class="notification-panel" id="notificationPanel">
                    <div class="notification-header">
                        <h4>Notifications</h4>
                        <small onclick="markAllNotificationsRead()" style="cursor:pointer;">Mark all read</small>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <?php if($notificationResult && mysqli_num_rows($notificationResult) > 0): ?>
                            <?php while($n = mysqli_fetch_assoc($notificationResult)): ?>
                                <div class="notification-item <?php echo $n['read_status'] ? 'read' : 'unread'; ?>" 
                                     onclick="markNotificationRead(<?php echo $n['notification_id']; ?>)">
                                    <p><?php echo htmlspecialchars($n['message']); ?></p>
                                    <div class="notification-time"><?php echo timeAgo($n['created_at']); ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="notification-item">No notifications yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Profile Dropdown -->
            <div class="profile-dropdown">
                <button class="profile-btn" onclick="toggleProfileMenu()">
                    <img src="<?php echo getGravatarUrl($user['email'], 35); ?>" 
                         alt="Profile" class="avatar" onerror="this.src='images/default-avatar.png'">
                    <span><?php echo htmlspecialchars($user['username']); ?> <i class="fas fa-chevron-down"></i></span>
                </button>
                
                <div class="dropdown-content" id="profileMenu">
                    <div class="profile-info">
                        <img src="<?php echo getGravatarUrl($user['email'], 50); ?>" 
                             class="avatar-large" onerror="this.src='images/default-avatar.png'">
                        <div>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                            <span style="font-size:0.8rem; margin-top:0.25rem;">
                                <i class="fas fa-crown" style="color:gold;"></i> 
                                <?php echo $user['tier_name']; ?> Plan
                            </span>
                        </div>
                    </div>
                    <a href="profile.php"><i class="fas fa-user"></i> Profile Settings</a>
                    <a href="#" onclick="showBudgetModal()"><i class="fas fa-chart-pie"></i> Budget Planner</a>
                    <a href="#" onclick="showMpesaSettingsModal()">
                        <i class="fas fa-mobile-alt"></i> M-PESA Settings
                    </a>
                    <a href="sme_dashboard.php?page=reports"><i class="fas fa-file-alt"></i> Reports</a>
                    <a href="sme_dashboard.php?page=insights"><i class="fas fa-lightbulb"></i> Insights</a>
                    <a href="sme_dashboard.php?page=categories"><i class="fas fa-tags"></i> Categories</a>
                    <a href="help.php"><i class="fas fa-question-circle"></i> Help & Support</a>
                    <a href="#" class="delete-account" onclick="showDeleteAccountModal()">
                        <i class="fas fa-trash-alt"></i> Delete Account
                    </a>
                    <a href="#" onclick="showLogoutModal()"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Trial Banner -->
    <?php if($user['trial_days_left'] > 0 && $user['trial_days_left'] <= 30): ?>
    <div class="trial-banner <?php echo ($user['trial_days_left'] < 7) ? 'warning' : ''; ?>">
        <div class="trial-days">
            <i class="fas fa-gift"></i>
            <span>You're on a FREE 30-Day Trial</span>
            <span class="days-badge">
                <?php echo max(0, $user['trial_days_left']); ?> days remaining
            </span>
        </div>
        <button class="upgrade-btn" onclick="window.location.href='plan_details.php'">
            Upgrade Now <i class="fas fa-arrow-right"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Main Container -->
    <div class="container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="user-profile">
                <img src="<?php echo getGravatarUrl($user['email'], 50); ?>" 
                     alt="User Avatar" onerror="this.src='images/default-avatar.png'">
                <div class="user-info">
                    <span style="font-weight:600;"><?php echo htmlspecialchars($user['username']); ?></span>
                    <span style="font-size:0.85rem; color:var(--gray);">
                        <i class="fas fa-clock"></i> Trial: <?php echo max(0, $user['trial_days_left']); ?>d left
                    </span>
                </div>
            </div>
            
            <a href="sme_dashboard.php?page=dashboard" class="<?php echo (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="sme_dashboard.php?page=expenses" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'expenses') ? 'active' : ''; ?>">
                <i class="fas fa-receipt"></i> Expenses
            </a>
            <a href="sme_dashboard.php?page=transactions" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'transactions') ? 'active' : ''; ?>">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="#" onclick="showBudgetModal()">
                <i class="fas fa-wallet"></i> Budget Planner
            </a>
            <a href="sme_dashboard.php?page=insights" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'insights') ? 'active' : ''; ?>">
                <i class="fas fa-lightbulb"></i> Insights
            </a>
            <a href="sme_dashboard.php?page=reports" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> Reports
            </a>
            <a href="sme_dashboard.php?page=categories" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'categories') ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i> Categories
            </a>
            <a href="profile.php">
                <i class="fas fa-cog"></i> Settings
            </a>
        </nav>

        <!-- Main Content -->
        <main class="main">
            <?php
            $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
            
            if($page == 'dashboard') {
                // Dashboard Content
            ?>
                <!-- Welcome Section -->
                <div class="page-header">
                    <h2>Welcome back, <?php echo htmlspecialchars($user['username']); ?>! </h2>
                    <p>Here's your financial overview for today, <?php echo date('F j, Y'); ?></p>
                </div>

                <!-- Alerts -->
                <?php if (!empty($alerts)): ?>
                    <div class="alerts-container">
                        <?php foreach($alerts as $alert): ?>
                            <div class="alert <?php echo $alert['type']; ?>">
                                <i class="fas fa-<?php echo $alert['type'] == 'warning' ? 'exclamation-triangle' : 'info-circle'; ?>"></i>
                                <?php echo $alert['message']; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Income Card -->
                <div class="income-card">
                    <div class="income-info">
                        <h3><i class="fas fa-coins"></i> Monthly Income</h3>
                        <div class="amount" id="monthlyIncomeDisplay">KES <?php echo number_format($monthly_income, 2); ?></div>
                    </div>
                    <button class="income-btn" onclick="showBudgetModal()">
                        <i class="fas fa-plus-circle"></i> Add Income
                    </button>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Total Expenses</h3>
                            <div class="stat-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                        <div class="stat-value" id="totalExpensesDisplay">KES <?php echo number_format($stats['total_expenses'], 2); ?></div>
                        <div class="stat-label">Lifetime total</div>
                        <div class="stat-trend">
                            <span class="trend-up">
                                <i class="fas fa-arrow-up"></i> <?php echo $stats['total_transactions']; ?> transactions
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Monthly Total</h3>
                            <div class="stat-icon">
                                <i class="fas fa-calendar"></i>
                            </div>
                        </div>
                        <div class="stat-value" id="monthlyExpensesDisplay">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <div class="stat-label">This month</div>
                        <div class="stat-trend">
                            <?php 
                            $avg_daily = $stats['monthly_expenses'] / max(1, date('j'));
                            ?>
                            <span>Avg. KES <?php echo number_format($avg_daily, 0); ?>/day</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Today's Spend</h3>
                            <div class="stat-icon">
                                <i class="fas fa-sun"></i>
                            </div>
                        </div>
                        <div class="stat-value">KES <?php echo number_format($stats['daily_expenses'], 2); ?></div>
                        <div class="stat-label"><?php echo date('l'); ?></div>
                        <?php if($stats['daily_expenses'] > $stats['average_expense'] && $stats['average_expense'] > 0): ?>
                            <div class="stat-trend trend-up">
                                <i class="fas fa-arrow-up"></i> Above average
                            </div>
                        <?php else: ?>
                            <div class="stat-trend trend-down">
                                <i class="fas fa-arrow-down"></i> Below average
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Average Expense</h3>
                            <div class="stat-icon">
                                <i class="fas fa-calculator"></i>
                            </div>
                        </div>
                        <div class="stat-value">KES <?php echo number_format($stats['average_expense'], 2); ?></div>
                        <div class="stat-label">Per transaction</div>
                        <div class="stat-trend">
                            <span>Highest: KES <?php echo number_format($stats['highest_expense'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Budget Health Card -->
                <?php if($monthly_budget > 0): ?>
                    <div class="budget-health">
                        <div class="budget-header">
                            <h3><i class="fas fa-heartbeat" style="color:var(--danger);"></i> Budget Health</h3>
                            <button class="btn btn-primary" onclick="showBudgetModal()">
                                <i class="fas fa-edit"></i> Edit Budget
                            </button>
                        </div>
                        
                        <div class="progress-bar">
                            <div class="progress-fill" id="budgetProgressFill" style="width: <?php echo min($budget_used_percent, 100); ?>%;"></div>
                        </div>
                        
                        <div class="budget-stats">
                            <div class="budget-stat">
                                <div class="label">Monthly Budget</div>
                                <div class="value" id="monthlyBudgetDisplay">KES <?php echo number_format($monthly_budget, 2); ?></div>
                            </div>
                            <div class="budget-stat">
                                <div class="label">Spent So Far</div>
                                <div class="value" id="spentSoFarDisplay">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                            </div>
                            <div class="budget-stat">
                                <div class="label">Remaining</div>
                                <div class="value" id="remainingDisplay">KES <?php echo number_format(max(0, $monthly_budget - $stats['monthly_expenses']), 2); ?></div>
                            </div>
                        </div>
                        
                        <?php if($monthly_income > 0): ?>
                            <div style="margin-top:1rem; padding:1rem; background:#f8fafc; border-radius:8px;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                                    <span>Savings Rate</span>
                                    <span><strong id="savingsRateDisplay"><?php echo number_format($savings_rate, 1); ?>%</strong></span>
                                </div>
                                <div class="progress-bar" style="height:5px;">
                                    <div class="progress-fill" id="savingsRateFill" style="width: <?php echo max(0, min($savings_rate, 100)); ?>%; background:var(--success);"></div>
                                </div>
                                <p style="margin-top:0.5rem; font-size:0.9rem; color:var(--gray);">
                                    <i class="fas fa-lightbulb"></i> 
                                    <?php if($savings_rate < 10): ?>
                                        Try to save at least 10% of your income
                                    <?php elseif($savings_rate < 20): ?>
                                        Good job! You're saving <?php echo number_format($savings_rate, 1); ?>% of your income
                                    <?php else: ?>
                                        Excellent! You're saving <?php echo number_format($savings_rate, 1); ?>% of your income
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="budget-health">
                        <div class="budget-header">
                            <h3><i class="fas fa-wallet"></i> Set Your Monthly Budget</h3>
                            <button class="btn btn-primary" onclick="showBudgetModal()">
                                <i class="fas fa-plus"></i> Create Budget
                            </button>
                        </div>
                        <p style="color:var(--gray); text-align:center; padding:2rem;">
                            You haven't set a monthly budget yet. Click the button above to get started!
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openExpenseModal()" id="addExpenseBtn">
                        <i class="fas fa-plus-circle"></i> Add Expense
                    </button>
                    <button class="btn btn-success" onclick="syncTransactions('MPESA')" id="syncMpesaBtn">
                        <i class="fas fa-sync"></i> Sync MPESA
                    </button>
                    <button class="btn btn-info" onclick="syncTransactions('BANK')" id="syncBankBtn">
                        <i class="fas fa-university"></i> Sync Bank
                    </button>
                    <button class="btn btn-export" onclick="exportToPDF()" id="exportPdfBtn">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button class="btn btn-export" onclick="exportToCSV()" id="exportCsvBtn">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                </div>

                <!-- Charts Grid -->
                <div class="charts-grid">
                    <!-- Expense Trend Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-line" style="color:var(--primary);"></i> 30-Day Spending Trend</h3>
                        <div class="chart-container">
                            <canvas id="trendChart"></canvas>
                            <?php if(empty($trend_labels)): ?>
                                <p style="text-align:center; color:var(--gray); margin-top:1rem;">No data available for the last 30 days</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Category Pie Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Spending by Category</h3>
                        <div class="chart-container">
                            <canvas id="categoryPieChart"></canvas>
                            <?php if(empty($pieLabels)): ?>
                                <p style="text-align:center; color:var(--gray); margin-top:1rem;">No categories with expenses yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Insights Section -->
                <div class="insights-section">
                    <div class="insight-card">
                        <h3>Essential vs Discretionary</h3>
                        <div style="display:flex; justify-content:space-between; margin-bottom:1rem;">
                            <div>
                                <div style="font-size:0.9rem; color:var(--gray);">Essential</div>
                                <div class="insight-value">KES <?php echo number_format($stats['essential_spending'], 2); ?></div>
                            </div>
                            <div>
                                <div style="font-size:0.9rem; color:var(--gray);">Discretionary</div>
                                <div class="insight-value">KES <?php echo number_format($stats['discretionary_spending'], 2); ?></div>
                            </div>
                        </div>
                        <div class="progress-bar" style="height:8px;">
                            <?php 
                            $essential_percent = $stats['total_expenses'] > 0 ? ($stats['essential_spending'] / $stats['total_expenses']) * 100 : 0;
                            ?>
                            <div class="progress-fill" style="width: <?php echo $essential_percent; ?>%; background:var(--success);"></div>
                        </div>
                        <div class="insight-tip" style="margin-top:1rem;">
                            <i class="fas fa-lightbulb"></i> 
                            <?php if($essential_percent > 70): ?>
                                Most of your spending is on essentials. You're managing necessities well!
                            <?php elseif($essential_percent < 40 && $stats['total_expenses'] > 0): ?>
                                Consider if you can reduce discretionary spending to save more.
                            <?php elseif($stats['total_expenses'] > 0): ?>
                                Good balance between essential and discretionary spending.
                            <?php else: ?>
                                Add some expenses to see insights!
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="insight-card">
                        <h3>Spending by Day of Week</h3>
                        <div style="height:150px;">
                            <canvas id="dayChart"></canvas>
                        </div>
                        <div class="insight-tip" style="margin-top:1rem;">
                            <i class="fas fa-calendar-day"></i>
                            <?php 
                            $max_day_index = array_search(max($day_spending), $day_spending);
                            if($max_day_index !== false && max($day_spending) > 0):
                            ?>
                                You spend the most on <?php echo $day_names[$max_day_index]; ?>s. 
                                Try to be mindful on that day!
                            <?php else: ?>
                                Add expenses to see daily spending patterns!
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="insight-card">
                        <h3>Top Categories</h3>
                        <ul class="category-list" id="categoryList">
                            <?php 
                            mysqli_data_seek($categoryResult, 0);
                            $colors = ['#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e', '#95cf00'];
                            $cat_count = 0;
                            while($cat = $categoryResult->fetch_assoc()): 
                                if($cat_count++ >= 5) break;
                            ?>
                                <li class="category-item">
                                    <span class="category-name">
                                        <span class="color-dot" style="background:<?php echo $colors[$cat_count % count($colors)]; ?>;"></span>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </span>
                                    <span class="category-amount">KES <?php echo number_format($cat['total'], 2); ?></span>
                                    <span class="category-percent"><?php echo $stats['total_expenses'] > 0 ? round(($cat['total'] / $stats['total_expenses']) * 100, 1) : 0; ?>%</span>
                                </li>
                            <?php endwhile; ?>
                            <?php if($cat_count == 0): ?>
                                <li class="category-item">No expenses yet</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Expenses Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> Recent Transactions</h3>
                        <div style="display:flex; gap:1rem;">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchExpense" placeholder="Search expenses..." onkeyup="searchExpenses()">
                            </div>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Source</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="expenseTable">
                            <?php if($expensesResult && mysqli_num_rows($expensesResult) > 0): ?>
                                <?php while($exp = mysqli_fetch_assoc($expensesResult)): ?>
                                    <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                        <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                        <td>
                                            <span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:var(--primary); border-radius:20px; font-size:0.85rem;">
                                                <?php echo htmlspecialchars($exp['category']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td><strong>KES <?php echo number_format($exp['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="sync-badge <?php echo $exp['source'] == 'MANUAL' ? 'success' : 'info'; ?>">
                                                <?php echo $exp['source']; ?>
                                            </span>
                                        </td>
                                        <td class="expense-actions">
                                            <button class="delete" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:2rem;">
                                        <i class="fas fa-receipt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i>
                                        No expenses yet. Click "Add Expense" to get started!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php 
            } elseif($page == 'expenses') {
                // Expenses Page
            ?>
                <div class="page-header">
                    <h2>Expense History</h2>
                    <p>View and manage all your expenses</p>
                </div>

                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openExpenseModal()">
                        <i class="fas fa-plus-circle"></i> Add Expense
                    </button>
                    <button class="btn btn-export" onclick="exportToPDF()">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button class="btn btn-export" onclick="exportToCSV()">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3>All Expenses</h3>
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchExpense" placeholder="Search expenses..." onkeyup="searchExpenses()">
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Source</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="expenseTable">
                            <?php 
                            mysqli_data_seek($expensesResult, 0);
                            if($expensesResult && mysqli_num_rows($expensesResult) > 0): 
                            ?>
                                <?php while($exp = mysqli_fetch_assoc($expensesResult)): ?>
                                    <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                        <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                        <td>
                                            <span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:var(--primary); border-radius:20px;">
                                                <?php echo htmlspecialchars($exp['category']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td><strong>KES <?php echo number_format($exp['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="sync-badge <?php echo $exp['source'] == 'MANUAL' ? 'success' : 'info'; ?>">
                                                <?php echo $exp['source']; ?>
                                            </span>
                                        </td>
                                        <td class="expense-actions">
                                            <button class="delete" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:2rem;">
                                        <i class="fas fa-receipt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i>
                                        No expenses yet. Click "Add Expense" to get started!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php 
            } elseif($page == 'transactions') {
                // Transactions Page
            ?>
                <div class="page-header">
                    <h2>Transaction History</h2>
                    <p>View all your MPESA and Bank transactions</p>
                </div>

                <div class="action-buttons">
                    <button class="btn btn-success" onclick="syncTransactions('MPESA')" id="syncMpesaBtn">
                        <i class="fas fa-sync"></i> Sync MPESA
                    </button>
                    <button class="btn btn-info" onclick="syncTransactions('BANK')" id="syncBankBtn">
                        <i class="fas fa-university"></i> Sync Bank
                    </button>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Source</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($transactionsResult && mysqli_num_rows($transactionsResult) > 0): ?>
                                <?php while($trans = mysqli_fetch_assoc($transactionsResult)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($trans['reference_code']); ?></td>
                                        <td><strong>KES <?php echo number_format($trans['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="sync-badge <?php echo $trans['source'] == 'MPESA' ? 'success' : 'info'; ?>">
                                                <?php echo htmlspecialchars($trans['source']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sync-badge <?php echo $trans['synced'] ? 'success' : 'pending'; ?>">
                                                <?php echo $trans['synced'] ? 'Synced' : 'Pending'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:2rem;">
                                        <i class="fas fa-exchange-alt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i>
                                        No transactions yet. Click "Sync" to import your transactions!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php
            } elseif($page == 'insights') {
                // Insights Page
            ?>
                <div class="page-header">
                    <h2>Spending Insights</h2>
                    <p>Deep dive into your spending patterns</p>
                </div>

                <div class="insights-section" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="insight-card">
                        <h3>Daily Average</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['average_expense'], 2); ?></div>
                        <p>You spend an average of KES <?php echo number_format($stats['average_expense'], 2); ?> per transaction</p>
                    </div>

                    <div class="insight-card">
                        <h3>Monthly Average</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <p>You've spent KES <?php echo number_format($stats['monthly_expenses'], 2); ?> this month</p>
                    </div>

                    <div class="insight-card">
                        <h3>Highest Expense</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['highest_expense'], 2); ?></div>
                        <p>Your largest single expense to date</p>
                    </div>

                    <div class="insight-card">
                        <h3>Transaction Count</h3>
                        <div class="insight-value"><?php echo $stats['total_transactions']; ?></div>
                        <p>Total number of transactions recorded</p>
                    </div>
                </div>

                <div class="chart-card">
                    <h3>Essential vs Discretionary Breakdown</h3>
                    <div class="chart-container" style="height:400px;">
                        <canvas id="comparisonChart"></canvas>
                    </div>
                </div>
            <?php
            } elseif($page == 'reports') {
                // Enhanced Reports Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-chart-bar"></i> Financial Reports</h2>
                    <p>Generate and download detailed reports for better insights</p>
                </div>

                <!-- Report Generator Card -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3><i class="fas fa-cog"></i> Report Generator</h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
                        <!-- Quick Reports -->
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; color: var(--primary);">Quick Reports</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <button class="btn btn-primary" onclick="generateReport('weekly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Weekly PDF
                                </button>
                                <button class="btn btn-primary" onclick="generateReport('weekly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Weekly CSV
                                </button>
                                <button class="btn btn-success" onclick="generateReport('monthly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Monthly PDF
                                </button>
                                <button class="btn btn-success" onclick="generateReport('monthly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Monthly CSV
                                </button>
                                <button class="btn btn-info" onclick="generateReport('yearly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Yearly PDF
                                </button>
                                <button class="btn btn-info" onclick="generateReport('yearly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Yearly CSV
                                </button>
                            </div>
                        </div>

                        <!-- Custom Report -->
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; color: var(--primary);">Custom Date Range</h4>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Start Date</label>
                                    <input type="date" id="reportStartDate" class="form-control" value="<?php echo date('Y-m-01'); ?>" style="width: 100%; padding: 0.5rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">End Date</label>
                                    <input type="date" id="reportEndDate" class="form-control" value="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 0.5rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                                </div>
                                <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                                    <button class="btn btn-primary" onclick="generateCustomReport('pdf')" style="flex: 1;">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </button>
                                    <button class="btn btn-success" onclick="generateCustomReport('csv')" style="flex: 1;">
                                        <i class="fas fa-file-csv"></i> CSV
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Report Stats -->
                        <div style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; opacity: 0.9;">Current Period Stats</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Monthly Total:</span>
                                    <span style="font-weight: 600;">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Monthly Transactions:</span>
                                    <span style="font-weight: 600;"><?php echo $stats['total_transactions']; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Yearly Total:</span>
                                    <span style="font-weight: 600;">KES <?php echo number_format($stats['yearly_expenses'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Message Admin Section -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3><i class="fas fa-envelope"></i> Contact Admin</h3>
                    <p style="color: var(--gray); margin-bottom: 1rem;">Send a message to the administrator for support or inquiries</p>
                    
                    <form id="adminMessageForm" onsubmit="sendAdminMessage(event)">
                        <div style="display: grid; gap: 1rem;">
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Subject</label>
                                <input type="text" id="messageSubject" placeholder="Enter subject" required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Message</label>
                                <textarea id="messageContent" rows="4" placeholder="Type your message here..." required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; resize: vertical;"></textarea>
                            </div>
                            <div style="display: flex; justify-content: flex-end;">
                                <button type="submit" class="btn btn-primary" id="sendMessageBtn">
                                    <i class="fas fa-paper-plane"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Upgrade Link Section -->
                <div class="chart-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="color: white; margin-bottom: 0.5rem;"><i class="fas fa-crown"></i> Upgrade Your Plan</h3>
                            <p style="opacity: 0.9; margin: 0;">Get access to premium features, unlimited reports, and priority support</p>
                        </div>
                        <a href="plan_details.php" class="upgrade-btn" style="background: white; color: var(--danger); padding: 0.75rem 2rem; border-radius: 8px; text-decoration: none; font-weight: 600;">
                            View Plans <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Additional Charts for Better Insights -->
                <div class="charts-grid" style="margin-top: 2rem;">
                    <!-- Category Trend Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Category Distribution</h3>
                        <div class="chart-container">
                            <canvas id="reportCategoryChart"></canvas>
                        </div>
                    </div>

                    <!-- Monthly Comparison Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-bar" style="color: var(--success);"></i> Monthly Comparison</h3>
                        <div class="chart-container">
                            <canvas id="monthlyComparisonChart"></canvas>
                        </div>
                    </div>
                </div>
            <?php
            } elseif($page == 'categories') {
                // Categories Page
            ?>
                <div class="page-header">
                    <h2>Expense Categories</h2>
                    <p>Manage your expense categories</p>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Total Spent</th>
                                <th>Transactions</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($categoryResult, 0);
                            $colors = ['#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e'];
                            $cat_index = 0;
                            while($cat = $categoryResult->fetch_assoc()): 
                                $cat_count = $conn->query("SELECT COUNT(*) as count FROM expenses WHERE category_id = (SELECT category_id FROM categories WHERE name = '{$cat['category']}' AND user_id = $user_id)")->fetch_assoc()['count'] ?? 0;
                            ?>
                                <tr>
                                    <td>
                                        <span style="display:flex; align-items:center; gap:0.5rem;">
                                            <span class="color-dot" style="background:<?php echo $colors[$cat_index % count($colors)]; ?>;"></span>
                                            <?php echo htmlspecialchars($cat['category']); ?>
                                        </span>
                                    </td>
                                    <td><strong>KES <?php echo number_format($cat['total'], 2); ?></strong></td>
                                    <td><?php echo $cat_count; ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:0.5rem;">
                                            <div class="progress-bar" style="width:100px; height:8px; margin:0;">
                                                <div class="progress-fill" style="width: <?php echo $stats['total_expenses'] > 0 ? ($cat['total'] / $stats['total_expenses']) * 100 : 0; ?>%;"></div>
                                            </div>
                                            <span><?php echo $stats['total_expenses'] > 0 ? round(($cat['total'] / $stats['total_expenses']) * 100, 1) : 0; ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                            $cat_index++;
                            endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php
            }
            ?>
        </main>
    </div>

    <!-- M-PESA Settings Modal -->
    <div class="modal" id="mpesaSettingsModal">
        <div class="modal-content">
            <h2><i class="fas fa-mobile-alt" style="color:var(--success);"></i> M-PESA Settings</h2>
            <form id="mpesaSettingsForm">
                <div class="form-group">
                    <label>M-PESA Phone Number</label>
                    <input type="tel" id="mpesaPhone" value="<?php echo htmlspecialchars($mpesa_phone); ?>" 
                           placeholder="0712345678" pattern="[0-9]{10,12}" required>
                    <small style="color:var(--gray);">Enter the phone number linked to your M-PESA</small>
                </div>
                
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:0.5rem;">
                        <input type="checkbox" id="autoSync" <?php echo $mpesa_auto_sync ? 'checked' : ''; ?>>
                        Auto-sync transactions
                    </label>
                </div>
                
                <div class="form-group" id="frequencyGroup" style="<?php echo $mpesa_auto_sync ? 'block' : 'none'; ?>">
                    <label>Sync Frequency</label>
                    <select id="syncFrequency">
                        <option value="hourly" <?php echo $mpesa_frequency == 'hourly' ? 'selected' : ''; ?>>Every hour</option>
                        <option value="daily" <?php echo $mpesa_frequency == 'daily' ? 'selected' : ''; ?>>Daily</option>
                        <option value="manual" <?php echo $mpesa_frequency == 'manual' ? 'selected' : ''; ?>>Manual only</option>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeMpesaSettingsModal()">Cancel</button>
                    <button type="button" class="btn-success" id="saveMpesaBtn" onclick="updateMpesaSettings()">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Expense Modal -->
    <div class="modal" id="expenseModal">
        <div class="modal-content">
            <h2><i class="fas fa-plus-circle"></i> Add New Expense</h2>
            <form id="expenseForm">
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" id="expenseDate" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select id="expenseCategory" required>
                        <option value="">Select Category</option>
                        <?php 
                        mysqli_data_seek($categoriesResult, 0);
                        while($cat = $categoriesResult->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" id="expenseDesc" placeholder="e.g., Grocery shopping" required>
                </div>
                
                <div class="form-group">
                    <label>Amount (KES)</label>
                    <input type="number" id="expenseAmount" step="0.01" min="0" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label>Receipt (Optional)</label>
                    <input type="file" id="expenseReceipt" accept="image/*">
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeExpenseModal()">Cancel</button>
                    <button type="button" class="btn-primary" id="submitExpenseBtn" onclick="submitExpense()">Add Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Budget Settings Modal -->
    <div class="modal" id="budgetModal">
        <div class="modal-content">
            <h2><i class="fas fa-wallet"></i> Set Your Budget</h2>
            <form id="budgetForm">
                <div class="form-group">
                    <label>Monthly Income (KES)</label>
                    <input type="number" id="monthlyIncome" step="0.01" min="0" value="<?php echo $monthly_income; ?>" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label>Monthly Budget (KES)</label>
                    <input type="number" id="monthlyBudget" step="0.01" min="0" value="<?php echo $monthly_budget; ?>" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label>Alert Threshold (%)</label>
                    <input type="number" id="alertThreshold" min="1" max="100" value="<?php echo $alert_threshold; ?>" required>
                    <small style="color:var(--gray);">Get notified when you reach this percentage of your budget</small>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeBudgetModal()">Cancel</button>
                    <button type="button" class="btn-primary" id="saveBudgetBtn" onclick="updateBudget()">Save Budget</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div class="modal" id="deleteAccountModal">
        <div class="modal-content">
            <h2><i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i> Delete Account</h2>
            <p style="color:var(--gray); margin-bottom:1rem;">This action is permanent and cannot be undone. All your data will be permanently deleted.</p>
            <form id="deleteAccountForm">
                <div class="form-group">
                    <label>Enter your password to confirm</label>
                    <input type="password" id="deletePassword" placeholder="Enter your password" required>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeDeleteAccountModal()">Cancel</button>
                    <button type="button" class="btn-danger" id="confirmDeleteBtn" onclick="deleteAccount()">Permanently Delete Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logout Modal -->
    <div class="modal" id="logoutModal">
        <div class="modal-content" style="max-width:400px; text-align:center;">
            <i class="fas fa-sign-out-alt" style="font-size:3rem; color:var(--primary); margin-bottom:1rem;"></i>
            <h2>Confirm Logout</h2>
            <p style="margin:1rem 0; color:var(--gray);">Are you sure you want to logout?</p>
            <div class="modal-actions" style="justify-content:center;">
                <button type="button" onclick="closeLogoutModal()">Cancel</button>
                <button type="button" class="btn-danger" onclick="confirmLogout()">Logout</button>
            </div>
        </div>
    </div>

    <script>
        // Chart data
        const trendLabels = <?php echo json_encode($trend_labels); ?>;
        const trendData = <?php echo json_encode($trend_data); ?>;
        const categoryLabels = <?php echo json_encode($pieLabels); ?>;
        const categoryData = <?php echo json_encode($pieData); ?>;
        const daySpending = <?php echo json_encode($day_spending); ?>;
        const dayNames = <?php echo json_encode($day_names); ?>;

        // Toastr configuration
        toastr.options = {
            positionClass: 'toast-top-right',
            progressBar: true,
            timeOut: 3000
        };

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            
            // Toggle frequency field based on auto-sync checkbox
            const autoSyncCheckbox = document.getElementById('autoSync');
            const frequencyGroup = document.getElementById('frequencyGroup');
            
            if (autoSyncCheckbox && frequencyGroup) {
                autoSyncCheckbox.addEventListener('change', function() {
                    frequencyGroup.style.display = this.checked ? 'block' : 'none';
                });
            }
        });

        function initCharts() {
            // Trend Chart
            const trendCtx = document.getElementById('trendChart')?.getContext('2d');
            if (trendCtx && trendLabels.length > 0) {
                new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: trendLabels,
                        datasets: [{
                            label: 'Daily Spending (KES)',
                            data: trendData,
                            borderColor: '#4361ee',
                            backgroundColor: 'rgba(67, 97, 238, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { 
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'KES ' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Category Pie Chart
            const pieCtx = document.getElementById('categoryPieChart')?.getContext('2d');
            if (pieCtx && categoryLabels.length > 0) {
                new Chart(pieCtx, {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels,
                        datasets: [{
                            data: categoryData,
                            backgroundColor: [
                                '#4361ee', '#7209b7', '#f72585', '#4cc9f0', 
                                '#f8961e', '#95cf00', '#ff006e', '#8338ec'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' }
                        }
                    }
                });
            }

            // Day of Week Chart
            const dayCtx = document.getElementById('dayChart')?.getContext('2d');
            if (dayCtx && daySpending.some(value => value > 0)) {
                new Chart(dayCtx, {
                    type: 'bar',
                    data: {
                        labels: dayNames,
                        datasets: [{
                            label: 'Average Spending (KES)',
                            data: daySpending,
                            backgroundColor: '#4cc9f0',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { 
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'KES ' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Comparison Chart for Insights page
            const comparisonCtx = document.getElementById('comparisonChart')?.getContext('2d');
            if (comparisonCtx) {
                new Chart(comparisonCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Essential', 'Discretionary'],
                        datasets: [{
                            label: 'Spending (KES)',
                            data: [<?php echo $stats['essential_spending']; ?>, <?php echo $stats['discretionary_spending']; ?>],
                            backgroundColor: ['#06d6a0', '#ef476f']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        }

        // Notification functions
        function toggleNotifications() {
            document.getElementById('notificationPanel').classList.toggle('show');
        }

        function markNotificationRead(id) {
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=mark_notification_read&notification_id=${id}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function markAllNotificationsRead() {
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all_notifications_read'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('All notifications marked as read');
                    location.reload();
                }
            });
        }

        // Profile menu
        function toggleProfileMenu() {
            document.getElementById('profileMenu').classList.toggle('show');
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const profileMenu = document.getElementById('profileMenu');
            const profileBtn = document.querySelector('.profile-btn');
            const notificationPanel = document.getElementById('notificationPanel');
            const notificationBell = document.querySelector('.notification-bell');

            if (profileMenu && profileBtn && !profileBtn.contains(event.target) && !profileMenu.contains(event.target)) {
                profileMenu.classList.remove('show');
            }

            if (notificationPanel && notificationBell && !notificationBell.contains(event.target) && !notificationPanel.contains(event.target)) {
                notificationPanel.classList.remove('show');
            }
        });

        // Expense Modal functions
        function openExpenseModal() {
            document.getElementById('expenseModal').classList.add('active');
        }

        function closeExpenseModal() {
            document.getElementById('expenseModal').classList.remove('active');
        }

        function submitExpense() {
            const formData = new FormData();
            formData.append('action', 'add_expense');
            formData.append('category_id', document.getElementById('expenseCategory').value);
            formData.append('amount', document.getElementById('expenseAmount').value);
            formData.append('description', document.getElementById('expenseDesc').value);
            formData.append('expense_date', document.getElementById('expenseDate').value);
            
            const receipt = document.getElementById('expenseReceipt').files[0];
            if (receipt) {
                formData.append('receipt', receipt);
            }
            
            const submitBtn = document.getElementById('submitExpenseBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading-spinner"></span>';
            submitBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Expense added successfully');
                    closeExpenseModal();
                    
                    // Update totals
                    if (document.getElementById('totalExpensesDisplay')) {
                        document.getElementById('totalExpensesDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_total);
                    }
                    if (document.getElementById('monthlyExpensesDisplay')) {
                        document.getElementById('monthlyExpensesDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_monthly);
                    }
                    
                    // Add new row to table
                    const tableBody = document.getElementById('expenseTable');
                    if (tableBody && data.expense) {
                        const firstRow = tableBody.insertRow(0);
                        firstRow.id = 'expense-row-' + data.expense.id;
                        firstRow.innerHTML = `
                            <td>${data.expense.date}</td>
                            <td><span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:var(--primary); border-radius:20px;">${data.expense.category}</span></td>
                            <td>${data.expense.description}</td>
                            <td><strong>KES ${data.expense.amount}</strong></td>
                            <td><span class="sync-badge success">MANUAL</span></td>
                            <td class="expense-actions"><button class="delete" onclick="deleteExpense(${data.expense.id})"><i class="fas fa-trash"></i></button></td>
                        `;
                    }
                } else {
                    toastr.error('Error adding expense');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            })
            .catch(error => {
                toastr.error('An error occurred');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }

        // Budget functions
        function showBudgetModal() {
            document.getElementById('budgetModal').classList.add('active');
        }

        function closeBudgetModal() {
            document.getElementById('budgetModal').classList.remove('active');
        }

        function updateBudget() {
            const formData = new URLSearchParams();
            formData.append('action', 'update_budget');
            formData.append('monthly_income', document.getElementById('monthlyIncome').value);
            formData.append('monthly_budget', document.getElementById('monthlyBudget').value);
            formData.append('alert_threshold', document.getElementById('alertThreshold').value);
            
            const saveBtn = document.getElementById('saveBudgetBtn');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<span class="loading-spinner"></span>';
            saveBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Budget updated successfully');
                    closeBudgetModal();
                    
                    // Update displays
                    if (document.getElementById('monthlyIncomeDisplay')) {
                        document.getElementById('monthlyIncomeDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_income);
                    }
                    if (document.getElementById('monthlyBudgetDisplay')) {
                        document.getElementById('monthlyBudgetDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_budget);
                    }
                    
                    // Recalculate remaining and progress
                    if (document.getElementById('monthlyExpensesDisplay') && document.getElementById('remainingDisplay') && document.getElementById('budgetProgressFill')) {
                        const monthlyExpenses = parseFloat(document.getElementById('monthlyExpensesDisplay').innerHTML.replace(/[^0-9.-]+/g, ''));
                        const remaining = data.new_budget - monthlyExpenses;
                        document.getElementById('remainingDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(Math.max(0, remaining));
                        
                        const usedPercent = (monthlyExpenses / data.new_budget) * 100;
                        document.getElementById('budgetProgressFill').style.width = Math.min(usedPercent, 100) + '%';
                    }
                } else {
                    toastr.error('Error updating budget');
                }
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            });
        }

        // Delete expense
        function deleteExpense(id) {
            if (confirm('Are you sure you want to delete this expense?')) {
                const formData = new URLSearchParams();
                formData.append('action', 'delete_expense');
                formData.append('expense_id', id);
                
                fetch('sme_dashboard.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success('Expense deleted');
                        
                        // Update totals
                        if (document.getElementById('totalExpensesDisplay')) {
                            document.getElementById('totalExpensesDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_total);
                        }
                        if (document.getElementById('monthlyExpensesDisplay')) {
                            document.getElementById('monthlyExpensesDisplay').innerHTML = 'KES ' + new Intl.NumberFormat().format(data.new_monthly);
                        }
                        
                        // Remove row
                        const row = document.getElementById('expense-row-' + id);
                        if (row) row.remove();
                    } else {
                        toastr.error('Error deleting expense');
                    }
                });
            }
        }

        // Delete Account functions
        function showDeleteAccountModal() {
            document.getElementById('deleteAccountModal').classList.add('active');
            toggleProfileMenu();
        }

        function closeDeleteAccountModal() {
            document.getElementById('deleteAccountModal').classList.remove('active');
        }

        function deleteAccount() {
            const password = document.getElementById('deletePassword').value;
            
            const formData = new URLSearchParams();
            formData.append('action', 'delete_account');
            formData.append('password', password);
            
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            const originalText = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '<span class="loading-spinner"></span>';
            deleteBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Account deleted successfully');
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                } else {
                    toastr.error(data.message || 'Error deleting account');
                    deleteBtn.innerHTML = originalText;
                    deleteBtn.disabled = false;
                }
            });
        }

        // M-PESA Settings functions
        function showMpesaSettingsModal() {
            document.getElementById('mpesaSettingsModal').classList.add('active');
        }

        function closeMpesaSettingsModal() {
            document.getElementById('mpesaSettingsModal').classList.remove('active');
        }

        function updateMpesaSettings() {
            const formData = new URLSearchParams();
            formData.append('action', 'update_mpesa_settings');
            formData.append('phone_number', document.getElementById('mpesaPhone').value);
            formData.append('auto_sync', document.getElementById('autoSync').checked ? '1' : '0');
            formData.append('sync_frequency', document.getElementById('syncFrequency').value);
            
            const saveBtn = document.getElementById('saveMpesaBtn');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<span class="loading-spinner"></span>';
            saveBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('M-PESA settings updated');
                    closeMpesaSettingsModal();
                } else {
                    toastr.error(data.message || 'Error updating settings');
                }
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            });
        }

        // Sync transactions
        function syncTransactions(source) {
            if (source === 'MPESA') {
                // Check if phone number is set
                const phone = document.getElementById('mpesaPhone')?.value;
                
                if (!phone) {
                    if (confirm('Please set your M-PESA phone number first. Set it now?')) {
                        showMpesaSettingsModal();
                    }
                    return;
                }
                
                const formData = new URLSearchParams();
                formData.append('action', 'sync_transactions');
                formData.append('source', 'MPESA');
                formData.append('phone_number', phone);
                
                const syncBtn = document.getElementById('syncMpesaBtn');
                const originalText = syncBtn.innerHTML;
                syncBtn.innerHTML = '<span class="loading-spinner"></span>';
                syncBtn.disabled = true;
                
                fetch('sme_dashboard.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        if (data.reload) {
                            setTimeout(() => location.reload(), 1000);
                        }
                    } else {
                        toastr.error(data.message || 'Error syncing M-PESA');
                    }
                    syncBtn.innerHTML = originalText;
                    syncBtn.disabled = false;
                });
            } else {
                // Bank sync
                const formData = new URLSearchParams();
                formData.append('action', 'sync_transactions');
                formData.append('source', 'BANK');
                
                const syncBtn = document.getElementById('syncBankBtn');
                const originalText = syncBtn.innerHTML;
                syncBtn.innerHTML = '<span class="loading-spinner"></span>';
                syncBtn.disabled = true;
                
                fetch('sme_dashboard.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        if (data.reload) {
                            setTimeout(() => location.reload(), 1000);
                        }
                    } else {
                        toastr.error(data.message || 'Error syncing Bank');
                    }
                    syncBtn.innerHTML = originalText;
                    syncBtn.disabled = false;
                });
            }
        }

        // Export to PDF
        function exportToPDF() {
            const formData = new URLSearchParams();
            formData.append('action', 'export_pdf');
            
            const pdfBtn = document.getElementById('exportPdfBtn');
            const originalText = pdfBtn.innerHTML;
            pdfBtn.innerHTML = '<span class="loading-spinner"></span>';
            pdfBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.pdf) {
                    const link = document.createElement('a');
                    link.href = 'data:application/pdf;base64,' + data.pdf;
                    link.download = 'expense_report.pdf';
                    link.click();
                    toastr.success('PDF exported successfully');
                } else {
                    toastr.error('Error generating PDF');
                }
                pdfBtn.innerHTML = originalText;
                pdfBtn.disabled = false;
            })
            .catch(error => {
                toastr.error('An error occurred');
                pdfBtn.innerHTML = originalText;
                pdfBtn.disabled = false;
            });
        }

        // Export to CSV
        function exportToCSV() {
            const formData = new URLSearchParams();
            formData.append('action', 'export_csv');
            
            const csvBtn = document.getElementById('exportCsvBtn');
            const originalText = csvBtn.innerHTML;
            csvBtn.innerHTML = '<span class="loading-spinner"></span>';
            csvBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.csv) {
                    const link = document.createElement('a');
                    link.href = 'data:text/csv;base64,' + data.csv;
                    link.download = data.filename || 'expenses.csv';
                    link.click();
                    toastr.success('CSV exported successfully');
                } else {
                    toastr.error('Error generating CSV');
                }
                csvBtn.innerHTML = originalText;
                csvBtn.disabled = false;
            })
            .catch(error => {
                toastr.error('An error occurred');
                csvBtn.innerHTML = originalText;
                csvBtn.disabled = false;
            });
        }

        // Search expenses
        function searchExpenses() {
            const searchTerm = document.getElementById('searchExpense').value.toLowerCase();
            const rows = document.querySelectorAll('#expenseTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        // Logout functions
        function showLogoutModal() {
            document.getElementById('logoutModal').classList.add('active');
            toggleProfileMenu();
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.remove('active');
        }

        function confirmLogout() {
            window.location.href = 'logout.php';
        }

        // Update budget display when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize any additional UI elements
            updateBudgetDisplay();
        });

        function updateBudgetDisplay() {
            // This function can be used to refresh budget displays if needed
            const monthlyExpensesEl = document.getElementById('monthlyExpensesDisplay');
            const monthlyBudgetEl = document.getElementById('monthlyBudgetDisplay');
            
            if (monthlyExpensesEl && monthlyBudgetEl) {
                const monthlyExpenses = parseFloat(monthlyExpensesEl.innerHTML.replace(/[^0-9.-]+/g, '') || 0);
                const monthlyBudget = parseFloat(monthlyBudgetEl.innerHTML.replace(/[^0-9.-]+/g, '') || 0);
                
                if (monthlyBudget > 0) {
                    const remaining = monthlyBudget - monthlyExpenses;
                    const usedPercent = (monthlyExpenses / monthlyBudget) * 100;
                    
                    const remainingDisplay = document.getElementById('remainingDisplay');
                    if (remainingDisplay) {
                        remainingDisplay.innerHTML = 'KES ' + new Intl.NumberFormat().format(Math.max(0, remaining));
                    }
                    
                    const progressFill = document.getElementById('budgetProgressFill');
                    if (progressFill) {
                        progressFill.style.width = Math.min(usedPercent, 100) + '%';
                    }
                }
            }
        }

        // Handle receipt file preview
        document.addEventListener('DOMContentLoaded', function() {
            const receiptInput = document.getElementById('expenseReceipt');
            if (receiptInput) {
                receiptInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // You can add file validation here
                        const fileSize = file.size / 1024 / 1024; // in MB
                        if (fileSize > 5) {
                            toastr.error('File size should be less than 5MB');
                            this.value = '';
                        }
                    }
                });
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + E to open expense modal
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                openExpenseModal();
            }
            // Ctrl + B to open budget modal
            if (e.ctrlKey && e.key === 'b') {
                e.preventDefault();
                showBudgetModal();
            }
            // Esc to close modals
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal.active');
                modals.forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });

        // Auto-refresh data every 5 minutes (optional)
        // setInterval(function() {
        //     location.reload();
        // }, 300000);

        // Handle offline/online events
        window.addEventListener('online', function() {
            toastr.success('You are back online');
        });

        window.addEventListener('offline', function() {
            toastr.warning('You are offline. Some features may not work');
        });

        // Prevent double submission on forms
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
            });
        });

        // Initialize tooltips if needed
        function initTooltips() {
            const tooltips = document.querySelectorAll('[data-tooltip]');
            tooltips.forEach(el => {
                el.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'tooltip';
                    tooltip.textContent = this.dataset.tooltip;
                    document.body.appendChild(tooltip);
                    
                    const rect = this.getBoundingClientRect();
                    tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
                    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                    
                    this.addEventListener('mouseleave', function() {
                        tooltip.remove();
                    }, { once: true });
                });
            });
        }

        // Report Generation Functions
        function generateReport(period, format) {
            const formData = new URLSearchParams();
            formData.append('action', 'generate_report');
            formData.append('period', period);
            formData.append('format', format);
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> Generating...';
            btn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (format === 'pdf' && data.pdf) {
                        const link = document.createElement('a');
                        link.href = 'data:application/pdf;base64,' + data.pdf;
                        link.download = data.filename || 'report.pdf';
                        link.click();
                        toastr.success('Report generated successfully');
                    } else if (format === 'csv' && data.csv) {
                        const link = document.createElement('a');
                        link.href = 'data:text/csv;base64,' + data.csv;
                        link.download = data.filename || 'report.csv';
                        link.click();
                        toastr.success('Report generated successfully');
                    }
                } else {
                    toastr.error(data.message || 'Error generating report');
                }
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        function generateCustomReport(format) {
            const startDate = document.getElementById('reportStartDate').value;
            const endDate = document.getElementById('reportEndDate').value;
            
            if (!startDate || !endDate) {
                toastr.error('Please select both start and end dates');
                return;
            }
            
            const formData = new URLSearchParams();
            formData.append('action', 'generate_report');
            formData.append('period', 'custom');
            formData.append('format', format);
            formData.append('start_date', startDate);
            formData.append('end_date', endDate);
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> Generating...';
            btn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (format === 'pdf' && data.pdf) {
                        const link = document.createElement('a');
                        link.href = 'data:application/pdf;base64,' + data.pdf;
                        link.download = data.filename || 'custom_report.pdf';
                        link.click();
                        toastr.success('Custom report generated successfully');
                    } else if (format === 'csv' && data.csv) {
                        const link = document.createElement('a');
                        link.href = 'data:text/csv;base64,' + data.csv;
                        link.download = data.filename || 'custom_report.csv';
                        link.click();
                        toastr.success('Custom report generated successfully');
                    }
                } else {
                    toastr.error(data.message || 'Error generating report');
                }
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        // Send Message to Admin
        function sendAdminMessage(event) {
            event.preventDefault();
            
            const subject = document.getElementById('messageSubject').value;
            const message = document.getElementById('messageContent').value;
            
            if (!subject || !message) {
                toastr.error('Please fill in all fields');
                return;
            }
            
            const formData = new URLSearchParams();
            formData.append('action', 'send_admin_message');
            formData.append('subject', subject);
            formData.append('message', message);
            
            const sendBtn = document.getElementById('sendMessageBtn');
            const originalText = sendBtn.innerHTML;
            sendBtn.innerHTML = '<span class="loading-spinner"></span> Sending...';
            sendBtn.disabled = true;
            
            fetch('sme_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Message sent to admin successfully');
                    document.getElementById('messageSubject').value = '';
                    document.getElementById('messageContent').value = '';
                } else {
                    toastr.error(data.message || 'Error sending message');
                }
                sendBtn.innerHTML = originalText;
                sendBtn.disabled = false;
            });
        }

        // Initialize report charts
        document.addEventListener('DOMContentLoaded', function() {
            initReportCharts();
        });

        function initReportCharts() {
            // Category Chart Data
            const catLabels = <?php echo json_encode($pieLabels); ?>;
            const catData = <?php echo json_encode($pieData); ?>;
            
            if (document.getElementById('reportCategoryChart') && catLabels.length > 0) {
                new Chart(document.getElementById('reportCategoryChart'), {
                    type: 'doughnut',
                    data: {
                        labels: catLabels,
                        datasets: [{
                            data: catData,
                            backgroundColor: [
                                '#4361ee', '#7209b7', '#f72585', '#4cc9f0', 
                                '#f8961e', '#95cf00', '#ff006e', '#8338ec'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' }
                        }
                    }
                });
            }

            // Monthly Comparison Chart
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const monthlyData = <?php 
                $monthlyData = array_fill(0, 12, 0);
                $monthQuery = "SELECT MONTH(expense_date) as month, COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = $user_id AND YEAR(expense_date) = YEAR(CURDATE()) GROUP BY MONTH(expense_date)";
                $monthResult = $conn->query($monthQuery);
                if ($monthResult) {
                    while($m = $monthResult->fetch_assoc()) {
                        $monthlyData[$m['month']-1] = $m['total'];
                    }
                }
                echo json_encode($monthlyData);
            ?>;
            
            if (document.getElementById('monthlyComparisonChart')) {
                new Chart(document.getElementById('monthlyComparisonChart'), {
                    type: 'bar',
                    data: {
                        labels: months,
                        datasets: [{
                            label: 'Monthly Spending (KES)',
                            data: monthlyData,
                            backgroundColor: '#4cc9f0',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'KES ' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }
    </script>

    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <!-- Add service worker for offline capability (optional) -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(registration) {
                    console.log('ServiceWorker registered');
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>
</body>
</html>