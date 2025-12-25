<?php
// admin_dashboard.php - FINAL VERSION WITH BEAUTIFUL ACTIVITY LOG
session_start();
include "db_connect.php";
include "functions.php"; // logActivity() & calculateGPA

if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

$students = $pdo->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
$teachers = $pdo->query("SELECT * FROM teachers")->fetchAll(PDO::FETCH_ASSOC);
$subjects = $pdo->query("SELECT * FROM subjects")->fetchAll(PDO::FETCH_ASSOC);

$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard - <?php echo htmlspecialchars($settings['site_title'] ?? 'RMS'); ?></title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="admin.css">
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

    <style>
       .sidebar a.active, .sidebar a:hover { background: #3e92cc; font-weight: bold; }
        .cards { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .card { flex: 1; min-width: 200px; padding: 18px; background: #f5f5f5; border-radius: 8px; text-align: center; box-shadow: 0 1px 4px rgba(0,0,0,0.05); }
        #unpublishedResults .unpub-card { 
            display: flex; justify-content: space-between; align-items: center; 
            border: 1px solid #ddd; border-radius: 8px; padding: 12px; margin: 10px 0; 
            background: #fafafa; box-shadow: 0 2px 5px rgba(0,0,0,0.08); 
        }
        #unpublishedResults .unpub-card button { 
            background: #1976d2; color: #fff; border: none; padding: 8px 14px; 
            border-radius: 4px; cursor: pointer; font-size: 14px;
        }
        #unpublishedResults .unpub-card button:hover { background: #155fa0; }
        .unpub-info { font-size: 15px; }
        .unpub-info strong { color: #2c3e50; }

        /* Result table style */
        #resultTable { margin-top: 15px; }
        #resultTable th { background: #eef5ff; }
        #resultSummary { margin-top: 20px; padding: 15px; background: #e8f5e8; border-radius: 8px; font-size: 16px; }
        #resultSummary strong { color: #155724; }

        /* Activity Log Beautiful Cards */
        #activityList .activity-card {
            background: white;
            padding: 16px;
            margin: 10px 0;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 6px solid #7f8c8d;
        }
        #activityList .activity-card.admin { border-left-color: #e74c3c; }
        #activityList .activity-card.teacher { border-left-color: #3498db; }
        #activityList .activity-card.student { border-left-color: #27ae60; }
        #activityList .activity-user {
            font-weight: bold;
            font-size: 15px;
            margin-bottom: 8px;
        }
        #activityList .activity-action {
            font-weight: bold;
            color: #2c3e50;
            font-size: 16px;
            margin: 8px 0;
        }
        #activityList .activity-time {
            color: #95a5a6;
            font-size: 13px;
            font-style: italic;
            text-align: right;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-left"><img src="logo.png" alt="logo" class="topbar-logo"></div>
    <div class="topbar-center">
        <h1 id="siteTitle"><?php echo htmlspecialchars($settings['site_title'] ?? 'RMS'); ?></h1>
        <p id="siteSubtitle"><?php echo htmlspecialchars($settings['site_subtitle'] ?? 'Manage Students, Marks and Results'); ?></p>
    </div>
    <div class="topbar-right">Welcome <?php echo htmlspecialchars($admin_name); ?></div>
</header>

