<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Product");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT p.*, b.name AS brand_name, c.name AS category_name
     FROM products p
     INNER JOIN brand b ON b.id = p.brand_id
     INNER JOIN category c ON c.id = p.category_id
     WHERE p.id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$product) {
    header("Location: products.php");
    exit;
}

$variants = array();
$variant_stmt = $conn->prepare(
    "SELECT size, color, quantity, availability
     FROM product_variant
     WHERE product_id = ?
     ORDER BY id ASC"
);
if ($variant_stmt) {
    $variant_stmt->bind_param("i", $id);
    $variant_stmt->execute();
    $variant_result = $variant_stmt->get_result();
    while ($variant_row = $variant_result->fetch_assoc()) {
        $variants[] = $variant_row;
    }
    $variant_stmt->close();
}

admin_log_activity($conn, "VIEW", "Viewed product #{$id} (" . ($product["product_name"] ?? "-") . ")");

include("../layout/header.php");
?>

<style>
  .product-view-wrap {
    max-width: 920px;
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

  .detail-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
  }

  .detail-grid {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 1.2rem;
    align-items: start;
  }

  .thumb {
    width: 100%;
    max-width: 220px;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border-radius: 16px;
    border: 1px solid var(--line);
    background: #f6f2ed;
  }

  .placeholder {
    width: 100%;
    max-width: 220px;
    aspect-ratio: 1 / 1;
    display: grid;
    place-items: center;
    border-radius: 16px;
    border: 1px dashed var(--line);
    background: #fbf7f2;
    color: var(--muted);
    font-weight: 700;
  }

  .detail-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem 1rem;
  }

  .detail-item {
    border-bottom: 1px solid var(--line);
    padding-bottom: 0.7rem;
  }

  .detail-item-wide {
    grid-column: 1 / -1;
  }

  .detail-item strong {
    display: block;
    color: #3f342d;
    margin-bottom: 0.18rem;
  }

  .status-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status-on {
    color: #1f7a46;
    background: #e8f8ef;
  }

  .status-off {
    color: #a63232;
    background: #fdeaea;
  }

  .action-row {
    margin-top: 1rem;
  }

  .variant-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
  }

  .variant-table th,
  .variant-table td {
    padding: 0.7rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
  }

  .variant-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.8rem;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  @media (max-width: 768px) {
    .detail-grid {
      grid-template-columns: 1fr;
    }

    .detail-list {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="product-view-wrap">
  <h1 class="page-title">View <span>Product</span></h1>

  <div class="detail-card">
    <div class="detail-grid">
      <div>
        <?php if (!empty($product["image_url"])): ?>
          <img class="thumb" src="<?php echo htmlspecialchars("../uploads/" . $product["image_url"]); ?>" alt="Product Image">
        <?php else: ?>
          <div class="placeholder">No Image</div>
        <?php endif; ?>
      </div>

      <div class="detail-list">
        <div class="detail-item">
          <strong>Product Code</strong>
          <?php echo htmlspecialchars($product["product_code"]); ?>
        </div>
        <div class="detail-item">
          <strong>Product Name</strong>
          <?php echo htmlspecialchars($product["product_name"]); ?>
        </div>
        <div class="detail-item">
          <strong>Brand</strong>
          <?php echo htmlspecialchars($product["brand_name"]); ?>
        </div>
        <div class="detail-item">
          <strong>Category</strong>
          <?php echo htmlspecialchars($product["category_name"]); ?>
        </div>
        <div class="detail-item">
          <strong>Gender</strong>
          <?php echo htmlspecialchars(ucfirst(strtolower((string)($product["gender"] ?? "UNISEX")))); ?>
        </div>
        <div class="detail-item detail-item-wide">
          <strong>Description</strong>
          <?php echo nl2br(htmlspecialchars($product["description"] ?? "")); ?>
        </div>
        <div class="detail-item">
          <strong>Base Price</strong>
          <?php echo number_format((float)$product["base_price"], 2); ?>
        </div>
        <div class="detail-item">
          <strong>Discount</strong>
          <?php echo number_format((float)$product["discount"], 2); ?>
        </div>
        <div class="detail-item">
          <strong>Final Price</strong>
          <?php echo number_format((float)$product["base_price"] - (float)$product["discount"], 2); ?>
        </div>
        <div class="detail-item">
          <strong>Status</strong>
          <span class="status-pill <?php echo (int)$product["is_active"] === 1 ? "status-on" : "status-off"; ?>">
            <?php echo (int)$product["is_active"] === 1 ? "Enabled" : "Disabled"; ?>
          </span>
        </div>
        <div class="detail-item detail-item-wide">
          <strong>Created At</strong>
          <?php echo htmlspecialchars($product["created_at"]); ?>
        </div>
      </div>
    </div>

    <div class="action-row">
      <?php if (admin_has_permission("Edit Product")): ?>
        <a class="action-link" href="edit_product.php?id=<?php echo (int)$product["id"]; ?>">Edit Product</a>
      <?php endif; ?>
      <a class="action-link" href="products.php">Back to Summary</a>
    </div>

    <div class="action-row">
      <strong>Variants</strong>
      <?php if (count($variants) > 0): ?>
        <table class="variant-table">
          <thead>
            <tr>
              <th>Size</th>
              <th>Color</th>
              <th>Quantity</th>
              <th>Availability</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($variants as $variant): ?>
              <tr>
                <td><?php echo htmlspecialchars($variant["size"]); ?></td>
                <td><?php echo htmlspecialchars($variant["color"]); ?></td>
                <td><?php echo (int)$variant["quantity"]; ?></td>
                <td><?php echo htmlspecialchars(str_replace("_", " ", $variant["availability"])); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="detail-item detail-item-wide" style="margin-top:0.7rem;">No variants added.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
