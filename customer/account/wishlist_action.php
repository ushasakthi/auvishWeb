<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/wishlist_helpers.php';

$redirect = trim((string) ($_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? '../home-page/Home.php'));
if ($redirect === '') {
    $redirect = '../home-page/Home.php';
}

if (!customer_is_logged_in()) {
    header('Location: ' . wishlist_login_url($redirect));
    exit();
}

$customerId = (int) ($_SESSION['customer_id'] ?? 0);
$productId = (int) ($_POST['product_id'] ?? 0);
$action = trim((string) ($_POST['wishlist_action'] ?? ''));

if ($customerId <= 0 || $productId <= 0 || ($action !== 'add' && $action !== 'remove')) {
    set_wishlist_flash('Unable to update wishlist right now.', 'wishlist-error');
    header('Location: ' . $redirect);
    exit();
}

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    set_wishlist_flash('Wishlist service is unavailable right now.', 'wishlist-error');
    header('Location: ' . $redirect);
    exit();
}

if ($action === 'add') {
    $stmt = $conn->prepare('INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (?, ?)');
    if ($stmt) {
        $stmt->bind_param('ii', $customerId, $productId);
        $stmt->execute();
        $stmt->close();
        set_wishlist_flash('Item saved to your wishlist.');
    } else {
        set_wishlist_flash('Unable to add this item to wishlist.', 'wishlist-error');
    }
} else {
    $stmt = $conn->prepare('DELETE FROM wishlist WHERE customer_id = ? AND product_id = ?');
    if ($stmt) {
        $stmt->bind_param('ii', $customerId, $productId);
        $stmt->execute();
        $stmt->close();
        set_wishlist_flash('Item removed from your wishlist.');
    } else {
        set_wishlist_flash('Unable to remove this item right now.', 'wishlist-error');
    }
}

$conn->close();

header('Location: ' . $redirect);
exit();
