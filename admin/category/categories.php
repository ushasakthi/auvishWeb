<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Category Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Category added successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Category updated successfully.";
    } elseif ($_GET["success"] === "enabled") {
        $success_message = "Category enabled successfully.";
    } elseif ($_GET["success"] === "disabled") {
        $success_message = "Category disabled successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "empty_name") {
        $error_message = "Category name is required.";
    } elseif ($_GET["error"] === "toggle_failed") {
        $error_message = "Failed to update category status.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    }
}

if (isset($_GET["toggle_id"], $_GET["state"])) {
    $toggle_id = (int)$_GET["toggle_id"];
    $state = (int)$_GET["state"] === 1 ? 1 : 0;
    $toggle_permission = $state === 1 ? "Active Category" : "Disable Category";

    if (!admin_has_permission($toggle_permission)) {
        header("Location: categories.php?error=no_permission");
        exit;
    }

    if ($toggle_id > 0) {
        $before_state = null;
        $before_stmt = $conn->prepare("SELECT is_active FROM category WHERE id = ?");
        if ($before_stmt) {
            $before_stmt->bind_param("i", $toggle_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            if ($before_result && $before_result->num_rows > 0) {
                $before_row = $before_result->fetch_assoc();
                $before_state = (int)$before_row["is_active"];
            }
            $before_stmt->close();
        }

        $toggle_stmt = $conn->prepare("UPDATE category SET is_active = ? WHERE id = ?");
        if ($toggle_stmt) {
            $toggle_stmt->bind_param("ii", $state, $toggle_id);
            if ($toggle_stmt->execute()) {
                $toggle_stmt->close();
                $from_text = $before_state === null ? "Unknown" : ($before_state === 1 ? "Enabled" : "Disabled");
                $to_text = $state === 1 ? "Enabled" : "Disabled";
                admin_log_activity($conn, "UPDATE", "Changed category #{$toggle_id} status: {$from_text} -> {$to_text}");
                $result_key = $state === 1 ? "enabled" : "disabled";
                header("Location: categories.php?success=" . $result_key);
                exit;
            }
            $toggle_stmt->close();
        }
    }

    header("Location: categories.php?error=toggle_failed");
    exit;
}

$categories_result = $conn->query("SELECT id, name, image, is_active FROM category ORDER BY id DESC");

include("../layout/header.php");
?>

<style>
  .category-wrap {
    max-width: 1040px;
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

  .card-box {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .table-toolbar {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 0.8rem;
  }

  .create-btn {
    display: inline-block;
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    text-decoration: none;
  }

  .create-btn:hover {
    opacity: 0.92;
    color: #fff;
    text-decoration: none;
  }

  .category-table {
    width: 100%;
    border-collapse: collapse;
  }

  .category-table th,
  .category-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
    vertical-align: middle;
  }

  .category-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .thumb {
    width: 58px;
    height: 58px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--line);
    background: #f6f2ed;
  }

  .status-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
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
    margin-right: 0.65rem;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .empty-state {
    text-align: center;
    padding: 1rem;
    color: var(--muted);
    font-weight: 700;
  }
</style>

<section class="category-wrap">
  <h1 class="page-title">Category <span>Management</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="table-toolbar">
    <?php if (admin_has_permission("Add Category")): ?>
      <a class="create-btn" href="create_category.php">Create Category</a>
    <?php endif; ?>
  </div>

  <div class="card-box">
    <table class="category-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Image</th>
          <th>Category Name</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($categories_result && $categories_result->num_rows > 0): ?>
        <?php while ($category = $categories_result->fetch_assoc()): ?>
          <?php
            $is_active = (int)$category["is_active"] === 1;
            $status_class = $is_active ? "status-on" : "status-off";
            $status_text = $is_active ? "Enabled" : "Disabled";
            $toggle_state = $is_active ? 0 : 1;
            $toggle_text = $is_active ? "Disable" : "Enable";
            $image_src = "../uploads/" . ($category["image"] ?? "");
          ?>
          <tr>
            <td><?php echo (int)$category["id"]; ?></td>
            <td>
              <?php if (!empty($category["image"])): ?>
                <img class="thumb" src="<?php echo htmlspecialchars($image_src); ?>" alt="Category Image">
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($category["name"]); ?></td>
            <td><span class="status-pill <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
            <td>
              <?php if (admin_has_permission("Edit Category")): ?>
                <a class="action-link" href="edit_category.php?id=<?php echo (int)$category["id"]; ?>">Edit</a>
              <?php endif; ?>
              <?php if (($toggle_state === 0 && admin_has_permission("Disable Category")) || ($toggle_state === 1 && admin_has_permission("Active Category"))): ?>
                <a class="action-link" href="categories.php?toggle_id=<?php echo (int)$category["id"]; ?>&state=<?php echo $toggle_state; ?>">
                  <?php echo $toggle_text; ?>
                </a>
              <?php endif; ?>
              <?php if (!admin_has_permission("Edit Category") && !(($toggle_state === 0 && admin_has_permission("Disable Category")) || ($toggle_state === 1 && admin_has_permission("Active Category")))): ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="5">No categories found.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
