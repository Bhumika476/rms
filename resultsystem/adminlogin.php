<?php
// admin_login.php

session_start();
include "db_connect.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        // Check credentials in database (plain-text)
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND password = ?");
        $stmt->execute([$username, $password]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            // Set session
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['admin_id']; // correct column name
            $_SESSION['admin_name'] = $admin['name'];
            
            // Redirect to dashboard
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error = "Incorrect username or password!";
        }
    } else {
        $error = "Please enter username and password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Login</title>
<link rel="icon" href="logo.png">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet"/>
<link rel="stylesheet" href="login.css"/>
</head>
<body>

<img src="pictures.png" alt="Portal Logo" class="side-logo-img">

<div class="background-animated">
    <h2 class="bg-title">RMS Portal</h2>
    <p class="bg-text">Smart • Secure • Fast</p>
</div>

<div class="container">
    <div class="form-box login">
      <form method="POST">
        <h1>Login</h1>
        <?php if($error) echo "<p style='color:red;text-align:center;margin:10px 0;'>$error</p>"; ?>
        <div class="input-box">
          <input type="text" 
                 name="username" 
                 placeholder="Username" 
                 autocomplete="off"
                 required />
          <i class='bx bxs-user'></i>
        </div>

        <div class="input-box">
          <input type="password" 
                 name="password" 
                 placeholder="Password" 
                 autocomplete="new-password"
                 required />
          <i class='bx bxs-lock-alt'></i>
        </div>

        <div class="forget-link">
          <a href="#">Forget Password</a>
        </div>
        <button type="submit" class="btn">Login</button>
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

    <div class="toggle-box">
      <div class="toggle-panel toggle-left">
        <h1>Hello, Welcome Admin!</h1>
        <p>Please login to access the dashboard</p>
      </div>
    </div>
</div>

<script>
// Prevent back button to login after logout
history.pushState(null, null, location.href);
window.onpopstate = function () {
    location.replace("index.php");
};
</script>

</body>
</html>
