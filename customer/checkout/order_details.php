<?php
session_start();
require_once __DIR__ . '/order_notifications.php';

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/customer/checkout/order_details.php'));
    exit();
}

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function customerOrderStatusClass($status): string
{
    $status = strtoupper(trim((string) $status));
    $map = [
        'PROCESSING' => 'status-processing',
        'PACKED' => 'status-packed',
        'SHIPPED' => 'status-shipped',
        'DELIVERED' => 'status-delivered',
        'CANCELLED' => 'status-cancelled',
        'PENDING' => 'status-pending',
        'SUCCESS' => 'status-success',
        'FAILED' => 'status-failed',
        'REFUNDED' => 'status-refunded',
        'REQUESTED' => 'status-pending',
        'APPROVED' => 'status-packed',
        'REJECTED' => 'status-failed',
        'PICKED_UP' => 'status-shipped',
        'EXCHANGED' => 'status-success',
    ];

    return $map[$status] ?? 'status-processing';
}

$customerId = (int) $_SESSION['customer_id'];
$orderCode = trim((string) ($_GET['order_code'] ?? $_SESSION['pending_order_code'] ?? ''));
$paymentFlow = trim((string) ($_GET['payment_flow'] ?? ''));
$order = null;
$orderItems = [];
$returnRequestsByItem = [];
$relatedPayments = [];
$message = '';
$messageClass = 'message-info';

