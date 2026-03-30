<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Inventory Report");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$summary = array(
    "total_products" => 0,
    "active_products" => 0,
    "total_stock_units" => 0,
    "out_of_stock_variants" => 0,
);

$summary_result = $conn->query("
    SELECT
        COUNT(DISTINCT p.id) AS total_products,
        COALESCE(SUM(CASE WHEN p.is_active = 1 THEN 1 ELSE 0 END), 0) AS active_products,
        COALESCE(SUM(pv.quantity), 0) AS total_stock_units,
        COALESCE(SUM(CASE WHEN pv.availability = 'OUT_OF_STOCK' OR pv.quantity <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_variants
    FROM products p
    LEFT JOIN product_variant pv ON pv.product_id = p.id
");
if ($summary_result) {
    $summary_row = $summary_result->fetch_assoc();
    if ($summary_row) {
        $summary = $summary_row;
    }
}

$inventory_rows = array();
$inventory_result = $conn->query("
    SELECT
        p.product_code,
        p.product_name,
        c.name AS category_name,
        COALESCE(SUM(pv.quantity), 0) AS stock_units,
        SUM(CASE WHEN pv.availability = 'OUT_OF_STOCK' OR pv.quantity <= 0 THEN 1 ELSE 0 END) AS low_variants
    FROM products p
    INNER JOIN category c ON c.id = p.category_id
    LEFT JOIN product_variant pv ON pv.product_id = p.id
    GROUP BY p.id, p.product_code, p.product_name, c.name
    ORDER BY stock_units ASC, p.product_name ASC
    LIMIT 12
");
if ($inventory_result) {
    while ($row = $inventory_result->fetch_assoc()) {
        $inventory_rows[] = $row;
    }
}

admin_log_activity($conn, "VIEW", "Viewed inventory report");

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

  .report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .report-card,
  .report-panel {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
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
</style>

<div class="report-wrap">
  <h1 class="report-title">Inventory / Stock Report</h1>
  <p class="report-subtitle">A quick view of stock levels across your product catalog.</p>

  <div class="report-grid">
    <div class="report-card">
      <div class="report-label">Total Products</div>
      <div class="report-value"><?php echo (int)$summary["total_products"]; ?></div>
    </div>
    <div class="report-card">
      <div class="report-label">Active Products</div>
      <div class="report-value"><?php echo (int)$summary["active_products"]; ?></div>
    </div>
    <div class="report-card">
      <div class="report-label">Stock Units</div>
      <div class="report-value"><?php echo (int)$summary["total_stock_units"]; ?></div>
    </div>
    <div class="report-card">
      <div class="report-label">Out of Stock Variants</div>
      <div class="report-value"><?php echo (int)$summary["out_of_stock_variants"]; ?></div>
    </div>
  </div>

  <div class="report-panel">
    <div class="panel-title">Lowest Stock Products</div>
    <table class="report-table">
      <thead>
        <tr>
          <th>Product Code</th>
          <th>Product</th>
          <th>Category</th>
          <th>Stock Units</th>
          <th>Out of Stock Variants</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($inventory_rows)): ?>
          <?php foreach ($inventory_rows as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row["product_code"]); ?></td>
              <td><?php echo htmlspecialchars($row["product_name"]); ?></td>
              <td><?php echo htmlspecialchars($row["category_name"]); ?></td>
              <td><?php echo (int)$row["stock_units"]; ?></td>
              <td><?php echo (int)$row["low_variants"]; ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5">No inventory data available.</td>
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
