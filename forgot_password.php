<?php
session_start();
$conn = new mysqli("localhost", "root", "", "expense_tracker");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Generate random token
function generateToken() {
    return bin2hex(random_bytes(32));
}

// Send reset email
function sendResetEmail($email, $token) {
    $subject = "Password Reset Request - Expense Tracker";
    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/reset_password.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px; }
            .header { background: #004aad; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 20px; }
            .button { display: inline-block; padding: 12px 24px; background: #004aad; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { font-size: 12px; color: #777; text-align: center; padding: 20px; border-top: 1px solid #ddd; margin-top: 20px; }
            .warning { color: #dc3545; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Expense Tracker</h2>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <p>Hello,</p>
                <p>We received a request to reset your password for your Expense Tracker account.</p>
                <p>Click the button below to reset your password:</p>
                <div style='text-align: center;'>
                    <a href='$reset_link' class='button' style='color: white;'>Reset Password</a>
                </div>
                <p>If the button doesn't work, copy and paste this link into your browser:</p>
                <p><a href='$reset_link'>$reset_link</a></p>
                <p class='warning'>This link will expire in 1 hour.</p>
                <p>If you didn't request this, please ignore this email. Your password will remain unchanged.</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Expense Tracker. All rights reserved.</p>
                <p>This is an automated message, please do not reply.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Expense Tracker <noreply@expensetracker.com>\r\n";
    $headers .= "Reply-To: support@expensetracker.com\r\n";
    
    return mail($email, $subject, $message, $headers);
}

$message = "";
$message_type = "";
$show_reset_form = false;
$show_verification_message = false;
$token = isset($_GET['token']) ? $_GET['token'] : '';

// Handle password reset from email link
if(!empty($token)) {
    $stmt = $conn->prepare("SELECT user_id, email, token_expiry FROM users WHERE reset_token = ? AND token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $show_reset_form = true;
        $user = $result->fetch_assoc();
    } else {
        $message = "Invalid or expired reset link. Please request a new one.";
        $message_type = "error";
    }
}

// Handle new password submission
if(isset($_POST['new_password']) && isset($_POST['confirm_password']) && !empty($token)) {
    $password = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if($password !== $confirm) {
        $message = "Passwords do not match!";
        $message_type = "error";
        $show_reset_form = true;
    } elseif(strlen($password) < 6) {
        $message = "Password must be at least 6 characters long!";
        $message_type = "error";
        $show_reset_form = true;
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $update = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, token_expiry = NULL WHERE reset_token = ?");
        $update->bind_param("ss", $hashed, $token);
        
        if($update->execute()) {
            $message = "Password has been reset successfully! Redirecting to login...";
            $message_type = "success";
            header("refresh:3;url=login.php");
        } else {
            $message = "Failed to reset password. Please try again.";
            $message_type = "error";
            $show_reset_form = true;
        }
    }
}

// Handle forgot password request
if(isset($_POST['forgot_email'])) {
    $email = trim($_POST['forgot_email']);
    
    if(empty($email)) {
        $message = "Please enter your email address.";
        $message_type = "error";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT user_id, username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $token = generateToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Update user with reset token
            $update = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
            $update->bind_param("sss", $token, $expiry, $email);
            
            if($update->execute()) {
                // Send verification email
                if(sendResetEmail($email, $token)) {
                    $show_verification_message = true;
                    $message = "A password reset link has been sent to your email. Please check your inbox.";
                    $message_type = "success";
                } else {
                    $message = "Failed to send email. Please try again later.";
                    $message_type = "error";
                }
            } else {
                $message = "An error occurred. Please try again.";
                $message_type = "error";
            }
        } else {
            $message = "No account found with this email address.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password - Expense Tracker</title>
<link rel="icon" type="image/png" href="images/favicon/favicon.avif">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
:root {
    --primary: #004aad;
    --primary-dark: #003a8a;
    --primary-light: #0078d7;
    --secondary: #2d6a4f;
    --error: #dc3545;
    --error-light: #f8d7da;
    --success: #28a745;
    --success-light: #d4edda;
    --dark: #333;
    --gray: #6c757d;
    --gray-light: #e9ecef;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: linear-gradient(135deg, #4a86e8 20%, #1a26 50%, #1155cc 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
    animation: gradientBG 15s ease infinite;
    background-size: 300% 300%;
}

@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.reset-wrapper {
    width: 100%;
    max-width: 500px;
}

.reset-container {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    padding: 40px 35px;
    border-radius: 24px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    animation: slideUp 0.8s ease;
    border: 1px solid rgba(255, 255, 255, 0.15);
    position: relative;
    overflow: hidden;
}

.reset-container::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(0, 74, 173, 0.05) 0%, transparent 70%);
    animation: rotate 25s linear infinite;
    pointer-events: none;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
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

.logo {
    text-align: center;
    margin-bottom: 20px;
}

.logo img {
    max-width: 150px;
    height: auto;
    filter: drop-shadow(0 10px 20px rgba(0, 74, 173, 0.3));
    animation: pulse 2.5s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.03); }
}

h1 {
    text-align: center;
    color: var(--primary);
    margin-bottom: 10px;
    font-size: 2rem;
    font-weight: 700;
    position: relative;
}

h1::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 50%;
    transform: translateX(-50%);
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    border-radius: 3px;
}

