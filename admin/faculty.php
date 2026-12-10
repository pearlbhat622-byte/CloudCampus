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

// Add new faculty member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_faculty'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $department = $_POST['department'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter a valid name and email address.";
    } elseif (strlen($password) < 8) {
        $errorMessage = "Password must contain at least 8 characters.";
    } elseif (!in_array($department, $departments, true)) {
        $errorMessage = "Please select a valid department.";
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

            // Create faculty user account
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $userStmt = $cloud_conn->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (:name, :email, :password, 'faculty')
                RETURNING user_id
            ");

            $userStmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword
            ]);

            $userId = $userStmt->fetchColumn();

            // Create faculty record
            $facultyStmt = $cloud_conn->prepare("
                INSERT INTO faculty (user_id, department)
                VALUES (:user_id, :department)
            ");

            $facultyStmt->execute([
                'user_id' => $userId,
                'department' => $department
            ]);

            $cloud_conn->commit();

            $successMessage = "Faculty member added successfully!";

        } catch (Exception $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log("Admin faculty creation failed: " . $e->getMessage());
                $errorMessage = "Unable to add faculty member. Please try again.";
            } else {
                $errorMessage = $e->getMessage();
            }
        }
    }
}
// Edit existing faculty member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_faculty'])) {

    $userId = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = $_POST['department'] ?? '';

    if (!$userId || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter valid faculty details.";

    } elseif (!in_array($department, $departments, true)) {
        $errorMessage = "Please select a valid department.";

    } else {

        try {
            $cloud_conn->beginTransaction();

            // Verify faculty record
            $verify = $cloud_conn->prepare("
                SELECT user_id FROM faculty WHERE user_id = :user_id
            ");

            $verify->execute(['user_id' => $userId]);

            if (!$verify->fetch()) {
                throw new Exception("Faculty record not found.");
            }

            // Check duplicate email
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

            // Update user details
            $userUpdate = $cloud_conn->prepare("
                UPDATE users
                SET name = :name, email = :email
                WHERE user_id = :user_id AND role = 'faculty'
            ");

            $userUpdate->execute([
                'name' => $name,
                'email' => $email,
                'user_id' => $userId
            ]);

            // Update faculty department
            $facultyUpdate = $cloud_conn->prepare("
                UPDATE faculty
                SET department = :department
                WHERE user_id = :user_id
            ");

            $facultyUpdate->execute([
                'department' => $department,
                'user_id' => $userId
            ]);

            $cloud_conn->commit();

            $successMessage = "Faculty details updated successfully!";

        } catch (Exception $e) {

            if ($cloud_conn->inTransaction()) {
                $cloud_conn->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log("Faculty update failed: " . $e->getMessage());
                $errorMessage = "Unable to update faculty details.";
            } else {
                $errorMessage = $e->getMessage();
            }
        }
    }
}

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

        .add-faculty-form {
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
        <h1>Manage Faculty</h1>
        <p>View all faculty members registered on CloudCampus.</p>
    </div>

    <div class="faculty-summary">
        <h2><?php echo $totalFaculty; ?></h2>
        <p>Total Faculty Members</p>
    </div>
    <!-- Add Faculty Form -->
<div class="table-container add-faculty-form">

    <h2>＋ Add New Faculty</h2>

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

    <form method="POST" action="faculty.php">

        <div class="form-grid">

            <div class="form-group">
                <label>Faculty Name</label>
                <input type="text" name="name"
                       placeholder="Enter faculty name" required>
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

        </div>

        <button type="submit" name="add_faculty" class="add-btn">
            Add Faculty
        </button>

    </form>
</div>

    <div class="table-container">

        <h2>Faculty Directory</h2>

        <!-- Edit Faculty Form -->
<div class="table-container" id="editFacultySection"
     style="display: none; margin-bottom: 25px;">

    <h2>Edit Faculty Details</h2>

    <form method="POST" action="faculty.php">

        <input type="hidden" name="user_id" id="edit_faculty_id">

        <div class="form-grid">

            <div class="form-group">
                <label>Faculty Name</label>
                <input type="text" name="name"
                       id="edit_faculty_name" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       id="edit_faculty_email" required>
            </div>

            <div class="form-group">
                <label>Department</label>

                <select name="department"
                        id="edit_faculty_department" required>

                    <option value="">Select Department</option>

                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($dept) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

        </div>

        <button type="submit" name="edit_faculty" class="add-btn">
            Update Faculty
        </button>

        <button type="button" class="add-btn"
                onclick="closeFacultyEditForm()">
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
                    <th>Department</th>
                    <th>Registration Date</th>
                    <th>Actions</th>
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

<td>
    <button
        type="button"
        class="add-btn"
        style="margin-top: 0; padding: 8px 14px;"
        onclick="openFacultyEditForm(this)"
        data-id="<?= htmlspecialchars($member['user_id'], ENT_QUOTES, 'UTF-8') ?>"
        data-name="<?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>"
        data-email="<?= htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8') ?>"
        data-department="<?= htmlspecialchars($member['department'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    >
        Edit
    </button>
</td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty-message">
                        No faculty members have registered yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>
<script>
function openFacultyEditForm(button) {

    document.getElementById('edit_faculty_id').value = button.dataset.id;

    document.getElementById('edit_faculty_name').value = button.dataset.name;

    document.getElementById('edit_faculty_email').value = button.dataset.email;

    document.getElementById('edit_faculty_department').value = button.dataset.department;

    document.getElementById('editFacultySection').style.display = 'block';

    document.getElementById('editFacultySection').scrollIntoView({
        behavior: 'smooth'
    });
}

function closeFacultyEditForm() {
    document.getElementById('editFacultySection').style.display = 'none';
}
</script>

</body>
</html>