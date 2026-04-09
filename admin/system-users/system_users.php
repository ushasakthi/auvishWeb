<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/mailhog_mailer.php";
require_once __DIR__ . "/../../shared/account_verification.php";
require_once __DIR__ . "/../../shared/csrf.php";
admin_require_any_permission(array("View System Summary", "View System Users"), "You do not have permission: View System Summary");

include("../layout/header.php");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if (isset($_GET["created"]) && (int)$_GET["created"] === 1) {
    $success_message = "System user added successfully.";
    if (isset($_GET["mail_sent"])) {
        if ((int)$_GET["mail_sent"] === 1) {
            $success_message .= " Welcome email sent via MailHog.";
        } else {
            $error_message = "System user created, but email could not be sent to MailHog (check host/port).";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_id"], $_POST["state"])) {
    if (!csrf_is_valid($_POST["csrf_token"] ?? null)) {
        $error_message = "Security validation failed. Please try again.";
    }

    $toggle_id = (int)($_POST["toggle_id"] ?? 0);
    $state = (int)($_POST["state"] ?? 0) === 1 ? 1 : 0;
    $toggle_permission = $state === 1 ? "Active System User" : "Disable System User";

    if ($error_message === "" && !admin_has_permission($toggle_permission)) {
        $error_message = "You do not have permission for this action.";
    }

    if ($toggle_id > 0 && $error_message === "") {
        $before_state = null;
        $before_stmt = $conn->prepare("SELECT is_active, failed_login_attempts FROM system_users WHERE id = ?");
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

        $toggle_stmt = $conn->prepare("UPDATE system_users SET is_active = ?, failed_login_attempts = ? WHERE id = ?");
        if ($toggle_stmt) {
            $failed_login_attempts = $state === 1 ? 0 : (int)($before_row["failed_login_attempts"] ?? 0);
            $toggle_stmt->bind_param("iii", $state, $failed_login_attempts, $toggle_id);
            if ($toggle_stmt->execute()) {
                $success_message = $state === 1 ? "User activated successfully." : "User disabled successfully.";
                $from_text = $before_state === null ? "Unknown" : ($before_state === 1 ? "Active" : "Disabled");
                $to_text = $state === 1 ? "Active" : "Disabled";
                admin_log_activity($conn, "UPDATE", "Changed status for system user #{$toggle_id}: {$from_text} -> {$to_text}");
            } else {
                $error_message = "Failed to update user status.";
            }
            $toggle_stmt->close();
        } else {
            $error_message = "Failed to prepare status update query.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["resend_verification_id"])) {
    if (!csrf_is_valid($_POST["csrf_token"] ?? null)) {
        $error_message = "Security validation failed. Please try again.";
    }

    $user_id = (int) ($_POST["resend_verification_id"] ?? 0);

    if ($error_message === "" && !admin_has_permission("Send System User Verification Email")) {
        $error_message = "You do not have permission for this action.";
    } elseif ($user_id <= 0) {
        $error_message = "Invalid system user selected.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, email, first_name, last_name, is_active, email_verified_at
             FROM system_users
             WHERE id = ?
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if (!$user) {
                $error_message = "System user not found.";
            } elseif ((int) ($user["is_active"] ?? 0) !== 1) {
                $error_message = "Verification email can only be sent to active system users.";
            } elseif (!empty($user["email_verified_at"])) {
                $error_message = "This system user has already verified their email.";
            } else {
                $payload = refresh_email_verification_token($conn, 'system_users', (int) $user["id"]);
                if ($payload) {
                    $verification_link = build_auth_absolute_url('/auvishWeb/admin/auth/verify_email.php?token=' . urlencode($payload['plain_token']));
                    $mail_sent = mailhog_send_system_user_welcome(
                        $user["email"],
                        trim((string) ($user["first_name"] ?? "") . " " . (string) ($user["last_name"] ?? "")),
                        'Use your existing password',
                        $verification_link
                    );

                    if ($mail_sent) {
                        $success_message = "Verification email sent successfully.";
                        admin_log_activity($conn, "UPDATE", "Resent verification email to system user #{$user_id} ({$user["email"]})");
                    } else {
                        $error_message = "Verification email could not be sent to MailHog.";
                    }
                } else {
                    $error_message = "Failed to refresh verification token.";
                }
            }
        } else {
            $error_message = "Failed to prepare verification lookup query.";
        }
    }
}

$users_result = $conn->query(
    "SELECT su.id, su.email, su.first_name, su.last_name, su.phone, su.is_active, su.created_at, su.email_verified_at, ur.role_name
     FROM system_users su
     LEFT JOIN user_roles ur ON su.role_id = ur.id
     ORDER BY su.id DESC"
);
?>

<style>
  .user-wrap {
    max-width: 1100px;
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

  .table-card {
    overflow: auto;
  }

  .user-table {
    width: 100%;
    min-width: 980px;
    border-collapse: collapse;
  }

  .user-table th,
  .user-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    font-size: 0.92rem;
    vertical-align: top;
  }

  .user-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .status {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status.active {
    color: #1f7a46;
    background: #e8f8ef;
  }

  .status.disabled {
    color: #a63232;
    background: #fdeaea;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.65rem;
    white-space: nowrap;
  }

  .action-link:hover {
    text-decoration: underline;
  }

  .action-form {
    display: inline;
    margin: 0;
  }

  .action-button {
    border: 0;
    background: none;
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
    margin-right: 0.65rem;
    white-space: nowrap;
    cursor: pointer;
    padding: 0;
    font: inherit;
  }

  .action-button:hover {
    text-decoration: underline;
  }

  .empty-state {
    text-align: center;
    padding: 1rem;
    color: var(--muted);
    font-weight: 700;
  }
</style>

<section class="user-wrap">
  <h1 class="page-title">System Users <span>Summary</span></h1>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="table-toolbar">
    <?php if (admin_has_permission("Create System User")): ?>
      <a class="create-btn" href="create_system_user.php">Create System User</a>
    <?php endif; ?>
  </div>

  <div class="card-box table-card">
    <table class="user-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Email Verification</th>
          <th>Created</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($users_result && $users_result->num_rows > 0): ?>
        <?php while ($user = $users_result->fetch_assoc()): ?>
          <?php
            $full_name = trim(($user["first_name"] ?? "") . " " . ($user["last_name"] ?? ""));
            $status_class = ((int)$user["is_active"] === 1) ? "active" : "disabled";
            $status_text = ((int)$user["is_active"] === 1) ? "Active" : "Disabled";
            $toggle_state = ((int)$user["is_active"] === 1) ? 0 : 1;
            $toggle_text = ((int)$user["is_active"] === 1) ? "Disable" : "Active";
            $verification_text = !empty($user["email_verified_at"]) ? "Verified" : "Pending";
            $can_resend_verification = (int)$user["is_active"] === 1 && empty($user["email_verified_at"]);
          ?>
          <tr>
            <td><?php echo (int)$user["id"]; ?></td>
            <td><?php echo htmlspecialchars($full_name !== "" ? $full_name : "-"); ?></td>
            <td><?php echo htmlspecialchars($user["email"]); ?></td>
            <td><?php echo htmlspecialchars($user["role_name"] ?? "-"); ?></td>
            <td><?php echo htmlspecialchars($user["phone"] ?: "-"); ?></td>
            <td><span class="status <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
            <td><?php echo htmlspecialchars($verification_text); ?></td>
            <td><?php echo htmlspecialchars($user["created_at"]); ?></td>
            <td>
              <?php if (admin_has_permission("View System User")): ?>
                <a class="action-link" href="view_system_user.php?id=<?php echo (int)$user["id"]; ?>">View</a>
              <?php endif; ?>
              <?php if (admin_has_permission("Edit System User")): ?>
                <a class="action-link" href="edit_system_user.php?id=<?php echo (int)$user["id"]; ?>">Edit</a>
              <?php endif; ?>
              <?php if (($toggle_state === 0 && admin_has_permission("Disable System User")) || ($toggle_state === 1 && admin_has_permission("Active System User"))): ?>
                <form class="action-form" method="POST">
                  <?php echo csrf_input(); ?>
                  <input type="hidden" name="toggle_id" value="<?php echo (int)$user["id"]; ?>">
                  <input type="hidden" name="state" value="<?php echo $toggle_state; ?>">
                  <button class="action-button" type="submit"><?php echo $toggle_text; ?></button>
                </form>
              <?php endif; ?>
              <?php if ($can_resend_verification && admin_has_permission("Send System User Verification Email")): ?>
                <form class="action-form" method="POST">
                  <?php echo csrf_input(); ?>
                  <input type="hidden" name="resend_verification_id" value="<?php echo (int)$user["id"]; ?>">
                  <button class="action-button" type="submit">Send Verification</button>
                </form>
              <?php endif; ?>
              <?php if (!admin_has_permission("View System User") && !admin_has_permission("Edit System User") && !(($toggle_state === 0 && admin_has_permission("Disable System User")) || ($toggle_state === 1 && admin_has_permission("Active System User"))) && !($can_resend_verification && admin_has_permission("Send System User Verification Email"))): ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="9">No system users found.</td>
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
