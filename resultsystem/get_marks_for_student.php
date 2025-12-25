<?php
// get_marks_for_student.php
// Returns JSON array of subject's marks for a given student from the 'marks' table

session_start();
include "db_connect.php";

header('Content-Type: application/json');

// Get student ID from query parameter
$student_id = intval($_GET['student_id'] ?? 0);

if ($student_id <= 0) {
    echo json_encode([]);
    exit;
}

try {
    // Fetch marks from the 'marks' table (where teachers/admin enter raw marks)
    $stmt = $pdo->prepare("
        SELECT 
            subject_id,
            theory_marks,           -- This is the actual marks column
            present_days,
            absent_days
        FROM marks
        WHERE student_id = ?
    ");

    $stmt->execute([$student_id]);
    $marks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return as JSON: [{subject_id: 1, theory_marks: 85, present_days: 50, absent_days: 5}, ...]
    echo json_encode($marks);

} catch (Exception $e) {
    // Log error internally (optional)
    error_log("get_marks_for_student.php error: " . $e->getMessage());
    
    // Always return empty array on error (safe fallback)
    echo json_encode([]);
}
?>