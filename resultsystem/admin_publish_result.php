<?php
// admin_publish_result.php - FINAL SAFE & WORKING VERSION
session_start();
include "db_connect.php";
include "functions.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Please log in.']);
    exit;
}

$admin_id = $_SESSION['admin_id'];
$input = json_decode(file_get_contents('php://input'), true);
$student_id = (int)($input['student_id'] ?? 0);

if ($student_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid student ID']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Get student info
    $stmt = $pdo->prepare("SELECT name, faculty, class, section FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        throw new Exception("Student not found");
    }

    // Get subjects for faculty
    $stmt = $pdo->prepare("SELECT subject_id FROM subjects WHERE faculty = ?");
    $stmt->execute([$student['faculty']]);
    $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($subjects)) {
        throw new Exception("No subjects found for this faculty");
    }

    // Get marks
    $stmt = $pdo->prepare("SELECT subject_id, theory_marks, teacher_id, present_days, absent_days FROM marks WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $marks_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($marks_data)) {
        throw new Exception("No marks entered for this student");
    }

    // Calculate
    $total_obtained = 0;
    $gpa_sum = 0;
    $teacher_ids = [];
    $present_days = 0;
    $absent_days = 0;
    $attendance_set = false;

    foreach ($marks_data as $m) {
        $mark = (int)$m['theory_marks'];
        $total_obtained += $mark;
        $gpa_sum += calculateGPA($mark);
        $teacher_ids[] = (int)$m['teacher_id'];

        if (!$attendance_set && $m['present_days'] !== null) {
            $present_days = (int)$m['present_days'];
            $absent_days = (int)$m['absent_days'];
            $attendance_set = true;
        }
    }

    $subject_count = count($subjects);
    $total_possible = $subject_count * 100;
    $percentage = $total_possible > 0 ? round(($total_obtained / $total_possible) * 100, 2) : 0;
    $overall_gpa = $subject_count > 0 ? round($gpa_sum / $subject_count, 2) : 0.00;
    $pass_fail = $percentage >= 40 ? 'Pass' : 'Fail';

    // Get most frequent teacher_id
    $teacher_id = null;
    if (!empty($teacher_ids)) {
        $counts = array_count_values($teacher_ids);
        arsort($counts);
        $teacher_id = (int)key($counts);
    }

    // Insert or update result
    $stmt = $pdo->prepare("
        INSERT INTO results 
            (teacher_id, student_id, total_marks, gpa, percentage, pass_fail, published, 
             present_days, absent_days, published_at, updated_by_admin, updated_at)
        VALUES 
            (?, ?, ?, ?, ?, ?, 1, ?, ?, NOW(), ?, NOW())
        ON DUPLICATE KEY UPDATE
            teacher_id = VALUES(teacher_id),
            total_marks = VALUES(total_marks),
            gpa = VALUES(gpa),
            percentage = VALUES(percentage),
            pass_fail = VALUES(pass_fail),
            published = 1,
            present_days = VALUES(present_days),
            absent_days = VALUES(absent_days),
            published_at = NOW(),
            updated_by_admin = VALUES(updated_by_admin),
            updated_at = NOW()
    ");

    $stmt->execute([
        $teacher_id,
        $student_id,
        $total_obtained,
        $overall_gpa,
        $percentage,
        $pass_fail,
        $present_days,
        $absent_days,
        $admin_id
    ]);

    // Log
    logActivity('admin', $admin_id, "Published result for student ID: $student_id ({$student['name']}) - Percentage: $percentage%, GPA: $overall_gpa");

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Result published successfully!',
        'details' => [
            'percentage' => $percentage,
            'gpa' => $overall_gpa,
            'result' => $pass_fail
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Publish error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>