<?php
session_start();

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/customer/account/my_orders.php'));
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
    ];

    return $map[$status] ?? 'status-processing';
}

$customerId = (int) $_SESSION['customer_id'];
$orders = [];

$stmt = $conn->prepare(
    'SELECT
        o.order_id,
        o.order_code,
        o.order_status,
        o.total_amount,
        o.created_at,
        p.payment_status,
        p.method,
        COUNT(oi.order_item_id) AS item_count
     FROM orders o
     LEFT JOIN payment p ON p.order_id = o.order_id
        AND p.return_request_id IS NULL
     LEFT JOIN order_item oi ON oi.order_id = o.order_id
     WHERE o.customer_id = ?
     GROUP BY
        o.order_id,
        o.order_code,
        o.order_status,
        o.total_amount,
        o.created_at,
        p.payment_status,
        p.method
     ORDER BY o.order_id DESC'
);

if ($stmt) {
    $stmt->bind_param('i', $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

$customer_active_page = '';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Orders | Auvish Closet</title>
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
      max-width: 1100px;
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

    h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.45rem, 2.8vw, 2rem);
      margin-bottom: 0.35rem;
    }

    .subtitle {
      color: var(--muted);
    }

    .order-table-wrap {
      overflow: auto;
    }

    .order-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 860px;
    }

    .order-table th,
    .order-table td {
      padding: 0.85rem 0.75rem;
      text-align: left;
      border-bottom: 1px solid var(--line);
      vertical-align: middle;
    }

    .order-table th {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
      background: #fbf7f2;
    }

    .order-table tr:last-child td {
      border-bottom: none;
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

    .order-code {
      font-weight: 800;
      color: #3f342d;
    }

    .order-meta {
      color: var(--muted);
      font-size: 0.9rem;
    }

    .action-link {
      display: inline-block;
      border-radius: 10px;
      padding: 0.6rem 0.9rem;
      background: var(--brand);
      color: #fff;
      text-decoration: none;
      font-weight: 700;
    }

    .empty-state {
      text-align: center;
      color: var(--muted);
      padding: 1.4rem 1rem;
    }

    .empty-state a {
      color: var(--brand);
      font-weight: 700;
      text-decoration: none;
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <div class="page">
      <section class="hero">
        <h1>My Orders</h1>
        <p class="subtitle">Track your purchases, payment state, and delivery progress in one place.</p>
      </section>

      <section class="panel">
        <?php if ($orders): ?>
          <div class="order-table-wrap">
            <table class="order-table">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Placed On</th>
                  <th>Items</th>
                  <th>Total</th>
                  <th>Payment</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $order): ?>
                  <tr>
                    <td>
                      <div class="order-code"><?php echo h($order['order_code']); ?></div>
                      <div class="order-meta"><?php echo h($order['method'] ?: 'Method pending'); ?></div>
                    </td>
                    <td><?php echo h($order['created_at']); ?></td>
                    <td><?php echo (int) $order['item_count']; ?></td>
                    <td>LKR <?php echo h(number_format((float) $order['total_amount'], 2)); ?></td>
                    <td>
                      <span class="status-pill <?php echo h(customerOrderStatusClass($order['payment_status'] ?? 'PENDING')); ?>">
                        <?php echo h($order['payment_status'] ?? 'PENDING'); ?>
                      </span>
                    </td>
                    <td>
                      <span class="status-pill <?php echo h(customerOrderStatusClass($order['order_status'])); ?>">
                        <?php echo h($order['order_status']); ?>
                      </span>
                    </td>
                    <td>
                      <a class="action-link" href="../checkout/order_details.php?order_code=<?php echo rawurlencode((string) $order['order_code']); ?>">View</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <p>You have not placed any orders yet.</p>
            <p><a href="../products/Productcategories.php">Start shopping</a></p>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>
