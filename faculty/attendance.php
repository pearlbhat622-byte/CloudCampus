<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('faculty');

$message = "";
$selectedCourse = 0;
$selectedDate = date('Y-m-d');

// Fetch courses
$coursesQuery = $cloud_conn->query(
    "SELECT course_id, course_name, course_code FROM courses ORDER BY course_name"
);
$courses = $coursesQuery->fetchAll();

// Fetch students
$studentsQuery = $cloud_conn->query("
    SELECT s.student_id, s.roll_no, u.name
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
    ORDER BY u.name
");
$students = $studentsQuery->fetchAll();

// Save attendance
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_attendance'])) {

    $selectedCourse = (int)($_POST['course_id'] ?? 0);
    $selectedDate = $_POST['attendance_date'] ?? '';

    $validDate = DateTime::createFromFormat('Y-m-d', $selectedDate);

    $dateIsValid = $validDate &&
        $validDate->format('Y-m-d') === $selectedDate;

    $courseCheck = $cloud_conn->prepare(
        "SELECT course_id FROM courses WHERE course_id = :course_id"
    );
    $courseCheck->execute(['course_id' => $selectedCourse]);

    if (
        !$dateIsValid ||
        $selectedDate > date('Y-m-d') ||
        $courseCheck->fetchColumn() === false
    ) {
        $message = "Please select a valid course and attendance date.";
    } elseif (empty($_POST['attendance'])) {
        $message = "Please mark attendance for the students.";
    } else {

        $attendance = $_POST['attendance'];

        $cloud_conn->beginTransaction();

        try {

            // Remove previous entries for this course and date
            $delete = $cloud_conn->prepare("
                DELETE FROM attendance
                WHERE course_id = :course_id AND attendance_date = :attendance_date
            ");
            $delete->execute([
                'course_id' => $selectedCourse,
                'attendance_date' => $selectedDate
            ]);

            // Insert updated attendance
            $insert = $cloud_conn->prepare("
                INSERT INTO attendance
                (student_id, course_id, attendance_date, status)
                VALUES (:student_id, :course_id, :attendance_date, :status)
            ");

            foreach ($attendance as $studentId => $status) {

                $studentId = (int)$studentId;

                if (!in_array($status, ['Present', 'Absent'], true)) {
                    throw new Exception("Invalid attendance status.");
                }

                $insert->execute([
                    'student_id' => $studentId,
                    'course_id' => $selectedCourse,
                    'attendance_date' => $selectedDate,
                    'status' => $status
                ]);
            }

            $cloud_conn->commit();

            header("Location: attendance.php?saved=1");
            exit();

        } catch (Throwable $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }
            $message = "Unable to save attendance. Please try again.";
        }
    }
}

if (isset($_GET['saved'])) {
    $message = "Attendance saved successfully!";
}

// Fetch students again for display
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

    <title>Mark Attendance | CloudCampus</title>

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

        .selection-form {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            align-items: end;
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

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #D9C9B7;
            border-radius: 7px;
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

        td select {
            padding: 9px;
            border: 1px solid #D9C9B7;
            border-radius: 6px;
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
        <h1>Attendance Management</h1>
        <p>Select a course and record student attendance.</p>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="form-container">

        <form method="GET" class="selection-form">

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
                                $course['course_name'] . ' (' . $course['course_code'] . ')'
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Attendance Date</label>

                <input
                    type="date"
                    name="attendance_date"
                    value="<?php echo htmlspecialchars($_GET['attendance_date'] ?? date('Y-m-d')); ?>"
                    max="<?php echo date('Y-m-d'); ?>"
                    required
                >
            </div>

            <button type="submit">Load Students</button>

        </form>

    </div>

    <?php if (isset($_GET['course_id'])): ?>

        <div class="table-container">

            <h2>Student Attendance List</h2>

            <?php if (count($students) > 0): ?>

                <form method="POST">

                    <input type="hidden" name="course_id"
                        value="<?php echo (int)$_GET['course_id']; ?>">

                    <input type="hidden" name="attendance_date"
                        value="<?php echo htmlspecialchars($_GET['attendance_date'] ?? date('Y-m-d')); ?>">

                    <table>

                        <thead>
                            <tr>
                                <th>Roll Number</th>
                                <th>Student Name</th>
                                <th>Attendance Status</th>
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
                                        <select name="attendance[<?php echo $student['student_id']; ?>]"
                                                required>
                                            <option value="Present">Present</option>
                                            <option value="Absent">Absent</option>
                                        </select>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <button type="submit" name="save_attendance" class="save-btn">
                        Save Attendance
                    </button>

                </form>

            <?php else: ?>

                <p class="empty-message">No registered students found.</p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>