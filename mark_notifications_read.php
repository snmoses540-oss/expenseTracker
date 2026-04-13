<?php
session_start();
require_once 'dbconnect.php';
require_once 'notifications.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

$user_id = $_SESSION['user_id'];
$result = markAllAsRead($conn, $user_id);

header('Content-Type: application/json');
echo json_encode(['success' => $result]);

$user_id = $_SESSION['user_id'];

$query = "UPDATE notifications 
SET read_status=1 
WHERE user_id='$user_id'";

mysqli_query($conn,$query);
?>
