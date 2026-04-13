<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>ExpenseTrack - Help Center</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="E:/Android/IS Project/expense_tracker/images/favicon/favicon.avif">

  <style>
    /* =========================
       GENERAL
    ========================= */
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      margin: 0;
      background: #f9fafc;
      opacity: 0;
      transition: opacity 0.8s ease;
    }

    body.loaded {
      opacity: 1;
    }

    h1,
    h2 {
      color: #004aad;
      margin-bottom: 1rem;
    }

    /* =========================
       HEADER
    ========================= */
    header {
      background: #fff;
      border-bottom: 1px solid #ddd;
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 100;
      transition: all 0.6s ease;
    }

    header.scrolled-down {
      animation: slideDown 0.6s ease forwards;
    }

    header.scrolled-up {
      animation: slideUp 0.6s ease forwards;
    }

    @keyframes slideDown {
      from {
        transform: translateY(-20px);
        opacity: 0.9;
      }

      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    @keyframes slideUp {
      from {
        transform: translateY(20px);
        opacity: 0.9;
      }

      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    .logo img {
      width: 250px;
      height: 150px;
    }

    nav {
      display: flex;
      gap: 1.5rem;
      align-items: center;
      position: relative;
    }

    nav a {
      color: #333;
      text-decoration: none;
      font-weight: 500;
      position: relative;
      transition: color 0.3s ease, transform 0.3s ease;
    }

    nav a::after {
      content: "";
      position: absolute;
      width: 0;
      height: 2px;
      bottom: -4px;
      left: 0;
      background-color: #004aad;
      transition: width 0.3s ease;
    }

    nav a:hover {
      color: #0078d7;
      transform: scale(1.1);
    }

    nav a:hover::after {
      width: 100%;
    }

    .cta button {
      background: #004aad;
      color: #fff;
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 4px;
      font-weight: bold;
      cursor: pointer;
      transition: transform 0.3s ease, background 0.3s ease, box-shadow 0.3s ease;
    }

    .cta button:hover {
      background: #0078d7;
      transform: scale(1.1);
      box-shadow: 0 4px 12px rgba(0, 74, 173, 0.3);
    }

    .search-bar {
      position: relative;
    }

    .search-bar input {
      padding: 0.5rem 1rem;
      border: 1px solid #ccc;
      border-radius: 20px;
      transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .search-bar input:focus {
      border-color: #004aad;
      box-shadow: 0 0 6px #004aad;
      outline: none;
    }

    .search-dropdown {
      position: absolute;
      top: 110%;
      left: 0;
      right: 0;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 6px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      display: none;
      z-index: 200;
      opacity: 0;
      transform: translateY(-10px);
      transition: opacity 0.3s ease, transform 0.3s ease;
    }

    .search-dropdown.show {
      display: block;
      opacity: 1;
      transform: translateY(0);
    }

    .search-dropdown p {
      margin: 0;
      padding: 0.6rem 1rem;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    .search-dropdown p:hover {
      background: #eef9f0;
    }

    .hamburger {
      display: none;
      flex-direction: column;
      cursor: pointer;
      gap: 5px;
    }

    .hamburger span {
      width: 25px;
      height: 3px;
      background: #004aad;
      transition: all 0.3s ease;
    }

    @media (max-width: 992px) {
      nav {
        position: fixed;
        top: 80px;
        right: -100%;
        flex-direction: column;
        background: #fff;
        width: 220px;
        padding: 2rem;
        transition: right 0.3s ease;
        box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
      }

      nav.show {
        right: 0;
      }

      .hamburger {
        display: flex;
      }

      .cta {
        display: none;
      }
    }

    /* =========================
       HERO SECTION
    ========================= */
    .hero {
      background: linear-gradient(135deg, #004aad 0%, #0078d7 100%);
      color: #fff;
      text-align: center;
      padding: 4rem 2rem;
    }

    .hero h1 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
    }

    .hero p {
      font-size: 1.2rem;
      max-width: 700px;
      margin: 0 auto 2rem auto;
    }

    .hero button {
      background: #fff;
      color: #004aad;
      border: none;
      padding: 0.8rem 2rem;
      border-radius: 6px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.3s ease, color 0.3s ease, transform 0.3s ease;
    }

    .hero button:hover {
      background: #eef9f0;
      transform: scale(1.05);
    }

    /* =========================
       MAIN CONTENT - FAQ
    ========================= */
    main {
      padding: 3rem 2rem;
    }

    .faq-container {
      max-width: 900px;
      margin: 0 auto;
    }

    .faq-category {
      margin-bottom: 2rem;
    }

    .faq-item {
      border: 1px solid #ddd;
      border-radius: 6px;
      margin-bottom: 1rem;
      overflow: hidden;
    }

    .faq-question {
      width: 100%;
      text-align: left;
      padding: 1rem;
      background: #f9f9f9;
      border: none;
      font-size: 1rem;
      font-weight: bold;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      transition: background 0.3s ease;
    }

    .faq-question:hover {
      background: #eef9f0;
    }

    .faq-answer {
      max-height: 0;
      overflow: hidden;
      transition: max-height 0.4s ease, padding 0.3s ease;
      padding: 0 1rem;
    }

    .faq-answer p {
      margin: 1rem 0;
      color: #555;
    }

    .faq-item.active .faq-answer {
      max-height: 300px;
      padding: 1rem;
    }

    .faq-question span {
      transition: transform 0.3s ease;
    }

    .faq-item.active .faq-question span {
      transform: rotate(45deg);
    }

    /* =========================
       FOOTER
    ========================= */
    footer {
      background: #004aad;
      border-top: 1px solid #ddd;
      padding: 2rem;
      text-align: center;
      font-size: 0.9rem;
      color: #fff;
    }

    footer .links {
      display: flex;
      justify-content: center;
      gap: 2rem;
      margin-bottom: 1rem;
      flex-wrap: wrap;
    }

    footer a {
      color: #fff;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    footer a:hover {
      text-decoration: underline;
      color: #0078d7;
    }
  </style>
</head>

<body>
  <!-- HEADER -->
  <header>
    <div class="logo">
      <img src="data:image/png;base64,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" alt="Company logo">
    </div>

    <div class="hamburger" id="hamburger">
      <span></span>
      <span></span>
      <span></span>
    </div>

    <nav>
     <a href="home.php">Home</a>
      <a href="about.php">About</a>
      <a href="features.php">Features</a>
      <a href="pricing.php">Pricing</a>
      <a href="explore.php">Explore</a>
      <a href="language_currency.php">Language & Currency</a>
      <a href="help.php">Help Center</a>
      <div class="search-bar">
        <input type="text" id="searchInput" placeholder="Search...">
        <div id="searchDropdown" class="search-dropdown"></div>
      </div>
    </nav>

    <div class="cta">
      <button onclick="window.location.href='login.php'">Login</button>
    </div>
  </header>

  <!-- HERO SECTION -->
  <section class="hero">
    <h1>Welcome to ExpenseTrack Help Center</h1>
    <p>Find answers to common questions, learn how to get the most from ExpenseTrack, and discover helpful tips to manage your finances efficiently.</p>
    <button onclick="document.getElementById('faq').scrollIntoView({behavior:'smooth'})">Explore FAQs</button>
  </section>

  <!-- MAIN CONTENT -->
  <main>
    <div class="faq-container" id="faq">

      <div class="faq-category">
        <h2>Account & Login</h2>
        <div class="faq-item">
          <button class="faq-question">How do I create an account? <span>+</span></button>
          <div class="faq-answer">
            <p>Click on the "Get Started Today" button on the Home page and follow the sign-up process.</p>
          </div>
        </div>

        <div class="faq-item">
          <button class="faq-question">How do I reset my password? <span>+</span></button>
          <div class="faq-answer">
            <p>On the login page, click "Forgot Password?" and follow the instructions to reset it securely.</p>
          </div>
        </div>
      </div>

      <div class="faq-category">
        <h2>Transactions & Syncing</h2>
        <div class="faq-item">
          <button class="faq-question">How do I sync transactions? <span>+</span></button>
          <div class="faq-answer">
            <p>Connect your Bank or M-Pesa account in settings. Transactions sync automatically.</p>
          </div>
        </div>

        <div class="faq-item">
          <button class="faq-question">Can I manually add transactions? <span>+</span></button>
          <div class="faq-answer">
            <p>Yes, go to "Add Transaction" in your dashboard and enter the details manually.</p>
          </div>
        </div>
      </div>

      <div class="faq-category">
        <h2>Support & Resources</h2>
        <div class="faq-item">
          <button class="faq-question">How do I contact support? <span>+</span></button>
          <div class="faq-answer">
            <p>Email us at support@expensetrack.com or use the contact form in the dashboard.</p>
          </div>
        </div>

        <div class="faq-item">
          <button class="faq-question">Where can I find tutorials? <span>+</span></button>
          <div class="faq-answer">
            <p>Check our "Guides & Tutorials" section in the dashboard or on our website for step-by-step help.</p>
          </div>
        </div>
      </div>

    </div>
  </main>

  <!-- FOOTER -->
  <footer>
    <div class="links">
      <a href="security_trust.php">Security & Trust</a>
      <a href="privacy_policy.html">Privacy Policy</a>
      <a href="terms.html">Terms of Service</a>
    </div>
    <p>&copy; 2026 ExpenseTrack. All rights reserved.</p>
  </footer>

  <!-- SCRIPTS -->
  <script>
    // Page fade-in
    window.addEventListener("DOMContentLoaded", () => {
      document.body.classList.add("loaded");
    });

    // Scroll header animation
    let lastScroll = 0;
    const header = document.querySelector("header");
    window.addEventListener("scroll", () => {
      const currentScroll = window.pageYOffset;
      if (currentScroll > lastScroll) {
        header.classList.remove("scrolled-up");
        header.classList.add("scrolled-down");
      } else {
        header.classList.remove("scrolled-down");
        header.classList.add("scrolled-up");
      }
      lastScroll = currentScroll;
    });

    // FAQ toggle
    document.querySelectorAll(".faq-item").forEach(item => {
      item.querySelector(".faq-question").addEventListener("click", () => {
        item.classList.toggle("active");
      });
    });

    // Highlight active page
    const currentPage = window.location.pathname.split("/").pop();
    document.querySelectorAll("nav a").forEach(link => {
      if (link.getAttribute("href") === currentPage) {
        link.style.color = "#0078d7";
        link.style.fontWeight = "700";
      }
    });

    // Hamburger menu
    const hamburger = document.getElementById("hamburger");
    const nav = document.querySelector("header nav");
    hamburger.addEventListener("click", () => {
      nav.classList.toggle("show");
    });

    // Animated search dropdown
    const searchInput = document.getElementById("searchInput");
    const searchDropdown = document.getElementById("searchDropdown");
    const suggestions = {
      "Home": "home.html",
      "About": "about.html",
      "Features": "features.html",
      "Pricing": "pricing.html",
      "Explore": "explore.html",
      "Language & Currency": "language_currency.html",
      "Help Center": "help.html"
    };

    searchInput.addEventListener("input", () => {
      const query = searchInput.value.toLowerCase();
      searchDropdown.innerHTML = "";
      if (query) {
        const filtered = Object.keys(suggestions).filter(item => item.toLowerCase().includes(query));
        filtered.forEach(item => {
          const p = document.createElement("p");
          p.textContent = item;
          p.onclick = () => { window.location.href = suggestions[item]; };
          searchDropdown.appendChild(p);
        });
        searchDropdown.classList.add("show");
      } else {
        searchDropdown.classList.remove("show");
      }
    });

    document.addEventListener("click", (e) => {
      if (!searchInput.contains(e.target)) searchDropdown.classList.remove("show");
    });
  </script>
</body>

</html>