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

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    if ($action === 'update_info') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');

        if (empty($first_name) || empty($last_name)) {
            echo json_encode(['status' => 'error', 'message' => 'First name and last name are required.']);
            exit();
        }

        $profile_pic_filename = null;

        // Process profile picture upload if provided
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($ext, $allowedExts)) {
                $profile_pic_filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                $destination = $uploadDir . $profile_pic_filename;

                move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination);
            }
        }

        if ($profile_pic_filename) {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, profile_pic = ? WHERE id = ?");
            $stmt->bind_param("sssi", $first_name, $last_name, $profile_pic_filename, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ? WHERE id = ?");
            $stmt->bind_param("ssi", $first_name, $last_name, $user_id);
        }

        $stmt->execute();
        $stmt->close();

        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;

        logActivitySafely($conn, $user_id, 'Updated Profile Information', "User #$user_id", 'Profile');

        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
        exit();
    } 
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';

        if (empty($current_password) || empty($new_password)) {
            echo json_encode(['status' => 'error', 'message' => 'All password fields are required.']);
            exit();
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$res || !password_verify($current_password, $res['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
            exit();
        }

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_hash, $user_id);
        $update_stmt->execute();
        $update_stmt->close();

        logActivitySafely($conn, $user_id, 'Changed Password', "User #$user_id", 'Profile');

        echo json_encode(['status' => 'success', 'message' => 'Password changed successfully.']);
        exit();
    } 
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
        exit();
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit();
}

function logActivitySafely($conn, $user_id, $action, $item_name, $item_type) {
    try {
        $log = $conn->prepare("INSERT INTO audit_logs (user_id, action, item_name, item_type) VALUES (?, ?, ?, ?)");
        if ($log) {
            $log->bind_param("isss", $user_id, $action, $item_name, $item_type);
            $log->execute();
            $log->close();
        }
    } catch (Exception $ex) {
        // Fallback catch
    }
}
?>