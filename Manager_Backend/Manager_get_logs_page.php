<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

try {
    if (!file_exists('../Backend/db.php')) {
        throw new Exception("Database configuration file not found.");
    }
    require_once '../Backend/db.php';

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Kuhanin ang Department ID at Name ng Manager
    $stmtUser = $conn->prepare("SELECT u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $dept_id = $userData['dept_id'] ?? null;
    $dept_name = $userData['dept_name'] ?? 'Department';
    $stmtUser->close();

    if (!$dept_id) {
        echo json_encode(['status' => 'error', 'message' => 'No department assigned to this manager.']);
        exit();
    }

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    $role = $_GET['role'] ?? 'all';
    $date = $_GET['date'] ?? '';
    $search = trim($_GET['search'] ?? '');

    // Target query scoped sa dept_id ng Manager
    $whereClauses = ["u.dept_id = ?"];
    $params = [$dept_id];
    $types = "i";

    if ($role !== 'all' && !empty($role)) {
        $whereClauses[] = "u.role = ?";
        $params[] = $role;
        $types .= "s";
    }

    if (!empty($date)) {
        $whereClauses[] = "DATE(l.timestamp) = ?";
        $params[] = $date;
        $types .= "s";
    }

    if (!empty($search)) {
        $whereClauses[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR l.action LIKE ? OR l.item_name LIKE ?)";
        $searchParam = "%{$search}%";
        for ($i = 0; $i < 5; $i++) {
            $params[] = $searchParam;
            $types .= "s";
        }
    }

    $whereSQL = "WHERE " . implode(" AND ", $whereClauses);

    // Kuhanin ang Total Count ng Logs
    $countSQL = "SELECT COUNT(l.id) AS total FROM audit_logs l LEFT JOIN users u ON l.user_id = u.id {$whereSQL}";
    $stmtCount = $conn->prepare($countSQL);
    $stmtCount->bind_param($types, ...$params);
    $stmtCount->execute();
    $totalLogs = $stmtCount->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtCount->close();

    $totalPages = ceil($totalLogs / $limit);

    // Kuhanin ang Paginated Logs
    $logsSQL = "
        SELECT 
            l.id,
            l.action,
            l.item_name,
            l.timestamp,
            u.first_name,
            u.last_name,
            u.email,
            u.role
        FROM audit_logs l
        LEFT JOIN users u ON l.user_id = u.id
        {$whereSQL}
        ORDER BY l.timestamp DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmtLogs = $conn->prepare($logsSQL);
    $stmtLogs->bind_param($types, ...$params);
    $stmtLogs->execute();
    $logsRes = $stmtLogs->get_result();

    $logs = [];
    while ($row = $logsRes->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmtLogs->close();

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'total_logs' => $totalLogs,
        'data' => $logs
    ]);

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>