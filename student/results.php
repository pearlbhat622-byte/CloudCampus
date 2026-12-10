<?php
require_once "../includes/auth.php";
requireRole("student");

require_once "../config/cloud_database.php";

$user_id = $_SESSION['user_id'];

try {
    // Get the student's ID from Supabase PostgreSQL
    $studentQuery = $cloud_conn->prepare(
        "SELECT student_id FROM students WHERE user_id = :user_id"
    );
    $studentQuery->execute(['user_id' => $user_id]);
    $student = $studentQuery->fetch();

    if (!$student) {
        die("Student record not found.");
    }

    $student_id = $student['student_id'];

    // Fetch the student's results
    $query = $cloud_conn->prepare("
        SELECT
            courses.course_name,
            courses.course_code,
            results.marks
        FROM results
        INNER JOIN courses
            ON results.course_id = courses.course_id
        WHERE results.student_id = :student_id
        ORDER BY courses.course_name ASC
    ");

    $query->execute(['student_id' => $student_id]);
    $result = $query->fetchAll();

    $totalSubjects = count($result);
    $totalMarks = 0;

    // Calculate the average marks for this student
    $average = 0;
    if ($totalSubjects > 0) {
        $averageQuery = $cloud_conn->prepare("
            SELECT AVG(marks) AS average_marks
            FROM results
            WHERE student_id = :student_id
        ");
        $averageQuery->execute(['student_id' => $student_id]);
        $averageData = $averageQuery->fetch();
        $average = $averageData['average_marks'] ?? 0;
    }

} catch (PDOException $e) {
    error_log("CloudCampus results page error: " . $e->getMessage());
    die("Unable to load your results right now. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Results | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .results-container {
            padding: 30px;
        }

        .results-heading {
            margin-bottom: 25px;
        }

        .results-heading h1 {
            color: #49382C;
            margin-bottom: 8px;
        }

        .results-heading p {
            color: #827365;
        }

        .result-summary {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #F7F3EC;
            border: 1px solid #E8DCCB;
            border-radius: 12px;
            padding: 22px;
            flex: 1;
            min-width: 180px;
        }

        .summary-card p {
            color: #827365;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #49382C;
            font-size: 28px;
        }

        .results-table-container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .results-table-container h2 {
            color: #49382C;
            margin-bottom: 20px;
        }

        .results-table {
            width: 100%;
            border-collapse: collapse;
        }

        .results-table th,
        .results-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #E8DCCB;
        }

        .results-table th {
            background: #F7F3EC;
            color: #49382C;
        }

        .results-table td {
            color: #625348;
        }

        .marks {
            font-weight: bold;
            color: #49382C;
        }

        .empty-message {
            text-align: center;
            padding: 35px;
            color: #827365;
        }

        .back-button {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 20px;
            background: #49382C;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .back-button:hover {
            background: #30251F;
        }
    </style>
</head>

<body>

<div class="results-container">

    <div class="results-heading">
        <h1>My Academic Results</h1>
        <p>View your marks and academic performance.</p>
    </div>



    <div class="result-summary">

        <div class="summary-card">
            <p>Total Subjects</p>
            <h2><?php echo $totalSubjects; ?></h2>
        </div>

        <div class="summary-card">
            <p>Average Marks</p>
            <h2><?php echo number_format($average, 2); ?>%</h2>
        </div>

        <div class="summary-card">
            <p>Result Status</p>
            <h2>
                <?php echo $totalSubjects > 0 ? "Available" : "Pending"; ?>
            </h2>
        </div>

    </div>

    <div class="results-table-container">

        <h2>Subject-wise Results</h2>

        <?php if ($totalSubjects > 0): ?>

            <table class="results-table">

                <thead>
                    <tr>
                        <th>S.No.</th>
                        <th>Course Name</th>
                        <th>Course Code</th>
                        <th>Marks Obtained</th>
                        <th>Percentage</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $count = 1;

                foreach ($result as $row):

                    $marks = (float) $row['marks'];
                    $totalMarks += $marks;
                ?>

                    <tr>
                        <td><?php echo $count++; ?></td>

                        <td>
                            <?php echo htmlspecialchars($row['course_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['course_code']); ?>
                        </td>

                        <td class="marks">
                            <?php echo number_format($marks, 2); ?> / 100
                        </td>

                        <td>
                            <?php echo number_format($marks, 2); ?>%
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty-message">
                <h3>No Results Available Yet</h3>
                <p>Your faculty members have not uploaded your marks.</p>
            </div>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back-button">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>