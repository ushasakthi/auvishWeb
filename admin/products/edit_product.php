<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Edit Product");

function admin_product_gender_options_edit()
{
    return array(
        "MEN" => "Men",
        "WOMEN" => "Women",
        "UNISEX" => "Unisex",
    );
}

function admin_collect_product_variants_from_post_edit()
{
    $sizes = $_POST["variant_size"] ?? array();
    $colors = $_POST["variant_color"] ?? array();
    $quantities = $_POST["variant_quantity"] ?? array();
    $availabilities = $_POST["variant_availability"] ?? array();

    $allowed_sizes = array("S", "M", "L", "XL");
    $allowed_availability = array("IN_STOCK", "OUT_OF_STOCK", "PREORDER");
    $variants = array();
    $max_count = max(count($sizes), count($colors), count($quantities), count($availabilities));

    for ($i = 0; $i < $max_count; $i++) {
        $size = trim((string)($sizes[$i] ?? ""));
        $color = trim((string)($colors[$i] ?? ""));
        $quantity_raw = trim((string)($quantities[$i] ?? ""));
        $availability = trim((string)($availabilities[$i] ?? ""));

        if ($size === "" && $color === "" && $quantity_raw === "" && $availability === "") {
            continue;
        }

        if (!in_array($size, $allowed_sizes, true)) {
            return array(false, "Each variant size must be one of S, M, L or XL.");
        }

        if ($color === "") {
            return array(false, "Each variant color is required.");
        }

        if ($quantity_raw === "" || !is_numeric($quantity_raw) || (int)$quantity_raw < 0) {
            return array(false, "Each variant quantity must be a valid non-negative number.");
        }

        if (!in_array($availability, $allowed_availability, true)) {
            return array(false, "Each variant availability must be valid.");
        }

        $variants[] = array(
            "size" => $size,
            "color" => $color,
            "quantity" => (int)$quantity_raw,
            "availability" => $availability,
        );
    }

    return array(true, $variants);
}

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

