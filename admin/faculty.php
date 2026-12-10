<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Fetch all registered faculty members
$sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        u.created_at,
        f.department
    FROM users u
    INNER JOIN faculty f ON u.user_id = f.user_id
    ORDER BY u.user_id DESC
";

try {
    $stmt = $cloud_conn->query($sql);
    $facultyMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalFaculty = count($facultyMembers);
} catch (PDOException $e) {
    error_log("Admin faculty query failed: " . $e->getMessage());
    die("Unable to load faculty records right now.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Faculty | CloudCampus</title>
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

        .faculty-summary {
            background: #E8DCCB;
            padding: 22px;
            border-radius: 12px;
            width: 220px;
            margin-bottom: 30px;
        }

        .faculty-summary h2 {
            font-size: 30px;
            color: #49382C;
            margin: 0 0 5px;
        }

        .faculty-summary p {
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
            min-width: 650px;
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
        <h1>Manage Faculty</h1>
        <p>View all faculty members registered on CloudCampus.</p>
    </div>

    <div class="faculty-summary">
        <h2><?php echo $totalFaculty; ?></h2>
        <p>Total Faculty Members</p>
    </div>

    <div class="table-container">

        <h2>Faculty Directory</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Registration Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($totalFaculty > 0): ?>

                <?php foreach ($facultyMembers as $member): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($member['user_id']); ?></td>

                        <td><?php echo htmlspecialchars($member['name']); ?></td>

                        <td><?php echo htmlspecialchars($member['email']); ?></td>

                        <td>
                            <?php echo htmlspecialchars($member['department'] ?? 'Not assigned'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($member['created_at']); ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="empty-message">
                        No faculty members have registered yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>