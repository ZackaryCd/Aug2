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

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['team_leader', 'manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // 1. Kuhanin ang impormasyon ng Team Leader at kanyang Departamento/Team
    $stmtUser = $conn->prepare("SELECT u.first_name, u.last_name, u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $stmtUser->close();

    $dept_id = $userData['dept_id'] ?? 0;
    $user_name = trim(($userData['first_name'] ?? '') . ' ' . ($userData['last_name'] ?? ''));
    $dept_name = $userData['dept_name'] ?? 'Team Department';

    // 2. Metrics: Storage used & document count (Naka-scope sa Department ng Team Leader)
    $stmtStorage = $conn->prepare("SELECT COALESCE(SUM(file_size), 0) AS total_storage, COUNT(id) AS total_documents FROM files WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0");
    $stmtStorage->bind_param("i", $dept_id);
    $stmtStorage->execute();
    $storageData = $stmtStorage->get_result()->fetch_assoc();
    $stmtStorage->close();

    // 3. Metrics: Bilang ng mga empleyado sa kanyang departamento/team
    $stmtMembers = $conn->prepare("SELECT COUNT(id) AS total_members FROM users WHERE dept_id = ? AND role = 'employee'");
    $stmtMembers->bind_param("i", $dept_id);
    $stmtMembers->execute();
    $team_members = $stmtMembers->get_result()->fetch_assoc()['total_members'] ?? 0;
    $stmtMembers->close();

    // 4. Metrics: Pending Access Requests mula sa mga empleyado ng kanyang team
    $stmtPending = $conn->prepare("SELECT COUNT(id) AS total FROM access_requests WHERE dept_id = ? AND status = 'pending'");
    $stmtPending->bind_param("i", $dept_id);
    $stmtPending->execute();
    $pending_requests = $stmtPending->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtPending->close();

    // 5. Activity Logs: Mga aktibidad ng mga miyembro sa kanyang departamento
    $stmtLogs = $conn->prepare("
        SELECT 
            l.id,
            l.action,
            l.item_name,
            l.timestamp,
            CONCAT(u.first_name, ' ', u.last_name) AS user_name
        FROM audit_logs l
        LEFT JOIN users u ON l.user_id = u.id
        WHERE u.dept_id = ?
        ORDER BY l.timestamp DESC
        LIMIT 30
    ");
    $stmtLogs->bind_param("i", $dept_id);
    $stmtLogs->execute();
    $logsRes = $stmtLogs->get_result();

    $team_logs = [];
    while ($row = $logsRes->fetch_assoc()) {
        $team_logs[] = $row;
    }
    $stmtLogs->close();

    // 6. Chart Data: Breakdown ng File Formats sa kanyang team/departamento
    $stmtChart = $conn->prepare("SELECT file_type AS name, COUNT(id) AS count FROM files WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0 GROUP BY file_type");
    $stmtChart->bind_param("i", $dept_id);
    $stmtChart->execute();
    $chartRes = $stmtChart->get_result();

    $chart_data = [];
    while ($row = $chartRes->fetch_assoc()) {
        $chart_data[] = [
            'name' => strtoupper($row['name']),
            'count' => (int)$row['count']
        ];
    }
    $stmtChart->close();

    echo json_encode([
        'status' => 'success',
        'user_name' => $user_name,
        'dept_name' => $dept_name,
        'stats' => [
            'total_storage' => (float)$storageData['total_storage'],
            'team_members' => (int)$team_members,
            'pending_requests' => (int)$pending_requests
        ],
        'team_logs' => $team_logs,
        'chart_data' => $chart_data
    ]);

    $conn->close();

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>