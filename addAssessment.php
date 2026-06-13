<?php
session_start();
include "dbcon.php";
$course = $_SESSION['allCourse'] ?? [];
$sql7 = "SELECT * FROM assessment_type";
$result7 = $con->query($sql7);
$ass = [];
while($row7 = $result7->fetch_assoc()){
    $ass[] = $row7;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Assessment</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.container{background:white;border-radius:12px;box-shadow:0 20px 40px rgba(2,6,23,0.25);width:100%;max-width:600px;padding:2rem;}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;border-bottom:2px solid #2EAEBF;padding-bottom:1rem;}
.header h1{font-size:1.5rem;color:#0f172a;}
.form-group{margin-bottom:1.5rem;display:flex;flex-direction:column;}
label{font-weight:600;margin-bottom:0.5rem;}
input,select{padding:0.75rem;border:1px solid #cbd5e1;border-radius:6px;}
input.error,select.error{border-color:#ef4444;}
input.success,select.success{border-color:#10b981;}
.validation-message{color:#ef4444;font-size:.8rem;min-height:18px;margin-top:4px;}
.form-actions{display:flex;gap:1rem;margin-top:2rem;}
.btn-submit{background:#2EAEBF;color:white;flex:1;}
.btn-cancel{background:#f1f5f9;color:#475569;flex:1;}
button{padding:0.75rem;border:none;border-radius:6px;cursor:pointer;}
</style>
</head>
<body>

<div class="container">
<div class="header">
<h1>➕ Add Assessment</h1>
<button onclick="window.history.back();">✕</button>
</div>

<form id="assessmentForm" action="insertAssessmentPlan.php" method="POST">

<div class="form-group">
<label class="required">Course Code</label>
<select id="courseCode" name="course_code" required>
<option value="">-- Select Course --</option>
<?php foreach($course as $c){ ?>
<option value="<?= $c['Course_Code']; ?>"><?= $c['Course_Code']; ?> - <?= $c['Course_Name']; ?></option>
<?php } ?>
</select>
<div id="courseCode-error" class="validation-message"></div>
</div>

<div class="form-group">
<label class="required">Assessment Plan</label>
<input type="number" id="assCount" min="1" max="10" required placeholder="e.g., 3">
</div>

<div id="assContainer"></div>

<div class="form-actions">
<button type="button" class="btn-cancel" onclick="window.history.back();">Cancel</button>
<button type="submit" class="btn-submit">Add Assessment</button>
</div>

</form>
</div>

<script src="live-create-validation.js"></script>
<script>
const assessmentForm = document.getElementById('assessmentForm');
const courseCode = document.getElementById('courseCode');
const assCount = document.getElementById('assCount');
const assContainer = document.getElementById('assContainer');
const assessmentTypes = <?php echo json_encode(array_map(fn($a) => ['id'=>$a['Assessment_Type_ID'],'name'=>$a['Name']], $ass)); ?>;
const assessmentValidator = window.SISLiveValidation.create();

function showAssessmentNotice(message, type = 'error') {
    if (window.SISNotify) {
        window.SISNotify.show(message, type);
        return;
    }
    alert(message);
}

function setAssessmentFieldState(input, errorElement, message, isError) {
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

function getAssessmentTypeSelects() {
    return Array.from(document.querySelectorAll('select[name="ass_type[]"]'));
}

function isDuplicateAssessmentSelect(targetSelect) {
    if (!targetSelect || !targetSelect.value) {
        return false;
    }

    return getAssessmentTypeSelects().filter((select) => select.value === targetSelect.value).length > 1;
}

function syncAssessmentTypeConflicts() {
    const counts = new Map();
    getAssessmentTypeSelects().forEach((select) => {
        const value = select.value;
        if (!value) return;
        counts.set(value, (counts.get(value) || 0) + 1);
    });

    getAssessmentTypeSelects().forEach((select) => {
        const errorElement = select.parentElement.querySelector('.validation-message');
        const value = select.value;

        if (!value) {
            setAssessmentFieldState(select, errorElement, '', false);
            return;
        }

        if (!courseCode.value) {
            setAssessmentFieldState(select, errorElement, '', false);
            return;
        }

        if ((counts.get(value) || 0) > 1) {
            setAssessmentFieldState(select, errorElement, 'Assessment type already selected in this form.', true);
            return;
        }

        if (select._liveValidationConfig) {
            assessmentValidator.runCheck(select._liveValidationConfig);
        } else {
            setAssessmentFieldState(select, errorElement, '', false);
        }
    });
}

function bindAssessmentTypeValidation(select, errorElement) {
    const config = assessmentValidator.bind({
        input: select,
        errorElement,
        context: 'assessment_plan',
        field: 'assessment_type',
        debounceMs: 0,
        localGuard: () => !!courseCode.value && !isDuplicateAssessmentSelect(select),
        getParams: () => ({ course_code: courseCode.value })
    });

    select._liveValidationConfig = config;
    select.addEventListener('change', syncAssessmentTypeConflicts);
}

assCount.addEventListener('input', function() {
    const count = parseInt(this.value) || 0;
    assContainer.innerHTML = '';
    for(let i=1;i<=count;i++){
        const div = document.createElement('div');
        div.className='form-group';
        let optionsHTML='<option value="">-- Select Assessment Type --</option>';
        assessmentTypes.forEach(a=>{
            optionsHTML+=`<option value="${a.id}">${a.name}</option>`;
        });
        div.innerHTML=`<label class="required">Assessment Type ${i}</label>
<select name="ass_type[]" required>${optionsHTML}</select>
<div class="validation-message"></div>
<label class="required">Percentage ${i}</label>
<input type="number" name="ass_percentage[]" required min="1" max="100" placeholder="e.g., 20">`;
        assContainer.appendChild(div);
        const select = div.querySelector('select[name="ass_type[]"]');
        const errorElement = div.querySelector('.validation-message');
        bindAssessmentTypeValidation(select, errorElement);
    }

    syncAssessmentTypeConflicts();
});

courseCode.addEventListener('change', function () {
    document.getElementById('courseCode-error').textContent = '';
    syncAssessmentTypeConflicts();
});

assessmentForm.addEventListener('submit', async function (e) {
    e.preventDefault();

    if (!assessmentForm.reportValidity()) {
        return;
    }

    syncAssessmentTypeConflicts();
    const hasLocalConflict = getAssessmentTypeSelects().some((select) => {
        const errorElement = select.parentElement.querySelector('.validation-message');
        return !!(errorElement && errorElement.textContent);
    });

    if (hasLocalConflict) {
        showAssessmentNotice('Please fix duplicated or existing assessment types before adding the assessment plan.', 'error');
        return;
    }

    const liveOk = await assessmentValidator.validateAll();
    if (!liveOk) {
        showAssessmentNotice('Please fix duplicated or existing assessment types before adding the assessment plan.', 'error');
        return;
    }

    assessmentForm.submit();
});
</script>


<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>
