<?php
session_start();
require_once __DIR__ . '/../auth/mailhog_mailer.php';
require_once __DIR__ . '/order_notifications.php';
require_once __DIR__ . '/../products/promotion_pricing.php';

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$payhereConfig = require __DIR__ . '/payhere_sandbox_config.php';

define('PAYHERE_ENVIRONMENT', strtoupper((string) ($payhereConfig['environment'] ?? 'SANDBOX')));
define('PAYHERE_SANDBOX_URL', (string) ($payhereConfig['payment_url'] ?? 'https://sandbox.payhere.lk/pay/checkout'));
define('PAYHERE_MERCHANT_ID', (string) ($payhereConfig['merchant_id'] ?? ''));
define('PAYHERE_MERCHANT_SECRET', (string) ($payhereConfig['secret_key'] ?? ''));
define('PAYHERE_CALLBACK_URL', (string) ($payhereConfig['callback_url'] ?? ''));

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatAmount(float $amount): string
{
    return number_format($amount, 2, '.', '');
}

function isValidPhone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone);
    $length = strlen($digits);

    return $length >= 9 && $length <= 15;
}

function generateTemporaryOrderCode(): string
{
    return 'TMP-' . str_replace('.', '', uniqid('', true));
}

function buildOrderCode(int $orderId): string
{
    return 'ORD-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
}

function buildTxnCode(int $paymentId): string
{
    return 'TXN-' . str_pad((string) $paymentId, 4, '0', STR_PAD_LEFT);
}

function calculateCartTotals(array $cart): array
{
    $subtotal = 0.0;
    $discountAmount = 0.0;

    foreach ($cart as $item) {
        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $basePrice = isset($item['base_price']) ? (float) $item['base_price'] : (float) ($item['price'] ?? 0);
        $unitDiscount = (float) ($item['discount'] ?? 0);

        $subtotal += $basePrice * $quantity;
        $discountAmount += $unitDiscount * $quantity;
    }

    $total = max(0, $subtotal - $discountAmount);

    return [
        'subtotal' => $subtotal,
        'discount_amount' => $discountAmount,
        'total' => $total,
    ];
}

function payhereHash(string $merchantId, string $orderCode, string $amount, string $currency, string $merchantSecret): string
{
    $secretMd5 = strtoupper(md5($merchantSecret));
    return strtoupper(md5($merchantId . $orderCode . $amount . $currency . $secretMd5));
}

function payhereNotifySignature(
    string $merchantId,
    string $orderCode,
    string $amount,
    string $currency,
    string $statusCode,
    string $merchantSecret
): string {
    $secretMd5 = strtoupper(md5($merchantSecret));
    return strtoupper(md5($merchantId . $orderCode . $amount . $currency . $statusCode . $secretMd5));
}

function payhereStatusToPaymentState(string $statusCode): ?array
{
    if ($statusCode === '2') {
        return [
            'payment_status' => 'SUCCESS',
            'order_status' => 'PROCESSING',
        ];
    }

    if ($statusCode === '-2') {
        return [
            'payment_status' => 'FAILED',
            'order_status' => 'CANCELLED',
        ];
    }

    return null;
}

function resolveProductId(mysqli $conn, array $item): int
{
    $candidates = [];

    if (isset($item['product_id']) && ctype_digit((string) $item['product_id'])) {
        $candidates[] = (int) $item['product_id'];
    }

    if (isset($item['id']) && ctype_digit((string) $item['id'])) {
        $candidates[] = (int) $item['id'];
    }

    foreach ($candidates as $productId) {
        $stmt = $conn->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($row) {
            return (int) $row['id'];
        }
    }

    $productName = trim((string) ($item['name'] ?? $item['product_name'] ?? ''));
    if ($productName === '') {
        return 0;
    }

    $stmt = $conn->prepare('SELECT id FROM products WHERE product_name = ? LIMIT 1');
    $stmt->bind_param('s', $productName);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ? (int) $row['id'] : 0;
}

