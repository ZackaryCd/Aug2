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

$id = intval($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
$admin_id = $_SESSION['user_id'];

try {
    if ($id <= 0 || !in_array($action, ['approve', 'deny', 'delete'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action parameters.']);
        exit();
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM access_requests WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, "Deleted access request ID: $id", 'File Access', 'Access Request');
        echo json_encode(['status' => 'success']);
        exit();
    }

    $status = ($action === 'approve') ? 'approved' : 'denied';

    if ($status === 'approved' && $expires_at) {
        $stmt = $conn->prepare("UPDATE access_requests SET status = ?, expires_at = ? WHERE id = ?");
        $stmt->bind_param("ssi", $status, $expires_at, $id);
    } else {
        $stmt = $conn->prepare("UPDATE access_requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
    }

    $stmt->execute();
    $stmt->close();

    $log_msg = "Request #" . $id . " " . strtoupper($status) . ($expires_at ? " (Expires: $expires_at)" : "");
    logActivitySafely($conn, $admin_id, strtoupper($status) . " Request", $log_msg, 'Access Request');

    echo json_encode(['status' => 'success']);
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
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