<?php
// fetch_students.php - Filters ONLY by class + section to return all students in that group (10 per section, total 40 across all)

header('Content-Type: application/json');
require 'db_connect.php'; // Your PDO connection

// Get parameters
$class   = trim($_GET['class'] ?? '');
$section = trim($_GET['section'] ?? '');

// Both class and section are required
if (empty($class) || empty($section)) {
    echo json_encode([]);
    exit;
}

// Whitelist valid values for security
$valid_classes  = ['11', '12'];
$valid_sections = ['A', 'B'];

if (!in_array($class, $valid_classes) || !in_array($section, $valid_sections)) {
    echo json_encode([]);
    exit;
}

try {
    // Query: Fetch student_id, name, roll, and faculty
    // Ordered by roll ASC so students appear in proper sequence (1 to 10)
    $stmt = $pdo->prepare("
        SELECT student_id, name, roll, faculty
        FROM students
        WHERE class = ? AND section = ?
        ORDER BY roll ASC
    ");
    
    $stmt->execute([$class, $section]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return as JSON array
    // Example: Class 11 Section A will return exactly 10 students (mixed Science & Computer Science)
    echo json_encode($students);

} catch (Exception $e) {
    // Log error for debugging (never expose details to user)
    error_log("fetch_students.php error: " . $e->getMessage());
    // Always return empty array on error
    echo json_encode([]);
}