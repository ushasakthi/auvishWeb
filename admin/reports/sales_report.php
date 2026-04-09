<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Sales Report");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function report_money($value)
{
    return "Rs. " . number_format((float)$value, 2);
}

function report_valid_date($value)
{
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
}

$from_date = trim((string)($_GET["from_date"] ?? ""));
$to_date = trim((string)($_GET["to_date"] ?? ""));
$default_from_date = date("Y-m-01");
$default_to_date = date("Y-m-t");

if (!report_valid_date($from_date)) {
    $from_date = $default_from_date;
}
if (!report_valid_date($to_date)) {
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

$summary = array(
    "total_sales" => 0,
    "paid_sales" => 0,
    "delivered_orders" => 0,
    "avg_order_value" => 0,
);

$summary_sql = "
    SELECT
        COALESCE(SUM(o.total_amount - COALESCE(r.refunded_amount, 0)), 0) AS total_sales,
        COALESCE(SUM(CASE WHEN p.payment_status = 'SUCCESS' THEN p.paid_amount ELSE 0 END), 0) - COALESCE(SUM(COALESCE(r.refunded_amount, 0)), 0) AS paid_sales,
        COALESCE(SUM(CASE WHEN o.order_status = 'DELIVERED' THEN 1 ELSE 0 END), 0) AS delivered_orders,
        COALESCE(AVG(o.total_amount - COALESCE(r.refunded_amount, 0)), 0) AS avg_order_value
    FROM orders o
    LEFT JOIN payment p
        ON p.order_id = o.order_id
        AND p.return_request_id IS NULL
    LEFT JOIN (
        SELECT
            oi.order_id,
            SUM(CASE WHEN rr.status = 'REFUNDED' THEN oi.line_total ELSE 0 END) AS refunded_amount
        FROM return_request rr
        INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
        GROUP BY oi.order_id
    ) r ON r.order_id = o.order_id
    WHERE 1 = 1 {$filter_sql}
";
$summary_stmt = $conn->prepare($summary_sql);
if ($summary_stmt) {
    if (!empty($filter_values)) {
        $summary_stmt->bind_param($filter_types, ...$filter_values);
    }
    $summary_stmt->execute();
    $summary_result = $summary_stmt->get_result();
    $summary_row = $summary_result ? $summary_result->fetch_assoc() : null;
    if ($summary_row) {
        $summary = $summary_row;
    }
    $summary_stmt->close();
}

$top_products = array();
$top_products_sql = "
    SELECT
        p.product_name,
        SUM(
            CASE WHEN COALESCE(rr.refunded_quantity, 0) >= oi.quantity
            THEN 0
            ELSE oi.quantity - COALESCE(rr.refunded_quantity, 0)
            END
        ) AS units_sold,
        COALESCE(SUM(oi.line_total - COALESCE(rr.refunded_amount, 0)), 0) AS revenue
    FROM order_item oi
    INNER JOIN products p ON p.id = oi.product_id
    INNER JOIN orders o ON o.order_id = oi.order_id
    LEFT JOIN (
        SELECT
            rr.order_item_id,
            SUM(CASE WHEN rr.status = 'REFUNDED' THEN oi.quantity ELSE 0 END) AS refunded_quantity,
            SUM(CASE WHEN rr.status = 'REFUNDED' THEN oi.line_total ELSE 0 END) AS refunded_amount
        FROM return_request rr
        INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
        GROUP BY rr.order_item_id
    ) rr ON rr.order_item_id = oi.order_item_id
    WHERE o.order_status <> 'CANCELLED' {$filter_sql}
    GROUP BY p.id, p.product_name
    ORDER BY revenue DESC, units_sold DESC
    LIMIT 5
";
$top_products_stmt = $conn->prepare($top_products_sql);
if ($top_products_stmt) {
    if (!empty($filter_values)) {
        $top_products_stmt->bind_param($filter_types, ...$filter_values);
    }
    $top_products_stmt->execute();
    $top_products_result = $top_products_stmt->get_result();
    while ($top_products_result && ($row = $top_products_result->fetch_assoc())) {
        $top_products[] = $row;
    }
    $top_products_stmt->close();
}

$log_suffix = "";
if ($from_date !== "" || $to_date !== "") {
    $log_suffix = " (from: " . ($from_date !== "" ? $from_date : "-") . ", to: " . ($to_date !== "" ? $to_date : "-") . ")";
}
admin_log_activity($conn, "VIEW", "Viewed sales report" . $log_suffix);

$sales_chart_data = array(
    array(
        "label" => "Total Sales",
        "value" => (float)$summary["total_sales"],
        "color" => "#9f3d2a",
    ),
    array(
        "label" => "Paid Sales",
        "value" => (float)$summary["paid_sales"],
        "color" => "#c95d2a",
    ),
    array(
        "label" => "Average Order Value",
        "value" => (float)$summary["avg_order_value"],
        "color" => "#e28d47",
    ),
);

$sales_chart_max = 0.0;
foreach ($sales_chart_data as $metric) {
    if ((float)$metric["value"] > $sales_chart_max) {
        $sales_chart_max = (float)$metric["value"];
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
  .report-card,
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

  .report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .report-card {
    padding: 1rem;
  }

  .report-label {
    color: var(--muted);
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .report-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--brand);
    margin-top: 0.35rem;
  }

  .report-panel {
    padding: 1.1rem;
    margin-bottom: 1rem;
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

  .sales-chart-panel {
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .sales-chart-list {
    display: grid;
    gap: 0.95rem;
  }

  .sales-chart-row {
    display: grid;
    grid-template-columns: 170px minmax(0, 1fr) 130px;
    gap: 0.8rem;
    align-items: center;
  }

  .sales-chart-label {
    font-size: 0.9rem;
    font-weight: 700;
    color: #3f342d;
  }

  .sales-chart-track {
    width: 100%;
    height: 14px;
    border-radius: 999px;
    background: #f2e4da;
    overflow: hidden;
  }

  .sales-chart-fill {
    height: 100%;
    border-radius: 999px;
    min-width: 6px;
  }

  .sales-chart-value {
    text-align: right;
    font-weight: 800;
    color: var(--brand);
    font-size: 0.92rem;
  }

  @media (max-width: 860px) {
    .sales-chart-row {
      grid-template-columns: 1fr;
      gap: 0.45rem;
    }

    .sales-chart-value {
      text-align: left;
    }
  }
</style>

<div class="report-wrap">
  <h1 class="report-title">Sales Report</h1>
  <p class="report-subtitle">Quick sales performance overview from your order and payment data.</p>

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
        <a class="reset-link" href="sales_report.php">Reset</a>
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

  <div class="report-panel sales-chart-panel">
    <div class="panel-title">Sales Value Chart</div>
    <div class="sales-chart-list">
      <?php foreach ($sales_chart_data as $metric): ?>
        <?php
          $metric_value = (float)$metric["value"];
          $metric_width = $sales_chart_max > 0 ? max(6, ($metric_value / $sales_chart_max) * 100) : 0;
        ?>
        <div class="sales-chart-row">
          <div class="sales-chart-label"><?php echo htmlspecialchars($metric["label"]); ?></div>
          <div class="sales-chart-track">
            <div class="sales-chart-fill" style="width: <?php echo htmlspecialchars(number_format($metric_width, 2, '.', '')); ?>%; background: <?php echo htmlspecialchars($metric["color"]); ?>;"></div>
          </div>
          <div class="sales-chart-value"><?php echo htmlspecialchars(report_money($metric_value)); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="report-panel">
    <div class="panel-title">Top Selling Products</div>
    <table class="report-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Units Sold</th>
          <th>Revenue</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($top_products)): ?>
          <?php foreach ($top_products as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row["product_name"]); ?></td>
              <td><?php echo (int)$row["units_sold"]; ?></td>
              <td><?php echo htmlspecialchars(report_money($row["revenue"])); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="3">No product sales found for the selected date range.</td>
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
