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
$admin_id = $_SESSION['user_id'];

try {
    // ----------------------------------------------------
    // 1. ADD NEW EMPLOYEE
    // ----------------------------------------------------
    if ($action === 'add') {
        $first_name = trim($_POST['firstName'] ?? '');
        $last_name = trim($_POST['lastName'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dept_id = intval($_POST['department'] ?? 0);
        $role = trim($_POST['role'] ?? 'employee');
        $raw_password = $_POST['password'] ?? 'EuFile123!';

        if (empty($first_name) || empty($last_name) || empty($email) || $dept_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
            exit();
        }

        // Tignan kung umiiral na ang email
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email address already registered.']);
            $check_stmt->close();
            exit();
        }
        $check_stmt->close();

        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (first_name, last_name, email, dept_id, role, password, approval_status, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'approved', 'Active')
        ");
        $stmt->bind_param("sssiss", $first_name, $last_name, $email, $dept_id, $role, $hashed_password);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Add Employee', "$first_name $last_name (#$new_id)", 'User Management');

        echo json_encode(['status' => 'success', 'message' => 'Employee added successfully.']);
        exit();
    }

    // ----------------------------------------------------
    // 2. UPDATE EMPLOYEE INFORMATION
    // ----------------------------------------------------
    elseif ($action === 'update') {
        $emp_id = intval($_POST['empId'] ?? 0);
        $first_name = trim($_POST['firstName'] ?? '');
        $last_name = trim($_POST['lastName'] ?? '');
        $dept_id = intval($_POST['department'] ?? 0);
        $role = trim($_POST['role'] ?? 'employee');

        if ($emp_id <= 0 || empty($first_name) || empty($last_name) || $dept_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters for update.']);
            exit();
        }

        $stmt = $conn->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, dept_id = ?, role = ? 
            WHERE id = ?
        ");
        $stmt->bind_param("ssisi", $first_name, $last_name, $dept_id, $role, $emp_id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Update Staff Profile', "$first_name $last_name (ID: $emp_id)", 'User Management');

        echo json_encode(['status' => 'success', 'message' => 'Employee details updated.']);
        exit();
    }

    // ----------------------------------------------------
    // 3. TOGGLE STATUS (ACTIVE / ARCHIVED)
    // ----------------------------------------------------
    elseif ($action === 'toggle_status') {
        $emp_id = intval($_POST['empId'] ?? 0);
        $new_status = trim($_POST['newStatus'] ?? 'Active');

        if ($emp_id <= 0 || !in_array($new_status, ['Active', 'Archived'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid status change parameters.']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $emp_id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Change Account Status', "User #$emp_id -> $new_status", 'User Management');

        echo json_encode(['status' => 'success', 'message' => "Account status changed to $new_status."]);
        exit();
    }

    // ----------------------------------------------------
    // 4. RESET PASSWORD
    // ----------------------------------------------------
    elseif ($action === 'reset_password') {
        $emp_id = intval($_POST['empId'] ?? 0);

        if ($emp_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid employee ID.']);
            exit();
        }

        $default_password = password_hash('EuFile123!', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $default_password, $emp_id);
        $stmt->execute();
        $stmt->close();

        logActivitySafely($conn, $admin_id, 'Reset Password', "Default password set for User #$emp_id", 'User Management');

        echo json_encode(['status' => 'success', 'message' => 'Password reset to EuFile123!']);
        exit();
    }

    // ----------------------------------------------------
    // 5. BULK CSV IMPORT
    // ----------------------------------------------------
    elseif ($action === 'bulk_import') {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Valid CSV file required.']);
            exit();
        }

        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");

        if ($handle === false) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to read CSV file.']);
            exit();
        }

        $header = fgetcsv($handle, 1000, ","); // Laktawan ang header row
        $imported_count = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== false) {
            $first_name = trim($data[0] ?? '');
            $last_name = trim($data[1] ?? '');
            $email = trim($data[2] ?? '');
            $raw_pass = trim($data[3] ?? 'EuFile123!');
            $dept_id = intval($data[4] ?? 1);
            $role = trim($data[5] ?? 'employee');

            if (empty($first_name) || empty($last_name) || empty($email)) continue;

            $hash_pass = password_hash($raw_pass, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users (first_name, last_name, email, password, dept_id, role, approval_status, status)
                VALUES (?, ?, ?, ?, ?, ?, 'approved', 'Active')
                ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), dept_id = VALUES(dept_id)
            ");
            $stmt->bind_param("ssssis", $first_name, $last_name, $email, $hash_pass, $dept_id, $role);
            if ($stmt->execute()) {
                $imported_count++;
            }
            $stmt->close();
        }

        fclose($handle);

        logActivitySafely($conn, $admin_id, 'Bulk CSV Import', "Imported $imported_count employees", 'User Management');

        echo json_encode(['status' => 'success', 'message' => "Successfully imported/updated $imported_count records."]);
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
        // Fallback
    }
}
?>