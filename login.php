<?php

include "dbcon.php";

session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql1= "Select * from admin";
    $result1=$con->query($sql1);


    $data1=[];

    while($row1 = $result1->fetch_assoc()){
        $data1[]=$row1;
        
    }


    $users1 = json_decode(json_encode($data1), true);

    $login1 = false;

    foreach($users1 as $user1){
       if ($user1['Username'] == $username && 
    password_verify($password, $user1['Password'])) {
    $login1 = true;
    $_SESSION['name'] = $user1['Name'];
    break;
}
    }

     $sql2= "Select * from student";
    $result2=$con->query($sql2);


    $data2=[];

    while($row2 = $result2->fetch_assoc()){
        $data2[]=$row2;
    }

    $json_data2 = json_encode($data2);
    $users2 = json_decode($json_data2, true);

    $login2 = false;

    foreach($users2 as $user2){
        if($user2['Username'] == $username && password_verify($password, $user2['Password'])){
            $login2 = true;
            $_SESSION['studentname'] = $user2['Student_Name'];
            $_SESSION['rollNumber'] = $user2['Student_Code'];
            $_SESSION['email'] = $user2['Email'];
            $_SESSION['studentid']=$user2['Student_ID'];
            break;
        }
    }

     $sql3= "Select * from teacher";
    $result3=$con->query($sql3);


    $data3=[];

    while($row3 = $result3->fetch_assoc()){
        $data3[]=$row3;
    }

    $json_data3 = json_encode($data3);
    $users3 = json_decode($json_data3, true);

    $login3 = false;

    foreach($users3 as $user3){
        if($user3['Username'] == $username && password_verify($password, $user3['Password'])){
            $login3 = true;
            $_SESSION['teacherName'] = $user3['Teacher_Name'];
            $_SESSION['teacherEmail'] = $user3['Email'];
            $_SESSION['teacherRank'] = $user3['Rank'];
            $_SESSION['teacherId'] = $user3['Teacher_ID'];
            break;
        }
    }


     if ($login1) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_name'] = $_SESSION['name'] ?? '';
        unset(
            $_SESSION['studentname'],
            $_SESSION['rollNumber'],
            $_SESSION['email'],
            $_SESSION['studentid'],
            $_SESSION['teacherName'],
            $_SESSION['teacherEmail'],
            $_SESSION['teacherRank'],
            $_SESSION['teacherId']
        );
        header("Location: admin_side.php");
        exit();
    }
    elseif ($login2) {  
        session_regenerate_id(true);
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_name'], $_SESSION['name']);
        unset(
            $_SESSION['teacherName'],
            $_SESSION['teacherEmail'],
            $_SESSION['teacherRank'],
            $_SESSION['teacherId']
        );
        header("Location: retrieve_course.php");
        exit();
    }
    elseif ($login3) {
        session_regenerate_id(true);
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_name'], $_SESSION['name']);
        unset(
            $_SESSION['studentname'],
            $_SESSION['rollNumber'],
            $_SESSION['email'],
            $_SESSION['studentid']
        );
        header("Location: retrieveTeacher.php");
        exit();
    }
    else {
        header("Location: login.html?login=failed");
        exit();
    }


}



?>
