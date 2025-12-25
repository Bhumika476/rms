<?php
// functions.php<?php
// functions.php (or include this in your existing functions file)

// GPA calculation based on marks (unchanged - it's perfect)
function calculateGPA($marks) {
    $marks = (float)$marks;
    if ($marks >= 90) return 4.0;
    if ($marks >= 80) return 3.6;
    if ($marks >= 70) return 3.2;
    if ($marks >= 60) return 2.8;
    if ($marks >= 50) return 2.4;
    if ($marks >= 40) return 2.0;
    if ($marks >= 35) return 1.6;
    if ($marks >= 32) return 1.2;
    return 0.0;
}

// Fixed Activity logger function - now matches your database schema exactly
function logActivity($user_type, $user_id, $activity) {
    global $pdo;  // Make sure $pdo is available (from db_connect.php)

    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_type, user_id, activity)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_type, $user_id, $activity]);
    } catch (PDOException $e) {
        // Optional: log error to file in production
        error_log("Activity log failed: " . $e->getMessage());
        // Do not stop execution for logging failure
    }
}

// Optional: Enhanced version if you want more detailed logs
// You can call it like: logActivityDetailed('admin', $admin_id, 'Published result', 'Student ID: 5, Percentage: 78.5%');
function logActivityDetailed($user_type, $user_id, $action, $details = '') {
    $activity_text = $action;
    if (!empty($details)) {
        $activity_text .= " - " . $details;
    }
    logActivity($user_type, $user_id, $activity_text);
}
?>