<?php
session_start();
include("dbconnect.php");

// Configuration
$site_name = "ExpenseTrack";
$current_year = date("Y");

// Get user settings if logged in
$user_lang = 'en';
$user_currency = 'USD';
$user_id = null;

if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Check if user_settings table exists, create if not
    $checkTable = $conn->query("SHOW TABLES LIKE 'user_settings'");
    if($checkTable->num_rows == 0) {
        $createSettings = "CREATE TABLE user_settings (
            setting_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            language_code VARCHAR(10) DEFAULT 'en',
            currency_code VARCHAR(10) DEFAULT 'USD',
            date_format VARCHAR(20) DEFAULT 'Y-m-d',
            timezone VARCHAR(50) DEFAULT 'Africa/Nairobi',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            UNIQUE KEY unique_user (user_id)
        )";
        $conn->query($createSettings);
    }
    
    // Get user settings
    $stmt = $conn->prepare("SELECT * FROM user_settings WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $settings = $result->fetch_assoc();
        $user_lang = $settings['language_code'];
        $user_currency = $settings['currency_code'];
    }
}

// Handle AJAX requests
if(isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    if($_POST['action'] == 'save_settings') {
        $language = $_POST['language'] ?? 'en';
        $currency = $_POST['currency'] ?? 'USD';
        $date_format = $_POST['date_format'] ?? 'Y-m-d';
        $timezone = $_POST['timezone'] ?? 'Africa/Nairobi';
        
        if($user_id) {
            // Save to database for logged in users
            $stmt = $conn->prepare("INSERT INTO user_settings (user_id, language_code, currency_code, date_format, timezone) 
                                    VALUES (?, ?, ?, ?, ?)
                                    ON DUPLICATE KEY UPDATE 
                                    language_code = VALUES(language_code),
                                    currency_code = VALUES(currency_code),
                                    date_format = VALUES(date_format),
                                    timezone = VALUES(timezone)");
            $stmt->bind_param("issss", $user_id, $language, $currency, $date_format, $timezone);
            
            if($stmt->execute()) {
                // Log activity
                $log = $conn->prepare("INSERT INTO activity_logs (user_id, action) VALUES (?, ?)");
                $action = "Updated language to $language and currency to $currency";
                $log->bind_param("is", $user_id, $action);
                $log->execute();
                
                $response['success'] = true;
                $response['message'] = 'Settings saved successfully!';
            } else {
                $response['message'] = 'Error saving settings';
            }
        } else {
            // Store in session for non-logged in users
            $_SESSION['guest_language'] = $language;
            $_SESSION['guest_currency'] = $currency;
            $_SESSION['guest_date_format'] = $date_format;
            $_SESSION['guest_timezone'] = $timezone;
            
            $response['success'] = true;
            $response['message'] = 'Settings saved for this session. <a href="login.php">Login</a> to save permanently.';
        }
    }
    
    if($_POST['action'] == 'convert_amount') {
        $amount = floatval($_POST['amount'] ?? 1000);
        $from_currency = $_POST['from_currency'] ?? 'USD';
        $to_currency = $_POST['to_currency'] ?? 'KES';
        
        // Currency conversion rates (base: USD)
        $rates = [
            'USD' => 1.00,
            'KES' => 130.00,
            'EUR' => 0.92,
            'GBP' => 0.79,
            'JPY' => 150.00,
            'CNY' => 7.20,
            'INR' => 83.00,
            'AED' => 3.67,
            'UGX' => 3700.00,
            'TZS' => 2500.00
        ];
        
        if(isset($rates[$from_currency]) && isset($rates[$to_currency])) {
            $usd_value = $amount / $rates[$from_currency];
            $converted = $usd_value * $rates[$to_currency];
            
            $symbols = [
                'USD' => '$', 'KES' => 'KSh ', 'EUR' => '€', 'GBP' => '£', 
                'JPY' => '¥', 'CNY' => '¥', 'INR' => '₹', 'AED' => 'د.إ',
                'UGX' => 'USh ', 'TZS' => 'TSh '
            ];
            
            $response['success'] = true;
            $response['converted'] = number_format($converted, 2);
            $response['symbol'] = $symbols[$to_currency] ?? '$';
            $response['from_symbol'] = $symbols[$from_currency] ?? '$';
        } else {
            $response['message'] = 'Invalid currency selected';
        }
    }
    
    echo json_encode($response);
    exit();
}

// Currency symbols and names
$currencies = [
    'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'flag' => '🇺🇸'],
    'KES' => ['name' => 'Kenyan Shilling', 'symbol' => 'KSh ', 'flag' => '🇰🇪'],
    'EUR' => ['name' => 'Euro', 'symbol' => '€', 'flag' => '🇪🇺'],
    'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'flag' => '🇬🇧'],
    'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'flag' => '🇯🇵'],
    'CNY' => ['name' => 'Chinese Yuan', 'symbol' => '¥', 'flag' => '🇨🇳'],
    'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'flag' => '🇮🇳'],
    'AED' => ['name' => 'UAE Dirham', 'symbol' => 'د.إ', 'flag' => '🇦🇪'],
    'UGX' => ['name' => 'Ugandan Shilling', 'symbol' => 'USh ', 'flag' => '🇺🇬'],
    'TZS' => ['name' => 'Tanzanian Shilling', 'symbol' => 'TSh ', 'flag' => '🇹🇿']
];

// Languages
$languages = [
    'en' => ['name' => 'English', 'flag' => '🇬🇧', 'native' => 'English'],
    'fr' => ['name' => 'French', 'flag' => '🇫🇷', 'native' => 'Français'],
    'sw' => ['name' => 'Swahili', 'flag' => '🇰🇪', 'native' => 'Kiswahili'],
    'es' => ['name' => 'Spanish', 'flag' => '🇪🇸', 'native' => 'Español'],
    'de' => ['name' => 'German', 'flag' => '🇩🇪', 'native' => 'Deutsch'],
    'it' => ['name' => 'Italian', 'flag' => '🇮🇹', 'native' => 'Italiano'],
    'pt' => ['name' => 'Portuguese', 'flag' => '🇵🇹', 'native' => 'Português'],
    'ru' => ['name' => 'Russian', 'flag' => '🇷🇺', 'native' => 'Русский'],
    'zh' => ['name' => 'Chinese', 'flag' => '🇨🇳', 'native' => '中文'],
    'ja' => ['name' => 'Japanese', 'flag' => '🇯🇵', 'native' => '日本語'],
    'ar' => ['name' => 'Arabic', 'flag' => '🇸🇦', 'native' => 'العربية']
];

// Date formats
$date_formats = [
    'Y-m-d' => ['format' => '2024-12-31', 'name' => 'ISO (2024-12-31)'],
    'd/m/Y' => ['format' => '31/12/2024', 'name' => 'UK/EU (31/12/2024)'],
    'm/d/Y' => ['format' => '12/31/2024', 'name' => 'US (12/31/2024)'],
    'd M Y' => ['format' => '31 Dec 2024', 'name' => 'Day Month Year'],
    'M d, Y' => ['format' => 'Dec 31, 2024', 'name' => 'Month Day, Year']
];

// Timezones
$timezones = [
    'Africa/Nairobi' => 'East Africa Time (EAT)',
    'Africa/Johannesburg' => 'South Africa Standard Time',
    'Africa/Lagos' => 'West Africa Time (WAT)',
    'Africa/Cairo' => 'Egypt Standard Time',
    'Europe/London' => 'Greenwich Mean Time (GMT)',
    'Europe/Paris' => 'Central European Time (CET)',
    'America/New_York' => 'Eastern Time (ET)',
    'America/Chicago' => 'Central Time (CT)',
    'America/Denver' => 'Mountain Time (MT)',
    'America/Los_Angeles' => 'Pacific Time (PT)',
    'Asia/Dubai' => 'Gulf Standard Time (GST)',
    'Asia/Kolkata' => 'Indian Standard Time (IST)',
    'Asia/Tokyo' => 'Japan Standard Time (JST)',
    'Australia/Sydney' => 'Australian Eastern Time (AET)'
];

// Get current settings
$current_lang = $user_lang;
$current_currency = $user_currency;
$current_date_format = isset($_SESSION['guest_date_format']) ? $_SESSION['guest_date_format'] : 'Y-m-d';
$current_timezone = isset($_SESSION['guest_timezone']) ? $_SESSION['guest_timezone'] : 'Africa/Nairobi';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">

<head>
    <meta charset="UTF-8">
    <title><?php echo $site_name; ?> - Language & Currency</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="./images/favicon/favicon.avif">
    <link rel="apple-touch-icon" sizes="180x180" href="./images/favicon/favicon.avif">
    <link rel="icon" type="image/png" sizes="32x32" href="./images/favicon/favicon.avif">
    <link rel="icon" type="image/png" sizes="16x16" href="./images/favicon/favicon.avif">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* ===========================
           Global Styles
        =========================== */
        :root {
            --primary: #004aad;
            --primary-dark: #003a8a;
            --primary-light: #0078d7;
            --secondary: #2d6a4f;
            --error: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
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
            margin: 0;
            background: linear-gradient(135deg, #0b1120 0%, #1a2639 50%, #0f172a 100%);
            color: #fff;
            overflow-x: hidden;
            position: relative;
            min-height: 100vh;
            animation: gradientBG 15s ease infinite;
            background-size: 300% 300%;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Floating Blobs */
        .blob {
            position: fixed;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.4;
            animation: float 15s ease-in-out infinite;
            z-index: 0;
        }

        .blob1 {
            width: 400px;
            height: 400px;
            background: linear-gradient(135deg, #004aad, #0078d7);
            top: -100px;
            left: -150px;
        }

        .blob2 {
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            bottom: -150px;
            right: -200px;
            animation-duration: 20s;
        }

        .blob3 {
            width: 350px;
            height: 350px;
            background: linear-gradient(135deg, #2d6a4f, #40916c);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-duration: 18s;
            opacity: 0.3;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) translateX(0px);
            }

            50% {
                transform: translateY(40px) translateX(40px);
            }
        }

        /* ===========================
           Header & Nav
        =========================== */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            transition: all 0.6s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo img {
            height: 50px;
            width: auto;
            transition: transform 0.3s ease;
            filter: drop-shadow(0 4px 8px rgba(0, 74, 173, 0.3));
        }

        .logo img:hover {
            transform: scale(1.05);
        }

        .logo a {
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            transition: color 0.3s ease;
        }

        .logo a:hover {
            color: var(--primary-light);
        }

        nav {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        nav a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
            position: relative;
            transition: all 0.3s ease;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
        }

        nav a::after {
            content: "";
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: var(--primary);
            transition: width 0.3s ease;
        }

        nav a:hover {
            color: var(--primary-light);
            transform: scale(1.1);
            background: linear-gradient(90deg, rgba(238, 249, 240, 0.8), rgba(255, 255, 255, 0.8));
        }

        nav a:hover::after {
            width: 100%;
        }

        nav a.active {
            color: var(--primary);
            font-weight: 600;
        }

        nav a.active::after {
            width: 100%;
        }

        .search-bar {
            position: relative;
        }

        .search-bar input {
            padding: 0.5rem 1rem;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 20px;
            transition: all 0.3s ease;
            width: 200px;
            background: rgba(255, 255, 255, 0.9);
        }

        .search-bar input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 74, 173, 0.1);
            outline: none;
            width: 250px;
        }

        .search-dropdown {
            position: absolute;
            top: 110%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: none;
            z-index: 200;
            max-height: 300px;
            overflow-y: auto;
        }

        .search-dropdown p {
            margin: 0;
            padding: 0.8rem 1rem;
            cursor: pointer;
            transition: background 0.3s ease;
            color: #333;
        }

        .search-dropdown p:hover {
            background: #eef9f0;
            color: var(--primary);
        }

        .cta button {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 30px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 74, 173, 0.3);
        }

        .cta button:hover {
            background: var(--primary-light);
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(0, 74, 173, 0.4);
        }

        header.scrolled-down {
            animation: slideDown 0.6s ease forwards;
        }

        header.scrolled-up {
            animation: slideUp 0.6s ease forwards;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0.9;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(100%);
                opacity: 0.9;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* ===========================
           Main Content
        =========================== */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
            animation: fadeInUp 0.8s ease;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #fff, #e0e0e0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 20px rgba(255, 255, 255, 0.1);
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Settings Grid */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .settings-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            animation: fadeIn 0.8s ease;
        }

        .settings-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .card-header i {
            font-size: 2rem;
            color: var(--primary-light);
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 16px;
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: white;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group label i {
            color: var(--primary-light);
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 0.8rem 1rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.05);
            color: white;
            font-size: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .form-group select:hover,
        .form-group input:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-light);
            background: rgba(255, 255, 255, 0.15);
        }

        .form-group select option {
            background: #1a2639;
            color: white;
        }

        /* Currency Converter Section */
        .converter-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeIn 1s ease;
        }

        .converter-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .converter-title i {
            font-size: 2rem;
            color: var(--warning);
        }

        .converter-grid {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 1rem;
            align-items: center;
        }

        .converter-box {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 16px;
            padding: 1.5rem;
        }

        .converter-box input {
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.05);
            color: white;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .converter-box select {
            width: 100%;
            padding: 0.8rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .converter-swap {
            display: flex;
            justify-content: center;
        }

        .swap-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary);
            border: none;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 74, 173, 0.3);
        }

        .swap-btn:hover {
            transform: rotate(180deg) scale(1.1);
            background: var(--primary-light);
        }

        .converter-result {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 16px;
            text-align: center;
        }

        .result-amount {
            font-size: 2rem;
            font-weight: bold;
            color: var(--success);
        }

        /* Activity Feed */
        .activity-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .activity-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .activity-header i {
            font-size: 1.5rem;
            color: var(--primary-light);
        }

        .activity-feed {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .activity-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .activity-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(0, 74, 173, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-light);
        }

        .activity-content {
            flex: 1;
        }

        .activity-time {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.5);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Live Preview */
        .preview-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 16px;
        }

        .preview-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .preview-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
        }

        .preview-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .preview-label {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.9rem;
        }

        .preview-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: white;
        }

        /* Buttons */
        .btn-save {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 74, 173, 0.4);
        }

        /* Message */
        .message {
            padding: 1rem;
            border-radius: 12px;
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
        }

        .message.success {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #a3e9a3;
        }

        .message.error {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #f8a5a5;
        }

        .message.info {
            background: rgba(0, 74, 173, 0.2);
            border: 1px solid rgba(0, 74, 173, 0.3);
            color: #a3c9ff;
        }

        .message a {
            color: white;
            text-decoration: underline;
        }

        /* Footer */
        .footer {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #e2e8f0;
            padding: 4rem 2rem 1.5rem;
            margin-top: 4rem;
            text-align: center;
            font-size: 0.9rem;
            position: relative;
            z-index: 1;
        }

        .footer-container {
            max-width: 1200px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
            text-align: left;
        }

        .footer h2 {
            color: white;
            margin-bottom: 1rem;
        }

        .footer h4 {
            margin-bottom: 1rem;
            color: #ffffff;
        }

        .footer p {
            font-size: 0.9rem;
            line-height: 1.6;
            color: #cbd5e1;
        }

        .footer a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            margin-bottom: 0.6rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .footer a:hover {
            color: #00c6ff;
            transform: translateX(4px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 2.5rem;
            padding-top: 1.2rem;
            text-align: center;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .footer-bottom a {
            color: #94a3b8;
            display: inline;
            margin: 0 0.5rem;
        }

        .footer-bottom a:hover {
            color: white;
            transform: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            nav {
                justify-content: center;
            }

            .converter-grid {
                grid-template-columns: 1fr;
            }

            .converter-swap {
                transform: rotate(90deg);
            }

            .settings-grid {
                grid-template-columns: 1fr;
            }

            .preview-box {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        /* Loading Spinner */
        .spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>

<body>

    <!-- Floating Blobs -->
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
    <div class="blob blob3"></div>

    <!-- Header -->
    <header>
        <div class="logo">
            <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAKcAAACUCAMAAADBJsndAAAAllBMVEX///8AAAA5m1Pq6urJycn6+vrNzc0RERFMTEzDw8NISEhSUlIdHR3k5OQymU6qqqpYWFjW1tZwcHB9fX0XFxfz8/OysrK7u7ve3t4pKSnu9vCFhYX3+/hfX1+Ojo7Y6dzh7uSgoKAhlEOWlpY5OTnD3sms0LRkrXZWqGtMo2JBQUG1176fzKpxs4GIv5YOkDl8uIsAiyzq6MsmAAAJN0lEQVR4nO2ca5eiuhKGIwiKCiqIAoIgXhAv6P7/f+5UVQABtWfv6R5gzuL9MEJwyTO5VFWSSjPWqVOnTj8qU1l7M30pNs3xC61mPdJw1TTJl1J6uaZNs3whefDk7ClN03zWuoDZ85qm+ShxVOS0raZ5PknulbRsmueTlmXOXdM8n7RqJaekmJWSeQlz0BYTKhtquUAcl8ZRa3zSdD8vF2yLnJtmoEq6JPSh9zaltpf0J+ZQaoSsJOd2P+CnuO/ppSoVc1CvDdbT17TIwQuwRPa2+ERanqlvTp+1WekbdSoJhZBaXjIAarwqjRhRtdRCm0+3rCm5miAImo+XFjXy+HPMMR00F49cQ+Q80bXBbaXXf/tNadfrNdZRnVhAhRe8UbOBo7/hEb1eb9SYGT1qggYtrz1cVjRF512VdO4hf9Vr1aUg1rQTNT3ZJuUZG9vj7TwfQZLiTbBw3ZQdPQGiz06aEN6Ip2DbkVXfbJer6dprOrq7cpt0gJYPachXoqSKbLkZTOycMXRM9wYV+qCixVec52aGEdSmJlA1YoVyG7r7itNogtLF4aMd+TX0UO2KV9ZXnE1YTz/CTpmkd0eoWvLykvEZc187pOsnd2zqJC9AY08NL08+ctYdhPrHh4AmM0zcvAyjEWr4chxfUk3O3QU5/iU5gQfCygwPhYcwkrSIrvRPmHv1/e/+NGYSC9r9HoYYIAHqzS8+daC73ikMnX7iNGpyRu5BIESKO+KLU36aACdV8PwTZ32LYb6WgV6d6jOw+byDSh8w7RpjeT/C8SMcM0rn6B/SXupDXyAfzz4M+HGdMYhzQ9Ao4zzchTsfPcyNs2h59p6z3hUR94Hm/cRBA3BD12zUw0CKqfjDgK/Zt7tJmIXF7Hi/RkfmcOgkTC39+i3mrE7IvozBUe7Xr/ckEW6niCYdx4xz+5azxtBT1cm4uOTZAyjw4xBMPoT02PaHMA3ql+8wx7U1u7qh2HJtsgBAtRu2vJ8kV+1wvGPtBndB+8xZ1yiSpuf0jRBEOhjGXdInj9ONPGjO+c4h1bTuLU7t5zt1YAK/ycf8JbmFPB4BTt7umzec9UTIkrLWh8+Xbrj3wQp1o3/iiE/ec853EWhtEbKkyrsMdbDFsINbdd8PnISGuX9Px7v3iqnXhck119PmX4KrT8OOXDDe4wAv9q+9s0bXHhDDnDeqrbJHqD1KX4Dp0gld+Js4pMZA3r3FV1qa2dKbt8wHrFLQBODk6tUXzEWN1XkItTA+IqmC7TpScc5eaviTxuO616WGGqfDTkwzjRNGdBYGRFN20dJJcfoNQbjTMHoZ7jXudWDl0WwjjIBFBAt5hmCpOI/DCVKIt+ZLWFfjpvYV/TgF85qG3RRc4xwKb4UOmmh85Uaphsk1riVCrB6fQBBxhOH94WBMtAGDGT85IRQlr2lWo886d4oDPwgcxwkC/wBT938gBJGMEWOaFuRfuYR8PaSyTdxkKsMhin0mDecQGedTYzdOR1W1d64bwwT514DN+zA7yg3T5a5RJ6hOio1m9zVdYII4NOd0YoFi0OrcyGvBfiGGoRlnovE5sTIoYza1bVCWe0s5weTH2FXNURmzLZvZPKADV5SuiZUj5H1bMNkxwH/BdIbUOcuefdyORkcdcIjDZIl7IrUUeJ7rWUX8V3LQoSdheArwrtTqdcZy/0rJXYsoHCntdLRkpOfCVZxi/Jxq1zJMFt353I0VMSdtSQLK5McChfClKGmybltlHoVHQBfz51R4YLQthdJNbj6P55XnYolntcKjFxRwI88kJTebttGG/J+K0lDeyldlh9u2mcynpF1WmWu5Nd68KskiD2SPvF17a5KJS6M3GRu7pSy2begUJS5XsiW2GrFTp07fktVaY16W1Nmh35MpP9XCIChX4YxTT29xY/cLnHXlyfyO/irOiYeabdvOOZZMVIsxOWetKR2/J16fTVP8WuX67CsgnFuYeNGHOSZIZKvderfKeoUJd5spn4DI8Fhlyma9zY5PiUt82ud38+kanvxIdyLOxRg0HCps2VssFhPw7cZgsegtmThZLOwtrYEM0vVDZURL3hM82yN5g8XAMLBgsadlhyWf4S8wm0XSaSdsMfqJHZuiXVoyiSZsM5MWkdZQO8VleBtPSdATKrVlJpU2Z5RCZstaYuoo/+oPZNOXOfn60YCyBLBKSpy449bHgl2fzvGcM879OXVnlFXvTTfDnsx/yVv1adr//fWyCieTsixZWn/lnJ5lTVNHgC/HZIA+/k9kvtm1NXn9j1QJq3CKE2nukG01PRHw/VOyxHmW+yCFYk41TQuiKiBOcvsUByws7HEzHZyCTcDISSkhY85JPZmvl+ClDV/U6fe+3fCv9nNFvZ9nUBAnJaKJ+LpBObNKJ05KrNKJk/V59r+9FivJI98Ou1/tJ1/W5psYyMlPZNIpYs45Js3Gw90LJ5unreFJWOF2+s3x+dsrpSmnhKKCLMmLWpvqk7IpqN0n8wV1SxRlssyyms84oTl06tPzZ7f8kdXcPm8nA4XH8Fb5uY1dxjnZiWafmtEzsR8Ogcc0vK34yimjVaV8DIWqHi3naqy/P/b13zlTQVxHmPZqnI6k1C7ZNqeXuYGE5iRzblU54X6/3tKzPv2XeufZPm+Sn+NkMr1jyVT6nJft5wQHVGHvSK/Wp/hMDByKTH6OJPv7S+RlTvppHP30xqFE42iUwpL7ex7rWJsVzrP4NAc49p5b9D/Q7vNhrvNuucdPnM6Zxmg4HK1MRJyu9pPJZJTmyUrTM9zZM3y3pI+GZ8LfnIcjXWSKN8GH6em+uW7D3Xnz5+eH1O4AolrFTUzLsj6OYdEqnjfFuz/Jl79n0Gv339pI1XH+rP4aTnsxGfwFnBIuO/0lS4ydOnX6llzfxwyBwHf4Hc8WoDLHYYFD38AbP2gSk/m3+OEw9xFhZi3z6USKe4xPPmOXq4/pqsEpCjBRNDr+4qf+rBxMrHJPF4RhSYQHKHx+FuESU0JgQInhh+Rxcz//yp+Xixn+7o2SbVwtwRPlfnp8JqZcyyBOkFMQgiYxmYPvd+MDMl2jQ3Kj07KYsn59HJA60LCqL49H1DAoxrwOneDDHDuCCQKJEm2x0A0C/DMDLgsabfdOnTp16tSpU6dOnTp1+r/R/wASXKxd+d0YewAAAABJRU5ErkJggg==" alt="ExpenseTrack Logo">
            <a href="home.php">ExpenseTrack</a>
        </div>

        <nav>
            <a href="home.php">Home</a>
            <a href="about.php">About</a>
            <a href="features.php">Features</a>
            <a href="pricing.php">Pricing</a>
            <a href="explore.php">Explore</a>
            <a href="language_currency.php" class="active">Language & Currency</a>
            <a href="help.php">Help Center</a>
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search...">
                <div id="searchDropdown" class="search-dropdown"></div>
            </div>
        </nav>
        <div class="cta">
            <?php if(isset($_SESSION['user_id'])): ?>
                <button onclick="window.location.href='dashboard.php'">Dashboard</button>
            <?php else: ?>
                <button onclick="window.location.href='login.php'">Login</button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1>Language & Currency Settings</h1>
            <p>Customize your experience with your preferred language and currency format</p>
        </div>

        <!-- Settings Grid -->
        <div class="settings-grid">
            <!-- Language Card -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-language"></i>
                    <h2>Language</h2>
                </div>
                <form id="languageForm">
                    <div class="form-group">
                        <label><i class="fas fa-globe"></i> Select Language</label>
                        <select id="language" name="language" required>
                            <?php foreach($languages as $code => $lang): ?>
                            <option value="<?php echo $code; ?>" <?php echo $code == $current_lang ? 'selected' : ''; ?>>
                                <?php echo $lang['flag'] . ' ' . $lang['name'] . ' (' . $lang['native'] . ')'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-flag"></i> Regional Format</label>
                        <select id="region" name="region">
                            <option value="auto">Auto-detect</option>
                            <option value="US">United States</option>
                            <option value="UK">United Kingdom</option>
                            <option value="KE">Kenya</option>
                            <option value="EU">Europe</option>
                            <option value="JP">Japan</option>
                            <option value="CN">China</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Currency Card -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-coins"></i>
                    <h2>Currency</h2>
                </div>
                <form id="currencyForm">
                    <div class="form-group">
                        <label><i class="fas fa-money-bill-wave"></i> Select Currency</label>
                        <select id="currency" name="currency" required>
                            <?php foreach($currencies as $code => $curr): ?>
                            <option value="<?php echo $code; ?>" <?php echo $code == $current_currency ? 'selected' : ''; ?>>
                                <?php echo $curr['flag'] . ' ' . $curr['name'] . ' (' . $curr['symbol'] . ')'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-chart-line"></i> Exchange Rate Updates</label>
                        <select id="rateUpdate" name="rate_update">
                            <option value="realtime">Real-time</option>
                            <option value="daily" selected>Daily</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Date & Time Card -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-calendar-alt"></i>
                    <h2>Date & Time</h2>
                </div>
                <form id="datetimeForm">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Date Format</label>
                        <select id="date_format" name="date_format">
                            <?php foreach($date_formats as $format => $data): ?>
                            <option value="<?php echo $format; ?>" <?php echo $format == $current_date_format ? 'selected' : ''; ?>>
                                <?php echo $data['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Timezone</label>
                        <select id="timezone" name="timezone">
                            <?php foreach($timezones as $tz => $name): ?>
                            <option value="<?php echo $tz; ?>" <?php echo $tz == $current_timezone ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-half"></i> Time Format</label>
                        <select id="time_format" name="time_format">
                            <option value="12">12-hour (12:00 PM)</option>
                            <option value="24" selected>24-hour (13:00)</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Save All Settings Button -->
        <button class="btn-save" id="saveAllSettings">
            <i class="fas fa-save"></i> Save All Settings
        </button>
        <div id="saveMessage" class="message" style="display: none;"></div>

        <!-- Currency Converter -->
        <div class="converter-section">
            <div class="converter-title">
                <i class="fas fa-exchange-alt"></i>
                <h2>Currency Converter</h2>
            </div>

            <div class="converter-grid">
                <div class="converter-box">
                    <input type="number" id="convertAmount" value="1000" step="0.01" min="0">
                    <select id="convertFrom">
                        <?php foreach($currencies as $code => $curr): ?>
                        <option value="<?php echo $code; ?>" <?php echo $code == 'USD' ? 'selected' : ''; ?>>
                            <?php echo $curr['name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="converter-swap">
                    <button class="swap-btn" id="swapCurrencies">
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                </div>

                <div class="converter-box">
                    <input type="number" id="convertedAmount" value="130000" readonly disabled>
                    <select id="convertTo">
                        <?php foreach($currencies as $code => $curr): ?>
                        <option value="<?php echo $code; ?>" <?php echo $code == 'KES' ? 'selected' : ''; ?>>
                            <?php echo $curr['name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="converter-result">
                <span id="convertResultText">1 USD = 130.00 KES</span>
                <div class="result-amount" id="convertResult">130,000.00</div>
            </div>
        </div>

        <!-- Live Preview -->
        <div class="preview-section">
            <div class="preview-title">
                <i class="fas fa-eye"></i>
                <h3>Live Preview</h3>
            </div>
            <div class="preview-box">
                <div class="preview-item">
                    <span class="preview-label">Date:</span>
                    <span class="preview-value" id="previewDate"><?php echo date($current_date_format); ?></span>
                </div>
                <div class="preview-item">
                    <span class="preview-label">Time:</span>
                    <span class="preview-value" id="previewTime"><?php echo date('h:i A'); ?></span>
                </div>
                <div class="preview-item">
                    <span class="preview-label">Sample amount:</span>
                    <span class="preview-value" id="previewAmount">
                        <?php 
                        $symbol = $currencies[$current_currency]['symbol'] ?? '$';
                        echo $symbol . '1,000.00';
                        ?>
                    </span>
                </div>
                <div class="preview-item">
                    <span class="preview-label">Language:</span>
                    <span class="preview-value" id="previewLang"><?php echo $languages[$current_lang]['name']; ?></span>
                </div>
            </div>
        </div>

        <!-- Activity Feed -->
        <div class="activity-section">
            <div class="activity-header">
                <i class="fas fa-bell"></i>
                <h2>Live Activity</h2>
            </div>
            <div class="activity-feed" id="activityFeed"></div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <!-- Brand -->
            <div class="footer-brand">
                <h2>ExpenseTracker</h2>
                <p>Smart expense management for individuals and SMEs. Secure, reliable, and built for growth.</p>
            </div>

            <!-- Quick Links -->
            <div class="footer-links">
                <h4>Quick Links</h4>
                <a href="dashboard.php">Dashboard</a>
                <a href="reports.php">Reports</a>
                <a href="categories.php">Categories</a>
                <a href="support.php">Support</a>
            </div>

            <!-- Resources -->
            <div class="footer-links">
                <h4>Resources</h4>
                <div class="links">
                    <a href="security_trust.php">Security & Trust</a>
                    <a href="privacy_policy.php">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                </div>
            </div>

            <!-- Contact -->
            <div class="footer-contact">
                <h4>Contact</h4>
                <p><i class="fa-regular fa-envelope"></i> support@expensetracker.com</p>
                <p><i class="fa-regular fa-phone"></i> +254 700 000 000</p>
                <p><i class="fa-regular fa-location-dot"></i> Nairobi, Kenya</p>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo $current_year; ?> ExpenseTracker. All Rights Reserved. | 
                <a href="privacy_policy.php">Privacy</a> | 
                <a href="terms.php">Terms</a>
            </p>
        </div>
    </footer>

    <script>
        // Currency conversion rates
        const exchangeRates = {
            'USD': 1.00, 'KES': 130.00, 'EUR': 0.92, 'GBP': 0.79, 'JPY': 150.00,
            'CNY': 7.20, 'INR': 83.00, 'AED': 3.67, 'UGX': 3700.00, 'TZS': 2500.00
        };

        const currencySymbols = {
            'USD': '$', 'KES': 'KSh ', 'EUR': '€', 'GBP': '£', 'JPY': '¥',
            'CNY': '¥', 'INR': '₹', 'AED': 'د.إ', 'UGX': 'USh ', 'TZS': 'TSh '
        };

        const languageNames = <?php echo json_encode($languages); ?>;

        // DOM Elements
        const languageSelect = document.getElementById('language');
        const currencySelect = document.getElementById('currency');
        const dateFormatSelect = document.getElementById('date_format');
        const timezoneSelect = document.getElementById('timezone');
        const timeFormatSelect = document.getElementById('time_format');
        const convertAmount = document.getElementById('convertAmount');
        const convertFrom = document.getElementById('convertFrom');
        const convertTo = document.getElementById('convertTo');
        const convertResult = document.getElementById('convertResult');
        const convertResultText = document.getElementById('convertResultText');
        const swapBtn = document.getElementById('swapCurrencies');
        const previewDate = document.getElementById('previewDate');
        const previewTime = document.getElementById('previewTime');
        const previewAmount = document.getElementById('previewAmount');
        const previewLang = document.getElementById('previewLang');
        const activityFeed = document.getElementById('activityFeed');

        // =========================
        // Live Preview Updates
        // =========================
        function updatePreview() {
            // Update date
            let date = new Date();
            let format = dateFormatSelect.value;
            let formattedDate = formatDate(date, format);
            previewDate.textContent = formattedDate;

            // Update time
            let timeFormat = timeFormatSelect.value;
            let formattedTime = formatTime(date, timeFormat);
            previewTime.textContent = formattedTime;

            // Update amount
            let currency = currencySelect.value;
            let symbol = currencySymbols[currency] || '$';
            previewAmount.textContent = symbol + '1,000.00';

            // Update language
            let langCode = languageSelect.value;
            previewLang.textContent = languageNames[langCode]?.name || 'English';
        }

        function formatDate(date, format) {
            let day = date.getDate().toString().padStart(2, '0');
            let month = (date.getMonth() + 1).toString().padStart(2, '0');
            let year = date.getFullYear();
            let shortYear = year.toString().slice(-2);
            let monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            let monthName = monthNames[date.getMonth()];

            switch(format) {
                case 'Y-m-d': return `${year}-${month}-${day}`;
                case 'd/m/Y': return `${day}/${month}/${year}`;
                case 'm/d/Y': return `${month}/${day}/${year}`;
                case 'd M Y': return `${day} ${monthName} ${year}`;
                case 'M d, Y': return `${monthName} ${day}, ${year}`;
                default: return `${year}-${month}-${day}`;
            }
        }

        function formatTime(date, format) {
            let hours = date.getHours();
            let minutes = date.getMinutes().toString().padStart(2, '0');
            
            if(format === '12') {
                let ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12 || 12;
                return `${hours}:${minutes} ${ampm}`;
            } else {
                return `${hours.toString().padStart(2, '0')}:${minutes}`;
            }
        }

        // =========================
        // Currency Converter
        // =========================
        function updateConverter() {
            let amount = parseFloat(convertAmount.value) || 0;
            let from = convertFrom.value;
            let to = convertTo.value;
            
            if(amount <= 0) return;
            
            let usdValue = amount / exchangeRates[from];
            let converted = usdValue * exchangeRates[to];
            
            convertResult.textContent = converted.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            convertResultText.textContent = `1 ${from} = ${exchangeRates[to].toFixed(2)} ${to}`;
        }

        convertAmount.addEventListener('input', updateConverter);
        convertFrom.addEventListener('change', updateConverter);
        convertTo.addEventListener('change', updateConverter);

        swapBtn.addEventListener('click', function() {
            let temp = convertFrom.value;
            convertFrom.value = convertTo.value;
            convertTo.value = temp;
            updateConverter();
            addActivity('Swapped currencies');
        });

        // Initial converter update
        updateConverter();

        // =========================
        // Save Settings
        // =========================
        document.getElementById('saveAllSettings').addEventListener('click', function() {
            let btn = this;
            let messageDiv = document.getElementById('saveMessage');
            
            btn.innerHTML = '<span class="spinner"></span> Saving...';
            btn.disabled = true;
            messageDiv.style.display = 'none';

            let formData = new FormData();
            formData.append('action', 'save_settings');
            formData.append('language', languageSelect.value);
            formData.append('currency', currencySelect.value);
            formData.append('date_format', dateFormatSelect.value);
            formData.append('timezone', timezoneSelect.value);

            fetch('language_currency.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    messageDiv.className = 'message success';
                    messageDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                    messageDiv.style.display = 'flex';
                    addActivity('Settings saved successfully');
                    
                    // Update preview
                    updatePreview();
                    
                    setTimeout(() => {
                        messageDiv.style.display = 'none';
                    }, 5000);
                } else {
                    messageDiv.className = 'message error';
                    messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
                    messageDiv.style.display = 'flex';
                }
            })
            .catch(error => {
                messageDiv.className = 'message error';
                messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error saving settings';
                messageDiv.style.display = 'flex';
            })
            .finally(() => {
                btn.innerHTML = '<i class="fas fa-save"></i> Save All Settings';
                btn.disabled = false;
            });
        });

        // =========================
        // Activity Feed
        // =========================
        const activities = [
            "Language preference updated",
            "Currency setting changed",
            "Date format adjusted",
            "Timezone modified",
            "Settings synced across dashboard",
            "New region detected",
            "User preferences loaded",
            "Currency converter used",
            "Preview updated",
            "Settings saved successfully"
        ];

        function addActivity(message = null) {
            let feed = activityFeed;
            let item = document.createElement('div');
            item.className = 'activity-item';
            
            let time = new Date().toLocaleTimeString();
            let activityText = message || activities[Math.floor(Math.random() * activities.length)];
            
            item.innerHTML = `
                <div class="activity-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="activity-content">
                    <div>${activityText}</div>
                    <div class="activity-time">${time}</div>
                </div>
            `;
            
            feed.prepend(item);
            if(feed.children.length > 5) feed.removeChild(feed.lastChild);
        }

        // Generate initial activity
        addActivity('Welcome to Language & Currency settings');
        addActivity('Current settings loaded');

        // Generate periodic activity
        setInterval(() => addActivity(), 10000);

        // =========================
        // Search Bar
        // =========================
        const searchInput = document.getElementById("searchInput");
        const searchDropdown = document.getElementById("searchDropdown");
        const suggestions = {
            "Dashboard": "dashboard.php",
            "Reports": "reports.php",
            "Expenses": "expenses.php",
            "Features": "features.php",
            "Pricing": "pricing.php",
            "About": "about.php",
            "Help Center": "help.php",
            "Language & Currency": "language_currency.php",
            "Privacy Policy": "privacy_policy.php",
            "Security & Trust": "security_trust.php",
            "Terms of Service": "terms.php"
        };

        searchInput.addEventListener("input", () => {
            const query = searchInput.value.toLowerCase();
            searchDropdown.innerHTML = "";
            if (query) {
                const filtered = Object.keys(suggestions).filter(item => item.toLowerCase().includes(query));
                filtered.forEach(item => {
                    const p = document.createElement("p");
                    p.textContent = item;
                    p.onclick = () => {
                        window.location.href = suggestions[item];
                        searchDropdown.style.display = "none";
                    };
                    searchDropdown.appendChild(p);
                });
                searchDropdown.style.display = filtered.length ? "block" : "none";
            } else {
                searchDropdown.style.display = "none";
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                searchDropdown.style.display = 'none';
            }
        });

        // =========================
        // Header Scroll Animation
        // =========================
        let lastScroll = 0;
        window.addEventListener("scroll", () => {
            const currentScroll = window.pageYOffset;
            const header = document.querySelector("header");
            if (currentScroll > lastScroll && currentScroll > 100) {
                header.classList.remove("scrolled-up");
                header.classList.add("scrolled-down");
            } else if (currentScroll < lastScroll) {
                header.classList.remove("scrolled-down");
                header.classList.add("scrolled-up");
            }
            if (currentScroll < 100) {
                header.classList.remove("scrolled-down", "scrolled-up");
            }
            lastScroll = currentScroll;
        });

        // Event listeners for preview updates
        languageSelect.addEventListener('change', function() {
            updatePreview();
            addActivity('Language changed to ' + languageSelect.options[languageSelect.selectedIndex].text);
        });
        
        currencySelect.addEventListener('change', function() {
            updatePreview();
            addActivity('Currency changed to ' + currencySelect.options[currencySelect.selectedIndex].text);
        });
        
        dateFormatSelect.addEventListener('change', updatePreview);
        timezoneSelect.addEventListener('change', updatePreview);
        timeFormatSelect.addEventListener('change', updatePreview);

        // Initial preview update
        updatePreview();
    </script>

</body>

</html>