<?php 
session_start();
$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);
$login_redirect_target = $_SERVER['HTTP_REFERER'] ?? '../products/Productcategories.php';

// Database connection
$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

require_once __DIR__ . '/../products/promotion_pricing.php';


$cart_message = "";
$cart_message_class = "";

if (isset($_SESSION['cart_flash_message'], $_SESSION['cart_flash_class'])) {
    $cart_message = (string) $_SESSION['cart_flash_message'];
    $cart_message_class = (string) $_SESSION['cart_flash_class'];
    unset($_SESSION['cart_flash_message'], $_SESSION['cart_flash_class']);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function setCartFlash(string $message, string $class): void
{
    $_SESSION['cart_flash_message'] = $message;
    $_SESSION['cart_flash_class'] = $class;
}

function getCartRedirectTarget(): string
{
    $fallback = 'cart.php';
    $candidate = trim((string) ($_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? $fallback));

    if ($candidate === '') {
        return $fallback;
    }

    $parts = parse_url($candidate);
    if ($parts === false) {
        return $fallback;
    }

    if (!empty($parts['host'])) {
        return $fallback;
    }

    $path = (string) ($parts['path'] ?? '');
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

    if ($path === '') {
        return $fallback;
    }

    if ($path[0] === '/') {
        return $path . $query . $fragment;
    }

    return $path . $query . $fragment;
}

function calculateCartTotals(array $cart): array
{
    $subtotal = 0.0;
    $discountAmount = 0.0;

    foreach ($cart as $item) {
        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $basePrice = isset($item['base_price']) ? (float) $item['base_price'] : (float) ($item['price'] ?? 0);
        $unitDiscount = (float) ($item['discount'] ?? 0);

        $subtotal += $basePrice * $quantity;
        $discountAmount += $unitDiscount * $quantity;
    }

    $total = max(0, $subtotal - $discountAmount);

    return [
        'subtotal' => $subtotal,
        'discount_amount' => $discountAmount,
        'total' => $total,
    ];
}

function findVariantStock(mysqli $conn, int $productId, string $size, string $color): ?int
{
    if ($productId <= 0) {
        return null;
    }

    $sql = "SELECT SUM(quantity) AS available_quantity FROM product_variant WHERE product_id = ?";
    $types = "i";
    $params = [$productId];

    if ($size !== '') {
        $sql .= " AND size = ?";
        $types .= "s";
        $params[] = $size;
    }

    if ($color !== '') {
        $sql .= " AND color = ?";
        $types .= "s";
        $params[] = $color;
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row || $row['available_quantity'] === null) {
        return null;
    }

    return max(0, (int) $row['available_quantity']);
}

function getMatchingCartQuantity(array $cart, ?int $productId, string $size, string $color, ?string $excludeItemId = null): int
{
    if (!$productId) {
        return 0;
    }

    $total = 0;

    foreach ($cart as $item) {
        if ($excludeItemId !== null && (string) ($item['id'] ?? '') === $excludeItemId) {
            continue;
        }

        if ((int) ($item['product_id'] ?? 0) !== $productId) {
            continue;
        }

        if (trim((string) ($item['size'] ?? '')) !== $size) {
            continue;
        }

        if (trim((string) ($item['color'] ?? '')) !== $color) {
            continue;
        }

        $total += max(1, (int) ($item['quantity'] ?? 1));
    }

    return $total;
}

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = customer_refresh_cart_pricing($conn, $_SESSION['cart']);
}

if (isset($_GET['remove'])) {
    $product_id = $_GET['remove'];
    $removedItem = false;

    foreach (($_SESSION['cart'] ?? []) as $key => $item) {
        if ($item['id'] === $product_id) {
            unset($_SESSION['cart'][$key]); 
            $_SESSION['cart'] = array_values($_SESSION['cart']); 
            $removedItem = true;
            break;
        }
    }

    if ($removedItem) {
        setCartFlash("Item removed from cart.", "cart-success");
    } else {
        setCartFlash("Cart item not found.", "cart-error");
    }

    header("Location: cart.php");
    exit();
}

