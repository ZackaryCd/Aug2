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

$action = $_POST['action'] ?? '';
$admin_id = $_SESSION['user_id'];
$items = isset($_POST['items']) ? json_decode($_POST['items'], true) : [];

function recursiveCopy($conn, $source_id, $target_parent, $target_dept, $user_id, $is_top = false) {
    $stmt = $conn->prepare("SELECT name FROM folders WHERE id = ?");
    $stmt->bind_param("i", $source_id);
    $stmt->execute();
    $folder = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$folder) return;

    $name = $is_top ? $folder['name'] . " - Copy" : $folder['name'];
    $stmt = $conn->prepare("INSERT INTO folders (parent_id, dept_id, created_by, name, created_at, is_trash, is_archived) VALUES (?, ?, ?, ?, NOW(), 0, 0)");
    $stmt->bind_param("iiis", $target_parent, $target_dept, $user_id, $name);
    $stmt->execute();
    $new_id = $conn->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("
        INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size, is_trash, is_archived) 
        SELECT ?, ?, IF(? > 0, ?, uploader_id), display_name, storage_name, file_type, file_size, 0, 0 
        FROM files WHERE folder_id = ? AND is_trash = 0 AND is_archived = 0
    ");
    $stmt->bind_param("iiiii", $target_dept, $new_id, $user_id, $user_id, $source_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("SELECT id FROM folders WHERE parent_id = ? AND is_trash = 0");
    $stmt->bind_param("i", $source_id);
    $stmt->execute();
    $subs = $stmt->get_result();
    while ($sub = $subs->fetch_assoc()) {
        recursiveCopy($conn, $sub['id'], $new_id, $target_dept, $user_id, false);
    }
    $stmt->close();
}

