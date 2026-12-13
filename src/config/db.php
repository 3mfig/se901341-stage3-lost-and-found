<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db   = 'seproject';
$user = 'root';
$pass = '';
$pdo  = null;
$lastError = '';

foreach (['3306', '3307', '3308'] as $port) {
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        break;
    } catch (PDOException $e) {
        $lastError = $e->getMessage();
    }
}

if (!$pdo) {
    http_response_code(500);
    echo json_encode(["message" => "Actual DB Error: " . $lastError]);
    exit;
}
?>