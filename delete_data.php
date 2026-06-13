<?php
session_start();
include 'dbcon.php';

$input = json_decode(file_get_contents('php://input'), true);
if(!$input){ echo json_encode(['success'=>false,'message'=>'No input']); exit; }

$section = $input['section'] ?? '';
$ids = $input['identifiers'] ?? [];

function send_json($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }
function log_msg($txt){ $f = __DIR__ . DIRECTORY_SEPARATOR . 'update_log.txt'; $line = date('Y-m-d H:i:s') . " - " . $txt . "\n"; @file_put_contents($f, $line, FILE_APPEND); }

switch($section){
    case 'students':
        $key = $ids['id'] ?? ($ids['student'] ?? null);
        if(!$key) send_json(['success'=>false,'message'=>'Student id missing']);
        $stmt = $con->prepare("DELETE FROM student WHERE Student_Code = ?");
        $stmt->bind_param('s',$key);
        $stmt->execute();
        $aff = $stmt->affected_rows;
        log_msg("Deleted student {$key}, affected={$aff}");
        // refresh minimal session lists
        $_SESSION['allStudent'] = array_values(array_filter($_SESSION['allStudent'] ?? [], function($s) use ($key){ return ($s['Student_Code'] ?? '') !== $key; }));
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    case 'teachers':
        $key = $ids['id'] ?? ($ids['username'] ?? null);
        if(!$key) send_json(['success'=>false,'message'=>'Teacher id missing']);
        if(is_numeric($key)){
            $stmt = $con->prepare("DELETE FROM teacher WHERE Teacher_ID = ?"); $stmt->bind_param('i',$key);
        } else {
            $stmt = $con->prepare("DELETE FROM teacher WHERE Username = ?"); $stmt->bind_param('s',$key);
        }
        $stmt->execute(); $aff = $stmt->affected_rows;
        log_msg("Deleted teacher {$key}, affected={$aff}");
        $_SESSION['allTeacher'] = array_values(array_filter($_SESSION['allTeacher'] ?? [], function($t) use ($key){ return (($t['Teacher_ID'] ?? $t['Username']) != $key); }));
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    case 'departments':
        $key = $ids['id'] ?? ($ids['department_code'] ?? null);
        if(!$key) send_json(['success'=>false,'message'=>'Department id missing']);
        $stmt = $con->prepare("DELETE FROM department WHERE Department_Code = ?"); $stmt->bind_param('i',$key); $stmt->execute(); $aff = $stmt->affected_rows;
        log_msg("Deleted department {$key}, affected={$aff}");
        $_SESSION['allDepartment'] = array_values(array_filter($_SESSION['allDepartment'] ?? [], function($d) use ($key){ return ($d['Department_Code'] ?? '') != $key; }));
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    case 'courses':
        $key = $ids['id'] ?? ($ids['course'] ?? ($ids['course_code'] ?? null));
        if(!$key) send_json(['success'=>false,'message'=>'Course id missing']);
        $stmt = $con->prepare("DELETE FROM course WHERE Course_Code = ?"); $stmt->bind_param('s',$key); $stmt->execute(); $aff = $stmt->affected_rows;
        log_msg("Deleted course {$key}, affected={$aff}");
        $_SESSION['allCourse'] = array_values(array_filter($_SESSION['allCourse'] ?? [], function($c) use ($key){ return ($c['Course_Code'] ?? '') != $key; }));
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    case 'enrollment':
        $student = $ids['student'] ?? ($ids['id'] ?? null);
        $course = $ids['course'] ?? ($ids['course_code'] ?? null);
        if(!$student || !$course) send_json(['success'=>false,'message'=>'Enrollment identifiers missing']);
        // find ids
        $s = $con->prepare("SELECT Student_ID FROM student WHERE Student_Code = ?"); $s->bind_param('s',$student); $s->execute(); $r = $s->get_result(); if(!$rr=$r->fetch_assoc()) send_json(['success'=>false,'message'=>'Student not found']); $sid=$rr['Student_ID'];
        $c = $con->prepare("SELECT Course_ID FROM course WHERE Course_Code = ?"); $c->bind_param('s',$course); $c->execute(); $r = $c->get_result(); if(!$rr=$r->fetch_assoc()) send_json(['success'=>false,'message'=>'Course not found']); $cid=$rr['Course_ID'];
        $stmt = $con->prepare("DELETE FROM enrollment WHERE Student_ID = ? AND Course_ID = ?"); $stmt->bind_param('ii',$sid,$cid); $stmt->execute(); $aff = $stmt->affected_rows;
        log_msg("Deleted enrollment student={$student} course={$course} affected={$aff}");
        // rebuild session enrollment for student
        if(isset($_SESSION['allEnrollment'][$student])) unset($_SESSION['allEnrollment'][$student]);
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    case 'assessment':
        $course = $ids['course'] ?? ($ids['course_code'] ?? null);
        $assid = $ids['id'] ?? ($ids['assessment_id'] ?? null);
        if(!$course || !$assid) send_json(['success'=>false,'message'=>'Assessment identifiers missing']);
        $s = $con->prepare("SELECT Course_ID FROM course WHERE Course_Code = ?"); $s->bind_param('s',$course); $s->execute(); $r=$s->get_result(); if(!$rr=$r->fetch_assoc()) send_json(['success'=>false,'message'=>'Course not found']); $cid=$rr['Course_ID'];
        $stmt = $con->prepare("DELETE FROM course_assessment WHERE Course_ID = ? AND Assessment_Type_ID = ?"); $stmt->bind_param('ii',$cid,$assid); $stmt->execute(); $aff = $stmt->affected_rows;
        log_msg("Deleted assessment for course={$course} id={$assid} affected={$aff}");
        if(isset($_SESSION['allAssessmentPlan'][$course])) unset($_SESSION['allAssessmentPlan'][$course]);
        send_json(['success'=>true,'affected'=>$aff]);
        break;
    default:
        send_json(['success'=>false,'message'=>'Unknown section']);
}

?>
