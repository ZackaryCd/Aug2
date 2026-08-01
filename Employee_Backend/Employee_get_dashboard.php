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
    // 1. Fetch User Information
    $stmt = $conn->prepare("SELECT u.id, u.first_name, u.last_name, u.email, u.profile_picture, d.name AS dept_name, u.dept_id 
                            FROM users u 
                            LEFT JOIN departments d ON u.dept_id = d.id 
                            WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 2. Metrics: Uploaded Files & Total Storage Used
    $file_stmt = $conn->prepare("SELECT COUNT(*) as total_files, SUM(file_size) as total_storage 
                                 FROM files 
                                 WHERE uploader_id = ? AND is_trash = 0");
    $file_stmt->bind_param("i", $user_id);
    $file_stmt->execute();
    $file_data = $file_stmt->get_result()->fetch_assoc();
    $file_stmt->close();

    // 3. Metrics: Pending Access Requests Count
    $req_stmt = $conn->prepare("SELECT COUNT(*) as total_reqs FROM access_requests WHERE user_id = ? AND status = 'pending'");
    $req_stmt->bind_param("i", $user_id);
    $req_stmt->execute();
    $total_reqs = $req_stmt->get_result()->fetch_assoc()['total_reqs'] ?? 0;
    $req_stmt->close();

    // 4. Fetch Personal Activity Logs
    $log_stmt = $conn->prepare("SELECT al.id, al.action, al.item_name, al.timestamp, CONCAT(u.first_name, ' ', u.last_name) AS user_name 
                                FROM audit_logs al 
                                LEFT JOIN users u ON al.user_id = u.id 
                                WHERE al.user_id = ? 
                                ORDER BY al.timestamp DESC LIMIT 50");
    $log_stmt->bind_param("i", $user_id);
    $log_stmt->execute();
    $recent_logs = $log_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $log_stmt->close();

    // 5. Fetch Storage Distribution Chart Data (By File Type)
    $chart_stmt = $conn->prepare("SELECT file_type AS name, COUNT(*) AS count 
                                  FROM files 
                                  WHERE uploader_id = ? AND is_trash = 0 
                                  GROUP BY file_type");
    $chart_stmt->bind_param("i", $user_id);
    $chart_stmt->execute();
    $chart_data = $chart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $chart_stmt->close();

    echo json_encode([
        'status' => 'success',
        'user' => $user,
        'stats' => [
            'total_files' => $file_data['total_files'] ?? 0,
            'total_storage' => $file_data['total_storage'] ?? 0,
            'total_requests' => $total_reqs
        ],
        'recent_logs' => $recent_logs,
        'chart_data' => $chart_data
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>