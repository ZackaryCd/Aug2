<?php
session_start();
header('Content-Type: application/json');

// Error reporting for debugging (gawing 0 kapag in-upload na sa live server)
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    // Siguraduhing tama ang path patungo sa db.php
    if (!file_exists('../Backend/db.php')) {
        throw new Exception("Database configuration file not found.");
    }
    require_once '../Backend/db.php';

    // Siguraduhing Admin ang nag-a-access
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $admin_id = $_SESSION['user_id'];
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation kung walang laman ang required fields
    if (empty($fullname) || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Full name and email are required.']);
        exit();
    }

    // Suriin kung may ibang gumagamit na ng bagong email
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    if (!$check) {
        throw new Exception("Database prepare failed: " . $conn->error);
    }
    $check->bind_param("si", $email, $admin_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email address is already in use.']);
        $check->close();
        exit();
    }
    $check->close();

    // I-update ang database (kasama ang password kung may inilagay)
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET fullname = ?, email = ?, password = ? WHERE id = ?");
        $stmt->bind_param("sssi", $fullname, $email, $hashed, $admin_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $fullname, $email, $admin_id);
    }

    // Execute at i-update din ang active session
    if ($stmt->execute()) {
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update profile.']);
    }

    $stmt->close();
    $conn->close();

} catch (Throwable $e) {
    http_response_code(200); // 200 para ma-catch nang maayos ng fetch ang JSON error message at hindi mag 500 error
    echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
}
?>