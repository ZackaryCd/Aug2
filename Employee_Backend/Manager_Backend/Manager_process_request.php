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

    // Siguraduhing Manager, Admin, o Super Admin ang nagpapatakbo
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $manager_id = $_SESSION['user_id'];
    $request_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if ($request_id <= 0 || !in_array($action, ['approved', 'denied'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request parameters.']);
        exit();
    }

    // 1. Kunin ang Department ID ng Manager para makasiguro sa security scoping
    $dept_stmt = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $dept_stmt->bind_param("i", $manager_id);
    $dept_stmt->execute();
    $manager_dept = $dept_stmt->get_result()->fetch_assoc()['dept_id'] ?? null;
    $dept_stmt->close();

    if (!$manager_dept && !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Manager department not assigned.']);
        exit();
    }

    // 2. Suriin kung ang request ay nabibilang nga sa departamento ng Manager
    if (in_array($_SESSION['role'], ['admin', 'super_admin'])) {
        $check_stmt = $conn->prepare("SELECT id, user_id, target_file_name FROM access_requests WHERE id = ?");
        $check_stmt->bind_param("i", $request_id);
    } else {
        $check_stmt = $conn->prepare("SELECT id, user_id, target_file_name FROM access_requests WHERE id = ? AND dept_id = ?");
        $check_stmt->bind_param("ii", $request_id, $manager_dept);
    }

    $check_stmt->execute();
    $request_data = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();

    if (!$request_data) {
        echo json_encode(['status' => 'error', 'message' => 'Request not found or access denied for this department.']);
        exit();
    }

    // 3. I-update ang status ng Request (Approved o Denied)
    $update_stmt = $conn->prepare("UPDATE access_requests SET status = ? WHERE id = ?");
    $update_stmt->bind_param("si", $action, $request_id);

    if ($update_stmt->execute()) {
        $update_stmt->close();

        // 4. Magsulat sa Audit Logs
        $log_action = $action === 'approved' ? 'Request APPROVED' : 'Request DENIED';
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, ?, 'Access Request')");
        $log_stmt->bind_param("iss", $manager_id, $log_action, $request_data['target_file_name']);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode([
            'status' => 'success',
            'message' => "Request has been successfully " . ucfirst($action) . "."
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update request status.']);
    }

    $conn->close();

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
}
?>