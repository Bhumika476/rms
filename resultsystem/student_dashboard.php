<?php
session_start();
require "db_connect.php";

/* ==========================
   AUTH CHECK
========================== */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: studentlogin.php");
    exit;
}

$student_id = $_SESSION['user_id'];

/* ==========================
   FETCH STUDENT INFO
========================== */
$studentStmt = $pdo->prepare("
    SELECT student_id, name, gender, phone, roll, faculty, class, section, email
    FROM students
    WHERE student_id = ?
");
$studentStmt->execute([$student_id]);
$student = $studentStmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    header("Location: studentlogin.php");
    exit;
}

/* ==========================
   FETCH LATEST SITE SETTINGS
========================== */
$settings_stmt = $pdo->query("SELECT site_title, site_subtitle FROM settings LIMIT 1");
$settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);

$site_title    = htmlspecialchars($settings['site_title'] ?? 'Result Management System');
$site_subtitle = htmlspecialchars($settings['site_subtitle'] ?? 'Student Result Portal');

/* ==========================
   CHECK IF RESULT IS PUBLISHED (from results table)
========================== */
$resultCheck = $pdo->prepare("
    SELECT total_marks, gpa, percentage, pass_fail, present_days, absent_days, published_at
    FROM results 
    WHERE student_id = ? AND published = 1 
    LIMIT 1
");
$resultCheck->execute([$student_id]);
$publishedResult = $resultCheck->fetch(PDO::FETCH_ASSOC);

$results_published = $publishedResult !== false;

/* ==========================
   FETCH SUBJECT-WISE MARKS (from marks table, only if published)
========================== */
$subjectMarks = [];
$totalMarks = 0;
$totalFullMarks = 0;
$totalGpa = 0;
$subjectsCount = 0;

if ($results_published) {
    $marksStmt = $pdo->prepare("
        SELECT 
            s.name AS subject_name,
            COALESCE(m.theory_marks, 0) AS marks,
            COALESCE(m.total_marks, 100) AS full_marks,
            CASE 
                WHEN COALESCE(m.theory_marks, 0) >= 90 THEN 4.0
                WHEN COALESCE(m.theory_marks, 0) >= 80 THEN 3.6
                WHEN COALESCE(m.theory_marks, 0) >= 70 THEN 3.2
                WHEN COALESCE(m.theory_marks, 0) >= 60 THEN 2.8
                WHEN COALESCE(m.theory_marks, 0) >= 50 THEN 2.4
                WHEN COALESCE(m.theory_marks, 0) >= 40 THEN 2.0
                WHEN COALESCE(m.theory_marks, 0) >= 35 THEN 1.6
                WHEN COALESCE(m.theory_marks, 0) >= 32 THEN 1.2
                ELSE 0.0
            END AS gpa,
            IF(COALESCE(m.theory_marks, 0) >= 40, 'Pass', 'Fail') AS pass_fail
        FROM subjects s
        LEFT JOIN marks m ON m.subject_id = s.subject_id AND m.student_id = ?
        WHERE s.faculty = ?
        ORDER BY s.name
    ");
    $marksStmt->execute([$student_id, $student['faculty']]);
    $subjectMarks = $marksStmt->fetchAll(PDO::FETCH_ASSOC);

    $subjectsCount = count($subjectMarks);
    foreach ($subjectMarks as $m) {
        $totalMarks += $m['marks'];
        $totalFullMarks += $m['full_marks'];
        $totalGpa += $m['gpa'];
    }

    // Use published values from results table (most accurate)
    $percentage = $publishedResult['percentage'] ?? ($totalFullMarks > 0 ? round(($totalMarks / $totalFullMarks) * 100, 2) : 0);
    $gpa = $publishedResult['gpa'] ?? ($subjectsCount > 0 ? round($totalGpa / $subjectsCount, 2) : 0);
    $pass_fail = $publishedResult['pass_fail'] ?? 'Pending';
} else {
    $percentage = $gpa = 0;
    $pass_fail = 'Pending';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $site_title; ?> - Student Dashboard</title>
    <link rel="stylesheet" href="student.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link rel="icon" href="logo.png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <style>
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .sidebar a { cursor: pointer; padding: 15px; display: block; text-decoration: none; color: white; }
        .sidebar a.active, .sidebar a:hover { background: #3e92cc; font-weight: bold; }
        .cards-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .card { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .card h3 { margin: 0 0 10px; color: #1976d2; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        th { background: #e3f2fd; }
        .result-summary { background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 20px 0; font-size: 16px; }
        button { padding: 10px 20px; background: #1976d2; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; }
        button:hover { background: #1565c0; }
        .cards-container .email-card {
            color:black;
    width: 350px; /* make it wider than other cards */
}

    </style>
</head>
<body>

<!-- ================= HEADER ================= -->
<header class="topbar">
    <div class="topbar-left">
        <img src="logo.png" class="topbar-logo" alt="School Logo">
    </div>
    <div class="topbar-center">
        <h1><?php echo $site_title; ?></h1>
        <p><?php echo $site_subtitle; ?></p>
    </div>
    <div class="topbar-right">
        Welcome, <strong><?php echo htmlspecialchars($student['name']); ?></strong>
    </div>
</header>

<div class="container">

<!-- ================= SIDEBAR ================= -->
<nav class="sidebar">
    <a href="#" class="active" onclick="openTab(event,'profile')">
        <i class="fas fa-user"></i> Personal Info
    </a>
    <a href="#" onclick="openTab(event,'results')">
        <i class="fas fa-graduation-cap"></i> Academic Result
    </a>
    <a href="#" onclick="openTab(event,'password')">
        <i class="fas fa-lock"></i> Change Password
    </a>
    <a href="logout.php?user=student" class="logout-tab">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>

<!-- ================= MAIN CONTENT ================= -->
<div class="main-content">
<div class="content-area">

<!-- ================= PROFILE ================= -->
<div id="profile" class="tab-content active">
    <h2>Personal Information</h2>
    <div class="cards-container">
        <div class="card"><h3>Name</h3><span style="color:black;"><?php echo htmlspecialchars($student['name']); ?></span></div>
        <div class="card"><h3>Gender</h3><span style="color:black;"><?php echo ucfirst(htmlspecialchars($student['gender'])); ?></span></div>
        <div class="card"><h3>Phone</h3><span style="color:black;"><?php echo htmlspecialchars($student['phone'] ?? 'Not set'); ?></span></div>
        <div class="card"><h3>Roll</h3><span style="color:black;"><?php echo htmlspecialchars($student['roll']); ?></span></div>
        <div class="card"><h3>Faculty</h3><span style="color:black;"><?php echo htmlspecialchars($student['faculty']); ?></span></div>
        <div class="card"><h3>Class</h3><span style="color:black;"><?php echo htmlspecialchars($student['class']); ?></span></div>
        <div class="card"><h3>Section</h3><span style="color:black;"><?php echo htmlspecialchars($student['section']); ?></span></div>
        <div class="card email-card">
    <h3>Email</h3>
    <span><?php echo htmlspecialchars($student['email'] ?? 'Not set'); ?></span>
</div>

    </div>
</div>

<!-- ================= RESULTS ================= -->
<div id="results" class="tab-content">
    <h2>Academic Result</h2>
    <?php if ($results_published): ?>
        <table id="resultTable">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Marks Obtained</th>
                    <th>Full Marks</th>
                    <th>GPA</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjectMarks as $m): ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['subject_name']); ?></td>
                    <td><?php echo $m['marks']; ?></td>
                    <td><?php echo $m['full_marks']; ?></td>
                    <td><?php echo number_format($m['gpa'], 2); ?></td>
                    <td><?php echo $m['pass_fail']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="result-summary">
            <p><strong>Total Marks:</strong> <?php echo $totalMarks; ?> / <?php echo $totalFullMarks; ?></p>
            <p><strong>Percentage:</strong> <?php echo number_format($percentage, 2); ?>%</p>
            <p><strong>Average GPA:</strong> <?php echo number_format($gpa, 2); ?></p>
            <p><strong>Final Result:</strong> <strong style="color:<?php echo $pass_fail === 'Pass' ? 'green' : 'red'; ?>;"><?php echo $pass_fail; ?></strong></p>
        </div>

        <button onclick="generatePDF()">📄 Download PDF Report</button>
    <?php else: ?>
        <p style="color:#d32f2f;font-weight:bold;text-align:center;margin-top:50px;font-size:18px;">
            ❌ Your result has not been published yet. Please check back later.
        </p>
    <?php endif; ?>
</div>

<!-- ================= CHANGE PASSWORD ================= -->
<div id="password" class="tab-content">
    <h2>Change Password</h2>
    <form id="changePasswordForm">
        <label>Old Password</label>
        <input type="password" name="old_pass" required>

        <label>New Password</label>
        <input type="password" name="new_pass" minlength="6" required>

        <label>Confirm New Password</label>
        <input type="password" name="confirm_pass" minlength="6" required>

        <button type="submit">Update Password</button>
        <p id="passMsg"></p>
    </form>
</div>

</div>
</div>
</div>

<footer class="footer">
    <div class="footer-container">

        <!-- Logo + About -->
        <div class="footer-section">
            <img src="logo.png" class="footer-logo" alt="RMS Logo">
            <p class="footer-text">
                Accurate results.  
                Your trusted Result Management System.
            </p>
        </div>

        <!-- Location -->
        <div class="footer-section">
            <h3>Location</h3>
            <p>Putalisadak, Kathmandu</p>
            <p>Bagmati Province, Nepal</p>
            <p>Email: resultms@gmail.com</p>
            <p>Phone: +977-9800000000</p>
        </div>


        <!-- Newsletter -->
        <div class="footer-section">
            <h3>Newsletter</h3>
            <div class="newsletter-box">
                <input type="email" placeholder="Enter your email">
                <button>→</button>
            </div>
            <div class="social-icons">
                <a href="https://www.facebook.com/share/1CwfCrZNDo/?mibextid=wwXIfr" target="_blank">
  <i class="fa-brands fa-facebook"></i>
</a>

                <a href="https://www.instagram.com/as_mita9351?igsh=MWw2YWJ6eDNuOXh6&utm_source=qr" target="_blank">
  <i class="fa-brands fa-instagram"></i>
</a>

                <i class="fa-brands fa-twitter"></i>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        © 2025 Result Management System | All Rights Reserved.
    </div>
</footer>
<script>
function openTab(evt, tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.sidebar a').forEach(link => link.classList.remove('active'));
    document.getElementById(tabName).classList.add('active');
    evt.currentTarget.classList.add('active');
}

function generatePDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    doc.setFontSize(18);
    doc.text("<?php echo $site_title; ?>", 105, 15, { align: "center" });
    doc.setFontSize(14);
    doc.text("Student Academic Result", 105, 25, { align: "center" });

    doc.setFontSize(12);
    doc.text(`Name: <?php echo htmlspecialchars($student['name']); ?>`, 20, 40);
    doc.text(`Roll: <?php echo $student['roll']; ?> | Class: <?php echo $student['class'] . ' ' . $student['section']; ?> | Faculty: <?php echo $student['faculty']; ?>`, 20, 48);

    doc.autoTable({ html: '#resultTable', startY: 60 });

    const finalY = doc.lastAutoTable.finalY + 10;
    doc.setFontSize(12);
    doc.text(`Total Marks: <?php echo $totalMarks; ?> / <?php echo $totalFullMarks; ?>`, 20, finalY);
    doc.text(`Percentage: <?php echo number_format($percentage, 2); ?>%`, 20, finalY + 8);
    doc.text(`GPA: <?php echo number_format($gpa, 2); ?>`, 20, finalY + 16);
    doc.text(`Final Result: <?php echo $pass_fail; ?>`, 20, finalY + 24);

    doc.save("Result_Roll_<?php echo $student['roll']; ?>.pdf");
}

// Password Change
document.getElementById('changePasswordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const form = e.target;
    const msg = document.getElementById('passMsg');

    if (form.new_pass.value !== form.confirm_pass.value) {
        msg.style.color = 'red';
        msg.innerText = 'New passwords do not match!';
        return;
    }

    const response = await fetch('student_change_password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            old_pass: form.old_pass.value,
            new_pass: form.new_pass.value
        })
    });

    const data = await response.json();
    msg.style.color = data.success ? 'green' : 'red';
    msg.innerText = data.message;

    if (data.success) form.reset();
});
</script>
</body>
</html>