function reserveVariantStock(mysqli $conn, int $productId, string $size, string $color, int $requestedQuantity): void
{
    if ($productId <= 0 || $requestedQuantity <= 0) {
        throw new RuntimeException('Invalid variant reservation request.');
    }

    $size = trim($size);
    $color = trim($color);

    $sql = 'SELECT id, quantity, availability
            FROM product_variant
            WHERE product_id = ?';
    $types = 'i';
    $params = [$productId];

    if ($size !== '') {
        $sql .= ' AND size = ?';
        $types .= 's';
        $params[] = $size;
    }

    if ($color !== '') {
        $sql .= ' AND color = ?';
        $types .= 's';
        $params[] = $color;
    }

    $sql .= ' ORDER BY id ASC LIMIT 1 FOR UPDATE';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare variant stock lookup.');
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $variant = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$variant) {
        throw new RuntimeException('Selected product variant was not found.');
    }

    $currentQuantity = (int) ($variant['quantity'] ?? 0);
    if ($currentQuantity < $requestedQuantity) {
        throw new RuntimeException('Selected variant does not have enough stock.');
    }

    $remainingQuantity = $currentQuantity - $requestedQuantity;

    $stmt = $conn->prepare(
        'UPDATE product_variant
         SET quantity = ?,
             availability = CASE
                 WHEN ? = 0 THEN \'OUT_OF_STOCK\'
                 ELSE availability
             END
         WHERE id = ?'
    );
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare variant stock update.');
    }

    $variantId = (int) $variant['id'];
    $stmt->bind_param('iii', $remainingQuantity, $remainingQuantity, $variantId);
    $stmt->execute();
    $stmt->close();
}

