<?php
require_once "../config/cloud_database.php";
require_once "../config/supabase.php";
require_once "../includes/auth.php";

requireRole("student");

$user_id = $_SESSION['user_id'];

// Fetch all uploaded course materials
$sql = "
    SELECT m.material_id, m.filename, m.storage_path,
           m.upload_date, c.course_name, c.course_code
    FROM materials m
    JOIN courses c ON m.course_id = c.course_id
    ORDER BY m.upload_date DESC
";

$result = $cloud_conn->query($sql);

$materials = [];

while ($row = $result->fetch(PDO::FETCH_ASSOC)) {

    // Generate a temporary signed URL
    $apiUrl = rtrim(SUPABASE_URL, "/")
            . "/storage/v1/object/sign/"
            . SUPABASE_BUCKET
            . "/" . implode("/", array_map(
                "rawurlencode",
                explode("/", $row['storage_path'])
            ));

    $ch = curl_init($apiUrl);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            "expiresIn" => 3600
        ]),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . SUPABASE_SECRET_KEY,
            "apikey: " . SUPABASE_SECRET_KEY,
            "Content-Type: application/json"
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $row['signed_url'] = "";

    if ($response !== false && $httpCode >= 200 && $httpCode < 300) {

        $data = json_decode($response, true);

        if (!empty($data['signedURL'])) {

            $signedPath = $data['signedURL'];

            if (strpos($signedPath, 'http') === 0) {
                $row['signed_url'] = $signedPath;
            } else {
                if (strpos($signedPath, '/storage/v1/') === 0) {
                    $relativePath = $signedPath;
                } else {
                    $relativePath = '/storage/v1/' . ltrim($signedPath, '/');
                }

                $row['signed_url'] = rtrim(SUPABASE_URL, '/') . $relativePath;
            }
        }
    }

    $materials[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Study Materials | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        body {
            background: #f8f5f0;
        }

        .content {
            padding: 35px;
        }

        .content h1 {
            color: #593d2b;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 22px;
        }

        .material-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .file-icon {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .material-card h3 {
            color: #593d2b;
            margin-bottom: 10px;
            word-break: break-word;
        }

        .material-card p {
            color: #777;
            margin: 8px 0;
            font-size: 14px;
        }

        .download-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #76543e;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .download-btn:hover {
            background: #593d2b;
        }

        .unavailable {
            color: #a32929;
            font-size: 13px;
            margin-top: 12px;
        }

        .empty-state {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
            color: #777;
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


    <h1>Study Materials</h1>

    <p class="subtitle">
        Access notes and learning resources uploaded by your faculty.
    </p>

    <?php if (count($materials) > 0): ?>

        <div class="materials-grid">

            <?php foreach ($materials as $material): ?>

                <div class="material-card">

                    <div class="file-icon">📄</div>

                    <h3>
                        <?= htmlspecialchars($material['filename']) ?>
                    </h3>

                    <p>
                        <strong>Course:</strong>
                        <?= htmlspecialchars(
                            $material['course_code'] . " - "
                            . $material['course_name']
                        ) ?>
                    </p>

                    <p>
                        <strong>Uploaded:</strong>
                        <?= htmlspecialchars($material['upload_date']) ?>
                    </p>

                    <?php if (!empty($material['signed_url'])): ?>

                        <a class="download-btn"
                           href="<?= htmlspecialchars($material['signed_url']) ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            View / Download
                        </a>

                    <?php else: ?>

                        <p class="unavailable">
                            File temporarily unavailable.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <h2>No Materials Available Yet</h2>
            <p>Your faculty haven't uploaded any study materials yet.</p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
