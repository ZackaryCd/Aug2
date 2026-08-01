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

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Kuhanin ang Department ID at Name ng Manager
    $stmtUser = $conn->prepare("SELECT u.dept_id, d.name AS dept_name FROM users u LEFT JOIN departments d ON u.dept_id = d.id WHERE u.id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $dept_id = $userData['dept_id'] ?? null;
    $dept_name = $userData['dept_name'] ?? 'Department';
    $stmtUser->close();

    if (!$dept_id) {
        echo json_encode(['status' => 'error', 'message' => 'No department assigned to this manager.']);
        exit();
    }

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    $search = trim($_GET['search'] ?? '');

    // Scoped sa dept_id ng Manager
    $where_file = ["f.dept_id = $dept_id", "f.is_archived = 1", "f.is_trash = 0"];
    $where_folder = ["fo.dept_id = $dept_id", "fo.is_archived = 1", "fo.is_trash = 0"];

    if (!empty($search)) {
        $s = $conn->real_escape_string($search);
        $where_file[] = "f.display_name LIKE '%$s%'";
        $where_folder[] = "fo.name LIKE '%$s%'";
    }

    $where_file_sql = implode(" AND ", $where_file);
    $where_folder_sql = implode(" AND ", $where_folder);

    $union_query = "
        SELECT f.id, f.display_name AS name, 'file' AS type, f.file_size, f.archived_at, d.name AS dept_name
        FROM files f
        LEFT JOIN departments d ON f.dept_id = d.id
        WHERE $where_file_sql
        UNION ALL
        SELECT fo.id, fo.name, 'folder' AS type, 0 AS file_size, fo.archived_at, d.name AS dept_name
        FROM folders fo
        LEFT JOIN departments d ON fo.dept_id = d.id
        WHERE $where_folder_sql
    ";

    $count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM ($union_query) AS combined");
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $count_stmt->close();

    $total_pages = ceil($total_records / $limit) ?: 1;

    $data_stmt = $conn->prepare("$union_query ORDER BY archived_at DESC LIMIT ? OFFSET ?");
    $data_stmt->bind_param("ii", $limit, $offset);
    $data_stmt->execute();
    $archives = $data_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $data_stmt->close();

    echo json_encode([
        'status' => 'success',
        'dept_name' => $dept_name,
        'data' => $archives,
        'total_pages' => $total_pages,
        'current_page' => $page
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>