<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta charset="UTF-8">
  <title>ExpenseTrack - Home</title>

  <!-- Ensures responsiveness on all devices -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="" E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">"
  <!-- You can also add multiple sizes for better device support -->
  <link rel="apple-touch-icon" sizes="180x180" href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">
  <link rel="icon" type="image/png" sizes="32x32"
    href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">
  <link rel="icon" type="image/png" sizes="16x16"
    href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">
  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      margin: 0;
      background: #f9fafc;
    }

    /* Header/Nav */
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

    .logo a {
      text-decoration: none;
      font-size: 1.5rem;
      font-weight: bold;
      color: #004aad;
      transition: color 0.3s ease;
    }

    .logo a:hover {
      color: #0078d7;
    }

    nav {
      display: flex;
      gap: 1.5rem;
      align-items: center;
    }

    nav a {
      color: #333;
      text-decoration: none;
      font-weight: 500;
      position: relative;
      transition: color 0.3s ease;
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
    }

    nav a:hover::after {
      width: 100%;
    }

    /* Nav Menu Styling */
    nav a {
      color: #333;
      text-decoration: none;
      font-weight: 500;
      position: relative;
      transition: color 0.3s ease, transform 0.3s ease;
    }

    /* Hover Effects */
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

    /* Animated Background Hover */
    nav a:hover {
      background: linear-gradient(90deg, #eef9f0, #ffffff);
      border-radius: 4px;
      padding: 0.3rem 0.6rem;
      transition: background 0.4s ease, transform 0.3s ease;
    }

    .trusted-logos .logo {
      height: 60px;
      opacity: 0;
      transform: scale(0.8);
      transition: opacity 0.8s ease, transform 0.8s ease;
    }

    .trusted-logos .logo.visible {
      opacity: 1;
      transform: scale(1);
    }

    .trusted-logos .logo:hover {
      transform: scale(1.2) rotate(3deg);
      transition: transform 0.4s ease;
    }


    /* Scroll Animations for Header */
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


    /* Search Bar */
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

    /* CTA Button */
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

    /* Hero */
    .hero {
      text-align: center;
      padding: 4rem 2rem;
      background: linear-gradient(135deg, #004aad, #0078d7);
      color: #fff;
      animation: fadeIn 1.5s ease;
      background-size: 200% 200%;
      animation: gradientShift 8s ease infinite;
    }

    .hero h2 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
    }

    .hero p {
      font-size: 1.2rem;
      max-width: 600px;
      margin: 0 auto;
    }

    /* Sections */
    section {
      padding: 3rem 2rem;
    }

    section h2 {
      text-align: center;
      color: #004aad;
      margin-bottom: 1.5rem;
    }

    .cards {
      display: flex;
      justify-content: center;
      gap: 2rem;
      flex-wrap: wrap;
    }

    .card {
      background: #fff;
      padding: 1.5rem;
      border-radius: 8px;
      width: 250px;
      text-align: center;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      transition: transform 0.4s ease, box-shadow 0.4s ease;
    }

    .card:hover {
      transform: translateY(-8px) scale(1.05);
      box-shadow: 0 8px 16px rgba(0, 74, 173, 0.3);
    }

    .card .extra-info {
      display: none;
      margin-top: 1rem;
      font-size: 0.9rem;
      color: #555;
      animation: fadeIn 0.5s ease;
    }

    .card:hover .extra-info {
      display: block;
    }

    /* Testimonials */
    blockquote {
      background: #fff;
      padding: 1.5rem;
      border-radius: 8px;
      width: 300px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      transition: transform 0.4s ease, background 0.3s ease;
    }

    blockquote:hover {
      transform: scale(1.05);
      background: #f9fff9;
    }


    .video-testimonials {
      position: relative;
      height: 100vh;
      overflow: hidden;
    }

    .video-wrapper {
      position: relative;
      height: 100%;
    }

    .bg-video {
      position: absolute;
      width: 100%;
      height: 100%;
      object-fit: cover;
      top: 0;
      left: 0;
      opacity: 0;
      transition: opacity 1.5s ease-in-out, transform 8s ease-in-out;
    }

    /* Cinematic zoom */
    .bg-video.active {
      opacity: 1;
      transform: scale(1.1);
    }

    .overlay {
      position: absolute;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.45);
    }

    /* Glassmorphism */
    .testimonial-content {
      position: absolute;
      bottom: 10%;
      left: 50%;
      transform: translateX(-50%);
      max-width: 700px;
      text-align: center;
      padding: 40px;
      color: white;
      backdrop-filter: blur(15px);
      background: rgba(255, 255, 255, 0.08);
      border-radius: 20px;
      border: 1px solid rgba(255, 255, 255, 0.2);
      animation: fadeUp 1s ease;
    }

    .testimonial-content p {
      font-size: 24px;
      margin-bottom: 15px;
    }

    .testimonial-content h4 {
      font-weight: 400;
      opacity: 0.85;
    }

    /* Dots */
    .dots {
      margin-top: 20px;
    }

    .dot {
      display: inline-block;
      width: 10px;
      height: 10px;
      margin: 0 6px;
      background: rgba(255, 255, 255, 0.4);
      border-radius: 50%;
      transition: all 0.3s ease;
    }

    .dot.active {
      background: white;
      transform: scale(1.3);
    }

    /* Text animation */
    @keyframes fadeUp {
      from {
        opacity: 0;
        transform: translate(-50%, 30px);
      }

      to {
        opacity: 1;
        transform: translate(-50%, 0);
      }
    }


    /* FAQ */
    .faq {
      background: #fff;
      padding: 3rem 2rem;
    }

    .faq h2 {
      text-align: center;
      color: #004aad;
      margin-bottom: 2rem;
    }

    .faq-container {
      max-width: 800px;
      margin: 0 auto;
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
      max-height: 200px;
      padding: 1rem;
      animation: fadeIn 0.5s ease;
    }

    .faq-question span {
      transition: transform 0.3s ease;
    }

    .faq-item.active .faq-question span {
      transform: rotate(45deg);
    }

    /* Footer */
     .footer {
            background:  #004aad;
            border-top: 1px solid #ddd;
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

        .footer {
            animation: fadeUp 0.6s ease forwards;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        body.dark .footer {
            background: #020617;
        }

        body.dark .footer a:hover {
            color: #38bdf8;
        }


        .links a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            margin-bottom: 0.6rem;
            font-size: 0.9rem;
            transition: 0.3s ease;
        }

        .links a:hover {
            color: #00c6ff;
            transform: translateX(4px);
        }

    /* Animations */
    .section {
      opacity: 0;
      transform: translateY(40px);
      transition: opacity 0.8s ease, transform 0.8s ease;
    }

    .section.visible {
      opacity: 1;
      transform: translateY(0);
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }

    @keyframes gradientShift {
      0% {
        background-position: 0% 50%;
      }

      50% {
        background-position: 100% 50%;
      }

      100% {
        background-position: 0% 50%;
      }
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
  </style>
</head>

<body>
  <!-- Header -->
  <header>

    <div class="logo"> <img src="data:image/png;base64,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" width="250"
        height="150" alt="Company logo" class="logo"><a href=""></a></div>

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

  <!-- Hero Section -->
  <section class="hero section">
    <h2>Track Your Expenses Effortlessly</h2>
    <p>Manage your personal or business finances with smart categorization, automatic syncing, and real-time alerts.
      ExpenseTrack helps you stay in control and make informed decisions.</p>
  </section>

  <section id="mission" class="section">
    <h2>Our Mission</h2>
    <p style="text-align:center; max-width:700px; margin:0 auto; font-size:1.1rem; color:#444;">
      ExpenseTrack is built to empower individuals and SMEs with clarity, accountability, and control over their
      finances.
      We believe in transparency, security, and simplicity for every user.
    </p>
  </section>

  <!-- Impact Counters -->
  <section id="impact" class="section">
    <h2>Our Impact</h2>
    <div class="cards">
      <div class="card">
        <h3><span class="counter" data-target="500">0</span>+</h3>
        <p>SMEs Empowered</p>
        <div class="extra-info">Helping small businesses gain clarity and control over finances.</div>
      </div>
      <div class="card">
        <h3><span class="counter" data-target="1000">0</span>+</h3>
        <p>Reports Generated</p>
        <div class="extra-info">Instant summaries and insights for smarter decisions.</div>
      </div>
      <div class="card">
        <h3><span class="counter" data-target="20000">0</span>+</h3>
        <p>Transactions Synced</p>
        <div class="extra-info">Automatic imports from Bank & M-Pesa accounts.</div>
      </div>
    </div>
  </section>

  <section id="cta-banner" class="section" style="background:#004aad; color:#fff; text-align:center; padding:3rem;">
    <h2 style="color:#fff;">Ready to take control of your finances?</h2>
    <p>Join thousands of users who trust ExpenseTrack for smarter financial management.</p>
    <button onclick="window.location.href='sign_up.php'"
      style="margin-top:1rem; background:#fff; color:#004aad; padding:0.8rem 1.5rem; border:none; border-radius:4px; font-weight:bold; cursor:pointer; transition:transform 0.3s ease;">
      Get Started Today
    </button>
    <hr style="margin:2rem auto; width:50%; border-color:#ddd;">
    <p style="font-size:0.9rem; color:#eee;">No credit card required. Sign up in seconds.</p>

    <section id="trusted" class="section" style="background:#f9f9f9; text-align:center;">
      <h2>Trusted By Leading Institutions</h2>
      <p style="max-width:700px; margin:0 auto; font-size:1.1rem; color:#444;">
        ExpenseTrack partners with financial institutions and SMEs to deliver secure, reliable, and transparent
        financial management.
      </p>
      <div class="trusted-logos"
        style="display:flex; justify-content:center; gap:3rem; flex-wrap:wrap; margin-top:2rem;" color="#004aad">
        <img src="data:image/png;base64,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" alt="Bank Partner"
          class="logo">
        <img src="data:image/png;base64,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" alt="M-Pesa Partner"
          class="logo">
        <img src="data:image/png;base64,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" alt="SME Partner" class="logo">
        <img src="data:image/jpeg;base64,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" alt="Audit Partner" class="logo">
      </div>
    </section>

  </section>


  <!-- Features Grid -->
  <section id="features" class="section">
    <h2>Powerful Features</h2>
    <div class="cards">
      <div class="card">
        <h3>Bank & M-Pesa Sync</h3>
        <p>Connect accounts and sync transactions automatically.</p>
        <div class="extra-info">Seamless integration with multiple providers.</div>
      </div>
      <div class="card">
        <h3>Categorization</h3>
        <p>Smart AI categorizes expenses for clarity.</p>
        <div class="extra-info">Custom categories tailored to your needs.</div>
      </div>
      <div class="card">
        <h3>Analytics</h3>
        <p>Visualize spending trends with interactive charts.</p>
        <div class="extra-info">Forecast future expenses and savings goals.</div>
      </div>
      <div class="card">
        <h3>Security</h3>
        <p>Encrypted data and audit logs for peace of mind.</p>
        <div class="extra-info">Role-based access ensures compliance.</div>
      </div>
    </div>
  </section>

  <!-- Dashboard Preview -->
  <section id="dashboard" class="section">
    <h2>Your Dashboard at a Glance</h2>
    <div class="cards">
      <div class="card">
        <h3 id="expenses">Expenses</h3>
        <p>Track daily expenses with smart categorization.</p>
        <div class="extra-info">Budget alerts keep you on track.</div>
      </div>
      <div class="card">
        <h3 id="reports">Reports</h3>
        <p>Generate instant financial summaries and insights.</p>
        <div class="extra-info">Export in PDF or Excel formats.</div>
      </div>
      <div class="card">
        <h3 id="notifications">Notifications</h3>
        <p>Stay updated with real-time alerts and reminders.</p>
        <div class="extra-info">Customizable alerts for transactions.</div>
      </div>
    </div>
  </section>

  <!-- FULLSCREEN VIDEO TESTIMONIALS -->
  <section class="video-testimonials">
    <div class="video-wrapper">

      <!-- Two videos for crossfade -->
      <video class="bg-video active" autoplay muted playsinline></video>
      <video class="bg-video next" muted playsinline></video>

      <div class="overlay"></div>

      <!-- Glass Content -->
      <div class="testimonial-content">
        <p id="testimonialText"></p>
        <h4 id="testimonialAuthor"></h4>

        <div class="dots" id="dotsContainer"></div>
      </div>

    </div>
  </section>

  <!-- Purpose Section -->
  <section id="purpose" class="section">
    <h2>Why ExpenseTrack?</h2>
    <div class="cards">
      <div class="card">
        <h3>Empower SMEs</h3>
        <p>Designed to give small businesses clarity and control.</p>
        <div class="extra-info">Track invoices, payments, and cash flow with ease.</div>
      </div>
      <div class="card">
        <h3>Personal Finance</h3>
        <p>Manage your daily expenses and savings goals.</p>
        <div class="extra-info">Set budgets, monitor progress, and receive alerts.</div>
      </div>
      <div class="card">
        <h3>Regulatory Compliance</h3>
        <p>Built with transparency and accountability in mind.</p>
        <div class="extra-info">Audit logs and secure role-based access ensure compliance.</div>
      </div>
    </div>
  </section>

  <!-- FAQ Section -->

  <section id="faq" class="faq section">
    <h2>Frequently Asked Questions</h2>
    <div class="faq-container">
      <div class="faq-item"><button class="faq-question">How do I sync transactions? <span>+</span></button>
        <div class="faq-answer">
          <p>You can connect your Bank or M-Pesa account in settings. Transactions will sync automatically.</p>
        </div>
      </div>
      <div class="faq-item"><button class="faq-question">Is my data secure? <span>+</span></button>
        <div class="faq-answer">
          <p>Yes, we use encryption and audit logs to ensure your financial data is safe.</p>
        </div>
      </div>
      <div class="faq-item"><button class="faq-question">Can I export reports? <span>+</span></button>
        <div class="faq-answer">
          <p>Yes, you can export reports in PDF or Excel format directly from your dashboard.</p>
        </div>
      </div>
      <div class="faq-item"><button class="faq-question">Does ExpenseTrack support multiple currencies?
          <span>+</span></button>
        <div class="faq-answer">
          <p>Absolutely! You can set your preferred currency and switch anytime.</p>
        </div>
      </div>
    </div>
  </section>

  <section id="how-it-works" class="section">

  </section>



  <!-- Footer -->
  <footer class="footer">
        <div class="footer-container">

            <!-- Brand -->
            <div class="footer-brand">
                <h2>ExpenseTracker</h2>
                <p>Smart expense management for individuals and SMEs.
                    Secure, reliable, and built for growth.</p>
            </div>

            <!-- Quick Links -->
            <div class="footer-links">
                <h4>Quick Links</h4>
                <a href="#">Dashboard</a>
                <a href="#">Reports</a>
                <a href="#">Categories</a>
                <a href="#">Support</a>
            </div>

            <!-- Resources -->
            <div class="footer-links">
                <h4>Resources</h4>

                <div class="links">
                    <a href="security_trust.php">Security & Trust</a>
                    <a href="privacy_policy.html">Privacy Policy</a>
                    <a href="terms.html">Terms of Service</a>
                </div>

            </div>

            <!-- Contact -->
            <div class="footer-contact">
                <h4>Contact</h4>
                <p>Email: support@expensetracker.com</p>
                <p>Phone: +254 700 000 000</p>
                <p>Nairobi, Kenya</p>
            </div>

        </div>

        <div class="footer-bottom">
            <p>&copy;
                <?php echo date("Y"); ?> ExpenseTracker. All Rights Reserved.
            </p>
        </div>
    </footer>


  <!-- Scripts -->
  <script>
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
    window.onclick = function (event) {
      document.querySelectorAll('.modal').forEach(modal => {
        if (event.target === modal) modal.style.display = 'none';
      });
    }

    // Handle login with backend
    async function handleLogin(event) {
      event.preventDefault();
      const email = event.target.email.value;
      const password = event.target.password.value;

      try {
        const res = await fetch("http://localhost:5000/api/auth/login", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ email, password })
        });

        const data = await res.json();

        if (res.ok && data.message === "Login successful") {
          localStorage.setItem("token", data.token);
          localStorage.setItem("userRole", data.user.role);

          if (data.user.role === "Admin") {
            window.location.href = "admin.html";
          } else if (data.user.role === "Regulator") {
            window.location.href = "regulator.html";
          } else {
            window.location.href = "dashboard.html";
          }
        } else {
          document.getElementById("loginError").style.display = "block";
        }
      } catch (error) {
        console.error("Login error:", error);
        document.getElementById("loginError").style.display = "block";
      }
    }

    // FAQ toggle
    const faqItems = document.querySelectorAll(".faq-item");
    faqItems.forEach(item => {
      const question = item.querySelector(".faq-question");
      question.addEventListener("click", () => {
        item.classList.toggle("active");
      });
    });

    // Search bar dropdown
    const searchInput = document.getElementById("searchInput");
    const searchDropdown = document.getElementById("searchDropdown");

    const suggestions = {
      "Dashboard": "#dashboard",
      "Reports": "#reports",
      "Expenses": "#expenses",
      "Notifications": "#notifications",
      "Features": "#features",
      "FAQ": "#faq",
      "Impact": "#impact",
      "Purpose": "#purpose",
      "Contact": "contact.html",
      "Privacy Policy": "privacy_policy.html",
      "Security & Trust": "security_trust.html",
      "Terms of Service": "terms.html"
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

    // Section reveal on scroll
    const sections = document.querySelectorAll("section");
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
        }
      });
    }, { threshold: 0.2 });
    sections.forEach(section => observer.observe(section));

    // Nav menu scroll animation
    let lastScroll = 0;
    window.addEventListener("scroll", () => {
      const currentScroll = window.pageYOffset;
      const header = document.querySelector("header");
      if (currentScroll > lastScroll) {
        header.classList.remove("scrolled-up");
        header.classList.add("scrolled-down");
      } else {
        header.classList.remove("scrolled-down");
        header.classList.add("scrolled-up");
      }
      lastScroll = currentScroll;
    });

    // Trusted logos animation
    const logos = document.querySelectorAll(".trusted-logos .logo");
    const logoObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
        }
      });
    }, { threshold: 0.3 });
    logos.forEach(logo => logoObserver.observe(logo));


    // Animated counters
    const counters = document.querySelectorAll(".counter");
    const counterObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const counter = entry.target;
          const updateCount = () => {
            const target = +counter.getAttribute("data-target");
            const count = +counter.innerText;
            const increment = target / 200;
            if (count < target) {
              counter.innerText = Math.ceil(count + increment);
              setTimeout(updateCount, 20);
            } else {
              counter.innerText = target;
            }
          };
          updateCount();
          counterObserver.unobserve(counter);
        }
      });
    }, { threshold: 0.5 });
    counters.forEach(counter => counterObserver.observe(counter));
  </script>


  <script>

    const testimonials = [
      { video: "https://www.pexels.com/download/video/5981203/", text: "ExpenseTrack transformed how I manage my business finances!", author: "Jane, SME Owner" },
      { video: "https://media.istockphoto.com/id/2247216114/video/budgeting-app-user-has-large-debt-to-income-ratio.mp4?s=mp4-640x640-is&k=20&c=QD9WBpTfnErlQCxvK-pgs4V-0r5hsU7G2neBADOcTyg=", text: "The automatic syncing with M-Pesa saves me hours every week.", author: "David, Freelancer" },
      { video: "https://www.pexels.com/download/video/6964003/", text: "Tracking expenses has never been this simple.", author: "Sarah, Startup Founder" },
      { video: "https://www.pexels.com/download/video/7710745/", text: "Clean reports and powerful insights in seconds.", author: "Michael, Accountant" },
      { video: "https://www.pexels.com/download/video/5466768/", text: "The best financial tool for growing businesses.", author: "Grace, Retail Owner" }
    ];
    let current = 0;
    const videos = document.querySelectorAll(".bg-video");
    const text = document.getElementById("testimonialText");
    const author = document.getElementById("testimonialAuthor");
    const dotsContainer = document.getElementById("dotsContainer");

    /* Create dots */
    testimonials.forEach((_, index) => {
      const dot = document.createElement("span");
      dot.classList.add("dot");
      if (index === 0) dot.classList.add("active");
      dotsContainer.appendChild(dot);
    });

    const dots = document.querySelectorAll(".dot");

    function updateDots(index) {
      dots.forEach(dot => dot.classList.remove("active"));
      dots[index].classList.add("active");
    }

    function changeTestimonial() {
      const activeVideo = document.querySelector(".bg-video.active");
      const nextVideo = document.querySelector(".bg-video.next");

      current = (current + 1) % testimonials.length;

      nextVideo.src = testimonials[current].video;
      nextVideo.play();

      nextVideo.style.opacity = 1;
      activeVideo.style.opacity = 0;

      activeVideo.classList.remove("active");
      activeVideo.classList.add("next");
      nextVideo.classList.remove("next");
      nextVideo.classList.add("active");

      text.textContent = testimonials[current].text;
      author.textContent = "– " + testimonials[current].author;

      updateDots(current);
    }

    /* Initialize */
    videos[0].src = testimonials[0].video;
    videos[0].classList.add("active");
    videos[0].play();
    text.textContent = testimonials[0].text;
    author.textContent = "– " + testimonials[0].author;

    /* Auto Change Every 8 Seconds */
    setInterval(changeTestimonial, 8000);
  </script>

</body>

</html>