<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$customer_active_page = 'categories';
$show_customer_auth_links = true;
$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);

$category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$selected_size = strtoupper(trim((string) ($_GET['size'] ?? '')));
$selected_color = trim((string) ($_GET['color'] ?? ''));
$selected_gender = strtoupper(trim((string) ($_GET['gender'] ?? '')));
$min_price_input = trim((string) ($_GET['min_price'] ?? ''));
$max_price_input = trim((string) ($_GET['max_price'] ?? ''));
$min_price = is_numeric($min_price_input) ? (float) $min_price_input : null;
$max_price = is_numeric($max_price_input) ? (float) $max_price_input : null;
$current_request_uri = $_SERVER['REQUEST_URI'] ?? '/customer/products/category-products.php';
$login_url = '../auth/login.php?redirect=' . rawurlencode($current_request_uri);

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

require_once __DIR__ . '/../account/wishlist_helpers.php';
require_once __DIR__ . '/promotion_pricing.php';

$customer_id = (int) ($_SESSION['customer_id'] ?? 0);
$wishlist_flash = consume_wishlist_flash();
$wishlist_ids = $is_customer_logged_in ? fetch_customer_wishlist_ids($conn, $customer_id) : array();

$category = null;
$category_stmt = $conn->prepare(
    "SELECT id, name
     FROM category
     WHERE id = ? AND is_active = 1
     LIMIT 1"
);

if ($category_stmt) {
    $category_stmt->bind_param('i', $category_id);
    $category_stmt->execute();
    $category_result = $category_stmt->get_result();
    $category = $category_result ? $category_result->fetch_assoc() : null;
    $category_stmt->close();
}

$size_options = array();
$color_options = array();
$products = array();

if ($category) {
    $gender_options = array(
        'MEN' => 'Men',
        'WOMEN' => 'Women',
        'UNISEX' => 'Unisex',
        'KIDS' => 'Kids',
    );

    $filter_sql = '';
    $filter_types = 'i';
    $filter_values = array($category_id);

    if ($selected_gender !== '' && array_key_exists($selected_gender, $gender_options)) {
        $filter_sql .= " AND p.gender = ?";
        $filter_types .= 's';
        $filter_values[] = $selected_gender;
    }

    if ($selected_size !== '') {
        $filter_sql .= " AND EXISTS (
            SELECT 1
            FROM product_variant pv_filter_size
            WHERE pv_filter_size.product_id = p.id
              AND pv_filter_size.size = ?
              AND pv_filter_size.quantity > 0
              AND pv_filter_size.availability = 'IN_STOCK'
        )";
        $filter_types .= 's';
        $filter_values[] = $selected_size;
    }

    if ($selected_color !== '') {
        $filter_sql .= " AND EXISTS (
            SELECT 1
            FROM product_variant pv_filter_color
            WHERE pv_filter_color.product_id = p.id
              AND pv_filter_color.color = ?
              AND pv_filter_color.quantity > 0
              AND pv_filter_color.availability = 'IN_STOCK'
        )";
        $filter_types .= 's';
        $filter_values[] = $selected_color;
    }

    if ($min_price !== null) {
        $filter_sql .= " AND p.base_price >= ?";
        $filter_types .= 'd';
        $filter_values[] = $min_price;
    }

    if ($max_price !== null) {
        $filter_sql .= " AND p.base_price <= ?";
        $filter_types .= 'd';
        $filter_values[] = $max_price;
    }

    $filter_options_stmt = $conn->prepare(
        "SELECT DISTINCT pv.size, pv.color
         FROM product_variant pv
         INNER JOIN products p ON p.id = pv.product_id
         WHERE p.category_id = ?
           AND p.is_active = 1
           AND pv.quantity > 0
           AND pv.availability = 'IN_STOCK'
         ORDER BY pv.size ASC, pv.color ASC"
    );

    if ($filter_options_stmt) {
        $filter_options_stmt->bind_param('i', $category_id);
        $filter_options_stmt->execute();
        $filter_options_result = $filter_options_stmt->get_result();
        if ($filter_options_result) {
            while ($option_row = $filter_options_result->fetch_assoc()) {
                if (!empty($option_row['size'])) {
                    $size_options[$option_row['size']] = $option_row['size'];
                }
                if (!empty($option_row['color'])) {
                    $color_options[$option_row['color']] = $option_row['color'];
                }
            }
        }
        $filter_options_stmt->close();
    }

    $products_sql =
        "SELECT
            p.id,
            p.product_name,
            p.gender,
            p.description,
            p.base_price,
            p.image_url,
            GROUP_CONCAT(DISTINCT CASE
                WHEN pv.quantity > 0 AND pv.availability = 'IN_STOCK' THEN pv.size
                ELSE NULL
            END ORDER BY pv.size SEPARATOR ',') AS available_sizes,
            GROUP_CONCAT(DISTINCT CASE
                WHEN pv.quantity > 0 AND pv.availability = 'IN_STOCK' THEN pv.color
                ELSE NULL
            END ORDER BY pv.color SEPARATOR ',') AS available_colors
         FROM products p
         LEFT JOIN product_variant pv ON pv.product_id = p.id
         WHERE p.category_id = ?
           AND p.is_active = 1" .
        $filter_sql .
        " GROUP BY p.id, p.product_name, p.gender, p.description, p.base_price, p.image_url
          ORDER BY p.id DESC";

    $products_stmt = $conn->prepare($products_sql);
    if ($products_stmt) {
        $products_stmt->bind_param($filter_types, ...$filter_values);
        $products_stmt->execute();
        $products_result = $products_stmt->get_result();
        if ($products_result) {
            while ($row = $products_result->fetch_assoc()) {
                $row['sizes'] = array_values(array_filter(explode(',', (string) $row['available_sizes'])));
                $row['colors'] = array_values(array_filter(explode(',', (string) $row['available_colors'])));
                $products[] = $row;
            }
        }
        $products_stmt->close();
    }
}

