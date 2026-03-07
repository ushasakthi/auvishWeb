<?php 
// Database connection
$conn = new mysqli('localhost', 'root', '', 'Velvetvogue');

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("INSERT INTO inquiries (name, email, phone, subject, message) 
        VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);

        if ($stmt->execute()) {
            $success_message = "Your inquiry has been submitted successfully. 
            We will get back to you shortly.";
        } else {
            $error_message = "Failed to submit your inquiry. Please try again.";
        }

        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Support/Inquiry | Auvish Closet</title>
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
      flex-direction: column;
      align-items: center;
    }

    h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.4rem, 2.6vw, 2.05rem);
      margin-bottom: 1rem;
      text-align: center;
    }

    h1 span {
      color: var(--brand);
    }

    .inquiry-form {
      width: 100%;
      max-width: 760px;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.1rem;
    }

    .form-group {
      margin-bottom: 0.85rem;
    }

    .form-group label {
      display: block;
      font-weight: 700;
      margin-bottom: 0.35rem;
      color: #3f342d;
    }

    .required {
      color: #a63232;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
    }

    .btn {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.58rem 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.18s, opacity 0.18s;
    }

    .btn:hover {
      transform: translateY(-1px);
      opacity: 0.92;
    }

    .success-message,
    .error-message {
      width: 100%;
      max-width: 760px;
      border-radius: 12px;
      padding: 0.7rem 0.8rem;
      margin-bottom: 0.85rem;
      font-weight: 700;
      border: 1px solid var(--line);
      background: #fff;
    }

    .success-message {
      color: #1f7a46;
    }

    .error-message {
      color: #a63232;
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
      <a href="inquiry.php" class="active">Support/Inquiry</a>
    </nav>
    <div class="search-bar">
      <input type="text" placeholder="Search for products..." />
    </div>
  </header>
  <main>
    <h1>Customer <span>Support/Inquiry</span></h1>
 
    <?php if (!empty($success_message)): ?>
      <p class="success-message"><?php echo $success_message; ?></p>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
      <p class="error-message"><?php echo $error_message; ?></p>
    <?php endif; ?>

    <form action="inquiry.php" method="POST" class="inquiry-form">
      <div class="form-group">
        <label for="name">Name <span class="required">*</span></label>
        <input type="text" name="name" id="name" placeholder="Enter your name" required>
      </div>

      <div class="form-group">
        <label for="email">Email <span class="required">*</span></label>
        <input type="email" name="email" id="email" placeholder="Enter your email" required>
      </div>

      <div class="form-group">
        <label for="phone">Phone Number</label>
        <input type="text" name="phone" id="phone" placeholder="Enter your phone number">
      </div>

      <div class="form-group">
        <label for="subject">Subject <span class="required">*</span></label>
        <input type="text" name="subject" id="subject" placeholder="Enter the subject" required>
      </div>

      <div class="form-group">
        <label for="message">Message <span class="required">*</span></label>
        <textarea name="message" id="message" rows="5" placeholder="Type your message here" required></textarea>
      </div>

      <button type="submit" class="btn">Submit Inquiry</button>
    </form>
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
