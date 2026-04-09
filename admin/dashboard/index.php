<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/../auth/permission.php";

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function dashboard_fetch_one(mysqli $conn, string $sql, string $types = "", array $params = array(), array $default = array())
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return $default;
    }

    if ($types !== "" && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $stmt->close();
        return $default;
    }

    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: $default) : $default;
    $stmt->close();

    return $row ?: $default;
}

function dashboard_fetch_all(mysqli $conn, string $sql, string $types = "", array $params = array())
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return array();
    }

    if ($types !== "" && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $stmt->close();
        return array();
    }

    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
    $stmt->close();

    return $rows;
}

$month_start = date("Y-m-01 00:00:00");
$next_month_start = date("Y-m-01 00:00:00", strtotime("+1 month"));
$month_label = date("F Y");

$full_name = trim((string)($_SESSION["admin_name"] ?? ""));
$first_name = trim((string)strtok($full_name !== "" ? $full_name : "Admin", " "));
if ($first_name === "") {
    $first_name = "Admin";
}
$current_admin_id = (int)($_SESSION["admin_user_id"] ?? 0);
$admin_role_id = (int)($_SESSION["admin_role_id"] ?? 0);
$show_full_dashboard = $admin_role_id === 1;
$show_support_dashboard = $admin_role_id === 2;

$stats = array(
    "sales" => 0,
    "orders" => 0,
    "customers" => 0,
    "products" => 0,
);

$can_view_orders = admin_has_permission("View Order Summary");
$can_view_customers = admin_has_permission("View Customer Summary");
$can_view_products = admin_has_permission("View Product Summary");
$can_view_inquiries = admin_has_permission("View Support Inquiry Summary");
$can_view_returns = admin_has_permission("View Return Request Summary");

if ($can_view_orders) {
    $order_stats = dashboard_fetch_one(
        $conn,
        "SELECT
            COALESCE(SUM(CASE WHEN order_status <> 'CANCELLED' THEN total_amount ELSE 0 END), 0) AS total_sales,
            COUNT(*) AS total_orders
         FROM orders
         WHERE created_at >= ? AND created_at < ?",
        "ss",
        array($month_start, $next_month_start),
        array("total_sales" => 0, "total_orders" => 0)
    );

    $stats["sales"] = (float)($order_stats["total_sales"] ?? 0);
    $stats["orders"] = (int)($order_stats["total_orders"] ?? 0);
}

if ($can_view_customers) {
    $customer_stats = dashboard_fetch_one(
        $conn,
        "SELECT COUNT(*) AS total_customers
         FROM customer
         WHERE created_at >= ? AND created_at < ?",
        "ss",
        array($month_start, $next_month_start),
        array("total_customers" => 0)
    );

    $stats["customers"] = (int)($customer_stats["total_customers"] ?? 0);
}

if ($can_view_products) {
    $product_stats = dashboard_fetch_one(
        $conn,
        "SELECT COUNT(*) AS total_products
         FROM products
         WHERE created_at >= ? AND created_at < ?",
        "ss",
        array($month_start, $next_month_start),
        array("total_products" => 0)
    );

    $stats["products"] = (int)($product_stats["total_products"] ?? 0);
}

$low_stock_items = array();
if ($can_view_products) {
    $low_stock_items = dashboard_fetch_all(
        $conn,
        "SELECT
            p.id,
            p.product_name,
            p.product_code,
            pv.size,
            pv.color,
            pv.quantity
         FROM product_variant pv
         INNER JOIN products p ON p.id = pv.product_id
         WHERE p.is_active = 1
           AND pv.quantity <= 5
         ORDER BY pv.quantity ASC, p.product_name ASC
         LIMIT 6"
    );
}

$recent_inquiries = array();
if ($can_view_inquiries) {
    $can_assign_support_inquiry = admin_has_permission("Assign Support Inquiry");
    $recent_inquiries = dashboard_fetch_all(
        $conn,
        "SELECT
            si.id,
            si.subject,
            si.status,
            si.priority,
            si.created_at,
            c.first_name,
            c.last_name
         FROM support_inquiry si
         INNER JOIN customer c ON c.id = si.customer_id
         WHERE si.status IN ('OPEN', 'IN_PROGRESS')
           AND (? = 1 OR si.assigned_to_user_id = ?)
         ORDER BY si.created_at DESC
         LIMIT 5",
        "ii",
        array($can_assign_support_inquiry ? 1 : 0, $current_admin_id)
    );
}

