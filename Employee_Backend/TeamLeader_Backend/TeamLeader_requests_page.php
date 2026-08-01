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

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['team_leader', 'manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Kuhanin ang Department ID ng Team Leader
    $stmtUser = $conn->prepare("SELECT u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $dept_id = $userData['dept_id'] ?? 0;
    $dept_name = $userData['dept_name'] ?? 'Department';
    $stmtUser->close();

    $tab = $_GET['tab'] ?? 'pending';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');

    $whereClauses = ["ar.dept_id = ?"];
    $params = [$dept_id];
    $types = "i";

    if ($tab === 'pending') {
        $whereClauses[] = "ar.status = 'pending'";
    } else {
        $whereClauses[] = "ar.status IN ('endorsed', 'approved', 'declined', 'rejected')";
    }

    if (!empty($search)) {
        $whereClauses[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR COALESCE(f.display_name, fo.name) LIKE ?)";
        $searchParam = "%{$search}%";
        for ($i = 0; $i < 3; $i++) {
            $params[] = $searchParam;
            $types .= "s";
        }
    }

    $whereSQL = "WHERE " . implode(" AND ", $whereClauses);

    // Kuhanin ang Total Count
    $countSQL = "
        SELECT COUNT(ar.id) AS total 
        FROM access_requests ar
        LEFT JOIN users u ON ar.user_id = u.id
        LEFT JOIN files f ON ar.file_id = f.id AND ar.item_type = 'file'
        LEFT JOIN folders fo ON ar.file_id = fo.id AND ar.item_type = 'folder'
        $whereSQL
    ";
    $stmtCount = $conn->prepare($countSQL);
    $stmtCount->bind_param($types, ...$params);
    $stmtCount->execute();
    $totalRecords = $stmtCount->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtCount->close();

    $totalPages = ceil($totalRecords / $limit) ?: 1;

    // Kuhanin ang Paginated Data
    $dataSQL = "
        SELECT 
            ar.id, ar.item_type, ar.reason, ar.status, ar.request_date,
            CONCAT(u.first_name, ' ', u.last_name) AS requester_name,
            u.email AS requester_email,
            COALESCE(f.display_name, fo.name) AS item_name
        FROM access_requests ar
        LEFT JOIN users u ON ar.user_id = u.id
        LEFT JOIN files f ON ar.file_id = f.id AND ar.item_type = 'file'
        LEFT JOIN folders fo ON ar.file_id = fo.id AND ar.item_type = 'folder'
        $whereSQL
        ORDER BY ar.request_date DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmtData = $conn->prepare($dataSQL);
    $stmtData->bind_param($types, ...$params);
    $stmtData->execute();
    $result = $stmtData->get_result();

    $requests = [];
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    $stmtData->close();

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'data' => $requests,
        'current_page' => $page,
        'total_pages' => $totalPages
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>