<div class="container">
    <div class="sidebar">
        <a href="#dashboard" class="tablink active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="#personalInfo" class="tablink"><i class="fa-solid fa-user"></i> View User Info</a>
        <a href="#updateMarks" class="tablink"><i class="fa-solid fa-pen-to-square"></i> Update Marks</a>
        <a href="#updateResult" class="tablink"><i class="fa-solid fa-file-circle-check"></i> Update Result</a>
        <a href="#adminPanel" class="tablink"><i class="fa-solid fa-user-gear"></i> Admin Panel</a>
        <a href="#activityLog" class="tablink"><i class="fa-solid fa-list"></i> Activity Log</a>
        <a href="admin_login.php?logout=1" class="logout-tab"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="main">
        <!-- DASHBOARD -->
        <section class="tab-content active" id="dashboard">
            <h2>Dashboard Overview</h2>
            <div class="cards">
                <div class="card" id="totalStudents">--<br><span>Total Students</span></div>
                <div class="card" id="marksUpdated">--<br><span>Marks Records</span></div>
                <div class="card" id="resultsUploaded">--<br><span>Results Records</span></div>
            </div>
            <h3>Unpublished Results (Teacher Submitted)</h3>
            <div id="unpublishedResults">
                <p style="color:#555; padding:8px;">Loading...</p>
            </div>
        </section>

        <!-- VIEW USER INFO -->
        <section class="tab-content" id="personalInfo">
            <h2>View User Info</h2>
            <label>Type:</label>
            <select id="personTypeSelect">
                <option value="">Select Type</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select>
            <label>Faculty:</label>
            <select id="personFacultySelect">
                <option value="">Select Faculty</option>
                <option value="Science">Science</option>
                <option value="Computer Science">Computer Science</option>
            </select>
            <label>Name:</label>
            <select id="personNameSelect"><option value="">Select Name</option></select>
            <div id="personInfoCard" style="display:none;margin-top:12px;"></div>
        </section>

        <!-- UPDATE MARKS -->
        <section class="tab-content" id="updateMarks">
            <h2>Update / Review Marks</h2>
            <label>Class:</label>
            <select id="marksClassSelect">
                <option value="">Select Class</option>
                <option value="11">Class 11</option>
                <option value="12">Class 12</option>
            </select>
            <label>Section:</label>
            <select id="marksSectionSelect">
                <option value="">Select Section</option>
                <option value="A">A</option>
                <option value="B">B</option>
            </select>
            <label>Student:</label>
            <select id="marksStudentSelect"><option value="">Select Student</option></select>

            <div id="marksTableContainer" style="display:none;margin-top:20px;">
                <table id="marksTable" border="0" cellpadding="8" style="width:100%;border-collapse:collapse;background:#fff;">
                    <thead><tr style="background:#eef5ff"><th>Subject</th><th>Current Marks</th><th>Update Marks</th></tr></thead>
                    <tbody></tbody>
                </table>
                <div style="margin-top:12px;padding:10px;background:#f9f9f9;border-radius:6px;">
                    <label>Present Days: <input type="number" id="admin_present_days" min="0" value="0" style="width:80px"></label>
                    <label style="margin-left:16px">Absent Days: <input type="number" id="admin_absent_days" min="0" value="0" style="width:80px"></label>
                    <button id="saveMarksBtn" style="margin-left:20px;padding:8px 14px;background:#1976d2;color:#fff;border:none;border-radius:4px;cursor:pointer;">Save Marks</button>
                </div>
            </div>
        </section>

        <!-- UPDATE RESULT -->
        <section class="tab-content" id="updateResult">
            <h2>Update / Publish Result</h2>
            <label>Class:</label>
            <select id="resultClassSelect">
                <option value="">Select Class</option>
                <option value="11">Class 11</option>
                <option value="12">Class 12</option>
            </select>
            <label>Section:</label>
            <select id="resultSectionSelect">
                <option value="">Select Section</option>
                <option value="A">A</option>
                <option value="B">B</option>
            </select>
            <label>Student:</label>
            <select id="resultStudentSelect"><option value="">Select Student</option></select>

            <div id="resultContainer" style="display:none;margin-top:20px;">
                <div id="resultSummary"></div>
                <table id="resultTable" border="0" cellpadding="8" style="width:100%;border-collapse:collapse;background:#fff;margin-top:15px;">
                    <thead><tr style="background:#eef5ff"><th>Subject</th><th>Marks</th><th>GPA</th></tr></thead>
                    <tbody></tbody>
                </table>
                <div style="margin-top:15px;">
                    <button id="publishResultBtn" style="padding:10px 20px;background:#28a745;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:16px;">
                        <i class="fa-solid fa-check"></i> Publish Result
                    </button>
                    <button id="generateReportBtn" style="padding:10px 20px;background:#007bff;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:16px;margin-left:10px;">
                        <i class="fa-solid fa-file-pdf"></i> Download PDF
                    </button>
                </div>
            </div>
        </section>

        <!-- ADMIN PANEL -->
        <section class="tab-content" id="adminPanel">
            <h2>Admin Panel - Site Settings</h2>
            <form id="settingsForm" action="save_settings.php" method="POST">
                <label>Site Title</label>
                <input type="text" name="site_title" value="<?php echo htmlspecialchars($settings['site_title']); ?>" required>
                <label>Site Subtitle</label>
                <input type="text" name="site_subtitle" value="<?php echo htmlspecialchars($settings['site_subtitle']); ?>" required>
                <button type="submit">Apply</button>
            </form>
        </section>

        <!-- ACTIVITY LOG -->
        <section class="tab-content" id="activityLog">
            <h2>Activity Log</h2>
            <div id="activityList">
                <p style="text-align:center;color:#777;padding:20px;">Loading activity log...</p>
            </div>
        </section>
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
// Data loaded from PHP
let students = <?php echo json_encode($students, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
let teachers = <?php echo json_encode($teachers, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
let subjects = <?php echo json_encode($subjects, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;

// Helper
function byId(id) { return document.getElementById(id); }

// GPA calculation
function calculateGPA(marks) {
  marks = parseFloat(marks) || 0;
  if (marks >= 90) return 4.0;
  if (marks >= 80) return 3.6;
  if (marks >= 70) return 3.2;
  if (marks >= 60) return 2.8;
  if (marks >= 50) return 2.4;
  if (marks >= 40) return 2.0;
  if (marks >= 35) return 1.6;
  if (marks >= 32) return 1.2;
  return 0.0;
}

// Tab switching
document.querySelectorAll('.tablink').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.tablink').forEach(l => l.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(sec => sec.classList.remove('active'));
    link.classList.add('active');
    const targetId = link.getAttribute('href').substring(1);
    byId(targetId).classList.add('active');

    if (targetId === 'dashboard') refreshDashboardCounts();
    if (targetId === 'personalInfo') loadPersonNames();
    if (targetId === 'activityLog') loadActivityLog();
  });
});

