<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION["admin_user_id"])) {
    header("Location: ../auth/adminlogin.php");
    exit;
}

require_once __DIR__ . "/../auth/permission.php";
$can_user_roles_menu = admin_has_any_permission_in_category("User Roles");
$can_system_users_menu = admin_has_any_permission_in_category("System Users");
$can_brand_menu = admin_has_any_permission_in_category("Brand");
$can_category_menu = admin_has_any_permission_in_category("Category");
$can_product_menu = admin_has_any_permission_in_category("Products");
$can_promotion_menu = admin_has_any_permission_in_category("Promotions");
$can_order_menu = admin_has_any_permission_in_category("Orders");
$can_return_menu = admin_has_any_permission_in_category("Returns");
$can_inquiry_menu = admin_has_any_permission_in_category("Inquiry");
$can_customer_menu = admin_has_any_permission_in_category("Customers");
$can_reports_menu = admin_has_any_permission_in_category("Reports");

$current_path = str_replace("\\", "/", $_SERVER["PHP_SELF"] ?? "");
$is_dashboard_menu = strpos($current_path, "/admin/dashboard/") !== false;
$is_user_roles_menu = strpos($current_path, "/admin/user-roles/") !== false;
$is_system_users_menu = strpos($current_path, "/admin/system-users/") !== false;
$is_brand_menu = strpos($current_path, "/admin/brand/") !== false;
$is_category_menu = strpos($current_path, "/admin/category/") !== false;
$is_product_menu = strpos($current_path, "/admin/products/") !== false;
$is_promotion_menu = strpos($current_path, "/admin/promotions/") !== false;
$is_order_menu = strpos($current_path, "/admin/orders/") !== false;
$is_return_menu = strpos($current_path, "/admin/returns/") !== false;
$is_inquiry_menu = strpos($current_path, "/admin/inquiry/") !== false;
$is_customer_menu = strpos($current_path, "/admin/customers/") !== false;
$is_reports_menu = strpos($current_path, "/admin/reports/") !== false;
$is_my_profile_menu = strpos($current_path, "/admin/profile/") !== false;
$admin_full_name = trim((string)($_SESSION["admin_name"] ?? ""));
if ($admin_full_name === "") {
    $admin_full_name = (string)($_SESSION["admin_email"] ?? "Admin");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Admin | Auvish Closet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="../admin.css">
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

        body {
            font-family: "Manrope", sans-serif !important;
            margin: 0;
            background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%) !important;
            color: var(--ink);
        }

        .admin-shell {
            min-height: calc(100vh - 70px);
            align-items: flex-start;
        }

        .sidebar {
            width: 250px;
            background: #f4eee8 !important;
            border-right: 1px solid var(--line) !important;
            box-shadow: none !important;
            margin: 0 !important;
            transition: width 0.3s ease;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0;
            align-self: flex-start;
        }

        .sidebar.collapsed {
            width: 0;
            overflow: hidden;
        }

        .sidebar-header {
            background: transparent !important;
            border-bottom: 1px solid var(--line);
            margin: 0 !important;
        }

        .logo {
            font-family: "Prata", serif;
            font-size: 1.5rem;
            color: var(--brand);
            letter-spacing: 0.03em;
        }

        .nav {
            padding: 0.75rem;
        }

        .nav-link {
            color: #3f342d !important;
            font-size: 0.95rem;
            border-radius: 999px;
            font-weight: 700;
            margin-bottom: 0.45rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .active-btn,
        .nav-link:hover,
        .nav-link.active {
            background-color: var(--brand-soft) !important;
            color: var(--brand) !important;
        }

        .nav-link.disabled {
            pointer-events: none;
            opacity: 0.45;
            cursor: not-allowed;
            background: #eee8e2 !important;
            color: #7e736b !important;
        }

        .nav-group-toggle {
            width: 100%;
            border: 0;
            background: transparent;
            text-align: left;
            justify-content: space-between;
            cursor: pointer;
        }

        .nav-group-toggle .nav-group-label {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-group-toggle .nav-group-caret {
            margin-left: auto;
            font-size: 0.8rem;
            transition: transform 0.2s ease;
        }

        .nav-item.open .nav-group-toggle .nav-group-caret {
            transform: rotate(180deg);
        }

        .nav-submenu {
            list-style: none;
            margin: 0.2rem 0 0.65rem;
            padding-left: 1.1rem;
            display: none;
        }

        .nav-item.open .nav-submenu {
            display: block;
        }

        .nav-submenu .nav-link {
            font-size: 0.9rem;
            font-weight: 600;
            padding-left: 0.85rem;
            margin-bottom: 0.35rem;
        }

        .main-content {
            padding: 1rem 5vw 2rem !important;
            max-width: 100%;
            min-width: 0;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-left: auto;
        }

        .admin-user-menu {
            position: relative;
        }

        .admin-user-btn {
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
            box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
        }

        .admin-user-btn:focus {
            outline: none;
        }

        .admin-user-icon {
            width: 18px;
            height: 18px;
            display: inline-block;
            color: currentColor;
            flex-shrink: 0;
        }

        .admin-user-list {
            position: absolute;
            left: 0;
            top: calc(100% + 0.45rem);
            list-style: none;
            min-width: 180px;
            margin: 0;
            padding: 0.4rem 0;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 10px 24px rgba(30, 26, 23, 0.12);
            display: none;
            z-index: 1000;
        }

        .admin-user-list li a {
            display: block;
            padding: 0.55rem 0.9rem;
            font-size: 0.9rem;
            color: #3f342d;
            text-decoration: none;
            white-space: nowrap;
        }

        .admin-user-list li a:hover {
            background: #faf4ee;
            color: var(--brand);
        }

        .admin-user-menu.open .admin-user-list {
            display: block;
        }

        #sidebarToggle {
            width: 40px;
            padding: 5px;
            font-size: 16px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--brand);
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
            position: static;
        }

        #sidebarToggle:hover {
            background: var(--brand-soft);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 1rem 2rem !important;
            }

            .topbar {
                flex-wrap: wrap;
            }

            .topbar-right {
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
<div class="admin-shell d-flex">
    <div id="sidebar" class="sidebar">
        <div class="sidebar-header p-3">
            <div class="logo">Auvish Closet</div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $is_dashboard_menu ? "active" : ""; ?>" href="../dashboard/index.php"><i class="fas fa-home"></i>Home</a>
            </li>
            <li class="nav-item">
                <?php if ($can_brand_menu): ?>
                    <a class="nav-link <?php echo $is_brand_menu ? "active" : ""; ?>" href="../brand/brands.php"><i class="fas fa-tags"></i>Brand</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-tags"></i>Brand</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_category_menu): ?>
                    <a class="nav-link <?php echo $is_category_menu ? "active" : ""; ?>" href="../category/categories.php"><i class="fas fa-layer-group"></i>Category</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-layer-group"></i>Category</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_product_menu): ?>
                    <a class="nav-link <?php echo $is_product_menu ? "active" : ""; ?>" href="../products/products.php"><i class="fas fa-box-open"></i>Products</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-box-open"></i>Products</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_promotion_menu): ?>
                    <a class="nav-link <?php echo $is_promotion_menu ? "active" : ""; ?>" href="../promotions/promotions.php"><i class="fas fa-bullhorn"></i>Promotions</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-bullhorn"></i>Promotions</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_order_menu): ?>
                    <a class="nav-link <?php echo $is_order_menu ? "active" : ""; ?>" href="../orders/orders.php"><i class="fas fa-receipt"></i>Orders</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-receipt"></i>Orders</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_return_menu): ?>
                    <a class="nav-link <?php echo $is_return_menu ? "active" : ""; ?>" href="../returns/returns.php"><i class="fas fa-undo-alt"></i>Returns</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-undo-alt"></i>Returns</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_inquiry_menu): ?>
                    <a class="nav-link <?php echo $is_inquiry_menu ? "active" : ""; ?>" href="../inquiry/admininquiry.php"><i class="fas fa-envelope"></i>Support/Inquiry</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-envelope"></i>Support/Inquiry</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_customer_menu): ?>
                    <a class="nav-link <?php echo $is_customer_menu ? "active" : ""; ?>" href="../customers/customers.php"><i class="fas fa-user-friends"></i>Customers</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-user-friends"></i>Customers</span>
                <?php endif; ?>
            </li>
            <li class="nav-item <?php echo $is_reports_menu ? "open" : ""; ?>">
                <?php if ($can_reports_menu): ?>
                    <button type="button" class="nav-link nav-group-toggle <?php echo $is_reports_menu ? "active" : ""; ?>" data-nav-toggle="reports-submenu" aria-expanded="<?php echo $is_reports_menu ? "true" : "false"; ?>">
                        <span class="nav-group-label"><i class="fas fa-chart-line"></i>Reports</span>
                        <i class="fas fa-chevron-down nav-group-caret"></i>
                    </button>
                    <ul class="nav-submenu" id="reports-submenu">
                        <li><a class="nav-link <?php echo strpos($current_path, "/admin/reports/sales_report.php") !== false ? "active" : ""; ?>" href="../reports/sales_report.php">Sales Report</a></li>
                        <li><a class="nav-link <?php echo strpos($current_path, "/admin/reports/order_report.php") !== false ? "active" : ""; ?>" href="../reports/order_report.php">Order Report</a></li>
                        <li><a class="nav-link <?php echo strpos($current_path, "/admin/reports/inventory_report.php") !== false ? "active" : ""; ?>" href="../reports/inventory_report.php">Inventory / Stock Report</a></li>
                        <li><a class="nav-link <?php echo strpos($current_path, "/admin/reports/customer_report.php") !== false ? "active" : ""; ?>" href="../reports/customer_report.php">Customer Report</a></li>
                    </ul>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-chart-line"></i>Reports</span>
                <?php endif; ?>
            </li>
             <li class="nav-item">
                <?php if ($can_user_roles_menu): ?>
                    <a class="nav-link <?php echo $is_user_roles_menu ? "active" : ""; ?>" href="../user-roles/user_roles.php"><i class="fas fa-user-shield"></i>User Roles</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-user-shield"></i>User Roles</span>
                <?php endif; ?>
            </li>
            <li class="nav-item">
                <?php if ($can_system_users_menu): ?>
                    <a class="nav-link <?php echo $is_system_users_menu ? "active" : ""; ?>" href="../system-users/system_users.php"><i class="fas fa-users-cog"></i>System Users</a>
                <?php else: ?>
                    <span class="nav-link disabled"><i class="fas fa-users-cog"></i>System Users</span>
                <?php endif; ?>
            </li>
        </ul>
    </div>

    <div class="main-content flex-grow-1">
        <div class="topbar">
            <div class="topbar-left">
                <button class="btn" id="sidebarToggle" type="button"><i class="fas fa-bars"></i></button>
            </div>
            <div class="topbar-right">
                <div class="admin-user-menu" id="adminUserMenu">
                    <button type="button" class="admin-user-btn" id="adminUserMenuBtn">
                        <svg class="admin-user-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path fill="currentColor" d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12Zm0 2.25c-4.14 0-7.5 2.52-7.5 5.63A1.12 1.12 0 0 0 5.63 21h12.74a1.12 1.12 0 0 0 1.13-1.12c0-3.11-3.36-5.63-7.5-5.63Z"/>
                        </svg>
                        <?php echo htmlspecialchars($admin_full_name); ?>
                        <i class="fas fa-chevron-down" style="font-size:0.75rem;"></i>
                    </button>
                    <ul class="admin-user-list" id="adminUserMenuList">
                        <li><a href="../profile/my_profile.php">My Profile</a></li>
                        <li><a href="../auth/logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
