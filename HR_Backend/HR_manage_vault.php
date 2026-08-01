<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
header('Content-Type: application/json');
require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. HR privileges required.']);
    exit;
}

$hr_dept_id = 1;
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create_folder') {
        $name = trim($_POST['name'] ?? '');
        $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? intval($_POST['parent_id']) : null;
        $dept_id = isset($_POST['dept_id']) && $_POST['dept_id'] !== '' ? intval($_POST['dept_id']) : $hr_dept_id;

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Folder name is required.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO folders (name, parent_id, dept_id, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siii", $name, $parent_id, $dept_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            throw new Exception("Failed to create folder.");
        }
        $stmt->close();
    } 
    elseif ($action === 'upload_file') {
        $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? intval($_POST['parent_id']) : null;
        $dept_id = isset($_POST['dept_id']) && $_POST['dept_id'] !== '' ? intval($_POST['dept_id']) : $hr_dept_id;

        if (!isset($_FILES['files'])) {
            echo json_encode(['status' => 'error', 'message' => 'No files uploaded.']);
            exit;
        }

        $uploadDir = '../uploads/vault/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($_FILES['files']['name'] as $key => $name) {
            if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['files']['tmp_name'][$key];
                $fileSize = $_FILES['files']['size'][$key];
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                
                $storageName = time() . '_' . uniqid() . '.' . $ext;
                $destination = $uploadDir . $storageName;

                if (move_uploaded_file($tmpName, $destination)) {
                    $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiisssi", $dept_id, $parent_id, $_SESSION['user_id'], $name, $storageName, $ext, $fileSize);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'rename') {
        $id = intval($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $newName = trim($_POST['new_name'] ?? '');

        if ($id <= 0 || empty($newName) || empty($type)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters for renaming.']);
            exit;
        }

        if ($type === 'folder') {
            $stmt = $conn->prepare("UPDATE folders SET name = ? WHERE id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE files SET display_name = ? WHERE id = ?");
        }
        
        $stmt->bind_param("si", $newName, $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            throw new Exception("Failed to rename item.");
        }
        $stmt->close();
    }
    elseif ($action === 'delete') {
        $items = json_decode($_POST['items'] ?? '[]', true);
        
        foreach ($items as $item) {
            $id = intval($item['id']);
            $type = $item['type'];

            if ($type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_trash = 1, deleted_at = NOW() WHERE id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_trash = 1, deleted_at = NOW() WHERE id = ?");
            }
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }

        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'archive') {
        $items = json_decode($_POST['items'] ?? '[]', true);
        
        foreach ($items as $item) {
            $id = intval($item['id']);
            $type = $item['type'];

            if ($type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_archived = 1, archived_at = NOW() WHERE id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_archived = 1, archived_at = NOW() WHERE id = ?");
            }
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }

        echo json_encode(['status' => 'success']);
    }
    elseif ($action === 'paste_copy' || $action === 'paste_cut') {
        $items = json_decode($_POST['items'] ?? '[]', true);
        $target_folder_id = isset($_POST['target_folder_id']) && $_POST['target_folder_id'] !== '' ? intval($_POST['target_folder_id']) : null;
        $dept_id = isset($_POST['dept_id']) && $_POST['dept_id'] !== '' ? intval($_POST['dept_id']) : $hr_dept_id;

        foreach ($items as $item) {
            $id = intval($item['id']);
            $type = $item['type'];

            if ($action === 'paste_cut') {
                if ($type === 'folder') {
                    $stmt = $conn->prepare("UPDATE folders SET parent_id = ? WHERE id = ?");
                } else {
                    $stmt = $conn->prepare("UPDATE files SET folder_id = ? WHERE id = ?");
                }
                $stmt->bind_param("ii", $target_folder_id, $id);
                $stmt->execute();
                $stmt->close();
            } else {
                if ($type === 'folder') {
                    $res = $conn->query("SELECT name FROM folders WHERE id = $id");
                    if ($row = $res->fetch_assoc()) {
                        $newName = $row['name'] . ' - Copy';
                        $stmt = $conn->prepare("INSERT INTO folders (name, parent_id, dept_id, created_by) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("siii", $newName, $target_folder_id, $dept_id, $_SESSION['user_id']);
                        $stmt->execute();
                        $stmt->close();
                    }
                } else {
                    $res = $conn->query("SELECT display_name, storage_name, file_type, file_size FROM files WHERE id = $id");
                    if ($row = $res->fetch_assoc()) {
                        $newDisplayName = 'Copy of ' . $row['display_name'];
                        $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiisssi", $dept_id, $target_folder_id, $_SESSION['user_id'], $newDisplayName, $row['storage_name'], $row['file_type'], $row['file_size']);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }

        echo json_encode(['status' => 'success']);
    }
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>  