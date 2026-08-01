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

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');

try {
    $where_file = ["f.is_trash = 1"];
    $where_folder = ["fo.is_trash = 1"];

    if (!empty($search)) {
        $s = "%$search%";
        $where_file[] = "f.display_name LIKE '$s'";
        $where_folder[] = "fo.name LIKE '$s'";
    }

    $where_file_sql = implode(" AND ", $where_file);
    $where_folder_sql = implode(" AND ", $where_folder);

    $union_query = "
        SELECT f.id, f.display_name AS name, 'file' AS type, f.file_size, f.deleted_at, d.name AS dept_name
        FROM files f
        LEFT JOIN departments d ON f.dept_id = d.id
        WHERE $where_file_sql
        UNION ALL
        SELECT fo.id, fo.name, 'folder' AS type, 0 AS file_size, fo.deleted_at, d.name AS dept_name
        FROM folders fo
        LEFT JOIN departments d ON fo.dept_id = d.id
        WHERE $where_folder_sql
    ";

    $count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM ($union_query) AS combined");
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();

    $total_pages = ceil($total_records / $limit) ?: 1;

    $data_stmt = $conn->prepare("$union_query ORDER BY deleted_at DESC LIMIT ? OFFSET ?");
    $data_stmt->bind_param("ii", $limit, $offset);
    $data_stmt->execute();
    $trash_items = $data_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $data_stmt->close();

    echo json_encode([
        'status' => 'success',
        'data' => $trash_items,
        'total_pages' => $total_pages,
        'current_page' => $page
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>