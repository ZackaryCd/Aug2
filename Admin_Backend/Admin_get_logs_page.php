<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$dept = $_GET['dept'] ?? 'all';
$role = $_GET['role'] ?? 'all';
$date = $_GET['date'] ?? '';
$search = trim($_GET['search'] ?? '');

try {
    $where = ["1=1"];
    $params = [];
    $types = "";

    if ($role !== 'all' && !empty($role)) {
        $where[] = "u.role = ?";
        $params[] = $role;
        $types .= "s";
    }

    if (!empty($date)) {
        $where[] = "DATE(a.timestamp) = ?";
        $params[] = $date;
        $types .= "s";
    }

    if (!empty($search)) {
        $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR a.action LIKE ? OR a.item_name LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "ssss";
    }

    $where_sql = implode(" AND ", $where);

    // Count Query
    $count_sql = "
        SELECT COUNT(*) AS total 
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE $where_sql
    ";
    $count_stmt = $conn->prepare($count_sql);
    if (!empty($params)) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();

    $total_pages = ceil($total_records / $limit) ?: 1;

    // Data Query
    $log_sql = "
        SELECT a.id, a.action, a.item_name, a.timestamp, u.first_name, u.last_name, u.email, u.role
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE $where_sql
        ORDER BY a.timestamp DESC
        LIMIT ? OFFSET ?
    ";

    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param($types, ...$params);
    $log_stmt->execute();
    $logs = $log_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $log_stmt->close();

    echo json_encode([
        'status' => 'success',
        'data' => $logs,
        'total_pages' => $total_pages,
        'current_page' => $page
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>