if (isset($_POST['add_to_cart'])) {
    $cart_redirect_target = getCartRedirectTarget();

    if (!$is_customer_logged_in) {
        header("Location: ../auth/login.php?redirect=" . rawurlencode($cart_redirect_target !== '' ? $cart_redirect_target : $login_redirect_target));
        exit();
    }

    $product_name = trim((string) ($_POST['product_name'] ?? ''));
    $posted_price = (float) ($_POST['price'] ?? 0);
    $size = trim((string) ($_POST['size'] ?? ''));
    $color = trim((string) ($_POST['color'] ?? ''));
    $posted_product_id = trim((string) ($_POST['product_id'] ?? ''));
    $productId = 0;
    $productGender = 'UNISEX';
    $basePrice = $posted_price;
    $discount = 0.0;

    if ($posted_product_id !== '' && ctype_digit($posted_product_id)) {
        $stmt = $conn->prepare("SELECT id, product_name, gender, base_price FROM products WHERE id = ? LIMIT 1");
        $productId = (int) $posted_product_id;
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $productRow = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($productRow) {
            $product_name = (string) $productRow['product_name'];
            $productGender = (string) ($productRow['gender'] ?? 'UNISEX');
            $basePrice = (float) $productRow['base_price'];
        }
    } elseif ($product_name !== '') {
        $stmt = $conn->prepare("SELECT id, product_name, gender, base_price FROM products WHERE product_name = ? LIMIT 1");
        $stmt->bind_param("s", $product_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $productRow = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($productRow) {
            $productId = (int) $productRow['id'];
            $product_name = (string) $productRow['product_name'];
            $productGender = (string) ($productRow['gender'] ?? 'UNISEX');
            $basePrice = (float) $productRow['base_price'];
        }
    }

    $price = max(0, $basePrice - $discount);
    $requestedQuantity = 1;
    $availableStock = findVariantStock($conn, $productId, $size, $color);
    $reservedQuantity = getMatchingCartQuantity($_SESSION['cart'] ?? [], $productId > 0 ? $productId : null, $size, $color);

    if ($availableStock !== null && ($reservedQuantity + $requestedQuantity) > $availableStock) {
        setCartFlash("Requested quantity exceeds available stock for this item.", "cart-error");
        header("Location: " . $cart_redirect_target);
        exit();
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $merged = false;
    foreach ($_SESSION['cart'] as $key => $item) {
        if ((int) ($item['product_id'] ?? 0) !== $productId) {
            continue;
        }

        if (trim((string) ($item['size'] ?? '')) !== $size) {
            continue;
        }

        if (trim((string) ($item['color'] ?? '')) !== $color) {
            continue;
        }

        $_SESSION['cart'][$key]['quantity'] = max(1, (int) ($_SESSION['cart'][$key]['quantity'] ?? 1)) + $requestedQuantity;
        $merged = true;
        break;
    }

    if (!$merged) {
        $_SESSION['cart'][] = [
            'id' => uniqid(),
            'product_id' => $productId > 0 ? $productId : null,
            'name' => $product_name,
            'gender' => isset($productGender) ? $productGender : 'UNISEX',
            'price' => $price,
            'base_price' => $basePrice,
            'discount' => $discount,
            'size' => $size,
            'color' => $color,
            'quantity' => $requestedQuantity
        ];
    }

    $_SESSION['cart'] = customer_refresh_cart_pricing($conn, $_SESSION['cart']);

    setCartFlash("Item added to cart.", "cart-success");

    header("Location: " . $cart_redirect_target);
    exit();
}


if (isset($_POST['update_quantity'])) {
    $cart_item_id = trim((string) ($_POST['product_id'] ?? ''));
    $new_quantity = (int) ($_POST['quantity'] ?? 0);

    if ($new_quantity < 1) {
        setCartFlash("Quantity must be at least 1.", "cart-error");
        header("Location: cart.php");
        exit();
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        setCartFlash("Your cart is empty.", "cart-error");
        header("Location: cart.php");
        exit();
    }

    $itemFound = false;

    foreach ($_SESSION['cart'] as $key => $item) {
        if ((string) ($item['id'] ?? '') !== $cart_item_id) {
            continue;
        }

        $itemFound = true;
        $productId = (int) ($item['product_id'] ?? 0);
        $size = trim((string) ($item['size'] ?? ''));
        $color = trim((string) ($item['color'] ?? ''));
        $availableStock = findVariantStock($conn, $productId, $size, $color);
        $reservedQuantity = getMatchingCartQuantity($_SESSION['cart'], $productId > 0 ? $productId : null, $size, $color, $cart_item_id);

        if ($availableStock !== null && ($reservedQuantity + $new_quantity) > $availableStock) {
            setCartFlash("Only {$availableStock} item(s) are available for the selected size and color.", "cart-error");
            header("Location: cart.php");
            exit();
        }

        $_SESSION['cart'][$key]['quantity'] = $new_quantity;
        $_SESSION['cart'] = customer_refresh_cart_pricing($conn, $_SESSION['cart']);
        setCartFlash("Quantity updated.", "cart-success");

        break;
    }

    if (!$itemFound) {
        setCartFlash("Cart item not found.", "cart-error");
    }

    header("Location: cart.php");
    exit();
}
?>
<?php
$customer_active_page = 'cart';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart | Auvish Closet</title>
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

    .header {
      position: sticky;
      top: 0;
      z-index: 20;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 1rem 5vw;
      background: rgba(248, 244, 239, 0.94);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--line);
    }

    .logo {
      font-family: "Prata", serif;
      font-size: 1.7rem;
      color: var(--brand);
      letter-spacing: 0.03em;
    }

    .navbar {
      display: flex;
      flex-wrap: wrap;
      gap: 0.65rem;
      justify-content: center;
    }

    .navbar a {
      padding: 0.45rem 0.9rem;
      border-radius: 999px;
      font-weight: 600;
      font-size: 0.92rem;
      transition: 0.25s;
    }

    .navbar a:hover,
    .navbar a.active {
      background: var(--brand-soft);
      color: var(--brand);
    }

    .search-bar input {
      border: 1px solid var(--line);
      border-radius: 999px;
      padding: 0.6rem 0.95rem;
      width: 210px;
      outline: none;
      font-size: 0.9rem;
      background: #fff;
    }

    main {
      padding: 1.5rem 5vw 2rem;
    }

    h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.5rem, 2.8vw, 2.1rem);
      margin-bottom: 1rem;
    }

    h1 span {
      color: var(--brand);
    }

    .cart-section {
      display: grid;
      gap: 1rem;
      align-items: start;
      grid-template-columns: 1fr 320px;
    }

    .cart-table-wrap {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      overflow: auto;
    }

    .cart-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 780px;
    }

    .cart-table th,
    .cart-table td {
      padding: 0.9rem 0.85rem;
      text-align: left;
      border-bottom: 1px solid var(--line);
      vertical-align: middle;
    }

    .cart-table th {
      font-size: 0.84rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
    }

    .cart-table tr:last-child td {
      border-bottom: none;
    }

    .qty-form {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      flex-wrap: wrap;
    }

    .qty-input {
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.52rem 0.58rem;
      font-size: 0.9rem;
      background: #fff;
      outline: none;
    }

    .qty-input {
      width: 68px;
    }

    .btn {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.55rem 0.88rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.18s, opacity 0.18s;
    }

    .btn:hover {
      transform: translateY(-1px);
      opacity: 0.92;
    }

    .remove-link {
      color: var(--brand);
      font-weight: 700;
    }

    .cart-summary {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 1rem;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
    }

    .cart-summary h3 {
      font-family: "Prata", serif;
      margin-bottom: 0.55rem;
      font-size: 1.15rem;
    }

    .coupon-hint {
      color: var(--muted);
      font-size: 0.9rem;
      margin-top: 0.2rem;
    }

    .cart-error {
      color: #a63232;
      font-weight: 700;
      margin-top: 0.42rem;
    }

    .cart-success {
      color: #1f7a46;
      font-weight: 700;
      margin-top: 0.42rem;
    }

    .cart-summary p {
      margin-bottom: 0.4rem;
      color: #3f342d;
    }

    .checkout-btn {
      margin-top: 0.55rem;
      width: auto;
      padding: 0.46rem 0.74rem;
      font-size: 0.85rem;
    }

    .footer {
      margin-top: 1.6rem;
      background: #171311;
      color: #f5ece6;
    }

    .footer-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.2rem;
      padding: 2rem 5vw 1.2rem;
    }

    .footer h3 {
      font-family: "Prata", serif;
      font-size: 1.05rem;
      margin-bottom: 0.7rem;
    }

    .footer ul {
      list-style: none;
    }

    .footer li {
      margin-bottom: 0.5rem;
      color: #cabcb1;
    }

    .social-icons {
      display: flex;
      gap: 0.7rem;
    }

    .social-icons a {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      border: 1px solid rgba(255, 255, 255, 0.22);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .footer-bottom {
      border-top: 1px solid rgba(255, 255, 255, 0.12);
      text-align: center;
      padding: 1rem 5vw 1.25rem;
      color: #bcae9f;
      font-size: 0.9rem;
    }

    @media (max-width: 980px) {
      .header {
        flex-wrap: wrap;
      }

      .cart-section {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 720px) {
      .search-bar {
        width: 100%;
      }

      .search-bar input {
        width: 100%;
      }

      .navbar {
        width: 100%;
        justify-content: flex-start;
      }
    }
  </style>

</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <h1>Your <span>Shopping Cart</span></h1>
    <?php if ($cart_message !== ''): ?>
      <p class="<?php echo h($cart_message_class); ?>"><?php echo h($cart_message); ?></p>
    <?php endif; ?>
    <section class="cart-section">
      <div class="cart-table-wrap">
        <table class="cart-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Gender</th>
              <th>Price</th>
              <th>Size</th>
              <th>Color</th>
              <th>Quantity</th>
              <th>Total</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="cart-items">
            <?php
            $cartItems = $_SESSION['cart'] ?? [];
            $totals = calculateCartTotals($cartItems);

            if (!empty($cartItems)) {
                foreach ($cartItems as $item) {
                    $itemQuantity = max(1, (int) ($item['quantity'] ?? 1));
                    $actualPrice = isset($item['base_price']) ? (float) $item['base_price'] : (float) ($item['price'] ?? 0);
                    $itemPrice = (float) ($item['price'] ?? 0);
                    $itemSubtotal = $itemPrice * $itemQuantity;
                    $itemProductId = (int) ($item['product_id'] ?? 0);
                    $itemSize = trim((string) ($item['size'] ?? ''));
                    $itemColor = trim((string) ($item['color'] ?? ''));
                    $itemStock = findVariantStock($conn, $itemProductId, $itemSize, $itemColor);
                    $maxQuantityAttribute = $itemStock !== null ? " max='" . h((string) $itemStock) . "'" : "";
                    echo "
                    <tr>
                      <td>" . h($item['name'] ?? '') . "</td>
                      <td>" . h(ucfirst(strtolower((string) ($item['gender'] ?? 'UNISEX')))) . "</td>
                      <td>LKR " . number_format($actualPrice, 2) . "</td>
                      <td>" . h($itemSize) . "</td>
                      <td>" . h($itemColor) . "</td>
                      <td>
                        <form method='post' action='cart.php' class='qty-form'>
                          <input type='hidden' name='product_id' value='" . h($item['id'] ?? '') . "'>
                          <input type='number' name='quantity' value='" . h((string) $itemQuantity) . "' min='1'{$maxQuantityAttribute} class='qty-input'>
                          <button type='submit' name='update_quantity' class='btn'>Update</button>
                        </form>
                      </td>
                      <td>LKR " . number_format($itemSubtotal, 2) . "</td>
                      <td><a href='cart.php?remove=" . rawurlencode((string) ($item['id'] ?? '')) . "' class='remove-link'>Remove</a></td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='8'>Your cart is empty.</td></tr>";
            }

            $_SESSION['checkout_subtotal'] = (float) $totals['subtotal'];
            $_SESSION['checkout_discount_amount'] = (float) $totals['discount_amount'];
            $_SESSION['checkout_total'] = (float) $totals['total'];
            ?>
          </tbody>
        </table>
      </div>

      <?php if (!empty($cartItems)): ?>
          <div class="cart-summary">
            <h3>Cart Summary</h3>
            <p>Subtotal: LKR <?php echo number_format((float) $totals['subtotal'], 2); ?></p>
            <p>Discount: LKR <?php echo number_format((float) $totals['discount_amount'], 2); ?></p>
            <p><strong>Payable Total: LKR <?php echo number_format((float) $totals['total'], 2); ?></strong></p>
            <form method="post" action="payment.php">
                <button type="submit" class="btn checkout-btn">Proceed to Payment</button>
            </form>
          </div>
      <?php endif; ?>
    </section>
  </main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>

