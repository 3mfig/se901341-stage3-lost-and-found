<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$route = trim($_GET['route'] ?? '', '/');
$input = json_decode(file_get_contents("php://input"), true) ?? [];

function respond($code, $data) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function requireAuth($adminOnly = false) {
    if (empty($_SESSION['user_id'])) {
        respond(401, ["message" => "Unauthorized. Please sign in first."]);
    }
    if ($adminOnly && ($_SESSION['role'] ?? '') !== 'admin') {
        respond(403, ["message" => "Forbidden. Admin access required."]);
    }
}

// ==========================================
// FR-1: Authentication and Roles
// ==========================================
if ($route === 'auth/login' && $method === 'POST') {
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    $stmt = $pdo->prepare("SELECT UserId, FullName, Email, password_hash, role FROM users WHERE Email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || ($user['password_hash'] !== $password && !password_verify($password, $user['password_hash']))) {
        respond(401, ["message" => "Invalid email or password."]);
    }

    $_SESSION['user_id'] = $user['UserId'];
    $_SESSION['role'] = $user['role'];
    respond(200, ["role" => $user['role'], "name" => $user['FullName']]);
}

if ($route === 'auth/logout' && $method === 'POST') {
    session_destroy();
    respond(200, ["message" => "Logged out successfully."]);
}

// ==========================================
// FR-2: Browse and Search Reports (Read)
// ==========================================
if (($route === 'reports' || $route === 'admin/reports') && $method === 'GET') {
    $isAdminRoute = ($route === 'admin/reports');
    requireAuth($isAdminRoute);

    $sql = "SELECT 
                r.ReportID AS id,
                r.ReportType AS type,
                r.ItemName AS name,
                c.CatagoryName AS category,
                r.Location AS location,
                r.ReportDate AS date,
                r.Description AS description,
                r.Status AS status,
                u.FullName AS ownerName
            FROM reports r
            JOIN users u ON r.userID = u.UserId
            JOIN categories c ON r.categoryID = c.CategoryID
            WHERE 1=1";
    $params = [];

    $kw = trim($_GET['q'] ?? $_GET['keyword'] ?? '');
    if ($kw !== '') {
        $sql .= " AND (r.ItemName LIKE ? OR r.Location LIKE ? OR r.Description LIKE ?)";
        $params[] = "%$kw%";
        $params[] = "%$kw%";
        $params[] = "%$kw%";
    }
    if (!empty($_GET['type'])) {
        $sql .= " AND r.ReportType = ?";
        $params[] = $_GET['type'];
    }
    if (!empty($_GET['category'])) {
        $sql .= " AND c.CatagoryName = ?";
        $params[] = $_GET['category'];
    }
    if (!empty($_GET['status'])) {
        $sql .= " AND r.Status = ?";
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['date'])) {
        $sql .= " AND r.ReportDate = ?";
        $params[] = $_GET['date'];
    }

    $sql .= " ORDER BY r.ReportID DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    respond(200, $stmt->fetchAll());
}

// Get Current User Reports
if ($route === 'reports/mine' && $method === 'GET') {
    requireAuth();
    $sql = "SELECT 
                r.ReportID AS id,
                r.ReportType AS type,
                r.ItemName AS name,
                c.CatagoryName AS category,
                r.Location AS location,
                r.ReportDate AS date,
                r.Description AS description,
                r.Status AS status
            FROM reports r
            JOIN categories c ON r.categoryID = c.CategoryID
            WHERE r.userID = ?
            ORDER BY r.ReportID DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id']]);
    respond(200, $stmt->fetchAll());
}

// ==========================================
// FR-3: Create New Report (Create)
// ==========================================
if ($route === 'reports' && $method === 'POST') {
    requireAuth();
    $type = $input['type'] ?? '';
    $name = trim($input['name'] ?? '');
    $catName = trim($input['category'] ?? '');
    $location = trim($input['location'] ?? '');
    $date = $input['date'] ?? '';
    $description = trim($input['description'] ?? '');

    if (!in_array($type, ['Lost', 'Found']) || !$name || !$catName || !$location || !$date) {
        respond(400, ["message" => "Please fill in all required fields."]);
    }

    $catStmt = $pdo->prepare("SELECT CategoryID FROM categories WHERE CatagoryName = ?");
    $catStmt->execute([$catName]);
    $cat = $catStmt->fetch();
    if (!$cat) {
        respond(400, ["message" => "Invalid category selected."]);
    }

    $stmt = $pdo->prepare("INSERT INTO reports (userID, categoryID, ReportType, ItemName, Description, Location, ReportDate, Status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
    $stmt->execute([$_SESSION['user_id'], $cat['CategoryID'], $type, $name, $description, $location, $date]);
    
    respond(201, ["id" => $pdo->lastInsertId(), "status" => "Active"]);
}

// ==========================================
// FR-4 & FR-5: Update or Cancel Report (Update)
// ==========================================
if (preg_match('#^(admin/)?reports/(\d+)(/cancel)?$#', $route, $m)) {
    $isAdmin = ($m[1] === 'admin/');
    $reportId = (int)$m[2];
    $isCancel = (($m[3] ?? '') === '/cancel');
    requireAuth($isAdmin);

    $stmt = $pdo->prepare("SELECT * FROM reports WHERE ReportID = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    if (!$report) {
        respond(404, ["message" => "Report not found."]);
    }
    if (!$isAdmin && $report['userID'] != $_SESSION['user_id']) {
        respond(403, ["message" => "You do not have permission to modify this report."]);
    }

    // Cancel Report
    if ($isCancel && $method === 'PATCH') {
        $upd = $pdo->prepare("UPDATE reports SET Status = 'Cancelled' WHERE ReportID = ?");
        $upd->execute([$reportId]);
        respond(200, ["message" => "Report cancelled successfully."]);
    }

    // Update Report Details
    if (!$isCancel && $method === 'PUT') {
        $name = trim($input['name'] ?? $report['ItemName']);
        $location = trim($input['location'] ?? $report['Location']);
        $date = $input['date'] ?? $report['ReportDate'];
        $description = trim($input['description'] ?? $report['Description']);
        $status = ($isAdmin && !empty($input['status'])) ? $input['status'] : $report['Status'];

        $categoryId = $report['categoryID'];
        if (!empty($input['category'])) {
            $catStmt = $pdo->prepare("SELECT CategoryID FROM categories WHERE CatagoryName = ?");
            $catStmt->execute([trim($input['category'])]);
            $cat = $catStmt->fetch();
            if ($cat) {
                $categoryId = $cat['CategoryID'];
            }
        }

        $upd = $pdo->prepare("UPDATE reports SET ItemName=?, categoryID=?, Location=?, ReportDate=?, Description=?, Status=? WHERE ReportID=?");
        $upd->execute([$name, $categoryId, $location, $date, $description, $status, $reportId]);
        respond(200, ["message" => "Report updated successfully."]);
    }
}

// ==========================================
// FR-5: Admin Dashboard Statistics
// ==========================================
if ($route === 'admin/stats' && $method === 'GET') {
    requireAuth(true);
    $stats = $pdo->query("
        SELECT 
            COALESCE(SUM(ReportType = 'Lost'), 0) AS totalLost,
            COALESCE(SUM(ReportType = 'Found'), 0) AS totalFound,
            COALESCE(SUM(Status = 'Active'), 0) AS active,
            COALESCE(SUM(Status = 'Resolved'), 0) AS resolved
        FROM reports
    ")->fetch();
    respond(200, $stats);
}

respond(404, ["message" => "Endpoint not found."]);
?>