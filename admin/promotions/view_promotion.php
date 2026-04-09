<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/promotion_helpers.php";
require_once __DIR__ . "/../../shared/csrf.php";
admin_require_permission("View Promotion");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: promotions.php");
    exit;
}

if (isset($_GET["success"]) && $_GET["success"] === "assignment_removed") {
    $success_message = "Assigned product removed successfully.";
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "remove_failed") {
        $error_message = "Failed to remove assigned product.";
    } elseif ($_GET["error"] === "last_product") {
        $error_message = "A promotion must have at least one assigned product.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_product_id"])) {
    if (!csrf_is_valid($_POST["csrf_token"] ?? null)) {
        header("Location: view_promotion.php?id={$id}&error=remove_failed");
        exit;
    }

    if (!admin_has_permission("Edit Promotion")) {
        header("Location: view_promotion.php?id={$id}&error=no_permission");
        exit;
    }

    $remove_product_id = (int)$_POST["remove_product_id"];
    if ($remove_product_id > 0) {
        $count_stmt = $conn->prepare("SELECT COUNT(*) AS total_count FROM promotion_product WHERE promotion_id = ?");
        $assignment_count = 0;
        if ($count_stmt) {
            $count_stmt->bind_param("i", $id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result ? $count_result->fetch_assoc() : null;
            $assignment_count = (int)($count_row["total_count"] ?? 0);
            $count_stmt->close();
        }

        if ($assignment_count <= 1) {
            header("Location: view_promotion.php?id={$id}&error=last_product");
            exit;
        }

        $product_stmt = $conn->prepare("SELECT product_name FROM products WHERE id = ? LIMIT 1");
        $product_name = "";
        if ($product_stmt) {
            $product_stmt->bind_param("i", $remove_product_id);
            $product_stmt->execute();
            $product_result = $product_stmt->get_result();
            $product_row = $product_result ? $product_result->fetch_assoc() : null;
            $product_name = trim((string)($product_row["product_name"] ?? ""));
            $product_stmt->close();
        }

        $delete_stmt = $conn->prepare(
            "DELETE FROM promotion_product
             WHERE promotion_id = ? AND product_id = ?"
        );
        if ($delete_stmt) {
            $delete_stmt->bind_param("ii", $id, $remove_product_id);
            if ($delete_stmt->execute() && $delete_stmt->affected_rows > 0) {
                $delete_stmt->close();
                admin_log_activity(
                    $conn,
                    "UPDATE",
                    "Removed product #{$remove_product_id} (" . ($product_name !== "" ? $product_name : "-") . ") from promotion #{$id}"
                );
                header("Location: view_promotion.php?id={$id}&success=assignment_removed");
                exit;
            }
            $delete_stmt->close();
        }
    }

    header("Location: view_promotion.php?id={$id}&error=remove_failed");
    exit;
}

$stmt = $conn->prepare(
    "SELECT
        pr.*,
        COUNT(pp.id) AS assigned_count
     FROM promotion pr
     LEFT JOIN promotion_product pp ON pp.promotion_id = pr.id
     WHERE pr.id = ?
     GROUP BY pr.id"
);
$promotion = null;
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $promotion = $result ? $result->fetch_assoc() : null;
    $stmt->close();
}

if (!$promotion) {
    header("Location: promotions.php");
    exit;
}

$assigned_products = array();
$assigned_stmt = $conn->prepare(
    "SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.base_price,
        p.is_active,
        b.name AS brand_name,
        c.name AS category_name
     FROM promotion_product pp
     INNER JOIN products p ON p.id = pp.product_id
     INNER JOIN brand b ON b.id = p.brand_id
     INNER JOIN category c ON c.id = p.category_id
     WHERE pp.promotion_id = ?
     ORDER BY p.product_name ASC"
);
if ($assigned_stmt) {
    $assigned_stmt->bind_param("i", $id);
    $assigned_stmt->execute();
    $assigned_result = $assigned_stmt->get_result();
    while ($assigned_result && ($row = $assigned_result->fetch_assoc())) {
        $assigned_products[] = $row;
    }
    $assigned_stmt->close();
}

admin_log_activity($conn, "VIEW", "Viewed promotion #{$id} (" . ($promotion["title"] ?? "-") . ")");
$status_meta = admin_promotion_status_meta($promotion);
$discount_label = $promotion["promotion_type"] === "PERCENTAGE"
    ? rtrim(rtrim(number_format((float)$promotion["discount_value"], 2, ".", ""), "0"), ".") . "%"
    : "LKR " . number_format((float)$promotion["discount_value"], 2);

include("../layout/header.php");
?>

