<?php
include "dbcon.php";

$courseId = $_GET['Course_ID'] ?? 0;

// Step 1: Get latest academic year for this course
$sqlLatestYear = "SELECT MAX(Academic_Year) AS latest_year
                  FROM Enrollment
                  WHERE Course_ID = ?";
$stmtYear = $con->prepare($sqlLatestYear);
$stmtYear->bind_param("i", $courseId);
$stmtYear->execute();
$latestYear = $stmtYear->get_result()->fetch_assoc()['latest_year'];
$stmtYear->close();

$students = [];

if ($latestYear) {
    // Step 2: Get students enrolled in the course for latest academic year
    $sql = "SELECT s.Student_Code, s.Student_Name
            FROM Student s
            JOIN Enrollment e ON s.Student_ID = e.Student_ID
            WHERE e.Course_ID = ? AND e.Academic_Year = ?
            ORDER BY RIGHT(s.Student_Code, 6) ASC, s.Student_Code ASC";
    
    $stmt = $con->prepare($sql);
    $stmt->bind_param("is", $courseId, $latestYear);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $students[] = [
            "roll" => $row['Student_Code'],
            "name" => $row['Student_Name']
        ];
    }

    $stmt->close();
}

// Return JSON to frontend modal
echo json_encode($students);
?>
