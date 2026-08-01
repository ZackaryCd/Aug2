<?php
session_start();
header('Content-Type: application/json');
require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

$hr_dept_id = 1;

try {
    $archived_items = [];

    // 1. Fetch Archived Folders
    $folder_stmt = $conn->prepare("
        SELECT id, name, archived_at, 'folder' AS type 
        FROM folders 
        WHERE dept_id = ? AND is_archived = 1
        ORDER BY archived_at DESC
    ");
    $folder_stmt->bind_param("i", $hr_dept_id);
    $folder_stmt->execute();
    $folders = $folder_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $folder_stmt->close();

    // 2. Fetch Archived Files
    $file_stmt = $conn->prepare("
        SELECT id, display_name AS name, archived_at, 'file' AS type 
        FROM files 
        WHERE dept_id = ? AND is_archived = 1
        ORDER BY archived_at DESC
    ");
    $file_stmt->bind_param("i", $hr_dept_id);
    $file_stmt->execute();
    $files = $file_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $file_stmt->close();

    $archived_items = array_merge($folders, $files);

    echo json_encode([
        'status' => 'success',
        'archived_items' => $archived_items
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
}
?>