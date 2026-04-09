<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Order Report");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function order_report_money($value)
{
    return "Rs. " . number_format((float)$value, 2);
}

function order_report_valid_date($value)
{
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
}

$from_date = trim((string)($_GET["from_date"] ?? ""));
$to_date = trim((string)($_GET["to_date"] ?? ""));
$default_from_date = date("Y-m-01");
$default_to_date = date("Y-m-t");

if (!order_report_valid_date($from_date)) {
    $from_date = $default_from_date;
}
if (!order_report_valid_date($to_date)) {
    $to_date = $default_to_date;
}
if ($from_date !== "" && $to_date !== "" && $from_date > $to_date) {
    $swap_date = $from_date;
    $from_date = $to_date;
    $to_date = $swap_date;
}

$filter_sql = "";
$filter_types = "";
$filter_values = array();

if ($from_date !== "") {
    $filter_sql .= " AND DATE(o.created_at) >= ?";
    $filter_types .= "s";
    $filter_values[] = $from_date;
}
if ($to_date !== "") {
    $filter_sql .= " AND DATE(o.created_at) <= ?";
    $filter_types .= "s";
    $filter_values[] = $to_date;
}

$status_rows = array();
$status_sql = "
    SELECT
        o.order_status,
        COUNT(*) AS total_orders,
        COALESCE(SUM(o.total_amount - COALESCE(r.refunded_amount, 0)), 0) AS total_value
    FROM orders o
    LEFT JOIN (
        SELECT
            oi.order_id,
            SUM(CASE WHEN rr.status = 'REFUNDED' THEN oi.line_total ELSE 0 END) AS refunded_amount
        FROM return_request rr
        INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
        GROUP BY oi.order_id
    ) r ON r.order_id = o.order_id
    WHERE 1 = 1 {$filter_sql}
    GROUP BY o.order_status
    HAVING total_value > 0
    ORDER BY total_orders DESC, o.order_status ASC
";
$status_stmt = $conn->prepare($status_sql);
if ($status_stmt) {
    if (!empty($filter_values)) {
        $status_stmt->bind_param($filter_types, ...$filter_values);
    }
    $status_stmt->execute();
    $status_result = $status_stmt->get_result();
    while ($status_result && ($row = $status_result->fetch_assoc())) {
        $status_rows[] = $row;
    }
    $status_stmt->close();
}

$recent_orders = array();
$recent_orders_sql = "
    SELECT
        o.order_code,
        CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
        o.order_status,
        o.total_amount - COALESCE(r.refunded_amount, 0) AS total_amount,
        o.created_at
    FROM orders o
    INNER JOIN customer c ON c.id = o.customer_id
    LEFT JOIN (
        SELECT
            oi.order_id,
            SUM(CASE WHEN rr.status = 'REFUNDED' THEN oi.line_total ELSE 0 END) AS refunded_amount
        FROM return_request rr
        INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
        GROUP BY oi.order_id
    ) r ON r.order_id = o.order_id
    WHERE 1 = 1 {$filter_sql}
      AND (o.total_amount - COALESCE(r.refunded_amount, 0)) > 0
    ORDER BY o.order_id DESC
    LIMIT 10
";
$recent_orders_stmt = $conn->prepare($recent_orders_sql);
if ($recent_orders_stmt) {
    if (!empty($filter_values)) {
        $recent_orders_stmt->bind_param($filter_types, ...$filter_values);
    }
    $recent_orders_stmt->execute();
    $recent_orders_result = $recent_orders_stmt->get_result();
    while ($recent_orders_result && ($row = $recent_orders_result->fetch_assoc())) {
        $recent_orders[] = $row;
    }
    $recent_orders_stmt->close();
}

$log_suffix = "";
if ($from_date !== "" || $to_date !== "") {
    $log_suffix = " (from: " . ($from_date !== "" ? $from_date : "-") . ", to: " . ($to_date !== "" ? $to_date : "-") . ")";
}
admin_log_activity($conn, "VIEW", "Viewed order report" . $log_suffix);

$status_chart_max = 0.0;
foreach ($status_rows as $status_row) {
    if ((float)$status_row["total_value"] > $status_chart_max) {
        $status_chart_max = (float)$status_row["total_value"];
    }
}

include("../layout/header.php");
?>

