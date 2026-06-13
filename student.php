<?php
session_start();
include "dbcon.php";
date_default_timezone_set('Asia/Yangon');

/* ===================== SESSION DATA ===================== */
$coursename         = $_SESSION['courses'] ?? [];
$assessment_name    = $_SESSION['assessment_name'] ?? [];
$assessment_percent = $_SESSION['assessment_percentage'] ?? [];
$teacherCount       = $_SESSION['teacherCount'] ?? 0;
$resultRows         = $_SESSION['result'] ?? [];

/* Build percent map: percentMap[Course_ID][Assessment_Type_ID] = percentage */
$percentMap = [];
foreach ($assessment_percent as $p) {
    $cid = $p['Course_ID'] ?? null;
    $tid = $p['Assessment_Type_ID'] ?? null;
    if ($cid === null || $tid === null) continue;
    $percentMap[$cid][$tid] = $p['Assessment_Percentage'] ?? 0;
}

/* ===================== TIME GATE (DB) =====================
   Rule:
   - Before START TIME: hide results
   - At/After START TIME: show results
   - No END TIME
*/
function can_view_results(mysqli $con): bool {
    $start_time = null;

    $sql = "SELECT start_time FROM result_time_window WHERE id = 1 LIMIT 1";
    if ($res = $con->query($sql)) {
        if ($row = $res->fetch_assoc()) {
            $start_time = $row['start_time'] ?? null;
        }
        $res->free();
    }

    if (empty($start_time)) {
        return false;
    }

    try {
        $tz  = new DateTimeZone('Asia/Yangon');
        $now = new DateTime('now', $tz);
        $s   = new DateTime($start_time, $tz);
        return $now >= $s;
    } catch (Throwable $t) {
        return false;
    }
}

/* ===================== RENDER RESULT BOX (HTML) ===================== */
function render_result_box(array $resultRows, bool $canViewResults): string {
    $resultMsg = "Your result will be shown later.";

    $academicYear = '-';
    $yearLevel    = '-';
    $semester     = '-';
    $totalCredits = 0.0;
    $totalGradePoints = 0.0;

    if (!empty($resultRows)) {
        $academicYear = $resultRows[0]['Academic_Year'] ?? '-';
        $yearLevel    = $resultRows[0]['Year'] ?? '-';
        $semester     = $resultRows[0]['Batch'] ?? '-';

        foreach ($resultRows as $r) {
            $totalCredits += (float)($r['Credit_Unit'] ?? 0);
            $totalGradePoints += (float)($r['Grade_Point'] ?? 0);
        }
    }

    $cgpa = ($totalCredits > 0) ? ($totalGradePoints / $totalCredits) : 0.0;

    ob_start();
    ?>

    <?php if (!$canViewResults) { ?>
        <div class="result-box">
            <div class="result-head">
                <h2>Results</h2>
                <div class="result-meta">
                    <div><?= htmlspecialchars($resultMsg) ?></div>
                </div>
            </div>
            <div class="result-locked-body"></div>
        </div>
    <?php } else { ?>
        <div class="result-box">
            <div class="result-head">
                <h2>Results</h2>
                <div class="result-meta">
                    <div><strong>Academic Year:</strong> <?= htmlspecialchars($academicYear) ?></div>
                    <div><strong>Year:</strong> <?= htmlspecialchars($yearLevel) ?></div>
                    <div><strong>Semester:</strong> <?= htmlspecialchars($semester) ?></div>
                </div>
            </div>

            <div class="result-table-wrap">
                <table class="result-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Course Name</th>
                            <th>Course Code</th>
                            <th>Academic Credit Unit</th>
                            <th>Grade Obtained</th>
                            <th>Grade Score</th>
                            <th>Grade Point</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($resultRows)) { ?>
                            <tr><td colspan="7">No results found.</td></tr>
                        <?php } else { ?>
                            <?php $num = 1; foreach ($resultRows as $r) { ?>
                                <tr>
                                    <td><?= $num++ ?></td>
                                    <td><?= htmlspecialchars($r['Course_Name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($r['Course_Code'] ?? '-') ?></td>
                                    <td><?= number_format((float)($r['Credit_Unit'] ?? 0), 0) ?></td>
                                    <td><?= htmlspecialchars($r['Grade'] ?? '-') ?></td>
                                    <td><?= number_format((float)($r['Grade_Score'] ?? 0), 2) ?></td>
                                    <td><?= number_format((float)($r['Grade_Point'] ?? 0), 2) ?></td>
                                </tr>
                            <?php } ?>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="result-foot">
                <div class="result-pill">
                    Total Credit Unit:
                    <span class="result-muted"><?= number_format($totalCredits, 0) ?></span>
                </div>
                <div class="result-pill">
                    Total Grade Point:
                    <span class="result-muted"><?= number_format($totalGradePoints, 2) ?></span>
                </div>
                <div class="result-pill">
                    Cumulative GPA:
                    <span class="result-muted"><?= number_format($cgpa, 2) ?></span>
                </div>
            </div>
        </div>
    <?php } ?>

    <?php
    return ob_get_clean();
}
/* ===================== AJAX INSIDE SAME FILE ===================== */
if (isset($_GET['ajax'])) {
    $ajax = $_GET['ajax'];

    if ($ajax === 'status') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            "success" => true,
            "canViewResults" => can_view_results($con)
        ]);
        exit;
    }

    if ($ajax === 'results') {
        header('Content-Type: text/html; charset=utf-8');
        echo render_result_box($resultRows, can_view_results($con));
        exit;
    }

    http_response_code(400);
    exit;
}

