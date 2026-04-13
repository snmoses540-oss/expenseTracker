<?php
require_once 'dbconnect.php';
session_start();

/* ================= HELPER FUNCTIONS ================= */

// Helper function to get support ticket status badge
function getTicketStatusBadge($status) {
    $badges = [
        'open' => '<span class="status-badge status-pending">Open</span>',
        'in_progress' => '<span class="status-badge" style="background: rgba(255, 209, 102, 0.15); color: #ffd166;">In Progress</span>',
        'resolved' => '<span class="status-badge status-active">Resolved</span>',
        'closed' => '<span class="status-badge status-expired">Closed</span>'
    ];
    return $badges[$status] ?? '<span class="status-badge">' . ucfirst($status) . '</span>';
}

// Helper function to get priority badge
function getPriorityBadge($priority) {
    $badges = [
        'low' => '<span class="status-badge" style="background: rgba(100, 116, 139, 0.15); color: #64748b;">Low</span>',
        'medium' => '<span class="status-badge" style="background: rgba(67, 97, 238, 0.15); color: #4361ee;">Medium</span>',
        'high' => '<span class="status-badge" style="background: rgba(239, 71, 111, 0.15); color: #ef476f;">High</span>',
        'urgent' => '<span class="status-badge" style="background: rgba(239, 71, 111, 0.25); color: #dc2626;">Urgent</span>'
    ];
    return $badges[$priority] ?? '<span class="status-badge">' . ucfirst($priority) . '</span>';
}



/* ================= SECURITY & AUTHENTICATION ================= */
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: login.php");
    exit();
}