$error_message = "";
$variants = array();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $brand_id = (int)($_POST["brand_id"] ?? 0);
    $category_id = (int)($_POST["category_id"] ?? 0);
    $product_name = trim($_POST["product_name"] ?? "");
    $gender = trim((string)($_POST["gender"] ?? "UNISEX"));
    $description = trim($_POST["description"] ?? "");
    $base_price = trim($_POST["base_price"] ?? "");
    $discount = trim($_POST["discount"] ?? "0");
    $current_image = trim($_POST["current_image"] ?? "");
    list($variants_ok, $variants_result) = admin_collect_product_variants_from_post_edit();
    if ($variants_ok) {
        $variants = $variants_result;
    } else {
        $error_message = $variants_result;
    }

    if ($error_message === "" && !array_key_exists($gender, admin_product_gender_options_edit())) {
        $error_message = "Please select a valid gender.";
    } elseif ($error_message === "" && ($brand_id <= 0 || $category_id <= 0 || $product_name === "" || $base_price === "")) {
        $error_message = "Brand, category, product name, gender and base price are required.";
    } elseif ($error_message === "" && (!is_numeric($base_price) || (float)$base_price < 0)) {
        $error_message = "Base price must be a valid non-negative number.";
    } elseif ($error_message === "" && $discount !== "" && (!is_numeric($discount) || (float)$discount < 0)) {
        $error_message = "Discount must be a valid non-negative number.";
    } elseif ($error_message === "" && (float)$discount > (float)$base_price) {
        $error_message = "Discount cannot be greater than the base price.";
    } else {
        $before_stmt = $conn->prepare(
            "SELECT product_code, product_name, gender, base_price, discount
             FROM products
             WHERE id = ?"
        );
        $before_product = null;
        if ($before_stmt) {
            $before_stmt->bind_param("i", $id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_product = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        $image_name = $current_image;
        if (isset($_FILES["image"]) && (int)($_FILES["image"]["error"] ?? 1) === 0) {
            $original_name = $_FILES["image"]["name"] ?? "";
            $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $allowed_extensions = array("jpg", "jpeg", "png", "webp");

            if (!in_array($extension, $allowed_extensions, true)) {
                $error_message = "Only JPG, JPEG, PNG and WEBP images are allowed.";
            } else {
                $upload_dir = __DIR__ . "/../uploads/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $image_name = "product_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $extension;
                $target_path = $upload_dir . $image_name;

                if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_path)) {
                    $error_message = "Failed to upload product image.";
                }
            }
        }

        if ($error_message === "") {
            $conn->begin_transaction();
            $update_stmt = $conn->prepare(
                "UPDATE products
                 SET category_id = ?, brand_id = ?, product_name = ?, gender = ?, description = ?, base_price = ?, discount = ?, image_url = ?
                 WHERE id = ?"
            );

            if ($update_stmt) {
                $base_price_value = (float)$base_price;
                $discount_value = (float)$discount;
                $update_stmt->bind_param(
                    "iisssddsi",
                    $category_id,
                    $brand_id,
                    $product_name,
                    $gender,
                    $description,
                    $base_price_value,
                    $discount_value,
                    $image_name,
                    $id
                );

                if ($update_stmt->execute()) {
                    $update_stmt->close();
                    $delete_variant_stmt = $conn->prepare("DELETE FROM product_variant WHERE product_id = ?");
                    if (!$delete_variant_stmt) {
                        $conn->rollback();
                        $error_message = "Failed to prepare variant cleanup query.";
                    } else {
                        $delete_variant_stmt->bind_param("i", $id);
                        if (!$delete_variant_stmt->execute()) {
                            $conn->rollback();
                            $error_message = "Failed to update product variants.";
                        }
                        $delete_variant_stmt->close();
                    }

                    if ($error_message === "" && count($variants) > 0) {
                        $variant_stmt = $conn->prepare(
                            "INSERT INTO product_variant (product_id, size, color, quantity, availability)
                             VALUES (?, ?, ?, ?, ?)"
                        );

                        if (!$variant_stmt) {
                            $conn->rollback();
                            $error_message = "Failed to prepare product variant query.";
                        } else {
                            foreach ($variants as $variant) {
                                $variant_stmt->bind_param(
                                    "issis",
                                    $id,
                                    $variant["size"],
                                    $variant["color"],
                                    $variant["quantity"],
                                    $variant["availability"]
                                );

                                if (!$variant_stmt->execute()) {
                                    $error_message = "Failed to save product variants.";
                                    break;
                                }
                            }
                            $variant_stmt->close();
                        }
                    }

                    if ($error_message !== "") {
                        $conn->rollback();
                        if (strpos($error_message, "Failed") !== 0) {
                            $error_message = "Failed to update product.";
                        }
                    } else {
                        $conn->commit();
                    }

                    if ($error_message === "") {
                    $description_log = "Updated product #{$id}"
                        . ", code: " . trim($before_product["product_code"] ?? "-")
                        . ", name: " . trim($before_product["product_name"] ?? "-") . " -> {$product_name}"
                        . ", gender: " . trim($before_product["gender"] ?? "-") . " -> {$gender}"
                        . ", price: " . (float)($before_product["base_price"] ?? 0) . " -> {$base_price_value}"
                        . ", discount: " . (float)($before_product["discount"] ?? 0) . " -> {$discount_value}";
                    admin_log_activity($conn, "UPDATE", $description_log);
                    header("Location: products.php?success=updated");
                    exit;
                    }
                } else {
                    $error_message = "Failed to update product.";
                    $update_stmt->close();
                }
            } else {
                $error_message = "Failed to prepare query.";
            }
        }
    }
}

$stmt = $conn->prepare(
    "SELECT id, category_id, brand_id, product_code, product_name, gender, description, base_price, discount, is_active, image_url
     FROM products
     WHERE id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: products.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $product["brand_id"] = $brand_id;
    $product["category_id"] = $category_id;
    $product["product_name"] = $product_name;
    $product["gender"] = $gender;
    $product["description"] = $description;
    $product["base_price"] = $base_price;
    $product["discount"] = $discount;
    $product["image_url"] = $current_image;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $variant_result = $conn->query(
        "SELECT size, color, quantity, availability
         FROM product_variant
         WHERE product_id = " . (int)$id . "
         ORDER BY id ASC"
    );
    if ($variant_result) {
        while ($variant_row = $variant_result->fetch_assoc()) {
            $variants[] = $variant_row;
        }
    }
}

if (count($variants) === 0) {
    $variants[] = array("size" => "M", "color" => "", "quantity" => 0, "availability" => "IN_STOCK");
}

$brands_result = $conn->query("SELECT id, name, is_active FROM brand ORDER BY name ASC");
$categories_result = $conn->query("SELECT id, name, is_active FROM category ORDER BY name ASC");

include("../layout/header.php");
?>

