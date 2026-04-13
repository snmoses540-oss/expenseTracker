<?php
function createNotification($conn, $user_id, $message, $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, read_status) VALUES (?, ?, 0)");
    $stmt->bind_param("is", $user_id, $message);
    return $stmt->execute();
}

function getUnreadCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND read_status = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'] ?? 0;
}

function markAsRead($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    return $stmt->execute();
}

function markAllAsRead($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

function fetchNotifications($conn, $user_id, $limit = 20) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}
?>