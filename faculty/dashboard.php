
<?php
require_once '../includes/auth.php';
requireRole('faculty');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard | CloudCampus</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>

<body>

<div class="dashboard">

    <aside class="sidebar">

        <h2>Cloud<span>Campus.</span></h2>

        <p>FACULTY MENU</p>

        <a href="dashboard.php" class="active">⌂ Dashboard</a>
        <a href="students.php">♙ Students</a>
        <a href="attendance.php">◷ Attendance</a>
        <a href="results.php">▤ Results</a>
        <a href="upload_material.php">☁ Upload study Materials</a>

        <br>
        <a href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Faculty Dashboard</h1>
            <div class="profile">
                <?php echo htmlspecialchars($_SESSION['name']); ?>
            </div>
        </div>

        <section class="welcome">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
            <p>Manage your academic responsibilities from one place.</p>
        </section>

        <div class="stats">

            <div class="stat-card">
                <p>Total Students</p>
                <h2>--</h2>
            </div>

            <div class="stat-card">
                <p>Courses</p>
                <h2>--</h2>
            </div>

            <div class="stat-card">
                <p>Study Materials</p>
                <h2>0</h2>
            </div>

        </div>

        <div class="content-card">
            <h3>Student Management</h3>
            <p>View student information and manage academic activities.</p>
            <a href="students.php" class="action-btn">View Students →</a>
        </div>

        <div class="content-card">
            <h3>Academic Management</h3>
            <p>Manage attendance, examination results and study materials.</p>
        </div>

    </main>

</div>

</body>
</html>