function recursiveUpdateDept($conn, $folder_id, $new_dept_id) {
    $stmt = $conn->prepare("UPDATE files SET dept_id = ? WHERE folder_id = ?");
    $stmt->bind_param("ii", $new_dept_id, $folder_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("SELECT id FROM folders WHERE parent_id = ?");
    $stmt->bind_param("i", $folder_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($sub = $result->fetch_assoc()) {
        $sub_id = $sub['id'];
        $upd = $conn->prepare("UPDATE folders SET dept_id = ? WHERE id = ?");
        $upd->bind_param("ii", $new_dept_id, $sub_id);
        $upd->execute();
        $upd->close();
        recursiveUpdateDept($conn, $sub_id, $new_dept_id);
    }
    $stmt->close();
}

try {
    if ($action === 'create_folder') {
        $folder_name = trim($_POST['folder_name'] ?? '');
        $dept_id = intval($_POST['dept_id'] ?? 0);
        $parent_id = !empty($_POST['folder_id']) ? intval($_POST['folder_id']) : null;

        if (empty($folder_name) || $dept_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Folder name and department are required.']);
            exit();
        }

        if ($parent_id) {
            $stmt = $conn->prepare("INSERT INTO folders (name, dept_id, parent_id, created_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("siii", $folder_name, $dept_id, $parent_id, $admin_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO folders (name, dept_id, created_by) VALUES (?, ?, ?)");
            $stmt->bind_param("sii", $folder_name, $dept_id, $admin_id);
        }
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Created Folder', $folder_name, 'Cabinet');
        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'upload_file') {
        $dept_id = intval($_POST['dept_id'] ?? 0);
        $folder_id = !empty($_POST['folder_id']) ? intval($_POST['folder_id']) : null;

        if ($dept_id <= 0 || !isset($_FILES['file_doc'])) {
            echo json_encode(['status' => 'error', 'message' => 'Valid file and department are required.']);
            exit();
        }

        $uploadDir = '../uploads/documents/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $uploaded_count = 0;

        if (is_array($_FILES['file_doc']['name'])) {
            $total_files = count($_FILES['file_doc']['name']);
            for ($i = 0; $i < $total_files; $i++) {
                if ($_FILES['file_doc']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $orig_name = $_FILES['file_doc']['name'][$i];
                $file_size = $_FILES['file_doc']['size'][$i];
                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $storage_name = 'file_' . uniqid() . '_' . time() . '_' . $i . '.' . $ext;

                if (move_uploaded_file($_FILES['file_doc']['tmp_name'][$i], $uploadDir . $storage_name)) {
                    if ($folder_id) {
                        $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiisssi", $dept_id, $folder_id, $admin_id, $orig_name, $storage_name, $ext, $file_size);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO files (dept_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iisssi", $dept_id, $admin_id, $orig_name, $storage_name, $ext, $file_size);
                    }
                    $stmt->execute();
                    $stmt->close();
                    $uploaded_count++;
                }
            }
        } else {
            if ($_FILES['file_doc']['error'] === UPLOAD_ERR_OK) {
                $orig_name = $_FILES['file_doc']['name'];
                $file_size = $_FILES['file_doc']['size'];
                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $storage_name = 'file_' . uniqid() . '_' . time() . '.' . $ext;

                if (move_uploaded_file($_FILES['file_doc']['tmp_name'], $uploadDir . $storage_name)) {
                    if ($folder_id) {
                        $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiisssi", $dept_id, $folder_id, $admin_id, $orig_name, $storage_name, $ext, $file_size);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO files (dept_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iisssi", $dept_id, $admin_id, $orig_name, $storage_name, $ext, $file_size);
                    }
                    $stmt->execute();
                    $stmt->close();
                    $uploaded_count++;
                }
            }
        }

        if ($uploaded_count > 0) {
            logActivitySafely($conn, $admin_id, 'Uploaded Documents', "Uploaded $uploaded_count file(s)", 'Cabinet');
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded files.']);
        }
        exit();
    }
    elseif ($action === 'rename_folder') {
        $id = intval($_POST['id'] ?? 0);
        $new_name = trim($_POST['new_name'] ?? '');
        if ($id <= 0 || empty($new_name)) exit();
        $stmt = $conn->prepare("UPDATE folders SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'rename_file') {
        $id = intval($_POST['id'] ?? 0);
        $new_name = trim($_POST['new_name'] ?? '');
        if ($id <= 0 || empty($new_name)) exit();
        $stmt = $conn->prepare("UPDATE files SET display_name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'archive_file') {
        if (empty($items)) exit();
        foreach ($items as $item) {
            $id = intval($item['id']);
            $table = ($item['type'] === 'folder') ? 'folders' : 'files';
            $stmt = $conn->prepare("UPDATE $table SET is_archived = 1, archived_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'restore_archive') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? 'file';

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Item ID.']);
            exit();
        }

        $table = ($type === 'folder') ? 'folders' : 'files';
        $stmt = $conn->prepare("UPDATE $table SET is_archived = 0, archived_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Restored Item', "$type ID: $id", 'Archive');
        echo json_encode(['status' => 'success']);
        exit();
    }
    elseif ($action === 'trash_file') {
        if (empty($items)) exit();
        foreach ($items as $item) {
            $id = intval($item['id']);
            $table = ($item['type'] === 'folder') ? 'folders' : 'files';
            $stmt = $conn->prepare("UPDATE $table SET is_trash = 1, deleted_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'restore_trash') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? 'file';

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Item ID.']);
            exit();
        }

        $table = ($type === 'folder') ? 'folders' : 'files';
        $stmt = $conn->prepare("UPDATE $table SET is_trash = 0, deleted_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Restored From Trash', "$type ID: $id", 'Trash');
        echo json_encode(['status' => 'success']);
        exit();
    }
    elseif ($action === 'permanent_delete') {
        if (empty($items)) {
            echo json_encode(['status' => 'error', 'message' => 'No items selected.']);
            exit();
        }

        $uploadDir = '../uploads/documents/';

        foreach ($items as $item) {
            $id = intval($item['id']);
            $type = $item['type'];

            if ($type === 'file') {
                $stmt = $conn->prepare("SELECT storage_name FROM files WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $file = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($file && !empty($file['storage_name'])) {
                    $filePath = $uploadDir . $file['storage_name'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }

                $del = $conn->prepare("DELETE FROM files WHERE id = ?");
                $del->bind_param("i", $id);
                $del->execute();
                $del->close();
            } else {
                $del = $conn->prepare("DELETE FROM folders WHERE id = ?");
                $del->bind_param("i", $id);
                $del->execute();
                $del->close();
            }

            logActivitySafely($conn, $admin_id, 'Permanently Deleted Item', "$type ID: $id", 'Trash');
        }

        echo json_encode(['status' => 'success']);
        exit();
    }
    elseif ($action === 'paste_cut' || $action === 'paste_copy') {
        if (empty($items)) throw new Exception("No items to paste.");
        
        $dept_id = (isset($_POST['dept_id']) && $_POST['dept_id'] !== '') ? intval($_POST['dept_id']) : null;
        $target_folder_id = (isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '') ? intval($_POST['target_folder_id']) : null;
        
        if ($dept_id === null) throw new Exception("Target Department ID is missing.");

        foreach ($items as $item) {
            $id = intval($item['id']);
            $type = $item['type'];

            if ($action === 'paste_cut') {
                if ($type === 'folder') {
                    $stmt = $conn->prepare("UPDATE folders SET parent_id = ?, dept_id = ? WHERE id = ?");
                    $stmt->bind_param("iii", $target_folder_id, $dept_id, $id);
                    $stmt->execute();
                    $stmt->close();
                    recursiveUpdateDept($conn, $id, $dept_id);
                } else {
                    $stmt = $conn->prepare("UPDATE files SET folder_id = ?, dept_id = ? WHERE id = ?");
                    $stmt->bind_param("iii", $target_folder_id, $dept_id, $id);
                    $stmt->execute();
                    $stmt->close();
                }
            } 
            elseif ($action === 'paste_copy') {
                if ($type === 'folder') {
                    recursiveCopy($conn, $id, $target_folder_id, $dept_id, $admin_id, true);
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size, is_trash, is_archived) 
                        SELECT ?, ?, IF(? > 0, ?, uploader_id), CONCAT(display_name, ' - Copy'), storage_name, file_type, file_size, 0, 0 
                        FROM files WHERE id = ?
                    ");
                    $stmt->bind_param("iiiii", $dept_id, $target_folder_id, $admin_id, $admin_id, $id);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Items pasted successfully.']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

function logActivitySafely($conn, $user_id, $action, $item_name, $item_type) {
    try {
        $log = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, ?, ?)");
        if ($log) {
            $log->bind_param("isss", $user_id, $action, $item_name, $item_type);
            $log->execute();
            $log->close();
        }
    } catch (Exception $ex) {}
}
?>