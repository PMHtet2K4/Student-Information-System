<?php
include "dbcon.php";
session_start();

$id = $_POST['id'];

$sql = "SELECT * FROM department WHERE Department_ID = ?";
$stmt = $con->prepare($sql);
$stmt->bind_param("i",$id);
$stmt->execute();
$result = $stmt->get_result();
$department = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Department</title>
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
        max-width: 500px;
        padding: 2rem;
    }

    h2 {
        font-size: 1.6rem;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid #2EAEBF;
        padding-bottom: 0.5rem;
        color: #0f172a;
    }

    .form-group {
        margin-bottom: 1.5rem;
        display: flex;
        flex-direction: column;
    }

    label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #334155;
        font-size: 0.9rem;
    }

    input {
        padding: 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.3s, box-shadow 0.3s;
    }

    input:focus {
        outline: none;
        border-color: #2EAEBF;
        box-shadow: 0 0 0 3px rgba(46, 174, 191, 0.1);
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    button {
        flex: 1;
        padding: 0.75rem;
        border: none;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-submit {
        background: #2EAEBF;
        color: white;
    }

    .btn-submit:hover {
        background: #2592A6;
        box-shadow: 0 10px 15px rgba(46, 174, 191, 0.3);
    }

    .btn-cancel {
        background: #f1f5f9;
        color: #475569;
    }

    .btn-cancel:hover {
        background: #e2e8f0;
    }
</style>
</head>
<body>

<div class="container">
    <h2>✏️ Edit Department</h2>

    <form method="POST" action="update_department_data.php">

        <input type="hidden" name="departmentId"
               value="<?= htmlspecialchars($department['Department_ID']); ?>">

        <div class="form-group">
            <label>Department Code</label>
            <input type="text" name="code"
                   value="<?= htmlspecialchars($department['Department_Code']); ?>" required>
        </div>

        <div class="form-group">
            <label>Department Name</label>
            <input type="text" name="name"
                   value="<?= htmlspecialchars($department['Department_Name']); ?>" required>
        </div>

        <div class="form-actions">
            <button type="button" class="btn-cancel"
                    onclick="window.history.back();">Cancel</button>

            <button type="submit" class="btn-submit">Update</button>
        </div>

    </form>
</div>


<script src='inline-validation.js'></script>
</body>
</html>
