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

// HR department ID (Usually 1 para sa Human Resources Dept.)
$hr_dept_id = 1; 
$parent_id = isset($_GET['parent_id']) && $_GET['parent_id'] !== '' ? intval($_GET['parent_id']) : null;
$current_dept = isset($_GET['dept_id']) && $_GET['dept_id'] !== '' ? intval($_GET['dept_id']) : null;

try {
    $folders = [];
    $files = [];

    if ($current_dept === null) {
        $resDepts = $conn->query("SELECT id, name FROM departments ORDER BY id ASC");
        
        if ($resDepts) {
            while ($dept = $resDepts->fetch_assoc()) {
                $folders[] = [
                    'id' => 'dept_' . $dept['id'], 
                    'name' => $dept['name'], 
                    'date' => null,
                    'type' => 'department',
                    // I-lock ang ibang department maliban sa HR department para sa HR role
                    'is_locked' => (intval($dept['id']) !== $hr_dept_id && $_SESSION['role'] === 'hr')
                ];
            }
        }
    } 
    else {
        if ($_SESSION['role'] === 'hr' && $current_dept !== $hr_dept_id) {
            throw new Exception("Access Denied. You are restricted to the Human Resources department.");
        }

        $f_query = ($parent_id === null) 
            ? "SELECT id, name, created_at AS date FROM folders WHERE dept_id = ? AND parent_id IS NULL AND is_trash = 0 AND is_archived = 0"
            : "SELECT id, name, created_at AS date FROM folders WHERE parent_id = ? AND is_trash = 0 AND is_archived = 0";
        
        $stmtF = $conn->prepare($f_query);
        if (!$stmtF) throw new Exception("Prepare failed for folders: " . $conn->error);

        $bind_folder_val = ($parent_id === null) ? $current_dept : $parent_id;
        $stmtF->bind_param("i", $bind_folder_val);
        $stmtF->execute();
        $foldersResult = $stmtF->get_result()->fetch_all(MYSQLI_ASSOC);
        
        foreach ($foldersResult as $folder) {
            $folder['type'] = 'folder';
            $folder['is_locked'] = false;
            $folders[] = $folder;
        }
        $stmtF->close();

        $fi_query = ($parent_id === null)
            ? "SELECT id, display_name AS name, storage_name, file_size AS size, uploaded_at AS date FROM files WHERE dept_id = ? AND folder_id IS NULL AND is_trash = 0 AND is_archived = 0"
            : "SELECT id, display_name AS name, storage_name, file_size AS size, uploaded_at AS date FROM files WHERE folder_id = ? AND is_trash = 0 AND is_archived = 0";
            
        $stmtFi = $conn->prepare($fi_query);
        if (!$stmtFi) throw new Exception("Prepare failed for files: " . $conn->error);

        $bind_file_val = ($parent_id === null) ? $current_dept : $parent_id;
        $stmtFi->bind_param("i", $bind_file_val);
        $stmtFi->execute();
        $filesResult = $stmtFi->get_result()->fetch_all(MYSQLI_ASSOC);
        
        foreach ($filesResult as $file) {
            $file['type'] = 'file';
            $file['is_locked'] = false;
            $files[] = $file;
        }
        $stmtFi->close();
    }

    echo json_encode([
        'status' => 'success', 
        'folders' => $folders, 
        'files' => $files
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage()
    ]);
}
?>  