/* ===================== NORMAL PAGE LOAD ===================== */
$canViewResults = can_view_results($con);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard - SiS</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}

:root{
  --primary-color:#2EAEBF;
  --white:#ffffff;
  --dark-gray:#1a1a1a;
  --gray:#666666;
  --light-gray:#f5f5f5;
  --border-color:#e0e0e0;
  --shadow:0 2px 10px rgba(0,0,0,0.1);
  --shadow-hover:0 8px 20px rgba(46,174,191,0.2);
}

body{
  font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
  background:linear-gradient(135deg,#f5f5f5,#ffffff);
  color:var(--dark-gray);
  min-height:100vh;
}

/* Navbar */
.navbar{
  background:var(--white);
  box-shadow:var(--shadow);
  padding:1rem 2rem;
  display:flex;
  justify-content:space-between;
  align-items:center;
  position:sticky;
  top:0;
  z-index:100;
}

.logo{
 font-size:1.4rem;
 font-weight:700;
 color:var(--primary-color);
 display:flex;
 gap:.6rem;
 align-items:center;
}

.logo-icon{
 width:38px;height:38px;
 background:var(--primary-color);
 color:var(--white);
 border-radius:8px;
 display:flex;
 align-items:center;
 justify-content:center;
 font-weight:700;
}

.nav-right{display:flex;align-items:center;gap:1.5rem;}
.profile-section{position:relative;}
.profile-icon{
  width:40px;height:40px;
  background:linear-gradient(135deg,var(--primary-color),#1abc9c);
  border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  color:var(--white);font-size:1.2rem;
  cursor:pointer;
  transition:all .3s ease;
}
.profile-icon:hover{transform:scale(1.1);box-shadow:var(--shadow-hover);}
.profile-info{
  background:linear-gradient(135deg,var(--primary-color),#1abc9c);
  padding:15px;color:var(--white);
  border-bottom:1px solid rgba(255,255,255,0.2);
}
.profile-info .student-name{font-weight:700;font-size:16px;margin-bottom:5px;}
.profile-info .student-detail{
  font-size:13px;opacity:.9;margin-bottom:3px;
  display:flex;align-items:center;gap:5px;
}
.profile-dropdown{
  position:absolute;top:50px;right:0;
  background:var(--white);
  border-radius:12px;
  box-shadow:var(--shadow-hover);
  min-width:280px;
  display:none;
  z-index:101;
  overflow:hidden;
  border:1px solid var(--border-color);
}
.profile-dropdown.active{display:block;animation:slideDown .3s ease;}
@keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}

.dropdown-item{
  padding:12px 16px;
  border-bottom:1px solid var(--border-color);
  cursor:pointer;
  transition:all .3s ease;
  display:flex;align-items:center;gap:10px;
  color:var(--dark-gray);
}
.dropdown-item:last-child{border-bottom:none;}
.dropdown-item:hover{
  background:var(--light-gray);
  color:var(--primary-color);
  padding-left:20px;
}
.dropdown-item.logout{
  color:#e74c3c;font-weight:600;
  border-top:1px solid var(--border-color);
}
.dropdown-item.logout:hover{background:#fee9e7;}

/* Main Container */
.container{max-width:1400px;margin:0 auto;padding:2rem;}

/* Welcome Box */
.welcome-box{
  background:linear-gradient(135deg,var(--primary-color),#1abc9c);
  color:var(--white);
  border-radius:12px;
  padding:2.5rem;
  margin-bottom:2.5rem;
  box-shadow:var(--shadow-hover);
}
.welcome-box h1{font-size:2rem;margin-bottom:.5rem;}
.welcome-box p{font-size:1.05rem;opacity:.95;}

/* Section Title */
.section-title{
  font-size:1.5rem;color:var(--dark-gray);
  margin-bottom:1.5rem;margin-top:2rem;
  font-weight:600;
}

/* Studied Courses */
.courses-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
  gap:1.5rem;
  margin-bottom:2.5rem;
}
.course-card{
  background:var(--white);
  border-radius:12px;
  padding:1.5rem;
  box-shadow:var(--shadow);
  border:2px solid transparent;
  transition:all .3s ease;
  text-align:center;
}
.course-card:hover{
  transform:translateY(-8px);
  box-shadow:var(--shadow-hover);
}
.course-icon{font-size:2.5rem;margin-bottom:.75rem;}
.course-name{font-weight:600;font-size:1.05rem;margin-bottom:.5rem;}
.course-credit{color:var(--gray);font-size:.9rem;}

/* Assessment */
.assessment-section{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(350px,1fr));
  gap:2rem;
  margin-bottom:2.5rem;
}
.assessment-card{
  background:var(--white);
  border-radius:12px;
  box-shadow:var(--shadow);
  overflow:hidden;
  border:1px solid var(--border-color);
  transition:all .3s ease;
}
.assessment-card:hover{transform:translateY(-8px);box-shadow:var(--shadow-hover);}
.assessment-header{
  background:linear-gradient(135deg,var(--primary-color),#1abc9c);
  color:var(--white);
  padding:1.5rem;
  font-size:1.1rem;
  font-weight:600;
}
.assessment-content{padding:1.5rem;}
.assessment-item{
  display:flex;justify-content:space-between;align-items:center;
  padding:.75rem 0;
  border-bottom:1px solid var(--border-color);
}
.assessment-item:last-child{border-bottom:none;}
.assessment-name h4{color:var(--dark-gray);font-size:.95rem;}
.assessment-mark{
  background:var(--light-gray);
  padding:.4rem .8rem;
  border-radius:6px;
  font-weight:700;
  color:var(--primary-color);
  min-width:70px;
  text-align:center;
}

/* Info Grid */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
    gap: 2rem;
    margin-bottom: 2.5rem;            
}

.info-card {
    background: var(--white);
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow: hidden;
    border: 1px solid var(--border-color);
    transition: all 0.3s ease;
    cursor: pointer;
}

.info-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-hover);
}

