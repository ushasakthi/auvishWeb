<?php

function customer_is_logged_in(): bool
{
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);
}

function wishlist_login_url(string $redirect): string
{
    return '../auth/login.php?redirect=' . rawurlencode($redirect);
}

function fetch_customer_wishlist_ids(mysqli $conn, int $customerId): array
{
    $wishlistIds = array();

    if ($customerId <= 0) {
        return $wishlistIds;
    }

    $stmt = $conn->prepare('SELECT product_id FROM wishlist WHERE customer_id = ?');
    if (!$stmt) {
        return $wishlistIds;
    }

    $stmt->bind_param('i', $customerId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $wishlistIds[(int) $row['product_id']] = true;
        }
    }

    $stmt->close();

    return $wishlistIds;
}

function set_wishlist_flash(string $message, string $class = 'wishlist-success'): void
{
    $_SESSION['wishlist_flash_message'] = $message;
    $_SESSION['wishlist_flash_class'] = $class;
}

function consume_wishlist_flash(): array
{
    $message = (string) ($_SESSION['wishlist_flash_message'] ?? '');
    $class = (string) ($_SESSION['wishlist_flash_class'] ?? '');

    unset($_SESSION['wishlist_flash_message'], $_SESSION['wishlist_flash_class']);

    return array(
        'message' => $message,
        'class' => $class,
    );
}
