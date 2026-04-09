<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/../../customer/checkout/order_notifications.php";
admin_require_permission("View Return Request");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function admin_return_status_class($status)
{
    $status = strtoupper(trim((string)$status));
    $map = array(
        "REQUESTED" => "status-requested",
        "APPROVED" => "status-approved",
        "REJECTED" => "status-rejected",
        "PICKED_UP" => "status-picked",
        "REFUNDED" => "status-refunded",
        "EXCHANGED" => "status-exchanged",
        "PENDING" => "status-requested",
        "SUCCESS" => "status-approved",
        "FAILED" => "status-rejected",
    );

    return $map[$status] ?? "status-requested";
}

function admin_next_return_statuses($status)
{
    $status = strtoupper(trim((string)$status));
    $map = array(
        "REQUESTED" => array("APPROVED", "REJECTED"),
        "APPROVED" => array("PICKED_UP"),
        "PICKED_UP" => array("REFUNDED"),
    );

    return $map[$status] ?? array();
}

function build_refund_txn_code(int $returnRequestId): string
{
    return "RFD-" . str_pad((string)$returnRequestId, 6, "0", STR_PAD_LEFT);
}

function build_return_request_code(int $returnRequestId): string
{
    return "RR-" . str_pad((string)$returnRequestId, 6, "0", STR_PAD_LEFT);
}

