<?php
// dashboard_summary.php - FIXED VERSION (no duplicates in unpublished results)

session_start();
include "db_connect.php";
header('Content-Type: application/json');

// Only allow logged-in admin
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode([
        'totalStudents' => 0,
        'marksCount' => 0,
        'resultsCount' => 0,
        'unpublishedResults' => []
    ]);
    exit;
}

try {
    // Total students
    $totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

    // Total marks entries (all raw marks entered by teachers)
    $marksCount = (int)$pdo->query("SELECT COUNT(*) FROM marks")->fetchColumn();

    // Total results generated (both published and unpublished)
    $resultsCount = (int)$pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();

    // Unpublished results: only **latest entry per student**
    $stmt = $pdo->query("
        SELECT r.result_id, r.student_id, s.name AS student_name, s.roll, s.faculty, s.class, s.section, t.name AS teacher_name
        FROM results r
        INNER JOIN students s ON s.student_id = r.student_id
        LEFT JOIN teachers t ON t.teacher_id = r.teacher_id
        INNER JOIN (
            SELECT student_id, MAX(result_id) AS max_id
            FROM results
            WHERE published = 0 OR published IS NULL
            GROUP BY student_id
        ) sub ON r.result_id = sub.max_id
        ORDER BY r.result_id DESC
    ");
    $unpublishedResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'totalStudents' => $totalStudents,
        'marksCount' => $marksCount,
        'resultsCount' => $resultsCount,
        'unpublishedResults' => $unpublishedResults
    ]);

} catch (Exception $e) {
    error_log("dashboard_summary.php error: " . $e->getMessage());
    echo json_encode([
        'totalStudents' => 0,
        'marksCount' => 0,
        'resultsCount' => 0,
        'unpublishedResults' => []
    ]);
}
?>
