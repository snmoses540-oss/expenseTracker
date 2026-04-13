<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>About | ExpenseTrack</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Learn about ExpenseTrack's mission, vision, and secure expense tracking system.">

 <!-- Favicon --> 
 <link rel="icon" type="image/png" href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif"> 

 <!-- You can also add multiple sizes for better device support --> 
 <link rel="apple-touch-icon" sizes="180x180" href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">
  <link rel="icon" type="image/png" sizes="32x32" href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif"> 
 <link rel="icon" type="image/png" sizes="16x16" href="E:\Android\IS Project\expense_tracker\images\favicon\favicon.avif">
<style>

/* ================= ROOT ================= */
:root{
  --primary:#004aad;
  --primary-light:#0078d7;
  --radius:12px;
}

html{scroll-behavior:smooth;}

body{
  font-family:"Segoe UI", Arial, sans-serif;
  margin:0;
  line-height:1.6;
  background:linear-gradient(-45deg,#eef3ff,#f5f7fb,#e6edff,#f9fbff);
  background-size:400% 400%;
  animation:gradientMove 12s ease infinite;
  color:#1a1a1a;
  overflow-x:hidden;
}

@keyframes gradientMove{
  0%{background-position:0% 50%;}
  50%{background-position:100% 50%;}
  100%{background-position:0% 50%;}
}

/* ================= SCROLL PROGRESS ================= */
.scroll-progress{
  position:fixed;
  top:0;
  left:0;
  height:4px;
  width:0%;
  background:linear-gradient(90deg,#004aad,#0078d7,#00c6ff);
  z-index:2000;
}

/* ================= FLOATING BLOBS ================= */
.blob{
  position:fixed;
  width:400px;
  height:400px;
  border-radius:50%;
  filter:blur(120px);
  opacity:0.4;
  z-index:-1;
  animation:float 18s ease-in-out infinite alternate;
}
.blob1{background:linear-gradient(45deg,#004aad,#0078d7);top:-100px;left:-100px;}
.blob2{background:linear-gradient(45deg,#0078d7,#00c6ff);bottom:-100px;right:-100px;animation-delay:4s;}
@keyframes float{from{transform:translate(0,0);}to{transform:translate(60px,40px);}}

 /* ================= HEADER / NAV ================= */

header{
  background:#fff;
  border-bottom:1px solid #ddd;
  padding:1rem 2rem;
  display:flex;
  justify-content:space-between;
  align-items:center;
  position:sticky;
  top:0;
  z-index:1000;
  transition: all 0.6s ease;
}

/* Logo */
.logo a{
  text-decoration:none;
  font-size:1.5rem;
  font-weight:bold;
  color:#004aad;
  transition:color 0.3s ease, transform 0.3s ease;
}

.logo a:hover{
  color:#0078d7;
  transform:scale(1.05);
}

/* Nav Layout */
nav{
  display:flex;
  gap:1.5rem;
  align-items:center;
  flex-wrap:wrap;
}

/* Nav Links */
nav a{
  color:#333;
  text-decoration:none;
  font-weight:500;
  position:relative;
  transition:color 0.3s ease, transform 0.3s ease, background 0.4s ease;
  text-align:center;
  padding:0.3rem 0.6rem;
  border-radius:4px;
}

/* Underline Animation */
nav a::after{
  content:"";
  position:absolute;
  width:0;
  height:2px;
  bottom:-4px;
  left:0;
  background-color:#004aad;
  transition:width 0.3s ease;
}

/* Hover Effects */
nav a:hover{
  color:#0078d7;
  transform:scale(1.1);
  background:linear-gradient(90deg,#eef9f0,#ffffff);
}

nav a:hover::after{
  width:100%;
}

/* Scroll Animation Classes */
header.scrolled-down{
  animation:slideDown 0.6s ease forwards;
}

header.scrolled-up{
  animation:slideUp 0.6s ease forwards;
}

@keyframes slideDown{
  from{transform:translateY(-20px); opacity:0.9;}
  to{transform:translateY(0); opacity:1;}
}

@keyframes slideUp{
  from{transform:translateY(20px); opacity:0.9;}
  to{transform:translateY(0); opacity:1;}
}

/* Optional: Glass effect when scrolling */
header.active-scroll{
  backdrop-filter:blur(10px);
  background:rgba(255,255,255,0.9);
  box-shadow:0 10px 30px rgba(0,0,0,0.05);
}

/* ================= HEADER LAYOUT ================= */

header{
  background:#fff;
  border-bottom:1px solid #ddd;
  padding:1.2rem 2rem;
  display:grid;
  grid-template-columns:auto 1fr auto;
  align-items:center;
  position:sticky;
  top:0;
  z-index:1000;
  transition:all 0.4s ease;
}

/* Shrink effect */
header.shrink{
  padding:0.6rem 2rem;
  box-shadow:0 8px 20px rgba(0,0,0,0.05);
}

/* Logo */
.logo a{
  text-decoration:none;
  font-size:1.6rem;
  font-weight:bold;
  color:#004aad;
  transition:all 0.3s ease;
}

header.shrink .logo a{
  font-size:1.3rem;
}

/* NAV */
nav{
  display:flex;
  justify-content:center;
  gap:1.5rem;
  transition:all 0.4s ease;
}

nav a{
  text-decoration:none;
  color:#333;
  font-weight:500;
  position:relative;
  padding:0.4rem 0.8rem;
  border-radius:6px;
  transition:all 0.3s ease;
}

nav a:hover{
  color:#0078d7;
  transform:scale(1.08);
  background:linear-gradient(90deg,#eef9f0,#ffffff);
}

/* ================= HAMBURGER ================= */

.hamburger{
  display:none;
  flex-direction:column;
  gap:6px;
  cursor:pointer;
}

.hamburger span{
  width:25px;
  height:3px;
  background:#004aad;
  border-radius:3px;
  transition:all 0.4s ease;
}

/* Animate to X */
.hamburger.active span:nth-child(1){
  transform:rotate(45deg) translate(5px,5px);
}
.hamburger.active span:nth-child(2){
  opacity:0;
}
.hamburger.active span:nth-child(3){
  transform:rotate(-45deg) translate(6px,-6px);
}

/* ================= MOBILE ================= */

@media(max-width:768px){

  header{
    grid-template-columns:auto auto;
  }

  nav{
    position:absolute;
    top:100%;
    left:0;
    width:100%;
    background:#fff;
    flex-direction:column;
    align-items:center;
    gap:1.2rem;
    padding:1.5rem 0;
    transform:translateY(-20px);
    opacity:0;
    pointer-events:none;
    transition:all 0.4s ease;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
  }

  nav.active{
    transform:translateY(0);
    opacity:1;
    pointer-events:auto;
  }

  .hamburger{
    display:flex;
  }
}

/* ================= SEARCH ================= */
.search-container{position:relative;}
.search-input{
  padding:0.5rem 1rem;
  border-radius:25px;
  border:1px solid #ccc;
  outline:none;
  width:200px;
}
.search-results{
  position:absolute;
  top:110%;
  left:0;
  width:100%;
  background:#fff;
  border-radius:12px;
  box-shadow:0 10px 30px rgba(0,0,0,0.1);
  display:none;
}
.search-results a{display:block;padding:0.8rem 1rem;text-decoration:none;color:#333;}
.search-results a:hover{background:#f2f6ff;color:var(--primary);}

/* ================= HERO ================= */
.hero{
  text-align:center;
  padding:6rem 2rem;
  background:linear-gradient(135deg,var(--primary),var(--primary-light));
  color:#fff;
  position:relative;
  overflow:hidden;
}
.hero h1,.hero p{opacity:0;transform:translateY(40px);transition:all 1s ease;}
.hero.show h1{opacity:1;transform:translateY(0);}
.hero.show p{opacity:1;transform:translateY(0);transition-delay:0.3s;}

/* ================= CONTAINER ================= */
.container{max-width:1200px;margin:auto;padding:4rem 2rem;}

/* ================= SECTIONS & CARDS ================= */
.statement-section,.card{
  background:#fff;
  border-radius:var(--radius);
  padding:2rem;
  margin-bottom:2rem;
  box-shadow:0 6px 20px rgba(0,0,0,0.05);
  opacity:0;
  transform:translateY(60px);
  transition:all 0.8s ease;
}
.statement-section:hover,.card:hover{
  transform:translateY(-10px) scale(1.02);
  box-shadow:0 20px 40px rgba(0,74,173,0.15);
}
.show{opacity:1;transform:translateY(0);}

.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:2rem;}

/* ================= PREMIUM FOOTER ================= */

footer{
  background:#004aad;
  border-top:1px solid #ddd;
  padding:3rem 2rem;
  text-align:center;
  font-size:0.95rem;
  color:#fff;
  position:relative;
  overflow:hidden;
  animation:footerFade 1s ease forwards;
}

/* Soft floating light */
footer::before{
  content:"";
  position:absolute;
  width:350px;
  height:350px;
  background:radial-gradient(circle,rgba(255,255,255,0.12),transparent 70%);
  top:-120px;
  left:-120px;
  animation:footerFloat 12s ease-in-out infinite alternate;
}

@keyframes footerFloat{
  from{transform:translate(0,0);}
  to{transform:translate(80px,60px);}
}

@keyframes footerFade{
  from{opacity:0; transform:translateY(40px);}
  to{opacity:1; transform:translateY(0);}
}

/* Links Container */
footer .links{
  display:flex;
  justify-content:center;
  gap:2rem;
  margin-bottom:1.5rem;
  flex-wrap:wrap;
}

/* Footer Links */
footer a{
  color:#fff;
  text-decoration:none;
  position:relative;
  padding:8px 18px;
  border-radius:30px;
  transition:all 0.4s ease;
  overflow:hidden;
}

/* Animated underline glow */
footer a::after{
  content:"";
  position:absolute;
  left:50%;
  bottom:4px;
  width:0%;
  height:2px;
  background:#00c6ff;
  transition:all 0.4s ease;
  transform:translateX(-50%);
}

footer a:hover::after{
  width:60%;
}

/* Hover effects */
footer a:hover{
  color:#0078d7;
  background:rgba(255,255,255,0.08);
  transform:translateY(-4px) scale(1.05);
  box-shadow:0 10px 25px rgba(0,0,0,0.2);
}

/* Paragraph animation */
footer p{
  transition:all 0.4s ease;
}

footer p:hover{
  letter-spacing:1.5px;
  opacity:0.9;
}

/* Horizontal line animation */
footer hr{
  transition:all 0.5s ease;
}

footer:hover hr{
  width:60%;
  opacity:0.4;
}
@keyframes borderMove{0%{background-position:0% 50%;}100%{background-position:200% 50%;}}

/* ================= CURSOR GLOW ================= */
.cursor-glow{
  position:fixed;
  width:200px;
  height:200px;
  background:radial-gradient(circle,rgba(0,120,215,0.25) 0%,transparent 70%);
  border-radius:50%;
  pointer-events:none;
  transform:translate(-50%,-50%);
  z-index:999;
}

/* ================= RESPONSIVE ================= */
@media(max-width:768px){
  nav{flex-direction:column;align-items:flex-start;}
  .search-input{width:100%;}
}

</style>
</head>
<body>

<div class="scroll-progress"></div>
<div class="blob blob1"></div>
<div class="blob blob2"></div>
<div class="cursor-glow"></div>

<header>
  
  <div class="logo">
    <a href="#"><div class="logo"> <img src="data:image/png;base64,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" width="250" height="150" alt="Company logo" class="logo"><a href=""></a></div></a>
  </div>

  <!-- Hamburger -->
  <div class="hamburger" id="hamburger">
    <span></span>
    <span></span>
    <span></span>
  </div>

  <nav id="navMenu">
   <a href="home.php">Home</a>
      <a href="about.php">About</a>
      <a href="features.php">Features</a>
      <a href="pricing.php">Pricing</a>
      <a href="explore.php">Explore</a>
      <a href="language_currency.php">Language & Currency</a>
      <a href="help.php">Help Center</a>
      
    <div class="search-container">
      <input type="text" class="search-input" id="searchInput" placeholder="Search...">
      <div class="search-results" id="searchResults"></div>
    </div>
  </nav>
</header>

<section class="hero">
  <h1>Financial Clarity Starts Here</h1>
  <p>Secure, intelligent expense tracking for modern businesses.</p>
</section>

<section class="container">
  <div class="statement-section" id="mission">
    <h2>Our Mission</h2>
    <p>Empowering financial transparency and control.</p>
  </div>

  <div class="statement-section" id="vision">
    <h2>Our Vision</h2>
    <p>Becoming the trusted infrastructure for global financial clarity.</p>
  </div>

  <!-- Who We Are -->
<div class="statement-section" id="who-we-are">
  <h2>Who We Are</h2>
  <p>
    ExpenseTrack is a modern financial management platform built to simplify
    expense tracking for individuals, startups, and growing enterprises.
    We combine intelligent automation, secure architecture, and intuitive
    design to deliver clarity in every transaction.
  </p>
  <p>
    Our team focuses on building scalable systems that adapt to business growth,
    ensuring that financial data remains accurate, accessible, and protected.
  </p>
</div>

<!-- Our Core Values -->
<div class="statement-section" id="core-values">
  <h2>Our Core Values</h2>

  <div class="grid">
    <div class="card">
      <h3>Transparency</h3>
      <p>Clear financial insights that eliminate guesswork and hidden costs.</p>
    </div>

    <div class="card">
      <h3>Security</h3>
      <p>Enterprise-grade encryption and authentication protocols to protect sensitive data.</p>
    </div>

    <div class="card">
      <h3>Innovation</h3>
      <p>Continuous improvements powered by analytics and automation.</p>
    </div>

    <div class="card">
      <h3>Reliability</h3>
      <p>Stable infrastructure designed for performance and uptime.</p>
    </div>
  </div>
</div>

<!-- Why Choose Us -->
<div class="statement-section" id="why-choose-us">
  <h2>Why Choose ExpenseTrack?</h2>
  <ul style="line-height:1.8;">
    <li>✔ Real-time expense logging and categorization</li>
    <li>✔ Automated financial reporting</li>
    <li>✔ Secure user authentication and data encryption</li>
    <li>✔ Scalable architecture for growing businesses</li>
    <li>✔ User-friendly dashboard interface</li>
  </ul>
</div>

<!-- Technology & Architecture -->
<div class="statement-section" id="technology">
  <h2>Technology & Architecture</h2>
  <p>
    ExpenseTrack is built using modern web technologies to ensure speed,
    responsiveness, and scalability. Our system integrates secure
    authentication mechanisms, structured database design, and optimized
    front-end performance to deliver a seamless user experience.
  </p>
  <p>
    We emphasize modular architecture, ensuring that each component
    — from expense logging to reporting dashboards —
    operates efficiently and independently.
  </p>
</div>

<!-- Future Roadmap -->
<div class="statement-section" id="roadmap">
  <h2>Future Roadmap</h2>
  <p>
    We are continuously evolving. Upcoming features include:
  </p>
  <ul style="line-height:1.8;">
    <li>• AI-powered spending insights</li>
    <li>• Multi-currency support</li>
    <li>• Advanced budgeting tools</li>
    <li>• Mobile application integration</li>
    <li>• Team-based expense approval workflows</li>
  </ul>
</div>
  <h2 style="color:#004aad;">Expense Tracking System Overview</h2>

  <div class="grid">
    <div class="card" id="real-time">
      <h3>Real-Time Logging</h3>
      <p>Instant transaction tracking and categorized entries.</p>
    </div>
    <div class="card" id="security">
      <h3>Enterprise Security</h3>
      <p>Encrypted storage and JWT authentication.</p>
    </div>
    <div class="card" id="reporting">
      <h3>Advanced Reporting</h3>
      <p>Automated reports and analytics dashboard.</p>
    </div>
  </div>
</section>

<!-- Footer -->
<footer>

  <section id="purpose-highlights" class="section">
  </section>

  <hr style="margin:2rem auto; width:100%; border-color:#ddd; opacity:0.2;">

  <div class="links">
    <a href="security_trust.html">Security & Trust</a>
    <a href="privacy_policy.html">Privacy Policy</a>
    <a href="terms.html">Terms of Service</a>
  </div>

  <p>&copy; 2026 ExpenseTrack. All rights reserved.</p>

</footer>

<script>

/* Scroll Progress */
window.addEventListener("scroll", () => {
  const scrollTop = window.scrollY;
  const docHeight = document.body.scrollHeight - window.innerHeight;
  const scrollPercent = (scrollTop / docHeight) * 100;
  document.querySelector(".scroll-progress").style.width = scrollPercent + "%";
});


/* Hero Load */
window.addEventListener("load",()=>{
  document.querySelector(".hero").classList.add("show");
});

/* HEADER SCROLL DIRECTION ANIMATION */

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

  if (currentScroll > 50) {
    header.classList.add("active-scroll");
  } else {
    header.classList.remove("active-scroll");
  }

  lastScroll = currentScroll;
});

/* HEADER SHRINK ON SCROLL */

window.addEventListener("scroll", function(){
  const header = document.querySelector("header");
  if(window.scrollY > 60){
    header.classList.add("shrink");
  } else {
    header.classList.remove("shrink");
  }
});

/* HAMBURGER TOGGLE */

const hamburger = document.getElementById("hamburger");
const navMenu = document.getElementById("navMenu");

hamburger.addEventListener("click", function(){
  hamburger.classList.toggle("active");
  navMenu.classList.toggle("active");
});

/* Stagger Reveal */
const revealElements=document.querySelectorAll(".statement-section,.card");
function revealOnScroll(){
  const triggerBottom=window.innerHeight*0.85;
  revealElements.forEach((el,index)=>{
    if(el.getBoundingClientRect().top<triggerBottom){
      setTimeout(()=>{el.classList.add("show");},index*150);
    }
  });
}
window.addEventListener("scroll",revealOnScroll);
window.addEventListener("load",revealOnScroll);

</script>

</body>
</html>