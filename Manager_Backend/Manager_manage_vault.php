<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

try {
    if (!file_exists('../Backend/db.php')) {
        throw new Exception("Database file not found.");
    }
    require_once '../Backend/db.php';

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';

    // Kunin ang Department ID ng Manager
    $dept_stmt = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $dept_stmt->bind_param("i", $user_id);
    $dept_stmt->execute();
    $dept_id = $dept_stmt->get_result()->fetch_assoc()['dept_id'] ?? null;
    $dept_stmt->close();

    if (!$dept_id) {
        echo json_encode(['status' => 'error', 'message' => 'Manager has no assigned department.']);
        exit();
    }

    if ($action === 'create_folder') {
        $name = trim($_POST['name'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Folder name is required.']);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO folders (name, parent_id, dept_id, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siii", $name, $parent_id, $dept_id, $user_id);
        if ($stmt->execute()) {
            $stmt->close();
            
            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Created folder', ?, 'Cabinet')");
            $log_stmt->bind_param("is", $user_id, $name);
            $log_stmt->execute();
            $log_stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Folder created successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create folder.']);
        }
    } 
    elseif ($action === 'upload_file') {
        if (!isset($_FILES['files']) || empty($_FILES['files']['name'][0])) {
            echo json_encode(['status' => 'error', 'message' => 'No files selected for upload.']);
            exit();
        }

        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $upload_dir = '../uploads/vault/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_count = count($_FILES['files']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                $original_name = $_FILES['files']['name'][$i];
                $file_size = $_FILES['files']['size'][$i];
                $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

                $storage_name = time() . '_' . uniqid() . '.' . $ext;
                $target_path = $upload_dir . $storage_name;

                if (move_uploaded_file($_FILES['files']['tmp_name'][$i], $target_path)) {
                    $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiisssi", $dept_id, $parent_id, $user_id, $original_name, $storage_name, $ext, $file_size);
                    $stmt->execute();
                    $stmt->close();

                    $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Uploaded file', ?, 'Cabinet')");
                    $log_stmt->bind_param("is", $user_id, $original_name);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Files uploaded successfully.']);
    } 
    elseif ($action === 'rename') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $new_name = trim($_POST['new_name'] ?? '');

        if ($id <= 0 || empty($new_name)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
            exit();
        }

        if ($type === 'folder') {
            $stmt = $conn->prepare("UPDATE folders SET name = ? WHERE id = ? AND dept_id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE files SET display_name = ? WHERE id = ? AND dept_id = ?");
        }
        $stmt->bind_param("sii", $new_name, $id, $dept_id);
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['status' => 'success', 'message' => 'Item renamed successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to rename item.']);
        }
    } 
    elseif ($action === 'delete' || $action === 'archive') {
        $items = json_decode($_POST['items'] ?? '[]', true);
        $field = $action === 'delete' ? 'is_trash' : 'is_archived';
        $time_field = $action === 'delete' ? 'deleted_at' : 'archived_at';

        foreach ($items as $item) {
            $item_id = intval($item['id']);
            $item_type = $item['type'];

            if ($item_type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET $field = 1, $time_field = NOW() WHERE id = ? AND dept_id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET $field = 1, $time_field = NOW() WHERE id = ? AND dept_id = ?");
            }
            $stmt->bind_param("ii", $item_id, $dept_id);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['status' => 'success', 'message' => 'Operation completed successfully.']);
    } 
    elseif ($action === 'restore_trash') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';

        if ($id > 0) {
            if ($type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_trash = 0, deleted_at = NULL WHERE id = ? AND dept_id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_trash = 0, deleted_at = NULL WHERE id = ? AND dept_id = ?");
            }
            $stmt->bind_param("ii", $id, $dept_id);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['status' => 'success', 'message' => 'Restored successfully from Trash.']);
    }
    elseif ($action === 'permanent_delete') {
        $items = json_decode($_POST['items'] ?? '[]', true);

        foreach ($items as $item) {
            $item_id = intval($item['id']);
            $item_type = $item['type'];

            if ($item_type === 'folder') {
                $stmt = $conn->prepare("DELETE FROM folders WHERE id = ? AND dept_id = ?");
                $stmt->bind_param("ii", $item_id, $dept_id);
                $stmt->execute();
                $stmt->close();
            } else {
                // Alisin ang physical file kung may storage_name
                $get_file = $conn->prepare("SELECT storage_name FROM files WHERE id = ? AND dept_id = ?");
                $get_file->bind_param("ii", $item_id, $dept_id);
                $get_file->execute();
                $file_res = $get_file->get_result()->fetch_assoc();
                $get_file->close();

                if ($file_res && !empty($file_res['storage_name'])) {
                    $file_path = '../uploads/vault/' . $file_res['storage_name'];
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }

                $stmt = $conn->prepare("DELETE FROM files WHERE id = ? AND dept_id = ?");
                $stmt->bind_param("ii", $item_id, $dept_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Permanently deleted from system.']);
    }
    elseif ($action === 'restore_archive' || $action === 'restore') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';

        if ($id > 0) {
            if ($type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_archived = 0, archived_at = NULL WHERE id = ? AND dept_id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_archived = 0, archived_at = NULL WHERE id = ? AND dept_id = ?");
            }
            $stmt->bind_param("ii", $id, $dept_id);
            $stmt->execute();
            $stmt->close();
        } else {
            $items = json_decode($_POST['items'] ?? '[]', true);
            foreach ($items as $item) {
                $item_id = intval($item['id']);
                $item_type = $item['type'];

                if ($item_type === 'folder') {
                    $stmt = $conn->prepare("UPDATE folders SET is_archived = 0, archived_at = NULL WHERE id = ? AND dept_id = ?");
                } else {
                    $stmt = $conn->prepare("UPDATE files SET is_archived = 0, archived_at = NULL WHERE id = ? AND dept_id = ?");
                }
                $stmt->bind_param("ii", $item_id, $dept_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Restored successfully.']);
    }
    elseif ($action === 'paste_cut' || $action === 'paste_copy') {
        $items = json_decode($_POST['items'] ?? '[]', true);
        $target_folder_id = !empty($_POST['target_folder_id']) ? intval($_POST['target_folder_id']) : null;

        foreach ($items as $item) {
            $item_id = intval($item['id']);
            $item_type = $item['type'];

            if ($action === 'paste_cut') {
                if ($item_type === 'folder') {
                    $stmt = $conn->prepare("UPDATE folders SET parent_id = ? WHERE id = ? AND dept_id = ?");
                } else {
                    $stmt = $conn->prepare("UPDATE files SET folder_id = ? WHERE id = ? AND dept_id = ?");
                }
                $stmt->bind_param("iii", $target_folder_id, $item_id, $dept_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Paste protocol completed.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    }

    $conn->close();

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>