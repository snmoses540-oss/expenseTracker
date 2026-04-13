<?php
// Start session for user management
session_start();

// Include database connection
require_once 'dbconnect.php';

// M-Pesa Configuration (Sandbox)
define('MPESA_CONSUMER_KEY', 'KyUlgANX3cwXaBmSsoufmAY62bhSWXVsUI6qNIncw0Kn9lIc');
define('MPESA_CONSUMER_SECRET', 'm7AAAgbPl1vIqzDERSGksUmORbQsT3hmojvR5c0UabHnMaSsP1zEvoWeTQC1FJRJ');
define('MPESA_BUSINESS_SHORTCODE', '174379'); // Sandbox test shortcode
define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919'); // Sandbox passkey
define('MPESA_CALLBACK_URL', 'https://yourdomain.com/mpesa_callback.php');
define('MPESA_ACCOUNT_NUMBER', '0790071580'); // Your account number to receive payments

// Configuration variables
$site_name = "ExpenseTrack";
$yearly_discount = 15;
$current_year = date("Y");

// Plan Dashboard Mapping
$plan_dashboards = [
    'free' => 'sme_dashboard.php',
    'basic' => 'basic_plan_dashboard.php',
    'pro' => 'pro_plan_dashboard.php',
    'enterprise' => 'enterprise_plan_dashboard.php'
];

// Plan to Tier Mapping (matching your subscription_tiers ENUM)
$plan_to_tier = [
    'free' => 'FREE',
    'basic' => 'PRO',  // Basic maps to PRO tier
    'pro' => 'PRO',
    'enterprise' => 'PRO'  // Enterprise maps to PRO tier
];

// Get user data for header if logged in
$user_data = null;
if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $user_query = "SELECT u.*, t.tier_name, r.role_name 
                   FROM users u 
                   LEFT JOIN subscription_tiers t ON u.tier_id = t.tier_id
                   LEFT JOIN roles r ON u.role_id = r.role_id
                   WHERE u.user_id = ?";
    $stmt = $conn->prepare($user_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_result = $stmt->get_result();
    $user_data = $user_result->fetch_assoc();
}

// Define the original plans
$plans = [
    'free' => [
        'name' => 'FREE',
        'tier_name' => 'FREE',
        'price_monthly' => 0,
        'price_yearly' => 0,
        'description' => 'Perfect for individuals',
        'features' => [
            'Basic access to the system',
            'View limited reports',
            'Community support'
        ],
        'icon' => 'fa-gift',
        'popular' => false,
        'color' => '#2d6a4f',
        'dashboard' => 'sme_dashboard.php'
    ],
    'basic' => [
        'name' => 'Basic',
        'tier_name' => 'PRO',
        'price_monthly' => 29,
        'price_yearly' => round(29 * 12 * (1 - 15/100)),
        'description' => 'Perfect for small businesses',
        'features' => [
            'All Free features',
            'Unlimited reports',
            'Email support',
            'Access to basic analytics'
        ],
        'icon' => 'fa-chart-line',
        'popular' => false,
        'color' => '#004aad',
        'dashboard' => 'basic_plan_dashboard.php'
    ],
    'pro' => [
        'name' => 'Pro',
        'tier_name' => 'PRO',
        'price_monthly' => 49,
        'price_yearly' => round(49 * 12 * (1 - 15/100)),
        'description' => 'For growing businesses',
        'features' => [
            'All Basic features',
            'Advanced analytics',
            'Priority email support',
            'Customizable dashboards',
            'Integrations with third-party apps'
        ],
        'icon' => 'fa-crown',
        'popular' => true,
        'color' => '#0078d7',
        'dashboard' => 'pro_plan_dashboard.php'
    ],
    'enterprise' => [
        'name' => 'Enterprise',
        'tier_name' => 'PRO',
        'price_monthly' => 79,
        'price_yearly' => round(79 * 12 * (1 - 15/100)),
        'description' => 'For large organizations',
        'features' => [
            'All Pro features',
            'Dedicated account manager',
            '24/7 premium support',
            'Custom integrations',
            'Advanced security & compliance'
        ],
        'icon' => 'fa-building',
        'popular' => false,
        'color' => '#6c757d',
        'dashboard' => 'enterprise_plan_dashboard.php'
    ]
];

