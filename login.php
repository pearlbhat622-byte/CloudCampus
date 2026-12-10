<?php
ob_start();
session_start();

require_once 'config/cloud_database.php';

$message = "";

if (isset($_GET['registered'])) {
    $message = "Registration successful! Please sign in.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $cloud_conn->prepare(
            "SELECT user_id, name, email, password, role
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === "student") {
                header("Location: student/dashboard.php");
            } elseif ($user['role'] === "faculty") {
                header("Location: faculty/dashboard.php");
            } elseif ($user['role'] === "admin") {
                header("Location: admin/dashboard.php");
            } else {
                session_unset();
                session_destroy();
                $message = "Your account has an invalid role. Please contact the administrator.";
            }

            if (!$message) {
                exit();
            }

        } else {
            $message = "Incorrect email or password.";
        }

    } catch (PDOException $e) {
        error_log("CloudCampus login database error: " . $e->getMessage());
        $message = "Unable to sign in right now. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CloudCampus</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-container">

    <div class="auth-brand">
        <h1>Cloud<span>Campus.</span></h1>
        <p>Everything academic, in one place.</p>
        <div class="brand-decoration">✦</div>
    </div>

    <div class="auth-form">

        <a href="index.php" class="back-link">← Back to Home</a>

        <h2>Welcome Back!</h2>
        <p class="subtitle">Sign in to access your account.</p>

        <?php if ($message): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" required>

            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" required>

            <button type="submit">Sign In →</button>

        </form>

        <p class="switch-link">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

    </div>

</div>

</body>
</html>
