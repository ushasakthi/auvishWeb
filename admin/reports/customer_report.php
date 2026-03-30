<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Customer Report");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function customer_report_money($value)
{
    return "Rs. " . number_format((float)$value, 2);
}

function customer_report_valid_date($value)
{
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
}

$from_date = trim((string)($_GET["from_date"] ?? ""));
$to_date = trim((string)($_GET["to_date"] ?? ""));
$default_from_date = date("Y-m-01");
$default_to_date = date("Y-m-t");

if (!customer_report_valid_date($from_date)) {
    $from_date = $default_from_date;
}
if (!customer_report_valid_date($to_date)) {
    $to_date = $default_to_date;
}
if ($from_date !== "" && $to_date !== "" && $from_date > $to_date) {
    $swap_date = $from_date;
    $from_date = $to_date;
    $to_date = $swap_date;
}

$customer_filter_sql = "";
$customer_filter_types = "";
$customer_filter_values = array();

if ($from_date !== "") {
    $customer_filter_sql .= " AND DATE(c.created_at) >= ?";
    $customer_filter_types .= "s";
    $customer_filter_values[] = $from_date;
}
if ($to_date !== "") {
    $customer_filter_sql .= " AND DATE(c.created_at) <= ?";
    $customer_filter_types .= "s";
    $customer_filter_values[] = $to_date;
}

$order_filter_sql = "";
$order_filter_types = "";
$order_filter_values = array();

if ($from_date !== "") {
    $order_filter_sql .= " AND DATE(o.created_at) >= ?";
    $order_filter_types .= "s";
    $order_filter_values[] = $from_date;
}
if ($to_date !== "") {
    $order_filter_sql .= " AND DATE(o.created_at) <= ?";
    $order_filter_types .= "s";
    $order_filter_values[] = $to_date;
}

$summary = array(
    "total_customers" => 0,
    "active_customers" => 0,
    "customers_with_orders" => 0,
    "new_customers_in_range" => 0,
);

$summary_sql = "
    SELECT
        COUNT(*) AS total_customers,
        COALESCE(SUM(CASE WHEN c.is_active = 1 THEN 1 ELSE 0 END), 0) AS active_customers,
        COUNT(*) AS new_customers_in_range
    FROM customer c
    WHERE 1 = 1 {$customer_filter_sql}
";
$summary_stmt = $conn->prepare($summary_sql);
if ($summary_stmt) {
    if (!empty($customer_filter_values)) {
        $summary_stmt->bind_param($customer_filter_types, ...$customer_filter_values);
    }
    $summary_stmt->execute();
    $summary_result = $summary_stmt->get_result();
    $summary_row = $summary_result ? $summary_result->fetch_assoc() : null;
    if ($summary_row) {
        $summary = array_merge($summary, $summary_row);
    }
    $summary_stmt->close();
}

$customers_with_orders_sql = "
    SELECT COUNT(DISTINCT o.customer_id) AS customers_with_orders
    FROM orders o
    WHERE 1 = 1 {$order_filter_sql}
";
$customers_with_orders_stmt = $conn->prepare($customers_with_orders_sql);
if ($customers_with_orders_stmt) {
    if (!empty($order_filter_values)) {
        $customers_with_orders_stmt->bind_param($order_filter_types, ...$order_filter_values);
    }
    $customers_with_orders_stmt->execute();
    $customers_with_orders_result = $customers_with_orders_stmt->get_result();
    $orders_row = $customers_with_orders_result ? $customers_with_orders_result->fetch_assoc() : null;
    if ($orders_row) {
        $summary["customers_with_orders"] = $orders_row["customers_with_orders"];
    }
    $customers_with_orders_stmt->close();
}

$top_customers = array();
$top_customers_sql = "
    SELECT
        c.first_name,
        c.last_name,
        c.email,
        COUNT(o.order_id) AS total_orders,
        COALESCE(SUM(o.total_amount), 0) AS total_spend
    FROM customer c
    LEFT JOIN orders o ON o.customer_id = c.id {$order_filter_sql}
    WHERE 1 = 1 {$customer_filter_sql}
    GROUP BY c.id, c.first_name, c.last_name, c.email
    ORDER BY total_orders DESC, total_spend DESC, c.first_name ASC
    LIMIT 10
";
$top_customers_stmt = $conn->prepare($top_customers_sql);
if ($top_customers_stmt) {
    $combined_types = $order_filter_types . $customer_filter_types;
    $combined_values = array_merge($order_filter_values, $customer_filter_values);
    if (!empty($combined_values)) {
        $top_customers_stmt->bind_param($combined_types, ...$combined_values);
    }
    $top_customers_stmt->execute();
    $top_customers_result = $top_customers_stmt->get_result();
    while ($top_customers_result && ($row = $top_customers_result->fetch_assoc())) {
        $top_customers[] = $row;
    }
    $top_customers_stmt->close();
}

