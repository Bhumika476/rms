<?php
// generate_report.php
session_start();
include "db_connect.php";
include "functions.php";  // For calculateGPA

header('Content-Type: application/json');

$student_id = intval($_GET['student_id'] ?? 0);
if (!$student_id) {
    echo json_encode(['error'=>'Invalid student ID']);
    exit;
}

// Fetch student info
$studentStmt = $pdo->prepare("SELECT id, name, roll AS roll_no, faculty, class FROM students WHERE id=?");
$studentStmt->execute([$student_id]);
$student = $studentStmt->fetch();
if (!$student) {
    echo json_encode(['error'=>'Student not found']);
    exit;
}

// Fetch subjects with marks
$stmt = $pdo->prepare("
    SELECT s.id AS subject_id, s.name AS name, 
           COALESCE(m.practical_marks,0) AS practical,
           COALESCE(m.theory_marks,0) AS theory,
           COALESCE(m.practical_marks+m.theory_marks,0) AS total
    FROM subjects s
    LEFT JOIN marks m ON m.student_id=? AND m.subject_id=s.id
    ORDER BY s.name
");
$stmt->execute([$student_id]);
$subjects = $stmt->fetchAll();

// Calculate GPA and Pass/Fail
$total_marks = 0;
foreach ($subjects as &$s) {
    $s['gpa'] = calculateGPA($s['total']);
    $s['percentage'] = $s['total']; // Assuming max 100 per subject
    $s['pass_fail'] = $s['total'] >= 32 ? 'Pass' : 'Fail';
    $total_marks += $s['total'];
}

$subject_count = count($subjects);
$gpa = $subject_count ? round(array_sum(array_column($subjects,'gpa')) / $subject_count, 2) : 0;
$percentage = $subject_count ? round($total_marks / ($subject_count * 100) * 100, 2) : 0;

// Optional: fetch from results table if present
$present_days = 0;
$absent_days = 0;

echo json_encode([
    'student' => $student,
    'subjects' => $subjects,
    'total_marks' => $total_marks,
    'gpa' => $gpa,
    'percentage' => $percentage,
    'present_days' => $present_days,
    'absent_days' => $absent_days
]);
?>
