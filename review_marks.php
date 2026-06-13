<?php
session_start();
include "dbcon.php";

$teacherId = (int)($_SESSION['teacherId'] ?? 0);
$courseId  = (int)($_GET['Course_ID'] ?? 0);

if ($teacherId <= 0) { header("Location: login.html"); exit; }
if ($courseId <= 0) { die("Invalid Course_ID"); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Review Marks - SiS</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
  --primary:#2EAEBF;
  --white:#fff;
  --dark:#1a1a1a;
  --gray:#666;
  --light:#f5f5f5;
  --border:#e0e0e0;
  --shadow:0 2px 10px rgba(0,0,0,.1);
  --shadow-hover:0 8px 20px rgba(46,174,191,.2);
}
body{
  font-family:'Segoe UI',Tahoma,Verdana,sans-serif;
  background:linear-gradient(135deg,#f5f5f5,#fff);
  color:var(--dark);
  min-height:100vh;
}
.container{max-width:1200px;margin:auto;padding:20px;}
.header{
  background:linear-gradient(135deg,var(--primary),#1abc9c);
  color:var(--white);
  padding:18px 18px;
  border-radius:14px;
  box-shadow:var(--shadow-hover);
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.header h2{font-size:1.2rem;}
.header .sub{opacity:.92;font-size:.92rem;margin-top:4px;}
.btn{
  padding:.65rem 1.1rem;
  border:none;border-radius:10px;
  font-weight:800;cursor:pointer;
  transition:.2s;
  font-size:.92rem;
}
.btn-back{background:rgba(255,255,255,.18);color:#fff;}
.btn-back:hover{transform:translateY(-1px);}

.btn-primary{
  background:linear-gradient(135deg,var(--primary),#1abc9c);
  color:#fff;
}
.btn-primary:hover{transform:translateY(-1px);box-shadow:var(--shadow-hover);}
.btn-primary:disabled{opacity:.6;cursor:not-allowed;transform:none;box-shadow:none;}

.card{
  background:#fff;
  border:1px solid var(--border);
  border-radius:14px;
  margin-top:16px;
  box-shadow:var(--shadow);
  overflow:hidden;
}
.card-head{
  padding:14px 16px;
  border-bottom:1px solid var(--border);
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.course-title{font-weight:900;}
.hint{color:#444;font-size:.92rem;margin-top:6px;}
.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;}

#tableWrap{
  position:relative;
  overflow:auto;
  max-height:72vh;
  border-top:1px solid var(--border);
}
table{width:100%;border-collapse:collapse;min-width:1180px;}
th,td{padding:.85rem;border-bottom:1px solid var(--border);text-align:left;white-space:nowrap;}
thead{background:var(--light);}
thead th{
  position:sticky;
  top:0;
  z-index:5;
  background:var(--light);
  box-shadow:inset 0 -1px 0 var(--border);
}

#toast{
  position:fixed; right:18px; bottom:18px;
  background:#111827; color:#fff;
  padding:12px 14px; border-radius:10px;
  box-shadow:0 10px 30px rgba(0,0,0,.2);
  opacity:0; transform:translateY(8px);
  transition:.25s; pointer-events:none; z-index:9999;
}
</style>
</head>
<body>

<div class="container">
  <div class="header">
    <div>
      <h2>👀 Review Marks</h2>
      <div class="sub">Course is selected from Teacher Dashboard</div>
    </div>
    <button class="btn btn-back" onclick="location.href='teacher_side.php'">← Back</button>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="course-title" id="courseTitle">Loading course...</div>
        <div class="hint" id="hint">Loading students and assessment types...</div>
      </div>

      <div class="actions">
        <button class="btn btn-primary" onclick="loadData()">🔄 Refresh</button>
      </div>
    </div>

    <div id="tableWrap">
      <table>
        <thead id="thead"><tr><th>Loading...</th></tr></thead>
        <tbody id="tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<div id="toast"></div>

<script>
const COURSE_ID = <?= (int)$courseId ?>;
let payload = null;

window.addEventListener("load", loadData);

/* ✅ Grade function (THIS MUST EXIST or you get error) */
function gradeFromTotal(m){
  m = Number(m) || 0;
  if (m >= 90) return "A+";
  if (m >= 80) return "A";
  if (m >= 75) return "A-";
  if (m >= 70) return "B+";
  if (m >= 65) return "B";
  if (m >= 60) return "B-";
  if (m >= 55) return "C+";
  if (m >= 50) return "C";
  if (m >= 40) return "D";
  return "F";
}

function loadData(){
  document.getElementById("courseTitle").textContent = "Loading course...";
  document.getElementById("hint").textContent = "Loading students and assessment types...";
  document.getElementById("thead").innerHTML = `<tr><th>Loading...</th></tr>`;
  document.getElementById("tbody").innerHTML = "";

  fetch("teacher_marks_data.php?Course_ID=" + encodeURIComponent(COURSE_ID))
    .then(r=>r.json())
    .then(d=>{
      if(!d || !d.success){
        showToast(d?.message || "Failed to load", true);
        document.getElementById("courseTitle").textContent = "Error";
        document.getElementById("hint").textContent = d?.message || "Failed to load marks data.";
        return;
      }
      payload = d;
      renderHeader();
      renderTable();
      document.getElementById("hint").textContent =
        "Marks loaded. Total and Grade are calculated automatically.";
    })
    .catch(()=>{
      showToast("Network error while loading", true);
      document.getElementById("courseTitle").textContent = "Error";
      document.getElementById("hint").textContent = "Network error while loading.";
    });
}

function renderHeader(){
  const c = payload.course || {};
  const name = c.Course_Name ?? c.course_name ?? c.name ?? "Course";
  const code = c.Course_Code ?? c.course_code ?? c.code ?? "";
  document.getElementById("courseTitle").textContent = code ? `${name} (${code})` : name;
}

function renderTable(){
  const thead = document.getElementById("thead");
  const tbody = document.getElementById("tbody");

  const assessments = payload.assessments || [];
  const students = payload.students || [];

  if(assessments.length === 0){
    thead.innerHTML = `<tr><th>Assessment types not found for this course.</th></tr>`;
    tbody.innerHTML = "";
    return;
  }

  // ✅ Total + Grade + Action columns (3 extra columns)
  thead.innerHTML = `
    <tr>
      <th style="position:sticky;top:0;left:0;background:#f5f5f5;z-index:7;min-width:140px;">Roll No</th>
      <th style="position:sticky;top:0;left:140px;background:#f5f5f5;z-index:7;min-width:260px;">Student Name</th>
      ${assessments.map(a=>`<th style="min-width:160px;">${escapeHtml(a.name)}</th>`).join("")}
      <th style="min-width:120px;">Total Marks</th>
      <th style="min-width:90px;">Grade</th>
      <th style="min-width:220px;">Action</th>
    </tr>
  `;

  if(students.length === 0){
    tbody.innerHTML = `<tr><td colspan="${2+assessments.length+3}">No students found</td></tr>`;
    return;
  }

  tbody.innerHTML = students.map(st=>{
    // IMPORTANT: st.code should be Student_Code (for update)
    const studentCode = st.code ?? st.roll ?? "";
    const rollLabel   = st.roll ?? st.code ?? "";
    const name = st.name ?? "";
    const marks = st.marks || {};

    // ✅ Sum with BOTH string + numeric keys safe
    let total = 0;
    assessments.forEach(a=>{
      const idNum = Number(a.course_assessment_id);
      const idStr = String(a.course_assessment_id);

      const v = (marks[idStr] ?? marks[idNum]);
      if(v !== undefined && v !== null && v !== "") total += Number(v);
    });

    const grade = gradeFromTotal(total);

    return `
      <tr>
        <td style="position:sticky;left:0;background:#fff;z-index:1;min-width:140px;">${escapeHtml(rollLabel)}</td>
        <td style="position:sticky;left:140px;background:#fff;z-index:1;min-width:260px;">${escapeHtml(name)}</td>

        ${assessments.map(a=>{
          const idNum = Number(a.course_assessment_id);
          const idStr = String(a.course_assessment_id);
          const val = (marks[idStr] ?? marks[idNum] ?? "");
          return `<td><b>${escapeHtml(val === "" ? "-" : String(val))}</b></td>`;
        }).join("")}

        <td><b>${escapeHtml(String(total))}</b></td>
        <td><b>${escapeHtml(grade)}</b></td>

        <td>
          <button class="btn btn-primary"
                  style="padding:.45rem .8rem;border-radius:10px;"
                  onclick="goUpdate('${escapeJs(studentCode)}')">
            ✏️ Update
          </button>
        </td>
      </tr>
    `;
  }).join("");
}

function goUpdate(studentCode){
  location.href = "update_marks.php?Course_ID=" + encodeURIComponent(COURSE_ID)
                + "&Student_Code=" + encodeURIComponent(studentCode);
}

function showToast(msg, isError=false){
  if (window.SISNotify) {
    window.SISNotify.show(msg, isError ? 'error' : 'success');
    return;
  }

  const t = document.getElementById('toast');
  t.textContent = msg;
  t.style.background = isError ? "#b91c1c" : "#111827";
  t.style.opacity = "1";
  t.style.transform = "translateY(0)";
  setTimeout(()=>{ t.style.opacity="0"; t.style.transform="translateY(8px)"; }, 2500);
}

function escapeHtml(s){
  return String(s ?? "").replace(/[&<>"']/g, m => ({
    "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"
  }[m]));
}
function escapeJs(s){
  return String(s ?? "").replace(/\\/g,"\\\\").replace(/'/g,"\\'");
}
</script>
<script src="sis-notify.js"></script>
</body>
</html>
