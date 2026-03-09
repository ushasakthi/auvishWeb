<?php
require_once __DIR__ . "/../auth/permission.php";
admin_require_permission("View System User");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: system_users.php");
    exit;
}

$updated_message = "";
if (isset($_GET["updated"]) && $_GET["updated"] === "1") {
    $updated_message = "System user updated successfully.";
}

$stmt = $conn->prepare(
    "SELECT su.id, su.role_id, su.email, su.first_name, su.last_name, su.phone, su.is_active, su.created_at, ur.role_name
     FROM system_users su
     LEFT JOIN user_roles ur ON su.role_id = ur.id
     WHERE su.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

include("../layout/header.php");
?>

<style>
  .user-view-wrap {
    max-width: 860px;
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
  }

  .detail-item {
    margin-bottom: 0.7rem;
  }

  .detail-item strong {
    color: #3f342d;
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
</style>

<section class="user-view-wrap">
  <h1 class="page-title">System User <span>Details</span></h1>

  <?php if ($updated_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($updated_message); ?></div>
  <?php endif; ?>

  <?php if (!$user): ?>
    <div class="message-box error-message">System user not found.</div>
    <a class="action-link" href="system_users.php">Back to System Users</a>
  <?php else: ?>
    <?php
      $full_name = trim(($user["first_name"] ?? "") . " " . ($user["last_name"] ?? ""));
      $status_text = ((int)$user["is_active"] === 1) ? "Active" : "Disabled";
    ?>
    <div class="detail-card">
      <div class="detail-item"><strong>ID:</strong> <?php echo (int)$user["id"]; ?></div>
      <div class="detail-item"><strong>Name:</strong> <?php echo htmlspecialchars($full_name !== "" ? $full_name : "-"); ?></div>
      <div class="detail-item"><strong>Email:</strong> <?php echo htmlspecialchars($user["email"]); ?></div>
      <div class="detail-item"><strong>Role:</strong> <?php echo htmlspecialchars($user["role_name"] ?? "-"); ?></div>
      <div class="detail-item"><strong>Phone:</strong> <?php echo htmlspecialchars($user["phone"] ?: "-"); ?></div>
      <div class="detail-item"><strong>Status:</strong> <?php echo $status_text; ?></div>
      <div class="detail-item"><strong>Created At:</strong> <?php echo htmlspecialchars($user["created_at"]); ?></div>
      <a class="action-link" href="edit_system_user.php?id=<?php echo (int)$user["id"]; ?>">Edit User</a>
      <a class="action-link" href="system_users.php">Back to System Users</a>
    </div>
  <?php endif; ?>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
