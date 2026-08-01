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
    $request_id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($request_id <= 0 || !in_array($action, ['endorsed', 'approved', 'denied', 'declined'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
        exit();
    }

    // Siguraduhing pareho sa 'endorsed' o 'denied'
    $finalStatus = ($action === 'endorsed' || $action === 'approved') ? 'endorsed' : 'denied';

    // Verify na nakascope sa departamento ng Team Leader
    $stmtUser = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $dept_id = $stmtUser->get_result()->fetch_assoc()['dept_id'] ?? 0;
    $stmtUser->close();

    $stmtCheck = $conn->prepare("SELECT id FROM access_requests WHERE id = ? AND dept_id = ?");
    $stmtCheck->bind_param("ii", $request_id, $dept_id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Request does not belong to your team department scope.']);
        exit();
    }
    $stmtCheck->close();

    // Update Status
    $stmtUpdate = $conn->prepare("UPDATE access_requests SET status = ? WHERE id = ?");
    $stmtUpdate->bind_param("si", $finalStatus, $request_id);

    if ($stmtUpdate->execute()) {
        $stmtUpdate->close();

        // Audit Log entry
        $logAction = ($finalStatus === 'endorsed') ? 'Endorsed team access request' : 'Declined team access request';
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, 'Request ID: $request_id', 'Request')");
        $log_stmt->bind_param("is", $user_id, $logAction);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Request updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update request status.']);
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>