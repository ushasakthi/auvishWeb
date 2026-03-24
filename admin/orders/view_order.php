<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Order");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function admin_order_status_class($status)
{
    $status = strtoupper(trim((string)$status));
    $map = array(
        "PROCESSING" => "status-processing",
        "PACKED" => "status-packed",
        "SHIPPED" => "status-shipped",
        "DELIVERED" => "status-delivered",
        "CANCELLED" => "status-cancelled",
        "PENDING" => "status-pending",
        "SUCCESS" => "status-success",
        "FAILED" => "status-failed",
        "REFUNDED" => "status-refunded",
    );

    return $map[$status] ?? "status-processing";
}

$status_progression = array(
    "PROCESSING" => "PACKED",
    "PACKED" => "SHIPPED",
    "SHIPPED" => "DELIVERED",
);
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id <= 0) {
    header("Location: orders.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["order_status"])) {
    if (!admin_has_permission("Update Order Status")) {
        header("Location: view_order.php?id={$id}&error=no_permission");
        exit;
    }

    $before_stmt = $conn->prepare("SELECT order_code, order_status FROM orders WHERE order_id = ? LIMIT 1");
    $before_order = null;
    if ($before_stmt) {
        $before_stmt->bind_param("i", $id);
        $before_stmt->execute();
        $before_result = $before_stmt->get_result();
        $before_order = $before_result ? $before_result->fetch_assoc() : null;
        $before_stmt->close();
    }

    if (!$before_order) {
        header("Location: orders.php");
        exit;
    }

    $old_status = strtoupper((string)($before_order["order_status"] ?? ""));
    $expected_next_status = $status_progression[$old_status] ?? "";
    $new_status = strtoupper(trim((string)$_POST["order_status"]));

    if ($expected_next_status === "" || $new_status !== $expected_next_status) {
        header("Location: view_order.php?id={$id}&error=invalid_status");
        exit;
    }

    if ($old_status !== $new_status) {
        $update_stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
        if (!$update_stmt) {
            header("Location: view_order.php?id={$id}&error=update_failed");
            exit;
        }

        $update_stmt->bind_param("si", $new_status, $id);
        $ok = $update_stmt->execute();
        $update_stmt->close();

        if (!$ok) {
            header("Location: view_order.php?id={$id}&error=update_failed");
            exit;
        }

        admin_log_activity(
            $conn,
            "UPDATE",
            "Updated order {$before_order["order_code"]} status: {$old_status} -> {$new_status}"
        );
    }

    header("Location: view_order.php?id={$id}&success=status_updated");
    exit;
}

$message = "";
$message_class = "";

if (isset($_GET["success"]) && $_GET["success"] === "status_updated") {
    $message = "Order status updated successfully.";
    $message_class = "success-message";
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "no_permission") {
        $message = "You do not have permission to update order status.";
    } elseif ($_GET["error"] === "invalid_status") {
        $message = "Invalid order status selected.";
    } elseif ($_GET["error"] === "update_failed") {
        $message = "Failed to update order status.";
    }
    if ($message !== "") {
        $message_class = "error-message";
    }
}

$stmt = $conn->prepare(
    "SELECT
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
        c.first_name,
        c.last_name,
        c.email,
        c.phone,
        p.txn_code,
        p.method,
        p.gateway_ref,
        p.payment_status,
        p.paid_amount,
        p.paid_at
     FROM orders o
     INNER JOIN customer c ON c.id = o.customer_id
     LEFT JOIN payment p ON p.order_id = o.order_id
     WHERE o.order_id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$order) {
    header("Location: orders.php");
    exit;
}

$current_order_status = strtoupper((string)($order["order_status"] ?? ""));
$next_order_status = $status_progression[$current_order_status] ?? "";

$items = array();
$item_stmt = $conn->prepare(
    "SELECT
        oi.quantity,
        oi.unit_price,
        oi.discount,
        oi.line_total,
        oi.size,
        oi.color,
        p.product_code,
        p.product_name
     FROM order_item oi
     INNER JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.order_item_id ASC"
);
if ($item_stmt) {
    $item_stmt->bind_param("i", $id);
    $item_stmt->execute();
    $item_result = $item_stmt->get_result();
    $items = $item_result ? $item_result->fetch_all(MYSQLI_ASSOC) : array();
    $item_stmt->close();
}

