<?php
// get_result_for_student.php
session_start();
include "db_connect.php";
include "functions.php"; // For calculateGPA()

header('Content-Type: application/json');

$student_id = intval($_GET['student_id'] ?? 0);
if (!$student_id) {
    echo json_encode(['error' => 'Invalid student ID']);
    exit;
}

try {
    // Fetch student info
    $stmt = $pdo->prepare("SELECT id, name, roll_no AS roll, faculty, class FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) {
        echo json_encode(['error' => 'Student not found']);
        exit;
    }

    // Fetch results joined with subjects
    $stmt = $pdo->prepare("
        SELECT s.id AS subject_id, s.name AS subject_name, 
               r.total_marks, r.present_days, r.absent_days
        FROM subjects s
        LEFT JOIN results r ON r.student_id = ? AND r.subject_id = s.id
        WHERE s.faculty = ?
        ORDER BY s.name
    ");
    $stmt->execute([$student_id, $student['faculty']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_marks = 0;
    $subjects_count = count($results);
    foreach ($results as &$r) {
        $r['total_marks'] = intval($r['total_marks'] ?? 0);
        $r['gpa'] = calculateGPA($r['total_marks']);
        $r['percentage'] = $r['total_marks']; // Assuming out of 100
        $r['pass_fail'] = $r['total_marks'] >= 32 ? 'Pass' : 'Fail';
        $total_marks += $r['total_marks'];
        $r['present_days'] = intval($r['present_days'] ?? 0);
        $r['absent_days'] = intval($r['absent_days'] ?? 0);
    }

    $gpa = $subjects_count ? round(array_sum(array_column($results, 'gpa')) / $subjects_count, 2) : 0;
    $percentage = $subjects_count ? round($total_marks / ($subjects_count * 100) * 100, 2) : 0;

    echo json_encode([
        'student' => $student,
        'results' => $results,
        'total_marks' => $total_marks,
        'gpa' => $gpa,
        'percentage' => $percentage
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch results']);
}
?>
