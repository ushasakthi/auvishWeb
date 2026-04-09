<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Customer");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function customer_status_class($status)
{
    return (int)$status === 1 ? "status-success" : "status-danger";
}

function order_status_class($status)
{
    $map = array("PROCESSING" => "status-warn", "PACKED" => "status-info", "SHIPPED" => "status-info", "DELIVERED" => "status-success", "CANCELLED" => "status-danger", "PENDING" => "status-warn", "SUCCESS" => "status-success", "FAILED" => "status-danger", "REFUNDED" => "status-danger");
    $status = strtoupper(trim((string)$status));
    return $map[$status] ?? "status-warn";
}

function return_status_class($status)
{
    $map = array("REQUESTED" => "status-warn", "APPROVED" => "status-info", "PICKED_UP" => "status-info", "REFUNDED" => "status-success", "EXCHANGED" => "status-success", "REJECTED" => "status-danger");
    $status = strtoupper(trim((string)$status));
    return $map[$status] ?? "status-warn";
}

function inquiry_status_class($status)
{
    $map = array("OPEN" => "status-warn", "IN_PROGRESS" => "status-info", "RESOLVED" => "status-success", "CLOSED" => "status-danger");
    $status = strtoupper(trim((string)$status));
    return $map[$status] ?? "status-warn";
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: customers.php");
    exit;
}

$customer_stmt = $conn->prepare(
    "SELECT
        c.*,
        COUNT(DISTINCT o.order_id) AS order_count,
        COALESCE(SUM(CASE WHEN pay.return_request_id IS NULL AND pay.payment_status = 'SUCCESS' THEN pay.paid_amount ELSE 0 END), 0) AS total_paid,
        COUNT(DISTINCT rr.id) AS return_count,
        COUNT(DISTINCT si.id) AS inquiry_count
     FROM customer c
     LEFT JOIN orders o ON o.customer_id = c.id
     LEFT JOIN payment pay ON pay.order_id = o.order_id
     LEFT JOIN return_request rr ON rr.customer_id = c.id
     LEFT JOIN support_inquiry si ON si.customer_id = c.id
     WHERE c.id = ?
     GROUP BY c.id"
);
$customer_stmt->bind_param("i", $id);
$customer_stmt->execute();
$customer_result = $customer_stmt->get_result();
$customer = $customer_result ? $customer_result->fetch_assoc() : null;
$customer_stmt->close();

if (!$customer) {
    header("Location: customers.php");
    exit;
}

$full_name = trim(($customer["first_name"] ?? "") . " " . ($customer["last_name"] ?? ""));
admin_log_activity($conn, "VIEW", "Viewed customer #{$id} (" . ($full_name !== "" ? $full_name : "-") . ", " . ($customer["email"] ?? "-") . ")");

$can_view_orders = admin_has_permission("View Order");
$can_view_returns = admin_has_permission("View Return Request");
$can_view_inquiries = admin_has_permission("View Support Inquiry");
$can_toggle_disable = admin_has_permission("Disable Customer");
$can_toggle_enable = admin_has_permission("Active Customer");

$tabs = array("overview" => "Overview", "payments" => "Payments");
if ($can_view_orders) { $tabs["orders"] = "Orders"; }
if ($can_view_returns) { $tabs["returns"] = "Return Requests"; }
if ($can_view_inquiries) { $tabs["inquiries"] = "Inquiries"; }
$active_tab = strtolower(trim((string)($_GET["tab"] ?? "overview")));
if (!isset($tabs[$active_tab])) {
    $active_tab = "overview";
}

$orders = array();
if ($can_view_orders) {
    $order_stmt = $conn->prepare(
        "SELECT o.order_id, o.order_code, o.order_status, o.total_amount, o.created_at, p.payment_status, p.method
         FROM orders o
         LEFT JOIN payment p ON p.order_id = o.order_id AND p.return_request_id IS NULL
         WHERE o.customer_id = ?
         ORDER BY o.order_id DESC"
    );
    $order_stmt->bind_param("i", $id);
    $order_stmt->execute();
    $orders = $order_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $order_stmt->close();
}

$payment_stmt = $conn->prepare(
    "SELECT pay.payment_id, pay.order_id, pay.return_request_id, pay.txn_code, pay.method, pay.gateway_ref, pay.payment_status, pay.paid_amount, pay.paid_at, o.order_code
     FROM payment pay
     INNER JOIN orders o ON o.order_id = pay.order_id
     WHERE o.customer_id = ?
     ORDER BY pay.payment_id DESC"
);
$payment_stmt->bind_param("i", $id);
$payment_stmt->execute();
$payments = $payment_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$payment_stmt->close();

