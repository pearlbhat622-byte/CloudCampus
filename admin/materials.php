<?php
require_once "../includes/auth.php";
requireRole("admin");

require_once "../config/cloud_database.php";
require_once "../config/supabase.php";
// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Handle material deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_material'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        die("Invalid request.");
    }

    $material_id = filter_input(INPUT_POST, 'material_id', FILTER_VALIDATE_INT);

    if (!$material_id) {
        $message = "Invalid material selected.";
        $messageType = "error";
    } else {
        try {
            $stmt = $cloud_conn->prepare(
                "SELECT storage_path FROM materials WHERE material_id = :id"
            );
            $stmt->execute([':id' => $material_id]);
            $material = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$material) {
                $message = "Material not found.";
                $messageType = "error";
            } else {
                $storagePath = $material['storage_path'];
                $encodedPath = implode("/", array_map("rawurlencode", explode("/", $storagePath)));

                $deleteUrl = rtrim(SUPABASE_URL, "/")
                           . "/storage/v1/object/"
                           . rawurlencode(SUPABASE_BUCKET)
                           . "/" . $encodedPath;

                $ch = curl_init($deleteUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => "DELETE",
                    CURLOPT_HTTPHEADER => [
                        "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                        "apikey: " . SUPABASE_SECRET_KEY
                    ],
                    CURLOPT_TIMEOUT => 30
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($response === false || $httpCode < 200 || $httpCode >= 300) {
                    error_log("Supabase material deletion failed: " . ($curlError ?: (string)$response));
                    $message = "Cloud deletion failed. The material record was not deleted.";
                    $messageType = "error";
                } else {
                    $deleteStmt = $cloud_conn->prepare(
                        "DELETE FROM materials WHERE material_id = :id"
                    );
                    $deleteStmt->execute([':id' => $material_id]);
                    $message = "Material deleted successfully!";
                    $messageType = "success";
                }
            }
        } catch (PDOException $e) {
            error_log("Admin material deletion failed: " . $e->getMessage());
            $message = "Unable to delete this material right now.";
            $messageType = "error";
        }
    }
}

// Fetch all uploaded materials
$sql = "
    SELECT
        m.material_id,
        m.filename,
        m.storage_path,
        m.upload_date,
        c.course_name,
        c.course_code,
        u.name AS faculty_name
    FROM materials m
    JOIN courses c ON m.course_id = c.course_id
    JOIN faculty f ON m.faculty_id = f.faculty_id
    JOIN users u ON f.user_id = u.user_id
    ORDER BY m.upload_date DESC
";

$materials = [];

try {
    $result = $cloud_conn->query($sql);
    $materialRows = $result->fetchAll(PDO::FETCH_ASSOC);

    foreach ($materialRows as $row) {
        // Generate a temporary signed URL for the private Supabase Storage object.
        $encodedPath = implode("/", array_map("rawurlencode", explode("/", $row['storage_path'])));
        $apiUrl = rtrim(SUPABASE_URL, "/")
                . "/storage/v1/object/sign/"
                . rawurlencode(SUPABASE_BUCKET)
                . "/" . $encodedPath;

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(["expiresIn" => 3600]),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . SUPABASE_SECRET_KEY,
                "apikey: " . SUPABASE_SECRET_KEY,
                "Content-Type: application/json"
            ],
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $row['signed_url'] = "";
        if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
            $data = json_decode($response, true);
            if (!empty($data['signedURL'])) {
                $signedPath = $data['signedURL'];
                if (strpos($signedPath, "http") === 0) {
                    $row['signed_url'] = $signedPath;
                } else {
                    $signedPath = ltrim($signedPath, "/");
                    if (strpos($signedPath, "storage/v1/") === 0) {
                        $row['signed_url'] = rtrim(SUPABASE_URL, "/") . "/" . $signedPath;
                    } else {
                        $row['signed_url'] = rtrim(SUPABASE_URL, "/") . "/storage/v1/" . $signedPath;
                    }
                }
            }
        }
        $materials[] = $row;
    }
} catch (PDOException $e) {
    error_log("Admin materials query failed: " . $e->getMessage());
    $message = "Unable to load materials right now.";
    $messageType = "error";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Materials Management | CloudCampus</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        body {
            background: #f8f5f0;
        }

        .content {
            padding: 35px;
        }

        .back-btn {
            display: inline-block;
            padding: 10px 18px;
            margin-bottom: 22px;
            background: #76543e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #593d2b;
            transform: translateX(-3px);
        }

        .page-title {
            color: #593d2b;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .materials-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .materials-card h2 {
            color: #593d2b;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f3ed;
            color: #593d2b;
        }

        td {
            color: #555;
        }

        .view-btn {
            display: inline-block;
            padding: 8px 14px;
            background: #76543e;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
        }

        .view-btn:hover {
            background: #593d2b;
        }

        .unavailable {
            color: #a32929;
            font-size: 13px;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .delete-btn {
    padding: 8px 14px;
    background: #f5e5e2;
    color: #a33b32;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    transition: 0.3s ease;
}

.delete-btn:hover {
    background: #a33b32;
    color: white;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.message.success {
    background: #e4f5e8;
    color: #236b36;
}

.message.error {
    background: #fde8e8;
    color: #a32929;
}
    </style>
</head>

<body>

<div class="content">

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

    <h1 class="page-title">📚 Materials Management</h1>

    <p class="subtitle">
        View and monitor all study materials uploaded by faculty.
    </p>

    <div class="materials-card">
        <?php if ($message): ?>
    <div class="message <?= $messageType ?>">
        <?= $message ?>
    </div>
<?php endif; ?>

        <h2>All Uploaded Materials</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                       <th>File Name</th>
<th>Course</th>
<th>Uploaded By</th>
<th>Upload Date</th>
<th>Action</th>
<th>Delete</th>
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
                                <?= htmlspecialchars($material['faculty_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($material['upload_date']) ?>
                            </td>

                            <td>
                                <?php if (!empty($material['signed_url'])): ?>
                                    <a class="view-btn"
                                       href="<?= htmlspecialchars($material['signed_url']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        View File ↗
                                    </a>
                                <?php else: ?>
                                    <span class="unavailable">Unavailable</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to permanently delete this material?');">

                                    <input type="hidden"
                                           name="material_id"
                                           value="<?= (int)$material['material_id'] ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit"
                                            name="delete_material"
                                            class="delete-btn">
                                        🗑️ Delete
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No study materials have been uploaded yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
                 </table>

        </div>

    </div>

</div>

</body>
</html>
