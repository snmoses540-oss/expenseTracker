<?php
session_start();
require_once 'dbconnect.php';
require_once 'notifications.php';

// Get callback data
$callbackData = file_get_contents('php://input');
$data = json_decode($callbackData, true);

// Log callback for debugging
$logFile = 'mpesa_callbacks.log';
file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $callbackData . PHP_EOL, FILE_APPEND);

if (isset($data['Body']['stkCallback'])) {
    $callback = $data['Body']['stkCallback'];
    $resultCode = $callback['ResultCode'];
    $checkoutRequestID = $callback['CheckoutRequestID'];
    
    if ($resultCode == 0) {
        // Transaction successful
        $amount = $callback['CallbackMetadata']['Item'][0]['Value'];
        $mpesaReceipt = $callback['CallbackMetadata']['Item'][1]['Value'];
        $phone = $callback['CallbackMetadata']['Item'][4]['Value'];
        
        // Extract user_id from CheckoutRequestID (stored in session or database)
        // In production, you'd have a mapping table
        
        // For demo, we'll assume user_id is 1
        $user_id = 1;
        
        // Insert transaction
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced, category) VALUES (?, ?, ?, NOW(), 'MPESA', 1, 'Mobile Money')");
        $stmt->bind_param("isd", $user_id, $mpesaReceipt, $amount);
        
        if ($stmt->execute()) {
            // Create notification
            createNotification($conn, $user_id, "M-Pesa payment of KES " . number_format($amount, 2) . " received. Ref: " . $mpesaReceipt);
            
            // Log success
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - Transaction saved: " . $mpesaReceipt . PHP_EOL, FILE_APPEND);
        }
    } else {
        // Transaction failed
        $resultDesc = $callback['ResultDesc'];
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - Transaction failed: " . $resultDesc . PHP_EOL, FILE_APPEND);
    }
}

// Return response to Safaricom
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>