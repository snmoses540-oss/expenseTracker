<?php
require_once 'dbconnect.php';
session_start();

/* ================= HELPER FUNCTIONS ================= */

// Log regulator actions to audit_logs table
function logRegulatorAction($conn, $regulator_id, $action_type, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $regulator_id, $action_type, $description, $ip);
    $stmt->execute();
}

// Get user subscription status
function getUserSubscriptionStatus($conn, $user_id) {
    $stmt = $conn->prepare("SELECT subscription_status, tier_id FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Get user name by ID
function getUserName($conn, $user_id) {
    $stmt = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['username'] ?? 'Unknown';
}

// Get category name by ID
function getCategoryName($conn, $category_id) {
    $stmt = $conn->prepare("SELECT name FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['name'] ?? 'Unknown';
}

// Format currency
function formatCurrency($amount) {
    return 'KSh ' . number_format($amount, 2);
}

// Get risk level badge
function getRiskLevelBadge($score) {
    if($score >= 80) {
        return '<span class="status-badge status-critical"><i class="fas fa-skull-crosswalk"></i> Critical (' . $score . '%)</span>';
    } elseif($score >= 60) {
        return '<span class="status-badge status-high"><i class="fas fa-exclamation-triangle"></i> High (' . $score . '%)</span>';
    } elseif($score >= 40) {
        return '<span class="status-badge status-medium"><i class="fas fa-chart-line"></i> Medium (' . $score . '%)</span>';
    } elseif($score >= 20) {
        return '<span class="status-badge status-low"><i class="fas fa-info-circle"></i> Low (' . $score . '%)</span>';
    } else {
        return '<span class="status-badge status-safe"><i class="fas fa-check-circle"></i> Safe (' . $score . '%)</span>';
    }
}

/* ================= SECURITY & AUTHENTICATION ================= */
if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: login.php");
    exit();
}

// Verify user is REGULATOR using roles table
$regulator_check = $conn->prepare("
    SELECT r.role_name, u.user_id, u.username, u.email
    FROM users u 
    JOIN roles r ON u.role_id = r.role_id 
    WHERE u.user_id = ?
");
$regulator_check->bind_param("i", $_SESSION['user_id']);
$regulator_check->execute();
$regulator_result = $regulator_check->get_result();
$regulator_data = $regulator_result->fetch_assoc();

if(!$regulator_data || $regulator_data['role_name'] !== 'REGULATOR') {
    header("Location: dashboard.php");
    exit();
}

/* ================= PAGE SETTINGS ================= */
$section = $_GET['section'] ?? 'dashboard';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Handle expense filters
$expense_start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$expense_end_date = $_GET['end_date'] ?? date('Y-m-d');
$expense_user_filter = $_GET['user'] ?? '';
$expense_category_filter = $_GET['category'] ?? '';

/* ================= GET REGULATOR INFO ================= */
$regulator_id = $_SESSION['user_id'];
$regulator_info = $conn->prepare("
    SELECT u.*, r.role_name, t.tier_name, reg.department
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    JOIN subscription_tiers t ON u.tier_id = t.tier_id
    LEFT JOIN regulators reg ON u.user_id = reg.user_id
    WHERE u.user_id = ?
");
$regulator_info->bind_param("i", $regulator_id);
$regulator_info->execute();
$regulator = $regulator_info->get_result()->fetch_assoc();

/* ================= DASHBOARD STATISTICS ================= */
$stats = [];

// Get total users (SMEs)
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE r.role_name = 'SME'
");
$stats['total_smes'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get active SMEs
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE r.role_name = 'SME' AND u.subscription_status = 'ACTIVE'
");
$stats['active_smes'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get total expenses
$result = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses");
$stats['total_expenses'] = $result ? $result->fetch_assoc()['total'] : 0;

// Get this month's expenses
$result = $conn->query("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM expenses 
    WHERE MONTH(expense_date) = MONTH(CURDATE()) 
    AND YEAR(expense_date) = YEAR(CURDATE())
");
$stats['monthly_expenses'] = $result ? $result->fetch_assoc()['total'] : 0;

// Get total transactions
$result = $conn->query("SELECT COUNT(*) as count FROM transactions");
$stats['total_transactions'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get MPESA transactions
$result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE source = 'MPESA'");
$stats['mpesa_transactions'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get fraud alerts count (last 30 days)
$result = $conn->query("SELECT COUNT(*) as count FROM fraud_alerts WHERE alert_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats['fraud_alerts'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get high risk fraud alerts
$result = $conn->query("SELECT COUNT(*) as count FROM fraud_alerts WHERE risk_score > 70");
$stats['high_risk_alerts'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get compliance rules count
$result = $conn->query("SELECT COUNT(*) as count FROM compliance_rules");
$stats['compliance_rules'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get pending complaints
$result = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'PENDING'");
$stats['pending_complaints'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get resolved complaints
$result = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'RESOLVED'");
$stats['resolved_complaints'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get active subscriptions
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE subscription_status = 'ACTIVE'");
$stats['active_subscriptions'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get unread notifications
$notif = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND read_status = FALSE");
if ($notif) {
    $notif->bind_param("i", $regulator_id);
    $notif->execute();
    $notif_result = $notif->get_result();
    $notif_data = $notif_result->fetch_assoc();
    $stats['unread_notifications'] = $notif_data['count'] ?? 0;
} else {
    $stats['unread_notifications'] = 0;
}

/* ================= CHART DATA ================= */
// Monthly expense trend
$trendData = ['labels' => [], 'values' => []];
$trendQuery = $conn->query("
    SELECT 
        DATE_FORMAT(expense_date, '%Y-%m') as month,
        SUM(amount) as total
    FROM expenses
    WHERE expense_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
    ORDER BY month ASC
");
if ($trendQuery && $trendQuery->num_rows > 0) {
    while($row = $trendQuery->fetch_assoc()) {
        $trendData['labels'][] = date('M Y', strtotime(($row['month'] ?? '') . '-01'));
        $trendData['values'][] = (float)($row['total'] ?? 0);
    }
}

// Top spending categories
$categoryData = ['labels' => [], 'values' => []];
$categoryQuery = $conn->query("
    SELECT c.name, COALESCE(SUM(e.amount), 0) as total
    FROM categories c
    LEFT JOIN expenses e ON c.category_id = e.category_id
    GROUP BY c.category_id
    ORDER BY total DESC
    LIMIT 8
");
if ($categoryQuery && $categoryQuery->num_rows > 0) {
    while($row = $categoryQuery->fetch_assoc()) {
        $categoryData['labels'][] = $row['name'] ?? 'Unnamed';
        $categoryData['values'][] = (float)($row['total'] ?? 0);
    }
}

// Subscription distribution
$subData = ['labels' => [], 'values' => []];
$subQuery = $conn->query("
    SELECT t.tier_name, COUNT(*) as count
    FROM users u
    JOIN subscription_tiers t ON u.tier_id = t.tier_id
    GROUP BY t.tier_id
");
if ($subQuery && $subQuery->num_rows > 0) {
    while($row = $subQuery->fetch_assoc()) {
        $subData['labels'][] = $row['tier_name'] ?? 'Unknown';
        $subData['values'][] = $row['count'] ?? 0;
    }
}

// Fraud trend (last 30 days)
$fraudTrendData = ['labels' => [], 'values' => []];
$fraudTrendQuery = $conn->query("
    SELECT 
        DATE(alert_time) as date,
        COUNT(*) as count
    FROM fraud_alerts
    WHERE alert_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(alert_time)
    ORDER BY date ASC
");
if ($fraudTrendQuery && $fraudTrendQuery->num_rows > 0) {
    while($row = $fraudTrendQuery->fetch_assoc()) {
        $fraudTrendData['labels'][] = date('M d', strtotime($row['date']));
        $fraudTrendData['values'][] = $row['count'];
    }
}

// User growth trend
$userGrowthData = ['labels' => [], 'values' => []];
$userGrowthQuery = $conn->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
if ($userGrowthQuery && $userGrowthQuery->num_rows > 0) {
    while($row = $userGrowthQuery->fetch_assoc()) {
        $userGrowthData['labels'][] = date('M Y', strtotime(($row['month'] ?? '') . '-01'));
        $userGrowthData['values'][] = $row['count'];
    }
}

/* ================= HANDLE POST REQUESTS ================= */
if(isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    switch($_POST['action']) {
        case 'add_compliance_rule':
            $rule_text = trim($_POST['rule_text']);
            
            $stmt = $conn->prepare("INSERT INTO compliance_rules (regulator_id, rule_text) VALUES (?, ?)");
            $stmt->bind_param("is", $regulator_id, $rule_text);
            
            if($stmt->execute()) {
                logRegulatorAction($conn, $regulator_id, 'ADD_COMPLIANCE_RULE', "Added compliance rule: " . substr($rule_text, 0, 100));
                
                // Notify all users about the new compliance rule
                $notifyMsg = "A new compliance rule has been added by the regulator. Please review it in your dashboard.";
                $allUsers = $conn->query("SELECT user_id FROM users");
                if ($allUsers && $allUsers->num_rows > 0) {
                    $notifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    while($user = $allUsers->fetch_assoc()) {
                        $notifyStmt->bind_param("is", $user['user_id'], $notifyMsg);
                        $notifyStmt->execute();
                    }
                }
                
                $response['success'] = true;
                $response['message'] = 'Compliance rule added successfully';
            } else {
                $response['message'] = 'Failed to add compliance rule';
            }
            break;
            
        case 'delete_compliance_rule':
            $rule_id = intval($_POST['rule_id']);
            
            // Verify the rule belongs to this regulator
            $checkRule = $conn->prepare("SELECT rule_id FROM compliance_rules WHERE rule_id = ? AND regulator_id = ?");
            $checkRule->bind_param("ii", $rule_id, $regulator_id);
            $checkRule->execute();
            $ruleExists = $checkRule->get_result()->num_rows > 0;
            
            if($ruleExists) {
                $stmt = $conn->prepare("DELETE FROM compliance_rules WHERE rule_id = ?");
                $stmt->bind_param("i", $rule_id);
                
                if($stmt->execute()) {
                    logRegulatorAction($conn, $regulator_id, 'DELETE_COMPLIANCE_RULE', "Deleted compliance rule ID: $rule_id");
                    $response['success'] = true;
                    $response['message'] = 'Compliance rule deleted successfully';
                } else {
                    $response['message'] = 'Failed to delete compliance rule';
                }
            } else {
                $response['message'] = 'Rule not found or you do not have permission to delete it';
            }
            break;
            
        case 'update_compliance_rule':
            $rule_id = intval($_POST['rule_id']);
            $rule_text = trim($_POST['rule_text']);
            
            // Verify the rule belongs to this regulator
            $checkRule = $conn->prepare("SELECT rule_id FROM compliance_rules WHERE rule_id = ? AND regulator_id = ?");
            $checkRule->bind_param("ii", $rule_id, $regulator_id);
            $checkRule->execute();
            $ruleExists = $checkRule->get_result()->num_rows > 0;
            
            if($ruleExists) {
                $stmt = $conn->prepare("UPDATE compliance_rules SET rule_text = ? WHERE rule_id = ?");
                $stmt->bind_param("si", $rule_text, $rule_id);
                
                if($stmt->execute()) {
                    logRegulatorAction($conn, $regulator_id, 'UPDATE_COMPLIANCE_RULE', "Updated compliance rule ID: $rule_id");
                    $response['success'] = true;
                    $response['message'] = 'Compliance rule updated successfully';
                } else {
                    $response['message'] = 'Failed to update compliance rule';
                }
            } else {
                $response['message'] = 'Rule not found or you do not have permission to update it';
            }
            break;
            
        case 'mark_notification_read':
            $notif_id = intval($_POST['notification_id']);
            $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE notification_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $notif_id, $regulator_id);
            $stmt->execute();
            $response['success'] = true;
            break;
            
        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE user_id = ? AND read_status = FALSE");
            $stmt->bind_param("i", $regulator_id);
            $stmt->execute();
            $response['success'] = true;
            break;
            
        case 'generate_regulatory_report':
            $report_type = $_POST['report_type'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            
            // Generate report data
            $reportData = [];
            
            // Get total expenses in period
            $expenseQuery = $conn->prepare("
                SELECT 
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(amount), 0) as total_amount,
                    COALESCE(AVG(amount), 0) as average_amount,
                    COALESCE(MIN(amount), 0) as min_amount,
                    COALESCE(MAX(amount), 0) as max_amount
                FROM expenses
                WHERE expense_date BETWEEN ? AND ?
            ");
            $expenseQuery->bind_param("ss", $start_date, $end_date);
            $expenseQuery->execute();
            $reportData['expenses'] = $expenseQuery->get_result()->fetch_assoc();
            
            // Get top spenders
            $topSpendersQuery = $conn->prepare("
                SELECT u.username, u.email, COALESCE(SUM(e.amount), 0) as total_spent, COUNT(e.expense_id) as transaction_count
                FROM users u
                LEFT JOIN expenses e ON u.user_id = e.user_id AND e.expense_date BETWEEN ? AND ?
                WHERE u.role_id = (SELECT role_id FROM roles WHERE role_name = 'SME')
                GROUP BY u.user_id
                ORDER BY total_spent DESC
                LIMIT 10
            ");
            $topSpendersQuery->bind_param("ss", $start_date, $end_date);
            $topSpendersQuery->execute();
            $topSpendersResult = $topSpendersQuery->get_result();
            $reportData['top_spenders'] = [];
            while($row = $topSpendersResult->fetch_assoc()) {
                $reportData['top_spenders'][] = $row;
            }
            
            // Get category breakdown
            $categoryBreakdownQuery = $conn->prepare("
                SELECT c.name, COALESCE(SUM(e.amount), 0) as total, COUNT(e.expense_id) as count
                FROM categories c
                LEFT JOIN expenses e ON c.category_id = e.category_id AND e.expense_date BETWEEN ? AND ?
                GROUP BY c.category_id
                ORDER BY total DESC
            ");
            $categoryBreakdownQuery->bind_param("ss", $start_date, $end_date);
            $categoryBreakdownQuery->execute();
            $categoryResult = $categoryBreakdownQuery->get_result();
            $reportData['category_breakdown'] = [];
            while($row = $categoryResult->fetch_assoc()) {
                $reportData['category_breakdown'][] = $row;
            }
            
            // Get fraud alerts in period
            $fraudQuery = $conn->prepare("
                SELECT COUNT(*) as fraud_count, AVG(risk_score) as avg_risk_score
                FROM fraud_alerts
                WHERE alert_time BETWEEN ? AND ?
            ");
            $fraudQuery->bind_param("ss", $start_date, $end_date);
            $fraudQuery->execute();
            $reportData['fraud_alerts'] = $fraudQuery->get_result()->fetch_assoc();
            
            // Get daily breakdown
            $dailyQuery = $conn->prepare("
                SELECT 
                    DATE(expense_date) as date,
                    COALESCE(SUM(amount), 0) as daily_total,
                    COUNT(*) as transaction_count
                FROM expenses
                WHERE expense_date BETWEEN ? AND ?
                GROUP BY DATE(expense_date)
                ORDER BY date ASC
            ");
            $dailyQuery->bind_param("ss", $start_date, $end_date);
            $dailyQuery->execute();
            $dailyResult = $dailyQuery->get_result();
            $reportData['daily_breakdown'] = [];
            while($row = $dailyResult->fetch_assoc()) {
                $reportData['daily_breakdown'][] = $row;
            }
            
            // Log report generation
            logRegulatorAction($conn, $regulator_id, 'GENERATE_REPORT', "Generated $report_type report for period $start_date to $end_date");
            
            // Save report to database
            $reportFile = "reports/regulatory_report_" . date('Ymd_His') . ".json";
            $saveStmt = $conn->prepare("INSERT INTO reports (user_id, report_type, file_path) VALUES (?, ?, ?)");
            $saveStmt->bind_param("iss", $regulator_id, $report_type, $reportFile);
            $saveStmt->execute();
            
            $response['success'] = true;
            $response['message'] = 'Report generated successfully';
            $response['data'] = $reportData;
            break;
            
        case 'resolve_complaint':
            $complaint_id = intval($_POST['complaint_id']);
            $resolution = trim($_POST['resolution']);
            
            $stmt = $conn->prepare("
                UPDATE complaints 
                SET status = 'RESOLVED', resolution = ?, reviewed_by = ? 
                WHERE complaint_id = ?
            ");
            $stmt->bind_param("sii", $resolution, $regulator_id, $complaint_id);
            
            if($stmt->execute()) {
                // Get user_id for notification
                $getComplaint = $conn->prepare("SELECT user_id FROM complaints WHERE complaint_id = ?");
                $getComplaint->bind_param("i", $complaint_id);
                $getComplaint->execute();
                $complaint = $getComplaint->get_result()->fetch_assoc();
                
                createNotification($conn, $complaint['user_id'], "Your complaint #$complaint_id has been resolved. Resolution: " . substr($resolution, 0, 100));
                logRegulatorAction($conn, $regulator_id, 'RESOLVE_COMPLAINT', "Resolved complaint #$complaint_id");
                $response['success'] = true;
                $response['message'] = 'Complaint resolved successfully';
            } else {
                $response['message'] = 'Failed to resolve complaint';
            }
            break;
    }
    
    echo json_encode($response);
    exit();
}

/* ================= GREETING ================= */
$hour = date('H');
if($hour < 12) $greeting = "Good Morning";
elseif($hour < 17) $greeting = "Good Afternoon";
elseif($hour < 22) $greeting = "Good Evening";
else $greeting = "Good Night";

// Function to check active section
function isActive($sectionName) {
    global $section;
    return $section === $sectionName ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Regulator Dashboard | Expense Tracker Pro</title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Toastr Notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <style>
        /* Reset & Variables */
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
            --danger: #ef476f;
            --warning: #ffd166;
            --info: #4cc9f0;
            --dark: #1e293b;
            --darker: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --light-gray: #e2e8f0;
            --sidebar-width: 280px;
            --sidebar-collapsed: 80px;
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            --shadow-hover: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            color: var(--dark);
            overflow-x: hidden;
            transition: var(--transition);
        }

        /* Dark Mode */
        body.dark-mode {
            background: var(--darker);
            color: var(--light);
        }

        body.dark-mode .card,
        body.dark-mode .table-container,
        body.dark-mode .top-bar,
        body.dark-mode .filters-section,
        body.dark-mode .modal-content,
        body.dark-mode .chart-card {
            background: var(--dark);
            color: var(--light);
        }

        body.dark-mode th {
            background: var(--darker);
            color: var(--light-gray);
        }

        body.dark-mode td {
            border-bottom-color: #334155;
        }

        body.dark-mode .filter-group input,
        body.dark-mode .filter-group select {
            background: var(--darker);
            border-color: #334155;
            color: white;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(195deg, var(--dark), var(--darker));
            color: white;
            transition: var(--transition);
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed);
        }

        .sidebar-header {
            padding: 25px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            white-space: nowrap;
        }

        .sidebar.collapsed .sidebar-header h2 {
            display: none;
        }

        .toggle-sidebar {
            background: transparent;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 5px;
            transition: var(--transition);
        }

        .toggle-sidebar:hover {
            transform: scale(1.1);
        }

        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: #cbd5e1;
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: rgba(255, 255, 255, 0.05);
            transition: var(--transition);
            z-index: -1;
        }

        .nav-link:hover::before {
            width: 100%;
        }

        .nav-link:hover {
            color: white;
            border-left-color: var(--primary);
        }

        .nav-link.active {
            background: rgba(67, 97, 238, 0.15);
            color: white;
            border-left-color: var(--primary);
        }

        .nav-link i {
            font-size: 1.3rem;
            min-width: 30px;
        }

        .nav-link span {
            margin-left: 12px;
            white-space: nowrap;
            font-weight: 500;
        }

        .sidebar.collapsed .nav-link span {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            transition: var(--transition);
            min-height: 100vh;
        }

        .main-content.expanded {
            margin-left: var(--sidebar-collapsed);
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px 30px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .realtime-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(67, 97, 238, 0.1);
            padding: 8px 16px;
            border-radius: 40px;
            color: var(--primary);
            font-weight: 500;
        }

        .pulse-dot {
            width: 10px;
            height: 10px;
            background: #10b981;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* Notification Bell */
        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            padding: 4px 8px;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .notification-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            width: 380px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            display: none;
            z-index: 1000;
            overflow: hidden;
        }

        .dark-mode .notification-dropdown {
            background: var(--dark);
        }

        .notification-dropdown.show {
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
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dark-mode .notification-header {
            border-bottom-color: #334155;
        }

        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            cursor: pointer;
            transition: var(--transition);
        }

        .notification-item:hover {
            background: #f8fafc;
        }

        .dark-mode .notification-item:hover {
            background: var(--darker);
        }

        .notification-item.unread {
            background: rgba(67, 97, 238, 0.05);
            border-left: 3px solid var(--primary);
        }

        .notification-item .notification-time {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
        }

        .notification-footer {
            padding: 15px;
            text-align: center;
            border-top: 1px solid var(--light-gray);
        }

        .dark-mode-toggle {
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 1.3rem;
            color: var(--dark);
            transition: var(--transition);
        }

        .dark-mode-toggle:hover {
            transform: rotate(180deg);
        }

        .dark-mode .dark-mode-toggle {
            color: var(--light);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 20px;
            background: rgba(67, 97, 238, 0.1);
            border-radius: 40px;
            font-weight: 500;
        }

        .user-info i {
            font-size: 1.3rem;
            color: var(--primary);
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 50px;
            border-radius: 30px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(45deg);
            animation: shine 10s infinite;
        }

        @keyframes shine {
            0% { transform: rotate(45deg) translateY(-100%); }
            20% { transform: rotate(45deg) translateY(100%); }
            100% { transform: rotate(45deg) translateY(100%); }
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-title {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .date-time {
            position: absolute;
            right: 50px;
            top: 50%;
            transform: translateY(-50%);
            text-align: right;
            z-index: 1;
        }

        .current-time {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .current-date {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Stats Cards - Enhanced */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 24px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .card-info h3 {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1.2;
        }

        .card-trend {
            font-size: 0.75rem;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .trend-up {
            color: var(--success);
        }

        .trend-down {
            color: var(--danger);
        }

        .card-icon {
            font-size: 3rem;
            color: rgba(67, 97, 238, 0.15);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 24px;
            box-shadow: var(--shadow);
        }

        .chart-card h3 {
            margin-bottom: 20px;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dark-mode .chart-card h3 {
            color: var(--light);
        }

        .chart-container {
            height: 320px;
            position: relative;
        }

        /* Enhanced Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-active {
            background: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
        }

        .status-expired {
            background: rgba(239, 71, 111, 0.15);
            color: #ef476f;
        }

        .status-pending {
            background: rgba(255, 209, 102, 0.15);
            color: #ffd166;
        }

        .status-critical {
            background: rgba(239, 71, 111, 0.25);
            color: #dc2626;
        }

        .status-high {
            background: rgba(239, 71, 111, 0.2);
            color: #ef476f;
        }

        .status-medium {
            background: rgba(255, 209, 102, 0.2);
            color: #f59e0b;
        }

        .status-low {
            background: rgba(67, 97, 238, 0.15);
            color: #4361ee;
        }

        .status-safe {
            background: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
        }

        /* Filters Section */
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: flex-end;
            box-shadow: var(--shadow);
        }

        .filter-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--gray);
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid var(--light-gray);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: var(--transition);
            background: white;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 20px;
            overflow-x: auto;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            background: #f8fafc;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--light-gray);
            font-size: 0.9rem;
        }

        tr:hover {
            background: #f8fafc;
        }

        .dark-mode tr:hover {
            background: var(--darker);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 30px;
            max-width: 550px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-content h3 {
            margin-bottom: 20px;
            font-size: 1.5rem;
            font-weight: 700;
        }

        /* Content Sections */
        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
                width: 100%;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .main-content.expanded {
                margin-left: 0;
            }
            
            .welcome-banner .date-time {
                position: static;
                transform: none;
                text-align: left;
                margin-top: 20px;
            }
            
            .filters-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Loading Spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>ExpenseTracker Pro</h2>
            <button class="toggle-sidebar" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="?section=dashboard" class="nav-link <?php echo isActive('dashboard'); ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=compliance" class="nav-link <?php echo isActive('compliance'); ?>">
                    <i class="fas fa-gavel"></i>
                    <span>Compliance Rules</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=expenses" class="nav-link <?php echo isActive('expenses'); ?>">
                    <i class="fas fa-receipt"></i>
                    <span>Expense Monitoring</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=transactions" class="nav-link <?php echo isActive('transactions'); ?>">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transaction Monitoring</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=fraud" class="nav-link <?php echo isActive('fraud'); ?>">
                    <i class="fas fa-shield-alt"></i>
                    <span>Fraud Alerts</span>
                    <?php if($stats['fraud_alerts'] > 0): ?>
                    <span class="notification-badge" style="position: static; margin-left: 10px; display: inline-block;"><?php echo $stats['fraud_alerts']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=complaints" class="nav-link <?php echo isActive('complaints'); ?>">
                    <i class="fas fa-headset"></i>
                    <span>Complaints</span>
                    <?php if($stats['pending_complaints'] > 0): ?>
                    <span class="notification-badge" style="position: static; margin-left: 10px; display: inline-block;"><?php echo $stats['pending_complaints']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=reports" class="nav-link <?php echo isActive('reports'); ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Regulatory Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=audit" class="nav-link <?php echo isActive('audit'); ?>">
                    <i class="fas fa-history"></i>
                    <span>Audit Logs</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <h1 class="page-title">
                <?php echo ucfirst($section); ?>
            </h1>
            <div class="top-bar-actions">
                <div class="realtime-indicator">
                    <span class="pulse-dot"></span>
                    <span>Live</span>
                </div>
                
                <!-- Notification Bell -->
                <div class="notification-bell" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge"><?php echo $stats['unread_notifications']; ?></span>
                    
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <small onclick="markAllNotificationsRead(event)">Mark all read</small>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <!-- Loaded via AJAX -->
                        </div>
                        <div class="notification-footer">
                            <a href="?section=notifications">View All Notifications</a>
                        </div>
                    </div>
                </div>
                
                <button class="dark-mode-toggle" onclick="toggleDarkMode()">
                    <i class="fas fa-moon"></i>
                </button>
                
                <div class="user-info">
                    <i class="fas fa-user-check"></i>
                    <span><?php echo htmlspecialchars($regulator['username'] ?? 'Regulator'); ?></span>
                </div>
            </div>
        </div>

        <!-- Welcome Banner (Dashboard only) -->
        <?php if($section == 'dashboard'): ?>
        <div class="welcome-banner">
            <div class="welcome-content">
                <h1 class="welcome-title"><?php echo $greeting; ?>, <?php echo htmlspecialchars($regulator['username'] ?? 'Regulator'); ?>! 📋</h1>
                <p class="welcome-subtitle">Welcome to the Regulatory Dashboard. Monitor compliance and financial activities across the platform.</p>
            </div>
            <div class="date-time">
                <div class="current-time" id="currentTime"></div>
                <div class="current-date" id="currentDate"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- DASHBOARD SECTION -->
        <div id="dashboard-section" class="content-section <?php echo isActive('dashboard'); ?>">
            <div class="stats-grid">
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-building"></i> Registered SMEs</h3>
                        <div class="card-number"><?php echo $stats['total_smes']; ?></div>
                        <div class="card-trend">
                            <span class="trend-up"><i class="fas fa-arrow-up"></i> <?php echo $stats['active_smes']; ?> Active</span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-chart-line"></i> Total Expenses</h3>
                        <div class="card-number"><?php echo formatCurrency($stats['total_expenses']); ?></div>
                        <div class="card-trend">
                            <span class="trend-up"><i class="fas fa-calendar"></i> This Month: <?php echo formatCurrency($stats['monthly_expenses']); ?></span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-exchange-alt"></i> Transactions</h3>
                        <div class="card-number"><?php echo number_format($stats['total_transactions']); ?></div>
                        <div class="card-trend">
                            <span><i class="fas fa-mobile-alt"></i> MPESA: <?php echo number_format($stats['mpesa_transactions']); ?></span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-shield-alt"></i> Fraud Alerts</h3>
                        <div class="card-number"><?php echo $stats['fraud_alerts']; ?></div>
                        <div class="card-trend">
                            <span class="trend-down"><i class="fas fa-exclamation-triangle"></i> High Risk: <?php echo $stats['high_risk_alerts']; ?></span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-shield-virus"></i>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-gavel"></i> Compliance Rules</h3>
                        <div class="card-number"><?php echo $stats['compliance_rules']; ?></div>
                        <div class="card-trend">
                            <span><i class="fas fa-check-circle"></i> Active Rules</span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-info">
                        <h3><i class="fas fa-headset"></i> Complaints</h3>
                        <div class="card-number"><?php echo $stats['pending_complaints']; ?> / <?php echo $stats['resolved_complaints']; ?></div>
                        <div class="card-trend">
                            <span class="trend-up">Pending / Resolved</span>
                        </div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line" style="color: var(--primary);"></i> Monthly Expense Trend (12 Months)</h3>
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Top Spending Categories</h3>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Subscription Distribution</h3>
                    <div class="chart-container">
                        <canvas id="subChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line" style="color: var(--primary);"></i> User Growth Trend</h3>
                    <div class="chart-container">
                        <canvas id="userGrowthChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar" style="color: var(--danger);"></i> Fraud Alert Trend (30 Days)</h3>
                    <div class="chart-container">
                        <canvas id="fraudTrendChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3><i class="fas fa-clock" style="color: var(--primary);"></i> Recent Compliance Activity</h3>
                    <div class="table-container" style="margin-bottom: 0; max-height: 320px; overflow-y: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rule</th>
                                    <th>Regulator</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $recentRules = $conn->query("
                                    SELECT cr.*, u.username 
                                    FROM compliance_rules cr
                                    JOIN users u ON cr.regulator_id = u.user_id
                                    ORDER BY cr.created_at DESC
                                    LIMIT 5
                                ");
                                if($recentRules && $recentRules->num_rows > 0) {
                                    while($rule = $recentRules->fetch_assoc()):
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($rule['rule_text'], 0, 60)) . '...'; ?></td>
                                    <td><?php echo htmlspecialchars($rule['username']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rule['created_at'])); ?></td>
                                </tr>
                                <?php 
                                    endwhile;
                                } else {
                                    echo '<tr><td colspan="3">No compliance rules found</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- COMPLIANCE RULES SECTION -->
        <div id="compliance-section" class="content-section <?php echo isActive('compliance'); ?>">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="font-size: 1.8rem;">Compliance Rules Management</h2>
                <button class="btn btn-primary" onclick="showAddRuleModal()">
                    <i class="fas fa-plus"></i> Add Compliance Rule
                </button>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Rule</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="complianceRulesList">
                        <?php
                        $rules = $conn->prepare("
                            SELECT * FROM compliance_rules 
                            WHERE regulator_id = ? 
                            ORDER BY created_at DESC
                        ");
                        $rules->bind_param("i", $regulator_id);
                        $rules->execute();
                        $result = $rules->get_result();
                        
                        if($result && $result->num_rows > 0) {
                            while($rule = $result->fetch_assoc()):
                        ?>
                        <tr id="rule-row-<?php echo $rule['rule_id']; ?>">
                            <td>#<?php echo $rule['rule_id']; ?></td>
                            <td><?php echo nl2br(htmlspecialchars($rule['rule_text'])); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($rule['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="editComplianceRule(<?php echo $rule['rule_id']; ?>, '<?php echo addslashes($rule['rule_text']); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteComplianceRule(<?php echo $rule['rule_id']; ?>)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="4" style="text-align: center;">No compliance rules found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- EXPENSE MONITORING SECTION -->
        <div id="expenses-section" class="content-section <?php echo isActive('expenses'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Expense Monitoring</h2>
            
            <div class="filters-section">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Start Date</label>
                    <input type="date" id="expenseStartDate" value="<?php echo $expense_start_date; ?>">
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" id="expenseEndDate" value="<?php echo $expense_end_date; ?>">
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-user"></i> User</label>
                    <select id="expenseUserFilter">
                        <option value="">All Users</option>
                        <?php
                        $users = $conn->query("SELECT user_id, username FROM users WHERE role_id = (SELECT role_id FROM roles WHERE role_name = 'SME') ORDER BY username");
                        while($user = $users->fetch_assoc()):
                        ?>
                        <option value="<?php echo $user['user_id']; ?>" <?php echo $expense_user_filter == $user['user_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['username']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-tag"></i> Category</label>
                    <select id="expenseCategoryFilter">
                        <option value="">All Categories</option>
                        <?php
                        $categories = $conn->query("SELECT category_id, name FROM categories ORDER BY name");
                        while($cat = $categories->fetch_assoc()):
                        ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $expense_category_filter == $cat['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button class="btn btn-primary" onclick="filterExpenses()">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <button class="btn" onclick="resetExpenseFilters()">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Source</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $whereClause = "e.expense_date BETWEEN '$expense_start_date' AND '$expense_end_date'";
                        if($expense_user_filter) {
                            $whereClause .= " AND e.user_id = " . intval($expense_user_filter);
                        }
                        if($expense_category_filter) {
                            $whereClause .= " AND e.category_id = " . intval($expense_category_filter);
                        }
                        
                        $expensesQuery = "
                            SELECT e.*, u.username, c.name as category_name
                            FROM expenses e
                            JOIN users u ON e.user_id = u.user_id
                            JOIN categories c ON e.category_id = c.category_id
                            WHERE $whereClause
                            ORDER BY e.expense_date DESC
                            LIMIT 100
                        ";
                        $expenses = $conn->query($expensesQuery);
                        
                        if($expenses && $expenses->num_rows > 0) {
                            while($exp = $expenses->fetch_assoc()):
                        ?>
                        <tr>
                            <td>#<?php echo $exp['expense_id']; ?></td>
                            <td><?php echo htmlspecialchars($exp['username']); ?></td>
                            <td><?php echo htmlspecialchars($exp['category_name']); ?></td>
                            <td><strong><?php echo formatCurrency($exp['amount']); ?></strong></td>
                            <td><?php echo htmlspecialchars($exp['description']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                            <td><span class="status-badge"><?php echo $exp['source']; ?></span></td>
                        </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="7">No expenses found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TRANSACTION MONITORING SECTION -->
        <div id="transactions-section" class="content-section <?php echo isActive('transactions'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Transaction Monitoring</h2>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Source</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $transactions = $conn->query("
                            SELECT t.*, u.username 
                            FROM transactions t
                            JOIN users u ON t.user_id = u.user_id
                            ORDER BY t.transaction_date DESC
                            LIMIT 100
                        ");
                        if($transactions && $transactions->num_rows > 0) {
                            while($trans = $transactions->fetch_assoc()):
                        ?>
                        <tr>
                            <td>#<?php echo $trans['transaction_id']; ?></td>
                            <td><?php echo $trans['reference_code'] ?? 'N/A'; ?></td>
                            <td><?php echo htmlspecialchars($trans['username']); ?></td>
                            <td><strong><?php echo formatCurrency($trans['amount']); ?></strong></td>
                            <td><?php echo $trans['source']; ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($trans['transaction_date'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $trans['synced'] ? 'status-active' : 'status-pending'; ?>">
                                    <?php echo $trans['synced'] ? 'Synced' : 'Pending'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="7">No transactions found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FRAUD ALERTS SECTION -->
        <div id="fraud-section" class="content-section <?php echo isActive('fraud'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Fraud Alerts</h2>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Alert ID</th>
                            <th>Transaction ID</th>
                            <th>User</th>
                            <th>Reason</th>
                            <th>Risk Score</th>
                            <th>Alert Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $fraudAlerts = $conn->query("
                            SELECT fa.*, t.user_id, u.username, t.amount
                            FROM fraud_alerts fa
                            JOIN transactions t ON fa.transaction_id = t.transaction_id
                            JOIN users u ON t.user_id = u.user_id
                            ORDER BY fa.alert_time DESC
                            LIMIT 50
                        ");
                        if($fraudAlerts && $fraudAlerts->num_rows > 0) {
                            while($alert = $fraudAlerts->fetch_assoc()):
                        ?>
                        <tr>
                            <td>#<?php echo $alert['alert_id']; ?></td>
                            <td>#<?php echo $alert['transaction_id']; ?></td>
                            <td><?php echo htmlspecialchars($alert['username']); ?></td>
                            <td><?php echo htmlspecialchars($alert['reason']); ?></td>
                            <td><?php echo getRiskLevelBadge($alert['risk_score']); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($alert['alert_time'])); ?></td>
                        </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="6">No fraud alerts found</td></tr>';
                        }
                        ?>
                    </tbody>
                 </table>
            </div>
        </div>

        <!-- COMPLAINTS SECTION -->
        <div id="complaints-section" class="content-section <?php echo isActive('complaints'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Complaints Management</h2>
            
            <div class="table-container">
                 <table>
                    <thead>
                         <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Complaint</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                         </tr>
                    </thead>
                    <tbody>
                        <?php
                        $complaints = $conn->query("
                            SELECT c.*, u.username 
                            FROM complaints c
                            JOIN users u ON c.user_id = u.user_id
                            ORDER BY c.created_at DESC
                            LIMIT 100
                        ");
                        if($complaints && $complaints->num_rows > 0) {
                            while($complaint = $complaints->fetch_assoc()):
                        ?>
                         <tr>
                             <td>#<?php echo $complaint['complaint_id']; ?></td>
                             <td><?php echo htmlspecialchars($complaint['username']); ?></td>
                             <td><?php echo htmlspecialchars(substr($complaint['description'], 0, 80)) . '...'; ?></td>
                             <td>
                                <span class="status-badge <?php 
                                    if($complaint['status'] == 'PENDING') echo 'status-pending';
                                    elseif($complaint['status'] == 'RESOLVED') echo 'status-active';
                                    else echo 'status-expired';
                                ?>"><?php echo $complaint['status']; ?></span>
                             </td>
                             <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                             <td>
                                <?php if($complaint['status'] == 'PENDING'): ?>
                                <button class="btn btn-sm btn-primary" onclick="resolveComplaint(<?php echo $complaint['complaint_id']; ?>)">
                                    <i class="fas fa-check"></i> Resolve
                                </button>
                                <?php endif; ?>
                             </td>
                         </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="6">No complaints found</td></tr>';
                        }
                        ?>
                    </tbody>
                 </table>
            </div>
        </div>

        <!-- REPORTS SECTION -->
        <div id="reports-section" class="content-section <?php echo isActive('reports'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Regulatory Reports</h2>
            
            <div class="filters-section">
                <div class="filter-group">
                    <label>Report Type</label>
                    <select id="reportType">
                        <option value="REGULATORY">Regulatory Report</option>
                        <option value="SYSTEM">System Overview</option>
                        <option value="COMPLIANCE">Compliance Report</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="reportStartDate" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                </div>
                
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="reportEndDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <button class="btn btn-primary" onclick="generateReport()">
                    <i class="fas fa-download"></i> Generate Report
                </button>
            </div>
            
            <div class="table-container" style="margin-top: 25px;">
                <h3 style="padding: 20px;">Generated Reports</h3>
                 <table>
                    <thead>
                         <tr>
                            <th>Report ID</th>
                            <th>Type</th>
                            <th>Generated At</th>
                            <th>Actions</th>
                         </tr>
                    </thead>
                    <tbody>
                        <?php
                        $generatedReports = $conn->prepare("
                            SELECT * FROM reports 
                            WHERE user_id = ? 
                            ORDER BY generated_at DESC 
                            LIMIT 20
                        ");
                        $generatedReports->bind_param("i", $regulator_id);
                        $generatedReports->execute();
                        $reportsResult = $generatedReports->get_result();
                        
                        if($reportsResult && $reportsResult->num_rows > 0) {
                            while($report = $reportsResult->fetch_assoc()):
                        ?>
                         <tr>
                             <td>#<?php echo $report['report_id']; ?></td>
                             <td><?php echo $report['report_type']; ?></td>
                             <td><?php echo date('M d, Y H:i', strtotime($report['generated_at'])); ?></td>
                             <td>
                                <button class="btn btn-sm btn-primary" onclick="downloadReport(<?php echo $report['report_id']; ?>)">
                                    <i class="fas fa-download"></i> Download
                                </button>
                             </td>
                         </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="4">No reports generated yet</td></tr>';
                        }
                        ?>
                    </tbody>
                 </table>
            </div>
        </div>

        <!-- AUDIT LOGS SECTION -->
        <div id="audit-section" class="content-section <?php echo isActive('audit'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 1.8rem;">Audit Logs</h2>
            
            <div class="table-container">
                 <table>
                    <thead>
                         <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action Type</th>
                            <th>Description</th>
                            <th>IP Address</th>
                         </tr>
                    </thead>
                    <tbody>
                        <?php
                        $audits = $conn->query("
                            SELECT a.*, u.username 
                            FROM audit_logs a
                            JOIN users u ON a.user_id = u.user_id
                            ORDER BY a.created_at DESC
                            LIMIT 200
                        ");
                        if($audits && $audits->num_rows > 0) {
                            while($audit = $audits->fetch_assoc()):
                        ?>
                         <tr>
                             <td><?php echo date('Y-m-d H:i:s', strtotime($audit['created_at'])); ?></td>
                             <td><?php echo htmlspecialchars($audit['username']); ?></td>
                             <td><span class="status-badge"><?php echo $audit['action_type']; ?></span></td>
                             <td><?php echo htmlspecialchars($audit['description']); ?></td>
                             <td><?php echo $audit['ip_address']; ?></td>
                         </tr>
                        <?php 
                            endwhile;
                        } else {
                            echo '<tr><td colspan="5">No audit logs found</td></tr>';
                        }
                        ?>
                    </tbody>
                 </table>
            </div>
        </div>

        <!-- Add Compliance Rule Modal -->
        <div class="modal" id="addRuleModal">
            <div class="modal-content">
                <h3>Add New Compliance Rule</h3>
                <form id="addRuleForm" onsubmit="addComplianceRule(event)">
                    <div class="filter-group">
                        <label>Rule Text</label>
                        <textarea name="rule_text" rows="6" required placeholder="Enter the compliance rule details..."></textarea>
                        <small style="color: var(--gray); margin-top: 5px; display: block;">This rule will be visible to all users in their compliance section.</small>
                    </div>
                    
                    <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal('addRuleModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Rule</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Compliance Rule Modal -->
        <div class="modal" id="editRuleModal">
            <div class="modal-content">
                <h3>Edit Compliance Rule</h3>
                <form id="editRuleForm" onsubmit="updateComplianceRule(event)">
                    <input type="hidden" name="rule_id" id="editRuleId">
                    <div class="filter-group">
                        <label>Rule Text</label>
                        <textarea name="rule_text" id="editRuleText" rows="6" required></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal('editRuleModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Rule</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resolve Complaint Modal -->
        <div class="modal" id="resolveComplaintModal">
            <div class="modal-content">
                <h3>Resolve Complaint</h3>
                <form id="resolveComplaintForm" onsubmit="submitResolution(event)">
                    <input type="hidden" name="complaint_id" id="complaintId">
                    
                    <div class="filter-group">
                        <label>Resolution Notes</label>
                        <textarea name="resolution" rows="5" required placeholder="Describe how this complaint was resolved..."></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal('resolveComplaintModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Resolution</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Chart instances
        let trendChart, categoryChart, subChart, fraudTrendChart, userGrowthChart;
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            startRealTimeUpdates();
            updateDateTime();
            loadNotifications();
        });

        // Initialize charts
        function initCharts() {
            // Trend Chart
            const trendCtx = document.getElementById('trendChart');
            if(trendCtx) {
                trendChart = new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($trendData['labels'] ?? []); ?>,
                        datasets: [{
                            label: 'Total Expenses (KSh)',
                            data: <?php echo json_encode($trendData['values'] ?? []); ?>,
                            borderColor: '#4361ee',
                            backgroundColor: 'rgba(67, 97, 238, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#4361ee',
                            pointBorderColor: '#fff',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' },
                            tooltip: { callbacks: { label: function(context) { return 'KSh ' + context.raw.toLocaleString(); } } }
                        },
                        scales: {
                            y: { beginAtZero: true, title: { display: true, text: 'Amount (KSh)' } }
                        }
                    }
                });
            }

            // Category Chart
            const categoryCtx = document.getElementById('categoryChart');
            if(categoryCtx) {
                categoryChart = new Chart(categoryCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?php echo json_encode($categoryData['labels'] ?? []); ?>,
                        datasets: [{
                            data: <?php echo json_encode($categoryData['values'] ?? []); ?>,
                            backgroundColor: ['#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e', '#95cf00', '#ff006e', '#8338ec'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: { callbacks: { label: function(context) { return context.label + ': KSh ' + context.raw.toLocaleString(); } } }
                        }
                    }
                });
            }

            // Subscription Chart
            const subCtx = document.getElementById('subChart');
            if(subCtx) {
                subChart = new Chart(subCtx, {
                    type: 'pie',
                    data: {
                        labels: <?php echo json_encode($subData['labels'] ?? []); ?>,
                        datasets: [{
                            data: <?php echo json_encode($subData['values'] ?? []); ?>,
                            backgroundColor: ['#4361ee', '#4cc9f0', '#f8961e']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            // Fraud Trend Chart
            const fraudCtx = document.getElementById('fraudTrendChart');
            if(fraudCtx) {
                fraudTrendChart = new Chart(fraudCtx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($fraudTrendData['labels'] ?? []); ?>,
                        datasets: [{
                            label: 'Fraud Alerts',
                            data: <?php echo json_encode($fraudTrendData['values'] ?? []); ?>,
                            backgroundColor: '#ef476f',
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true, title: { display: true, text: 'Number of Alerts' } }
                        }
                    }
                });
            }

            // User Growth Chart
            const growthCtx = document.getElementById('userGrowthChart');
            if(growthCtx) {
                userGrowthChart = new Chart(growthCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($userGrowthData['labels'] ?? []); ?>,
                        datasets: [{
                            label: 'New Users',
                            data: <?php echo json_encode($userGrowthData['values'] ?? []); ?>,
                            borderColor: '#06d6a0',
                            backgroundColor: 'rgba(6, 214, 160, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' }
                        },
                        scales: {
                            y: { beginAtZero: true, title: { display: true, text: 'Number of Users' } }
                        }
                    }
                });
            }
        }

        // Update date and time
        function updateDateTime() {
            const now = new Date();
            const timeElement = document.getElementById('currentTime');
            const dateElement = document.getElementById('currentDate');
            
            if(timeElement) {
                timeElement.textContent = now.toLocaleTimeString('en-US', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit'
                });
            }
            
            if(dateElement) {
                dateElement.textContent = now.toLocaleDateString('en-US', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
            }
        }

        // Toggle sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('mainContent').classList.toggle('expanded');
        }

        // Toggle dark mode
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const icon = document.querySelector('.dark-mode-toggle i');
            
            if(document.body.classList.contains('dark-mode')) {
                icon.classList.replace('fa-moon', 'fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                icon.classList.replace('fa-sun', 'fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Load saved dark mode
        if(localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            document.querySelector('.dark-mode-toggle i').classList.replace('fa-moon', 'fa-sun');
        }

        // Toggle notifications
        function toggleNotifications() {
            document.getElementById('notificationDropdown').classList.toggle('show');
            if(document.getElementById('notificationDropdown').classList.contains('show')) {
                loadNotifications();
            }
        }

        // Load notifications
        function loadNotifications() {
            fetch('get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('notificationList');
                    const badge = document.getElementById('notificationBadge');
                    
                    badge.textContent = data.unread_count;
                    
                    let html = '';
                    data.notifications.forEach(notif => {
                        html += `
                            <div class="notification-item ${notif.read_status ? '' : 'unread'}" 
                                 onclick="markNotificationRead(${notif.notification_id})">
                                ${notif.message}
                                <div class="notification-time">${notif.time_ago}</div>
                            </div>
                        `;
                    });
                    
                    list.innerHTML = html || '<div class="notification-item">No notifications</div>';
                })
                .catch(error => console.error('Error loading notifications:', error));
        }

        // Mark notification read
        function markNotificationRead(id) {
            fetch('regulator_module.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=mark_notification_read&notification_id=${id}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    loadNotifications();
                    toastr.success('Notification marked as read');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Mark all as read
        function markAllNotificationsRead(event) {
            event.stopPropagation();
            fetch('regulator_module.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all_notifications_read'
            })
            .then(response => response.json())
            .then(() => {
                loadNotifications();
                toastr.success('All notifications marked as read');
            })
            .catch(error => console.error('Error:', error));
        }

        // Show add rule modal
        function showAddRuleModal() {
            document.getElementById('addRuleModal').classList.add('active');
        }

        // Add compliance rule
        function addComplianceRule(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'add_compliance_rule');
            
            fetch('regulator_module.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    toastr.success(data.message);
                    closeModal('addRuleModal');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toastr.error(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Edit compliance rule
        function editComplianceRule(ruleId, ruleText) {
            document.getElementById('editRuleId').value = ruleId;
            document.getElementById('editRuleText').value = ruleText;
            document.getElementById('editRuleModal').classList.add('active');
        }

        // Update compliance rule
        function updateComplianceRule(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'update_compliance_rule');
            
            fetch('regulator_module.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    toastr.success(data.message);
                    closeModal('editRuleModal');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toastr.error(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Delete compliance rule
        function deleteComplianceRule(ruleId) {
            if(confirm('Are you sure you want to delete this compliance rule? This action cannot be undone.')) {
                fetch('regulator_module.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete_compliance_rule&rule_id=${ruleId}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        toastr.success(data.message);
                        document.getElementById(`rule-row-${ruleId}`).remove();
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Filter expenses
        function filterExpenses() {
            const startDate = document.getElementById('expenseStartDate').value;
            const endDate = document.getElementById('expenseEndDate').value;
            const userId = document.getElementById('expenseUserFilter').value;
            const categoryId = document.getElementById('expenseCategoryFilter').value;
            
            let url = `?section=expenses&start_date=${startDate}&end_date=${endDate}`;
            if(userId) url += `&user=${userId}`;
            if(categoryId) url += `&category=${categoryId}`;
            
            window.location.href = url;
        }

        // Reset expense filters
        function resetExpenseFilters() {
            window.location.href = '?section=expenses';
        }

        // Generate report
        function generateReport() {
            const reportType = document.getElementById('reportType').value;
            const startDate = document.getElementById('reportStartDate').value;
            const endDate = document.getElementById('reportEndDate').value;
            
            toastr.info('Generating report...');
            
            fetch('regulator_module.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=generate_regulatory_report&report_type=${reportType}&start_date=${startDate}&end_date=${endDate}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    toastr.success(data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    toastr.error('Failed to generate report');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Download report
        function downloadReport(reportId) {
            toastr.info('Downloading report...');
            window.open(`download_report.php?id=${reportId}`, '_blank');
        }

        // Show resolve complaint modal
        function resolveComplaint(id) {
            document.getElementById('complaintId').value = id;
            document.getElementById('resolveComplaintModal').classList.add('active');
        }

        // Submit resolution
        function submitResolution(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'resolve_complaint');
            
            fetch('regulator_module.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    toastr.success(data.message);
                    closeModal('resolveComplaintModal');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toastr.error(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Close modal
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        // Real-time updates
        function startRealTimeUpdates() {
            setInterval(() => {
                fetch('get_stats.php?role=regulator')
                    .then(response => response.json())
                    .then(data => {
                        console.log('Real-time update:', data);
                    })
                    .catch(error => console.error('Error:', error));
            }, 30000);
        }

        // Close notification dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            
            if(dropdown && bell && !bell.contains(event.target) && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });

        // Set interval for time update
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
<?php $conn->close(); ?>