$recent_return_requests = array();
if ($can_view_returns) {
    $recent_return_requests = dashboard_fetch_all(
        $conn,
        "SELECT
            rr.id,
            rr.type,
            rr.status,
            rr.requested_at,
            o.order_code,
            p.product_name,
            c.first_name,
            c.last_name
         FROM return_request rr
         INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
         INNER JOIN orders o ON o.order_id = oi.order_id
         INNER JOIN products p ON p.id = oi.product_id
         INNER JOIN customer c ON c.id = rr.customer_id
         ORDER BY rr.requested_at DESC
         LIMIT 5"
    );
}

include("../layout/header.php");
?>
<style>
    .dashboard-wrap {
        max-width: 1220px;
        margin: 0 auto;
        padding-bottom: 2rem;
    }

    .hero-card {
        background: linear-gradient(180deg, #fffdfa 0%, #fff7f1 100%);
        border: 1px solid #eadccf;
        border-radius: 24px;
        padding: 1.5rem 1.6rem;
        box-shadow: 0 16px 36px rgba(53, 26, 17, 0.08);
        margin-bottom: 1.2rem;
    }

    .hero-eyebrow {
        display: inline-block;
        margin: 0 0 0.8rem;
        color: var(--brand);
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .hero-title {
        margin: 0 0 0.45rem;
        font-family: "Prata", serif;
        font-size: clamp(1.6rem, 3.4vw, 2.35rem);
        line-height: 1.2;
        color: var(--ink);
    }

    .hero-text {
        max-width: 640px;
        margin: 0;
        color: #5a5049;
        line-height: 1.6;
        font-size: 0.95rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.2rem;
    }

    .stat-card,
    .panel-card {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: var(--shadow);
    }

    .stat-card {
        padding: 1rem;
        min-height: 152px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .stat-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.8rem;
    }

    .stat-label {
        margin: 0;
        color: var(--muted);
        font-size: 0.84rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.05rem;
        box-shadow: 0 12px 22px rgba(49, 28, 18, 0.14);
    }

    .stat-sales { background: linear-gradient(135deg, #1d7c54, #59b782); }
    .stat-orders { background: linear-gradient(135deg, #2f5f9d, #6f93d8); }
    .stat-customers { background: linear-gradient(135deg, #8e4c16, #d69a57); }
    .stat-products { background: linear-gradient(135deg, #843b34, #cf776c); }

    .stat-value {
        margin: 0.65rem 0 0.2rem;
        font-size: clamp(1.2rem, 2.4vw, 1.7rem);
        font-weight: 800;
        color: var(--ink);
        line-height: 1.1;
        word-break: break-word;
    }

    .stat-note {
        margin: 0;
        color: #544941;
        font-size: 0.88rem;
    }

    .panel-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 1rem;
    }

    .panel-card {
        padding: 1.15rem;
    }

    .panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.9rem;
    }

    .panel-title {
        margin: 0;
        font-family: "Prata", serif;
        font-size: 1.2rem;
        color: var(--ink);
    }

    .panel-link {
        color: var(--brand);
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
    }

    .panel-link:hover {
        text-decoration: underline;
    }

    .alert-list,
    .inquiry-list,
    .return-list {
        display: grid;
        gap: 0.8rem;
    }

    .alert-item,
    .inquiry-item,
    .return-item {
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 0.9rem 0.95rem;
        background: #fffaf6;
    }

    .alert-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8rem;
    }

    .item-title {
        margin: 0 0 0.18rem;
        font-weight: 800;
        color: #342925;
    }

    .item-meta {
        margin: 0;
        color: var(--muted);
        font-size: 0.88rem;
    }

    .qty-badge,
    .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 0.34rem 0.7rem;
        font-size: 0.78rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .qty-badge {
        background: #fde9d9;
        color: #9a471f;
    }

    .inquiry-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-top: 0.55rem;
    }

    .status-open {
        background: #fff3d6;
        color: #8a5a00;
    }

    .status-progress {
        background: #e7f0ff;
        color: #255aa8;
    }

    .status-return-requested {
        background: #fff3d6;
        color: #8a5a00;
    }

    .status-return-approved,
    .status-return-picked {
        background: #e7f0ff;
        color: #255aa8;
    }

    .status-return-refunded,
    .status-return-exchanged {
        background: #e8f8ef;
        color: #1f7a46;
    }

    .status-return-rejected {
        background: #fdeaea;
        color: #a63232;
    }

    .empty-state {
        margin: 0;
        border: 1px dashed var(--line);
        border-radius: 18px;
        padding: 1rem;
        text-align: center;
        color: var(--muted);
        background: #fcfaf7;
        font-weight: 700;
    }

    @media (max-width: 1100px) {
        .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .hero-card,
        .stat-card,
        .panel-card {
            border-radius: 20px;
        }

        .stats-grid,
        .panel-grid {
            grid-template-columns: 1fr;
        }

        .alert-item {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<section class="dashboard-wrap">
    <div class="hero-card">
        <div class="hero-eyebrow">Admin Dashboard</div>
        <h1 class="hero-title">Welcome back, <?php echo htmlspecialchars($first_name); ?></h1>
        <p class="hero-text">
            <?php if ($show_support_dashboard): ?>
                Your support workspace for <?php echo htmlspecialchars($month_label); ?> with open inquiries and return requests in one place.
            <?php else: ?>
                Your <?php echo htmlspecialchars($month_label); ?> overview with sales, orders, stock alerts, and unresolved inquiries in one place.
            <?php endif; ?>
        </p>
    </div>

    <?php if (!$show_support_dashboard): ?>
        <div class="stats-grid">
            <article class="stat-card">
                <div class="stat-top">
                    <div>
                        <p class="stat-label">Total Sales</p>
                        <h2 class="stat-value">
                            <?php echo $can_view_orders ? "Rs. " . number_format($stats["sales"], 2) : "No access"; ?>
                        </h2>
                    </div>
                    <span class="stat-icon stat-sales"><i class="fas fa-coins"></i></span>
                </div>
                <p class="stat-note">
                    <?php echo $can_view_orders ? "Current month sales from non-cancelled orders." : "Permission required to view sales summary."; ?>
                </p>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <div>
                        <p class="stat-label">Total Orders</p>
                        <h2 class="stat-value"><?php echo $can_view_orders ? number_format($stats["orders"]) : "No access"; ?></h2>
                    </div>
                    <span class="stat-icon stat-orders"><i class="fas fa-receipt"></i></span>
                </div>
                <p class="stat-note">
                    <?php echo $can_view_orders ? "Orders created in " . htmlspecialchars($month_label) . "." : "Permission required to view order summary."; ?>
                </p>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <div>
                        <p class="stat-label">Total Customers</p>
                        <h2 class="stat-value"><?php echo $can_view_customers ? number_format($stats["customers"]) : "No access"; ?></h2>
                    </div>
                    <span class="stat-icon stat-customers"><i class="fas fa-user-friends"></i></span>
                </div>
                <p class="stat-note">
                    <?php echo $can_view_customers ? "New customer registrations this month." : "Permission required to view customer summary."; ?>
                </p>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <div>
                        <p class="stat-label">Total Products</p>
                        <h2 class="stat-value"><?php echo $can_view_products ? number_format($stats["products"]) : "No access"; ?></h2>
                    </div>
                    <span class="stat-icon stat-products"><i class="fas fa-box-open"></i></span>
                </div>
                <p class="stat-note">
                    <?php echo $can_view_products ? "Products added in the current month." : "Permission required to view product summary."; ?>
                </p>
            </article>
        </div>
    <?php endif; ?>

    <div class="panel-grid">
        <?php if (!$show_support_dashboard): ?>
            <section class="panel-card">
                <div class="panel-head">
                    <h3 class="panel-title">Low Stock Alert</h3>
                    <?php if ($can_view_products): ?>
                        <a class="panel-link" href="../products/products.php">View products</a>
                    <?php endif; ?>
                </div>

                <?php if (!$can_view_products): ?>
                    <p class="empty-state">You do not have permission to view product stock alerts.</p>
                <?php elseif (!empty($low_stock_items)): ?>
                    <div class="alert-list">
                        <?php foreach ($low_stock_items as $item): ?>
                            <article class="alert-item">
                                <div>
                                    <p class="item-title"><?php echo htmlspecialchars($item["product_name"]); ?></p>
                                    <p class="item-meta">
                                        Code: <?php echo htmlspecialchars($item["product_code"]); ?>
                                        | Size: <?php echo htmlspecialchars((string)($item["size"] ?? "-")); ?>
                                        | Color: <?php echo htmlspecialchars(trim((string)($item["color"] ?? "")) !== "" ? $item["color"] : "-"); ?>
                                    </p>
                                </div>
                                <span class="qty-badge"><?php echo (int)$item["quantity"]; ?> left</span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state">No low stock items right now.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="panel-card">
                <div class="panel-head">
                <h3 class="panel-title"><?php echo admin_has_permission("Assign Support Inquiry") ? "Recent Unresolved Inquiries" : "My Assigned Inquiries"; ?></h3>
                <?php if ($can_view_inquiries): ?>
                    <a class="panel-link" href="../inquiry/admininquiry.php">Open inquiries</a>
                <?php endif; ?>
            </div>

            <?php if (!$can_view_inquiries): ?>
                <p class="empty-state">You do not have permission to view support inquiries.</p>
            <?php elseif (!empty($recent_inquiries)): ?>
                    <div class="inquiry-list">
                    <?php foreach ($recent_inquiries as $inquiry): ?>
                        <?php
                        $inquiry_status = strtoupper(trim((string)($inquiry["status"] ?? "OPEN")));
                        $status_class = $inquiry_status === "IN_PROGRESS" ? "status-progress" : "status-open";
                        ?>
                        <article class="inquiry-item">
                            <p class="item-title"><?php echo htmlspecialchars($inquiry["subject"]); ?></p>
                            <p class="item-meta">
                                <?php echo htmlspecialchars(trim(($inquiry["first_name"] ?? "") . " " . ($inquiry["last_name"] ?? ""))); ?>
                                | <?php echo htmlspecialchars(date("M d, Y h:i A", strtotime((string)$inquiry["created_at"]))); ?>
                            </p>
                            <div class="inquiry-meta-row">
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars($inquiry_status === "IN_PROGRESS" ? "IN PROGRESS" : str_replace("_", " ", $inquiry_status)); ?>
                                </span>
                                <?php if (admin_has_permission("View Support Inquiry")): ?>
                                    <a class="panel-link" href="../inquiry/view_inquiry.php?id=<?php echo (int)$inquiry["id"]; ?>">View inquiry</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state"><?php echo admin_has_permission("Assign Support Inquiry") ? "No unresolved inquiries at the moment." : "No inquiries are currently assigned to you."; ?></p>
            <?php endif; ?>
        </section>

        <?php if ($show_support_dashboard): ?>
            <section class="panel-card">
                <div class="panel-head">
                    <h3 class="panel-title">Recent Return Requests</h3>
                    <?php if ($can_view_returns): ?>
                        <a class="panel-link" href="../returns/returns.php">Open returns</a>
                    <?php endif; ?>
                </div>

                <?php if (!$can_view_returns): ?>
                    <p class="empty-state">You do not have permission to view return requests.</p>
                <?php elseif (!empty($recent_return_requests)): ?>
                    <div class="return-list">
                        <?php foreach ($recent_return_requests as $request): ?>
                            <?php
                            $return_status_key = strtolower(str_replace("_", "-", (string)$request["status"]));
                            $return_status_class = "status-return-" . $return_status_key;
                            ?>
                            <article class="return-item">
                                <p class="item-title"><?php echo htmlspecialchars($request["product_name"]); ?></p>
                                <p class="item-meta">
                                    <?php echo htmlspecialchars(trim(($request["first_name"] ?? "") . " " . ($request["last_name"] ?? ""))); ?>
                                    | Order: <?php echo htmlspecialchars($request["order_code"]); ?>
                                    | <?php echo htmlspecialchars(date("M d, Y h:i A", strtotime((string)$request["requested_at"]))); ?>
                                </p>
                                <div class="inquiry-meta-row">
                                    <span class="status-badge <?php echo htmlspecialchars($return_status_class); ?>">
                                        <?php echo htmlspecialchars(str_replace("_", " ", (string)$request["status"])); ?>
                                    </span>
                                    <?php if (admin_has_permission("View Return Request")): ?>
                                        <a class="panel-link" href="../returns/view_return_request.php?id=<?php echo (int)$request["id"]; ?>">View request</a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state">No return requests at the moment.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>