<style>
  .product-edit-wrap {
    max-width: 900px;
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

  .error-message {
    color: #a63232;
  }

  .product-form {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem 1rem;
  }

  .form-group {
    margin-bottom: 0;
  }

  .product-form label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .product-form input[type="text"],
  .product-form input[type="number"],
  .product-form input[type="file"],
  .product-form textarea,
  .product-form select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .product-form textarea {
    min-height: 120px;
    resize: vertical;
  }

  .form-group-full {
    grid-column: 1 / -1;
  }

  .readonly-box {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #f7f2ed;
    color: #3f342d;
    font-weight: 700;
  }

  .variants-card {
    grid-column: 1 / -1;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 0.9rem;
    background: #fbf7f2;
  }

  .variants-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.85rem;
  }

  .variants-title {
    margin: 0;
    font-size: 1rem;
    color: #3f342d;
    font-weight: 800;
  }

  .variant-grid {
    display: grid;
    grid-template-columns: 1fr 1.2fr 0.8fr 1fr auto;
    gap: 0.65rem;
    margin-bottom: 0.65rem;
    align-items: end;
  }

  .variant-item label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
    font-size: 0.85rem;
  }

  .variant-item input,
  .variant-item select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .variant-remove,
  .variant-add {
    border: 0;
    border-radius: 10px;
    padding: 0.58rem 0.9rem;
    font-weight: 700;
    cursor: pointer;
  }

  .variant-add {
    background: var(--brand);
    color: #fff;
  }

  .variant-remove {
    background: #ead6cf;
    color: #8b2f24;
    width: 42px;
    height: 42px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
  }

  .thumb {
    width: 96px;
    height: 96px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #f6f2ed;
    margin-bottom: 0.75rem;
  }

  .status-info {
    margin-bottom: 0.65rem;
    color: var(--muted);
    font-size: 0.9rem;
    font-weight: 700;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
  }

  .cancel-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-left: 0.6rem;
  }

  .cancel-link:hover {
    text-decoration: underline;
  }

  @media (max-width: 768px) {
    .product-form {
      grid-template-columns: 1fr;
    }

    .form-group-full {
      grid-column: auto;
    }

    .variant-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="product-edit-wrap">
  <h1 class="page-title">Edit <span>Product</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <form class="product-form" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($product["image_url"] ?? ""); ?>">

    <div class="form-group">
      <label for="product_code">Product Code</label>
      <div class="readonly-box" id="product_code"><?php echo htmlspecialchars($product["product_code"]); ?></div>
    </div>

    <div class="form-group">
      <label for="product_name">Product Name</label>
      <input type="text" id="product_name" name="product_name" value="<?php echo htmlspecialchars($product["product_name"]); ?>" required>
    </div>

    <div class="form-group">
      <label for="brand_id">Brand</label>
      <select id="brand_id" name="brand_id" required>
        <option value="">Select brand</option>
        <?php if ($brands_result): ?>
          <?php while ($brand = $brands_result->fetch_assoc()): ?>
            <option value="<?php echo (int)$brand["id"]; ?>" <?php echo (int)$product["brand_id"] === (int)$brand["id"] ? "selected" : ""; ?>>
              <?php echo htmlspecialchars($brand["name"]); ?><?php echo (int)$brand["is_active"] === 1 ? "" : " (Disabled)"; ?>
            </option>
          <?php endwhile; ?>
        <?php endif; ?>
      </select>
    </div>

    <div class="form-group">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" required>
        <option value="">Select category</option>
        <?php if ($categories_result): ?>
          <?php while ($category = $categories_result->fetch_assoc()): ?>
            <option value="<?php echo (int)$category["id"]; ?>" <?php echo (int)$product["category_id"] === (int)$category["id"] ? "selected" : ""; ?>>
              <?php echo htmlspecialchars($category["name"]); ?><?php echo (int)$category["is_active"] === 1 ? "" : " (Disabled)"; ?>
            </option>
          <?php endwhile; ?>
        <?php endif; ?>
      </select>
    </div>

    <div class="form-group">
      <label for="gender">Gender</label>
      <select id="gender" name="gender" required>
        <?php foreach (admin_product_gender_options_edit() as $gender_value => $gender_label): ?>
          <option value="<?php echo htmlspecialchars($gender_value); ?>" <?php echo ($product["gender"] ?? "UNISEX") === $gender_value ? "selected" : ""; ?>>
            <?php echo htmlspecialchars($gender_label); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group form-group-full">
      <label for="description">Description</label>
      <textarea id="description" name="description" required><?php echo htmlspecialchars($product["description"]); ?></textarea>
    </div>

    <div class="form-group">
      <label for="base_price">Base Price</label>
      <input type="number" id="base_price" name="base_price" step="0.01" min="0" value="<?php echo htmlspecialchars($product["base_price"]); ?>" required>
    </div>

    <div class="form-group">
      <label for="discount">Discount</label>
      <input type="number" id="discount" name="discount" step="0.01" min="0" value="<?php echo htmlspecialchars($product["discount"]); ?>">
    </div>

    <div class="form-group">
      <label>Current Image</label>
      <?php if (!empty($product["image_url"])): ?>
        <img class="thumb" src="<?php echo htmlspecialchars("../uploads/" . $product["image_url"]); ?>" alt="Product Image">
      <?php else: ?>
        <div class="status-info">No image uploaded.</div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label for="image">Replace Image (Optional)</label>
      <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
    </div>

    <div class="variants-card">
      <div class="variants-head">
        <h2 class="variants-title">Variants</h2>
        <button class="variant-add" type="button" id="addVariantBtn">Add Variant</button>
      </div>

      <div id="variantRows">
        <?php foreach ($variants as $variant): ?>
          <div class="variant-grid">
            <div class="variant-item">
              <label>Size</label>
              <select name="variant_size[]">
                <?php foreach (array("S", "M", "L", "XL") as $size_option): ?>
                  <option value="<?php echo $size_option; ?>" <?php echo ($variant["size"] ?? "") === $size_option ? "selected" : ""; ?>><?php echo $size_option; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="variant-item">
              <label>Color</label>
              <input type="text" name="variant_color[]" value="<?php echo htmlspecialchars($variant["color"] ?? ""); ?>" placeholder="e.g. Black">
            </div>
            <div class="variant-item">
              <label>Quantity</label>
              <input type="number" name="variant_quantity[]" min="0" value="<?php echo htmlspecialchars((string)($variant["quantity"] ?? 0)); ?>">
            </div>
            <div class="variant-item">
              <label>Availability</label>
              <select name="variant_availability[]">
                <?php foreach (array("IN_STOCK", "OUT_OF_STOCK", "PREORDER") as $availability_option): ?>
                  <option value="<?php echo $availability_option; ?>" <?php echo ($variant["availability"] ?? "") === $availability_option ? "selected" : ""; ?>><?php echo htmlspecialchars(str_replace("_", " ", $availability_option)); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button class="variant-remove" type="button" aria-label="Remove variant" title="Remove variant">
              <i class="fas fa-trash-alt"></i>
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="status-info form-group-full">
      Current Status: <?php echo (int)$product["is_active"] === 1 ? "Enabled" : "Disabled"; ?>
    </div>

    <div class="form-group form-group-full">
      <button class="submit-btn" type="submit">Update Product</button>
      <a class="cancel-link" href="products.php">Cancel</a>
    </div>
  </form>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
<script>
  (function () {
    var addButton = document.getElementById("addVariantBtn");
    var rowsWrap = document.getElementById("variantRows");

    if (!addButton || !rowsWrap) {
      return;
    }

    function bindRemoveButtons() {
      var buttons = rowsWrap.querySelectorAll(".variant-remove");
      buttons.forEach(function (button) {
        button.onclick = function () {
          var rows = rowsWrap.querySelectorAll(".variant-grid");
          if (rows.length <= 1) {
            var inputs = rows[0].querySelectorAll("input, select");
            inputs.forEach(function (input) {
              if (input.tagName === "SELECT") {
                input.selectedIndex = 0;
              } else {
                input.value = input.name === "variant_quantity[]" ? "0" : "";
              }
            });
            return;
          }
          button.parentElement.remove();
        };
      });
    }

    addButton.addEventListener("click", function () {
      var template = document.createElement("div");
      template.className = "variant-grid";
      template.innerHTML =
        '<div class="variant-item"><label>Size</label><select name="variant_size[]"><option value="S">S</option><option value="M" selected>M</option><option value="L">L</option><option value="XL">XL</option></select></div>' +
        '<div class="variant-item"><label>Color</label><input type="text" name="variant_color[]" placeholder="e.g. Black"></div>' +
        '<div class="variant-item"><label>Quantity</label><input type="number" name="variant_quantity[]" min="0" value="0"></div>' +
        '<div class="variant-item"><label>Availability</label><select name="variant_availability[]"><option value="IN_STOCK" selected>IN STOCK</option><option value="OUT_OF_STOCK">OUT OF STOCK</option><option value="PREORDER">PREORDER</option></select></div>' +
        '<button class="variant-remove" type="button" aria-label="Remove variant" title="Remove variant"><i class="fas fa-trash-alt"></i></button>';
      rowsWrap.appendChild(template);
      bindRemoveButtons();
    });

    bindRemoveButtons();
  }());
</script>
