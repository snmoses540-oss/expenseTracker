<?php
/**
 * Enhanced AJAX Dashboard Data Provider
 * Real-time updates and notifications
 */

session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Handle different data requests
$action = isset($_GET['action']) ? $_GET['action'] : '';
$chart = isset($_GET['chart']) ? $_GET['chart'] : '';

header('Content-Type: application/json');

switch ($action) {
    case 'stats':
        // Get real-time statistics
        $stats = [];
        
        // Total users
        $result = $conn->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $result->fetch_assoc()['total'];
        
        // Total expenses
        $result = $conn->query("SELECT COUNT(*) as total FROM expenses");
        $stats['total_expenses'] = $result->fetch_assoc()['total'];
        
        // Total categories
        $result = $conn->query("SELECT COUNT(*) as total FROM categories");
        $stats['total_categories'] = $result->fetch_assoc()['total'];
        
        // New users today
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE()");
        $stats['new_users_today'] = $result->fetch_assoc()['total'];
        
        // Unread notifications for admin
        $notif_query = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND read_status = FALSE";
        $stmt = $conn->prepare($notif_query);
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $notif_result = $stmt->get_result();
        $stats['unread_notifications'] = $notif_result->fetch_assoc()['total'];
        $stmt->close();
        
        echo json_encode($stats);
        break;
        
    case 'get_notifications':
        // Get user notifications
        $notifications = [];
        
        $query = "SELECT * FROM notifications 
                  WHERE user_id = ? 
                  ORDER BY created_at DESC 
                  LIMIT 10";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['time_ago'] = timeAgo($row['created_at']);
            $notifications[] = $row;
        }
        $stmt->close();
        
        // Get unread count
        $count_query = "SELECT COUNT(*) as unread FROM notifications 
                        WHERE user_id = ? AND read_status = FALSE";
        $stmt = $conn->prepare($count_query);
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $unread_count = $count_result->fetch_assoc()['unread'];
        $stmt->close();
        
        echo json_encode([
            'notifications' => $notifications,
            'unread_count' => $unread_count
        ]);
        break;
        
    case 'recent_activity':
        // Get recent activity
        $query = "SELECT al.*, u.username 
                  FROM activity_logs al 
                  JOIN users u ON al.user_id = u.user_id 
                  ORDER BY al.created_at DESC 
                  LIMIT 5";
        $result = $conn->query($query);
        
        $output = '';
        while ($row = $result->fetch_assoc()) {
            $output .= '<div class="notification-item">';
            $output .= '<div class="notification-icon"><i class="fas fa-history"></i></div>';
            $output .= '<div class="notification-content">';
            $output .= '<strong>' . htmlspecialchars($row['username']) . '</strong> ' . htmlspecialchars($row['action']);
            $output .= '<br><small>' . date('M d, Y H:i', strtotime($row['created_at'])) . '</small>';
            $output .= '</div>';
            $output .= '</div>';
        }
        
        header('Content-Type: text/html');
        echo $output;
        break;
        
    case 'check_updates':
        // Check for system updates (new categories, users, etc.)
        $last_check = isset($_SESSION['last_update_check']) ? $_SESSION['last_update_check'] : date('Y-m-d H:i:s', strtotime('-1 hour'));
        
        $updates = [
            'has_updates' => false,
            'new_categories' => false,
            'new_users' => false
        ];
        
        // Check for new categories
        $cat_query = "SELECT COUNT(*) as count FROM categories WHERE created_at > ?";
        $stmt = $conn->prepare($cat_query);
        $stmt->bind_param("s", $last_check);
        $stmt->execute();
        $cat_result = $stmt->get_result();
        if ($cat_result->fetch_assoc()['count'] > 0) {
            $updates['has_updates'] = true;
            $updates['new_categories'] = true;
        }
        $stmt->close();
        
        // Check for new users
        $user_query = "SELECT COUNT(*) as count FROM users WHERE created_at > ?";
        $stmt = $conn->prepare($user_query);
        $stmt->bind_param("s", $last_check);
        $stmt->execute();
        $user_result = $stmt->get_result();
        if ($user_result->fetch_assoc()['count'] > 0) {
            $updates['has_updates'] = true;
            $updates['new_users'] = true;
        }
        $stmt->close();
        
        $_SESSION['last_update_check'] = date('Y-m-d H:i:s');
        
        echo json_encode($updates);
        break;
        
    case 'filter_expenses':
        // Filter expenses by criteria
        $date = isset($_GET['date']) ? $_GET['date'] : '';
        $category = isset($_GET['category']) ? intval($_GET['category']) : 0;
        $user = isset($_GET['user']) ? intval($_GET['user']) : 0;
        
        $query = "SELECT e.*, c.name as category_name, u.username 
                  FROM expenses e 
                  JOIN categories c ON e.category_id = c.category_id 
                  JOIN users u ON e.user_id = u.user_id 
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if (!empty($date)) {
            $query .= " AND DATE(e.expense_date) = ?";
            $params[] = $date;
            $types .= "s";
        }
        
        if ($category > 0) {
            $query .= " AND e.category_id = ?";
            $params[] = $category;
            $types .= "i";
        }
        
        if ($user > 0) {
            $query .= " AND e.user_id = ?";
            $params[] = $user;
            $types .= "i";
        }
        
        $query .= " ORDER BY e.expense_date DESC LIMIT 50";
        
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Output table
        header('Content-Type: text/html');
        echo '<table>';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Date</th>';
        echo '<th>User</th>';
        echo '<th>Category</th>';
        echo '<th>Description</th>';
        echo '<th>Amount</th>';
        echo '<th>Source</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . $row['expense_date'] . '</td>';
                echo '<td>' . htmlspecialchars($row['username']) . '</td>';
                echo '<td>' . htmlspecialchars($row['category_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['description']) . '</td>';
                echo '<td>$' . number_format($row['amount'], 2) . '</td>';
                echo '<td>' . htmlspecialchars($row['source']) . '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="6" style="text-align: center;">No expenses found</td></tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        break;
        
    default:
        // Handle chart data requests
        if ($chart == 'pie') {
            // Pie chart data - expenses by category
            $query = "SELECT c.name, SUM(e.amount) as total 
                      FROM expenses e 
                      JOIN categories c ON e.category_id = c.category_id 
                      GROUP BY e.category_id 
                      ORDER BY total DESC 
                      LIMIT 10";
            $result = $conn->query($query);
            
            $labels = [];
            $values = [];
            
            while ($row = $result->fetch_assoc()) {
                $labels[] = $row['name'];
                $values[] = floatval($row['total']);
            }
            
            echo json_encode(['labels' => $labels, 'values' => $values]);
        }
        elseif ($chart == 'bar') {
            // Bar chart data - monthly expenses
            $query = "SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, 
                      SUM(amount) as total 
                      FROM expenses 
                      WHERE expense_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                      GROUP BY DATE_FORMAT(expense_date, '%Y-%m') 
                      ORDER BY month ASC";
            $result = $conn->query($query);
            
            $labels = [];
            $values = [];
            
            while ($row = $result->fetch_assoc()) {
                $labels[] = date('M Y', strtotime($row['month'] . '-01'));
                $values[] = floatval($row['total']);
            }
            
            echo json_encode(['labels' => $labels, 'values' => $values]);
        }
        elseif ($chart == 'reports') {
            // Reports chart data - detailed monthly analysis
            $query = "SELECT DATE_FORMAT(expense_date, '%Y-%m-%d') as date, 
                      SUM(amount) as total 
                      FROM expenses 
                      WHERE expense_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                      GROUP BY DATE(expense_date) 
                      ORDER BY date ASC";
            $result = $conn->query($query);
            
            $labels = [];
            $values = [];
            
            while ($row = $result->fetch_assoc()) {
                $labels[] = $row['date'];
                $values[] = floatval($row['total']);
            }
            
            echo json_encode(['labels' => $labels, 'values' => $values]);
        }
        break;
}

/**
 * Helper function to format time ago
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}

$conn->close();
?>