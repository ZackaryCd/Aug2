<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

try {
    // 1. Pending User Registrations
    $user_stmt = $conn->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, d.name AS department_name, u.created_at
        FROM users u
        LEFT JOIN departments d ON u.dept_id = d.id
        WHERE u.approval_status = 'pending'
        ORDER BY u.created_at DESC
    ");
    $user_stmt->execute();
    $pending_users = $user_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $user_stmt->close();

    // 2. Pending File Access Requests (Na-select na ang date_needed at remarks)
    $file_stmt = $conn->prepare("
        SELECT ar.id, u.first_name, u.last_name, ar.target_file_name, ar.reason, ar.priority, ar.request_date, ar.date_needed, ar.remarks
        FROM access_requests ar
        JOIN users u ON ar.user_id = u.id
        WHERE ar.status = 'pending'
        ORDER BY ar.request_date DESC
    ");
    $file_stmt->execute();
    $pending_files = $file_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $file_stmt->close();

    echo json_encode([
        'status' => 'success',
        'pending_users' => $pending_users,
        'pending_files' => $pending_files
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred: ' . $e->getMessage()]);
}
?>