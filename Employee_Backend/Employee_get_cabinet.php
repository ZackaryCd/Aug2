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

    // Kunin ang Department ID ng Employee
    $stmtUser = $conn->prepare("SELECT dept_id FROM users WHERE id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $user_dept_id = $userData['dept_id'] ?? 0;
    $stmtUser->close();

    $parent_id = isset($_GET['parent_id']) && $_GET['parent_id'] !== '' ? $_GET['parent_id'] : null;
    $dept_id_param = isset($_GET['dept_id']) && $_GET['dept_id'] !== '' ? intval($_GET['dept_id']) : null;

    $foldersList = [];
    $filesList = [];

    // ROOT DIRECTORY VIEW: Ipakita ang lahat ng Departments (Naka-lock ang ibat ibang dept sa employee)
    if ($parent_id === null && $dept_id_param === null) {
        $deptQuery = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
        if ($deptQuery) {
            while ($dept = $deptQuery->fetch_assoc()) {
                $is_locked = ($dept['id'] != $user_dept_id);
                $foldersList[] = [
                    'id' => 'dept_' . $dept['id'],
                    'name' => $dept['name'],
                    'type' => 'department',
                    'dept_id' => $dept['id'],
                    'is_locked' => $is_locked,
                    'date' => '-',
                    'size' => 0
                ];
            }
        }
    } 
    // INSIDE A DEPARTMENT / SUBFOLDER VIEW
    else {
        $target_dept_id = $dept_id_param ?: $user_dept_id;
        $is_dept_locked = ($target_dept_id != $user_dept_id);

        if ($parent_id !== null && $parent_id !== '') {
            $stmtFolders = $conn->prepare("
                SELECT id, name, dept_id, created_at AS date 
                FROM folders 
                WHERE dept_id = ? AND parent_id = ? AND is_archived = 0 AND is_trash = 0 
                ORDER BY name ASC
            ");
            $stmtFolders->bind_param("ii", $target_dept_id, $parent_id);
        } else {
            $stmtFolders = $conn->prepare("
                SELECT id, name, dept_id, created_at AS date 
                FROM folders 
                WHERE dept_id = ? AND parent_id IS NULL AND is_archived = 0 AND is_trash = 0 
                ORDER BY name ASC
            ");
            $stmtFolders->bind_param("i", $target_dept_id);
        }

        $stmtFolders->execute();
        $resFolders = $stmtFolders->get_result();
        while ($f = $resFolders->fetch_assoc()) {
            $f['type'] = 'folder';
            $f['is_locked'] = $is_dept_locked;
            $f['size'] = 0;
            $foldersList[] = $f;
        }
        $stmtFolders->close();

        // Kuhanin ang mga Files (Department Files o Personal Uploaded Files)
        if ($parent_id !== null && $parent_id !== '') {
            $stmtFiles = $conn->prepare("
                SELECT id, display_name AS name, storage_name, file_type, file_size AS size, uploaded_at AS date, dept_id 
                FROM files 
                WHERE (dept_id = ? OR uploader_id = ?) AND folder_id = ? AND is_archived = 0 AND is_trash = 0 
                ORDER BY display_name ASC
            ");
            $stmtFiles->bind_param("iii", $target_dept_id, $user_id, $parent_id);
        } else {
            $stmtFiles = $conn->prepare("
                SELECT id, display_name AS name, storage_name, file_type, file_size AS size, uploaded_at AS date, dept_id 
                FROM files 
                WHERE (dept_id = ? OR uploader_id = ?) AND folder_id IS NULL AND is_archived = 0 AND is_trash = 0 
                ORDER BY display_name ASC
            ");
            $stmtFiles->bind_param("ii", $target_dept_id, $user_id);
        }

        $stmtFiles->execute();
        $resFiles = $stmtFiles->get_result();
        while ($f = $resFiles->fetch_assoc()) {
            $f['type'] = 'file';
            $f['is_locked'] = $is_dept_locked;
            $filesList[] = $f;
        }
        $stmtFiles->close();
    }

    echo json_encode([
        'status' => 'success',
        'user_dept_id' => $user_dept_id,
        'folders' => $foldersList,
        'files' => $filesList
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>