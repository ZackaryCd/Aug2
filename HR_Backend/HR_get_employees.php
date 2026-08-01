<?php
session_start();
header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

try {
    // 1. Fetch All Employees
    $emp_query = "
        SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.status, u.dept_id, d.name AS department_name
        FROM users u
        LEFT JOIN departments d ON u.dept_id = d.id
        ORDER BY u.created_at DESC
    ";
    $emp_stmt = $conn->prepare($emp_query);
    $emp_stmt->execute();
    $employees = $emp_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $emp_stmt->close();

    // 2. Fetch All Departments for Filter & Dropdowns
    $dept_query = "SELECT id, name FROM departments ORDER BY name ASC";
    $dept_stmt = $conn->prepare($dept_query);
    $dept_stmt->execute();
    $departments = $dept_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $dept_stmt->close();

    echo json_encode([
        'status' => 'success',
        'employees' => $employees,
        'departments' => $departments
    ]);

    $conn->close();

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred: ' . $e->getMessage()]);
}
?>