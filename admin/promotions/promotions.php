<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/promotion_helpers.php";
admin_require_permission("View Promotion Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Promotion created successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Promotion updated successfully.";
    } elseif ($_GET["success"] === "enabled") {
        $success_message = "Promotion enabled successfully.";
    } elseif ($_GET["success"] === "disabled") {
        $success_message = "Promotion disabled successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "toggle_failed") {
        $error_message = "Failed to update promotion status.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    } elseif ($_GET["error"] === "live_conflict") {
        $error_message = "This promotion cannot be enabled because one or more assigned products already belong to another live promotion.";
    }
}

if (isset($_GET["toggle_id"], $_GET["state"])) {
    $toggle_id = (int)$_GET["toggle_id"];
    $state = (int)$_GET["state"] === 1 ? 1 : 0;
    $toggle_permission = $state === 1 ? "Active Promotion" : "Disable Promotion";

    if (!admin_has_permission($toggle_permission)) {
        header("Location: promotions.php?error=no_permission");
        exit;
    }

    if ($toggle_id > 0) {
        $before_stmt = $conn->prepare("SELECT title, is_active FROM promotion WHERE id = ? LIMIT 1");
        $before_promotion = null;
        if ($before_stmt) {
            $before_stmt->bind_param("i", $toggle_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_promotion = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        if ($state === 1) {
            $assignment_ids = admin_promotion_fetch_assigned_product_ids($conn, $toggle_id);
            if (count($assignment_ids) > 0) {
                $conflicts = admin_promotion_find_live_assignment_conflicts($conn, $assignment_ids, $toggle_id);
                if (!empty($conflicts)) {
                    header("Location: promotions.php?error=live_conflict");
                    exit;
                }
            }
        }

        $toggle_stmt = $conn->prepare("UPDATE promotion SET is_active = ? WHERE id = ?");
        if ($toggle_stmt) {
            $toggle_stmt->bind_param("ii", $state, $toggle_id);
            if ($toggle_stmt->execute()) {
                $toggle_stmt->close();
                $from_text = (int)($before_promotion["is_active"] ?? 0) === 1 ? "Enabled" : "Disabled";
                $to_text = $state === 1 ? "Enabled" : "Disabled";
                $title_for_log = trim((string)($before_promotion["title"] ?? "-"));
                admin_log_activity($conn, "UPDATE", "Changed promotion #{$toggle_id} ({$title_for_log}) status: {$from_text} -> {$to_text}");
                header("Location: promotions.php?success=" . ($state === 1 ? "enabled" : "disabled"));
                exit;
            }
            $toggle_stmt->close();
        }
    }

    header("Location: promotions.php?error=toggle_failed");
    exit;
}

$promotions = array();
$sql = "
    SELECT
        pr.id,
        pr.promo_code,
        pr.title,
        pr.promotion_type,
        pr.discount_value,
        pr.min_order_amount,
        pr.start_at,
        pr.end_at,
        pr.is_active,
        COUNT(pp.id) AS assigned_count
    FROM promotion pr
    LEFT JOIN promotion_product pp ON pp.promotion_id = pr.id
    GROUP BY pr.id, pr.promo_code, pr.title, pr.promotion_type, pr.discount_value, pr.min_order_amount, pr.start_at, pr.end_at, pr.is_active
    ORDER BY pr.id DESC
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $promotions[] = $row;
    }
    $result->close();
}

include("../layout/header.php");
?>

