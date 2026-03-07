<?php
$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: user_roles.php");
    exit;
}

$updated_message = "";
if (isset($_GET["updated"]) && $_GET["updated"] === "1") {
    $updated_message = "Role updated successfully.";
}

$stmt = $conn->prepare("SELECT id, role_name FROM user_roles WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$role = $result->fetch_assoc();
$stmt->close();

include("../layout/header.php");
?>

<style>
  .role-view-wrap {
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

<section class="role-view-wrap">
  <h1 class="page-title">User Role <span>Details</span></h1>

  <?php if ($updated_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($updated_message); ?></div>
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
  <?php endif; ?>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
