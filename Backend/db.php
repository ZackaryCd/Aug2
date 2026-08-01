<?php
$host = "localhost";
$user = "admin";
$pass = "admin123";
$db   = "eu_db";
$port = 3306;

// Create connection
$conn = new mysqli($host, $user, $pass, $db, $port);

// Check connection
if ($conn->connect_error) {
    error_log("DB Connection failed: " . $conn->connect_error); // i-log sa server
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Service temporarily unavailable.']));
}

/**
 * Logs user activity and creates a notification.
 *
 * @param mysqli $conn
 * @param int|null $user_id
 * @param string $action
 * @param string $item_name
 * @param string $item_type
 */
function logActivity($conn, $user_id, $action, $item_name, $item_type)
{
    // Clean user_id
    $clean_user_id = (!empty($user_id) && (int)$user_id > 0)
        ? (int)$user_id
        : null;

    // Verify user exists
    if ($clean_user_id !== null) {
        $check = $conn->prepare("SELECT id FROM users WHERE id = ?");
        $check->bind_param("i", $clean_user_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows === 0) {
            $clean_user_id = null;
        }

        $check->close();
    }

    try {
        // Start Transaction
        $conn->begin_transaction();

        // Insert Audit Log
        $stmt = $conn->prepare("
            INSERT INTO audit_logs
            (user_id, action, item_name, item_type)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isss",
            $clean_user_id,
            $action,
            $item_name,
            $item_type
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        // Better Notification Message
        $message = ucfirst($action) . ' "' . $item_name . '"';

        // Insert Notification
        $stmtNotif = $conn->prepare("
            INSERT INTO notifications
            (user_id, message, is_read)
            VALUES (?, ?, 0)
        ");

        $stmtNotif->bind_param(
            "is",
            $clean_user_id,
            $message
        );

        if (!$stmtNotif->execute()) {
            throw new Exception($stmtNotif->error);
        }

        $stmtNotif->close();

        // Save all changes
        $conn->commit();

    } catch (Exception $e) {

        // Undo everything if one query fails
        $conn->rollback();

        // Save error in Apache/PHP log
        error_log("Activity Log Error: " . $e->getMessage());
    }
}
?>