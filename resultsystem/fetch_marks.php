<?php
// fetch_marks.php
session_start();
include "db_connect.php";

header('Content-Type: application/json');

$student_id = intval($_GET['student_id'] ?? 0);

if (!$student_id) {
    echo json_encode([]);
    exit;
}

try {
    // Fetch all subjects for this student's faculty
    $stmt = $pdo->prepare("
        SELECT s.id AS subject_id, s.name AS subject_name
        FROM subjects s
        JOIN students st ON st.faculty = s.faculty
        WHERE st.id = ?
        ORDER BY s.id ASC
    ");
    $stmt->execute([$student_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$subjects) {
        echo json_encode([]);
        exit;
    }

    // Fetch marks for this student
    $marksStmt = $pdo->prepare("SELECT subject_id, total_marks FROM results WHERE student_id = ?");
    $marksStmt->execute([$student_id]);
    $marksData = $marksStmt->fetchAll(PDO::FETCH_KEY_PAIR); // subject_id => total_marks

    $result = [];
    foreach ($subjects as $sub) {
        $marks = isset($marksData[$sub['subject_id']]) ? intval($marksData[$sub['subject_id']]) : 0;
        $result[] = [
            'subject_id' => $sub['subject_id'],
            'subject_name' => $sub['subject_name'],
            'marks' => $marks
        ];
    }

    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode([]);
}