<style>
  .promotion-wrap { max-width: 1180px; margin: 1rem auto 0; }
  .page-title { font-family: "Prata", serif; color: var(--ink); font-size: clamp(1.45rem, 2.6vw, 2rem); margin-bottom: 0.85rem; text-align: center; }
  .page-title span { color: var(--brand); }
  .message-box { border-radius: 12px; padding: 0.7rem 0.8rem; margin-bottom: 0.85rem; font-weight: 700; border: 1px solid var(--line); background: #fff; text-align: center; }
  .success-message { color: #1f7a46; }
  .error-message { color: #a63232; }
  .card-box { background: var(--card); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); padding: 1.1rem; }
  .table-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 0.8rem; flex-wrap: wrap; margin-bottom: 0.8rem; }
  .table-search { margin-left: auto; width: min(100%, 320px); }
  .table-search-input { width: 100%; border: 1px solid var(--line); border-radius: 10px; padding: 0.68rem 0.8rem; font-size: 0.92rem; color: var(--ink); background: #fff; outline: none; }
  .table-search-input:focus { border-color: #c8a27a; box-shadow: 0 0 0 3px rgba(200, 162, 122, 0.16); }
  .create-btn { display: inline-block; border: 0; border-radius: 10px; background: var(--brand); color: #fff; padding: 0.58rem 1rem; font-weight: 700; text-decoration: none; }
  .create-btn:hover { opacity: 0.92; color: #fff; text-decoration: none; }
  .promotion-table { width: 100%; border-collapse: collapse; }
  .promotion-table th, .promotion-table td { padding: 0.8rem 0.75rem; text-align: left; border-bottom: 1px solid var(--line); font-size: 0.92rem; vertical-align: middle; }
  .promotion-table th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); background: #fbf7f2; }
  .status-pill { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.76rem; font-weight: 800; }
  .status-on { color: #1f7a46; background: #e8f8ef; }
  .status-off, .status-expired { color: #a63232; background: #fdeaea; }
  .status-pending { color: #9a6800; background: #fff2d9; }
  .action-link { color: var(--brand); font-weight: 700; text-decoration: none; margin-right: 0.65rem; }
  .action-link:hover { text-decoration: underline; }
  .empty-state { text-align: center; padding: 1rem; color: var(--muted); font-weight: 700; }
  .promo-code { color: var(--muted); font-weight: 700; font-size: 0.84rem; margin-top: 0.2rem; }
  .discount-value { font-weight: 800; }
  @media (max-width: 820px) { .promotion-table { display: block; overflow-x: auto; white-space: nowrap; } }
</style>

<section class="promotion-wrap">
  <h1 class="page-title">Promotion <span>Management</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="table-toolbar">
    <?php if (admin_has_permission("Add Promotion")): ?>
      <a class="create-btn" href="add_promotion.php">Create Promotion</a>
    <?php endif; ?>
    <div class="table-search">
      <input type="search" id="promotionTableSearch" class="table-search-input" placeholder="Search summary table..." aria-label="Search promotions summary table">
    </div>
  </div>

  <div class="card-box">
    <table class="promotion-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Promotion</th>
          <th>Type</th>
          <th>Discount</th>
          <th>Min Order</th>
          <th>Schedule</th>
          <th>Products</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($promotions)): ?>
          <?php foreach ($promotions as $promotion): ?>
            <?php
              $status_meta = admin_promotion_status_meta($promotion);
              $is_active = (int)$promotion["is_active"] === 1;
              $toggle_state = $is_active ? 0 : 1;
              $toggle_text = $is_active ? "Disable" : "Enable";
              $discount_label = $promotion["promotion_type"] === "PERCENTAGE"
                  ? rtrim(rtrim(number_format((float)$promotion["discount_value"], 2, ".", ""), "0"), ".") . "%"
                  : "LKR " . number_format((float)$promotion["discount_value"], 2);
            ?>
            <tr data-search-row>
              <td><?php echo (int)$promotion["id"]; ?></td>
              <td>
                <strong><?php echo htmlspecialchars($promotion["title"]); ?></strong>
                <div class="promo-code"><?php echo htmlspecialchars(trim((string)$promotion["promo_code"]) !== "" ? $promotion["promo_code"] : "No promo code"); ?></div>
              </td>
              <td><?php echo htmlspecialchars(str_replace("_", " ", $promotion["promotion_type"])); ?></td>
              <td><span class="discount-value"><?php echo htmlspecialchars($discount_label); ?></span></td>
              <td>LKR <?php echo number_format((float)$promotion["min_order_amount"], 2); ?></td>
              <td><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime((string)$promotion["start_at"]))); ?><br><small>to <?php echo htmlspecialchars(date("Y-m-d H:i", strtotime((string)$promotion["end_at"]))); ?></small></td>
              <td><?php echo (int)$promotion["assigned_count"]; ?> assigned</td>
              <td><span class="status-pill <?php echo htmlspecialchars($status_meta["class"]); ?>"><?php echo htmlspecialchars($status_meta["label"]); ?></span></td>
              <td>
                <?php if (admin_has_permission("View Promotion")): ?>
                  <a class="action-link" href="view_promotion.php?id=<?php echo (int)$promotion["id"]; ?>">View</a>
                <?php endif; ?>
                <?php if (admin_has_permission("Edit Promotion")): ?>
                  <a class="action-link" href="edit_promotion.php?id=<?php echo (int)$promotion["id"]; ?>">Edit</a>
                <?php endif; ?>
                <?php if (($toggle_state === 0 && admin_has_permission("Disable Promotion")) || ($toggle_state === 1 && admin_has_permission("Active Promotion"))): ?>
                  <a class="action-link" href="promotions.php?toggle_id=<?php echo (int)$promotion["id"]; ?>&state=<?php echo $toggle_state; ?>"><?php echo $toggle_text; ?></a>
                <?php endif; ?>
                <?php if (!admin_has_permission("View Promotion") && !admin_has_permission("Edit Promotion") && !(($toggle_state === 0 && admin_has_permission("Disable Promotion")) || ($toggle_state === 1 && admin_has_permission("Active Promotion")))): ?>-<?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td class="empty-state" colspan="9">No promotions found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("promotionTableSearch");
    const tableRows = document.querySelectorAll(".promotion-table tbody tr[data-search-row]");
    if (!searchInput || !tableRows.length) { return; }
    searchInput.addEventListener("input", function () {
      const searchTerm = this.value.trim().toLowerCase();
      tableRows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(searchTerm) ? "" : "none";
      });
    });
  })();
</script>

<?php
$conn->close();
include("../layout/footer.php");
?>
