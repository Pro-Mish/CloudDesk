<?php
require_once 'includes/db.php';
$user      = requireRole(['admin','technician']);
$pageTitle = 'All Tickets';
$activePage= 'all-tickets';

$db      = getDB();
$status  = $_GET['status']   ?? 'all';
$search  = trim($_GET['search'] ?? '');
$sortBy  = $_GET['sort']     ?? 'priority';

$where  = '1=1';
$params = [];

if ($status && $status !== 'all') {
    $where    .= ' AND t.status = ?';
    $params[]  = $status;
}
if ($search) {
    $where    .= ' AND (t.title LIKE ? OR t.description LIKE ? OR u.name LIKE ?)';
    $params[]  = "%$search%";
    $params[]  = "%$search%";
    $params[]  = "%$search%";
}

// Technicians only see their assigned tickets
if ($user['role']==='technician') {
    $where    .= ' AND (t.assigned_to = ? OR t.assigned_to IS NULL)';
    $params[]  = $user['id'];
}

$orderBy = match($sortBy) {
    'date'     => 't.created_at DESC',
    'status'   => 't.status ASC, t.created_at DESC',
    default    => "CASE t.priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END, t.created_at DESC",
};

$stmt = $db->prepare("
    SELECT t.*, u.name as submitter_name, tech.name as tech_name
    FROM tickets t
    JOIN  users u    ON t.user_id    = u.id
    LEFT JOIN users tech ON t.assigned_to = tech.id
    WHERE $where
    ORDER BY $orderBy
");
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Summary counts
$allStats = $db->query("SELECT status, COUNT(*) as c FROM tickets GROUP BY status")->fetchAll();
$sCounts  = array_column($allStats,'c','status');

require_once 'includes/header.php';
?>

<!-- MINI STATS BAR -->
<div class="mini-stats">
  <?php
    $statusMap = ['open'=>'All Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed'];
    foreach ($statusMap as $k=>$lbl):
      $cnt = $sCounts[$k] ?? 0;
  ?>
  <a href="all-tickets.php?status=<?= $k ?>" class="mini-stat <?= $status===$k?'active':'' ?>">
    <span class="mini-stat-num"><?= $cnt ?></span>
    <span class="mini-stat-lbl"><?= $lbl ?></span>
  </a>
  <?php endforeach; ?>
</div>

<!-- TOOLBAR -->
<div class="page-toolbar">
  <form method="GET" class="filter-form">
    <input type="text" name="search" placeholder="Search by title, user…" value="<?= h($search) ?>">
    <select name="status" onchange="this.form.submit()">
      <option value="all"         <?= $status==='all'         ?'selected':'' ?>>All Status</option>
      <option value="open"        <?= $status==='open'        ?'selected':'' ?>>Open</option>
      <option value="in_progress" <?= $status==='in_progress' ?'selected':'' ?>>In Progress</option>
      <option value="resolved"    <?= $status==='resolved'    ?'selected':'' ?>>Resolved</option>
      <option value="closed"      <?= $status==='closed'      ?'selected':'' ?>>Closed</option>
    </select>
    <select name="sort" onchange="this.form.submit()">
      <option value="priority" <?= $sortBy==='priority'?'selected':'' ?>>Sort: Priority</option>
      <option value="date"     <?= $sortBy==='date'    ?'selected':'' ?>>Sort: Newest</option>
      <option value="status"   <?= $sortBy==='status'  ?'selected':'' ?>>Sort: Status</option>
    </select>
    <button type="submit" class="btn-primary">Apply</button>
    <?php if ($search || $status!=='all'): ?>
      <a href="all-tickets.php" class="btn-secondary">Clear</a>
    <?php endif; ?>
  </form>
</div>

<?php if (!$tickets): ?>
  <div class="empty-state">
    <div class="empty-ico">📋</div>
    <h3>No tickets match your filters</h3>
    <p>Try adjusting your search or status filter.</p>
  </div>
<?php else: ?>

<!-- TABLE VIEW -->
<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>#</th>
        <th>Title</th>
        <th>Submitter</th>
        <th>Category</th>
        <th>Priority</th>
        <th>Status</th>
        <th>Assigned</th>
        <th>Created</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tickets as $t): ?>
      <tr class="table-row-<?= h($t['priority']) ?>">
        <td class="td-id">#<?= $t['id'] ?></td>
        <td class="td-title"><a href="ticket.php?id=<?= $t['id'] ?>"><?= h($t['title']) ?></a></td>
        <td><?= h($t['submitter_name']) ?></td>
        <td><span class="badge badge-cat"><?= h($t['category']) ?></span></td>
        <td><?= priorityBadge($t['priority']) ?></td>
        <td><?= statusBadge($t['status']) ?></td>
        <td><?= $t['tech_name'] ? h($t['tech_name']) : '<span class="muted">—</span>' ?></td>
        <td class="td-date"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
        <td><a href="ticket.php?id=<?= $t['id'] ?>" class="btn-sm">View →</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="result-count"><?= count($tickets) ?> ticket<?= count($tickets)!==1?'s':'' ?></div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
