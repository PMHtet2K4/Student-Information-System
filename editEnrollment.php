<?php
if(isset($_POST['id'])):
    include "dbcon.php";
    session_start();

    $id = $_POST['id'];

    $sql = "SELECT en.Enrollment_ID, en.Student_ID, en.Course_ID, en.Academic_Year, en.Year, en.Batch, en.Section,
            st.Student_Code, st.Student_Name, cs.Course_ID, cs.Course_Code
            from enrollment en 
            JOIN student st ON st.Student_ID=en.Student_ID
            JOIN course cs ON cs.Course_ID=en.Course_ID
            WHERE en.Enrollment_ID= ?";

    $stmt = $con->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $enrollment = $result->fetch_assoc();

    if($enrollment):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Enrollment</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(2, 6, 23, 0.25);
            width: 100%;
            max-width: 700px;
            padding: 2rem;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            border-bottom: 2px solid #2EAEBF;
            padding-bottom: 1rem;
        }

        .header h1 {
            font-size: 1.75rem;
            color: #0f172a;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #64748b;
            transition: color 0.3s;
        }

        .close-btn:hover {
            color: #0f172a;
        }

        .form-group {
            margin-bottom: 1.5rem;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        label {
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .required::after {
            content: " *";
            color: #EF4444;
        }

        .hint {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 4px;
        }

        input, select, textarea {
            padding: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s, box-shadow 0.3s, background-color 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #2EAEBF;
            box-shadow: 0 0 0 3px rgba(46, 174, 191, 0.1);
        }

        input[readonly] {
            background-color: #f1f5f9;
            cursor: not-allowed;
            border-color: #cbd5e1;
            color: #475569;
        }

        input.error, select.error, textarea.error {
            border-color: #EF4444;
        }

        input.success, select.success, textarea.success {
            border-color: #10B981;
        }

        .student-info {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid #2EAEBF;
        }

        .student-info h3 {
            color: #0f172a;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-item .label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 4px;
        }

        .info-item .value {
            font-weight: 600;
            color: #0f172a;
            font-size: 1rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: space-between;
        }

        button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-cancel {
            background: #f1f5f9;
            color: #475569;
            flex: 1;
        }

        .btn-cancel:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .btn-submit {
            background: #2EAEBF;
            color: white;
            flex: 1;
        }

        .btn-submit:hover {
            background: #2592A6;
            box-shadow: 0 10px 15px rgba(46, 174, 191, 0.3);
            transform: translateY(-2px);
        }

        .btn-submit:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #6EE7B7;
        }

        .alert-error {
            background: #FEE2E2;
            color: #7F1D1D;
            border: 1px solid #FCA5A5;
        }

        .alert-info {
            background: #DBEAFE;
            color: #0C2340;
            border: 1px solid #93C5FD;
        }

        .validation-message {
            color: #EF4444;
            font-size: 0.8rem;
            margin-top: 4px;
            min-height: 18px;
        }

        .academic-badge {
            display: inline-block;
            background: #2EAEBF;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                📝 Edit Enrollment 
                
            </h1>
            <button class="close-btn" onclick="window.history.back();">✕</button>
        </div>

        <div id="alert" class="alert"></div>

        <form method="POST" action="update_enrollment_data.php" id="enrollmentForm" novalidate>
            <input type="hidden" name="enrollmentId" value="<?= htmlspecialchars($enrollment['Enrollment_ID']); ?>">
            <input type="hidden" name="courseId" value="<?= htmlspecialchars($enrollment['Course_ID']); ?>">

            <!-- Student Information (Read-only) -->
            <div class="student-info">
                <h3>👤 Student Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">Roll Number</span>
                        <span class="value"><?= htmlspecialchars($enrollment['Student_Code']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Student Name</span>
                        <span class="value"><?= htmlspecialchars($enrollment['Student_Name']); ?></span>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="acaYear" class="required">Academic Year</label>
                    <input type="text" id="acaYear" name="acaYear" 
                           value="<?= htmlspecialchars($enrollment['Academic_Year']); ?>" 
                           placeholder="e.g., 2025-2026" required>
                    <div class="hint">Format: YYYY-YYYY (e.g., 2025-2026)</div>
                    <div id="acaYear-error" class="validation-message"></div>
                </div>

                <div class="form-group">
                    <label for="year" class="required">Year</label>
                    <select id="year" name="year" required>
                        <option value="">-- Select Year --</option>
                        <option value="First Year" <?= ($enrollment['Year'] == 'First Year') ? 'selected' : ''; ?>>First Year</option>
                        <option value="Second Year" <?= ($enrollment['Year'] == 'Second Year') ? 'selected' : ''; ?>>Second Year</option>
                        <option value="Third Year" <?= ($enrollment['Year'] == 'Third Year') ? 'selected' : ''; ?>>Third Year</option>
                        <option value="Fourth Year" <?= ($enrollment['Year'] == 'Fourth Year') ? 'selected' : ''; ?>>Fourth Year</option>
                        <option value="Fifth Year" <?= ($enrollment['Year'] == 'Fifth Year') ? 'selected' : ''; ?>>Fifth Year</option>
                    </select>
                    <div id="year-error" class="validation-message"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="batch" class="required">Batch</label>
                    <select id="batch" name="batch" required>
                        <option value="">-- Select Batch --</option>
                        <option value="First Semester" <?= ($enrollment['Batch'] == 'First Semester') ? 'selected' : ''; ?>>First Semester</option>
                        <option value="Second Semester" <?= ($enrollment['Batch'] == 'Second Semester') ? 'selected' : ''; ?>>Second Semester</option>
                    </select>
                    <div id="batch-error" class="validation-message"></div>
                </div>

                <div class="form-group">
                    <label for="section" class="required">Section</label>
                    <select id="section" name="section" required>
                        <option value="">-- Select Section --</option>
                        <option value="A" <?= ($enrollment['Section'] == 'A') ? 'selected' : ''; ?>>Section A</option>
                        <option value="B" <?= ($enrollment['Section'] == 'B') ? 'selected' : ''; ?>>Section B</option>                        
                        <option value="-" <?= ($enrollment['Section'] == '-') ? 'selected' : ''; ?>>-</option>
                    </select>
                    <div id="section-error" class="validation-message"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="courseCode" class="required">Course Code</label>
                <select id="courseCode" name="courseCode" required>
                    <option value="">-- Select Course --</option>
                    <?php
                    // Fetch all courses for dropdown
                    $courses_sql = "SELECT Course_ID, Course_Code, Course_Name FROM course ORDER BY Course_Code";
                    $courses_result = $con->query($courses_sql);
                    while($course = $courses_result->fetch_assoc()) {
                        $selected = ($course['Course_ID'] == $enrollment['Course_ID']) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($course['Course_Code']) . '" ' . $selected . '>' 
                            . htmlspecialchars($course['Course_Code']) . ' - ' . htmlspecialchars($course['Course_Name']) 
                            . '</option>';
                    }
                    ?>
                </select>

                
                <div id="courseCode-error" class="validation-message"></div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="window.history.back();">
                    <span>✕</span> Cancel
                </button>
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span>💾</span> Update Enrollment
                </button>
            </div>
        </form>
    </div>

    <script>
        // Get DOM elements
        const form = document.getElementById('enrollmentForm');
        const alertDiv = document.getElementById('alert');
        const submitBtn = document.getElementById('submitBtn');
        
        // Input elements
        const inputs = {
            acaYear: document.getElementById('acaYear'),
            year: document.getElementById('year'),
            batch: document.getElementById('batch'),
            section: document.getElementById('section'),
            courseCode: document.getElementById('courseCode')
        };

        // Show alert function
        function showAlert(message, type) {
            if (window.SISNotify) {
                window.SISNotify.show(message, type);
                return;
            }
            alertDiv.className = 'alert show alert-' + type;
            alertDiv.textContent = message;
            
            // Auto hide after 5 seconds for non-info messages
            if (type !== 'info') {
                setTimeout(() => {
                    alertDiv.classList.remove('show');
                }, 5000);
            }
        }

        // Clear all validation styles
        function clearValidationStyles() {
            Object.values(inputs).forEach(input => {
                if (input) {
                    input.classList.remove('error', 'success');
                }
            });
            
            // Clear all error messages
            document.querySelectorAll('.validation-message').forEach(el => {
                el.textContent = '';
            });
        }

        // Academic Year validation
        if (inputs.acaYear) {
            inputs.acaYear.addEventListener('input', function() {
                const year = this.value;
                const yearRegex = /^\d{4}-\d{4}$/;
                const yearError = document.getElementById('acaYear-error');
                
                if (!year) {
                    yearError.textContent = 'Academic year is required';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else if (!yearRegex.test(year)) {
                    yearError.textContent = 'Academic year must be in format: YYYY-YYYY (e.g., 2025-2026)';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    const startYear = parseInt(year.substring(0, 4));
                    const endYear = parseInt(year.substring(5, 9));
                    
                    if (endYear !== startYear + 1) {
                        yearError.textContent = 'End year must be exactly one year after start year';
                        this.classList.add('error');
                        this.classList.remove('success');
                    } else {
                        yearError.textContent = '';
                        this.classList.remove('error');
                        this.classList.add('success');
                    }
                }
            });
        }

        // Year validation
        if (inputs.year) {
            inputs.year.addEventListener('change', function() {
                const yearError = document.getElementById('year-error');
                
                if (!this.value) {
                    yearError.textContent = 'Please select a year';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    yearError.textContent = '';
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });
        }

        // Batch validation
        if (inputs.batch) {
            inputs.batch.addEventListener('change', function() {
                const batchError = document.getElementById('batch-error');
                
                if (!this.value) {
                    batchError.textContent = 'Please select a batch';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    batchError.textContent = '';
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });
        }

        // Section validation
        if (inputs.section) {
            inputs.section.addEventListener('change', function() {
                const sectionError = document.getElementById('section-error');
                
                if (!this.value) {
                    sectionError.textContent = 'Please select a section';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    sectionError.textContent = '';
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });
        }

        // Course Code validation
        if (inputs.courseCode) {
            inputs.courseCode.addEventListener('change', function() {
                const courseError = document.getElementById('courseCode-error');
                
                if (!this.value) {
                    courseError.textContent = 'Please select a course';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    courseError.textContent = '';
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });
        }

        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Clear previous alerts
            alertDiv.classList.remove('show');
            
            // Check all required fields
            let hasError = false;
            const required = ['acaYear', 'year', 'batch', 'section', 'courseCode'];
            
            required.forEach(field => {
                const input = inputs[field];
                if (input && !input.value) {
                    const errorDiv = document.getElementById(field + '-error');
                    if (errorDiv) {
                        errorDiv.textContent = 'This field is required';
                    }
                    input.classList.add('error');
                    hasError = true;
                }
            });
            
            if (hasError) {
                showAlert('Please fill in all required fields', 'error');
                return;
            }
            
            // Validate Academic Year format
            const yearRegex = /^\d{4}-\d{4}$/;
            if (!yearRegex.test(inputs.acaYear.value)) {
                showAlert('Academic year must be in format: YYYY-YYYY', 'error');
                inputs.acaYear.classList.add('error');
                inputs.acaYear.focus();
                return;
            }
            
            // Validate year progression
            const startYear = parseInt(inputs.acaYear.value.substring(0, 4));
            const endYear = parseInt(inputs.acaYear.value.substring(5, 9));
            
            if (endYear !== startYear + 1) {
                showAlert('End year must be exactly one year after start year', 'error');
                inputs.acaYear.classList.add('error');
                inputs.acaYear.focus();
                return;
            }
            
            // Disable submit button and show loading state
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Updating...';
            submitBtn.disabled = true;
            
            showAlert('Updating enrollment record...', 'info');
            
            // Submit the form
            try {
                // Using traditional form submission since it's a POST form
                // You can keep this as is, or convert to fetch API if needed
                form.submit();
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error submitting form: ' + error.message, 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // Add real-time validation on page load for pre-filled values
        window.addEventListener('load', function() {
            // Trigger validation for pre-filled values
            if (inputs.acaYear && inputs.acaYear.value) {
                const event = new Event('input');
                inputs.acaYear.dispatchEvent(event);
            }
            
            if (inputs.year && inputs.year.value) {
                inputs.year.classList.add('success');
            }
            
            if (inputs.batch && inputs.batch.value) {
                inputs.batch.classList.add('success');
            }
            
            if (inputs.section && inputs.section.value) {
                inputs.section.classList.add('success');
            }
            
            if (inputs.courseCode && inputs.courseCode.value) {
                inputs.courseCode.classList.add('success');
            }
        });
    </script>

<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>
<?php
    endif;
endif;
?>
