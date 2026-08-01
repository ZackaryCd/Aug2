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
        $folder_name = trim($_POST['folder_name'] ?? '');
        if (empty($folder_name)) {
            echo json_encode(['status' => 'error', 'message' => 'Folder name is required.']);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO folders (name, dept_id, created_by) VALUES (?, ?, ?)");
        $stmt->bind_param("sii", $folder_name, $dept_id, $user_id);
        if ($stmt->execute()) {
            $stmt->close();

            // Log activity
            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Created folder', ?, 'Cabinet')");
            $log_stmt->bind_param("is", $user_id, $folder_name);
            $log_stmt->execute();
            $log_stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Folder created successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create folder.']);
        }
    } elseif ($action === 'upload_file') {
        if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'No file uploaded or upload error.']);
            exit();
        }

        $folder_id = !empty($_POST['folder_id']) ? intval($_POST['folder_id']) : null;
        $file = $_FILES['document'];
        $original_name = $file['name'];
        $file_size = $file['size'];
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        $upload_dir = '../uploads/documents/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $storage_name = time() . '_' . uniqid() . '.' . $ext;
        $target_path = $upload_dir . $storage_name;

        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $stmt = $conn->prepare("INSERT INTO files (dept_id, folder_id, uploader_id, display_name, storage_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisssi", $dept_id, $folder_id, $user_id, $original_name, $storage_name, $ext, $file_size);
            
            if ($stmt->execute()) {
                $stmt->close();

                // Log activity
                $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Uploaded file', ?, 'Cabinet')");
                $log_stmt->bind_param("is", $user_id, $original_name);
                $log_stmt->execute();
                $log_stmt->close();

                echo json_encode(['status' => 'success', 'message' => 'File uploaded successfully.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to save file details in database.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded file.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    }

    $conn->close();

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>