// Font Awesome check - load if not present
if (!document.querySelector('link[href*="font-awesome"]') && !document.querySelector('script[src*="font-awesome"]')) {
    const fontAwesome = document.createElement('link');
    fontAwesome.rel = 'stylesheet';
    fontAwesome.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
    document.head.appendChild(fontAwesome);
}

// Debounce function to limit API calls
function debounce(func, delay) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), delay);
    };
}

// Main validation function
function validateLogin() {
    const email = document.getElementById("email").value;
    const password = document.getElementById("password").value;
    const emailError = document.getElementById("emailError");
    const passwordError = document.getElementById("passwordError");
    const loginBtn = document.getElementById("loginBtn");
    const emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
    let valid = true;

    // Email validation
    if (!email) {
        emailError.innerHTML = "<i class='fas fa-times-circle'></i> Email is required";
        valid = false;
    } else if (!emailPattern.test(email)) {
        emailError.innerHTML = "<i class='fas fa-times-circle'></i> Please enter a valid email address";
        valid = false;
    } else {
        emailError.innerHTML = "";
    }

    // Password validation
    if (!password) {
        passwordError.innerHTML = "<i class='fas fa-times-circle'></i> Password is required";
        valid = false;
    } else if (password.length < 6) {
        passwordError.innerHTML = "<i class='fas fa-times-circle'></i> Password must be at least 6 characters";
        valid = false;
    } else {
        passwordError.innerHTML = "";
    }

    loginBtn.disabled = !valid;
    return valid;
}

// Password strength checker
function checkPasswordStrength() {
    const password = document.getElementById("password").value;
    const strengthBar = document.getElementById("passwordStrengthBar");
    
    if (!strengthBar) return;
    
    strengthBar.className = 'password-strength-bar';
    
    if (password.length === 0) {
        strengthBar.style.width = '0';
        return;
    }
    
    let strength = 0;
    
    // Length checks
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // Character variety checks
    if (/[0-9]/.test(password)) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    // Calculate percentage and apply class
    const percentage = (strength / 6) * 100;
    strengthBar.style.width = percentage + '%';
    
    if (strength <= 2) {
        strengthBar.classList.add('weak');
        strengthBar.style.background = "linear-gradient(90deg, #ff4d4d, #ff8080)";
    } else if (strength <= 4) {
        strengthBar.classList.add('medium');
        strengthBar.style.background = "linear-gradient(90deg, #ffaa00, #ffc34d)";
    } else {
        strengthBar.classList.add('strong');
        strengthBar.style.background = "linear-gradient(90deg, #28a745, #5cb85c)";
    }
}

// Toggle password visibility
function togglePassword() {
    const passwordField = document.getElementById("password");
    const toggleIcon = document.getElementById("togglePasswordIcon");
    
    if (!passwordField || !toggleIcon) return;
    
    if (passwordField.type === "password") {
        passwordField.type = "text";
        toggleIcon.classList.remove("fa-eye");
        toggleIcon.classList.add("fa-eye-slash");
    } else {
        passwordField.type = "password";
        toggleIcon.classList.remove("fa-eye-slash");
        toggleIcon.classList.add("fa-eye");
    }
}

// Check email existence via AJAX
function checkEmail() {
    const email = document.getElementById("email").value;
    const statusElement = document.getElementById("emailStatus");
    
    if (!statusElement) return;
    
    if (email.length < 5 || !email.includes('@')) {
        statusElement.innerHTML = "";
        return;
    }
    
    const emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
    if (!emailPattern.test(email)) {
        statusElement.innerHTML = "";
        return;
    }
    
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "check_email.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    
    xhr.onreadystatechange = function() {
        if (this.readyState === 4) {
            if (this.status === 200) {
                try {
                    const response = this.responseText.trim();
                    if (response === "exists") {
                        statusElement.innerHTML = "<i class='fas fa-check-circle' style='color: #28a745'></i> Email found";
                        statusElement.style.color = "#28a745";
                    } else if (response === "not_exists") {
                        statusElement.innerHTML = "<i class='fas fa-exclamation-circle' style='color: #dc3545'></i> Email not registered - <a href='sign_up.php' style='color: #004aad; text-decoration: none; font-weight: 600;'>Sign up</a>";
                        statusElement.style.color = "#dc3545";
                    } else {
                        statusElement.innerHTML = "";
                    }
                } catch(e) {
                    statusElement.innerHTML = "";
                }
            } else {
                statusElement.innerHTML = "";
            }
        }
    };
    
    xhr.send("email=" + encodeURIComponent(email) + "&check=" + Date.now());
}

