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
    $request_id = intval($_POST['request_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($request_id <= 0 || !in_array($action, ['endorse', 'decline'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
        exit();
    }

    $new_status = ($action === 'endorse') ? 'endorsed' : 'declined';

    // Suriin kung nabibilang sa departamentong ito
    $stmtCheck = $conn->prepare("
        SELECT ar.id, u.dept_id AS tl_dept 
        FROM access_requests ar 
        JOIN users u ON u.id = ? 
        WHERE ar.id = ? AND ar.dept_id = u.dept_id AND ar.status = 'pending'
    ");
    $stmtCheck->bind_param("ii", $user_id, $request_id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Request not found, already processed, or unauthorized scope.']);
        exit();
    }
    $stmtCheck->close();

    $stmtUpdate = $conn->prepare("UPDATE access_requests SET status = ? WHERE id = ?");
    $stmtUpdate->bind_param("si", $new_status, $request_id);
    
    if ($stmtUpdate->execute()) {
        $stmtUpdate->close();

        // I-log ang aksyon ng Team Leader
        $actionLog = ($action === 'endorse') ? 'Endorsed file access request' : 'Declined file access request';
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, 'Access Request ID: $request_id', 'Request')");
        $log_stmt->bind_param("is", $user_id, $actionLog);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Request successfully updated.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to process request.']);
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>