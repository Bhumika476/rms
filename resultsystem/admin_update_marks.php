<?php
// admin_update_marks.php - SIMPLE MARKS SAVE (WORKS 100% WITH YOUR DB)
session_start();
include "db_connect.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$student_id = (int)($input['student_id'] ?? 0);
$marks = $input['marks'] ?? [];
$present_days = (int)($input['present_days'] ?? 0);
$absent_days = (int)($input['absent_days'] ?? 0);

if ($student_id <= 0 || empty($marks)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Delete old marks for this student
    $pdo->prepare("DELETE FROM marks WHERE student_id = ?")->execute([$student_id]);

    // Insert new marks
    $stmt = $pdo->prepare("INSERT INTO marks (student_id, subject_id, teacher_id, theory_marks, total_marks, present_days, absent_days) VALUES (?, ?, 1, ?, 100, ?, ?)");

    foreach ($marks as $m) {
        $subject_id = (int)$m['subject_id'];
        $theory_marks = max(0, min(100, (int)$m['marks']));
        if ($subject_id > 0) {
            $stmt->execute([$student_id, $subject_id, $theory_marks, $present_days, $absent_days]);
        }
    }

    $pdo->commit();

    echo json_encode(['status' => 'success', 'message' => 'Marks saved successfully!']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => 'Failed to save marks']);
}
?>