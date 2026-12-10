<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('student');

$userId = $_SESSION['user_id'];

try {
    // Get student ID from Supabase PostgreSQL
    $stmt = $cloud_conn->prepare(
        "SELECT student_id FROM students WHERE user_id = :user_id"
    );
    $stmt->execute(['user_id' => $userId]);
    $student = $stmt->fetch();

    if (!$student) {
        die("Student record not found.");
    }

} catch (PDOException $e) {
    error_log("CloudCampus attendance student lookup error: " . $e->getMessage());
    die("Unable to load attendance right now. Please try again later.");
}

$studentId = $student['student_id'];

// Fetch attendance grouped by course from Supabase PostgreSQL
try {
    $stmt = $cloud_conn->prepare("
        SELECT
            c.course_name,
            c.course_code,
            COUNT(a.attendance_id) AS total_classes,
            COALESCE(
                SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END),
                0
            ) AS attended
        FROM courses c
        LEFT JOIN attendance a
            ON c.course_id = a.course_id
            AND a.student_id = :student_id
        GROUP BY c.course_id, c.course_name, c.course_code
        ORDER BY c.course_name
    ");

    $stmt->execute(['student_id' => $studentId]);
    $attendanceRecords = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("CloudCampus attendance query error: " . $e->getMessage());
    die("Unable to load attendance records right now. Please try again later.");
}

$overallTotal = 0;
$overallAttended = 0;

foreach ($attendanceRecords as &$row) {
    $row['total_classes'] = (int)$row['total_classes'];
    $row['attended'] = (int)$row['attended'];

    $row['percentage'] = $row['total_classes'] > 0
        ? ($row['attended'] / $row['total_classes']) * 100
        : 0;

    $overallTotal += $row['total_classes'];
    $overallAttended += $row['attended'];
}
unset($row);

$overallPercentage = $overallTotal > 0
    ? ($overallAttended / $overallTotal) * 100
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Attendance | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .page-content {
            padding: 35px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #49382C;
            text-decoration: none;
            font-weight: 600;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .page-heading h1 {
            color: #49382C;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #827365;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #E8DCCB;
            padding: 25px;
            border-radius: 12px;
        }

        .summary-card h2 {
            color: #49382C;
            font-size: 30px;
            margin-bottom: 8px;
        }

        .summary-card p {
            color: #827365;
        }

        .table-container {
            background: white;
            padding: 25px;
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
            min-width: 650px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #eee5da;
        }

        th {
            background: #F3EBDD;
            color: #49382C;
        }

        td {
            color: #625347;
        }

        .progress-track {
            width: 100%;
            height: 8px;
            background: #eee5da;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 7px;
        }

        .progress-fill {
            height: 100%;
            background: #8A725B;
            border-radius: 10px;
        }

        .percentage {
            font-weight: 600;
            color: #49382C;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #827365;
        }

        @media(max-width: 700px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .page-content {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="page-content">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="page-heading">
        <h1>My Attendance</h1>
        <p>Track your attendance across all academic courses.</p>
    </div>

    <div class="summary-grid">

        <div class="summary-card">
            <h2><?php echo $overallTotal; ?></h2>
            <p>Total Classes</p>
        </div>

        <div class="summary-card">
            <h2><?php echo $overallAttended; ?></h2>
            <p>Classes Attended</p>
        </div>

        <div class="summary-card">
            <h2><?php echo number_format($overallPercentage, 1); ?>%</h2>
            <p>Overall Attendance</p>
        </div>

    </div>

    <div class="table-container">

        <h2>Subject-wise Attendance</h2>

        <table>

            <thead>
                <tr>
                    <th>Course</th>
                    <th>Course Code</th>
                    <th>Total Classes</th>
                    <th>Attended</th>
                    <th>Percentage</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($attendanceRecords) > 0): ?>

                    <?php foreach ($attendanceRecords as $row): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['course_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['course_code']); ?>
                            </td>

                            <td><?php echo $row['total_classes']; ?></td>

                            <td><?php echo $row['attended']; ?></td>

                            <td>
                                <span class="percentage">
                                    <?php echo number_format($row['percentage'], 1); ?>%
                                </span>

                                <div class="progress-track">
                                    <div class="progress-fill"
                                         style="width: <?php echo min(100, $row['percentage']); ?>%">
                                    </div>
                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-message">
                            No courses available yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>