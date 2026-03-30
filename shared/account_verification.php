<?php

function build_email_verification_payload(): array
{
    $plainToken = bin2hex(random_bytes(32));

    return array(
        'plain_token' => $plainToken,
        'token_hash' => hash('sha256', $plainToken),
        'expires_at' => date('Y-m-d H:i:s', time() + 86400),
    );
}

function refresh_email_verification_token(mysqli $conn, string $table, int $accountId): ?array
{
    $allowedTables = array('customer', 'system_users');
    if (!in_array($table, $allowedTables, true) || $accountId <= 0) {
        return null;
    }

    $payload = build_email_verification_payload();
    $stmt = $conn->prepare(
        "UPDATE {$table}
         SET email_verification_token_hash = ?, email_verification_expires_at = ?
         WHERE id = ?"
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('ssi', $payload['token_hash'], $payload['expires_at'], $accountId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok ? $payload : null;
}

function build_auth_absolute_url(string $relativePath): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    if ($relativePath === '' || $relativePath[0] !== '/') {
        $relativePath = '/' . ltrim($relativePath, '/');
    }

    return $scheme . '://' . $host . $relativePath;
}
