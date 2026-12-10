
<?php
require_once '../includes/auth.php';
requireRole('student');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="dashboard">

    <aside class="sidebar">

        <h2>Cloud<span>Campus.</span></h2>

        <p>STUDENT MENU</p>

        <a href="dashboard.php" class="active">⌂ Dashboard</a>
        <a href="profile.php">♙ My Profile</a>
        <a href="attendance.php">◷ Attendance</a>
        <a href="results.php">▤ Results</a>
        <a href="documents.php">☁ Documents</a>
        <a href="materials.php">📚Study Materials</a>

        <br>
        <a href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Dashboard</h1>

            <div class="profile">
                <?php echo htmlspecialchars($_SESSION['name']); ?>
            </div>
        </div>

        <section class="welcome">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
            <p>Here's an overview of your academic activity.</p>
        </section>

        <div class="stats">

            <div class="stat-card">
                <p>Attendance</p>
                <h2>--</h2>
            </div>

            <div class="stat-card">
                <p>Courses</p>
                <h2>--</h2>
            </div>

            <div class="stat-card">
                <p>Documents</p>
                <h2>0</h2>
            </div>

        </div>

        <div class="content-card">
            <h3>Academic Overview</h3>
            <p>Your attendance, examination results and course information will appear here.</p>
        </div>

        <div class="content-card">
            <h3>Cloud Document Storage</h3>
            <p>Upload and access your academic documents securely.</p>
            <a href="documents.php" class="action-btn">Manage Documents →</a>
        </div>

    </main>

</div>

</body>
</html>
