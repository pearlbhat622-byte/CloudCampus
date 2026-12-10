<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('admin');

$departments = [
    'Computer Science and Engineering (CSE)',
    'Information Technology (IT)',
    'Electronics and Communication Engineering (ECE)',
    'Electrical Engineering (EE)',
    'Mechanical Engineering (ME)',
    'Civil Engineering (CE)'
];

$successMessage = '';
$errorMessage = '';

// Add new student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $department = $_POST['department'] ?? '';
    $semester = filter_var($_POST['semester'] ?? '', FILTER_VALIDATE_INT);

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter a valid name and email address.";
    } elseif (strlen($password) < 8) {
        $errorMessage = "Password must contain at least 8 characters.";
    } elseif (!in_array($department, $departments, true)) {
        $errorMessage = "Please select a valid department.";
    } elseif ($semester === false || $semester < 1 || $semester > 8) {
        $errorMessage = "Please select a valid semester.";
    } else {

        try {
            $cloud_conn->beginTransaction();

            // Check duplicate email
            $check = $cloud_conn->prepare(
                "SELECT user_id FROM users WHERE email = :email"
            );
            $check->execute(['email' => $email]);

            if ($check->fetch()) {
                throw new Exception("This email address is already registered.");
            }

            // Create user account
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $userStmt = $cloud_conn->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (:name, :email, :password, 'student')
                RETURNING user_id
            ");

            $userStmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword
            ]);

            $userId = $userStmt->fetchColumn();

            // Generate student roll number
            $rollNo = 'CC' . str_pad($userId, 4, '0', STR_PAD_LEFT);

            // Create student record
            $studentStmt = $cloud_conn->prepare("
                INSERT INTO students
                (user_id, roll_no, department, semester)
                VALUES (:user_id, :roll_no, :department, :semester)
            ");

            $studentStmt->execute([
                'user_id' => $userId,
                'roll_no' => $rollNo,
                'department' => $department,
                'semester' => $semester
            ]);

            $cloud_conn->commit();

            $successMessage = "Student added successfully! Roll Number: " . $rollNo;

        } catch (Exception $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log("Admin student creation failed: " . $e->getMessage());
                $errorMessage = "Unable to add student. Please try again.";
            } else {
                $errorMessage = $e->getMessage();
            }
        }
    }
}
// Edit existing student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {

    $userId = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = $_POST['department'] ?? '';
    $semester = filter_var($_POST['semester'] ?? '', FILTER_VALIDATE_INT);

    if (!$userId || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter valid student details.";
    } elseif (!in_array($department, $departments, true)) {
        $errorMessage = "Please select a valid department.";
    } elseif ($semester === false || $semester < 1 || $semester > 8) {
        $errorMessage = "Please select a valid semester.";
    } else {

        try {
            $cloud_conn->beginTransaction();

            // Verify that this user is a student
            $verify = $cloud_conn->prepare("
                SELECT user_id FROM students WHERE user_id = :user_id
            ");
            $verify->execute(['user_id' => $userId]);

            if (!$verify->fetch()) {
                throw new Exception("Student record not found.");
            }

            // Check whether another account uses this email
            $check = $cloud_conn->prepare("
                SELECT user_id FROM users
                WHERE email = :email AND user_id != :user_id
            ");

            $check->execute([
                'email' => $email,
                'user_id' => $userId
            ]);

            if ($check->fetch()) {
                throw new Exception("This email is already registered.");
            }

            // Update user information
            $userUpdate = $cloud_conn->prepare("
                UPDATE users
                SET name = :name, email = :email
                WHERE user_id = :user_id AND role = 'student'
            ");

            $userUpdate->execute([
                'name' => $name,
                'email' => $email,
                'user_id' => $userId
            ]);

            // Update academic information
            $studentUpdate = $cloud_conn->prepare("
                UPDATE students
                SET department = :department,
                    semester = :semester
                WHERE user_id = :user_id
            ");

            $studentUpdate->execute([
                'department' => $department,
                'semester' => $semester,
                'user_id' => $userId
            ]);

            $cloud_conn->commit();

            $successMessage = "Student details updated successfully!";

        } catch (Exception $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log("Student update failed: " . $e->getMessage());
                $errorMessage = "Unable to update student details.";
            } else {
                $errorMessage = $e->getMessage();
            }
        }
    }
}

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
        .add-student-form {
    margin-bottom: 30px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-top: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    color: #49382C;
    font-weight: 600;
    font-size: 14px;
}

.form-group input,
.form-group select {
    padding: 12px;
    border: 1px solid #ddd0c1;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    background: #fff;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #76543e;
}

.add-btn {
    margin-top: 22px;
    padding: 12px 24px;
    background: #76543e;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
}

.add-btn:hover {
    background: #593d2b;
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin: 15px 0;
}

.success {
    background: #e5f5e9;
    color: #26743b;
}

.error {
    background: #fde8e8;
    color: #a12b2b;
}

@media (max-width: 650px) {
    .form-grid {
        grid-template-columns: 1fr;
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
        <h1>Manage Students</h1>
        <p>View all students registered on CloudCampus.</p>
    </div>

    <div class="student-summary">
        <h2><?php echo $totalStudents; ?></h2>
        <p>Total Registered Students</p>
    </div>
    <!-- Add Student Form -->
<div class="table-container add-student-form">

    <h2>＋ Add New Student</h2>

    <?php if ($successMessage): ?>
        <div class="message success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="message error">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="students.php">

        <div class="form-grid">

            <div class="form-group">
                <label>Student Name</label>
                <input type="text" name="name"
                       placeholder="Enter student name" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="Enter email address" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Minimum 8 characters"
                       minlength="8" required>
            </div>

            <div class="form-group">
                <label>Department</label>
                <select name="department" required>
                    <option value="">Select Department</option>

                    <?php foreach ($departments as $department): ?>
                        <option value="<?= htmlspecialchars($department) ?>">
                            <?= htmlspecialchars($department) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Semester</label>
                <select name="semester" required>
                    <option value="">Select Semester</option>

                    <?php for ($i = 1; $i <= 8; $i++): ?>
                        <option value="<?= $i ?>">
                            Semester <?= $i ?>
                        </option>
                    <?php endfor; ?>

                </select>
            </div>

        </div>

        <button type="submit" name="add_student" class="add-btn">
            Add Student
        </button>

    </form>
</div>

    <div class="table-container">

        <h2>Student Directory</h2>
        <!-- Edit Student Form -->
<div class="form-container" id="editStudentSection" style="display: none;">

    <h2>Edit Student Details</h2>

    <form method="POST" action="students.php">

        <input type="hidden" name="user_id" id="edit_user_id">

        <div class="form-grid">

            <div class="form-group">
                <label>Student Name</label>
                <input type="text" name="name" id="edit_name" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="edit_email" required>
            </div>

            <div class="form-group">
                <label>Department</label>
                <select name="department" id="edit_department" required>
                    <option value="">Select Department</option>

                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($dept) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Semester</label>
                <select name="semester" id="edit_semester" required>
                    <option value="">Select Semester</option>

                    <?php for ($i = 1; $i <= 8; $i++): ?>
                        <option value="<?= $i ?>">Semester <?= $i ?></option>
                    <?php endfor; ?>

                </select>
            </div>

        </div>

        <button type="submit" name="edit_student" class="add-btn">
            Update Student
        </button>

        <button type="button" class="add-btn" onclick="closeEditForm()">
            Cancel
        </button>

    </form>
</div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Roll Number</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Actions</th>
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

<td>
    <button
        type="button"
        class="add-btn"
        style="margin-top: 0; padding: 8px 14px;"
        onclick="openEditForm(this)"
        data-id="<?= htmlspecialchars($student['user_id'], ENT_QUOTES, 'UTF-8') ?>"
        data-name="<?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?>"
        data-email="<?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?>"
        data-department="<?= htmlspecialchars($student['department'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        data-semester="<?= htmlspecialchars($student['semester'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    >
        Edit
    </button>
</td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty-message">
                        No students have registered yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>
<script>
function openEditForm(button) {

    document.getElementById('edit_user_id').value = button.dataset.id;
    document.getElementById('edit_name').value = button.dataset.name;
    document.getElementById('edit_email').value = button.dataset.email;
    document.getElementById('edit_department').value = button.dataset.department;
    document.getElementById('edit_semester').value = button.dataset.semester;

    document.getElementById('editStudentSection').style.display = 'block';

    document.getElementById('editStudentSection').scrollIntoView({
        behavior: 'smooth'
    });
}

function closeEditForm() {
    document.getElementById('editStudentSection').style.display = 'none';
}
</script>

</body>
</html>
