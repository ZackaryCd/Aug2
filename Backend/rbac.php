<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('require_login')) {
    function require_login() {
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
            exit;
        }
        if (!empty($_SESSION['mfa_enabled']) && empty($_SESSION['mfa_passed'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'MFA verification required.']);
            exit;
        }
    }

    function require_role($allowed_roles) {
        require_login();
        
        $have = strtolower($_SESSION['role'] ?? '');

        // Super Admin Bypass: Laging pinapayagan ang super_admin kahit ano pang role ang i-require
        if ($have === 'super_admin') {
            return true;
        }
        
        if (!is_array($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }
        
        if (!in_array($have, array_map('strtolower', $allowed_roles))) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Insufficient permissions.']);
            exit;
        }
    }

    function current_user_id() {
        return (int)($_SESSION['user_id'] ?? 0);
    }
}