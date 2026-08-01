    <?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
    session_start();
    header('Content-Type: application/json');
    require 'db.php';

    // ---- Threshold / lockout policy ----
    const LOGIN_MAX_ATTEMPTS  = 5;
    const LOGIN_LOCK_SECONDS  = 30;

    $data     = json_decode(file_get_contents('php://input'), true);
    $email    = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? null;

    if ($email === '' || $password === '') {
        echo json_encode(['status' => 'error', 'msg' => 'Email and password are required.']);
        exit;
    }

    // 1) Check if this email is currently locked ---------------------------
    $stmt = $conn->prepare("SELECT attempts, locked_until FROM login_attempts WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $lockRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($lockRow && !empty($lockRow['locked_until'])) {
        $remaining = strtotime($lockRow['locked_until']) - time();
        if ($remaining > 0) {
            echo json_encode([
                'status'    => 'locked',
                'msg'       => "Account temporarily suspended. Try again in {$remaining}s.",
                'retry_in'  => $remaining,
            ]);
            exit;
        }
    }

    // 2) Verify credentials -------------------------------------------------
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $ok = $user && !empty($user['password']) && password_verify($password, $user['password']);

    if (!$ok) {
        // -- Increment failure counter, lock if threshold exceeded ---------
        $newAttempts = ($lockRow['attempts'] ?? 0) + 1;
        $lockUntil   = null;
        if ($newAttempts >= LOGIN_MAX_ATTEMPTS) {
            $lockUntil   = date('Y-m-d H:i:s', time() + LOGIN_LOCK_SECONDS);
            $newAttempts = 0; 
        }

        $up = $conn->prepare(
            "INSERT INTO login_attempts (email, ip, attempts, locked_until)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                ip           = VALUES(ip),
                attempts     = VALUES(attempts),
                locked_until = VALUES(locked_until)"
        );
        $up->bind_param("ssis", $email, $ip, $newAttempts, $lockUntil);
        $up->execute();
        $up->close();

        if ($lockUntil) {
            echo json_encode([
                'status'   => 'locked',
                'msg'      => 'Too many failed attempts. Suspended for ' . LOGIN_LOCK_SECONDS . 's.',
                'retry_in' => LOGIN_LOCK_SECONDS,
            ]);
        } else {
            echo json_encode([
                'status'    => 'error',
                'msg'       => 'Invalid email or password.',
                'remaining' => LOGIN_MAX_ATTEMPTS - $newAttempts,
            ]);
        }
        exit;
    }

    // 2b) Strictly block accounts based on approval_status from DB -----------
    $stmt = $conn->prepare("SELECT approval_status, status FROM users WHERE id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $check = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $approval_status = strtolower($check['approval_status'] ?? 'pending');
    $account_status  = strtolower($check['status'] ?? 'active');

    if ($approval_status === 'rejected') {
        echo json_encode(['status' => 'error', 'msg' => 'Access denied. Account has been rejected.']);
        exit;
    }

    if ($approval_status === 'pending') {
        echo json_encode(['status' => 'error', 'msg' => 'Account is still awaiting admin approval.']);
        exit;
    }

    // 2c) Check account status (Archived)
    if ($account_status !== 'active') {
        echo json_encode(['status' => 'error', 'msg' => 'This account is archived.']);
        exit;
    }

    // 3) Success — clear lockout, hydrate session --------------------------
    $clear = $conn->prepare("DELETE FROM login_attempts WHERE email = ?");
    $clear->bind_param("s", $email);
    $clear->execute();
    $clear->close();

    // --- IDAGDAG ITO: Regenerate session ID to prevent hijacking/collision ---
    session_regenerate_id(true); 

    $_SESSION['user_id']     = (int)$user['id'];
    $_SESSION['dept_id']     = (int)$user['dept_id'];
    $_SESSION['role']        = strtolower($user['role'] ?? 'employee'); 
    // ... rest of your code
    $_SESSION['email']       = $user['email'];
    $_SESSION['mfa_enabled'] = (int)($user['mfa_enabled'] ?? 0);
    $_SESSION['mfa_passed']  = $_SESSION['mfa_enabled'] ? 0 : 1;

    if (function_exists('logActivity')) {
        logActivity($conn, $user['id'], 'Login', $email, 'Session');
    }

    echo json_encode([
        'status'      => 'success',
        'msg'         => 'Welcome back!',
        'role'        => $_SESSION['role'],
        'mfa_required'=> (bool)$_SESSION['mfa_enabled'],
    ]);

    $conn->close();
    ?>