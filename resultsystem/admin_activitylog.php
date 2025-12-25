<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
require_once "db_connect.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in'])) {
    ob_end_clean();
    echo json_encode(['error' => 'Access denied']);
    exit;
}

try {
    $stmt = $pdo->query("
        SELECT log_id, user_type, user_id, activity, created_at
        FROM activity_log
        ORDER BY created_at DESC
        LIMIT 100
    ");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $admins   = $pdo->query("SELECT admin_id, name FROM admins")->fetchAll(PDO::FETCH_KEY_PAIR);
    $teachers = $pdo->query("SELECT teacher_id, name FROM teachers")->fetchAll(PDO::FETCH_KEY_PAIR);
    $students = $pdo->query("SELECT student_id, name FROM students")->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($logs as &$log) {
        $type = strtolower($log['user_type'] ?? '');
        $id   = $log['user_id'] ?? null;

        if ($type === 'admin' && isset($admins[$id])) {
            $log['user_name'] = $admins[$id];
        } elseif ($type === 'teacher' && isset($teachers[$id])) {
            $log['user_name'] = $teachers[$id];
        } elseif ($type === 'student' && isset($students[$id])) {
            $log['user_name'] = $students[$id];
        } else {
            $log['user_name'] = ucfirst($type) . ' User';
        }
    }
    unset($log);

    ob_end_clean();
    echo json_encode($logs);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['error' => 'Database error']);
}
