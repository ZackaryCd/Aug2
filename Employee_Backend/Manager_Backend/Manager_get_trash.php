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

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Kuhanin ang Department ID at Name ng Manager
    $stmtUser = $conn->prepare("SELECT u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $dept_id = $userData['dept_id'] ?? null;
    $dept_name = $userData['dept_name'] ?? 'Department';
    $stmtUser->close();

    if (!$dept_id) {
        echo json_encode(['status' => 'error', 'message' => 'No department assigned to this manager.']);
        exit();
    }

    // Scoped query para sa itinapong files at folders ng departamento ng Manager
    $union_query = "
        SELECT f.id, f.display_name AS name, 'file' AS type, f.file_size, f.deleted_at, f.dept_id, d.name AS dept_name
        FROM files f
        LEFT JOIN departments d ON f.dept_id = d.id
        WHERE f.dept_id = $dept_id AND f.is_trash = 1
        UNION ALL
        SELECT fo.id, fo.name, 'folder' AS type, 0 AS file_size, fo.deleted_at, fo.dept_id, d.name AS dept_name
        FROM folders fo
        LEFT JOIN departments d ON fo.dept_id = d.id
        WHERE fo.dept_id = $dept_id AND fo.is_trash = 1
        ORDER BY deleted_at DESC
    ";

    $res = $conn->query($union_query);
    $trashItems = [];

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $trashItems[] = $row;
        }
    }

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'data' => $trashItems
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>