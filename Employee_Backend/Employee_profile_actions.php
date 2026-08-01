<?php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    // 1. UPDATE PERSONAL INFORMATION & PROFILE PICTURE
    if ($action === 'update_info') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($first_name) || empty($last_name) || empty($email)) {
            echo json_encode(['status' => 'error', 'message' => 'First Name, Last Name, and Email are required.']);
            exit;
        }

        // Update Text Fields
        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("sssi", $first_name, $last_name, $email, $user_id);
        $stmt->execute();
        $stmt->close();

        // Handle Profile Picture Upload
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_pic'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $avatar_name = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $upload_dir = '../uploads/avatars/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file['tmp_name'], $upload_dir . $avatar_name)) {
                $stmtPic = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                $stmtPic->bind_param("si", $avatar_name, $user_id);
                $stmtPic->execute();
                $stmtPic->close();
            }
        }

        // Audit Log
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Update Profile', 'Account Settings', 'User Management')");
        $log_stmt->bind_param("i", $user_id);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Profile information updated successfully.']);
        exit;
    }

    // 2. CHANGE PASSWORD
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';

        if (empty($current_password) || empty($new_password)) {
            echo json_encode(['status' => 'error', 'message' => 'Please fill in all password fields.']);
            exit;
        }

        // Fetch Current Password Hash
        $stmtPass = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmtPass->bind_param("i", $user_id);
        $stmtPass->execute();
        $userData = $stmtPass->get_result()->fetch_assoc();
        $stmtPass->close();

        if (!password_verify($current_password, $userData['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
            exit;
        }

        // Update Password
        $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmtUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUpdate->bind_param("si", $new_hash, $user_id);
        $stmtUpdate->execute();
        $stmtUpdate->close();

        // Audit Log
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Change Password', 'Security Settings', 'User Management')");
        $log_stmt->bind_param("i", $user_id);
        $log_stmt->execute();
        $log_stmt->close();

        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>