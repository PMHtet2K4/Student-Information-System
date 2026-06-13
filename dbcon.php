<?php
    
    $con=mysqli_connect( "localhost" , "root" , "" , "studentinformationsystem" );

    if(!$con){
        echo "<script>
                alert('Database Connection Failed!')
              </script>";
        
        exit();
    }
?>