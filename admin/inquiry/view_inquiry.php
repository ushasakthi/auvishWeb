<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/../../customer/checkout/order_notifications.php";
admin_require_permission("View Support Inquiry");
date_default_timezone_set('Asia/Colombo');

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_admin_id = (int)($_SESSION['admin_user_id'] ?? 0);
$can_assign_support_inquiry = admin_has_permission("Assign Support Inquiry");

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function admin_support_status_class($status)
{
    $status = strtoupper(trim((string)$status));
    $map = array(
        "OPEN" => "status-open",
        "IN_PROGRESS" => "status-progress",
        "RESOLVED" => "status-resolved",
        "CLOSED" => "status-closed",
    );

    return $map[$status] ?? "status-open";
}

function admin_support_priority_class($priority)
{
    $priority = strtoupper(trim((string)$priority));
    $map = array(
        "LOW" => "priority-low",
        "MEDIUM" => "priority-medium",
        "HIGH" => "priority-high",
    );

    return $map[$priority] ?? "priority-medium";
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$message_class = '';

if ($id <= 0) {
    header("Location: admininquiry.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    if (!admin_has_permission("Update Support Inquiry")) {
        header("Location: view_inquiry.php?id={$id}&error=no_permission");
        exit;
    }

    $current_stmt = $conn->prepare("SELECT id, assigned_to_user_id, status, priority, admin_reply_text, replied_at, closed_at FROM support_inquiry WHERE id = ? LIMIT 1");
    $current_inquiry = null;
    if ($current_stmt) {
        $current_stmt->bind_param("i", $id);
        $current_stmt->execute();
        $current_result = $current_stmt->get_result();
        $current_inquiry = $current_result ? $current_result->fetch_assoc() : null;
        $current_stmt->close();
    }

    if (!$current_inquiry) {
        header("Location: admininquiry.php");
        exit;
    }

    $assigned_to_user_id_current = (int)($current_inquiry['assigned_to_user_id'] ?? 0);
    if (!$can_assign_support_inquiry && $assigned_to_user_id_current !== $current_admin_id) {
        header("Location: view_inquiry.php?id={$id}&error=not_assigned");
        exit;
    }

    $status = strtoupper(trim((string)($_POST['status'] ?? 'OPEN')));
    $priority = strtoupper(trim((string)($_POST['priority'] ?? 'MEDIUM')));
    $admin_reply_text = trim((string)($_POST['admin_reply_text'] ?? ''));
    $allowed_statuses = array('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED');
    $allowed_priorities = array('LOW', 'MEDIUM', 'HIGH');

    if (!in_array($status, $allowed_statuses, true) || !in_array($priority, $allowed_priorities, true)) {
        header("Location: view_inquiry.php?id={$id}&error=invalid");
        exit;
    }

    $assigned_to_user_id = $assigned_to_user_id_current;
    if ($can_assign_support_inquiry) {
        $posted_assignee = (int)($_POST['assigned_to_user_id'] ?? 0);
        $assigned_to_user_id = $posted_assignee > 0 ? $posted_assignee : 0;
    } elseif ($assigned_to_user_id === 0) {
        $assigned_to_user_id = $current_admin_id;
    }

    if (!$can_assign_support_inquiry) {
        $priority = strtoupper(trim((string)($current_inquiry['priority'] ?? 'MEDIUM')));
    }

    $existing_reply_text = trim((string)($current_inquiry['admin_reply_text'] ?? ''));
    $existing_replied_at = $current_inquiry['replied_at'] ?? null;
    $existing_closed_at = $current_inquiry['closed_at'] ?? null;
    $existing_status = strtoupper(trim((string)($current_inquiry['status'] ?? 'OPEN')));

    if ($admin_reply_text === '') {
        $reply_timestamp = null;
    } elseif ($admin_reply_text !== $existing_reply_text || $existing_replied_at === null || $existing_replied_at === '') {
        $reply_timestamp = date('Y-m-d H:i:s');
    } else {
        $reply_timestamp = $existing_replied_at;
    }

    if ($status === 'RESOLVED' || $status === 'CLOSED') {
        $closed_at = ($existing_closed_at !== null && $existing_closed_at !== '') ? $existing_closed_at : date('Y-m-d H:i:s');
    } else {
        $closed_at = null;
    }

    $stmt = $conn->prepare(
        "UPDATE support_inquiry
         SET status = ?, priority = ?, assigned_to_user_id = ?, admin_reply_text = ?, replied_at = ?, closed_at = ?
         WHERE id = ?"
    );

    if ($stmt) {
        $stmt->bind_param("ssisssi", $status, $priority, $assigned_to_user_id, $admin_reply_text, $reply_timestamp, $closed_at, $id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            admin_log_activity($conn, "UPDATE", "Updated support inquiry #{$id} to status {$status} with priority {$priority} and assignee #{$assigned_to_user_id}");
            $status_changed = $status !== $existing_status;
            $reply_changed = $admin_reply_text !== $existing_reply_text;
            if (($status_changed || $reply_changed) && !send_support_inquiry_updated_notification($conn, $id, $status_changed, $reply_changed)) {
                error_log("Support inquiry update notification email failed for inquiry " . $id);
            }
            header("Location: view_inquiry.php?id={$id}&success=updated");
            exit;
        }
    }

    header("Location: view_inquiry.php?id={$id}&error=update_failed");
    exit;
}

if (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $message = 'Support inquiry updated successfully.';
    $message_class = 'success-message';
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'no_permission') {
        $message = 'You do not have permission to update support inquiries.';
    } elseif ($_GET['error'] === 'not_assigned') {
        $message = 'You can update only inquiries assigned to you.';
    } elseif ($_GET['error'] === 'invalid') {
        $message = 'Invalid status or priority selected.';
    } elseif ($_GET['error'] === 'update_failed') {
        $message = 'Failed to update support inquiry.';
    }

    if ($message !== '') {
        $message_class = 'error-message';
    }
}

