<?php
require_once 'dbconnect.php';
session_start();

// Check if admin is logged in
if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    http_response_code(401);
    exit();
}

$ticket_id = intval($_GET['id']);

$stmt = $conn->prepare("
    SELECT st.*, u.username 
    FROM support_tickets st
    JOIN users u ON st.user_id = u.user_id
    WHERE st.ticket_id = ?
");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

header('Content-Type: application/json');
echo json_encode($ticket);
?>