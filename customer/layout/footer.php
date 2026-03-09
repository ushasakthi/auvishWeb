<?php
$script_name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$customer_pos = strpos($script_name, '/customer/');
$app_base = $customer_pos !== false ? substr($script_name, 0, $customer_pos) : '';
$customer_base = rtrim($app_base, '/') . '/customer';
?>
<footer class="footer">
  <div class="footer-container">
    <div class="footer-links">
      <h3>Quick Links</h3>
      <ul>
        <li><a href="<?php echo $customer_base; ?>/home-page/Home.php">Home</a></li>
        <li><a href="<?php echo $customer_base; ?>/home-page/About.php">About Us</a></li>
        <li><a href="<?php echo $customer_base; ?>/products/Productcategories.php">Products</a></li>
        <li><a href="<?php echo $customer_base; ?>/home-page/inquiry.php">Services</a></li>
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
