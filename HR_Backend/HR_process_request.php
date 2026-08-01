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

$request_type = $_POST['request_type'] ?? '';
$id = intval($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$admin_id = $_SESSION['user_id'];

try {
    if ($id <= 0 || empty($action) || empty($request_type)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
        exit();
    }

    if ($request_type === 'account') {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("UPDATE users SET approval_status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, strtoupper($action) . " Account", "User #$id", 'User Management');

        echo json_encode(['status' => 'success']);
        exit();
    } 
    elseif ($request_type === 'file') {
        $status = ($action === 'approve') ? 'approved' : 'denied';

        $stmt = $conn->prepare("UPDATE access_requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, strtoupper($action) . " File Request", "Request #$id", 'Access Request');

        echo json_encode(['status' => 'success']);
        exit();
    } 
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request type.']);
        exit();
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit();
}

function logActivitySafely($conn, $user_id, $action, $item_name, $item_type) {
    try {
        $log = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, ?, ?)");
        if ($log) {
            $log->bind_param("isss", $user_id, $action, $item_name, $item_type);
            $log->execute();
            $log->close();
        }
    } catch (Exception $ex) {
        // Fallback
    }
}
?>