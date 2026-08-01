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

    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['team_leader', 'manager', 'admin', 'super_admin'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($first_name) || empty($last_name) || empty($email)) {
            echo json_encode(['status' => 'error', 'message' => 'All basic fields are required.']);
            exit();
        }

        // Suriin kung may in-upload na bagong profile picture
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed_exts)) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid image format.']);
                exit();
            }

            $avatar_name = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $target_file = $upload_dir . $avatar_name;

            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
                $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, profile_pic = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $first_name, $last_name, $email, $avatar_name, $user_id);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to upload photo.']);
                exit();
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("sssi", $first_name, $last_name, $email, $user_id);
        }

        if ($stmt->execute()) {
            $stmt->close();

            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Updated profile information', 'Account', 'Profile')");
            $log_stmt->bind_param("i", $user_id);
            $log_stmt->execute();
            $log_stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Profile information updated successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update profile.']);
        }

    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';

        if (empty($current_password) || empty($new_password)) {
            echo json_encode(['status' => 'error', 'message' => 'Both password fields are required.']);
            exit();
        }

        // Kuhanin ang lumang password hash para ma-verify
        $stmtPass = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmtPass->bind_param("i", $user_id);
        $stmtPass->execute();
        $userPass = $stmtPass->get_result()->fetch_assoc();
        $stmtPass->close();

        if (!password_verify($current_password, $userPass['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
            exit();
        }

        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmtUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUpdate->bind_param("si", $new_hashed_password, $user_id);

        if ($stmtUpdate->execute()) {
            $stmtUpdate->close();

            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, 'Changed security password', 'Account', 'Security')");
            $log_stmt->bind_param("i", $user_id);
            $log_stmt->execute();
            $log_stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update password.']);
        }

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>