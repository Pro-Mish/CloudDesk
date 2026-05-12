<?php
require_once 'includes/db.php';
$user      = requireLogin();
$pageTitle = 'My Tickets';
$activePage= 'tickets';

$db     = getDB();
$status = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where  = 'WHERE t.user_id = ?';
$params = [$user['id']];

if ($status && $status !== 'all') {
    $where    .= ' AND t.status = ?';
    $params[]  = $status;
}
if ($search) {
    $where    .= ' AND (t.title LIKE ? OR t.description LIKE ?)';
    $params[]  = "%$search%";
    $params[]  = "%$search%";
}

$stmt = $db->prepare("
    SELECT t.*, u.name as submitter_name, tech.name as tech_name
    FROM tickets t
    JOIN  users u    ON t.user_id    = u.id
    LEFT JOIN users tech ON t.assigned_to = tech.id
    $where
    ORDER BY
      CASE t.priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END,
      t.created_at DESC
");
$stmt->execute($params);
$tickets = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-toolbar">
  <form method="GET" class="filter-form">
    <input type="text"   name="search" placeholder="Search tickets…" value="<?= h($search) ?>">
    <select name="status" onchange="this.form.submit()">
      <option value="all"         <?= $status==='all'         ?'selected':'' ?>>All Status</option>
      <option value="open"        <?= $status==='open'        ?'selected':'' ?>>Open</option>
      <option value="in_progress" <?= $status==='in_progress' ?'selected':'' ?>>In Progress</option>
      <option value="resolved"    <?= $status==='resolved'    ?'selected':'' ?>>Resolved</option>
      <option value="closed"      <?= $status==='closed'      ?'selected':'' ?>>Closed</option>
    </select>
    <button type="submit" class="btn-primary">Filter</button>
    <?php if ($search || $status!=='all'): ?>
      <a href="tickets.php" class="btn-secondary">Clear</a>
    <?php endif; ?>
  </form>
  <a href="new-ticket.php" class="btn-primary">+ New Ticket</a>
</div>

<?php if (!$tickets): ?>
  <div class="empty-state">
    <div class="empty-ico">📭</div>
    <h3>No tickets found</h3>
    <p>Try a different filter or <a href="new-ticket.php">submit a new ticket</a>.</p>
  </div>
<?php else: ?>
  <div class="ticket-list">
    <?php foreach ($tickets as $t): ?>
    <a href="ticket.php?id=<?= $t['id'] ?>" class="ticket-row pri-border-<?= h($t['priority']) ?>">
      <div class="ticket-row-id">#<?= $t['id'] ?></div>
      <div class="ticket-row-main">
        <div class="ticket-row-title"><?= h($t['title']) ?></div>
        <div class="ticket-row-meta">
          <?= h($t['category']) ?> · <?= date('d M Y', strtotime($t['created_at'])) ?>
          <?= $t['tech_name'] ? ' · Assigned: '.h($t['tech_name']) : ' · Unassigned' ?>
        </div>
      </div>
      <div class="ticket-row-badges">
        <?= statusBadge($t['status']) ?>
        <?= priorityBadge($t['priority']) ?>
      </div>
      <div class="ticket-row-arrow">›</div>
    </a>
    <?php endforeach; ?>
  </div>
  <div class="result-count"><?= count($tickets) ?> ticket<?= count($tickets)!==1?'s':'' ?> found</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