.info-header {
    background: linear-gradient(135deg, var(--primary-color), #1abc9c);
    color: var(--white);
    padding: 1.5rem;
    font-size: 1.2rem;
    font-weight: bold;
}

.info-content {
    padding: 1.5rem;
    text-align: center;
}

.info-label {
    color: var(--gray);
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.info-count {
    font-size: 2.5rem;
    font-weight: bold;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.info-link {
    color: var(--primary-color);
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.info-link:hover {
    text-decoration: underline;
}

/* Footer */
footer{
  background:var(--dark-gray);
  color:var(--white);
  text-align:center;
  padding:2rem;
  margin-top:3rem;
}

/* Responsive */
@media (max-width:768px){
  .navbar{padding:1rem;}
  .container{padding:1rem;}
  .welcome-box{padding:1.5rem;}
  .welcome-box h1{font-size:1.5rem;}
  .courses-grid{grid-template-columns:repeat(auto-fill,minmax(150px,1fr));}
  .assessment-section{grid-template-columns:1fr;}
}

/* ===== Result Box ===== */
.result-box{
  margin-top:1rem;
  background:#fff;
  border-radius:16px;
  box-shadow:0 6px 20px rgba(0,0,0,0.08);
  overflow:hidden;
  border:1px solid #e6f6f8;
}
.result-head{
  padding:20px;
  background:linear-gradient(135deg,#2EAEBF,#1abc9c);
  color:#fff;
}
.result-head h2{font-size:1.3rem;margin-bottom:6px;}
.result-meta{
  display:flex;flex-wrap:wrap;gap:16px;
  font-weight:600;opacity:.95;
}
.result-locked-body{
  padding:22px;
  text-align:center;
  font-weight:600;
  color:#2EAEBF;
  background:#f7fcfd;
}
.result-table-wrap{overflow:auto;}
.result-table{
  width:100%;
  border-collapse:collapse;
  min-width:850px;
  background:#fff;
}
.result-table th{
  background:#2EAEBF;
  color:#fff;
  font-weight:600;
  padding:14px;
  text-align:left;
}
.result-table td{
  padding:14px;
  border-bottom:1px solid #eef4f6;
  color:#333;
}
.result-table tbody tr:nth-child(even){background:#f8fbfc;}
.result-table tbody tr:hover{background:#eaf7f9;transition:.2s;}
.result-foot{
  padding:18px;
  display:flex;
  flex-wrap:wrap;
  gap:16px;
  justify-content:space-between;
  background:#f7fcfd;
  border-top:1px solid #e6f6f8;
}
.result-pill{
  background:#fff;
  border:2px solid #2EAEBF;
  padding:10px 16px;
  border-radius:30px;
  font-weight:700;
  color:#2EAEBF;
}
.result-muted{margin-left:6px;font-weight:800;color:#1a1a1a;}

/* ===== Modal + Password UI ===== */
.modal{
  position:fixed; inset:0;
  background:rgba(0,0,0,.45);
  display:none;
  align-items:center;
  justify-content:center;
  z-index:200;
  padding:20px;
}
.modal.active{display:flex;}
.modal-content{
  width:min(520px, 95vw);
  background:#fff;
  border-radius:14px;
  box-shadow:0 18px 60px rgba(0,0,0,.25);
  overflow:hidden;
  border:1px solid #e6f6f8;
}
.modal-header{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:16px 18px;
  background:linear-gradient(135deg,#2EAEBF,#1abc9c);
  color:#fff;
}
.modal-close{
  background:transparent;
  border:none;
  color:#fff;
  font-size:22px;
  cursor:pointer;
}
.modal-body{padding:18px;}
.form-group{margin-bottom:14px;}
.form-group label{display:block;margin-bottom:6px;font-weight:700;}

.input-wrapper{
  display:flex;
  align-items:center;
  gap:10px;
  background:#fff;
  border:1px solid #dfe9ec;
  border-radius:12px;
  padding:10px 12px;
}
.input-icon{opacity:.9;}
.input-wrapper input{
  flex:1;
  border:none;
  outline:none;
  font-size:14px;
  background:transparent;
}
input.error{outline:2px solid #e74c3c; border-radius:10px;}

.password-toggle{
  border:1px solid #dfe9ec;
  background:#f7fcfd;
  padding:8px 12px;
  border-radius:10px;
  cursor:pointer;
  font-weight:700;
}

.error-message{
  font-size:13px;
  color:#e74c3c;
  margin-top:6px;
  display:none;
}
.error-message.show{display:block;}

.password-strength{
  height:10px;
  background:#eef4f6;
  border-radius:999px;
  overflow:hidden;
  margin-top:10px;
}
.password-strength-bar{
  height:100%;
  width:0%;
  transition:width .25s ease;
}
.password-strength-bar.strength-weak{background:#e74c3c;}
.password-strength-bar.strength-medium{background:#f39c12;}
.password-strength-bar.strength-strong{background:#2ecc71;}

.password-requirements{margin-top:10px;}
.requirement{
  font-size:13px;
  color:#555;
  margin:6px 0;
  display:flex;
  gap:8px;
  align-items:center;
}
.requirement.met{color:#1a1a1a;font-weight:700;}

.modal-footer{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  padding:14px 18px;
  border-top:1px solid #eef4f6;
  background:#f7fcfd;
}
.btn{
  padding:10px 16px;
  border-radius:10px;
  cursor:pointer;
  font-weight:800;
  border:1px solid transparent;
}
.btn-secondary{
  background:#fff;
  border-color:#dfe9ec;
  color:#1a1a1a;
}
.btn-primary{
  background:#2EAEBF;
  color:#fff;
}
.btn-primary:disabled{opacity:.7;cursor:not-allowed;}

.toast{
  position:fixed;
  right:18px;
  bottom:18px;
  background:#1a1a1a;
  color:#fff;
  padding:12px 16px;
  border-radius:12px;
  box-shadow:0 10px 30px rgba(0,0,0,.25);
  opacity:0;
  transform:translateY(10px);
  transition:.25s;
  z-index:300;
}
.toast.show{opacity:1;transform:translateY(0);}
.toast.error{background:#e74c3c;}
</style>
</head>

<body>
<nav class="navbar">
  <div class="logo">
    <div class="logo-icon">SiS</div>
    Student Dashboard
  </div>

  <div class="nav-right">
    <div class="profile-section">
      <div class="profile-icon" onclick="toggleProfile()">👨🏻‍🎓</div>
      <div class="profile-dropdown" id="profileDropdown">
        <div class="profile-info">
          <div class="student-name"><?= htmlspecialchars($_SESSION['studentname'] ?? '-') ?></div><br/>
          <div class="student-detail"><span>📋</span> <?= htmlspecialchars($_SESSION['rollNumber'] ?? '-') ?></div>
          <div class="student-detail"><span>✉️</span> <?= htmlspecialchars($_SESSION['email'] ?? '-') ?></div>
        </div>

        <div class="dropdown-item update-password" onclick="openUpdatePasswordModal()">
          <span class="dropdown-icon">🔑</span> Update Password
        </div>

        <div class="dropdown-item logout" onclick="logout()">
          <span class="dropdown-icon">🚪</span> Logout
        </div>
      </div>
    </div>
  </div>
</nav>

<div class="modal" id="updatePasswordModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3><span>🔑</span> Update Password</h3>
      <button class="modal-close" type="button" onclick="closeUpdatePasswordModal()">&times;</button>
    </div>

    <div class="modal-body">
      <form id="passwordUpdateForm" onsubmit="event.preventDefault(); updatePassword();">
        <div class="form-group">
          <label for="currentPassword">Current Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔒</span>
            <input type="password" id="currentPassword" name="current_password" placeholder="Enter current password" required>
            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('currentPassword')">Show</button>
          </div>
          <div id="currentPassword-error" class="error-message"></div>
        </div>

        <div class="form-group">
          <label for="newPassword">New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔐</span>
            <input type="password" id="newPassword" name="new_password" placeholder="Enter new password" required>
            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('newPassword')">Show</button>
          </div>

          <div class="password-strength">
            <div id="password-strength-bar" class="password-strength-bar"></div>
          </div>

          <div class="password-requirements" id="password-requirements">
            <div class="requirement" id="req-length"><span id="req-length-icon">❌</span> At least 8 characters</div>
            <div class="requirement" id="req-uppercase"><span id="req-uppercase-icon">❌</span> Uppercase letter</div>
            <div class="requirement" id="req-lowercase"><span id="req-lowercase-icon">❌</span> Lowercase letter</div>
            <div class="requirement" id="req-number"><span id="req-number-icon">❌</span> Number</div>
            <div class="requirement" id="req-special"><span id="req-special-icon">❌</span> Special character (!@#$%^&*)</div>
          </div>

          <div id="newPassword-error" class="error-message"></div>
        </div>

        <div class="form-group">
          <label for="confirmPassword">Confirm New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">✓</span>
            <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm new password" required>
            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('confirmPassword')">Show</button>
          </div>
          <div id="confirmPassword-error" class="error-message"></div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeUpdatePasswordModal()">Cancel</button>
          <button type="submit" id="btnUpdatePassword" class="btn btn-primary">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="container">
  <div class="welcome-box">
    <h1>Welcome back, <?= htmlspecialchars($_SESSION['studentname'] ?? '-') ?>! 👋</h1>
    <p>Here's your academic progress overview for this semester</p>
  </div>

  <h2 class="section-title">Your Courses for This Semester</h2>
  <div class="courses-grid">
    <?php foreach ($coursename as $cn) { ?>
      <div class="course-card">
        <div class="course-icon">📝</div>
        <div class="course-name"><?= htmlspecialchars($cn['Course_Name'] ?? '-') ?></div>
        <div class="course-credit"><?= htmlspecialchars($cn['Credit_Unit'] ?? 0) ?> Credits</div>
      </div>
    <?php } ?>
  </div>

  <h2 class="section-title">Assessment Plans</h2>
  <div class="assessment-section">
    <?php foreach ($coursename as $cn) { ?>
      <?php
        $courseID = $cn['Course_ID'] ?? null;
        $assessments = ($courseID !== null) ? ($assessment_name[$courseID] ?? []) : [];
      ?>
      <div class="assessment-card">
        <div class="assessment-header"><?= htmlspecialchars($cn['Course_Name'] ?? '-') ?></div>
        <div class="assessment-content">
          <?php if (empty($assessments)) { ?>
            <div class="assessment-item">
              <div class="assessment-name"><h4>No assessment types</h4></div>
              <div class="assessment-mark">0%</div>
            </div>
          <?php } else { ?>
            <?php foreach ($assessments as $ass) {
              $typeID  = $ass['Assessment_Type_ID'] ?? null;
              $percent = ($courseID !== null && $typeID !== null) ? ($percentMap[$courseID][$typeID] ?? 0) : 0;
            ?>
              <div class="assessment-item">
                <div class="assessment-name"><h4><?= htmlspecialchars($ass['Name'] ?? '-') ?></h4></div>
                <div class="assessment-mark"><?= (int)$percent ?>%</div>
              </div>
            <?php } ?>
          <?php } ?>
        </div>
      </div>
    <?php } ?>
  </div>

  <div class="info-grid">
    <div class="info-card" onclick="navigateToTeachers()">
      <div class="info-header">👨‍🏫 My Teachers</div>
      <div class="info-content">
        <div class="info-label">View all faculty members</div>
        <div class="info-count"><?php echo $teacherCount; ?></div>
        <p class="info-link">View Teachers →</p>
      </div>
    </div>

    <div class="info-card" onclick="navigateToDepartments()">
      <div class="info-header">🏛️ Departments</div>
      <div class="info-content">
        <div class="info-label">Explore departments</div>
        <div class="info-count"><?php echo $_SESSION['depCount']; ?></div>
        <p class="info-link">View Departments →</p>
      </div>
    </div>
  </div>

  <h2 class="section-title">Results</h2>
  <div id="resultsContainer">
    <?= render_result_box($resultRows, $canViewResults); ?>
  </div>
</div>

<footer>
  <p>All rights reserved | Design by SiS</p>
</footer>

<div id="toast" class="toast"></div>

<script>
function toggleProfile(){
  document.getElementById('profileDropdown')?.classList.toggle('active');
}

document.addEventListener('click', function(event){
  const profileSection = document.querySelector('.profile-section');
  if(profileSection && !profileSection.contains(event.target)){
    document.getElementById('profileDropdown')?.classList.remove('active');
  }
});

function logout(){
  if(confirm("Are you sure you want to logout?")){
    window.location.href = "logout.php";
  }
}

(function autoShowResults(){
  const container = document.getElementById('resultsContainer');
  if(!container) return;

  const SELF = location.pathname.split('/').pop() || 'student.php';
  let alreadyShown = container.querySelector('.result-table') !== null;
  let timer = null;

  async function refreshResultsBox(){
    const res = await fetch(`${SELF}?ajax=results`, { cache: 'no-store' });
    container.innerHTML = await res.text();
  }

  async function checkStatus(){
    try{
      const res = await fetch(`${SELF}?ajax=status`, { cache: 'no-store' });
      const data = await res.json();

      if(data && data.canViewResults && !alreadyShown){
        await refreshResultsBox();
        alreadyShown = true;

        if(timer){
          clearInterval(timer);
          timer = null;
        }
      }
    }catch(e){}
  }

  timer = setInterval(checkStatus, 3000);
  checkStatus();
})();

function togglePasswordVisibility(inputId){
  const input = document.getElementById(inputId);
  if(!input) return;
  const btn = input.parentElement.querySelector('.password-toggle');
  if(!btn) return;

  if(input.type === "password"){
    input.type = "text";
    btn.textContent = "Hide";
  }else{
    input.type = "password";
    btn.textContent = "Show";
  }
}

function openUpdatePasswordModal(){
  document.getElementById('profileDropdown')?.classList.remove('active');
  document.getElementById('updatePasswordModal')?.classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeUpdatePasswordModal(){
  document.getElementById('updatePasswordModal')?.classList.remove('active');
  document.body.style.overflow = 'auto';

  document.getElementById('passwordUpdateForm')?.reset();

  document.querySelectorAll('#passwordUpdateForm input').forEach(i => i.classList.remove('error'));
  document.querySelectorAll('.error-message').forEach(el => {
    el.classList.remove('show');
    el.textContent = '';
  });

  const bar = document.getElementById('password-strength-bar');
  if(bar){
    bar.className = 'password-strength-bar';
    bar.style.width = '0%';
  }

  const requirements = ['length','uppercase','lowercase','number','special'];
  requirements.forEach(req => {
    const icon = document.getElementById(`req-${req}-icon`);
    const row  = document.getElementById(`req-${req}`);
    if(icon) icon.textContent = '❌';
    if(row) row.className = 'requirement';
  });
}

function showToast(message, isError=false){
  if (window.SISNotify) {
    window.SISNotify.show(message, isError ? 'error' : 'success');
    return;
  }

  const toast = document.getElementById('toast');
  if(!toast) return;
  toast.textContent = message;
  toast.classList.add('show');
  if(isError) toast.classList.add('error');
  else toast.classList.remove('error');
  setTimeout(() => toast.classList.remove('show'), 3000);
}

function showError(fieldId, message){
  const input = document.getElementById(fieldId);
  const errorDiv = document.getElementById(fieldId + '-error');
  if(input) input.classList.add('error');
  if(errorDiv){
    errorDiv.textContent = message;
    errorDiv.classList.add('show');
  }
}

document.getElementById('newPassword')?.addEventListener('input', function(){
  const password = this.value || '';
  const strengthBar = document.getElementById('password-strength-bar');
  if(!strengthBar) return;

  const hasLength = password.length >= 8;
  const hasUppercase = /[A-Z]/.test(password);
  const hasLowercase = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);
  const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);

  function setReq(id, ok){
    document.getElementById(id+'-icon').textContent = ok ? '✅' : '❌';
    document.getElementById(id).className = ok ? 'requirement met' : 'requirement';
  }

  setReq('req-length', hasLength);
  setReq('req-uppercase', hasUppercase);
  setReq('req-lowercase', hasLowercase);
  setReq('req-number', hasNumber);
  setReq('req-special', hasSpecial);

  const strength = [hasLength, hasUppercase, hasLowercase, hasNumber, hasSpecial].filter(Boolean).length;

  strengthBar.className = 'password-strength-bar';
  if(password.length === 0){
    strengthBar.style.width = '0%';
  }else if(strength <= 2){
    strengthBar.classList.add('strength-weak');
    strengthBar.style.width = '33%';
  }else if(strength <= 4){
    strengthBar.classList.add('strength-medium');
    strengthBar.style.width = '66%';
  }else{
    strengthBar.classList.add('strength-strong');
    strengthBar.style.width = '100%';
  }
});

function updatePassword(){
  const currentPassword = document.getElementById('currentPassword')?.value || '';
  const newPassword = document.getElementById('newPassword')?.value || '';
  const confirmPassword = document.getElementById('confirmPassword')?.value || '';

  document.querySelectorAll('.error-message').forEach(el => {
    el.classList.remove('show');
    el.textContent = '';
  });
  document.querySelectorAll('#passwordUpdateForm input').forEach(input => input.classList.remove('error'));

  if(!currentPassword){
    showError('currentPassword','Current password is required');
    return;
  }
  if(!newPassword){
    showError('newPassword','New password is required');
    return;
  }

  const hasLength = newPassword.length >= 8;
  const hasUppercase = /[A-Z]/.test(newPassword);
  const hasLowercase = /[a-z]/.test(newPassword);
  const hasNumber = /[0-9]/.test(newPassword);
  const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(newPassword);

  if(!(hasLength && hasUppercase && hasLowercase && hasNumber && hasSpecial)){
    showError('newPassword','Password must meet all requirements');
    return;
  }

  if(!confirmPassword){
    showError('confirmPassword','Please confirm your new password');
    return;
  }
  if(newPassword !== confirmPassword){
    showError('confirmPassword','Passwords do not match');
    return;
  }

  const updateBtn = document.getElementById('btnUpdatePassword');
  const originalText = updateBtn ? updateBtn.textContent : 'Update Password';
  if(updateBtn){
    updateBtn.textContent = 'Updating...';
    updateBtn.disabled = true;
  }

  fetch('update_student_password.php', {
    method:'POST',
    headers:{ 'Content-Type':'application/json' },
    body: JSON.stringify({ current_password: currentPassword, new_password: newPassword })
  })
  .then(r => r.json())
  .then(data => {
    if(data && data.success){
      showToast(data.message || 'Password updated successfully');
      document.getElementById('passwordUpdateForm')?.reset();

      const bar = document.getElementById('password-strength-bar');
      if(bar){
        bar.className = 'password-strength-bar';
        bar.style.width = '0%';
      }

      const requirements = ['length','uppercase','lowercase','number','special'];
      requirements.forEach(req => {
        document.getElementById(`req-${req}-icon`).textContent = '❌';
        document.getElementById(`req-${req}`).className = 'requirement';
      });

      setTimeout(() => closeUpdatePasswordModal(), 1500);
    }else{
      const msg = (data && data.message) ? data.message : 'Update failed';
      showToast(msg, true);

      if(msg.includes('Current password is incorrect')){
        document.getElementById('currentPassword')?.classList.add('error');
        const e = document.getElementById('currentPassword-error');
        if(e){
          e.textContent = msg;
          e.classList.add('show');
        }
      }
    }
  })
  .catch(err => {
    console.error(err);
    showToast('Network error occurred', true);
  })
  .finally(() => {
    if(updateBtn){
      updateBtn.textContent = originalText;
      updateBtn.disabled = false;
    }
  });
}

window.addEventListener('click', function(event){
  const modal = document.getElementById('updatePasswordModal');
  if(event.target === modal) closeUpdatePasswordModal();
});

document.addEventListener('keydown', function(event){
  if(event.key === 'Escape'){
    const modal = document.getElementById('updatePasswordModal');
    if(modal && modal.classList.contains('active')) closeUpdatePasswordModal();
  }
});

function navigateToTeachers() {
  window.location.href = 'teacher.php';
}

function navigateToDepartments() {
  window.location.href = 'department.php';
}
</script>
<script src='sis-notify.js'></script>
</body>
</html>
