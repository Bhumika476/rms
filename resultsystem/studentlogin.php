<?php
session_start();
require "db_connect.php";
require "functions.php"; // for logActivity()

$error = '';
$success = '';

// Allowed faculties
$allowed_faculties = ['Science', 'Computer Science'];

// ===== Handle Registration =====
if (isset($_POST['register'])) {

    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? ''); // plain text
    $gender   = $_POST['gender'] ?? 'prefer_not_to_say';
    $faculty  = $_POST['faculty'] ?? '';
    $class    = $_POST['class'] ?? '';
    $section  = $_POST['section'] ?? '';

    // ===== Validation =====
    if (empty($name) || empty($username) || empty($phone) || empty($email) || empty($password) || empty($faculty) || empty($class) || empty($section)) {
        $error = "All required fields must be filled!";
    } elseif (!in_array($faculty, $allowed_faculties)) {
        $error = "Invalid faculty selected!";
    } else {

        // Check if username exists
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() > 0) {
            $error = "Username already exists!";
        } else {

            // ===== Get next roll number for this faculty + class + section =====
            $stmt_roll = $pdo->prepare("SELECT IFNULL(MAX(roll), 0) AS max_roll FROM students WHERE faculty = ? AND class = ? AND section = ?");
            $stmt_roll->execute([$faculty, $class, $section]);
            $row = $stmt_roll->fetch(PDO::FETCH_ASSOC);
            $new_roll = $row['max_roll'] + 1;

            // ===== Insert new student =====
            $stmt = $pdo->prepare("
                INSERT INTO students
                (username, password, name, email, phone, gender, faculty, class, section, roll, reg_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $username,
                $password,
                $name,
                $email,
                $phone,
                $gender,
                $faculty,
                $class,
                $section,
                $new_roll
            ]);

            $new_student_id = $pdo->lastInsertId();

            // ===== Log activity =====
            logActivity(
                'student',
                $new_student_id,
                "New student registered: $name | Faculty: $faculty | Class: $class | Section: $section"
            );

            $success = "Registration successful! Please login.";
        }
    }
}

