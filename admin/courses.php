<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('admin');

$message = "";

// Add a new course
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_course'])) {
    $courseName = trim($_POST['course_name'] ?? '');
    $courseCode = strtoupper(trim($_POST['course_code'] ?? ''));

    if ($courseName === "" || $courseCode === "") {
        $message = "Please fill in all fields.";
    } else {
        try {
            $stmt = $cloud_conn->prepare(
                "INSERT INTO courses (course_name, course_code) VALUES (:name, :code)"
            );
            $stmt->execute([':name' => $courseName, ':code' => $courseCode]);
            header("Location: courses.php?added=1");
            exit();
        } catch (PDOException $e) {
            error_log("Course insert failed: " . $e->getMessage());
            $message = "Course code already exists or an error occurred.";
        }
    }
}

// Delete a course
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_course'])) {
    $courseId = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);

    if (!$courseId) {
        $message = "Invalid course selected.";
    } else {
        try {
            $stmt = $cloud_conn->prepare("DELETE FROM courses WHERE course_id = :id");
            $stmt->execute([':id' => $courseId]);
            header("Location: courses.php?deleted=1");
            exit();
        } catch (PDOException $e) {
            error_log("Course deletion failed: " . $e->getMessage());
            $message = "Unable to delete this course. It may have existing attendance or results.";
        }
    }
}

if (isset($_GET['added'])) {
    $message = "Course added successfully!";
}

if (isset($_GET['deleted'])) {
    $message = "Course deleted successfully!";
}

// Fetch courses
try {
    $result = $cloud_conn->query("SELECT * FROM courses ORDER BY course_id DESC");
    $coursesList = $result->fetchAll(PDO::FETCH_ASSOC);
    $totalCourses = count($coursesList);
} catch (PDOException $e) {
    error_log("Course listing failed: " . $e->getMessage());
    $coursesList = [];
    $totalCourses = 0;
    $message = "Unable to load courses right now.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Courses | CloudCampus</title>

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

        .course-summary {
            background: #E8DCCB;
            padding: 22px;
            border-radius: 12px;
            width: 220px;
            margin-bottom: 30px;
        }

        .course-summary h2 {
            font-size: 30px;
            color: #49382C;
            margin: 0 0 5px;
        }

        .course-summary p {
            color: #827365;
            margin: 0;
        }

        .form-container,
        .table-container {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .form-container h2,
        .table-container h2 {
            color: #49382C;
            margin-bottom: 20px;
        }

        .course-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .course-form input {
            padding: 13px;
            border: 1px solid #D9C9B7;
            border-radius: 7px;
            flex: 1;
            min-width: 180px;
        }

        .course-form button {
            background: #49382C;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
        }

        .course-form button:hover {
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

        .delete-btn {
            background: #A94D43;
            color: white;
            border: none;
            padding: 8px 13px;
            border-radius: 6px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #87382F;
        }

        .message {
            padding: 12px;
            background: #F3EBDD;
            color: #49382C;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #49382C;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>

<div class="page-content">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="page-heading">
        <h1>Manage Courses</h1>
        <p>Add, view and manage academic courses.</p>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="course-summary">
        <h2><?php echo $totalCourses; ?></h2>
        <p>Total Available Courses</p>
    </div>

    <div class="form-container">

        <h2>Add New Course</h2>

        <form method="POST" class="course-form">

            <input
                type="text"
                name="course_name"
                placeholder="Course Name"
                maxlength="100"
                required
            >

            <input
                type="text"
                name="course_code"
                placeholder="Course Code"
                maxlength="20"
                required
            >

            <button type="submit" name="add_course">
                + Add Course
            </button>

        </form>

    </div>

    <div class="table-container">

        <h2>Course Directory</h2>

        <table>

            <thead>
                <tr>
                    <th>Course ID</th>
                    <th>Course Name</th>
                    <th>Course Code</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($totalCourses > 0): ?>

                    <?php foreach ($coursesList as $course): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($course['course_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($course['course_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($course['course_code']); ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this course?');">

                                    <input type="hidden"
                                           name="course_id"
                                           value="<?php echo $course['course_id']; ?>">

                                    <button type="submit"
                                            name="delete_course"
                                            class="delete-btn">
                                        Delete
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty-message">
                            No courses have been added yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>