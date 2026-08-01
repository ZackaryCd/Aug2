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

    // Kunin ang Department ID at Name ng Team Leader
    $stmtUser = $conn->prepare("SELECT u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $dept_id = $userData['dept_id'] ?? 0;
    $dept_name = $userData['dept_name'] ?? 'Department';
    $stmtUser->close();

    if (!$dept_id) {
        echo json_encode(['status' => 'success', 'dept_name' => 'Unknown Department', 'data' => []]);
        exit();
    }

    // Kunin ang lahat ng Activity Logs ng mga users na kabilang sa department na iyon
    $query = "
        SELECT 
            l.id, 
            l.action, 
            l.item_name, 
            l.item_type, 
            l.timestamp,
            CONCAT(u.first_name, ' ', u.last_name) AS user_name
        FROM audit_logs l
        JOIN users u ON l.user_id = u.id
        WHERE u.dept_id = ?
        ORDER BY l.timestamp DESC
    ";
    
    $stmtLogs = $conn->prepare($query);
    $stmtLogs->bind_param("i", $dept_id);
    $stmtLogs->execute();
    $result = $stmtLogs->get_result();

    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmtLogs->close();

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'data' => $logs
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>