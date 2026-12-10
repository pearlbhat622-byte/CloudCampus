<?php
require_once "../includes/auth.php";
requireRole("admin");

require_once "../config/cloud_database.php";
require_once "../config/supabase.php";

/*
 * Recursively list objects in the configured Supabase bucket.
 * Supabase returns folders as entries without an object ID.
 */
function listSupabaseObjects($prefix = "", $depth = 0) {
    if ($depth > 20) {
        return [
            "success" => false,
            "error" => "Folder nesting is deeper than the supported limit.",
            "files" => 0,
            "bytes" => 0
        ];
    }

    $limit = 1000;
    $offset = 0;
    $fileCount = 0;
    $totalBytes = 0;

    do {
        $endpoint = rtrim(SUPABASE_URL, "/")
            . "/storage/v1/object/list/"
            . rawurlencode(SUPABASE_BUCKET);

        $payload = [
            "prefix" => $prefix,
            "limit" => $limit,
            "offset" => $offset,
            "sortBy" => [
                "column" => "name",
                "order" => "asc"
            ]
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                "apikey: " . SUPABASE_SECRET_KEY,
                "Content-Type: application/json"
            ],
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            return [
                "success" => false,
                "error" => $curlError ?: ($response ?: "Supabase returned HTTP " . $httpCode),
                "files" => $fileCount,
                "bytes" => $totalBytes
            ];
        }

        $items = json_decode($response, true);

        if (!is_array($items)) {
            return [
                "success" => false,
                "error" => "Supabase returned an unexpected response.",
                "files" => $fileCount,
                "bytes" => $totalBytes
            ];
        }

        foreach ($items as $item) {
            $name = $item["name"] ?? "";

            if ($name === "") {
                continue;
            }

            // Folder entries have no object ID. Explore them recursively.
            if (empty($item["id"])) {
                $folderPrefix = $prefix . $name . "/";
                $folderResult = listSupabaseObjects($folderPrefix, $depth + 1);

                if (!$folderResult["success"]) {
                    return $folderResult;
                }

                $fileCount += $folderResult["files"];
                $totalBytes += $folderResult["bytes"];
            } else {
                $fileCount++;
                $totalBytes += (int)($item["metadata"]["size"] ?? 0);
            }
        }

        $received = count($items);
        $offset += $limit;
    } while ($received === $limit);

    return [
        "success" => true,
        "error" => "",
        "files" => $fileCount,
        "bytes" => $totalBytes
    ];
}

$studentDocuments = 0;
$facultyMaterials = 0;
$databaseError = "";

try {
    $studentDocuments = (int)$cloud_conn->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    $facultyMaterials = (int)$cloud_conn->query("SELECT COUNT(*) FROM materials")->fetchColumn();
} catch (PDOException $e) {
    error_log("Cloud storage database counts failed: " . $e->getMessage());
    $databaseError = "Could not retrieve database upload counts.";
}

$storage = listSupabaseObjects();

