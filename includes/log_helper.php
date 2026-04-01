<?php
// File: includes/log_helper.php
function log_action($conn, $action, $description = '') {
    if (!isset($_SESSION)) session_start();

    $user_id = $_SESSION['user']['id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

    if ($user_id && $action) {
        $stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $action, $description, $ip);
        $stmt->execute();
    }
}
?>
