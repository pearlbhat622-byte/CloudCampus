<?php
require_once 'config/cloud_database.php';

$message = "";

$departments = [
    "Computer Science and Engineering (CSE)",
    "Information Technology (IT)",
    "Electronics and Communication Engineering (ECE)",
    "Electrical Engineering (EE)",
    "Mechanical Engineering (ME)",
    "Civil Engineering (CE)"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $department = $_POST['department'] ?? '';
    $semester = $_POST['semester'] ?? '';

    if ($name === '') {
        $message = "Please enter your full name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";

    } elseif (!in_array($role, ['student', 'faculty'], true)) {
        $message = "Invalid account type.";

    } elseif (!in_array($department, $departments, true)) {
        $message = "Please select a valid department.";

    } elseif (
        $role === 'student' &&
        (!filter_var($semester, FILTER_VALIDATE_INT) ||
         (int)$semester < 1 ||
         (int)$semester > 8)
    ) {
        $message = "Please select a valid semester.";

    } else {

        try {
            $check = $cloud_conn->prepare(
                "SELECT user_id FROM users WHERE email = :email LIMIT 1"
            );

            $check->execute([':email' => $email]);

            if ($check->fetch()) {
                $message = "Email already registered.";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $cloud_conn->beginTransaction();

                $stmt = $cloud_conn->prepare(
                    "INSERT INTO users (name, email, password, role)
                     VALUES (:name, :email, :password, :role)
                     RETURNING user_id"
                );

                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashedPassword,
                    ':role' => $role
                ]);

                $userId = (int)$stmt->fetchColumn();

                if ($role === "student") {

                    $rollNo = "CC" . str_pad(
                        (string)$userId,
                        4,
                        "0",
                        STR_PAD_LEFT
                    );

                    $student = $cloud_conn->prepare(
                        "INSERT INTO students
                         (user_id, roll_no, department, semester)
                         VALUES (:user_id, :roll_no, :department, :semester)"
                    );

                    $student->execute([
                        ':user_id' => $userId,
                        ':roll_no' => $rollNo,
                        ':department' => $department,
                        ':semester' => (int)$semester
                    ]);

                } else {

                    $faculty = $cloud_conn->prepare(
                        "INSERT INTO faculty (user_id, department)
                         VALUES (:user_id, :department)"
                    );

                    $faculty->execute([
                        ':user_id' => $userId,
                        ':department' => $department
                    ]);
                }

                $cloud_conn->commit();

                header("Location: login.php?registered=1");
                exit();
            }

        } catch (PDOException $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }

            if ($e->getCode() === '23505') {
                $message = "Email already registered.";
            } else {
                error_log("CloudCampus registration error: " . $e->getMessage());
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | CloudCampus</title>

    <link rel="stylesheet" href="assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-brand">
        <h1>Cloud<span>Campus.</span></h1>
        <p>Your academic journey, beautifully organized.</p>
        <div class="brand-decoration">✦</div>
    </div>

    <div class="auth-form">

        <a href="index.php" class="back-link">← Back to Home</a>

        <h2>Create Account</h2>
        <p class="subtitle">Join CloudCampus today.</p>

        <?php if ($message): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name</label>
            <input
                type="text"
                name="name"
                placeholder="Enter your full name"
                required
            >

            <label>Email Address</label>
            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Minimum 8 characters"
                required
                minlength="8"
            >

            <label>Register As</label>
            <select name="role" id="role" required>
                <option value="">Select account type</option>
                <option value="student">Student</option>
                <option value="faculty">Faculty</option>
            </select>

            <label>Department</label>
            <select name="department" required>
                <option value="">Select Department</option>

                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo htmlspecialchars($dept); ?>">
                        <?php echo htmlspecialchars($dept); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <div id="semesterSection" style="display:none;">

                <label>Semester</label>

                <select name="semester" id="semester">
                    <option value="">Select Semester</option>

                    <?php for ($i = 1; $i <= 8; $i++): ?>
                        <option value="<?php echo $i; ?>">
                            Semester <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>

                </select>

            </div>

            <button type="submit">Create Account →</button>

        </form>

        <p class="switch-link">
            Already have an account?
            <a href="login.php">Sign In</a>
        </p>

    </div>

</div>

<script>
const roleSelect = document.getElementById("role");
const semesterSection = document.getElementById("semesterSection");
const semesterSelect = document.getElementById("semester");

function updateSemesterField() {

    if (roleSelect.value === "student") {
        semesterSection.style.display = "block";
        semesterSelect.required = true;
    } else {
        semesterSection.style.display = "none";
        semesterSelect.required = false;
        semesterSelect.value = "";
    }
}

roleSelect.addEventListener("change", updateSemesterField);

updateSemesterField();
</script>

</body>
</html>