function fetchCustomer(mysqli $conn, int $customerId): array
{
    $stmt = $conn->prepare('SELECT first_name, last_name, email, phone, address_line1, address_line2, city, postal_code, country FROM customer WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result ? ($result->fetch_assoc() ?: []) : [];
    $stmt->close();

    return $customer;
}

function fetchOrderByCode(mysqli $conn, string $orderCode): ?array
{
    $stmt = $conn->prepare(
        'SELECT o.order_id, o.order_code, o.order_status, o.total_amount, p.payment_status, p.gateway_ref, p.paid_at
         FROM orders o
         LEFT JOIN payment p ON p.order_id = o.order_id
            AND p.return_request_id IS NULL
         WHERE o.order_code = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $orderCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function fetchOrderNotificationData(mysqli $conn, string $orderCode): ?array
{
    $stmt = $conn->prepare(
        'SELECT
            o.order_id,
            o.order_code,
            o.total_amount,
            o.created_at,
            o.shipping_address_line1,
            o.shipping_address_line2,
            o.shipping_city,
            o.shipping_postal_code,
            o.shipping_country,
            p.txn_code,
            p.paid_at,
            c.first_name,
            c.last_name,
            c.email
         FROM orders o
         INNER JOIN customer c ON c.id = o.customer_id
         LEFT JOIN payment p ON p.order_id = o.order_id
            AND p.return_request_id IS NULL
         WHERE o.order_code = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $orderCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$order) {
        return null;
    }

    $stmt = $conn->prepare(
        'SELECT
            oi.quantity,
            oi.line_total,
            oi.size,
            oi.color,
            pr.product_name
         FROM order_item oi
         INNER JOIN products pr ON pr.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC'
    );
    $stmt->bind_param('i', $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $order['items'] = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $order;
}

function buildShippingAddress(array $order): string
{
    $parts = [
        trim((string) ($order['shipping_address_line1'] ?? '')),
        trim((string) ($order['shipping_address_line2'] ?? '')),
        trim((string) ($order['shipping_city'] ?? '')),
        trim((string) ($order['shipping_postal_code'] ?? '')),
        trim((string) ($order['shipping_country'] ?? '')),
    ];

    $parts = array_values(array_filter($parts, static fn ($part) => $part !== ''));
    return implode(', ', $parts);
}

function sendOrderPaymentNotification(mysqli $conn, string $orderCode): bool
{
    $order = fetchOrderNotificationData($conn, $orderCode);
    if (!$order) {
        return false;
    }

    $email = trim((string) ($order['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $fullName = trim((string) ($order['first_name'] ?? '') . ' ' . (string) ($order['last_name'] ?? ''));
    if ($fullName === '') {
        $fullName = 'Customer';
    }

    $lines = [
        'Hello ' . $fullName . ',',
        '',
        'Your payment has been received successfully.',
        'Order Code: ' . (string) $order['order_code'],
        'Transaction Code: ' . ((string) ($order['txn_code'] ?? '') !== '' ? (string) $order['txn_code'] : 'Pending'),
        'Paid Amount: LKR ' . number_format((float) ($order['total_amount'] ?? 0), 2),
        'Paid At: ' . ((string) ($order['paid_at'] ?? '') !== '' ? (string) $order['paid_at'] : date('Y-m-d H:i:s')),
        'Shipping Address: ' . buildShippingAddress($order),
        '',
        'Items:',
    ];

    foreach (($order['items'] ?? []) as $item) {
        $itemLine = '- ' . (string) ($item['product_name'] ?? 'Item') . ' x ' . (int) ($item['quantity'] ?? 1);

        $attributes = [];
        if (!empty($item['size'])) {
            $attributes[] = 'Size: ' . $item['size'];
        }
        if (!empty($item['color'])) {
            $attributes[] = 'Color: ' . $item['color'];
        }
        if ($attributes) {
            $itemLine .= ' (' . implode(', ', $attributes) . ')';
        }

        $itemLine .= ' - LKR ' . number_format((float) ($item['line_total'] ?? 0), 2);
        $lines[] = $itemLine;
    }

    $lines[] = '';
    $lines[] = 'Thank you for shopping with Auvish Closet.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Payment Confirmation - ' . (string) $order['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function updateOrderPaymentStatus(
    mysqli $conn,
    string $orderCode,
    string $paymentStatus,
    string $orderStatus,
    string $method,
    ?string $gatewayRef,
    float $paidAmount,
    ?string $paidAt
): void {
    $stmt = $conn->prepare(
        'UPDATE payment p
         INNER JOIN orders o ON o.order_id = p.order_id
         SET p.gateway_ref = ?, p.method = ?, p.payment_status = ?, p.paid_amount = ?, p.paid_at = ?, o.order_status = ?
         WHERE o.order_code = ? AND p.return_request_id IS NULL'
    );
    $stmt->bind_param('sssdsss', $gatewayRef, $method, $paymentStatus, $paidAmount, $paidAt, $orderStatus, $orderCode);
    $stmt->execute();
    $stmt->close();
}

function handlePayHereNotify(mysqli $conn): void
{
    $merchantId = trim((string) ($_POST['merchant_id'] ?? ''));
    $orderCode = trim((string) ($_POST['order_id'] ?? ''));
    $amount = trim((string) ($_POST['payhere_amount'] ?? ''));
    $currency = trim((string) ($_POST['payhere_currency'] ?? ''));
    $statusCode = trim((string) ($_POST['status_code'] ?? ''));
    $signature = strtoupper(trim((string) ($_POST['md5sig'] ?? '')));
    $gatewayRef = trim((string) ($_POST['payment_id'] ?? ''));

    if (
        $merchantId === ''
        || $orderCode === ''
        || $amount === ''
        || $currency === ''
        || $statusCode === ''
        || $signature === ''
        || PAYHERE_MERCHANT_ID === ''
        || PAYHERE_MERCHANT_SECRET === ''
    ) {
        http_response_code(400);
        echo 'Invalid notify payload';
        exit();
    }

    if (!hash_equals(PAYHERE_MERCHANT_ID, $merchantId)) {
        http_response_code(403);
        echo 'Merchant mismatch';
        exit();
    }

    $expectedSignature = payhereNotifySignature(
        $merchantId,
        $orderCode,
        $amount,
        $currency,
        $statusCode,
        PAYHERE_MERCHANT_SECRET
    );

    if (!hash_equals($expectedSignature, $signature)) {
        http_response_code(403);
        echo 'Signature mismatch';
        exit();
    }

    $state = payhereStatusToPaymentState($statusCode);
    if ($state === null) {
        echo 'OK';
        exit();
    }

    $existingOrder = fetchOrderByCode($conn, $orderCode);
    if (!$existingOrder) {
        http_response_code(404);
        echo 'Order not found';
        exit();
    }

    $currentPaymentStatus = strtoupper((string) ($existingOrder['payment_status'] ?? 'PENDING'));
    if ($currentPaymentStatus === 'SUCCESS' && $state['payment_status'] === 'SUCCESS') {
        echo 'OK';
        exit();
    }

    $paidAmount = (float) ($existingOrder['total_amount'] ?? 0);
    if (is_numeric($amount)) {
        $paidAmount = (float) $amount;
    }

    $paidAt = $state['payment_status'] === 'SUCCESS' ? date('Y-m-d H:i:s') : null;

    updateOrderPaymentStatus(
        $conn,
        $orderCode,
        $state['payment_status'],
        $state['order_status'],
        'CARD',
        $gatewayRef !== '' ? $gatewayRef : null,
        $paidAmount,
        $paidAt
    );

    if ($state['payment_status'] === 'SUCCESS' && $currentPaymentStatus !== 'SUCCESS') {
        if (!send_order_payment_notification($conn, $orderCode)) {
            error_log('Payment notification email failed for order ' . $orderCode);
        }
    }

    echo 'OK';
    exit();
}

function clearCheckoutSession(): void
{
    unset($_SESSION['cart'], $_SESSION['checkout_subtotal'], $_SESSION['checkout_discount_amount'], $_SESSION['checkout_total'], $_SESSION['pending_order_code']);
}

function redirectToOrderDetails(string $orderCode, string $paymentFlow = ''): void
{
    $location = 'order_details.php?order_code=' . rawurlencode($orderCode);
    if ($paymentFlow !== '') {
        $location .= '&payment_flow=' . rawurlencode($paymentFlow);
    }

    header('Location: ' . $location);
    exit();
}

if (($_GET['payhere'] ?? '') === 'notify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    handlePayHereNotify($conn);
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/customer/checkout/payment.php'));
    exit();
}

$flow = $_GET['payhere'] ?? '';

$customerId = (int) $_SESSION['customer_id'];
$customer = fetchCustomer($conn, $customerId);
$cart = $_SESSION['cart'] ?? [];
$cart = customer_refresh_cart_pricing($conn, is_array($cart) ? $cart : []);
$_SESSION['cart'] = $cart;
$totals = calculateCartTotals($cart);
$message = '';
$messageClass = '';
$autoSubmitPayHere = false;
$payhereFields = [];
$statusBanner = null;
$prefill = [
    'address' => trim((string) ($customer['address_line1'] ?? '')),
    'address_line2' => trim((string) ($customer['address_line2'] ?? '')),
    'city' => trim((string) ($customer['city'] ?? '')),
    'postal_code' => trim((string) ($customer['postal_code'] ?? '')),
    'country' => trim((string) ($customer['country'] ?? 'Sri Lanka')),
];

if ($flow === 'return') {
    $orderCode = trim((string) ($_GET['order_code'] ?? $_SESSION['pending_order_code'] ?? ''));
    $returnedOrder = $orderCode !== '' ? fetchOrderByCode($conn, $orderCode) : null;

    if ($returnedOrder) {
        $status = strtoupper((string) ($returnedOrder['payment_status'] ?? 'PENDING'));
        $pendingOrderCode = trim((string) ($_SESSION['pending_order_code'] ?? ''));

        // Local sandbox fallback: localhost cannot receive PayHere server callbacks,
        // so treat the successful browser return as paid for the same in-session order.
        if (
            PAYHERE_ENVIRONMENT === 'SANDBOX'
            && $status === 'PENDING'
            && $pendingOrderCode !== ''
            && hash_equals($pendingOrderCode, $orderCode)
        ) {
            $paidAt = date('Y-m-d H:i:s');
            $gatewayRef = trim((string) ($returnedOrder['gateway_ref'] ?? ''));
            updateOrderPaymentStatus(
                $conn,
                $orderCode,
                'SUCCESS',
                'PROCESSING',
                'CARD',
                $gatewayRef !== '' ? $gatewayRef : 'SANDBOX-RETURN',
                (float) ($returnedOrder['total_amount'] ?? 0),
                $paidAt
            );

            if (!send_order_payment_notification($conn, $orderCode)) {
                error_log('Payment notification email failed for order ' . $orderCode);
            }

            clearCheckoutSession();
            redirectToOrderDetails($orderCode, 'return');
        }

        if ($status === 'SUCCESS') {
            clearCheckoutSession();
            redirectToOrderDetails($orderCode, 'return');
        }

        redirectToOrderDetails($orderCode, 'return');
    }
}

if ($flow === 'cancel') {
    $orderCode = trim((string) ($_GET['order_code'] ?? $_SESSION['pending_order_code'] ?? ''));
    if ($orderCode !== '') {
        $stmt = $conn->prepare(
            'UPDATE payment p
             INNER JOIN orders o ON o.order_id = p.order_id
             SET p.payment_status = ?, o.order_status = ?
             WHERE o.order_code = ? AND p.payment_status = ? AND p.return_request_id IS NULL'
        );
        $failed = 'FAILED';
        $cancelled = 'CANCELLED';
        $pending = 'PENDING';
        $stmt->bind_param('ssss', $failed, $cancelled, $orderCode, $pending);
        $stmt->execute();
        $stmt->close();
    }

    $statusBanner = [
        'class' => 'message-error',
        'text' => 'Payment was cancelled before completion.',
    ];

    if ($orderCode !== '') {
        redirectToOrderDetails($orderCode, 'cancel');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_address'])) {
    $prefill['address'] = trim((string) ($_POST['address'] ?? ''));
    $prefill['address_line2'] = trim((string) ($_POST['address_line2'] ?? ''));
    $prefill['city'] = trim((string) ($_POST['city'] ?? ''));
    $prefill['postal_code'] = trim((string) ($_POST['postal_code'] ?? ''));
    $prefill['country'] = trim((string) ($_POST['country'] ?? ''));

    if (empty($cart)) {
        $message = 'Your cart is empty.';
        $messageClass = 'message-error';
    } elseif (
        $prefill['address'] === '' ||
        $prefill['city'] === '' ||
        $prefill['postal_code'] === '' ||
        $prefill['country'] === ''
    ) {
        $message = 'All shipping fields are required.';
        $messageClass = 'message-error';
    } elseif (PAYHERE_MERCHANT_ID === '' || PAYHERE_MERCHANT_SECRET === '') {
        $message = 'Update payhere_sandbox_config.php with your sandbox merchant and secret keys before starting checkout.';
        $messageClass = 'message-error';
    } elseif (!filter_var((string) ($customer['email'] ?? $_SESSION['customer_email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
        $message = 'Your customer email is missing or invalid. Update your account profile before using PayHere checkout.';
        $messageClass = 'message-error';
    } elseif (!isValidPhone((string) ($customer['phone'] ?? ''))) {
        $message = 'Your phone number is missing or invalid. Update your account profile before using PayHere checkout.';
        $messageClass = 'message-error';
    } else {
        $resolvedItems = [];

        foreach ($cart as $index => $item) {
            $productId = resolveProductId($conn, $item);
            if ($productId <= 0) {
                $itemName = trim((string) ($item['name'] ?? $item['product_name'] ?? 'Item ' . ($index + 1)));
                $message = 'Unable to create the order because "' . $itemName . '" is not linked to a product record.';
                $messageClass = 'message-error';
                break;
            }

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $unitPrice = isset($item['base_price']) ? (float) $item['base_price'] : (float) ($item['price'] ?? 0);
            $unitDiscount = (float) ($item['discount'] ?? 0);
            $lineDiscount = $unitDiscount * $quantity;
            $lineTotal = max(0, ($unitPrice - $unitDiscount) * $quantity);

            $resolvedItems[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount' => $lineDiscount,
                'line_total' => $lineTotal,
                'size' => trim((string) ($item['size'] ?? '')),
                'color' => trim((string) ($item['color'] ?? '')),
                'promotion_id' => isset($item['promotion_id']) && (int) $item['promotion_id'] > 0 ? (int) $item['promotion_id'] : null,
                'promotion_title' => trim((string) ($item['promotion_title'] ?? '')),
                'promotion_code' => trim((string) ($item['promotion_code'] ?? '')),
            ];
        }

        if ($message === '') {
            $temporaryOrderCode = generateTemporaryOrderCode();
            $callbackUrl = PAYHERE_CALLBACK_URL !== '' ? PAYHERE_CALLBACK_URL : 'http://localhost/auvishWeb/customer/checkout/payment.php';
            $amount = formatAmount((float) $totals['total']);

            $conn->begin_transaction();

            try {
                $orderStatus = 'PROCESSING';
                $stmt = $conn->prepare(
                    'INSERT INTO orders (
                        order_code,
                        customer_id,
                        order_status,
                        subtotal,
                        discount_amount,
                        total_amount,
                        shipping_address_line1,
                        shipping_address_line2,
                        shipping_city,
                        shipping_postal_code,
                        shipping_country
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $subtotal = (float) $totals['subtotal'];
                $discountAmount = (float) $totals['discount_amount'];
                $totalAmount = (float) $totals['total'];
                $stmt->bind_param(
                    'sisdddsssss',
                    $temporaryOrderCode,
                    $customerId,
                    $orderStatus,
                    $subtotal,
                    $discountAmount,
                    $totalAmount,
                    $prefill['address'],
                    $prefill['address_line2'],
                    $prefill['city'],
                    $prefill['postal_code'],
                    $prefill['country']
                );
                $stmt->execute();
                $orderId = (int) $conn->insert_id;
                $stmt->close();

                $orderCode = buildOrderCode($orderId);
                $stmt = $conn->prepare('UPDATE orders SET order_code = ? WHERE order_id = ?');
                $stmt->bind_param('si', $orderCode, $orderId);
                $stmt->execute();
                $stmt->close();

                $returnUrl = $callbackUrl . '?payhere=return&order_code=' . rawurlencode($orderCode);
                $cancelUrl = $callbackUrl . '?payhere=cancel&order_code=' . rawurlencode($orderCode);
                $notifyUrl = $callbackUrl . '?payhere=notify';

                $itemStmt = $conn->prepare(
                    'INSERT INTO order_item (
                        order_id,
                        product_id,
                        quantity,
                        unit_price,
                        discount,
                        line_total,
                        size,
                        color,
                        promotion_id,
                        promotion_title,
                        promotion_code
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                foreach ($resolvedItems as $resolvedItem) {
                    $quantity = (int) $resolvedItem['quantity'];
                    $unitPrice = (float) $resolvedItem['unit_price'];
                    $discount = (float) $resolvedItem['discount'];
                    $lineTotal = (float) $resolvedItem['line_total'];
                    $promotionId = isset($resolvedItem['promotion_id']) ? (int) $resolvedItem['promotion_id'] : null;
                    $promotionTitle = $resolvedItem['promotion_title'] !== '' ? (string) $resolvedItem['promotion_title'] : null;
                    $promotionCode = $resolvedItem['promotion_code'] !== '' ? (string) $resolvedItem['promotion_code'] : null;

                    reserveVariantStock(
                        $conn,
                        (int) $resolvedItem['product_id'],
                        (string) $resolvedItem['size'],
                        (string) $resolvedItem['color'],
                        $quantity
                    );

                    $itemStmt->bind_param(
                        'iiidddssiss',
                        $orderId,
                        $resolvedItem['product_id'],
                        $quantity,
                        $unitPrice,
                        $discount,
                        $lineTotal,
                        $resolvedItem['size'],
                        $resolvedItem['color'],
                        $promotionId,
                        $promotionTitle,
                        $promotionCode
                    );
                    $itemStmt->execute();
                }
                $itemStmt->close();

                $txnCode = null;
                $method = 'CARD';
                $paymentStatus = 'PENDING';
                $gatewayRef = null;
                $paidAt = null;
                $stmt = $conn->prepare(
                    'INSERT INTO payment (order_id, return_request_id, txn_code, method, gateway_ref, payment_status, paid_amount, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $returnRequestId = null;
                $paidAmount = (float) $totals['total'];
                $stmt->bind_param('iissssds', $orderId, $returnRequestId, $txnCode, $method, $gatewayRef, $paymentStatus, $paidAmount, $paidAt);
                $stmt->execute();
                $paymentId = (int) $conn->insert_id;
                $stmt->close();

                $txnCode = buildTxnCode($paymentId);
                $stmt = $conn->prepare('UPDATE payment SET txn_code = ? WHERE payment_id = ?');
                $stmt->bind_param('si', $txnCode, $paymentId);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                $_SESSION['pending_order_code'] = $orderCode;
                if (!send_order_placed_notification($conn, $orderCode)) {
                    error_log('Order placed notification email failed for order ' . $orderCode);
                }

                $fullName = trim((string) ($_SESSION['customer_first_name'] ?? '') . ' ' . (string) ($_SESSION['customer_last_name'] ?? ''));
                $itemsLabel = 'Auvish Closet order';
                if (count($cart) === 1) {
                    $itemsLabel = trim((string) ($cart[0]['name'] ?? $cart[0]['product_name'] ?? 'Auvish Closet order'));
                }

                $payhereFields = [
                    'sandbox' => 'true',
                    'merchant_id' => PAYHERE_MERCHANT_ID,
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                    'notify_url' => $notifyUrl,
                    'order_id' => $orderCode,
                    'items' => $itemsLabel,
                    'currency' => 'LKR',
                    'amount' => $amount,
                    'first_name' => trim((string) ($_SESSION['customer_first_name'] ?? 'Customer')) ?: 'Customer',
                    'last_name' => trim((string) ($_SESSION['customer_last_name'] ?? '')),
                    'email' => trim((string) ($customer['email'] ?? $_SESSION['customer_email'] ?? '')),
                    'phone' => trim((string) ($customer['phone'] ?? '')),
                    'address' => trim($prefill['address'] . ' ' . $prefill['address_line2']),
                    'city' => $prefill['city'],
                    'country' => $prefill['country'],
                    'delivery_address' => trim($prefill['address'] . ' ' . $prefill['address_line2']),
                    'delivery_city' => $prefill['city'],
                    'delivery_country' => $prefill['country'],
                    'custom_1' => (string) $customerId,
                    'custom_2' => $fullName,
                    'hash' => payhereHash(PAYHERE_MERCHANT_ID, $orderCode, $amount, 'LKR', PAYHERE_MERCHANT_SECRET),
                ];
                $autoSubmitPayHere = true;
            } catch (Throwable $e) {
                $conn->rollback();
                $message = 'Failed to start the PayHere checkout. ' . $e->getMessage();
                $messageClass = 'message-error';
            }
        }
    }
}

$customer_active_page = '';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout Payment | Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    :root {
      --bg: #f8f4ef;
      --ink: #1e1a17;
      --brand: #9f3d2a;
      --brand-soft: #f3ddd4;
      --card: #ffffff;
      --muted: #6b625b;
      --line: #e8ddd4;
      --shadow: 0 18px 40px rgba(30, 26, 23, 0.08);
      --info: #255aa8;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Manrope", sans-serif;
      background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%);
      color: var(--ink);
      line-height: 1.5;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    main {
      padding: 1.6rem 5vw 2rem;
      display: flex;
      justify-content: center;
    }

    .payment-card {
      width: 100%;
      max-width: 820px;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.2rem;
    }

    .payment-card h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.35rem, 2.5vw, 2rem);
      margin-bottom: 0.8rem;
    }

    .amount-line,
    .payment-card p {
      margin-bottom: 0.7rem;
    }

    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 0.75rem;
      margin: 1rem 0 1.1rem;
    }

    .summary-box {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.85rem;
      background: #fffaf7;
    }

    .summary-box span {
      display: block;
      font-size: 0.82rem;
      color: var(--muted);
      margin-bottom: 0.2rem;
    }

    form {
      margin-top: 0.6rem;
      display: grid;
      gap: 0.65rem;
    }

    .grid-two {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.65rem;
    }

    label {
      font-weight: 700;
      color: #3f342d;
      margin-bottom: 0.2rem;
      display: block;
    }

    input,
    textarea {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
    }

    textarea {
      min-height: 110px;
      resize: vertical;
    }

    button {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.62rem 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.18s, opacity 0.18s;
      width: fit-content;
    }

    button:hover {
      transform: translateY(-1px);
      opacity: 0.92;
    }

    .message-success,
    .message-error,
    .message-info {
      border-radius: 12px;
      padding: 0.7rem 0.8rem;
      margin: 0.7rem 0;
      font-weight: 700;
      border: 1px solid var(--line);
      background: #fff;
    }

    .message-success {
      color: #1f7a46;
    }

    .message-error {
      color: #a63232;
    }

    .message-info {
      color: var(--info);
    }

    .cart-list {
      margin: 0.85rem 0 1rem;
      border: 1px solid var(--line);
      border-radius: 12px;
      overflow: hidden;
    }

    .cart-row {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 0.75rem;
      padding: 0.85rem 0.9rem;
      border-bottom: 1px solid var(--line);
    }

    .cart-row:last-child {
      border-bottom: 0;
    }

    .cart-meta {
      color: var(--muted);
      font-size: 0.88rem;
    }

    .back-link {
      display: inline-block;
      margin-top: 0.8rem;
      color: var(--brand);
      font-weight: 700;
    }

    .autopost-note {
      color: var(--muted);
      font-size: 0.92rem;
    }

    @media (max-width: 720px) {
      .grid-two {
        grid-template-columns: 1fr;
      }

      .cart-row {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <div class="payment-card">
      <h1>Checkout Payment</h1>

      <?php if ($statusBanner): ?>
        <p class="<?php echo h($statusBanner['class']); ?>"><?php echo h($statusBanner['text']); ?></p>
      <?php endif; ?>

      <?php if ($message !== ''): ?>
        <p class="<?php echo h($messageClass); ?>"><?php echo h($message); ?></p>
      <?php endif; ?>

      <?php if ($autoSubmitPayHere): ?>
        <p class="message-info">Redirecting to PayHere sandbox...</p>
        <p class="autopost-note">If the redirect does not start automatically, use the button below.</p>
        <form id="payhere-checkout-form" action="<?php echo h(PAYHERE_SANDBOX_URL); ?>" method="post">
          <?php foreach ($payhereFields as $field => $value): ?>
            <input type="hidden" name="<?php echo h($field); ?>" value="<?php echo h($value); ?>">
          <?php endforeach; ?>
          <button type="submit">Continue to PayHere Sandbox</button>
        </form>
        <script>
          window.addEventListener('load', function () {
            document.getElementById('payhere-checkout-form').submit();
          });
        </script>
      <?php elseif (empty($cart) && !$statusBanner): ?>
        <p>Your cart is empty.</p>
      <?php else: ?>
        <p class="amount-line">Review your order and continue to the PayHere sandbox to complete payment.</p>

        <div class="summary-grid">
          <div class="summary-box">
            <span>Subtotal</span>
            LKR <?php echo h(number_format((float) $totals['subtotal'], 2)); ?>
          </div>
          <div class="summary-box">
            <span>Discount</span>
            LKR <?php echo h(number_format((float) $totals['discount_amount'], 2)); ?>
          </div>
          <div class="summary-box">
            <span>Payable Total</span>
            LKR <?php echo h(number_format((float) $totals['total'], 2)); ?>
          </div>
        </div>

        <?php if (!empty($cart)): ?>
          <div class="cart-list">
            <?php foreach ($cart as $item): ?>
              <div class="cart-row">
                <div>
                  <strong><?php echo h($item['name'] ?? $item['product_name'] ?? 'Product'); ?></strong>
                  <div class="cart-meta">
                    Qty: <?php echo h((int) ($item['quantity'] ?? 1)); ?>
                    <?php if (!empty($item['size'])): ?> | Size: <?php echo h($item['size']); ?><?php endif; ?>
                    <?php if (!empty($item['color'])): ?> | Color: <?php echo h($item['color']); ?><?php endif; ?>
                  </div>
                </div>
                <div>LKR <?php echo h(number_format(((float) ($item['price'] ?? 0)) * max(1, (int) ($item['quantity'] ?? 1)), 2)); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form action="payment.php" method="post">
          <div>
            <label for="address">Address Line 1</label>
            <textarea name="address" id="address" rows="4" required><?php echo h($prefill['address']); ?></textarea>
          </div>

          <div>
            <label for="address_line2">Address Line 2</label>
            <input type="text" name="address_line2" id="address_line2" value="<?php echo h($prefill['address_line2']); ?>">
          </div>

          <div class="grid-two">
            <div>
              <label for="city">City</label>
              <input type="text" name="city" id="city" value="<?php echo h($prefill['city']); ?>" required>
            </div>
            <div>
              <label for="postal_code">Postal Code</label>
              <input type="text" name="postal_code" id="postal_code" value="<?php echo h($prefill['postal_code']); ?>" required>
            </div>
          </div>

          <div>
            <label for="country">Country</label>
            <input type="text" name="country" id="country" value="<?php echo h($prefill['country']); ?>" required>
          </div>

          <button type="submit" name="submit_address">Pay with PayHere Sandbox</button>
        </form>
      <?php endif; ?>

      <a href="cart.php" class="back-link">Back to Cart</a>
    </div>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
