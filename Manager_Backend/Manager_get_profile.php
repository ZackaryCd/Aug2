<?php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Ginamit ang `profile_picture` ayon sa schema
    $query = "SELECT u.first_name, u.last_name, u.email, u.profile_picture, u.profile_picture AS profile_pic, d.name AS dept_name, u.dept_id 
              FROM users u 
              LEFT JOIN departments d ON u.dept_id = d.id 
              WHERE u.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User data inaccessible.']);
        exit;
    }
    
    $user_data = $result->fetch_assoc();
    $stmt->close();

    // Bilangin ang pending account registrations para sa HR badge
    $pending_count = 0;
    $req_query = "SELECT COUNT(*) AS pending FROM users WHERE approval_status = 'pending'";
    $req_stmt = $conn->prepare($req_query);
    if ($req_stmt) {
        $req_stmt->execute();
        $pending_count = $req_stmt->get_result()->fetch_assoc()['pending'] ?? 0;
        $req_stmt->close();
    }

    echo json_encode([
        'status' => 'success',
        'user' => $user_data,
        'pending_requests' => $pending_count
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Query Fault: ' . $e->getMessage()]);
}
?>