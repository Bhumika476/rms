<?php
session_start();
include "db_connect.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request");
}

// Input data
$student_id = intval($_POST['student_id'] ?? 0);
$subject_id = intval($_POST['subject_id'] ?? 0);
$practical = intval($_POST['practical_marks'] ?? 0);
$theory = intval($_POST['theory_marks'] ?? 0);
$total = $practical + $theory;

// GPA & grade calculation
$gpa = ($total >= 80) ? 4 :
       (($total >= 70) ? 3.5 :
       (($total >= 60) ? 3 :
       (($total >= 50) ? 2.5 :
       (($total >= 40) ? 2 : 0))));
$percentage = round(($total / 100) * 100, 2);
$pass_fail = ($total >= 40) ? 'Pass' : 'Fail';

try {
    $pdo->beginTransaction();

    // Upsert marks
    $stmt = $pdo->prepare("SELECT id FROM marks WHERE student_id=? AND subject_id=?");
    $stmt->execute([$student_id, $subject_id]);
    if ($stmt->rowCount() > 0) {
        $pdo->prepare("UPDATE marks 
                       SET practical_marks=?, theory_marks=?, updated_by_teacher=?, updated_at=NOW() 
                       WHERE student_id=? AND subject_id=?")
            ->execute([$practical, $theory, $teacher_id, $student_id, $subject_id]);
    } else {
        $pdo->prepare("INSERT INTO marks 
                       (student_id, subject_id, practical_marks, theory_marks, updated_by_teacher) 
                       VALUES (?, ?, ?, ?, ?)")
            ->execute([$student_id, $subject_id, $practical, $theory, $teacher_id]);
    }

    // Upsert results (published=0)
    $stmtR = $pdo->prepare("SELECT id FROM results WHERE student_id=? AND subject_id=?");
    $stmtR->execute([$student_id, $subject_id]);
    if ($stmtR->rowCount() > 0) {
        $pdo->prepare("UPDATE results 
                       SET total_marks=?, gpa=?, percentage=?, pass_fail=?, teacher_id=?, published=0, updated_at=NOW() 
                       WHERE student_id=? AND subject_id=?")
            ->execute([$total, $gpa, $percentage, $pass_fail, $teacher_id, $student_id, $subject_id]);
    } else {
        $pdo->prepare("INSERT INTO results 
                       (student_id, subject_id, total_marks, gpa, percentage, pass_fail, teacher_id, published) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, 0)")
            ->execute([$student_id, $subject_id, $total, $gpa, $percentage, $pass_fail, $teacher_id]);
    }

    // Add notification
    $pdo->prepare("INSERT INTO notifications (type, message, ref_id, created_by) VALUES (?, ?, ?, ?)")
        ->execute(['result', "Teacher uploaded result for student $student_id", $student_id, $teacher_id]);

    // Add audit log
    $pdo->prepare("INSERT INTO audit_log (user_id, user_type, action, details) VALUES (?, ?, ?, ?)")
        ->execute([$teacher_id, 'teacher', 'upload_result', json_encode(['student'=>$student_id,'subject'=>$subject_id])]);

    $pdo->commit();

    header("Location: teacher_dashboard.php?success=Result uploaded & awaiting admin");
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Error: ".$e->getMessage());
}
?>
