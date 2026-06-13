<?php
    session_start();
    $teacher = $_SESSION['allTeacher'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Course</title>
<style>
* {margin:0; padding:0; box-sizing:border-box;}
body {
    font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;
    background: linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);
    min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
}
.container {
    background:white; border-radius:12px; box-shadow:0 20px 40px rgba(2,6,23,0.25);
    width:100%; max-width:600px; padding:2rem;
}
.header {display:flex; align-items:center; justify-content:space-between; margin-bottom:2rem; border-bottom:2px solid #2EAEBF; padding-bottom:1rem;}
.header h1 {font-size:1.75rem; color:#0f172a; font-weight:700;}
.close-btn {background:none; border:none; font-size:1.5rem; cursor:pointer; color:#64748b; transition:color 0.3s;}
.close-btn:hover {color:#0f172a;}
.form-group {margin-bottom:1.5rem; display:flex; flex-direction:column; position:relative;}
label {font-weight:600; color:#334155; margin-bottom:0.5rem; font-size:0.875rem;}
.required::after {content:" *"; color:#EF4444;}
input, select, textarea {
    padding:0.75rem; border:1px solid #cbd5e1; border-radius:6px; font-size:1rem; font-family:inherit;
    transition:border-color 0.3s, box-shadow 0.3s;
}
input:focus, select:focus, textarea:focus {outline:none; border-color:#2EAEBF; box-shadow:0 0 0 3px rgba(46,174,191,0.1);}
input.error, select.error, textarea.error {border-color:#EF4444;}
input.success, select.success, textarea.success {border-color:#10B981;}
.form-row {display:grid; grid-template-columns:1fr 1fr; gap:1rem;}
@media(max-width:600px){.form-row {grid-template-columns:1fr;}}
.form-actions {display:flex; gap:1rem; margin-top:2rem; justify-content:space-between;}
button {padding:0.75rem 1.5rem; border:none; border-radius:6px; font-size:1rem; font-weight:600; cursor:pointer; transition:all 0.3s;}
.btn-cancel {background:#f1f5f9; color:#475569; flex:1;}
.btn-cancel:hover {background:#e2e8f0;}
.btn-submit {background:#2EAEBF; color:white; flex:1;}
.btn-submit:hover {background:#2592A6; box-shadow:0 10px 15px rgba(46,174,191,0.3);}
.btn-submit:disabled {background:#cbd5e1; cursor:not-allowed;}
.alert {padding:1rem; border-radius:6px; margin-bottom:1rem; display:none;}
.alert.show {display:block;}
.alert-success {background:#D1FAE5; color:#065F46; border:1px solid #6EE7B7;}
.alert-error {background:#FEE2E2; color:#7F1D1D; border:1px solid #FCA5A5;}
.alert-info {background:#DBEAFE; color:#0C2340; border:1px solid #93C5FD;}
.validation-message {color:#EF4444; font-size:0.8rem; margin-top:4px; min-height:18px;}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>➕ Add Course</h1>
        <button class="close-btn" onclick="window.history.back();">✕</button>
    </div>

    <div id="alert" class="alert"></div>

    <form id="courseForm" novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="courseCode" class="required">Course Code</label>
                <input type="text" id="courseCode" name="course_code" placeholder="e.g., CS-1101" required>
                <div class="hint">Unique code for the course</div>
                <div id="courseCode-error" class="validation-message"></div>
            </div>
            <div class="form-group">
                <label for="courseName" class="required">Course Name</label>
                <input type="text" id="courseName" name="course_name" placeholder="e.g., Introduction to Programming" required>
                <div id="courseName-error" class="validation-message"></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="creditUnit" class="required">Credit Units</label>
                <input type="number" id="creditUnit" name="credit_unit" min="1" max="10" required>
                <div id="creditUnit-error" class="validation-message"></div>
            </div>
            <div class="form-group">
                <label for="teacher" class="required">Teacher Name</label>
                <select id="teacherName" name="teacherName" required>
                        <option value="">-- Select Teacher Name --</option>
                        <?php foreach($teacher as $t){?>
                        <option value="<?= $t['Teacher_ID']; ?>"><?= $t['Teacher_Name']; ?></option>
                        <?php }?>
                    </select>
                <div id="teacher-error" class="validation-message"></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="hasExam">Has Exam?</label>
                <select id="hasExam" name="has_exam">
                    <option value="1">Yes</option>
                    <option value="0" selected>No</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="window.history.back();">Cancel</button>
            <button type="submit" class="btn-submit" id="submitBtn">Add Course</button>
        </div>
    </form>
</div>

<script src="live-create-validation.js"></script>
<script>
const form = document.getElementById('courseForm');
const alertDiv = document.getElementById('alert');
const submitBtn = document.getElementById('submitBtn');
const inputs = {
    courseCode: document.getElementById('courseCode'),
    courseName: document.getElementById('courseName'),
    creditUnit: document.getElementById('creditUnit'),
    teacherName: document.getElementById('teacherName')
};
const liveValidator = window.SISLiveValidation.create();

function showAlert(message, type) {
    if (window.SISNotify) {
        window.SISNotify.show(message, type);
        return;
    }
    alertDiv.className = 'alert show alert-' + type;
    alertDiv.textContent = message;
    if(type !== 'info') setTimeout(()=>{alertDiv.classList.remove('show');}, 5000);
}

function setFieldMessage(input, errorId, message, isError) {
    const errorElement = document.getElementById(errorId);
    if (errorElement) {
        errorElement.textContent = message || '';
    }

    if (!input) return;

    input.classList.toggle('error', !!isError);
    if (isError) {
        input.classList.remove('success');
        return;
    }

    if ((input.value || '').trim() !== '') {
        input.classList.add('success');
    } else {
        input.classList.remove('success');
    }
}

inputs.courseCode?.addEventListener('input', function () {
    const value = this.value.toUpperCase();
    this.value = value;

    if (!value) {
        setFieldMessage(this, 'courseCode-error', '', false);
        return;
    }

    if (!/^[A-Z]{2,5}-\d{3,5}$/.test(value)) {
        setFieldMessage(this, 'courseCode-error', 'Course code format invalid (Example: CS-1101)', true);
        return;
    }

    setFieldMessage(this, 'courseCode-error', '', false);
});

inputs.courseName?.addEventListener('input', function () {
    const value = this.value.trim();

    if (!value) {
        setFieldMessage(this, 'courseName-error', '', false);
        return;
    }

    if (value.length < 3) {
        setFieldMessage(this, 'courseName-error', 'Course name must be at least 3 characters', true);
        return;
    }

    setFieldMessage(this, 'courseName-error', '', false);
});

liveValidator.bind({
    input: inputs.courseCode,
    errorElement: document.getElementById('courseCode-error'),
    context: 'course',
    field: 'course_code',
    normalize: value => value.toUpperCase().trim(),
    localGuard: value => /^[A-Z]{2,5}-\d{3,5}$/.test(value)
});

liveValidator.bind({
    input: inputs.courseName,
    errorElement: document.getElementById('courseName-error'),
    context: 'course',
    field: 'course_name',
    normalize: value => value.trim(),
    localGuard: value => value.length >= 3
});

form.addEventListener('submit', async (e)=>{
    e.preventDefault();

    const courseCode = (inputs.courseCode?.value || '').trim().toUpperCase();
    const courseName = (inputs.courseName?.value || '').trim();
    const creditUnit = Number(inputs.creditUnit?.value || 0);
    const teacherId = inputs.teacherName?.value || '';

    if (!courseCode || !courseName || !creditUnit || !teacherId) {
        showAlert('Please fill in all required fields.', 'error');
        return;
    }

    if (!/^[A-Z]{2,5}-\d{3,5}$/.test(courseCode)) {
        setFieldMessage(inputs.courseCode, 'courseCode-error', 'Course code format invalid (Example: CS-1101)', true);
        inputs.courseCode?.focus();
        showAlert('Please fix the course code format.', 'error');
        return;
    }

    if (courseName.length < 3) {
        setFieldMessage(inputs.courseName, 'courseName-error', 'Course name must be at least 3 characters', true);
        inputs.courseName?.focus();
        showAlert('Please fix the course name.', 'error');
        return;
    }

    if (creditUnit < 1 || creditUnit > 10) {
        setFieldMessage(inputs.creditUnit, 'creditUnit-error', 'Credit unit must be between 1 and 10', true);
        inputs.creditUnit?.focus();
        showAlert('Please fix the credit unit.', 'error');
        return;
    }

    const liveOk = await liveValidator.validateAll();
    if (!liveOk) {
        showAlert('Please fix fields that already exist before adding the course.', 'error');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Adding...';

    const formData = new FormData(form);
    const data = Object.fromEntries(formData);

    try {
        const response = await fetch('add_course.php',{
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify(data)
        });
        const result = await response.json();

        if(result.success){
            if (window.SISNotify) {
                window.SISNotify.flash(result.message || 'Course added successfully!', 'success');
            }
            window.location.href = 'admin_side.php#courses';
            return;
        }else{
            showAlert(result.message||'Failed to add course', 'error');
            if (result.field) {
                const fieldMap = {
                    course_code: ['courseCode', 'courseCode-error'],
                    course_name: ['courseName', 'courseName-error'],
                    credit_unit: ['creditUnit', 'creditUnit-error'],
                    teacherName: ['teacherName', 'teacher-error']
                };
                const fieldInfo = fieldMap[result.field];
                if (fieldInfo) {
                    const [fieldId, errorId] = fieldInfo;
                    const field = document.getElementById(fieldId);
                    setFieldMessage(field, errorId, result.message || 'Invalid field', true);
                    field?.focus();
                }
            }
            submitBtn.textContent='Add Course';
            submitBtn.disabled=false;
        }
    } catch(err){
        console.error(err);
        showAlert('Network error: '+err.message,'error');
        submitBtn.textContent='Add Course';
        submitBtn.disabled=false;
    }
});
</script>

<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>
