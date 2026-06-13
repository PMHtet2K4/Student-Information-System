<?php
include "allDataRetrieve.php";

$totalStudent     = $_SESSION['totalStudent'] ?? 0;
$totalTeacher     = $_SESSION['totalTeacher'] ?? 0;
$totalDepartment  = $_SESSION['totalDepartment'] ?? 0;
$totalCourse      = $_SESSION['totalCourse'] ?? 0;
$allStudent       = $_SESSION['allStudent'] ?? [];
$allTeacher       = $_SESSION['allTeacher'] ?? [];
$allDepartment    = $_SESSION['allDepartment'] ?? [];
$allCourse        = $_SESSION['allCourse'] ?? [];
$allAssessmentPlan= $_SESSION['allAssessmentPlan'] ?? [];
$allEnrollment    = $_SESSION['allEnrollment'] ?? [];
$allMarks         = $_SESSION['allMarks'] ?? [];
$allResults       = $_SESSION['allResults'] ?? [];
$resultsByStudent = $_SESSION['resultsByStudent'] ?? [];
$adminName        = $_SESSION['admin_name'] ?? ($_SESSION['name'] ?? '');

$marksJson = json_encode(
    array_values($allMarks),
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SiS Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
:root {
  --primary: #2EAEBF;
  --primary-dark: #2592A6;
  --primary-light: #5DC8D5;
  --success: #10B981;
  --danger: #EF4444;
  --white: #ffffff;
  --gray-50: #f8fafc;
  --gray-100: #f1f5f9;
  --gray-200: #e2e8f0;
  --gray-300: #cbd5e1;
  --gray-500: #64748b;
  --gray-600: #475569;
  --gray-700: #334155;
  --gray-900: #0f172a;
  --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
  --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
  --border-radius: 12px;
  --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

body {
  background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
  min-height: 100vh;
  color: var(--gray-900);
}

.navbar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 70px;
  background: var(--white);
  backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--gray-200);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 2rem;
  z-index: 1000;
  box-shadow: var(--shadow-sm);
}

.save-alert {
  position: fixed;
  top: 80px;
  left: 50%;
  transform: translateX(-50%) translateY(-12px);
  min-width: 280px;
  max-width: 820px;
  background: #fff;
  border-radius: 10px;
  padding: 0.6rem 1rem;
  box-shadow: 0 8px 24px rgba(2,6,23,0.12);
  display: flex;
  align-items: center;
  gap: 0.75rem;
  border: 1px solid rgba(15,23,42,0.06);
  opacity: 0;
  pointer-events: none;
  transition: transform 260ms cubic-bezier(.2,.9,.2,1), opacity 260ms ease;
  z-index: 2005;
}
.save-alert.show { transform: translateX(-50%) translateY(0); opacity: 1; pointer-events: auto; }
.save-alert .dot { width: 10px; height: 10px; border-radius: 50%; }
.save-alert.info { border-left: 4px solid var(--primary); }
.save-alert.success { border-left: 4px solid var(--success); }
.save-alert.error { border-left: 4px solid var(--danger); }
.save-alert .message { color: var(--gray-900); font-weight:700; font-size:0.95rem; }
.save-alert .sub { color: var(--gray-600); font-weight:500; font-size:0.85rem; }
.save-alert .close-btn { margin-left:auto; background:transparent; border:none; cursor:pointer; font-size:1rem; color:var(--gray-600); }

.logo {
  font-size: 1.75rem;
  font-weight: 800;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  letter-spacing: -0.02em;
}

.profile-container { position: relative; }

.profile-logo {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--white);
  font-size: 1.25rem;
  font-weight: 600;
  cursor: pointer;
  transition: var(--transition);
  box-shadow: var(--shadow-md);
  border: none;
}

.profile-logo:hover {
  transform: scale(1.05) translateY(-2px);
  box-shadow: var(--shadow-lg);
}

.profile-dropdown {
  position: absolute;
  top: 65px;
  right: 0;
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-xl);
  width: 280px;
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: var(--transition);
  z-index: 1001;
  overflow: hidden;
}

.profile-dropdown.open {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}

.profile-dropdown::before {
  content: '';
  position: absolute;
  top: -8px;
  right: 20px;
  width: 16px;
  height: 16px;
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-bottom: none;
  border-left: none;
  transform: rotate(-45deg);
  z-index: -1;
}

.profile-header {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: var(--white);
  padding: 1.5rem;
  text-align: center;
  border-bottom: 1px solid var(--primary-dark);
}

.profile-avatar {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.75rem;
  margin: 0 auto 1rem;
  border: 2px solid var(--white);
}

.profile-name { font-size: 1.125rem; font-weight: 700; margin-bottom: 0.25rem; }
.profile-role { font-size: 0.875rem; opacity: 0.9; }
.profile-menu { padding: 0.75rem 0; }

.profile-menu-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.875rem 1.5rem;
  background: transparent;
  border: none;
  color: var(--gray-700);
  font-size: 0.95rem;
  font-weight: 500;
  cursor: pointer;
  width: 100%;
  text-align: left;
  transition: var(--transition);
}

.profile-menu-item:hover {
  background: var(--gray-50);
  color: var(--primary);
  padding-left: 1.75rem;
}

.profile-menu-item.logout {
  border-top: 1px solid var(--gray-200);
  color: var(--danger);
}

.profile-menu-item.logout:hover {
  background: rgba(239, 68, 68, 0.08);
  color: var(--danger);
}

.control-panel-btn {
  position: fixed;
  top: 90px;
  left: 2rem;
  width: auto;
  padding: 0.75rem 1.25rem;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: var(--white);
  border: none;
  border-radius: 10px;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  z-index: 1002;
  box-shadow: var(--shadow-md);
  transition: var(--transition);
}

.control-panel-btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-xl);
}

.toggle-panel {
  position: fixed;
  top: 140px;
  left: 2rem;
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--border-radius);
  padding: 1.25rem 1rem;
  box-shadow: var(--shadow-xl);
  z-index: 1001;
  width: 200px;
  transform: translateX(-100%);
  opacity: 0;
  visibility: hidden;
  transition: var(--transition);
  max-height: 320px;
  overflow-y: auto;
  overflow-x: hidden;
  padding-right: 8px;
}

.toggle-panel.open {
  transform: translateX(0);
  opacity: 1;
  visibility: visible;
}

.toggle-panel::before {
  content: '';
  position: absolute;
  top: -10px;
  left: 20px;
  width: 20px;
  height: 20px;
  background: var(--white);
  transform: rotate(45deg);
  border: 1px solid var(--gray-200);
  border-top: none;
  border-right: none;
  z-index: -1;
}

.toggle-btn {
  width: 100%;
  padding: 0.75rem 0.875rem;
  margin-bottom: 0.5rem;
  border: 2px solid transparent;
  background: transparent;
  color: var(--gray-700);
  font-weight: 600;
  font-size: 0.875rem;
  line-height: 1.3;
  border-radius: 8px;
  cursor: pointer;
  transition: var(--transition);
  text-align: left;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.toggle-btn:hover {
  background: linear-gradient(135deg, var(--primary-light), var(--primary));
  color: var(--white);
  border-color: var(--primary);
  transform: translateX(4px);
}

.toggle-btn.active {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: var(--white);
  border-color: var(--primary-dark);
  box-shadow: 0 4px 12px rgba(46, 174, 191, 0.25);
}

.toggle-panel::-webkit-scrollbar { width: 8px; }
.toggle-panel::-webkit-scrollbar-track { background: transparent; }
.toggle-panel::-webkit-scrollbar-thumb {
  background: rgba(100,116,139,0.35);
  border-radius: 10px;
}
.toggle-panel::-webkit-scrollbar-thumb:hover { background: rgba(100,116,139,0.55); }

.main {
  margin-top: 70px;
  padding: 2.5rem 2rem;
  min-height: calc(100vh - 70px);
  padding-left: 240px;
}

.section { display: none; }
.section.active { display: block; }

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 2rem;
  margin-top: 1rem;
}

