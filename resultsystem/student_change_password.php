<?php
session_start();
require 'db_connect.php';

header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in'
    ]);
    exit;
}

$student_id = $_SESSION['user_id'];

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

$old_pass = trim($data['old_pass'] ?? '');
$new_pass = trim($data['new_pass'] ?? '');

if ($old_pass === '' || $new_pass === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Both old and new password are required'
    ]);
    exit;
}

// Fetch current password (PLAIN TEXT)
$stmt = $pdo->prepare("SELECT password FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$current_password = $stmt->fetchColumn();

if (!$current_password) {
    echo json_encode([
        'success' => false,
        'message' => 'Student not found'
    ]);
    exit;
}

// Check old password
if ($old_pass !== $current_password) {
    echo json_encode([
        'success' => false,
        'message' => 'Old password is incorrect'
    ]);
    exit;
}

// Update password (plain text)
$update = $pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?");
$update->execute([$new_pass, $student_id]);

echo json_encode([
    'success' => true,
    'message' => 'Password updated successfully'
]);
exit;
