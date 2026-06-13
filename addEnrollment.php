<?php
session_start();
$courses = $_SESSION['allCourse'] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Enrollment</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.container{background:white;border-radius:12px;box-shadow:0 20px 40px rgba(2,6,23,0.25);width:100%;max-width:600px;padding:2rem;}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;border-bottom:2px solid #2EAEBF;padding-bottom:1rem;gap:1rem;}
.header h1{font-size:1.75rem;color:#0f172a;font-weight:700;}
.close-btn{background:none;border:none;font-size:1.5rem;cursor:pointer;color:#64748b;transition:color 0.3s;flex:0 0 auto;}
.close-btn:hover{color:#0f172a;}
.form-group{margin-bottom:1.5rem;display:flex;flex-direction:column;}
label{font-weight:600;color:#334155;margin-bottom:0.5rem;font-size:0.875rem;}
.required::after{content:" *";color:#EF4444;}
input,select{padding:0.75rem;border:1px solid #cbd5e1;border-radius:6px;font-size:1rem;font-family:inherit;}
input.error,select.error{border-color:#EF4444;}
input.success,select.success{border-color:#10B981;}
.validation-message{color:#EF4444;font-size:0.8rem;margin-top:4px;min-height:18px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
@media(max-width:600px){.form-row{grid-template-columns:1fr;}}
.form-actions{display:flex;gap:1rem;margin-top:2rem;justify-content:space-between;}
button{padding:0.75rem 1.5rem;border:none;border-radius:6px;font-size:1rem;font-weight:600;cursor:pointer;}
.btn-cancel{background:#f1f5f9;color:#475569;flex:1;}
.btn-cancel:hover{background:#e2e8f0;}
.btn-submit{background:#2EAEBF;color:white;flex:1;}
.btn-submit:hover{background:#2592A6;box-shadow:0 10px 15px rgba(46,174,191,0.3);}
.btn-submit:disabled{background:#9fd7de;cursor:not-allowed;box-shadow:none;}
</style>
</head>
<body>
<div class="container">
<div class="header">
<h1>Add Enrollment</h1>
<button class="close-btn" type="button" onclick="window.location.href='admin_side.php#enrollment';">X</button>
</div>

<form id="enrollmentForm" action="add_Enrollment.php" method="POST">
<div class="form-row">
<div class="form-group">
<label class="required">Student Code</label>
<input type="text" id="studentCode" name="student" required placeholder="e.g., KPTMYK-001240">
<div id="studentCode-error" class="validation-message"></div>
</div>
<div class="form-group">
<label class="required">Academic Year</label>
<input type="text" name="academic_year" required placeholder="e.g., 2025-2026">
</div>
</div>

<div class="form-group">
<label class="required">Number of Courses</label>
<input type="number" id="courseCount" min="1" max="10" required>
</div>

<div id="courseContainer"></div>

<div class="form-row">
<div class="form-group">
<label class="required">Year Level</label>
<select name="year" required>
<option value="">-- Select Year --</option>
<option value="First Year">First Year</option>
<option value="Second Year">Second Year</option>
<option value="Third Year">Third Year</option>
<option value="Fourth Year">Fourth Year</option>
<option value="Fifth Year">Fifth Year</option>
</select>
</div>
<div class="form-group">
<label class="required">Batch / Semester</label>
<select name="batch" required>
<option value="">-- Select Batch --</option>
<option value="First Semester">First Semester</option>
<option value="Second Semester">Second Semester</option>
</select>
</div>
</div>

<div class="form-row">
<div class="form-group">
<label for="section" class="required">Section</label>
<input type="text" id="section" name="section" placeholder="e.g., A or B" required>
<div id="section-error" class="inline-validation-message is-hidden"></div>
</div>
</div>

<div class="form-actions">
<button type="button" class="btn-cancel" onclick="window.location.href='admin_side.php#enrollment';">Cancel</button>
<button type="submit" class="btn-submit" id="submitBtn">Add Enrollment</button>
</div>
</form>
</div>

<script src="live-create-validation.js"></script>
<script>
const enrollmentForm = document.getElementById('enrollmentForm');
const studentCodeInput = document.getElementById('studentCode');
const courseCount = document.getElementById('courseCount');
const courseContainer = document.getElementById('courseContainer');
const submitBtn = document.getElementById('submitBtn');
const enrollmentValidator = window.SISLiveValidation.create();

function showEnrollmentNotice(message, type = 'error') {
    if (window.SISNotify) {
        window.SISNotify.show(message, type);
        return;
    }
    alert(message);
}

enrollmentValidator.bind({
    input: studentCodeInput,
    errorElement: document.getElementById('studentCode-error'),
    context: 'enrollment',
    field: 'student',
    normalize: value => value.toUpperCase().trim(),
    localGuard: value => /^(KPTMYK|PUMYK)-\d{6}$/.test(value)
});

studentCodeInput?.addEventListener('input', function () {
    const value = this.value.toUpperCase();
    this.value = value;

    const errorElement = document.getElementById('studentCode-error');
    if (!value) {
        if (errorElement) errorElement.textContent = '';
        this.classList.remove('error', 'success');
        return;
    }

    if (!/^(KPTMYK|PUMYK)-\d{0,6}$/.test(value)) {
        if (errorElement) errorElement.textContent = 'Student code must start with KPTMYK- or PUMYK- and end with 6 digits.';
        this.classList.add('error');
        this.classList.remove('success');
        return;
    }

    if (!/^(KPTMYK|PUMYK)-\d{6}$/.test(value)) {
        if (errorElement) errorElement.textContent = 'Student code must be in format: KPTMYK-001265 or PUMYK-001265.';
        this.classList.add('error');
        this.classList.remove('success');
        return;
    }

    if (errorElement) errorElement.textContent = '';
    this.classList.remove('error');
    this.classList.add('success');
});

courseCount.addEventListener('input', function() {
    const count = parseInt(this.value, 10) || 0;
    courseContainer.innerHTML = '';
    for (let i = 1; i <= count; i++) {
        const div = document.createElement('div');
        div.className = 'form-group';
        div.innerHTML = `
        <label class="required">Course ${i}</label>
        <select name="course_codes[]" required>
            <?php foreach ($courses as $course) { ?>
                <option value="<?= htmlspecialchars($course['Course_Code'] ?? ''); ?>"><?= htmlspecialchars($course['Course_Code'] ?? ''); ?> - <?= htmlspecialchars($course['Course_Name'] ?? ''); ?></option>
            <?php } ?>
        </select>
        `;
        courseContainer.appendChild(div);
    }
});

enrollmentForm.addEventListener('submit', async function (e) {
    e.preventDefault();

    if (!enrollmentForm.reportValidity()) {
        return;
    }

    if (!/^(KPTMYK|PUMYK)-\d{6}$/.test(studentCodeInput?.value || '')) {
        showEnrollmentNotice('Student code must be in format: KPTMYK-001265 or PUMYK-001265.', 'error');
        studentCodeInput?.focus();
        return;
    }

    const liveOk = await enrollmentValidator.validateAll();
    if (!liveOk) {
        showEnrollmentNotice('Please fix the student code before adding enrollment.', 'error');
        studentCodeInput?.focus();
        return;
    }

    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Adding...';

    try {
        const response = await fetch('add_Enrollment.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(enrollmentForm)
        });

        const result = await response.json();

        if (result && result.success) {
            if (window.SISNotify) {
                window.SISNotify.flash(result.message || 'Enrollment added successfully.', 'success');
            }
            window.location.href = result.redirect || 'admin_side.php#enrollment';
            return;
        }

        if (window.SISNotify) {
            window.SISNotify.show((result && result.message) || 'Failed to add enrollment.', 'error');
        } else {
            alert((result && result.message) || 'Failed to add enrollment.');
        }
    } catch (error) {
        if (window.SISNotify) {
            window.SISNotify.show('Network error while adding enrollment.', 'error');
        } else {
            alert('Network error while adding enrollment.');
        }
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
});
</script>

<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>
