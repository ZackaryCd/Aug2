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
    $range = $_GET['range'] ?? 'all';

    // 1. Kuhanin ang Department ID at Name ng Manager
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

    // Filter Condition para sa Date Ranges
    $dateConditionFiles = "";
    $dateConditionReq = "";
    if ($range === 'month') {
        $dateConditionFiles = " AND MONTH(uploaded_at) = MONTH(CURRENT_DATE()) AND YEAR(uploaded_at) = YEAR(CURRENT_DATE())";
        $dateConditionReq = " AND MONTH(request_date) = MONTH(CURRENT_DATE()) AND YEAR(request_date) = YEAR(CURRENT_DATE())";
    } elseif ($range === 'year') {
        $dateConditionFiles = " AND YEAR(uploaded_at) = YEAR(CURRENT_DATE())";
        $dateConditionReq = " AND YEAR(request_date) = YEAR(CURRENT_DATE())";
    }

    // 2. Overview Metrics (Scoped sa Department ng Manager)
    $stmtFiles = $conn->prepare("SELECT COUNT(id) AS total_files, COALESCE(SUM(file_size), 0) AS total_storage FROM files WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0" . $dateConditionFiles);
    $stmtFiles->bind_param("i", $dept_id);
    $stmtFiles->execute();
    $filesOverview = $stmtFiles->get_result()->fetch_assoc();
    $stmtFiles->close();

    $stmtFolders = $conn->prepare("SELECT COUNT(id) AS total_folders FROM folders WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0");
    $stmtFolders->bind_param("i", $dept_id);
    $stmtFolders->execute();
    $total_folders = $stmtFolders->get_result()->fetch_assoc()['total_folders'] ?? 0;
    $stmtFolders->close();

    $stmtReqCount = $conn->prepare("SELECT COUNT(id) AS total_requests FROM access_requests WHERE dept_id = ?" . $dateConditionReq);
    $stmtReqCount->bind_param("i", $dept_id);
    $stmtReqCount->execute();
    $total_requests = $stmtReqCount->get_result()->fetch_assoc()['total_requests'] ?? 0;
    $stmtReqCount->close();

    // 3. Request Status Breakdown
    $stmtStatus = $conn->prepare("SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'denied' OR status = 'declined' THEN 1 ELSE 0 END) AS denied
        FROM access_requests WHERE dept_id = ?" . $dateConditionReq);
    $stmtStatus->bind_param("i", $dept_id);
    $stmtStatus->execute();
    $reqStatus = $stmtStatus->get_result()->fetch_assoc();
    $stmtStatus->close();

    // 4. File Types Breakdown
    $stmtTypes = $conn->prepare("SELECT file_type AS type, COUNT(id) AS count FROM files WHERE dept_id = ? AND is_trash = 0 AND is_archived = 0" . $dateConditionFiles . " GROUP BY file_type");
    $stmtTypes->bind_param("i", $dept_id);
    $stmtTypes->execute();
    $typeRes = $stmtTypes->get_result();
    $file_types = [];
    while ($r = $typeRes->fetch_assoc()) {
        $file_types[] = $r;
    }
    $stmtTypes->close();

    // 5. Folder Activity Report Breakdown
    $stmtFolderBreakdown = $conn->prepare("
        SELECT 
            f.name AS folder_name,
            COUNT(fi.id) AS file_count,
            COALESCE(SUM(fi.file_size), 0) AS storage_bytes
        FROM folders f
        LEFT JOIN files fi ON f.id = fi.folder_id AND fi.is_trash = 0 AND fi.is_archived = 0
        WHERE f.dept_id = ? AND f.is_trash = 0 AND f.is_archived = 0
        GROUP BY f.id, f.name
        ORDER BY storage_bytes DESC
    ");
    $stmtFolderBreakdown->bind_param("i", $dept_id);
    $stmtFolderBreakdown->execute();
    $folderRes = $stmtFolderBreakdown->get_result();
    $folders_data = [];
    while ($r = $folderRes->fetch_assoc()) {
        $folders_data[] = $r;
    }
    $stmtFolderBreakdown->close();

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'overview' => [
            'total_storage' => (float)$filesOverview['total_storage'],
            'total_files' => (int)$filesOverview['total_files'],
            'total_folders' => (int)$total_folders,
            'total_requests' => (int)$total_requests
        ],
        'file_types' => $file_types,
        'request_status' => [
            'pending' => (int)($reqStatus['pending'] ?? 0),
            'approved' => (int)($reqStatus['approved'] ?? 0),
            'denied' => (int)($reqStatus['denied'] ?? 0)
        ],
        'folders' => $folders_data
    ]);

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>