<?php
session_start();
include("dbconnect.php"); // your database connection file

$message = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    // VALIDATE EMAIL
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    }
    // CHECK TERMS AGREEMENT
    elseif(!isset($_POST['terms'])){
        $message = "You must agree to the Terms and Conditions!";
    }
    // Check if passwords match
    elseif ($password !== $confirm) {
        $message = "Passwords do not match!";
    } 
    else {
        // Check if email already exists
        $check = "SELECT * FROM users WHERE email='$email'";
        $result = mysqli_query($conn, $check);

        if (mysqli_num_rows($result) > 0) {
            $message = "This email already exists. Please login instead.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Default role_id and tier_id
            $role_id = 1; // SME
            $tier_id = 2; // FREE

            // Insert user
            $insert = "INSERT INTO users (role_id, tier_id, username, email, password_hash)
                       VALUES ('$role_id', '$tier_id', '$name', '$email', '$hashed_password')";

            if (mysqli_query($conn, $insert)) {
                // Show success message
                $success = "Account created successfully! Please login.";
                // Optional: redirect after 3 seconds
                header("refresh:3;url=login.php");
            } else {
                $message = "Registration failed. Try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Signup - Expense Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Favicon --> 
<link rel="icon" type="image/png" href="images/favicon/favicon.avif">
<link rel="apple-touch-icon" sizes="180x180" href="images/favicon/favicon.avif">
<link rel="icon" type="image/png" sizes="32x32" href="images/favicon/favicon.avif">
<link rel="icon" type="image/png" sizes="16x16" href="images/favicon/favicon.avif">

<!-- Font Awesome for icons -->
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
    --warning: #ffc107;
    --warning-light: #fff3cd;
    --dark: #333;
    --gray: #6c757d;
    --gray-light: #e9ecef;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #4a86e8 20%, #1a26 50%, #1155cc 100%);
    background-attachment: fixed;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
    animation: gradientBG 15s ease infinite;
    background-size: 300% 300%;
}

@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.signup-wrapper {
    width: 100%;
    max-width: 480px;
}

.signup-container {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    padding: 35px 30px;
    border-radius: 24px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    width: 100%;
    animation: slideUp 0.8s ease;
    border: 1px solid rgba(255, 255, 255, 0.15);
    position: relative;
    overflow: hidden;
}

.signup-container::before {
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

.logo-container {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
}

.logo {
    max-width: 200px;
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
    margin-bottom: 25px;
    font-size: 2rem;
    font-weight: 700;
    position: relative;
    text-shadow: 0 2px 10px rgba(0, 74, 173, 0.2);
}

h1::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    border-radius: 4px;
}

.message-container {
    margin-bottom: 20px;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: slideIn 0.3s ease;
}

.message-container.error {
    background: var(--error-light);
    color: var(--error);
    border-left: 4px solid var(--error);
}

.message-container.success {
    background: var(--success-light);
    color: var(--success);
    border-left: 4px solid var(--success);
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

/* Form Group Styles */
.form-group {
    margin-bottom: 20px;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: var(--dark);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.form-group label i {
    color: var(--primary);
    font-size: 0.95rem;
}

.form-group input {
    width: 100%;
    padding: 14px 15px 14px 45px;
    border-radius: 12px;
    border: 2px solid var(--gray-light);
    font-size: 1rem;
    transition: all 0.3s ease;
    background: white;
    height: 52px;
    box-sizing: border-box;
}

.form-group input:hover {
    border-color: var(--primary-light);
}

.form-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(0, 74, 173, 0.15);
    outline: none;
}

/* Password wrapper for eye icon */
.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 45px;
}

.password-wrapper .toggle-eye {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
    cursor: pointer;
    font-size: 1.2rem;
    transition: color 0.3s ease;
    z-index: 2;
    background: transparent;
    border: none;
    padding: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.password-wrapper .toggle-eye:hover {
    color: var(--primary);
}

/* Input icons */
.form-group .input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
    font-size: 1.1rem;
    transition: color 0.3s ease;
    pointer-events: none;
    z-index: 1;
}

.form-group input:focus ~ .input-icon,
.form-group input:not(:placeholder-shown) ~ .input-icon {
    color: var(--primary);
}

/* Message styles */
#emailMessage, #matchMessage, #strengthText {
    font-size: 0.85rem;
    margin-top: 6px;
    padding-left: 5px;
    min-height: 20px;
    display: flex;
    align-items: center;
    gap: 5px;
}

/* Password strength bar */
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
    border-radius: 2px;
    transition: all 0.3s ease;
}

