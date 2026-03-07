<?php 
session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'Velvetvogue');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$coupon_message = "";
$coupon_message_class = "";
$available_coupons = [
    "SAVE10" => 10,
    "WELCOME5" => 5,
    "STYLE15" => 15
];
unset($_SESSION['coupon']);

if (isset($_POST['apply_coupon'])) {
    $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ""));

    if ($coupon_code === "") {
        $coupon_message = "Please enter a coupon code.";
        $coupon_message_class = "coupon-error";
    } elseif (isset($available_coupons[$coupon_code])) {
        $_SESSION['coupon'] = [
            'code' => $coupon_code,
            'discount_percent' => $available_coupons[$coupon_code]
        ];
        $coupon_message = "Coupon applied successfully.";
        $coupon_message_class = "coupon-success";
    } else {
        $coupon_message = "Invalid coupon code.";
        $coupon_message_class = "coupon-error";
    }
}

if (isset($_POST['remove_coupon'])) {
    unset($_SESSION['coupon']);
    $coupon_message = "Coupon removed.";
    $coupon_message_class = "coupon-success";
}

if (isset($_GET['remove'])) {
    $product_id = $_GET['remove'];
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] === $product_id) {
            unset($_SESSION['cart'][$key]); 
            $_SESSION['cart'] = array_values($_SESSION['cart']); 
     
            $stmt = $conn->prepare("DELETE FROM cart WHERE product_id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $stmt->close();

            break;
        }
    }
    header("Location: cart.php");
    exit();
}

if (isset($_POST['add_to_cart'])) {
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $size = $_POST['size'];
    $color = $_POST['color'];
    $user_id = 1; 

   
    $product = [
        'id' => uniqid(), 
        'name' => $product_name,
        'price' => $price,
        'size' => $size,
        'color' => $color,
        'quantity' => 1 
    ];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $_SESSION['cart'][] = $product;

   
    $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, price, added_at) VALUES 
    (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiid", $user_id, $product['id'], $product['quantity'], $product['price']);
    $stmt->execute();
    $stmt->close();

    header("Location: cart.php");
    exit();
}


if (isset($_POST['update_quantity'])) {
    $product_id = $_POST['product_id'];
    $new_quantity = intval($_POST['quantity']);

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] === $product_id && $new_quantity > 0) {
            $_SESSION['cart'][$key]['quantity'] = $new_quantity;

           
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE product_id = ?");
            $stmt->bind_param("ii", $new_quantity, $product_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: cart.php");
    exit();
}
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

    .qty-input,
    .coupon-input {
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

    .coupon-box,
    .cart-summary {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 1rem;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
    }

    .coupon-box h3,
    .cart-summary h3 {
      font-family: "Prata", serif;
      margin-bottom: 0.55rem;
      font-size: 1.15rem;
    }

    .coupon-form {
      display: flex;
      gap: 0.55rem;
      flex-wrap: wrap;
      margin-bottom: 0.35rem;
    }

    .coupon-input {
      flex: 1;
      min-width: 190px;
    }

    .coupon-hint {
      color: var(--muted);
      font-size: 0.9rem;
      margin-top: 0.2rem;
    }

    .coupon-error {
      color: #a63232;
      font-weight: 700;
      margin-top: 0.42rem;
    }

    .coupon-success {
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
  <header class="header">
    <div class="logo">Auvish Closet</div>
    <nav class="navbar">
      <a href="Home.php">Home</a>  
      <a href="About.php">About</a>
      <a href="Productcategories.php">Product Categories</a>
      <a href="cart.php" class="active">Shopping Cart</a>
      <a href="inquiry.php">Support/Inquiry</a>
    </nav>
    <div class="search-bar">
      <input type="text" placeholder="Search for products...">
    </div>
  </header>

  <main>
    <h1>Your <span>Shopping Cart</span></h1>
    <section class="cart-section">
      <div class="cart-table-wrap">
        <table class="cart-table">
          <thead>
            <tr>
              <th>Product</th>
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
            $total = 0;
            $discount_percent = 0;
            $discount_amount = 0;
            $final_total = 0;

            if (!empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $item) {
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                    echo "
                    <tr>
                      <td>{$item['name']}</td>
                      <td>$" . number_format((float)$item['price'], 2) . "</td>
                      <td>{$item['size']}</td>
                      <td>{$item['color']}</td>
                      <td>
                        <form method='post' action='cart.php' class='qty-form'>
                          <input type='hidden' name='product_id' value='{$item['id']}'>
                          <input type='number' name='quantity' value='{$item['quantity']}' min='1' class='qty-input'>
                          <button type='submit' name='update_quantity' class='btn'>Update</button>
                        </form>
                      </td>
                      <td>$" . number_format($subtotal, 2) . "</td>
                      <td><a href='cart.php?remove={$item['id']}' class='remove-link'>Remove</a></td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='7'>Your cart is empty.</td></tr>";
                unset($_SESSION['coupon']);
            }

            $discount_amount = 0;
            $final_total = $total;

            $_SESSION['checkout_subtotal'] = $total;
            $_SESSION['checkout_discount_amount'] = $discount_amount;
            $_SESSION['checkout_total'] = $final_total;
            ?>
          </tbody>
        </table>
      </div>

      <?php if (!empty($_SESSION['cart'])): ?>
          <div class="cart-summary">
            <h3>Cart Summary</h3>
            <p>Subtotal: $<?php echo number_format($total, 2); ?></p>
            <p><strong>Payable Total: $<?php echo number_format($final_total, 2); ?></strong></p>
            <form method="post" action="payment.php">
                <button type="submit" class="btn checkout-btn">Proceed to Payment</button>
            </form>
          </div>
      <?php endif; ?>
    </section>
  </main>
<footer class="footer">
    <div class="footer-container">
        <div class="footer-links">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="Home.php">Home</a></li>
                <li><a href="About.php">About Us</a></li>
                <li><a href="Productcategories.php">Products</a></li>
                <li><a href="inquiry.php">Services</a></li>
            </ul>
        </div>

        <div class="footer-contact">
            <h3>Contact Info</h3>
            <ul>
                <li>
                    <i class="fas fa-phone"></i> 
                    <a href="tel:+94710560495">+94 710 560 495</a>
                </li>
                <li>
                    <i class="fas fa-envelope"></i> 
                    <a href="mailto:auvishcloset@gmail.com">auvishcloset@gmail.com</a>
                </li>
                <li>
                    <i class="fas fa-map-marker-alt"></i> 
                    05, Hill Street, London
                </li>
            </ul>
        </div>

        <div class="footer-social">
            <h3>Follow Us</h3>
            <div class="social-icons">
                <a href="#" target="_blank"><i class="fab fa-facebook"></i></a>
                <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
                <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
                <a href="#" target="_blank"><i class="fab fa-linkedin"></i></a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2026 Powered by <strong>Auvish Closet</strong>. All Rights Reserved.</p>
    </div>

</footer>
</body>
</html>
