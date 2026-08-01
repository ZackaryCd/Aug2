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

$parent_id = (isset($_GET['parent_id']) && $_GET['parent_id'] !== 'null' && $_GET['parent_id'] !== '') ? intval($_GET['parent_id']) : null;
$dept_id = (isset($_GET['dept_id']) && $_GET['dept_id'] !== 'null' && $_GET['dept_id'] !== '') ? intval($_GET['dept_id']) : null;

$response = ['folders' => [], 'files' => []];

try {
    // 1. ROOT LEVEL: Ipakita muna ang lahat ng Department Folders
    if ($parent_id === null && $dept_id === null) {
        $stmt = $conn->prepare("SELECT id, name, 'folder' AS type FROM departments ORDER BY name ASC");
        $stmt->execute();
        $response['folders'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } 
    // 2. DEEP LEVEL: Kapag pumasok na sa loob ng Department o Sub-folder
    else {
        // ----- FOLDERS -------------------------------------------------
        $query_folder = "SELECT f.id, f.name, f.dept_id, 'folder' AS type FROM folders f WHERE f.parent_id <=> ?";
        $types  = "i";
        $params = [$parent_id];
        
        if ($dept_id !== null) { 
            $query_folder .= " AND f.dept_id = ?"; 
            $types .= "i"; 
            $params[] = $dept_id; 
        }
        $query_folder .= " AND f.is_trash = 0 AND f.is_archived = 0 ORDER BY f.name ASC";

        $stmt_f = $conn->prepare($query_folder);
        $stmt_f->bind_param($types, ...$params);
        $stmt_f->execute();
        $response['folders'] = $stmt_f->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_f->close();

        // ----- FILES ---------------------------------------------------
        $query_file = "SELECT f.id, f.display_name AS name, f.file_type AS type, f.file_size AS size, f.uploaded_at AS date, f.storage_name
                       FROM files f WHERE f.folder_id <=> ?";
        $types2  = "i";
        $params2 = [$parent_id];
        
        if ($dept_id !== null) { 
            $query_file .= " AND f.dept_id = ?"; 
            $types2 .= "i"; 
            $params2[] = $dept_id; 
        }
        $query_file .= " AND f.is_trash = 0 AND f.is_archived = 0 ORDER BY f.uploaded_at DESC";

        $stmt_fi = $conn->prepare($query_file);
        $stmt_fi->bind_param($types2, ...$params2);
        $stmt_fi->execute();
        $response['files'] = $stmt_fi->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_fi->close();
    }

    echo json_encode($response);
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>