function restock_return_variant(mysqli $conn, int $productId, string $size, string $color, int $quantity): void
{
    if ($productId <= 0 || $quantity <= 0) {
        throw new RuntimeException("Invalid variant restock request.");
    }

    $size = trim($size);
    $color = trim($color);

    $sql = "SELECT id, quantity
            FROM product_variant
            WHERE product_id = ?";
    $types = "i";
    $params = array($productId);

    if ($size !== "") {
        $sql .= " AND size = ?";
        $types .= "s";
        $params[] = $size;
    }

    if ($color !== "") {
        $sql .= " AND color = ?";
        $types .= "s";
        $params[] = $color;
    }

    $sql .= " ORDER BY id ASC LIMIT 1 FOR UPDATE";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException("Failed to prepare variant restock lookup.");
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $variant = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$variant) {
        throw new RuntimeException("Returned product variant was not found.");
    }

    $updatedQuantity = (int)($variant["quantity"] ?? 0) + $quantity;
    $variantId = (int)$variant["id"];

    $update_stmt = $conn->prepare(
        "UPDATE product_variant
         SET quantity = ?, availability = 'IN_STOCK'
         WHERE id = ?"
    );
    if (!$update_stmt) {
        throw new RuntimeException("Failed to prepare variant restock update.");
    }

    $update_stmt->bind_param("ii", $updatedQuantity, $variantId);
    $ok = $update_stmt->execute();
    $update_stmt->close();

    if (!$ok) {
        throw new RuntimeException("Failed to restore returned variant stock.");
    }
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: returns.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["return_status"])) {
    if (!admin_has_permission("Update Return Request Status")) {
        header("Location: view_return_request.php?id={$id}&error=no_permission");
        exit;
    }

    $current_stmt = $conn->prepare("SELECT id, status FROM return_request WHERE id = ? LIMIT 1");
    $current_request = null;
    if ($current_stmt) {
        $current_stmt->bind_param("i", $id);
        $current_stmt->execute();
        $current_result = $current_stmt->get_result();
        $current_request = $current_result ? $current_result->fetch_assoc() : null;
        $current_stmt->close();
    }

    if (!$current_request) {
        header("Location: returns.php");
        exit;
    }

    $old_status = strtoupper((string)($current_request["status"] ?? ""));
    $new_status = strtoupper(trim((string)$_POST["return_status"]));
    $allowed_statuses = admin_next_return_statuses($old_status);

    if (!in_array($new_status, $allowed_statuses, true)) {
        header("Location: view_return_request.php?id={$id}&error=invalid_status");
        exit;
    }

    $resolved_at = in_array($new_status, array("REJECTED", "REFUNDED", "EXCHANGED"), true) ? date("Y-m-d H:i:s") : null;
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("UPDATE return_request SET status = ?, resolved_at = ? WHERE id = ?");
        if (!$stmt) {
            throw new RuntimeException("Failed to prepare return request update.");
        }

        $stmt->bind_param("ssi", $new_status, $resolved_at, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            throw new RuntimeException("Failed to update return request.");
        }

        if ($new_status === "REFUNDED") {
            $refund_stmt = $conn->prepare(
                "SELECT
                    rr.id,
                    rr.is_damaged,
                    oi.order_id,
                    oi.product_id,
                    oi.quantity,
                    oi.size,
                    oi.color,
                    oi.line_total,
                    pay.method
                 FROM return_request rr
                 INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
                 LEFT JOIN payment pay ON pay.order_id = oi.order_id
                    AND pay.return_request_id IS NULL
                 WHERE rr.id = ?
                 LIMIT 1"
            );
            if (!$refund_stmt) {
                throw new RuntimeException("Failed to prepare refund lookup.");
            }

            $refund_stmt->bind_param("i", $id);
            $refund_stmt->execute();
            $refund_result = $refund_stmt->get_result();
            $refund_context = $refund_result ? $refund_result->fetch_assoc() : null;
            $refund_stmt->close();

            if (!$refund_context) {
                throw new RuntimeException("Refund context not found.");
            }

            $existing_payment_stmt = $conn->prepare("SELECT payment_id FROM payment WHERE return_request_id = ? LIMIT 1");
            if (!$existing_payment_stmt) {
                throw new RuntimeException("Failed to prepare refund payment check.");
            }

            $existing_payment_stmt->bind_param("i", $id);
            $existing_payment_stmt->execute();
            $existing_payment_result = $existing_payment_stmt->get_result();
            $existing_refund_payment = $existing_payment_result ? $existing_payment_result->fetch_assoc() : null;
            $existing_payment_stmt->close();

            if (!$existing_refund_payment) {
                $orderId = (int)$refund_context["order_id"];
                $returnRequestId = $id;
                $txnCode = build_refund_txn_code($id);
                $method = trim((string)($refund_context["method"] ?? "")) !== "" ? (string)$refund_context["method"] : "CARD";
                $gatewayRef = "RETURN-" . $id;
                $paymentStatus = "REFUNDED";
                $paidAmount = (float)($refund_context["line_total"] ?? 0);
                $paidAt = $resolved_at !== null ? $resolved_at : date("Y-m-d H:i:s");

                $insert_payment_stmt = $conn->prepare(
                    "INSERT INTO payment (order_id, return_request_id, txn_code, method, gateway_ref, payment_status, paid_amount, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                if (!$insert_payment_stmt) {
                    throw new RuntimeException("Failed to prepare refund payment insert.");
                }

                $insert_payment_stmt->bind_param("iissssds", $orderId, $returnRequestId, $txnCode, $method, $gatewayRef, $paymentStatus, $paidAmount, $paidAt);
                $insert_ok = $insert_payment_stmt->execute();
                $insert_payment_stmt->close();

                if (!$insert_ok) {
                    throw new RuntimeException("Failed to create refund payment record.");
                }
            }

            if ((int)($refund_context["is_damaged"] ?? 0) !== 1) {
                restock_return_variant(
                    $conn,
                    (int)$refund_context["product_id"],
                    (string)($refund_context["size"] ?? ""),
                    (string)($refund_context["color"] ?? ""),
                    (int)($refund_context["quantity"] ?? 0)
                );
            }
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        header("Location: view_return_request.php?id={$id}&error=update_failed");
        exit;
    }

    admin_log_activity($conn, "UPDATE", "Updated return request #{$id} status: {$old_status} -> {$new_status}");
    if ($new_status === "REJECTED" && !send_return_rejected_notification($conn, $id)) {
        error_log("Return rejected notification email failed for request " . $id);
    }
    if ($new_status === "REFUNDED" && !send_return_refunded_notification($conn, $id)) {
        error_log("Return refunded notification email failed for request " . $id);
    }
    header("Location: view_return_request.php?id={$id}&success=status_updated");
    exit;
}