function formatBytes($bytes) {
    $bytes = max(0, (float)$bytes);

    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . " GB";
    }

    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . " MB";
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . " KB";
    }

    return number_format($bytes, 0) . " bytes";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloud Storage Monitoring | CloudCampus</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background: #f8f5f0;
        }

        .cloud-page {
            padding: 30px;
        }

        .page-heading {
            margin-bottom: 8px;
            color: #593d2b;
        }

        .page-subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 22px;
            padding: 10px 18px;
            background: #76543e;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
        }

        .back-btn:hover {
            background: #593d2b;
        }

        .cloud-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .cloud-card {
            background: #fff;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .cloud-card p {
            color: #777;
            margin-bottom: 10px;
        }

        .cloud-card h2 {
            color: #593d2b;
            font-size: 27px;
        }

        .cloud-panel {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 22px;
        }

        .cloud-panel h2 {
            color: #593d2b;
            margin-bottom: 14px;
        }

        .provider-row {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #593d2b;
            margin: 12px 0;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            background: #4caf70;
        }

        .status-dot.error {
            background: #c7463b;
        }

        .notice {
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .notice.error {
            background: #fde8e8;
            color: #982d2d;
        }

        .notice.info {
            background: #f8f3ed;
            color: #76543e;
        }

        .refresh-btn {
            display: inline-block;
            padding: 10px 16px;
            background: #76543e;
            color: #fff;
            text-decoration: none;
            border-radius: 7px;
            margin-top: 12px;
        }

        .refresh-btn:hover {
            background: #593d2b;
        }

        .small-note {
            color: #888;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 12px;
        }

        @media (max-width: 600px) {
            .cloud-page {
                padding: 18px;
            }
        }
    </style>
</head>
<body>

<div class="dashboard">
    <aside class="sidebar">
        <h2>Cloud<span>Campus.</span></h2>
        <p>ADMIN MENU</p>

        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="students.php">♙ Students</a>
        <a href="faculty.php">♙ Faculty</a>
        <a href="courses.php">▤ Courses</a>
        <a href="materials.php">📚 Materials</a>
        <a href="cloud_storage.php" class="active">☁️ Cloud Storage</a>

        <br>
        <a href="../logout.php">↪ Logout</a>
    </aside>

    <main class="main-content cloud-page">
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

        <h1 class="page-heading">☁️ Cloud Storage Monitoring</h1>
        <p class="page-subtitle">
            Monitor files and storage usage in your Supabase cloud bucket.
        </p>

        <?php if ($databaseError): ?>
            <div class="notice error">
                <?= htmlspecialchars($databaseError) ?>
            </div>
        <?php endif; ?>

        <?php if (!$storage["success"]): ?>
            <div class="notice error">
                <strong>Could not retrieve live storage information.</strong><br>
                <?= htmlspecialchars($storage["error"]) ?>
                <br>Check your Supabase configuration and PHP cURL extension.
            </div>
        <?php endif; ?>

        <section class="cloud-grid">
            <div class="cloud-card">
                <p>Files in Cloud Storage</p>
                <h2>
                    <?= $storage["success"] ? number_format($storage["files"]) : "Unavailable" ?>
                </h2>
            </div>

            <div class="cloud-card">
                <p>Total Storage Used</p>
                <h2>
                    <?= $storage["success"] ? htmlspecialchars(formatBytes($storage["bytes"])) : "Unavailable" ?>
                </h2>
            </div>

            <div class="cloud-card">
                <p>Student Documents (Database)</p>
                <h2><?= number_format($studentDocuments) ?></h2>
            </div>

            <div class="cloud-card">
                <p>Faculty Materials (Database)</p>
                <h2><?= number_format($facultyMaterials) ?></h2>
            </div>
        </section>

        <section class="cloud-panel">
            <h2>Cloud Provider Status</h2>

            <div class="provider-row">
                <span class="status-dot <?= $storage["success"] ? "" : "error" ?>"></span>
                <strong>
                    <?= $storage["success"] ? "Supabase Storage is reachable" : "Supabase Storage status unavailable" ?>
                </strong>
            </div>

            <p>
                Provider: Supabase Storage<br>
                Bucket: <?= htmlspecialchars(SUPABASE_BUCKET) ?><br>
                Access: Private bucket using server-side credentials
            </p>

            <a href="cloud_storage.php" class="refresh-btn">↻ Refresh Storage Data</a>

            <p class="small-note">
                Storage usage is calculated from file metadata returned by Supabase.
                Database counts show the number of upload records saved by CloudCampus.
                These figures may differ if files were manually added to or removed from
                the bucket outside this application.
            </p>
        </section>

        <section class="cloud-panel">
            <h2>About This Monitor</h2>
            <p>
                This page requests the current object list from Supabase Storage and
                totals the file sizes reported by the cloud service. It also displays
                the upload-record counts stored in the CloudCampus PostgreSQL database.
            </p>
        </section>
    </main>
</div>

</body>
</html>
