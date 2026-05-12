<?php
require_once 'includes/db.php';
$user      = requireLogin();
$pageTitle = 'Dashboard';
$activePage= 'dashboard';

$db = getDB();

// ── STATS ──────────────────────────────────────────────────────────────────────
$isStaff = isStaff($user);

if ($isStaff) {
    $statStmt = $db->query("SELECT status, COUNT(*) as c FROM tickets GROUP BY status");
} else {
    $statStmt = $db->prepare("SELECT status, COUNT(*) as c FROM tickets WHERE user_id=? GROUP BY status");
    $statStmt->execute([$user['id']]);
}
$stats = ['open'=>0,'in_progress'=>0,'resolved'=>0,'closed'=>0];
foreach ($statStmt->fetchAll() as $r) {
    if (isset($stats[$r['status']])) $stats[$r['status']] = $r['c'];
}

// ── RECENT TICKETS ─────────────────────────────────────────────────────────────
if ($isStaff) {
    $rStmt = $db->query("SELECT t.*,u.name as submitter_name,tech.name as tech_name
        FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tech ON t.assigned_to=tech.id
        ORDER BY t.created_at DESC LIMIT 8");
} else {
    $rStmt = $db->prepare("SELECT t.*,u.name as submitter_name,tech.name as tech_name
        FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tech ON t.assigned_to=tech.id
        WHERE t.user_id=? ORDER BY t.created_at DESC LIMIT 8");
    $rStmt->execute([$user['id']]);
}
$recentTickets = $rStmt->fetchAll();

// ── PRIORITY BREAKDOWN (staff only) ───────────────────────────────────────────
$byPriority = [];
if ($isStaff) {
    $byPriority = $db->query("SELECT priority, COUNT(*) as c FROM tickets GROUP BY priority")->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="page-hero">
  <div>
    <h2 class="page-hero-title">Welcome back, <?= h(explode(' ',$user['name'])[0]) ?>!</h2>
    <p class="page-hero-sub">Here's your IT support overview for today.</p>
  </div>
  <a href="new-ticket.php" class="btn-primary">+ New Ticket</a>
</div>

<!-- STAT CARDS -->
<div class="stats-row">
  <a href="tickets.php?status=open" class="stat-card">
    <div class="stat-num"><?= $stats['open'] ?></div>
    <div class="stat-lbl">Open</div>
    <div class="stat-ico">○</div>
  </a>
  <a href="tickets.php?status=in_progress" class="stat-card stat-warn">
    <div class="stat-num"><?= $stats['in_progress'] ?></div>
    <div class="stat-lbl">In Progress</div>
    <div class="stat-ico">◐</div>
  </a>
  <a href="tickets.php?status=resolved" class="stat-card stat-ok">
    <div class="stat-num"><?= $stats['resolved'] ?></div>
    <div class="stat-lbl">Resolved</div>
    <div class="stat-ico">●</div>
  </a>
  <a href="tickets.php?status=closed" class="stat-card stat-mute">
    <div class="stat-num"><?= $stats['closed'] ?></div>
    <div class="stat-lbl">Closed</div>
    <div class="stat-ico">✕</div>
  </a>
</div>

<!-- LOWER GRID -->
<div class="dash-lower">

  <!-- RECENT TICKETS -->
  <section class="panel">
    <div class="panel-head">
      <h3>Recent Tickets</h3>
      <a href="tickets.php" class="btn-link">View all →</a>
    </div>
    <?php if (!$recentTickets): ?>
      <div class="empty-state">
        <div class="empty-ico">📭</div>
        <p>No tickets yet. <a href="new-ticket.php">Submit one now →</a></p>
      </div>
    <?php else: ?>
      <div class="ticket-list">
        <?php foreach ($recentTickets as $t): ?>
        <a href="ticket.php?id=<?= $t['id'] ?>" class="ticket-row pri-border-<?= h($t['priority']) ?>">
          <div class="ticket-row-main">
            <div class="ticket-row-title"><?= h($t['title']) ?></div>
            <div class="ticket-row-meta">
              #<?= $t['id'] ?> · <?= h($t['category']) ?> · <?= timeAgo($t['created_at']) ?>
              <?= $t['tech_name'] ? ' · ' . h($t['tech_name']) : '' ?>
            </div>
          </div>
          <div class="ticket-row-badges">
            <?= statusBadge($t['status']) ?>
            <?= priorityBadge($t['priority']) ?>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- PRIORITY CHART (staff only) -->
  <?php if ($isStaff && $byPriority): ?>
  <section class="panel">
    <div class="panel-head"><h3>By Priority</h3></div>
    <?php
      $total = array_sum(array_column($byPriority,'c')) ?: 1;
      $colors = ['low'=>'#2dd4a0','medium'=>'#f5a623','high'=>'#ff5757','critical'=>'#ff3b3b'];
    ?>
    <div class="bar-chart">
      <?php foreach ($byPriority as $r): ?>
      <div class="bar-row">
        <div class="bar-lbl"><?= h($r['priority']) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= round($r['c']/$total*100) ?>%;background:<?= $colors[$r['priority']]??'#4f7cff' ?>"></div>
        </div>
        <div class="bar-val"><?= $r['c'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

</div><!-- /dash-lower -->

<?php require_once 'includes/footer.php'; ?>
