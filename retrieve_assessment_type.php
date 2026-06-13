<?php
include "dbcon.php";
session_start();

$courses = $_SESSION['courses'] ?? [];

$assessment_type = [];

foreach ($courses as $course) {

    $courseID = $course['Course_ID'];

    $sql = "SELECT 
                at.Assessment_Type_ID,
                at.Name
            FROM Course_Assessment ca
            JOIN Assessment_Type at
                ON ca.Assessment_Type_ID = at.Assessment_Type_ID
            WHERE ca.Course_ID = ?";

    $stmt = $con->prepare($sql);
    $stmt->bind_param("i", $courseID);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $assessment_type[$courseID][] = $row;
    }
}

$_SESSION['assessment_name'] = $assessment_type;

header("Location: student.php");
exit();
?>
