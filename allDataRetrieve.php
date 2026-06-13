<?php
    session_start();

    $isAdminLoggedIn =
        (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) ||
        !empty($_SESSION['admin_name']) ||
        !empty($_SESSION['name']);

    if (!$isAdminLoggedIn) {
        header("Location: login.html?login=required");
        exit();
    }

    $section = $_GET['section'] ?? "";
    include "dbcon.php";

    $sql1 = "Select count(DISTINCT Student_ID) as student_count FROM Student where Status = 'active' ";
    $result1 = $con->query($sql1);

    $totalStudent = 0;

    while($row1 = $result1->fetch_assoc()){
        $totalStudent = $row1;
    }

    $_SESSION['totalStudent'] = $totalStudent;

    $sql2 = "Select count(DISTINCT Teacher_ID) as teacher_count FROM Teacher";
    $result2 = $con->query($sql2);

    $totalTeacher = 0;

    while($row2 = $result2->fetch_assoc()){
        $totalTeacher = $row2;
    }

    $_SESSION['totalTeacher'] = $totalTeacher;

    $sql3 = "Select count(DISTINCT Department_ID) as department_count FROM Department";
    $result3 = $con->query($sql3);

    $totalDepartment = 0;

    while($row3 = $result3->fetch_assoc()){
        $totalDepartment = $row3;
    }

    $_SESSION['totalDepartment'] = $totalDepartment;

    $sql4 = "Select count(DISTINCT Course_ID) as course_count FROM Course";
    $result4 = $con->query($sql4);

    $totalCourse = 0;

    while($row4 = $result4->fetch_assoc()){
        $totalCourse = $row4;
    }

    $_SESSION['totalCourse'] = $totalCourse;

    $sql5 = "Select * from Student order by right(Student_Code,6)";
    $result5 = $con->query($sql5);

    $allStudent = [];

    while($row5 = $result5->fetch_assoc()){
        $allStudent[] = $row5;
    }

    $_SESSION['allStudent'] = $allStudent;

    $sql6 = "Select * from Teacher";
    $result6 = $con->query($sql6);

    $allTeacher = [];

    while($row6 = $result6->fetch_assoc()){
        $allTeacher[] = $row6;
    }

    $_SESSION['allTeacher'] = $allTeacher;
    
    $sql7 = "Select * from Department";
    $result7 = $con->query($sql7);

    $allDepartment = [];

    while($row7 = $result7->fetch_assoc()){
        $allDepartment[] = $row7;
    }

    $_SESSION['allDepartment'] = $allDepartment;

    $sql8 = "SELECT teacher.Teacher_ID, course.Course_ID, course.Course_Code, course.Course_Name, course.Credit_Unit, course.Has_Exam, teacher.Teacher_Name from course 
    join teacher on course.Teacher_ID=teacher.Teacher_ID ORDER by RIGHT(Course.Course_Code,4);";
    $result8 = $con->query($sql8);

    $allCourse = [];

    while($row8 = $result8->fetch_assoc()){
        $allCourse[] = $row8;
    }

    $_SESSION['allCourse'] = $allCourse;

    $sql9 = "SELECT course_assessment.Course_Assessment_ID, course.Course_Code,course_assessment.Assessment_Type_ID,assessment_type.Name,course_assessment.Assessment_Percentage
            from course_assessment 
            JOIN course on course_assessment.Course_ID= course.Course_ID
            JOIN assessment_type on assessment_type.Assessment_Type_ID=course_assessment.Assessment_Type_ID ORDER by RIGHT(Course.Course_Code,4)";

    $result9 = $con->query($sql9);

    $allAssessmentPlan = [];

    while($row9 = $result9->fetch_assoc()){
        $courseCode = $row9['Course_Code'];

    $allAssessmentPlan[$courseCode][] = [
        'Assessment_ID' => $row9['Assessment_Type_ID'],
        'Name' => $row9['Name'],
        'Assessment_Percentage' => $row9['Assessment_Percentage'],
        'Course_Assessment_ID'  =>$row9['Course_Assessment_ID']
    ];
    }

    $_SESSION['allAssessmentPlan'] = $allAssessmentPlan;

    $sql10 = "SELECT major.Name, student.Student_ID, student.Student_Code, student.Student_Name, course.Course_Code, enrollment.Academic_Year, enrollment.Year, enrollment.Batch, enrollment.Section, enrollment.Enrollment_ID
    FROM enrollment
    JOIN student ON student.Student_ID = enrollment.Student_ID
    JOIN major ON student.Major_ID = major.Major_ID
    JOIN course ON enrollment.Course_ID = course.Course_ID
    ORDER BY
        RIGHT(student.Student_Code, 6),
        enrollment.Academic_Year,
        CASE enrollment.Year
            WHEN 'First Year' THEN 1
            WHEN 'Second Year' THEN 2
            WHEN 'Third Year' THEN 3
            WHEN 'Fourth Year' THEN 4
            WHEN 'Fifth Year' THEN 5
            ELSE 99
        END,
        CASE enrollment.Batch
            WHEN 'First Semester' THEN 1
            WHEN 'Second Semester' THEN 2
            ELSE 99
        END,
        enrollment.Section,
        RIGHT(course.Course_Code, 4)";

    $result10 = $con->query($sql10);

    $allEnrollment = [];

