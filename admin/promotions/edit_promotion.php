<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/promotion_helpers.php";
admin_require_permission("Edit Promotion");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: promotions.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM promotion WHERE id = ? LIMIT 1");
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

$error_message = "";
$promo_code = trim((string)($promotion["promo_code"] ?? ""));
$title = trim((string)($promotion["title"] ?? ""));
$description = trim((string)($promotion["description"] ?? ""));
$promotion_type = trim((string)($promotion["promotion_type"] ?? "PERCENTAGE"));
$discount_value = (string)($promotion["discount_value"] ?? "");
$min_order_amount = (string)($promotion["min_order_amount"] ?? "0.00");
$start_at = admin_promotion_datetime_local_value($promotion["start_at"] ?? "");
$end_at = admin_promotion_datetime_local_value($promotion["end_at"] ?? "");
$assigned_product_ids = admin_promotion_fetch_assigned_product_ids($conn, $id);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $promo_code = strtoupper(trim((string)($_POST["promo_code"] ?? "")));
    $title = trim((string)($_POST["title"] ?? ""));
    $description = trim((string)($_POST["description"] ?? ""));
    $promotion_type = trim((string)($_POST["promotion_type"] ?? "PERCENTAGE"));
    $discount_value = trim((string)($_POST["discount_value"] ?? ""));
    $min_order_amount = trim((string)($_POST["min_order_amount"] ?? "0"));
    $start_at = trim((string)($_POST["start_at"] ?? ""));
    $end_at = trim((string)($_POST["end_at"] ?? ""));

    list($products_ok, $products_result) = admin_promotion_collect_product_ids($conn);
    if ($products_ok) {
        $assigned_product_ids = $products_result;
    } else {
        $error_message = $products_result;
    }

    if ($error_message === "" && !array_key_exists($promotion_type, admin_promotion_type_options())) {
        $error_message = "Please select a valid promotion type.";
    } elseif ($error_message === "" && $title === "") {
        $error_message = "Promotion title is required.";
    } elseif ($error_message === "" && ($discount_value === "" || !is_numeric($discount_value) || (float)$discount_value <= 0)) {
        $error_message = "Discount value must be a valid number greater than zero.";
    } elseif ($error_message === "" && $promotion_type === "PERCENTAGE" && (float)$discount_value > 100) {
        $error_message = "Percentage discount cannot be greater than 100.";
    } elseif ($error_message === "" && $min_order_amount !== "" && (!is_numeric($min_order_amount) || (float)$min_order_amount < 0)) {
        $error_message = "Minimum order amount must be a valid non-negative number.";
    } else {
        $min_order_amount_float = (float)$min_order_amount;

        if ($error_message === "" && count($assigned_product_ids) > 0) {
            $invalid_price_products = admin_promotion_find_products_below_min_order_amount($conn, $assigned_product_ids, $min_order_amount_float);
            if (!empty($invalid_price_products)) {
                $invalid_labels = array();
                foreach ($invalid_price_products as $invalid_product) {
                    $invalid_labels[] = trim((string)($invalid_product["product_name"] ?? "Product")) . " (" . trim((string)($invalid_product["product_code"] ?? "")) . ")";
                }
                $error_message = "These products cannot be assigned because their base price is lower than the minimum order amount: " . implode(", ", $invalid_labels) . ".";
            }
        }

        list($start_ok, $start_value) = admin_promotion_parse_datetime_input($start_at);
        list($end_ok, $end_value) = admin_promotion_parse_datetime_input($end_at);

        if (!$start_ok || !$end_ok) {
            $error_message = "Please provide a valid start and end date/time.";
        } elseif (strtotime($start_value) >= strtotime($end_value)) {
            $error_message = "End date/time must be later than the start date/time.";
        } else {
            $is_live_window = admin_promotion_is_live_window($start_value, $end_value);

            if (!$is_live_window && count($assigned_product_ids) > 0) {
                $error_message = "Products can only be assigned when the promotion is currently live.";
            } elseif ($is_live_window && count($assigned_product_ids) === 0) {
                $error_message = "Please assign at least one product while the promotion is live.";
            }

            if ($error_message === "") {
                $conflicts = admin_promotion_find_live_assignment_conflicts($conn, $assigned_product_ids, $id);
                if (!empty($conflicts)) {
                    $conflict_labels = array();
                    foreach ($conflicts as $conflict) {
                        $conflict_labels[] = trim((string)($conflict["product_name"] ?? "Product")) . " (" . trim((string)($conflict["promotion_title"] ?? "Live Promotion")) . ")";
                    }
                    $error_message = "These products already belong to another live promotion: " . implode(", ", $conflict_labels) . ".";
                }
            }

            if ($error_message !== "") {
                // Stop before duplicate/code checks if assignment validation already failed.
            } else {
            $duplicate_stmt = $conn->prepare("SELECT id FROM promotion WHERE promo_code = ? AND id <> ? AND promo_code <> '' LIMIT 1");
            $duplicate_exists = false;
            if ($promo_code !== "" && $duplicate_stmt) {
                $duplicate_stmt->bind_param("si", $promo_code, $id);
                $duplicate_stmt->execute();
                $duplicate_result = $duplicate_stmt->get_result();
                $duplicate_exists = $duplicate_result && $duplicate_result->fetch_assoc() ? true : false;
                $duplicate_stmt->close();
            }

            if ($duplicate_exists) {
                $error_message = "Promotion code already exists.";
            } else {
                $before_products = admin_promotion_fetch_assigned_product_ids($conn, $id);
                $conn->begin_transaction();
                $update_stmt = $conn->prepare(
                    "UPDATE promotion
                     SET promo_code = ?, title = ?, description = ?, promotion_type = ?, discount_value = ?, min_order_amount = ?, start_at = ?, end_at = ?
                     WHERE id = ?"
                );

                if (!$update_stmt) {
                    $conn->rollback();
                    $error_message = "Failed to prepare promotion query.";
                } else {
                    $discount_value_float = (float)$discount_value;
                    $update_stmt->bind_param(
                        "ssssddssi",
                        $promo_code,
                        $title,
                        $description,
                        $promotion_type,
                        $discount_value_float,
                        $min_order_amount_float,
                        $start_value,
                        $end_value,
                        $id
                    );

                    if (!$update_stmt->execute()) {
                        $conn->rollback();
                        $error_message = "Failed to update promotion.";
                    } elseif (!admin_promotion_sync_product_assignments($conn, $id, $assigned_product_ids)) {
                        $conn->rollback();
                        $error_message = "Failed to update assigned products.";
                    } else {
                        $conn->commit();
                        admin_log_activity(
                            $conn,
                            "UPDATE",
                            "Updated promotion #{$id} ({$promotion["title"]} -> {$title}, type: {$promotion["promotion_type"]} -> {$promotion_type}, discount: " . (float)$promotion["discount_value"] . " -> {$discount_value_float}, assigned products: " . count($before_products) . " -> " . count($assigned_product_ids) . ")"
                        );
                        $update_stmt->close();
                        header("Location: promotions.php?success=updated");
                        exit;
                    }

                    $update_stmt->close();
                }
            }
            }
        }
    }
}

