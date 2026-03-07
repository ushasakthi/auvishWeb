<?php 
session_start();

// Database connection for auvishWeb database
$conn = new mysqli('localhost', 'root', '', 'auvishWeb');


if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$message = "";
$message_class = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_address'])) {
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

  
    if (!empty($address) && !empty($city) && !empty($postal_code) && !empty($country)) {
       
        $stmt = $conn->prepare("INSERT INTO delivery_addresses (address, city, postal_code, country) 
        VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $address, $city, $postal_code, $country);

        if ($stmt->execute()) {
            $message = "Order confirmed! Delivery details will be sent through email. 
            Please check your inbox. Thank you!";
            $message_class = "message-success"; 
        } else {
            $message = "Failed to save delivery address. Please try again later.";
            $message_class = "message-error"; 
        }

        $stmt->close(); 
    } else {
        $message = "All fields are required. Please fill out the form completely.";
        $message_class = "message-error"; 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Confirmation | Auvish Closet</title>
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
      padding: 1.6rem 5vw 2rem;
      display: flex;
      justify-content: center;
    }

    .payment-card {
      width: 100%;
      max-width: 820px;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.2rem;
    }

    .payment-card h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.35rem, 2.5vw, 2rem);
      margin-bottom: 0.8rem;
    }

    .amount-line {
      margin-bottom: 0.45rem;
      color: #3f342d;
    }

    .summary-line {
      margin-bottom: 0.9rem;
      color: var(--muted);
      font-weight: 700;
    }

    .payment-card p {
      margin-bottom: 0.7rem;
    }

    .payment-card form {
      margin-top: 0.6rem;
      display: grid;
      gap: 0.65rem;
    }

    .payment-card label {
      font-weight: 700;
      color: #3f342d;
      margin-bottom: 0.2rem;
      display: block;
    }

    .payment-card input,
    .payment-card textarea {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
    }

    .payment-card textarea {
      min-height: 110px;
      resize: vertical;
    }

    .payment-card button {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.58rem 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.18s, opacity 0.18s;
      width: fit-content;
    }

    .payment-card button:hover {
      transform: translateY(-1px);
      opacity: 0.92;
    }

    .message-success,
    .message-error {
      border-radius: 12px;
      padding: 0.7rem 0.8rem;
      margin: 0.7rem 0;
      font-weight: 700;
      border: 1px solid var(--line);
      background: #fff;
    }

    .message-success {
      color: #1f7a46;
    }

    .message-error {
      color: #a63232;
    }

    .back-link {
      display: inline-block;
      margin-top: 0.65rem;
      color: var(--brand);
      font-weight: 700;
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
      <a href="cart.php">Shopping Cart</a>
      <a href="inquiry.php">Support/Inquiry</a>
    </nav>
    <div class="search-bar">
      <input type="text" placeholder="Search for products...">
    </div>
  </header>

  <main>
  <div class="payment-card">
  <h1>Payment Confirmation</h1>

  <?php if (!empty($_SESSION['cart'])): ?>
      <p class="amount-line">Thank you for your purchase. Your payment of 
      $<?php 
        $subtotal = 0;
        $discount_amount = 0;
        $total = 0;

        foreach ($_SESSION['cart'] as $item) {
            $item_subtotal = $item['price'] * $item['quantity'];
            $subtotal += $item_subtotal;
        }

        if (!empty($_SESSION['coupon']) && $subtotal > 0) {
            $discount_amount = ($subtotal * $_SESSION['coupon']['discount_percent']) / 100;
        }

        $total = $subtotal - $discount_amount;
        echo number_format($total, 2); 
      ?> 
      has been processed successfully.</p>

      <p class="summary-line">
        Subtotal: $<?php echo number_format($subtotal, 2); ?> |
        Discount: -$<?php echo number_format($discount_amount, 2); ?> |
        Final: $<?php echo number_format($total, 2); ?>
      </p>

      <?php if (!empty($message)): ?>
          <p class="<?= htmlspecialchars($message_class); ?>"><?= htmlspecialchars($message); ?></p>
      <?php endif; ?>

      <p>Please provide your delivery address:</p>

      <form action="payment.php" method="post">
          <div>
            <label for="address">Address</label>
            <textarea name="address" id="address" rows="4" required></textarea>
          </div>
          <div>
            <label for="city">City</label>
            <input type="text" name="city" id="city" required>
          </div>
          <div>
            <label for="postal_code">Postal Code</label>
            <input type="text" name="postal_code" id="postal_code" required>
          </div>
          <div>
            <label for="country">Country</label>
            <input type="text" name="country" id="country" required>
          </div>
          <button type="submit" name="submit_address">Submit Delivery Address</button>
      </form>

      <?php 
      unset($_SESSION['cart']); // Clear cart after payment
      unset($_SESSION['coupon']);
      unset($_SESSION['checkout_subtotal']);
      unset($_SESSION['checkout_discount_amount']);
      unset($_SESSION['checkout_total']);
      ?>
  <?php else: ?>
      <p>Order confirmed! Delivery details will be sent through email. Please check your inbox. 
        Thank you!</p>
  <?php endif; ?>

  <a href="Home.php" class="back-link">Back to Home</a>
  </div>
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
          <li><i class="fas fa-phone"></i> <a href="tel:+94710560495">+94 710 560 495</a></li>
          <li><i class="fas fa-envelope"></i> <a href="mailto:auvishcloset@gmail.com">auvishcloset@gmail.com</a></li>
          <li><i class="fas fa-map-marker-alt"></i> 05, Hill Street, London</li>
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

