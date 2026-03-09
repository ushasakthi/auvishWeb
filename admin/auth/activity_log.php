<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function admin_log_activity($conn, $action, $description)
{
    if (!$conn || !($conn instanceof mysqli)) {
        return false;
    }

    $user_id = (int)($_SESSION["admin_user_id"] ?? 0);
    if ($user_id <= 0) {
        return false;
    }

    $normalized_action = strtoupper(trim((string)$action));
    if ($normalized_action === "") {
        $normalized_action = "UPDATE";
    }

    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, description) VALUES (?, ?, ?)");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("iss", $user_id, $normalized_action, $description);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

