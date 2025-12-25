<?php
// upload_marks.php - CORRECTED VERSION WITH FACULTY CHECK
session_start();
include "db_connect.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: teacherlogin.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// Get teacher info (faculty)
$teacherStmt = $pdo->prepare("SELECT faculty FROM teachers WHERE teacher_id=?");
$teacherStmt->execute([$teacher_id]);
$teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
if (!$teacher) die("Teacher not found.");
$teacherFaculty = $teacher['faculty'];

// Get teacher's subject
$stmt = $pdo->prepare("SELECT subject_id, name FROM subjects WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$subject) die("No subject assigned for this teacher.");
$subject_id = $subject['subject_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = intval($_POST['student_id'] ?? 0);
    $marks      = intval($_POST['marks'] ?? -1);

    if ($student_id <= 0 || $marks < 0 || $marks > 100) {
        echo "<script>alert('Invalid student or marks!'); history.back();</script>";
        exit;
    }

    // Check student belongs to teacher's faculty
    $studentCheck = $pdo->prepare("SELECT * FROM students WHERE student_id=? AND faculty=?");
    $studentCheck->execute([$student_id, $teacherFaculty]);
    $student = $studentCheck->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        echo "<script>alert('You can only enter marks for students in your faculty.'); history.back();</script>";
        exit;
    }

    try {
        // UPSERT marks in marks table
        $sql = "INSERT INTO marks (student_id, subject_id, teacher_id, theory_marks, total_marks, created_at)
                VALUES (?, ?, ?, ?, 100, NOW())
                ON DUPLICATE KEY UPDATE
                    theory_marks = VALUES(theory_marks),
                    created_at = NOW()";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$student_id, $subject_id, $teacher_id, $marks]);

        // Update or insert results table for dashboard cards
        $resultCheck = $pdo->prepare("SELECT * FROM results WHERE student_id=? AND subject_id=?");
        $resultCheck->execute([$student_id, $subject_id]);

        if ($resultCheck->rowCount() > 0) {
            // Update existing result row: reset GPA, percentage, pass/fail (teacher must regenerate)
            $updateResult = $pdo->prepare("UPDATE results SET total_marks=?, gpa=NULL, percentage=NULL, pass_fail=NULL, published=0 WHERE student_id=? AND subject_id=?");
            $updateResult->execute([$marks, $student_id, $subject_id]);
        } else {
            // Insert new result row
            $insertResult = $pdo->prepare("INSERT INTO results (student_id, subject_id, teacher_id, total_marks, published) VALUES (?, ?, ?, ?, 0)");
            $insertResult->execute([$student_id, $subject_id, $teacher_id, $marks]);
        }

        echo "<script>alert('Marks saved successfully!'); window.location='teacher_dashboard.php';</script>";
    } catch (Exception $e) {
        echo "<script>alert('Error saving marks: " . addslashes($e->getMessage()) . "'); history.back();</script>";
    }

    exit;
}
?>
