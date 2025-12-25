<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Result Management System</title>
  <link rel="icon" href="logo.png">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
      color: white;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow-x: hidden;
    }

    /* Background image + overlay */
    body::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: url('picture.jfif') no-repeat center center/cover;
      filter: blur(6px);
      z-index: -2;
    }

    body::after {
      content: '';
      position: absolute;
      top:0; left:0; right:0; bottom:0;
      background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,0,0,0.6));
      z-index: -1;
    }

    /* Header */
    header {
      text-align: center;
      padding-top: 50px;
      z-index: 1;
      position: relative;
    }
    h1 {
      font-size: 3.9rem;
      margin-bottom: 15px;
      text-shadow: 0 4px 15px rgba(0,0,0,0.8);
      animation: fadeSlide 1s ease-out;
    }
    .tagline {
      font-size: 1.5rem;
      margin-bottom: 30px;
      font-weight: 500;
      animation: fadeSlide 1.3s ease-out;
    }

    /* Navigation */
    .nav {
      animation: fadeSlide 1.6s ease-out;
    }
    .nav a {
      color: white;
      text-decoration: none;
      margin: 0 40px;
      font-size: 1.25rem;
      font-weight: 500;
      position: relative;
      transition: 0.3s;
    }
    .nav a:hover {
      color: #00d4ff;
      text-shadow: 0 0 20px rgba(0,212,255,0.8);
    }
    .nav a::after {
      content: '';
      position: absolute;
      width: 0%;
      height: 2px;
      background: #00d4ff;
      left:0; bottom: -5px;
      transition: 0.3s;
    }
    .nav a:hover::after { width: 100%; }

    /* Main roles */
    main {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 1;
    }
    .roles {
      display: flex;
      gap: 45px;
      flex-wrap: wrap;
    }

    .role-btn {
      padding: 16px 48px;
      font-size: 1.5rem;
      font-weight: 600;
      background: rgba(255, 255, 255, 0.14);
      backdrop-filter: blur(15px);
      border: 2px solid rgba(255, 255, 255, 0.35);
      border-radius: 50px;
      color: white;
      cursor: pointer;
      min-width: 190px;
      transition: all 0.4s ease, transform 0.3s ease;
      text-decoration: none;
      animation: float 3s ease-in-out infinite;
    }
    .role-btn:hover {
      background: linear-gradient(45deg, #00d4ff, #007bff);
      box-shadow: 0 15px 40px rgba(0,212,255,0.4);
      transform: translateY(-5px) scale(1.05);
    }

    /* Admin button */
    .admin-btn-corner {
      position: absolute;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      font-size: 1rem;
      background: rgba(255,179,0,0.3);
      border: 2px solid rgba(255,179,0,0.6);
      border-radius: 10px;
      color: white;
      text-decoration: none;
      z-index: 10;
      transition: all 0.3s ease;
    }
    .admin-btn-corner:hover {
      background: rgba(255,179,0,0.6);
      transform: translateY(-3px);
    }

    /* Footer */
    .footer {
      padding: 25px 0 15px;
      background: linear-gradient(to top, rgba(0,0,0,0.25), rgba(0,0,0,0.5));
      backdrop-filter: blur(4px);
      border-top: 2px solid rgba(255, 255, 255, 0.9);
      border-bottom: 2px solid rgba(255, 255, 255, 0.9);
      width: 100%;
      margin: 20px 0 10px 0;
      box-shadow: 0 0 18px rgba(255, 255, 255, 0.35);
      z-index:1;
    }

    .footer-container {
      width: 85%;
      margin: auto;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
    }

    .footer-section {
      width: 23%;
      min-width: 230px;
      color: white;
    }

    .footer-section h3 {
      margin-bottom: 15px;
      color: #ffb300;
    }

    .footer-section ul {
      list-style: none;
      padding: 0;
    }

    .footer-section ul li {
      margin-bottom: 8px;
    }

    .footer-section ul li a {
      color: white;
      text-decoration: none;
      transition: 0.3s;
    }

    .footer-section ul li a:hover {
      color: #ffb300;
    }

    .footer-logo {
      width: 120px;
      height: 100px;
      margin-bottom: 10px;
      transition: transform 0.4s ease, filter 0.4s ease;
      cursor: pointer;
    }
    .footer-logo:hover {
      transform: scale(1.2) rotate(10deg);
      filter: drop-shadow(0 4px 10px rgba(255, 179, 0, 0.7));
    }

    .footer-text {
      line-height: 1.5;
      color: white;
    }

    .newsletter-box {
      display: flex;
      margin-top: 8px;
    }

    .newsletter-box input {
      padding: 8px;
      border: none;
      outline: none;
      width: 160px;
    }

    .newsletter-box button {
      padding: 8px 12px;
      background: #ffb300;
      border: none;
      cursor: pointer;
      transition: 0.3s;
    }
    .newsletter-box button:hover {
      background: linear-gradient(45deg, #ffb300, #ff6a00);
      color: white;
    }

    .social-icons i {
      font-size: 20px;
      margin-right: 10px;
      margin-top: 10px;
      cursor: pointer;
      transition: 0.3s;
      background: linear-gradient(45deg, #2f05da, #f0ebe8);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .social-icons i:hover {
      transform: scale(1.3);
      background: linear-gradient(45deg, #ff6a00, #ffb300);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .footer-bottom {
      text-align: center;
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #444;
      color: #ffb300;
    }

    /* Animations */
    @keyframes fadeSlide {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes float {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-6px); }
    }

    @media (max-width: 768px) {
      h1 { font-size: 2.7rem; }
      .tagline { font-size: 1.3rem; }
      .nav a { margin: 0 20px; font-size: 1.1rem; }
      .roles { gap: 25px; flex-direction: column; align-items: center; }
      .role-btn { padding: 15px 40px; font-size: 1.4rem; }
    }
  </style>
</head>
<body>

  <!-- Admin Corner Button -->
  <a href="adminlogin.php" class="admin-btn-corner">Admin</a>

  <header>
    <h1>Welcome to Result Management System</h1>
    <p class="tagline">Easily manage and access academic results </p>
    <nav class="nav">
      <a href="index.php">Home</a>
      <a href="about.html">About</a>
      <a href="contact.html">Contact</a>
    </nav>
  </header>

  <main>
    <div class="roles">
      <a href="teacherlogin.php" class="role-btn">Teacher</a>
      <a href="studentlogin.php" class="role-btn">Student</a>
    </div>
  </main>

  <footer class="footer">
    <div class="footer-container">

      <!-- Logo + About -->
      <div class="footer-section">
        <img src="logo.png" class="footer-logo" alt="RMS Logo">
        <p class="footer-text">
          Accurate results. Your trusted Result Management System.
        </p>
      </div>

      <!-- Location -->
      <div class="footer-section">
        <h3>Location</h3>
        <p>Putalisadak, Kathmandu</p>
        <p>Bagmati Province, Nepal</p>
        <p>Email: resultms@gmail.com</p>
        <p>Phone: +977-9800000000</p>
      </div>

      <!-- Links -->
      <div class="footer-section">
        <h3>Links</h3>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="about.html">About</a></li>
          <li><a href="contact.html">Contact</a></li>
        </ul>
      </div>

      <!-- Newsletter -->
      <div class="footer-section">
        <h3>Newsletter</h3>
        <div class="newsletter-box">
          <input type="email" placeholder="Enter your email">
          <button>→</button>
        </div>
        <div class="social-icons">
          <i class="fab fa-facebook"></i>
          <i class="fab fa-instagram"></i>
          <i class="fab fa-twitter"></i>
        </div>
      </div>

    </div>

    <div class="footer-bottom">
      © 2025 Result Management System | All Rights Reserved.
    </div>
  </footer>

  <script>
    // Redirect to admin login if URL contains /admin
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.has("admin")){
        window.location.href = "adminlogin.html";
    }
  </script>

</body>
</html>
