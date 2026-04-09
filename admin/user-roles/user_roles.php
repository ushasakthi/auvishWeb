<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("User Role Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Role added successfully.";
    } elseif ($_GET["success"] === "deleted") {
        $success_message = "Role deleted successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "role_in_use") {
        $error_message = "Cannot delete this role because it is assigned to one or more system users.";
    } elseif ($_GET["error"] === "delete_failed") {
        $error_message = "Failed to delete role.";
    } elseif ($_GET["error"] === "add_failed") {
        $error_message = "Failed to add role.";
    } elseif ($_GET["error"] === "empty_role") {
        $error_message = "Role name is required.";
    } elseif ($_GET["error"] === "prepare_failed") {
        $error_message = "Failed to prepare query.";
    } elseif ($_GET["error"] === "no_permission") {
        $error_message = "You do not have permission for this action.";
    }
}

if (isset($_GET["delete_id"])) {
    if (!admin_has_permission("Delete User Role")) {
        header("Location: user_roles.php?error=no_permission");
        exit;
    }

    $delete_id = (int)$_GET["delete_id"];

    if ($delete_id > 0) {
        $role_name = "";
        $before_stmt = $conn->prepare("SELECT role_name FROM user_roles WHERE id = ? LIMIT 1");
        if ($before_stmt) {
            $before_stmt->bind_param("i", $delete_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_role = $before_result ? $before_result->fetch_assoc() : null;
            $role_name = trim($before_role["role_name"] ?? "");
            $before_stmt->close();
        }

        $delete_stmt = $conn->prepare("DELETE FROM user_roles WHERE id = ?");
        if ($delete_stmt) {
            $delete_stmt->bind_param("i", $delete_id);
            if ($delete_stmt->execute()) {
                $delete_stmt->close();
                admin_log_activity(
                    $conn,
                    "DELETE",
                    "Deleted user role #{$delete_id} (role_name: " . ($role_name !== "" ? $role_name : "-") . ")"
                );
                header("Location: user_roles.php?success=deleted");
                exit;
            } else {
                if ((int)$conn->errno === 1451) {
                    $delete_stmt->close();
                    header("Location: user_roles.php?error=role_in_use");
                    exit;
                } else {
                    $delete_stmt->close();
                    header("Location: user_roles.php?error=delete_failed");
                    exit;
                }
            }
            $delete_stmt->close();
        } else {
            header("Location: user_roles.php?error=prepare_failed");
            exit;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!admin_has_permission("Add User Role")) {
        header("Location: user_roles.php?error=no_permission");
        exit;
    }

    $role_name = trim($_POST["role_name"] ?? "");

    if ($role_name === "") {
        header("Location: user_roles.php?error=empty_role");
        exit;
    } else {
        $stmt = $conn->prepare("INSERT INTO user_roles (role_name) VALUES (?)");
        if ($stmt) {
            $stmt->bind_param("s", $role_name);
            if ($stmt->execute()) {
                $new_role_id = (int)$conn->insert_id;
                $stmt->close();
                admin_log_activity($conn, "CREATE", "Created user role #{$new_role_id} (role_name: {$role_name})");
                header("Location: user_roles.php?success=added");
                exit;
            } else {
                $stmt->close();
                header("Location: user_roles.php?error=add_failed");
                exit;
            }
            $stmt->close();
        } else {
            header("Location: user_roles.php?error=prepare_failed");
            exit;
        }
    }
}

$roles = $conn->query("SELECT id, role_name FROM user_roles ORDER BY id DESC");

include("../layout/header.php");
?>

<style>
  .role-wrap {
    max-width: 980px;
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

  .card-box label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .card-box input[type="text"] {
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
  }

  .role-table {
    width: 100%;
    border-collapse: collapse;
  }

  .role-table th,
  .role-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
  }

  .role-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .role-table tr:last-child td {
    border-bottom: none;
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

<section class="role-wrap">
  <h1 class="page-title">User <span>Roles</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="card-box">
    <?php if (admin_has_permission("Add User Role")): ?>
      <form method="POST">
        <label for="role_name">Add New Role</label>
        <input type="text" id="role_name" name="role_name" placeholder="Enter role name" required>
        <button class="submit-btn" type="submit">Add Role</button>
      </form>
    <?php else: ?>
      <div class="empty-state">You do not have permission to add user roles.</div>
    <?php endif; ?>
  </div>

  <div class="card-box">
    <table class="role-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Role Name</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($roles && $roles->num_rows > 0): ?>
        <?php while ($row = $roles->fetch_assoc()): ?>
          <tr>
            <td><?php echo (int)$row["id"]; ?></td>
            <td><?php echo htmlspecialchars($row["role_name"]); ?></td>
            <td>
              <?php if (admin_has_permission("View User Role")): ?>
                <a class="action-link" href="view_user_role.php?id=<?php echo (int)$row["id"]; ?>">View</a>
              <?php endif; ?>
              <?php if (admin_has_permission("Edit User Role")): ?>
                <a class="action-link" href="edit_user_role.php?id=<?php echo (int)$row["id"]; ?>">Edit</a>
              <?php endif; ?>
              <?php if (admin_has_permission("Delete User Role")): ?>
                <a
                  class="action-link"
                  href="user_roles.php?delete_id=<?php echo (int)$row["id"]; ?>"
                  onclick="return confirm('Are you sure you want to delete this role?');"
                >Delete</a>
              <?php endif; ?>
              <?php if (!admin_has_permission("View User Role") && !admin_has_permission("Edit User Role") && !admin_has_permission("Delete User Role")): ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="3">No roles found.</td>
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
