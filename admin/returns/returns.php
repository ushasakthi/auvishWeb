<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Return Request Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$returns_result = $conn->query(
    "SELECT
        rr.id,
        rr.type,
        rr.status,
        rr.requested_at,
        rr.reason,
        o.order_code,
        oi.order_item_id,
        p.product_name,
        c.first_name,
        c.last_name,
        c.email
     FROM return_request rr
     INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
     INNER JOIN orders o ON o.order_id = oi.order_id
     INNER JOIN products p ON p.id = oi.product_id
     INNER JOIN customer c ON c.id = rr.customer_id
     ORDER BY rr.id DESC"
);

admin_log_activity($conn, "VIEW", "Viewed return request summary");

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
    );

    return $map[$status] ?? "status-requested";
}

include("../layout/header.php");
?>

<style>
  .return-wrap {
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

  .return-table {
    width: 100%;
    border-collapse: collapse;
  }

  .return-table th,
  .return-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
    vertical-align: middle;
  }

  .return-table th {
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

<section class="return-wrap">
  <h1 class="page-title">Return <span>Requests</span></h1>

  <div class="table-toolbar">
    <div class="table-search">
      <input
        type="search"
        id="returnTableSearch"
        class="table-search-input"
        placeholder="Search summary table..."
        aria-label="Search returns summary table"
      >
    </div>
  </div>

  <div class="card-box">
    <table class="return-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Order</th>
          <th>Customer</th>
          <th>Product</th>
          <th>Type</th>
          <th>Status</th>
          <th>Requested</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($returns_result && $returns_result->num_rows > 0): ?>
        <?php while ($request = $returns_result->fetch_assoc()): ?>
          <tr data-search-row>
            <td><?php echo (int)$request["id"]; ?></td>
            <td><?php echo htmlspecialchars($request["order_code"]); ?></td>
            <td>
              <strong><?php echo htmlspecialchars(trim(($request["first_name"] ?? "") . " " . ($request["last_name"] ?? ""))); ?></strong><br>
              <small><?php echo htmlspecialchars($request["email"] ?? ""); ?></small>
            </td>
            <td><?php echo htmlspecialchars($request["product_name"]); ?></td>
            <td><?php echo htmlspecialchars($request["type"]); ?></td>
            <td>
              <span class="status-pill <?php echo admin_return_status_class($request["status"]); ?>">
                <?php echo htmlspecialchars($request["status"]); ?>
              </span>
            </td>
            <td><?php echo htmlspecialchars($request["requested_at"]); ?></td>
            <td>
              <?php if (admin_has_permission("View Return Request")): ?>
                <a class="action-link" href="view_return_request.php?id=<?php echo (int)$request["id"]; ?>">View</a>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="8">No return requests found.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("returnTableSearch");
    const tableRows = document.querySelectorAll(".return-table tbody tr[data-search-row]");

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
