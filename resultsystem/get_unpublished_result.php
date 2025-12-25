<?php
// get_unpublished_result.php
session_start();
include "db_connect.php";

header('Content-Type: application/json');

// Only allow admin
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get result ID
$id = intval($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['error' => 'Invalid result ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            s.name AS student_name,
            t.name AS teacher_name
        FROM results r
        JOIN students s ON s.id = r.student_id
        LEFT JOIN teachers t ON t.id = r.teacher_id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        echo json_encode(['error' => 'Result not found']);
        exit;
    }

    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch result']);
}
?>
