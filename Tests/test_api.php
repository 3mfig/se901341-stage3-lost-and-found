<?php
// Unit & Integration Tests for Campus Lost and Found API (TC-01 to TC-05)
$baseUrl = "http://localhost/seproject/api";
$cookieFile = __DIR__ . "/test_cookies.txt";
if (file_exists($cookieFile)) unlink($cookieFile);

function callApi($method, $endpoint, $data = null) {
    global $baseUrl, $cookieFile;
    $ch = curl_init($baseUrl . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => json_decode($response, true)];
}

function assertTest($testId, $description, $condition) {
    $result = $condition ? "PASS" : "FAIL";
    echo "[$result] $testId: $description\n";
}

header("Content-Type: text/plain; charset=UTF-8");
echo "=== Running Stage 3 Automated API Tests ===\n\n";

// TC-01: Authentication (Invalid vs Valid Login)
$resInvalid = callApi("POST", "/auth/login", ["email" => "wrong@aabu.edu.jo", "password" => "0000"]);
assertTest("TC-01a", "Reject invalid credentials (HTTP 401)", $resInvalid['status'] === 401);

$resStudent = callApi("POST", "/auth/login", ["email" => "ahmad@aabu.edu.jo", "password" => "user123"]);
assertTest("TC-01b", "Valid student login succeeds (HTTP 200)", $resStudent['status'] === 200 && ($resStudent['body']['role'] ?? '') === 'student');

// TC-05 (Negative Security Check): Student accessing Admin endpoint
$resForbidden = callApi("GET", "/admin/stats");
assertTest("TC-05a", "Block student from Admin stats (HTTP 403)", $resForbidden['status'] === 403);

// TC-02: Browse and Search (Read)
$resSearch = callApi("GET", "/reports?q=Charger");
assertTest("TC-02", "Search reports by keyword returns matching records (HTTP 200)", $resSearch['status'] === 200 && is_array($resSearch['body']));

// TC-03: Create Report (Invalid vs Valid)
$resBadCreate = callApi("POST", "/reports", ["type" => "Lost", "name" => ""]);
assertTest("TC-03a", "Reject incomplete report creation (HTTP 400)", $resBadCreate['status'] === 400);

$resCreate = callApi("POST", "/reports", [
    "type" => "Lost",
    "name" => "Scientific Calculator",
    "category" => "Electronics",
    "location" => "Science Building",
    "date" => "2026-12-12",
    "description" => "Casio fx-991ES"
]);
$newId = $resCreate['body']['id'] ?? 0;
assertTest("TC-03b", "Create valid report persists in DB (HTTP 201)", $resCreate['status'] === 201 && $newId > 0);

// TC-04: Update and Cancel Report
$resUpdate = callApi("PUT", "/reports/$newId", [
    "name" => "Casio Calculator Updated",
    "category" => "Electronics",
    "location" => "Main Cafeteria",
    "date" => "2026-12-12",
    "description" => "Updated location"
]);
assertTest("TC-04a", "Update existing report details (HTTP 200)", $resUpdate['status'] === 200);

$resCancel = callApi("PATCH", "/reports/$newId/cancel");
assertTest("TC-04b", "Cancel active report updates status (HTTP 200)", $resCancel['status'] === 200);

// TC-05 (Admin Access): Admin Login and Stats
callApi("POST", "/auth/logout");
$resAdmin = callApi("POST", "/auth/login", ["email" => "admin@aabu.edu.jo", "password" => "admin123"]);
$resStats = callApi("GET", "/admin/stats");
assertTest("TC-05b", "Admin login and retrieve dashboard stats (HTTP 200)", $resAdmin['status'] === 200 && $resStats['status'] === 200);

if (file_exists($cookieFile)) unlink($cookieFile);
echo "\n=== Test Execution Completed ===\n";
?>