// ------------------ VIEW USER INFO ------------------
function loadPersonNames() {
  const typeSelect = byId('personTypeSelect');
  const facultySelect = byId('personFacultySelect');
  const nameSelect = byId('personNameSelect');
  const infoCard = byId('personInfoCard');

  nameSelect.innerHTML = '<option value="">Select Name</option>';
  infoCard.style.display = 'none';
  infoCard.innerHTML = '';

  typeSelect.onchange = function () {
    const type = this.value;
    facultySelect.innerHTML = '<option value="">All Faculties</option><option value="Science">Science</option><option value="Computer Science">Computer Science</option>';
    nameSelect.innerHTML = '<option value="">Select Faculty First</option>';
    infoCard.style.display = 'none';

    if (type === 'teacher') {
      populateNames(teachers, 'teacher');
    }
  };

  facultySelect.onchange = function () {
    const type = typeSelect.value;
    const faculty = this.value;

    if (type === 'teacher') {
      const filtered = faculty ? teachers.filter(t => t.faculty === faculty) : teachers;
      populateNames(filtered, 'teacher');
    } else if (type === 'student' && faculty) {
      const filtered = students.filter(s => s.faculty === faculty);
      populateNames(filtered, 'student');
    } else if (type === 'student') {
      nameSelect.innerHTML = '<option value="">Select Faculty First</option>';
    }
  };

  function populateNames(data, type) {
    nameSelect.innerHTML = '<option value="">Select Name</option>';
    if (data.length === 0) {
      nameSelect.innerHTML += '<option value="">No users found</option>';
      return;
    }

    data.sort((a, b) => a.name.localeCompare(b.name));

    data.forEach(item => {
      const opt = document.createElement('option');
      opt.value = type === 'teacher' ? item.teacher_id : item.student_id;
      let label = item.name;
      if (type === 'student') {
        label += ` (Class ${item.class}${item.section}, Roll: ${item.roll || 'N/A'})`;
      } else {
        label += ` (${item.subject || 'No Subject'})`;
      }
      opt.textContent = label;
      nameSelect.appendChild(opt);
    });
  }

  nameSelect.onchange = function () {
    const id = this.value;
    const type = typeSelect.value;
    if (!id || !type) {
      infoCard.style.display = 'none';
      return;
    }

    const user = type === 'teacher'
      ? teachers.find(t => t.teacher_id == id)
      : students.find(s => s.student_id == id);

    if (!user) {
      infoCard.innerHTML = '<p style="color:red;">User not found!</p>';
      infoCard.style.display = 'block';
      return;
    }

    let html = `<div style="background:#f9f9f9;padding:15px;border-radius:8px;">`;
    html += `<strong style="font-size:18px;color:#1976d2;">${user.name}</strong><br><br>`;
    html += `<strong>ID:</strong> ${type === 'teacher' ? user.teacher_id : user.student_id}<br>`;
    html += `<strong>Username:</strong> ${user.username || '-'}<br>`;
    html += `<strong>Email:</strong> ${user.email || '-'}<br>`;
    html += `<strong>Phone:</strong> ${user.phone || '-'}<br>`;
    html += `<strong>Gender:</strong> ${user.gender || '-'}<br>`;
    html += `<strong>Faculty:</strong> ${user.faculty || '-'}<br>`;
    if (type === 'teacher') {
      html += `<strong>Subject:</strong> ${user.subject || '-'}<br>`;
    } else {
      html += `<strong>Class & Section:</strong> ${user.class} ${user.section}<br>`;
      html += `<strong>Roll No:</strong> ${user.roll || '-'}<br>`;
    }
    html += `<strong>Registered:</strong> ${user.reg_date}<br>`;
    html += `</div>`;

    infoCard.innerHTML = html;
    infoCard.style.display = 'block';
  };
}

