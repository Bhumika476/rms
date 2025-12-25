<?php
session_start();
include "db_connect.php";

// ===== AUTH CHECK =====
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: teacherlogin.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// ===== FETCH TEACHER INFO =====
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$teacher) {
    die("Teacher not found!");
}

// ===== FETCH TEACHER SUBJECTS =====
$subjectStmt = $pdo->prepare("SELECT name, faculty FROM subjects WHERE teacher_id = ?");
$subjectStmt->execute([$teacher_id]);
$subjects = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($subjects)) {
    die("No subjects assigned to this teacher.");
}

$teacher_subject_names = array_column($subjects, 'name');
$teacher_faculty = $subjects[0]['faculty']; // All subjects should have same faculty

// ===== FETCH DYNAMIC SITE SETTINGS =====
$settings_stmt = $pdo->query("SELECT site_title, site_subtitle FROM settings LIMIT 1");
$settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);

$site_title    = htmlspecialchars($settings['site_title'] ?? 'Result Management System');
$site_subtitle = htmlspecialchars($settings['site_subtitle'] ?? 'Manage Students, Marks and Results');

// ===== DASHBOARD CARD COUNTS =====
$totalStudentsStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE faculty = ?");
$totalStudentsStmt->execute([$teacher_faculty]);
$totalStudents = $totalStudentsStmt->fetchColumn();

$marksUploadedStmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM marks WHERE teacher_id = ?");
$marksUploadedStmt->execute([$teacher_id]);
$marksUploadedCount = $marksUploadedStmt->fetchColumn();

$resultsGeneratedStmt = $pdo->prepare("SELECT COUNT(*) FROM results WHERE teacher_id = ? AND published = 1");
$resultsGeneratedStmt->execute([$teacher_id]);
$resultsGeneratedCount = $resultsGeneratedStmt->fetchColumn();

