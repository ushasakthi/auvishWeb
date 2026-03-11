<?php
$script_name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$customer_pos = strpos($script_name, '/customer/');
$app_base = $customer_pos !== false ? substr($script_name, 0, $customer_pos) : '';
$customer_base = rtrim($app_base, '/') . '/customer';
?>
<style>
  .footer {
    margin-top: 1rem;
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

  .footer a {
    color: inherit;
    text-decoration: none;
  }

  .footer a:hover {
    color: #fff;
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
</style>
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