// ------------------ DASHBOARD & UNPUBLISHED RESULTS ------------------
async function refreshDashboardCounts() {
  try {
    const resp = await fetch('dashboard_summary.php');
    if (!resp.ok) throw new Error('Network error');
    const data = await resp.json();

    byId('totalStudents').innerHTML = `${data.totalStudents || 0}<br><span>Total Students</span>`;
    byId('marksUpdated').innerHTML = `${data.marksCount || 0}<br><span>Marks Records</span>`;
    byId('resultsUploaded').innerHTML = `${data.resultsCount || 0}<br><span>Results Records</span>`;

    const container = byId('unpublishedResults');
    container.innerHTML = '';
    const unpub = data.unpublishedResults || [];

    if (unpub.length === 0) {
      container.innerHTML = '<p style="color:#555;padding:10px;">No unpublished results at the moment.</p>';
      return;
    }

    unpub.forEach(r => {
      const div = document.createElement('div');
      div.className = 'unpub-card';

      const info = document.createElement('div');
      info.className = 'unpub-info';
      info.innerHTML = `
        <strong>${r.student_name || 'Unknown'}</strong><br>
        Student ID: ${r.student_id || '-'} | Submitted by: <strong>${r.teacher_name || 'Teacher'}</strong>
      `;

      const btnDiv = document.createElement('div');
      const btn = document.createElement('button');
      btn.textContent = 'Review Marks';
      btn.onclick = () => reviewUnpublishedResult(r);
      btnDiv.appendChild(btn);

      div.appendChild(info);
      div.appendChild(btnDiv);
      container.appendChild(div);
    });
  } catch (e) {
    console.error(e);
    byId('unpublishedResults').innerHTML = '<p style="color:red;">Failed to load data.</p>';
  }
}

async function reviewUnpublishedResult(r) {
  const student_id = parseInt(r.student_id);
  if (!student_id) return alert('Invalid student ID');

  const student = students.find(s => parseInt(s.student_id) === student_id);
  if (!student) return alert('Student not found');

  const class_val = student.class;
  const section_val = student.section;

  document.querySelector('[href="#updateMarks"]').click();

  byId('marksClassSelect').value = class_val;
  byId('marksSectionSelect').value = section_val;

  await populateStudents('marksStudentSelect', class_val, section_val);

  setTimeout(() => {
    byId('marksStudentSelect').value = student_id;
    byId('marksStudentSelect').dispatchEvent(new Event('change'));
    byId('marksTableContainer').scrollIntoView({ behavior: 'smooth' });
  }, 800);
}

