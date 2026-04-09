<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/../../customer/checkout/order_notifications.php";
admin_require_permission("View Order");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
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

function admin_return_request_code(int $returnRequestId): string
{
    return "RR-" . str_pad((string)$returnRequestId, 6, "0", STR_PAD_LEFT);
}

function admin_return_status_class($status)
{
    $status = strtoupper(trim((string)$status));
    $map = array(
        "REQUESTED" => "status-pending",
        "APPROVED" => "status-packed",
        "REJECTED" => "status-cancelled",
        "PICKED_UP" => "status-shipped",
        "REFUNDED" => "status-refunded",
        "EXCHANGED" => "status-delivered",
    );

    return $map[$status] ?? "status-pending";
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

        if ($new_status === "DELIVERED" && !send_order_delivered_notification($conn, (string)$before_order["order_code"])) {
            error_log("Order delivered notification email failed for order " . $before_order["order_code"]);
        }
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
        AND p.return_request_id IS NULL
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
$subtotal_amount = (float)($order["subtotal"] ?? 0);
$discount_amount = (float)($order["discount_amount"] ?? 0);
$grand_total_amount = (float)($order["total_amount"] ?? 0);
$paid_amount = (float)($order["paid_amount"] ?? 0);
$balance_due_amount = max(0, $grand_total_amount - $paid_amount);

$items = array();
$related_payments = array();
$item_stmt = $conn->prepare(
    "SELECT
        oi.order_item_id,
        oi.quantity,
        oi.unit_price,
        oi.discount,
        oi.line_total,
        oi.size,
        oi.color,
        oi.promotion_id,
        oi.promotion_title,
        oi.promotion_code,
        p.product_code,
        p.product_name,
        rr.id AS return_request_id,
        rr.status AS return_status
     FROM order_item oi
     INNER JOIN products p ON p.id = oi.product_id
     LEFT JOIN return_request rr ON rr.order_item_id = oi.order_item_id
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

$payment_stmt = $conn->prepare(
    "SELECT payment_id, return_request_id, txn_code, method, gateway_ref, payment_status, paid_amount, paid_at
     FROM payment
     WHERE order_id = ?
     ORDER BY payment_id ASC"
);
if ($payment_stmt) {
    $payment_stmt->bind_param("i", $id);
    $payment_stmt->execute();
    $payment_result = $payment_stmt->get_result();
    $related_payments = $payment_result ? $payment_result->fetch_all(MYSQLI_ASSOC) : array();
    $payment_stmt->close();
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

  .top-bar {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .top-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.55rem;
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

  .top-status-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.5rem;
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

  .info-panel + .info-panel {
    position: relative;
  }

  .info-panel-title {
    font-family: "Prata", serif;
    font-size: 1.05rem;
    margin-bottom: 0.9rem;
    color: var(--ink);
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
    border-radius: 999px;
    background: linear-gradient(135deg, #2dbf4f 0%, #20a943 100%);
    color: #fff;
    padding: 0.52rem 0.95rem;
    font-size: 0.86rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 14px 28px rgba(32, 169, 67, 0.22);
  }

  .status-note {
    color: var(--muted);
    font-size: 0.92rem;
    text-align: right;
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

  .totals-card {
    margin-left: auto;
    max-width: 460px;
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

  .total-row.paid span {
    color: #1eaf76;
  }

  .total-row.grand strong,
  .total-row.balance strong {
    font-size: 1.15rem;
  }

  .total-row.grand span {
    font-size: 1.15rem;
    color: #3f342d;
  }

  .total-row.balance span {
    font-size: 1.2rem;
    color: #ef4444;
  }

  @media (max-width: 768px) {
    .hero-grid {
      grid-template-columns: 1fr;
    }

    .top-bar {
      flex-direction: column;
      align-items: stretch;
    }

    .top-actions,
    .top-status-wrap {
      align-items: stretch;
    }

    .info-split {
      grid-template-columns: 1fr;
    }

    .info-row {
      grid-template-columns: 1fr;
      gap: 0.2rem;
    }

    .order-table {
      display: block;
      overflow-x: auto;
      white-space: nowrap;
    }

    .totals-card {
      max-width: none;
    }
  }
</style>

<section class="order-view-wrap">
  <div class="top-bar">
    <a class="back-link" href="orders.php">Back to Orders</a>
    <div class="top-actions">
      <div class="top-status-wrap">
        <?php if (admin_has_permission("Update Order Status")): ?>
          <?php if ($next_order_status !== ""): ?>
            <form class="status-form" method="POST">
              <input type="hidden" name="order_status" value="<?php echo h($next_order_status); ?>">
              <button class="submit-btn" type="submit">Mark as <?php echo h($next_order_status); ?></button>
            </form>
          <?php elseif ($current_order_status !== "DELIVERED"): ?>
            <div class="status-note">This order has no further manual status updates available.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="status-note">You do not have permission to update the order status.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <h1 class="page-title">Order <span><?php echo h($order["order_code"]); ?></span></h1>

  <?php if ($message !== ""): ?>
    <div class="message-box <?php echo h($message_class); ?>"><?php echo h($message); ?></div>
  <?php endif; ?>

  <div class="detail-card">
    <div class="info-split">
      <div class="info-panel">
        <div class="info-panel-subtitle">Customer Details</div>
        <div class="customer-name"><?php echo h(trim(($order["first_name"] ?? "") . " " . ($order["last_name"] ?? ""))); ?></div>
        <div class="customer-contact">
          <?php echo h($order["email"]); ?><br>
          <?php echo h($order["phone"] !== null && $order["phone"] !== "" ? $order["phone"] : "N/A"); ?>
        </div>

        <div class="address-block">
          <div class="info-panel-subtitle">Delivery Address</div>
          <div><?php echo h($order["shipping_address_line1"]); ?></div>
          <?php if ($order["shipping_address_line2"] !== null && $order["shipping_address_line2"] !== ""): ?>
            <div><?php echo h($order["shipping_address_line2"]); ?></div>
          <?php endif; ?>
          <div><?php echo h($order["shipping_city"]); ?></div>
          <div><?php echo h($order["shipping_postal_code"] !== null && $order["shipping_postal_code"] !== "" ? $order["shipping_postal_code"] : "N/A"); ?></div>
          <div><?php echo h($order["shipping_country"]); ?></div>
        </div>
      </div>

      <div class="info-panel">
        <div class="info-panel-subtitle">Payment Details</div>
        <div class="info-list">
          <div class="info-row">
            <div class="info-label">Order Code</div>
            <div class="info-value"><?php echo h($order["order_code"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Order Status</div>
            <div class="info-value">
              <span class="status-pill <?php echo admin_order_status_class($order["order_status"]); ?>">
                <?php echo h($order["order_status"]); ?>
              </span>
            </div>
          </div>
          <div class="info-row">
            <div class="info-label">Placed On</div>
            <div class="info-value"><?php echo h($order["created_at"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Transaction Code</div>
            <div class="info-value"><?php echo h($order["txn_code"] !== null && $order["txn_code"] !== "" ? $order["txn_code"] : "N/A"); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Method</div>
            <div class="info-value"><?php echo h($order["method"] !== null && $order["method"] !== "" ? $order["method"] : "N/A"); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Gateway Ref</div>
            <div class="info-value"><?php echo h($order["gateway_ref"] !== null && $order["gateway_ref"] !== "" ? $order["gateway_ref"] : "Pending"); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Payment Status</div>
            <div class="info-value">
              <span class="status-pill <?php echo admin_order_status_class($order["payment_status"] ?? "PENDING"); ?>">
                <?php echo h($order["payment_status"] ?? "PENDING"); ?>
              </span>
            </div>
          </div>
          <div class="info-row">
            <div class="info-label">Paid Amount</div>
            <div class="info-value">LKR <?php echo h(number_format((float)($order["paid_amount"] ?? 0), 2)); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Paid At</div>
            <div class="info-value"><?php echo h($order["paid_at"] !== null && $order["paid_at"] !== "" ? $order["paid_at"] : "Pending"); ?></div>
          </div>
        </div>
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
          <th>Return / Refund</th>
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
              <td>
                <?php echo h($item["product_name"]); ?>
                <?php if ((int)($item["promotion_id"] ?? 0) > 0 || trim((string)($item["promotion_title"] ?? "")) !== ""): ?>
                  <div style="margin-top:0.35rem;font-size:0.86rem;color:var(--muted);">
                    Promotion:
                    <?php echo h(trim((string)($item["promotion_title"] ?? "")) !== "" ? $item["promotion_title"] : "Applied Promotion"); ?>
                    <?php if (!empty($item["promotion_code"])): ?>(<?php echo h($item["promotion_code"]); ?>)<?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td><?php echo h($item["product_code"]); ?></td>
              <td>
                <?php if ((int)($item["promotion_id"] ?? 0) > 0 || trim((string)($item["promotion_title"] ?? "")) !== ""): ?>
                  Promotion item
                  <br>
                  <span class="status-pill status-cancelled">Not eligible</span>
                <?php elseif (!empty($item["return_request_id"])): ?>
                  <?php if (admin_has_permission("View Return Request")): ?>
                    <a class="action-link" href="../returns/view_return_request.php?id=<?php echo (int)$item["return_request_id"]; ?>">
                      <?php echo h(admin_return_request_code((int)$item["return_request_id"])); ?>
                    </a>
                  <?php else: ?>
                    <?php echo h(admin_return_request_code((int)$item["return_request_id"])); ?>
                  <?php endif; ?>
                  <br>
                  <span class="status-pill <?php echo h(admin_return_status_class((string)$item["return_status"])); ?>">
                    <?php echo h((string)$item["return_status"]); ?>
                  </span>
                <?php else: ?>
                  N/A
                <?php endif; ?>
              </td>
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
            <td colspan="9">No order items found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="detail-card">
    <div class="section-title">Order Summary</div>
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
  </div>

  <div class="detail-card">
    <div class="section-title">Related Payments</div>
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
          <?php if ($related_payments): ?>
            <?php foreach ($related_payments as $payment): ?>
              <tr>
                <td><?php echo (int)$payment["payment_id"]; ?></td>
                <td>
                  <?php echo h($payment["txn_code"] ?? "N/A"); ?>
                  <?php if ((int)($payment["return_request_id"] ?? 0) > 0): ?>
                    <span class="payment-tag">Refund</span>
                  <?php endif; ?>
                </td>
                <td><?php echo h($payment["method"] ?? "N/A"); ?></td>
                <td>
                  <span class="status-pill <?php echo h(admin_order_status_class($payment["payment_status"] ?? "PENDING")); ?>">
                    <?php echo h($payment["payment_status"] ?? "PENDING"); ?>
                  </span>
                </td>
                <td>LKR <?php echo h(number_format((float)($payment["paid_amount"] ?? 0), 2)); ?></td>
                <td><?php echo h($payment["paid_at"] ?? "Pending"); ?></td>
                <td><?php echo h($payment["gateway_ref"] ?? "N/A"); ?></td>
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
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
