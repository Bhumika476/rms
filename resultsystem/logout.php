<?php
session_start();

// Destroy all session data
session_unset();
session_destroy();

// Get the user type from query parameter
$user = isset($_GET['user']) ? $_GET['user'] : '';

// Redirect based on user type
if ($user === 'admin') {
    header("Location: adminlogin.php");
} elseif ($user === 'teacher') {
    header("Location: teacherlogin.php");
} elseif ($user === 'student') {
    header("Location: studentlogin.php");
} else {
    header("Location: index.php"); // fallback page
}
exit;