// ------------------ POPULATE STUDENTS ------------------
async function populateStudents(selectId, classVal = '', section = '') {
  const sel = byId(selectId);
  sel.innerHTML = '<option value="">Loading...</option>';

  if (!classVal || !section) {
    sel.innerHTML = '<option value="">Select Class & Section first</option>';
    return;
  }

  try {
    const resp = await fetch(`fetch_students.php?class=${encodeURIComponent(classVal)}&section=${encodeURIComponent(section)}`);
    if (!resp.ok) throw new Error();
    const data = await resp.json();

    sel.innerHTML = '<option value="">Select Student</option>';
    data.forEach(stu => {
      const opt = document.createElement('option');
      opt.value = stu.student_id;
      opt.textContent = `${stu.name} (Roll: ${stu.roll || 'N/A'})`;
      opt.dataset.faculty = stu.faculty;
      opt.dataset.class = stu.class;
      opt.dataset.section = stu.section;
      opt.dataset.roll = stu.roll;
      sel.appendChild(opt);
    });
  } catch (err) {
    sel.innerHTML = '<option value="">Error loading students</option>';
  }
}

// For Update Marks
byId('marksClassSelect').addEventListener('change', () => populateStudents('marksStudentSelect', byId('marksClassSelect').value, byId('marksSectionSelect').value));
byId('marksSectionSelect').addEventListener('change', () => populateStudents('marksStudentSelect', byId('marksClassSelect').value, byId('marksSectionSelect').value));

// For Update Result
byId('resultClassSelect').addEventListener('change', () => populateStudents('resultStudentSelect', byId('resultClassSelect').value, byId('resultSectionSelect').value));
byId('resultSectionSelect').addEventListener('change', () => populateStudents('resultStudentSelect', byId('resultClassSelect').value, byId('resultSectionSelect').value));

// Load marks for Update Marks tab
byId('marksStudentSelect').addEventListener('change', async function() {
  const studentId = this.value;
  const tbody = document.querySelector('#marksTable tbody');
  tbody.innerHTML = '';
  if (!studentId) {
    byId('marksTableContainer').style.display = 'none';
    return;
  }
  byId('marksTableContainer').style.display = 'block';

  const faculty = this.selectedOptions[0].dataset.faculty;
  try {
    const res = await fetch(`get_marks_for_student.php?student_id=${encodeURIComponent(studentId)}`);
    const existing = await res.json();

    subjects.filter(sub => sub.faculty === faculty).forEach(sub => {
      const markObj = existing.find(m => String(m.subject_id) === String(sub.subject_id)) || {};
      const current = parseInt(markObj.theory_marks || 0);

      const tr = document.createElement('tr');
      tr.dataset.subjectId = sub.subject_id;
      tr.innerHTML = `
        <td style="text-align:left">${sub.name}</td>
        <td style="text-align:center">${current}</td>
        <td style="text-align:center"><input type="number" min="0" max="100" value="${current}" style="width:80px;"></td>
      `;
      tbody.appendChild(tr);
    });
  } catch (err) {
    alert('Failed to load marks');
  }
});

