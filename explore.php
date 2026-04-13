<?php
session_start();
include("dbconnect.php");

$site_name = "ExpenseTrack";
$current_year = date("Y");

// Get user data if logged in
$user_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo $site_name; ?> - Explore</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===================== */
        /* ENHANCED BLUE & WHITE THEME */
        /* ===================== */
        :root {
            --primary: #004aad;
            --primary-dark: #003a8a;
            --primary-light: #0078d7;
            --accent: #00c6ff;
            --dark: #0f172a;
            --light: #f9fbff;
            --glass: rgba(255, 255, 255, 0.6);
            --gradient: linear-gradient(135deg, #004aad, #00c6ff);
            --shadow: 0 10px 30px rgba(0, 74, 173, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            margin: 0;
            background: var(--light);
            overflow-x: hidden;
            position: relative;
            color: #333;
            animation: pageFade 0.6s ease forwards;
        }

        @keyframes pageFade {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        body.dark {
            background: var(--dark);
            color: #e2e8f0;
        }

        /* FLOATING BLOBS */
        .blob {
            position: fixed;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.4;
            z-index: -1;
            animation: float 18s infinite ease-in-out alternate;
        }

        .blob1 {
            width: 400px;
            height: 400px;
            background: var(--primary);
            top: -100px;
            left: -100px;
        }

        .blob2 {
            width: 500px;
            height: 500px;
            background: var(--accent);
            bottom: -150px;
            right: -150px;
            animation-duration: 22s;
        }

        .blob3 {
            width: 300px;
            height: 300px;
            background: #2d6a4f;
            top: 50%;
            left: 30%;
            opacity: 0.3;
            animation-duration: 20s;
        }

        @keyframes float {
            0% { transform: translate(0); }
            100% { transform: translate(80px, 60px); }
        }

        /* HEADER */
        header {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(18px);
            padding: 0.8rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.35s ease;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }

        header.scrolled {
            box-shadow: 0 6px 25px rgba(0, 74, 173, 0.1);
        }

        .logo img {
            height: 50px;
            width: auto;
            transition: transform 0.3s;
        }

        .logo img:hover {
            transform: scale(1.05);
        }

        nav {
            display: flex;
            gap: 1.8rem;
            align-items: center;
        }

        nav a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            position: relative;
            padding: 0.3rem 0;
        }

        nav a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient);
            transition: width 0.3s ease;
        }

        nav a:hover {
            color: var(--primary);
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

        .search-trigger {
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(0, 74, 173, 0.05);
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            transition: all 0.3s;
            color: var(--primary);
        }

        .search-trigger:hover {
            background: rgba(0, 74, 173, 0.1);
            transform: translateY(-2px);
        }

        .cta button {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.6rem 1.8rem;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 74, 173, 0.3);
        }

        .cta button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 74, 173, 0.4);
        }

        .theme-toggle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e7ff;
            cursor: pointer;
            position: relative;
            transition: all 0.3s;
        }

        .theme-toggle::before {
            content: '🌙';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        body.dark .theme-toggle::before {
            content: '☀️';
        }

        .spacer {
            height: 90px;
        }

        /* HERO */
        .hero {
            text-align: center;
            padding: 4rem 2rem;
            position: relative;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: fadeInUp 0.8s ease;
        }

        .hero p {
            max-width: 750px;
            margin: auto;
            font-size: 1.2rem;
            color: #555;
            animation: fadeInUp 1s ease;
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

        /* SECTION ANIMATION */
        .section {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .section.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* PRICING SECTION - ENHANCED */
        .pricing-section {
            padding: 4rem 2rem;
            text-align: center;
            max-width: 1300px;
            margin: 0 auto;
        }

        .pricing-section h2 {
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: var(--primary);
            position: relative;
            display: inline-block;
        }

        .pricing-section h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .plans {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 2rem;
        }

        .plan {
            background: white;
            border-radius: 24px;
            padding: 2.5rem 2rem;
            flex: 1 1 280px;
            max-width: 320px;
            box-shadow: var(--shadow);
            position: relative;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(0, 74, 173, 0.1);
            display: flex;
            flex-direction: column;
        }

        .plan:hover {
            transform: translateY(-15px);
            box-shadow: 0 20px 40px rgba(0, 74, 173, 0.2);
        }

        .plan.free:hover {
            box-shadow: 0 20px 40px rgba(45, 106, 79, 0.2);
        }

        .plan.basic:hover {
            box-shadow: 0 20px 40px rgba(0, 74, 173, 0.2);
        }

        .plan.pro {
            background: linear-gradient(135deg, #ffffff, #f0f7ff);
            border: 2px solid var(--primary-light);
            transform: scale(1.02);
        }

        .plan.pro:hover {
            transform: scale(1.02) translateY(-15px);
        }

        .plan.enterprise:hover {
            box-shadow: 0 20px 40px rgba(108, 117, 125, 0.2);
        }

        .plan .highlight {
            position: absolute;
            top: -12px;
            right: 20px;
            background: linear-gradient(135deg, #ffaa00, #ffc107);
            color: #333;
            padding: 0.4rem 1.2rem;
            border-radius: 30px;
            font-weight: bold;
            font-size: 0.85rem;
            box-shadow: 0 4px 15px rgba(255, 170, 0, 0.3);
            letter-spacing: 0.5px;
        }

        .plan h3 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .plan.free h3 {
            color: #2d6a4f;
        }

        .plan.pro h3 {
            color: var(--primary-light);
        }

        .plan .price {
            font-size: 2.2rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: #333;
        }

        .plan .price span {
            font-size: 1rem;
            font-weight: normal;
            color: #666;
        }

        .plan .description {
            color: #555;
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }

        .plan ul {
            list-style: none;
            padding: 0;
            margin-bottom: 2rem;
            text-align: left;
            flex-grow: 1;
        }

        .plan ul li {
            margin: 0.8rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #444;
        }

        .plan ul li i {
            color: #28a745;
            font-size: 1.1rem;
            min-width: 20px;
        }

        .plan .btn, .plan .get-started-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .plan .btn::before, .plan .get-started-btn::before {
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

        .plan .btn:hover::before, .plan .get-started-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .plan .btn {
            background: var(--gradient);
            color: white;
            box-shadow: 0 5px 15px rgba(0, 74, 173, 0.3);
        }

        .plan .btn:hover {
            background: linear-gradient(135deg, #003a8a, #0066b8);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 74, 173, 0.4);
        }

        .plan .get-started-btn {
            background: linear-gradient(135deg, #2d6a4f, #40916c);
            color: white;
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
        }

        .plan .get-started-btn:hover {
            background: linear-gradient(135deg, #1e4f3a, #2d6a4f);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(45, 106, 79, 0.4);
        }

        /* KPI SECTION */
        .kpi-section {
            padding: 4rem 2rem;
            text-align: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .kpi-section h2 {
            font-size: 2rem;
            margin-bottom: 3rem;
            color: var(--primary);
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
        }

        .kpi {
            background: white;
            backdrop-filter: blur(15px);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            border: 1px solid rgba(0, 74, 173, 0.1);
        }

        .kpi:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 74, 173, 0.15);
        }

        .kpi h2 {
            font-size: 2.8rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .kpi p {
            color: #666;
            font-size: 1.1rem;
        }

        #live-revenue {
            transition: transform 0.2s;
        }

        /* INFO GRID */
        .info-section {
            max-width: 1200px;
            margin: 0 auto;
            padding: 4rem 2rem;
        }

        .info-section h2 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 3rem;
            text-align: center;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .info-card {
            background: white;
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            border: 1px solid rgba(0, 74, 173, 0.1);
        }

        .info-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 74, 173, 0.15);
        }

        .info-card h3 {
            color: var(--primary);
            margin-bottom: 1rem;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-card h3 i {
            color: var(--accent);
        }

        .info-card p {
            color: #555;
            line-height: 1.6;
        }

        /* BAR CHART SECTION */
        .chart-section {
            max-width: 800px;
            margin: 0 auto;
            padding: 4rem 2rem;
            text-align: center;
        }

        .chart-section h2 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 3rem;
        }

        .chart-container {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 1.5rem;
            height: 300px;
            margin-bottom: 2rem;
        }

        .bar {
            width: 60px;
            background: linear-gradient(180deg, var(--primary), var(--accent));
            border-radius: 10px 10px 0 0;
            height: 0;
            transition: height 1.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            box-shadow: 0 4px 10px rgba(0, 74, 173, 0.2);
        }

        .bar-label {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.9rem;
            color: #666;
            white-space: nowrap;
        }

        .bar-value {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.9rem;
            font-weight: bold;
            color: var(--primary);
        }

        /* LINE CHART */
        .line-chart {
            max-width: 800px;
            margin: 4rem auto;
            padding: 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .line-chart svg {
            width: 100%;
            height: auto;
        }

        .path {
            fill: none;
            stroke: var(--primary);
            stroke-width: 3;
            stroke-dasharray: 1000;
            stroke-dashoffset: 1000;
            transition: stroke-dashoffset 2s ease;
        }

        /* VIDEO SECTION */
        .video-section {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, rgba(0, 74, 173, 0.05), rgba(0, 198, 255, 0.05));
        }

        .video-section h2 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 2rem;
        }

        .video-wrapper {
            max-width: 900px;
            margin: 0 auto;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .video-wrapper video {
            width: 100%;
            height: auto;
            display: block;
        }

        /* MOCKUP SECTION */
        .mockup-section {
            text-align: center;
            padding: 5rem 2rem;
        }

        .mockup-section h2 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 3rem;
        }

        .phone {
            width: 280px;
            height: 560px;
            margin: 0 auto;
            border-radius: 40px;
            background: #1a1a1a;
            padding: 10px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            animation: floatPhone 6s ease-in-out infinite;
        }

        .phone iframe {
            width: 100%;
            height: 100%;
            border-radius: 30px;
            border: none;
        }

        @keyframes floatPhone {
            50% {
                transform: translateY(-20px);
            }
        }

        /* COMPARE SECTION */
        .compare-section {
            text-align: center;
            padding: 5rem 2rem;
            background: linear-gradient(135deg, rgba(0, 74, 173, 0.02), rgba(0, 198, 255, 0.02));
        }

        .compare-section h2 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 2rem;
        }

        .slider-container {
            max-width: 800px;
            margin: 3rem auto;
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .compare-wrapper {
            position: relative;
            width: 100%;
            height: 400px;
        }

        .compare-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
        }

        .overlay-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 50%;
            height: 100%;
            overflow: hidden;
            border-right: 2px solid white;
        }

        .slider {
            position: absolute;
            top: 0;
            left: 50%;
            width: 4px;
            height: 100%;
            background: white;
            cursor: ew-resize;
            transform: translateX(-50%);
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
        }

        .slider::after {
            content: '↔️';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--primary);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        /* NOTIFICATION */
        #notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--gradient);
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            box-shadow: 0 10px 30px rgba(0, 74, 173, 0.3);
            display: none;
            z-index: 2000;
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* ACTIVITY FEED */
        .activity-section {
            max-width: 800px;
            margin: 4rem auto;
            padding: 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .activity-section h2 {
            color: var(--primary);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        #activity-feed {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .activity-item {
            background: #f8f9ff;
            padding: 1rem;
            border-radius: 12px;
            animation: slideIn 0.3s ease;
            border-left: 4px solid var(--accent);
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

        /* GOAL TRACKER */
        .goal-section {
            max-width: 600px;
            margin: 4rem auto;
            padding: 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .goal-section h3 {
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .goal-bar-container {
            background: #e0e7ff;
            border-radius: 30px;
            height: 30px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        #goal-bar {
            height: 100%;
            background: var(--gradient);
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 10px;
            color: white;
            font-size: 0.9rem;
            font-weight: bold;
        }

        /* TABS */
        .tabs-section {
            max-width: 1000px;
            margin: 4rem auto;
            padding: 2rem;
        }

        .tab-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .tab-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 30px;
            background: #e0e7ff;
            color: #333;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .tab-btn:hover {
            background: #cbd5e1;
        }

        .tab-btn.active {
            background: var(--gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 74, 173, 0.3);
        }

        .tab-content {
            display: none;
            padding: 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.5s ease;
        }

        .tab-content.active {
            display: block;
        }

        /* SEARCH OVERLAY */
        #search-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
        }

        #search-overlay.active {
            display: flex;
        }

        .search-box {
            background: white;
            width: 90%;
            max-width: 600px;
            padding: 2rem;
            border-radius: 30px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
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

        #search-input {
            width: 100%;
            padding: 1.2rem;
            border: 2px solid #e0e7ff;
            border-radius: 50px;
            font-size: 1.1rem;
            transition: all 0.3s;
            margin-bottom: 1.5rem;
        }

        #search-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(0, 74, 173, 0.1);
        }

        #search-results {
            max-height: 300px;
            overflow-y: auto;
        }

        .search-item {
            padding: 1rem;
            cursor: pointer;
            border-radius: 12px;
            transition: 0.2s;
            color: #333;
        }

        .search-item:hover {
            background: #eef2ff;
            transform: translateX(5px);
        }

        /* SCROLL PROGRESS */
        #scroll-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 4px;
            background: var(--gradient);
            width: 0%;
            z-index: 2000;
            transition: width 0.2s ease;
        }

        /* FOOTER */
        .footer {
            background: var(--primary);
            color: #e2e8f0;
            padding: 4rem 2rem 1.5rem;
            margin-top: 4rem;
            text-align: center;
            font-size: 0.9rem;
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
            transition: 0.3s ease;
        }

        .footer a:hover {
            color: var(--accent);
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
            display: inline;
            color: #94a3b8;
            margin: 0 0.5rem;
        }

        .footer-bottom a:hover {
            color: white;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            nav {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }

            .hero h1 {
                font-size: 2.2rem;
            }

            .plans {
                gap: 1.5rem;
            }

            .plan.pro {
                transform: scale(1);
            }

            .plan.pro:hover {
                transform: translateY(-15px);
            }

            .chart-container {
                gap: 1rem;
            }

            .bar {
                width: 40px;
            }

            .footer-container {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 1.8rem;
            }

            .kpi h2 {
                font-size: 2.2rem;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 200px;
            }

            .bar {
                width: 30px;
            }
        }
    </style>
</head>

<body>

    <div id="notification">
        <i class="fas fa-bell"></i> New insight available!
    </div>

    <div id="search-overlay">
        <div class="search-box">
            <input type="text" id="search-input" placeholder="Search trends, insights, categories..." autocomplete="off">
            <div id="search-results"></div>
        </div>
    </div>
    
    <div id="scroll-progress"></div>
    
    <!-- Floating Blobs -->
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>
    <div class="blob blob3"></div>

    <!-- Header -->
    <header id="header">
        <div class="logo">
            <img src="data:image/png;base64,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" alt="<?php echo $site_name; ?> Logo">
        </div>
        <nav>
            <a href="home.php">Home</a>
            <a href="about.php">About</a>
            <a href="features.php">Features</a>
            <a href="pricing.php">Pricing</a>
            <a href="explore.php" class="active">Explore</a>
            <a href="language_currency.php">Language & Currency</a>
            <a href="help.php">Help Center</a>
        </nav>
        <div class="search-trigger" onclick="openSearch()">
            <i class="fas fa-search"></i> Search
        </div>
        <div class="cta">
            <div class="cta">
      <button onclick="window.location.href='login.php'">Login</button>
    </div>
    
    </header>

    <div class="spacer"></div>

    <!-- HERO -->
    <section class="hero section">
        <h1>Explore Your Financial Universe</h1>
        <p>Get actionable insights, discover trends, and optimize your spending intelligently.</p>
    </section>

    <!-- PRICING PLANS SECTION -->
    <section class="pricing-section section">
        <h2>Explore Our Plans</h2>
        <div class="plans">
            
            <!-- Free Plan -->
            <div class="plan free">
                <h3>Free</h3>
                <p class="price">Free</p>
                <p class="description">Perfect for individuals</p>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Basic access to the system</li>
                    <li><i class="fas fa-check-circle"></i> View limited reports</li>
                    <li><i class="fas fa-check-circle"></i> Community support</li>
                </ul>
                <a href="login.php" class="get-started-btn">
                    <i class="fas fa-rocket"></i> Get Started
                </a>
            </div>

            <!-- Basic Plan -->
            <div class="plan basic">
                <h3>Basic</h3>
                <p class="price">$29 <span>/ user / month</span></p>
                <p class="description">Perfect for small businesses</p>
                <ul>
                    <li><i class="fas fa-check-circle"></i> All Free features</li>
                    <li><i class="fas fa-check-circle"></i> Unlimited reports</li>
                    <li><i class="fas fa-check-circle"></i> Email support</li>
                    <li><i class="fas fa-check-circle"></i> Access to basic analytics</li>
                </ul>
                <a href="login.php" class="btn">
                    <i class="fas fa-crown"></i> Get Started
                </a>
            </div>

            <!-- Pro Plan -->
            <div class="plan pro">
                <div class="highlight">Recommended</div>
                <h3>Pro</h3>
                <p class="price">$49 <span>/ user / month</span></p>
                <p class="description">For growing businesses</p>
                <ul>
                    <li><i class="fas fa-check-circle"></i> All Basic features</li>
                    <li><i class="fas fa-check-circle"></i> Advanced analytics</li>
                    <li><i class="fas fa-check-circle"></i> Priority email support</li>
                    <li><i class="fas fa-check-circle"></i> Customizable dashboards</li>
                    <li><i class="fas fa-check-circle"></i> Integrations with third-party apps</li>
                </ul>
                <a href="login.php" class="btn">
                    <i class="fas fa-star"></i> Get Started
                </a>
            </div>

            <!-- Enterprise Plan -->
            <div class="plan enterprise">
                <h3>Enterprise</h3>
                <p class="price">$79 <span>/ user / month</span></p>
                <p class="description">For large organizations</p>
                <ul>
                    <li><i class="fas fa-check-circle"></i> All Pro features</li>
                    <li><i class="fas fa-check-circle"></i> Dedicated account manager</li>
                    <li><i class="fas fa-check-circle"></i> 24/7 premium support</li>
                    <li><i class="fas fa-check-circle"></i> Custom integrations</li>
                    <li><i class="fas fa-check-circle"></i> Advanced security & compliance</li>
                </ul>
                <a href="login.php" class="btn">
                    <i class="fas fa-building"></i> Get Started
                </a>
            </div>
        </div>
    </section>

    <!-- DYNAMIC KPI SECTION -->
    <section class="kpi-section section">
        <h2>Explore Dashboard Highlights</h2>
        <div class="kpi-grid">
            <div class="kpi">
                <h2 class="counter" data-target="4500">0</h2>
                <p>Categories Tracked</p>
            </div>
            <div class="kpi">
                <h2 class="counter" data-target="220">0</h2>
                <p>AI Recommendations</p>
            </div>
            <div class="kpi">
                <h2 class="counter" data-target="180">0</h2>
                <p>Active Budgets</p>
            </div>
            <div class="kpi">
                <h2 id="live-revenue">$0</h2>
                <p>Live Explore Insights</p>
            </div>
        </div>
    </section>

    <!-- INFO GRID WITH UNIQUE CONTENT -->
    <section class="info-section section">
        <h2>Dynamic Insights</h2>
        <div class="info-grid">
            <div class="info-card">
                <h3><i class="fas fa-chart-line"></i> Spending Trends</h3>
                <p>Visualize your weekly and monthly spending patterns across all categories.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-robot"></i> AI Recommendations</h3>
                <p>Get suggestions to optimize your budget and cut unnecessary costs automatically.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-bell"></i> Smart Alerts</h3>
                <p>Receive notifications when spending exceeds preset limits or unusual patterns appear.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-chart-bar"></i> Growth Analysis</h3>
                <p>Track income vs. expenditure trends to make informed financial decisions.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-tags"></i> Category Insights</h3>
                <p>Identify which areas consume most of your budget and opportunities for savings.</p>
            </div>
            <div class="info-card">
                <h3><i class="fas fa-bullseye"></i> Goal Tracking</h3>
                <p>Set personalized financial goals and monitor progress in real time.</p>
            </div>
        </div>
    </section>

    <!-- BAR CHART SECTION -->
    <section class="chart-section section">
        <h2>Monthly Spending Patterns</h2>
        <div class="chart-container">
            <div class="bar" data-height="180px" style="height: 0;">
                <span class="bar-value">$1,800</span>
                <span class="bar-label">Jan</span>
            </div>
            <div class="bar" data-height="220px" style="height: 0;">
                <span class="bar-value">$2,200</span>
                <span class="bar-label">Feb</span>
            </div>
            <div class="bar" data-height="160px" style="height: 0;">
                <span class="bar-value">$1,600</span>
                <span class="bar-label">Mar</span>
            </div>
            <div class="bar" data-height="280px" style="height: 0;">
                <span class="bar-value">$2,800</span>
                <span class="bar-label">Apr</span>
            </div>
            <div class="bar" data-height="210px" style="height: 0;">
                <span class="bar-value">$2,100</span>
                <span class="bar-label">May</span>
            </div>
            <div class="bar" data-height="320px" style="height: 0;">
                <span class="bar-value">$3,200</span>
                <span class="bar-label">Jun</span>
            </div>
        </div>
        <p>Compare your monthly expenses and identify trends</p>
    </section>

    <!-- LINE CHART -->
    <section class="line-chart section">
        <h2 style="text-align:center; color:var(--primary); margin-bottom:2rem;">Revenue Growth</h2>
        <svg viewBox="0 0 600 200">
            <path class="path" d="M0,150 Q50,100 100,120 T200,80 T300,100 T400,60 T500,120 T600,80" />
            <circle cx="100" cy="120" r="4" fill="var(--primary)" />
            <circle cx="200" cy="80" r="4" fill="var(--primary)" />
            <circle cx="300" cy="100" r="4" fill="var(--primary)" />
            <circle cx="400" cy="60" r="4" fill="var(--primary)" />
            <circle cx="500" cy="120" r="4" fill="var(--primary)" />
            <circle cx="600" cy="80" r="4" fill="var(--primary)" />
        </svg>
    </section>

    <!-- VIDEO SECTION -->
    <section class="video-section section">
        <h2>See Explore in Action</h2>
        <div class="video-wrapper">
            <video autoplay muted loop playsinline>
                <source src="https://sample-videos.com/video123/mp4/720/big_buck_bunny_720p_1mb.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
    </section>

    <!-- MOBILE MOCKUP -->
    <section class="mockup-section section">
        <h2>Explore on Mobile</h2>
        <div class="phone">
            <iframe src="about:blank" srcdoc="
                <html>
                <head>
                    <style>
                        body { 
                            margin: 0; 
                            background: linear-gradient(135deg, #004aad, #00c6ff);
                            height: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: white;
                            font-family: Arial, sans-serif;
                        }
                    </style>
                </head>
                <body>
                    <div>
                        <h2>Explore App</h2>
                        <p>Track anywhere</p>
                    </div>
                </body>
                </html>
            "></iframe>
        </div>
    </section>

    <!-- COMPARISON SLIDER -->
    <section class="compare-section section">
        <h2>Before vs After</h2>
        <div class="slider-container">
            <div class="compare-wrapper" id="compare-wrapper">
                <img src="https://via.placeholder.com/800x400/004aad/ffffff?text=Before" alt="Before">
                <div class="overlay-img" id="overlay">
                    <img src="https://via.placeholder.com/800x400/00c6ff/ffffff?text=After" alt="After" style="width:auto; max-width:none;">
                </div>
                <div class="slider" id="slider"></div>
            </div>
        </div>
        <p style="margin-top:1rem;">See how Explore transforms your financial insights</p>
    </section>

    <!-- TABS SECTION -->
    <section class="tabs-section section">
        <h2 style="text-align:center; color:var(--primary); margin-bottom:2rem;">Explore Features</h2>
        <div class="tab-buttons">
            <button class="tab-btn active" onclick="openTab(event, 'tab1')">Analytics</button>
            <button class="tab-btn" onclick="openTab(event, 'tab2')">Reports</button>
            <button class="tab-btn" onclick="openTab(event, 'tab3')">Forecasting</button>
        </div>
        <div id="tab1" class="tab-content active">
            <h3>Advanced Analytics</h3>
            <p>Get deep insights into your spending habits with our advanced analytics engine. Track patterns, identify anomalies, and make data-driven decisions.</p>
        </div>
        <div id="tab2" class="tab-content">
            <h3>Custom Reports</h3>
            <p>Generate detailed reports on any time period. Export to PDF or Excel for further analysis or sharing with stakeholders.</p>
        </div>
        <div id="tab3" class="tab-content">
            <h3>Smart Forecasting</h3>
            <p>Our AI predicts future spending based on your historical data, helping you plan ahead and avoid surprises.</p>
        </div>
    </section>

    <!-- GOAL TRACKER -->
    <section class="goal-section section">
        <h3>Monthly Savings Goal</h3>
        <div class="goal-bar-container">
            <div id="goal-bar">0%</div>
        </div>
        <p id="goal-percent">0%</p>
        <p>Track your progress towards financial goals</p>
    </section>

    <!-- ACTIVITY FEED -->
    <section class="activity-section section">
        <h2><i class="fas fa-rss"></i> Live Activity</h2>
        <div id="activity-feed"></div>
    </section>

    <!-- FOOTER -->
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
        // Search data
        const searchData = [
            { title: "Spending Trends", element: ".info-section" },
            { title: "AI Recommendations", element: ".info-section" },
            { title: "Smart Alerts", element: ".info-section" },
            { title: "Growth Analysis", element: ".info-section" },
            { title: "Category Insights", element: ".info-section" },
            { title: "Goal Tracking", element: ".goal-section" },
            { title: "Live Explore Insights", element: "#live-revenue" },
            { title: "Mobile Explore Experience", element: ".mockup-section" },
            { title: "Before vs After Comparison", element: ".compare-section" },
            { title: "Analytics", element: "#tab1" },
            { title: "Reports", element: "#tab2" },
            { title: "Forecasting", element: "#tab3" },
            { title: "Help Center", element: "a[href='help.html']" }
        ];

        // Scroll Reveal
        const sections = document.querySelectorAll(".section");
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("visible");
                }
            });
        }, { threshold: 0.2 });
        sections.forEach(section => observer.observe(section));

        // Bar Graph Animation
        const bars = document.querySelectorAll(".bar");
        const chartObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    bars.forEach(bar => {
                        bar.style.height = bar.getAttribute("data-height");
                    });
                }
            });
        }, { threshold: 0.5 });
        chartObserver.observe(document.querySelector(".chart-container"));

        // Line Graph Animation
        const path = document.querySelector(".path");
        const lineObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    path.style.strokeDashoffset = "0";
                }
            });
        }, { threshold: 0.5 });
        lineObserver.observe(document.querySelector(".line-chart"));

        // Header Scroll
        let lastScroll = 0;
        const header = document.getElementById("header");
        window.addEventListener("scroll", () => {
            let current = window.pageYOffset;
            if (current > 50) { 
                header.classList.add("scrolled"); 
            } else { 
                header.classList.remove("scrolled"); 
            }
            if (current > lastScroll && current > 100) { 
                header.classList.add("hidden"); 
            } else { 
                header.classList.remove("hidden"); 
            }
            lastScroll = current;
        });

        // Compare Slider
        const slider = document.getElementById("slider");
        const overlay = document.getElementById("overlay");
        if (slider && overlay) {
            slider.addEventListener("mousedown", () => { 
                window.onmousemove = move; 
            });
            window.addEventListener("mouseup", () => { 
                window.onmousemove = null; 
            });
            function move(e) {
                const rect = overlay.parentElement.getBoundingClientRect();
                let position = e.clientX - rect.left;
                if (position < 0) position = 0;
                if (position > rect.width) position = rect.width;
                overlay.style.width = position + "px";
                slider.style.left = position + "px";
            }
        }

        // Scroll Progress
        window.addEventListener("scroll", () => {
            const scrollTop = document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const progress = (scrollTop / height) * 100;
            document.getElementById("scroll-progress").style.width = progress + "%";
        });

        // Dark Mode Toggle
        function toggleTheme() {
            document.body.classList.toggle("dark");
        }

        // KPI Counters
        const counters = document.querySelectorAll(".counter");
        const counterObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    counters.forEach(counter => {
                        const target = +counter.dataset.target;
                        let current = 0;
                        const duration = 1500;
                        const increment = target / (duration / 16);

                        const updateCounter = () => {
                            current += increment;
                            if (current < target) {
                                counter.textContent = Math.floor(current);
                                requestAnimationFrame(updateCounter);
                            } else {
                                counter.textContent = target;
                            }
                        };

                        updateCounter();
                    });
                    counterObserver.disconnect();
                }
            });
        }, { threshold: 0.4 });

        counterObserver.observe(document.querySelector(".kpi-section"));

        // Tabs
        function openTab(evt, tabName) {
            const contents = document.querySelectorAll(".tab-content");
            const buttons = document.querySelectorAll(".tab-btn");

            contents.forEach(c => c.classList.remove("active"));
            buttons.forEach(b => b.classList.remove("active"));

            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        // Activity Feed
        const activities = [
            "New SME client onboarded.",
            "AI detected unusual spending pattern.",
            "Monthly revenue report generated.",
            "User upgraded to Pro Plan.",
            "Automated tax summary created.",
            "New insight: Reduce dining expenses",
            "Budget alert: 80% of monthly limit reached",
            "Weekly spending report available"
        ];

        function generateActivity() {
            const feed = document.getElementById("activity-feed");
            const item = document.createElement("div");
            item.className = "activity-item";
            const randomActivity = activities[Math.floor(Math.random() * activities.length)];
            const time = new Date().toLocaleTimeString();
            item.innerHTML = `<i class="fas fa-bell"></i> ${randomActivity} <small style="float:right;">${time}</small>`;
            feed.prepend(item);
            if (feed.children.length > 5) {
                feed.removeChild(feed.lastChild);
            }
        }

        setInterval(generateActivity, 4000);

        // Goal Progress
        let goal = 0;
        setInterval(() => {
            if (goal < 75) {
                goal += 1;
                document.getElementById("goal-bar").style.width = goal + "%";
                document.getElementById("goal-bar").innerHTML = goal + "%";
                document.getElementById("goal-percent").innerHTML = goal + "%";
            }
        }, 100);

        // Notification
        function showNotification() {
            const note = document.getElementById("notification");
            note.style.display = "block";
            setTimeout(() => { note.style.display = "none"; }, 3000);
        }
        setInterval(showNotification, 15000);

        // Live Revenue Update
        let revenue = 100000;
        setInterval(() => {
            revenue += Math.floor(Math.random() * 500);
            const el = document.getElementById("live-revenue");
            el.style.transform = "scale(1.1)";
            el.innerText = "$" + revenue.toLocaleString();
            setTimeout(() => {
                el.style.transform = "scale(1)";
            }, 200);
        }, 2000);

        // Search Functions
        function openSearch() {
            document.getElementById("search-overlay").classList.add("active");
            document.getElementById("search-input").focus();
        }

        function closeSearch() {
            document.getElementById("search-overlay").classList.remove("active");
        }

        // Close on outside click
        document.getElementById("search-overlay").addEventListener("click", (e) => {
            if (e.target.id === "search-overlay") closeSearch();
        });

        // Keyboard shortcuts
        document.addEventListener("keydown", (e) => {
            if (e.ctrlKey && e.key === "k") {
                e.preventDefault();
                openSearch();
            }
            if (e.key === "Escape") closeSearch();
        });

        // Search function
        document.getElementById("search-input").addEventListener("input", function () {
            const query = this.value.toLowerCase();
            const results = document.getElementById("search-results");
            results.innerHTML = "";

            if (query.length < 2) return;

            const filtered = searchData.filter(item =>
                item.title.toLowerCase().includes(query)
            );

            filtered.forEach(item => {
                const div = document.createElement("div");
                div.className = "search-item";
                div.innerText = item.title;

                div.onclick = function () {
                    closeSearch();
                    const el = document.querySelector(item.element);
                    if (el) {
                        el.scrollIntoView({ behavior: "smooth" });
                    }
                };

                results.appendChild(div);
            });
        });

        // Initial activity items
        for (let i = 0; i < 3; i++) {
            generateActivity();
        }
    </script>
</body>

</html>