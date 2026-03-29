<?php
$customer_active_page = $customer_active_page ?? '';
$show_customer_auth_links = $show_customer_auth_links ?? false;
$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);
$customer_full_name = trim(($_SESSION['customer_first_name'] ?? '') . ' ' . ($_SESSION['customer_last_name'] ?? ''));
$script_name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$customer_pos = strpos($script_name, '/customer/');
$app_base = $customer_pos !== false ? substr($script_name, 0, $customer_pos) : '';
$customer_base = rtrim($app_base, '/') . '/customer';
if ($customer_full_name === '') {
    $customer_full_name = 'My Account';
}
?>
<style>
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
    color: inherit;
    text-decoration: none;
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

  .auth-links {
    display: flex;
    gap: 0.6rem;
  }

  .auth-links a {
    padding: 0.55rem 0.85rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 0.85rem;
    border: 1px solid var(--line);
    transition: 0.25s;
    background: #fff;
    color: inherit;
    text-decoration: none;
  }

  .auth-links a:hover {
    border-color: var(--brand);
    color: var(--brand);
  }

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
    text-decoration: none;
  }

  .customer-menu-icon {
    width: 18px;
    height: 18px;
    display: inline-block;
    color: currentColor;
    flex-shrink: 0;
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

  @media (max-width: 1120px) {
    .header {
      flex-wrap: wrap;
    }
  }

  @media (max-width: 720px) {
    .search-bar,
    .auth-links {
      width: 100%;
    }

    .search-bar input {
      width: 100%;
    }

    .auth-links a {
      flex: 1;
      text-align: center;
    }

    .navbar {
      width: 100%;
      justify-content: flex-start;
    }
  }
</style>
<header class="header">
  <div class="logo">Auvish Closet</div>
  <nav class="navbar">
    <a href="<?php echo $customer_base; ?>/home-page/Home.php"<?php echo $customer_active_page === 'home' ? ' class="active"' : ''; ?>>Home</a>
    <a href="<?php echo $customer_base; ?>/home-page/About.php"<?php echo $customer_active_page === 'about' ? ' class="active"' : ''; ?>>About</a>
    <a href="<?php echo $customer_base; ?>/products/Productcategories.php"<?php echo $customer_active_page === 'categories' ? ' class="active"' : ''; ?>>Product Categories</a>
    <a href="<?php echo $customer_base; ?>/checkout/cart.php"<?php echo $customer_active_page === 'cart' ? ' class="active"' : ''; ?>>Shopping Cart</a>
    <a href="<?php echo $customer_base; ?>/home-page/inquiry.php"<?php echo $customer_active_page === 'inquiry' ? ' class="active"' : ''; ?>>Support/Inquiry</a>
  </nav>
  <div class="search-bar">
    <input type="text" placeholder="Search for products..." />
  </div>
  <?php if ($is_customer_logged_in): ?>
    <div class="customer-menu" id="customerMenu">
      <button type="button" class="customer-menu-btn" id="customerMenuBtn">
        <svg class="customer-menu-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path fill="currentColor" d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12Zm0 2.25c-4.14 0-7.5 2.52-7.5 5.63A1.12 1.12 0 0 0 5.63 21h12.74a1.12 1.12 0 0 0 1.13-1.12c0-3.11-3.36-5.63-7.5-5.63Z"/>
        </svg>
        <?php echo htmlspecialchars($customer_full_name); ?>
      </button>
      <ul class="customer-menu-list" id="customerMenuList">
        <li><a href="<?php echo $customer_base; ?>/account/my_orders.php">My Orders</a></li>
        <li><a href="<?php echo $customer_base; ?>/account/my_wishlist.php">My Wishlists</a></li>
        <li><a href="<?php echo $customer_base; ?>/account/my_requests.php">My Requests</a></li>
        <li><a href="<?php echo $customer_base; ?>/account/my_profile.php">Manage Profile</a></li>
        <li><a href="<?php echo $customer_base; ?>/auth/logout.php">Logout</a></li>
      </ul>
    </div>
  <?php elseif ($show_customer_auth_links): ?>
    <div class="auth-links">
      <a href="<?php echo $customer_base; ?>/auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="<?php echo $customer_base; ?>/auth/Registration.php"><i class="fas fa-user-plus"></i> Register</a>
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
