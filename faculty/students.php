<?php
require_once '../config/cloud_database.php';
require_once '../includes/auth.php';

requireRole('faculty');

try {
    $stmt = $cloud_conn->query("
        SELECT
            s.student_id,
            s.roll_no,
            s.department,
            s.semester,
            u.name,
            u.email
        FROM students s
        INNER JOIN users u ON s.user_id = u.user_id
        WHERE u.role = 'student'
        ORDER BY u.name ASC
    ");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $students = [];
    $loadError = "Unable to load student records right now. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students | CloudCampus</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        .page-content {
            padding: 35px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #49382C;
            margin: 0 0 8px;
        }

        .page-heading p {
            color: #827365;
            margin: 0;
        }

        .students-summary,
        .table-container {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 4px 18px rgba(73, 56, 44, 0.06);
        }

        .students-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .summary-label {
            color: #827365;
            margin: 0 0 7px;
            font-size: 14px;
        }

        .summary-number {
            color: #49382C;
            font-size: 30px;
            font-weight: 700;
            margin: 0;
        }

        .search-box {
            width: min(100%, 320px);
            padding: 12px 14px;
            border: 1px solid #D9C9B7;
            border-radius: 8px;
            font: inherit;
            outline: none;
        }

        .search-box:focus {
            border-color: #8A6D55;
            box-shadow: 0 0 0 3px rgba(138, 109, 85, 0.12);
        }

        .table-container {
            overflow-x: auto;
        }

        .table-heading {
            color: #49382C;
            margin: 0 0 18px;
        }

        table {
            width: 100%;
            min-width: 720px;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 14px;
            text-align: left;
            border-bottom: 1px solid #eee5da;
        }

        th {
            color: #6F5B4A;
            background: #FAF7F3;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        td {
            color: #49382C;
            font-size: 14px;
        }

        tbody tr:hover {
            background: #FCFAF7;
        }

        .student-name {
            font-weight: 600;
        }

        .empty-state,
        .error-message {
            padding: 18px;
            border-radius: 8px;
            color: #827365;
            background: #FAF7F3;
        }

        .error-message {
            color: #9B3434;
            background: #FFF2F0;
            margin-bottom: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #6F5B4A;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 700px) {
            .page-content {
                padding: 20px 14px;
            }

            .students-summary,
            .table-container {
                padding: 18px;
            }
        }
    </style>
</head>

<body>
<div class="dashboard">
    <aside class="sidebar">
        <h2>Cloud<span>Campus.</span></h2>
        <p>FACULTY MENU</p>

        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="students.php" class="active">♙ Students</a>
        <a href="attendance.php">◷ Attendance</a>
        <a href="results.php">▤ Results</a>
        <a href="upload_material.php">☁ Upload study Materials</a>

        <br>
        <a href="../logout.php">↪ Logout</a>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <h1>Students</h1>
            <div class="profile">
                <?php echo htmlspecialchars($_SESSION['name'] ?? 'Faculty'); ?>
            </div>
        </div>

        <div class="page-content">
            <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

            <div class="page-heading">
                <h1>Student Directory</h1>
                <p>View the students registered on CloudCampus.</p>
            </div>

            <?php if (isset($loadError)): ?>
                <div class="error-message"><?php echo htmlspecialchars($loadError); ?></div>
            <?php endif; ?>

            <section class="students-summary">
                <div>
                    <p class="summary-label">Total registered students</p>
                    <p class="summary-number"><?php echo count($students); ?></p>
                </div>

                <input
                    type="search"
                    id="studentSearch"
                    class="search-box"
                    placeholder="Search by name, roll number or email..."
                    aria-label="Search students"
                >
            </section>

            <section class="table-container">
                <h3 class="table-heading">All Students</h3>

                <?php if (count($students) > 0): ?>
                    <table id="studentsTable">
                        <thead>
                            <tr>
                                <th>Sr. No.</th>
                                <th>Student Name</th>
                                <th>Roll Number</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Semester</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $index => $student): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td class="student-name"><?php echo htmlspecialchars($student['name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['roll_no'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['department'] ?: 'Not added'); ?></td>
                                    <td><?php echo !empty($student['semester']) ? htmlspecialchars((string)$student['semester']) : 'Not added'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p id="noSearchResults" class="empty-state" style="display:none;">No students match your search.</p>
                <?php else: ?>
                    <p class="empty-state">No student records are available yet.</p>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<script>
const searchInput = document.getElementById('studentSearch');
const studentsTable = document.getElementById('studentsTable');
const noSearchResults = document.getElementById('noSearchResults');

if (searchInput && studentsTable) {
    searchInput.addEventListener('input', function () {
        const searchTerm = this.value.toLowerCase().trim();
        const rows = studentsTable.querySelectorAll('tbody tr');
        let visibleRows = 0;

        rows.forEach(function (row) {
            const matches = row.textContent.toLowerCase().includes(searchTerm);
            row.style.display = matches ? '' : 'none';
            if (matches) visibleRows++;
        });

        noSearchResults.style.display = visibleRows === 0 ? 'block' : 'none';
        studentsTable.style.display = visibleRows === 0 ? 'none' : 'table';
    });
}
</script>
</body>
</html>