admin_log_activity($conn, "VIEW", "Viewed order {$order["order_code"]}");

include("../layout/header.php");
?>

<style>
  .order-view-wrap {
    max-width: 1080px;
    margin: 1rem auto 0;
  }

  .page-title {
    font-family: "Prata", serif;
    color: var(--ink);
    font-size: clamp(1.45rem, 2.6vw, 2rem);
    margin-bottom: 0.85rem;
    text-align: center;
  }

  .page-title span {
    color: var(--brand);
  }

  .message-box {
    border-radius: 12px;
    padding: 0.7rem 0.8rem;
    margin-bottom: 0.85rem;
    font-weight: 700;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }

  .success-message {
    color: #1f7a46;
  }

  .error-message {
    color: #a63232;
  }

  .detail-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.15rem;
    margin-bottom: 1rem;
  }

  .meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.85rem;
  }

  .hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 1rem;
    align-items: start;
  }

  .meta-item {
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 0.85rem;
    background: #fffaf7;
  }

  .meta-item strong {
    display: block;
    color: #3f342d;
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

  .section-title {
    font-family: "Prata", serif;
    font-size: 1.2rem;
    margin-bottom: 0.8rem;
  }

  .order-table {
    width: 100%;
    border-collapse: collapse;
  }

  .order-table th,
  .order-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
    vertical-align: top;
  }

  .order-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .status-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.7rem;
    align-items: center;
  }

  .status-form select {
    min-width: 220px;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    background: #fff;
    font-family: inherit;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.6rem 1rem;
    font-weight: 700;
    cursor: pointer;
  }

  .status-note {
    color: var(--muted);
    font-size: 0.92rem;
  }

  .status-panel {
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 0.95rem;
    background: #fffaf7;
  }

  .status-panel .section-title {
    font-size: 1rem;
    margin-bottom: 0.65rem;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.8rem;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  @media (max-width: 768px) {
    .hero-grid {
      grid-template-columns: 1fr;
    }

    .order-table {
      display: block;
      overflow-x: auto;
      white-space: nowrap;
    }
  }
</style>

<section class="order-view-wrap">
  <h1 class="page-title">Order <span>Details</span></h1>

  <?php if ($message !== ""): ?>
    <div class="message-box <?php echo h($message_class); ?>"><?php echo h($message); ?></div>
  <?php endif; ?>

  <div class="detail-card">
    <div class="hero-grid">
      <div class="meta-grid">
        <div class="meta-item">
          <strong>Order Code</strong>
          <?php echo h($order["order_code"]); ?>
        </div>
        <div class="meta-item">
          <strong>Order Status</strong>
          <span class="status-pill <?php echo admin_order_status_class($order["order_status"]); ?>">
            <?php echo h($order["order_status"]); ?>
          </span>
        </div>
        <div class="meta-item">
          <strong>Payment Status</strong>
          <span class="status-pill <?php echo admin_order_status_class($order["payment_status"] ?? "PENDING"); ?>">
            <?php echo h($order["payment_status"] ?? "PENDING"); ?>
          </span>
        </div>
        <div class="meta-item">
          <strong>Placed On</strong>
          <?php echo h($order["created_at"]); ?>
        </div>
      </div>

      <div class="status-panel">
        <div class="section-title">Update Order Status</div>
        <?php if (admin_has_permission("Update Order Status")): ?>
          <?php if ($next_order_status !== ""): ?>
            <form class="status-form" method="POST">
              <input type="hidden" name="order_status" value="<?php echo h($next_order_status); ?>">
              <button class="submit-btn" type="submit">
                Mark as <?php echo h($next_order_status); ?>
              </button>
              <div class="status-note">Only the next status in the delivery flow can be applied.</div>
            </form>
          <?php else: ?>
            <div class="status-note">This order has no further manual status updates available.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="status-note">You do not have permission to update the order status.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="section-title">Customer Details</div>
    <div class="meta-grid">
      <div class="meta-item">
        <strong>Customer Name</strong>
        <?php echo h(trim(($order["first_name"] ?? "") . " " . ($order["last_name"] ?? ""))); ?>
      </div>
      <div class="meta-item">
        <strong>Email</strong>
        <?php echo h($order["email"]); ?>
      </div>
      <div class="meta-item">
        <strong>Phone</strong>
        <?php echo h($order["phone"] !== null && $order["phone"] !== "" ? $order["phone"] : "N/A"); ?>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="section-title">Delivery Address</div>
    <div class="meta-grid">
      <div class="meta-item">
        <strong>Address Line 1</strong>
        <?php echo h($order["shipping_address_line1"]); ?>
      </div>
      <div class="meta-item">
        <strong>Address Line 2</strong>
        <?php echo h($order["shipping_address_line2"] !== null && $order["shipping_address_line2"] !== "" ? $order["shipping_address_line2"] : "N/A"); ?>
      </div>
      <div class="meta-item">
        <strong>City</strong>
        <?php echo h($order["shipping_city"]); ?>
      </div>
      <div class="meta-item">
        <strong>Postal Code</strong>
        <?php echo h($order["shipping_postal_code"] !== null && $order["shipping_postal_code"] !== "" ? $order["shipping_postal_code"] : "N/A"); ?>
      </div>
      <div class="meta-item">
        <strong>Country</strong>
        <?php echo h($order["shipping_country"]); ?>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="section-title">Payment Details</div>
    <div class="meta-grid">
      <div class="meta-item">
        <strong>Transaction Code</strong>
        <?php echo h($order["txn_code"] !== null && $order["txn_code"] !== "" ? $order["txn_code"] : "N/A"); ?>
      </div>
      <div class="meta-item">
        <strong>Method</strong>
        <?php echo h($order["method"] !== null && $order["method"] !== "" ? $order["method"] : "N/A"); ?>
      </div>
      <div class="meta-item">
        <strong>Gateway Reference</strong>
        <?php echo h($order["gateway_ref"] !== null && $order["gateway_ref"] !== "" ? $order["gateway_ref"] : "Pending"); ?>
      </div>
      <div class="meta-item">
        <strong>Paid Amount</strong>
        LKR <?php echo h(number_format((float)($order["paid_amount"] ?? 0), 2)); ?>
      </div>
      <div class="meta-item">
        <strong>Paid At</strong>
        <?php echo h($order["paid_at"] !== null && $order["paid_at"] !== "" ? $order["paid_at"] : "Pending"); ?>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="section-title">Order Items</div>
    <table class="order-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Code</th>
          <th>Qty</th>
          <th>Size</th>
          <th>Color</th>
          <th>Unit Price</th>
          <th>Discount</th>
          <th>Line Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($items) > 0): ?>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?php echo h($item["product_name"]); ?></td>
              <td><?php echo h($item["product_code"]); ?></td>
              <td><?php echo (int)$item["quantity"]; ?></td>
              <td><?php echo h($item["size"] !== null && $item["size"] !== "" ? $item["size"] : "N/A"); ?></td>
              <td><?php echo h($item["color"] !== null && $item["color"] !== "" ? $item["color"] : "N/A"); ?></td>
              <td>LKR <?php echo h(number_format((float)$item["unit_price"], 2)); ?></td>
              <td>LKR <?php echo h(number_format((float)$item["discount"], 2)); ?></td>
              <td>LKR <?php echo h(number_format((float)$item["line_total"], 2)); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8">No order items found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="detail-card">
    <div class="section-title">Order Summary</div>
    <div class="meta-grid">
      <div class="meta-item">
        <strong>Subtotal</strong>
        LKR <?php echo h(number_format((float)$order["subtotal"], 2)); ?>
      </div>
      <div class="meta-item">
        <strong>Discount Amount</strong>
        LKR <?php echo h(number_format((float)$order["discount_amount"], 2)); ?>
      </div>
      <div class="meta-item">
        <strong>Total Amount</strong>
        LKR <?php echo h(number_format((float)$order["total_amount"], 2)); ?>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <a class="action-link" href="orders.php">Back to Orders</a>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
