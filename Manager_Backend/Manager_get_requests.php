<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

try {
    if (!file_exists('../Backend/db.php')) {
        throw new Exception("Database file not found.");
    }
    require_once '../Backend/db.php';

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // 1. Department ID ng Manager
    $dept_stmt = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $dept_stmt->bind_param("i", $user_id);
    $dept_stmt->execute();
    $user_res = $dept_stmt->get_result()->fetch_assoc();
    $manager_dept_id = $user_res['dept_id'] ?? null;
    $dept_stmt->close();

    // 2. MY REQUESTS
    $mine_stmt = $conn->prepare("
        SELECT 
            ar.id, ar.target_file_name, d.name AS dept_name, ar.request_date, ar.reason, ar.status, ar.priority, ar.expires_at, ar.date_needed, ar.remarks,
            CASE WHEN ar.expires_at IS NOT NULL AND ar.expires_at < NOW() THEN 'Expired' ELSE 'Active' END AS current_status,
            f.storage_name
        FROM access_requests ar
        LEFT JOIN departments d ON ar.dept_id = d.id
        LEFT JOIN files f ON ar.file_id = f.id
        WHERE ar.user_id = ?
        ORDER BY ar.request_date DESC
    ");
    $mine_stmt->bind_param("i", $user_id);
    $mine_stmt->execute();
    $mine_requests = $mine_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $mine_stmt->close();

    // 3. DEPARTMENT REQUESTS
    $dept_requests = [];
    if ($manager_dept_id || in_array($_SESSION['role'], ['admin', 'super_admin'])) {
        if (in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            $dept_sql = "
                SELECT ar.id, CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name, COALESCE(d.name, 'No Dept Assigned') AS user_dept,
                       ar.target_file_name, ar.request_date, ar.reason, ar.status, ar.priority, ar.date_needed, ar.remarks
                FROM access_requests ar
                LEFT JOIN users u ON ar.user_id = u.id
                LEFT JOIN departments d ON u.dept_id = d.id
                ORDER BY ar.request_date DESC
            ";
            $dept_stmt = $conn->prepare($dept_sql);
        } else {
            $dept_sql = "
                SELECT ar.id, CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS user_name, COALESCE(d.name, 'No Dept Assigned') AS user_dept,
                       ar.target_file_name, ar.request_date, ar.reason, ar.status, ar.priority, ar.date_needed, ar.remarks
                FROM access_requests ar
                LEFT JOIN users u ON ar.user_id = u.id
                LEFT JOIN departments d ON u.dept_id = d.id
                WHERE ar.dept_id = ?
                ORDER BY ar.request_date DESC
            ";
            $dept_stmt = $conn->prepare($dept_sql);
            $dept_stmt->bind_param("i", $manager_dept_id);
        }

        $dept_stmt->execute();
        $dept_requests = $dept_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $dept_stmt->close();
    }

    $depts_res = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
    $departments = $depts_res->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'status' => 'success',
        'mine' => $mine_requests,
        'department' => $dept_requests,
        'departments' => $departments
    ]);

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>