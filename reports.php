<?php
require_once 'includes/db.php';
$user      = requireRole(['admin','technician']);
$pageTitle = 'Reports';
$activePage= 'reports';
$db        = getDB();

// ── AGGREGATE DATA ────────────────────────────────────────────────────────────
$byStatus   = $db->query("SELECT status,   COUNT(*) as c FROM tickets GROUP BY status")->fetchAll();
$byPriority = $db->query("SELECT priority, COUNT(*) as c FROM tickets GROUP BY priority")->fetchAll();
$byCategory = $db->query("SELECT category, COUNT(*) as c FROM tickets GROUP BY category ORDER BY c DESC")->fetchAll();
$total      = $db->query("SELECT COUNT(*) as c FROM tickets")->fetch()['c'];
$avgResolve = $db->query("SELECT AVG((julianday(updated_at)-julianday(created_at))*24) as avg_h FROM tickets WHERE status IN('resolved','closed')")->fetch()['avg_h'];

// Technician performance
$techPerf = $db->query("
    SELECT u.name, u.id,
           COUNT(t.id) as total,
           SUM(CASE WHEN t.status IN ('resolved','closed') THEN 1 ELSE 0 END) as resolved,
           SUM(CASE WHEN t.status='open' THEN 1 ELSE 0 END) as open_cnt
    FROM users u
    LEFT JOIN tickets t ON t.assigned_to=u.id
    WHERE u.role='technician'
    GROUP BY u.id
    ORDER BY resolved DESC
")->fetchAll();

// Monthly trend (last 6 months)
$monthly = $db->query("
    SELECT strftime('%Y-%m', created_at) as month, COUNT(*) as c
    FROM tickets
    WHERE created_at >= date('now','-6 months')
    GROUP BY month ORDER BY month ASC
")->fetchAll();

$stColors = ['open'=>'#4f7cff','in_progress'=>'#f5a623','resolved'=>'#2dd4a0','closed'=>'#545d6e'];
$prColors = ['low'=>'#2dd4a0','medium'=>'#f5a623','high'=>'#ff5757','critical'=>'#ff3b3b'];

function pct($n,$total) { return $total ? round($n/$total*100) : 0; }

require_once 'includes/header.php';
?>

<!-- SUMMARY ROW -->
<div class="report-summary">
  <div class="sum-card">
    <div class="sum-num"><?= $total ?></div>
    <div class="sum-lbl">Total Tickets</div>
  </div>
  <div class="sum-card">
    <?php $res = array_sum(array_column(array_filter($byStatus, fn($r)=>in_array($r['status'],['resolved','closed'])), 'c')); ?>
    <div class="sum-num"><?= $total ? round($res/$total*100) : 0 ?>%</div>
    <div class="sum-lbl">Resolution Rate</div>
  </div>
  <div class="sum-card">
    <div class="sum-num"><?= $avgResolve ? round($avgResolve,1).'h' : '—' ?></div>
    <div class="sum-lbl">Avg. Resolution Time</div>
  </div>
  <div class="sum-card">
    <div class="sum-num"><?= count($techPerf) ?></div>
    <div class="sum-lbl">Active Technicians</div>
  </div>
</div>

<div class="reports-grid">

  <!-- BY STATUS -->
  <div class="report-card">
    <h3>Tickets by Status</h3>
    <div class="bar-chart">
      <?php foreach ($byStatus as $r): ?>
      <div class="bar-row">
        <div class="bar-lbl"><?= str_replace('_',' ',$r['status']) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= pct($r['c'],$total) ?>%;background:<?= $stColors[$r['status']]??'#4f7cff' ?>"></div>
        </div>
        <div class="bar-val"><?= $r['c'] ?> <small>(<?= pct($r['c'],$total) ?>%)</small></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- BY PRIORITY -->
  <div class="report-card">
    <h3>Tickets by Priority</h3>
    <div class="bar-chart">
      <?php foreach ($byPriority as $r): ?>
      <div class="bar-row">
        <div class="bar-lbl"><?= h($r['priority']) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= pct($r['c'],$total) ?>%;background:<?= $prColors[$r['priority']]??'#4f7cff' ?>"></div>
        </div>
        <div class="bar-val"><?= $r['c'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- BY CATEGORY -->
  <div class="report-card">
    <h3>Top Categories</h3>
    <div class="bar-chart">
      <?php foreach ($byCategory as $r): ?>
      <div class="bar-row">
        <div class="bar-lbl"><?= h($r['category']) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= pct($r['c'],$total) ?>%;background:#7b5ea7"></div>
        </div>
        <div class="bar-val"><?= $r['c'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- MONTHLY TREND -->
  <div class="report-card">
    <h3>Monthly Trend (6 months)</h3>
    <?php if (!$monthly): ?>
      <p class="muted-text">Not enough data yet.</p>
    <?php else:
      $maxM = max(array_column($monthly,'c')) ?: 1;
    ?>
    <div class="bar-chart bar-chart-horiz">
      <?php foreach ($monthly as $r): ?>
      <div class="bar-row">
        <div class="bar-lbl"><?= h($r['month']) ?></div>
        <div class="bar-track">
          <div class="bar-fill" style="width:<?= round($r['c']/$maxM*100) ?>%;background:#4f7cff"></div>
        </div>
        <div class="bar-val"><?= $r['c'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

</div><!-- /reports-grid -->

<!-- TECHNICIAN PERFORMANCE TABLE -->
<?php if ($techPerf && $user['role']==='admin'): ?>
<div class="report-card report-card-full">
  <h3>Technician Performance</h3>
  <table class="data-table">
    <thead>
      <tr>
        <th>Technician</th>
        <th>Total Assigned</th>
        <th>Resolved/Closed</th>
        <th>Still Open</th>
        <th>Resolution Rate</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($techPerf as $t): ?>
      <tr>
        <td><strong><?= h($t['name']) ?></strong></td>
        <td><?= $t['total'] ?></td>
        <td style="color:var(--success)"><?= $t['resolved'] ?></td>
        <td><?= $t['open_cnt'] ?></td>
        <td>
          <?php $rate = $t['total'] ? round($t['resolved']/$t['total']*100) : 0; ?>
          <div style="display:flex;align-items:center;gap:.5rem">
            <div class="bar-track" style="width:100px">
              <div class="bar-fill" style="width:<?= $rate ?>%;background:<?= $rate>70?'#2dd4a0':($rate>40?'#f5a623':'#ff5757') ?>"></div>
            </div>
            <span><?= $rate ?>%</span>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