.stat-card {
  background: var(--white);
  padding: 2.5rem 2rem;
  border-radius: var(--border-radius);
  border: 1px solid var(--gray-200);
  text-align: center;
  cursor: pointer;
  transition: var(--transition);
  position: relative;
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 5px;
  background: linear-gradient(90deg, var(--primary), var(--primary-light));
}

.stat-card:hover {
  transform: translateY(-10px);
  box-shadow: var(--shadow-xl);
  border-color: var(--primary);
}

.stat-icon {
  width: 70px;
  height: 70px;
  border-radius: 20px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
  font-size: 1.75rem;
  color: var(--white);
  box-shadow: var(--shadow-md);
}

.stat-number {
  font-size: 3rem;
  font-weight: 800;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  margin-bottom: 0.5rem;
}

.stat-label {
  font-size: 1rem;
  color: var(--gray-600);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.table-container {
  background: var(--white);
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-md);
  overflow: auto;
  border: 1px solid var(--gray-200);
  margin-top: 1.5rem;
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: var(--white);
  padding: 1.5rem 2rem;
}

.table-title {
  font-size: 1.75rem;
  font-weight: 800;
  margin: 0;
}

.section-subtitle {
  color: var(--gray-500);
  font-size: 1rem;
  margin-top: 0.25rem;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th {
  background: #f8fafc;
  padding: 1.25rem 1.5rem;
  text-align: left;
  font-weight: 700;
  font-size: 0.875rem;
  color: var(--gray-800);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  border-bottom: 2px solid var(--gray-200);
}

td {
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--gray-100);
  vertical-align: middle;
}

tr:hover {
  background: linear-gradient(90deg, rgba(46, 174, 191, 0.04), transparent);
}

tr:last-child td { border-bottom: none; }

.action-buttons {
  display: flex;
  gap: 0.5rem;
}

