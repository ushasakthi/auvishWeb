<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Order Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$orders_result = $conn->query(
    "SELECT
        o.order_id,
        o.order_code,
        o.order_status,
        o.total_amount,
        o.created_at,
        c.first_name,
        c.last_name,
        c.email,
        p.payment_status,
        p.method
     FROM orders o
     INNER JOIN customer c ON c.id = o.customer_id
     LEFT JOIN payment p ON p.order_id = o.order_id
        AND p.return_request_id IS NULL
     ORDER BY o.order_id DESC"
);

admin_log_activity($conn, "VIEW", "Viewed order summary");

include("../layout/header.php");
?>

<style>
  .order-wrap {
    max-width: 1180px;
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

  .card-box {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .table-toolbar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-bottom: 0.8rem;
  }

  .table-search {
    width: min(100%, 320px);
  }

  .table-search-input {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.68rem 0.8rem;
    font-size: 0.92rem;
    color: var(--ink);
    background: #fff;
    outline: none;
  }

  .table-search-input:focus {
    border-color: #c8a27a;
    box-shadow: 0 0 0 3px rgba(200, 162, 122, 0.16);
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
    vertical-align: middle;
  }

  .order-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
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

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .empty-state {
    text-align: center;
    padding: 1rem;
    color: var(--muted);
    font-weight: 700;
  }
</style>

<?php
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
?>

<section class="order-wrap">
  <h1 class="page-title">Order <span>Management</span></h1>

  <div class="table-toolbar">
    <div class="table-search">
      <input
        type="search"
        id="orderTableSearch"
        class="table-search-input"
        placeholder="Search summary table..."
        aria-label="Search orders summary table"
      >
    </div>
  </div>

  <div class="card-box">
    <table class="order-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Order</th>
          <th>Customer</th>
          <th>Total</th>
          <th>Payment</th>
          <th>Order Status</th>
          <th>Placed On</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($orders_result && $orders_result->num_rows > 0): ?>
        <?php while ($order = $orders_result->fetch_assoc()): ?>
          <?php
            $customer_name = trim(($order["first_name"] ?? "") . " " . ($order["last_name"] ?? ""));
            $payment_status = strtoupper((string)($order["payment_status"] ?? "PENDING"));
            $order_status = strtoupper((string)($order["order_status"] ?? "PROCESSING"));
          ?>
          <tr data-search-row>
            <td><?php echo (int)$order["order_id"]; ?></td>
            <td>
              <strong><?php echo htmlspecialchars($order["order_code"]); ?></strong><br>
              <small><?php echo htmlspecialchars((string)$order["method"] !== "" ? $order["method"] : "N/A"); ?></small>
            </td>
            <td>
              <strong><?php echo htmlspecialchars($customer_name !== "" ? $customer_name : "Unknown Customer"); ?></strong><br>
              <small><?php echo htmlspecialchars($order["email"] ?? ""); ?></small>
            </td>
            <td>LKR <?php echo htmlspecialchars(number_format((float)$order["total_amount"], 2)); ?></td>
            <td>
              <span class="status-pill <?php echo admin_order_status_class($payment_status); ?>">
                <?php echo htmlspecialchars($payment_status); ?>
              </span>
            </td>
            <td>
              <span class="status-pill <?php echo admin_order_status_class($order_status); ?>">
                <?php echo htmlspecialchars($order_status); ?>
              </span>
            </td>
            <td><?php echo htmlspecialchars($order["created_at"]); ?></td>
            <td>
              <?php if (admin_has_permission("View Order")): ?>
                <a class="action-link" href="view_order.php?id=<?php echo (int)$order["order_id"]; ?>">View</a>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="8">No orders found.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("orderTableSearch");
    const tableRows = document.querySelectorAll(".order-table tbody tr[data-search-row]");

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
