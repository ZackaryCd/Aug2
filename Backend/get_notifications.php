<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();
header('Content-Type: application/json');

require '../Backend/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$rawRole = $_SESSION['role'] ?? 'employee';
$role = str_replace(' ', '_', strtolower(trim($rawRole))); 
$deptId = (int)($_SESSION['dept_id'] ?? 0);

try {
    $staffPendingCount = 0;
    $settingsCount = 0;

    if ($role === 'admin') {
        $resReq = $conn->query("SELECT COUNT(*) AS cnt FROM access_requests WHERE LOWER(status) = 'pending'");
        if ($resReq) $staffPendingCount = (int)$resReq->fetch_assoc()['cnt'];

    } elseif (in_array($role, ['team_leader', 'tl', 'manager', 'teamleader'])) {
        
        if ($deptId === 0) {
            $userQuery = $conn->query("SELECT dept_id FROM users WHERE id = $userId");
            if ($userQuery && $uRow = $userQuery->fetch_assoc()) {
                $deptId = (int)$uRow['dept_id'];
            }
        }

        // TOTOONG BILANG NG PENDING NG MGA STAFF MO (Gamit ang eksaktong query ng Team Panel)
        $sqlStaff = "SELECT COUNT(*) AS cnt 
                     FROM access_requests ar 
                     JOIN users u ON ar.user_id = u.id 
                     WHERE u.dept_id = $deptId AND LOWER(ar.status) = 'pending'";
        $resStaff = $conn->query($sqlStaff);
        if ($resStaff) $staffPendingCount = (int)$resStaff->fetch_assoc()['cnt'];

    } else {
        $resReq = $conn->query("SELECT COUNT(*) AS cnt FROM access_requests WHERE user_id = $userId AND LOWER(status) != 'pending' AND request_date >= NOW() - INTERVAL 1 DAY");
        if ($resReq) $staffPendingCount = (int)$resReq->fetch_assoc()['cnt'];
    }

    // Unread Notifications
    $unreadNotifsCount = 0;
    $latestNotifications = [];
    $resNotif = $conn->query("SELECT id, message, is_read, created_at FROM notifications WHERE user_id = $userId ORDER BY id DESC LIMIT 5");
    if ($resNotif) {
        while ($row = $resNotif->fetch_assoc()) {
            $latestNotifications[] = $row;
            if ((int)$row['is_read'] === 0) $unreadNotifsCount++;
        }
    }

    echo json_encode([
        'status'         => 'success',
        'debug_role'     => $role,
        'debug_dept'     => $deptId,
        'staff_pending'  => $staffPendingCount, // ITO ANG GAGAMITIN NATIN PARA SA PAREHONG BADGE
        'unread_notifs'  => $unreadNotifsCount,
        'total_new'      => $staffPendingCount + $unreadNotifsCount,
        'notifications'  => $latestNotifications
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} finally {
    if (isset($conn)) $conn->close();
}
?>