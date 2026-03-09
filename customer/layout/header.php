<?php
$customer_active_page = $customer_active_page ?? '';
$show_customer_auth_links = $show_customer_auth_links ?? false;
$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);
$customer_full_name = trim(($_SESSION['customer_first_name'] ?? '') . ' ' . ($_SESSION['customer_last_name'] ?? ''));
if ($customer_full_name === '') {
    $customer_full_name = 'My Account';
}
?>
<style>
  .customer-menu {
    position: relative;
  }

  .customer-menu-btn {
    border: 1px solid var(--line);
    background: #fff;
    border-radius: 999px;
    padding: 0.45rem 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-weight: 700;
    color: #3f342d;
    cursor: pointer;
    font-family: inherit;
  }

  .customer-menu-list {
    position: absolute;
    right: 0;
    top: calc(100% + 0.45rem);
    list-style: none;
    min-width: 190px;
    padding: 0.4rem 0;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 10px 24px rgba(30, 26, 23, 0.12);
    display: none;
    z-index: 1000;
  }

  .customer-menu-list li {
    padding: 0.55rem 0.9rem;
    font-size: 0.9rem;
    color: #3f342d;
    white-space: nowrap;
  }

  .customer-menu-list a {
    color: inherit;
    text-decoration: none;
    display: block;
  }

  .customer-menu.open .customer-menu-list {
    display: block;
  }
</style>
<header class="header">
  <div class="logo">Auvish Closet</div>
  <nav class="navbar">
    <a href="Home.php"<?php echo $customer_active_page === 'home' ? ' class="active"' : ''; ?>>Home</a>
    <a href="About.php"<?php echo $customer_active_page === 'about' ? ' class="active"' : ''; ?>>About</a>
    <a href="Productcategories.php"<?php echo $customer_active_page === 'categories' ? ' class="active"' : ''; ?>>Product Categories</a>
    <a href="cart.php"<?php echo $customer_active_page === 'cart' ? ' class="active"' : ''; ?>>Shopping Cart</a>
    <a href="inquiry.php"<?php echo $customer_active_page === 'inquiry' ? ' class="active"' : ''; ?>>Support/Inquiry</a>
  </nav>
  <div class="search-bar">
    <input type="text" placeholder="Search for products..." />
  </div>
  <?php if ($is_customer_logged_in): ?>
    <div class="customer-menu" id="customerMenu">
      <button type="button" class="customer-menu-btn" id="customerMenuBtn">
        <i class="fas fa-user-circle" aria-hidden="true"></i>
        <?php echo htmlspecialchars($customer_full_name); ?>
      </button>
      <ul class="customer-menu-list" id="customerMenuList">
        <li>My Orders</li>
        <li>My Wishlists</li>
        <li>My Requests</li>
        <li>Manage Profile</li>
        <li><a href="../auth/logout.php">Logout</a></li>
      </ul>
    </div>
  <?php elseif ($show_customer_auth_links): ?>
    <div class="auth-links">
      <a href="../auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="../auth/Registration.php"><i class="fas fa-user-plus"></i> Register</a>
    </div>
  <?php endif; ?>
</header>
<script>
  (function () {
    const menu = document.getElementById('customerMenu');
    const btn = document.getElementById('customerMenuBtn');
    if (!menu || !btn) {
      return;
    }

    btn.addEventListener('click', function (event) {
      event.stopPropagation();
      menu.classList.toggle('open');
    });

    document.addEventListener('click', function (event) {
      if (!menu.contains(event.target)) {
        menu.classList.remove('open');
      }
    });
  })();
</script>