<style>
  .report-wrap {
    max-width: 1180px;
    margin: 1rem auto 0;
  }

  .report-title {
    font-family: "Prata", serif;
    font-size: clamp(1.5rem, 2.6vw, 2rem);
    margin-bottom: 0.4rem;
    color: var(--ink);
  }

  .report-subtitle {
    color: var(--muted);
    margin-bottom: 1rem;
  }

  .report-filter,
  .report-panel {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
  }

  .report-filter {
    padding: 1rem;
    margin-bottom: 1rem;
  }

  .filter-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.85rem;
    align-items: end;
  }

  .filter-field label {
    display: block;
    margin-bottom: 0.35rem;
    font-size: 0.85rem;
    font-weight: 700;
    color: #3f342d;
  }

  .filter-field input {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    font-family: inherit;
  }

  .filter-actions {
    display: flex;
    gap: 0.65rem;
    flex-wrap: wrap;
  }

  .filter-btn,
  .reset-link {
    border-radius: 10px;
    padding: 0.62rem 0.95rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .filter-btn {
    border: 0;
    background: var(--brand);
    color: #fff;
    cursor: pointer;
  }

  .reset-link {
    border: 1px solid var(--line);
    color: var(--ink);
    background: #fff;
  }

  .filter-note {
    margin-top: 0.75rem;
    color: var(--muted);
    font-size: 0.88rem;
  }

  .report-panel {
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .status-chart-list {
    display: grid;
    gap: 0.9rem;
  }

  .status-chart-row {
    display: grid;
    grid-template-columns: 140px 90px minmax(0, 1fr) 130px;
    gap: 0.8rem;
    align-items: center;
  }

  .status-chart-label {
    font-size: 0.9rem;
    font-weight: 800;
    color: #3f342d;
  }

  .status-chart-count {
    font-size: 0.86rem;
    color: var(--muted);
    font-weight: 700;
  }

  .status-chart-track {
    width: 100%;
    height: 14px;
    border-radius: 999px;
    background: #f2e4da;
    overflow: hidden;
  }

  .status-chart-fill {
    height: 100%;
    border-radius: 999px;
    min-width: 6px;
    background: linear-gradient(90deg, #9f3d2a 0%, #d5793e 100%);
  }

  .status-chart-value {
    text-align: right;
    font-weight: 800;
    color: var(--brand);
    font-size: 0.92rem;
  }

  .panel-title {
    font-size: 1.05rem;
    font-weight: 800;
    margin-bottom: 0.9rem;
  }

  .report-table {
    width: 100%;
    border-collapse: collapse;
  }

  .report-table th,
  .report-table td {
    padding: 0.8rem 0.65rem;
    border-bottom: 1px solid var(--line);
    text-align: left;
  }

  .report-table th {
    color: var(--muted);
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }

  .report-table tr:last-child td {
    border-bottom: none;
  }

  @media (max-width: 860px) {
    .status-chart-row {
      grid-template-columns: 1fr;
      gap: 0.4rem;
    }

    .status-chart-value {
      text-align: left;
    }
  }
</style>

<div class="report-wrap">
  <h1 class="report-title">Order Report</h1>
  <p class="report-subtitle">Order status breakdown and the latest order activity.</p>

  <div class="report-filter">
    <form class="filter-form" method="GET">
      <div class="filter-field">
        <label for="from_date">From Date</label>
        <input type="date" id="from_date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
      </div>
      <div class="filter-field">
        <label for="to_date">To Date</label>
        <input type="date" id="to_date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
      </div>
      <div class="filter-actions">
        <button class="filter-btn" type="submit">Apply Filter</button>
        <a class="reset-link" href="order_report.php">Reset</a>
      </div>
    </form>
    <div class="filter-note">
      Showing results
      <?php if ($from_date !== "" || $to_date !== ""): ?>
        from <?php echo htmlspecialchars($from_date); ?> to <?php echo htmlspecialchars($to_date); ?>.
      <?php else: ?>
        for all dates.
      <?php endif; ?>
    </div>
  </div>

  <div class="report-panel">
    <div class="panel-title">Orders by Status</div>
    <?php if (!empty($status_rows)): ?>
      <div class="status-chart-list">
        <?php foreach ($status_rows as $row): ?>
          <?php
            $status_value = (float)$row["total_value"];
            $status_width = $status_chart_max > 0 ? max(6, ($status_value / $status_chart_max) * 100) : 0;
          ?>
          <div class="status-chart-row">
            <div class="status-chart-label"><?php echo htmlspecialchars($row["order_status"]); ?></div>
            <div class="status-chart-count"><?php echo (int)$row["total_orders"]; ?> orders</div>
            <div class="status-chart-track">
              <div class="status-chart-fill" style="width: <?php echo htmlspecialchars(number_format($status_width, 2, '.', '')); ?>%;"></div>
            </div>
            <div class="status-chart-value"><?php echo htmlspecialchars(order_report_money($status_value)); ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="filter-note">No order data available for the selected date range.</div>
    <?php endif; ?>
  </div>

  <div class="report-panel">
    <div class="panel-title">Recent Orders</div>
    <table class="report-table">
      <thead>
        <tr>
          <th>Order Code</th>
          <th>Customer</th>
          <th>Status</th>
          <th>Total</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($recent_orders)): ?>
          <?php foreach ($recent_orders as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row["order_code"]); ?></td>
              <td><?php echo htmlspecialchars(trim((string)$row["customer_name"])); ?></td>
              <td><?php echo htmlspecialchars($row["order_status"]); ?></td>
              <td><?php echo htmlspecialchars(order_report_money($row["total_amount"])); ?></td>
              <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5">No orders found for the selected date range.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$conn->close();
include("../layout/footer.php");
?>