/* Suggest button */
.suggest-btn {
    margin-top: 12px;
    padding: 8px 16px;
    border: none;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: white;
    border-radius: 30px;
    cursor: pointer;
    font-size: 0.9rem;
    font-weight: 500;
    display: none;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: auto;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 74, 173, 0.2);
}

.suggest-btn:hover {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 74, 173, 0.3);
}

.suggest-btn i {
    font-size: 0.9rem;
}

/* Terms checkbox */
.terms {
    margin: 20px 0 15px;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.terms input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: var(--primary);
    cursor: pointer;
    margin: 0;
}

.terms a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
}

.terms a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

/* Signup button */
.signup-btn {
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
    text-transform: uppercase;
    letter-spacing: 1px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 10px 20px rgba(0, 74, 173, 0.3);
}

.signup-btn::before {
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

.signup-btn:hover::before {
    width: 300px;
    height: 300px;
}

.signup-btn:hover {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    transform: translateY(-2px);
    box-shadow: 0 15px 30px rgba(0, 74, 173, 0.5);
}

.signup-btn:active {
    transform: translateY(0);
    box-shadow: 0 5px 15px rgba(0, 74, 173, 0.4);
}

/* Links section */
.links {
    text-align: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid var(--gray-light);
}

.links p {
    color: var(--gray);
    font-size: 0.95rem;
}

.links a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 30px;
    background: rgba(0, 74, 173, 0.05);
}

.links a:hover {
    color: white;
    background: var(--primary);
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(0, 74, 173, 0.3);
}

/* ================= TERMS MODAL STYLES ================= */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(3px);
    animation: fadeIn 0.3s ease forwards;
}

.modal-content {
    background-color: #fff;
    margin: 3% auto;
    padding: 35px 40px;
    border-radius: 20px;
    width: 90%;
    max-width: 800px;
    max-height: 85vh;
    overflow-y: auto;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    transform: translateY(-30px);
    opacity: 0;
    animation: modalSlideIn 0.4s ease forwards;
    position: relative;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

@keyframes modalSlideIn {
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-logo {
    display: flex;
    justify-content: center;
    margin-bottom: 25px;
}

.modal-logo img {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    object-fit: cover;
    box-shadow: 0 10px 25px rgba(0, 74, 173, 0.3);
    transition: all 0.3s ease;
    border: 2px solid rgba(255, 255, 255, 0.8);
}

.modal-logo img:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 15px 35px rgba(0, 74, 173, 0.5);
}

.modal-close-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: var(--error);
    color: white;
    border: none;
    font-size: 1.5rem;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
    z-index: 10;
}

.modal-close-btn:hover {
    background: #c0392b;
    transform: rotate(90deg) scale(1.1);
    box-shadow: 0 8px 20px rgba(220, 53, 69, 0.5);
}

.modal-content h2 {
    color: var(--primary);
    margin: 25px 0 15px;
    font-size: 1.6rem;
    position: relative;
    transition: all 0.3s ease;
    cursor: default;
}

.modal-content h2:first-of-type {
    margin-top: 0;
}

.modal-content h2:hover {
    color: var(--primary-light);
    padding-left: 5px;
}

.modal-content p {
    line-height: 1.7;
    color: var(--gray);
    margin-bottom: 15px;
    transition: all 0.2s ease;
}

.modal-content p:hover {
    transform: translateX(5px);
    color: var(--dark);
}

.modal-content ul {
    margin: 10px 0 20px;
    padding-left: 25px;
}

.modal-content ul li {
    margin: 10px 0;
    color: var(--gray);
    transition: all 0.2s ease;
    line-height: 1.6;
}

