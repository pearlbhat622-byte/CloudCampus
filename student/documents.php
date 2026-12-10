<?php
require_once "../includes/auth.php";
requireRole("student");

require_once "../config/cloud_database.php";
require_once "../config/supabase.php";

$user_id = $_SESSION['user_id'];

// Get student ID from Supabase PostgreSQL
try {
    $stmt = $cloud_conn->prepare(
        "SELECT student_id FROM students WHERE user_id = :user_id"
    );
    $stmt->execute(['user_id' => $user_id]);
    $student = $stmt->fetch();

    if (!$student) {
        die("Student record not found.");
    }

    $student_id = (int)$student['student_id'];

} catch (PDOException $e) {
    error_log("CloudCampus documents student lookup error: " . $e->getMessage());
    die("Unable to load your documents right now. Please try again later.");
}

$message = "";
$messageType = "";

// Generate a signed download URL for a private file
function getSignedUrl($path) {
    $encodedPath = implode("/", array_map("rawurlencode", explode("/", $path)));

    $url = rtrim(SUPABASE_URL, "/")
        . "/storage/v1/object/sign/"
        . rawurlencode(SUPABASE_BUCKET)
        . "/" . $encodedPath;

    $data = json_encode(["expiresIn" => 300]);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_HTTPHEADER => [
            "apikey: " . SUPABASE_SECRET_KEY,
            "Authorization: Bearer " . SUPABASE_SECRET_KEY,
            "Content-Type: application/json"
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $result = json_decode($response, true);

   if ($status >= 200 && $status < 300 && !empty($result['signedURL'])) {

    $signedPath = $result['signedURL'];

    if (strpos($signedPath, '/storage/v1/') !== 0) {
        $signedPath = '/storage/v1' . $signedPath;
    }

    return rtrim(SUPABASE_URL, '/') . $signedPath;
}

    return null;
}

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {

    $file = $_FILES['document'];

    $allowedTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = "File upload failed. Please try again.";
        $messageType = "error";

    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $message = "File size must not exceed 10 MB.";
        $messageType = "error";

    } else {

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes, true)) {

            $message = "Only PDF, JPG and PNG files are allowed.";
            $messageType = "error";

        } else {

            $originalName = basename($file['name']);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            $extensions = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            ];

            if (!isset($extensions[$mimeType]) ||
                $extension !== $extensions[$mimeType]) {

                $message = "File extension does not match its content.";
                $messageType = "error";

            } else {

                $safeName = bin2hex(random_bytes(16)) . "." . $extension;

                $storagePath = "student_" . $student_id . "/" . $safeName;

                $encodedPath = implode(
                    "/",
                    array_map("rawurlencode", explode("/", $storagePath))
                );

                $uploadUrl = rtrim(SUPABASE_URL, "/")
                    . "/storage/v1/object/"
                    . rawurlencode(SUPABASE_BUCKET)
                    . "/" . $encodedPath;

                $fileContent = file_get_contents($file['tmp_name']);

                $ch = curl_init($uploadUrl);

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $fileContent,
                    CURLOPT_HTTPHEADER => [
                        "apikey: " . SUPABASE_SECRET_KEY,
                        "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                        "Content-Type: " . $mimeType,
                        "x-upsert: false"
                    ],
                    CURLOPT_TIMEOUT => 60
                ]);

                $response = curl_exec($ch);
                $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                curl_close($ch);

                if ($status >= 200 && $status < 300) {

                    try {
                        $insert = $cloud_conn->prepare("
                            INSERT INTO documents
                                (student_id, filename, s3_key)
                            VALUES
                                (:student_id, :filename, :s3_key)
                        ");

                        $insert->execute([
                            'student_id' => $student_id,
                            'filename' => $originalName,
                            's3_key' => $storagePath
                        ]);

                        $message = "Document uploaded successfully to cloud storage!";
                        $messageType = "success";

                    } catch (PDOException $e) {
                        error_log("CloudCampus document record insert error: " . $e->getMessage());

                        // Remove the uploaded cloud file if its database record fails
                        $deleteUrl = rtrim(SUPABASE_URL, "/")
                            . "/storage/v1/object/"
                            . rawurlencode(SUPABASE_BUCKET)
                            . "/" . $encodedPath;

                        $delete = curl_init($deleteUrl);

                        curl_setopt_array($delete, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CUSTOMREQUEST => "DELETE",
                            CURLOPT_HTTPHEADER => [
                                "apikey: " . SUPABASE_SECRET_KEY,
                                "Authorization: Bearer " . SUPABASE_SECRET_KEY
                            ],
                            CURLOPT_TIMEOUT => 30
                        ]);

                        curl_exec($delete);
                        curl_close($delete);

                        $message = "File uploaded, but its database record could not be saved.";
                        $messageType = "error";
                    }

                } else {

                    $message = "Cloud upload failed. Please check your Supabase bucket and configuration.";
                    $messageType = "error";
                }
            }
        }
    }
}