$stmt = $conn->prepare(
    "SELECT
        si.*,
        c.first_name,
        c.last_name,
        c.email,
        c.phone,
        CONCAT(COALESCE(su.first_name, ''), CASE WHEN su.first_name IS NOT NULL AND su.last_name IS NOT NULL THEN ' ' ELSE '' END, COALESCE(su.last_name, '')) AS assigned_name
     FROM support_inquiry si
     INNER JOIN customer c ON c.id = si.customer_id
     LEFT JOIN system_users su ON su.id = si.assigned_to_user_id
     WHERE si.id = ?
     LIMIT 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$inquiry = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$inquiry) {
    header("Location: admininquiry.php");
    exit;
}

$can_update_this_inquiry = admin_has_permission("Update Support Inquiry") && ($can_assign_support_inquiry || (int)($inquiry['assigned_to_user_id'] ?? 0) === $current_admin_id);
$is_closed_inquiry = strtoupper((string)($inquiry['status'] ?? '')) === 'CLOSED';

$staff_users = array();
if ($can_assign_support_inquiry) {
    $staff_result = $conn->query(
        "SELECT su.id, su.first_name, su.last_name, ur.role_name
         FROM system_users su
         LEFT JOIN user_roles ur ON ur.id = su.role_id
         WHERE su.is_active = 1
           AND su.role_id = 2
         ORDER BY su.first_name ASC, su.last_name ASC"
    );
    $staff_users = $staff_result ? $staff_result->fetch_all(MYSQLI_ASSOC) : array();
}

admin_log_activity($conn, "VIEW", "Viewed support inquiry #{$id}");

include("../layout/header.php");
?>