while($row10 = $result10->fetch_assoc()){

    $studentCode  = $row10['Student_Code'];
    $groupKey = implode('|', [
        $studentCode,
        $row10['Academic_Year'],
        $row10['Year'],
        $row10['Batch'],
        $row10['Section']
    ]);

    if (!isset($allEnrollment[$groupKey])) {
        $allEnrollment[$groupKey]['info'] = [
            'Student_ID'    => $row10['Student_ID'],
            'Student_Code'  => $studentCode,
            'Student_Name'  => $row10['Student_Name'],
            'Academic_Year' => $row10['Academic_Year'],
            'Year'          => $row10['Year'],
            'Batch'         => $row10['Batch'],
            'Section'       => $row10['Section'],
            'Major'         => $row10['Name']
        ];
    }

    $allEnrollment[$groupKey]['courses'][] = [
        'Course_Code' => $row10['Course_Code'],
        'Enrollment_ID' => $row10['Enrollment_ID']
    ];
}

$_SESSION['allEnrollment'] = $allEnrollment;
// MARKS VIEW (NEW DB)
// enrollment.Assessment_Mark_ID -> assessment_mark -> course_assessment -> assessment_type
$sql_marks = "SELECT 
    s.Student_Code,
    s.Student_Name,
    c.Course_Code,
    at.Name AS Assessment_Type,
    ca.Assessment_Percentage,
    ca.Course_Assessment_ID,
    am.Assessment_Mark_ID,
    COALESCE(am.Score, 0) AS Score,
    e.Enrollment_ID
  FROM enrollment e
  JOIN student s ON s.Student_ID = e.Student_ID
  JOIN course c ON c.Course_ID = e.Course_ID
  JOIN course_assessment ca ON ca.Course_ID = c.Course_ID
  JOIN assessment_type at ON at.Assessment_Type_ID = ca.Assessment_Type_ID
  LEFT JOIN assessment_mark am 
         ON am.Course_Assessment_ID = ca.Course_Assessment_ID
        AND am.Enrollment_ID = e.Enrollment_ID
  ORDER BY RIGHT(c.Course_Code, 4), RIGHT(s.Student_Code, 6), at.Name";

$result_marks = $con->query($sql_marks);
$allMarks = [];
if($result_marks){
  while($rm = $result_marks->fetch_assoc()){
    $allMarks[] = $rm;
  }
}
$_SESSION['allMarks'] = $allMarks;
// =========================
// RESULTS (Final Mark, Grade, GPA, Overall GPA)
// =========================
function grade_from_mark($m) {
    if ($m >= 90) return "A+";
    if ($m >= 80) return "A";
    if ($m >= 75) return "A-";
    if ($m >= 70) return "B+";
    if ($m >= 65) return "B";
    if ($m >= 60) return "B-";
    if ($m >= 55) return "C+";
    if ($m >= 50) return "C";
    if ($m >= 40) return "D";
    return "F";
}

function grade_score($grade) {
    switch ($grade) {
        case "A+": return 4.00;
        case "A": return 4.00;
        case "A-": return 3.67;
        case "B+": return 3.33;
        case "B": return 3.00;
        case "B-": return 2.67;
        case "C+": return 2.33;
        case "C": return 2.00;
        case "D": return 1.00;
        default: return 0.00; // F
    }
}

$sql_results = "
SELECT
    s.Student_Code,
    s.Student_Name,
    c.Course_Code,
    c.Course_Name,
    c.Credit_Unit,
    r.Final_Mark
FROM enrollment e
JOIN student s ON s.Student_ID = e.Student_ID
JOIN course c ON c.Course_ID = e.Course_ID
JOIN assessment_mark am ON am.Enrollment_ID = e.Enrollment_ID
JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
LEFT JOIN result r ON r.Result_ID = am.Result_ID
GROUP BY s.Student_Code, c.Course_Code, c.Course_Name, c.Credit_Unit
ORDER BY RIGHT(s.Student_Code,6), RIGHT(c.Course_Code,4)";

$resR = $con->query($sql_results);
$resultsByStudent = [];

if ($resR) {
    while ($r = $resR->fetch_assoc()) {
        $stu = $r['Student_Code'];
        $name = $r['Student_Name'];
        $final = round(floatval($r['Final_Mark'] ?? 0), 2);

        $grade = grade_from_mark($final);
        $score = grade_score($grade);          // Grade Score (4.00 etc)
        $credit = floatval($r['Credit_Unit']);
        $grade_point = $score * $credit;        // Grade Point

        if (!isset($resultsByStudent[$stu])) {
            $resultsByStudent[$stu] = [
                'name' => $name,
                'courses' => [],
                'total_grade_point' => 0.0,
                'total_credit' => 0.0,
                'overall_gpa' => 0.0
            ];
        }

        $resultsByStudent[$stu]['courses'][] = [
            'Course_Code' => $r['Course_Code'],
            'Course_Name' => $r['Course_Name'],
            'Credit_Unit' => $credit,
            'Final_Mark' => $final,
            'Grade' => $grade,
            'Grade_Score' => $score,
            'Grade_Point' => round($grade_point, 2)
        ];

        $resultsByStudent[$stu]['total_grade_point'] += $grade_point;
        $resultsByStudent[$stu]['total_credit'] += $credit;
    }

    foreach ($resultsByStudent as $stu => $pack) {
        $sum_cu = floatval($pack['total_credit']);
        $overall = ($sum_cu > 0) ? ($pack['total_grade_point'] / $sum_cu) : 0.0;

        $resultsByStudent[$stu]['overall_gpa'] = number_format($overall, 2);
        $resultsByStudent[$stu]['total_grade_point'] = number_format($pack['total_grade_point'], 2);
    }
}

$allResults = [];
foreach ($resultsByStudent as $stu => $pack) {
    foreach ($pack['courses'] as $c) {
        $c['Student_Code'] = $stu;
        $c['Student_Name'] = $pack['name'];
        $c['Overall_GPA'] = $pack['overall_gpa'];
        $c['Total_Grade_Point'] = $pack['total_grade_point'];
        $allResults[] = $c;
    }
}

$_SESSION['resultsByStudent'] = $resultsByStudent;
$_SESSION['allResults'] = $allResults;

?>