// Verify user is ADMIN using roles table
$admin_check = $conn->prepare("
    SELECT r.role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.role_id 
    WHERE u.user_id = ?
");
$admin_check->bind_param("i", $_SESSION['user_id']);
$admin_check->execute();
$admin_result = $admin_check->get_result();
$admin_data = $admin_result->fetch_assoc();

if (!$admin_data || $admin_data['role_name'] !== 'ADMIN') {
    header("Location: admin_module.php");
    exit();
}

/* ================= PAGE SETTINGS ================= */
$section = $_GET['section'] ?? 'dashboard';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

/* ================= GET ADMIN INFO ================= */
$admin_id = $_SESSION['user_id'];
$admin_info = $conn->prepare("
    SELECT u.*, r.role_name, t.tier_name 
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    JOIN subscription_tiers t ON u.tier_id = t.tier_id
    WHERE u.user_id = ?
");
$admin_info->bind_param("i", $admin_id);
$admin_info->execute();
$admin = $admin_info->get_result()->fetch_assoc();

/* ================= DASHBOARD STATISTICS ================= */
$stats = [];

// Combined query for multiple stats with COALESCE to handle NULL values
$result = $conn->query("
    SELECT 
        COALESCE((SELECT COUNT(*) FROM users), 0) as total_users,
        COALESCE((SELECT COUNT(*) FROM expenses), 0) as total_expenses,
        COALESCE((SELECT SUM(amount) FROM expenses), 0) as total_amount,
        COALESCE((SELECT COUNT(*) FROM categories), 0) as total_categories,
        COALESCE((SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()), 0) as new_users_today,
        COALESCE((SELECT COUNT(*) FROM complaints WHERE status = 'PENDING'), 0) as pending_complaints,
        COALESCE((SELECT COUNT(*) FROM users WHERE subscription_status = 'ACTIVE'), 0) as active_subscriptions
");

// Check if query was successful and fetch data
if ($result && $result->num_rows > 0) {
    $data = $result->fetch_assoc();

    // Safely assign values with null coalescing operator
    $stats['total_users'] = $data['total_users'] ?? 0;
    $stats['total_expenses'] = $data['total_expenses'] ?? 0;
    $stats['total_amount'] = $data['total_amount'] ?? 0;
    $stats['total_categories'] = $data['total_categories'] ?? 0;
    $stats['new_users_today'] = $data['new_users_today'] ?? 0;
    $stats['pending_complaints'] = $data['pending_complaints'] ?? 0;
    $stats['active_subscriptions'] = $data['active_subscriptions'] ?? 0;
} else {
    // Set default values if query fails
    $stats['total_users'] = 0;
    $stats['total_expenses'] = 0;
    $stats['total_amount'] = 0;
    $stats['total_categories'] = 0;
    $stats['new_users_today'] = 0;
    $stats['pending_complaints'] = 0;
    $stats['active_subscriptions'] = 0;
}

// Unread notifications (still needs separate query with user_id)
$notif = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND read_status = FALSE");
if ($notif) {
    $notif->bind_param("i", $admin_id);
    $notif->execute();
    $notif_result = $notif->get_result();
    $notif_data = $notif_result->fetch_assoc();
    $stats['unread_notifications'] = $notif_data['count'] ?? 0;
} else {
    $stats['unread_notifications'] = 0;
}

/* ================= CHART DATA ================= */
// Pie Chart - Expenses by Category
$pieData = ['labels' => [], 'values' => []];
$pieQuery = $conn->query("
    SELECT c.name, COALESCE(SUM(e.amount), 0) as total
    FROM categories c
    LEFT JOIN expenses e ON c.category_id = e.category_id
    GROUP BY c.category_id
    ORDER BY total DESC
    LIMIT 10
");
if ($pieQuery && $pieQuery->num_rows > 0) {
    while ($row = $pieQuery->fetch_assoc()) {
        $pieData['labels'][] = $row['name'] ?? 'Unnamed';
        $pieData['values'][] = (float)($row['total'] ?? 0);
    }
}

// Bar Chart - Monthly Expenses (Last 6 months)
$barData = ['labels' => [], 'values' => []];
$barQuery = $conn->query("
    SELECT 
        DATE_FORMAT(expense_date, '%Y-%m') as month,
        SUM(amount) as total
    FROM expenses
    WHERE expense_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
    ORDER BY month ASC
");
if ($barQuery && $barQuery->num_rows > 0) {
    while ($row = $barQuery->fetch_assoc()) {
        $barData['labels'][] = date('M Y', strtotime(($row['month'] ?? '') . '-01'));
        $barData['values'][] = (float)($row['total'] ?? 0);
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
    while ($row = $subQuery->fetch_assoc()) {
        $subData['labels'][] = $row['tier_name'] ?? 'Unknown';
        $subData['values'][] = $row['count'] ?? 0;
    }
}

/* ================= HANDLE POST REQUESTS ================= */
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    switch ($_POST['action']) {
        case 'delete_user':
            $user_id = intval($_POST['user_id']);

            // Log to audit_logs
            logAdminAction($conn, $admin_id, 'DELETE_USER', "Deleted user ID: $user_id");

            // Create notification for user
            createNotification($conn, $user_id, "Your account has been deleted by an administrator.");

            // Delete user (cascades to expenses, notifications, etc.)
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);

            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'User deleted successfully';
            }
            break;

        case 'add_category':
            $name = trim($_POST['name']);
            $desc = trim($_POST['description']);

            $stmt = $conn->prepare("INSERT INTO categories (name, description, created_by) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $desc, $admin_id);

            if ($stmt->execute()) {
                logAdminAction($conn, $admin_id, 'ADD_CATEGORY', "Added category: $name");
                notifyAllUsers($conn, "New category '$name' has been added to the system.");
                $response['success'] = true;
                $response['message'] = 'Category added successfully';
            }
            break;

        case 'delete_category':
            $category_id = intval($_POST['category_id']);

            // Get category name first
            $catResult = $conn->query("SELECT name FROM categories WHERE category_id = $category_id");
            if ($catResult && $catResult->num_rows > 0) {
                $cat = $catResult->fetch_assoc();

                $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
                $stmt->bind_param("i", $category_id);

                if ($stmt->execute()) {
                    logAdminAction($conn, $admin_id, 'DELETE_CATEGORY', "Deleted category: {$cat['name']}");
                    notifyAllUsers($conn, "Category '{$cat['name']}' has been removed from the system.");
                    $response['success'] = true;
                    $response['message'] = 'Category deleted successfully';
                }
            } else {
                $response['message'] = 'Category not found';
            }
            break;

        case 'resolve_complaint':
            $complaint_id = intval($_POST['complaint_id']);
            $resolution = trim($_POST['resolution']);

            $stmt = $conn->prepare("
                UPDATE complaints 
                SET status = 'RESOLVED', resolution = ?, reviewed_by = ? 
                WHERE complaint_id = ?
            ");
            $stmt->bind_param("sii", $resolution, $admin_id, $complaint_id);

            if ($stmt->execute()) {
                logAdminAction($conn, $admin_id, 'RESOLVE_COMPLAINT', "Resolved complaint #$complaint_id");
                $response['success'] = true;
                $response['message'] = 'Complaint resolved';
            }
            break;

        case 'mark_notification_read':
            $notif_id = intval($_POST['notification_id']);
            $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE notification_id = ?");
            $stmt->bind_param("i", $notif_id);
            $stmt->execute();
            $response['success'] = true;
            break;

        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE user_id = ? AND read_status = FALSE");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $response['success'] = true;
            break;

        case 'update_subscription':
            $user_id = intval($_POST['user_id']);
            $status = $_POST['status'];

            $stmt = $conn->prepare("UPDATE users SET subscription_status = ? WHERE user_id = ?");
            $stmt->bind_param("si", $status, $user_id);

            if ($stmt->execute()) {
                logAdminAction($conn, $admin_id, 'UPDATE_SUBSCRIPTION', "Updated user $user_id subscription to $status");
                createNotification($conn, $user_id, "Your subscription status has been updated to $status");
                $response['success'] = true;
                $response['message'] = 'Subscription updated successfully';
            }
            break;

        case 'add_compliance_rule':
            $rule_text = trim($_POST['rule_text']);

            $stmt = $conn->prepare("INSERT INTO compliance_rules (regulator_id, rule_text) VALUES (?, ?)");
            $stmt->bind_param("is", $admin_id, $rule_text);

            if ($stmt->execute()) {
                logAdminAction($conn, $admin_id, 'ADD_COMPLIANCE_RULE', "Added compliance rule: " . substr($rule_text, 0, 100));

                // Notify all users about the new compliance rule
                $notifyMsg = "A new compliance rule has been added to the system. Please review it in the Compliance section.";
                $allUsers = $conn->query("SELECT user_id FROM users");
                if ($allUsers && $allUsers->num_rows > 0) {
                    $notifyStmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    while ($user = $allUsers->fetch_assoc()) {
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

            case 'update_ticket_status':
    $ticket_id = intval($_POST['ticket_id']);
    $status = $_POST['status'];
    $admin_response = trim($_POST['admin_response'] ?? '');
    
    // Update ticket status
    $stmt = $conn->prepare("UPDATE support_tickets SET status = ?, admin_response = ?, responded_at = NOW() WHERE ticket_id = ?");
    $stmt->bind_param("ssi", $status, $admin_response, $ticket_id);
    
    if($stmt->execute()) {
        // Get user_id for notification
        $getTicket = $conn->prepare("SELECT user_id, subject FROM support_tickets WHERE ticket_id = ?");
        $getTicket->bind_param("i", $ticket_id);
        $getTicket->execute();
        $ticket = $getTicket->get_result()->fetch_assoc();
        
        // Notify user about ticket update
        $notifyMsg = "Support ticket #$ticket_id status updated to " . strtoupper($status) . ". " . ($admin_response ? "Admin response: " . substr($admin_response, 0, 100) : "");
        createNotification($conn, $ticket['user_id'], $notifyMsg);
        
        logAdminAction($conn, $admin_id, 'UPDATE_TICKET', "Updated ticket #$ticket_id to status: $status");
        $response['success'] = true;
        $response['message'] = 'Ticket status updated successfully';
    } else {
        $response['message'] = 'Failed to update ticket status';
    }
    break;
    
case 'delete_ticket':
    $ticket_id = intval($_POST['ticket_id']);
    
    $stmt = $conn->prepare("DELETE FROM support_tickets WHERE ticket_id = ?");
    $stmt->bind_param("i", $ticket_id);
    
    if($stmt->execute()) {
        logAdminAction($conn, $admin_id, 'DELETE_TICKET', "Deleted support ticket #$ticket_id");
        $response['success'] = true;
        $response['message'] = 'Ticket deleted successfully';
    } else {
        $response['message'] = 'Failed to delete ticket';
    }
    break;

        case 'delete_compliance_rule':
            $rule_id = intval($_POST['rule_id']);

            $stmt = $conn->prepare("DELETE FROM compliance_rules WHERE rule_id = ?");
            $stmt->bind_param("i", $rule_id);

            if ($stmt->execute()) {
                logAdminAction($conn, $admin_id, 'DELETE_COMPLIANCE_RULE', "Deleted compliance rule ID: $rule_id");
                $response['success'] = true;
                $response['message'] = 'Compliance rule deleted successfully';
            } else {
                $response['message'] = 'Failed to delete compliance rule';
            }
            break;

        case 'reply_to_message':
            $message_id = intval($_POST['message_id']);
            $reply_text = trim($_POST['reply_text']);

            // Get the user_id for this message
            $getMsg = $conn->prepare("SELECT user_id, subject FROM admin_messages WHERE message_id = ?");
            $getMsg->bind_param("i", $message_id);
            $getMsg->execute();
            $msgData = $getMsg->get_result()->fetch_assoc();

            if ($msgData) {
                $stmt = $conn->prepare("UPDATE admin_messages SET admin_reply = ?, replied_at = NOW(), status = 'replied' WHERE message_id = ?");
                $stmt->bind_param("si", $reply_text, $message_id);

                if ($stmt->execute()) {
                    // Notify the user
                    createNotification($conn, $msgData['user_id'], "Admin replied to your message: " . $msgData['subject']);
                    logAdminAction($conn, $admin_id, 'REPLY_MESSAGE', "Replied to message #$message_id");
                    $response['success'] = true;
                    $response['message'] = 'Reply sent successfully';
                } else {
                    $response['message'] = 'Failed to send reply';
                }
            } else {
                $response['message'] = 'Message not found';
            }
            break;
    }

    echo json_encode($response);
    exit();
}

/* ================= GREETING ================= */
$hour = date('H');
if ($hour < 12) $greeting = "Good Morning";
elseif ($hour < 17) $greeting = "Good Afternoon";
elseif ($hour < 22) $greeting = "Good Evening";
else $greeting = "Good Night";

// Function to check active section
function isActive($sectionName)
{
    global $section;
    return $section === $sectionName ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Expense Tracker Pro</title>

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Toastr Notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Custom CSS -->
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
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.3);
                opacity: 0.7;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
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

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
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
            0% {
                transform: rotate(45deg) translateY(-100%);
            }

            20% {
                transform: rotate(45deg) translateY(100%);
            }

            100% {
                transform: rotate(45deg) translateY(100%);
            }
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 24px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .card-info h3 {
            font-size: 0.95rem;
            color: var(--gray);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
        }

        .card-icon {
            font-size: 3rem;
            color: rgba(67, 97, 238, 0.15);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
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
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
        }

        .dark-mode .chart-card h3 {
            color: var(--light);
        }

        /* Fixed CSS for btn-danger */
        .btn-danger {
            background: var(--danger);
            color: white;
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 20px;
            overflow: auto;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8fafc;
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        tr:hover {
            background: #f8fafc;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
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

        /* Filters */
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
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--gray);
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--light-gray);
            border-radius: 12px;
            font-size: 0.95rem;
            transition: var(--transition);
            background: white;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        /* Buttons */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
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
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        /* Search Box */
        .search-box {
            position: relative;
            margin-bottom: 25px;
        }

        .search-box input {
            width: 100%;
            padding: 16px 50px 16px 20px;
            border: 2px solid var(--light-gray);
            border-radius: 16px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            font-size: 1.2rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-link {
            padding: 10px 16px;
            border: 2px solid var(--light-gray);
            border-radius: 10px;
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }

        .page-link:hover,
        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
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
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .modal-content {
            background: white;
            padding: 35px;
            border-radius: 30px;
            max-width: 550px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-content h3 {
            margin-bottom: 25px;
            font-size: 1.8rem;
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

        /* Action Links */
        .action-link {
            color: var(--danger);
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 8px;
            transition: var(--transition);
            font-weight: 500;
        }

        .action-link:hover {
            background: rgba(239, 71, 111, 0.1);
        }

        .edit-link {
            color: var(--primary);
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 8px;
            margin-right: 5px;
            font-weight: 500;
        }

        .edit-link:hover {
            background: rgba(67, 97, 238, 0.1);
        }

        /* Responsive */
        @media (max-width: 1024px) {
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
                <a href="?section=users" class="nav-link <?php echo isActive('users'); ?>">
                    <i class="fas fa-users-cog"></i>
                    <span>User Management</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=categories" class="nav-link <?php echo isActive('categories'); ?>">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=expenses" class="nav-link <?php echo isActive('expenses'); ?>">
                    <i class="fas fa-receipt"></i>
                    <span>Expenses</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=subscriptions" class="nav-link <?php echo isActive('subscriptions'); ?>">
                    <i class="fas fa-crown"></i>
                    <span>Subscriptions</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=complaints" class="nav-link <?php echo isActive('complaints'); ?>">
                    <i class="fas fa-headset"></i>
                    <span>Complaints</span>
                    <?php if ($stats['pending_complaints'] > 0): ?>
                        <span class="notification-badge" style="position: static; margin-left: 10px; display: inline-block;"><?php echo $stats['pending_complaints']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=transactions" class="nav-link <?php echo isActive('transactions'); ?>">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transactions</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=reports" class="nav-link <?php echo isActive('reports'); ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=audit" class="nav-link <?php echo isActive('audit'); ?>">
                    <i class="fas fa-history"></i>
                    <span>Audit Logs</span>
                </a>
            </li>
            <li class="nav-item">
    <a href="?section=tickets" class="nav-link <?php echo isActive('tickets'); ?>">
        <i class="fas fa-ticket-alt"></i>
        <span>Support Tickets</span>
        <?php
        // Get count of open tickets
        $openTickets = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'open' OR status = 'in_progress'");
        $openCount = $openTickets ? $openTickets->fetch_assoc()['count'] : 0;
        if($openCount > 0):
        ?>
        <span class="notification-badge" style="position: static; margin-left: 10px; display: inline-block;"><?php echo $openCount; ?></span>
        <?php endif; ?>
    </a>
</li>
            <li class="nav-item">
                <a href="?section=notifications" class="nav-link <?php echo isActive('notifications'); ?>">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=compliance" class="nav-link <?php echo isActive('compliance'); ?>">
                    <i class="fas fa-gavel"></i>
                    <span>Compliance</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?section=messages" class="nav-link <?php echo isActive('messages'); ?>">
                    <i class="fas fa-envelope"></i>
                    <span>User Messages</span>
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
                    <i class="fas fa-user-shield"></i>
                    <span><?php echo htmlspecialchars($admin['username'] ?? 'Admin'); ?></span>
                </div>
            </div>
        </div>

        <!-- Welcome Banner (Dashboard only) -->
        <?php if ($section == 'dashboard'): ?>
            <div class="welcome-banner">
                <div class="welcome-content">
                    <h1 class="welcome-title"><?php echo $greeting; ?>, <?php echo htmlspecialchars($admin['username'] ?? 'Admin'); ?>! </h1>
                    <p class="welcome-subtitle">Welcome to your expense management dashboard. Here's your system overview.</p>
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
                        <h3>Total Users</h3>
                        <div class="card-number" id="totalUsers"><?php echo $stats['total_users']; ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Total Expenses</h3>
                        <div class="card-number" id="totalExpenses"><?php echo $stats['total_expenses']; ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Total Amount</h3>
                        <div class="card-number">KSh <?php echo number_format($stats['total_amount'], 2); ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Categories</h3>
                        <div class="card-number"><?php echo $stats['total_categories']; ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Active Subs</h3>
                        <div class="card-number"><?php echo $stats['active_subscriptions']; ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-crown"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>New Today</h3>
                        <div class="card-number"><?php echo $stats['new_users_today']; ?></div>
                    </div>
                    <div class="card-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie" style="margin-right: 10px; color: var(--primary);"></i>Expense by Category</h3>
                    <div class="chart-container">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar" style="margin-right: 10px; color: var(--primary);"></i>Monthly Expenses</h3>
                    <div class="chart-container">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie" style="margin-right: 10px; color: var(--primary);"></i>Subscription Distribution</h3>
                    <div class="chart-container">
                        <canvas id="subChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <h3><i class="fas fa-chart-line" style="margin-right: 10px; color: var(--primary);"></i>Recent Activity</h3>
                    <div class="table-container" style="margin-bottom: 0;">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody id="recentActivityList">
                                <?php
                                $activity = $conn->query("
                                    SELECT a.*, u.username 
                                    FROM audit_logs a
                                    JOIN users u ON a.user_id = u.user_id
                                    ORDER BY a.created_at DESC
                                    LIMIT 5
                                ");
                                if ($activity && $activity->num_rows > 0) {
                                    while ($row = $activity->fetch_assoc()):
                                ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['username'] ?? 'Unknown'); ?></td>
                                            <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>
                                            <td><?php echo date('H:i', strtotime($row['created_at'] ?? 'now')); ?></td>
                                        </tr>
                                <?php
                                    endwhile;
                                } else {
                                    echo '<tr><td colspan="3">No recent activity</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- USERS SECTION -->
        <div id="users-section" class="content-section <?php echo isActive('users'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">User Management</h2>

            <div class="search-box">
                <input type="text" id="searchUser" placeholder="Search users by name, email, or subscription...">
                <i class="fas fa-search"></i>
            </div>

            <div class="table-container" id="userTable">
                <?php
                $userQuery = "
                    SELECT u.*, r.role_name, t.tier_name 
                    FROM users u
                    JOIN roles r ON u.role_id = r.role_id
                    JOIN subscription_tiers t ON u.tier_id = t.tier_id
                    ORDER BY u.created_at DESC
                    LIMIT $offset, $limit
                ";
                $users = $conn->query($userQuery);
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Tier</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users && $users->num_rows > 0): ?>
                            <?php while ($user = $users->fetch_assoc()):
                                $statusClass = '';
                                if ($user['subscription_status'] == 'ACTIVE') $statusClass = 'status-active';
                                elseif ($user['subscription_status'] == 'EXPIRED') $statusClass = 'status-expired';
                                else $statusClass = 'status-pending';
                            ?>
                                <tr>
                                    <td>#<?php echo $user['user_id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                    <td><span class="status-badge" style="background: rgba(67,97,238,0.1); color: var(--primary);"><?php echo $user['role_name'] ?? ''; ?></span></td>
                                    <td><?php echo $user['tier_name'] ?? ''; ?></td>
                                    <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $user['subscription_status'] ?? ''; ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'] ?? 'now')); ?></td>
                                    <td>
                                        <a href="#" class="edit-link" onclick="editUser(<?php echo $user['user_id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" class="action-link" onclick="deleteUser(<?php echo $user['user_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php
            $totalUsersResult = $conn->query("SELECT COUNT(*) as count FROM users");
            $totalUsers = $totalUsersResult ? $totalUsersResult->fetch_assoc()['count'] : 0;
            $totalPages = ceil($totalUsers / $limit);
            ?>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?section=users&page=<?php echo $i; ?>" class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- CATEGORIES SECTION -->
        <div id="categories-section" class="content-section <?php echo isActive('categories'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Manage Categories</h2>

            <button class="btn btn-primary" onclick="showAddCategoryModal()" style="margin-bottom: 25px;">
                <i class="fas fa-plus"></i> Add New Category
            </button>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $categories = $conn->query("
                            SELECT c.*, u.username 
                            FROM categories c 
                            LEFT JOIN users u ON c.created_by = u.user_id 
                            ORDER BY c.created_at DESC
                        ");
                        if ($categories && $categories->num_rows > 0) {
                            while ($cat = $categories->fetch_assoc()):
                        ?>
                                <tr>
                                    <td>#<?php echo $cat['category_id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cat['description']); ?></td>
                                    <td><?php echo htmlspecialchars($cat['username'] ?? 'System'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($cat['created_at'])); ?></td>
                                    <td>
                                        <a href="#" class="action-link" onclick="deleteCategory(<?php echo $cat['category_id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        } else {
                            echo '<tr><td colspan="6">No categories found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- EXPENSES SECTION -->
        <div id="expenses-section" class="content-section <?php echo isActive('expenses'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Expense Management</h2>

            <div class="filters-section">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Date</label>
                    <input type="date" id="filterDate" value="<?php echo $_GET['date'] ?? ''; ?>">
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-tag"></i> Category</label>
                    <select id="filterCategory">
                        <option value="">All Categories</option>
                        <?php
                        $cats = $conn->query("SELECT * FROM categories ORDER BY name");
                        if ($cats && $cats->num_rows > 0) {
                            while ($c = $cats->fetch_assoc()):
                        ?>
                                <option value="<?php echo $c['category_id']; ?>" <?php echo ($_GET['category'] ?? '') == $c['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo $c['name']; ?>
                                </option>
                        <?php
                            endwhile;
                        }
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-user"></i> User</label>
                    <select id="filterUser">
                        <option value="">All Users</option>
                        <?php
                        $users = $conn->query("SELECT user_id, username FROM users ORDER BY username");
                        if ($users && $users->num_rows > 0) {
                            while ($u = $users->fetch_assoc()):
                        ?>
                                <option value="<?php echo $u['user_id']; ?>" <?php echo ($_GET['user'] ?? '') == $u['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo $u['username']; ?>
                                </option>
                        <?php
                            endwhile;
                        }
                        ?>
                    </select>
                </div>

                <button class="btn btn-primary" onclick="filterExpenses()">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>

                <button class="btn" onclick="resetFilters()">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>

            <div class="table-container" id="expensesTable">
                <?php
                $where = "WHERE 1=1";
                if (!empty($_GET['date'])) {
                    $date = $conn->real_escape_string($_GET['date']);
                    $where .= " AND DATE(e.expense_date) = '$date'";
                }
                if (!empty($_GET['category'])) {
                    $cat = intval($_GET['category']);
                    $where .= " AND e.category_id = $cat";
                }
                if (!empty($_GET['user'])) {
                    $user = intval($_GET['user']);
                    $where .= " AND e.user_id = $user";
                }

                $expenses = $conn->query("
                    SELECT e.*, u.username, c.name as category_name
                    FROM expenses e
                    JOIN users u ON e.user_id = u.user_id
                    JOIN categories c ON e.category_id = c.category_id
                    $where
                    ORDER BY e.expense_date DESC
                    LIMIT 100
                ");
                ?>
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
                        <?php if ($expenses && $expenses->num_rows > 0): ?>
                            <?php while ($exp = $expenses->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $exp['expense_id']; ?></td>
                                    <td><?php echo htmlspecialchars($exp['username']); ?></td>
                                    <td><?php echo htmlspecialchars($exp['category_name']); ?></td>
                                    <td><strong>KSh <?php echo number_format($exp['amount'], 2); ?></strong></td>
                                    <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                    <td><span class="status-badge" style="background: rgba(76,201,240,0.1); color: var(--info);"><?php echo $exp['source']; ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">No expenses found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUBSCRIPTIONS SECTION -->
        <div id="subscriptions-section" class="content-section <?php echo isActive('subscriptions'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Subscription Management</h2>

            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                <?php
                $tierStats = $conn->query("
                    SELECT t.tier_name, COUNT(*) as count 
                    FROM users u
                    JOIN subscription_tiers t ON u.tier_id = t.tier_id
                    GROUP BY t.tier_id
                ");
                if ($tierStats && $tierStats->num_rows > 0) {
                    while ($tier = $tierStats->fetch_assoc()):
                ?>
                        <div class="card">
                            <div class="card-info">
                                <h3><?php echo $tier['tier_name']; ?> Users</h3>
                                <div class="card-number"><?php echo $tier['count']; ?></div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-crown"></i>
                            </div>
                        </div>
                <?php
                    endwhile;
                }
                ?>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Tier</th>
                            <th>Status</th>
                            <th>Trial Period</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $subs = $conn->query("
                            SELECT u.*, t.tier_name 
                            FROM users u
                            JOIN subscription_tiers t ON u.tier_id = t.tier_id
                            ORDER BY u.created_at DESC
                            LIMIT 50
                        ");
                        if ($subs && $subs->num_rows > 0) {
                            while ($sub = $subs->fetch_assoc()):
                        ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sub['username']); ?></td>
                                    <td><strong><?php echo $sub['tier_name']; ?></strong></td>
                                    <td>
                                        <select class="status-select" onchange="updateSubscription(<?php echo $sub['user_id']; ?>, this.value)">
                                            <option value="ACTIVE" <?php echo $sub['subscription_status'] == 'ACTIVE' ? 'selected' : ''; ?>>ACTIVE</option>
                                            <option value="EXPIRED" <?php echo $sub['subscription_status'] == 'EXPIRED' ? 'selected' : ''; ?>>EXPIRED</option>
                                            <option value="CANCELLED" <?php echo $sub['subscription_status'] == 'CANCELLED' ? 'selected' : ''; ?>>CANCELLED</option>
                                        </select>
                                    </td>
                                    <td>
                                        <?php
                                        if ($sub['trial_start'] && $sub['trial_end']) {
                                            echo date('M d', strtotime($sub['trial_start'])) . ' - ' . date('M d', strtotime($sub['trial_end']));
                                        } else {
                                            echo 'No trial';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="sendSubscriptionNotification(<?php echo $sub['user_id']; ?>)">
                                            <i class="fas fa-bell"></i>
                                        </button>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        } else {
                            echo '<tr><td colspan="5">No subscriptions found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- COMPLAINTS SECTION -->
        <div id="complaints-section" class="content-section <?php echo isActive('complaints'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Support Complaints</h2>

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
                        ");
                        if ($complaints && $complaints->num_rows > 0) {
                            while ($complaint = $complaints->fetch_assoc()):
                        ?>
                                <tr>
                                    <td>#<?php echo $complaint['complaint_id']; ?></td>
                                    <td><?php echo htmlspecialchars($complaint['username']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($complaint['description'], 0, 50)) . '...'; ?></td>
                                    <td>
                                        <span class="status-badge <?php
                                                                    if ($complaint['status'] == 'PENDING') echo 'status-pending';
                                                                    elseif ($complaint['status'] == 'RESOLVED') echo 'status-active';
                                                                    else echo 'status-expired';
                                                                    ?>"><?php echo $complaint['status']; ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                    <td>
                                        <?php if ($complaint['status'] == 'PENDING'): ?>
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

        <!-- TRANSACTIONS SECTION -->
        <div id="transactions-section" class="content-section <?php echo isActive('transactions'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Transaction Monitoring</h2>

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
                        if ($transactions && $transactions->num_rows > 0) {
                            while ($trans = $transactions->fetch_assoc()):
                        ?>
                                <tr>
                                    <td>#<?php echo $trans['transaction_id']; ?></td>
                                    <td><?php echo $trans['reference_code'] ?? 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($trans['username']); ?></td>
                                    <td><strong>KSh <?php echo number_format($trans['amount'], 2); ?></strong></td>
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

        <!-- REPORTS SECTION -->
        <div id="reports-section" class="content-section <?php echo isActive('reports'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Generate Reports</h2>

            <div class="filters-section">
                <div class="filter-group">
                    <label>Report Type</label>
                    <select id="reportType">
                        <option value="PERSONAL">Personal Expenses</option>
                        <option value="SYSTEM">System Overview</option>
                        <option value="REGULATORY">Regulatory Report</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Month</label>
                    <select id="reportMonth">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $m == date('n') ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Year</label>
                    <select id="reportYear">
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button class="btn btn-primary" onclick="generateReport()">
                    <i class="fas fa-download"></i> Generate PDF
                </button>

                <button class="btn" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </button>
            </div>

            <div class="chart-card">
                <h3>Report Preview</h3>
                <div class="chart-container">
                    <canvas id="reportsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- AUDIT LOGS SECTION -->
        <div id="audit-section" class="content-section <?php echo isActive('audit'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Audit Logs</h2>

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
                        if ($audits && $audits->num_rows > 0) {
                            while ($audit = $audits->fetch_assoc()):
                        ?>
                                <tr>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($audit['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($audit['username']); ?></td>
                                    <td><span class="status-badge" style="background: rgba(67,97,238,0.1); color: var(--primary);"><?php echo $audit['action_type']; ?></span></td>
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

        <!-- NOTIFICATIONS SECTION -->
        <div id="notifications-section" class="content-section <?php echo isActive('notifications'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">All Notifications</h2>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $allNotifs = $conn->query("
                            SELECT n.*, u.username 
                            FROM notifications n
                            JOIN users u ON n.user_id = u.user_id
                            ORDER BY n.created_at DESC
                            LIMIT 100
                        ");
                        if ($allNotifs && $allNotifs->num_rows > 0) {
                            while ($notif = $allNotifs->fetch_assoc()):
                        ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($notif['username']); ?></td>
                                    <td><?php echo htmlspecialchars($notif['message']); ?></td>
                                    <td><span class="status-badge <?php echo $notif['read_status'] ? 'status-active' : 'status-pending'; ?>"><?php echo $notif['read_status'] ? 'Read' : 'Unread'; ?></span></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></td>
                                </tr>
                        <?php
                            endwhile;
                        } else {
                            echo '<tr><td colspan="4">No notifications found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUPPORT TICKETS SECTION -->
<div id="tickets-section" class="content-section <?php echo isActive('tickets'); ?>">
    <h2 style="margin-bottom: 25px; font-size: 2rem;">Support Tickets</h2>
    
    <div class="filters-section">
        <div class="filter-group">
            <label><i class="fas fa-filter"></i> Status</label>
            <select id="ticketStatusFilter" onchange="filterTickets()">
                <option value="">All Status</option>
                <option value="open">Open</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label><i class="fas fa-flag"></i> Priority</label>
            <select id="ticketPriorityFilter" onchange="filterTickets()">
                <option value="">All Priorities</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label><i class="fas fa-search"></i> Search</label>
            <input type="text" id="ticketSearch" placeholder="Search by subject or user..." onkeyup="filterTickets()">
        </div>
        
        <button class="btn btn-primary" onclick="resetTicketFilters()">
            <i class="fas fa-redo"></i> Reset
        </button>
    </div>
    
    <div class="table-container">
        <table id="ticketsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="ticketsList">
                <?php
                $ticketsQuery = "SELECT st.*, u.username 
                                FROM support_tickets st
                                JOIN users u ON st.user_id = u.user_id
                                ORDER BY 
                                    CASE st.priority 
                                        WHEN 'urgent' THEN 1
                                        WHEN 'high' THEN 2
                                        WHEN 'medium' THEN 3
                                        WHEN 'low' THEN 4
                                    END ASC,
                                    st.created_at DESC
                                LIMIT 100";
                $tickets = $conn->query($ticketsQuery);
                
                if($tickets && $tickets->num_rows > 0) {
                    while($ticket = $tickets->fetch_assoc()):
                ?>
                <tr id="ticket-row-<?php echo $ticket['ticket_id']; ?>" class="ticket-row" data-status="<?php echo $ticket['status']; ?>" data-priority="<?php echo $ticket['priority']; ?>" data-search="<?php echo strtolower($ticket['subject'] . ' ' . $ticket['username']); ?>">
                    <td>#<?php echo $ticket['ticket_id']; ?></td>
                    <td><?php echo htmlspecialchars($ticket['username']); ?></td>
                    <td><strong><?php echo htmlspecialchars($ticket['subject']); ?></strong></td>
                    <td><?php echo htmlspecialchars(substr($ticket['message'], 0, 80)) . '...'; ?></td>
                    <td><?php echo getPriorityBadge($ticket['priority']); ?></td>
                    <td><?php echo getTicketStatusBadge($ticket['status']); ?></td>
                    <td><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="updateTicketStatus(<?php echo $ticket['ticket_id']; ?>, '<?php echo $ticket['subject']; ?>')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteTicket(<?php echo $ticket['ticket_id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php 
                    endwhile;
                } else {
                    echo '<tr><td colspan="8" style="text-align: center;">No support tickets found</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View Ticket Modal -->
<div class="modal" id="viewTicketModal">
    <div class="modal-content" style="max-width: 700px;">
        <h3>Support Ticket Details</h3>
        <div id="ticketDetails"></div>
        <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
            <button type="button" class="btn" onclick="closeModal('viewTicketModal')">Close</button>
        </div>
    </div>
</div>

<!-- Update Ticket Status Modal -->
<div class="modal" id="updateTicketModal">
    <div class="modal-content" style="max-width: 700px;">
        <h3>Update Support Ticket</h3>
        <form id="updateTicketForm" onsubmit="submitTicketUpdate(event)">
            <input type="hidden" name="ticket_id" id="updateTicketId">
            
            <div class="filter-group">
                <label><i class="fas fa-tag"></i> Subject</label>
                <input type="text" id="ticketSubject" readonly style="background: #f5f5f5;">
            </div>
            
            <div class="filter-group">
                <label><i class="fas fa-flag"></i> Status</label>
                <select name="status" id="ticketStatus" required>
                    <option value="open">Open</option>
                    <option value="in_progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label><i class="fas fa-reply"></i> Admin Response (Optional)</label>
                <textarea name="admin_response" rows="5" placeholder="Type your response to the user..."></textarea>
                <small style="color: var(--gray); margin-top: 5px; display: block;">This will be sent as a notification to the user.</small>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                <button type="button" class="btn" onclick="closeModal('updateTicketModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Ticket</button>
            </div>
        </form>
    </div>
</div>

        <!-- COMPLIANCE SECTION -->
        <div id="compliance-section" class="content-section <?php echo isActive('compliance'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">Compliance Rules Management</h2>

            <button class="btn btn-primary" onclick="showAddRuleModal()" style="margin-bottom: 25px;">
                <i class="fas fa-plus"></i> Add Compliance Rule
            </button>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Rule</th>
                            <th>Created By</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="complianceRulesList">
                        <?php
                        $rules = $conn->query("
                            SELECT cr.*, u.username 
                            FROM compliance_rules cr
                            JOIN users u ON cr.regulator_id = u.user_id
                            ORDER BY cr.created_at DESC
                        ");
                        if ($rules && $rules->num_rows > 0) {
                            while ($rule = $rules->fetch_assoc()):
                        ?>
                                <tr id="rule-row-<?php echo $rule['rule_id']; ?>">
                                    <td>#<?php echo $rule['rule_id']; ?></td>
                                    <td><?php echo htmlspecialchars($rule['rule_text']); ?></td>
                                    <td><?php echo htmlspecialchars($rule['username']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($rule['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-danger" onclick="deleteComplianceRule(<?php echo $rule['rule_id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        } else {
                            echo '<tr><td colspan="5" style="text-align: center;">No compliance rules found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- USER MESSAGES SECTION -->
        <div id="messages-section" class="content-section <?php echo isActive('messages'); ?>">
            <h2 style="margin-bottom: 25px; font-size: 2rem;">User Messages</h2>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Received</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $messages = $conn->query("
                            SELECT am.*, u.username 
                            FROM admin_messages am
                            JOIN users u ON am.user_id = u.user_id
                            ORDER BY am.created_at DESC
                            LIMIT 100
                        ");
                        if ($messages && $messages->num_rows > 0) {
                            while ($msg = $messages->fetch_assoc()):
                        ?>
                                <tr>
                                    <td>#<?php echo $msg['message_id']; ?></td>
                                    <td><?php echo htmlspecialchars($msg['username']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($msg['subject']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(substr($msg['message'], 0, 100)) . '...'; ?></td>
                                    <td>
                                        <span class="status-badge <?php
                                                                    if ($msg['status'] == 'unread') echo 'status-pending';
                                                                    elseif ($msg['status'] == 'read') echo 'status-active';
                                                                    else echo 'status-active';
                                                                    ?>">
                                            <?php echo ucfirst($msg['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewMessage(<?php echo $msg['message_id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <?php if ($msg['admin_reply'] == null): ?>
                                            <button class="btn btn-sm btn-primary" onclick="replyToMessage(<?php echo $msg['message_id']; ?>, '<?php echo addslashes($msg['subject']); ?>')">
                                                <i class="fas fa-reply"></i> Reply
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        } else {
                            echo '<tr><td colspan="7">No messages found</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Category Modal -->
        <div class="modal" id="addCategoryModal">
            <div class="modal-content">
                <h3>Add New Category</h3>
                <form id="addCategoryForm" onsubmit="addCategory(event)">
                    <div class="filter-group">
                        <label>Category Name</label>
                        <input type="text" name="name" required placeholder="e.g., Office Supplies">
                    </div>

                    <div class="filter-group">
                        <label>Description</label>
                        <textarea name="description" rows="4" placeholder="Category description..."></textarea>
                    </div>

                    <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal('addCategoryModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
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

        <!-- View Message Modal -->
        <div class="modal" id="viewMessageModal">
            <div class="modal-content" style="max-width: 700px;">
                <h3>Message Details</h3>
                <div id="messageDetails"></div>
                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                    <button type="button" class="btn" onclick="closeModal('viewMessageModal')">Close</button>
                </div>
            </div>
        </div>

        <!-- Reply to Message Modal -->
        <div class="modal" id="replyMessageModal">
            <div class="modal-content" style="max-width: 700px;">
                <h3>Reply to Message</h3>
                <form id="replyMessageForm" onsubmit="sendReply(event)">
                    <input type="hidden" name="message_id" id="replyMessageId">
                    <div class="filter-group">
                        <label>Subject</label>
                        <input type="text" id="replySubject" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="filter-group">
                        <label>Your Reply</label>
                        <textarea name="reply_text" rows="6" required placeholder="Type your reply here..."></textarea>
                    </div>

                    <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal('replyMessageModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Chart instances
        let pieChart, barChart, subChart, reportsChart;

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            startRealTimeUpdates();
            updateDateTime();
            loadNotifications();

            if (window.location.search.includes('section=notifications')) {
                loadAllNotifications();
            }

            // Live search
            document.getElementById('searchUser')?.addEventListener('keyup', function() {
                liveSearchUsers(this.value);
            });

            // Handle browser back/forward
            window.addEventListener('popstate', function() {
                location.reload();
            });
        });

        // Initialize charts
        function initCharts() {
            // Pie Chart
            const pieCtx = document.getElementById('pieChart');
            if (pieCtx) {
                pieChart = new Chart(pieCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?php echo json_encode($pieData['labels'] ?? []); ?>,
                        datasets: [{
                            data: <?php echo json_encode($pieData['values'] ?? []); ?>,
                            backgroundColor: [
                                '#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e',
                                '#95cf00', '#ff006e', '#8338ec', '#3a86ff', '#fb5607'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }

            // Bar Chart
            const barCtx = document.getElementById('barChart');
            if (barCtx) {
                barChart = new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($barData['labels'] ?? []); ?>,
                        datasets: [{
                            label: 'Expenses (KSh)',
                            data: <?php echo json_encode($barData['values'] ?? []); ?>,
                            backgroundColor: '#4361ee',
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            // Subscription Chart
            const subCtx = document.getElementById('subChart');
            if (subCtx) {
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

            // Reports Chart
            const reportsCtx = document.getElementById('reportsChart');
            if (reportsCtx) {
                reportsChart = new Chart(reportsCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($barData['labels'] ?? []); ?>,
                        datasets: [{
                            label: 'Expenses',
                            data: <?php echo json_encode($barData['values'] ?? []); ?>,
                            borderColor: '#4361ee',
                            backgroundColor: 'rgba(67, 97, 238, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        }

        // Update date and time
        function updateDateTime() {
            const now = new Date();
            const timeElement = document.getElementById('currentTime');
            const dateElement = document.getElementById('currentDate');

            if (timeElement) {
                timeElement.textContent = now.toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
            }

            if (dateElement) {
                dateElement.textContent = now.toLocaleDateString('en-US', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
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

            if (document.body.classList.contains('dark-mode')) {
                icon.classList.replace('fa-moon', 'fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                icon.classList.replace('fa-sun', 'fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Load saved dark mode
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            document.querySelector('.dark-mode-toggle i').classList.replace('fa-moon', 'fa-sun');
        }

        // Toggle notifications
        function toggleNotifications() {
            document.getElementById('notificationDropdown').classList.toggle('show');
            if (document.getElementById('notificationDropdown').classList.contains('show')) {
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
            fetch('admin_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=mark_notification_read&notification_id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadNotifications();
                        toastr.success('Notification marked as read');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Mark all as read
        function markAllNotificationsRead(event) {
            event.stopPropagation();
            fetch('admin_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'action=mark_all_notifications_read'
                })
                .then(response => response.json())
                .then(() => {
                    loadNotifications();
                    toastr.success('All notifications marked as read');
                })
                .catch(error => console.error('Error:', error));
        }

        // Live search users
        let searchTimeout;

        function liveSearchUsers(query) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                fetch('search_users.php?q=' + encodeURIComponent(query))
                    .then(response => response.text())
                    .then(html => {
                        document.getElementById('userTable').innerHTML = html;
                    })
                    .catch(error => console.error('Error:', error));
            }, 300);
        }

        // Delete user
        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                fetch('admin_module.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `action=delete_user&user_id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            toastr.success(data.message);
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            toastr.error(data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }

        // Edit user
        function editUser(id) {
            window.location.href = `edit_user.php?id=${id}`;
        }

        // Show add category modal
        function showAddCategoryModal() {
            document.getElementById('addCategoryModal').classList.add('active');
        }

        // Close modal
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        // Add category
        function addCategory(event) {
            event.preventDefault();

            const formData = new FormData(event.target);
            formData.append('action', 'add_category');

            fetch('admin_module.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        closeModal('addCategoryModal');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Delete category
        function deleteCategory(id) {
            if (confirm('Are you sure you want to delete this category?')) {
                fetch('admin_module.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `action=delete_category&category_id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            toastr.success(data.message);
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            toastr.error(data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }

        // Filter expenses
        function filterExpenses() {
            const date = document.getElementById('filterDate').value;
            const category = document.getElementById('filterCategory').value;
            const user = document.getElementById('filterUser').value;

            window.location.href = `?section=expenses&date=${date}&category=${category}&user=${user}`;
        }

        // Reset filters
        function resetFilters() {
            window.location.href = '?section=expenses';
        }

        // Update subscription
        function updateSubscription(userId, status) {
            fetch('admin_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=update_subscription&user_id=${userId}&status=${status}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Send subscription notification
        function sendSubscriptionNotification(userId) {
            toastr.info('Notification sent to user');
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

            fetch('admin_module.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        closeModal('resolveComplaintModal');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Generate report
        function generateReport() {
            const type = document.getElementById('reportType').value;
            const month = document.getElementById('reportMonth').value;
            const year = document.getElementById('reportYear').value;

            window.open(`generate_report.php?type=${type}&month=${month}&year=${year}`, '_blank');
        }

        // Export to Excel
        function exportToExcel() {
            toastr.info('Exporting to Excel...');
            // Implement Excel export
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

            fetch('admin_module.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        closeModal('addRuleModal');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Delete compliance rule
        function deleteComplianceRule(ruleId) {
            if (confirm('Are you sure you want to delete this compliance rule? This action cannot be undone.')) {
                fetch('admin_module.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `action=delete_compliance_rule&rule_id=${ruleId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            toastr.success(data.message);
                            document.getElementById(`rule-row-${ruleId}`).remove();
                        } else {
                            toastr.error(data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }

        // View message
        function viewMessage(messageId) {
            fetch(`get_message.php?id=${messageId}`)
                .then(response => response.json())
                .then(data => {
                    const modal = document.getElementById('viewMessageModal');
                    const details = document.getElementById('messageDetails');
                    details.innerHTML = `
                        <div class="filter-group">
                            <label><strong>From:</strong></label>
                            <p>${data.username}</p>
                        </div>
                        <div class="filter-group">
                            <label><strong>Subject:</strong></label>
                            <p>${data.subject}</p>
                        </div>
                        <div class="filter-group">
                            <label><strong>Message:</strong></label>
                            <p style="white-space: pre-wrap;">${data.message}</p>
                        </div>
                        ${data.admin_reply ? `
                        <div class="filter-group">
                            <label><strong>Admin Reply:</strong></label>
                            <p style="white-space: pre-wrap; background: rgba(67,97,238,0.05); padding: 15px; border-radius: 10px;">${data.admin_reply}</p>
                            <small>Replied on: ${data.replied_at}</small>
                        </div>
                        ` : ''}
                    `;
                    modal.classList.add('active');

                    // Mark as read
                    fetch('admin_module.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `action=mark_notification_read&notification_id=${messageId}`
                    });
                })
                .catch(error => console.error('Error:', error));
        }

        // Reply to message
        function replyToMessage(messageId, subject) {
            document.getElementById('replyMessageId').value = messageId;
            document.getElementById('replySubject').value = 'Re: ' + subject;
            document.getElementById('replyMessageModal').classList.add('active');
        }

        // Send reply
        function sendReply(event) {
            event.preventDefault();

            const formData = new FormData(event.target);
            formData.append('action', 'reply_to_message');

            fetch('admin_module.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        closeModal('replyMessageModal');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Real-time updates
        function startRealTimeUpdates() {
            setInterval(() => {
                fetch('get_stats.php')
                    .then(response => response.json())
                    .then(data => {
                        document.getElementById('totalUsers').textContent = data.total_users;
                        document.getElementById('totalExpenses').textContent = data.total_expenses;
                        document.getElementById('notificationBadge').textContent = data.unread_notifications;
                    })
                    .catch(error => console.error('Error:', error));
            }, 10000);
        }

        // Close notification dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');

            if (dropdown && bell && !bell.contains(event.target) && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });

        // Set interval for time update
        setInterval(updateDateTime, 1000);

        // Filter tickets
function filterTickets() {
    const status = document.getElementById('ticketStatusFilter').value;
    const priority = document.getElementById('ticketPriorityFilter').value;
    const search = document.getElementById('ticketSearch').value.toLowerCase();
    
    const rows = document.querySelectorAll('#ticketsList .ticket-row');
    
    rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status');
        const rowPriority = row.getAttribute('data-priority');
        const rowSearch = row.getAttribute('data-search');
        
        let show = true;
        
        if (status && rowStatus !== status) show = false;
        if (priority && rowPriority !== priority) show = false;
        if (search && !rowSearch.includes(search)) show = false;
        
        row.style.display = show ? '' : 'none';
    });
}

// Reset ticket filters
function resetTicketFilters() {
    document.getElementById('ticketStatusFilter').value = '';
    document.getElementById('ticketPriorityFilter').value = '';
    document.getElementById('ticketSearch').value = '';
    filterTickets();
}

// View ticket details
function viewTicket(ticketId) {
    fetch(`get_ticket.php?id=${ticketId}`)
        .then(response => response.json())
        .then(data => {
            const modal = document.getElementById('viewTicketModal');
            const details = document.getElementById('ticketDetails');
            details.innerHTML = `
                <div class="filter-group">
                    <label><strong>From:</strong></label>
                    <p>${data.username}</p>
                </div>
                <div class="filter-group">
                    <label><strong>Subject:</strong></label>
                    <p>${data.subject}</p>
                </div>
                <div class="filter-group">
                    <label><strong>Priority:</strong></label>
                    <p>${getPriorityBadgeHtml(data.priority)}</p>
                </div>
                <div class="filter-group">
                    <label><strong>Status:</strong></label>
                    <p>${getStatusBadgeHtml(data.status)}</p>
                </div>
                <div class="filter-group">
                    <label><strong>Message:</strong></label>
                    <p style="white-space: pre-wrap; background: #f8fafc; padding: 15px; border-radius: 10px;">${data.message}</p>
                </div>
                ${data.admin_response ? `
                <div class="filter-group">
                    <label><strong>Admin Response:</strong></label>
                    <p style="white-space: pre-wrap; background: rgba(67,97,238,0.05); padding: 15px; border-radius: 10px;">${data.admin_response}</p>
                    <small>Responded on: ${data.responded_at}</small>
                </div>
                ` : ''}
                <div class="filter-group">
                    <label><strong>Created:</strong></label>
                    <p>${data.created_at}</p>
                </div>
            `;
            modal.classList.add('active');
        })
        .catch(error => console.error('Error:', error));
}

// Update ticket status
function updateTicketStatus(ticketId, subject) {
    document.getElementById('updateTicketId').value = ticketId;
    document.getElementById('ticketSubject').value = subject;
    document.getElementById('updateTicketModal').classList.add('active');
}

// Submit ticket update
function submitTicketUpdate(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    formData.append('action', 'update_ticket_status');
    
    fetch('admin_module.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            toastr.success(data.message);
            closeModal('updateTicketModal');
            setTimeout(() => location.reload(), 1000);
        } else {
            toastr.error(data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Delete ticket
function deleteTicket(ticketId) {
    if(confirm('Are you sure you want to delete this support ticket? This action cannot be undone.')) {
        fetch('admin_module.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_ticket&ticket_id=${ticketId}`
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                toastr.success(data.message);
                document.getElementById(`ticket-row-${ticketId}`).remove();
            } else {
                toastr.error(data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
}

// Helper functions for badges
function getPriorityBadgeHtml(priority) {
    const badges = {
        'low': '<span style="background: rgba(100, 116, 139, 0.15); color: #64748b; padding: 4px 12px; border-radius: 20px;">Low</span>',
        'medium': '<span style="background: rgba(67, 97, 238, 0.15); color: #4361ee; padding: 4px 12px; border-radius: 20px;">Medium</span>',
        'high': '<span style="background: rgba(239, 71, 111, 0.15); color: #ef476f; padding: 4px 12px; border-radius: 20px;">High</span>',
        'urgent': '<span style="background: rgba(239, 71, 111, 0.25); color: #dc2626; padding: 4px 12px; border-radius: 20px;">Urgent</span>'
    };
    return badges[priority] || priority;
}

function getStatusBadgeHtml(status) {
    const badges = {
        'open': '<span style="background: rgba(255, 209, 102, 0.15); color: #ffd166; padding: 4px 12px; border-radius: 20px;">Open</span>',
        'in_progress': '<span style="background: rgba(67, 97, 238, 0.15); color: #4361ee; padding: 4px 12px; border-radius: 20px;">In Progress</span>',
        'resolved': '<span style="background: rgba(6, 214, 160, 0.15); color: #06d6a0; padding: 4px 12px; border-radius: 20px;">Resolved</span>',
        'closed': '<span style="background: rgba(239, 71, 111, 0.15); color: #ef476f; padding: 4px 12px; border-radius: 20px;">Closed</span>'
    };
    return badges[status] || status;
}
    </script>
</body>

</html>
<?php $conn->close(); ?>