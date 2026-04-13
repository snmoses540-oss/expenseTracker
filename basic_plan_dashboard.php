<?php
// Start session for user management
session_start();

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Store the intended destination
    $_SESSION['redirect_after_login'] = 'basic_plan_dashboard.php';
    header('Location: login.php?redirect=basic_plan_dashboard.php');
    exit();
}

// Include database connection
require_once 'dbconnect.php';

// Check if connection exists
if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? 'Unknown error'));
}

// Get user information with error handling
$user_id = $_SESSION['user_id'];
$user_query = "SELECT u.*, r.role_name, t.tier_name, t.price, t.report_download, t.advanced_reports, t.compliance_module,
               DATEDIFF(u.trial_end, CURDATE()) as trial_days_left,
               CASE 
                 WHEN u.trial_end >= CURDATE() THEN 'active'
                 ELSE 'expired'
               END as trial_status
               FROM users u 
               LEFT JOIN roles r ON u.role_id = r.role_id 
               LEFT JOIN subscription_tiers t ON u.tier_id = t.tier_id 
               WHERE u.user_id = ?";

$stmt = $conn->prepare($user_query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$user_result = $stmt->get_result();
if (!$user_result) {
    die("Get result failed: " . $stmt->error);
}

$user_data = $user_result->fetch_assoc();
if (!$user_data) {
    die("User not found. Please contact support.");
}

// Check if user has Basic plan access (Basic plan users will have PRO tier in your DB)
$tier_name = $user_data['tier_name'] ?? 'FREE';
$has_basic_access = in_array($tier_name, ['PRO', 'TRIAL']); // PRO and TRIAL have access

if (!$has_basic_access) {
    $_SESSION['error_message'] = "Please subscribe to the Basic plan to access this dashboard.";
    header('Location: pricing.php');
    exit();
}

// Check if user_budgets table exists, if not create it
$checkTable = $conn->query("SHOW TABLES LIKE 'user_budgets'");
if($checkTable->num_rows == 0) {
    $createBudgetTable = "CREATE TABLE user_budgets (
        budget_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        monthly_income DECIMAL(12,2) DEFAULT 0,
        monthly_budget DECIMAL(12,2) DEFAULT 0,
        alert_threshold INT DEFAULT 80,
        budget_period DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, budget_period)
    )";
    $conn->query($createBudgetTable);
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

// Get current month's expenses
$current_month = date('Y-m');
$expense_query = "SELECT e.*, c.name as category_name 
                  FROM expenses e 
                  LEFT JOIN categories c ON e.category_id = c.category_id 
                  WHERE e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
                  ORDER BY e.expense_date DESC";

$stmt = $conn->prepare($expense_query);
$expenses = null;
if ($stmt) {
    $stmt->bind_param("is", $user_id, $current_month);
    $stmt->execute();
    $expenses = $stmt->get_result();
}

// Get expense summary by category
$summary_query = "SELECT c.name as category, SUM(e.amount) as total 
                  FROM expenses e 
                  LEFT JOIN categories c ON e.category_id = c.category_id 
                  WHERE e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
                  GROUP BY c.category_id
                  ORDER BY total DESC";

$stmt = $conn->prepare($summary_query);
$category_summary = null;
if ($stmt) {
    $stmt->bind_param("is", $user_id, $current_month);
    $stmt->execute();
    $category_summary = $stmt->get_result();
}

// Get recent transactions
$transaction_query = "SELECT * FROM transactions 
                      WHERE user_id = ? 
                      ORDER BY transaction_date DESC 
                      LIMIT 10";

$stmt = $conn->prepare($transaction_query);
$recent_transactions = null;
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $recent_transactions = $stmt->get_result();
}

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

// Calculate totals with null checks
$total_expenses = $stats['monthly_expenses'] ?? 0;
$expense_count = $stats['total_transactions'] ?? 0;
$days_in_month = date('t');
$avg_daily = $expense_count > 0 ? round($total_expenses / $days_in_month, 2) : 0;

// Calculate budget health
$budget_used_percent = $monthly_budget > 0 ? ($stats['monthly_expenses'] / $monthly_budget) * 100 : 0;
$savings_rate = $monthly_income > 0 ? (($monthly_income - $stats['monthly_expenses']) / $monthly_income) * 100 : 0;

// Get monthly trend (last 6 months)
$trend_query = "SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total 
                FROM expenses 
                WHERE user_id = ? AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
                ORDER BY month DESC";

$stmt = $conn->prepare($trend_query);
$trend_data = null;
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $trend_data = $stmt->get_result();
}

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
$trendDailyQuery = "
SELECT DATE(expense_date) as date,
       COALESCE(SUM(amount), 0) as daily_total,
       COUNT(*) as transaction_count
FROM expenses
WHERE user_id = ? 
  AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(expense_date)
