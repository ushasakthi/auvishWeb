<?php 
session_start();

// Database connection for Velvetvogue database
$conn = new mysqli('localhost', 'root', '', 'Velvetvogue');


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
  <title>Payment Confirmation</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body class="payment-page">
  <div class="payment-card">
  <h1>Payment Confirmation</h1>

  <?php if (!empty($_SESSION['cart'])): ?>
      <p>Thank you for your purchase. Your payment of 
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

      <p>
        Subtotal: $<?php echo number_format($subtotal, 2); ?> |
        Discount: -$<?php echo number_format($discount_amount, 2); ?> |
        Final: $<?php echo number_format($total, 2); ?>
      </p>

      <?php if (!empty($message)): ?>
          <p class="<?= htmlspecialchars($message_class); ?>"><?= htmlspecialchars($message); ?></p>
      <?php endif; ?>

      <p>Please provide your delivery address:</p>

      <form action="payment.php" method="post">
          <label for="address">Address:</label><br>
          <textarea name="address" id="address" rows="4" required></textarea><br><br>
          <label for="city">City:</label><br>
          <input type="text" name="city" id="city" required><br><br>
          <label for="postal_code">Postal Code:</label><br>
          <input type="text" name="postal_code" id="postal_code" required><br><br>
          <label for="country">Country:</label><br>
          <input type="text" name="country" id="country" required><br><br>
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

  <a href="Home.php">Back to Home</a>
  </div>
  
</body>
</html>