.modal-content ul li:hover {
    background-color: rgba(0, 74, 173, 0.05);
    padding-left: 8px;
    color: var(--dark);
    border-radius: 6px;
}

/* Scrollbar styling */
.modal-content::-webkit-scrollbar {
    width: 8px;
}

.modal-content::-webkit-scrollbar-track {
    background: var(--gray-light);
    border-radius: 10px;
}

.modal-content::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 10px;
    transition: background 0.3s ease;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background: var(--primary-light);
}

/* Fade sections */
.fade-section {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.5s ease;
}

.fade-section.visible {
    opacity: 1;
    transform: translateY(0);
}

/* Responsive */
@media (max-width: 480px) {
    .signup-container {
        padding: 25px 20px;
    }
    
    h1 {
        font-size: 1.8rem;
    }
    
    .form-group input {
        padding: 12px 15px 12px 40px;
        height: 48px;
    }
    
    .modal-content {
        padding: 25px 20px;
        margin: 5% auto;
    }
    
    .modal-content h2 {
        font-size: 1.4rem;
    }
    
    .modal-close-btn {
        top: 10px;
        right: 10px;
        width: 35px;
        height: 35px;
        font-size: 1.2rem;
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

<div class="signup-wrapper">
    <div class="signup-container">
        <div class="logo-container">
            <img src="data:image/png;base64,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" width="200" height="200" alt="Company logo" class="logo">
        </div>

        <h1>Create Account</h1>

        <?php if(!empty($message)) { ?>
        <div class="message-container error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $message; ?>
        </div>
        <?php } ?>

        <?php if(!empty($success)) { ?>
        <div class="message-container success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success; ?>
        </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="name"><i class="fas fa-user"></i> Full Name</label>
                <i class="fas fa-user input-icon"></i>
                <input type="text" name="name" placeholder="Enter your full name" required>
            </div>

            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                <i class="fas fa-envelope input-icon"></i>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
                <div id="emailMessage" style="font-size:13px;"></div>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <div class="password-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="new-password">
                    <span class="toggle-eye" onclick="togglePassword('password', this)">👁</span>
                </div>
                <div id="strengthText"></div>
                <div class="strength-bar">
                    <div id="strengthFill"></div>
                </div>
                <button type="button" onclick="suggestPassword()" class="suggest-btn" id="generateBtn">
                    <i class="fas fa-key"></i> Generate Strong Password
                </button>
            </div>

            <div class="form-group">
                <label for="confirm"><i class="fas fa-lock"></i> Confirm Password</label>
                <div class="password-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="confirm" name="confirm" placeholder="Confirm your password" required>
                    <span class="toggle-eye" onclick="togglePassword('confirm', this)">👁</span>
                </div>
                <div id="matchMessage"></div>
            </div>

            <!-- TERMS AND CONDITIONS CHECKBOX -->
            <div class="terms">
                <input type="checkbox" name="terms" id="termsCheckbox" required>
                <label for="termsCheckbox">I agree to the <a href="#" onclick="openTerms()">Terms of service, conditions and Privacy Policy</a></label>
            </div>

            <button type="submit" class="signup-btn">
                <i class="fas fa-user-plus"></i> Sign Up
            </button>

        </form>

        <div class="links">
            <p><a href="login.php"><i class="fas fa-sign-in-alt"></i> Already have an account? Login</a></p>
        </div>
    </div>
</div>

<!-- TERMS MODAL -->
<div id="termsModal" class="modal">
    <div class="modal-content">
        <button class="modal-close-btn" onclick="closeTerms()">&times;</button>
        
        <div class="modal-logo">
            <img src="data:image/png;base64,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" alt="Expense Tracker Logo">
        </div>

        <h2>Terms and Conditions</h2>
        <p>Welcome to our Expense Tracking System. By accessing or using this platform, you agree to comply with and be bound by the following terms and conditions.</p>

        <h2>1. Acceptance of Terms</h2>
        <p>By registering, logging in, or using this system, you acknowledge that you have read, understood, and agree to these Terms and Conditions. If you do not agree with any part of these terms, you should not use the system.</p>

        <h2>2. User Accounts</h2>
        <ul>
            <li>You are responsible for maintaining the confidentiality of your account credentials.</li>
            <li>You agree to provide accurate and complete information during registration.</li>
            <li>You are responsible for all activities that occur under your account.</li>
        </ul>

        <h2>3. Use of the System</h2>
        <p>The Expense Tracking System is designed to help users manage and monitor their financial expenses. Users agree to use the system only for lawful purposes.</p>

        <ul>
            <li>You must not use the system for fraudulent activities.</li>
            <li>You must not attempt to disrupt the functionality of the platform.</li>
            <li>You must not attempt unauthorized access to other users' accounts or system data.</li>
        </ul>

        <h2>4. Financial Data</h2>
        <p>The system may allow users to manually input financial transactions or automatically synchronize transactions through third-party services such as banks or mobile payment services.</p>

        <ul>
            <li>Users are responsible for verifying the accuracy of their financial data.</li>
            <li>The system does not guarantee complete accuracy of third-party synchronized transactions.</li>
        </ul>

        <h2>5. Privacy</h2>
        <p>Your personal and financial information is handled in accordance with our Privacy Policy. We take reasonable measures to protect your information from unauthorized access.</p>

        <h2>6. Subscription and Payments</h2>
        <p>Some features of the system may require a paid subscription plan.</p>

        <ul>
            <li>Subscription fees are billed according to the selected plan.</li>
            <li>Failure to pay subscription fees may result in limited access to system features.</li>
            <li>Subscriptions may be canceled according to the platform’s cancellation policy.</li>
        </ul>

        <h2>7. System Availability</h2>
        <p>We strive to ensure that the system is available at all times. However, we do not guarantee uninterrupted access due to maintenance, upgrades, or technical issues.</p>

        <h2>8. Limitation of Liability</h2>
        <p>The Expense Tracking System is provided as a financial management tool. We are not responsible for financial losses resulting from the use or misuse of the system.</p>

        <h2>9. Modifications to Terms</h2>
        <p>We reserve the right to modify these Terms and Conditions at any time. Updated terms will be posted on this page.</p>

        <h2>10. Contact Information</h2>
        <p>If you have questions regarding these Terms and Conditions, please contact the system administrator.</p>
    </div>
</div>

<script>
// EMAIL VALIDATION
let emailField = document.getElementById("email");
let emailMessage = document.getElementById("emailMessage");

emailField.addEventListener("keyup", function(){
    let emailPattern = /^[^ ]+@[^ ]+\.[a-z]{2,3}$/;
    if(emailField.value.match(emailPattern)){
        emailMessage.innerHTML = "<i class='fas fa-check-circle' style='color:green'></i> Valid email";
        emailMessage.style.color = "green";
    } else {
        emailMessage.innerHTML = "<i class='fas fa-times-circle' style='color:red'></i> Please enter a valid email";
        emailMessage.style.color = "red";
    }
});

// SHOW / HIDE PASSWORD
function togglePassword(id, element){
    let field = document.getElementById(id);
    if(field.type === "password"){
        field.type = "text";
        element.textContent = "🙈";
    } else {
        field.type = "password";
        element.textContent = "👁";
    }
}

// TERMS MODAL
function openTerms(){ 
    document.getElementById("termsModal").style.display = "block"; 
}
function closeTerms(){ 
    const modal = document.getElementById("termsModal");
    modal.style.opacity = '0';
    modal.style.transform = 'translateY(-50px)';
    setTimeout(() => { 
        modal.style.display = "none"; 
        modal.style.opacity = '1';
        modal.style.transform = 'translateY(0)';
    }, 300);
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById("termsModal");
    if (event.target == modal) {
        closeTerms();
    }
};

// PASSWORD MATCH
let password = document.getElementById("password");
let confirmField = document.getElementById("confirm");
let matchMessage = document.getElementById("matchMessage");

confirmField.addEventListener("keyup", function(){
    if(confirmField.value === password.value){
        matchMessage.innerHTML = "<i class='fas fa-check-circle' style='color:green'></i> ✅ Passwords match";
        matchMessage.style.color = "green";
    } else {
        matchMessage.innerHTML = "<i class='fas fa-times-circle' style='color:red'></i> ❌ Passwords do not match";
        matchMessage.style.color = "red";
    }
});

// PASSWORD STRENGTH CHECK
function checkPasswordStrength(value){
    let strength = 0;
    if(value.length >= 8) strength++;
    if(/[A-Z]/.test(value)) strength++;
    if(/[0-9]/.test(value)) strength++;
    if(/[^A-Za-z0-9]/.test(value)) strength++;

    let fill = document.getElementById("strengthFill");
    let text = document.getElementById("strengthText");

    if(strength === 0) {
        fill.style.width = "0%";
        text.innerHTML = "";
    } else if(strength == 1) { 
        fill.style.width = "25%"; 
        fill.style.background = "#ff4d4d"; 
        text.innerHTML = "<i class='fas fa-exclamation-triangle' style='color:#ff4d4d'></i> Weak password"; 
        text.style.color = "#ff4d4d";
    } else if(strength == 2) { 
        fill.style.width = "50%"; 
        fill.style.background = "#ffaa00"; 
        text.innerHTML = "<i class='fas fa-exclamation-circle' style='color:#ffaa00'></i> Moderate password"; 
        text.style.color = "#ffaa00";
    } else if(strength == 3) { 
        fill.style.width = "75%"; 
        fill.style.background = "#0078d7"; 
        text.innerHTML = "<i class='fas fa-check-circle' style='color:#0078d7'></i> Strong password"; 
        text.style.color = "#0078d7";
    } else if(strength == 4) { 
        fill.style.width = "100%"; 
        fill.style.background = "#28a745"; 
        text.innerHTML = "<i class='fas fa-check-circle' style='color:#28a745'></i> Very Strong password"; 
        text.style.color = "#28a745";
    }
}

// GENERATE STRONG PASSWORD
let generateButton = document.getElementById("generateBtn");
let passwordInput = document.getElementById("password");

passwordInput.addEventListener("focus", function(){
    if(passwordInput.value.length === 0){ 
        generateButton.style.display = "flex"; 
    }
});
passwordInput.addEventListener("input", function(){
    if(passwordInput.value.length > 0){ 
        generateButton.style.display = "none"; 
    }
});
passwordInput.addEventListener("blur", function(){
    setTimeout(function(){ 
        if(passwordInput.value.length === 0) {
            generateButton.style.display = "none"; 
        }
    }, 200);
});

function suggestPassword(){
    let chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()";
    let pass = "";
    for(let i = 0; i < 12; i++){ 
        pass += chars.charAt(Math.floor(Math.random() * chars.length)); 
    }
    document.getElementById("password").value = pass;
    document.getElementById("confirm").value = pass;
    generateButton.style.display = "none";
    checkPasswordStrength(pass);
    matchMessage.innerHTML = "<i class='fas fa-check-circle' style='color:green'></i> ✅ Passwords match";
    matchMessage.style.color = "green";
}

// PASSWORD STRENGTH FOR AUTOFILL
window.addEventListener("load", function(){
    setTimeout(function(){
        if(passwordInput.value.length > 0){ 
            checkPasswordStrength(passwordInput.value); 
        }
    }, 500);
});

// UPDATE STRENGTH AS USER TYPES
passwordInput.addEventListener("keyup", function(){
    checkPasswordStrength(passwordInput.value);
});

// Fade sections on scroll
const fadeSections = document.querySelectorAll('.modal-content h2, .modal-content p, .modal-content ul');
const modalContent = document.querySelector('.modal-content');

if(modalContent) {
    modalContent.addEventListener('scroll', () => {
        fadeSections.forEach(section => {
            const rect = section.getBoundingClientRect();
            const modalRect = modalContent.getBoundingClientRect();
            if(rect.top < modalRect.bottom - 50) {
                section.classList.add('visible');
            }
        });
    });
}
</script>
</body>
</html>