$returns = array();
if ($can_view_returns) {
    $return_stmt = $conn->prepare(
        "SELECT rr.id, rr.type, rr.status, rr.requested_at, rr.resolved_at, o.order_id, o.order_code, p.product_name
         FROM return_request rr
         INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
         INNER JOIN orders o ON o.order_id = oi.order_id
         INNER JOIN products p ON p.id = oi.product_id
         WHERE rr.customer_id = ?
         ORDER BY rr.id DESC"
    );
    $return_stmt->bind_param("i", $id);
    $return_stmt->execute();
    $returns = $return_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $return_stmt->close();
}

$inquiries = array();
if ($can_view_inquiries) {
    $inquiry_stmt = $conn->prepare(
        "SELECT id, subject, category, priority, status, created_at, closed_at
         FROM support_inquiry
         WHERE customer_id = ?
         ORDER BY id DESC"
    );
    $inquiry_stmt->bind_param("i", $id);
    $inquiry_stmt->execute();
    $inquiries = $inquiry_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $inquiry_stmt->close();
}

include("../layout/header.php");
?>

<style>
  .customer-view-wrap { max-width: 1180px; margin: 1rem auto 2rem; }
  .page-title { font-family: "Prata", serif; color: var(--ink); font-size: clamp(1.45rem, 2.6vw, 2rem); margin-bottom: 0.85rem; text-align: center; }
  .page-title span { color: var(--brand); }
  .top-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem; }
  .pill-link { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.68rem 1rem; border-radius: 999px; border: 1px solid var(--line); background: #fff; color: var(--ink); font-weight: 800; text-decoration: none; box-shadow: var(--shadow); }
  .pill-link:hover, .tab-link:hover, .action-link:hover { color: var(--brand); text-decoration: none; }
  .summary-grid { display: grid; grid-template-columns: 1.35fr 1fr; gap: 1rem; margin-bottom: 1rem; }
  .detail-card, .table-card { background: var(--card); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); padding: 1.1rem; }
  .identity-name { font-size: 1.45rem; font-weight: 800; color: #3f342d; margin-bottom: 0.25rem; }
  .identity-sub { color: var(--muted); margin-bottom: 0.4rem; }
  .status-pill { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.76rem; font-weight: 800; }
  .status-success { color: #1f7a46; background: #e8f8ef; }
  .status-danger { color: #a63232; background: #fdeaea; }
  .status-info { color: #255aa8; background: #e7f0ff; }
  .status-warn { color: #8a5a00; background: #fff3d6; }
  .detail-list { display: grid; gap: 0.7rem; }
  .detail-row { display: grid; grid-template-columns: 160px minmax(0, 1fr); gap: 0.85rem; align-items: start; font-size: 0.95rem; }
  .detail-label { color: var(--muted); font-weight: 700; }
  .detail-value { color: #3f342d; word-break: break-word; }
  .metric-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
  .metric-box { border: 1px solid var(--line); border-radius: 14px; background: #fbf7f2; padding: 0.9rem; }
  .metric-label { color: var(--muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.25rem; font-weight: 800; }
  .metric-value { font-size: 1.2rem; font-weight: 800; color: #3f342d; }
  .tab-bar { display: flex; flex-wrap: wrap; gap: 0.55rem; margin-bottom: 0.9rem; }
  .tab-link { padding: 0.55rem 0.9rem; border-radius: 999px; border: 1px solid var(--line); background: #fff; color: #3f342d; font-weight: 700; text-decoration: none; }
  .tab-link.active { background: var(--brand-soft); color: var(--brand); }
  .table-scroll { overflow: auto; padding-bottom: 1rem; }
  .data-table { width: 100%; min-width: 900px; border-collapse: collapse; }
  .data-table th, .data-table td { padding: 0.8rem 0.75rem; text-align: left; border-bottom: 1px solid var(--line); font-size: 0.92rem; vertical-align: top; }
  .data-table th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); background: #fbf7f2; }
  .action-link { color: var(--brand); font-weight: 700; text-decoration: none; }
  .empty-state { text-align: center; padding: 1rem; color: var(--muted); font-weight: 700; }
  @media (max-width: 900px) { .summary-grid, .metric-grid, .detail-row { grid-template-columns: 1fr; } }
</style>

<section class="customer-view-wrap">
  <div class="top-actions">
    <a class="pill-link" href="customers.php">Back to Customers</a>
    <?php $is_active = (int)$customer["is_active"] === 1; $toggle_state = $is_active ? 0 : 1; $toggle_text = $is_active ? "Disable Customer" : "Enable Customer"; $can_toggle_current = ($toggle_state === 0 && $can_toggle_disable) || ($toggle_state === 1 && $can_toggle_enable); ?>
    <?php if ($can_toggle_current): ?>
      <a class="pill-link" href="customers.php?toggle_id=<?php echo (int)$customer["id"]; ?>&state=<?php echo $toggle_state; ?>"><?php echo h($toggle_text); ?></a>
    <?php endif; ?>
  </div>

  <h1 class="page-title">Customer <span>#<?php echo (int)$customer["id"]; ?></span></h1>

  <div class="summary-grid">
    <div class="detail-card">
      <div class="identity-name"><?php echo h($full_name !== "" ? $full_name : "Unnamed Customer"); ?></div>
      <div class="identity-sub"><?php echo h($customer["email"] ?? "-"); ?></div>
      <div style="margin-bottom:0.9rem;"><span class="status-pill <?php echo customer_status_class($customer["is_active"]); ?>"><?php echo (int)$customer["is_active"] === 1 ? "Active" : "Disabled"; ?></span></div>
      <div class="detail-list">
        <div class="detail-row"><div class="detail-label">Phone</div><div class="detail-value"><?php echo h(($customer["phone"] ?? "") !== "" ? $customer["phone"] : "-"); ?></div></div>
        <div class="detail-row"><div class="detail-label">Address</div><div class="detail-value"><?php $address_parts = array_filter(array(trim((string)($customer["address_line1"] ?? "")), trim((string)($customer["address_line2"] ?? "")), trim((string)($customer["city"] ?? "")), trim((string)($customer["postal_code"] ?? "")), trim((string)($customer["country"] ?? "")))); echo h(!empty($address_parts) ? implode(", ", $address_parts) : "-"); ?></div></div>
        <div class="detail-row"><div class="detail-label">Joined</div><div class="detail-value"><?php echo h($customer["created_at"] ?? "-"); ?></div></div>
        <div class="detail-row"><div class="detail-label">Password Reset</div><div class="detail-value"><?php echo !empty($customer["reset_token_hash"]) ? "Pending until " . h($customer["reset_token_expires_at"] ?? "-") : "No active reset token"; ?></div></div>
      </div>
    </div>
    <div class="detail-card">
      <div class="metric-grid">
        <div class="metric-box"><div class="metric-label">Orders</div><div class="metric-value"><?php echo (int)$customer["order_count"]; ?></div></div>
        <div class="metric-box"><div class="metric-label">Payments</div><div class="metric-value"><?php echo (int)count($payments); ?></div></div>
        <div class="metric-box"><div class="metric-label">Returns</div><div class="metric-value"><?php echo (int)$customer["return_count"]; ?></div></div>
        <div class="metric-box"><div class="metric-label">Inquiries</div><div class="metric-value"><?php echo (int)$customer["inquiry_count"]; ?></div></div>
        <div class="metric-box" style="grid-column: 1 / -1;"><div class="metric-label">Successful Payments Total</div><div class="metric-value">LKR <?php echo h(number_format((float)$customer["total_paid"], 2)); ?></div></div>
      </div>
    </div>
  </div>

  <div class="table-card">
    <div class="tab-bar">
      <?php foreach ($tabs as $tab_key => $tab_label): ?>
        <a class="tab-link <?php echo $active_tab === $tab_key ? "active" : ""; ?>" href="view_customer.php?id=<?php echo (int)$customer["id"]; ?>&tab=<?php echo h($tab_key); ?>"><?php echo h($tab_label); ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($active_tab === "overview"): ?>
      <div class="detail-list">
        <div class="detail-row"><div class="detail-label">Customer ID</div><div class="detail-value">#<?php echo (int)$customer["id"]; ?></div></div>
        <div class="detail-row"><div class="detail-label">Email</div><div class="detail-value"><?php echo h($customer["email"] ?? "-"); ?></div></div>
        <div class="detail-row"><div class="detail-label">Status</div><div class="detail-value"><?php echo (int)$customer["is_active"] === 1 ? "Active" : "Disabled"; ?></div></div>
        <div class="detail-row"><div class="detail-label">Latest Payment</div><div class="detail-value"><?php echo !empty($payments) ? h(($payments[0]["txn_code"] ?? "N/A") . " / " . ($payments[0]["payment_status"] ?? "-")) : "No payments recorded"; ?></div></div>
      </div>
    <?php elseif ($active_tab === "orders"): ?>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Order</th><th>Total</th><th>Payment</th><th>Status</th><th>Placed On</th><th>Action</th></tr></thead><tbody>
      <?php if (!empty($orders)): foreach ($orders as $order): ?><tr><td><?php echo (int)$order["order_id"]; ?></td><td><strong><?php echo h($order["order_code"] ?? "-"); ?></strong><br><small><?php echo h(($order["method"] ?? "") !== "" ? $order["method"] : "N/A"); ?></small></td><td>LKR <?php echo h(number_format((float)($order["total_amount"] ?? 0), 2)); ?></td><td><span class="status-pill <?php echo order_status_class($order["payment_status"] ?? "PENDING"); ?>"><?php echo h($order["payment_status"] ?? "PENDING"); ?></span></td><td><span class="status-pill <?php echo order_status_class($order["order_status"] ?? "PROCESSING"); ?>"><?php echo h($order["order_status"] ?? "PROCESSING"); ?></span></td><td><?php echo h($order["created_at"] ?? "-"); ?></td><td><a class="action-link" href="../orders/view_order.php?id=<?php echo (int)$order["order_id"]; ?>">Open Order</a></td></tr><?php endforeach; else: ?><tr><td class="empty-state" colspan="7">No orders found for this customer.</td></tr><?php endif; ?>
      </tbody></table></div>
    <?php elseif ($active_tab === "payments"): ?>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Order</th><th>Transaction</th><th>Method</th><th>Status</th><th>Amount</th><th>Paid At</th><th>Type</th></tr></thead><tbody>
      <?php if (!empty($payments)): foreach ($payments as $payment): ?><tr><td><?php echo (int)$payment["payment_id"]; ?></td><td><?php echo h($payment["order_code"] ?? "-"); ?></td><td><strong><?php echo h(($payment["txn_code"] ?? "") !== "" ? $payment["txn_code"] : "N/A"); ?></strong><br><small><?php echo h(($payment["gateway_ref"] ?? "") !== "" ? $payment["gateway_ref"] : "No gateway ref"); ?></small></td><td><?php echo h($payment["method"] ?? "-"); ?></td><td><span class="status-pill <?php echo order_status_class($payment["payment_status"] ?? "PENDING"); ?>"><?php echo h($payment["payment_status"] ?? "PENDING"); ?></span></td><td>LKR <?php echo h(number_format((float)($payment["paid_amount"] ?? 0), 2)); ?></td><td><?php echo h(($payment["paid_at"] ?? "") !== "" ? $payment["paid_at"] : "-"); ?></td><td><?php echo (int)($payment["return_request_id"] ?? 0) > 0 ? "Refund" : "Order Payment"; ?></td></tr><?php endforeach; else: ?><tr><td class="empty-state" colspan="8">No payments found for this customer.</td></tr><?php endif; ?>
      </tbody></table></div>
    <?php elseif ($active_tab === "returns"): ?>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Order</th><th>Product</th><th>Type</th><th>Status</th><th>Requested</th><th>Resolved</th><th>Action</th></tr></thead><tbody>
      <?php if (!empty($returns)): foreach ($returns as $request): ?><tr><td><?php echo (int)$request["id"]; ?></td><td><?php echo h($request["order_code"] ?? "-"); ?></td><td><?php echo h($request["product_name"] ?? "-"); ?></td><td><?php echo h($request["type"] ?? "-"); ?></td><td><span class="status-pill <?php echo return_status_class($request["status"] ?? "REQUESTED"); ?>"><?php echo h($request["status"] ?? "REQUESTED"); ?></span></td><td><?php echo h($request["requested_at"] ?? "-"); ?></td><td><?php echo h(($request["resolved_at"] ?? "") !== "" ? $request["resolved_at"] : "-"); ?></td><td><a class="action-link" href="../returns/view_return_request.php?id=<?php echo (int)$request["id"]; ?>">Open Return</a></td></tr><?php endforeach; else: ?><tr><td class="empty-state" colspan="8">No return requests found for this customer.</td></tr><?php endif; ?>
      </tbody></table></div>
    <?php elseif ($active_tab === "inquiries"): ?>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Created</th><th>Closed</th><th>Action</th></tr></thead><tbody>
      <?php if (!empty($inquiries)): foreach ($inquiries as $inquiry): ?><tr><td><?php echo (int)$inquiry["id"]; ?></td><td><?php echo h($inquiry["subject"] ?? "-"); ?></td><td><?php echo h(str_replace("_", " ", (string)($inquiry["category"] ?? "-"))); ?></td><td><?php echo h($inquiry["priority"] ?? "-"); ?></td><td><span class="status-pill <?php echo inquiry_status_class($inquiry["status"] ?? "OPEN"); ?>"><?php echo h(str_replace("_", " ", (string)($inquiry["status"] ?? "OPEN"))); ?></span></td><td><?php echo h($inquiry["created_at"] ?? "-"); ?></td><td><?php echo h(($inquiry["closed_at"] ?? "") !== "" ? $inquiry["closed_at"] : "-"); ?></td><td><a class="action-link" href="../inquiry/view_inquiry.php?id=<?php echo (int)$inquiry["id"]; ?>">Open Inquiry</a></td></tr><?php endforeach; else: ?><tr><td class="empty-state" colspan="8">No inquiries found for this customer.</td></tr><?php endif; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