.btn {
  padding: 0.5rem 1rem;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.8rem;
  cursor: pointer;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.btn-edit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
.btn-delete { background: linear-gradient(135deg, var(--danger), #dc2626); color: white; }
.btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
.btn-secondary { background: var(--gray-200); color: var(--gray-800); }

.btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-lg);
}

.search-box {
  margin: 20px 0;
  padding: 20px;
  background: var(--gray-50);
  border-radius: var(--border-radius);
  border: 1px solid var(--gray-200);
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(2,6,23,0.45);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 2000;
  padding: 20px;
}
.modal-backdrop.open { display:flex; }

.modal {
  background: var(--white);
  width: 760px;
  max-width: calc(100% - 40px);
  border-radius: 14px;
  box-shadow: 0 20px 40px rgba(2,6,23,0.25);
  overflow: auto;
  max-height: 92vh;
  transform: translateY(-8px);
  opacity: 0;
  transition: transform 220ms var(--transition), opacity 220ms var(--transition);
}
.modal-backdrop.open .modal { transform: translateY(0); opacity: 1; }

.modal-header {
  padding: 1rem 1.25rem;
  display:flex;
  align-items:center;
  justify-content:space-between;
  background: linear-gradient(90deg, var(--primary), var(--primary-dark));
  color: #fff;
  border-top-left-radius: 14px;
  border-top-right-radius: 14px;
}

.modal-header h3 { margin:0; font-size:1.125rem; font-weight:700; }

.result-time-close {
  background: #fee2e2 !important;
  border: 1px solid #fca5a5 !important;
  color: #b91c1c !important;
}

.result-time-close:hover {
  background: #fecaca !important;
  color: #991b1b !important;
}

.modal-body {
  padding: 1rem 1.25rem;
  display: grid;
  gap: 0.75rem;
  grid-template-columns: repeat(3, 1fr);
  grid-auto-rows: auto;
}

.modal-body .field { display:flex; flex-direction:column; }

.modal-body label {
  font-size:0.75rem;
  color:var(--gray-600);
  margin-bottom:6px;
  text-transform:uppercase;
  letter-spacing:0.04em;
}

.modal-footer {
  padding: 0.75rem 1.25rem;
  display:flex;
  gap:0.5rem;
  justify-content:flex-end;
  border-bottom-left-radius: 14px;
  border-bottom-right-radius: 14px;
}

.modal input[type="text"],
.modal input[type="number"],
.modal input[type="email"],
.modal input[type="date"],
.modal input[type="password"],
.modal input[type="datetime-local"],
.modal select,
.modal textarea {
  padding:0.6rem 0.75rem;
  border:1px solid var(--gray-200);
  border-radius:10px;
  box-shadow: inset 0 1px 0 rgba(255,255,255,0.6);
  transition: box-shadow 160ms, border-color 160ms;
}

.modal input::placeholder { color:var(--gray-400); }

.modal input:focus,
.modal select:focus,
.modal textarea:focus {
  outline:none;
  border-color: var(--primary-dark);
  box-shadow: 0 6px 18px rgba(46,174,191,0.12);
}

.modal .full { grid-column: 1 / -1; }

@media (max-width: 1024px) {
  .main { padding-left: 2rem; }
  .toggle-panel {
    left: 1rem;
    right: 1rem;
    width: auto;
    max-width: 280px;
    margin: 0 auto;
  }
  .modal-body { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
  .navbar { padding: 0 1rem; }
  .control-panel-btn {
    top: 85px;
    left: 1rem;
    padding: 0.625rem 1rem;
    font-size: 0.85rem;
  }
  .toggle-panel {
    top: 130px;
    left: 1rem;
    right: 1rem;
    width: auto;
  }
  .main {
    padding: 2rem 1rem;
    padding-left: 1rem;
  }
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }
  .toggle-btn {
    padding: 0.625rem 0.75rem;
    font-size: 0.85rem;
    gap: 0.625rem;
  }
  th, td { padding: 1rem 0.75rem; }
  .table-header { padding: 1.25rem 1rem; }
  .profile-dropdown { width: 260px; }
}

@media (max-width: 480px) {
  .logo { font-size: 1.5rem; }
  .stats-grid { gap: 1rem; }
  .stat-card { padding: 2rem 1.5rem; }
  .profile-dropdown { width: 100%; right: -10px; }
  .modal-body { grid-template-columns: 1fr; }
}
</style>
</head>

<body>
<div class="navbar">
  <div class="logo">SiS Admin</div>
  <div class="profile-container">
    <button class="profile-logo" onclick="toggleProfileDropdown()" title="Admin Profile">👤</button>
    <div class="profile-dropdown" id="profileDropdown">
      <div class="profile-header">
        <div class="profile-avatar">👤</div>
        <div class="profile-name"><?php echo htmlspecialchars($adminName); ?></div>
        <div class="profile-role">Admin</div>
      </div>
      <div class="profile-menu">
        <button class="profile-menu-item logout" onclick="logout()">🚪 Logout</button>
      </div>
    </div>
  </div>
</div>

<button class="control-panel-btn" onclick="togglePanel()" id="controlPanelBtn">☰ Control Panel</button>

<div id="saveAlert" class="save-alert info" role="status" aria-live="polite" style="display:none">
  <div class="dot" style="background:var(--primary)"></div>
  <div>
    <div class="message" id="saveAlertMsg">Saving changes...</div>
    <div class="sub" id="saveAlertSub" style="display:none"></div>
  </div>
  <button class="close-btn" id="saveAlertClose" title="Dismiss" onclick="hideSaveAlert()">✕</button>
</div>

<div class="toggle-panel" id="togglePanel">
  <button class="toggle-btn active" onclick="showSection('dashboard', this)">📊 Dashboard</button>
  <button class="toggle-btn" onclick="showSection('students', this)">👥 Students</button>
  <button class="toggle-btn" onclick="showSection('enrollment', this)">📝 Enrollment</button>
  <button class="toggle-btn" onclick="showSection('teachers', this)">👨‍🏫 Teachers</button>
  <button class="toggle-btn" onclick="showSection('departments', this)">🏢 Departments</button>
  <button class="toggle-btn" onclick="showSection('courses', this)">📚 Courses</button>
  <button class="toggle-btn" onclick="showSection('assessment', this)">📋 Assessment Plan</button>
  <button class="toggle-btn" onclick="showSection('marks', this)">🧾 Marks</button>
  <button class="toggle-btn" onclick="showSection('results', this)">🧾 Results</button>
</div>

<div class="main">

  <div id="dashboard" class="section active">
    <h1 style="font-size: 2.25rem; font-weight: 800; margin-bottom: 1rem; color: var(--gray-900);">Dashboard Overview</h1>
    <p style="color: var(--gray-600); margin-bottom: 2rem; font-size: 1.125rem; max-width: 600px;">Welcome back, Administrator. Here's your system overview with key metrics at a glance.</p>

    <div class="stats-grid">
      <div class="stat-card" onclick="goToSection('students')" role="button" aria-label="View students">
        <div class="stat-icon">👥</div>
        <div class="stat-number"><?php echo htmlspecialchars($totalStudent['student_count'] ?? 0); ?></div>
        <div class="stat-label">Total Students</div>
      </div>
      <div class="stat-card" onclick="goToSection('teachers')" role="button" aria-label="View teachers">
        <div class="stat-icon">👨‍🏫</div>
        <div class="stat-number"><?php echo htmlspecialchars($totalTeacher['teacher_count'] ?? 0); ?></div>
        <div class="stat-label">Total Teachers</div>
      </div>
      <div class="stat-card" onclick="goToSection('courses')" role="button" aria-label="View courses">
        <div class="stat-icon">📚</div>
        <div class="stat-number"><?php echo htmlspecialchars($totalCourse['course_count'] ?? 0); ?></div>
        <div class="stat-label">Total Courses</div>
      </div>
      <div class="stat-card" onclick="goToSection('departments')" role="button" aria-label="View departments">
        <div class="stat-icon">🏢</div>
        <div class="stat-number"><?php echo htmlspecialchars($totalDepartment['department_count'] ?? 0); ?></div>
        <div class="stat-label">Total Departments</div>
      </div>
    </div>
  </div>

  <div id="students" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Students Management</h1>
        <p class="section-subtitle">Manage student records and enrollment details</p>
      </div>
      <button class="btn btn-primary" onclick="location.href='addStudent.html'">➕ Add Student</button>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Student</h3>
      <div style="font-weight:800; font-size:1em; color:var(--primary); margin-bottom:15px;">
        Total Students :
        <span id="studentTotalCount"><?= count($allStudent); ?></span>
      </div>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Student Name</label>
          <input type="text" id="searchStudentName" placeholder="Enter student name..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterStudentTable()">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Major</label>
          <select id="searchMajor" onchange="filterStudentTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
            <option value="">-- All --</option>
            <option value="CS">CS</option>
            <option value="CT">CT</option>
            <option value="CST">CST</option>
          </select>
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Status</label>
          <select id="searchStatus" onchange="filterStudentTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
            <option value="">-- All --</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <button class="btn btn-primary" onclick="clearStudentFilters()" style="justify-self:start;">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Roll No</th>
            <th>Student Name</th>
            <th>Major</th>
            <th>Date of Birth</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Address</th>
            <th>Username</th>
            <th>Password</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $num = 1;
          foreach ($allStudent as $aS) {
            $major = "-";
            if (($aS['Major_ID'] ?? null) == 1) $major = "CS";
            elseif (($aS['Major_ID'] ?? null) == 2) $major = "CT";
            elseif (($aS['Major_ID'] ?? null) == 3) $major = "CST";
          ?>
          <tr data-id="<?= htmlspecialchars($aS['Student_Code'] ?? ''); ?>">
            <td><strong><?= $num++; ?></strong></td>
            <td><?= htmlspecialchars($aS['Student_Code'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Student_Name'] ?? ''); ?></td>
            <td><?= htmlspecialchars($major); ?></td>
            <td><?= htmlspecialchars($aS['Date_Of_Birth'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Phone'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Email'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Address'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Username'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Password'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aS['Status'] ?? ''); ?></td>
            <td>
              <div class="action-buttons">
                <form action="editStudent.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($aS['Student_Code'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="teachers" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Teachers Management</h1>
        <p class="section-subtitle">Faculty and staff directory</p>
      </div>
      <button class="btn btn-primary" onclick="location.href='addTeacher.php'">➕ Add Teacher</button>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Teacher</h3>
      <div style="font-weight:800; font-size:1em; color:var(--primary); margin-bottom:15px;">
        Total Teachers :
        <span id="teacherTotalCount"><?= count($allTeacher); ?></span>
      </div>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Teacher Name</label>
          <input type="text" id="searchTeacherName" placeholder="Enter teacher name..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterTeacherTable()">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Department</label>
          <input type="text" id="searchTeacherDepartment" placeholder="Enter department..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterTeacherTable()">
        </div>
        <button class="btn btn-primary" onclick="clearTeacherFilters()" style="justify-self:start;">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Teacher Name</th>
            <th>Department</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Address</th>
            <th>Status</th>
            <th>Username</th>
            <th>Password</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $departmentNames = [
            1 => "Myanmar Department",
            2 => "English Department",
            3 => "Physics Department",
            4 => "Software Department",
            5 => "Information Science Department",
            6 => "Hardware Department",
            7 => "Mathematics Department",
            8 => "ITSM Department",
          ];

          $num = 1;
          foreach ($allTeacher as $aT) {
            $departmentId = (int)($aT['Department_ID'] ?? 0);
            $department = $departmentNames[$departmentId] ?? "-";
          ?>
          <tr data-id="<?= htmlspecialchars($aT['Teacher_ID'] ?? ($aT['Username'] ?? '')); ?>">
            <td><strong><?= $num++; ?></strong></td>
            <td><?= htmlspecialchars($aT['Teacher_Name'] ?? ''); ?></td>
            <td><?= htmlspecialchars($department); ?></td>
            <td><?= htmlspecialchars($aT['Phone'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aT['Email'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aT['Address'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aT['Status'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aT['Username'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aT['Password'] ?? ''); ?></td>
            <td>
              <div class="action-buttons">
                <form action="editTeacher.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($aT['Teacher_ID'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="departments" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Departments</h1>
        <p class="section-subtitle">Academic departments overview</p>
      </div>
    </div>
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Department Code</th>
            <th>Department Name</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $num = 1; foreach ($allDepartment as $aD) { ?>
          <tr data-id="<?= htmlspecialchars($aD['Department_Code'] ?? ''); ?>">
            <td><strong><?= $num++; ?></strong></td>
            <td><?= htmlspecialchars($aD['Department_Code'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aD['Department_Name'] ?? ''); ?></td>
            <td>
              <div class="action-buttons">
                <form action="editDepartment.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($aD['Department_ID'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="courses" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Courses Management</h1>
        <p class="section-subtitle">All academic courses and programs</p>
      </div>
      <button class="btn btn-primary" onclick="location.href='addCourse.php'">➕ Add Course</button>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Course</h3>
      <div style="font-weight:800; font-size:1em; color:var(--primary); margin-bottom:15px;">
        Total Courses :
        <span id="courseTotalCount"><?= count($allCourse); ?></span>
      </div>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Course Code</label>
          <input type="text" id="searchCourseCode" placeholder="Enter course code..." onkeyup="filterCourseTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Course Name</label>
          <input type="text" id="searchCourseName" placeholder="Enter course name..." onkeyup="filterCourseTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Credit Units</label>
          <input type="text" id="searchCreditUnit" placeholder="e.g., 3" onkeyup="filterCourseTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Teacher</label>
          <input type="text" id="searchTeacher" placeholder="Enter teacher name..." onkeyup="filterCourseTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Has Exam</label>
          <select id="searchHasExam" onchange="filterCourseTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
            <option value="">-- Any --</option>
            <option value="yes">Yes</option>
            <option value="no">No</option>
          </select>
        </div>
        <button class="btn btn-primary" onclick="clearCourseFilters()">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Course Code</th>
            <th>Course Name</th>
            <th>Credit Units</th>
            <th>Teach By</th>
            <th>Has Exam/ Not</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $num = 1;
          foreach ($allCourse as $aC) {
            $hasExam = (($aC['Has_Exam'] ?? 0) == 1) ? "Yes" : "No";
          ?>
          <tr data-id="<?= htmlspecialchars($aC['Course_Code'] ?? ''); ?>">
            <td><strong><?= $num++; ?></strong></td>
            <td><?= htmlspecialchars($aC['Course_Code'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aC['Course_Name'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aC['Credit_Unit'] ?? ''); ?></td>
            <td><?= htmlspecialchars($aC['Teacher_Name'] ?? ''); ?></td>
            <td><?= htmlspecialchars($hasExam); ?></td>
            <td>
              <div class="action-buttons">
                <form action="editCourse.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($aC['Course_ID'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="enrollment" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Enrollment Management</h1>
        <p class="section-subtitle">Student course enrollment records</p>
      </div>
      <button class="btn btn-primary" onclick="location.href='addEnrollment.php'" style="margin-top: 10px;">➕ Add Enrollment</button>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Enrollment</h3>
      <div style="font-weight:800; font-size:1em;color:var(--primary); margin-bottom:15px;">
        Total Enrollment Records : <span id="enrollmentTotalCount"><?= count($allEnrollment); ?></span>
      </div>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Roll No</label>
          <input type="text" id="searchRollNo" placeholder="Enter roll no..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterEnrollmentTable()">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Student Name</label>
          <input type="text" id="searchEnrollStudentName" placeholder="Enter student name..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterEnrollmentTable()">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Academic Year</label>
          <input type="text" id="searchAcademicYear" placeholder="e.g., 2023-24..." style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterEnrollmentTable()">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Year + Batch + Section</label>
          <input type="text" id="searchYearBatchSection" placeholder="e.g., first year-first semester-A" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;" onkeyup="filterEnrollmentTable()">
        </div>
        <button class="btn btn-primary" onclick="clearEnrollmentFilters()" style="justify-self:start;">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Roll No</th>
            <th>Student Name</th>
            <th>Academic Year</th>
            <th>Year</th>
            <th>Batch</th>
            <th>Section</th>
            <th>Major</th>
            <th>Course Code</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="enrollmentTbody">
          <?php
          $num = 1;
          if (!empty($allEnrollment)) {
            foreach ($allEnrollment as $groupKey => $data) {
              $studentInfo = $data['info'] ?? [];
              $studentCode = $studentInfo['Student_Code'] ?? '';
              $courses = $data['courses'] ?? [];
              $rowspan = count($courses);

              foreach ($courses as $index => $course) {
          ?>
          <tr data-student="<?= htmlspecialchars($groupKey); ?>" data-roll="<?= htmlspecialchars($studentCode); ?>" data-course="<?= htmlspecialchars($course['Course_Code'] ?? ''); ?>">
            <?php if ($index == 0) { ?>
              <td rowspan="<?= $rowspan; ?>"><strong><?= $num++; ?></strong></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentCode); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Student_Name'] ?? ''); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Academic_Year'] ?? ''); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Year'] ?? ''); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Batch'] ?? ''); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Section'] ?? ''); ?></td>
              <td rowspan="<?= $rowspan; ?>"><?= htmlspecialchars($studentInfo['Major'] ?? ''); ?></td>
            <?php } ?>
            <td><?= htmlspecialchars($course['Course_Code'] ?? ''); ?></td>
            <td>
              <div class="action-buttons">
                <form action="editEnrollment.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($course['Enrollment_ID'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php if ($index == $rowspan - 1) { ?>
          <tr class="enrollment-separator" data-student-separator="<?= htmlspecialchars($groupKey); ?>">
            <td colspan="10" style="border-bottom:1px solid #2EAEBF; padding:0;"></td>
          </tr>
          <?php } ?>
          <?php
              }
            }
          } else {
          ?>
          <tr><td colspan="10" style="text-align:center;">No Enrollment Data Found</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="assessment" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Assessment Plans</h1>
        <p class="section-subtitle">Exam and evaluation schedules</p>
      </div>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Assessment Plan</h3>
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Course Code</label>
          <input type="text" id="searchAssessmentCourseCode" placeholder="Enter course code..." onkeyup="filterAssessmentTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <button class="btn btn-primary" onclick="clearAssessmentFilters()" style="justify-self:start;">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Course-code</th>
            <th>Assessment type</th>
            <th>Assessment percent</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="assessmentTbody">
          <?php
          $num = 1;
          if (!empty($allAssessmentPlan)) {
            foreach ($allAssessmentPlan as $courseCode => $assessments) {
              $rowspan = count($assessments);
              foreach ($assessments as $index => $assessment) {
          ?>
          <tr data-course="<?= htmlspecialchars(strtolower($courseCode)); ?>">
            <?php if ($index == 0) { ?>
              <td rowspan="<?= $rowspan ?>"><strong><?= $num++; ?></strong></td>
              <td rowspan="<?= $rowspan ?>"><?= htmlspecialchars($courseCode); ?></td>
            <?php } ?>
            <td><?= htmlspecialchars($assessment['Name'] ?? ''); ?></td>
            <td><?= htmlspecialchars($assessment['Assessment_Percentage'] ?? ''); ?>%</td>
            <td>
              <div class="action-buttons">
                <form action="editAssessmentPlan.php" method="POST" style="display:inline;">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($assessment['Course_Assessment_ID'] ?? ''); ?>">
                  <button type="submit" class="btn btn-edit">✏️ Edit</button>
                </form>
              </div>
            </td>
          </tr>
          <?php if ($index == $rowspan - 1) { ?>
          <tr class="assessment-separator" data-course-separator="<?= htmlspecialchars(strtolower($courseCode)); ?>">
            <td colspan="9" style="border-bottom:1px solid #2EAEBF; padding:0;"></td>
          </tr>
          <?php } ?>
          <?php
              }
            }
          } else {
          ?>
          <tr><td colspan="5" style="text-align:center;padding:20px;">No Assessment Data Found</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div id="marks" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Marks</h1>
        <p class="section-subtitle">Marks sheet preview (students × courses × assessment types)</p>
      </div>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Marks</h3>
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Roll No</label>
          <input type="text" id="searchMarksRollNo" placeholder="Enter roll no..." onkeyup="filterMarksTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Student Name</label>
          <input type="text" id="searchMarksStudentName" placeholder="Enter student name..." onkeyup="filterMarksTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color:var(--gray-700);">Course Code</label>
          <input type="text" id="searchMarksCourseCode" placeholder="Enter course code..." onkeyup="filterMarksTable()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px;">
        </div>
        <button class="btn btn-primary" onclick="clearMarksFilters()" style="justify-self:start;">✕ Clear Filters</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Roll No</th>
            <th>Student Name</th>
            <th>Course-code</th>
            <th>Assessment type</th>
            <th>Assessment percent</th>
            <th>Score</th>
          </tr>
        </thead>
        <tbody id="marksTbody"></tbody>
      </table>
    </div>
  </div>

  <div id="results" class="section">
    <div class="table-header">
      <div>
        <h1 class="table-title">Results</h1>
        <p class="section-subtitle">Final marks, grades and GPA</p>
      </div>
      <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <button class="btn btn-primary" onclick="openResultTimeModal()">⏰ Set Result Release Time</button>
      </div>
    </div>

    <div class="search-box">
      <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--gray-900);">Search Results</h3>
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; align-items:end;">
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color: var(--gray-700);">Student Code</label>
          <input type="text" id="resSearchCode" placeholder="e.g., KPTMYK/PUMYK-00" onkeyup="filterResultsAdvanced()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px; font-size:0.95rem;">
        </div>
        <div>
          <label style="display:block; margin-bottom:5px; font-weight:500; color: var(--gray-700);">Student Name</label>
          <input type="text" id="resSearchName" placeholder="e.g., Mg Mg" onkeyup="filterResultsAdvanced()" style="width:100%; padding:10px 12px; border:1px solid var(--gray-300); border-radius:8px; font-size:0.95rem;">
        </div>
        <button class="btn btn-primary" onclick="clearResultsAdvanced()" style="justify-self:start;">✕ Clear</button>
      </div>
    </div>

    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>Student Code</th>
            <th>Student Name</th>
            <th>Course Name</th>
            <th>Credit Unit</th>
            <th>Final Mark</th>
            <th>Grade</th>
            <th>Grade Point</th>
            <th>Total Grade Point</th>
            <th>Overall GPA</th>
          </tr>
        </thead>
        <tbody id="resultsTbody">
          <?php
          $no = 1;
          if (!empty($resultsByStudent)) {
            foreach ($resultsByStudent as $studentCode => $pack) {
              $studentName = $pack['name'] ?? '';
              $overallGpa = $pack['overall_gpa'] ?? ($pack['cgpa'] ?? 0);
              $totalGradePoint = $pack['total_grade_point'] ?? 0;
              $courses = $pack['courses'] ?? [];
              $rowspan = count($courses);
              if ($rowspan <= 0) continue;
              

              $first = true;
              foreach ($courses as $c) {
                $courseName = $c['Course_Name'] ?? '';
                $credit = $c['Credit_Unit'] ?? 0;
                $finalMark = $c['Final_Mark'] ?? 0;
                $grade = $c['Grade'] ?? '';
                $gpa = $c['GPA'] ?? ($c['Grade_Score'] ?? 0);
                $gradePoint = $c['Grade_Point'] ?? round(((float)$gpa) * ((float)$credit), 2);
                echo '<tr data-student="'.htmlspecialchars($studentCode).'"
                          data-name="'.htmlspecialchars($studentName).'"
                          data-final="'.htmlspecialchars($finalMark).'"
                          data-overall="'.htmlspecialchars($overallGpa).'">';

                if ($first) {
                  echo '<td rowspan="'.$rowspan.'"><strong>'.$no++.'</strong></td>';
                  echo '<td rowspan="'.$rowspan.'">'.htmlspecialchars($studentCode).'</td>';
                  echo '<td rowspan="'.$rowspan.'">'.htmlspecialchars($studentName).'</td>';
                  $first = false;
                }

                echo '<td>'.htmlspecialchars($courseName).'</td>';
                echo '<td>'.htmlspecialchars($credit).'</td>';
                echo '<td>'.htmlspecialchars($finalMark).'</td>';
                echo '<td>'.htmlspecialchars($grade).'</td>';
                echo '<td>'.htmlspecialchars($gradePoint).'</td>';

                if ($c === $courses[0]) {
                  echo '<td rowspan="'.$rowspan.'">'.htmlspecialchars($totalGradePoint).'</td>';
                  echo '<td rowspan="'.$rowspan.'">'.htmlspecialchars($overallGpa).'</td>';
                }

                echo '</tr>';
              }

              echo '<tr><td colspan="10" style="border-bottom:1px solid #2EAEBF;padding:0;"></td></tr>';
            }
          } else {
          ?>
          <tr><td colspan="10" style="text-align:center;padding:20px;">No Results Data Found</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal-backdrop" id="resultTimeBackdrop">
    <div class="modal">
      <div class="modal-header">
        <h3>⏰ Set Result Release Time</h3>
        <button class="btn btn-secondary result-time-close" onclick="closeResultTimeModal()">✕</button>
      </div>

      <div class="modal-body" style="grid-template-columns:1fr;">
        <div class="field">
          <label>Release Time</label>
          <input type="datetime-local" id="resStartTime">
          <div id="resStartTime-error" class="inline-validation-message is-hidden"></div>
        </div>

        <div class="field full" style="color:#475569;font-size:.9rem;">
          Students can view results only after the release time is reached.
        </div>

        <div class="field full" style="background:#f8fafc;border:1px solid #e2e8f0;padding:12px;border-radius:10px;">
          <div style="font-weight:800;margin-bottom:6px;">Current Setting</div>
          <div id="resTimeCurrent" style="color:#334155;font-weight:700;">—</div>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeResultTimeModal()">Cancel</button>
        <button class="btn btn-primary" id="saveResTimeBtn" onclick="saveResultTime()">Set</button>
      </div>
    </div>
  </div>
</div>

<script>
const marksData = <?php echo $marksJson ?: '[]'; ?>;

function escapeHtml(value) {
  const div = document.createElement('div');
  div.textContent = value ?? '';
  return div.innerHTML;
}

function setDisplayedNumber(cell, number) {
  if (!cell) return;
  const strong = cell.querySelector('strong');
  if (strong) {
    strong.textContent = number;
    return;
  }
  cell.textContent = number;
}

function renumberVisibleSimpleRows(rowSelector) {
  let number = 1;
  document.querySelectorAll(rowSelector).forEach(row => {
    if (row.style.display === 'none') return;
    setDisplayedNumber(row.querySelector('td'), number++);
  });
}

function renumberVisibleGroupedRows(groups) {
  let number = 1;
  Object.values(groups).forEach(rows => {
    const visibleRows = rows.filter(row => row.style.display !== 'none');
    if (visibleRows.length === 0) return;
    setDisplayedNumber(visibleRows[0].querySelector('td'), number++);
  });
}

function renderMarksTable(data) {
  const tbody = document.getElementById('marksTbody');
  if (!tbody) return;

  tbody.innerHTML = '';

  if (!Array.isArray(data) || data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:20px;">No Marks Data Found</td></tr>`;
    return;
  }

  const grouped = {};
  data.forEach(item => {
    const studentCode = String(item.Student_Code ?? '');
    const studentName = String(item.Student_Name ?? '');
    const courseCode = String(item.Course_Code ?? '');

    if (!grouped[studentCode]) {
      grouped[studentCode] = {
        studentName,
        courses: {}
      };
    }

    if (!grouped[studentCode].courses[courseCode]) {
      grouped[studentCode].courses[courseCode] = [];
    }

    grouped[studentCode].courses[courseCode].push(item);
  });

  let no = 1;

  Object.keys(grouped).forEach(studentCode => {
    const pack = grouped[studentCode];
    const courses = pack.courses;
    const courseCodes = Object.keys(courses);
    const studentRowspan = courseCodes.reduce((sum, courseCode) => sum + courses[courseCode].length, 0);

    let studentPrinted = false;

    courseCodes.forEach(courseCode => {
      const rows = courses[courseCode];
      const courseRowspan = rows.length;
      let coursePrinted = false;

      rows.forEach(row => {
        let html = `<tr>`;

        if (!studentPrinted) {
          html += `<td rowspan="${studentRowspan}"><strong>${no++}</strong></td>`;
          html += `<td rowspan="${studentRowspan}">${escapeHtml(studentCode)}</td>`;
          html += `<td rowspan="${studentRowspan}">${escapeHtml(pack.studentName)}</td>`;
          studentPrinted = true;
        }

        if (!coursePrinted) {
          html += `<td rowspan="${courseRowspan}">${escapeHtml(courseCode)}</td>`;
          coursePrinted = true;
        }

        html += `<td>${escapeHtml(row.Assessment_Type ?? '')}</td>`;
        html += `<td>${escapeHtml(row.Assessment_Percentage ?? '')}%</td>`;
        html += `<td>${escapeHtml(row.Score ?? '')}</td>`;
        html += `</tr>`;

        tbody.insertAdjacentHTML('beforeend', html);
      });
    });

    tbody.insertAdjacentHTML('beforeend', `<tr><td colspan="7" style="border-bottom:1px solid #2EAEBF;padding:0;"></td></tr>`);
  });
}

function filterMarksTable() {
  const roll = (document.getElementById('searchMarksRollNo')?.value || '').trim().toLowerCase();
  const name = (document.getElementById('searchMarksStudentName')?.value || '').trim().toLowerCase();
  const course = (document.getElementById('searchMarksCourseCode')?.value || '').trim().toLowerCase();

  const filtered = marksData.filter(item => {
    const studentCode = String(item.Student_Code ?? '').toLowerCase();
    const studentName = String(item.Student_Name ?? '').toLowerCase();
    const courseCode = String(item.Course_Code ?? '').toLowerCase();

    if (roll && !studentCode.includes(roll)) return false;
    if (name && !studentName.includes(name)) return false;
    if (course && !courseCode.includes(course)) return false;
    return true;
  });

  renderMarksTable(filtered);
}

function clearMarksFilters() {
  ['searchMarksRollNo', 'searchMarksStudentName', 'searchMarksCourseCode'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  renderMarksTable(marksData);
}

function openResultTimeModal() {
  const bd = document.getElementById('resultTimeBackdrop');
  if (!bd) return;
  bd.classList.add('open');
  applyResultTimeMin();
  setResultTimeInlineError('');

  fetch('result_time_get.php', {
    credentials: 'same-origin'
  })
    .then(r => r.json())
    .then(d => {
      if (!d || !d.success) return;

      const startSql = d.start_time || null;

      const cur = document.getElementById('resTimeCurrent');
      if (cur) {
        cur.textContent = startSql ? startSql : "Not set yet";
      }

      const input = document.getElementById('resStartTime');
      if (input) {
        input.value = startSql ? startSql.replace(' ', 'T').slice(0, 16) : '';
      }
    })
    .catch(() => {});
}

function closeResultTimeModal() {
  document.getElementById('resultTimeBackdrop')?.classList.remove('open');
}

function getResultTimeMinValue() {
  const now = new Date();
  now.setSeconds(0, 0);

  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  const hours = String(now.getHours()).padStart(2, '0');
  const minutes = String(now.getMinutes()).padStart(2, '0');

  return `${year}-${month}-${day}T${hours}:${minutes}`;
}

function applyResultTimeMin() {
  const input = document.getElementById('resStartTime');
  if (!input) return '';

  const minValue = getResultTimeMinValue();
  input.min = minValue;
  return minValue;
}

function isPastResultTime(value) {
  if (!value) return false;
  return value < applyResultTimeMin();
}

function setResultTimeInlineError(message = '') {
  const input = document.getElementById('resStartTime');
  const error = document.getElementById('resStartTime-error');
  if (!input || !error) return;

  if (message) {
    input.classList.add('is-required-invalid');
    error.textContent = message;
    error.classList.remove('is-hidden');
    return;
  }

  input.classList.remove('is-required-invalid');
  error.textContent = '';
  error.classList.add('is-hidden');
}

function saveResultTime() {
  const start = document.getElementById('resStartTime')?.value || '';

  if (!start) {
    setResultTimeInlineError('Release time is required.');
    showSaveAlert("Release time is required", "error");
    document.getElementById('resStartTime')?.focus();
    return;
  }

  if (isPastResultTime(start)) {
    setResultTimeInlineError('Release time must be current time or future time.');
    showSaveAlert("Release time must be current time or future time", "error");
    document.getElementById('resStartTime')?.focus();
    return;
  }

  setResultTimeInlineError('');

  const btn = document.getElementById('saveResTimeBtn');
  const old = btn.textContent;
  btn.textContent = "Setting...";
  btn.disabled = true;

  fetch('result_time_set.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ start_time: start })
    })
  .then(r => r.json())
  .then(d => {
    if (d && d.success) {
      showSaveAlert("Result release time set successfully", "success");
      closeResultTimeModal();

      const cur = document.getElementById('resTimeCurrent');
      if (cur && d.start_time) cur.textContent = d.start_time;
    } else {
      showSaveAlert(d?.message || "Set failed", "error");
    }
  })
  .catch(() => showSaveAlert("Network error", "error"))
  .finally(() => {
    btn.textContent = old;
    btn.disabled = false;
  });
}

function toggleProfileDropdown() {
  document.getElementById('profileDropdown').classList.toggle('open');
}

function logout() {
  if (confirm("Are you sure you want to logout?")) {
    window.location.href = "logout.php";
  }
}

function togglePanel() {
  const panel = document.getElementById('togglePanel');
  const btn = document.getElementById('controlPanelBtn');
  panel.classList.toggle('open');
  btn.innerHTML = panel.classList.contains('open') ? '✕ Close Panel' : '☰ Control Panel';
}

function showSection(id, btnEl) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  const sectionEl = document.getElementById(id);
  if (sectionEl) sectionEl.classList.add('active');

  document.querySelectorAll('.toggle-btn').forEach(btn => btn.classList.remove('active'));
  if (btnEl) btnEl.classList.add('active');

  const panel = document.getElementById('togglePanel');
  if (panel) panel.classList.remove('open');
  const cpb = document.getElementById('controlPanelBtn');
  if (cpb) cpb.innerHTML = '☰ Control Panel';
}

function goToSection(id) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.add('active');

  document.querySelectorAll('.toggle-btn').forEach(btn => btn.classList.remove('active'));
  const btn = Array.from(document.querySelectorAll('.toggle-btn')).find(b => {
    const o = b.getAttribute('onclick') || '';
    return o.indexOf("showSection('" + id + "'") !== -1;
  });
  if (btn) btn.classList.add('active');

  const panel = document.getElementById('togglePanel');
  if (panel) panel.classList.remove('open');
  const cpb = document.getElementById('controlPanelBtn');
  if (cpb) cpb.innerHTML = '☰ Control Panel';

  const container = el.querySelector('.table-container');
  if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
  else el.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function showSaveAlert(message, type = 'info', subMessage = '') {
  try {
    if (window.SISNotify) {
      const detail = subMessage ? message + ' ' + subMessage : message;
      window.SISNotify.show(detail, type);
      return;
    }

    const el = document.getElementById('saveAlert');
    const msg = document.getElementById('saveAlertMsg');
    const sub = document.getElementById('saveAlertSub');
    if (!el || !msg) return;

    el.classList.remove('info', 'success', 'error');
    el.classList.add(type);
    msg.innerText = message || '';

    if (sub && subMessage) {
      sub.innerText = subMessage;
      sub.style.display = '';
    } else if (sub) {
      sub.innerText = '';
      sub.style.display = 'none';
    }

    el.style.display = 'flex';
    requestAnimationFrame(() => el.classList.add('show'));

    if (type === 'success') {
      clearTimeout(el._hideT);
      el._hideT = setTimeout(() => hideSaveAlert(), 2200);
    }
  } catch (e) {
    console.warn(e);
  }
}

function hideSaveAlert() {
  try {
    const el = document.getElementById('saveAlert');
    if (!el) return;
    el.classList.remove('show');
    clearTimeout(el._hideT);
    setTimeout(() => { el.style.display = 'none'; }, 300);
  } catch (e) {
    console.warn(e);
  }
}

function filterEnrollmentTable() {
  const rollNoInput = document.getElementById('searchRollNo').value.toLowerCase().trim();
  const studentNameInput = document.getElementById('searchEnrollStudentName').value.toLowerCase().trim();
  const academicYearInput = document.getElementById('searchAcademicYear').value.toLowerCase().trim();
  const yearBatchSectionInput = document.getElementById('searchYearBatchSection').value.toLowerCase().trim();

  const table = document.querySelector('#enrollment table tbody');
  const rows = table.querySelectorAll('tr[data-student]');
  const studentGroups = {};

  rows.forEach(row => {
    const groupId = row.dataset.student;
    if (!studentGroups[groupId]) studentGroups[groupId] = [];
    studentGroups[groupId].push(row);
  });

  let visibleStudentCount = 0;

  Object.keys(studentGroups).forEach(groupId => {
    const studentRows = studentGroups[groupId];
    const firstRow = studentRows[0];
    const cells = firstRow.querySelectorAll('td');

    let studentName = '', academicYear = '', year = '', batch = '', section = '';

    if (cells.length >= 8) {
      studentName = cells[2] ? cells[2].textContent.toLowerCase() : '';
      academicYear = cells[3] ? cells[3].textContent.toLowerCase() : '';
      year = cells[4] ? cells[4].textContent.toLowerCase() : '';
      batch = cells[5] ? cells[5].textContent.toLowerCase() : '';
      section = cells[6] ? cells[6].textContent.toLowerCase() : '';
    }

    const rollNo = (firstRow.dataset.roll || '').toLowerCase();
    const yearBatchSection = `${year}-${batch}-${section}`.toLowerCase();

    let show = true;
    if (rollNoInput && !rollNo.includes(rollNoInput)) show = false;
    if (studentNameInput && !studentName.includes(studentNameInput)) show = false;
    if (academicYearInput && !academicYear.includes(academicYearInput)) show = false;

    if (yearBatchSectionInput) {
      if (
        !yearBatchSection.includes(yearBatchSectionInput) &&
        !year.includes(yearBatchSectionInput) &&
        !batch.includes(yearBatchSectionInput) &&
        !section.includes(yearBatchSectionInput)
      ) show = false;
    }

    studentRows.forEach(row => row.style.display = show ? '' : 'none');
    if (show) visibleStudentCount++;

    const lastRow = studentRows[studentRows.length - 1];
    const nextRow = lastRow.nextElementSibling;
    if (nextRow && !nextRow.dataset.student && nextRow.querySelector('td[colspan]')) {
      nextRow.style.display = show ? '' : 'none';
    }
  });

  renumberVisibleGroupedRows(studentGroups);

  const totalCountEl = document.getElementById('enrollmentTotalCount');
  if (totalCountEl) totalCountEl.textContent = visibleStudentCount;
}

function clearEnrollmentFilters() {
  document.getElementById('searchRollNo').value = '';
  document.getElementById('searchEnrollStudentName').value = '';
  document.getElementById('searchAcademicYear').value = '';
  document.getElementById('searchYearBatchSection').value = '';
  filterEnrollmentTable();
}

function filterTeacherTable() {
  const nameInput = document.getElementById('searchTeacherName').value.toLowerCase().trim();
  const deptInput = document.getElementById('searchTeacherDepartment').value.toLowerCase().trim();
  const rows = document.querySelectorAll('#teachers table tbody tr');
  let visibleCount = 0;

  rows.forEach(row => {
    const cells = row.querySelectorAll('td');
    if (cells.length < 4) return;

    const teacherName = cells[1]?.textContent.toLowerCase() || '';
    const department = cells[2]?.textContent.toLowerCase() || '';

    let show = true;
    if (nameInput && !teacherName.includes(nameInput)) show = false;
    if (deptInput && !department.includes(deptInput)) show = false;

    row.style.display = show ? '' : 'none';
    if (show) visibleCount++;
  });

  renumberVisibleSimpleRows('#teachers table tbody tr');

  const totalCountEl = document.getElementById('teacherTotalCount');
  if (totalCountEl) totalCountEl.textContent = visibleCount;
}

function clearTeacherFilters() {
  document.getElementById('searchTeacherName').value = '';
  document.getElementById('searchTeacherDepartment').value = '';
  filterTeacherTable();
}

function filterCourseTable() {
  const code = document.getElementById('searchCourseCode').value.toLowerCase().trim();
  const name = document.getElementById('searchCourseName').value.toLowerCase().trim();
  const credit = document.getElementById('searchCreditUnit').value.toLowerCase().trim();
  const teacher = document.getElementById('searchTeacher').value.toLowerCase().trim();
  const hasExam = document.getElementById('searchHasExam').value.toLowerCase().trim();
  const rows = document.querySelectorAll('#courses table tbody tr');
  let visibleCount = 0;

  rows.forEach(row => {
    const cells = row.querySelectorAll('td');
    if (cells.length < 6) return;

    const rowCode = cells[1]?.textContent.toLowerCase() || '';
    const rowName = cells[2]?.textContent.toLowerCase() || '';
    const rowCredit = cells[3]?.textContent.toLowerCase() || '';
    const rowTeacher = cells[4]?.textContent.toLowerCase() || '';
    const rowHasExam = cells[5]?.textContent.toLowerCase() || '';

    let show = true;
    if (code && !rowCode.includes(code)) show = false;
    if (name && !rowName.includes(name)) show = false;
    if (credit && !rowCredit.includes(credit)) show = false;
    if (teacher && !rowTeacher.includes(teacher)) show = false;
    if (hasExam) {
      if (hasExam === 'yes' && rowHasExam !== 'yes') show = false;
      if (hasExam === 'no' && rowHasExam !== 'no') show = false;
    }

    row.style.display = show ? '' : 'none';
    if (show) visibleCount++;
  });

  renumberVisibleSimpleRows('#courses table tbody tr');

  const totalCountEl = document.getElementById('courseTotalCount');
  if (totalCountEl) totalCountEl.textContent = visibleCount;
}

function clearCourseFilters() {
  document.getElementById('searchCourseCode').value = '';
  document.getElementById('searchCourseName').value = '';
  document.getElementById('searchCreditUnit').value = '';
  document.getElementById('searchTeacher').value = '';
  document.getElementById('searchHasExam').value = '';
  filterCourseTable();
}

function filterStudentTable() {
  const nameInput = document.getElementById('searchStudentName').value.toLowerCase().trim();
  const majorInput = document.getElementById('searchMajor').value.toLowerCase().trim();
  const statusInput = document.getElementById('searchStatus').value.toLowerCase().trim();
  const rows = document.querySelectorAll('#students table tbody tr');
  let visibleCount = 0;

  rows.forEach(row => {
    const cells = row.querySelectorAll('td');
    if (cells.length < 12) return;

    const studentName = (cells[2]?.textContent || '').toLowerCase();
    const major = (cells[3]?.textContent || '').toLowerCase();
    const status = (cells[10]?.textContent || '').toLowerCase();

    let show = true;
    if (nameInput && !studentName.includes(nameInput)) show = false;
    if (majorInput && majorInput !== '' && major !== majorInput) show = false;
    if (statusInput && statusInput !== '' && status !== statusInput) show = false;

    row.style.display = show ? '' : 'none';
    if (show) visibleCount++;
  });

  renumberVisibleSimpleRows('#students table tbody tr');

  const totalCountEl = document.getElementById('studentTotalCount');
  if (totalCountEl) totalCountEl.textContent = visibleCount;
}

function clearStudentFilters() {
  document.getElementById('searchStudentName').value = '';
  document.getElementById('searchMajor').value = '';
  document.getElementById('searchStatus').value = '';
  filterStudentTable();
}

function filterAssessmentTable() {
  const code = (document.getElementById('searchAssessmentCourseCode')?.value || '').trim().toLowerCase();
  const tbody = document.getElementById('assessmentTbody');
  if (!tbody) return;

  const groups = {};
  const rows = Array.from(tbody.querySelectorAll('tr[data-course]'));
  rows.forEach(r => {
    const c = r.getAttribute('data-course') || '';
    if (!groups[c]) groups[c] = [];
    groups[c].push(r);
  });

  Object.keys(groups).forEach(courseCode => {
    const show = !code || courseCode.includes(code);
    groups[courseCode].forEach(r => r.style.display = show ? '' : 'none');

    const sep = Array.from(tbody.querySelectorAll('tr[data-course-separator]'))
      .find(x => (x.getAttribute('data-course-separator') || '') === courseCode);
    if (sep) sep.style.display = show ? '' : 'none';
  });

  renumberVisibleGroupedRows(groups);
}

function clearAssessmentFilters() {
  const el = document.getElementById('searchAssessmentCourseCode');
  if (el) el.value = '';
  filterAssessmentTable();
}

function filterResultsAdvanced() {
  const code = (document.getElementById('resSearchCode')?.value || '').trim().toLowerCase();
  const name = (document.getElementById('resSearchName')?.value || '').trim().toLowerCase();

  const tbody = document.getElementById('resultsTbody');
  if (!tbody) return;

  const rows = Array.from(tbody.querySelectorAll('tr[data-student]'));
  const groups = {};

  rows.forEach(r => {
    const s = r.getAttribute('data-student') || '';
    if (!groups[s]) groups[s] = [];
    groups[s].push(r);
  });

  Object.keys(groups).forEach(studentCode => {
    const groupRows = groups[studentCode];
    const first = groupRows[0];
    const studentName = (first.getAttribute('data-name') || '').toLowerCase();

    let show = true;
    if (code && !studentCode.toLowerCase().includes(code)) show = false;
    if (name && !studentName.includes(name)) show = false;

    groupRows.forEach(r => r.style.display = show ? '' : 'none');

    const last = groupRows[groupRows.length - 1];
    const next = last.nextElementSibling;
    if (next && !next.hasAttribute('data-student') && next.querySelector('td[colspan]')) {
      next.style.display = show ? '' : 'none';
    }
  });

  renumberVisibleGroupedRows(groups);
}

function clearResultsAdvanced() {
  ['resSearchCode', 'resSearchName'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  filterResultsAdvanced();
}

document.addEventListener('click', function(e) {
  const bd = document.getElementById('resultTimeBackdrop');
  if (bd && e.target === bd) closeResultTimeModal();
});

function syncAdminSectionHash(id) {
  if (id && window.location.hash !== '#' + id) {
    history.replaceState(null, '', '#' + id);
  }
}

showSection = function(id, btnEl) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  const sectionEl = document.getElementById(id);
  if (sectionEl) sectionEl.classList.add('active');

  document.querySelectorAll('.toggle-btn').forEach(btn => btn.classList.remove('active'));
  if (btnEl) btnEl.classList.add('active');

  const panel = document.getElementById('togglePanel');
  if (panel) panel.classList.remove('open');
  const cpb = document.getElementById('controlPanelBtn');
  if (cpb) cpb.textContent = 'Control Panel';

  syncAdminSectionHash(id);
};

goToSection = function(id) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.add('active');

  document.querySelectorAll('.toggle-btn').forEach(btn => btn.classList.remove('active'));
  const btn = Array.from(document.querySelectorAll('.toggle-btn')).find(b => {
    const o = b.getAttribute('onclick') || '';
    return o.indexOf("showSection('" + id + "'") !== -1;
  });
  if (btn) btn.classList.add('active');

  const panel = document.getElementById('togglePanel');
  if (panel) panel.classList.remove('open');
  const cpb = document.getElementById('controlPanelBtn');
  if (cpb) cpb.textContent = 'Control Panel';

  syncAdminSectionHash(id);

  const container = el.querySelector('.table-container');
  if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
  else el.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

document.addEventListener('DOMContentLoaded', () => {
  const resultTimeInput = document.getElementById('resStartTime');
  if (resultTimeInput) {
    applyResultTimeMin();
    resultTimeInput.addEventListener('focus', applyResultTimeMin);
    resultTimeInput.addEventListener('input', () => {
      if (isPastResultTime(resultTimeInput.value)) {
        setResultTimeInlineError('Release time must be current time or future time.');
        return;
      }
      setResultTimeInlineError('');
    });
  }

  const panel = document.getElementById('togglePanel');
  if (panel) {
    const btn = panel.querySelector('.toggle-btn');
    if (btn) {
      const btnH = btn.getBoundingClientRect().height;
      const gap = 8;
      const visibleCount = 5;
      const style = getComputedStyle(panel);
      const pad = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
      panel.style.maxHeight = (btnH * visibleCount + gap * (visibleCount - 1) + pad) + 'px';
      panel.style.overflowY = 'auto';
    }
  }

  renderMarksTable(marksData);
  filterAssessmentTable();
  filterResultsAdvanced();

  const initialSection = (window.location.hash || '').replace(/^#/, '');
  if (initialSection && document.getElementById(initialSection)) {
    goToSection(initialSection);
  }
});

document.addEventListener('click', (e) => {
  const profileContainer = document.querySelector('.profile-container');
  const dropdown = document.getElementById('profileDropdown');
  const panel = document.getElementById('togglePanel');
  const btn = document.getElementById('controlPanelBtn');

  if (profileContainer && dropdown && !profileContainer.contains(e.target) && !dropdown.contains(e.target)) {
    dropdown.classList.remove('open');
  }

  if (panel && btn && !panel.contains(e.target) && !btn.contains(e.target)) {
    panel.classList.remove('open');
    btn.innerHTML = '☰ Control Panel';
  }
});

document.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
    e.preventDefault();
    togglePanel();
  }
});
</script>

<script src='inline-validation.js'></script>
<script src='sis-notify.js'></script>
</body>
</html>