// Fetch documents belonging only to this student from Supabase PostgreSQL
try {
    $documentsQuery = $cloud_conn->prepare("
        SELECT document_id, filename, s3_key, upload_date
        FROM documents
        WHERE student_id = :student_id
        ORDER BY upload_date DESC
    ");

    $documentsQuery->execute(['student_id' => $student_id]);
    $documents = $documentsQuery->fetchAll();

} catch (PDOException $e) {
    error_log("CloudCampus documents list query error: " . $e->getMessage());
    die("Unable to retrieve your documents right now. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Documents | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        body {
            background: #F7F3EC;
        }

        .documents-container {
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

        .upload-card,
        .documents-card {
            background: white;
            border: 1px solid #E8DCCB;
            border-radius: 13px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .upload-card h2,
        .documents-card h2 {
            color: #49382C;
            margin-bottom: 15px;
        }

        .upload-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        input[type="file"] {
            padding: 12px;
            border: 1px solid #E8DCCB;
            border-radius: 7px;
            background: #F7F3EC;
            max-width: 100%;
        }

        .upload-btn {
            background: #49382C;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 7px;
            cursor: pointer;
        }

        .upload-btn:hover {
            background: #30251F;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            background: #E5F3E8;
            color: #28643A;
        }

        .error {
            background: #FBE8E5;
            color: #963D32;
        }

        .documents-table {
            width: 100%;
            border-collapse: collapse;
        }

        .documents-table th,
        .documents-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #E8DCCB;
        }

        .documents-table th {
            background: #F7F3EC;
            color: #49382C;
        }

        .documents-table td {
            color: #625348;
        }

        .view-btn {
            color: #49382C;
            font-weight: bold;
            text-decoration: none;
        }

        .view-btn:hover {
            text-decoration: underline;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #827365;
        }

        .back-btn {
            display: inline-block;
            padding: 11px 20px;
            background: #49382C;
            color: white;
            border-radius: 7px;
            text-decoration: none;
        }

        .back-btn:hover {
            background: #30251F;
        }

        @media(max-width: 650px) {
            .documents-container {
                padding: 18px;
            }

            .documents-table th,
            .documents-table td {
                padding: 10px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<div class="documents-container">

    <div class="page-heading">
        <h1>My Documents</h1>
        <p>Upload and access your academic documents securely.</p>
    </div>

    <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="upload-card">

        <h2>Upload a Document</h2>

        <p style="color:#827365; margin-bottom:18px;">
            Supported formats: PDF, JPG and PNG. Maximum size: 10 MB.
        </p>

        <form method="POST" enctype="multipart/form-data" class="upload-form">

            <input
                type="file"
                name="document"
                accept=".pdf,.jpg,.jpeg,.png"
                required
            >

            <button type="submit" class="upload-btn">
                Upload to Cloud
            </button>

        </form>

    </div>

    <div class="documents-card">

        <h2>Uploaded Documents</h2>

        <?php if (count($documents) > 0): ?>

            <div style="overflow-x:auto;">

                <table class="documents-table">

                    <thead>
                        <tr>
                            <th>S.No.</th>
                            <th>Document Name</th>
                            <th>Upload Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $count = 1;

                    foreach ($documents as $doc):
                        $signedUrl = getSignedUrl($doc['s3_key']);
                    ?>

                        <tr>
                            <td><?php echo $count++; ?></td>

                            <td>
                                <?php echo htmlspecialchars($doc['filename']); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($doc['upload_date'])); ?>
                            </td>

                            <td>
                                <?php if ($signedUrl): ?>
                                    <a
                                        href="<?php echo htmlspecialchars($signedUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="view-btn"
                                    >
                                        View Document
                                    </a>
                                <?php else: ?>
                                    Unavailable
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">
                <h3>No Documents Uploaded</h3>
                <p>Your uploaded documents will appear here.</p>
            </div>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>