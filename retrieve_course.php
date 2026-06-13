<?php
include "dbcon.php";
header('Content-Type: application/json');

session_start();

if(!isset($_SESSION['studentid'])){
    die("Error: No student logged in.");
}

$studentId = $_SESSION['studentid'];


$sql = "SELECT 
            Course.Course_ID,
            Course.Course_Name,
            Course.Credit_Unit,
            Enrollment.Academic_Year
        FROM Enrollment
        JOIN Course 
            ON Enrollment.Course_ID = Course.Course_ID
        WHERE Enrollment.Student_ID = ?
          AND Enrollment.Academic_Year = (
              SELECT MAX(e2.Academic_Year)
              FROM Enrollment e2
              WHERE e2.Student_ID = Enrollment.Student_ID
          )
        ORDER BY RIGHT(Course.Course_Code,4)";

$stmt = $con->prepare($sql);
$stmt->bind_param("s", $studentId);
$stmt->execute();
$result = $stmt->get_result();

$courses = [];

while($row = $result->fetch_assoc()){
    $courses[] = $row;
}

$_SESSION['courses'] = $courses;


$sql1 = "SELECT 
            Course.Course_ID,
            Course.Course_Code,
            Course_Assessment.Assessment_Type_ID,
            Course_Assessment.Assessment_Percentage
        FROM Student
        JOIN Enrollment 
            ON Student.Student_ID = Enrollment.Student_ID
        JOIN Course 
            ON Enrollment.Course_ID = Course.Course_ID
        JOIN Course_Assessment 
            ON Course.Course_ID = Course_Assessment.Course_ID 
        WHERE Student.Student_ID = ? ORDER by RIGHT(Course.Course_Code,4)";

$stmt1 = $con->prepare($sql1);
$stmt1->bind_param("s", $studentId);
$stmt1->execute();
$result1 = $stmt1->get_result();

$assessment = [];

while($row1 = $result1->fetch_assoc()){
    $assessment[] = $row1;
}

$_SESSION['assessment_percentage'] = $assessment;

$sqlT = "
SELECT COUNT(DISTINCT t.Teacher_ID) AS teacher_count
FROM Enrollment e
JOIN Course c
    ON e.Course_ID = c.Course_ID
JOIN Teacher t
    ON c.Teacher_ID = t.Teacher_ID
JOIN (
    SELECT 
        e1.Student_ID,
        e1.Academic_Year,
        e1.Year,
        e1.Batch
    FROM Enrollment e1
    WHERE e1.Student_ID = ?
    ORDER BY 
        CAST(LEFT(e1.Academic_Year, 4) AS UNSIGNED) DESC,
        CASE e1.Year
            WHEN 'First Year' THEN 1
            WHEN 'Second Year' THEN 2
            WHEN 'Third Year' THEN 3
            WHEN 'Fourth Year' THEN 4
            WHEN 'Fifth Year' THEN 5
            ELSE 0
        END DESC,
        CASE e1.Batch
            WHEN 'First Semester' THEN 1
            WHEN 'Second Semester' THEN 2
            ELSE 0
        END DESC
    LIMIT 1
) latest
    ON e.Student_ID = latest.Student_ID
   AND e.Academic_Year = latest.Academic_Year
   AND e.Year = latest.Year
   AND e.Batch = latest.Batch
WHERE e.Student_ID = ?
";

$stmtT = $con->prepare($sqlT);
$stmtT->bind_param("ss", $studentId, $studentId);
$stmtT->execute();
$resultT = $stmtT->get_result();

$teacherCount = 0;
while($rowT = $resultT->fetch_assoc()){
    $teacherCount = $rowT['teacher_count'];
}
$_SESSION['teacherCount'] = $teacherCount;

$sqlDep = "SELECT count(DISTINCT Department.Department_ID) as department_count 
        from department";
$resultDep = $con->query($sqlDep);

$depCount = 0;

while($rowDep = $resultDep->fetch_assoc()){
    $depCount = $rowDep['department_count'];
}

$_SESSION['depCount'] = $depCount;

$sqlTeach = "
SELECT DISTINCT
    t.Teacher_Name,
    t.Phone,
    t.Email,
    c.Course_Name,
    d.Department_Name,
    e.Academic_Year,
    e.Year,
    e.Batch
FROM Enrollment e
JOIN Course c
    ON e.Course_ID = c.Course_ID
