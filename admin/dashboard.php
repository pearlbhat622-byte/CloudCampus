<?php
require_once '../includes/auth.php';
requireRole('admin');
require_once '../config/cloud_database.php';

try {
    $students = (int)$cloud_conn->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $faculty = (int)$cloud_conn->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
    $courses = (int)$cloud_conn->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $materials = (int)$cloud_conn->query("SELECT COUNT(*) FROM materials")->fetchColumn();

    $recentStmt = $cloud_conn->query("
        SELECT m.filename, m.upload_date,
               c.course_name, u.name AS faculty_name
        FROM materials m
        JOIN courses c ON m.course_id = c.course_id
        JOIN faculty f ON m.faculty_id = f.faculty_id
        JOIN users u ON f.user_id = u.user_id
        ORDER BY m.upload_date DESC
        LIMIT 5
    ");
    $recentMaterials = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Admin dashboard query failed: " . $e->getMessage());
    $students = $faculty = $courses = $materials = 0;
    $recentMaterials = [];
    $dashboardError = "Some dashboard information could not be loaded.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CloudCampus</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
.recent-uploads {
    margin-top: 25px;
}

.table-wrapper {
    overflow-x: auto;
    margin-top: 20px;
}

.recent-uploads table {
    width: 100%;
    border-collapse: collapse;
}

.recent-uploads th,
.recent-uploads td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.recent-uploads th {
    background: #f8f3ed;
    color: #593d2b;
}

.recent-uploads td {
    color: #555;
}
</style>

</head>

<body>

<div class="dashboard">

    <aside class="sidebar">

        <h2>Cloud<span>Campus.</span></h2>

        <p>ADMIN MENU</p>

        <a href="dashboard.php" class="active">⌂ Dashboard</a>
        <a href="students.php">♙ Students</a>
        <a href="faculty.php">♙ Faculty</a>
        <a href="courses.php">▤ Courses</a>
        <a href="materials.php">📚 Materials</a>
        <a href="cloud_storage.php">☁️ Cloud Storage</a>
         <br>
        <a href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Admin Dashboard</h1>

            <div class="profile">
                <?php echo htmlspecialchars($_SESSION['name']); ?>
            </div>
        </div>

        <?php if (!empty($dashboardError)): ?>
            <div class="content-card" role="alert">
                <?= htmlspecialchars($dashboardError) ?>
            </div>
        <?php endif; ?>

        <section class="welcome">
            <h2>Welcome, Administrator!</h2>
            <p>Monitor and manage your CloudCampus platform.</p>
        </section>

        <div class="stats">

            <div class="stat-card">
                <p>Total Students</p>
                <h2><?php echo $students; ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Faculty</p>
                <h2><?php echo $faculty; ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Courses</p>
                <h2><?php echo $courses; ?></h2>
            </div>

            <div class="stat-card">
    <p>Uploaded Materials</p>
    <h2><?php echo $materials; ?></h2>
</div>

        </div>

       <div class="content-card">
    <h3>Platform Management</h3>
    <p>Manage student accounts, faculty accounts and academic courses.</p>

    <div class="quick-actions">
        <a href="students.php">♙ Manage Students</a>
        <a href="faculty.php">♙ Manage Faculty</a>
        <a href="courses.php">▤ Manage Courses</a>
        <a href="cloud_storage.php">☁️ View Cloud Storage</a>
    </div>

    <div class="content-card recent-uploads">

    <h3>☁️ Recent Study Material Uploads</h3>
    <p>Latest resources uploaded by faculty members.</p>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Course</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($recentMaterials) > 0): ?>

                    <?php foreach ($recentMaterials as $row): ?>

                        <tr>
                            <td><?= htmlspecialchars($row['filename']) ?></td>
                            <td><?= htmlspecialchars($row['course_name']) ?></td>
                            <td><?= htmlspecialchars($row['faculty_name']) ?></td>
                            <td><?= htmlspecialchars($row['upload_date']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">No materials uploaded yet.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>
    <div class="content-card cloud-status">

    <h3>☁️ Cloud Storage</h3>

    <div class="cloud-info">
        <span class="status-dot"></span>
        <strong>Supabase Storage Integrated</strong>
    </div>

    <p>
        CloudCampus uses Supabase Cloud Storage to securely
        store and access student documents and faculty materials.
    </p>

    <small>Storage Provider: Supabase</small>

</div>

<style>
.cloud-status {
    margin-top: 25px;
}

.cloud-info {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 18px 0;
    color: #593d2b;
}

.status-dot {
    width: 10px;
    height: 10px;
    background: #4caf70;
    border-radius: 50%;
}

.cloud-status p {
    color: #777;
    line-height: 1.6;
}

.cloud-status small {
    color: #76543e;
}
</style>

</div>
</div>

<style>
.quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 22px;
}

.quick-actions a {
    text-decoration: none;
    background: #76543e;
    color: white;
    padding: 12px 18px;
    border-radius: 8px;
    transition: 0.3s ease;
}

.quick-actions a:hover {
    background: #593d2b;
    transform: translateY(-3px);
}
</style>

    </main>

</div>

</body>
</html>