ORDER BY date ASC";
$stmt = $conn->prepare($trendDailyQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$trendDailyResult = $stmt->get_result();

$trend_labels = [];
$trend_daily_data = [];
$trend_counts = [];

while($row = $trendDailyResult->fetch_assoc()) {
    $trend_labels[] = date('M d', strtotime($row['date']));
    $trend_daily_data[] = $row['daily_total'];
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
    $day_index = $row['day_num'] - 1; // MySQL DAYOFWEEK returns 1-7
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
$categories = null;
$cat_query = "SELECT * FROM categories WHERE created_by = ? OR created_by IS NULL ORDER BY name";
$stmt = $conn->prepare($cat_query);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $categories = $stmt->get_result();
}

// Ensure upload directory exists
$upload_dir = "uploads/receipts/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle AJAX requests
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    switch($_POST['ajax_action']) {
        case 'add_expense':
            $category_id = intval($_POST['category_id']);
            $amount = floatval($_POST['amount']);
            $description = $conn->real_escape_string($_POST['description']);
            $expense_date = $_POST['expense_date'];
            $source = $_POST['source'] ?? 'MANUAL';
            
            // Handle file upload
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
            
            $insert_query = "INSERT INTO expenses (user_id, category_id, amount, description, expense_date, receipt, source) 
                             VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            
            if (!$stmt) {
                throw new Exception("Failed to prepare statement");
            }
            
            $stmt->bind_param("iidssss", $user_id, $category_id, $amount, $description, $expense_date, $receipt_path, $source);
            
            if ($stmt->execute()) {
                // Create notification for large expense
                if ($amount > $stats['average_expense'] * 2 && $stats['average_expense'] > 0) {
                    $notify_msg = "Large expense of $" . number_format($amount, 2) . " recorded.";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $notify_msg);
                    $notify->execute();
                }
                
                // Check budget alert
                $new_monthly = $stats['monthly_expenses'] + $amount;
                if ($monthly_budget > 0 && ($new_monthly / $monthly_budget * 100) >= $alert_threshold) {
                    $alert_msg = "You're approaching your monthly budget limit!";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $alert_msg);
                    $notify->execute();
                }
                
                // Log to audit_logs
                $log_query = "INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)";
                $log_stmt = $conn->prepare($log_query);
                if ($log_stmt) {
                    $action_type = 'ADD_EXPENSE';
                    $action_desc = "Added expense: $" . $amount . " for " . $description;
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    $log_stmt->bind_param("isss", $user_id, $action_type, $action_desc, $ip);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                
                $response = ['success' => true, 'message' => 'Expense added successfully', 'reload' => true];
            } else {
                $response['message'] = "Failed to add expense: " . $stmt->error;
            }
            
            $stmt->close();
            break;
            
        case 'delete_expense':
            $expense_id = intval($_POST['expense_id']);
            
            // Get expense details before deletion for logging
            $getExpense = $conn->prepare("SELECT amount, description, receipt FROM expenses WHERE expense_id = ? AND user_id = ?");
            $getExpense->bind_param("ii", $expense_id, $user_id);
            $getExpense->execute();
            $expenseData = $getExpense->get_result()->fetch_assoc();
            
            // Delete receipt file if exists
            if ($expenseData['receipt'] && file_exists($expenseData['receipt'])) {
                unlink($expenseData['receipt']);
            }
            
            $stmt = $conn->prepare("DELETE FROM expenses WHERE expense_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $expense_id, $user_id);
            if ($stmt->execute()) {
                // Log to audit_logs
                $log_query = "INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)";
                $log_stmt = $conn->prepare($log_query);
                if ($log_stmt) {
                    $action_type = 'DELETE_EXPENSE';
                    $action_desc = "Deleted expense: $" . number_format($expenseData['amount'], 2) . " for " . $expenseData['description'];
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    $log_stmt->bind_param("isss", $user_id, $action_type, $action_desc, $ip);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                
                $response = ['success' => true, 'message' => 'Expense deleted successfully', 'reload' => true];
            }
            break;
            
        case 'sync_transactions':
            $source = $_POST['source'];
            
            // Simulate fetching from API
            $sample_transactions = [
                ['ref' => $source . rand(1000, 9999), 'amount' => rand(500, 5000)],
                ['ref' => $source . rand(1000, 9999), 'amount' => rand(500, 5000)],
                ['ref' => $source . rand(1000, 9999), 'amount' => rand(500, 5000)]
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
                // Create notification
                $notify_msg = "$success_count new $source transactions synced.";
                $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notify->bind_param("is", $user_id, $notify_msg);
                $notify->execute();
                
                $response = ['success' => true, 'message' => "$success_count $source transactions synced successfully", 'reload' => true];
            } else {
                $response['message'] = 'No new transactions found';
            }
            break;
            
        case 'update_budget':
            $monthly_income = floatval($_POST['monthly_income']);
            $monthly_budget = floatval($_POST['monthly_budget']);
            $alert_threshold = intval($_POST['alert_threshold']);
            $budget_period = date('Y-m-01'); // First day of current month
            
            // Check if budget exists for this period
            $checkBudget = $conn->prepare("SELECT budget_id FROM user_budgets WHERE user_id = ? AND budget_period = ?");
            $checkBudget->bind_param("is", $user_id, $budget_period);
            $checkBudget->execute();
            $existing = $checkBudget->get_result();
            
            if ($existing->num_rows > 0) {
                // Update existing
                $stmt = $conn->prepare("UPDATE user_budgets SET monthly_income = ?, monthly_budget = ?, alert_threshold = ? WHERE user_id = ? AND budget_period = ?");
                $stmt->bind_param("ddiis", $monthly_income, $monthly_budget, $alert_threshold, $user_id, $budget_period);
            } else {
                // Insert new
                $stmt = $conn->prepare("INSERT INTO user_budgets (user_id, monthly_income, monthly_budget, alert_threshold, budget_period) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iddis", $user_id, $monthly_income, $monthly_budget, $alert_threshold, $budget_period);
            }
            
            if ($stmt->execute()) {
                $log_query = "INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)";
                $log_stmt = $conn->prepare($log_query);
                if ($log_stmt) {
                    $action_type = 'UPDATE_BUDGET';
                    $action_desc = "Updated budget: Income $" . number_format($monthly_income, 2) . ", Budget $" . number_format($monthly_budget, 2);
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    $log_stmt->bind_param("isss", $user_id, $action_type, $action_desc, $ip);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
                
                $response = ['success' => true, 'message' => 'Budget updated successfully', 'reload' => true];
            }
            break;
            
        case 'mark_notification_read':
            $notif_id = intval($_POST['notification_id']);
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE notification_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $notif_id, $user_id);
            $stmt->execute();
            $response = ['success' => true];
            break;
            
        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $response = ['success' => true, 'message' => 'All notifications marked as read', 'reload' => true];
            break;
    }
    
    echo json_encode($response);
    exit();
}

// Handle report generation
if (isset($_GET['generate_report'])) {
    $report_type = $_GET['report_type'] ?? 'monthly';
    $format = $_GET['format'] ?? 'pdf';
    
    try {
        // Ensure reports directory exists
        $reports_dir = 'reports/';
        if (!file_exists($reports_dir)) {
            mkdir($reports_dir, 0777, true);
        }
        
        // Map report type to ENUM values
        $report_type_enum = 'PERSONAL';
        if ($report_type == 'system') $report_type_enum = 'SYSTEM';
        if ($report_type == 'regulatory') $report_type_enum = 'REGULATORY';
        
        // Log report generation
        $log_query = "INSERT INTO reports (user_id, report_type, file_path) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($log_query);
        
        if ($stmt) {
            $file_path = "reports/user_{$user_id}_" . date('Y-m-d') . ".$format";
            $stmt->bind_param("iss", $user_id, $report_type_enum, $file_path);
            $stmt->execute();
            $stmt->close();
            
            // Log to audit_logs
            $audit_query = "INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)";
            $audit_stmt = $conn->prepare($audit_query);
            if ($audit_stmt) {
                $action_type = 'GENERATE_REPORT';
                $action_desc = "Generated $report_type report in $format format";
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $audit_stmt->bind_param("isss", $user_id, $action_type, $action_desc, $ip);
                $audit_stmt->execute();
                $audit_stmt->close();
            }
        }
        
        header("Location: generate_report.php?type=$report_type&format=$format&plan=basic");
        exit();
        
    } catch (Exception $e) {
        error_log("Report generation error: " . $e->getMessage());
        die("Error generating report. Please try again.");
    }
}

// Get unread notifications count
$notif_count = $unread;

// Determine plan display name
$plan_display_name = 'BASIC'; // Always show as BASIC plan
$plan_price = 29.00; // Basic plan price
$plan_features = [
    'report_download' => true, // Basic plan has report download
    'advanced_reports' => false, // Basic doesn't have advanced reports
    'compliance_module' => false // Basic doesn't have compliance
];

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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Basic Plan Dashboard - ExpenseTrack</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
            --primary: #2d6a4f;
            --primary-dark: #1e4f3a;
            --secondary: #40916c;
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

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        .logo h1 {
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        /* Basic Plan Banner */
        .plan-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.5s ease;
        }

        .plan-banner .plan-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .plan-badge {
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

        .user-profile-sidebar {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            margin-bottom: 2rem;
            background: #f8fafc;
            border-radius: 12px;
        }

        .user-profile-sidebar img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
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

        .page-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .page-header p {
            color: var(--gray);
        }

        .date-range {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: white;
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-top: 1rem;
        }

        .date-range i {
            color: var(--primary);
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .welcome-banner h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .welcome-banner p {
            opacity: 0.95;
        }

        .welcome-banner .btn {
            background: white;
            color: var(--primary);
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }

        .welcome-banner .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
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
            background: rgba(45, 106, 79, 0.1);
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

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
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
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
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

        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        /* Budget Health Card */
        .budget-health {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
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
            display: flex;
            align-items: center;
            gap: 0.5rem;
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

        .filter-select {
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            outline: none;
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

        .category-badge {
            background: #e0e6f5;
            color: var(--primary);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .amount {
            font-weight: 600;
            color: var(--dark);
        }

        .source-badge {
            background: #e8f5e9;
            color: var(--primary);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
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

        .expense-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.3rem;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .btn-icon:hover {
            background: #f0f4ff;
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

        .close {
            float: right;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }

        .close:hover {
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1.5rem;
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
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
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

        /* Footer */
        .footer {
            background: var(--primary);
            color: #e2e8f0;
            padding: 2rem 2rem 1rem;
            margin-top: 2rem;
        }

        .footer-bottom {
            text-align: center;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            z-index: 2000;
            border-left: 4px solid;
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Loading spinner */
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
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header>
        <div class="logo" onclick="window.location.href='basic_plan_dashboard.php'">
            <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAKcAAACUCAMAAADBJsndAAAAllBMVEX///8AAAA5m1Pq6urJycn6+vrNzc0RERFMTEzDw8NISEhSUlIdHR3k5OQymU6qqqpYWFjW1tZwcHB9fX0XFxfz8/OysrK7u7ve3t4pKSnu9vCFhYX3+/hfX1+Ojo7Y6dzh7uSgoKAhlEOWlpY5OTnD3sms0LRkrXZWqGtMo2JBQUG1176fzKpxs4GIv5YOkDl8uIsAiyzq6MsmAAAJN0lEQVR4nO2ca5eiuhKGIwiKCiqIAoIgXhAv6P7/f+5UVQABtWfv6R5gzuL9MEJwyTO5VFWSSjPWqVOnTj8qU1l7M30pNs3xC61mPdJw1TTJl1J6uaZNs3whefDk7ClN03zWuoDZ85qm+ShxVOS0raZ5PknulbRsmueTlmXOXdM8n7RqJaekmJWSeQlz0BYTKhtquUAcl8ZRa3zSdD8vF2yLnJtmoEq6JPSh9zaltpf0J+ZQaoSsJOd2P+CnuO/ppSoVc1CvDdbT17TIwQuwRPa2+ERanqlvTp+1WekbdSoJhZBaXjIAarwqjRhRtdRCm0+3rCm5miAImo+XFjXy+HPMMR00F49cQ+Q80bXBbaXXf/tNadfrNdZRnVhAhRe8UbOBo7/hEb1eb9SYGT1qggYtrz1cVjRF512VdO4hf9Vr1aUg1rQTNT3ZJuUZG9vj7TwfQZLiTbBw3ZQdPQGiz06aEN6Ip2DbkVXfbJer6dprOrq7cpt0gJYPachXoqSKbLkZTOycMXRM9wYV+qCixVec52aGEdSmJlA1YoVyG7r7itNogtLF4aMd+TX0UO2KV9ZXnE1YTz/CTpmkd0eoWvLykvEZc187pOsnd2zqJC9AY08NL08+ctYdhPrHh4AmM0zcvAyjEWr4chxfUk3O3QU5/iU5gQfCygwPhYcwkrSIrvRPmHv1/e/+NGYSC9r9HoYYIAHqzS8+daC73ikMnX7iNGpyRu5BIESKO+KLU36aACdV8PwTZ32LYb6WgV6d6jOw+byDSh8w7RpjeT/C8SMcM0rn6B/SXupDXyAfzz4M+HGdMYhzQ9Ao4zzchTsfPcyNs2h59p6z3hUR94Hm/cRBA3BD12zUw0CKqfjDgK/Zt7tJmIXF7Hi/RkfmcOgkTC39+i3mrE7IvozBUe7Xr/ckEW6niCYdx4xz+5azxtBT1cm4uOTZAyjw4xBMPoT02PaHMA3ql+8wx7U1u7qh2HJtsgBAtRu2vJ8kV+1wvGPtBndB+8xZ1yiSpuf0jRBEOhjGXdInj9ONPGjO+c4h1bTuLU7t5zt1YAK/ycf8JbmFPB4BTt7umzec9UTIkrLWh8+Xbrj3wQp1o3/iiE/ec853EWhtEbKkyrsMdbDFsINbdd8PnISGuX9Px7v3iqnXhck119PmX4KrT8OOXDDe4wAv9q+9s0bXHhDDnDeqrbJHqD1KX4Dp0gld+Js4pMZA3r3FV1qa2dKbt8wHrFLQBODk6tUXzEWN1XkItTA+IqmC7TpScc5eaviTxuO616WGGqfDTkwzjRNGdBYGRFN20dJJcfoNQbjTMHoZ7jXudWDl0WwjjIBFBAt5hmCpOI/DCVKIt+ZLWFfjpvYV/TgF85qG3RRc4xwKb4UOmmh85Uaphsk1riVCrB6fQBBxhOH94WBMtAGDGT85IRQlr2lWo886d4oDPwgcxwkC/wBT938gBJGMEWOaFuRfuYR8PaSyTdxkKsMhin0mDecQGedTYzdOR1W1d64bwwT514DN+zA7yg3T5a5RJ6hOio1m9zVdYII4NOd0YoFi0OrcyGvBfiGGoRlnovE5sTIoYza1bVCWe0s5weTH2FXNURmzLZvZPKADV5SuiZUj5H1bMNkxwH/BdIbUOcuefdyORkcdcIjDZIl7IrUUeJ7rWUX8V3LQoSdheArwrtTqdcZy/0rJXYsoHCntdLRkpOfCVZxi/Jxq1zJMFt353I0VMSdtSQLK5McChfClKGmybltlHoVHQBfz51R4YLQthdJNbj6P55XnYolntcKjFxRwI88kJTebttGG/J+K0lDeyldlh9u2mcynpF1WmWu5Nd68KskiD2SPvF17a5KJS6M3GRu7pSy2begUJS5XsiW2GrFTp07fktVaY16W1Nmh35MpP9XCIChX4YxTT29xY/cLnHXlyfyO/irOiYeabdvOOZZMVIsxOWetKR2/J16fTVP8WuX67CsgnFuYeNGHOSZIZKvderfKeoUJd5spn4DI8Fhlyma9zY5PiUt82ud38+kanvxIdyLOxRg0HCps2VssFhPw7cZgsegtmThZLOwtrYEM0vVDZURL3hM82yN5g8XAMLBgsadlhyWf4S8wm0XSaSdsMfqJHZuiXVoyiSZsM5MWkdZQO8VleBtPSdATKrVlJpU2Z5RCZstaYuoo/+oPZNOXOfn60YCyBLBKSpy449bHgl2fzvGcM879OXVnlFXvTTfDnsx/yVv1adr//fWyCieTsixZWn/lnJ5lTVNHgC/HZIA+/k9kvtm1NXn9j1QJq3CKE2nukG01PRHw/VOyxHmW+yCFYk41TQuiKiBOcvsUByws7HEzHZyCTcDISSkhY85JPZmvl+ClDV/U6fe+3fCv9nNFvZ9nUBAnJaKJ+LpBObNKJ05KrNKJk/V59r+9FivJI98Ou1/tJ1/W5psYyMlPZNIpYs45Js3Gw90LJ5unreFJWOF2+s3x+dsrpSmnhKKCLMmLWpvqk7IpqN0n8wV1SxRlssyyms84oTl06tPzZ7f8kdXcPm8nA4XH8Fb5uY1dxjnZiWafmtEzsR8Ogcc0vK34yimjVaV8DIWqHi3naqy/P/b13zlTQVxHmPZqnI6k1C7ZNqeXuYGE5iRzblU54X6/3tKzPv2XeufZPm+Sn+NkMr1jyVT6nJft5wQHVGHvSK/Wp/hMDByKTH6OJPv7S+RlTvppHP30xqFE42iUwpL7ex7rWJsVzrP4NAc49p5b9D/Q7vNhrvNuucdPnM6Zxmg4HK1MRJyu9pPJZJTmyUrTM9zZM3y3pI+GZ8LfnIcjXWSKN8GH6em+uW7D3Xnz5+eH1O4AolrFTUzLsj6OYdEqnjfFuz/Jl79n0Gv339pI1XH+rP4aTnsxGfwFnBIuO/0lS4ydOnX6llzfxwyBwHf4Hc8WoDLHYYFD38AbP2gSk/m3+OEw9xFhZi3z6USKe4xPPmOXq4/pqsEpCjBRNDr+4qf+rBxMrHJPF4RhSYQHKHx+FuESU0JgQInhh+Rxcz//yp+Xixn+7o2SbVwtwRPlfnp8JqZcyyBOkFMQgiYxmYPvd+MDMl2jQ3Kj07KYsn59HJA60LCqL49H1DAoxrwOneDDHDuCCQKJEm2x0A0C/DMDLgsabfdOnTp16tSpU6dOnTp1+r/R/wASXKxd+d0YewAAAABJRU5ErkJggg==" alt="ExpenseTrack" width="40" height="40">
            <h1>ExpenseTrack</h1>
        </div>

        <div class="header-actions">
            <!-- Notifications -->
            <div class="notification-container">
                <button class="notification-bell" onclick="toggleNotifications()" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <?php if($notif_count > 0): ?>
                        <span class="notification-count" id="notificationCount"><?php echo $notif_count; ?></span>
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
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_data['username'] ?? 'User'); ?>&background=2d6a4f&color=fff&size=128" 
                         alt="Profile" class="avatar">
                    <span><?php echo htmlspecialchars($user_data['username'] ?? 'User'); ?> <i class="fas fa-chevron-down"></i></span>
                </button>
                
                <div class="dropdown-content" id="profileMenu">
                    <div class="profile-info">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_data['username'] ?? 'User'); ?>&background=2d6a4f&color=fff&size=128" 
                             class="avatar-large">
                        <div>
                            <strong><?php echo htmlspecialchars($user_data['username'] ?? 'User'); ?></strong>
                            <span><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></span>
                            <span style="font-size:0.8rem; margin-top:0.25rem;">
                                <i class="fas fa-crown" style="color:gold;"></i> 
                                BASIC Plan - $29/month
                            </span>
                        </div>
                    </div>
                    <a href="profile.php"><i class="fas fa-user"></i> Profile Settings</a>
                    <a href="#" onclick="showBudgetModal()"><i class="fas fa-chart-pie"></i> Budget Planner</a>
                    <a href="basic_plan_dashboard.php?page=reports"><i class="fas fa-file-alt"></i> Reports</a>
                    <a href="help.php"><i class="fas fa-question-circle"></i> Help & Support</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Basic Plan Banner -->
    <div class="plan-banner">
        <div class="plan-info">
            <i class="fas fa-crown"></i>
            <span>You're on the BASIC Plan</span>
            <span class="plan-badge">
                $29/month · Unlimited Reports
            </span>
        </div>
        <button class="upgrade-btn" onclick="window.location.href='pricing.php'">
            Upgrade to Pro <i class="fas fa-arrow-right"></i>
        </button>
    </div>

    <!-- Main Container -->
    <div class="container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="user-profile-sidebar">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_data['username'] ?? 'User'); ?>&background=2d6a4f&color=fff&size=128" 
                     alt="User Avatar">
                <div class="user-info">
                    <span style="font-weight:600;"><?php echo htmlspecialchars($user_data['username'] ?? 'User'); ?></span>
                    <span style="font-size:0.85rem; color:var(--gray);">
                        <i class="fas fa-crown"></i> BASIC Plan
                    </span>
                </div>
            </div>
            
            <a href="basic_plan_dashboard.php" class="<?php echo (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="basic_plan_dashboard.php?page=expenses" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'expenses') ? 'active' : ''; ?>">
                <i class="fas fa-receipt"></i> Expenses
            </a>
            <a href="basic_plan_dashboard.php?page=transactions" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'transactions') ? 'active' : ''; ?>">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="#" onclick="showBudgetModal()">
                <i class="fas fa-wallet"></i> Budget Planner
            </a>
            <a href="basic_plan_dashboard.php?page=insights" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'insights') ? 'active' : ''; ?>">
                <i class="fas fa-lightbulb"></i> Insights
            </a>
            <a href="basic_plan_dashboard.php?page=reports" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> Reports
            </a>
            <a href="basic_plan_dashboard.php?page=categories" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'categories') ? 'active' : ''; ?>">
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
                    <h1>Welcome back, <?php echo htmlspecialchars($user_data['username'] ?? 'User'); ?>! 👋</h1>
                    <p>Here's your financial overview for today, <?php echo date('F j, Y'); ?></p>
                    <div class="date-range">
                        <i class="fa-regular fa-calendar"></i>
                        <span><?php echo date('F Y'); ?></span>
                    </div>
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

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Monthly Expenses</h3>
                            <div class="stat-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                        <div class="stat-value">$<?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <div class="stat-label">This month</div>
                        <div class="stat-trend">
                            <span class="trend-up">
                                <i class="fas fa-arrow-up"></i> <?php echo $stats['total_transactions']; ?> transactions
                            </span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Total Expenses</h3>
                            <div class="stat-icon">
                                <i class="fas fa-calendar"></i>
                            </div>
                        </div>
                        <div class="stat-value">$<?php echo number_format($stats['total_expenses'], 2); ?></div>
                        <div class="stat-label">Lifetime total</div>
                        <div class="stat-trend">
                            <?php 
                            $avg_daily = $stats['total_expenses'] / max(1, date('z') + 1);
                            ?>
                            <span>Avg. $<?php echo number_format($avg_daily, 0); ?>/day</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <h3>Today's Spend</h3>
                            <div class="stat-icon">
                                <i class="fas fa-sun"></i>
                            </div>
                        </div>
                        <div class="stat-value">$<?php echo number_format($stats['daily_expenses'], 2); ?></div>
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
                        <div class="stat-value">$<?php echo number_format($stats['average_expense'], 2); ?></div>
                        <div class="stat-label">Per transaction</div>
                        <div class="stat-trend">
                            <span>Highest: $<?php echo number_format($stats['highest_expense'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openModal('expenseModal')" id="addExpenseBtn">
                        <i class="fas fa-plus-circle"></i> Add Expense
                    </button>
                    <button class="btn btn-success" onclick="syncTransactions('MPESA')" id="syncMpesaBtn">
                        <i class="fas fa-sync"></i> Sync MPESA
                    </button>
                    <button class="btn btn-info" onclick="syncTransactions('BANK')" id="syncBankBtn">
                        <i class="fas fa-university"></i> Sync Bank
                    </button>
                    <button class="btn btn-outline" onclick="window.location.href='basic_plan_dashboard.php?page=reports'">
                        <i class="fas fa-file-alt"></i> View Reports
                    </button>
                </div>

                <!-- Budget Health Card -->
                <?php if($monthly_budget > 0): ?>
                    <div class="budget-health">
                        <div class="budget-header">
                            <h3><i class="fas fa-heartbeat" style="color:var(--danger);"></i> Budget Health</h3>
                            <button class="btn btn-primary btn-sm" onclick="showBudgetModal()">
                                <i class="fas fa-edit"></i> Edit Budget
                            </button>
                        </div>
                        
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo min($budget_used_percent, 100); ?>%;"></div>
                        </div>
                        
                        <div class="budget-stats">
                            <div class="budget-stat">
                                <div class="label">Monthly Budget</div>
                                <div class="value">$<?php echo number_format($monthly_budget, 2); ?></div>
                            </div>
                            <div class="budget-stat">
                                <div class="label">Spent So Far</div>
                                <div class="value">$<?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                            </div>
                            <div class="budget-stat">
                                <div class="label">Remaining</div>
                                <div class="value">$<?php echo number_format(max(0, $monthly_budget - $stats['monthly_expenses']), 2); ?></div>
                            </div>
                        </div>
                        
                        <?php if($monthly_income > 0): ?>
                            <div style="margin-top:1rem; padding:1rem; background:#f8fafc; border-radius:8px;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                                    <span>Savings Rate</span>
                                    <span><strong><?php echo number_format($savings_rate, 1); ?>%</strong></span>
                                </div>
                                <div class="progress-bar" style="height:5px;">
                                    <div class="progress-fill" style="width: <?php echo max(0, min($savings_rate, 100)); ?>%; background:var(--success);"></div>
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
                                <div class="insight-value">$<?php echo number_format($stats['essential_spending'], 2); ?></div>
                            </div>
                            <div>
                                <div style="font-size:0.9rem; color:var(--gray);">Discretionary</div>
                                <div class="insight-value">$<?php echo number_format($stats['discretionary_spending'], 2); ?></div>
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
                        <ul class="category-list">
                            <?php 
                            mysqli_data_seek($categoryResult, 0);
                            $colors = ['#2d6a4f', '#40916c', '#52b788', '#74c69d', '#95d5b2'];
                            $cat_count = 0;
                            while($cat = $categoryResult->fetch_assoc()): 
                                if($cat_count++ >= 5) break;
                            ?>
                                <li class="category-item">
                                    <span class="category-name">
                                        <span class="color-dot" style="background:<?php echo $colors[$cat_count % count($colors)]; ?>;"></span>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </span>
                                    <span class="category-amount">$<?php echo number_format($cat['total'], 2); ?></span>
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
                        <h3><i class="fas fa-list"></i> Recent Expenses</h3>
                        <div style="display:flex; gap:1rem;">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchExpense" placeholder="Search expenses..." onkeyup="searchExpenses()">
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="window.location.href='basic_plan_dashboard.php?page=expenses'">
                                View All
                            </button>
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
                            <?php if($expenses && $expenses->num_rows > 0): ?>
                                <?php while($exp = $expenses->fetch_assoc()): ?>
                                    <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                        <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                        <td>
                                            <span class="category-badge">
                                                <?php echo htmlspecialchars($exp['category_name'] ?? 'Uncategorized'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td class="amount">$<?php echo number_format($exp['amount'], 2); ?></td>
                                        <td>
                                            <span class="source-badge">
                                                <?php echo $exp['source']; ?>
                                            </span>
                                        </td>
                                        <td class="expense-actions">
                                            <button class="btn-icon" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)">
                                                <i class="fas fa-trash" style="color:var(--danger);"></i>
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
                    <h1>Transaction History</h1>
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
                            <?php if($recent_transactions && $recent_transactions->num_rows > 0): ?>
                                <?php while($trans = $recent_transactions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                        <td><?php echo $trans['reference_code']; ?></td>
                                        <td class="amount">$<?php echo number_format($trans['amount'], 2); ?></td>
                                        <td>
                                            <span class="source-badge">
                                                <?php echo $trans['source']; ?>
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
                    <h1>Spending Insights</h1>
                    <p>Deep dive into your spending patterns</p>
                </div>

                <div class="insights-section" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="insight-card">
                        <h3>Daily Average</h3>
                        <div class="insight-value">$<?php echo number_format($stats['average_expense'], 2); ?></div>
                        <p>You spend an average of $<?php echo number_format($stats['average_expense'], 2); ?> per transaction</p>
                    </div>

                    <div class="insight-card">
                        <h3>Monthly Average</h3>
                        <div class="insight-value">$<?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <p>You've spent $<?php echo number_format($stats['monthly_expenses'], 2); ?> this month</p>
                    </div>

                    <div class="insight-card">
                        <h3>Highest Expense</h3>
                        <div class="insight-value">$<?php echo number_format($stats['highest_expense'], 2); ?></div>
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
                // Reports Page
            ?>
                <div class="page-header">
                    <h1>Financial Reports</h1>
                    <p>Generate and download detailed reports</p>
                </div>

                <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="stat-card" onclick="window.location.href='basic_plan_dashboard.php?generate_report=true&report_type=monthly&format=pdf'" style="cursor:pointer;">
                        <div class="stat-header">
                            <h3>Monthly Report</h3>
                            <div class="stat-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                        </div>
                        <div class="stat-value">PDF</div>
                        <div class="stat-label">Download as PDF</div>
                    </div>

                    <div class="stat-card" onclick="window.location.href='basic_plan_dashboard.php?generate_report=true&report_type=monthly&format=csv'" style="cursor:pointer;">
                        <div class="stat-header">
                            <h3>CSV Export</h3>
                            <div class="stat-icon">
                                <i class="fas fa-file-csv"></i>
                            </div>
                        </div>
                        <div class="stat-value">CSV</div>
                        <div class="stat-label">Export to Excel</div>
                    </div>

                    <div class="stat-card" onclick="window.print()" style="cursor:pointer;">
                        <div class="stat-header">
                            <h3>Print Report</h3>
                            <div class="stat-icon">
                                <i class="fas fa-print"></i>
                            </div>
                        </div>
                        <div class="stat-value">Print</div>
                        <div class="stat-label">Print report</div>
                    </div>
                </div>
            <?php
            } elseif($page == 'categories') {
                // Categories Page
            ?>
                <div class="page-header">
                    <h1>Expense Categories</h1>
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
                            $colors = ['#2d6a4f', '#40916c', '#52b788', '#74c69d', '#95d5b2'];
                            $cat_index = 0;
                            while($cat = $categoryResult->fetch_assoc()): 
                                $cat_count_query = "SELECT COUNT(*) as count FROM expenses WHERE category_id = (SELECT category_id FROM categories WHERE name = '{$cat['category']}' AND user_id = $user_id)";
                                $cat_count_result = $conn->query($cat_count_query);
                                $cat_count = $cat_count_result->fetch_assoc()['count'] ?? 0;
                            ?>
                                <tr>
                                    <td>
                                        <span style="display:flex; align-items:center; gap:0.5rem;">
                                            <span class="color-dot" style="background:<?php echo $colors[$cat_index % count($colors)]; ?>;"></span>
                                            <?php echo htmlspecialchars($cat['category']); ?>
                                        </span>
                                    </td>
                                    <td class="amount">$<?php echo number_format($cat['total'], 2); ?></td>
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
            } elseif($page == 'expenses') {
                // All Expenses Page
            ?>
                <div class="page-header">
                    <h1>All Expenses</h1>
                    <p>View and manage all your expenses</p>
                </div>

                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openModal('expenseModal')">
                        <i class="fas fa-plus-circle"></i> Add Expense
                    </button>
                </div>

                <div class="table-container">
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
                        <tbody>
                            <?php 
                            $all_expenses_query = "SELECT e.*, c.name as category_name 
                                                  FROM expenses e 
                                                  LEFT JOIN categories c ON e.category_id = c.category_id 
                                                  WHERE e.user_id = ? 
                                                  ORDER BY e.expense_date DESC";
                            $stmt = $conn->prepare($all_expenses_query);
                            $stmt->bind_param("i", $user_id);
                            $stmt->execute();
                            $all_expenses = $stmt->get_result();
                            
                            if($all_expenses && $all_expenses->num_rows > 0): 
                                while($exp = $all_expenses->fetch_assoc()): 
                            ?>
                                <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                    <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                    <td>
                                        <span class="category-badge">
                                            <?php echo htmlspecialchars($exp['category_name'] ?? 'Uncategorized'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                    <td class="amount">$<?php echo number_format($exp['amount'], 2); ?></td>
                                    <td>
                                        <span class="source-badge">
                                            <?php echo $exp['source']; ?>
                                        </span>
                                    </td>
                                    <td class="expense-actions">
                                        <button class="btn-icon" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)">
                                            <i class="fas fa-trash" style="color:var(--danger);"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php 
                                endwhile; 
                            else: 
                            ?>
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
            }
            ?>
        </main>
    </div>

    <!-- Add Expense Modal -->
    <div class="modal" id="expenseModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('expenseModal')">&times;</span>
            <h2><i class="fas fa-plus-circle"></i> Add New Expense</h2>
            
            <form id="expenseForm" onsubmit="submitExpense(event)">
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" id="expenseDate" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <select id="expenseCategory" required>
                        <option value="">Select Category</option>
                        <?php 
                        if ($categories && $categories->num_rows > 0) {
                            mysqli_data_seek($categories, 0);
                            while($cat = $categories->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php 
                            endwhile; 
                        } else {
                            // Default categories
                            echo '<option value="1">Food & Dining</option>';
                            echo '<option value="2">Transportation</option>';
                            echo '<option value="3">Shopping</option>';
                            echo '<option value="4">Utilities</option>';
                            echo '<option value="5">Entertainment</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" id="expenseDesc" placeholder="e.g., Grocery shopping" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Amount ($)</label>
                        <input type="number" id="expenseAmount" step="0.01" min="0" placeholder="0.00" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Source</label>
                        <select id="expenseSource">
                            <option value="MANUAL">Manual Entry</option>
                            <option value="BANK_SYNC">Bank Sync</option>
                            <option value="MPESA_SYNC">M-Pesa</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Receipt (Optional)</label>
                    <input type="file" id="expenseReceipt" accept="image/*,.pdf">
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeModal('expenseModal')">Cancel</button>
                    <button type="submit" id="submitExpenseBtn">Add Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Budget Settings Modal -->
    <div class="modal" id="budgetModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('budgetModal')">&times;</span>
            <h2><i class="fas fa-wallet"></i> Set Your Budget</h2>
            
            <form id="budgetForm" onsubmit="updateBudget(event)">
                <div class="form-group">
                    <label>Monthly Income ($)</label>
                    <input type="number" id="monthlyIncome" step="0.01" min="0" value="<?php echo $monthly_income; ?>" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label>Monthly Budget ($)</label>
                    <input type="number" id="monthlyBudget" step="0.01" min="0" value="<?php echo $monthly_budget; ?>" placeholder="0.00" required>
                </div>
                
                <div class="form-group">
                    <label>Alert Threshold (%)</label>
                    <input type="number" id="alertThreshold" min="1" max="100" value="<?php echo $alert_threshold; ?>" required>
                    <small style="color:var(--gray);">Get notified when you reach this percentage of your budget</small>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeModal('budgetModal')">Cancel</button>
                    <button type="submit" id="saveBudgetBtn">Save Budget</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> ExpenseTrack. All rights reserved. | Basic Plan - $29/month</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        // Chart data
        const trendLabels = <?php echo json_encode($trend_labels); ?>;
        const trendData = <?php echo json_encode($trend_daily_data); ?>;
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
                            label: 'Daily Spending ($)',
                            data: trendData,
                            borderColor: '#2d6a4f',
                            backgroundColor: 'rgba(45, 106, 79, 0.1)',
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
                                        return '$' + value.toLocaleString();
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
                                '#2d6a4f', '#40916c', '#52b788', '#74c69d', 
                                '#95d5b2', '#b7e4c7', '#d8f3dc', '#004aad'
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
                            label: 'Average Spending ($)',
                            data: daySpending,
                            backgroundColor: '#52b788',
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
                                        return '$' + value.toLocaleString();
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
                            label: 'Spending ($)',
                            data: [<?php echo $stats['essential_spending']; ?>, <?php echo $stats['discretionary_spending']; ?>],
                            backgroundColor: ['#2d6a4f', '#ef476f']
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
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'mark_notification_read');
            formData.append('notification_id', id);
            
            fetch('basic_plan_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function markAllNotificationsRead() {
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'mark_all_notifications_read');
            
            fetch('basic_plan_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('All notifications marked as read');
                    if (data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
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

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Submit expense
        function submitExpense(event) {
            event.preventDefault();
            
            const formData = new FormData();
            formData.append('ajax_action', 'add_expense');
            formData.append('category_id', document.getElementById('expenseCategory').value);
            formData.append('amount', document.getElementById('expenseAmount').value);
            formData.append('description', document.getElementById('expenseDesc').value);
            formData.append('expense_date', document.getElementById('expenseDate').value);
            formData.append('source', document.getElementById('expenseSource').value);
            
            const receipt = document.getElementById('expenseReceipt').files[0];
            if (receipt) {
                formData.append('receipt', receipt);
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitExpenseBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Adding...';
            submitBtn.disabled = true;
            
            fetch('basic_plan_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Expense added successfully');
                    closeModal('expenseModal');
                    if (data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    toastr.error('Error adding expense: ' + (data.message || 'Unknown error'));
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                toastr.error('An error occurred');
                console.error(error);
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }

        // Update budget
        function updateBudget(event) {
            event.preventDefault();
            
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'update_budget');
            formData.append('monthly_income', document.getElementById('monthlyIncome').value);
            formData.append('monthly_budget', document.getElementById('monthlyBudget').value);
            formData.append('alert_threshold', document.getElementById('alertThreshold').value);
            
            // Show loading state
            const saveBtn = document.getElementById('saveBudgetBtn');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<span class="loading-spinner"></span> Saving...';
            saveBtn.disabled = true;
            
            fetch('basic_plan_dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success('Budget updated successfully');
                    closeModal('budgetModal');
                    if (data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    toastr.error('Error updating budget');
                    saveBtn.innerHTML = originalText;
                    saveBtn.disabled = false;
                }
            })
            .catch(error => {
                toastr.error('An error occurred');
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            });
        }

        // Delete expense
        function deleteExpense(id) {
            if (confirm('Are you sure you want to delete this expense?')) {
                const formData = new URLSearchParams();
                formData.append('ajax_action', 'delete_expense');
                formData.append('expense_id', id);
                
                fetch('basic_plan_dashboard.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success('Expense deleted');
                        if (data.reload) {
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            document.getElementById('expense-row-' + id)?.remove();
                        }
                    } else {
                        toastr.error('Error deleting expense');
                    }
                });
            }
        }

        // Sync transactions
        function syncTransactions(source) {
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'sync_transactions');
            formData.append('source', source);
            
            // Show loading on the button
            const btnId = source === 'MPESA' ? 'syncMpesaBtn' : 'syncBankBtn';
            const syncBtn = document.getElementById(btnId);
            const originalText = syncBtn.innerHTML;
            syncBtn.innerHTML = '<span class="loading-spinner"></span> Syncing...';
            syncBtn.disabled = true;
            
            fetch('basic_plan_dashboard.php', {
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
                    toastr.error('Error syncing transactions: ' + (data.message || 'Unknown error'));
                    syncBtn.innerHTML = originalText;
                    syncBtn.disabled = false;
                }
            })
            .catch(error => {
                toastr.error('An error occurred');
                syncBtn.innerHTML = originalText;
                syncBtn.disabled = false;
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

        // Show budget modal
        function showBudgetModal() {
            openModal('budgetModal');
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Alt + A to add expense
            if (e.altKey && e.key === 'a') {
                e.preventDefault();
                openModal('expenseModal');
            }
            // Alt + R to generate report
            if (e.altKey && e.key === 'r') {
                e.preventDefault();
                window.location.href = 'basic_plan_dashboard.php?generate_report=true&report_type=monthly&format=pdf';
            }
        });
    </script>
</body>

</html>
<?php 
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>