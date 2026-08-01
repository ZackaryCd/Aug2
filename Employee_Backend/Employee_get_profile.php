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
    // Kinuha ang profile_picture base sa schema
    $query = "SELECT u.first_name, u.last_name, u.email, u.profile_picture, u.profile_picture AS profile_pic, d.name AS dept_name, u.dept_id 
              FROM users u 
              LEFT JOIN departments d ON u.dept_id = d.id 
              WHERE u.id = ?";
              
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User data inaccessible.']);
        exit;
    }
    
    $user_data = $result->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'status' => 'success',
        'user' => $user_data
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Query Fault: ' . $e->getMessage()]);
}
?>