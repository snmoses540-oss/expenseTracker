<?php
session_start();
include("dbconnect.php");

// Language handling - reuse from your main system
$available_languages = [
    'en' => ['name' => 'English', 'flag' => '🇬🇧', 'native' => 'English', 'code' => 'en'],
    'sw' => ['name' => 'Kiswahili', 'flag' => '🇰🇪', 'native' => 'Kiswahili', 'code' => 'sw'],
    'kik' => ['name' => 'Gikuyu', 'flag' => '🇰🇪', 'native' => 'Gĩkũyũ', 'code' => 'kik'],
    'luo' => ['name' => 'Luo', 'flag' => '🇰🇪', 'native' => 'Dholuo', 'code' => 'luo'],
    // Add other languages as needed
];

// Set current language
if (isset($_POST['set_language']) && isset($available_languages[$_POST['language_code']])) {
    $_SESSION['user_language'] = $_POST['language_code'];
    setcookie('user_language', $_POST['language_code'], time() + (86400 * 30), "/");
    $current_lang = $_POST['language_code'];
} elseif (isset($_SESSION['user_language']) && isset($available_languages[$_SESSION['user_language']])) {
    $current_lang = $_SESSION['user_language'];
} elseif (isset($_COOKIE['user_language']) && isset($available_languages[$_COOKIE['user_language']])) {
    $current_lang = $_COOKIE['user_language'];
} else {
    $current_lang = 'en';
}

// Translations for security page
$translations = [
    'en' => [
        'security_title' => 'Security & Trust',
        'security_subtitle' => 'Your data security is our top priority',
        'commitment_title' => 'Our Commitment',
        'commitment_desc' => 'We prioritize your safety by using industry‑standard encryption, secure authentication, and role‑based access control. Admins have oversight, while normal users are shielded from sensitive tools.',
        'transparency_title' => 'Transparency',
        'transparency_desc' => 'Every admin action is logged in our audit system for accountability. This ensures that all operations are traceable and trustworthy.',
        'data_protection_title' => 'Data Protection',
        'data_protection_desc' => 'Your personal and financial data is stored securely, with strict access policies and continuous monitoring to prevent unauthorized use.',
        'compliance_title' => 'Compliance',
        'compliance_desc' => 'We adhere to global data protection standards (GDPR, CCPA) and follow best practices for secure system design. Your rights to privacy and transparency are respected.',
        'user_rights_title' => 'User Rights',
        'user_rights_desc' => 'You have full control over your account, including the ability to update or delete your information. We believe trust comes from empowering users.',
        'support_title' => 'Support',
        'support_desc' => 'Our team is available to address any concerns. If you notice unusual activity, you can raise a complaint and it will be handled promptly with full audit tracking.',
        'back_home' => 'Back to Home',
        'encryption_badge' => '256-bit Encryption',
        'audit_badge' => 'Full Audit Trail',
        'gdpr_badge' => 'GDPR Compliant',
        'app_name' => 'ExpenseTracker',
        'quick_links' => 'Quick Links',
        'resources' => 'Resources',
        'contact' => 'Contact',
        'dashboard' => 'Dashboard',
        'reports' => 'Reports',
        'categories' => 'Categories',
        'support' => 'Support',
        'security_trust' => 'Security & Trust',
        'privacy_policy' => 'Privacy Policy',
        'terms_service' => 'Terms of Service',
        'rights_reserved' => 'All Rights Reserved',
        'email' => 'support@expensetracker.com',
        'phone' => '+254 700 000 000',
        'location' => 'Nairobi, Kenya'
    ],
    'sw' => [
        'security_title' => 'Usalama na Uaminifu',
        'security_subtitle' => 'Usalama wa data yako ni kipaumbele chetu',
        'commitment_title' => 'Ahadi Yetu',
        'commitment_desc' => 'Tunaweka usalama wako kwanza kwa kutumia usimbaji fiche wa kiwango cha tasnia, uthibitishaji salama, na udhibiti wa ufikiaji kulingana na majukumu. Wasimamizi wana usimamizi, wakati watumiaji wa kawaida wanalindwa dhidi ya zana nyeti.',
        'transparency_title' => 'Uwazi',
        'transparency_desc' => 'Kila kitendo cha msimamizi kinarekodiwa katika mfumo wetu wa ukaguzi kwa uwajibikaji. Hii inahakikisha shughuli zote zinafuatiliwa na kuaminika.',
        'data_protection_title' => 'Ulinzi wa Data',
        'data_protection_desc' => 'Data yako ya kibinafsi na kifedha imehifadhiwa kwa usalama, kwa sera kali za ufikiaji na ufuatiliaji endelevu ili kuzuia matumizi yasiyoidhinishwa.',
        'compliance_title' => 'Ufuasi',
        'compliance_desc' => 'Tunafuata viwango vya kimataifa vya ulinzi wa data (GDPR, CCPA) na kufuata mbinu bora za muundo salama wa mfumo. Haki zako za faragha na uwazi zinaheshimiwa.',
        'user_rights_title' => 'Haki za Mtumiaji',
        'user_rights_desc' => 'Una udhibiti kamili wa akaunti yako, ikiwa ni pamoja na uwezo wa kusasisha au kufuta taarifa zako. Tunaamini uaminifu unatokana na kuwawezesha watumiaji.',
        'support_title' => 'Msaada',
        'support_desc' => 'Timu yetu inapatikana kushughulikia wasiwasi wowote. Ukiona shughuli isiyo ya kawaida, unaweza kuwasilisha malalamiko na itashughulikiwa haraka na ufuatiliaji kamili wa ukaguzi.',
        'back_home' => 'Rudi Nyumbani',
        'encryption_badge' => 'Usimbaji 256-bit',
        'audit_badge' => 'Ufuatiliaji Kamili',
        'gdpr_badge' => 'Inazingatia GDPR',
        'app_name' => 'ExpenseTracker',
        'quick_links' => 'Viungo vya Haraka',
        'resources' => 'Nyenzo',
        'contact' => 'Wasiliana',
        'dashboard' => 'Dashibodi',
        'reports' => 'Ripoti',
        'categories' => 'Kategoria',
        'support' => 'Msaada',
        'security_trust' => 'Usalama na Uaminifu',
        'privacy_policy' => 'Sera ya Faragha',
        'terms_service' => 'Masharti ya Huduma',
        'rights_reserved' => 'Haki Zote Zimehifadhiwa',
        'email' => 'support@expensetracker.com',
        'phone' => '+254 700 000 000',
        'location' => 'Nairobi, Kenya'
    ]
];

