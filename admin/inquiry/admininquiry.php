<?php
include("../layout/header.php");

$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM inquiries ORDER BY id DESC";
$result = $conn->query($sql);
?>

<style>
  .inquiry-wrap {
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

  .table-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    overflow: auto;
  }

  .inquiry-table {
    width: 100%;
    min-width: 920px;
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

  .status {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 800;
  }

  .status.pending {
    color: #a45f00;
    background: #fff3dd;
  }

  .status.responded {
    color: #1f7a46;
    background: #e8f8ef;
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
  <h1 class="page-title">Inquiry <span>Dashboard</span></h1>

  <div class="table-card">
    <table class="inquiry-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Phone Number</th>
          <th>Subject</th>
          <th>Message</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <?php
            $isResponded = (int)$row['is_responded'] === 1;
            $statusText = $isResponded ? 'Responded' : 'Pending';
            $statusClass = $isResponded ? 'responded' : 'pending';
            $actionText = $isResponded ? 'View Response' : 'Respond';
          ?>
          <tr>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['phone']); ?></td>
            <td><?php echo htmlspecialchars($row['subject']); ?></td>
            <td><?php echo htmlspecialchars($row['message']); ?></td>
            <td><span class="status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
            <td>
              <a class="action-link" href="view_inquiry.php?id=<?php echo (int)$row['id']; ?>">
                <?php echo $actionText; ?>
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td class="empty-state" colspan="7">No inquiries found.</td>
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
