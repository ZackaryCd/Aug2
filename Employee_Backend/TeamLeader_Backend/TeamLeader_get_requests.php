<?php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmtDept = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $stmtDept->bind_param("i", $user_id);
    $stmtDept->execute();
    $tl_dept_id = $stmtDept->get_result()->fetch_assoc()['dept_id'] ?? 0;
    $stmtDept->close();

    // 1. Personal Requests
    $stmtMine = $conn->prepare("SELECT ar.id, ar.target_file_name, ar.reason, ar.priority, ar.status, ar.request_date, ar.expires_at, ar.date_needed, ar.remarks, ar.file_id, d.name AS dept_name, f.storage_name,
                                CASE WHEN ar.expires_at IS NOT NULL AND ar.expires_at < NOW() THEN 'Expired' ELSE 'Active' END AS current_status 
                                FROM access_requests ar 
                                LEFT JOIN departments d ON ar.dept_id = d.id 
                                LEFT JOIN files f ON ar.file_id = f.id 
                                WHERE ar.user_id = ? 
                                ORDER BY ar.request_date DESC");
    $stmtMine->bind_param("i", $user_id);
    $stmtMine->execute();
    $mine = $stmtMine->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtMine->close();

    // 2. Team Member Requests
    $stmtDept = $conn->prepare("SELECT ar.id, ar.target_file_name, ar.reason, ar.priority, ar.status, ar.request_date, ar.date_needed, ar.remarks, CONCAT(u.first_name, ' ', u.last_name) AS user_name, d.name AS user_dept 
                                FROM access_requests ar 
                                JOIN users u ON ar.user_id = u.id 
                                LEFT JOIN departments d ON u.dept_id = d.id 
                                WHERE u.dept_id = ? AND ar.user_id != ? 
                                ORDER BY ar.request_date DESC");
    $stmtDept->bind_param("ii", $tl_dept_id, $user_id);
    $stmtDept->execute();
    $department = $stmtDept->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtDept->close();

    $dept_res = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
    $departments = $dept_res->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'status' => 'success',
        'mine' => $mine,
        'department' => $department,
        'departments' => $departments
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>