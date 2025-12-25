
<?php
// upload_result.php - CORRECTED VERSION
session_start();
include "db_connect.php";
include "functions.php"; // Must include calculateGPA($marks)

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: teacherlogin.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = intval($_POST['student_id'] ?? 0);

    if ($student_id <= 0) {
        echo "<script>alert('Please select a valid student.'); window.history.back();</script>";
        exit;
    }

    try {
        // Fetch teacher info to get faculty
        $teacherStmt = $pdo->prepare("SELECT faculty FROM teachers WHERE teacher_id=?");
        $teacherStmt->execute([$teacher_id]);
        $teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
        $teacherFaculty = $teacher['faculty'] ?? '';

        // Fetch student info to check if same faculty
        $studentStmt = $pdo->prepare("SELECT * FROM students WHERE student_id=? AND faculty=?");
        $studentStmt->execute([$student_id, $teacherFaculty]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            echo "<script>alert('Student does not belong to your faculty.'); window.history.back();</script>";
            exit;
        }

        // Fetch all marks for this student
        $marksStmt = $pdo->prepare("SELECT subject_id, theory_marks FROM marks WHERE student_id=?");
        $marksStmt->execute([$student_id]);
        $marksRows = $marksStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($marksRows)) {
            echo "<script>alert('Marks not found. Please enter marks first.'); window.history.back();</script>";
            exit;
        }

        $totalObtained = 0;
        $gpaSum = 0;
        $subjectCount = count($marksRows);

        foreach ($marksRows as $row) {
            $marks = intval($row['theory_marks']);
            $totalObtained += $marks;
            $gpa = calculateGPA($marks);
            $gpaSum += $gpa;

            // Insert or update subject-wise result
            $check = $pdo->prepare("SELECT result_id FROM results WHERE student_id=? AND subject_id=?");
            $check->execute([$student_id, $row['subject_id']]);
            if ($check->fetch()) {
                $update = $pdo->prepare("UPDATE results SET total_marks=?, gpa=?, percentage=?, pass_fail=?, published=0 WHERE student_id=? AND subject_id=?");
                $update->execute([
                    $marks,
                    $gpa,
                    $marks, // percentage per subject
                    ($marks >= 32 ? 'Pass' : 'Fail'),
                    $student_id,
                    $row['subject_id']
                ]);
            } else {
                $insert = $pdo->prepare("INSERT INTO results (student_id, subject_id, teacher_id, total_marks, gpa, percentage, pass_fail, published) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
                $insert->execute([
                    $student_id,
                    $row['subject_id'],
                    $teacher_id,
                    $marks,
                    $gpa,
                    $marks, // percentage per subject
                    ($marks >= 32 ? 'Pass' : 'Fail')
                ]);
            }
        }

        // Insert/update overall result summary (subject_id=NULL)
        $overallPercentage = round($totalObtained / $subjectCount, 2);
        $overallGpa = round($gpaSum / $subjectCount, 2);
        $overallPassFail = ($overallPercentage >= 32) ? 'Pass' : 'Fail';

        $checkOverall = $pdo->prepare("SELECT result_id FROM results WHERE student_id=? AND subject_id IS NULL");
        $checkOverall->execute([$student_id]);
        if ($checkOverall->fetch()) {
            $updateOverall = $pdo->prepare("UPDATE results SET total_marks=?, gpa=?, percentage=?, pass_fail=?, published=0 WHERE student_id=? AND subject_id IS NULL");
            $updateOverall->execute([$totalObtained, $overallGpa, $overallPercentage, $overallPassFail, $student_id]);
        } else {
            $insertOverall = $pdo->prepare("INSERT INTO results (student_id, teacher_id, total_marks, gpa, percentage, pass_fail, published) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $insertOverall->execute([$student_id, $teacher_id, $totalObtained, $overallGpa, $overallPercentage, $overallPassFail]);
        }

        echo "<script>alert('Results generated successfully!'); window.location='teacher_dashboard.php';</script>";
        exit;

    } catch (Exception $e) {
        error_log("upload_result.php error: " . $e->getMessage());
        echo "<script>alert('Failed to generate results. Try again.'); window.history.back();</script>";
    }
}
?>
