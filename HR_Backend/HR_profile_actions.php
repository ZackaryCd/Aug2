<?php
session_start();
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../Backend/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    if ($action === 'update_info') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');

        if (empty($first_name) || empty($last_name)) {
            echo json_encode(['status' => 'error', 'message' => 'First and last names are required.']);
            exit;
        }

        $profile_pic_filename = null;

        // Tinitingnan ang parehong possible field names mula sa FormData
        $file_key = isset($_FILES['profile_pic']) ? 'profile_pic' : (isset($_FILES['profile_picture']) ? 'profile_picture' : null);

        if ($file_key && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $ext = strtolower(pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($ext, $allowedExts)) {
                $profile_pic_filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                $destination = $uploadDir . $profile_pic_filename;

                if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $destination)) {
                    // Update gamit ang tamang column na `profile_picture`
                    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, profile_picture = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $first_name, $last_name, $profile_pic_filename, $user_id);
                } else {
                    $profile_pic_filename = null;
                }
            }
        }

        if (!$profile_pic_filename) {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ? WHERE id = ?");
            $stmt->bind_param("ssi", $first_name, $last_name, $user_id);
        }

        $stmt->execute();
        $stmt->close();

        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;

        echo json_encode(['status' => 'success']);
    } 
    elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';

        if (empty($current) || empty($newPass)) {
            echo json_encode(['status' => 'error', 'message' => 'All password fields are required.']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$res || !password_verify($current, $res['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
            exit;
        }

        $new_hash = password_hash($newPass, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_hash, $user_id);
        $update_stmt->execute();
        $update_stmt->close();

        echo json_encode(['status' => 'success']);
    } 
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action command.']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>