$message = "";
$message_class = "";
if (isset($_GET["success"]) && $_GET["success"] === "status_updated") {
    $message = "Return request status updated successfully.";
    $message_class = "success-message";
}
if (isset($_GET["error"])) {
    if ($_GET["error"] === "no_permission") {
        $message = "You do not have permission to update return request status.";
    } elseif ($_GET["error"] === "invalid_status") {
        $message = "Invalid return request status selected.";
    } elseif ($_GET["error"] === "update_failed") {
        $message = "Failed to update return request status.";
    }
    if ($message !== "") {
        $message_class = "error-message";
    }
}

$stmt = $conn->prepare(
    "SELECT
        rr.*,
        o.order_id,
        o.order_code,
        o.order_status,
        o.created_at AS order_created_at,
        oi.quantity,
        oi.unit_price,
        oi.discount,
        oi.line_total,
        oi.size,
        oi.color,
        p.product_code,
        p.product_name,
        p.image_url,
        c.first_name,
        c.last_name,
        c.email,
        c.phone
     FROM return_request rr
     INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
     INNER JOIN orders o ON o.order_id = oi.order_id
     INNER JOIN products p ON p.id = oi.product_id
     INNER JOIN customer c ON c.id = rr.customer_id
     WHERE rr.id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$request = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$request) {
    header("Location: returns.php");
    exit;
}

$next_statuses = admin_next_return_statuses($request["status"]);
$related_payments = array();
$payment_stmt = $conn->prepare(
    "SELECT payment_id, return_request_id, txn_code, method, gateway_ref, payment_status, paid_amount, paid_at
     FROM payment
     WHERE order_id = ?
     ORDER BY payment_id ASC"
);
if ($payment_stmt) {
    $payment_stmt->bind_param("i", $request["order_id"]);
    $payment_stmt->execute();
    $payment_result = $payment_stmt->get_result();
    $related_payments = $payment_result ? $payment_result->fetch_all(MYSQLI_ASSOC) : array();
    $payment_stmt->close();
}

admin_log_activity($conn, "VIEW", "Viewed return request #{$id}");

include("../layout/header.php");
?>

