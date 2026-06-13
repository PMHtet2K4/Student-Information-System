<?php
    session_start();
    $department = $_SESSION['allDepartment'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Teacher</title>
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
            max-width: 650px;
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
        }

        label {
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }

        .required::after {
            content: " *";
            color: #EF4444;
        }

        input,
        select,
        textarea {
            padding: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #2EAEBF;
            box-shadow: 0 0 0 3px rgba(46, 174, 191, 0.1);
        }

        input.error,
        select.error,
        textarea.error {
            border-color: #EF4444;
        }

        input.success,
        select.success,
        textarea.success {
            border-color: #10B981;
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
        }

        .btn-cancel {
            background: #f1f5f9;
            color: #475569;
            flex: 1;
        }

        .btn-cancel:hover {
            background: #e2e8f0;
        }

        .btn-submit {
            background: #2EAEBF;
            color: white;
            flex: 1;
        }

        .btn-submit:hover {
            background: #2592A6;
            box-shadow: 0 10px 15px rgba(46, 174, 191, 0.3);
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👨‍🏫 Add Teacher</h1>
            <button class="close-btn" onclick="window.history.back();">✕</button>
        </div>

        <div id="alert" class="alert"></div>

        <form id="teacherForm">
            <div class="form-group">
                <label for="teacherName" class="required">Teacher Name</label>
                <input type="text" id="teacherName" name="teacherName" placeholder="Enter full name" required>
                <div id="teacherName-error" class="validation-message"></div>
            </div>

            <div class="form-group">
                <label for="department" class="required">Department</label>
                <select id="department" name="department" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach($department as $dp){?>
                    <option value="<?= $dp['Department_ID'];?>"><?= $dp['Department_Name'] ;?></option>
                    <?php }?>
                </select>
                <div id="department-error" class="validation-message"></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone" class="required">Phone</label>
                    <input type="text" id="phone" name="phone" placeholder="e.g., 09792216973" required>
                    <div id="phone-error" class="validation-message"></div>
                </div>
                <div class="form-group">
                    <label for="email" class="required">Email</label>
                    <input type="email" id="email" name="email" placeholder="teacher@example.com" required>
                    <div id="email-error" class="validation-message"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="address" class="required">Address</label>
                <textarea id="address" name="address" rows="3" placeholder="Enter address" required></textarea>
                <div id="address-error" class="validation-message"></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="username" class="required">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter username" required>
                    <div id="username-error" class="validation-message"></div>
                </div>
                <div class="form-group">
                    <label for="password" class="required">Password</label>
                    <input type="password" id="passwordd" name="passwordd" placeholder="Enter password" required>
                    <div id="passwordd-error" class="validation-message"></div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="window.history.back();">Cancel</button>
                <button type="submit" class="btn-submit" id="submitBtn" >Add Teacher</button>
            </div>
        </form>
    </div>

    <script src="live-create-validation.js"></script>
    <script>
        // Get DOM elements
        const form = document.getElementById('teacherForm');
        const alertDiv = document.getElementById('alert');
        const submitBtn = document.querySelector('.btn-submit');
        
        // Input elements
        const inputs = {
            teacherName: document.getElementById('teacherName'),
            department: document.getElementById('department'),
            phone: document.getElementById('phone'),
            email: document.getElementById('email'),
            address: document.getElementById('address'),
            username: document.getElementById('username'),
            passwordd: document.getElementById('passwordd')
        };

        const liveValidator = window.SISLiveValidation.create();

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

        liveValidator.bind({
            input: inputs.teacherName,
            errorElement: document.getElementById('teacherName-error'),
            context: 'teacher',
            field: 'teacher_name',
            normalize: value => value.trim(),
            localGuard: value => {
                const words = value.trim().split(/\s+/).filter(w => w.length > 0);
                return value.length >= 5 && words.length >= 2 && /^[a-zA-Z\s\.\-]+$/.test(value);
            }
        });

        liveValidator.bind({
            input: inputs.phone,
            errorElement: document.getElementById('phone-error'),
            context: 'teacher',
            field: 'phone',
            normalize: value => value.replace(/\D/g, ''),
            localGuard: value => /^09\d{9}$/.test(value)
        });

        liveValidator.bind({
            input: inputs.email,
            errorElement: document.getElementById('email-error'),
            context: 'teacher',
            field: 'email',
            normalize: value => value.toLowerCase().trim(),
            localGuard: value => /^[a-zA-Z0-9._%+-]+@gmail\.com$/.test(value)
        });

        liveValidator.bind({
            input: inputs.username,
            errorElement: document.getElementById('username-error'),
            context: 'teacher',
            field: 'username',
            normalize: value => value.trim(),
            localGuard: value => /^[a-zA-Z0-9_]{4,}$/.test(value)
        });


        // Student Name validation (at least 2 words)
        if (inputs.teacherName) {
            inputs.teacherName.addEventListener('input', function() {
                const name = this.value;
                const nameError = document.getElementById('teacherName-error');
                
                const words = name.trim().split(/\s+/).filter(w => w.length > 0);
                
                if (name.length < 5) {
                    nameError.textContent = 'Name must be at least 5 characters long';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else if (words.length < 2) {
                    nameError.textContent = 'Name must contain at least two words (e.g., Phyo Min)';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else if (!/^[a-zA-Z\s\.\-]+$/.test(name)) {
                    nameError.textContent = 'Name can only contain letters, spaces, dots, and hyphens';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    nameError.textContent = '';
                    this.classList.remove('error');
                    this.classList.add('success');
                }
            });
        }

        // Phone number validation
        if (inputs.phone) {
            inputs.phone.addEventListener('input', function() {
                let phone = this.value.replace(/\D/g, ''); // Remove non-digits
                
                // Limit to 11 digits
                if (phone.length > 11) {
                    phone = phone.slice(0, 11);
                }
                
                this.value = phone;
                
                const phoneError = document.getElementById('phone-error');
                
                if (phone && phone.length > 0) {
                    if (!phone.startsWith('09')) {
                        phoneError.textContent = 'Phone must start with 09';
                        this.classList.add('error');
                        this.classList.remove('success');
                    } else if (phone.length !== 11) {
                        phoneError.textContent = 'Phone number must be exactly 11 digits';
                        this.classList.add('error');
                        this.classList.remove('success');
                    } else {
                        phoneError.textContent = '';
                        this.classList.remove('error');
                        this.classList.add('success');
                    }
                } else {
                    phoneError.textContent = '';
                    this.classList.remove('error', 'success');
                }
            });
        }

        // Email validation
        if (inputs.email) {
            inputs.email.addEventListener('input', function() {
                const email = this.value.toLowerCase();
                const emailRegex = /^[a-zA-Z0-9._%+-]+@gmail\.com$/;
                const emailError = document.getElementById('email-error');
                
                if (email && email.length > 0) {
                    if (!emailRegex.test(email)) {
                        emailError.textContent = 'Email must be a valid @gmail.com address';
                        this.classList.add('error');
                        this.classList.remove('success');
                    } else {
                        emailError.textContent = '';
                        this.classList.remove('error');
                        this.classList.add('success');
                    }
                } else {
                    emailError.textContent = '';
                    this.classList.remove('error', 'success');
                }
            });
        }

        // Username validation
        if (inputs.username) {
            inputs.username.addEventListener('input', function() {
                const username = this.value;
                const usernameError = document.getElementById('username-error');
                
                if (username.length < 4) {
                    usernameError.textContent = 'Username must be at least 4 characters';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                    usernameError.textContent = 'Username can only contain letters, numbers, and underscores';
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    usernameError.textContent = '';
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
            
            // Check required fields
            let hasError = false;
            const required = [ 'teacherName', 'department', 'phone', 'email', 'address', 'username', 'passwordd'];
            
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
            
            const nameWords = inputs.teacherName.value.trim().split(/\s+/).filter(w => w.length > 0);
            if (nameWords.length < 2) {
                showAlert('Teacher name must contain at least two words', 'error');
                inputs.teacherName.classList.add('error');
                inputs.teacherName.focus();
                return;
            }
            
            if (inputs.phone.value) {
                if (!inputs.phone.value.startsWith('09') || inputs.phone.value.length !== 11) {
                    showAlert('Phone number must start with 09 and be exactly 11 digits', 'error');
                    inputs.phone.classList.add('error');
                    inputs.phone.focus();
                    return;
                }
            }
            
            if (inputs.email.value) {
                const emailRegex = /^[a-zA-Z0-9._%+-]+@gmail\.com$/;
                if (!emailRegex.test(inputs.email.value)) {
                    showAlert('Email must be a valid @gmail.com address', 'error');
                    inputs.email.classList.add('error');
                    inputs.email.focus();
                    return;
                }
            }
            
            if (!/^[a-zA-Z0-9_]{4,}$/.test(inputs.username.value)) {
                showAlert('Username must be at least 4 characters and contain only letters, numbers, and underscores', 'error');
                inputs.username.classList.add('error');
                inputs.username.focus();
                return;
            }

            const liveOk = await liveValidator.validateAll();
            if (!liveOk) {
                showAlert('Please fix fields that already exist before adding the teacher.', 'error');
                return;
            }

            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Adding...';
            submitBtn.disabled = true;
            
            // Get form data
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            
            showAlert('Adding teacher...', 'info');
            
            try {
                const response = await fetch('add_teacher.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (window.SISNotify) {
                        window.SISNotify.flash(result.message || 'Teacher added successfully!', 'success');
                    }
                    clearValidationStyles();
                    window.location.href = 'admin_side.php#teachers';
                } else {
                    showAlert(result.message || 'Failed to add teacher', 'error');
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                    
                    // Highlight the field that caused the error
                    if (result.field) {
                        const fieldMap = {
                            'teacherName': 'teacherName',
                            'department': 'department',
                            'phone': 'phone',
                            'email': 'email',
                            'address': 'address',
                            'username': 'username',
                            'passwordd': 'passwordd'
                        };
                        
                        const fieldId = fieldMap[result.field] || result.field;
                        const errorField = document.getElementById(fieldId);
                        if (errorField) {
                            errorField.classList.add('error');
                            errorField.focus();
                            
                            // Show specific error message
                            const errorDiv = document.getElementById(fieldId + '-error');
                            if (errorDiv) {
                                errorDiv.textContent = result.message;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Network error: ' + error.message, 'error');
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });
    </script>

<script src='sis-notify.js'></script>
<script src='inline-validation.js'></script>
</body>
</html>


