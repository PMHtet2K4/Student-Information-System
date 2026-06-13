<?php

  include "dbcon.php";

  $sql1 = "SELECT Student_ID, Password FROM student";
$result1 = $con->query($sql1);

while ($row1 = $result1->fetch_assoc()) {
    $hashed = password_hash($row1['Password'], PASSWORD_DEFAULT);
    
    $update = $con->prepare("UPDATE Student SET Password=? WHERE Student_ID=?");
    $update->bind_param("si", $hashed, $row1['Student_ID']);
    $update->execute();
}

?>