<style>
  .return-view-wrap {
    max-width: 1120px;
    margin: 1rem auto 0;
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

  .reason-block {
    margin-top: 1rem;
    padding-top: 0.9rem;
    border-top: 1px solid var(--line);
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

  .status-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status-requested {
    color: #8a5a00;
    background: #fff3d6;
  }

  .status-approved,
  .status-picked {
    color: #255aa8;
    background: #e7f0ff;
  }

  .status-refunded,
  .status-exchanged {
    color: #1f7a46;
    background: #e8f8ef;
  }

  .status-rejected {
    color: #a63232;
    background: #fdeaea;
  }

  .section-title {
    font-family: "Prata", serif;
    font-size: 1.2rem;
    margin-bottom: 0.8rem;
  }

  .compact-title {
    font-family: "Prata", serif;
    font-size: 1.05rem;
    margin-bottom: 0.7rem;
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

  .approve-btn,
  .reject-btn,
  .secondary-btn {
    border: 0;
    border-radius: 999px;
    color: #fff;
    padding: 0.58rem 0.95rem;
    font-weight: 800;
    cursor: pointer;
    width: 100%;
  }

  .approve-btn {
    background: #1f7a46;
  }

  .reject-btn {
    background: #b93b3b;
  }

  .secondary-btn {
    background: var(--brand);
  }

  .button-stack {
    display: grid;
    gap: 0.55rem;
    min-width: 220px;
  }

  .status-note,
  .reason-box {
    color: var(--muted);
    font-size: 0.92rem;
  }

  .reason-box {
    padding: 0;
    background: transparent;
    white-space: pre-wrap;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .item-summary {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 0.75rem;
  }

  .item-details-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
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
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .payment-table-wrap {
    overflow: auto;
  }

  .product-box {
    display: grid;
    grid-template-columns: 88px 1fr;
    gap: 0.8rem;
    align-items: start;
  }

  .product-thumb,
  .product-thumb-placeholder {
    width: 88px;
    height: 88px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #f6f2ed;
  }

  .product-thumb {
    object-fit: cover;
  }

  .product-thumb-placeholder {
    display: grid;
    place-items: center;
    color: var(--muted);
    font-size: 0.78rem;
    font-weight: 700;
  }

  .payment-table {
    width: 100%;
    border-collapse: collapse;
  }

  .payment-table th,
  .payment-table td {
    padding: 0.75rem 0.7rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.9rem;
    vertical-align: middle;
  }

  .payment-table th {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .payment-tag {
    display: inline-block;
    margin-left: 0.45rem;
    padding: 0.18rem 0.45rem;
    border-radius: 999px;
    background: #f3ddd4;
    color: var(--brand);
    font-size: 0.72rem;
    font-weight: 800;
  }

  @media (max-width: 900px) {
    .info-split,
    .item-summary {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 640px) {
    .top-bar {
      flex-direction: column;
      align-items: stretch;
    }

    .top-actions {
      align-items: stretch;
    }

    .info-row,
    .item-details-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="return-view-wrap">
  <div class="top-bar">
    <a class="back-link" href="returns.php">Back to Return Requests</a>
    <div class="top-actions">
      <?php if (admin_has_permission("Update Return Request Status")): ?>
        <?php if (strtoupper((string)$request["status"]) === "REQUESTED"): ?>
          <div class="button-stack">
            <form method="POST">
              <input type="hidden" name="return_status" value="APPROVED">
              <button class="approve-btn" type="submit">Approve Request</button>
            </form>
            <form method="POST">
              <input type="hidden" name="return_status" value="REJECTED">
              <button class="reject-btn" type="submit">Reject Request</button>
            </form>
          </div>
        <?php elseif (count($next_statuses) > 0): ?>
          <div class="button-stack">
            <?php foreach ($next_statuses as $status_option): ?>
              <form method="POST">
                <input type="hidden" name="return_status" value="<?php echo h($status_option); ?>">
                <button class="secondary-btn" type="submit">
                  Mark as <?php echo h(str_replace("_", " ", $status_option)); ?>
                </button>
              </form>
            <?php endforeach; ?>
          </div>
        <?php elseif (strtoupper((string)$request["status"]) !== "REFUNDED" && strtoupper((string)$request["status"]) !== "EXCHANGED" && strtoupper((string)$request["status"]) !== "REJECTED"): ?>
          <div class="status-note">This request has no further updates available.</div>
        <?php endif; ?>
      <?php else: ?>
        <div class="status-note">You do not have permission to update return request status.</div>
      <?php endif; ?>
    </div>
  </div>

  <h1 class="page-title">Return Request <span><?php echo h(build_return_request_code((int)$request["id"])); ?></span></h1>

  <?php if ($message !== ""): ?>
    <div class="message-box <?php echo h($message_class); ?>"><?php echo h($message); ?></div>
  <?php endif; ?>

  <div class="detail-card">
    <div class="info-split">
      <div class="info-panel">
        <div class="info-panel-subtitle">Customer Details</div>
        <div class="customer-name"><?php echo h(trim(($request["first_name"] ?? "") . " " . ($request["last_name"] ?? ""))); ?></div>
        <div class="customer-contact">
          <?php echo h($request["email"]); ?><br>
          <?php echo h($request["phone"] !== null && $request["phone"] !== "" ? $request["phone"] : "N/A"); ?>
        </div>

        <div class="reason-block">
          <div class="info-panel-subtitle">Reason</div>
          <div class="reason-box"><?php echo h($request["reason"] !== null && trim((string)$request["reason"]) !== "" ? $request["reason"] : "No reason provided."); ?></div>
        </div>
      </div>

      <div class="info-panel">
        <div class="info-panel-subtitle">Request Details</div>
        <div class="info-list">
          <div class="info-row">
            <div class="info-label">Request Code</div>
            <div class="info-value"><?php echo h(build_return_request_code((int)$request["id"])); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Order Code</div>
            <div class="info-value"><?php echo h($request["order_code"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Order Status</div>
            <div class="info-value"><?php echo h($request["order_status"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Request Type</div>
            <div class="info-value"><?php echo h($request["type"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Damaged Item</div>
            <div class="info-value"><?php echo (int)($request["is_damaged"] ?? 0) === 1 ? "Yes" : "No"; ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Request Status</div>
            <div class="info-value">
              <span class="status-pill <?php echo admin_return_status_class($request["status"]); ?>">
                <?php echo h($request["status"]); ?>
              </span>
            </div>
          </div>
          <div class="info-row">
            <div class="info-label">Requested At</div>
            <div class="info-value"><?php echo h($request["requested_at"]); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Resolved At</div>
            <div class="info-value"><?php echo h($request["resolved_at"] !== null && $request["resolved_at"] !== "" ? $request["resolved_at"] : "Pending"); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="section-title">Item Details</div>
    <div class="item-summary">
      <div class="meta-item">
        <strong>Product</strong>
        <div class="product-box">
          <div>
            <?php if (!empty($request["image_url"])): ?>
              <img class="product-thumb" src="<?php echo h("../uploads/" . $request["image_url"]); ?>" alt="Product Image">
            <?php else: ?>
              <div class="product-thumb-placeholder">No Image</div>
            <?php endif; ?>
          </div>
          <div>
            <?php echo h($request["product_name"]); ?><br>
            <span class="status-note">Code: <?php echo h($request["product_code"]); ?></span>
          </div>
        </div>
      </div>
      <div class="item-details-grid">
        <div class="meta-item">
          <strong>Order Item ID</strong>
          <?php echo (int)$request["order_item_id"]; ?>
        </div>
        <div class="meta-item">
          <strong>Quantity</strong>
          <?php echo (int)$request["quantity"]; ?>
        </div>
        <div class="meta-item">
          <strong>Size</strong>
          <?php echo h($request["size"] !== null && $request["size"] !== "" ? $request["size"] : "N/A"); ?>
        </div>
        <div class="meta-item">
          <strong>Color</strong>
          <?php echo h($request["color"] !== null && $request["color"] !== "" ? $request["color"] : "N/A"); ?>
        </div>
        <div class="meta-item">
          <strong>Unit Price</strong>
          LKR <?php echo h(number_format((float)$request["unit_price"], 2)); ?>
        </div>
        <div class="meta-item">
          <strong>Discount</strong>
          LKR <?php echo h(number_format((float)$request["discount"], 2)); ?>
        </div>
        <div class="meta-item">
          <strong>Line Total</strong>
          LKR <?php echo h(number_format((float)$request["line_total"], 2)); ?>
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
        <?php if (count($related_payments) > 0): ?>
          <?php foreach ($related_payments as $payment): ?>
            <tr>
              <td><?php echo (int)$payment["payment_id"]; ?></td>
              <td>
                <?php echo h($payment["txn_code"] !== null && $payment["txn_code"] !== "" ? $payment["txn_code"] : "N/A"); ?>
                <?php if ((int)($payment["return_request_id"] ?? 0) === $id): ?>
                  <span class="payment-tag">Refund</span>
                <?php endif; ?>
              </td>
              <td><?php echo h($payment["method"] !== null && $payment["method"] !== "" ? $payment["method"] : "N/A"); ?></td>
              <td>
                <span class="status-pill <?php echo admin_return_status_class($payment["payment_status"]); ?>">
                  <?php echo h($payment["payment_status"]); ?>
                </span>
              </td>
              <td>LKR <?php echo h(number_format((float)($payment["paid_amount"] ?? 0), 2)); ?></td>
              <td><?php echo h($payment["paid_at"] !== null && $payment["paid_at"] !== "" ? $payment["paid_at"] : "Pending"); ?></td>
              <td><?php echo h($payment["gateway_ref"] !== null && $payment["gateway_ref"] !== "" ? $payment["gateway_ref"] : "N/A"); ?></td>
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
