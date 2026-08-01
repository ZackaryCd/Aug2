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

try {
    $stmt = $conn->prepare("
        SELECT ar.id, ar.target_file_name, ar.reason, ar.status, ar.priority, ar.request_date, ar.expires_at, ar.date_needed, ar.remarks,
               ar.tl_status, ar.tl_comment,
               u.first_name, u.last_name, u.email,
               CASE 
                   WHEN ar.status = 'approved' AND ar.expires_at IS NOT NULL AND ar.expires_at < NOW() THEN 'Expired'
                   ELSE ar.status 
               END AS current_status
        FROM access_requests ar
        JOIN users u ON ar.user_id = u.id
        ORDER BY ar.request_date DESC
    ");
    $stmt->execute();
    $requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode([
        'status' => 'success',
        'requests' => $requests
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>