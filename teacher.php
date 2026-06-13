<?php
    session_start();
    $retrieveTeacher = $_SESSION['retrieveTeacher'] ?? [] ;


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teachers - SiS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #2EAEBF;
            --white: #ffffff;
            --dark-gray: #1a1a1a;
            --gray: #666666;
            --light-gray: #f5f5f5;
            --border-color: #e0e0e0;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 8px 20px rgba(46, 174, 191, 0.2);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f5f5, #ffffff);
            color: var(--dark-gray);
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: var(--white);
            box-shadow: var(--shadow);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .logo:hover {
            opacity: 0.8;
        }

        .back-btn {
            background: var(--primary-color);
            color: var(--white);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header */
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: var(--gray);
            font-size: 1.1rem;
        }

        /* Teachers Grid */
        .teachers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .teacher-box {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .teacher-box:hover {
            border-color: var(--primary-color);
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .teacher-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), #1abc9c);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .teacher-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
        }

        .teacher-subject {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }

        .teacher-info-static {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        /* Hover Tooltip Box */
        .teacher-hover-box {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--primary-color), #1abc9c);
            color: var(--white);
            padding: 1.5rem;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: auto;
        }

        .teacher-box:hover .teacher-hover-box {
            opacity: 1;
        }

        .hover-info-item {
            margin: 0.35rem 0;
            padding: 0.25rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }

        .hover-info-item:last-child {
            border-bottom: none;
        }

        .hover-label {
            font-size: 0.7rem;
            opacity: 0.9;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .hover-value {
            font-size: 0.88rem;
            font-weight: 600;
            margin-top: 0.1rem;
            word-break: break-word;
        }

        .hover-dept-link {
            margin-top: 0.4rem;
            padding-top: 0.4rem;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: underline;
            font-size: 0.85rem;
            color: #fffacd;
            display: inline-block;
        }

        .hover-dept-link:hover {
            opacity: 1;
            transform: scale(1.1);
            text-decoration-thickness: 2px;
        }

        /* Footer */
        footer {
            background: var(--dark-gray);
            color: var(--white);
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
        }

        footer p {
            margin: 0.5rem 0;
            opacity: 0.9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }

            .navbar-content {
                flex-direction: column;
                gap: 1rem;
            }

            .container {
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 1.8rem;
            }

            .teachers-grid {
                grid-template-columns: 1fr;
            }
        }


        @media (hover: none) {
  .teacher-hover-box {
      opacity: 1;
      position: relative;
      background: var(--light-gray);
      color: var(--dark-gray);
  }
}

        .teacher-box:hover .teacher-avatar,
.teacher-box:hover .teacher-name,
.teacher-box:hover .teacher-subject,
.teacher-box:hover .teacher-info-static {
    opacity: 0;
}

    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-content">
            <div class="logo" onclick="goToDashboard()">
                <span style="font-size: 1.5rem;">🎓</span>
                SiS
            </div>
            <button class="back-btn" onclick="goToDashboard()">← Back to Dashboard</button>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1>My Courses' Teachers</h1>
            <p>Meet our experienced and dedicated teaching staff</p>
        </div>

        <!-- Teachers Grid -->
        <div class="teachers-grid">
            <!-- Myanmar Teacher 1 -->
             <?php foreach($retrieveTeacher as $rT){?>
            <div class="teacher-box">
                <div class="teacher-avatar">👨‍🏫</div>
                <div class="teacher-name"><?= htmlspecialchars($rT['Teacher_Name']); ?></div>
                <div class="teacher-subject"><?=  $rT['Course_Name']; ?></div>
                <div class="teacher-info-static">📞 <?= $rT['Phone']; ?></div>
                
                <div class="teacher-hover-box">
                    <div class="hover-info-item">
                        <div class="hover-label">Name</div>
                        <div class="hover-value"><?= htmlspecialchars($rT['Teacher_Name']); ?></div>
                    </div>

                    <div class="hover-info-item">
                        <div class="hover-label">Department</div>
                        <div class="hover-value"><?= $rT['Department_Name'] ?></div>
                    </div>
                    <div class="hover-info-item">
                        <div class="hover-label">Email</div>
                        <div class="hover-value"><?= htmlspecialchars($rT['Email']); ?></div>
                    </div>
                    
                </div>
            </div>

            <?php }?>
           
            </div>
        </div>
  

    <footer>
  <p>All rights reserved | Design by SiS</p>
</footer>

    <script>
        function goToDashboard() {
            window.location.href = 'student.php';
        }

        function navigateToDepartment(deptId) {
            window.location.href = `department.html?dept=${deptId}`;
        }
    </script>
</body>
</html>