// Debounced email check
const debouncedEmailCheck = debounce(checkEmail, 500);

// Form submission handler
let isSubmitting = false;

function handleFormSubmit(e) {
    e.preventDefault();
    
    // Prevent multiple submissions
    if (isSubmitting) return;
    
    // Validate form
    if (!validateLogin()) {
        return;
    }
    
    const loginBtn = document.getElementById("loginBtn");
    const form = document.getElementById("loginForm");
    
    // Show loading state
    isSubmitting = true;
    loginBtn.classList.add("loading");
    loginBtn.disabled = true;
    loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
    
    // Submit the form
    setTimeout(() => {
        form.submit();
    }, 100);
}

// Input focus/blur handlers
function setupInputHandlers() {
    const inputs = document.querySelectorAll('.form-group input');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.closest('.form-group')?.classList.add('focused');
        });
        input.addEventListener('blur', function() {
            this.closest('.form-group')?.classList.remove('focused');
        });
    });
}

// Keyboard shortcut handler (Ctrl+Enter)
function setupKeyboardShortcut() {
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            const loginBtn = document.getElementById('loginBtn');
            if (loginBtn && !loginBtn.disabled) {
                e.preventDefault();
                document.getElementById('loginForm')?.requestSubmit();
            }
        }
    });
}

// Auto-hide messages after 5 seconds
function setupMessageAutoHide() {
    const messages = document.querySelectorAll('.message-container');
    messages.forEach(message => {
        setTimeout(() => {
            message.style.transition = 'opacity 0.5s ease';
            message.style.opacity = '0';
            setTimeout(() => {
                if (message.parentNode) {
                    message.style.display = 'none';
                }
            }, 500);
        }, 5000);
    });
}

// Save remember me preference
function setupRememberMe() {
    const rememberCheckbox = document.getElementById('remember');
    const emailInput = document.getElementById('email');
    
    if (rememberCheckbox && emailInput) {
        // Load saved email if exists
        const savedEmail = localStorage.getItem('rememberedEmail');
        if (savedEmail) {
            emailInput.value = savedEmail;
            rememberCheckbox.checked = true;
            validateLogin();
            debouncedEmailCheck();
        }
        
        // Save email when checkbox is checked and form is submitted
        const form = document.getElementById('loginForm');
        form?.addEventListener('submit', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedEmail', emailInput.value);
            } else {
                localStorage.removeItem('rememberedEmail');
            }
        });
    }
}

// Initialize all event listeners
function initializeEventListeners() {
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    
    if (form) {
        form.addEventListener('submit', handleFormSubmit);
    }
    
    if (emailInput) {
        emailInput.addEventListener('input', function() {
            validateLogin();
            debouncedEmailCheck();
        });
        emailInput.addEventListener('blur', validateLogin);
    }
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            validateLogin();
            checkPasswordStrength();
        });
        passwordInput.addEventListener('blur', validateLogin);
    }
    
    setupInputHandlers();
    setupKeyboardShortcut();
    setupRememberMe();
    setupMessageAutoHide();
}

// Run initialization when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeEventListeners);
} else {
    initializeEventListeners();
}

// Initial validation
setTimeout(() => {
    validateLogin();
    if (document.getElementById('password')?.value) {
        checkPasswordStrength();
    }
}, 100);