<style>
  .promotion-view-wrap { max-width: 1040px; margin: 1rem auto 0; }
  .page-title { font-family: "Prata", serif; color: var(--ink); font-size: clamp(1.45rem, 2.6vw, 2rem); margin-bottom: 0.85rem; text-align: center; }
  .page-title span { color: var(--brand); }
  .detail-card { background: var(--card); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); padding: 1.15rem; margin-bottom: 1rem; }
  .detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem 1rem; }
  .detail-item strong { display: block; margin-bottom: 0.2rem; color: #3f342d; }
  .status-pill { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.76rem; font-weight: 800; }
  .status-on { color: #1f7a46; background: #e8f8ef; }
  .status-off, .status-expired { color: #a63232; background: #fdeaea; }
  .status-pending { color: #9a6800; background: #fff2d9; }
  .action-link { color: var(--brand); font-weight: 700; text-decoration: none; margin-right: 0.8rem; }
  .action-link:hover { text-decoration: underline; }
  .action-form { display: inline; margin: 0; }
  .action-button { border: 0; background: none; color: var(--brand); font-weight: 700; text-decoration: none; cursor: pointer; padding: 0; font: inherit; }
  .action-button:hover { text-decoration: underline; }
  .product-table { width: 100%; border-collapse: collapse; }
  .product-table th, .product-table td { padding: 0.8rem 0.75rem; text-align: left; border-bottom: 1px solid var(--line); font-size: 0.92rem; vertical-align: middle; }
  .product-table th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); background: #fbf7f2; }
  .empty-state { text-align: center; padding: 1rem; color: var(--muted); font-weight: 700; }
  @media (max-width: 768px) { .detail-grid { grid-template-columns: 1fr; } .product-table { display: block; overflow-x: auto; white-space: nowrap; } }
</style>

<section class="promotion-view-wrap">
  <h1 class="page-title">Promotion <span>Details</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="detail-card" style="color:#1f7a46; font-weight:700;"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="detail-card" style="color:#a63232; font-weight:700;"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="detail-card">
    <div class="detail-grid">
      <div class="detail-item"><strong>ID</strong><?php echo (int)$promotion["id"]; ?></div>
      <div class="detail-item"><strong>Status</strong><span class="status-pill <?php echo htmlspecialchars($status_meta["class"]); ?>"><?php echo htmlspecialchars($status_meta["label"]); ?></span></div>
      <div class="detail-item"><strong>Title</strong><?php echo htmlspecialchars($promotion["title"]); ?></div>
      <div class="detail-item"><strong>Promotion Code</strong><?php echo htmlspecialchars(trim((string)$promotion["promo_code"]) !== "" ? $promotion["promo_code"] : "No promo code"); ?></div>
      <div class="detail-item"><strong>Type</strong><?php echo htmlspecialchars(str_replace("_", " ", $promotion["promotion_type"])); ?></div>
      <div class="detail-item"><strong>Discount Value</strong><?php echo htmlspecialchars($discount_label); ?></div>
      <div class="detail-item"><strong>Minimum Order Amount</strong>LKR <?php echo number_format((float)$promotion["min_order_amount"], 2); ?></div>
      <div class="detail-item"><strong>Assigned Products</strong><?php echo (int)$promotion["assigned_count"]; ?></div>
      <div class="detail-item"><strong>Start At</strong><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime((string)$promotion["start_at"]))); ?></div>
      <div class="detail-item"><strong>End At</strong><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime((string)$promotion["end_at"]))); ?></div>
      <div class="detail-item" style="grid-column: 1 / -1;"><strong>Description</strong><?php echo nl2br(htmlspecialchars(trim((string)$promotion["description"]) !== "" ? $promotion["description"] : "No description provided.")); ?></div>
    </div>

    <div style="margin-top: 1rem;">
      <?php if (admin_has_permission("Edit Promotion")): ?>
        <a class="action-link" href="edit_promotion.php?id=<?php echo (int)$promotion["id"]; ?>">Edit Promotion</a>
      <?php endif; ?>
      <a class="action-link" href="promotions.php">Back to Summary</a>
    </div>
  </div>

  <div class="detail-card">
    <div class="detail-item" style="margin-bottom: 0.8rem;"><strong>Assigned Products</strong></div>
    <table class="product-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Code</th>
          <th>Product</th>
          <th>Brand</th>
          <th>Category</th>
          <th>Current Price</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($assigned_products)): ?>
          <?php foreach ($assigned_products as $product): ?>
            <tr>
              <td><?php echo (int)$product["id"]; ?></td>
              <td><?php echo htmlspecialchars($product["product_code"]); ?></td>
              <td><?php echo htmlspecialchars($product["product_name"]); ?></td>
              <td><?php echo htmlspecialchars($product["brand_name"]); ?></td>
              <td><?php echo htmlspecialchars($product["category_name"]); ?></td>
              <td>LKR <?php echo number_format((float)$product["base_price"], 2); ?></td>
              <td><span class="status-pill <?php echo (int)$product["is_active"] === 1 ? "status-on" : "status-off"; ?>"><?php echo (int)$product["is_active"] === 1 ? "Active" : "Disabled"; ?></span></td>
              <td>
                <?php if (admin_has_permission("Edit Promotion") && count($assigned_products) > 1): ?>
                  <form class="action-form" method="POST">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="remove_product_id" value="<?php echo (int)$product["id"]; ?>">
                    <button class="action-button" type="submit">Remove</button>
                  </form>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td class="empty-state" colspan="8">No products are assigned to this promotion.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