// Get translation function
function t($key, $lang = null) {
    global $translations, $current_lang;
    $lang = $lang ?? $current_lang;
    
    if (isset($translations[$lang][$key])) {
        return $translations[$lang][$key];
    } elseif (isset($translations['en'][$key])) {
        return $translations['en'][$key];
    }
    return $key;
}

// Get user info if logged in
$user_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['username'] ?? '';
$user_email = $_SESSION['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('security_title'); ?> - <?php echo t('app_name'); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    <link rel="apple-touch-icon" sizes="180x180" href="images/favicon/favicon.avif">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon/favicon.avif">
    <link rel="icon" type="image/png" sizes="16x16" href="images/favicon/favicon.avif">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Toastr for notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
            color: #1e293b;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header */
        .page-header {
            background: linear-gradient(135deg, #004aad 0%, #0078d7 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
            pointer-events: none;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: slideDown 0.6s ease;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            animation: slideUp 0.6s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Language Selector */
        .language-bar {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 10;
        }

        .language-btn {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .language-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        .language-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: none;
            min-width: 200px;
            z-index: 1000;
            overflow: hidden;
        }

        .language-dropdown.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .language-item {
            padding: 10px 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .language-item:hover {
            background: #f1f5f9;
        }

        .language-item.active {
            background: #e8f0fe;
            color: #004aad;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Trust Badges */
        .trust-badges {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
            padding: 2rem;
            background: white;
            border-bottom: 1px solid #e2e8f0;
        }

        .badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #f8fafc;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #004aad;
        }

        .badge i {
            font-size: 1.2rem;
        }

        /* Container */
        .trust-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            padding: 3rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Cards */
        .trust-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .trust-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #004aad, #0078d7);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .trust-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .trust-card:hover::before {
            transform: scaleX(1);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(0,74,173,0.1), rgba(0,120,215,0.1));
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .card-icon i {
            font-size: 2rem;
            color: #004aad;
        }

        .trust-card h2 {
            color: #004aad;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .trust-card p {
            line-height: 1.6;
            color: #475569;
        }

        /* Statistics Section */
        .stats-section {
            background: linear-gradient(135deg, #004aad 0%, #0078d7 100%);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* Back Button */
        .back-button {
            text-align: center;
            margin: 2rem 0;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #004aad, #0078d7);
            color: white;
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,74,173,0.3);
        }

        .back-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,74,173,0.4);
        }

        /* Footer */
        .footer {
            background: #0f172a;
            color: #e2e8f0;
            padding: 4rem 2rem 1.5rem;
            margin-top: 4rem;
        }

        .footer-container {
            max-width: 1200px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer-brand h2 {
            color: white;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .footer-brand p {
            font-size: 0.9rem;
            line-height: 1.6;
            color: #94a3b8;
        }

        .footer-links h4,
        .footer-contact h4 {
            margin-bottom: 1rem;
            color: white;
            font-size: 1.1rem;
        }

        .footer-links a {
            display: block;
            color: #94a3b8;
            text-decoration: none;
            margin-bottom: 0.6rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            color: #00c6ff;
            transform: translateX(4px);
        }

        .footer-contact p {
            font-size: 0.9rem;
            line-height: 1.6;
            color: #94a3b8;
            margin-bottom: 0.5rem;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 2.5rem;
            padding-top: 1.2rem;
            text-align: center;
            font-size: 0.85rem;
            color: #64748b;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .trust-container {
                padding: 1.5rem;
                gap: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .trust-badges {
                gap: 1rem;
            }
            
            .badge {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .page-header {
                padding: 40px 20px;
            }
            
            .page-header h1 {
                font-size: 1.5rem;
            }
            
            .trust-card {
                padding: 1.5rem;
            }
            
            .card-icon {
                width: 50px;
                height: 50px;
            }
            
            .card-icon i {
                font-size: 1.5rem;
            }
        }

        /* Animation for cards */
        .trust-card {
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
        }

        .trust-card:nth-child(1) { animation-delay: 0.1s; }
        .trust-card:nth-child(2) { animation-delay: 0.2s; }
        .trust-card:nth-child(3) { animation-delay: 0.3s; }
        .trust-card:nth-child(4) { animation-delay: 0.4s; }
        .trust-card:nth-child(5) { animation-delay: 0.5s; }
        .trust-card:nth-child(6) { animation-delay: 0.6s; }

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
    </style>
</head>
<body>
    <!-- Language Selector -->
    <div class="language-bar">
        <button class="language-btn" onclick="toggleLanguageDropdown()">
            <span class="language-flag"><?php echo $available_languages[$current_lang]['flag']; ?></span>
            <span><?php echo $available_languages[$current_lang]['name']; ?></span>
            <i class="fas fa-chevron-down"></i>
        </button>
        <div class="language-dropdown" id="languageDropdown">
            <?php foreach($available_languages as $code => $lang): ?>
            <div class="language-item <?php echo $current_lang == $code ? 'active' : ''; ?>" 
                 onclick="setLanguage('<?php echo $code; ?>')">
                <span class="language-flag"><?php echo $lang['flag']; ?></span>
                <span><?php echo $lang['name']; ?></span>
                <span class="language-native">(<?php echo $lang['native']; ?>)</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Header -->
    <header class="page-header">
        <h1><i class="fas fa-shield-alt"></i> <?php echo t('security_title'); ?></h1>
        <p><?php echo t('security_subtitle'); ?></p>
    </header>

    <!-- Trust Badges -->
    <div class="trust-badges">
        <div class="badge"><i class="fas fa-lock"></i> <?php echo t('encryption_badge'); ?></div>
        <div class="badge"><i class="fas fa-clipboard-list"></i> <?php echo t('audit_badge'); ?></div>
        <div class="badge"><i class="fas fa-check-circle"></i> <?php echo t('gdpr_badge'); ?></div>
    </div>

    <!-- Main Content -->
    <main class="trust-container">
        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-handshake"></i></div>
            <h2><?php echo t('commitment_title'); ?></h2>
            <p><?php echo t('commitment_desc'); ?></p>
        </section>

        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-eye"></i></div>
            <h2><?php echo t('transparency_title'); ?></h2>
            <p><?php echo t('transparency_desc'); ?></p>
        </section>

        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-database"></i></div>
            <h2><?php echo t('data_protection_title'); ?></h2>
            <p><?php echo t('data_protection_desc'); ?></p>
        </section>

        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-gavel"></i></div>
            <h2><?php echo t('compliance_title'); ?></h2>
            <p><?php echo t('compliance_desc'); ?></p>
        </section>

        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-user-check"></i></div>
            <h2><?php echo t('user_rights_title'); ?></h2>
            <p><?php echo t('user_rights_desc'); ?></p>
        </section>

        <section class="trust-card">
            <div class="card-icon"><i class="fas fa-headset"></i></div>
            <h2><?php echo t('support_title'); ?></h2>
            <p><?php echo t('support_desc'); ?></p>
        </section>
    </main>

    <!-- Statistics Section -->
    <div class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number">256-bit</div>
                <div class="stat-label">Encryption Standard</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">100%</div>
                <div class="stat-label">Audit Coverage</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Security Monitoring</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">GDPR</div>
                <div class="stat-label">Compliant</div>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <div class="back-button">
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> <?php echo t('back_home'); ?>
        </a>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">
                <h2><?php echo t('app_name'); ?></h2>
                <p>Smart expense management for individuals and SMEs. Secure, reliable, and built for growth.</p>
            </div>
            <div class="footer-links">
                <h4><?php echo t('quick_links'); ?></h4>
                <a href="dashboard.php"><i class="fas fa-chart-line"></i> <?php echo t('dashboard'); ?></a>
                <a href="reports.php"><i class="fas fa-file-alt"></i> <?php echo t('reports'); ?></a>
                <a href="categories.php"><i class="fas fa-tags"></i> <?php echo t('categories'); ?></a>
                <a href="support.php"><i class="fas fa-headset"></i> <?php echo t('support'); ?></a>
            </div>
            <div class="footer-links">
                <h4><?php echo t('resources'); ?></h4>
                <a href="security_trust.php"><i class="fas fa-shield-alt"></i> <?php echo t('security_trust'); ?></a>
                <a href="privacy_policy.php"><i class="fas fa-lock"></i> <?php echo t('privacy_policy'); ?></a>
                <a href="terms.php"><i class="fas fa-file-contract"></i> <?php echo t('terms_service'); ?></a>
            </div>
            <div class="footer-contact">
                <h4><?php echo t('contact'); ?></h4>
                <p><i class="fas fa-envelope"></i> <?php echo t('email'); ?></p>
                <p><i class="fas fa-phone"></i> <?php echo t('phone'); ?></p>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo t('location'); ?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> <?php echo t('app_name'); ?>. <?php echo t('rights_reserved'); ?></p>
        </div>
    </footer>

    <script>
        // Language functions
        function setLanguage(langCode) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.pathname;
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'set_language';
            input.value = '1';
            form.appendChild(input);
            
            const input2 = document.createElement('input');
            input2.type = 'hidden';
            input2.name = 'language_code';
            input2.value = langCode;
            form.appendChild(input2);
            
            document.body.appendChild(form);
            form.submit();
        }

        function toggleLanguageDropdown() {
            const dropdown = document.getElementById('languageDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('languageDropdown');
            const btn = document.querySelector('.language-btn');
            if (dropdown && btn && !btn.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.trust-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>