.subtitle {
    text-align: center;
    color: var(--gray);
    margin-bottom: 30px;
    font-size: 0.95rem;
    line-height: 1.5;
}

.message-container {
    margin-bottom: 25px;
    padding: 14px 18px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

.message-container.success {
    background: var(--success-light);
    color: var(--success);
    border-left: 4px solid var(--success);
}

.message-container.error {
    background: var(--error-light);
    color: var(--error);
    border-left: 4px solid var(--error);
}

.message-container.info {
    background: #cff4fc;
    color: #055160;
    border-left: 4px solid #0dcaf0;
}

.message-container i {
    font-size: 1.2rem;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.form-group {
    margin-bottom: 20px;
    position: relative;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--dark);
    font-size: 0.95rem;
}

.form-group label i {
    color: var(--primary);
    font-size: 1rem;
}

.form-group input {
    width: 100%;
    padding: 16px 45px 16px 50px;
    border-radius: 14px;
    border: 2px solid var(--gray-light);
    font-size: 1rem;
    transition: all 0.3s ease;
    box-sizing: border-box;
    height: 60px;
}

.form-group input:hover {
    border-color: var(--primary-light);
}

.form-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(0, 74, 173, 0.15);
    outline: none;
}

.form-group .input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
    font-size: 1.2rem;
    pointer-events: none;
    z-index: 1;
    transition: color 0.3s ease;
}

.form-group input:focus ~ .input-icon,
.form-group input:not(:placeholder-shown) ~ .input-icon {
    color: var(--primary);
}

.password-toggle {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: var(--gray);
    font-size: 1.2rem;
    z-index: 2;
    transition: color 0.3s ease;
    background: transparent;
    border: none;
    padding: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.password-toggle:hover {
    color: var(--primary);
}

.reset-btn, .submit-btn {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    border: none;
    border-radius: 14px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 10px 20px rgba(0, 74, 173, 0.3);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.reset-btn::before, .submit-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.reset-btn:hover::before, .submit-btn:hover::before {
    width: 300px;
    height: 300px;
}

.reset-btn:hover, .submit-btn:hover {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    transform: translateY(-2px);
    box-shadow: 0 15px 30px rgba(0, 74, 173, 0.5);
}

.reset-btn:active, .submit-btn:active {
    transform: translateY(0);
}

.reset-btn:disabled, .submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.links {
    text-align: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid var(--gray-light);
}

.links a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 30px;
    background: rgba(0, 74, 173, 0.05);
    transition: all 0.3s ease;
}

.links a:hover {
    color: white;
    background: var(--primary);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 74, 173, 0.3);
}

