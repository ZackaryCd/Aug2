<?php
// Centralized Logging Helper Function
if (!function_exists('logActivity')) {
    function logActivity($conn, $userId, $action, $description = '', $itemName = null, $itemType = null) {
        if (!$conn) return false;

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        
        // Kung walang ibinigay na description pero may itemName, i-construct ito automatically
        if (empty($description) && !empty($itemName)) {
            $description = trim("{$action} on {$itemType}: {$itemName}");
        }

        // Sinusubukang i-insert kasama ang ip_address at description
        $sql = "INSERT INTO audit_logs (user_id, action, description, item_name, item_type, ip_address) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("isssss", $userId, $action, $description, $itemName, $itemType, $ipAddress);
            $exec = $stmt->execute();
            $stmt->close();
            return $exec;
        }

        return false;
    }
}
?>