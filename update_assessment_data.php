<?php
include "dbcon.php";
session_start();
require_once "notify_helpers.php";

if(isset($_POST['courseAssessmentId'])) {

    $courseAssessmentId = $_POST['courseAssessmentId'];
    $assessmentTypeId   = $_POST['assessmentTypeId'];
    $courseCode         = $_POST['code'];
    $assessmentName     = $_POST['assType'];
    $percentage         = $_POST['percentage'];

    $courseSql = "SELECT Course_ID FROM course WHERE Course_Code = ?";
    $stmt = $con->prepare($courseSql);
    $stmt->bind_param("s", $courseCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();

    if(!$course){
        sis_notice_redirect('error', "Course code doesn't exist!", 'admin_side.php#assessment');
    }

    $courseId = $course['Course_ID'];

    $con->begin_transaction();

    try {

        $sql1 = "UPDATE assessment_type 
                 SET Name = ? 
                 WHERE Assessment_Type_ID = ?";

        $stmt1 = $con->prepare($sql1);
        $stmt1->bind_param("si", $assessmentName, $assessmentTypeId);
        $stmt1->execute();

        $sql2 = "UPDATE course_assessment 
                 SET Course_ID = ?, 
                     Assessment_Percentage = ?, 
                     Assessment_Type_ID = ?
                 WHERE Course_Assessment_ID = ?";

        $stmt2 = $con->prepare($sql2);
        $stmt2->bind_param("iiii", 
            $courseId, 
            $percentage, 
            $assessmentTypeId, 
            $courseAssessmentId
        );
        $stmt2->execute();

        $con->commit();

       sis_notice_redirect('success', 'Assessment plan updated successfully!', 'admin_side.php#assessment');

    } catch (Exception $e) {
        $con->rollback();
        sis_notice_redirect('error', 'Update failed: ' . $e->getMessage(), 'admin_side.php#assessment');
    }
}


?>
