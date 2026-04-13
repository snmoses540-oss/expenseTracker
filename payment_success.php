<?php
// Start session
session_start();

// Include database connection
require_once 'dbconnect.php';

// Get plan from URL parameter
$plan = isset($_GET['plan']) ? strtolower(htmlspecialchars($_GET['plan'])) : 'free';
$payment_id = isset($_GET['payment_id']) ? htmlspecialchars($_GET['payment_id']) : '';
$transaction_ref = isset($_GET['ref']) ? htmlspecialchars($_GET['ref']) : '';

// Determine the dashboard based on plan
$dashboard_map = [
    'basic' => 'basic_plan_dashboard.php',
    'pro' => 'pro_plan_dashboard.php',
    'enterprise' => 'enterprise_plan_dashboard.php',
    'free' => 'sme_dashboard.php',
    'trial' => 'sme_dashboard.php'
];

// Determine if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$redirect_url = '';

// Payment processing logic
if ($is_logged_in) {
    // User is logged in - update their subscription and redirect to appropriate dashboard
    $user_id = $_SESSION['user_id'];
    
    // Update user's subscription tier based on payment
    try {
        // Get the tier ID for the selected plan
        $tier_query = "SELECT tier_id FROM subscription_tiers WHERE LOWER(tier_name) = ?";
        $stmt = $conn->prepare($tier_query);
        $stmt->bind_param("s", $plan);
        $stmt->execute();
        $tier_result = $stmt->get_result();
        
        if ($tier_result->num_rows > 0) {
            $tier = $tier_result->fetch_assoc();
            $tier_id = $tier['tier_id'];
            
            // Update user's subscription
            $update_query = "UPDATE users SET 
                            tier_id = ?,
                            subscription_status = 'ACTIVE',
                            trial_start = NULL,
                            trial_end = NULL
                            WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $tier_id, $user_id);
            $update_stmt->execute();
            
            // Log the transaction if payment_id or ref exists
            if (!empty($payment_id) || !empty($transaction_ref)) {
                $ref = !empty($payment_id) ? $payment_id : $transaction_ref;
                $amount = getPlanAmount($plan); // You'll need to define this function
                
                $transaction_query = "INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced) 
                                    VALUES (?, ?, ?, NOW(), 'ONLINE', TRUE)";
                $trans_stmt = $conn->prepare($transaction_query);
                $trans_stmt->bind_param("isd", $user_id, $ref, $amount);
                $trans_stmt->execute();
            }
            
            // Log activity
            $log_query = "INSERT INTO activity_logs (user_id, action) VALUES (?, ?)";
            $log_stmt = $conn->prepare($log_query);
            $action = "Subscribed to " . strtoupper($plan) . " plan";
            $log_stmt->bind_param("is", $user_id, $action);
            $log_stmt->execute();
        }
    } catch (Exception $e) {
        error_log("Payment update error: " . $e->getMessage());
    }
    
    // Set redirect URL to the appropriate dashboard
    $redirect_url = isset($dashboard_map[$plan]) ? $dashboard_map[$plan] : 'basic_plan_dashboard.php';
    
} else {
    // User is not logged in - redirect to signup with plan information
    $redirect_url = "signup.php?plan=" . urlencode($plan) . "&payment_success=1";
    
    // Store payment info in session for after signup
    $_SESSION['pending_plan'] = $plan;
    $_SESSION['pending_payment_id'] = $payment_id;
    $_SESSION['pending_transaction_ref'] = $transaction_ref;
}

// Helper function to get plan amount (you can expand this based on your pricing)
function getPlanAmount($plan) {
    $amounts = [
        'basic' => 29.00,
        'pro' => 49.00,
        'enterprise' => 79.00,
        'free' => 0.00,
        'trial' => 0.00
    ];
    return isset($amounts[$plan]) ? $amounts[$plan] : 0.00;
}

