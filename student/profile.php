<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('student');

$userId = $_SESSION['user_id'];

try {
    $stmt = $cloud_conn->prepare("
        SELECT
            u.name,
            u.email,
            u.created_at,
            s.roll_no,
            s.department,
            s.semester
        FROM users u
        INNER JOIN students s ON u.user_id = s.user_id
        WHERE u.user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute(['user_id' => $userId]);
    $student = $stmt->fetch();

    if (!$student) {
        die("Student profile not found.");
    }

} catch (PDOException $e) {
    error_log("CloudCampus student profile error: " . $e->getMessage());
    die("Unable to load your profile right now. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | CloudCampus</title>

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

        .profile-card {
            max-width: 750px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(73, 56, 44, 0.06);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee5da;
            margin-bottom: 25px;
        }

        .profile-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #E8DCCB;
            color: #49382C;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 28px;
            font-weight: bold;
        }

        .profile-header h2 {
            color: #49382C;
            margin-bottom: 5px;
        }

        .profile-header p {
            color: #827365;
        }

        .profile-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .detail-box {
            padding: 17px;
            background: #F7F3EC;
            border-radius: 9px;
        }

        .detail-box label {
            display: block;
            font-size: 12px;
            color: #827365;
            margin-bottom: 8px;
        }

        .detail-box p {
            color: #49382C;
            font-weight: 600;
            word-break: break-word;
        }

        .profile-footer {
            margin-top: 25px;
            color: #827365;
            font-size: 13px;
        }

        @media(max-width: 600px) {
            .profile-details {
                grid-template-columns: 1fr;
            }

            .page-content {
                padding: 20px;
            }

            .profile-card {
                padding: 22px;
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
        <h1>My Profile</h1>
        <p>View your personal and academic information.</p>
    </div>

    <div class="profile-card">

        <div class="profile-header">

            <div class="profile-avatar">
                <?php
                echo strtoupper(substr($student['name'], 0, 1));
                ?>
            </div>

            <div>
                <h2>
                    <?php echo htmlspecialchars($student['name']); ?>
                </h2>

                <p>Student Account</p>
            </div>

        </div>

        <div class="profile-details">

            <div class="detail-box">
                <label>Full Name</label>
                <p>
                    <?php echo htmlspecialchars($student['name']); ?>
                </p>
            </div>

            <div class="detail-box">
                <label>Email Address</label>
                <p>
                    <?php echo htmlspecialchars($student['email']); ?>
                </p>
            </div>

            <div class="detail-box">
                <label>Roll Number</label>
                <p>
                    <?php echo htmlspecialchars($student['roll_no']); ?>
                </p>
            </div>

            <div class="detail-box">
                <label>Department</label>
                <p>
                    <?php echo htmlspecialchars($student['department'] ?: 'Not assigned'); ?>
                </p>
            </div>

            <div class="detail-box">
                <label>Semester</label>
                <p>
                    <?php echo htmlspecialchars($student['semester'] ?: 'Not assigned'); ?>
                </p>
            </div>

            <div class="detail-box">
                <label>Account Type</label>
                <p>Student</p>
            </div>

        </div>

        <div class="profile-footer">
            Registered on:
            <?php echo date('d M Y', strtotime($student['created_at'])); ?>
        </div>

    </div>

</div>

</body>
</html>