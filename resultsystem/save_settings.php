<?php
// save_settings.php - FINAL PERFECT VERSION
session_start();
include "db_connect.php";
include "functions.php";

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$admin_id = $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$new_title = trim($_POST['site_title'] ?? '');
$new_subtitle = trim($_POST['site_subtitle'] ?? '');

if ($new_title === '' || $new_subtitle === '') {
    echo json_encode(['status' => 'error', 'message' => 'Site title and subtitle cannot be empty']);
    exit;
}

try {
    // Get current settings to compare
    $stmt = $pdo->prepare("SELECT site_title, site_subtitle FROM settings WHERE setting_id = 1");
    $stmt->execute();
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    $old_title = $current['site_title'] ?? 'Result Management System';
    $old_subtitle = $current['site_subtitle'] ?? 'Manage Students, Marks and Results';

    $changes = [];

    if ($new_title !== $old_title) {
        $changes[] = "Site Title from '$old_title' to '$new_title'";
    }
    if ($new_subtitle !== $old_subtitle) {
        $changes[] = "Site Subtitle from '$old_subtitle' to '$new_subtitle'";
    }

    // Update the settings
    $stmt = $pdo->prepare("
        UPDATE settings 
        SET site_title = ?, site_subtitle = ?, updated_at = NOW()
        WHERE setting_id = 1
    ");
    $stmt->execute([$new_title, $new_subtitle]);

    // Log only if something actually changed
    if (!empty($changes)) {
        $log_message = "Admin updated site settings: " . implode(" | ", $changes);
        logActivity('admin', $admin_id, $log_message);
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Settings updated successfully!',
        'new_title' => htmlspecialchars($new_title),
        'new_subtitle' => htmlspecialchars($new_subtitle)
    ]);

} catch (Exception $e) {
    error_log("save_settings.php error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
}
?>