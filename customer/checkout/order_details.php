<?php
session_start();

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/customer/checkout/order_details.php'));
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'auvishWeb');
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
    ];

    return $map[$status] ?? 'status-processing';
}

$customerId = (int) $_SESSION['customer_id'];
$orderCode = trim((string) ($_GET['order_code'] ?? $_SESSION['pending_order_code'] ?? ''));
$paymentFlow = trim((string) ($_GET['payment_flow'] ?? ''));
$order = null;
$orderItems = [];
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
            p.paid_at
         FROM orders o
         LEFT JOIN payment p ON p.order_id = o.order_id
         WHERE o.order_code = ? AND o.customer_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('si', $orderCode, $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();
}

if ($order) {
    $stmt = $conn->prepare(
        'SELECT
            oi.quantity,
            oi.unit_price,
            oi.discount,
            oi.line_total,
            oi.size,
            oi.color,
            p.product_name
         FROM order_item oi
         INNER JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC'
    );
    $stmt->bind_param('i', $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $orderItems = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $paymentStatus = strtoupper((string) ($order['payment_status'] ?? 'PENDING'));
    if ($paymentFlow === 'cancel') {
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

    h1,
    h2 {
      font-family: "Prata", serif;
      margin-bottom: 0.7rem;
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

    @media (max-width: 720px) {
      .item-row {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <div class="page">
      <section class="hero">
        <h1>Order Details</h1>
        <p class="<?php echo h($messageClass); ?>"><?php echo h($message); ?></p>

        <?php if ($order): ?>
          <div class="meta-grid">
            <div class="meta-card">
              <span class="label">Order Code</span>
              <?php echo h($order['order_code']); ?>
            </div>
            <div class="meta-card">
              <span class="label">Order Status</span>
              <span class="status-pill <?php echo h(customerOrderStatusClass($order['order_status'])); ?>">
                <?php echo h($order['order_status']); ?>
              </span>
            </div>
            <div class="meta-card">
              <span class="label">Payment Status</span>
              <span class="status-pill <?php echo h(customerOrderStatusClass($order['payment_status'] ?? 'PENDING')); ?>">
                <?php echo h($order['payment_status'] ?? 'PENDING'); ?>
              </span>
            </div>
            <div class="meta-card">
              <span class="label">Placed On</span>
              <?php echo h($order['created_at']); ?>
            </div>
          </div>
        <?php endif; ?>
      </section>

      <?php if ($order): ?>
        <section class="panel">
          <h2>Items</h2>
          <div class="item-list">
            <?php foreach ($orderItems as $item): ?>
              <div class="item-row">
                <div>
                  <strong><?php echo h($item['product_name']); ?></strong>
                  <div class="item-meta">
                    Qty: <?php echo h($item['quantity']); ?>
                    <?php if (!empty($item['size'])): ?> | Size: <?php echo h($item['size']); ?><?php endif; ?>
                    <?php if (!empty($item['color'])): ?> | Color: <?php echo h($item['color']); ?><?php endif; ?>
                  </div>
                </div>
                <div>LKR <?php echo h(number_format((float) $item['line_total'], 2)); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="panel">
          <h2>Order Summary</h2>
          <div class="summary-grid">
            <div class="summary-card">
              <span class="label">Subtotal</span>
              LKR <?php echo h(number_format((float) $order['subtotal'], 2)); ?>
            </div>
            <div class="summary-card">
              <span class="label">Discount</span>
              LKR <?php echo h(number_format((float) $order['discount_amount'], 2)); ?>
            </div>
            <div class="summary-card">
              <span class="label">Total Amount</span>
              LKR <?php echo h(number_format((float) $order['total_amount'], 2)); ?>
            </div>
          </div>
        </section>

        <section class="panel">
          <h2>Payment Details</h2>
          <div class="meta-grid">
            <div class="meta-card">
              <span class="label">Transaction Code</span>
              <?php echo h($order['txn_code'] ?? 'N/A'); ?>
            </div>
            <div class="meta-card">
              <span class="label">Method</span>
              <?php echo h($order['method'] ?? 'CARD'); ?>
            </div>
            <div class="meta-card">
              <span class="label">Gateway Reference</span>
              <?php echo h($order['gateway_ref'] ?? 'Pending'); ?>
            </div>
            <div class="meta-card">
              <span class="label">Paid Amount</span>
              LKR <?php echo h(number_format((float) ($order['paid_amount'] ?? 0), 2)); ?>
            </div>
            <div class="meta-card">
              <span class="label">Paid At</span>
              <?php echo h($order['paid_at'] ?? 'Pending'); ?>
            </div>
          </div>
        </section>

        <section class="panel">
          <h2>Shipping Details</h2>
          <div class="meta-grid">
            <div class="meta-card">
              <span class="label">Address</span>
              <?php echo h(trim($order['shipping_address_line1'] . ' ' . ($order['shipping_address_line2'] ?? ''))); ?>
            </div>
            <div class="meta-card">
              <span class="label">City</span>
              <?php echo h($order['shipping_city']); ?>
            </div>
            <div class="meta-card">
              <span class="label">Postal Code</span>
              <?php echo h($order['shipping_postal_code']); ?>
            </div>
            <div class="meta-card">
              <span class="label">Country</span>
              <?php echo h($order['shipping_country']); ?>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <section class="panel">
        <div class="actions">
          <a class="primary" href="../account/my_orders.php">Back to My Orders</a>
          <a href="cart.php">Back to Cart</a>
        </div>
      </section>
    </div>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