$products = admin_promotion_fetch_products($conn);
$status_meta = admin_promotion_status_meta($promotion);

include("../layout/header.php");
?>

<style>
  .promotion-form-wrap { max-width: 1040px; margin: 1rem auto 0; }
  .page-title { font-family: "Prata", serif; color: var(--ink); font-size: clamp(1.45rem, 2.6vw, 2rem); margin-bottom: 0.85rem; text-align: center; }
  .page-title span { color: var(--brand); }
  .message-box { border-radius: 12px; padding: 0.7rem 0.8rem; margin-bottom: 0.85rem; font-weight: 700; border: 1px solid var(--line); background: #fff; text-align: center; }
  .error-message { color: #a63232; }
  .promotion-form { background: var(--card); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); padding: 1.2rem; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem 1rem; }
  .form-group { margin-bottom: 0; }
  .form-group-full { grid-column: 1 / -1; }
  .promotion-form label { display: block; margin-bottom: 0.35rem; font-weight: 700; color: #3f342d; }
  .promotion-form input[type="text"], .promotion-form input[type="number"], .promotion-form input[type="datetime-local"], .promotion-form textarea, .promotion-form select { width: 100%; border: 1px solid var(--line); border-radius: 10px; padding: 0.62rem 0.75rem; font-size: 0.93rem; background: #fff; outline: none; font-family: inherit; }
  .promotion-form textarea { min-height: 110px; resize: vertical; }
  .assignment-card { grid-column: 1 / -1; border: 1px solid var(--line); border-radius: 14px; padding: 0.95rem; background: #fbf7f2; }
  .assignment-head { display: flex; justify-content: space-between; align-items: center; gap: 0.8rem; flex-wrap: wrap; margin-bottom: 0.8rem; }
  .assignment-title { margin: 0; font-size: 1rem; color: #3f342d; font-weight: 800; }
  .assignment-search { width: min(100%, 320px); border: 1px solid var(--line); border-radius: 10px; padding: 0.62rem 0.75rem; background: #fff; }
  .assignment-list { max-height: 340px; overflow-y: auto; border: 1px solid var(--line); border-radius: 12px; background: #fff; }
  .assignment-item { display: grid; grid-template-columns: auto 1fr auto; gap: 0.75rem; align-items: center; padding: 0.78rem 0.85rem; border-bottom: 1px solid var(--line); }
  .assignment-item:last-child { border-bottom: 0; }
  .assignment-item.is-disabled { opacity: 0.6; background: #f5efe7; }
  .product-meta strong { display: block; }
  .product-meta small { color: var(--muted); font-weight: 700; }
  .status-pill { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.76rem; font-weight: 800; }
  .status-on { color: #1f7a46; background: #e8f8ef; }
  .status-off, .status-expired { color: #a63232; background: #fdeaea; }
  .status-pending { color: #9a6800; background: #fff2d9; }
  .status-disabled-by-min { color: #7d4b11; background: #fff0db; }
  .helper-text { color: var(--muted); font-size: 0.86rem; margin-top: 0.55rem; }
  .submit-btn { border: 0; border-radius: 10px; background: var(--brand); color: #fff; padding: 0.58rem 1rem; font-weight: 700; cursor: pointer; }
  .cancel-link { color: var(--brand); font-weight: 700; text-decoration: none; margin-left: 0.6rem; }
  .cancel-link:hover { text-decoration: underline; }
  .status-line { font-weight: 700; color: var(--muted); }
  @media (max-width: 768px) { .promotion-form { grid-template-columns: 1fr; } .form-group-full { grid-column: auto; } .assignment-item { grid-template-columns: auto 1fr; } }
</style>

<section class="promotion-form-wrap">
  <h1 class="page-title">Edit <span>Promotion</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <form class="promotion-form" method="POST">
    <div class="form-group">
      <label for="promo_code">Promotion Code</label>
      <input type="text" id="promo_code" name="promo_code" value="<?php echo htmlspecialchars($promo_code); ?>" placeholder="Optional, e.g. NEWYEAR25">
    </div>
    <div class="form-group">
      <label for="title">Title</label>
      <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
    </div>
    <div class="form-group">
      <label for="promotion_type">Promotion Type</label>
      <select id="promotion_type" name="promotion_type" required>
        <?php foreach (admin_promotion_type_options() as $type_value => $type_label): ?>
          <option value="<?php echo htmlspecialchars($type_value); ?>" <?php echo $promotion_type === $type_value ? "selected" : ""; ?>><?php echo htmlspecialchars($type_label); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="discount_value">Discount Value</label>
      <input type="number" id="discount_value" name="discount_value" step="0.01" min="0.01" value="<?php echo htmlspecialchars($discount_value); ?>" required>
    </div>
    <div class="form-group">
      <label for="min_order_amount">Minimum Order Amount</label>
      <input type="number" id="min_order_amount" name="min_order_amount" step="0.01" min="0" value="<?php echo htmlspecialchars($min_order_amount); ?>">
    </div>
    <div class="form-group">
      <label for="start_at">Start At</label>
      <input type="datetime-local" id="start_at" name="start_at" value="<?php echo htmlspecialchars($start_at); ?>" required>
    </div>
    <div class="form-group">
      <label for="end_at">End At</label>
      <input type="datetime-local" id="end_at" name="end_at" value="<?php echo htmlspecialchars($end_at); ?>" required>
    </div>
    <div class="form-group">
      <label>Current Status</label>
      <div class="status-line"><span class="status-pill <?php echo htmlspecialchars($status_meta["class"]); ?>"><?php echo htmlspecialchars($status_meta["label"]); ?></span></div>
    </div>
    <div class="form-group form-group-full">
      <label for="description">Description</label>
      <textarea id="description" name="description"><?php echo htmlspecialchars($description); ?></textarea>
    </div>

    <div class="assignment-card">
      <div class="assignment-head">
        <h2 class="assignment-title">Assign Products</h2>
        <input type="search" id="productAssignmentSearch" class="assignment-search" placeholder="Search products...">
      </div>
      <div class="assignment-list" id="productAssignmentList">
        <?php if (!empty($products)): ?>
          <?php foreach ($products as $product): ?>
            <?php $is_checked = in_array((int)$product["id"], $assigned_product_ids, true); ?>
            <?php $base_price = (float)$product["base_price"]; ?>
            <?php $blocked_by_min_order = (float)$min_order_amount > 0 && $base_price < (float)$min_order_amount; ?>
            <label class="assignment-item <?php echo $blocked_by_min_order ? "is-disabled" : ""; ?>" data-product-row data-base-price="<?php echo htmlspecialchars(number_format($base_price, 2, '.', '')); ?>">
              <input type="checkbox" name="product_ids[]" value="<?php echo (int)$product["id"]; ?>" <?php echo $is_checked && !$blocked_by_min_order ? "checked" : ""; ?> <?php echo $blocked_by_min_order ? "disabled" : ""; ?>>
              <span class="product-meta">
                <strong><?php echo htmlspecialchars($product["product_name"]); ?></strong>
                <small><?php echo htmlspecialchars($product["product_code"]); ?> | <?php echo htmlspecialchars($product["brand_name"]); ?> | <?php echo htmlspecialchars($product["category_name"]); ?> | LKR <?php echo number_format((float)$product["base_price"], 2); ?></small>
              </span>
              <span
                class="status-pill <?php echo $blocked_by_min_order ? "status-disabled-by-min" : ((int)$product["is_active"] === 1 ? "status-on" : "status-off"); ?>"
                data-status-pill
                data-default-label="<?php echo htmlspecialchars((int)$product["is_active"] === 1 ? "Active" : "Disabled"); ?>"
                data-default-class="<?php echo htmlspecialchars((int)$product["is_active"] === 1 ? "status-on" : "status-off"); ?>"
              ><?php echo $blocked_by_min_order ? "Below Minimum" : ((int)$product["is_active"] === 1 ? "Active" : "Disabled"); ?></span>
            </label>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="assignment-item">No products available for assignment.</div>
        <?php endif; ?>
      </div>
      <div class="helper-text">Products can only be assigned while this promotion is currently live. A product already used in another live promotion cannot be assigned here. Products with base prices below the minimum order amount are disabled automatically.</div>
    </div>

    <div class="form-group form-group-full">
      <button class="submit-btn" type="submit">Update Promotion</button>
      <a class="cancel-link" href="promotions.php">Back to Summary</a>
    </div>
  </form>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("productAssignmentSearch");
    const minOrderAmountInput = document.getElementById("min_order_amount");
    const productRows = document.querySelectorAll("[data-product-row]");
    if (!searchInput || !productRows.length) { return; }

    function syncMinimumOrderState() {
      const minOrderAmount = parseFloat(minOrderAmountInput && minOrderAmountInput.value ? minOrderAmountInput.value : "0");
      productRows.forEach(function (row) {
        const checkbox = row.querySelector('input[type="checkbox"]');
        const statusPill = row.querySelector("[data-status-pill]");
        const basePrice = parseFloat(row.getAttribute("data-base-price") || "0");
        const blockedByMinimum = minOrderAmount > 0 && basePrice < minOrderAmount;
        const defaultLabel = statusPill ? (statusPill.getAttribute("data-default-label") || "Active") : "Active";
        const defaultClass = statusPill ? (statusPill.getAttribute("data-default-class") || "status-on") : "status-on";

        if (!checkbox || !statusPill) {
          return;
        }

        if (blockedByMinimum) {
          checkbox.checked = false;
          checkbox.disabled = true;
          row.classList.add("is-disabled");
          statusPill.textContent = "Below Minimum";
          statusPill.classList.remove("status-on", "status-off");
          statusPill.classList.add("status-disabled-by-min");
          return;
        }

        checkbox.disabled = false;
        row.classList.remove("is-disabled");
        statusPill.textContent = defaultLabel;
        statusPill.classList.remove("status-disabled-by-min", "status-on", "status-off");
        statusPill.classList.add(defaultClass);
      });
    }

    searchInput.addEventListener("input", function () {
      const searchTerm = this.value.trim().toLowerCase();
      productRows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(searchTerm) ? "" : "none";
      });
    });

    if (minOrderAmountInput) {
      minOrderAmountInput.addEventListener("input", syncMinimumOrderState);
      minOrderAmountInput.addEventListener("change", syncMinimumOrderState);
    }

    syncMinimumOrderState();
  })();
</script>

<?php
$conn->close();
include("../layout/footer.php");
?>
