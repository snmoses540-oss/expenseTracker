<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>ExpenseTrack - Features</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">

    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            margin: 0;
            background: #f9fbff;
            overflow-x: hidden;
            position: relative;
        }

        /* FLOATING BLOBS */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.5;
            z-index: -1;
            animation: float 18s infinite ease-in-out alternate;
        }

        .blob1 {
            width: 400px;
            height: 400px;
            background: #004aad;
            top: -100px;
            left: -100px;
        }

        .blob2 {
            width: 500px;
            height: 500px;
            background: #00c6ff;
            bottom: -150px;
            right: -150px;
            animation-duration: 22s;
        }

        @keyframes float {
            0% {
                transform: translate(0);
            }

            100% {
                transform: translate(80px, 60px);
            }
        }

        /* HEADER */
        header {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(15px);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.4s ease;
        }

        header.hidden {
            transform: translateY(-100%);
        }

        header.scrolled {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .logo img {
            width: 170px;
        }

        nav {
            display: flex;
            gap: 1.5rem;
        }

        nav a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            position: relative;
        }

        nav a::after {
            content: "";
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background: #004aad;
            transition: 0.3s;
        }

        nav a:hover::after {
            width: 100%;
        }

        nav a:hover {
            color: #004aad;
        }

        .cta button {
            background: #004aad;
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 30px;
            cursor: pointer;
        }

        .cta button:hover {
            transform: scale(1.1);
        }

        .spacer {
            height: 100px;
        }

        /* HERO */
        .hero {
            text-align: center;
            padding: 6rem 2rem 4rem;
        }

        .hero h1 {
            font-size: 3rem;
            background: linear-gradient(90deg, #004aad, #00c6ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            max-width: 750px;
            margin: auto;
            font-size: 1.2rem;
            color: #555;
        }

        /* SCROLL REVEAL */
        .section {
            opacity: 0;
            transform: translateY(40px);
            transition: 0.8s;
        }

        .section.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* INFO SECTION */
        .info-section {
            max-width: 1100px;
            margin: auto;
            padding: 4rem 2rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .info-card h3 {
            color: #004aad;
        }

        .info-card p {
            color: #444;
            line-height: 1.6;
        }

        /* BAR GRAPH */
        .chart-container {
            display: flex;
            align-items: flex-end;
            gap: 1.5rem;
            max-width: 600px;
            margin: 3rem auto;
            height: 250px;
        }

        .bar {
            flex: 1;
            background: linear-gradient(180deg, #004aad, #00c6ff);
            border-radius: 10px 10px 0 0;
            height: 0;
            transition: height 1.5s ease;
        }

        /* LINE GRAPH */
        .line-chart {
            max-width: 700px;
            margin: 3rem auto;
        }

        .line-chart svg {
            width: 100%;
        }

        .path {
            fill: none;
            stroke: #004aad;
            stroke-width: 4;
            stroke-dasharray: 1000;
            stroke-dashoffset: 1000;
            transition: stroke-dashoffset 2s ease;
        }

        /* VIDEO */
        .video-section {
            text-align: center;
            padding: 4rem 2rem;
        }

        .video-section video {
            width: 90%;
            max-width: 900px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        /* MOCKUP */
        .mockup-section {
            text-align: center;
            padding: 5rem 2rem;
        }

        .phone {
            width: 280px;
            height: 560px;
            margin: auto;
            border-radius: 40px;
            background: black;
            padding: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: floatPhone 6s ease-in-out infinite;
        }

        .phone img {
            width: 100%;
            height: 100%;
            border-radius: 30px;
            object-fit: cover;
        }

        @keyframes floatPhone {
            50% {
                transform: translateY(-15px);
            }
        }

        /* COMPARE */
        .compare-section {
            text-align: center;
            padding: 5rem 2rem;
        }

        .slider-container {
            max-width: 700px;
            margin: 3rem auto;
            position: relative;
        }

        .compare-wrapper {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
        }

        .compare-wrapper img {
            width: 100%;
            display: block;
        }

        .overlay-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 50%;
            overflow: hidden;
        }

        .slider {
            position: absolute;
            top: 0;
            left: 50%;
            width: 4px;
            height: 100%;
            background: white;
            cursor: ew-resize;
        }

        footer {
            background: #004aad;
            color: white;
            text-align: center;
            padding: 2rem;
        }

        footer a {
            color: white;
            text-decoration: none;
            margin: 0 1rem;
        }

        /* ========================= */
        /* PREMIUM MICROINTERACTIONS */
        /* ========================= */

        :root {
            --primary: #004aad;
            --accent: #00c6ff;
            --dark: #0f172a;
            --light: #f9fbff;
            --glass: rgba(255, 255, 255, 0.6);
        }

        /* Dark Mode */
        body.dark {
            background: var(--dark);
            color: white;
        }

        body.dark header {
            background: rgba(15, 23, 42, 0.8);
        }

        body.dark .info-card {
            background: rgba(255, 255, 255, 0.08);
        }

        body.dark footer {
            background: #020617;
        }

        /* DARK MODE TOGGLE */
        .theme-toggle {
            margin-left: 1rem;
            cursor: pointer;
            font-size: 1.2rem;
        }

        /* KPI COUNTERS */
        .kpi-section {
            padding: 5rem 2rem;
            text-align: center;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            max-width: 1000px;
            margin: auto;
        }

        .kpi {
            background: var(--glass);
            backdrop-filter: blur(15px);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .kpi h2 {
            font-size: 2.5rem;
            color: var(--primary);
        }

        /* TABS */
        .tabs {
            max-width: 1000px;
            margin: 4rem auto;
            text-align: center;
        }

        .tab-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .tab-buttons button {
            padding: 0.8rem 1.5rem;
            border-radius: 30px;
            border: none;
            cursor: pointer;
            background: #e0e7ff;
            transition: 0.3s;
        }

        .tab-buttons button.active {
            background: var(--primary);
            color: white;
        }

        .tab-content {
            margin-top: 2rem;
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* LOADING ANIMATION */
        .loader {
            width: 60px;
            height: 60px;
            border: 6px solid #e5e7eb;
            border-top: 6px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 3rem auto;
            display: none;
        }

        @keyframes spin {
            100% {
                transform: rotate(360deg);
            }
        }

        #scroll-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 4px;
            background: linear-gradient(90deg, #004aad, #00c6ff);
            width: 0%;
            z-index: 2000;
        }

        .activity-feed {
            max-width: 800px;
            margin: 3rem auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(15px);
            padding: 1rem 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            animation: slideIn 0.5s ease forwards;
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

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image: linear-gradient(rgba(0, 0, 0, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 0, 0, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            z-index: -2;
        }

        /* SEARCH TRIGGER */
        .search-trigger {
            cursor: pointer;
            margin-left: 1rem;
            font-weight: 500;
            color: #004aad;
        }

        /* SEARCH OVERLAY */
        #search-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 10vh;
            opacity: 0;
            pointer-events: none;
            transition: 0.3s;
            z-index: 3000;
        }

        #search-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        /* SEARCH BOX */
        .search-box {
            width: 90%;
            max-width: 700px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            animation: scaleIn 0.3s ease forwards;
        }

        .search-box input {
            width: 100%;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid #ddd;
            font-size: 1rem;
            outline: none;
        }

        #search-results {
            margin-top: 1.5rem;
            max-height: 300px;
            overflow-y: auto;
        }

        .search-item {
            padding: 0.8rem;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .search-item:hover {
            background: #e0e7ff;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0.9);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Dark Mode Support */
        body.dark .search-box {
            background: rgba(30, 41, 59, 0.9);
            color: white;
        }
    </style>
</head>

<body>
    <div id="search-overlay">
        <div class="search-box">
            <input type="text" id="search-input" placeholder="Search features, analytics, security..."
                autocomplete="off">
            <div id="search-results"></div>
        </div>
    </div>
    <div id="scroll-progress"></div>
    <div class="blob blob1"></div>
    <div class="blob blob2"></div>

    <header id="header">
        <div class="logo"><img src="data:image/png;base64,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"></div>
        <nav>
            <a href="home.php">Home</a>
      <a href="about.php">About</a>
      <a href="features.php">Features</a>
      <a href="pricing.php">Pricing</a>
      <a href="explore.php">Explore</a>
      <a href="language_currency.php">Language & Currency</a>
      <a href="help.php">Help Center</a>
        </nav>
        <div class="search-trigger" onclick="openSearch()"> Search</div>
        <div class="cta"><button onclick="window.location.href='login.html'">Login</button></div>
        <div class="theme-toggle" onclick="toggleTheme()"></div>
    </header>

    <div class="spacer"></div>

    <div id="notification" style="position:fixed;bottom:20px;right:20px;
background:#004aad;color:white;padding:1rem 1.5rem;border-radius:12px;
display:none;box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        New Insight Generated!
    </div>

    <section class="hero section">
        <h1>Everything You Need to Master Your Finances</h1>
        <p>ExpenseTrack combines automation, analytics, and compliance tools into one powerful and intuitive platform.
        </p>
    </section>

    <section class="kpi-section section">
        <h2>Trusted by Thousands</h2>
        <div class="kpi-grid">
            <div class="kpi">
                <h2 class="counter" data-target="25000">0</h2>
                <p>Active Users</p>
            </div>
            <div class="kpi">
                <h2 class="counter" data-target="98">0</h2>
                <p>Customer Satisfaction %</p>
            </div>
            <div class="kpi">
                <h2 class="counter" data-target="120">0</h2>
                <p>Enterprise Clients</p>
            </div>

            <div class="kpi">
                <h2 id="live-revenue">$0</h2>
                <p>Live Platform Revenue</p>
            </div>
        </div>
    </section>

    <section class="activity section">
        <h2 style="text-align:center;">Live Platform Activity</h2>
        <div class="activity-feed" id="activity-feed"></div>
    </section>

    <section class="tabs section">
        <h2>Explore Platform Capabilities</h2>

        <div class="tab-buttons">
            <button class="tab-btn active" onclick="openTab(event,'analytics')">Analytics</button>
            <button class="tab-btn" onclick="openTab(event,'automation')">Automation</button>
            <button class="tab-btn" onclick="openTab(event,'security')">Security</button>
        </div>

        <div id="analytics" class="tab-content active">
            <p>Advanced forecasting, AI trend detection, smart categorization.</p>
        </div>

        <div id="automation" class="tab-content">
            <p>Recurring expenses automation, smart reminders, invoice tracking.</p>
        </div>

        <div id="security" class="tab-content">
            <p>Bank-level encryption, 2FA authentication, role-based access control.</p>
        </div>
    </section>

    <section class="info-section section">
        <h2 style="text-align:center;">AI Smart Insights</h2>
        <div class="info-grid">
            <div class="info-card">
                <h3> Budget Optimization</h3>
                <p>You could save 18% monthly by reducing discretionary expenses.</p>
            </div>
            <div class="info-card">
                <h3> Revenue Forecast</h3>
                <p>Projected 12% growth next quarter based on trends.</p>
            </div>
            <div class="info-card">
                <h3> Risk Alert</h3>
                <p>Cash flow might tighten in 2 months. Consider adjusting.</p>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 style="text-align:center;">Savings Goal Tracker</h2>
        <div style="max-width:600px;margin:3rem auto;">
            <div style="background:#e5e7eb;border-radius:30px;height:30px;overflow:hidden;">
                <div id="goal-bar"
                    style="height:100%;width:0%;background:linear-gradient(90deg,#004aad,#00c6ff);transition:1s;"></div>
            </div>
            <p style="text-align:center;margin-top:1rem;"><span id="goal-percent">0</span>% of $10,000 Goal Achieved</p>
        </div>
    </section>

    <!-- DETAILED FEATURES -->
    <section class="info-section section">
        <div class="info-grid">
            <div class="info-card">
                <h3> Intelligent Sync Engine</h3>
                <p>Automatically connects to bank and M-Pesa accounts, ensuring real-time updates and eliminating manual
                    entry errors.</p>
            </div>
            <div class="info-card">
                <h3>Advanced Analytics Dashboard</h3>
                <p>Interactive charts, predictive spending insights, and monthly financial trends to guide smarter
                    decisions.</p>
            </div>
            <div class="info-card">
                <h3> Security & Compliance</h3>
                <p>Encrypted data storage, audit logs, and role-based permissions designed for SMEs and regulators.</p>
            </div>
        </div>
    </section>

    <!-- BAR GRAPH -->
    <section class="section">
        <h2 style="text-align:center;">Monthly Expense Growth</h2>
        <div class="chart-container">
            <div class="bar" data-height="40%"></div>
            <div class="bar" data-height="60%"></div>
            <div class="bar" data-height="75%"></div>
            <div class="bar" data-height="85%"></div>
            <div class="bar" data-height="95%"></div>
        </div>
    </section>

    <!-- LINE GRAPH -->
    <section class="section">
        <h2 style="text-align:center;">Spending Trend Overview</h2>
        <div class="line-chart">
            <svg viewBox="0 0 600 300">
                <path class="path" d="M0 250 L100 200 L200 220 L300 150 L400 170 L500 120 L600 140"></path>
            </svg>
        </div>
    </section>

    <!-- VIDEO SECTION -->
    <section class="video-section section">
        <h2>Watch ExpenseTrack in Action</h2>
        <video autoplay muted loop playsinline>
            <source
                src="https://www.shutterstock.com/shutterstock/videos/3566640843/preview/stock-footage-user-reviews-spending-habits-using-a-budgeting-app-on-a-smartphone.webm"
                type="video/mp4">
        </video>
    </section>

    <!-- MOBILE MOCKUP -->
    <section class="mockup-section section">
        <h2>Mobile Experience</h2>
        <div class="phone">
            <img src="D:\Android\IS Project\expense_tracker\images\dashboard\tracker app.jpg">
        </div>
    </section>

    <!-- COMPARISON SLIDER -->
    <section class="compare-section section">
        <h2>Before vs After Using ExpenseTrack</h2>
        <div class="slider-container">
            <div class="compare-wrapper">
                <img src="images/mockups/before.png">
                <div class="overlay-img" id="overlay">
                    <img src="images/mockups/after.png">
                </div>
                <div class="slider" id="slider"></div>
            </div>
        </div>
    </section>

    <section style="position:sticky;bottom:0;background:#004aad;color:white;
text-align:center;padding:1rem;">
        Ready to transform your finances?
        <button style="margin-left:1rem;padding:0.5rem 1rem;border:none;
border-radius:20px;cursor:pointer;">Get Started</button>
    </section>

    <footer>
        <a href="security_trust.html">Security & Trust</a>
        <a href="privacy_policy.html">Privacy Policy</a>
        <a href="terms.html">Terms of Service</a>
        <p>© 2026 ExpenseTrack. All rights reserved.</p>
    </footer>

    <script>
        /* Scroll Reveal */
        const sections = document.querySelectorAll(".section");
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("visible");
                }
            });
        }, { threshold: 0.2 });
        sections.forEach(section => observer.observe(section));

        /* Bar Graph */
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

        /* Line Graph */
        const path = document.querySelector(".path");
        const lineObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    path.style.strokeDashoffset = "0";
                }
            });
        }, { threshold: 0.5 });
        lineObserver.observe(document.querySelector(".line-chart"));

        /* Header Scroll */
        let lastScroll = 0;
        const header = document.getElementById("header");
        window.addEventListener("scroll", () => {
            let current = window.pageYOffset;
            if (current > 50) { header.classList.add("scrolled"); }
            else { header.classList.remove("scrolled"); }
            if (current > lastScroll) { header.classList.add("hidden"); }
            else { header.classList.remove("hidden"); }
            lastScroll = current;
        });

        /* Compare Slider */
        const slider = document.getElementById("slider");
        const overlay = document.getElementById("overlay");
        slider.addEventListener("mousedown", () => { window.onmousemove = move; });
        window.addEventListener("mouseup", () => { window.onmousemove = null; });
        function move(e) {
            const rect = overlay.parentElement.getBoundingClientRect();
            let position = e.clientX - rect.left;
            if (position < 0) position = 0;
            if (position > rect.width) position = rect.width;
            overlay.style.width = position + "px";
            slider.style.left = position + "px";
        }

        window.addEventListener("scroll", () => {
            const scrollTop = document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const progress = (scrollTop / height) * 100;
            document.getElementById("scroll-progress").style.width = progress + "%";
        });
        /* DARK MODE */
        function toggleTheme() {
            document.body.classList.toggle("dark");
        }

        /* KPI COUNTER */
        const counters = document.querySelectorAll(".counter");
        const counterObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    counters.forEach(counter => {
                        let target = +counter.getAttribute("data-target");
                        let count = 0;
                        let increment = target / 100;
                        let update = setInterval(() => {
                            count += increment;
                            if (count >= target) {
                                counter.innerText = target;
                                clearInterval(update);
                            } else {
                                counter.innerText = Math.floor(count);
                            }
                        }, 20);
                    });
                }
            });
        }, { threshold: 0.5 });
        counterObserver.observe(document.querySelector(".kpi-section"));

        /* TABS */
        function openTab(evt, tabName) {
            const contents = document.querySelectorAll(".tab-content");
            const buttons = document.querySelectorAll(".tab-btn");

            contents.forEach(c => c.classList.remove("active"));
            buttons.forEach(b => b.classList.remove("active"));

            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        const activities = [
            "New SME client onboarded.",
            "AI detected unusual spending pattern.",
            "Monthly revenue report generated.",
            "User upgraded to Pro Plan.",
            "Automated tax summary created."
        ];

        function generateActivity() {
            const feed = document.getElementById("activity-feed");
            const item = document.createElement("div");
            item.className = "activity-item";
            item.innerText = activities[Math.floor(Math.random() * activities.length)];
            feed.prepend(item);
            if (feed.children.length > 5) {
                feed.removeChild(feed.lastChild);
            }
        }

        setInterval(generateActivity, 4000);

        let goal = 0;
        setInterval(() => {
            if (goal < 75) {
                goal += 1;
                document.getElementById("goal-bar").style.width = goal + "%";
                document.getElementById("goal-percent").innerText = goal;
            }
        }, 100);

        function showNotification() {
            const note = document.getElementById("notification");
            note.style.display = "block";
            setTimeout(() => { note.style.display = "none"; }, 3000);
        }
        setInterval(showNotification, 15000);

        let revenue = 100000;
        setInterval(() => {
            revenue += Math.floor(Math.random() * 500);
            document.getElementById("live-revenue").innerText = "$" + revenue.toLocaleString();
        }, 2000);


        /* SEARCH DATA INDEX */
        const searchData = [
            { title: "Intelligent Sync Engine", element: ".info-section" },
            { title: "Advanced Analytics Dashboard", element: ".line-chart" },
            { title: "Security & Compliance", element: ".info-section" },
            { title: "AI Smart Insights", element: ".activity" },
            { title: "Savings Goal Tracker", element: "#goal-bar" },
            { title: "Live Platform Revenue", element: "#live-revenue" },
            { title: "Mobile Experience", element: ".mockup-section" },
            { title: "Before vs After Comparison", element: ".compare-section" },
            { title: "Pricing Plans", element: "a[href='pricing.html']" },
            { title: "Help Center", element: "a[href='help.html']" }
        ];

        /* OPEN SEARCH */
        function openSearch() {
            document.getElementById("search-overlay").classList.add("active");
            document.getElementById("search-input").focus();
        }

        /* CLOSE SEARCH */
        function closeSearch() {
            document.getElementById("search-overlay").classList.remove("active");
        }

        /* CLOSE ON OUTSIDE CLICK */
        document.getElementById("search-overlay").addEventListener("click", (e) => {
            if (e.target.id === "search-overlay") closeSearch();
        });

        /* KEYBOARD SHORTCUT */
        document.addEventListener("keydown", (e) => {
            if (e.ctrlKey && e.key === "k") {
                e.preventDefault();
                openSearch();
            }
            if (e.key === "Escape") closeSearch();
        });

        /* SEARCH FUNCTION */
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
    </script>

</body>

</html>