<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View User Role");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: user_roles.php");
    exit;
}

$managed_permissions = array(
    "Add User Role",
    "Edit User Role",
    "Delete User Role",
    "View User Role",
    "User Role Summary",
    "View System Summary",
    "Create System User",
    "Edit System User",
    "Disable System User",
    "Active System User",
    "View System User",
    "Send System User Verification Email",
    "View Brand Summary",
    "Add Brand",
    "Edit Brand",
    "Disable Brand",
    "Active Brand",
    "View Category Summary",
    "Add Category",
    "Edit Category",
    "Disable Category",
    "Active Category",
    "View Product Summary",
    "Add Product",
    "View Product",
    "Edit Product",
    "Disable Product",
    "Active Product",
    "View Promotion Summary",
    "Add Promotion",
    "View Promotion",
    "Edit Promotion",
    "Disable Promotion",
    "Active Promotion",
    "View Order Summary",
    "View Order",
    "Update Order Status",
    "View Return Request Summary",
    "View Return Request",
    "Update Return Request Status",
    "View Support Inquiry Summary",
    "View Support Inquiry",
    "Update Support Inquiry",
    "Assign Support Inquiry",
    "View Customer Summary",
    "View Customer",
    "Disable Customer",
    "Active Customer",
    "Send Customer Verification Email",
    "View Sales Report",
    "View Order Report",
    "View Inventory Report",
    "View Customer Report",
);

$permission_categories = admin_get_permission_categories();
$permission_category_names = array_keys($permission_categories);

$updated_message = "";
$error_message = "";

if (isset($_GET["updated"]) && $_GET["updated"] === "1") {
    $updated_message = "Role updated successfully.";
}
if (isset($_GET["perm"]) && $_GET["perm"] === "enabled") {
    $updated_message = "Permission enabled successfully.";
}
if (isset($_GET["perm"]) && $_GET["perm"] === "disabled") {
    $updated_message = "Permission disabled successfully.";
}
if (isset($_GET["perm"]) && $_GET["perm"] === "failed") {
    $error_message = "Failed to update permission.";
}

if (isset($_GET["permission_id"], $_GET["enable"])) {
    if (!admin_has_permission("Edit User Role")) {
        header("Location: view_user_role.php?id=$id&perm=failed");
        exit;
    }

    $permission_id = (int)$_GET["permission_id"];
    $enable = (int)$_GET["enable"] === 1 ? 1 : 0;

    if ($permission_id > 0) {
        $role_name_for_log = "";
        $role_stmt = $conn->prepare("SELECT role_name FROM user_roles WHERE id = ? LIMIT 1");
        if ($role_stmt) {
            $role_stmt->bind_param("i", $id);
            $role_stmt->execute();
            $role_result = $role_stmt->get_result();
            $role_row = $role_result ? $role_result->fetch_assoc() : null;
            $role_name_for_log = trim($role_row["role_name"] ?? "");
            $role_stmt->close();
        }

        $perm_stmt = $conn->prepare("SELECT id, perm_name FROM permission WHERE id = ? LIMIT 1");
        if ($perm_stmt) {
            $perm_stmt->bind_param("i", $permission_id);
            $perm_stmt->execute();
            $perm_result = $perm_stmt->get_result();
            $perm_row = $perm_result->fetch_assoc();
            $perm_stmt->close();

            if ($perm_row && in_array($perm_row["perm_name"], $managed_permissions, true)) {
                if ($enable === 1) {
                    $exists_stmt = $conn->prepare("SELECT id FROM role_permission WHERE role_id = ? AND permission_id = ? LIMIT 1");
                    if ($exists_stmt) {
                        $exists_stmt->bind_param("ii", $id, $permission_id);
                        $exists_stmt->execute();
                        $exists_result = $exists_stmt->get_result();
                        $exists = $exists_result->fetch_assoc();
                        $exists_stmt->close();

                        if (!$exists) {
                            $insert_stmt = $conn->prepare("INSERT INTO role_permission (role_id, permission_id) VALUES (?, ?)");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("ii", $id, $permission_id);
                                $ok = $insert_stmt->execute();
                                $insert_stmt->close();
                                if (!$ok) {
                                    header("Location: view_user_role.php?id=$id&perm=failed");
                                    exit;
                                }
                                admin_log_activity(
                                    $conn,
                                    "UPDATE",
                                    "Enabled permission '{$perm_row["perm_name"]}' for role #{$id} (" . ($role_name_for_log !== "" ? $role_name_for_log : "-") . ")"
                                );
                            } else {
                                header("Location: view_user_role.php?id=$id&perm=failed");
                                exit;
                            }
                        }

                        header("Location: view_user_role.php?id=$id&perm=enabled");
                        exit;
                    }
                } else {
                    $delete_stmt = $conn->prepare("DELETE FROM role_permission WHERE role_id = ? AND permission_id = ?");
                    if ($delete_stmt) {
                        $delete_stmt->bind_param("ii", $id, $permission_id);
                        $ok = $delete_stmt->execute();
                        $delete_stmt->close();
                        if ($ok) {
                            admin_log_activity(
                                $conn,
                                "UPDATE",
                                "Disabled permission '{$perm_row["perm_name"]}' for role #{$id} (" . ($role_name_for_log !== "" ? $role_name_for_log : "-") . ")"
                            );
                            header("Location: view_user_role.php?id=$id&perm=disabled");
                            exit;
                        }
                    }
                }
            }
        }
    }

    header("Location: view_user_role.php?id=$id&perm=failed");
    exit;
}