// ===== FETCH ALL STUDENTS IN TEACHER'S FACULTY =====
$allStudentsStmt = $pdo->prepare("
    SELECT student_id, name, roll, class, section 
    FROM students 
    WHERE faculty = ? 
    ORDER BY class, section, roll ASC
");
$allStudentsStmt->execute([$teacher_faculty]);
$allStudents = $allStudentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Available classes and sections
$classes = [11, 12];
$sections = ['A', 'B'];

// ===== PASSWORD CHANGE MESSAGE =====
$passwordMessage = '';
if (isset($_POST['change_password'])) {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($new !== $confirm) {
        $passwordMessage = "New passwords do not match!";
    } elseif ($old !== $teacher['password']) {
        $passwordMessage = "Old password is incorrect!";
    } elseif (strlen($new) < 6) {
        $passwordMessage = "New password must be at least 6 characters!";
    } else {
        $updateStmt = $pdo->prepare("UPDATE teachers SET password = ? WHERE teacher_id = ?");
        $updateStmt->execute([$new, $teacher_id]);
        $passwordMessage = "Password changed successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard - <?php echo $site_title; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="teacher.css">
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .tablink { cursor: pointer; padding: 12px; display: block; text-decoration: none; color: #333; }
        .tablink.active { background: #3e92cc; font-weight: bold; }
        .tablink:hover { background: #f0f0f0; }
        .logout-tab { margin-top: auto; }
        .cards { display: flex; gap: 20px; flex-wrap: wrap; margin: 20px 0; }
        .card { flex: 1; min-width: 200px; padding: 20px; background: #f8f9fa; border-radius: 8px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { padding: 10px 20px; background: #1976d2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #1557a0; }
        .message { padding: 10px; margin: 15px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
<div class="page-wrapper">
<header class="topbar">
    <div class="topbar-left">
        <img class="topbar-logo" src="logo.png" alt="logo">
    </div>
    <div class="topbar-center">
        <h1><?php echo $site_title; ?></h1>
        <p><?php echo $site_subtitle; ?></p>
    </div>
    <div class="topbar-right">
        Welcome <strong><?php echo htmlspecialchars($teacher['name']); ?></strong>
    </div>
</header>

<main class="main-content">
<aside class="sidebar">
  <a href="#dashboard" class="tablink active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
  <a href="#personalInfo" class="tablink"><i class="fa-solid fa-user"></i> Personal Info</a>
  <a href="#updateMarks" class="tablink"><i class="fa-solid fa-pen-to-square"></i> Update Marks</a>
  <a href="#generateResult" class="tablink"><i class="fa-solid fa-file-circle-check"></i> Generate Result</a>
  <a href="#changePassword" class="tablink"><i class="fa-solid fa-key"></i> Change Password</a>
  <a href="logout.php?user=teacher" class="logout-tab"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</aside>

<section class="content-area">

  <!-- DASHBOARD -->
  <section class="tab-content active" id="dashboard">
    <h2>Dashboard Overview</h2>
    <div class="cards">
        <div class="card"><?php echo $totalStudents; ?><br><span>Total Students</span></div>
        <div class="card"><?php echo $marksUploadedCount; ?><br><span>Marks Uploaded</span></div>
        <div class="card"><?php echo $resultsGeneratedCount; ?><br><span>Results Generated</span></div>
    </div>
  </section>

  <!-- PERSONAL INFO -->
  <section class="tab-content" id="personalInfo">
    <h2>Your Personal Information</h2>
    <div style="background:#f9f9f9;padding:20px;border-radius:8px;">
      <p><strong>Name:</strong> <?php echo htmlspecialchars($teacher['name']); ?></p>
      <p><strong>Username:</strong> <?php echo htmlspecialchars($teacher['username']); ?></p>
      <p><strong>Email:</strong> <?php echo htmlspecialchars($teacher['email'] ?? 'Not set'); ?></p>
      <p><strong>Phone:</strong> <?php echo htmlspecialchars($teacher['phone'] ?? 'Not set'); ?></p>
      <p><strong>Gender:</strong> <?php echo ucfirst(htmlspecialchars($teacher['gender'] ?? 'Not set')); ?></p>
      <p><strong>Faculty:</strong> <?php echo htmlspecialchars($teacher_faculty); ?></p>
      <p><strong>Subjects Taught:</strong> <?php echo htmlspecialchars(implode(', ', $teacher_subject_names)); ?></p>
      <p><strong>Registered On:</strong> <?php echo date('d M Y', strtotime($teacher['reg_date'])); ?></p>
    </div>
  </section>

  <!-- UPDATE MARKS -->
  <section class="tab-content" id="updateMarks">
    <h2>Update Student Marks</h2>
    <form method="post" action="upload_marks.php">
      <div class="form-group">
        <label>Select Class:</label>
        <select id="classSelect" name="class" required>
          <option value="">Select Class</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?php echo $c; ?>">Class <?php echo $c; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Select Section:</label>
        <select id="sectionSelect" name="section" required>
          <option value="">Select Section</option>
          <?php foreach ($sections as $s): ?>
            <option value="<?php echo $s; ?>">Section <?php echo $s; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Select Student:</label>
        <select id="studentSelect" name="student_id" required>
          <option value="">-- Select Student --</option>
        </select>
      </div>
      <div class="form-group">
        <label>Subject:</label>
        <input type="text" readonly value="<?php echo htmlspecialchars($teacher_subject_names[0]); ?>">
      </div>
      <div class="form-group">
        <label>Theory Marks (0-100):</label>
        <input type="number" name="marks" min="0" max="100" required placeholder="Enter marks out of 100">
      </div>
      <button type="submit">Save Marks</button>
    </form>
  </section>

  <!-- GENERATE RESULT -->
  <section class="tab-content" id="generateResult">
    <h2>Generate Student Result</h2>
    <form method="post" action="upload_result.php">
      <div class="form-group">
        <label>Select Class:</label>
        <select id="resultClassSelect" name="class" required>
          <option value="">Select Class</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?php echo $c; ?>">Class <?php echo $c; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Select Section:</label>
        <select id="resultSectionSelect" name="section" required>
          <option value="">Select Section</option>
          <?php foreach ($sections as $s): ?>
            <option value="<?php echo $s; ?>">Section <?php echo $s; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Select Student:</label>
        <select id="resultStudentSelect" name="student_id" required>
          <option value="">-- Select Student --</option>
        </select>
      </div>
      <button type="submit">Generate & Submit Result</button>
    </form>
  </section>

  <!-- CHANGE PASSWORD -->
  <section class="tab-content" id="changePassword">
    <h2>Change Your Password</h2>
    <?php if ($passwordMessage): ?>
      <div class="message <?php echo strpos($passwordMessage, 'successfully') !== false ? 'success' : 'error'; ?>">
        <?php echo htmlspecialchars($passwordMessage); ?>
      </div>
    <?php endif; ?>
    <form method="post">
      <div class="form-group">
        <label>Current Password:</label>
        <input type="password" name="old_password" required>
      </div>
      <div class="form-group">
        <label>New Password:</label>
        <input type="password" name="new_password" minlength="6" required>
      </div>
      <div class="form-group">
        <label>Confirm New Password:</label>
        <input type="password" name="confirm_password" minlength="6" required>
      </div>
      <button type="submit" name="change_password">Change Password</button>
    </form>
  </section>

</section>
</main>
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
// TAB SWITCHING
document.querySelectorAll('.tablink').forEach(link => {
    link.addEventListener('click', function(e) {
        if (this.classList.contains('logout-tab')) return; // Allow logout to work

        e.preventDefault();
        document.querySelectorAll('.tablink').forEach(l => l.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const targetId = this.getAttribute('href').substring(1);
        document.getElementById(targetId).classList.add('active');
    });
});

// STUDENT DROPDOWN FILTERING
const allStudents = <?php echo json_encode($allStudents); ?>;

function setupStudentDropdown(classId, sectionId, studentId) {
    const classSelect = document.getElementById(classId);
    const sectionSelect = document.getElementById(sectionId);
    const studentSelect = document.getElementById(studentId);

    function updateStudents() {
        const selectedClass = classSelect.value;
        const selectedSection = sectionSelect.value;
        studentSelect.innerHTML = '<option value="">-- Select Student --</option>';

        if (selectedClass && selectedSection) {
            const filtered = allStudents.filter(s => 
                s.class == selectedClass && s.section == selectedSection
            );
            filtered.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.student_id;
                opt.textContent = `${s.name} (Roll: ${s.roll})`;
                studentSelect.appendChild(opt);
            });
        }
    }

    classSelect.addEventListener('change', updateStudents);
    sectionSelect.addEventListener('change', updateStudents);
}

// Setup both forms
setupStudentDropdown('classSelect', 'sectionSelect', 'studentSelect');
setupStudentDropdown('resultClassSelect', 'resultSectionSelect', 'resultStudentSelect');
</script>
</body>
</html>