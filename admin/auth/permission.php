<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set("Asia/Colombo");

function admin_forbidden($message = "You do not have permission to access this page.")
{
    http_response_code(403);
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>Permission Denied</title><style>body{font-family:Manrope,Arial,sans-serif;background:#f8f4ef;color:#1e1a17;display:grid;place-items:center;min-height:100vh;margin:0;padding:1rem}.box{max-width:560px;width:100%;background:#fff;border:1px solid #e8ddd4;border-radius:14px;padding:1rem;text-align:center}.btn{display:inline-block;margin-top:.8rem;padding:.55rem .9rem;border-radius:10px;background:#9f3d2a;color:#fff;text-decoration:none;font-weight:700}</style></head><body><div class=\"box\"><h2>Permission Denied</h2><p>"
        . htmlspecialchars($message)
        . "</p><a class=\"btn\" href=\"../dashboard/index.php\">Back to Dashboard</a></div></body></html>";
    exit;
}

function admin_get_permission_names()
{
    static $permission_names = null;

    if ($permission_names !== null) {
        return $permission_names;
    }

    $permission_names = array();
    $role_id = (int)($_SESSION["admin_role_id"] ?? 0);
    if ($role_id <= 0) {
        return $permission_names;
    }

    $conn = new mysqli("localhost", "root", "1234", "auvishWeb");
    if ($conn->connect_error) {
        return $permission_names;
    }

    $stmt = $conn->prepare(
        "SELECT p.perm_name
         FROM role_permission rp
         INNER JOIN permission p ON p.id = rp.permission_id
         WHERE rp.role_id = ?"
    );

    if ($stmt) {
        $stmt->bind_param("i", $role_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $permission_names[] = $row["perm_name"];
        }
        $stmt->close();
    }

    $conn->close();
    return $permission_names;
}

function admin_has_permission($perm_name)
{
    return in_array($perm_name, admin_get_permission_names(), true);
}

function admin_has_any_permission($perm_names)
{
    foreach ($perm_names as $perm_name) {
        if (admin_has_permission($perm_name)) {
            return true;
        }
    }
    return false;
}

function admin_get_permission_categories()
{
    return array(
        "User Roles" => array(
            "User Role Summary",
            "Add User Role",
            "Edit User Role",
            "Delete User Role",
            "View User Role",
        ),
        "System Users" => array(
            "View System Summary",
            "View System Users",
            "Create System User",
            "Edit System User",
            "View System User",
            "Disable System User",
            "Active System User",
            "Send System User Verification Email",
        ),
        "Brand" => array(
            "View Brand Summary",
            "Add Brand",
            "Edit Brand",
            "Disable Brand",
            "Active Brand",
        ),
        "Category" => array(
            "View Category Summary",
            "Add Category",
            "Edit Category",
            "Disable Category",
            "Active Category",
        ),
        "Products" => array(
            "View Product Summary",
            "Add Product",
            "View Product",
            "Edit Product",
            "Disable Product",
            "Active Product",
        ),
        "Promotions" => array(
            "View Promotion Summary",
            "Add Promotion",
            "View Promotion",
            "Edit Promotion",
            "Disable Promotion",
            "Active Promotion",
        ),
        "Orders" => array(
            "View Order Summary",
            "View Order",
            "Update Order Status",
        ),
        "Returns" => array(
            "View Return Request Summary",
            "View Return Request",
            "Update Return Request Status",
        ),
        "Inquiry" => array(
            "View Support Inquiry Summary",
            "View Support Inquiry",
            "Update Support Inquiry",
            "Assign Support Inquiry",
        ),
        "Customers" => array(
            "View Customer Summary",
            "View Customer",
            "Disable Customer",
            "Active Customer",
            "Send Customer Verification Email",
        ),
        "Reports" => array(
            "View Sales Report",
            "View Order Report",
            "View Inventory Report",
            "View Customer Report",
        ),
    );
}

function admin_get_permission_category_name($permission_name)
{
    foreach (admin_get_permission_categories() as $category => $permissions) {
        if (in_array($permission_name, $permissions, true)) {
            return $category;
        }
    }

    return "Other";
}

function admin_has_any_permission_in_category($category)
{
    $category_permissions = admin_get_permission_categories();

    if (!isset($category_permissions[$category])) {
        return false;
    }

    return admin_has_any_permission($category_permissions[$category]);
}

function admin_require_permission($perm_name)
{
    if (!admin_has_permission($perm_name)) {
        admin_forbidden("You do not have permission: " . $perm_name);
    }
}

function admin_require_any_permission($perm_names, $message = "You do not have permission to access this page.")
{
    if (!admin_has_any_permission($perm_names)) {
        admin_forbidden($message);
    }
}

