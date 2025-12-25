<?php
// save_marks.php
session_start();
include "db_connect.php";
header("Content-Type: application/json");

// Optional: restrict to logged-in admin
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$student_id = intval($data['student_id'] ?? 0);
$marks = $data['marks'] ?? [];

if (!$student_id || empty($marks)) {
    echo json_encode(['success' => false, 'msg' => 'No data provided']);
    exit;
}

try {
    foreach ($marks as $m) {
        $subject_id = intval($m['subject_id'] ?? 0);
        $mark_value = intval($m['marks'] ?? 0);
        if (!$subject_id) continue;

        $stmt = $pdo->prepare("
            INSERT INTO marks (student_id, subject_id, marks) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE marks=VALUES(marks)
        ");
        $stmt->execute([$student_id, $subject_id, $mark_value]);
    }

    echo json_encode(['success' => true, 'msg' => 'Marks saved successfully']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}
?>
