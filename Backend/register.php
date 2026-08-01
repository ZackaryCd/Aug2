<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
require 'db.php'; 

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid input.']);
    exit;
}

$first_name = trim($data['first_name'] ?? '');
$last_name  = trim($data['last_name'] ?? '');
$dept_name  = trim($data['department'] ?? '');
$email      = trim($data['email'] ?? '');
$password   = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);
$role       = strtolower(trim($data['role'] ?? 'employee'));

if (!$first_name || !$last_name || !$dept_name || !$email || !$password) {
    echo json_encode(['status' => 'error', 'msg' => 'Please fill out all required fields.']);
    exit;
}

// 1. Verify Department
$d = $conn->prepare("SELECT id FROM departments WHERE name = ?");
$d->bind_param("s", $dept_name);
$d->execute();
$dept = $d->get_result()->fetch_assoc();

if (!$dept) {
    echo json_encode(['status' => 'error', 'msg' => 'Department not found.']);
    exit;
}

// 2. Validate Role (Naidagdag na ang hr at super_admin)
$allowed = ['employee', 'team_leader', 'manager', 'hr', 'admin', 'super_admin'];
$role = in_array($role, $allowed) ? $role : 'employee';

// 3. Insert with pending status (Manual Admin Approval)
$sql = "INSERT INTO users (first_name, last_name, dept_id, email, password, role, approval_status) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssisss", $first_name, $last_name, $dept['id'], $email, $password, $role);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'msg' => 'Registration successful. Awaiting admin approval.']);
} else {
    echo json_encode(['status' => 'error', 'msg' => 'Database error: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>