if ($orderCode !== '') {
    $stmt = $conn->prepare(
        'SELECT
            o.order_id,
            o.order_code,
            o.order_status,
            o.subtotal,
            o.discount_amount,
            o.total_amount,
            o.created_at,
            o.shipping_address_line1,
            o.shipping_address_line2,
            o.shipping_city,
            o.shipping_postal_code,
            o.shipping_country,
            p.txn_code,
            p.method,
            p.gateway_ref,
            p.payment_status,
            p.paid_amount,
            p.paid_at,
            c.first_name,
            c.last_name,
            c.email,
            c.phone
         FROM orders o
         INNER JOIN customer c ON c.id = o.customer_id
         LEFT JOIN payment p ON p.order_id = o.order_id
            AND p.return_request_id IS NULL
         WHERE o.order_code = ? AND o.customer_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('si', $orderCode, $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_return_request'])) {
    $orderItemId = (int) ($_POST['order_item_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    $isDamaged = (int) ($_POST['is_damaged'] ?? 0) === 1 ? 1 : 0;

    if (!$order) {
        $message = 'Order details could not be found.';
        $messageClass = 'message-error';
    } elseif (strtoupper((string) ($order['order_status'] ?? '')) !== 'DELIVERED') {
        $message = 'Return requests are available only for delivered orders.';
        $messageClass = 'message-error';
    } elseif ($orderItemId <= 0) {
        $message = 'Invalid order item selected for return request.';
        $messageClass = 'message-error';
    } else {
        $stmt = $conn->prepare(
            'SELECT oi.order_item_id
                    , oi.promotion_id
                    , oi.promotion_title
             FROM order_item oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             WHERE oi.order_item_id = ? AND o.order_id = ? AND o.customer_id = ?
             LIMIT 1'
        );
        $stmt->bind_param('iii', $orderItemId, $order['order_id'], $customerId);
        $stmt->execute();
        $result = $stmt->get_result();
        $validItem = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$validItem) {
            $message = 'Invalid order item selected for return request.';
            $messageClass = 'message-error';
        } elseif ((int) ($validItem['promotion_id'] ?? 0) > 0 || trim((string) ($validItem['promotion_title'] ?? '')) !== '') {
            $message = 'Items purchased under a promotion are not eligible for return.';
            $messageClass = 'message-error';
        } else {
            $stmt = $conn->prepare(
                'SELECT id
                 FROM return_request
                 WHERE order_item_id = ? AND customer_id = ?
                 LIMIT 1'
            );
            $stmt->bind_param('ii', $orderItemId, $customerId);
            $stmt->execute();
            $result = $stmt->get_result();
            $existingRequest = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($existingRequest) {
                $message = 'A return request already exists for this item.';
                $messageClass = 'message-error';
            } else {
                $type = 'RETURN';
                $status = 'REQUESTED';
                $stmt = $conn->prepare(
                    'INSERT INTO return_request (order_item_id, customer_id, type, is_damaged, reason, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('iisiss', $orderItemId, $customerId, $type, $isDamaged, $reason, $status);
                $ok = $stmt->execute();
                $returnRequestId = (int) $conn->insert_id;
                $stmt->close();

                if ($ok) {
                    if (!send_return_request_raised_notification($conn, $returnRequestId)) {
                        error_log('Return request raised notification email failed for request ' . $returnRequestId);
                    }
                    $message = 'Return request submitted successfully.';
                    $messageClass = 'message-success';
                } else {
                    $message = 'Failed to submit the return request.';
                    $messageClass = 'message-error';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $orderItemId = (int) ($_POST['order_item_id'] ?? 0);
    $productId = (int) ($_POST['product_id'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim((string) ($_POST['comment'] ?? ''));

    if (!$order) {
        $message = 'Order details could not be found.';
        $messageClass = 'message-error';
    } elseif (strtoupper((string) ($order['order_status'] ?? '')) !== 'DELIVERED') {
        $message = 'Reviews are available only for delivered orders.';
        $messageClass = 'message-error';
    } elseif ($orderItemId <= 0 || $productId <= 0) {
        $message = 'Invalid product selected for review.';
        $messageClass = 'message-error';
    } elseif ($rating < 1 || $rating > 5) {
        $message = 'Please select a rating between 1 and 5.';
        $messageClass = 'message-error';
    } else {
        $stmt = $conn->prepare(
            'SELECT oi.order_item_id, oi.product_id
             FROM order_item oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             WHERE oi.order_item_id = ? AND oi.product_id = ? AND o.order_id = ? AND o.customer_id = ?
             LIMIT 1'
        );
        $stmt->bind_param('iiii', $orderItemId, $productId, $order['order_id'], $customerId);
        $stmt->execute();
        $result = $stmt->get_result();
        $validReviewItem = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$validReviewItem) {
            $message = 'Invalid product selected for review.';
            $messageClass = 'message-error';
        } else {
            $stmt = $conn->prepare(
                'SELECT id
                 FROM review
                 WHERE customer_id = ? AND product_id = ?
                 LIMIT 1'
            );
            $stmt->bind_param('ii', $customerId, $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            $existingReview = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($existingReview) {
                $stmt = $conn->prepare(
                    'UPDATE review
                     SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP
                     WHERE id = ?'
                );
                $stmt->bind_param('isi', $rating, $comment, $existingReview['id']);
                $ok = $stmt->execute();
                $stmt->close();

                if ($ok) {
                    $message = 'Your review was updated successfully.';
                    $messageClass = 'message-success';
                } else {
                    $message = 'Failed to update your review.';
                    $messageClass = 'message-error';
                }
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO review (customer_id, product_id, rating, comment)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->bind_param('iiis', $customerId, $productId, $rating, $comment);
                $ok = $stmt->execute();
                $stmt->close();

                if ($ok) {
                    $message = 'Your review was submitted successfully.';
                    $messageClass = 'message-success';
                } else {
                    $message = 'Failed to submit your review.';
                    $messageClass = 'message-error';
                }
            }
        }
    }
}

if ($order) {
    $stmt = $conn->prepare(
        'SELECT
            oi.order_item_id,
            oi.product_id,
            oi.quantity,
            oi.unit_price,
            oi.discount,
            oi.line_total,
            oi.size,
            oi.color,
            oi.promotion_id,
            oi.promotion_title,
            oi.promotion_code,
            p.product_name,
            r.id AS review_id,
            r.rating AS review_rating,
            r.comment AS review_comment,
            r.created_at AS review_created_at
         FROM order_item oi
         INNER JOIN products p ON p.id = oi.product_id
         LEFT JOIN review r ON r.product_id = oi.product_id AND r.customer_id = ?
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC'
    );
    $stmt->bind_param('ii', $customerId, $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $orderItems = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $stmt = $conn->prepare(
        'SELECT rr.id, rr.order_item_id, rr.status, rr.is_damaged, rr.reason, rr.requested_at, rr.resolved_at
         FROM return_request rr
         INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
         WHERE rr.customer_id = ? AND oi.order_id = ?
         ORDER BY rr.id DESC'
    );
    $stmt->bind_param('ii', $customerId, $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $returnRequestsByItem[(int) $row['order_item_id']] = $row;
        }
    }
    $stmt->close();

    $stmt = $conn->prepare(
        'SELECT payment_id, return_request_id, txn_code, method, gateway_ref, payment_status, paid_amount, paid_at
         FROM payment
         WHERE order_id = ?
         ORDER BY payment_id ASC'
    );
    $stmt->bind_param('i', $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $relatedPayments = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $paymentStatus = strtoupper((string) ($order['payment_status'] ?? 'PENDING'));
    if ($message !== '') {
        // Keep action feedback such as review and return messages.
    } elseif ($paymentFlow === 'cancel') {
        $message = 'Payment was cancelled. The order record is shown below for reference.';
        $messageClass = 'message-error';
    } elseif ($paymentStatus === 'SUCCESS') {
        $message = 'Payment completed successfully. Your order and payment details are below.';
        $messageClass = 'message-success';
    } elseif ($paymentStatus === 'FAILED') {
        $message = 'Payment failed. Review the order and payment details below.';
        $messageClass = 'message-error';
    } else {
        $message = 'Payment is still pending. Refresh this page after PayHere finishes updating the order.';
        $messageClass = 'message-info';
    }
} else {
    $message = 'Order details could not be found.';
    $messageClass = 'message-error';
}

$customer_active_page = '';
$show_customer_auth_links = false;
$subtotal_amount = (float) ($order['subtotal'] ?? 0);
$discount_amount = (float) ($order['discount_amount'] ?? 0);
$grand_total_amount = (float) ($order['total_amount'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Details | Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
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

    main {
      padding: 1.6rem 5vw 2rem;
    }

    .page {
      max-width: 980px;
      margin: 0 auto;
      display: grid;
      gap: 1rem;
    }

    .hero,
    .panel {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.15rem;
    }

    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.68rem 1rem;
      border-radius: 999px;
      border: 1px solid var(--line);
      background: #fff;
      color: var(--ink);
      font-weight: 800;
      text-decoration: none;
      box-shadow: var(--shadow);
    }

    .back-link:hover {
      color: var(--brand);
      border-color: var(--brand);
    }

    h1,
    h2 {
      font-family: "Prata", serif;
      margin-bottom: 0.7rem;
    }

    .page-title {
      text-align: center;
      margin-bottom: 0.85rem;
    }

    .message-success,
    .message-error,
    .message-info {
      border-radius: 12px;
      padding: 0.75rem 0.85rem;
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

    .meta-grid,
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 0.75rem;
      margin-top: 0.85rem;
    }

    .meta-card,
    .summary-card {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.85rem;
      background: #fffaf7;
    }

    .info-split {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(320px, 420px);
      gap: 1.2rem;
      align-items: start;
    }

    .info-panel {
      border: 1px solid var(--line);
      border-radius: 16px;
      background: #fff;
      padding: 1rem 1.05rem;
      min-height: 100%;
    }

    .info-panel-subtitle {
      font-size: 0.76rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      margin-bottom: 0.45rem;
      font-weight: 800;
    }

    .customer-name {
      font-size: 1.35rem;
      font-weight: 800;
      color: #3f342d;
      margin-bottom: 0.35rem;
    }

    .customer-contact {
      color: var(--muted);
      margin-bottom: 0.85rem;
    }

    .address-block {
      margin-top: 1rem;
      padding-top: 0.9rem;
      border-top: 1px solid var(--line);
      color: #4c413b;
    }

    .address-block div + div {
      margin-top: 0.2rem;
    }

    .info-list {
      display: grid;
      gap: 0.7rem;
    }

    .info-row {
      display: grid;
      grid-template-columns: 155px minmax(0, 1fr);
      gap: 0.85rem;
      align-items: start;
      font-size: 0.95rem;
    }

    .info-label {
      color: var(--muted);
      font-weight: 700;
    }

    .info-value {
      color: #3f342d;
      word-break: break-word;
    }

    .label {
      display: block;
      font-size: 0.82rem;
      color: var(--muted);
      margin-bottom: 0.2rem;
    }

    .status-pill {
      display: inline-block;
      padding: 0.2rem 0.55rem;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 800;
    }

    .status-processing,
    .status-pending {
      color: #8a5a00;
      background: #fff3d6;
    }

    .status-packed,
    .status-shipped {
      color: #255aa8;
      background: #e7f0ff;
    }

    .status-delivered,
    .status-success {
      color: #1f7a46;
      background: #e8f8ef;
    }

    .status-cancelled,
    .status-failed,
    .status-refunded {
      color: #a63232;
      background: #fdeaea;
    }

    .item-list {
      display: grid;
      gap: 0.75rem;
    }

    .item-row {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.9rem;
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 0.75rem;
    }

    .item-meta {
      color: var(--muted);
      font-size: 0.9rem;
    }

    .item-actions {
      margin-top: 0.75rem;
      display: grid;
      gap: 0.6rem;
    }

    .return-form {
      display: grid;
      gap: 0.55rem;
    }

    .return-form label {
      font-weight: 700;
      color: #3f342d;
      font-size: 0.93rem;
    }

    .damage-select-wrap {
      position: relative;
    }

    .damage-select-wrap::after {
      content: "";
      position: absolute;
      top: 50%;
      right: 0.9rem;
      width: 0.55rem;
      height: 0.55rem;
      border-right: 2px solid #7c6253;
      border-bottom: 2px solid #7c6253;
      transform: translateY(-70%) rotate(45deg);
      pointer-events: none;
    }

    .damage-select {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.75rem 2.8rem 0.75rem 0.9rem;
      font-size: 0.94rem;
      font-weight: 700;
      color: #2f2621;
      background: linear-gradient(180deg, #fffdfa 0%, #fff7f1 100%);
      outline: none;
      font-family: inherit;
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none;
      transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .damage-select:focus {
      border-color: rgba(159, 61, 42, 0.55);
      box-shadow: 0 0 0 4px rgba(159, 61, 42, 0.14);
    }

    .damage-hint {
      margin-top: -0.12rem;
      color: var(--muted);
      font-size: 0.83rem;
      line-height: 1.45;
    }

    .return-form textarea {
      width: 100%;
      min-height: 88px;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
      resize: vertical;
    }

    .return-btn {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.65rem 0.95rem;
      font-weight: 700;
      cursor: pointer;
      width: fit-content;
    }

    .review-form {
      display: grid;
      gap: 0.55rem;
    }

    .review-form textarea {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
    }

    .review-form textarea {
      min-height: 88px;
      resize: vertical;
    }

    .review-box {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.75rem 0.85rem;
      background: #fffaf7;
    }

    .star-rating {
      display: inline-flex;
      flex-direction: row-reverse;
      justify-content: flex-end;
      gap: 0.2rem;
    }

    .star-rating input {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }

    .star-rating label {
      cursor: pointer;
      font-size: 1.5rem;
      line-height: 1;
      color: #d8c5b8;
      transition: color 0.2s ease, transform 0.2s ease;
    }

    .star-rating label::before {
      content: "\2605";
    }

    .star-rating label:hover,
    .star-rating label:hover ~ label,
    .star-rating input:checked ~ label {
      color: #b56a1f;
      transform: translateY(-1px);
    }

    .rating-hint {
      color: var(--muted);
      font-size: 0.84rem;
    }

    .rating-stars {
      color: #b56a1f;
      font-weight: 800;
      letter-spacing: 0.08em;
    }

    .section-caption {
      font-size: 0.8rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #453933;
    }

    .return-status-box {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.75rem 0.85rem;
      background: #fffaf7;
    }

    .actions {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
      margin-top: 0.4rem;
    }

    .actions a {
      text-decoration: none;
      border-radius: 10px;
      padding: 0.7rem 1rem;
      font-weight: 700;
      border: 1px solid var(--line);
      color: var(--ink);
      background: #fff;
    }

    .actions a.primary {
      background: var(--brand);
      border-color: var(--brand);
      color: #fff;
    }

    .payment-table-wrap {
      overflow: auto;
    }

    .payment-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 760px;
    }

    .payment-table th,
    .payment-table td {
      padding: 0.8rem 0.75rem;
      text-align: left;
      border-bottom: 1px solid var(--line);
      vertical-align: middle;
    }

    .payment-table th {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
      background: #fbf7f2;
    }

    .payment-table tr:last-child td {
      border-bottom: none;
    }

    .payment-tag {
      display: inline-block;
      margin-left: 0.45rem;
      padding: 0.18rem 0.45rem;
      border-radius: 999px;
      background: var(--brand-soft);
      color: var(--brand);
      font-size: 0.72rem;
      font-weight: 800;
    }

    .totals-card {
      margin-left: auto;
      max-width: 460px;
    }

    .totals-list {
      display: grid;
      gap: 0.8rem;
    }

    .total-row {
      display: flex;
      justify-content: space-between;
      align-items: baseline;
      gap: 1rem;
      font-size: 0.98rem;
      color: #544840;
    }

    .total-row strong {
      font-size: 1rem;
      letter-spacing: 0.01em;
    }

    .total-row span {
      font-weight: 700;
    }

    .total-row.muted span {
      color: #5f5b57;
    }

    .total-row.grand strong {
      font-size: 1.15rem;
    }

    .total-row.grand span {
      font-size: 1.15rem;
      color: #3f342d;
    }

    @media (max-width: 720px) {
      .top-bar {
        flex-direction: column;
        align-items: stretch;
      }

      .info-split {
        grid-template-columns: 1fr;
      }

      .info-row {
        grid-template-columns: 1fr;
        gap: 0.2rem;
      }

      .item-row {
        grid-template-columns: 1fr;
      }

      .totals-card {
        max-width: none;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <div class="page">
      <div class="top-bar">
        <a class="back-link" href="../account/my_orders.php">Back to My Orders</a>
      </div>

      <section class="hero">
        <h1 class="page-title">Order <span><?php echo h($order['order_code'] ?? 'Details'); ?></span></h1>
        <p class="<?php echo h($messageClass); ?>"><?php echo h($message); ?></p>
      </section>

      <?php if ($order): ?>
        <section class="panel">
          <div class="info-split">
            <div class="info-panel">
              <div class="info-panel-subtitle">Customer Details</div>
              <div class="customer-name"><?php echo h(trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? ''))); ?></div>
              <div class="customer-contact">
                <?php echo h($order['email'] ?? 'N/A'); ?><br>
                <?php echo h($order['phone'] ?? 'N/A'); ?>
              </div>

              <div class="address-block">
                <div class="info-panel-subtitle">Delivery Address</div>
                <div><?php echo h($order['shipping_address_line1']); ?></div>
                <?php if (!empty($order['shipping_address_line2'])): ?>
                  <div><?php echo h($order['shipping_address_line2']); ?></div>
                <?php endif; ?>
                <div><?php echo h($order['shipping_city']); ?></div>
                <div><?php echo h($order['shipping_postal_code'] ?: 'N/A'); ?></div>
                <div><?php echo h($order['shipping_country']); ?></div>
              </div>
            </div>

            <div class="info-panel">
              <div class="info-panel-subtitle">Payment Details</div>
              <div class="info-list">
                <div class="info-row">
                  <div class="info-label">Order Code</div>
                  <div class="info-value"><?php echo h($order['order_code']); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Order Status</div>
                  <div class="info-value">
                    <span class="status-pill <?php echo h(customerOrderStatusClass($order['order_status'])); ?>">
                      <?php echo h($order['order_status']); ?>
                    </span>
                  </div>
                </div>
                <div class="info-row">
                  <div class="info-label">Placed On</div>
                  <div class="info-value"><?php echo h($order['created_at']); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Transaction Code</div>
                  <div class="info-value"><?php echo h($order['txn_code'] ?? 'N/A'); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Method</div>
                  <div class="info-value"><?php echo h($order['method'] ?? 'CARD'); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Gateway Ref</div>
                  <div class="info-value"><?php echo h($order['gateway_ref'] ?? 'Pending'); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Payment Status</div>
                  <div class="info-value">
                    <span class="status-pill <?php echo h(customerOrderStatusClass($order['payment_status'] ?? 'PENDING')); ?>">
                      <?php echo h($order['payment_status'] ?? 'PENDING'); ?>
                    </span>
                  </div>
                </div>
                <div class="info-row">
                  <div class="info-label">Paid Amount</div>
                  <div class="info-value">LKR <?php echo h(number_format((float) ($order['paid_amount'] ?? 0), 2)); ?></div>
                </div>
                <div class="info-row">
                  <div class="info-label">Paid At</div>
                  <div class="info-value"><?php echo h($order['paid_at'] ?? 'Pending'); ?></div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="panel">
          <h2>Items</h2>
          <div class="item-list">
            <?php foreach ($orderItems as $item): ?>
              <?php $returnRequest = $returnRequestsByItem[(int) ($item['order_item_id'] ?? 0)] ?? null; ?>
              <?php $hasPromotion = (int) ($item['promotion_id'] ?? 0) > 0 || trim((string) ($item['promotion_title'] ?? '')) !== ''; ?>
              <div class="item-row">
                <div>
                  <strong><?php echo h($item['product_name']); ?></strong>
                  <div class="item-meta">
                    Qty: <?php echo h($item['quantity']); ?>
                    <?php if (!empty($item['size'])): ?> | Size: <?php echo h($item['size']); ?><?php endif; ?>
                    <?php if (!empty($item['color'])): ?> | Color: <?php echo h($item['color']); ?><?php endif; ?>
                  </div>
                  <?php if ($hasPromotion): ?>
                    <div class="item-meta" style="margin-top:0.45rem;">
                      Promotion:
                      <?php echo h($item['promotion_title'] !== '' ? $item['promotion_title'] : 'Applied Promotion'); ?>
                      <?php if (!empty($item['promotion_code'])): ?>(<?php echo h($item['promotion_code']); ?>)<?php endif; ?>
                      | Return: Not allowed
                    </div>
                  <?php endif; ?>
                  <?php if (strtoupper((string) ($order['order_status'] ?? '')) === 'DELIVERED'): ?>
                    <div class="item-actions">
                      <div class="review-box">
                        <div class="section-caption">Product Review</div>
                        <?php if ((int) ($item['review_id'] ?? 0) > 0): ?>
                          <div class="item-meta" style="margin-top:0.45rem;">
                            Saved on <?php echo h($item['review_created_at'] ?? ''); ?>
                          </div>
                          <div class="rating-stars" style="margin-top:0.35rem;">
                            <?php echo str_repeat('★', max(0, min(5, (int) ($item['review_rating'] ?? 0)))); ?>
                            <?php echo str_repeat('☆', max(0, 5 - min(5, (int) ($item['review_rating'] ?? 0)))); ?>
                          </div>
                        <?php endif; ?>
                        <form class="review-form" method="post" action="order_details.php?order_code=<?php echo rawurlencode($order['order_code']); ?>" style="margin-top:0.55rem;">
                          <input type="hidden" name="order_item_id" value="<?php echo (int) $item['order_item_id']; ?>">
                          <input type="hidden" name="product_id" value="<?php echo (int) $item['product_id']; ?>">
                          <div>
                            <div class="section-caption" style="margin-bottom:0.45rem;">Your Rating</div>
                            <div class="star-rating">
                              <?php for ($star = 5; $star >= 1; $star--): ?>
                                <input
                                  type="radio"
                                  id="rating_<?php echo (int) $item['order_item_id']; ?>_<?php echo $star; ?>"
                                  name="rating"
                                  value="<?php echo $star; ?>"
                                  <?php echo (int) ($item['review_rating'] ?? 0) === $star ? 'checked' : ''; ?>
                                  required
                                >
                                <label
                                  for="rating_<?php echo (int) $item['order_item_id']; ?>_<?php echo $star; ?>"
                                  title="<?php echo $star; ?> Star<?php echo $star > 1 ? 's' : ''; ?>"
                                  aria-label="<?php echo $star; ?> Star<?php echo $star > 1 ? 's' : ''; ?>"
                                ></label>
                              <?php endfor; ?>
                            </div>
                            <div class="rating-hint">Click a star from 1 to 5.</div>
                          </div>
                          <textarea name="comment" placeholder="Share your thoughts about this product"><?php echo h($item['review_comment'] ?? ''); ?></textarea>
                          <button type="submit" name="submit_review" class="return-btn">
                            <?php echo (int) ($item['review_id'] ?? 0) > 0 ? 'Update Review' : 'Submit Review'; ?>
                          </button>
                        </form>
                      </div>

                      <?php if ($returnRequest): ?>
                        <div class="return-status-box">
                          <div class="label">Return Request Status</div>
                          <span class="status-pill <?php echo h(customerOrderStatusClass($returnRequest['status'])); ?>">
                            <?php echo h($returnRequest['status']); ?>
                          </span>
                          <div class="item-meta" style="margin-top:0.45rem;">
                            Requested: <?php echo h($returnRequest['requested_at']); ?>
                          </div>
                          <div class="item-meta" style="margin-top:0.25rem;">
                            Damaged Item: <?php echo (int) ($returnRequest['is_damaged'] ?? 0) === 1 ? 'Yes' : 'No'; ?>
                          </div>
                        </div>
                      <?php elseif ($hasPromotion): ?>
                        <div class="return-status-box">
                          <div class="label">Return Request</div>
                          <div class="item-meta" style="margin-top:0.45rem;">
                            This item was purchased under a promotion and is not eligible for return.
                          </div>
                        </div>
                      <?php else: ?>
                        <form class="return-form" method="post" action="order_details.php?order_code=<?php echo rawurlencode($order['order_code']); ?>">
                          <input type="hidden" name="order_item_id" value="<?php echo (int) $item['order_item_id']; ?>">
                          <label for="is_damaged_<?php echo (int) $item['order_item_id']; ?>">Damaged Item</label>
                          <div class="damage-select-wrap">
                            <select class="damage-select" name="is_damaged" id="is_damaged_<?php echo (int) $item['order_item_id']; ?>">
                              <option value="0">No, item is in good condition</option>
                              <option value="1">Yes, item is damaged</option>
                            </select>
                          </div>
                          <div class="damage-hint">Damaged refunded items will not be added back to stock.</div>
                          <textarea name="reason" placeholder="Reason for return request (optional)"></textarea>
                          <button type="submit" name="submit_return_request" class="return-btn">Request Return</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div>LKR <?php echo h(number_format((float) $item['line_total'], 2)); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="panel">
          <h2>Order Summary</h2>
          <div class="totals-card">
            <div class="totals-list">
              <div class="total-row muted">
                <strong>GROSS TOTAL</strong>
                <span><?php echo h(number_format($subtotal_amount, 2)); ?> LKR</span>
              </div>
              <div class="total-row muted">
                <strong>DISCOUNT</strong>
                <span>-<?php echo h(number_format($discount_amount, 2)); ?> LKR</span>
              </div>
              <div class="total-row grand">
                <strong>GRAND TOTAL</strong>
                <span><?php echo h(number_format($grand_total_amount, 2)); ?> LKR</span>
              </div>
            </div>
          </div>
        </section>

        <section class="panel">
          <h2>Related Payments</h2>
          <div class="payment-table-wrap">
            <table class="payment-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Transaction</th>
                  <th>Method</th>
                  <th>Status</th>
                  <th>Amount</th>
                  <th>Paid At</th>
                  <th>Gateway Ref</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($relatedPayments): ?>
                  <?php foreach ($relatedPayments as $payment): ?>
                    <tr>
                      <td><?php echo (int) $payment['payment_id']; ?></td>
                      <td>
                        <?php echo h($payment['txn_code'] ?? 'N/A'); ?>
                        <?php if ((int) ($payment['return_request_id'] ?? 0) > 0): ?>
                          <span class="payment-tag">Refund</span>
                        <?php endif; ?>
                      </td>
                      <td><?php echo h($payment['method'] ?? 'N/A'); ?></td>
                      <td>
                        <span class="status-pill <?php echo h(customerOrderStatusClass($payment['payment_status'] ?? 'PENDING')); ?>">
                          <?php echo h($payment['payment_status'] ?? 'PENDING'); ?>
                        </span>
                      </td>
                      <td>LKR <?php echo h(number_format((float) ($payment['paid_amount'] ?? 0), 2)); ?></td>
                      <td><?php echo h($payment['paid_at'] ?? 'Pending'); ?></td>
                      <td><?php echo h($payment['gateway_ref'] ?? 'N/A'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7">No related payment records found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php endif; ?>
    </div>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