// Save Marks
byId('saveMarksBtn').addEventListener('click', async () => {
  const studentId = byId('marksStudentSelect').value;
  if (!studentId) return alert('Select a student');

  const rows = document.querySelectorAll('#marksTable tbody tr');
  const marks = [];
  rows.forEach(r => {
    const subject_id = parseInt(r.dataset.subjectId);
    const val = parseInt(r.querySelector('input').value) || 0;
    marks.push({ subject_id, marks: val });
  });

  const payload = {
    student_id: parseInt(studentId),
    marks: marks,
    present_days: parseInt(byId('admin_present_days').value) || 0,
    absent_days: parseInt(byId('admin_absent_days').value) || 0
  };

  try {
    const res = await fetch('admin_update_marks.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();
    alert(result.message || 'Marks saved successfully!');
    byId('marksStudentSelect').dispatchEvent(new Event('change'));
  } catch (e) {
    alert('Error saving marks');
  }
});

// Load result when student selected in Update Result tab
byId('resultStudentSelect').addEventListener('change', async function() {
  const studentId = this.value;
  const tbody = document.querySelector('#resultTable tbody');
  const summaryDiv = byId('resultSummary');
  tbody.innerHTML = '';
  summaryDiv.innerHTML = '';
  byId('resultContainer').style.display = 'none';

  if (!studentId) return;

  const selectedOption = this.selectedOptions[0];
  const studentName = selectedOption.textContent.split(' (')[0];
  const faculty = selectedOption.dataset.faculty;
  const classVal = selectedOption.dataset.class;
  const sectionVal = selectedOption.dataset.section;
  const roll = selectedOption.dataset.roll;

  try {
    const res = await fetch(`get_marks_for_student.php?student_id=${encodeURIComponent(studentId)}`);
    const marksData = await res.json();

    const facultySubjects = subjects.filter(s => s.faculty === faculty);

    let totalMarks = 0;
    let totalGPA = 0;
    let subjectCount = facultySubjects.length;

    const rows = [];
    facultySubjects.forEach(sub => {
      const markObj = marksData.find(m => m.subject_id == sub.subject_id) || { theory_marks: 0 };
      const marks = parseInt(markObj.theory_marks || 0);
      const gpa = calculateGPA(marks);
      totalMarks += marks;
      totalGPA += gpa;

      rows.push(`
        <tr>
          <td>${sub.name}</td>
          <td>${marks}</td>
          <td>${gpa.toFixed(2)}</td>
        </tr>
      `);
    });

    const percentage = subjectCount > 0 ? ((totalMarks / (subjectCount * 100)) * 100).toFixed(2) : 0;
    const overallGPA = subjectCount > 0 ? (totalGPA / subjectCount).toFixed(2) : '0.00';
    const passFail = percentage >= 40 ? 'Pass' : 'Fail';

    summaryDiv.innerHTML = `
      <strong>Student:</strong> ${studentName}<br>
      <strong>Roll:</strong> ${roll} | <strong>Class:</strong> ${classVal} ${sectionVal} | <strong>Faculty:</strong> ${faculty}<br><br>
      <strong>Total Marks:</strong> ${totalMarks} / ${subjectCount * 100} &nbsp; | &nbsp;
      <strong>Percentage:</strong> ${percentage}% &nbsp; | &nbsp;
      <strong>GPA:</strong> ${overallGPA} &nbsp; | &nbsp;
      <strong>Result:</strong> <span style="color:${passFail === 'Pass' ? 'green' : 'red'};font-weight:bold;">${passFail}</span>
    `;

    tbody.innerHTML = rows.join('');
    byId('resultContainer').style.display = 'block';

    window.currentResultData = {
      collegeName: "<?php echo htmlspecialchars($settings['site_title'] ?? 'Result Management System'); ?>",
      collegeSubtitle: "<?php echo htmlspecialchars($settings['site_subtitle'] ?? ''); ?>",
      studentName, roll, class: classVal, section: sectionVal, faculty,
      subjects: facultySubjects.map(sub => ({
        name: sub.name,
        marks: marksData.find(m => m.subject_id == sub.subject_id)?.theory_marks || 0,
        gpa: calculateGPA(marksData.find(m => m.subject_id == sub.subject_id)?.theory_marks || 0)
      })),
      totalMarks, maxMarks: subjectCount * 100, percentage, overallGPA, passFail
    };

    window.currentStudentId = studentId;

  } catch (err) {
    alert('Failed to load result');
  }
});

// Publish Result
byId('publishResultBtn').addEventListener('click', async () => {
  if (!window.currentStudentId) return alert('No student selected');

  const btn = byId('publishResultBtn');
  const originalText = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Publishing...';

  try {
    const res = await fetch('admin_publish_result.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ student_id: window.currentStudentId })
    });

    const result = await res.json();

    if (result.status === 'success') {
      let msg = result.message;
      if (result.details) {
        msg += `\n\nPercentage: ${result.details.percentage}%\nGPA: ${result.details.gpa}\nResult: ${result.details.result}`;
      }
      alert(msg);

      refreshDashboardCounts();
      byId('resultStudentSelect').dispatchEvent(new Event('change'));
    } else {
      alert('Failed: ' + (result.message || 'Unknown error'));
    }
  } catch (e) {
    console.error(e);
    alert('Connection error. Please try again.');
  } finally {
    btn.disabled = false;
    btn.innerHTML = originalText;
  }
});

