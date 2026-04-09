<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Edit User Role");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: user_roles.php");
    exit;
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $role_name = trim($_POST["role_name"] ?? "");

    if ($role_name === "") {
        $error_message = "Role name is required.";
    } else {
        $before_stmt = $conn->prepare("SELECT role_name FROM user_roles WHERE id = ? LIMIT 1");
        $old_role_name = "";
        if ($before_stmt) {
            $before_stmt->bind_param("i", $id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_role = $before_result ? $before_result->fetch_assoc() : null;
            $old_role_name = trim($before_role["role_name"] ?? "");
            $before_stmt->close();
        }

        $stmt = $conn->prepare("UPDATE user_roles SET role_name = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $role_name, $id);
            if ($stmt->execute()) {
                $stmt->close();
                admin_log_activity(
                    $conn,
                    "UPDATE",
                    "Updated user role #{$id} name: " . ($old_role_name !== "" ? $old_role_name : "-") . " -> {$role_name}"
                );
                header("Location: view_user_role.php?id=$id&updated=1");
                exit;
            }
            $error_message = "Failed to update role.";
            $stmt->close();
        } else {
            $error_message = "Failed to prepare query.";
        }
    }
}

$stmt = $conn->prepare("SELECT id, role_name FROM user_roles WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$role = $result->fetch_assoc();
$stmt->close();

if (!$role) {
    header("Location: user_roles.php");
    exit;
}

include("../layout/header.php");
?>

<style>
  .role-edit-wrap {
    max-width: 800px;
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

  .error-message {
    color: #a63232;
  }

  .form-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
  }

  .form-card label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .form-card input[type="text"] {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 0.75rem;
    margin-right: 0.6rem;
  }

  .cancel-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
  }

  .cancel-link:hover {
    text-decoration: underline;
  }
</style>

<section class="role-edit-wrap">
  <h1 class="page-title">Edit User <span>Role</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST">
      <label for="role_name">Role Name</label>
      <input type="text" id="role_name" name="role_name" value="<?php echo htmlspecialchars($role["role_name"]); ?>" required>
      <button class="submit-btn" type="submit">Update Role</button>
      <a class="cancel-link" href="view_user_role.php?id=<?php echo (int)$role["id"]; ?>">Cancel</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
