<?php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

$hr_dept_id = 1;

try {
    $trashed_items = [];

    // Fetch Trashed Folders
    $folder_stmt = $conn->prepare("
        SELECT id, name, deleted_at, 'folder' AS type 
        FROM folders 
        WHERE dept_id = ? AND is_trash = 1
        ORDER BY deleted_at DESC
    ");
    $folder_stmt->bind_param("i", $hr_dept_id);
    $folder_stmt->execute();
    $folders = $folder_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $folder_stmt->close();

    // Fetch Trashed Files
    $file_stmt = $conn->prepare("
        SELECT id, display_name AS name, storage_name, file_size, deleted_at, 'file' AS type 
        FROM files 
        WHERE dept_id = ? AND is_trash = 1
        ORDER BY deleted_at DESC
    ");
    $file_stmt->bind_param("i", $hr_dept_id);
    $file_stmt->execute();
    $files = $file_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $file_stmt->close();

    $trashed_items = array_merge($folders, $files);

    echo json_encode([
        'status' => 'success',
        'trashed_items' => $trashed_items
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
}
?>