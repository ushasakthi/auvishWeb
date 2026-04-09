<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("View Support Inquiry Summary");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_admin_id = (int)($_SESSION["admin_user_id"] ?? 0);
$can_assign_support_inquiry = admin_has_permission("Assign Support Inquiry");
$empty_state_text = $can_assign_support_inquiry ? "No support inquiries found." : "No inquiries are currently assigned to you.";

$inquiries_stmt = $conn->prepare(
    "SELECT
        si.id,
        si.subject,
        si.category,
        si.status,
        si.priority,
        si.created_at,
        si.closed_at,
        si.message_text,
        c.first_name,
        c.last_name,
        c.email,
        c.phone,
        CONCAT(COALESCE(su.first_name, ''), CASE WHEN su.first_name IS NOT NULL AND su.last_name IS NOT NULL THEN ' ' ELSE '' END, COALESCE(su.last_name, '')) AS assigned_name
     FROM support_inquiry si
     INNER JOIN customer c ON c.id = si.customer_id
     LEFT JOIN system_users su ON su.id = si.assigned_to_user_id
     WHERE (? = 1 OR si.assigned_to_user_id = ?)
     ORDER BY si.id DESC"
);

$inquiries_result = false;
if ($inquiries_stmt) {
    $can_assign_flag = $can_assign_support_inquiry ? 1 : 0;
    $inquiries_stmt->bind_param("ii", $can_assign_flag, $current_admin_id);
    $inquiries_stmt->execute();
    $inquiries_result = $inquiries_stmt->get_result();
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

admin_log_activity($conn, "VIEW", "Viewed support inquiry summary");

include("../layout/header.php");
?>

<style>
  .inquiry-wrap {
    max-width: 1180px;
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

  .table-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    overflow: auto;
  }

  .table-toolbar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-bottom: 0.8rem;
  }

  .table-search {
    width: min(100%, 320px);
  }

  .table-search-input {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.68rem 0.8rem;
    font-size: 0.92rem;
    color: var(--ink);
    background: #fff;
    outline: none;
  }

  .table-search-input:focus {
    border-color: #c8a27a;
    box-shadow: 0 0 0 3px rgba(200, 162, 122, 0.16);
  }

  .inquiry-table {
    width: 100%;
    min-width: 1080px;
    border-collapse: collapse;
  }

  .inquiry-table th,
  .inquiry-table td {
    padding: 0.8rem 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--line);
    vertical-align: top;
    font-size: 0.92rem;
  }

  .inquiry-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--muted);
    background: #fbf7f2;
  }

  .inquiry-table tr:last-child td {
    border-bottom: none;
  }

  .subject-line {
    font-weight: 800;
    color: #3f342d;
    margin-bottom: 0.18rem;
  }

  .sub-text {
    color: var(--muted);
    font-size: 0.88rem;
  }

  .status-pill {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
    white-space: nowrap;
  }

  .status-open,
  .priority-medium {
    color: #8a5a00;
    background: #fff3d6;
  }

  .status-progress {
    color: #255aa8;
    background: #e7f0ff;
  }

  .status-resolved,
  .priority-low {
    color: #1f7a46;
    background: #e8f8ef;
  }

  .status-closed,
  .priority-high {
    color: #a63232;
    background: #fdeaea;
  }

  .action-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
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

<section class="inquiry-wrap">
  <h1 class="page-title"><?php echo $can_assign_support_inquiry ? 'Support <span>Inquiries</span>' : 'Assigned <span>Inquiries</span>'; ?></h1>

  <div class="table-toolbar">
    <div class="table-search">
      <input
        type="search"
        id="inquiryTableSearch"
        class="table-search-input"
        placeholder="Search summary table..."
        aria-label="Search support inquiries summary table"
      >
    </div>
  </div>

  <div class="table-card">
    <table class="inquiry-table">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Subject</th>
          <th>Category</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Assigned To</th>
          <th>Created</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($inquiries_result && $inquiries_result->num_rows > 0): ?>
        <?php while ($row = $inquiries_result->fetch_assoc()): ?>
          <tr data-search-row>
            <td>
              <div class="subject-line"><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></div>
              <div class="sub-text"><?php echo htmlspecialchars($row['email']); ?></div>
              <div class="sub-text"><?php echo htmlspecialchars($row['phone'] !== null && $row['phone'] !== '' ? $row['phone'] : 'N/A'); ?></div>
            </td>
            <td>
              <div class="subject-line"><?php echo htmlspecialchars($row['subject']); ?></div>
              <div class="sub-text"><?php echo htmlspecialchars(substr((string)($row['message_text'] ?? ''), 0, 90)); ?><?php echo strlen((string)($row['message_text'] ?? '')) > 90 ? '...' : ''; ?></div>
            </td>
            <td><?php echo htmlspecialchars(str_replace('_', ' ', (string)$row['category'])); ?></td>
            <td><span class="status-pill <?php echo admin_support_priority_class($row['priority']); ?>"><?php echo htmlspecialchars($row['priority']); ?></span></td>
            <td><span class="status-pill <?php echo admin_support_status_class($row['status']); ?>"><?php echo htmlspecialchars(strtoupper(trim((string)$row['status'])) === 'IN_PROGRESS' ? 'IN PROGRESS' : str_replace('_', ' ', (string)$row['status'])); ?></span></td>
            <td><?php echo htmlspecialchars(trim((string)($row['assigned_name'] ?? '')) !== '' ? $row['assigned_name'] : 'Unassigned'); ?></td>
            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
            <td>
              <?php if (admin_has_permission("View Support Inquiry")): ?>
                <a class="action-link" href="view_inquiry.php?id=<?php echo (int)$row['id']; ?>">View</a>
              <?php else: ?>
                No access
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="8"><?php echo htmlspecialchars($empty_state_text); ?></td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (function () {
    const searchInput = document.getElementById("inquiryTableSearch");
    const tableRows = document.querySelectorAll(".inquiry-table tbody tr[data-search-row]");

    if (!searchInput || !tableRows.length) {
      return;
    }

    searchInput.addEventListener("input", function () {
      const searchTerm = this.value.trim().toLowerCase();

      tableRows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(searchTerm) ? "" : "none";
      });
    });
  })();
</script>

<?php
if ($inquiries_stmt) {
    $inquiries_stmt->close();
}
$conn->close();
include("../layout/footer.php");
?>
