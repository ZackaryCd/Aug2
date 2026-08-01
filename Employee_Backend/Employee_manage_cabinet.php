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

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';

    // Kunin ang Department ID ng Employee
    $stmtDept = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $stmtDept->bind_param("i", $user_id);
    $stmtDept->execute();
    $user_dept_id = $stmtDept->get_result()->fetch_assoc()['dept_id'] ?? 0;
    $stmtDept->close();

    if (!$user_dept_id) {
        echo json_encode(['status' => 'error', 'message' => 'Employee has no assigned department.']);
        exit();
    }

    // 1. CREATE FOLDER
    if ($action === 'create_folder') {
        $name = trim($_POST['name'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $dept_id = !empty($_POST['dept_id']) ? intval($_POST['dept_id']) : $user_dept_id;

        // Restriction check
        if ($dept_id != $user_dept_id) {
            echo json_encode(['status' => 'error', 'message' => 'Restricted: Cannot create folder outside your assigned department.']);
            exit();
        }

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Folder name is required.']);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO folders (name, parent_id, dept_id, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siii", $name, $parent_id, $user_dept_id, $user_id);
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
    // 2. UPLOAD FILE
    elseif ($action === 'upload_file') {
        $dept_id = !empty($_POST['dept_id']) ? intval($_POST['dept_id']) : $user_dept_id;

        if ($dept_id != $user_dept_id) {
            echo json_encode(['status' => 'error', 'message' => 'Restricted: Cannot upload files outside your assigned department.']);
            exit();
        }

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
                    $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, user_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("iiiisssi", $user_dept_id, $parent_id, $user_id, $user_id, $original_name, $storage_name, $ext, $file_size);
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
    // 3. RENAME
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
            $stmt = $conn->prepare("UPDATE files SET display_name = ? WHERE id = ? AND (dept_id = ? OR uploader_id = ?)");
        }
        
        if ($type === 'folder') {
            $stmt->bind_param("sii", $new_name, $id, $user_dept_id);
        } else {
            $stmt->bind_param("siii", $new_name, $id, $user_dept_id, $user_id);
        }

        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['status' => 'success', 'message' => 'Item renamed successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to rename item or unauthorized.']);
        }
    } 
    // 4. MOVE TO TRASH
    elseif ($action === 'delete') {
        $items = json_decode($_POST['items'] ?? '[]', true);

        foreach ($items as $item) {
            $item_id = intval($item['id']);
            $item_type = $item['type'];

            if ($item_type === 'folder') {
                $stmt = $conn->prepare("UPDATE folders SET is_trash = 1, deleted_at = NOW() WHERE id = ? AND dept_id = ?");
                $stmt->bind_param("ii", $item_id, $user_dept_id);
            } else {
                $stmt = $conn->prepare("UPDATE files SET is_trash = 1, deleted_at = NOW() WHERE id = ? AND (dept_id = ? OR uploader_id = ?)");
                $stmt->bind_param("iii", $item_id, $user_dept_id, $user_id);
            }
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['status' => 'success', 'message' => 'Moved to trash bin successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
    }

    $conn->close();

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>