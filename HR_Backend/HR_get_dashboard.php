
<?php
session_start();
header('Content-Type: application/json');

// Isama ang database connection file
require_once '../Backend/db.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'hr') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

try {
    $stats = [
        'total_storage' => 0,
        'total_employees' => 0,
        'pending_actions' => 0
    ];

    // 1. KUNIN ANG TOTAL STORAGE USED (Lahat ng files na hindi nasa trash o archive)
    $storage_stmt = $conn->prepare("
        SELECT COALESCE(SUM(file_size), 0) AS total_bytes 
        FROM files 
        WHERE COALESCE(is_trash, 0) = 0 
          AND COALESCE(is_archived, 0) = 0
    ");
    $storage_stmt->execute();
    $stats['total_storage'] = (float)($storage_stmt->get_result()->fetch_assoc()['total_bytes'] ?? 0);
    $storage_stmt->close();

    // 2. KUNIN ANG TOTAL EMPLOYEES (Lahat ng active users sa system)
    $emp_stmt = $conn->prepare("
        SELECT COUNT(*) AS total_users 
        FROM users 
        WHERE status = 'Active'
    ");
    $emp_stmt->execute();
    $stats['total_employees'] = (int)($emp_stmt->get_result()->fetch_assoc()['total_users'] ?? 0);
    $emp_stmt->close();

    // 3. KUNIN ANG PENDING HR ACTIONS (Pending User Registrations + Pending Access Requests)
    $pending_reg_stmt = $conn->prepare("
        SELECT COUNT(*) AS pending_users 
        FROM users 
        WHERE approval_status = 'pending'
    ");
    $pending_reg_stmt->execute();
    $pending_users = (int)($pending_reg_stmt->get_result()->fetch_assoc()['pending_users'] ?? 0);
    $pending_reg_stmt->close();

    $pending_req_stmt = $conn->prepare("
        SELECT COUNT(*) AS pending_requests 
        FROM access_requests 
        WHERE status = 'pending'
    ");
    $pending_req_stmt->execute();
    $pending_requests = (int)($pending_req_stmt->get_result()->fetch_assoc()['pending_requests'] ?? 0);
    $pending_req_stmt->close();

    // Pagsamahin ang dalawang uri ng pending items para sa dashboard counter
    $stats['pending_actions'] = $pending_users + $pending_requests;

    // 4. KUNIN ANG RECENT HR ACTIVITY LOGS (Pinakabagong 30 logs)
    $log_stmt = $conn->prepare("
        SELECT 
            a.action, 
            a.item_name, 
            a.item_type, 
            a.timestamp, 
            CONCAT(u.first_name, ' ', u.last_name) AS user_name 
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id 
        ORDER BY a.timestamp DESC 
        LIMIT 30
    ");
    $log_stmt->execute();
    $recent_logs = $log_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $log_stmt->close();

    // 5. KUNIN ANG PERSONNEL DISTRIBUTION PER DEPARTMENT (Para sa Doughnut Chart)
    $chart_stmt = $conn->prepare("
        SELECT 
            d.name, 
            COUNT(u.id) AS count 
        FROM departments d 
        LEFT JOIN users u ON d.id = u.dept_id AND u.status = 'Active'
        GROUP BY d.id, d.name
    ");
    $chart_stmt->execute();
    $chart_data = $chart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $chart_stmt->close();

    // Isara ang database connection
    $conn->close();

    // Ibalik ang JSON response sa frontend
    echo json_encode([
        'status' => 'success',
        'stats' => $stats,
        'recent_logs' => $recent_logs,
        'chart_data' => $chart_data
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage()
    ]);
}
?>