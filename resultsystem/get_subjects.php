<?php
// get_subjects.php
session_start();
include "db_connect.php";

header('Content-Type: application/json');

// Optional: restrict access to logged-in admins
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $stmt = $pdo->query("SELECT id, name, faculty FROM subjects ORDER BY name");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($subjects);
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch subjects']);
}
?>