<style>
  .inquiry-view-wrap {
    max-width: 1120px;
    margin: 1rem auto 0;
  }

  .top-bar {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .back-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.68rem 1rem;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: #fff;
    color: var(--ink);
    font-weight: 800;
    text-decoration: none;
    box-shadow: var(--shadow);
  }

  .back-link:hover {
    color: var(--brand);
    border-color: var(--brand);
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

  .success-message { color: #1f7a46; }
  .error-message { color: #a63232; }

  .detail-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.15rem;
    margin-bottom: 1rem;
  }

  .info-split {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(320px, 420px);
    gap: 1.2rem;
    align-items: start;
  }

  .info-panel {
    border: 1px solid var(--line);
    border-radius: 16px;
    background: #fff;
    padding: 1rem 1.05rem;
  }

  .info-panel-subtitle {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--muted);
    margin-bottom: 0.45rem;
    font-weight: 800;
  }

  .customer-name {
    font-size: 1.35rem;
    font-weight: 800;
    color: #3f342d;
    margin-bottom: 0.35rem;
  }

  .customer-contact {
    color: var(--muted);
    margin-bottom: 0.85rem;
  }

  .message-text {
    margin-top: 1rem;
    padding-top: 0.9rem;
    border-top: 1px solid var(--line);
    white-space: pre-wrap;
    color: #433833;
  }

  .info-list {
    display: grid;
    gap: 0.7rem;
  }

  .info-row {
    display: grid;
    grid-template-columns: 155px minmax(0, 1fr);
    gap: 0.85rem;
    align-items: start;
    font-size: 0.95rem;
  }

  .info-label {
    color: var(--muted);
    font-weight: 700;
  }

  .info-value {
    color: #3f342d;
    word-break: break-word;
  }

  .status-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status-open,
  .priority-medium { color: #8a5a00; background: #fff3d6; }
  .status-progress { color: #255aa8; background: #e7f0ff; }
  .status-resolved,
  .priority-low { color: #1f7a46; background: #e8f8ef; }
  .status-closed,
  .priority-high { color: #a63232; background: #fdeaea; }

  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
  }

  .field label {
    display: block;
    font-weight: 700;
    margin-bottom: 0.35rem;
    color: #3f342d;
  }

  .field select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.65rem 0.75rem;
    background: #fff;
    font-family: inherit;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.62rem 1rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 0.8rem;
  }

  @media (max-width: 768px) {
    .top-bar,
    .info-split,
    .form-grid,
    .info-row {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="inquiry-view-wrap">
  <div class="top-bar">
    <a class="back-link" href="admininquiry.php">Back to Support Inquiries</a>
  </div>

  <h1 class="page-title">Support Inquiry <span>#<?php echo (int)$inquiry['id']; ?></span></h1>

  <?php if ($message !== ""): ?>
    <div class="message-box <?php echo h($message_class); ?>"><?php echo h($message); ?></div>
  <?php endif; ?>

  <div class="detail-card">
    <div class="info-split">
      <div class="info-panel">
        <div class="info-panel-subtitle">Customer Details</div>
        <div class="customer-name"><?php echo h(trim(($inquiry['first_name'] ?? '') . ' ' . ($inquiry['last_name'] ?? ''))); ?></div>
        <div class="customer-contact">
          <?php echo h($inquiry['email']); ?><br>
          <?php echo h($inquiry['phone'] !== null && $inquiry['phone'] !== '' ? $inquiry['phone'] : 'N/A'); ?>
        </div>

        <div class="message-text">
          <div class="info-panel-subtitle">Message</div>
          <?php echo h($inquiry['message_text'] ?? ''); ?>
        </div>
      </div>

      <div class="info-panel">
        <div class="info-panel-subtitle">Inquiry Details</div>
        <div class="info-list">
          <div class="info-row">
            <div class="info-label">Subject</div>
            <div class="info-value"><?php echo h($inquiry['subject']); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Category</div>
            <div class="info-value"><?php echo h(str_replace('_', ' ', (string)$inquiry['category'])); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Status</div>
            <div class="info-value"><span class="status-pill <?php echo admin_support_status_class($inquiry['status']); ?>"><?php echo h(str_replace('_', ' ', (string)$inquiry['status'])); ?></span></div>
          </div>
          <div class="info-row">
            <div class="info-label">Priority</div>
            <div class="info-value"><span class="status-pill <?php echo admin_support_priority_class($inquiry['priority']); ?>"><?php echo h($inquiry['priority']); ?></span></div>
          </div>
          <div class="info-row">
            <div class="info-label">Assigned To</div>
            <div class="info-value"><?php echo h(trim((string)($inquiry['assigned_name'] ?? '')) !== '' ? $inquiry['assigned_name'] : 'Unassigned'); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Created At</div>
            <div class="info-value"><?php echo h($inquiry['created_at']); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Closed At</div>
            <div class="info-value"><?php echo h($inquiry['closed_at'] !== null && $inquiry['closed_at'] !== '' ? $inquiry['closed_at'] : 'Open'); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Replied At</div>
            <div class="info-value"><?php echo h($inquiry['replied_at'] !== null && $inquiry['replied_at'] !== '' ? $inquiry['replied_at'] : 'Not replied'); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="detail-card">
    <div class="info-panel-subtitle">Manage Inquiry</div>
    <?php if ($can_update_this_inquiry): ?>
      <form method="POST">
        <div class="form-grid">
          <?php if ($can_assign_support_inquiry): ?>
            <div class="field">
              <label for="assigned_to_user_id">Assigned Staff</label>
              <select id="assigned_to_user_id" name="assigned_to_user_id">
                <option value="0">Unassigned</option>
                <?php foreach ($staff_users as $staff_user): ?>
                  <?php $staff_name = trim(($staff_user['first_name'] ?? '') . ' ' . ($staff_user['last_name'] ?? '')); ?>
                  <option value="<?php echo (int)$staff_user['id']; ?>" <?php echo (int)($inquiry['assigned_to_user_id'] ?? 0) === (int)$staff_user['id'] ? 'selected' : ''; ?>>
                    <?php echo h($staff_name !== '' ? $staff_name : ('User #' . (int)$staff_user['id'])); ?><?php echo !empty($staff_user['role_name']) ? ' - ' . h($staff_user['role_name']) : ''; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
          <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
              <?php foreach (array('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED') as $status_option): ?>
                <option value="<?php echo h($status_option); ?>" <?php echo strtoupper((string)$inquiry['status']) === $status_option ? 'selected' : ''; ?>>
                  <?php echo h(str_replace('_', ' ', $status_option)); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if ($can_assign_support_inquiry): ?>
            <div class="field">
              <label for="priority">Priority</label>
              <select id="priority" name="priority">
                <?php foreach (array('LOW', 'MEDIUM', 'HIGH') as $priority_option): ?>
                  <option value="<?php echo h($priority_option); ?>" <?php echo strtoupper((string)$inquiry['priority']) === $priority_option ? 'selected' : ''; ?>>
                    <?php echo h($priority_option); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php else: ?>
            <input type="hidden" name="priority" value="<?php echo h($inquiry['priority']); ?>">
          <?php endif; ?>
        </div>
        <div class="field" style="margin-top: 0.85rem;">
          <label for="admin_reply_text">Reply Message</label>
          <textarea id="admin_reply_text" name="admin_reply_text" style="width:100%;min-height:140px;border:1px solid var(--line);border-radius:10px;padding:0.65rem 0.75rem;background:#fff;font-family:inherit;resize:vertical;" <?php echo $is_closed_inquiry ? 'disabled' : ''; ?>><?php echo h($inquiry['admin_reply_text'] ?? ''); ?></textarea>
        </div>
        <?php if ($is_closed_inquiry): ?>
          <div class="info-value" style="margin-top:0.8rem;">Reply editing is disabled because this inquiry is closed.</div>
        <?php else: ?>
          <button class="submit-btn" type="submit">Save Changes</button>
        <?php endif; ?>
      </form>
    <?php elseif (admin_has_permission("Update Support Inquiry")): ?>
      <div class="info-value">You can update only inquiries assigned to you.</div>
    <?php else: ?>
      <div class="info-value">You do not have permission to update support inquiries.</div>
    <?php endif; ?>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