// Get plan display name
$plan_display = strtoupper($plan);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - ExpenseTrack</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #004aad, #0078d7, #00c6ff);
            background-size: 300% 300%;
            animation: gradientFlow 10s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .success-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 50px 40px;
            border-radius: 30px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 550px;
            width: 100%;
            animation: slideUp 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-icon-wrapper {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #2d6a4f, #40916c);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            box-shadow: 0 10px 30px rgba(45, 106, 79, 0.4);
            animation: pulseIcon 2s ease infinite;
        }

        @keyframes pulseIcon {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .success-icon {
            font-size: 60px;
            color: white;
        }

        h1 {
            color: #004aad;
            margin-bottom: 15px;
            font-size: 2.2rem;
            font-weight: 700;
        }

        p {
            color: #555;
            line-height: 1.7;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .plan-badge {
            font-size: 28px;
            font-weight: bold;
            color: #004aad;
            margin: 25px 0;
            padding: 15px;
            background: linear-gradient(135deg, #f0f4ff, #ffffff);
            border-radius: 60px;
            border: 2px solid #004aad20;
            box-shadow: 0 5px 20px rgba(0, 74, 173, 0.1);
        }

        .payment-details {
            background: #f8f9ff;
            border-radius: 15px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
            border: 1px solid #004aad20;
        }

        .payment-details h3 {
            color: #004aad;
            margin-bottom: 15px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #666;
            font-weight: 500;
        }

        .detail-value {
            color: #333;
            font-weight: 600;
        }

        .user-status {
            background: #e8f5e9;
            border-radius: 12px;
            padding: 15px;
            margin: 20px 0;
            color: #2d6a4f;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #2d6a4f;
        }

        .redirect-message {
            color: #666;
            font-size: 0.95rem;
            margin: 25px 0 15px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 30px;
        }

        .countdown {
            font-size: 1.5rem;
            font-weight: bold;
            color: #004aad;
            display: inline-block;
            min-width: 50px;
        }

        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #004aad;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 25px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 35px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            min-width: 200px;
            justify-content: center;
        }

        .btn-primary {
            background: #004aad;
            color: white;
            box-shadow: 0 5px 15px rgba(0, 74, 173, 0.3);
        }

        .btn-primary:hover {
            background: #0078d7;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 74, 173, 0.4);
        }

        .btn-success {
            background: #2d6a4f;
            color: white;
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
        }

        .btn-success:hover {
            background: #40916c;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(45, 106, 79, 0.4);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #004aad;
            color: #004aad;
        }

        .btn-outline:hover {
            background: #004aad;
            color: white;
        }

        .features-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #555;
            font-size: 0.9rem;
        }

        .feature-item i {
            color: #28a745;
            font-size: 0.9rem;
        }

        @media (max-width: 480px) {
            .success-card {
                padding: 30px 20px;
            }

            h1 {
                font-size: 1.8rem;
            }

            .btn-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .features-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon-wrapper">
            <i class="fa-solid fa-circle-check success-icon"></i>
        </div>
        
        <h1>Payment Successful! </h1>
        
        <p>Thank you for subscribing to</p>
        <div class="plan-badge">
            <i class="fa-solid fa-crown" style="color: #ffaa00; margin-right: 10px;"></i>
            <?php echo $plan_display; ?> PLAN
        </div>

        <!-- Payment Details -->
        <div class="payment-details">
            <h3><i class="fa-regular fa-receipt"></i> Transaction Details</h3>
            <div class="detail-row">
                <span class="detail-label">Plan:</span>
                <span class="detail-value"><?php echo $plan_display; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Amount:</span>
                <span class="detail-value">$<?php echo number_format(getPlanAmount($plan), 2); ?></span>
            </div>
            <?php if (!empty($payment_id)): ?>
            <div class="detail-row">
                <span class="detail-label">Payment ID:</span>
                <span class="detail-value"><?php echo htmlspecialchars(substr($payment_id, 0, 16)) . '...'; ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($transaction_ref)): ?>
            <div class="detail-row">
                <span class="detail-label">Reference:</span>
                <span class="detail-value"><?php echo htmlspecialchars($transaction_ref); ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="detail-label">Date:</span>
                <span class="detail-value"><?php echo date('F j, Y, g:i a'); ?></span>
            </div>
        </div>

        <!-- Plan Features -->
        <div class="features-list">
            <?php if ($plan == 'basic'): ?>
                <div class="feature-item"><i class="fa-solid fa-check"></i> All Free features</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Unlimited reports</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Email support</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Basic analytics</div>
            <?php elseif ($plan == 'pro'): ?>
                <div class="feature-item"><i class="fa-solid fa-check"></i> All Basic features</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Advanced analytics</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Priority support</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Custom dashboards</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> API access</div>
            <?php elseif ($plan == 'enterprise'): ?>
                <div class="feature-item"><i class="fa-solid fa-check"></i> All Pro features</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Dedicated manager</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> 24/7 premium support</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Custom integrations</div>
                <div class="feature-item"><i class="fa-solid fa-check"></i> Advanced security</div>
            <?php endif; ?>
        </div>

        <!-- User Status -->
        <?php if ($is_logged_in): ?>
            <div class="user-status">
                <i class="fa-solid fa-circle-check" style="font-size: 1.5rem;"></i>
                <div style="text-align: left;">
                    <strong>Account Updated!</strong><br>
                    Your subscription has been activated for <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'your account'); ?></strong>
                </div>
            </div>
        <?php else: ?>
            <div class="user-status" style="background: #fff3cd; color: #856404; border-left-color: #ffaa00;">
                <i class="fa-solid fa-circle-exclamation" style="font-size: 1.5rem;"></i>
                <div style="text-align: left;">
                    <strong>Complete Your Account</strong><br>
                    Please create an account to access your <?php echo $plan_display; ?> dashboard
                </div>
            </div>
        <?php endif; ?>

        <p>A confirmation email has been sent to your email address.</p>

        <div class="loader"></div>
        
        <p class="redirect-message">
            <i class="fa-regular fa-clock"></i>
            Redirecting to <span id="redirectTarget"><?php echo $is_logged_in ? 'dashboard' : 'signup'; ?></span> in 
            <span class="countdown" id="countdown">8</span> seconds...
        </p>

        <div class="btn-group">
            <?php if ($is_logged_in): ?>
                <a href="<?php echo $redirect_url; ?>" class="btn btn-primary">
                    <i class="fa-regular fa-gauge-high"></i> Go to Dashboard
                </a>
            <?php else: ?>
                <a href="<?php echo $redirect_url; ?>" class="btn btn-success">
                    <i class="fa-regular fa-user-plus"></i> Create Account
                </a>
            <?php endif; ?>
            <a href="home.php" class="btn btn-outline">
                <i class="fa-regular fa-house"></i> Return Home
            </a>
        </div>
    </div>

    <script>
        // Redirect configuration
        const redirectUrl = '<?php echo $redirect_url; ?>';
        const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
        const plan = '<?php echo $plan; ?>';
        
        let seconds = 8;
        const countdownEl = document.getElementById('countdown');
        const redirectTargetEl = document.getElementById('redirectTarget');
        
        // Update redirect target text
        redirectTargetEl.textContent = isLoggedIn ? plan + ' dashboard' : 'account creation';
        
        // Countdown interval
        const interval = setInterval(() => {
            seconds--;
            countdownEl.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = redirectUrl;
            }
        }, 1000);

        // Store payment info in session storage for recovery
        if (!isLoggedIn) {
            sessionStorage.setItem('pending_plan', plan);
            sessionStorage.setItem('pending_payment', '<?php echo $payment_id; ?>');
            sessionStorage.setItem('pending_ref', '<?php echo $transaction_ref; ?>');
            sessionStorage.setItem('payment_time', new Date().toISOString());
        }

        // Confetti animation for celebration
        function launchConfetti() {
            const duration = 3 * 1000;
            const animationEnd = Date.now() + duration;
            const defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };

            function randomInRange(min, max) {
                return Math.random() * (max - min) + min;
            }

            const interval = setInterval(function() {
                const timeLeft = animationEnd - Date.now();

                if (timeLeft <= 0) {
                    return clearInterval(interval);
                }

                const particleCount = 50 * (timeLeft / duration);
                confetti(Object.assign({}, defaults, { 
                    particleCount, 
                    origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } 
                }));
                confetti(Object.assign({}, defaults, { 
                    particleCount, 
                    origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } 
                }));
            }, 250);
        }

        // Load confetti library and launch
        const confettiScript = document.createElement('script');
        confettiScript.src = 'https://cdn.jsdelivr.net/npm/canvas-confetti@1';
        confettiScript.onload = launchConfetti;
        document.head.appendChild(confettiScript);

        // Track conversion for analytics
        if (typeof gtag !== 'undefined') {
            gtag('event', 'purchase', {
                'transaction_id': '<?php echo $payment_id; ?>',
                'value': <?php echo getPlanAmount($plan); ?>,
                'currency': 'USD',
                'items': [{
                    'id': '<?php echo $plan; ?>_plan',
                    'name': '<?php echo $plan_display; ?> Plan',
                    'price': <?php echo getPlanAmount($plan); ?>,
                    'quantity': 1
                }]
            });
        }

        // Prevent accidental page refresh resubmission
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>
<?php 
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>