$stmt = $conn->prepare("SELECT id, role_name FROM user_roles WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$role = $result->fetch_assoc();
$stmt->close();

if ($role) {
    admin_log_activity($conn, "VIEW", "Viewed user role #{$id} (" . ($role["role_name"] ?? "-") . ")");
}

$permissions = array();
$perm_result = $conn->query("SELECT id, perm_name FROM permission ORDER BY id ASC");
if ($perm_result) {
    while ($row = $perm_result->fetch_assoc()) {
        if (in_array($row["perm_name"], $managed_permissions, true)) {
            $row["category_name"] = admin_get_permission_category_name($row["perm_name"]);
            $permissions[] = $row;
        }
    }
}

$assigned_ids = array();
$assigned_stmt = $conn->prepare("SELECT permission_id FROM role_permission WHERE role_id = ?");
if ($assigned_stmt) {
    $assigned_stmt->bind_param("i", $id);
    $assigned_stmt->execute();
    $assigned_result = $assigned_stmt->get_result();
    while ($a = $assigned_result->fetch_assoc()) {
        $assigned_ids[] = (int)$a["permission_id"];
    }
    $assigned_stmt->close();
}

include("../layout/header.php");
?>

<style>
  .role-view-wrap {
    max-width: 900px;
    margin: 1rem auto 0;
  }

  .page-title {
    font-family: "Prata", serif;
    color: var(--ink);
    font-size: clamp(1.45rem, 2.6vw, 2rem);
    margin-bottom: 0.85rem;
    text-align: center;
  }

  .page-title span {
    color: var(--brand);
  }

  .message-box {
    border-radius: 12px;
    padding: 0.7rem 0.8rem;
    margin-bottom: 0.85rem;
    font-weight: 700;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }

  .success-message {
    color: #1f7a46;
  }

  .error-message {
    color: #a63232;
  }

  .detail-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
    margin-bottom: 1rem;
  }

  .detail-item {
    margin-bottom: 0.7rem;
  }

  .detail-item strong {
    color: #3f342d;
  }

  .permission-table {
    width: 100%;
    border-collapse: collapse;
  }

  .permission-filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.8rem;
    margin-bottom: 1rem;
    align-items: end;
  }

  .filter-field {
    flex: 1 1 240px;
  }

  .filter-field label {
    display: block;
    margin-bottom: 0.35rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: #5f5248;
  }

  .filter-field input,
  .filter-field select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fffdf9;
    padding: 0.75rem 0.85rem;
    font: inherit;
    color: var(--ink);
  }

  .filter-summary {
    margin-bottom: 0.85rem;
    font-size: 0.88rem;
    color: var(--muted);
  }

  .permission-table-wrap {
    max-height: 420px;
    overflow-y: auto;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
  }

  .permission-table th,
  .permission-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
  }

  .permission-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
    position: sticky;
    top: 0;
    z-index: 1;
  }

  .status-pill {
    display: inline-block;
    border-radius: 999px;
    padding: 0.2rem 0.55rem;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status-on {
    color: #1f7a46;
    background: #e8f8ef;
  }

  .status-off {
    color: #a63232;
    background: #fdeaea;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.8rem;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .permission-empty-state {
    display: none;
    margin-top: 0.85rem;
    border: 1px dashed var(--line);
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
    color: var(--muted);
    background: #fff;
  }
</style>

<section class="role-view-wrap">
  <h1 class="page-title">User Role <span>Details</span></h1>

  <?php if ($updated_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($updated_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <?php if (!$role): ?>
    <div class="message-box error-message">Role not found.</div>
    <a class="action-link" href="user_roles.php">Back to User Roles</a>
  <?php else: ?>
    <div class="detail-card">
      <div class="detail-item"><strong>ID:</strong> <?php echo (int)$role["id"]; ?></div>
      <div class="detail-item"><strong>Role Name:</strong> <?php echo htmlspecialchars($role["role_name"]); ?></div>
      <a class="action-link" href="edit_user_role.php?id=<?php echo (int)$role["id"]; ?>">Edit Role</a>
      <a class="action-link" href="user_roles.php">Back to User Roles</a>
    </div>

    <div class="detail-card">
      <div class="detail-item"><strong>Permissions</strong></div>

      <?php if (count($permissions) === 0): ?>
        <div class="message-box error-message">No matching permissions found. Run the SQL seed query first.</div>
      <?php else: ?>
        <div class="permission-filter-bar">
          <div class="filter-field">
            <label for="permissionSearch">Search Permissions</label>
            <input type="search" id="permissionSearch" placeholder="Search by permission name">
          </div>
          <div class="filter-field">
            <label for="permissionCategoryFilter">Permission Category</label>
            <select id="permissionCategoryFilter">
              <option value="">All Categories</option>
              <?php foreach ($permission_category_names as $category_name): ?>
                <option value="<?php echo htmlspecialchars($category_name); ?>"><?php echo htmlspecialchars($category_name); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="filter-summary" id="permissionFilterSummary">
          Showing <?php echo count($permissions); ?> of <?php echo count($permissions); ?> permissions
        </div>

        <div class="permission-table-wrap" id="permissionTableWrap">
          <table class="permission-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Permission</th>
                <th>Category</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($permissions as $perm): ?>
                <?php $enabled = in_array((int)$perm["id"], $assigned_ids, true); ?>
                <tr
                  id="permission-row-<?php echo (int)$perm["id"]; ?>"
                  data-permission-id="<?php echo (int)$perm["id"]; ?>"
                  data-permission-name="<?php echo htmlspecialchars(strtolower($perm["perm_name"]), ENT_QUOTES); ?>"
                  data-category-name="<?php echo htmlspecialchars($perm["category_name"], ENT_QUOTES); ?>"
                >
                  <td><?php echo (int)$perm["id"]; ?></td>
                  <td><?php echo htmlspecialchars($perm["perm_name"]); ?></td>
                  <td><?php echo htmlspecialchars($perm["category_name"]); ?></td>
                  <td>
                    <span class="status-pill <?php echo $enabled ? "status-on" : "status-off"; ?>">
                      <?php echo $enabled ? "Enabled" : "Disabled"; ?>
                    </span>
                  </td>
                  <td>
                    <?php if (admin_has_permission("Edit User Role")): ?>
                      <?php if ($enabled): ?>
                        <a class="action-link permission-toggle-link" href="view_user_role.php?id=<?php echo (int)$role["id"]; ?>&permission_id=<?php echo (int)$perm["id"]; ?>&enable=0">Disable</a>
                      <?php else: ?>
                        <a class="action-link permission-toggle-link" href="view_user_role.php?id=<?php echo (int)$role["id"]; ?>&permission_id=<?php echo (int)$perm["id"]; ?>&enable=1">Enable</a>
                      <?php endif; ?>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="permission-empty-state" id="permissionEmptyState">No permissions match the current search and category filter.</div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<script>
  (function () {
    var wrap = document.getElementById("permissionTableWrap");
    var searchInput = document.getElementById("permissionSearch");
    var categoryFilter = document.getElementById("permissionCategoryFilter");
    var summary = document.getElementById("permissionFilterSummary");
    var emptyState = document.getElementById("permissionEmptyState");

    if (!wrap || !searchInput || !categoryFilter || !summary || !emptyState) {
      return;
    }

    var storageKey = "role_permission_scroll_<?php echo (int)$role["id"]; ?>";
    var rows = Array.prototype.slice.call(document.querySelectorAll(".permission-table tbody tr"));
    var savedStateRaw = sessionStorage.getItem(storageKey);

    if (savedStateRaw) {
      try {
        var savedState = JSON.parse(savedStateRaw);
        if (typeof savedState.scrollTop === "number") {
          wrap.scrollTop = savedState.scrollTop;
        }

        if (savedState.permissionId) {
          var activeRow = document.getElementById("permission-row-" + savedState.permissionId);
          if (activeRow) {
            activeRow.scrollIntoView({ block: "nearest" });
          }
        }

        if (typeof savedState.searchTerm === "string") {
          searchInput.value = savedState.searchTerm;
        }

        if (typeof savedState.categoryName === "string") {
          categoryFilter.value = savedState.categoryName;
        }
      } catch (error) {
        sessionStorage.removeItem(storageKey);
      }
    }

    function saveState(permissionId) {
      sessionStorage.setItem(storageKey, JSON.stringify({
        scrollTop: wrap.scrollTop,
        permissionId: permissionId || "",
        searchTerm: searchInput.value,
        categoryName: categoryFilter.value
      }));
    }

    function applyFilters() {
      var searchTerm = searchInput.value.trim().toLowerCase();
      var selectedCategory = categoryFilter.value;
      var visibleCount = 0;

      rows.forEach(function (row) {
        var permissionName = (row.getAttribute("data-permission-name") || "").toLowerCase();
        var categoryName = row.getAttribute("data-category-name") || "";
        var matchesSearch = searchTerm === "" || permissionName.indexOf(searchTerm) !== -1;
        var matchesCategory = selectedCategory === "" || categoryName === selectedCategory;
        var shouldShow = matchesSearch && matchesCategory;

        row.style.display = shouldShow ? "" : "none";
        if (shouldShow) {
          visibleCount += 1;
        }
      });

      summary.textContent = "Showing " + visibleCount + " of " + rows.length + " permissions";
      emptyState.style.display = visibleCount === 0 ? "block" : "none";
      saveState("");
    }

    searchInput.addEventListener("input", applyFilters);
    categoryFilter.addEventListener("change", applyFilters);

    var toggleLinks = document.querySelectorAll(".permission-toggle-link");
    toggleLinks.forEach(function (link) {
      link.addEventListener("click", function () {
        var row = link.closest("tr");
        var permissionId = row ? row.getAttribute("data-permission-id") : "";
        saveState(permissionId);
      });
    });

    applyFilters();
  })();
</script>

<?php
$conn->close();
include("../layout/footer.php");
?>
