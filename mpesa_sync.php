<?php
session_start();
require_once 'dbconnect.php';
require_once 'includes/DarajaAPI.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => ''];

// Check if user has M-Pesa settings
$settingsQuery = "SELECT phone_number, auto_sync FROM user_mpesa_settings WHERE user_id = ?";
$stmt = $conn->prepare($settingsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$settings = $stmt->get_result()->fetch_assoc();

if (!$settings) {
    // Create default settings
    $insertSettings = "INSERT INTO user_mpesa_settings (user_id, phone_number) VALUES (?, ?)";
    $stmt = $conn->prepare($insertSettings);
    $phone = $_POST['phone_number'] ?? '';
    $stmt->bind_param("is", $user_id, $phone);
    $stmt->execute();
    
    $settings = ['phone_number' => $phone, 'auto_sync' => 1];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'sync_mpesa':
            $phone = $_POST['phone_number'] ?? $settings['phone_number'];
            
            if (empty($phone)) {
                $response['message'] = 'Please set your M-Pesa phone number first';
                break;
            }
            
            // Initialize Daraja API
            $daraja = new DarajaAPI($conn);
            
            // Pull transactions (simulated for sandbox)
            $transactions = $daraja->pullTransactions($phone);
            
            if (empty($transactions)) {
                $response['message'] = 'No new transactions found';
                break;
            }
            
            $new_count = 0;
            $skipped_count = 0;
            
            foreach ($transactions as $trans) {
                // Check if transaction already exists
                $checkQuery = "SELECT mpesa_id FROM mpesa_transactions WHERE transaction_id = ?";
                $stmt = $conn->prepare($checkQuery);
                $stmt->bind_param("s", $trans['TransID']);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                
                if ($existing) {
                    $skipped_count++;
                    continue;
                }
                
                // Parse transaction time
                $trans_time = date('Y-m-d H:i:s', strtotime($trans['TransTime']));
                
                // Insert transaction
                $insertQuery = "INSERT INTO mpesa_transactions 
                    (user_id, transaction_id, transaction_type, transaction_time, amount, 
                     business_shortcode, bill_ref_number, invoice_number, phone_number, 
                     first_name, middle_name, last_name, account_balance, raw_response) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($insertQuery);
                $raw_json = json_encode($trans);
                $stmt->bind_param("isssdsssssssds", 
                    $user_id,
                    $trans['TransID'],
                    $trans['TransactionType'],
                    $trans_time,
                    $trans['TransAmount'],
                    $trans['BusinessShortCode'],
                    $trans['BillRefNumber'],
                    $trans['InvoiceNumber'],
                    $trans['MSISDN'],
                    $trans['FirstName'],
                    $trans['MiddleName'],
                    $trans['LastName'],
                    $trans['OrgAccountBalance'],
                    $raw_json
                );
                
                if ($stmt->execute()) {
                    $new_count++;
                    
                    // Auto-create expense if amount is not too large (optional)
                    if ($trans['TransAmount'] > 0 && $trans['TransAmount'] < 1000000) {
                        // Find appropriate category for this transaction
                        $desc = $trans['TransactionType'] . ' - ' . ($trans['BillRefNumber'] ?: 'M-PESA');
                        $category_id = guessCategoryFromDescription($desc, $conn);
                        
                        // Insert into expenses table
                        $expenseQuery = "INSERT INTO expenses 
                            (user_id, category_id, amount, description, expense_date, source) 
                            VALUES (?, ?, ?, ?, ?, 'MPESA')";
                        $stmt2 = $conn->prepare($expenseQuery);
                        $stmt2->bind_param("iidss", $user_id, $category_id, $trans['TransAmount'], $desc, $trans_time);
                        $stmt2->execute();
                        
                        // Mark as synced
                        $updateQuery = "UPDATE mpesa_transactions SET synced_to_expenses = 1 WHERE transaction_id = ?";
                        $stmt3 = $conn->prepare($updateQuery);
                        $stmt3->bind_param("s", $trans['TransID']);
                        $stmt3->execute();
                    }
                }
            }
            
            // Update last sync time
            $updateSync = "UPDATE user_mpesa_settings SET last_sync = NOW() WHERE user_id = ?";
            $stmt = $conn->prepare($updateSync);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            // Create notification
            if ($new_count > 0) {
                $notify_msg = "$new_count new M-PESA transactions synced";
                if ($skipped_count > 0) {
                    $notify_msg .= " ($skipped_count duplicates skipped)";
                }
                
                $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notify->bind_param("is", $user_id, $notify_msg);
                $notify->execute();
            }
            
            $response['success'] = true;
            $response['message'] = "Synced $new_count new transactions";
            $response['new_count'] = $new_count;
            $response['skipped_count'] = $skipped_count;
            $response['reload'] = true;
            break;
            
        case 'update_mpesa_settings':
            $phone = $_POST['phone_number'] ?? '';
            $auto_sync = isset($_POST['auto_sync']) ? 1 : 0;
            $frequency = $_POST['sync_frequency'] ?? 'daily';
            
            $updateQuery = "UPDATE user_mpesa_settings 
                           SET phone_number = ?, auto_sync = ?, sync_frequency = ? 
                           WHERE user_id = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param("sisi", $phone, $auto_sync, $frequency, $user_id);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'M-PESA settings updated';
            } else {
                $response['message'] = 'Error updating settings';
            }
            break;
            
        case 'get_mpesa_transactions':
            $limit = $_POST['limit'] ?? 50;
            
            $query = "SELECT * FROM mpesa_transactions 
                     WHERE user_id = ? 
                     ORDER BY transaction_time DESC 
                     LIMIT ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $user_id, $limit);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $transactions = [];
            while ($row = $result->fetch_assoc()) {
                $transactions[] = $row;
            }
            
            $response['success'] = true;
            $response['transactions'] = $transactions;
            break;
    }
}

// Helper function to guess category from description
function guessCategoryFromDescription($desc, $conn) {
    $desc_lower = strtolower($desc);
    
    // Try to match keywords to categories
    $categoryMap = [
        'supermarket' => 'Groceries',
        'grocery' => 'Groceries',
        'food' => 'Food & Dining',
        'restaurant' => 'Food & Dining',
        'hotel' => 'Food & Dining',
        'electricity' => 'Utilities',
        'water' => 'Utilities',
        'internet' => 'Utilities',
        'rent' => 'Housing',
        'transport' => 'Transport',
        'fuel' => 'Transport',
        'petrol' => 'Transport',
        'entertainment' => 'Entertainment',
        'cinema' => 'Entertainment',
        'health' => 'Healthcare',
        'hospital' => 'Healthcare',
        'pharmacy' => 'Healthcare',
        'insurance' => 'Insurance',
        'shopping' => 'Shopping',
        'clothes' => 'Shopping'
    ];
    
    foreach ($categoryMap as $keyword => $category) {
        if (strpos($desc_lower, $keyword) !== false) {
            $query = "SELECT category_id FROM categories WHERE name = ? LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $category);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return $row['category_id'];
            }
        }
    }
    
    // Default to "Other" category
    $query = "SELECT category_id FROM categories WHERE name = 'Other' LIMIT 1";
    $result = $conn->query($query);
    if ($row = $result->fetch_assoc()) {
        return $row['category_id'];
    }
    
    // If no "Other" category, get first category
    $result = $conn->query("SELECT category_id FROM categories LIMIT 1");
    return $result->fetch_assoc()['category_id'] ?? 1;
}

echo json_encode($response);
?>