$products = customer_attach_best_promotions($conn, $products);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($category['name'] ?? 'Category Products'); ?> | Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    :root {
      --bg: #f8f4ef;
      --ink: #1e1a17;
      --brand: #9f3d2a;
      --brand-soft: #f3ddd4;
      --card: #ffffff;
      --muted: #6b625b;
      --line: #e8ddd4;
      --shadow: 0 18px 40px rgba(30, 26, 23, 0.08);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Manrope", sans-serif;
      background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%);
      color: var(--ink);
      line-height: 1.5;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    main {
      padding: 1.2rem 5vw 2rem;
    }

    .hero {
      background: linear-gradient(135deg, rgba(159, 61, 42, 0.14), rgba(255, 248, 240, 0.95));
      border: 1px solid var(--line);
      border-radius: 20px;
      padding: 1rem 1.1rem;
      margin-bottom: 0.85rem;
      box-shadow: var(--shadow);
    }

    .hero-top {
      display: flex;
      justify-content: space-between;
      gap: 1rem;
      align-items: flex-start;
      flex-wrap: wrap;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      border: 1px solid var(--line);
      background: #fff;
      border-radius: 999px;
      padding: 0.38rem 0.72rem;
      font-weight: 700;
      color: var(--brand);
      font-size: 0.88rem;
    }

    .heading {
      font-family: "Prata", serif;
      font-size: clamp(1.35rem, 2.5vw, 1.95rem);
      margin-top: 0.55rem;
      margin-bottom: 0.2rem;
    }

    .hero p {
      max-width: 620px;
      color: #4d433d;
      font-size: 0.88rem;
    }

    .flash {
      margin-bottom: 1rem;
      padding: 0.85rem 1rem;
      border-radius: 14px;
      font-weight: 700;
      border: 1px solid transparent;
    }

    .wishlist-success {
      background: #eaf6ef;
      color: #24613d;
      border-color: rgba(36, 97, 61, 0.18);
    }

    .wishlist-error {
      background: #fdf0ee;
      color: #9d3b2c;
      border-color: rgba(157, 59, 44, 0.18);
    }

    .filter-box {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1rem;
      margin-bottom: 1rem;
    }

    .filter-title {
      font-family: "Prata", serif;
      font-size: 1.2rem;
      margin-bottom: 0.8rem;
    }

    .filter-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 0.8rem;
      align-items: end;
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .field label {
      font-size: 0.8rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #453933;
    }

    .field select,
    .field input {
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.65rem 0.72rem;
      outline: none;
      background: #fff;
      font-size: 0.92rem;
    }

    .field input:focus,
    .field select:focus {
      border-color: #cc8e7f;
    }

    .actions {
      display: flex;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .btn,
    .btn-secondary {
      border-radius: 10px;
      font-weight: 700;
      padding: 0.58rem 0.8rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: 0.2s ease;
      font-size: 0.86rem;
    }

    .action-btn {
      width: 100%;
      min-height: 46px;
      line-height: 1.2;
      white-space: normal;
      text-align: center;
    }

    .action-btn i {
      flex-shrink: 0;
    }

    .action-btn-label {
      display: inline-block;
      text-wrap: balance;
    }

    .btn {
      border: 1px solid transparent;
      background: var(--brand);
      color: #fff;
    }

    .btn-secondary {
      border: 1px solid var(--line);
      background: #fff;
      color: var(--ink);
    }

    .btn[disabled] {
      background: #d4cbc4;
      color: #786d66;
      cursor: not-allowed;
      transform: none;
      filter: none;
    }

    .tooltip-wrap {
      position: relative;
      margin-top: 0.8rem;
    }

    .action-stack {
      display: grid;
      gap: 0.8rem;
    }

    .product-actions-row {
      display: grid;
      grid-template-columns: 1fr;
      gap: 0.7rem;
      align-items: stretch;
    }

    .product-actions-row form,
    .product-actions-row a {
      margin: 0;
      width: 100%;
    }

    .wishlist-btn,
    .wishlist-link {
      width: 100%;
      border-radius: 10px;
      padding: 0.7rem 0.8rem;
      font-weight: 700;
      border: 1px solid rgba(159, 61, 42, 0.18);
      background: #fff7f3;
      color: #7c2d1f;
      text-align: center;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
      cursor: pointer;
      font-family: inherit;
      transition: 0.2s ease;
    }

    .wishlist-btn.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #fff;
    }

    .tooltip-wrap .tooltip-text {
      position: absolute;
      left: 50%;
      bottom: calc(100% + 0.45rem);
      transform: translateX(-50%);
      background: #2f241e;
      color: #fff4ed;
      padding: 0.45rem 0.6rem;
      border-radius: 8px;
      font-size: 0.78rem;
      font-weight: 700;
      white-space: nowrap;
      box-shadow: 0 10px 24px rgba(30, 26, 23, 0.18);
      opacity: 0;
      visibility: hidden;
      transition: opacity 0.2s ease, visibility 0.2s ease;
      pointer-events: none;
      z-index: 5;
    }

    .tooltip-wrap .tooltip-text::after {
      content: "";
      position: absolute;
      top: 100%;
      left: 50%;
      transform: translateX(-50%);
      border-width: 6px;
      border-style: solid;
      border-color: #2f241e transparent transparent transparent;
    }

    .tooltip-wrap:hover .tooltip-text,
    .tooltip-wrap:focus-within .tooltip-text {
      opacity: 1;
      visibility: visible;
    }

    .btn:hover,
    .btn-secondary:hover {
      transform: translateY(-1px);
    }

    .product-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1rem;
    }

    .product-card {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
      display: flex;
      flex-direction: column;
    }

    .product-card img,
    .product-fallback {
      width: 100%;
      aspect-ratio: 4 / 3;
      object-fit: cover;
      background: linear-gradient(135deg, #f9eee8, #efe3da);
    }

    .product-fallback {
      display: grid;
      place-items: center;
      color: var(--brand);
      font-size: 2rem;
    }

    .product-body {
      padding: 1rem;
      display: flex;
      flex-direction: column;
      gap: 0.6rem;
      flex: 1;
    }

    .product-body h3 {
      font-family: "Prata", serif;
      font-size: 1.05rem;
      min-height: 2.9rem;
    }

    .product-body p {
      color: var(--muted);
      font-size: 0.92rem;
    }

    .product-summary {
      display: grid;
      gap: 0.6rem;
      align-content: start;
      min-height: 14rem;
    }

    .product-description {
      min-height: 4.2rem;
    }

    .price-line {
      display: flex;
      align-items: baseline;
      gap: 0.5rem;
      flex-wrap: wrap;
    }

    .final-price {
      color: var(--brand);
      font-size: 1.1rem;
      font-weight: 800;
    }

    .base-price {
      color: #8b7c72;
      text-decoration: line-through;
      font-size: 0.88rem;
    }

    .discount-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      width: fit-content;
      background: var(--brand-soft);
      color: var(--brand);
      border-radius: 999px;
      padding: 0.28rem 0.6rem;
      font-size: 0.76rem;
      font-weight: 800;
      min-height: 2rem;
    }

    .discount-placeholder {
      min-height: 2rem;
    }

    .variant-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.7rem;
    }

    .empty-state {
      background: #fff;
      border: 1px dashed var(--line);
      border-radius: 18px;
      padding: 1.5rem;
      text-align: center;
      color: var(--muted);
      box-shadow: var(--shadow);
    }

    @media (max-width: 720px) {
      main {
        padding-inline: 1rem;
      }

      .hero,
      .filter-box {
        padding: 1rem;
      }

      .variant-grid {
        grid-template-columns: 1fr;
      }

      .actions .btn,
      .actions .btn-secondary {
        width: 100%;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <?php if ($wishlist_flash['message'] !== ''): ?>
      <div class="flash <?php echo htmlspecialchars($wishlist_flash['class']); ?>">
        <?php echo htmlspecialchars($wishlist_flash['message']); ?>
      </div>
    <?php endif; ?>

    <?php if (!$category): ?>
      <div class="empty-state">
        <p>Category not found or currently inactive.</p>
        <p style="margin-top: 0.75rem;">
          <a class="back-link" href="Productcategories.php"><i class="fas fa-arrow-left"></i> Back to categories</a>
        </p>
      </div>
    <?php else: ?>
      <section class="hero">
        <div class="hero-top">
          <a class="back-link" href="Productcategories.php"><i class="fas fa-arrow-left"></i> Back to categories</a>
        </div>
        <h1 class="heading"><?php echo htmlspecialchars($category['name']); ?></h1>
        <p>Showing active products in this category. Use the filters below to narrow the list.</p>
      </section>

      <section class="filter-box">
        <h2 class="filter-title">Filter Products</h2>
        <form class="filter-form" method="get" action="">
          <input type="hidden" name="category_id" value="<?php echo (int) $category['id']; ?>">

          <div class="field">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
              <option value="">All Genders</option>
              <?php foreach (array('MEN' => 'Men', 'WOMEN' => 'Women', 'UNISEX' => 'Unisex', 'KIDS' => 'Kids') as $gender_value => $gender_label): ?>
                <option value="<?php echo htmlspecialchars($gender_value); ?>" <?php echo $selected_gender === $gender_value ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($gender_label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="size">Size</label>
            <select id="size" name="size">
              <option value="">All Sizes</option>
              <?php foreach ($size_options as $size_option): ?>
                <option value="<?php echo htmlspecialchars($size_option); ?>" <?php echo $selected_size === $size_option ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($size_option); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="color">Color</label>
            <select id="color" name="color">
              <option value="">All Colors</option>
              <?php foreach ($color_options as $color_option): ?>
                <option value="<?php echo htmlspecialchars($color_option); ?>" <?php echo $selected_color === $color_option ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($color_option); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="min_price">Min Price</label>
            <input id="min_price" type="number" step="0.01" min="0" name="min_price" value="<?php echo htmlspecialchars($min_price_input); ?>" placeholder="0.00">
          </div>

          <div class="field">
            <label for="max_price">Max Price</label>
            <input id="max_price" type="number" step="0.01" min="0" name="max_price" value="<?php echo htmlspecialchars($max_price_input); ?>" placeholder="0.00">
          </div>

          <div class="actions">
            <button type="submit" class="btn">Apply Filters</button>
            <a class="btn-secondary" href="category-products.php?category_id=<?php echo (int) $category['id']; ?>">Reset</a>
          </div>
        </form>
      </section>

      <?php if (count($products) > 0): ?>
        <section class="product-grid">
          <?php foreach ($products as $product): ?>
            <?php
              $final_price = (float) ($product['final_price'] ?? $product['base_price']);
              $promotion_discount = (float) ($product['promotion_discount'] ?? 0);
              $image_path = !empty($product['image_url']) ? '../../admin/uploads/' . $product['image_url'] : '';
              $sizes = count($product['sizes']) > 0 ? $product['sizes'] : array();
              $colors = count($product['colors']) > 0 ? $product['colors'] : array();
              $has_variants = count($sizes) > 0 && count($colors) > 0;
              $isWishlisted = !empty($wishlist_ids[(int) $product['id']]);
              $cartFormId = 'cart_form_' . (int) $product['id'];
              $product_promotion = $product['promotion'] ?? null;
              $product_promotion_label = '';
              if ($product_promotion) {
                  $product_promotion_label = $product_promotion['promotion_type'] === 'PERCENTAGE'
                    ? rtrim(rtrim(number_format((float) $product_promotion['discount_value'], 2, '.', ''), '0'), '.') . '% OFF'
                    : 'LKR ' . number_format((float) $product_promotion['discount_value'], 2) . ' OFF';
              }
            ?>
            <article class="product-card">
              <?php if ($image_path !== ''): ?>
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
              <?php else: ?>
                <div class="product-fallback"><i class="fas fa-box-open"></i></div>
              <?php endif; ?>

              <div class="product-body">
                <div class="product-summary">
                  <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                  <p><strong>Gender:</strong> <?php echo htmlspecialchars(ucfirst(strtolower((string)($product['gender'] ?? 'UNISEX')))); ?></p>
                  <p class="product-description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></p>

                  <?php if ($product_promotion_label !== ''): ?>
                    <div class="discount-badge">
                      <i class="fas fa-tag"></i>
                      <?php echo htmlspecialchars($product_promotion_label); ?>
                      <?php if (!empty($product_promotion['promo_code'])): ?>
                        (<?php echo htmlspecialchars((string) $product_promotion['promo_code']); ?>)
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="discount-placeholder"></div>
                  <?php endif; ?>
                  <div class="price-line">
                    <span class="final-price">LKR <?php echo number_format($final_price, 2); ?></span>
                    <?php if ($promotion_discount > 0): ?>
                      <span class="base-price">LKR <?php echo number_format((float) $product['base_price'], 2); ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="action-stack">
                  <div class="variant-grid">
                    <div class="field">
                      <label for="size_<?php echo (int) $product['id']; ?>">Size</label>
                      <select id="size_<?php echo (int) $product['id']; ?>" name="size" form="<?php echo htmlspecialchars($cartFormId); ?>" <?php echo $has_variants ? '' : 'disabled'; ?>>
                        <?php if ($has_variants): ?>
                          <?php foreach ($sizes as $size_option): ?>
                            <option value="<?php echo htmlspecialchars($size_option); ?>"><?php echo htmlspecialchars($size_option); ?></option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <option value="">Unavailable</option>
                        <?php endif; ?>
                      </select>
                    </div>

                    <div class="field">
                      <label for="color_<?php echo (int) $product['id']; ?>">Color</label>
                      <select id="color_<?php echo (int) $product['id']; ?>" name="color" form="<?php echo htmlspecialchars($cartFormId); ?>" <?php echo $has_variants ? '' : 'disabled'; ?>>
                        <?php if ($has_variants): ?>
                          <?php foreach ($colors as $color_option): ?>
                            <option value="<?php echo htmlspecialchars($color_option); ?>"><?php echo htmlspecialchars($color_option); ?></option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <option value="">Unavailable</option>
                        <?php endif; ?>
                      </select>
                    </div>
                  </div>

                  <div class="product-actions-row">
                  <form method="post" action="../checkout/cart.php" id="<?php echo htmlspecialchars($cartFormId); ?>">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                    <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                    <input type="hidden" name="price" value="<?php echo htmlspecialchars((string) $final_price); ?>">
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">

                    <div class="tooltip-wrap">
                      <?php if ($has_variants && $is_customer_logged_in): ?>
                        <button type="submit" name="add_to_cart" class="btn action-btn">
                          <span class="action-btn-label">Add to Cart</span>
                        </button>
                      <?php elseif ($has_variants): ?>
                        <a class="btn action-btn" href="<?php echo htmlspecialchars($login_url); ?>">
                          <span class="action-btn-label">Login to Add to Cart</span>
                        </a>
                      <?php else: ?>
                        <button type="submit" name="add_to_cart" class="btn action-btn" disabled title="No in-stock variants available.">
                          <span class="action-btn-label">Add to Cart</span>
                        </button>
                      <?php endif; ?>
                      <?php if (!$has_variants): ?>
                        <span class="tooltip-text">No in-stock variants available.</span>
                      <?php endif; ?>
                    </div>
                  </form>

                  <?php if ($is_customer_logged_in): ?>
                    <form method="post" action="../account/wishlist_action.php">
                      <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                      <input type="hidden" name="wishlist_action" value="<?php echo $isWishlisted ? 'remove' : 'add'; ?>">
                      <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                      <button type="submit" class="wishlist-btn action-btn<?php echo $isWishlisted ? ' active' : ''; ?>">
                        <i class="fas fa-heart"></i>
                        <span class="action-btn-label"><?php echo $isWishlisted ? 'Remove Wishlist' : 'Add to Wishlist'; ?></span>
                      </button>
                    </form>
                  <?php else: ?>
                    <a href="<?php echo htmlspecialchars($login_url); ?>" class="wishlist-link action-btn">
                      <i class="fas fa-heart"></i>
                      <span class="action-btn-label">Login for Wishlist</span>
                    </a>
                  <?php endif; ?>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </section>
      <?php else: ?>
        <div class="empty-state">No active products matched the selected filters for this category.</div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>