.strength-bar {
    height: 4px;
    background: var(--gray-light);
    border-radius: 2px;
    margin-top: 8px;
    overflow: hidden;
}

#strengthFill {
    height: 4px;
    width: 0%;
    transition: all 0.3s ease;
    border-radius: 2px;
}

#matchMessage {
    font-size: 0.85rem;
    margin-top: 6px;
    min-height: 20px;
    padding-left: 5px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.security-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 20px;
    padding: 10px;
    background: rgba(0, 74, 173, 0.05);
    border-radius: 30px;
    color: var(--gray);
    font-size: 0.85rem;
    border: 1px solid rgba(0, 74, 173, 0.1);
}

.security-badge i {
    color: var(--primary);
}

.verification-box {
    background: linear-gradient(135deg, rgba(0,74,173,0.05), rgba(0,120,215,0.05));
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    margin: 20px 0;
}

.verification-icon {
    font-size: 4rem;
    color: var(--success);
    margin-bottom: 15px;
    animation: bounce 1s ease infinite;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.verification-link {
    background: var(--primary);
    color: white;
    padding: 12px 24px;
    border-radius: 30px;
    text-decoration: none;
    display: inline-block;
    margin-top: 15px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.verification-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,74,173,0.3);
}

.resend-link {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    margin-top: 15px;
    display: inline-block;
}

/* Loading spinner */
.reset-btn.loading, .submit-btn.loading {
    color: transparent;
    pointer-events: none;
    position: relative;
}

.reset-btn.loading i, .submit-btn.loading i {
    opacity: 0;
}

.reset-btn.loading::after, .submit-btn.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 24px;
    height: 24px;
    margin: -12px 0 0 -12px;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 480px) {
    .reset-container {
        padding: 30px 20px;
    }
    
    h1 {
        font-size: 1.8rem;
    }
    
    .form-group input {
        padding: 14px 40px 14px 45px;
        height: 55px;
    }
}

/* Autofill styles */
input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 30px white inset !important;
    box-shadow: 0 0 0 30px white inset !important;
    -webkit-text-fill-color: var(--dark) !important;
}
</style>
</head>
<body>

<div class="reset-wrapper">
    <div class="reset-container">
        <div class="logo">
            <img src="data:image/png;base64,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" alt="Expense Tracker">
        </div>

        <?php if($show_verification_message): ?>
            <!-- Verification Link Display -->
            <h1>Check Your Email</h1>
            <div class="message-container success">
                <i class="fas fa-envelope"></i>
                <?php echo $message; ?>
            </div>
            
            <div class="verification-box">
                <div class="verification-icon">
                    <i class="fas fa-envelope-open-text"></i>
                </div>
                <p><strong>We've sent you a password reset link!</strong></p>
                <p>Click the link in the email to reset your password. The link will expire in 1 hour.</p>
                <a href="#" class="verification-link" id="verificationLink">
                    <i class="fas fa-envelope"></i> Open Email Client
                </a>
                <div style="margin-top: 15px;">
                    <p style="font-size: 0.85rem; color: var(--gray);">Didn't receive the email?</p>
                    <a href="forgot_password.php" class="resend-link">
                        <i class="fas fa-redo-alt"></i> Request again
                    </a>
                </div>
            </div>
            
            <div class="links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
            
            <script>
                // Open email client when clicking verification link
                document.getElementById('verificationLink').addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = 'mailto:?subject=Password Reset Request';
                });
            </script>
            
        <?php elseif($show_reset_form): ?>
            <!-- Reset Password Form -->
            <h1>Reset Password</h1>
            <p class="subtitle">Enter your new password below.</p>

            <?php if(!empty($message)): ?>
            <div class="message-container <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="resetForm">
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> New Password</label>
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                    <span class="password-toggle" onclick="togglePassword('new_password', this)">👁</span>
                    <div class="strength-bar">
                        <div id="strengthFill"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Confirm Password</label>
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                    <span class="password-toggle" onclick="togglePassword('confirm_password', this)">👁</span>
                    <div id="matchMessage"></div>
                </div>

                <button type="submit" class="reset-btn" id="resetBtn">
                    <i class="fas fa-save"></i> Reset Password
                </button>
            </form>
            
            <div class="security-badge">
                <i class="fas fa-shield-alt"></i>
                <span>Password must be at least 6 characters</span>
            </div>
            
            <div class="links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
            
        <?php else: ?>
            <!-- Forgot Password Form -->
            <h1>Forgot Password?</h1>
            <p class="subtitle">Enter your email address and we'll send you a link to reset your password.</p>

            <?php if(!empty($message)): ?>
            <div class="message-container <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'info-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="forgotForm">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" id="forgot_email" name="forgot_email" placeholder="Enter your registered email" required>
                </div>

                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
            
            <div class="security-badge">
                <i class="fas fa-shield-alt"></i>
                <span>We'll send a secure link to your email</span>
            </div>
            
            <div class="links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                <span style="margin: 0 5px;">|</span>
                <a href="sign_up.php"><i class="fas fa-user-plus"></i> Create Account</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Wait for DOM to fully load
