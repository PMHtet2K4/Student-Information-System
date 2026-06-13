<?php
session_start();
include "dbcon.php";

$teacherId = (int)($_SESSION['teacherId'] ?? 0);
$courseId  = (int)($_GET['Course_ID'] ?? 0);
$studentCode = (string)($_GET['Student_Code'] ?? "");

if ($teacherId <= 0) { header("Location: login.html"); exit; }
if ($courseId <= 0 || $studentCode === "") { die("Invalid request"); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Update Marks</title>
<style>
body{font-family:Segoe UI,Tahoma,Verdana,sans-serif;background:#f5f5f5;margin:0;padding:20px;}
.card{background:#fff;border:1px solid #e0e0e0;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);overflow:hidden;max-width:900px;margin:auto;}
.head{padding:14px 16px;border-bottom:1px solid #e0e0e0;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
.btn{padding:.6rem 1rem;border:none;border-radius:10px;font-weight:800;cursor:pointer;background:#2EAEBF;color:#fff}
.btn:disabled{opacity:.6;cursor:not-allowed}
table{width:100%;border-collapse:collapse}
th,td{padding:.8rem;border-bottom:1px solid #eee;text-align:left}
input[type=number]{width:90px;padding:8px 10px;border:1px solid #ddd;border-radius:10px}
#toast{position:fixed;right:18px;bottom:18px;background:#111827;color:#fff;padding:12px 14px;border-radius:10px;opacity:0;transition:.25s}
</style>
</head>
<body>

<div class="card">
  <div class="head">
    <div>
      <div style="font-weight:900">Update Marks</div>
      <div style="color:#666;font-size:.92rem">Student: <b id="stuCode"></b></div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn" onclick="location.href='review_marks.php?Course_ID=<?= (int)$courseId ?>'">← Back</button>
      <button class="btn" id="saveBtn" onclick="save()" disabled>✅ Save</button>
    </div>
  </div>

  <div style="padding:14px 16px;color:#444" id="hint">Loading...</div>

  <div style="overflow:auto">
    <table>
      <thead id="thead"><tr><th>Loading...</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<div id="toast"></div>

<script>
const COURSE_ID = <?= (int)$courseId ?>;
const STUDENT_CODE = <?= json_encode($studentCode) ?>;
let payload = null;

window.addEventListener("load", load);

function load(){
  document.getElementById("stuCode").textContent = STUDENT_CODE;
  fetch("teacher_marks_data.php?Course_ID=" + encodeURIComponent(COURSE_ID))
    .then(r=>r.json())
    .then(d=>{
      if(!d || !d.success){ toast(d?.message || "Load failed", true); return; }
      payload = d;
      render();
      document.getElementById("saveBtn").disabled = false;
    })
    .catch(()=>toast("Network error", true));
}

function render(){
  const assessments = payload.assessments || [];
  const students = payload.students || [];
  const st = students.find(x => String(x.roll ?? x.code ?? "") === String(STUDENT_CODE));

  if(!st){ document.getElementById("hint").textContent = "Student not found"; return; }
  document.getElementById("hint").textContent = "Edit marks only. Total/Result will update automatically after saving.";

  const thead = document.getElementById("thead");
  const tbody = document.getElementById("tbody");

  thead.innerHTML = `<tr><th>Assessment</th><th>Max</th><th>Mark</th></tr>`;

  tbody.innerHTML = assessments.map(a=>{
    const caId = Number(a.course_assessment_id);
    const max = Number(a.percent);
    const cur = st.marks?.[String(caId)] ?? st.marks?.[caId] ?? "";
    return `
      <tr>
        <td><b>${esc(a.name)}</b></td>
        <td>${esc(String(max))}</td>
        <td>
          <input type="number" min="0" max="${max}" step="1"
                 data-ca="${caId}" value="${escAttr(String(cur))}">
        </td>
      </tr>
    `;
  }).join("");
}

function buildPayload(){
  const marks = [];
  document.querySelectorAll("#tbody input[type=number]").forEach(inp=>{
    const caId = Number(inp.dataset.ca);
    const raw = inp.value.trim();
    const score = raw === "" ? null : Number(raw);
    marks.push({ student_code: STUDENT_CODE, course_assessment_id: caId, score });
  });

  return {
    course_id: COURSE_ID,
    assessments: payload.assessments,
    marks
  };
}

function save(){
  const btn = document.getElementById("saveBtn");
  btn.disabled = true;

  fetch("update_teacher_marks.php", {
    method: "POST",
    headers: {"Content-Type":"application/json"},
    body: JSON.stringify(buildPayload())
  })
  .then(r=>r.json())
  .then(d=>{
    if(d && d.success){
      if (window.SISNotify) {
        window.SISNotify.flash('Marks updated successfully!', 'success');
      }
      location.href="review_marks.php?Course_ID=" + encodeURIComponent(COURSE_ID);
    } else {
      toast(d?.message || "Update failed", true);
      btn.disabled = false;
    }
  })
  .catch(()=>{ toast("Network error", true); btn.disabled = false; });
}

function toast(msg, err=false){
  if (window.SISNotify) {
    window.SISNotify.show(msg, err ? 'error' : 'success');
    return;
  }

  const t=document.getElementById("toast");
  t.textContent=msg;
  t.style.background = err ? "#b91c1c" : "#111827";
  t.style.opacity="1";
  setTimeout(()=>t.style.opacity="0", 2500);
}
function esc(s){ return String(s??"").replace(/[&<>"']/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"}[m])); }
function escAttr(s){ return esc(s); }
</script>
<script src="sis-notify.js"></script>
</body>
</html>
