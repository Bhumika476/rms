<?php
// refresh_data.php
session_start();
include "db_connect.php";

header('Content-Type: application/json');

// Optional: restrict access to logged-in admin
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $students = $pdo->query("SELECT id, name, faculty, class, email, phone, roll_no FROM students")->fetchAll(PDO::FETCH_ASSOC);
    $teachers = $pdo->query("SELECT id, name, faculty, subject_id, email, phone FROM teachers")->fetchAll(PDO::FETCH_ASSOC);
    $subjects = $pdo->query("SELECT id, name, faculty FROM subjects")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'students' => $students,
        'teachers' => $teachers,
        'subjects' => $subjects
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch data']);
}
?>