JOIN Teacher t
    ON c.Teacher_ID = t.Teacher_ID
JOIN Department d
    ON t.Department_ID = d.Department_ID
JOIN (
    SELECT 
        e1.Student_ID,
        e1.Academic_Year,
        e1.Year,
        e1.Batch
    FROM Enrollment e1
    WHERE e1.Student_ID = ?
    ORDER BY 
        CAST(LEFT(e1.Academic_Year, 4) AS UNSIGNED) DESC,
        CASE e1.Year
            WHEN 'First Year' THEN 1
            WHEN 'Second Year' THEN 2
            WHEN 'Third Year' THEN 3
            WHEN 'Fourth Year' THEN 4
            WHEN 'Fifth Year' THEN 5
            ELSE 0
        END DESC,
        CASE e1.Batch
            WHEN 'First Semester' THEN 1
            WHEN 'Second Semester' THEN 2
            ELSE 0
        END DESC
    LIMIT 1
) latest
    ON e.Student_ID = latest.Student_ID
   AND e.Academic_Year = latest.Academic_Year
   AND e.Year = latest.Year
   AND e.Batch = latest.Batch
WHERE e.Student_ID = ?
ORDER BY c.Course_Name
";

$stmtTeach = $con->prepare($sqlTeach);
$stmtTeach->bind_param("ss", $studentId, $studentId);
$stmtTeach->execute();
$resultTeach = $stmtTeach->get_result();

$retrieveTeacher = [];

while($rowTeach = $resultTeach->fetch_assoc()){
    $retrieveTeacher[] = $rowTeach;
}

$_SESSION['retrieveTeacher'] = $retrieveTeacher;

$departmentsql = "select * from department";
$resultDepartment = $con->query($departmentsql);

$department = [];

while($rowDepartment = $resultDepartment->fetch_assoc()){
    $department[] = $rowDepartment;
}

$_SESSION['department'] = $department;

$resultsql = "
SELECT DISTINCT
    e.Academic_Year,
    e.Year,
    e.Batch,
    c.Course_Name,
    c.Course_Code,
    c.Credit_Unit,
    re.Grade,
    re.Grade_Score,
    re.Grade_Point
FROM Enrollment e
JOIN Course c 
    ON c.Course_ID = e.Course_ID
JOIN Assessment_Mark am 
    ON am.Enrollment_ID = e.Enrollment_ID
JOIN Result re 
    ON re.Result_ID = am.Result_ID
JOIN (
    SELECT 
        e1.Student_ID,
        e1.Academic_Year,
        e1.Year,
        e1.Batch
    FROM Enrollment e1
    WHERE e1.Student_ID = ?
    ORDER BY 
        CAST(LEFT(e1.Academic_Year, 4) AS UNSIGNED) DESC,
        CASE e1.Year
            WHEN 'First Year' THEN 1
            WHEN 'Second Year' THEN 2
            WHEN 'Third Year' THEN 3
            WHEN 'Fourth Year' THEN 4
            WHEN 'Fifth Year' THEN 5
            ELSE 0
        END DESC,
        CASE e1.Batch
            WHEN 'First Semester' THEN 1
            WHEN 'Second Semester' THEN 2
            ELSE 0
        END DESC
    LIMIT 1
) latest
    ON e.Student_ID = latest.Student_ID
   AND e.Academic_Year = latest.Academic_Year
   AND e.Year = latest.Year
   AND e.Batch = latest.Batch
WHERE e.Student_ID = ?
ORDER BY RIGHT(c.Course_Code,4)
";
$stmtResult = $con->prepare($resultsql);
$stmtResult->bind_param("ss", $studentId, $studentId);
$stmtResult->execute();
$resultt = $stmtResult->get_result();

function convertBatch($batch){
    if($batch == "First Semester") return "I";
    if($batch == "Second Semester") return "II";
    return $batch;
}

$result = [];

while($rowResult = $resultt->fetch_assoc()){
    $rowResult['Batch'] = convertBatch($rowResult['Batch']);
    $rowResult['Grade_Point'] = number_format((float)$rowResult['Grade_Point'], 2, '.', '');
    $rowResult['Grade_Score'] = number_format((float)$rowResult['Grade_Score'], 2, '.', '');
    $result[] = $rowResult;
}

$_SESSION['result'] = $result;

header("Location: retrieve_assessment_type.php");
exit();
?>