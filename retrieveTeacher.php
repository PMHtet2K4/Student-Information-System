<?php

    include "dbcon.php";

    header('Content-Type: application/json');
    session_start();

    if(!isset($_SESSION['teacherId'])){
    die("Error: No Teacher logged in.");
}

$teacherId = $_SESSION['teacherId'];

$sql1 = "Select Department.Department_Name
         FROM Teacher
         JOIN Department ON Teacher.Department_ID = Department.Department_ID
         WHERE Teacher_ID = ?";

$stmt1 = $con->prepare($sql1);
$stmt1->bind_param("s", $teacherId);
$stmt1->execute();
$result1 = $stmt1->get_result();

$depName = [];

while($row1 = $result1->fetch_assoc()){
    $depName[] = $row1;
}

$_SESSION['departmentName'] = $depName;

$subjectId = $_GET['Course_ID'] ?? 0;

$sql2 = "SELECT Student.Student_Code, Student.Student_Name
        FROM Student
        JOIN Enrollment On Student.Student_ID = Enrollment.Student_ID
        WHERE Course_ID = ?";

$stmt2 = $con->prepare($sql2);
$stmt2->bind_param("i", $subjectId);
$stmt2->execute();
$result2 = $stmt2->get_result();

$students = [];

while($row2 = $result2->fetch_assoc()){
    $students[] = [
        "roll" => $row['Student_Code'],
        "name" => $row['Student_Name']
    ];
}

echo json_encode($students);

header("Location: teacher_side.php");
exit();
?>