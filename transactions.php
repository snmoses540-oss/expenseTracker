<?php
session_start();
require_once 'dbconnect.php';
require_once 'mpesa_api.php';
require_once 'bank_api.php';
require_once 'notifications.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user details
$userQuery = "SELECT u.*, t.tier_name FROM users u LEFT JOIN subscription_tiers t ON u.tier_id = t.tier_id WHERE u.user_id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();

// Get unread notifications count
$unread = getUnreadCount($conn, $user_id);

// Get transactions with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$transactionsQuery = "SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($transactionsQuery);
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$transactionsResult = $stmt->get_result();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM transactions WHERE user_id = ?";
$stmt = $conn->prepare($countQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$countResult = $stmt->get_result();
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// Calculate transaction stats
$statsQuery = "SELECT 
    COUNT(*) as total_count,
    COALESCE(SUM(amount), 0) as total_amount,
    COALESCE(SUM(CASE WHEN source = 'MPESA' THEN amount ELSE 0 END), 0) as mpesa_total,
    COUNT(CASE WHEN source = 'MPESA' THEN 1 END) as mpesa_count,
    COALESCE(SUM(CASE WHEN source = 'BANK' THEN amount ELSE 0 END), 0) as bank_total,
    COUNT(CASE WHEN source = 'BANK' THEN 1 END) as bank_count,
    COALESCE(MAX(amount), 0) as highest_amount,
    COALESCE(AVG(amount), 0) as avg_amount
    FROM transactions WHERE user_id = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get categories for dropdown (comprehensive list)
$allCategories = [
    'Food & Dining', 'Groceries', 'Transportation', 'Shopping', 'Entertainment',
    'Utilities', 'Housing', 'Healthcare', 'Insurance', 'Education', 'Travel',
    'Business', 'Salary', 'Investment', 'Savings', 'Loan Payment', 'Credit Card',
    'Mobile Money', 'Bank Transfer', 'ATM Withdrawal', 'Online Shopping',
    'Subscription', 'Rent', 'Mortgage', 'Property Tax', 'Vehicle Maintenance',
    'Fuel', 'Parking', 'Toll', 'Public Transport', 'Ride Sharing', 'Taxi',
    'Restaurant', 'Cafe', 'Fast Food', 'Bar', 'Delivery', 'Pharmacy',
    'Doctor', 'Dentist', 'Hospital', 'Veterinary', 'Gym', 'Sports',
    'Hobbies', 'Gaming', 'Streaming', 'Music', 'Books', 'Courses',
    'Charity', 'Gifts', 'Donations', 'Personal Care', 'Beauty', 'Spa',
    'Clothing', 'Electronics', 'Furniture', 'Home Decor', 'Garden', 'Pets',
    'Childcare', 'Elder Care', 'Legal', 'Accounting', 'Consulting',
    'Marketing', 'Advertising', 'Software', 'Hardware', 'Office Supplies',
    'Equipment', 'Maintenance', 'Repair', 'Cleaning', 'Security',
    'Internet', 'Phone', 'TV', 'Streaming Service', 'Cloud Service',
    'Domain', 'Hosting', 'Email', 'Software License', 'App Purchase',
    'Government Fee', 'License', 'Permit', 'Tax', 'Fine', 'Penalty',
    'Refund', 'Reimbursement', 'Cashback', 'Bonus', 'Commission',
    'Dividend', 'Interest', 'Royalty', 'Rental Income', 'Business Income',
    'Freelance', 'Contract Work', 'Consulting Income', 'Other'
];

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'sync_mpesa') {
        $mpesa = new MpesaAPI();
        $phone = $_POST['phone'] ?? $user['phone'] ?? '254700000000';
        
        // Simulate fetching transactions
        $transactions = $mpesa->simulateTransaction($phone, 0);
        
        $count = 0;
        foreach ($transactions as $trans) {
            // Check if transaction already exists
            $checkStmt = $conn->prepare("SELECT transaction_id FROM transactions WHERE reference_code = ? AND user_id = ?");
            $checkStmt->bind_param("si", $trans['reference_code'], $user_id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows == 0) {
                $insertStmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced, category) VALUES (?, ?, ?, ?, 'MPESA', 1, ?)");
                $category = 'Mobile Money';
                $insertStmt->bind_param("isdss", $user_id, $trans['reference_code'], $trans['amount'], $trans['transaction_date'], $category);
                if ($insertStmt->execute()) {
                    $count++;
                }
            }
        }
        
        if ($count > 0) {
            createNotification($conn, $user_id, "$count new M-PESA transactions synced successfully.");
            $response = ['success' => true, 'message' => "$count M-PESA transactions synced", 'reload' => true];
        } else {
            $response = ['success' => true, 'message' => "No new M-PESA transactions found"];
        }
    }
    
    if ($_POST['action'] == 'sync_bank') {
        $bank = new BankAPI();
        $account = $_POST['account'] ?? '1234567890';
        
        // Simulate fetching bank transactions
        $transactions = $bank->fetchTransactions($account, 30);
        
        $count = 0;
        foreach ($transactions as $trans) {
            // Check if transaction already exists
            $checkStmt = $conn->prepare("SELECT transaction_id FROM transactions WHERE reference_code = ? AND user_id = ?");
            $checkStmt->bind_param("si", $trans['reference_code'], $user_id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows == 0) {
                $insertStmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced, category) VALUES (?, ?, ?, ?, 'BANK', 1, ?)");
                $category = $trans['type'] == 'credit' ? 'Income' : 'Bank Transfer';
                $insertStmt->bind_param("isdss", $user_id, $trans['reference_code'], $trans['amount'], $trans['transaction_date'], $category);
                if ($insertStmt->execute()) {
                    $count++;
                }
            }
        }
        
        if ($count > 0) {
            createNotification($conn, $user_id, "$count new BANK transactions synced successfully.");
            $response = ['success' => true, 'message' => "$count BANK transactions synced", 'reload' => true];
        } else {
            $response = ['success' => true, 'message' => "No new BANK transactions found"];
        }
    }
    
    if ($_POST['action'] == 'add_income') {
        $amount = floatval($_POST['amount']);
        $description = $conn->real_escape_string($_POST['description']);
        $source = $conn->real_escape_string($_POST['source']);
        $reference = 'INC_' . time() . '_' . rand(1000, 9999);
        
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced, category) VALUES (?, ?, ?, NOW(), ?, 1, 'Income')");
        $stmt->bind_param("isds", $user_id, $reference, $amount, $source);
        
        if ($stmt->execute()) {
            createNotification($conn, $user_id, "Income of KES " . number_format($amount, 2) . " added successfully.");
            $response = ['success' => true, 'message' => 'Income added successfully', 'reload' => true];
        } else {
            $response = ['message' => 'Error adding income'];
        }
    }
    
    if ($_POST['action'] == 'update_category') {
        $transaction_id = (int)$_POST['transaction_id'];
        $category = $conn->real_escape_string($_POST['category']);
        
        $stmt = $conn->prepare("UPDATE transactions SET category = ? WHERE transaction_id = ? AND user_id = ?");
        $stmt->bind_param("sii", $category, $transaction_id, $user_id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Category updated'];
        } else {
            $response = ['message' => 'Error updating category'];
        }
    }
    
    if ($_POST['action'] == 'export_csv') {
        $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $filename = 'transactions_' . date('Y-m-d') . '.csv';
        
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        
        fputcsv($output, ['Date', 'Reference', 'Amount (KES)', 'Source', 'Status', 'Category']);
        
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['transaction_date'],
                $row['reference_code'],
                $row['amount'],
                $row['source'],
                $row['synced'] ? 'Synced' : 'Pending',
                $row['category'] ?? 'Uncategorized'
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        $response = [
            'success' => true,
            'csv' => base64_encode($csv),
            'filename' => $filename
        ];
    }
    
    if ($_POST['action'] == 'export_pdf') {
        // Generate PDF-friendly HTML
        $html = '<html><head><style>
            body { font-family: Arial, sans-serif; }
            h1 { color: #4361ee; }
            table { border-collapse: collapse; width: 100%; margin-top: 20px; }
            th { background: #4361ee; color: white; padding: 10px; text-align: left; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .header { display: flex; justify-content: space-between; margin-bottom: 20px; }
            .stats { background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        </style></head><body>';
        
        $html .= '<h1>Transaction Report</h1>';
        $html .= '<div class="header">';
        $html .= '<p>Generated: ' . date('Y-m-d H:i:s') . '</p>';
        $html .= '<p>User: ' . htmlspecialchars($user['username']) . '</p>';
        $html .= '</div>';
        
        $html .= '<div class="stats">';
        $html .= '<h3>Summary</h3>';
        $html .= '<p>Total Transactions: ' . $stats['total_count'] . '</p>';
        $html .= '<p>Total Amount: KES ' . number_format($stats['total_amount'], 2) . '</p>';
        $html .= '<p>M-PESA Total: KES ' . number_format($stats['mpesa_total'], 2) . ' (' . $stats['mpesa_count'] . ' transactions)</p>';
        $html .= '<p>Bank Total: KES ' . number_format($stats['bank_total'], 2) . ' (' . $stats['bank_count'] . ' transactions)</p>';
        $html .= '<p>Average Transaction: KES ' . number_format($stats['avg_amount'], 2) . '</p>';
        $html .= '</div>';
        
        $html .= '<table>';
        $html .= '<thead><tr><th>Date</th><th>Reference</th><th>Amount</th><th>Source</th><th>Category</th></tr></thead><tbody>';
        
        $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC LIMIT 500");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $html .= '<tr>';
            $html .= '<td>' . date('Y-m-d H:i', strtotime($row['transaction_date'])) . '</td>';
            $html .= '<td>' . $row['reference_code'] . '</td>';
            $html .= '<td>KES ' . number_format($row['amount'], 2) . '</td>';
            $html .= '<td>' . $row['source'] . '</td>';
            $html .= '<td>' . ($row['category'] ?? 'Uncategorized') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table></body></html>';
        
        $response = [
            'success' => true,
            'html' => base64_encode($html)
        ];
    }
    
    echo json_encode($response);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions - Expense Tracker</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #4895ef;
            --secondary: #7209b7;
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --info: #4cc9f0;
            --dark: #1e293b;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: var(--dark);
        }

        /* Header */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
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
            height: 45px;
            width: auto;
            transition: transform 0.3s;
        }

        .logo img:hover {
            transform: scale(1.05);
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
            transition: color 0.3s;
        }

        .notification-bell:hover {
            color: var(--primary);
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
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .notification-panel {
            position: absolute;
            right: 0;
            top: 50px;
            width: 350px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            display: none;
            z-index: 1000;
            max-height: 450px;
            overflow-y: auto;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .notification-panel.show {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notification-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            border-radius: 16px 16px 0 0;
        }

        .notification-header h4 {
            color: var(--dark);
            font-size: 1.1rem;
        }

        .notification-header small {
            color: var(--primary);
            cursor: pointer;
            font-weight: 500;
        }

        .notification-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-light);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            background: var(--light);
            transform: translateX(5px);
        }

        .notification-item.unread {
            background: #e8f0fe;
            border-left: 4px solid var(--primary);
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
            border-radius: 40px;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .profile-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .profile-btn span {
            color: var(--dark);
            font-weight: 500;
        }

        .dropdown-content {
            position: absolute;
            right: 0;
            top: 60px;
            width: 300px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            display: none;
            z-index: 1000;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .dropdown-content.show {
            display: block;
            animation: slideDown 0.3s ease;
        }

        .profile-info {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 1rem;
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
        }

        .avatar-large {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: 3px solid var(--primary-light);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.2);
        }

        .profile-info div {
            display: flex;
            flex-direction: column;
        }

        .profile-info strong {
            font-size: 1.2rem;
            color: var(--dark);
        }

        .profile-info span {
            font-size: 0.85rem;
            color: var(--gray);
            margin: 2px 0;
        }

        .plan-badge {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-block;
            margin-top: 0.3rem;
            font-weight: 600;
        }

        .dropdown-content a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1.5rem;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--gray-light);
        }

        .dropdown-content a:hover {
            background: var(--light);
            color: var(--primary);
            padding-left: 2rem;
        }

        .dropdown-content a i {
            width: 20px;
            color: var(--primary);
        }

        .dropdown-content .delete-account {
            color: var(--danger);
            border-bottom: none;
        }

        .dropdown-content .delete-account:hover {
            background: #fee2e2;
            color: var(--danger);
        }

        .dropdown-content .delete-account i {
            color: var(--danger);
        }

        /* Container */
        .container {
            display: flex;
            min-height: calc(100vh - 80px);
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 2rem 1rem;
            box-shadow: 2px 0 20px rgba(0,0,0,0.05);
            border-right: 1px solid rgba(255,255,255,0.2);
        }

        .sidebar .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            border-radius: 16px;
            border: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .sidebar .user-profile img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid var(--primary-light);
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1rem;
            color: var(--gray);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar a:hover {
            background: linear-gradient(135deg, #e8f0fe, #ffffff);
            color: var(--primary);
            transform: translateX(5px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.1);
        }

        .sidebar a.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .sidebar a i {
            width: 24px;
            font-size: 1.2rem;
        }

        /* Main Content */
        .main {
            flex: 1;
            padding: 2rem;
            overflow-x: auto;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
            background: rgba(255, 255, 255, 0.95);
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            backdrop-filter: blur(10px);
        }

        .page-header h1 {
            font-size: 2rem;
            color: var(--dark);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-header p {
            color: var(--gray);
            margin-top: 0.3rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stat-trend {
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: var(--success);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.8rem 1.8rem;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #05b386);
            color: white;
            box-shadow: 0 4px 15px rgba(6, 214, 160, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(6, 214, 160, 0.4);
        }

        .btn-info {
            background: linear-gradient(135deg, var(--info), #3ab1d8);
            color: white;
            box-shadow: 0 4px 15px rgba(76, 201, 240, 0.3);
        }

        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 201, 240, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #f5c542);
            color: var(--dark);
            box-shadow: 0 4px 15px rgba(255, 209, 102, 0.3);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 209, 102, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #e03a5e);
            color: white;
            box-shadow: 0 4px 15px rgba(239, 71, 111, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(239, 71, 111, 0.4);
        }

        /* Table */
        .table-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .table-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            background: rgba(255,255,255,0.5);
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            border: 1px solid var(--gray-light);
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }

        .search-box i {
            color: var(--gray);
        }

        .search-box input {
            border: none;
            background: none;
            outline: none;
            min-width: 250px;
            font-size: 0.95rem;
        }

        .filter-select {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-light);
            border-radius: 40px;
            outline: none;
            background: white;
            font-size: 0.95rem;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: rgba(67, 97, 238, 0.05);
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            color: var(--dark);
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.02);
        }

        .badge {
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-warning {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-info {
            background: #cff4fc;
            color: #055160;
        }

        .badge-primary {
            background: #e0e7ff;
            color: var(--primary);
        }

        .category-select {
            padding: 0.5rem;
            border: 1px solid var(--gray-light);
            border-radius: 8px;
            font-size: 0.9rem;
            max-width: 150px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }

        .category-select:hover {
            border-color: var(--primary);
        }

        .category-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .amount-positive {
            color: var(--success);
            font-weight: 600;
        }

        .amount-negative {
            color: var(--danger);
            font-weight: 600;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            color: var(--dark);
            background: white;
            transition: all 0.3s;
            font-weight: 500;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .page-link:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .page-link.active {
            background: var(--primary);
            color: white;
        }

        /* Loading Spinner */
        .spinner {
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

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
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
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            animation: modalPop 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
        }

        @keyframes modalPop {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .modal-content h2 {
            margin-bottom: 1.5rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .modal-actions button {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .modal-actions button[type="submit"] {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .modal-actions button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }

        .modal-actions button[type="button"] {
            background: var(--gray-light);
            color: var(--dark);
        }

        .modal-actions button[type="button"]:hover {
            background: #d1d5db;
        }

        /* Toast Notifications */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: none;
            z-index: 3000;
            border-left: 4px solid var(--primary);
            animation: slideInRight 0.3s ease;
        }

        .toast.show {
            display: block;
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

        /* Income Card */
        .income-card {
            background: linear-gradient(135deg, #06d6a0, #05b386);
            color: white;
            padding: 1.5rem;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(6, 214, 160, 0.3);
        }

        .income-card .income-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .income-card .income-info h3 {
            font-size: 1.8rem;
            margin-bottom: 0.2rem;
        }

        .income-card .income-info p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .income-card .btn-income {
            background: white;
            color: #06d6a0;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .income-card .btn-income:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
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
                border-top: 1px solid rgba(0,0,0,0.1);
            }
            
            .sidebar .user-profile {
                display: none;
            }
            
            .sidebar a span {
                display: none;
            }
            
            .sidebar a {
                justify-content: center;
                padding: 0.8rem;
            }
            
            .sidebar a i {
                margin: 0;
                font-size: 1.2rem;
            }
            
            .main {
                padding: 1rem;
                margin-bottom: 70px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            table {
                font-size: 0.85rem;
            }
            
            td, th {
                padding: 0.75rem 0.5rem;
            }
            
            .category-select {
                max-width: 120px;
            }
            
            .income-card {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
        }

        /* Export buttons */
        .export-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .export-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-light);
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .export-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo" onclick="window.location.href='dashboard.php'">
            <img src="data:image/png;base64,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" alt="ExpenseTrack">
            <h1>ExpenseTrack</h1>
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
                        <!-- Loaded via AJAX -->
                        <div style="text-align:center; padding:1rem;">Loading...</div>
                    </div>
                </div>
            </div>
            
            <!-- Profile Dropdown -->
            <div class="profile-dropdown">
                <button class="profile-btn" onclick="toggleProfileMenu()">
                    <img src="https://www.gravatar.com/avatar/<?php echo md5(strtolower(trim($user['email']))); ?>?d=identicon&s=200" alt="Profile" class="avatar">
                    <span><?php echo htmlspecialchars($user['username']); ?> <i class="fas fa-chevron-down"></i></span>
                </button>
                
                <div class="dropdown-content" id="profileMenu">
                    <div class="profile-info">
                        <img src="https://www.gravatar.com/avatar/<?php echo md5(strtolower(trim($user['email']))); ?>?d=identicon&s=200" class="avatar-large">
                        <div>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                            <span class="plan-badge"><?php echo $user['tier_name'] ?? 'FREE'; ?> Plan</span>
                        </div>
                    </div>
                    <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                    <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a>
                    <a href="help.php"><i class="fas fa-question-circle"></i> Help & Support</a>
                    <a href="#" class="delete-account" onclick="showDeleteAccountModal()">
                        <i class="fas fa-trash-alt"></i> Delete Account
                    </a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="user-profile">
                <img src="https://www.gravatar.com/avatar/<?php echo md5(strtolower(trim($user['email']))); ?>?d=identicon&s=100" alt="User">
                <div>
                    <div style="font-weight:600;"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div style="font-size:0.8rem; color:var(--gray);"><?php echo $user['tier_name'] ?? 'FREE'; ?> Plan</div>
                </div>
            </div>
            
            <a href="dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="expenses.php"><i class="fas fa-receipt"></i> Expenses</a>
            <a href="transactions.php" class="active"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="#" onclick="showBudgetModal()"><i class="fas fa-wallet"></i> Budget Planner</a>
            <a href="insights.php"><i class="fas fa-lightbulb"></i> Insights</a>
            <a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a>
            <a href="categories.php"><i class="fas fa-tags"></i> Categories</a>
            <a href="profile.php"><i class="fas fa-cog"></i> Settings</a>
        </nav>

        <!-- Main Content -->
        <main class="main">
            <div class="page-header">
                <div>
                    <h1>Transactions</h1>
                    <p>View and manage all your financial transactions</p>
                </div>
                <div class="export-buttons">
                    <button class="export-btn" onclick="exportToCSV()" title="Export to CSV">
                        <i class="fas fa-file-csv"></i> CSV
                    </button>
                    <button class="export-btn" onclick="exportToPDF()" title="Export to PDF">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button class="export-btn" onclick="window.print()" title="Print">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <!-- Income Card -->
            <div class="income-card">
                <div class="income-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="income-info">
                    <h3>Total Income</h3>
                    <p>KES <?php echo number_format($stats['total_amount'], 2); ?></p>
                </div>
                <button class="btn-income" onclick="openIncomeModal()">
                    <i class="fas fa-plus-circle"></i> Add Income
                </button>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-exchange-alt"></i></div>
                    <div class="stat-value"><?php echo $stats['total_count']; ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-mobile-alt"></i></div>
                    <div class="stat-value"><?php echo $stats['mpesa_count']; ?></div>
                    <div class="stat-label">M-PESA Transactions</div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i> KES <?php echo number_format($stats['mpesa_total'], 2); ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-university"></i></div>
                    <div class="stat-value"><?php echo $stats['bank_count']; ?></div>
                    <div class="stat-label">Bank Transactions</div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i> KES <?php echo number_format($stats['bank_total'], 2); ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value">KES <?php echo number_format($stats['avg_amount'], 2); ?></div>
                    <div class="stat-label">Average Transaction</div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="btn btn-success" onclick="openSyncModal('MPESA')">
                    <i class="fas fa-sync-alt"></i> Sync M-PESA
                </button>
                <button class="btn btn-info" onclick="openSyncModal('BANK')">
                    <i class="fas fa-sync-alt"></i> Sync Bank
                </button>
                <button class="btn btn-primary" onclick="openIncomeModal()">
                    <i class="fas fa-plus-circle"></i> Add Income
                </button>
            </div>

            <!-- Transactions Table -->
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-history"></i> Transaction History</h3>
                    <div style="display:flex; gap:1rem;">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search transactions..." onkeyup="searchTransactions()">
                        </div>
                        <select class="filter-select" id="sourceFilter" onchange="filterTransactions()">
                            <option value="">All Sources</option>
                            <option value="MPESA">M-PESA</option>
                            <option value="BANK">Bank</option>
                        </select>
                    </div>
                </div>

                <table id="transactionsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Source</th>
                            <th>Category</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="transactionsBody">
                        <?php if($transactionsResult && mysqli_num_rows($transactionsResult) > 0): ?>
                            <?php while($trans = mysqli_fetch_assoc($transactionsResult)): ?>
                                <tr class="transaction-row">
                                    <td><?php echo date('M d, Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                    <td><small><?php echo $trans['reference_code']; ?></small></td>
                                    <td><?php echo $trans['category'] ?? 'Transaction'; ?></td>
                                    <td class="<?php echo $trans['amount'] > 0 ? 'amount-positive' : 'amount-negative'; ?>">
                                        KES <?php echo number_format($trans['amount'], 2); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $trans['source'] == 'MPESA' ? 'badge-success' : 'badge-info'; ?>">
                                            <?php echo $trans['source']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <select class="category-select" onchange="updateCategory(<?php echo $trans['transaction_id']; ?>, this.value)">
                                            <option value="<?php echo $trans['category'] ?? ''; ?>"><?php echo $trans['category'] ?? 'Select Category'; ?></option>
                                            <?php foreach($allCategories as $cat): ?>
                                                <option value="<?php echo $cat; ?>" <?php echo ($trans['category'] == $cat) ? 'selected' : ''; ?>>
                                                    <?php echo $cat; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $trans['synced'] ? 'badge-success' : 'badge-warning'; ?>">
                                            <?php echo $trans['synced'] ? 'Synced' : 'Pending'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:3rem;">
                                    <i class="fas fa-exchange-alt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i>
                                    <p style="color:var(--gray);">No transactions yet. Click "Sync" to import your transactions!</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($totalPages > 1): ?>
            <div class="pagination">
                <?php for($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Sync Modal -->
    <div class="modal" id="syncModal">
        <div class="modal-content">
            <h2><i class="fas fa-sync-alt"></i> Sync Transactions</h2>
            <form id="syncForm" onsubmit="syncTransactions(event)">
                <input type="hidden" id="syncSource" name="source">
                <div class="form-group">
                    <label for="syncPhone">Phone Number (for M-PESA)</label>
                    <input type="text" id="syncPhone" name="phone" placeholder="2547XXXXXXXX" value="<?php echo $user['phone'] ?? '254700000000'; ?>">
                </div>
                <div class="form-group">
                    <label for="syncAccount">Bank Account (for Bank)</label>
                    <input type="text" id="syncAccount" name="account" placeholder="Account Number" value="1234567890">
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeModal('syncModal')">Cancel</button>
                    <button type="submit">Sync Now</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Income Modal -->
    <div class="modal" id="incomeModal">
        <div class="modal-content">
            <h2><i class="fas fa-plus-circle"></i> Add Income</h2>
            <form id="incomeForm" onsubmit="addIncome(event)">
                <div class="form-group">
                    <label for="incomeAmount">Amount (KES)</label>
                    <input type="number" id="incomeAmount" name="amount" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="incomeDescription">Description</label>
                    <input type="text" id="incomeDescription" name="description" placeholder="e.g., Salary, Business, etc." required>
                </div>
                <div class="form-group">
                    <label for="incomeSource">Source</label>
                    <select id="incomeSource" name="source" required>
                        <option value="BANK">Bank Transfer</option>
                        <option value="MPESA">M-PESA</option>
                        <option value="CASH">Cash</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeModal('incomeModal')">Cancel</button>
                    <button type="submit">Add Income</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div class="modal" id="deleteAccountModal">
        <div class="modal-content">
            <h2><i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i> Delete Account</h2>
            <p style="color:var(--gray); margin-bottom:1rem;">This action is permanent and cannot be undone. All your data will be permanently deleted.</p>
            <form id="deleteAccountForm" onsubmit="deleteAccount(event)">
                <div class="form-group">
                    <label>Enter your password to confirm</label>
                    <input type="password" id="deletePassword" placeholder="Enter your password" required>
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeModal('deleteAccountModal')">Cancel</button>
                    <button type="submit" style="background:var(--danger);">Permanently Delete Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>

    <script>
        // ==================== NOTIFICATIONS ====================
        function toggleNotifications() {
            document.getElementById('notificationPanel').classList.toggle('show');
            if(document.getElementById('notificationPanel').classList.contains('show')) {
                loadNotifications();
            }
        }

        function loadNotifications() {
            fetch('fetch_notifications.php')
                .then(response => response.json())
                .then(data => {
                    let panel = document.getElementById('notificationList');
                    panel.innerHTML = '';
                    
                    if(data.length === 0) {
                        panel.innerHTML = '<div style="text-align:center; padding:1rem;">No notifications</div>';
                        return;
                    }
                    
                    data.forEach(n => {
                        panel.innerHTML += `
                            <div class="notification-item ${n.read ? 'read' : 'unread'}" onclick="markNotificationRead(${n.id})">
                                <p>${n.message}</p>
                                <div class="notification-time">${n.time}</div>
                            </div>
                        `;
                    });
                });
        }

        function markNotificationRead(id) {
            fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=mark_notification_read&notification_id=${id}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    loadNotifications();
                    updateNotificationCount();
                }
            });
        }

        function markAllNotificationsRead() {
            fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all_notifications_read'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    loadNotifications();
                    updateNotificationCount();
                    showToast('All notifications marked as read');
                }
            });
        }

        function updateNotificationCount() {
            fetch('get_notification_count.php')
                .then(response => response.json())
                .then(data => {
                    let count = document.getElementById('notificationCount');
                    if(count) {
                        if(data.count > 0) {
                            count.textContent = data.count;
                            count.style.display = 'inline';
                        } else {
                            count.style.display = 'none';
                        }
                    }
                });
        }

        // Load notifications every 5 seconds
        setInterval(loadNotifications, 5000);

        // ==================== PROFILE MENU ====================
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

        // ==================== MODAL FUNCTIONS ====================
        function openSyncModal(source) {
            document.getElementById('syncSource').value = source;
            document.getElementById('syncModal').classList.add('active');
            
            // Show/hide appropriate fields
            if(source === 'MPESA') {
                document.querySelector('#syncPhone').closest('.form-group').style.display = 'block';
                document.querySelector('#syncAccount').closest('.form-group').style.display = 'none';
            } else {
                document.querySelector('#syncPhone').closest('.form-group').style.display = 'none';
                document.querySelector('#syncAccount').closest('.form-group').style.display = 'block';
            }
        }

        function openIncomeModal() {
            document.getElementById('incomeModal').classList.add('active');
        }

        function showDeleteAccountModal() {
            document.getElementById('deleteAccountModal').classList.add('active');
            toggleProfileMenu();
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // ==================== SYNC TRANSACTIONS ====================
        function syncTransactions(event) {
            event.preventDefault();
            
            const source = document.getElementById('syncSource').value;
            const phone = document.getElementById('syncPhone').value;
            const account = document.getElementById('syncAccount').value;
            
            const formData = new URLSearchParams();
            formData.append('action', source === 'MPESA' ? 'sync_mpesa' : 'sync_bank');
            formData.append('phone', phone);
            formData.append('account', account);
            
            const syncBtn = event.target.querySelector('button[type="submit"]');
            const originalText = syncBtn.innerHTML;
            syncBtn.innerHTML = '<span class="spinner"></span> Syncing...';
            syncBtn.disabled = true;
            
            fetch('transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast(data.message);
                    if(data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    showToast(data.message || 'Error syncing transactions', 'error');
                }
                closeModal('syncModal');
                syncBtn.innerHTML = originalText;
                syncBtn.disabled = false;
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                syncBtn.innerHTML = originalText;
                syncBtn.disabled = false;
            });
        }

        // ==================== ADD INCOME ====================
        function addIncome(event) {
            event.preventDefault();
            
            const amount = document.getElementById('incomeAmount').value;
            const description = document.getElementById('incomeDescription').value;
            const source = document.getElementById('incomeSource').value;
            
            const formData = new URLSearchParams();
            formData.append('action', 'add_income');
            formData.append('amount', amount);
            formData.append('description', description);
            formData.append('source', source);
            
            const addBtn = event.target.querySelector('button[type="submit"]');
            const originalText = addBtn.innerHTML;
            addBtn.innerHTML = '<span class="spinner"></span> Adding...';
            addBtn.disabled = true;
            
            fetch('transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast('Income added successfully');
                    if(data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    showToast(data.message || 'Error adding income', 'error');
                }
                closeModal('incomeModal');
                addBtn.innerHTML = originalText;
                addBtn.disabled = false;
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                addBtn.innerHTML = originalText;
                addBtn.disabled = false;
            });
        }

        // ==================== DELETE ACCOUNT ====================
        function deleteAccount(event) {
            event.preventDefault();
            
            const password = document.getElementById('deletePassword').value;
            
            const formData = new URLSearchParams();
            formData.append('action', 'delete_account');
            formData.append('password', password);
            
            const deleteBtn = event.target.querySelector('button[type="submit"]');
            const originalText = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '<span class="spinner"></span> Deleting...';
            deleteBtn.disabled = true;
            
            fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast('Account deleted successfully');
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                } else {
                    showToast(data.message || 'Error deleting account', 'error');
                    deleteBtn.innerHTML = originalText;
                    deleteBtn.disabled = false;
                }
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                deleteBtn.innerHTML = originalText;
                deleteBtn.disabled = false;
            });
        }

        // ==================== UPDATE CATEGORY ====================
        function updateCategory(transactionId, category) {
            const formData = new URLSearchParams();
            formData.append('action', 'update_category');
            formData.append('transaction_id', transactionId);
            formData.append('category', category);
            
            fetch('transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast('Category updated');
                }
            });
        }

        // ==================== EXPORT FUNCTIONS ====================
        function exportToCSV() {
            const btn = event.target.closest('button');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Exporting...';
            btn.disabled = true;
            
            const formData = new URLSearchParams();
            formData.append('action', 'export_csv');
            
            fetch('transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success && data.csv) {
                    const link = document.createElement('a');
                    link.href = 'data:text/csv;base64,' + data.csv;
                    link.download = data.filename || 'transactions.csv';
                    link.click();
                    showToast('CSV exported successfully');
                } else {
                    showToast('Error exporting CSV', 'error');
                }
                btn.innerHTML = originalText;
                btn.disabled = false;
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        function exportToPDF() {
            const btn = event.target.closest('button');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner"></span> Exporting...';
            btn.disabled = true;
            
            const formData = new URLSearchParams();
            formData.append('action', 'export_pdf');
            
            fetch('transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success && data.html) {
                    // Decode base64 HTML
                    const html = atob(data.html);
                    
                    // Create a blob and download
                    const blob = new Blob([html], { type: 'text/html' });
                    const url = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'transactions_report.html';
                    link.click();
                    window.URL.revokeObjectURL(url);
                    
                    showToast('HTML report generated successfully');
                } else {
                    showToast('Error generating report', 'error');
                }
                btn.innerHTML = originalText;
                btn.disabled = false;
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }

        // ==================== SEARCH AND FILTER ====================
        function searchTransactions() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#transactionsBody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        function filterTransactions() {
            const source = document.getElementById('sourceFilter').value;
            const rows = document.querySelectorAll('#transactionsBody tr');
            
            rows.forEach(row => {
                if(!source) {
                    row.style.display = '';
                    return;
                }
                
                const rowSource = row.querySelector('td:nth-child(5) .badge').textContent.trim();
                row.style.display = rowSource === source ? '' : 'none';
            });
        }

        // ==================== TOAST NOTIFICATION ====================
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.borderLeftColor = type === 'success' ? '#06d6a0' : '#ef476f';
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
        });
    </script>
</body>
</html>