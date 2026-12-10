<?php
require_once "../config/cloud_database.php";
require_once "../config/supabase.php";
require_once "../includes/auth.php";

requireRole("faculty");

$user_id = $_SESSION['user_id'];
$message = "";
$messageType = "";

$stmt = $cloud_conn->prepare(
    "SELECT faculty_id FROM faculty WHERE user_id = :user_id"
);
$stmt->execute(['user_id' => $user_id]);
$faculty = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$faculty) {
    die("Faculty profile not found.");
}

$faculty_id = $faculty['faculty_id'];

// Fetch available courses
$coursesQuery = $cloud_conn->query(
    "SELECT course_id, course_name, course_code
     FROM courses
     ORDER BY course_name"
);
$courses = $coursesQuery->fetchAll();

// Handle upload
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_FILES['material']) ||
        $_FILES['material']['error'] !== UPLOAD_ERR_OK) {

        $message = "Please select a valid file.";
        $messageType = "error";

    } else {

        $course_id = filter_input(
            INPUT_POST,
            'course_id',
            FILTER_VALIDATE_INT
        );

        $file = $_FILES['material'];
        $originalName = basename($file['name']);
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        $allowedTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $maxSize = 10 * 1024 * 1024;

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!$course_id) {
            $message = "Please select a course.";
            $messageType = "error";

        } elseif (!isset($allowedTypes[$extension]) ||
                  $mimeType !== $allowedTypes[$extension]) {

            $message = "Only PDF, JPG and PNG files are allowed.";
            $messageType = "error";

        } elseif ($file['size'] > $maxSize) {

            $message = "File size must not exceed 10 MB.";
            $messageType = "error";

        } else {

            // Confirm selected course exists
            $check = $cloud_conn->prepare(
                "SELECT course_id FROM courses WHERE course_id = :course_id"
            );
            $check->execute(['course_id' => $course_id]);

            if ($check->fetchColumn() === false) {

                $message = "Selected course does not exist.";
                $messageType = "error";

            } else {

                // Generate a unique cloud storage path
                $safeName = bin2hex(random_bytes(16))
                          . "." . $extension;

                $storagePath = "faculty_" . $faculty_id
                             . "/" . $safeName;

                $uploadUrl = rtrim(SUPABASE_URL, "/")
                           . "/storage/v1/object/"
                           . SUPABASE_BUCKET
                           . "/" . $storagePath;

                // Upload file to Supabase
                $fileContent = file_get_contents($file['tmp_name']);

                $ch = curl_init($uploadUrl);

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $fileContent,
                    CURLOPT_HTTPHEADER => [
                        "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                        "apikey: " . SUPABASE_SECRET_KEY,
                        "Content-Type: " . $mimeType,
                        "x-upsert: false"
                    ]
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);

                curl_close($ch);

                if ($response === false || $httpCode < 200 ||
                    $httpCode >= 300) {

                    $message = "Cloud upload failed. "
                             . htmlspecialchars($curlError ?: $response);
                    $messageType = "error";

                } else {

                    // Save file information in Supabase PostgreSQL
                    try {
                        $insert = $cloud_conn->prepare(
                            "INSERT INTO materials
                             (faculty_id, course_id, filename, storage_path)
                             VALUES (:faculty_id, :course_id, :filename, :storage_path)"
                        );

                        $insert->execute([
                            'faculty_id' => $faculty_id,
                            'course_id' => $course_id,
                            'filename' => $originalName,
                            'storage_path' => $storagePath
                        ]);

                        $message = "Material uploaded successfully!";
                        $messageType = "success";

                    } catch (PDOException $e) {

                        // Remove cloud object if database insert fails
                        $deleteUrl = rtrim(SUPABASE_URL, "/")
                                   . "/storage/v1/object/"
                                   . SUPABASE_BUCKET
                                   . "/" . $storagePath;

                        $delete = curl_init($deleteUrl);

                        curl_setopt_array($delete, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CUSTOMREQUEST => "DELETE",
                            CURLOPT_HTTPHEADER => [
                                "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                                "apikey: " . SUPABASE_SECRET_KEY
                            ]
                        ]);

                        curl_exec($delete);
                        curl_close($delete);

                        $message = "File uploaded, but database saving failed.";
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

// Fetch materials uploaded by this faculty member
$list = $cloud_conn->prepare(
    "SELECT m.material_id, m.filename, m.upload_date,
            c.course_name, c.course_code
     FROM materials m
     JOIN courses c ON m.course_id = c.course_id
     WHERE m.faculty_id = :faculty_id
     ORDER BY m.upload_date DESC"
);

$list->execute(['faculty_id' => $faculty_id]);
$materials = $list->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Upload Materials | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .content {
            padding: 35px;
        }

        .upload-card, .materials-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .upload-card h2, .materials-card h2 {
            color: #593d2b;
            margin-bottom: 20px;
        }

        .upload-form label {
            display: block;
            margin: 15px 0 7px;
            font-weight: 600;
        }

        .upload-form input,
        .upload-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            box-sizing: border-box;
        }

        .upload-btn {
            margin-top: 20px;
            padding: 12px 22px;
            border: none;
            border-radius: 7px;
            background: #76543e;
            color: white;
            cursor: pointer;
        }

        .upload-btn:hover {
            background: #593d2b;
        }

        .message {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            background: #e4f5e8;
            color: #236b36;
        }

        .error {
            background: #fde8e8;
            color: #a32929;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            color: #593d2b;
            background: #f8f3ed;
        }

.back-btn {
    display: inline-block;
    padding: 10px 18px;
    margin-bottom: 22px;
    background: #76543e;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    transition: 0.3s ease;
}

.back-btn:hover {
    background: #593d2b;
    transform: translateX(-3px);
}

    </style>
</head>

<body>

<div class="content">
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

    <h1>Faculty Materials</h1>
    <p>Upload and manage your course materials.</p>

    <div class="upload-card">

        <h2>Upload New Material</h2>

        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data"
              class="upload-form">

            <label>Select Course</label>

            <select name="course_id" required>
                <option value="">Choose a course</option>

                <?php foreach ($courses as $course): ?>
                    <option value="<?= $course['course_id'] ?>">
                        <?= htmlspecialchars($course['course_code']
                            . " - " . $course['course_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Select Material</label>

            <input type="file"
                   name="material"
                   accept=".pdf,.jpg,.jpeg,.png"
                   required>

            <small>Accepted formats: PDF, JPG, PNG. Maximum size: 10 MB.</small>

            <br>

            <button type="submit" class="upload-btn">
                Upload to Cloud
            </button>

        </form>

    </div>

    <div class="materials-card">

        <h2>Previously Uploaded Materials</h2>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Course</th>
                        <th>Upload Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($materials) > 0): ?>

                    <?php foreach ($materials as $material): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($material['filename']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $material['course_code'] . " - "
                                    . $material['course_name']
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($material['upload_date']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3">No materials uploaded yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
