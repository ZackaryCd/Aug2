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
$action = $_GET['action'] ?? $_POST['action'] ?? 'get_requests';

try {
    // 1. FETCH EMPLOYEE'S PERSONAL REQUESTS & DEPARTMENTS
    if ($action === 'get_requests') {
        $stmt = $conn->prepare("SELECT ar.id, ar.target_file_name, ar.reason, ar.priority, ar.status, ar.request_date, ar.expires_at, ar.file_id, d.name AS dept_name, f.storage_name,
                                CASE WHEN ar.expires_at IS NOT NULL AND ar.expires_at < NOW() THEN 'Expired' ELSE 'Active' END AS current_status 
                                FROM access_requests ar 
                                LEFT JOIN departments d ON ar.dept_id = d.id 
                                LEFT JOIN files f ON ar.file_id = f.id 
                                WHERE ar.user_id = ? 
                                ORDER BY ar.request_date DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $mine = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $dept_res = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
        $departments = $dept_res->fetch_all(MYSQLI_ASSOC);

        echo json_encode([
            'status' => 'success',
            'mine' => $mine,
            'departments' => $departments
        ]);
        exit;
    }

    // 2. FETCH DEPARTMENT FILES FOR REQUEST MODAL DROPDOWN
    if ($action === 'get_dept_files') {
        $dept_id = intval($_GET['dept_id'] ?? 0);
        $files_stmt = $conn->prepare("SELECT id, display_name FROM files WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0 ORDER BY display_name ASC");
        $files_stmt->bind_param("i", $dept_id);
        $files_stmt->execute();
        $files = $files_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $files_stmt->close();

        echo json_encode(['status' => 'success', 'data' => $files]);
        exit;
    }

    // 3. CREATE NEW ACCESS REQUEST (UPDATED WITH FORM FIELDS)
    if ($action === 'create_request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $dept_id = intval($_POST['dept_id'] ?? 0);
        $file_id = intval($_POST['file_id'] ?? 0);
        $target_file_name = trim($_POST['file_name'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $priority = $_POST['priority'] ?? 'Low';
        $date_needed = !empty($_POST['date_needed']) ? $_POST['date_needed'] : null;
        $remarks = trim($_POST['remarks'] ?? '');

        if (empty($target_file_name) || empty($reason) || empty($dept_id) || empty($file_id)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
            exit;
        }

        // Tinitiyak kung may date_needed at remarks columns sa database schema
        $stmt = $conn->prepare("INSERT INTO access_requests (user_id, dept_id, file_id, target_file_name, reason, priority, date_needed, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("iiisssss", $user_id, $dept_id, $file_id, $target_file_name, $reason, $priority, $date_needed, $remarks);
            $stmt->execute();
            $stmt->close();
        } else {
            // Fallback kung wala pang columns na date_needed at remarks sa access_requests table
            $fallback_stmt = $conn->prepare("INSERT INTO access_requests (user_id, dept_id, file_id, target_file_name, reason, priority) VALUES (?, ?, ?, ?, ?, ?)");
            $fallback_stmt->bind_param("iiisss", $user_id, $dept_id, $file_id, $target_file_name, $reason, $priority);
            $fallback_stmt->execute();
            $fallback_stmt->close();
        }

        // Audit Log
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Request Access', ?, 'File Access')");
        $log_stmt->bind_param("is", $user_id, $target_file_name);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Access request submitted successfully.']);
        exit;
    }

    // 4. DELETE PERSONAL REQUEST
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $request_id = intval($_POST['id'] ?? 0);

        $stmt = $conn->prepare("DELETE FROM access_requests WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $request_id, $user_id);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Request removed successfully.']);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>