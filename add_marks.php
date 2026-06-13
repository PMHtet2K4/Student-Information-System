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
<title>Add Marks - SiS</title>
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
  align-items:center;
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
table{width:100%;border-collapse:collapse;min-width:980px;}
th,td{padding:.85rem;border-bottom:1px solid var(--border);text-align:left;white-space:nowrap;}
thead{background:var(--light);}
thead th{
  position:sticky;
  top:0;
  z-index:5;
  background:var(--light);
  box-shadow:inset 0 -1px 0 var(--border);
}

input[type="number"]{
  width:90px;
  padding:8px 10px;
  border:1px solid var(--border);
  border-radius:10px;
  font-size:.95rem;
}
input[type="number"]:focus{
  outline:none;
  border-color:var(--primary);
  box-shadow:0 0 0 3px rgba(46,174,191,.12);
}

/* invalid highlight */
input.invalid{
  border-color:#dc2626 !important;
  background:#fee2e2 !important;
  box-shadow:0 0 0 3px rgba(220,38,38,.15) !important;
}

/* row total > 100 highlight */
tr.row-invalid td{
  background:#fff7ed;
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
      <h2>➕ Add Marks</h2>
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
        <button class="btn btn-primary" id="saveBtn" onclick="saveMarks()" disabled>✅ Set (Save)</button>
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

function loadData(){
  document.getElementById("saveBtn").disabled = true;

  fetch("teacher_marks_data.php?Course_ID=" + COURSE_ID)
    .then(r => r.json())
    .then(d => {
      if(!d.success){
        showToast(d.message || "Load failed", true);
        return;
      }
      payload = d;

      renderHeader();
      renderTable();

      document.getElementById("saveBtn").disabled = false;

      // validate existing marks
      validateAll();
    })
    .catch(() => showToast("Network error while loading", true));
}

function renderHeader(){
  const c = payload.course || {};
  document.getElementById("courseTitle").textContent = `${c.course_name ?? c.name ?? "Course"}`;
  document.getElementById("hint").textContent =
    "Enter marks. Each assessment has its own maximum (percent). Total per student must be ≤ 100.";
}

function renderTable(){
  const assessments = payload.assessments || [];
  const students = payload.students || [];

  const thead = document.getElementById("thead");
  const tbody = document.getElementById("tbody");

  thead.innerHTML = `
    <tr>
      <th>Roll No</th>
      <th>Student Name</th>
      ${assessments.map(a=>`
        <th style="text-align:center;">
          <div>${escapeHtml(a.name)}</div>
          <div style="font-size:12px;color:#666;">
            (${Number(a.percent)}%)
          </div>
        </th>
      `).join("")}
    </tr>
  `;

  tbody.innerHTML = students.map(st=>`
    <tr data-student="${escapeAttr(st.roll)}">
      <td>${escapeHtml(st.roll)}</td>
      <td>${escapeHtml(st.name)}</td>
      ${assessments.map(a=>{
        const caId = Number(a.course_assessment_id);
        const v = st.marks?.[caId] ?? "";
        return `
          <td>
            <input type="number"
                   min="0"
                   max="${Number(a.percent)}"
                   step="1"
                   data-ca="${caId}"
                   value="${escapeAttr(v)}"
                   oninput="onMarkInput(this)">
          </td>
        `;
      }).join("")}
    </tr>
  `).join("");
}

/* ---------------- Validation ---------------- */

function getAssessmentMaxMap(){
  const map = new Map();
  (payload.assessments || []).forEach(a=>{
    map.set(Number(a.course_assessment_id), Number(a.percent));
  });
  return map;
}

function markInvalidInput(inp, isInvalid){
  inp.classList.toggle("invalid", !!isInvalid);
}

function validateRow(row, maxMap){
  row.classList.remove("row-invalid");

  let total = 0;
  let rowHasInvalid = false;

  row.querySelectorAll('input[type="number"]').forEach(inp=>{
    markInvalidInput(inp, false);

    const caId = Number(inp.dataset.ca);
    const maxAllowed = maxMap.get(caId);

    const raw = inp.value.trim();
    if(raw === "") return;

    const score = Number(raw);

    // invalid number
    if(Number.isNaN(score)){
      rowHasInvalid = true;
      markInvalidInput(inp, true);
      return;
    }

    // per assessment overflow
    if(score < 0 || score > maxAllowed){
      rowHasInvalid = true;
      markInvalidInput(inp, true);
    }

    total += score;
  });

  // row total overflow
  if(total > 100){
    rowHasInvalid = true;
    row.classList.add("row-invalid");
  }

  return { total, rowHasInvalid };
}

function validateAll(){
  if(!payload) return { ok: true };

  const maxMap = getAssessmentMaxMap();
  let ok = true;
  let firstBadInput = null;

  document.querySelectorAll("#tbody tr").forEach(row=>{
    const { rowHasInvalid } = validateRow(row, maxMap);
    if(rowHasInvalid){
      ok = false;
      if(!firstBadInput){
        firstBadInput = row.querySelector("input.invalid") || row.querySelector('input[type="number"]');
      }
    }
  });

  return { ok, firstBadInput };
}

function onMarkInput(inp){
  if(!payload) return;
  const maxMap = getAssessmentMaxMap();
  validateRow(inp.closest("tr"), maxMap);
}

/* ---------------- Save ---------------- */

function buildSendObject(){
  const send = {
    course_id: COURSE_ID,
    // send assessments too (so save_teacher_marks.php can validate WITHOUT DB if you want)
    assessments: payload.assessments,
    marks: []
  };

  document.querySelectorAll("#tbody tr").forEach(row=>{
    const student_code = row.dataset.student;

    row.querySelectorAll('input[type="number"]').forEach(inp=>{
      const course_assessment_id = Number(inp.dataset.ca);
      const raw = inp.value.trim();
      const score = (raw === "") ? null : Number(raw);

      send.marks.push({ student_code, course_assessment_id, score });
    });
  });

  return send;
}

function saveMarks(){
  if(!payload) return;

  const check = validateAll();
  if(!check.ok){
    if(check.firstBadInput) check.firstBadInput.focus();
    showToast("Fix red fields. Mark must be within max, and total per student must be ≤ 100.", true);
    return;
  }

  const send = buildSendObject();

  document.getElementById("saveBtn").disabled = true;

  fetch("save_teacher_marks.php",{
    method:"POST",
    headers:{ "Content-Type":"application/json" },
    body: JSON.stringify(send)
  })
  .then(r=>r.json())
  .then(d=>{
    if(d.success){
      showToast(d.message || "Saved successfully");
      loadData();
    } else {
      showToast(d.message || "Save failed", true);
      document.getElementById("saveBtn").disabled = false;
    }
  })
  .catch(()=>{
    showToast("Network error while saving", true);
    document.getElementById("saveBtn").disabled = false;
  });
}

/* ---------------- Toast + Escaping ---------------- */

function showToast(msg,isError=false){
  if (window.SISNotify) {
    window.SISNotify.show(msg, isError ? 'error' : 'success');
    return;
  }

  const t=document.getElementById("toast");
  t.textContent=msg;
  t.style.background=isError?"#b91c1c":"#111827";
  t.style.opacity="1";
  setTimeout(()=>t.style.opacity="0",2500);
}

function escapeHtml(s){
  return String(s ?? "").replace(/[&<>"']/g,m=>({
    "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"
  }[m]));
}
function escapeAttr(s){ return escapeHtml(s); }
</script>
<script src="sis-notify.js"></script>
</body>
</html>
