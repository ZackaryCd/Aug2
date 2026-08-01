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
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // 1. Kunin ang Department ID ng Manager
    $dept_stmt = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $dept_stmt->bind_param("i", $user_id);
    $dept_stmt->execute();
    $user_res = $dept_stmt->get_result()->fetch_assoc();
    $dept_id = $user_res['dept_id'] ?? null;
    $dept_stmt->close();

    if (!$dept_id) {
        echo json_encode([
            'status' => 'success',
            'stats' => ['total_storage' => 0, 'total_documents' => 0, 'pending_requests' => 0],
            'department_logs' => [],
            'chart_data' => []
        ]);
        exit();
    }

    // 2. Kuhanin ang Kabuuang Storage at Bilang ng Dokumento ng Departamento gamit ang table na `files`
    $files_stmt = $conn->prepare("SELECT SUM(file_size) as total_bytes, COUNT(id) as doc_count FROM files WHERE dept_id = ? AND is_archived = 0 AND is_trash = 0");
    $files_stmt->bind_param("i", $dept_id);
    $files_stmt->execute();
    $files_res = $files_stmt->get_result()->fetch_assoc();
    $total_storage = (int)($files_res['total_bytes'] ?? 0);
    $total_documents = (int)($files_res['doc_count'] ?? 0);
    $files_stmt->close();

    // 3. Kuhanin ang Pending Access Requests para sa Departamento
    $req_stmt = $conn->prepare("SELECT COUNT(id) as pending_cnt FROM access_requests WHERE dept_id = ? AND LOWER(status) = 'pending'");
    $req_stmt->bind_param("i", $dept_id);
    $req_stmt->execute();
    $pending_requests = (int)($req_stmt->get_result()->fetch_assoc()['pending_cnt'] ?? 0);
    $req_stmt->close();

    // 4. Kuhanin ang Activity Logs sa Departamento lamang
    $logs_stmt = $conn->prepare("
        SELECT a.id, CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as user_name, a.action, a.item_name, a.timestamp 
        FROM audit_logs a 
        LEFT JOIN users u ON a.user_id = u.id 
        WHERE u.dept_id = ? 
        ORDER BY a.timestamp DESC 
        LIMIT 30
    ");
    $logs_stmt->bind_param("i", $dept_id);
    $logs_stmt->execute();
    $logs_res = $logs_stmt->get_result();
    $department_logs = [];
    while ($row = $logs_res->fetch_assoc()) {
        $department_logs[] = $row;
    }
    $logs_stmt->close();

    // 5. Chart Data: Pamamahagi ng Uri ng File (Extension) sa Departamento gamit ang `display_name` o `file_type`
    $chart_stmt = $conn->prepare("
        SELECT 
            UPPER(SUBSTRING_INDEX(display_name, '.', -1)) as ext, 
            COUNT(id) as cnt 
        FROM files 
        WHERE dept_id = ? AND is_archived = 0 AND is_trash = 0 
        GROUP BY ext 
        LIMIT 6
    ");
    $chart_stmt->bind_param("i", $dept_id);
    $chart_stmt->execute();
    $chart_res = $chart_stmt->get_result();
    $chart_data = [];
    while ($row = $chart_res->fetch_assoc()) {
        $chart_data[] = [
            'name' => $row['ext'] ?: 'OTHER',
            'count' => (int)$row['cnt']
        ];
    }
    $chart_stmt->close();

    echo json_encode([
        'status' => 'success',
        'stats' => [
            'total_storage' => $total_storage,
            'total_documents' => $total_documents,
            'pending_requests' => $pending_requests
        ],
        'department_logs' => $department_logs,
        'chart_data' => $chart_data
    ]);

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>