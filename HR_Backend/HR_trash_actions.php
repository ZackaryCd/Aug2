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

$action = $_POST['action'] ?? '';
$raw_items = $_POST['items'] ?? '[]';
$items = json_decode($raw_items, true);
$admin_id = $_SESSION['user_id'];

try {
    if (!is_array($items) || empty($items)) {
        echo json_encode(['status' => 'error', 'message' => 'No items selected.']);
        exit();
    }

    if ($action === 'restore') {
        foreach ($items as $item) {
            $id = intval($item['id'] ?? 0);
            $type = $item['type'] ?? '';

            if ($id <= 0 || empty($type)) continue;

            if ($type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_trash = 0, deleted_at = NULL WHERE id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_trash = 0, deleted_at = NULL WHERE id = ?");
            }

            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            logActivitySafely($conn, $admin_id, 'Restored from Trash', "$type #$id", 'Trash');
        }

        echo json_encode(['status' => 'success', 'message' => 'Items restored successfully.']);
        exit();
    } 
    elseif ($action === 'delete_perm') {
        $upload_dir = '../uploads/vault/';

        foreach ($items as $item) {
            $id = intval($item['id'] ?? 0);
            $type = $item['type'] ?? '';

            if ($id <= 0 || empty($type)) continue;

            if ($type === 'file') {
                // Kunin ang storage name para mabura ang totoong file sa disk
                $file_q = $conn->prepare("SELECT storage_name FROM files WHERE id = ?");
                $file_q->bind_param("i", $id);
                $file_q->execute();
                $file_res = $file_q->get_result()->fetch_assoc();
                $file_q->close();

                if ($file_res && !empty($file_res['storage_name'])) {
                    $file_path = $upload_dir . $file_res['storage_name'];
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }

                $stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
            } else {
                $stmt = $conn->prepare("DELETE FROM folders WHERE id = ?");
            }

            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            logActivitySafely($conn, $admin_id, 'Permanently Deleted Item', "$type #$id", 'Trash');
        }

        echo json_encode(['status' => 'success', 'message' => 'Items permanently deleted.']);
        exit();
    } 
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
        exit();
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit();
}

function logActivitySafely($conn, $user_id, $action, $item_name, $item_type) {
    try {
        $log = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, ?, ?)");
        if ($log) {
            $log->bind_param("isss", $user_id, $action, $item_name, $item_type);
            $log->execute();
            $log->close();
        }
    } catch (Exception $ex) {
        // Fallback catch
    }
}
?>