$log_suffix = "";
if ($from_date !== "" || $to_date !== "") {
    $log_suffix = " (from: " . ($from_date !== "" ? $from_date : "-") . ", to: " . ($to_date !== "" ? $to_date : "-") . ")";
}
admin_log_activity($conn, "VIEW", "Viewed customer report" . $log_suffix);

$chart_data = array(
    array(
        "label" => "Active Customers",
        "value" => (int)$summary["active_customers"],
        "color" => "#9f3d2a",
    ),
    array(
        "label" => "Customers With Orders",
        "value" => (int)$summary["customers_with_orders"],
        "color" => "#d07a43",
    ),
    array(
        "label" => "New In Selected Range",
        "value" => (int)$summary["new_customers_in_range"],
        "color" => "#f0b56b",
    ),
);

$chart_total = 0;
foreach ($chart_data as $segment) {
    $chart_total += (int)$segment["value"];
}

$chart_background = "conic-gradient(#ece3db 0deg 360deg)";
if ($chart_total > 0) {
    $chart_parts = array();
    $chart_offset = 0.0;
    foreach ($chart_data as $segment) {
        $segment_value = (int)$segment["value"];
        if ($segment_value <= 0) {
            continue;
        }
        $segment_angle = ($segment_value / $chart_total) * 360;
        $start_angle = round($chart_offset, 2);
        $end_angle = round($chart_offset + $segment_angle, 2);
        $chart_parts[] = $segment["color"] . " " . $start_angle . "deg " . $end_angle . "deg";
        $chart_offset += $segment_angle;
    }
    if (!empty($chart_parts)) {
        $chart_background = "conic-gradient(" . implode(", ", $chart_parts) . ")";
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

  .report-panel {
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .chart-layout {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 1.25rem;
    align-items: start;
    min-height: 280px;
  }

  .pie-chart-wrap {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100%;
  }

  .pie-chart {
    width: 248px;
    height: 248px;
    border-radius: 50%;
    background: var(--chart-bg, conic-gradient(#ece3db 0deg 360deg));
    position: relative;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.45);
  }

  .pie-chart::after {
    content: "";
    position: absolute;
    inset: 27%;
    background: #fffaf6;
    border-radius: 50%;
    box-shadow: 0 0 0 1px var(--line);
  }

  .pie-chart-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 1;
    text-align: center;
  }

  .pie-chart-total {
    font-size: 1.95rem;
    font-weight: 800;
    color: var(--brand);
    line-height: 1;
  }

  .pie-chart-caption {
    margin-top: 0.35rem;
    font-size: 0.72rem;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }

  .chart-legend {
    display: grid;
    gap: 0.35rem;
    width: 280px;
    max-width: 100%;
    justify-self: end;
    align-self: start;
    margin-top: 0.25rem;
  }

  .chart-legend-item {
    display: grid;
    grid-template-columns: auto 1fr auto;
    gap: 0.35rem;
    align-items: center;
    padding: 0.32rem 0.48rem;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fffaf6;
  }

  .chart-swatch {
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }

  .chart-legend-label {
    font-weight: 700;
    font-size: 0.62rem;
    color: #3f342d;
  }

  .chart-legend-value {
    font-weight: 800;
    font-size: 0.7rem;
    color: var(--brand);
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

  @media (max-width: 768px) {
    .chart-layout {
      grid-template-columns: 1fr;
      min-height: 0;
    }

    .chart-legend {
      justify-self: start;
      margin-top: 0;
    }
  }
</style>

<div class="report-wrap">
  <h1 class="report-title">Customer Report</h1>
  <p class="report-subtitle">Customer growth and spending snapshot.</p>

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
        <a class="reset-link" href="customer_report.php">Reset</a>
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
    <div class="panel-title">Customer Overview Chart</div>
    <div class="chart-layout">
      <div class="pie-chart-wrap">
        <div class="pie-chart" style="--chart-bg: <?php echo htmlspecialchars($chart_background); ?>;">
          <div class="pie-chart-center">
            <div class="pie-chart-total"><?php echo (int)$chart_total; ?></div>
            <div class="pie-chart-caption">Chart Total</div>
          </div>
        </div>
      </div>
      <div class="chart-legend">
        <?php foreach ($chart_data as $segment): ?>
          <div class="chart-legend-item">
            <span class="chart-swatch" style="background: <?php echo htmlspecialchars($segment["color"]); ?>;"></span>
            <span class="chart-legend-label"><?php echo htmlspecialchars($segment["label"]); ?></span>
            <span class="chart-legend-value"><?php echo (int)$segment["value"]; ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="report-panel">
    <div class="panel-title">Customers By Total Orders</div>
    <table class="report-table">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Email</th>
          <th>Total Orders</th>
          <th>Total Spend</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($top_customers)): ?>
          <?php foreach ($top_customers as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars(trim(($row["first_name"] ?? "") . " " . ($row["last_name"] ?? ""))); ?></td>
              <td><?php echo htmlspecialchars($row["email"]); ?></td>
              <td><?php echo (int)$row["total_orders"]; ?></td>
              <td><?php echo htmlspecialchars(customer_report_money($row["total_spend"])); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4">No customer data available for the selected date range.</td>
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
