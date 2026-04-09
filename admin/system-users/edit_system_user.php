<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Edit System User");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: system_users.php");
    exit;
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $role_id = (int)($_POST["role_id"] ?? 0);
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($role_id <= 0 || $first_name === "" || $last_name === "") {
        $error_message = "Role, first name and last name are required.";
    } else {
        $before_stmt = $conn->prepare("SELECT role_id, email, first_name, last_name, phone FROM system_users WHERE id = ?");
        $before_user = null;
        if ($before_stmt) {
            $before_stmt->bind_param("i", $id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_user = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        if (!$before_user) {
            $error_message = "System user not found.";
        } else {
            $email = trim((string)($before_user["email"] ?? ""));
        $update_stmt = $conn->prepare(
            "UPDATE system_users SET role_id = ?, email = ?, first_name = ?, last_name = ?, phone = ? WHERE id = ?"
        );
        if ($update_stmt) {
            $update_stmt->bind_param("issssi", $role_id, $email, $first_name, $last_name, $phone, $id);
        }

        if (isset($update_stmt) && $update_stmt) {
            if ($update_stmt->execute()) {
                $update_stmt->close();
                if ($before_user) {
                    $old_full_name = trim(($before_user["first_name"] ?? "") . " " . ($before_user["last_name"] ?? ""));
                    $new_full_name = trim($first_name . " " . $last_name);
                    $description = "Updated system user #{$id}"
                        . ", role_id: " . (int)$before_user["role_id"] . " -> {$role_id}"
                        . ", email: " . ($before_user["email"] ?? "-") . " -> {$email}"
                        . ", name: " . ($old_full_name !== "" ? $old_full_name : "-") . " -> " . ($new_full_name !== "" ? $new_full_name : "-")
                        . ", phone: " . (($before_user["phone"] ?? "") !== "" ? $before_user["phone"] : "-") . " -> " . ($phone !== "" ? $phone : "-");
                    admin_log_activity($conn, "UPDATE", $description);
                }
                header("Location: view_system_user.php?id=$id&updated=1");
                exit;
            }

            if ((int)$conn->errno === 1062) {
                $error_message = "Email already exists.";
            } else {
                $error_message = "Failed to update system user.";
            }
            $update_stmt->close();
        } else {
            $error_message = "Failed to prepare update query.";
        }
        }
    }
}

$roles_result = $conn->query("SELECT id, role_name FROM user_roles ORDER BY role_name ASC");

$stmt = $conn->prepare("SELECT id, role_id, email, first_name, last_name, phone, is_active FROM system_users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: system_users.php");
    exit;
}

include("../layout/header.php");
?>

<style>
  .user-edit-wrap {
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

  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.8rem;
  }

  .form-group label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .form-group input,
  .form-group select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .form-group input[readonly] {
    background: #f5f1ed;
    color: #6b625b;
  }

  .checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    margin-top: 0.2rem;
    font-weight: 700;
    color: #3f342d;
  }

  .full-width {
    grid-column: span 2;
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

  @media (max-width: 768px) {
    .form-grid {
      grid-template-columns: 1fr;
    }

    .full-width {
      grid-column: span 1;
    }
  }
</style>

<section class="user-edit-wrap">
  <h1 class="page-title">Edit System <span>User</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label for="role_id">Role</label>
          <select id="role_id" name="role_id" required>
            <option value="">Select role</option>
            <?php if ($roles_result && $roles_result->num_rows > 0): ?>
              <?php while ($role = $roles_result->fetch_assoc()): ?>
                <option value="<?php echo (int)$role["id"]; ?>" <?php echo ((int)$role["id"] === (int)$user["role_id"]) ? "selected" : ""; ?>>
                  <?php echo htmlspecialchars($role["role_name"]); ?>
                </option>
              <?php endwhile; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email_display" value="<?php echo htmlspecialchars($user["email"]); ?>" readonly>
        </div>

        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user["phone"] ?? ""); ?>">
        </div>

        <div class="form-group">
          <label for="first_name">First Name</label>
          <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user["first_name"] ?? ""); ?>" required>
        </div>

        <div class="form-group">
          <label for="last_name">Last Name</label>
          <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user["last_name"] ?? ""); ?>" required>
        </div>

      </div>

      <button class="submit-btn" type="submit">Update User</button>
      <a class="cancel-link" href="view_system_user.php?id=<?php echo (int)$user["id"]; ?>">Cancel</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
