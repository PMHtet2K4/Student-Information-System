<?php
session_start();
include "dbcon.php";

$department = $_SESSION['departmentName'] ?? [];
$teacherId  = (int)($_SESSION['teacherId'] ?? 0);

$sql = "SELECT Course.Course_ID, Course.Course_Code, Course.Course_Name, Course.Credit_Unit
        FROM Course 
        JOIN Teacher ON Course.Teacher_ID = Teacher.Teacher_ID
        WHERE Teacher.Teacher_ID = ?";

$stmt = $con->prepare($sql);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();

$subjects = [];
while($row = $result->fetch_assoc()){
    $courseId = (int)$row['Course_ID'];

    $assessSql = "SELECT Assessment_Type.Name, Course_Assessment.Assessment_Percentage
                  FROM Course_Assessment 
                  JOIN Assessment_Type ON Course_Assessment.Assessment_Type_ID = Assessment_Type.Assessment_Type_ID
                  WHERE Course_Assessment.Course_ID = ?";

    $assessStmt = $con->prepare($assessSql);
    $assessStmt->bind_param("i", $courseId);
    $assessStmt->execute();
    $assessResult = $assessStmt->get_result();

    $assessments = [];
    while($a = $assessResult->fetch_assoc()){
        $assessments[$a['Name']] = $a['Assessment_Percentage'];
    }
    $assessStmt->close();

    $subjects[] = [
        "id" => $courseId,
        "code" => $row['Course_Code'],
        "name" => $row['Course_Name'],
        "credits" => $row['Credit_Unit'],
        "icon" => "📘",
        "assessments" => $assessments
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard - SiS</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

:root{
 --primary-color:#2EAEBF;
 --white:#fff;
 --dark-gray:#1a1a1a;
 --gray:#666;
 --light-gray:#f5f5f5;
 --border-color:#e0e0e0;
 --shadow:0 2px 10px rgba(0,0,0,.1);
 --shadow-hover:0 8px 20px rgba(46,174,191,.2);
}

body{
 font-family:'Segoe UI',Tahoma,Verdana,sans-serif;
 background:linear-gradient(135deg,#f5f5f5,#fff);
 color:var(--dark-gray);
 min-height:100vh;
}

/* NAVBAR */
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

/* PROFILE */
.profile-section{position:relative;}
.profile-icon{
 width:45px;height:45px;
 border-radius:50%;
 background:linear-gradient(135deg,var(--primary-color),#1abc9c);
 color:var(--white);
 display:flex;
 align-items:center;
 justify-content:center;
 cursor:pointer;
 font-size:1.2rem;
 transition:.2s;
}
.profile-icon:hover{transform:scale(1.05); box-shadow:var(--shadow-hover);}

.profile-dropdown{
 position:absolute;
 right:0;
 top:60px;
 width:280px;
 background:var(--white);
 border:1px solid var(--border-color);
 border-radius:12px;
 box-shadow:var(--shadow-hover);
 display:none;
 overflow:hidden;
 z-index:101;
}
.profile-dropdown.active{display:block;}

.profile-info{
 background:linear-gradient(135deg,var(--primary-color),#1abc9c);
 padding:15px;
 color:var(--white);
 border-bottom:1px solid rgba(255,255,255,.2);
}
.profile-info b{font-size:16px;}
.profile-info .small{font-size:13px; opacity:.92; margin-top:6px;}

.dropdown-item{
 padding:12px 16px;
 border-bottom:1px solid var(--border-color);
 cursor:pointer;
 transition:.2s;
 display:flex;
 align-items:center;
 gap:10px;
}
.dropdown-item:hover{
 background:var(--light-gray);
 color:var(--primary-color);
 padding-left:20px;
}
.dropdown-item.logout{
 color:#e74c3c;
 font-weight:600;
 border-top:1px solid var(--border-color);
}
.dropdown-item.logout:hover{background:#fee9e7;}

/* MAIN */
.container{max-width:1200px;margin:auto;padding:2rem;}
.welcome{
 background:linear-gradient(135deg,var(--primary-color),#1abc9c);
 color:var(--white);
 padding:2rem;
 border-radius:12px;
 margin-bottom:2rem;
 box-shadow:var(--shadow-hover);
}
.subject-grid{
 display:grid;
 grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
 gap:1.5rem;
}
.subject-card{
 background:var(--white);
 border:2px solid transparent;
 border-radius:12px;
 padding:1.4rem;
 cursor:pointer;
 transition:.3s;
 box-shadow:var(--shadow);
}
.subject-card:hover{
 border-color:var(--primary-color);
 transform:translateY(-6px);
 box-shadow:var(--shadow-hover);
}
.subject-icon{font-size:2.2rem;margin-bottom:.5rem;}
.subject-name{font-weight:700;margin-bottom:.3rem;}
.subject-credits{
 font-size:.85rem;
 color:var(--primary-color);
 background:rgba(46,174,191,.1);
 padding:.2rem .6rem;
 border-radius:20px;
 display:inline-block;
 margin-bottom:.6rem;
}
.assess-box{
 font-size:.85rem;
 color:#444;
 line-height:1.5;
 background:#f7fdfd;
 border-radius:8px;
 padding:.7rem;
 margin-top:.5rem;
}

/* ===== Students modal ===== */
.modal-students{
 display:none;
 position:fixed;
 inset:0;
 background:rgba(0,0,0,.5);
 align-items:center;
 justify-content:center;
 z-index:900;
}
.modal-students.active{display:flex;}
.modal-students .modal-content{
 background:var(--white);
 width:90%;
 max-width:650px;
  max-height:85vh;
  border-radius:12px;
  overflow:hidden;
  box-shadow:0 20px 40px rgba(0,0,0,.2);
  display:flex;
  flex-direction:column;
}
.modal-students .modal-header{
 background:linear-gradient(135deg,var(--primary-color),#1abc9c);
 color:var(--white);
 padding:1rem 1.2rem;
 display:flex;
 justify-content:space-between;
 align-items:center;
}
.modal-students .modal-body{
 padding:1rem;
 overflow-y:auto;
 flex:1;
}

.student-table-wrap{
 max-height:100%;
 overflow:auto;
}

.student-table-wrap thead th{
 position:sticky;
 top:0;
 z-index:1;
}

table{width:100%; border-collapse:collapse;}
th,td{padding:.9rem; border-bottom:1px solid var(--border-color); text-align:left;}
thead{background:var(--light-gray);}

.btn{
 padding:.65rem 1.1rem;
 border:none;
 border-radius:8px;
 font-weight:600;
 cursor:pointer;
 transition:all .2s ease;
 font-size:.92rem;
}
.btn-secondary{
 background:var(--light-gray);
 color:var(--dark-gray);
}
.btn-secondary:hover{background:#e0e0e0;}

.badge{
 display:inline-block;
 padding:.18rem .6rem;
 border-radius:999px;
 font-weight:700;
 font-size:.78rem;
 background:rgba(46,174,191,.12);
 color:var(--primary-color);
}

/* Toast */
#toast{
  position:fixed; right:18px; bottom:18px;
  background:#1f2937; color:#fff; padding:12px 14px;
  border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.2);
  opacity:0; transform:translateY(8px);
  transition:all .25s ease; z-index:2000; pointer-events:none;
}

/* ================== TEACHER UPDATE PASSWORD MODAL ================== */
.modal-pass{
  display:none;
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.45);
  align-items:center;
  justify-content:center;
  z-index:1200;
  padding:20px;
}
.modal-pass.active{display:flex;}

.modal-pass .modal-content{
  width:min(520px, 95vw);
  background:#fff;
  border-radius:14px;
  overflow:hidden;
  border:1px solid #e6f6f8;
  box-shadow:0 18px 60px rgba(0,0,0,.25);
}

.modal-pass .modal-header{
  background:linear-gradient(135deg,var(--primary-color),#1abc9c);
  color:#fff;
  padding:16px 18px;
  display:flex;
  align-items:center;
  justify-content:space-between;
}

.modal-pass .modal-close{
  background:transparent;
  border:none;
  color:#fff;
  font-size:22px;
  cursor:pointer;
}

.modal-pass .modal-body{padding:18px;}
.modal-pass .form-group{margin-bottom:14px;}
.modal-pass label{display:block;margin-bottom:6px;font-weight:700;}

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
input.error{outline:2px solid #e74c3c; border-radius:10px;}

/* Strength bar */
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

.modal-pass .modal-footer{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  padding:14px 18px;
  border-top:1px solid #eef4f6;
  background:#f7fcfd;
}
.btn-primary{
  background:var(--primary-color);
  color:#fff;
}
.btn-primary:disabled{opacity:.7;cursor:not-allowed;}
</style>
</head>

<body>

<nav class="navbar">
 <div class="logo" onclick="location.href='index.html'">
  <div class="logo-icon">SiS</div>
  Teacher Dashboard
 </div>

 <div class="profile-section">
  <div class="profile-icon" onclick="toggleProfile()">👨‍🏫</div>

  <div class="profile-dropdown" id="profileBox">
   <div class="profile-info">
    <b><?= htmlspecialchars($_SESSION['teacherName'] ?? 'Teacher'); ?></b>
    <div class="small">
      <br>
      <?= htmlspecialchars($department[0]['Department_Name'] ?? ''); ?><br><br>
      <?= htmlspecialchars($_SESSION['teacherEmail'] ?? ''); ?>
    </div>
   </div>

   <!-- ✅ UPDATE PASSWORD (ADDED) -->
   <div class="dropdown-item" onclick="openTeacherPasswordModal()">
     <span class="dropdown-icon">🔑</span> Update Password
   </div>

   <div class="dropdown-item logout" onclick="logout()">
     <span class="dropdown-icon">🚪</span> Logout
   </div>
  </div>
 </div>
</nav>

<!-- ✅ Teacher Update Password Modal (ADDED) -->
<div class="modal-pass" id="teacherPasswordModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>🔑 Update Password</h3>
      <button type="button" class="modal-close" onclick="closeTeacherPasswordModal()">&times;</button>
    </div>

    <div class="modal-body">
      <form id="teacherPasswordUpdateForm" onsubmit="event.preventDefault(); updateTeacherPassword();">

        <div class="form-group">
          <label for="tCurrentPassword">Current Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔒</span>
            <input type="password" id="tCurrentPassword" placeholder="Enter current password" required>
            <button type="button" class="password-toggle" onclick="toggleTeacherPasswordVisibility('tCurrentPassword')">Show</button>
          </div>
          <div id="tCurrentPassword-error" class="error-message"></div>
        </div>

        <div class="form-group">
          <label for="tNewPassword">New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔐</span>
            <input type="password" id="tNewPassword" placeholder="Enter new password" required>
            <button type="button" class="password-toggle" onclick="toggleTeacherPasswordVisibility('tNewPassword')">Show</button>
          </div>

          <div class="password-strength">
            <div id="t-password-strength-bar" class="password-strength-bar"></div>
          </div>

          <div class="password-requirements">
            <div class="requirement" id="t-req-length"><span id="t-req-length-icon">❌</span> At least 8 characters</div>
            <div class="requirement" id="t-req-uppercase"><span id="t-req-uppercase-icon">❌</span> Uppercase letter</div>
            <div class="requirement" id="t-req-lowercase"><span id="t-req-lowercase-icon">❌</span> Lowercase letter</div>
            <div class="requirement" id="t-req-number"><span id="t-req-number-icon">❌</span> Number</div>
            <div class="requirement" id="t-req-special"><span id="t-req-special-icon">❌</span> Special character (!@#$%^&*)</div>
          </div>

          <div id="tNewPassword-error" class="error-message"></div>
        </div>

        <div class="form-group">
          <label for="tConfirmPassword">Confirm New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">✅</span>
            <input type="password" id="tConfirmPassword" placeholder="Confirm new password" required>
            <button type="button" class="password-toggle" onclick="toggleTeacherPasswordVisibility('tConfirmPassword')">Show</button>
          </div>
          <div id="tConfirmPassword-error" class="error-message"></div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeTeacherPasswordModal()">Cancel</button>
          <button type="submit" id="btnTeacherUpdatePassword" class="btn btn-primary">Update Password</button>
        </div>

      </form>
    </div>
  </div>
</div>

<div class="container">
  <div class="welcome">
    <h2>Welcome back, <?= htmlspecialchars($_SESSION['teacherName'] ?? 'Teacher'); ?> 👋</h2>
    <p>Select subject to view students</p>
  </div>

  <h3>Your Courses for This Semester</h3>
  <br><br>
  <div class="subject-grid" id="subjectGrid"></div>
</div>

<!-- Students List Modal (KEEP THIS) -->
<div class="modal-students" id="studentModal">
  <div class="modal-content">
    <div class="modal-header">
      <div id="studentModalTitle">Students</div>
      <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; justify-content:flex-end;">
        <button class="btn btn-secondary" onclick="goAddMarks()">➕ Add Marks</button>
        <button class="btn btn-secondary" onclick="goReviewMarks()">👀 Review Marks</button>
        <button class="btn btn-secondary" onclick="closeStudentModal()">Close</button>
      </div>
    </div>
    <div class="modal-body">
      <div class="student-table-wrap">
        <table>
          <thead>
            <tr><th>Roll No</th><th>Student Name</th></tr>
          </thead>
          <tbody id="studentBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div id="toast"></div>

<script>
const teacherSubjects = <?= json_encode($subjects); ?>;
let currentCourseId = null;

function renderSubjects(){
  document.getElementById("subjectGrid").innerHTML =
    teacherSubjects.map(s=>`
      <div class="subject-card" onclick="openStudentModal(${s.id})">
        <div class="subject-icon">${s.icon}</div>
        <div class="subject-name">${escapeHtml(s.name)} (${escapeHtml(s.code)})</div>
        <div class="subject-credits">${escapeHtml(s.credits)} Credits</div>

        <div class="assess-box">
          ${Object.entries(s.assessments).map(([k,v])=>`
            ${escapeHtml(k)}: <span class="badge">${escapeHtml(v)}%</span>
          `).join("<br><br>")}
        </div>

        <div style="margin-top:.6rem;font-size:.85rem;color:#666" id="count-${s.id}">
          Loading...
        </div>
      </div>
    `).join("");

  loadStudentCounts();
}

function openStudentModal(courseId){
  currentCourseId = courseId;
  const s = teacherSubjects.find(x=>x.id===courseId);
  document.getElementById("studentModalTitle").innerText =
    (s ? s.name : "Course") + " - Students";

  document.getElementById("studentBody").innerHTML = `<tr><td colspan="2">Loading...</td></tr>`;
  document.getElementById("studentModal").classList.add("active");

  fetch("retrieve_student.php?Course_ID="+courseId)
    .then(res=>res.json())
    .then(students=>{
      document.getElementById("studentBody").innerHTML =
        students.map(st=>`
          <tr>
            <td>${escapeHtml(st.roll)}</td>
            <td>${escapeHtml(st.name)}</td>
          </tr>
        `).join("") || `<tr><td colspan="2">No students found</td></tr>`;
    })
    .catch(()=>{
      document.getElementById("studentBody").innerHTML =
        `<tr><td colspan="2">Failed to load students</td></tr>`;
    });
}

function closeStudentModal(){
  document.getElementById("studentModal").classList.remove("active");
}

function goAddMarks(){
  if(!currentCourseId){ showToast("No course selected", true); return; }
  window.location.href = "add_marks.php?Course_ID=" + encodeURIComponent(currentCourseId);
}
function goReviewMarks(){
  if(!currentCourseId){ showToast("No course selected", true); return; }
  window.location.href = "review_marks.php?Course_ID=" + encodeURIComponent(currentCourseId);
}

function loadStudentCounts(){
  teacherSubjects.forEach(s=>{
    fetch("retrieve_student.php?Course_ID="+s.id)
      .then(res=>res.json())
      .then(students=>{
        const el = document.getElementById("count-"+s.id);
        if(el) el.innerText = (students?.length || 0) + " Students";
      })
      .catch(()=>{
        const el = document.getElementById("count-"+s.id);
        if(el) el.innerText = "0 Students";
      });
  });
}

/* profile */
function toggleProfile(){
  document.getElementById("profileBox").classList.toggle("active");
}
document.addEventListener('click', function(event) {
  const profileSection = document.querySelector('.profile-section');
  if(profileSection && !profileSection.contains(event.target)) {
    document.getElementById('profileBox')?.classList.remove('active');
  }
});
function logout(){
  if(confirm("Are you sure you want to logout?")){
    window.location.href="logout.php";
  }
}

/* toast */
function showToast(message, isError=false){
  if (window.SISNotify) {
    window.SISNotify.show(message, isError ? 'error' : 'success');
    return;
  }

  const toast = document.getElementById('toast');
  if(!toast) return;
  toast.textContent = message;
  toast.style.background = isError ? "#b91c1c" : "#1f2937";
  toast.style.opacity = "1";
  toast.style.transform = "translateY(0)";
  setTimeout(()=>{
    toast.style.opacity = "0";
    toast.style.transform = "translateY(8px)";
  }, 2500);
}

/* helpers */
function escapeHtml(s){
  return String(s ?? "").replace(/[&<>"']/g, m => ({
    "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"
  }[m]));
}

/* close on backdrop click (students) */
window.addEventListener('click', function(e){
  const sm = document.getElementById('studentModal');
  if(e.target === sm) closeStudentModal();
});

/* ESC close */
document.addEventListener('keydown', function(e){
  if(e.key === 'Escape'){
    closeStudentModal();
    closeTeacherPasswordModal(); // ✅ also close password modal
  }
});

window.onload = renderSubjects;

/* =================== TEACHER UPDATE PASSWORD JS =================== */

function openTeacherPasswordModal(){
  document.getElementById('profileBox')?.classList.remove('active');
  document.getElementById('teacherPasswordModal')?.classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeTeacherPasswordModal(){
  document.getElementById('teacherPasswordModal')?.classList.remove('active');
  document.body.style.overflow = 'auto';

  document.getElementById('teacherPasswordUpdateForm')?.reset();

  document.querySelectorAll('#teacherPasswordUpdateForm input').forEach(i => i.classList.remove('error'));
  document.querySelectorAll('.error-message').forEach(el => { el.classList.remove('show'); el.textContent=''; });

  const bar = document.getElementById('t-password-strength-bar');
  if(bar){
    bar.className = 'password-strength-bar';
    bar.style.width = '0%';
  }

  const reqs = ['length','uppercase','lowercase','number','special'];
  reqs.forEach(r=>{
    document.getElementById(`t-req-${r}-icon`).textContent = '❌';
    document.getElementById(`t-req-${r}`).className = 'requirement';
  });
}

function toggleTeacherPasswordVisibility(inputId){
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

function showTeacherError(fieldId, msg){
  const input = document.getElementById(fieldId);
  const err = document.getElementById(fieldId + '-error');
  if(input) input.classList.add('error');
  if(err){
    err.textContent = msg;
    err.classList.add('show');
  }
}

/* strength checker */
document.getElementById('tNewPassword')?.addEventListener('input', function(){
  const password = this.value || '';
  const bar = document.getElementById('t-password-strength-bar');
  if(!bar) return;

  const hasLength = password.length >= 8;
  const hasUppercase = /[A-Z]/.test(password);
  const hasLowercase = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);
  const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);

  function setReq(key, ok){
    document.getElementById(`t-req-${key}-icon`).textContent = ok ? '✅' : '❌';
    document.getElementById(`t-req-${key}`).className = ok ? 'requirement met' : 'requirement';
  }
  setReq('length', hasLength);
  setReq('uppercase', hasUppercase);
  setReq('lowercase', hasLowercase);
  setReq('number', hasNumber);
  setReq('special', hasSpecial);

  const strength = [hasLength, hasUppercase, hasLowercase, hasNumber, hasSpecial].filter(Boolean).length;

  bar.className = 'password-strength-bar';
  if(password.length === 0){
    bar.style.width = '0%';
  }else if(strength <= 2){
    bar.classList.add('strength-weak');
    bar.style.width = '33%';
  }else if(strength <= 4){
    bar.classList.add('strength-medium');
    bar.style.width = '66%';
  }else{
    bar.classList.add('strength-strong');
    bar.style.width = '100%';
  }
});

function updateTeacherPassword(){
  const currentPassword = document.getElementById('tCurrentPassword')?.value || '';
  const newPassword = document.getElementById('tNewPassword')?.value || '';
  const confirmPassword = document.getElementById('tConfirmPassword')?.value || '';

  document.querySelectorAll('#teacherPasswordUpdateForm input').forEach(i => i.classList.remove('error'));
  ['tCurrentPassword','tNewPassword','tConfirmPassword'].forEach(id=>{
    const e = document.getElementById(id+'-error');
    if(e){ e.classList.remove('show'); e.textContent=''; }
  });

  if(!currentPassword){ showTeacherError('tCurrentPassword','Current password is required'); return; }
  if(!newPassword){ showTeacherError('tNewPassword','New password is required'); return; }

  const hasLength = newPassword.length >= 8;
  const hasUppercase = /[A-Z]/.test(newPassword);
  const hasLowercase = /[a-z]/.test(newPassword);
  const hasNumber = /[0-9]/.test(newPassword);
  const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(newPassword);

  if(!(hasLength && hasUppercase && hasLowercase && hasNumber && hasSpecial)){
    showTeacherError('tNewPassword','Password must meet all requirements');
    return;
  }

  if(!confirmPassword){ showTeacherError('tConfirmPassword','Please confirm your new password'); return; }
  if(newPassword !== confirmPassword){ showTeacherError('tConfirmPassword','Passwords do not match'); return; }

  const btn = document.getElementById('btnTeacherUpdatePassword');
  const oldText = btn ? btn.textContent : 'Update Password';
  if(btn){ btn.textContent = 'Updating...'; btn.disabled = true; }

  fetch('update_teacher_password.php', {
    method:'POST',
    headers:{ 'Content-Type':'application/json' },
    body: JSON.stringify({ current_password: currentPassword, new_password: newPassword })
  })
  .then(r => r.json())
  .then(data=>{
    if(data && data.success){
      showToast(data.message || 'Password updated successfully!');
      document.getElementById('teacherPasswordUpdateForm')?.reset();

      const bar = document.getElementById('t-password-strength-bar');
      if(bar){ bar.className='password-strength-bar'; bar.style.width='0%'; }

      const reqs = ['length','uppercase','lowercase','number','special'];
      reqs.forEach(r=>{
        document.getElementById(`t-req-${r}-icon`).textContent = '❌';
        document.getElementById(`t-req-${r}`).className = 'requirement';
      });

      setTimeout(()=>closeTeacherPasswordModal(), 1200);
    }else{
      const msg = (data && data.message) ? data.message : 'Update failed';
      showToast(msg, true);

      if(msg.includes('Current password is incorrect')){
        showTeacherError('tCurrentPassword', msg);
      }
    }
  })
  .catch(err=>{
    console.error(err);
    showToast('Network error occurred', true);
  })
  .finally(()=>{
    if(btn){ btn.textContent = oldText; btn.disabled = false; }
  });
}

/* click outside to close */
window.addEventListener('click', function(e){
  const modal = document.getElementById('teacherPasswordModal');
  if(e.target === modal) closeTeacherPasswordModal();
});
</script>


<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>

