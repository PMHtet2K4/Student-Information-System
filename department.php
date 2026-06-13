<?php 
    session_start();
    $department = $_SESSION['department'] ?? [];

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Departments - SiS</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

:root{
    --primary-color:#2EAEBF;
    --white:#ffffff;
    --dark-gray:#1a1a1a;
    --gray:#666666;
    --light-gray:#f5f5f5;
    --border-color:#e0e0e0;
    --shadow:0 2px 10px rgba(0,0,0,0.1);
    --shadow-hover:0 8px 20px rgba(46,174,191,0.2);
}

body{
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background:linear-gradient(135deg,#f5f5f5,#ffffff);
    color:var(--dark-gray);
    min-height:100vh;
}

/* NAVBAR */
.navbar{
    background:var(--white);
    box-shadow:var(--shadow);
    padding:1rem 2rem;
    display:flex;
    justify-content:center;
}

.navbar-content{
    width:100%;
    max-width:1400px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.logo{
    font-size:1.5rem;
    font-weight:bold;
    color:var(--primary-color);
    cursor:pointer;
}

.back-btn{
    background:var(--primary-color);
    color:var(--white);
    border:none;
    padding:0.7rem 1.4rem;
    border-radius:8px;
    font-weight:600;
    cursor:pointer;
    transition:0.3s;
}

.back-btn:hover{
    transform:translateY(-2px);
    box-shadow:var(--shadow-hover);
}

/* CONTAINER */
.container{
    max-width:1200px;
    margin:0 auto;
    padding:2rem;
}

/* HEADER */
.page-header{
    text-align:center;
    margin-bottom:2.5rem;
}

.page-header h1{
    font-size:2.2rem;
    margin-bottom:.5rem;
}

.page-header p{
    color:var(--gray);
}

/* GRID */
.departments-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:1.5rem;
}

/* CARD */
.dept-card{
    background:var(--white);
    border-radius:12px;
    box-shadow:var(--shadow);
    border:2px solid var(--border-color);
    transition:.3s;
}

.dept-card:hover{
    transform:translateY(-6px);
    box-shadow:var(--shadow-hover);
}

.dept-body{
    padding:2rem;
    text-align:center;
}

.dept-code{
    font-size:1.5rem;
    font-weight:bold;
    color:var(--primary-color);
    letter-spacing:2px;
    margin-bottom:.5rem;
}

.dept-name{
    font-size:1.1rem;
    font-weight:600;
}

footer{     
  background:var(--dark-gray);
  color:var(--white);
  text-align:center;
  padding:2rem;
  margin-top:8.9rem;
}

/* RESPONSIVE */
@media(max-width:768px){
    .navbar-content{
        flex-direction:column;
        gap:1rem;
    }

    .container{
        padding:1rem;
    }

    .page-header h1{
        font-size:1.6rem;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="navbar-content">
        <div class="logo" onclick="location.href='student.php'">SiS 🎓</div>
        <button class="back-btn" onclick="goToDashboard()">← Back to Dashboard</button>
    </div>
</nav>

<!-- CONTENT -->
<div class="container">

    <div class="page-header">
        <h1>Academic Departments</h1>
        <p>Department codes and names</p>
    </div>

    <div class="departments-grid">

    <?php foreach($department as $dep){?>
        <div class="dept-card">
            <div class="dept-body">
                <div class="dept-code">Department Code:&nbsp<?= $dep['Department_Code']; ?></div>
                <div class="dept-name">Department Name:<br><?= $dep['Department_Name']; ?></div>
            </div>
        </div>
    <?php }?>
    </div>

</div>

<footer>
  <p>All rights reserved | Design by SiS</p>
</footer>

<script>
function goToDashboard(){
    window.location.href = "student.php";
}
</script>

</body>
</html>
