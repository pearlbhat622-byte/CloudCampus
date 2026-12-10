<?php

// Load local credentials
$localEnv = __DIR__ . '/local_env.php';

if (file_exists($localEnv)) {
    require_once $localEnv;
}

// Get database credentials
$host = getenv('DB_HOST');
$port = getenv('DB_PORT') ?: '5432';
$database = getenv('DB_NAME') ?: 'postgres';
$username = getenv('DB_USER');
error_log("DB_USER LENGTH: " . strlen($username));
error_log("DB_USER PREFIX: " . substr($username, 0, 9));
error_log("DB_USER HAS DOT: " . (strpos($username, '.') !== false ? "YES" : "NO"));
$password = getenv('DB_PASSWORD');

// Temporary diagnostic
error_log("DB_HOST: " . (!empty($host) ? "SET" : "MISSING"));
error_log("DB_USER: " . (!empty($username) ? "SET" : "MISSING"));
error_log("DB_PASSWORD: " . (!empty($password) ? "SET" : "MISSING"));
error_log("DB_PORT: " . (!empty(getenv('DB_PORT')) ? "SET" : "MISSING"));

if (!$host || !$username || !$password) {
    die("Database configuration is incomplete.");
}

try {

   $projectRef = substr($username, strlen('postgres.'));

$dsn = "pgsql:host=$host;port=$port;dbname=$database;sslmode=require;options='reference=$projectRef'";

    $cloud_conn = new PDO( $dsn,$username,$password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Cloud database connection failed.");

}

?>