document.addEventListener('DOMContentLoaded', function() {
    
    <?php if($show_reset_form): ?>
    // Reset password form validation
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const strengthFill = document.getElementById('strengthFill');
    const matchMessage = document.getElementById('matchMessage');
    const resetBtn = document.getElementById('resetBtn');
    const resetForm = document.getElementById('resetForm');
    
    if (newPassword && confirmPassword) {
        
        function checkPassword() {
            const password = newPassword.value;
            let strength = 0;
            
            if (password.length === 0) {
                strengthFill.style.width = '0%';
                return;
            }
            
            if (password.length >= 6) strength += 1;
            if (password.length >= 8) strength += 1;
            if (/[A-Z]/.test(password)) strength += 1;
            if (/[0-9]/.test(password)) strength += 1;
            if (/[^A-Za-z0-9]/.test(password)) strength += 1;
            
            if (strength <= 2) {
                strengthFill.style.width = '25%';
                strengthFill.style.background = '#ff4d4d';
            } else if (strength <= 3) {
                strengthFill.style.width = '50%';
                strengthFill.style.background = '#ffaa00';
            } else if (strength <= 4) {
                strengthFill.style.width = '75%';
                strengthFill.style.background = '#0078d7';
            } else {
                strengthFill.style.width = '100%';
                strengthFill.style.background = '#28a745';
            }
        }
        
        function checkMatch() {
            const pass = newPassword.value;
            const confirm = confirmPassword.value;
            
            if (confirm.length === 0) {
                matchMessage.innerHTML = "";
            } else if (pass === confirm) {
                matchMessage.innerHTML = "<i class='fas fa-check-circle' style='color:green'></i> Passwords match";
            } else {
                matchMessage.innerHTML = "<i class='fas fa-times-circle' style='color:red'></i> Passwords do not match";
            }
        }
        
        newPassword.addEventListener('input', checkPassword);
        confirmPassword.addEventListener('input', checkMatch);
        
        resetForm.addEventListener('submit', function(e) {
            const pass = newPassword.value;
            const confirm = confirmPassword.value;
            
            if (pass.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            if (pass !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            resetBtn.classList.add('loading');
            resetBtn.disabled = true;
        });
    }
    <?php else: ?>
    // Forgot password form
    const forgotForm = document.getElementById('forgotForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (forgotForm) {
        forgotForm.addEventListener('submit', function(e) {
            const email = document.getElementById('forgot_email').value;
            if (!email) {
                e.preventDefault();
                alert('Please enter your email address');
                return false;
            }
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
        });
    }
    <?php endif; ?>
});

function togglePassword(id, element) {
    const field = document.getElementById(id);
    if (field) {
        if (field.type === "password") {
            field.type = "text";
            element.textContent = "🙈";
        } else {
            field.type = "password";
            element.textContent = "👁";
        }
    }
}
</script>

</body>
</html>