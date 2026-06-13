<?php
include "dbcon.php";
session_start();

$id = $_POST['id'] ?? 0;

// Fetch teacher data
$sql = "SELECT * FROM teacher WHERE Teacher_ID = ?";
$stmt = $con->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();
$stmt->close();

// Fetch all departments for dropdown
$departments = $_SESSION['allDepartment'] ?? [];
// Define allowed statuses
$statuses = ['active', 'on_leave', 'transferred', 'retired'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Update Teacher</title>
<style>
/* --- Keep your existing CSS --- */
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.container { background: white; border-radius: 12px; box-shadow: 0 20px 40px rgba(2, 6, 23, 0.25); width: 100%; max-width: 650px; padding: 2rem; }
.header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; border-bottom: 2px solid #2EAEBF; padding-bottom: 1rem; }
.header h1 { font-size: 1.75rem; color: #0f172a; font-weight: 700; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b; transition: color 0.3s; }
.close-btn:hover { color: #0f172a; }
.form-group { margin-bottom: 1.5rem; display: flex; flex-direction: column; }
label { font-weight: 600; color: #334155; margin-bottom: 0.5rem; font-size: 0.875rem; }
input, select { padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem; transition: border-color 0.3s, box-shadow 0.3s; }
input:focus, select:focus { outline: none; border-color: #2EAEBF; box-shadow: 0 0 0 3px rgba(46, 174, 191, 0.1); }
.form-actions { display: flex; gap: 1rem; margin-top: 2rem; }
button { padding: 0.75rem 1.5rem; border: none; border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; flex: 1; }
.btn-update { background: #2EAEBF; color: white; }
.btn-update:hover { background: #2592A6; box-shadow: 0 10px 15px rgba(46, 174, 191, 0.3); }
.btn-cancel { background: #f1f5f9; color: #475569; }
.btn-cancel:hover { background: #e2e8f0; }
.alert { padding: 1rem; border-radius: 6px; margin-bottom: 1rem; display: none; }
.alert.show { display: block; }
.alert-success { background: #D1FAE5; color: #065F46; border: 1px solid #6EE7B7; }
.alert-error { background: #FEE2E2; color: #7F1D1D; border: 1px solid #FCA5A5; }
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>✏️ Update Teacher</h1>
        <button class="close-btn" onclick="window.history.back();">✕</button>
    </div>

    <div id="alert" class="alert"></div>

    <form method="POST" action="update_teacher_data.php">
        <input type="hidden" name="teacherId" value="<?= $teacher['Teacher_ID']; ?>">

        <div class="form-group">
            <label>Teacher Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($teacher['Teacher_Name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Department</label>
            <select name="department" required>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['Department_ID']; ?>" <?= $dep['Department_ID'] == $teacher['Department_ID'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dep['Department_Name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($teacher['Phone']); ?>">
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($teacher['Email']); ?>">
        </div>

        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?= htmlspecialchars($teacher['Address']); ?>">
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $status; ?>" <?= $status == $teacher['Status'] ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('_', ' ', $status)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($teacher['Username']); ?>" required>
        </div>

         <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" value="<?= htmlspecialchars($teacher['Password']); ?>" readonly>
        </div>

        <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="window.history.back();">Cancel</button>
            <button type="submit" class="btn-update">Update</button>
        </div>
    </form>
</div>


<script src='inline-validation.js'></script>
</body>
</html>