// Currency conversion rates (base: USD)
$exchange_rates = [
    'USD' => 1.00,
    'KES' => 130.00,
    'EUR' => 0.92,
    'GBP' => 0.79,
    'UGX' => 3700.00,
    'TZS' => 2500.00
];

// Function to get tier ID from database
function getTierId($conn, $tier_name) {
    $tier_query = $conn->prepare("SELECT tier_id FROM subscription_tiers WHERE tier_name = ?");
    $tier_query->bind_param("s", $tier_name);
    $tier_query->execute();
    $tier_result = $tier_query->get_result();
    $tier = $tier_result->fetch_assoc();
    return $tier ? $tier['tier_id'] : null;
}

// Function to redirect to plan dashboard
function redirectToPlanDashboard($plan_key, $success_message = null) {
    global $plan_dashboards;
    $dashboard = $plan_dashboards[$plan_key] ?? 'sme_dashboard.php';
    
    if($success_message) {
        $_SESSION['subscription_success'] = $success_message;
    }
    
    header("Location: $dashboard");
    exit();
}

// Function to get M-Pesa access token
function getMpesaAccessToken() {
    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if($http_code == 200) {
        $result = json_decode($response, true);
        return $result['access_token'] ?? null;
    }
    return null;
}

// Function to initiate M-Pesa STK Push
function initiateMpesaPayment($phone, $amount, $account_reference, $transaction_desc) {
    $access_token = getMpesaAccessToken();
    if(!$access_token) {
        return ['success' => false, 'message' => 'Failed to get access token. Please try again later.'];
    }
    
    $url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
    $timestamp = date('YmdHis');
    $password = base64_encode(MPESA_BUSINESS_SHORTCODE . MPESA_PASSKEY . $timestamp);
    
    $data = [
        'BusinessShortCode' => MPESA_BUSINESS_SHORTCODE,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amount,
        'PartyA' => $phone,
        'PartyB' => MPESA_BUSINESS_SHORTCODE,
        'PhoneNumber' => $phone,
        'CallBackURL' => MPESA_CALLBACK_URL,
        'AccountReference' => $account_reference,
        'TransactionDesc' => $transaction_desc
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if($http_code == 200) {
        $result = json_decode($response, true);
        if(isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
            return ['success' => true, 'message' => 'STK push sent successfully', 'data' => $result, 'checkout_id' => $result['CheckoutRequestID']];
        }
        return ['success' => false, 'message' => $result['errorMessage'] ?? 'Payment initiation failed'];
    }
    
    return ['success' => false, 'message' => 'Failed to initiate payment. Please try again.'];
}

// Handle subscription purchase
if(isset($_POST['subscribe'])) {
    $plan_key = $_POST['plan_key'];
    $payment_method = $_POST['payment_method'];
    $phone = $_POST['phone'] ?? '';
    $amount = floatval($_POST['amount']);
    $frequency = $_POST['frequency'] ?? 'monthly';
    
    if(!isset($_SESSION['user_id'])) {
        $_SESSION['subscription_error'] = "Please login first to subscribe";
        header("Location: login.php");
        exit();
    } else {
        // Validate plan key
        if(!isset($plans[$plan_key])) {
            $_SESSION['subscription_error'] = "Invalid plan selected";
            header("Location: plan_details.php");
            exit();
        }
        
        $plan = $plans[$plan_key];
        
        if($payment_method == 'mpesa' && $phone) {
            // Format phone number (remove leading 0, add 254)
            $original_phone = $phone;
            if(substr($phone, 0, 1) == '0') {
                $phone = '254' . substr($phone, 1);
            }
            if(substr($phone, 0, 3) != '254') {
                $phone = '254' . $phone;
            }
            
            // Get amount in KES
            $amount_kes = $amount;
            if(isset($_POST['currency']) && $_POST['currency'] != 'KES') {
                // Convert to KES if needed
                $rate = $exchange_rates[$_POST['currency']] ?? 1;
                $amount_kes = round($amount / $rate * 130);
            }
            
            // Get tier ID from database (only FREE and PRO exist)
            $tier_id = getTierId($conn, $plan['tier_name']);
            
            if(!$tier_id) {
                $error = "Subscription tier not available. Please contact support.";
            } else {
                // Initiate M-Pesa payment
                $account_ref = 'SUB-' . strtoupper($plan_key) . '-' . date('YmdHis');
                $payment_result = initiateMpesaPayment($phone, $amount_kes, $account_ref, 'Subscription to ' . $plan['name'] . ' Plan (' . ucfirst($frequency) . ')');
                
                if($payment_result['success']) {
                    // Log the transaction
                    $log_stmt = $conn->prepare("INSERT INTO mpesa_transactions (user_id, transaction_id, amount, phone_number, transaction_type, raw_response) VALUES (?, ?, ?, ?, 'SUBSCRIPTION', ?)");
                    $checkout_id = $payment_result['checkout_id'];
                    $log_stmt->bind_param("isiss", $_SESSION['user_id'], $checkout_id, $amount_kes, $phone, json_encode($payment_result['data']));
                    $log_stmt->execute();
                    
                    // Store pending subscription in session
                    $_SESSION['pending_subscription'] = [
                        'plan_key' => $plan_key,
                        'plan_name' => $plan['name'],
                        'tier_id' => $tier_id,
                        'amount' => $amount_kes,
                        'frequency' => $frequency,
                        'checkout_id' => $checkout_id,
                        'phone' => $original_phone,
                        'dashboard' => $plan['dashboard']
                    ];
                    
                    $success = "STK push sent to $original_phone. Please check your phone and enter your M-Pesa PIN to complete the payment of KSh " . number_format($amount_kes, 0) . ".";
                } else {
                    $error = $payment_result['message'];
                }
            }
        } elseif($payment_method == 'free') {
            // Free plan - no payment needed
            if($plan_key == 'free') {
                // Get tier ID for FREE plan
                $tier_id = getTierId($conn, 'FREE');
                
                if($tier_id) {
                    $update_stmt = $conn->prepare("UPDATE users SET tier_id = ? WHERE user_id = ?");
                    $update_stmt->bind_param("ii", $tier_id, $_SESSION['user_id']);
                    $update_stmt->execute();
                }
                
                // Create notification
                $notify_msg = "You have successfully subscribed to the FREE plan.";
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notify_stmt->bind_param("is", $_SESSION['user_id'], $notify_msg);
                $notify_stmt->execute();
                
                // Redirect to free plan dashboard with success message
                $success_msg = "Successfully subscribed to FREE plan! Welcome to ExpenseTrack.";
                redirectToPlanDashboard($plan_key, $success_msg);
            } else {
                // Start free trial for paid plans (using PRO tier)
                $tier_id = getTierId($conn, 'PRO');
                
                if($tier_id) {
                    $trial_end = date('Y-m-d', strtotime('+30 days'));
                    $update_stmt = $conn->prepare("UPDATE users SET tier_id = ?, trial_start = CURDATE(), trial_end = ? WHERE user_id = ?");
                    $update_stmt->bind_param("isi", $tier_id, $trial_end, $_SESSION['user_id']);
                    $update_stmt->execute();
                }
                
                $notify_msg = "Your 30-day trial for " . $plan['name'] . " plan has started!";
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $notify_stmt->bind_param("is", $_SESSION['user_id'], $notify_msg);
                $notify_stmt->execute();
                
                // Redirect to plan dashboard with trial success message
                $success_msg = "Trial started successfully! You have 30 days to enjoy " . $plan['name'] . " features.";
                redirectToPlanDashboard($plan_key, $success_msg);
            }
        }
    }
}

// Handle M-Pesa callback simulation
if(isset($_GET['mpesa_callback']) && isset($_GET['checkout_id'])) {
    $checkout_id = $_GET['checkout_id'];
    if(isset($_SESSION['pending_subscription']) && $_SESSION['pending_subscription']['checkout_id'] == $checkout_id) {
        $pending = $_SESSION['pending_subscription'];
        
        // Update user subscription
        $update_stmt = $conn->prepare("UPDATE users SET tier_id = ? WHERE user_id = ?");
        $update_stmt->bind_param("ii", $pending['tier_id'], $_SESSION['user_id']);
        $update_stmt->execute();
        
        // Update the M-Pesa transaction status
        $update_trans = $conn->prepare("UPDATE mpesa_transactions SET synced_to_expenses = 1 WHERE transaction_id = ?");
        $update_trans->bind_param("s", $checkout_id);
        $update_trans->execute();
        
        // Create notification
        $notify_msg = "Payment successful! You are now subscribed to the " . $pending['plan_name'] . " plan.";
        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notify_stmt->bind_param("is", $_SESSION['user_id'], $notify_msg);
        $notify_stmt->execute();
        
        // Get the dashboard URL
        $dashboard = $pending['dashboard'] ?? 'sme_dashboard.php';
        
        // Clear pending subscription
        unset($_SESSION['pending_subscription']);
        
        // Redirect to plan dashboard with success message
        $_SESSION['subscription_success'] = "Payment successful! Your subscription has been activated. Welcome to the " . $pending['plan_name'] . " plan!";
        header("Location: $dashboard");
        exit();
    }
}

// Check for subscription success message to display on dashboard
if(isset($_SESSION['subscription_success'])) {
    $success = $_SESSION['subscription_success'];
    unset($_SESSION['subscription_success']);
}

// Check for subscription error message
if(isset($_SESSION['subscription_error'])) {
    $error = $_SESSION['subscription_error'];
    unset($_SESSION['subscription_error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($site_name); ?> | Pricing Plans</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    
    <!-- CSS Libraries -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* All CSS styles remain the same as before - keeping the existing styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            color: #333;
            line-height: 1.6;
        }

        .header {
            background: linear-gradient(135deg, #004aad, #0078d7);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }

        .header-container {
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo h2 {
            color: white;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(255,255,255,0.15);
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .user-profile:hover {
            background: rgba(255,255,255,0.25);
            transform: translateY(-2px);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #004aad;
        }

        .user-details {
            color: white;
        }

        .user-details strong {
            font-size: 0.9rem;
            display: block;
        }

        .user-details span {
            font-size: 0.75rem;
            opacity: 0.9;
        }

        .plan-badge {
            background: #ffaa00;
            color: #333;
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: bold;
            margin-left: 0.5rem;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
        }

        .pricing-hero {
            text-align: center;
            padding: 5rem 2rem;
            background: linear-gradient(135deg, #004aad, #0078d7);
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .pricing-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.05"><path d="M20 20 L80 20 L80 80 L20 80 Z" fill="none" stroke="white" stroke-width="2"/><circle cx="50" cy="50" r="10" fill="white"/></svg>') repeat;
            animation: slide 30s linear infinite;
        }

        @keyframes slide {
            from { transform: translateX(-100%); }
            to { transform: translateX(100%); }
        }

        .pricing-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }

        .pricing-hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
            opacity: 0.95;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        .pricing-controls {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-bottom: 3rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .currency-btn {
            padding: 0.7rem 1.5rem;
            border: 2px solid #004aad;
            border-radius: 40px;
            background: white;
            color: #004aad;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .currency-btn:hover {
            background: #004aad;
            color: white;
            transform: translateY(-2px);
        }

        .freq-toggle {
            display: flex;
            gap: 0.5rem;
            background: white;
            padding: 0.3rem;
            border-radius: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .freq-toggle button {
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 40px;
            background: transparent;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .freq-toggle button.active {
            background: #004aad;
            color: white;
        }

        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }

        .plan {
            background: white;
            border-radius: 28px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
        }

        .plan:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0, 74, 173, 0.15);
        }

        .plan.popular {
            border: 2px solid #ffaa00;
            transform: scale(1.02);
        }

        .plan.popular:hover {
            transform: scale(1.03) translateY(-10px);
        }

        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #ffaa00, #ffc107);
            color: #333;
            padding: 0.4rem 1.2rem;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: bold;
            white-space: nowrap;
        }

        .plan-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #004aad;
        }

        .plan h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            color: #004aad;
        }

        .plan .price {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 1rem 0;
            color: #333;
        }

        .plan .price span {
            font-size: 1rem;
            font-weight: normal;
            color: #666;
        }

        .plan .yearly-price {
            font-size: 0.9rem;
            background: #e8f5e9;
            color: #2d6a4f;
            padding: 0.3rem 0.8rem;
            border-radius: 40px;
            margin: 0.5rem auto;
            display: inline-block;
        }

        .plan .description {
            color: #666;
            margin: 0 0 1.5rem;
            font-size: 0.95rem;
        }

        .plan ul {
            list-style: none;
            padding: 0;
            margin: 1.5rem 0;
            text-align: left;
            flex-grow: 1;
        }

        .plan li {
            margin: 0.8rem 0;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.9rem;
            color: #555;
        }

        .plan li i {
            color: #28a745;
            font-size: 1rem;
            width: 20px;
        }

        .plan .btn {
            padding: 1rem;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
            font-size: 1rem;
            width: 100%;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #004aad, #0078d7);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #003a8a, #0066b8);
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 74, 173, 0.3);
        }

        .btn-free {
            background: linear-gradient(135deg, #2d6a4f, #40916c);
            color: white;
        }

        .btn-free:hover {
            background: linear-gradient(135deg, #1e4f3a, #2d6a4f);
            transform: translateY(-2px);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2.5rem;
            border-radius: 30px;
            max-width: 500px;
            width: 90%;
            position: relative;
            animation: modalSlideUp 0.4s ease;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h2 {
            color: #004aad;
            margin-bottom: 1.5rem;
            font-size: 1.6rem;
            text-align: center;
        }

        .close {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            font-size: 1.5rem;
            cursor: pointer;
            background: none;
            border: none;
            color: #999;
            transition: all 0.3s;
        }

        .close:hover {
            color: #004aad;
            transform: rotate(90deg);
        }

        .payment-form {
            margin-top: 1.5rem;
        }

        .payment-form input, .payment-form select {
            width: 100%;
            padding: 1rem;
            margin: 0.5rem 0;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .payment-form input:focus, .payment-form select:focus {
            border-color: #004aad;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 74, 173, 0.1);
        }

        .btn-submit {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #004aad, #0078d7);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 1rem;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 74, 173, 0.3);
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            text-align: center;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .features-section {
            background: white;
            padding: 4rem 2rem;
            margin-top: 2rem;
            border-radius: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .features-section h2 {
            text-align: center;
            color: #004aad;
            margin-bottom: 3rem;
            font-size: 2rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            text-align: center;
            padding: 2rem;
            background: #f8fafc;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .feature-card i {
            font-size: 2.5rem;
            color: #004aad;
            margin-bottom: 1rem;
        }

        .feature-card h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }

        .feature-card p {
            color: #666;
            font-size: 0.9rem;
        }

        .footer {
            background: #1e293b;
            color: #94a3b8;
            padding: 3rem 2rem 1.5rem;
            margin-top: 4rem;
            text-align: center;
        }

        .footer-container {
            max-width: 1200px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            text-align: left;
        }

        .footer h4 {
            color: white;
            margin-bottom: 1rem;
        }

        .footer a {
            display: block;
            color: #94a3b8;
            text-decoration: none;
            margin-bottom: 0.5rem;
            transition: color 0.3s;
        }

        .footer a:hover {
            color: #00c6ff;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            .pricing-hero h1 {
                font-size: 2rem;
            }
            
            .plans-grid {
                grid-template-columns: 1fr;
            }
            
            .plan.popular {
                transform: scale(1);
            }
            
            .pricing-controls {
                justify-content: center;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .plan {
            animation: fadeIn 0.6s ease forwards;
        }

        .plan:nth-child(1) { animation-delay: 0.1s; }
        .plan:nth-child(2) { animation-delay: 0.2s; }
        .plan:nth-child(3) { animation-delay: 0.3s; }
        .plan:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <div class="logo">
                <h2><?php echo htmlspecialchars($site_name); ?></h2>
            </div>
            <div class="nav-links">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user_data['username'] ?? 'U', 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <strong><?php echo htmlspecialchars($user_data['username'] ?? 'User'); ?></strong>
                            <span><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></span>
                        </div>
                        <span class="plan-badge"><?php echo $user_data['tier_name'] ?? 'FREE'; ?></span>
                    </div>
                    <a href="sme_dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
                    <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="pricing-hero">
        <h1>Simple, Transparent Pricing</h1>
        <p>Choose the perfect plan for your business. All plans include a 30-day money-back guarantee. No hidden fees, cancel anytime.</p>
    </section>

    <!-- Pricing Section -->
    <div class="container">
        <!-- Controls -->
        <div class="pricing-controls">
            <div class="freq-toggle">
                <button class="active" data-freq="monthly">Monthly</button>
                <button data-freq="yearly">Yearly <span style="font-size:0.8rem;">Save <?php echo $yearly_discount; ?>%</span></button>
            </div>
            <button class="currency-btn" id="currencyBtn">
                <i class="fas fa-exchange-alt"></i> USD
            </button>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Plans Grid -->
        <div class="plans-grid">
            <?php foreach($plans as $key => $plan): ?>
            <div class="plan <?php echo $plan['popular'] ? 'popular' : ''; ?>" data-plan="<?php echo $key; ?>" data-price-monthly="<?php echo $plan['price_monthly']; ?>" data-price-yearly="<?php echo $plan['price_yearly']; ?>">
                <?php if($plan['popular']): ?>
                    <div class="popular-badge">⭐ Most Popular</div>
                <?php endif; ?>
                <div class="plan-icon">
                    <i class="fas <?php echo $plan['icon']; ?>" style="font-size: 2.5rem;"></i>
                </div>
                <h3><?php echo $plan['name']; ?></h3>
                <div class="price">
                    <?php if($plan['price_monthly'] > 0): ?>
                        $<?php echo number_format($plan['price_monthly'], 0); ?><span>/ month</span>
                    <?php else: ?>
                        Free
                    <?php endif; ?>
                </div>
                <?php if($plan['price_monthly'] > 0): ?>
                    <div class="yearly-price">$<?php echo number_format($plan['price_yearly'], 0); ?>/year (save $<?php echo number_format(($plan['price_monthly'] * 12) - $plan['price_yearly'], 0); ?>)</div>
                <?php endif; ?>
                <p class="description"><?php echo $plan['description']; ?></p>
                <ul>
                    <?php foreach($plan['features'] as $feature): ?>
                    <li><i class="fas fa-check-circle"></i> <?php echo $feature; ?></li>
                    <?php endforeach; ?>
                </ul>
                <button class="btn <?php echo $plan['price_monthly'] > 0 ? 'btn-primary' : 'btn-free'; ?> subscribe-btn" data-plan-key="<?php echo $key; ?>" data-plan-name="<?php echo $plan['name']; ?>" data-price="<?php echo $plan['price_monthly']; ?>">
                    <?php echo $plan['price_monthly'] > 0 ? 'Subscribe Now' : 'Get Started'; ?> <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container">
        <div class="features-section">
            <h2>All Plans Include</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-mobile-alt"></i>
                    <h3>Bank & M-Pesa Sync</h3>
                    <p>Connect accounts and sync transactions automatically</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-tags"></i>
                    <h3>Smart Categorization</h3>
                    <p>AI-powered expense categorization</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-chart-line"></i>
                    <h3>Advanced Analytics</h3>
                    <p>Visualize spending trends with interactive charts</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Bank-Level Security</h3>
                    <p>256-bit encryption and audit logs</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-headset"></i>
                    <h3>24/7 Support</h3>
                    <p>Get help whenever you need it</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-file-export"></i>
                    <h3>Export Reports</h3>
                    <p>Download reports in multiple formats</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal" id="paymentModal">
        <div class="modal-content">
            <button class="close" id="closeModal">&times;</button>
            <h2 id="modalPlan">Complete Subscription</h2>
            <form method="POST" action="" id="paymentForm">
                <input type="hidden" name="plan_key" id="selectedPlanKey">
                <input type="hidden" name="amount" id="selectedAmount">
                <input type="hidden" name="frequency" id="selectedFrequency" value="monthly">
                <input type="hidden" name="currency" id="selectedCurrency" value="USD">
                <div class="payment-form">
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Payment Method</label>
                        <select name="payment_method" id="paymentMethod" required>
                            <option value="mpesa">M-Pesa (Kenya)</option>
                            <option value="free">Free Trial (30 days)</option>
                        </select>
                    </div>
                    <div id="mpesaFields">
                        <input type="tel" name="phone" id="phoneNumber" placeholder="Phone Number (e.g., 0712345678)" pattern="[0-9]{10,12}">
                        <small style="color: #666; display: block; margin-top: 0.5rem;">
                            <i class="fas fa-info-circle"></i> You'll receive a prompt on your phone to enter your M-Pesa PIN. Payment will be made to account 0790071580.
                        </small>
                    </div>
                    <div id="trialInfo" style="display: none; background: #e8f5e9; padding: 1rem; border-radius: 12px; margin-top: 1rem;">
                        <i class="fas fa-gift" style="color: #2d6a4f;"></i> Start your 30-day free trial today! No payment required now.
                    </div>
                    <button type="submit" name="subscribe" class="btn-submit" id="submitBtn">Complete Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div>
                <h4><?php echo htmlspecialchars($site_name); ?></h4>
                <p>Smart financial management for modern businesses.</p>
            </div>
            <div>
                <h4>Resources</h4>
                <a href="security_trust.php">Security & Trust</a>
                <a href="privacy_policy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
            </div>
            <div>
                <h4>Contact</h4>
                <p><i class="fas fa-envelope"></i> support@expensetracker.com</p>
                <p><i class="fas fa-phone"></i> +254 700 000 000</p>
                <p><i class="fas fa-map-marker-alt"></i> Nairobi, Kenya</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo $current_year; ?> <?php echo htmlspecialchars($site_name); ?>. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        // Pass PHP variables
        const YEARLY_DISCOUNT = <?php echo $yearly_discount; ?>;
        const EXCHANGE_RATES = <?php echo json_encode($exchange_rates); ?>;
        let currentCurrency = 'USD';
        let currentFreq = 'monthly';
        let selectedPlanData = null;

        document.addEventListener('DOMContentLoaded', function() {
            const freqButtons = document.querySelectorAll('.freq-toggle button');
            const modal = document.getElementById('paymentModal');
            const closeModal = document.getElementById('closeModal');
            const subscribeBtns = document.querySelectorAll('.subscribe-btn');
            const currencyBtn = document.getElementById('currencyBtn');
            const paymentMethod = document.getElementById('paymentMethod');
            const mpesaFields = document.getElementById('mpesaFields');
            const trialInfo = document.getElementById('trialInfo');
            const phoneInput = document.getElementById('phoneNumber');
            const submitBtn = document.getElementById('submitBtn');

            // Frequency Toggle
            freqButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    freqButtons.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentFreq = this.dataset.freq;
                    document.getElementById('selectedFrequency').value = currentFreq;
                    updatePrices();
                });
            });

            // Update prices based on frequency and currency
            function updatePrices() {
                document.querySelectorAll('.plan').forEach(plan => {
                    const monthlyPrice = parseFloat(plan.dataset.priceMonthly);
                    const yearlyPrice = parseFloat(plan.dataset.priceYearly);
                    const price = currentFreq === 'monthly' ? monthlyPrice : yearlyPrice;
                    const convertedPrice = convertCurrency(price, currentCurrency);
                    
                    const priceEl = plan.querySelector('.price');
                    const yearlyEl = plan.querySelector('.yearly-price');
                    
                    if(priceEl && monthlyPrice > 0) {
                        priceEl.innerHTML = `${formatCurrency(convertedPrice, currentCurrency)}<span>/ ${currentFreq === 'monthly' ? 'month' : 'year'}</span>`;
                    }
                    
                    if(yearlyEl) {
                        yearlyEl.style.display = currentFreq === 'yearly' ? 'none' : 'inline-block';
                        if(currentFreq === 'monthly' && monthlyPrice > 0) {
                            const yearlyConverted = convertCurrency(yearlyPrice, currentCurrency);
                            yearlyEl.innerHTML = `${formatCurrency(yearlyConverted, currentCurrency)}/year (save ${formatCurrency(convertedPrice * 12 - yearlyConverted, currentCurrency)})`;
                        }
                    }
                });
            }

            // Convert currency
            function convertCurrency(amount, toCurrency) {
                if(toCurrency === 'USD') return amount;
                const rate = EXCHANGE_RATES[toCurrency] / EXCHANGE_RATES['USD'];
                return amount * rate;
            }

            // Format currency
            function formatCurrency(amount, currency) {
                const symbols = {
                    'USD': '$',
                    'KES': 'KSh',
                    'EUR': '€',
                    'GBP': '£',
                    'UGX': 'UGX',
                    'TZS': 'TZS'
                };
                const symbol = symbols[currency] || currency;
                if(currency === 'UGX' || currency === 'TZS') {
                    return symbol + ' ' + Math.round(amount).toLocaleString();
                }
                return symbol + amount.toFixed(2);
            }

            // Subscribe button click
            subscribeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    if(<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?> === false) {
                        alert('Please login first to subscribe');
                        window.location.href = 'login.php';
                        return;
                    }
                    
                    const planKey = this.dataset.planKey;
                    const planName = this.dataset.planName;
                    const price = parseFloat(this.dataset.price);
                    
                    selectedPlanData = {
                        key: planKey,
                        name: planName,
                        price: price
                    };
                    
                    document.getElementById('selectedPlanKey').value = planKey;
                    document.getElementById('selectedAmount').value = currentFreq === 'monthly' ? price : price * 12 * (1 - YEARLY_DISCOUNT / 100);
                    document.getElementById('modalPlan').innerHTML = `Subscribe to ${planName} Plan <span style="font-size: 0.9rem;">(${currentFreq === 'monthly' ? 'Monthly' : 'Yearly'})</span>`;
                    
                    modal.classList.add('active');
                });
            });

            // Close modal
            closeModal.onclick = () => modal.classList.remove('active');
            window.onclick = (e) => {
                if(e.target === modal) modal.classList.remove('active');
            };

            // Payment method toggle
            paymentMethod.addEventListener('change', function() {
                if(this.value === 'mpesa') {
                    mpesaFields.style.display = 'block';
                    trialInfo.style.display = 'none';
                    phoneInput.required = true;
                    submitBtn.innerHTML = 'Pay with M-Pesa <i class="fas fa-mobile-alt"></i>';
                } else {
                    mpesaFields.style.display = 'none';
                    trialInfo.style.display = 'block';
                    phoneInput.required = false;
                    submitBtn.innerHTML = 'Start Free Trial <i class="fas fa-gift"></i>';
                }
            });

            // Currency converter
            currencyBtn.addEventListener('click', function() {
                const currencies = ['USD', 'KES', 'EUR', 'GBP'];
                const currentIndex = currencies.indexOf(currentCurrency);
                const nextIndex = (currentIndex + 1) % currencies.length;
                currentCurrency = currencies[nextIndex];
                document.getElementById('selectedCurrency').value = currentCurrency;
                currencyBtn.innerHTML = `<i class="fas fa-exchange-alt"></i> ${currentCurrency}`;
                updatePrices();
            });
        });
    </script>
</body>
</html>