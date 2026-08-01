<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $maxAttempts = 5;
    $lockoutMinutes = 15;

    if (empty($email) || empty($password)) {
        header("Location: ../Login.html?error=invalid_password");
        exit();
    }

    // ============================================================
    // CHECK LOCKOUT
    // ============================================================

    $la = $conn->prepare("
        SELECT attempts, locked_until
        FROM login_attempts
        WHERE email = ?
        LIMIT 1
    ");

    $la->bind_param("s", $email);
    $la->execute();

    $attemptRow = $la->get_result()->fetch_assoc();

    $la->close();

    if (
        $attemptRow &&
        !empty($attemptRow['locked_until']) &&
        strtotime($attemptRow['locked_until']) > time()
    ) {

        $secsLeft = strtotime($attemptRow['locked_until']) - time();

        header("Location: ../Login.html?error=account_locked&secs={$secsLeft}");
        exit();
    }

    // ============================================================
    // GET USER
    // ============================================================

    $stmt = $conn->prepare("
        SELECT
            id,
            dept_id,
            first_name,
            last_name,
            email,
            password,
            role,
            approval_status,
            status,
            mfa_enabled
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        // ========================================================
        // PASSWORD VERIFIED
        // ========================================================

        if (password_verify($password, $user['password'])) {

            // Pending
            if (strtolower($user['approval_status']) === 'pending') {
                header("Location: ../Login.html?error=account_pending");
                exit();
            }

            // Rejected
            if (strtolower($user['approval_status']) === 'rejected') {
                header("Location: ../Login.html?error=account_rejected");
                exit();
            }

            // Archived
            if (strtolower($user['status']) !== 'active') {
                header("Location: ../Login.html?error=account_inactive");
                exit();
            }

            // ====================================================
            // CLEAR FAILED ATTEMPTS
            // ====================================================

            $clear = $conn->prepare("
                DELETE FROM login_attempts
                WHERE email = ?
            ");

            $clear->bind_param("s", $email);
            $clear->execute();
            $clear->close();

            // ====================================================
            // CREATE SESSION
            // ====================================================

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['dept_id'] = (int)$user['dept_id'];
            $_SESSION['role'] = strtolower($user['role']);
            
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
            $_SESSION['mfa_enabled'] = (int)$user['mfa_enabled'];
            $_SESSION['mfa_passed'] = $_SESSION['mfa_enabled'] ? 0 : 1;


            // ====================================================
            // REDIRECT
            // ====================================================

           // Siguraduhin na ang role ay tugma sa database values mo
if ($_SESSION['role'] === 'super_admin') {
                header("Location: ../Super_Admin/SA_Dashboard.html");
            } elseif ($_SESSION['role'] === 'hr') {
                header("Location: ../HR/HR_Dashboard.php");
            } elseif ($_SESSION['role'] === 'admin') {
                header("Location: ../Admin/Admin_Dashboard.php");
            } elseif ($_SESSION['role'] === 'team_leader' || $_SESSION['role'] === 'tl') {
                header("Location: ../TeamLeader/TeamLeader_Dashboard.php");
            } elseif ($_SESSION['role'] === 'manager') {
                header("Location: ../Manager/Manager_Dashboard.php"); 
            } else {
                header("Location: ../Employee/Employee_Dashboard.php");
            }
            exit();
        }
    }

    // ============================================================
    // LOGIN FAILED
    // ============================================================

    $currentAttempts = $attemptRow
        ? $attemptRow['attempts'] + 1
        : 1;

    if ($currentAttempts >= $maxAttempts) {

        $lockUntil = date(
            'Y-m-d H:i:s',
            time() + ($lockoutMinutes * 60)
        );

        $upsert = $conn->prepare("
            INSERT INTO login_attempts
                (email, ip, attempts, locked_until, last_attempt)
            VALUES
                (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                attempts = VALUES(attempts),
                ip = VALUES(ip),
                locked_until = VALUES(locked_until),
                last_attempt = NOW()
        ");

        $upsert->bind_param(
            "ssis",
            $email,
            $ip,
            $currentAttempts,
            $lockUntil
        );

        $upsert->execute();
        $upsert->close();

        header("Location: ../Login.html?error=account_locked&secs=" . ($lockoutMinutes * 60));
        exit();

    } else {

        $upsert = $conn->prepare("
            INSERT INTO login_attempts
                (email, ip, attempts, last_attempt)
            VALUES
                (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                attempts = VALUES(attempts),
                ip = VALUES(ip),
                last_attempt = NOW()
        ");

        $upsert->bind_param(
            "ssi",
            $email,
            $ip,
            $currentAttempts
        );

        $upsert->execute();
        $upsert->close();

        $left = $maxAttempts - $currentAttempts;

        header("Location: ../Login.html?error=invalid_password&left={$left}");
        exit();
    }
}

$conn->close();