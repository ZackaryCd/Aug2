<?php
header('Content-Type: application/json');
require 'db.php'; 

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$dept = $_GET['dept'] ?? 'all';
$role = $_GET['role'] ?? 'all';
$date = $_GET['date'] ?? '';
$time = $_GET['time'] ?? '';

$limit = 10;
$offset = ($page - 1) * $limit;

$conditions = [];
if (!empty($dept) && $dept !== 'all') {
    $conditions[] = "u.dept_id = '" . $conn->real_escape_string($dept) . "'";
}
if (!empty($role) && $role !== 'all') {
    $conditions[] = "u.role = '" . $conn->real_escape_string($role) . "'";
}
if (!empty($date)) $conditions[] = "DATE(a.timestamp) = '$date'";
if (!empty($time)) $conditions[] = "TIME(a.timestamp) >= '$time'";

$where = count($conditions) > 0 ? "WHERE " . implode(" AND ", $conditions) : "";

$query = "SELECT a.*, u.first_name, u.last_name 
          FROM audit_logs a 
          LEFT JOIN users u ON a.user_id = u.id 
          $where
          ORDER BY a.timestamp DESC LIMIT $limit OFFSET $offset";

$result = $conn->query($query);
$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

// Kunin ang total count para sa pagination
$countResult = $conn->query("SELECT COUNT(*) as total FROM audit_logs");
$total = $countResult->fetch_assoc()['total'];

echo json_encode([
    'data' => $logs,
    'total_pages' => ceil($total / $limit),
    'current_page' => $page
]);
?>