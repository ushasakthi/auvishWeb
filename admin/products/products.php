<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Product Summary");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Product added successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Product updated successfully.";
    } elseif ($_GET["success"] === "enabled") {
        $success_message = "Product enabled successfully.";
    } elseif ($_GET["success"] === "disabled") {
        $success_message = "Product disabled successfully.";
    } elseif ($_GET["success"] === "new_updated") {
        $success_message = "Product new flag updated successfully.";
    } elseif ($_GET["success"] === "popular_updated") {
        $success_message = "Product popularity flag updated successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "toggle_failed") {
        $error_message = "Failed to update product status.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    } elseif ($_GET["error"] === "flag_failed") {
        $error_message = "Failed to update product flag.";
    }
}

if (isset($_GET["toggle_id"], $_GET["state"])) {
    $toggle_id = (int)$_GET["toggle_id"];
    $state = (int)$_GET["state"] === 1 ? 1 : 0;
    $toggle_permission = $state === 1 ? "Active Product" : "Disable Product";

    if (!admin_has_permission($toggle_permission)) {
        header("Location: products.php?error=no_permission");
        exit;
    }

    if ($toggle_id > 0) {
        $before_state = null;
        $before_stmt = $conn->prepare("SELECT is_active FROM products WHERE id = ?");
        if ($before_stmt) {
            $before_stmt->bind_param("i", $toggle_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            if ($before_result && $before_result->num_rows > 0) {
                $before_row = $before_result->fetch_assoc();
                $before_state = (int)$before_row["is_active"];
            }
            $before_stmt->close();
        }

        $toggle_stmt = $conn->prepare("UPDATE products SET is_active = ? WHERE id = ?");
        if ($toggle_stmt) {
            $toggle_stmt->bind_param("ii", $state, $toggle_id);
            if ($toggle_stmt->execute()) {
                $toggle_stmt->close();
                $from_text = $before_state === null ? "Unknown" : ($before_state === 1 ? "Enabled" : "Disabled");
                $to_text = $state === 1 ? "Enabled" : "Disabled";
                admin_log_activity($conn, "UPDATE", "Changed product #{$toggle_id} status: {$from_text} -> {$to_text}");
                $result_key = $state === 1 ? "enabled" : "disabled";
                header("Location: products.php?success=" . $result_key);
                exit;
            }
            $toggle_stmt->close();
        }
    }

    header("Location: products.php?error=toggle_failed");
    exit;
}

if (isset($_GET["flag_id"], $_GET["flag"], $_GET["value"])) {
    $flag_id = (int)$_GET["flag_id"];
    $flag_value = (int)$_GET["value"] === 1 ? 1 : 0;
    $flag_key = $_GET["flag"] === "popular" ? "popular" : "new";
    $column_name = $flag_key === "popular" ? "is_popular" : "is_new";

    if (!admin_has_permission("Edit Product")) {
        header("Location: products.php?error=no_permission");
        exit;
    }

    if ($flag_id > 0) {
        $before_value = null;
        $before_stmt = $conn->prepare("SELECT {$column_name} FROM products WHERE id = ?");
        if ($before_stmt) {
            $before_stmt->bind_param("i", $flag_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            if ($before_result && $before_result->num_rows > 0) {
                $before_row = $before_result->fetch_assoc();
                $before_value = (int)$before_row[$column_name];
            }
            $before_stmt->close();
        }

        $flag_stmt = $conn->prepare("UPDATE products SET {$column_name} = ? WHERE id = ?");
        if ($flag_stmt) {
            $flag_stmt->bind_param("ii", $flag_value, $flag_id);
            if ($flag_stmt->execute()) {
                $flag_stmt->close();
                $flag_label = $flag_key === "popular" ? "popular" : "new";
                $from_text = $before_value === 1 ? "Flagged" : "Unflagged";
                $to_text = $flag_value === 1 ? "Flagged" : "Unflagged";
                admin_log_activity($conn, "UPDATE", "Changed product #{$flag_id} {$flag_label} flag: {$from_text} -> {$to_text}");
                $success_key = $flag_key === "popular" ? "popular_updated" : "new_updated";
                header("Location: products.php?success={$success_key}");
                exit;
            }
            $flag_stmt->close();
        }
    }

    header("Location: products.php?error=flag_failed");
    exit;
}

$products_result = $conn->query(
    "SELECT p.id, p.product_code, p.product_name, p.gender, p.base_price, p.discount, p.image_url, p.is_active, p.is_new, p.is_popular,
            b.name AS brand_name, c.name AS category_name
     FROM products p
     INNER JOIN brand b ON b.id = p.brand_id
     INNER JOIN category c ON c.id = p.category_id
     ORDER BY p.id DESC"
);

include("../layout/header.php");
?>

<style>
  .product-wrap {
    max-width: 1140px;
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

  .message-box {
    border-radius: 12px;
    padding: 0.7rem 0.8rem;
    margin-bottom: 0.85rem;
    font-weight: 700;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }

  .success-message {
    color: #1f7a46;
  }

  .error-message {
    color: #a63232;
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
    justify-content: space-between;
    align-items: center;
    gap: 0.8rem;
    flex-wrap: wrap;
    margin-bottom: 0.8rem;
  }

  .table-search {
    margin-left: auto;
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

  .create-btn {
    display: inline-block;
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    text-decoration: none;
  }

  .create-btn:hover {
    opacity: 0.92;
    color: #fff;
    text-decoration: none;
  }

  .product-table {
    width: 100%;
    border-collapse: collapse;
  }

  .product-table th,
  .product-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
    vertical-align: middle;
  }

  .product-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .thumb {
    width: 58px;
    height: 58px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--line);
    background: #f6f2ed;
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

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.65rem;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .price-stack strong {
    display: block;
  }

  .price-stack small {
    color: var(--muted);
    font-weight: 700;
  }

  .product-code-row {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    margin-top: 0.2rem;
    flex-wrap: wrap;
  }

  .product-code {
    color: var(--muted);
    font-weight: 700;
  }

  .flag-actions {
    display: inline-flex;
    gap: 0.35rem;
  }

  .flag-btn {
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    border: 1px solid #d9c8b7;
    background: #fff8f0;
    color: #8b6b4c;
    text-decoration: none;
    transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
  }

  .flag-btn:hover {
    text-decoration: none;
    background: #f6ebdf;
    color: #6f5137;
  }

  .flag-btn.active {
    color: #fff;
    border-color: var(--brand);
    background: var(--brand);
  }

  .empty-state {
    text-align: center;
    padding: 1rem;
    color: var(--muted);
    font-weight: 700;
  }
</style>

<section class="product-wrap">
  <h1 class="page-title">Product <span>Management</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="table-toolbar">
    <?php if (admin_has_permission("Add Product")): ?>
      <a class="create-btn" href="add_product.php">Create Product</a>
    <?php endif; ?>
    <div class="table-search">
      <input
        type="search"
        id="productTableSearch"
        class="table-search-input"
        placeholder="Search summary table..."
        aria-label="Search products summary table"
      >
    </div>
  </div>

  <div class="card-box">
    <table class="product-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Image</th>
          <th>Product</th>
          <th>Brand</th>
          <th>Category</th>
          <th>Gender</th>
          <th>Price</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($products_result && $products_result->num_rows > 0): ?>
        <?php while ($product = $products_result->fetch_assoc()): ?>
          <?php
            $is_active = (int)$product["is_active"] === 1;
            $is_new = (int)$product["is_new"] === 1;
            $is_popular = (int)$product["is_popular"] === 1;
            $status_class = $is_active ? "status-on" : "status-off";
            $status_text = $is_active ? "Enabled" : "Disabled";
            $toggle_state = $is_active ? 0 : 1;
            $toggle_text = $is_active ? "Disable" : "Enable";
            $final_price = (float)$product["base_price"] - (float)$product["discount"];
          ?>
          <tr data-search-row>
            <td><?php echo (int)$product["id"]; ?></td>
            <td>
              <?php if (!empty($product["image_url"])): ?>
                <img class="thumb" src="<?php echo htmlspecialchars("../uploads/" . $product["image_url"]); ?>" alt="Product Image">
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
            <td>
              <strong><?php echo htmlspecialchars($product["product_name"]); ?></strong><br>
              <span class="product-code-row">
                <small class="product-code"><?php echo htmlspecialchars($product["product_code"]); ?></small>
                <?php if (admin_has_permission("Edit Product")): ?>
                  <span class="flag-actions">
                    <a
                      class="flag-btn <?php echo $is_new ? "active" : ""; ?>"
                      href="products.php?flag_id=<?php echo (int)$product["id"]; ?>&flag=new&value=<?php echo $is_new ? 0 : 1; ?>"
                      title="Toggle New"
                      aria-label="Toggle New"
                    >
                      <i class="fas fa-star"></i>
                    </a>
                    <a
                      class="flag-btn <?php echo $is_popular ? "active" : ""; ?>"
                      href="products.php?flag_id=<?php echo (int)$product["id"]; ?>&flag=popular&value=<?php echo $is_popular ? 0 : 1; ?>"
                      title="Toggle Popular"
                      aria-label="Toggle Popular"
                    >
                      <i class="fas fa-fire"></i>
                    </a>
                  </span>
                <?php endif; ?>
              </span>
            </td>
            <td><?php echo htmlspecialchars($product["brand_name"]); ?></td>
            <td><?php echo htmlspecialchars($product["category_name"]); ?></td>
            <td><?php echo htmlspecialchars(ucfirst(strtolower((string)($product["gender"] ?? "UNISEX")))); ?></td>
            <td class="price-stack">
              <strong><?php echo number_format($final_price, 2); ?></strong>
              <small>Base: <?php echo number_format((float)$product["base_price"], 2); ?> | Discount: <?php echo number_format((float)$product["discount"], 2); ?></small>
            </td>
            <td><span class="status-pill <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
            <td>
              <?php if (admin_has_permission("View Product")): ?>
                <a class="action-link" href="view_product.php?id=<?php echo (int)$product["id"]; ?>">View</a>
              <?php endif; ?>
              <?php if (admin_has_permission("Edit Product")): ?>
                <a class="action-link" href="edit_product.php?id=<?php echo (int)$product["id"]; ?>">Edit</a>
              <?php endif; ?>
              <?php if (($toggle_state === 0 && admin_has_permission("Disable Product")) || ($toggle_state === 1 && admin_has_permission("Active Product"))): ?>
                <a class="action-link" href="products.php?toggle_id=<?php echo (int)$product["id"]; ?>&state=<?php echo $toggle_state; ?>">
                  <?php echo $toggle_text; ?>
                </a>
              <?php endif; ?>
              <?php if (!admin_has_permission("View Product") && !admin_has_permission("Edit Product") && !(($toggle_state === 0 && admin_has_permission("Disable Product")) || ($toggle_state === 1 && admin_has_permission("Active Product")))): ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="9">No products found.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("productTableSearch");
    const tableRows = document.querySelectorAll(".product-table tbody tr[data-search-row]");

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