// ===== Handle Login =====
if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = "Please enter username and password!";
    } else {

        $stmt = $pdo->prepare("SELECT * FROM students WHERE username = ?");
        $stmt->execute([$username]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student && $student['password'] === $password) {

            // Set session
            $_SESSION['user_type'] = 'student';
            $_SESSION['user_id']   = $student['student_id'];
            $_SESSION['username']  = $student['username'];
            $_SESSION['name']      = $student['name'];
            $_SESSION['faculty']   = $student['faculty'];
            $_SESSION['class']     = $student['class'];
            $_SESSION['section']   = $student['section'];

            // Log activity
            logActivity('student', $student['student_id'], "Student logged in");

            header("Location: student_dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password!";
        }
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RMS Login</title>
<link rel="icon" href="logo.png">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet"/>
<!-- <link rel="stylesheet" href="login.css"/> -->
 <style>
    *{
    margin: 0px;
    padding: 0px;
    box-sizing: border-box;
    font-family:'poppins',sans-serif;
}
body{
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
   background-color: rgb(202, 192, 169);
}



.background-animated {
    position: absolute;
    top: 35px;
    width: 100%;
    text-align: center;
}

/* Floating Logo & Titles */
.background-animated {
    position: absolute;
    top: 35px;
    width: 100%;
    text-align: center;
    z-index: 2;
}

.side-logo-img {
    position: absolute;
    top: 50px;       /* space from top of container */
    left: 30px;      /* space from left of container */
    width: 200px;
    height: 200px;
    animation: floatUpDown 3s ease-in-out infinite;
}


.bg-title {
    font-size: 36px;
    font-weight: 800;
   background: linear-gradient(180deg, #f7b26a, #f16a1b, #f9a35c);
    background-size: 200% 100%;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: floatUpDown 2s ease-in-out infinite, gradientMove 4s ease-in-out infinite;
}

.bg-text {
    font-size: 16px;
    font-weight: 700;
    color: #6b0000;
    margin-top: 5px;
    animation: floatUpDown 3s ease-in-out infinite alternate;
}

@keyframes floatUpDown {
    0% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
    100% { transform: translateY(0px); }
}

@keyframes gradientMove {
    0% { background-position:0% 50%; }
    50% { background-position:100% 50%; }
    100% { background-position:0% 50%; }
}


.container{

    animation: boxCome 1.7s ease-out;
    position: relative;
    width: 890px;
    height: 670px;
    background-color: white;
    border-radius: 30px;
    box-shadow: 0 0 30px rgb(50, 47, 47);
    margin: 20px;
     overflow: hidden; 
     top: 50px;
     
}
/* Smooth box appear */
@keyframes boxCome {
    from { opacity: 0; transform: scale(0.7) translateY(40px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.form-box{
    position: absolute;
    width: 50%;
    right: 0;
    height: 100%;
    background-color: white;
    display: flex;
    align-items: center;
    color: #333;
    text-align: center;
    padding: 40px ;
    z-index: 1;
    transition: .6s ease-in-out 1.2s, visibility 0s 1s;
}
.container.active .form-box{
    right: 50%;
}
.form-box.register{
    visibility: hidden;
}
.container.active .form-box.register{
    visibility: visible;
}
.input-box select {
  width: 100%;
  padding: 13px 50px 13px 20px;
  background: #eee;
  border-radius: 8px;
  border: none;
   outline: none; 
  font-size: 14px;
  color: #333;
  font-weight: 500;
  appearance: none;
   -webkit-appearance: none;
  -moz-appearance: none; 
}

.input-box select:invalid {
  color: #888;
}

.input-box select option {
  color: #000;
  background-color: #fff;
}

.input-box select:focus {
  box-shadow: 0 0 5px #7494ec;
}

form{
   width: 100%;
}
container h1{
    font-size: 30px;
    margin: -10px 0;
}
.input-box {
    position: relative;
    margin: 30px 0;
}

.input-box input {
    width: 94%;
    padding: 13px 50px 13px 20px;
    background: #eee;
    border-radius: 8px;
    margin: 1px;
    border: none;
    outline: none;
    font-size: 14px;
    color: #333;
    font-weight: 500; /* Adjusted from 450 */
}

.input-box input::placeholder {
    color: #888;
    font-weight: 400;
}

.input-box i {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 20px;
    color: crimson;
}

.forget-link{
     margin: -15px 0 15px;
}
.forget-link a{
    font-size: 14.5px;
    color: black;
    text-decoration: none;
}
.btn{
width: 100%;
height: 48px;
background: #7494ec;
border-radius: 8px;
box-shadow: 0 0 10px rgb(47, 7, 84);
border: none;
cursor: pointer;
font-size: 16px;
color: #eee;
font-weight: 600;
}
.container p{
    font-size: 14.5px;
    margin: 15px 0;
}

.social-icons{
    display: flex;
    justify-content: center;
}
.social-icons a{
    display:inline-flex;
    padding: 10px;
    border: 2px solid burlywood;
    border-radius: 8px;
    font-size: 24px;
    text-decoration: none;
    margin: 18px;
    padding-bottom: 18px;

}
.toggle-box{
    position: absolute;
    width: 100%;
    height: 100%;
}
.toggle-box::before{
    content: '';
    position: absolute;
    left: -250%;
    width: 300%;
    height: 100%;
    background-color: #7494ec; 
    
    z-index: 2;
    border-radius: 150px;
    transition: 1.8s ease-in-out;
}
.container.active .toggle-box::before{
    left: 50%;

}
.toggle-panel{
    position: absolute;
    width: 50%;
    height: 100%;
    color: #fff; 
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 2;
    transition-delay: .6s;

}
.toggle-panel.toggle-left{
    left: 0;
    transition-delay: 1.2s;
}
.container.active .toggle-panel.toggle-left{
    left: -50%;
    transition-delay: .6s;
}
.toggle-panel.toggle-right{
    right: -50%;
    transition-delay: .6s;
}

.container.active .toggle-panel.toggle-right{
    right: 0;
    transition-delay: 1.2s;
}
.toggle-panel p{
margin-bottom: 20px;
}
.toggle-panel .btn{
    width: 160px;
    height: 46px;
    background: transparent;
    border: 2px solid white;
    box-shadow:none;

}

@media screen and (max-width: 650px) {
    .container{
        height: calc(100vh -40px);
    }
    .form-box {
        bottom: 0;
        width: 100%;
        height: 70%;
    }

    .container.active .form-box{
        right: 0;
        top: 30%;
    }
    .toggle-box::before{
        left: 0;
        top: -270%;
        width: 100%;
        height: 300%;
        border-radius: 20vw;
    }
    .container.active .toggle-box::before{
        left: 0;
        top:70%;
    }
    .toggle-panel{
        width: 100%;
        height: 30%;
    }
    .toggle-panel.toggle-left{
        top: 0;
    }
    .container.active .toggle-panel.toggle-left{
        left: 0;
        top: -30%;
    }
    .toggle-panel.toggle-right{
        right: 0;
        bottom: -30%;
    }
    .container.active .toggle-panel.toggle-right{
        bottom: 0;
    }
}

@media screen and (max-width: 400px){
.form-box{
    padding: 20px;
}
.toggle-panel h1{
    font-size: 30px;
}
}
/* Make Faculty, Class, Section in one line */
.input-row {
  display: flex;
  gap: 10px; /* space between selects */
}

.input-row .input-box {
  flex: 1; /* all three boxes take equal width */
}

 </style>
</head>
<body>

<img src="pictures.png" alt="Portal Logo" class="side-logo-img">

<div class="background-animated">
    <h2 class="bg-title">RMS Portal</h2>
    <p class="bg-text">Smart • Secure • Fast</p>
</div>

<div class="container">

  <!-- Login Form -->
  <div class="form-box login">
    <form method="post">
      <h1>Login</h1>
      
      <!-- Display error -->
      <?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<!-- Display success -->
    <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
      <div class="input-box">
        <input type="text" name="username" placeholder="Username" required />
        <i class='bx bxs-user'></i>
      </div>
      
      <div class="input-box">
        <input type="password" name="password" placeholder="Password" required />
        <i class='bx bxs-lock-alt'></i>
      </div>
      
      <div class="forget-link">
        <a href="#">Forget Password</a>
      </div>
      
      <button type="submit" name="login" class="btn">Login</button>
      <p>or login with social platform</p>
      <div class="social-icons">
          <!-- Google (optional) -->
<a href="https://www.google.com" target="_blank"><i class="bx bxl-google"></i></a>

<!-- Facebook -->
<a href="https://www.facebook.com/BhumikaRegmi" target="_blank"><i class="bx bxl-facebook"></i></a>

<!-- GitHub -->
<a href="https://github.com/Bhumika476" target="_blank"><i class="bx bxl-github"></i></a>

      </div>
    </form>
  </div>
<!-- Register Form -->
<div class="form-box register">
  <form method="post"> <!-- removed action="register.php" -->
    <h1>Register</h1>

    <!-- Name -->
    <div class="input-box">
      <input type="text" name="name" placeholder="Full Name" required />
      <i class='bx bxs-user'></i>
    </div>

    <!-- Username -->
    <div class="input-box">
      <input type="text" name="username" placeholder="Username" required />
      <i class='bx bxs-user'></i>
    </div>

    <!-- Phone -->
    <div class="input-box">
      <input type="tel" name="phone" placeholder="Phone No." pattern="[0-9]{10}" required />
      <i class='bx bxs-phone'></i>
    </div>

    <!-- Email -->
    <div class="input-box">
      <input type="email" name="email" placeholder="E-mail" required />
      <i class='bx bxs-envelope'></i>
    </div>

    <!-- Password -->
    <div class="input-box">
      <input type="password" name="password" placeholder="Password" required />
      <i class='bx bxs-lock-alt'></i>
    </div>

    <!-- Gender -->
    <div class="input-box">
      <select name="gender" required>
        <option value="" disabled selected>Select Gender</option>
        <option value="male">Male</option>
        <option value="female">Female</option>
        <option value="other">Other</option>
        <option value="prefer_not_to_say">Prefer not to say</option>
      </select>
      <i class='bx bx-male-female'></i>
    </div>

    <!-- Faculty, Class, Section in one line -->
    <div class="input-row">
      <!-- Faculty -->
      <div class="input-box">
        <select name="faculty" required>
          <option value="" disabled selected>Faculty</option>
          <option value="Science">Science</option>
          <option value="Management">Computer Sceince</option>
        </select>
        <i class='bx bxs-graduation'></i>
      </div>

      <!-- Class -->
      <div class="input-box">
        <select name="class" required>
          <option value="" disabled selected>Class</option>
          <option value="11">11</option>
          <option value="12">12</option>
        </select>
        <i class='bx bxs-book'></i>
      </div>

      <!-- Section -->
      <div class="input-box">
        <select name="section" required>
          <option value="" disabled selected>Section</option>
          <option value="A">A</option>
          <option value="B">B</option>
        </select>
        <i class='bx bxs-book-open'></i>
      </div>
    </div>

    <button type="submit" name="register" class="btn">Register</button>
  </form>
</div>


  <!-- Toggle Panels -->
  <div class="toggle-box">
    <div class="toggle-panel toggle-left">
      <h1>Hello, Welcome!</h1>
      <p>Don't have an account?</p>
      <button class="btn register-btn">Register</button>
    </div>
    <div class="toggle-panel toggle-right">
      <h1>Hello, Welcome!</h1>
      <p>Already have an account?</p>
      <button class="btn login-btn">Login</button>
    </div>
  </div>

</div>

<script src="login.js"></script>
</body>
</html>
