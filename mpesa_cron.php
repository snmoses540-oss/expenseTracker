<?php
require_once 'dbconnect.php';
require_once 'includes/DarajaAPI.php';

// Get all users with auto-sync enabled
$query = "SELECT u.user_id, s.phone_number, s.sync_frequency, s.last_sync 
          FROM user_mpesa_settings s
          JOIN users u ON s.user_id = u.user_id
          WHERE s.auto_sync = 1";

$result = $conn->query($query);

while ($user = $result->fetch_assoc()) {
    $should_sync = false;
    $now = time();
    $last_sync = $user['last_sync'] ? strtotime($user['last_sync']) : 0;
    
    switch ($user['sync_frequency']) {
        case 'hourly':
            $should_sync = ($now - $last_sync) >= 3600;
            break;
        case 'daily':
            $should_sync = ($now - $last_sync) >= 86400;
            break;
    }
    
    if ($should_sync && !empty($user['phone_number'])) {
        // Trigger sync
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'http://' . $_SERVER['HTTP_HOST'] . '/mpesa_sync.php');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'action' => 'sync_mpesa',
            'phone_number' => $user['phone_number']
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        // Simulate user session
        $session_id = session_id();
        curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . $session_id);
        
        curl_exec($ch);
        curl_close($ch);
    }
}

echo "M-PESA cron completed at " . date('Y-m-d H:i:s');
?>