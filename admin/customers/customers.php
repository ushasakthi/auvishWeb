<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/../auth/mailhog_mailer.php";
require_once __DIR__ . "/../../shared/account_verification.php";
require_once __DIR__ . "/../../shared/csrf.php";
admin_require_permission("View Customer Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "enabled") {
        $success_message = "Customer account enabled successfully.";
    } elseif ($_GET["success"] === "disabled") {
        $success_message = "Customer account disabled successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "toggle_failed") {
        $error_message = "Failed to update customer account status.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_id"], $_POST["state"])) {
    if (!csrf_is_valid($_POST["csrf_token"] ?? null)) {
        header("Location: customers.php?error=toggle_failed");
        exit;
    }

    $toggle_id = (int)($_POST["toggle_id"] ?? 0);
    $state = (int)($_POST["state"] ?? 0) === 1 ? 1 : 0;
    $toggle_permission = $state === 1 ? "Active Customer" : "Disable Customer";

    if (!admin_has_permission($toggle_permission)) {
        header("Location: customers.php?error=no_permission");
        exit;
    }

    if ($toggle_id > 0) {
        $before_customer = null;
        $before_stmt = $conn->prepare(
            "SELECT id, first_name, last_name, email, is_active, failed_login_attempts
             FROM customer
             WHERE id = ?
             LIMIT 1"
        );
        if ($before_stmt) {
            $before_stmt->bind_param("i", $toggle_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_customer = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        if ($before_customer) {
            $toggle_stmt = $conn->prepare("UPDATE customer SET is_active = ?, failed_login_attempts = ? WHERE id = ?");
            if ($toggle_stmt) {
                $failed_login_attempts = $state === 1 ? 0 : (int)($before_customer["failed_login_attempts"] ?? 0);
                $toggle_stmt->bind_param("iii", $state, $failed_login_attempts, $toggle_id);
                if ($toggle_stmt->execute()) {
                    $toggle_stmt->close();
                    $full_name = trim(($before_customer["first_name"] ?? "") . " " . ($before_customer["last_name"] ?? ""));
                    $from_text = (int)$before_customer["is_active"] === 1 ? "Active" : "Disabled";
                    $to_text = $state === 1 ? "Active" : "Disabled";
                    admin_log_activity(
                        $conn,
                        "UPDATE",
                        "Changed customer #{$toggle_id} (" . ($full_name !== "" ? $full_name : "-") . ", " . ($before_customer["email"] ?? "-") . ") status: {$from_text} -> {$to_text}"
                    );
                    $result_key = $state === 1 ? "enabled" : "disabled";
                    header("Location: customers.php?success={$result_key}");
                    exit;
                }
                $toggle_stmt->close();
            }
        }
    }

    header("Location: customers.php?error=toggle_failed");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["resend_verification_id"])) {
    if (!csrf_is_valid($_POST["csrf_token"] ?? null)) {
        $error_message = "Security validation failed. Please try again.";
    }

    $customer_id = (int) ($_POST["resend_verification_id"] ?? 0);

    if ($error_message === "" && !admin_has_permission("Send Customer Verification Email")) {
        $error_message = "You do not have permission for this action.";
    } elseif ($customer_id <= 0) {
        $error_message = "Invalid customer selected.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, email, first_name, last_name, is_active, email_verified_at
             FROM customer
             WHERE id = ?
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("i", $customer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $customer = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if (!$customer) {
                $error_message = "Customer not found.";
            } elseif ((int) ($customer["is_active"] ?? 0) !== 1) {
                $error_message = "Verification email can only be sent to active customers.";
            } elseif (!empty($customer["email_verified_at"])) {
                $error_message = "This customer has already verified their email.";
            } else {
                $payload = refresh_email_verification_token($conn, 'customer', (int) $customer["id"]);
                if ($payload) {
                    $verification_link = build_auth_absolute_url('/auvishWeb/customer/auth/verify_email.php?token=' . urlencode($payload['plain_token']));
                    $mail_sent = mailhog_send_customer_verification_email(
                        $customer["email"],
                        trim((string) ($customer["first_name"] ?? "") . " " . (string) ($customer["last_name"] ?? "")),
                        $verification_link
                    );

                    if ($mail_sent) {
                        $success_message = "Verification email sent successfully.";
                        admin_log_activity($conn, "UPDATE", "Resent verification email to customer #{$customer_id} ({$customer["email"]})");
                    } else {
                        $error_message = "Verification email could not be sent to MailHog.";
                    }
                } else {
                    $error_message = "Failed to refresh verification token.";
                }
            }
        } else {
            $error_message = "Failed to prepare verification lookup query.";
        }
    }
}

$customers_result = $conn->query(
    "SELECT
        c.id,
        c.first_name,
        c.last_name,
        c.email,
        c.phone,
        c.city,
        c.country,
        c.is_active,
        c.email_verified_at,
        c.created_at,
        COUNT(DISTINCT o.order_id) AS order_count,
        COALESCE(SUM(CASE WHEN pay.return_request_id IS NULL AND pay.payment_status = 'SUCCESS' THEN pay.paid_amount ELSE 0 END), 0) AS total_paid
     FROM customer c
     LEFT JOIN orders o ON o.customer_id = c.id
     LEFT JOIN payment pay ON pay.order_id = o.order_id
     GROUP BY c.id, c.first_name, c.last_name, c.email, c.phone, c.city, c.country, c.is_active, c.email_verified_at, c.created_at
     ORDER BY c.id DESC"
);

admin_log_activity($conn, "VIEW", "Viewed customer summary");

include("../layout/header.php");
?>

<style>
  .customer-wrap { max-width: 1180px; margin: 1rem auto 0; }
  .page-title { font-family: "Prata", serif; color: var(--ink); font-size: clamp(1.45rem, 2.6vw, 2rem); margin-bottom: 0.85rem; text-align: center; }
  .page-title span { color: var(--brand); }
  .message-box { border-radius: 12px; padding: 0.7rem 0.8rem; margin-bottom: 0.85rem; font-weight: 700; border: 1px solid var(--line); background: #fff; text-align: center; }
  .success-message { color: #1f7a46; }
  .error-message { color: #a63232; }
  .card-box { background: var(--card); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow); padding: 1.1rem; overflow: auto; }
  .table-toolbar { display: flex; justify-content: flex-end; align-items: center; margin-bottom: 0.8rem; }
  .table-search { width: min(100%, 320px); }
  .table-search-input { width: 100%; border: 1px solid var(--line); border-radius: 10px; padding: 0.68rem 0.8rem; font-size: 0.92rem; color: var(--ink); background: #fff; outline: none; }
  .table-search-input:focus { border-color: #c8a27a; box-shadow: 0 0 0 3px rgba(200, 162, 122, 0.16); }
  .customer-table { width: 100%; min-width: 1080px; border-collapse: collapse; }
  .customer-table th, .customer-table td { padding: 0.8rem 0.75rem; text-align: left; border-bottom: 1px solid var(--line); font-size: 0.92rem; vertical-align: top; }
  .customer-table th { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); background: #fbf7f2; }
  .status-pill { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.76rem; font-weight: 800; }
  .status-active { color: #1f7a46; background: #e8f8ef; }
  .status-disabled { color: #a63232; background: #fdeaea; }
  .sub-text { color: var(--muted); font-size: 0.88rem; }
  .action-link { color: var(--brand); font-weight: 700; text-decoration: none; margin-right: 0.65rem; white-space: nowrap; }
  .action-link:hover { text-decoration: underline; }
  .action-form { display: inline; margin: 0; }
  .action-button { border: 0; background: none; color: var(--brand); font-weight: 700; text-decoration: none; margin-right: 0.65rem; white-space: nowrap; cursor: pointer; padding: 0; font: inherit; }
  .action-button:hover { text-decoration: underline; }
  .empty-state { text-align: center; padding: 1rem; color: var(--muted); font-weight: 700; }
</style>

<section class="customer-wrap">
  <h1 class="page-title">Customer <span>Summary</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="table-toolbar">
    <div class="table-search">
      <input
        type="search"
        id="customerTableSearch"
        class="table-search-input"
        placeholder="Search summary table..."
        aria-label="Search customers summary table"
      >
    </div>
  </div>

  <div class="card-box">
    <table class="customer-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Customer</th>
          <th>Contact</th>
          <th>Location</th>
          <th>Orders</th>
          <th>Total Paid</th>
          <th>Status</th>
          <th>Email Verification</th>
          <th>Joined</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($customers_result && $customers_result->num_rows > 0): ?>
        <?php while ($customer = $customers_result->fetch_assoc()): ?>
          <?php
            $full_name = trim(($customer["first_name"] ?? "") . " " . ($customer["last_name"] ?? ""));
            $is_active = (int)$customer["is_active"] === 1;
            $status_text = $is_active ? "Active" : "Disabled";
            $status_class = $is_active ? "status-active" : "status-disabled";
            $toggle_state = $is_active ? 0 : 1;
            $toggle_text = $is_active ? "Disable" : "Enable";
            $location_text = trim(($customer["city"] ?? "") . (trim((string)($customer["country"] ?? "")) !== "" ? ", " . $customer["country"] : ""));
            $verification_text = !empty($customer["email_verified_at"]) ? "Verified" : "Pending";
            $can_resend_verification = $is_active && empty($customer["email_verified_at"]);
          ?>
          <tr data-search-row>
            <td><?php echo (int)$customer["id"]; ?></td>
            <td><strong><?php echo htmlspecialchars($full_name !== "" ? $full_name : "-"); ?></strong><br><span class="sub-text"><?php echo htmlspecialchars($customer["email"] ?? "-"); ?></span></td>
            <td><?php echo htmlspecialchars(($customer["phone"] ?? "") !== "" ? $customer["phone"] : "-"); ?></td>
            <td><?php echo htmlspecialchars($location_text !== "" ? $location_text : "-"); ?></td>
            <td><?php echo (int)$customer["order_count"]; ?></td>
            <td>LKR <?php echo htmlspecialchars(number_format((float)$customer["total_paid"], 2)); ?></td>
            <td><span class="status-pill <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
            <td><?php echo htmlspecialchars($verification_text); ?></td>
            <td><?php echo htmlspecialchars($customer["created_at"] ?? "-"); ?></td>
            <td>
              <?php if (admin_has_permission("View Customer")): ?>
                <a class="action-link" href="view_customer.php?id=<?php echo (int)$customer["id"]; ?>">View</a>
              <?php endif; ?>
              <?php if (($toggle_state === 0 && admin_has_permission("Disable Customer")) || ($toggle_state === 1 && admin_has_permission("Active Customer"))): ?>
                <form class="action-form" method="POST">
                  <?php echo csrf_input(); ?>
                  <input type="hidden" name="toggle_id" value="<?php echo (int)$customer["id"]; ?>">
                  <input type="hidden" name="state" value="<?php echo $toggle_state; ?>">
                  <button class="action-button" type="submit"><?php echo $toggle_text; ?></button>
                </form>
              <?php endif; ?>
              <?php if ($can_resend_verification && admin_has_permission("Send Customer Verification Email")): ?>
                <form class="action-form" method="POST">
                  <?php echo csrf_input(); ?>
                  <input type="hidden" name="resend_verification_id" value="<?php echo (int)$customer["id"]; ?>">
                  <button class="action-button" type="submit">Send Verification</button>
                </form>
              <?php endif; ?>
              <?php if (!admin_has_permission("View Customer") && !(($toggle_state === 0 && admin_has_permission("Disable Customer")) || ($toggle_state === 1 && admin_has_permission("Active Customer"))) && !($can_resend_verification && admin_has_permission("Send Customer Verification Email"))): ?>-<?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td class="empty-state" colspan="10">No customers found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("customerTableSearch");
    const tableRows = document.querySelectorAll(".customer-table tbody tr[data-search-row]");

    if (!searchInput || !tableRows.length) {
      return;
    }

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
