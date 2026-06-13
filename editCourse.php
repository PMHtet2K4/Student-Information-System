<?php
include "dbcon.php";
session_start();

$id = $_POST['id'] ?? 0;

$sql = "SELECT course.Course_ID, course.Course_Code, course.Course_Name, 
               course.Credit_Unit, course.Has_Exam, teacher.Teacher_Name
        FROM course 
        JOIN teacher ON course.Teacher_ID = teacher.Teacher_ID 
        WHERE Course_ID = ?";

$stmt = $con->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();

if(!$course){
    echo "Course not found.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Course</title>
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
        max-width: 550px;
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

    input, select {
        padding: 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.3s, box-shadow 0.3s;
    }

    input:focus, select:focus {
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
    <h2>✏️ Edit Course</h2>

    <form method="POST" action="update_course_data.php">

        <input type="hidden" name="courseId"
               value="<?= htmlspecialchars($course['Course_ID']); ?>">

        <div class="form-group">
            <label>Course Code</label>
            <input type="text" name="code"
                   value="<?= htmlspecialchars($course['Course_Code']); ?>" required>
        </div>

        <div class="form-group">
            <label>Course Name</label>
            <input type="text" name="name"
                   value="<?= htmlspecialchars($course['Course_Name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Credit Unit</label>
            <input type="number" name="credit" min="1"
                   value="<?= htmlspecialchars($course['Credit_Unit']); ?>" required>
        </div>

        <div class="form-group">
            <label>Teacher Name</label>
            <input type="text" name="teacherName"
                   value="<?= htmlspecialchars($course['Teacher_Name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Has Exam?</label>
            <select name="hasExam" required>
                <option value="1" <?= $course['Has_Exam'] == 1 ? 'selected' : ''; ?>>Yes</option>
                <option value="0" <?= $course['Has_Exam'] == 0 ? 'selected' : ''; ?>>No</option>
            </select>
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
