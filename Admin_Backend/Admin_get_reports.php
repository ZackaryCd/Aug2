<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

$range = $_GET['range'] ?? 'all';

try {
    $file_where = "WHERE is_trash = 0 AND is_archived = 0";
    if ($range === 'month') {
        $file_where .= " AND MONTH(uploaded_at) = MONTH(CURRENT_DATE()) AND YEAR(uploaded_at) = YEAR(CURRENT_DATE())";
    } elseif ($range === 'year') {
        $file_where .= " AND YEAR(uploaded_at) = YEAR(CURRENT_DATE())";
    }

    // 1. Overall System Metrics
    $files_stmt = $conn->prepare("SELECT COUNT(*) AS total_files, COALESCE(SUM(file_size), 0) AS total_storage FROM files $file_where");
    $files_stmt->execute();
    $file_metrics = $files_stmt->get_result()->fetch_assoc();
    $files_stmt->close();

    $folders_stmt = $conn->prepare("SELECT COUNT(*) AS total_folders FROM folders WHERE is_trash = 0 AND is_archived = 0");
    $folders_stmt->execute();
    $folder_metrics = $folders_stmt->get_result()->fetch_assoc();
    $folders_stmt->close();

    $requests_stmt = $conn->prepare("SELECT COUNT(*) AS total_requests FROM access_requests");
    $requests_stmt->execute();
    $request_metrics = $requests_stmt->get_result()->fetch_assoc();
    $requests_stmt->close();

    // 2. Departmental Breakdown
    $dept_stmt = $conn->prepare("
        SELECT d.name AS dept_name,
               (SELECT COUNT(*) FROM files WHERE dept_id = d.id AND is_trash = 0 AND is_archived = 0) AS file_count,
               (SELECT COUNT(*) FROM folders WHERE dept_id = d.id AND is_trash = 0 AND is_archived = 0) AS folder_count,
               (SELECT COALESCE(SUM(file_size), 0) FROM files WHERE dept_id = d.id AND is_trash = 0 AND is_archived = 0) AS storage_bytes
        FROM departments d
        ORDER BY d.name ASC
    ");
    $dept_stmt->execute();
    $departments = $dept_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $dept_stmt->close();

    // 3. Access Request Status Breakdown
    $status_stmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = 'denied' THEN 1 ELSE 0 END) AS denied
        FROM access_requests
    ");
    $status_stmt->execute();
    $request_status = $status_stmt->get_result()->fetch_assoc();
    $status_stmt->close();

    echo json_encode([
        'status' => 'success',
        'overview' => [
            'total_files' => intval($file_metrics['total_files']),
            'total_storage' => intval($file_metrics['total_storage']),
            'total_folders' => intval($folder_metrics['total_folders']),
            'total_requests' => intval($request_metrics['total_requests'])
        ],
        'departments' => $departments,
        'request_status' => [
            'pending' => intval($request_status['pending'] ?? 0),
            'approved' => intval($request_status['approved'] ?? 0),
            'denied' => intval($request_status['denied'] ?? 0)
        ]
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>