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

try {
    // 1. Total Storage Used & Total Files Count
    $file_stmt = $conn->prepare("SELECT COUNT(*) AS total_files, COALESCE(SUM(file_size), 0) AS total_storage FROM files WHERE is_trash = 0");
    $file_stmt->execute();
    $file_res = $file_stmt->get_result()->fetch_assoc();
    $file_stmt->close();

    // 2. Total Active Users
    $user_stmt = $conn->prepare("SELECT COUNT(*) AS total_users FROM users WHERE status = 'Active'");
    $user_stmt->execute();
    $user_res = $user_stmt->get_result()->fetch_assoc();
    $user_stmt->close();

    // 3. Pending Access Requests Count
    $req_stmt = $conn->prepare("SELECT COUNT(*) AS pending_requests FROM access_requests WHERE status = 'pending'");
    $req_stmt->execute();
    $req_res = $req_stmt->get_result()->fetch_assoc();
    $req_stmt->close();

    // 4. Storage Distribution by Department (Para sa Doughnut Chart)
    $dist_stmt = $conn->prepare("
        SELECT COALESCE(d.name, 'General') AS name, COUNT(f.id) AS file_count
        FROM files f
        LEFT JOIN departments d ON f.dept_id = d.id
        WHERE f.is_trash = 0
        GROUP BY f.dept_id
    ");
    $dist_stmt->execute();
    $storage_distribution = $dist_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $dist_stmt->close();

    // 5. Weekly Upload Activity (Para sa Bar Chart - Huling 7 Araw)
    $weekly_labels = [];
    $weekly_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $day_label = date('D', strtotime("-$i days"));

        $act_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM files WHERE DATE(uploaded_at) = ? AND is_trash = 0");
        $act_stmt->bind_param("s", $date);
        $act_stmt->execute();
        $count = $act_stmt->get_result()->fetch_assoc()['total'] ?? 0;
        $act_stmt->close();

        $weekly_labels[] = $day_label;
        $weekly_data[] = intval($count);
    }

    // 6. Recent Uploads List (Para sa Recent Files Table)
    $recent_stmt = $conn->prepare("
        SELECT f.display_name, COALESCE(u.role, 'System') AS role, COALESCE(d.name, 'General') AS dept_name, f.uploaded_at
        FROM files f
        LEFT JOIN users u ON f.uploader_id = u.id
        LEFT JOIN departments d ON f.dept_id = d.id
        WHERE f.is_trash = 0
        ORDER BY f.uploaded_at DESC
        LIMIT 20
    ");
    $recent_stmt->execute();
    $recent_uploads = $recent_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $recent_stmt->close();

    echo json_encode([
        'status' => 'success',
        'access_requests' => intval($req_res['pending_requests']),
        'total_size_bytes' => intval($file_res['total_storage']),
        'total_users' => intval($user_res['total_users']),
        'storage_distribution' => $storage_distribution,
        'weekly_activity' => [
            'labels' => $weekly_labels,
            'data' => $weekly_data
        ],
        'recent_uploads' => $recent_uploads
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>