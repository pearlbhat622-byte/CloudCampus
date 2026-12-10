<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Fetch all registered students
$sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        u.created_at,
        s.roll_no,
        s.department,
        s.semester
    FROM users u
    INNER JOIN students s ON u.user_id = s.user_id
    ORDER BY u.user_id DESC
";

try {
    $stmt = $cloud_conn->query($sql);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalStudents = count($students);
} catch (PDOException $e) {
    error_log("Admin students query failed: " . $e->getMessage());
    die("Unable to load student records right now.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students | CloudCampus</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .page-content {
            padding: 35px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #49382C;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #827365;
        }

        .student-summary {
            background: #E8DCCB;
            padding: 22px;
            border-radius: 12px;
            width: 220px;
            margin-bottom: 30px;
        }

        .student-summary h2 {
            font-size: 30px;
            color: #49382C;
            margin: 0 0 5px;
        }

        .student-summary p {
            color: #827365;
            margin: 0;
        }

        .table-container {
            background: #fff;
            padding: 22px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .table-container h2 {
            color: #49382C;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee5da;
            font-size: 14px;
        }

        th {
            background: #F3EBDD;
            color: #49382C;
        }

        td {
            color: #625347;
        }

        tr:hover {
            background: #FCFAF7;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #827365;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #49382C;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="page-content">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="page-heading">
        <h1>Manage Students</h1>
        <p>View all students registered on CloudCampus.</p>
    </div>

    <div class="student-summary">
        <h2><?php echo $totalStudents; ?></h2>
        <p>Total Registered Students</p>
    </div>

    <div class="table-container">

        <h2>Student Directory</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Roll Number</th>
                    <th>Department</th>
                    <th>Semester</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($totalStudents > 0): ?>

                <?php foreach ($students as $student): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($student['user_id']); ?></td>

                        <td><?php echo htmlspecialchars($student['name']); ?></td>

                        <td><?php echo htmlspecialchars($student['email']); ?></td>

                        <td><?php echo htmlspecialchars($student['roll_no']); ?></td>

                        <td>
                            <?php echo htmlspecialchars($student['department'] ?? 'Not assigned'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($student['semester'] ?? 'Not assigned'); ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty-message">
                        No students have registered yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
