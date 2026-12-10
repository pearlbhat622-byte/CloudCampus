<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('faculty');

$message = "";

// Fetch courses
$coursesQuery = $cloud_conn->query(
    "SELECT course_id, course_name, course_code
     FROM courses ORDER BY course_name"
);
$courses = $coursesQuery->fetchAll();

// Save marks
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_results'])) {

    $courseId = (int)($_POST['course_id'] ?? 0);
    $marksData = $_POST['marks'] ?? [];

    $courseCheck = $cloud_conn->prepare(
        "SELECT course_id FROM courses WHERE course_id = :course_id"
    );
    $courseCheck->execute(['course_id' => $courseId]);

    if ($courseCheck->fetchColumn() === false) {
        $message = "Please select a valid course.";
    } elseif (empty($marksData)) {
        $message = "No student marks were submitted.";
    } else {

        $cloud_conn->beginTransaction();

        try {
            $checkStudent = $cloud_conn->prepare(
                "SELECT student_id FROM students WHERE student_id = :student_id"
            );

            $findResult = $cloud_conn->prepare(
                "SELECT result_id FROM results
                 WHERE student_id = :student_id AND course_id = :course_id"
            );

            $update = $cloud_conn->prepare(
                "UPDATE results SET marks = :marks WHERE result_id = :result_id"
            );

            $insert = $cloud_conn->prepare(
                "INSERT INTO results (student_id, course_id, marks)
                 VALUES (:student_id, :course_id, :marks)"
            );

            foreach ($marksData as $studentId => $mark) {

                $studentId = (int)$studentId;

                if (!is_numeric($mark) || $mark < 0 || $mark > 100) {
                    throw new Exception("Marks must be between 0 and 100.");
                }

                $mark = (float)$mark;

                $checkStudent->execute(['student_id' => $studentId]);

                if ($checkStudent->fetchColumn() === false) {
                    throw new Exception("Invalid student record.");
                }

                $findResult->execute([
                    'student_id' => $studentId,
                    'course_id' => $courseId
                ]);

                $existing = $findResult->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $resultId = (int)$existing['result_id'];

                    $update->execute([
                        'marks' => $mark,
                        'result_id' => $resultId
                    ]);

                } else {
                    $insert->execute([
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                        'marks' => $mark
                    ]);
                }
            }

            $cloud_conn->commit();

            header("Location: results.php?saved=1");
            exit();

        } catch (Throwable $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }
            $message = "Unable to save results: " . $e->getMessage();
        }
    }
}

if (isset($_GET['saved'])) {
    $message = "Student results saved successfully!";
}

// Fetch registered students
$studentsQuery = $cloud_conn->query("
    SELECT s.student_id, s.roll_no, u.name
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
    ORDER BY u.name
");
$students = $studentsQuery->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Results | CloudCampus</title>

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
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #49382C;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #827365;
        }

        .form-container,
        .table-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .course-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #49382C;
            font-weight: 600;
        }

        select, input {
            padding: 12px;
            border: 1px solid #D9C9B7;
            border-radius: 7px;
        }

        .form-group select {
            width: 100%;
        }

        button {
            background: #49382C;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
        }

        button:hover {
            background: #30251F;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        .table-container {
            overflow-x: auto;
        }

        th, td {
            padding: 15px;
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

        td input {
            width: 100px;
        }

        .message {
            background: #F3EBDD;
            color: #49382C;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
        }

        .save-btn {
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="page-content">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="page-heading">
        <h1>Results Management</h1>
        <p>Enter and manage academic marks for students.</p>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="form-container">

        <form method="GET" class="course-form">

            <div class="form-group">
                <label>Select Course</label>

                <select name="course_id" required>
                    <option value="">Choose Course</option>

                    <?php foreach ($courses as $course): ?>

                        <option value="<?php echo $course['course_id']; ?>"
                            <?php
                            if (
                                isset($_GET['course_id']) &&
                                (int)$_GET['course_id'] === (int)$course['course_id']
                            ) echo 'selected';
                            ?>>

                            <?php echo htmlspecialchars(
                                $course['course_name'] .
                                ' (' . $course['course_code'] . ')'
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit">Load Students</button>

        </form>

    </div>

    <?php if (isset($_GET['course_id'])): ?>

        <?php
        $selectedCourseId = (int)$_GET['course_id'];

        $existingMarks = [];

        $markQuery = $cloud_conn->prepare(
            "SELECT student_id, marks
             FROM results
             WHERE course_id = :course_id"
        );
        $markQuery->execute(['course_id' => $selectedCourseId]);

        foreach ($markQuery->fetchAll() as $mark) {
            $existingMarks[$mark['student_id']] = $mark['marks'];
        }
        ?>

        <div class="table-container">

            <h2>Enter Student Marks</h2>

            <?php if (count($students) > 0): ?>

                <form method="POST">

                    <input type="hidden" name="course_id"
                           value="<?php echo $selectedCourseId; ?>">

                    <table>

                        <thead>
                            <tr>
                                <th>Roll Number</th>
                                <th>Student Name</th>
                                <th>Marks (Out of 100)</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($students as $student): ?>

                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($student['roll_no']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['name']); ?>
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            name="marks[<?php echo $student['student_id']; ?>]"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            value="<?php
                                                echo htmlspecialchars(
                                                    (string)($existingMarks[$student['student_id']] ?? '')
                                                );
                                            ?>"
                                            required
                                        >
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <button type="submit"
                            name="save_results"
                            class="save-btn">
                        Save Results
                    </button>

                </form>

            <?php else: ?>

                <p class="empty-message">
                    No registered students found.
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>