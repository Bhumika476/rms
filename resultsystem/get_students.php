<?php
session_start();
include "db_connect.php";
header('Content-Type: application/json');

// Check admin login
if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_id'])) {
    echo json_encode([]);
    exit;
}

// Get class and faculty from request
$class = $_GET['class'] ?? '';
$faculty = $_GET['faculty'] ?? '';

if (!$class || !$faculty) {
    echo json_encode([]);
    exit;
}

// Fetch students
$stmt = $pdo->prepare("SELECT student_id, name, roll FROM students WHERE class=? AND faculty=? ORDER BY name ASC");
$stmt->execute([$class, $faculty]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return as JSON
echo json_encode($students);
?>
