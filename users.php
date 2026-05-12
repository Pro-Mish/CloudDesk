<?php
require_once 'includes/db.php';
$user      = requireRole(['admin']);
$pageTitle = 'Users';
$activePage= 'users';
$db        = getDB();

$users = $db->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM tickets WHERE user_id=u.id) as tickets_submitted,
           (SELECT COUNT(*) FROM tickets WHERE assigned_to=u.id) as tickets_assigned
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-toolbar">
  <div style="color:var(--text2);font-size:.88rem"><?= count($users) ?> registered users</div>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>#</th>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Department</th>
        <th>Tickets Submitted</th>
        <th>Tickets Assigned</th>
        <th>Joined</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td class="td-id"><?= $u['id'] ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:.6rem">
            <div class="small-avatar"><?= strtoupper($u['name'][0]) ?></div>
            <strong><?= h($u['name']) ?></strong>
          </div>
        </td>
        <td style="color:var(--text2)"><?= h($u['email']) ?></td>
        <td><span class="badge badge-<?= h($u['role']) ?>"><?= h($u['role']) ?></span></td>
        <td><?= h($u['department'] ?: '—') ?></td>
        <td style="text-align:center"><?= $u['tickets_submitted'] ?></td>
        <td style="text-align:center"><?= $u['tickets_assigned'] ?: '—' ?></td>
        <td class="td-date"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once 'includes/footer.php'; ?>