// Generate PDF
byId('generateReportBtn').addEventListener('click', () => {
  if (!window.currentResultData) return alert('No result to download');

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();

  const data = window.currentResultData;

  doc.setFontSize(20);
  doc.text(data.collegeName, 105, 20, { align: 'center' });
  doc.setFontSize(12);
  doc.text(data.collegeSubtitle, 105, 28, { align: 'center' });
  doc.setFontSize(14);
  doc.text('Academic Result', 105, 40, { align: 'center' });

  doc.line(20, 45, 190, 45);

  doc.setFontSize(12);
  doc.text(`Name: ${data.studentName}`, 20, 55);
  doc.text(`Roll No: ${data.roll}`, 20, 63);
  doc.text(`Class: ${data.class} Section: ${data.section}`, 20, 71);
  doc.text(`Faculty: ${data.faculty}`, 20, 79);

  const tableData = data.subjects.map(s => [s.name, s.marks, s.gpa.toFixed(2)]);
  doc.autoTable({
    head: [['Subject', 'Marks', 'GPA']],
    body: tableData,
    startY: 95,
    theme: 'grid'
  });

  const finalY = doc.lastAutoTable.finalY + 10;
  doc.setFontSize(14);
  doc.text(`Total Marks: ${data.totalMarks} / ${data.maxMarks}`, 20, finalY);
  doc.text(`Percentage: ${data.percentage}%`, 20, finalY + 8);
  doc.text(`Overall GPA: ${data.overallGPA}`, 20, finalY + 16);
  doc.setFontSize(16);
  doc.text(`Result: ${data.passFail}`, 20, finalY + 28, { color: data.passFail === 'Pass' ? [0,128,0] : [255,0,0] });

  doc.setFontSize(10);
  doc.text('Generated on: ' + new Date().toLocaleDateString(), 20, 280);

  doc.save(`${data.studentName.replace(/ /g, '_')}_Result.pdf`);
});

// ------------------ ACTIVITY LOG ------------------
function timeAgo(date) {
  if (isNaN(date.getTime())) return "Unknown time";

  const now = new Date();
  const seconds = Math.floor((now - date) / 1000);
  if (seconds < 60) return "Just now";
  if (seconds < 3600) return Math.floor(seconds / 60) + " min ago";
  if (seconds < 86400) return Math.floor(seconds / 3600) + " hr ago";
  const days = Math.floor(seconds / 86400);
  if (days === 1) return "Yesterday";
  if (days < 7) return days + " days ago";
  const options = { day: 'numeric', month: 'short', year: 'numeric' };
  return date.toLocaleDateString(undefined, options);
}

async function loadActivityLog() {
  const container = byId('activityList');
  container.innerHTML = '<p style="text-align:center;color:#777;padding:20px;">Loading activity log...</p>';

  try {
    const res = await fetch('admin_activitylog.php');
    const logs = await res.json();

    if (logs.error) {
      container.innerHTML = `<div style="color:red;text-align:center;">${logs.error}</div>`;
      return;
    }

    if (logs.length === 0) {
      container.innerHTML = '<p style="text-align:center;color:#777;padding:30px;">No activity recorded yet.</p>';
      return;
    }

    container.innerHTML = logs.map(log => {
      const dateObj = new Date(log.created_at);

      const time = timeAgo(dateObj);

      let colorClass = '';
      if (log.user_type === 'admin') colorClass = 'admin';
      if (log.user_type === 'teacher') colorClass = 'teacher';
      if (log.user_type === 'student') colorClass = 'student';

      return `
        <div class="activity-card ${colorClass}">
          <div class="activity-user">
            ${(log.user_type || 'user').toUpperCase()}

          </div>
      <div class="activity-action">
  ${log.activity || 'Activity performed'}
</div>

          <div class="activity-time">
            ${time}
          </div>
        </div>
      `;
    }).join('');
  } catch (err) {
    container.innerHTML = `<div style="text-align:center;padding:20px;color:red;">Failed to load activity log.</div>`;
  }
}

// Initial load
refreshDashboardCounts();
loadActivityLog();
</script>
</body>
</html>