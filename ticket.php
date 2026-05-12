<?php
require_once 'includes/db.php';
$user = requireLogin();

$id = (int)($_GET['id'] ?? 0);
$db = getDB();

// Fetch ticket
$stmt = $db->prepare("
    SELECT t.*, u.name as submitter_name, u.email as submitter_email,
           tech.name as tech_name
    FROM tickets t
    JOIN  users u    ON t.user_id    = u.id
    LEFT JOIN users tech ON t.assigned_to = tech.id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    $_SESSION['flash_error'] = 'Ticket not found.';
    header('Location: tickets.php'); exit;
}

// Access check: users can only see their own tickets
if ($user['role']==='user' && $ticket['user_id']!=$user['id']) {
    $_SESSION['flash_error'] = 'Access denied.';
    header('Location: tickets.php'); exit;
}

// ── HANDLE POST ACTIONS ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';

    // Add comment
    if ($action==='comment') {
        $comment = trim($_POST['comment'] ?? '');
        if ($comment) {
            $cStmt = $db->prepare("INSERT INTO comments (ticket_id,user_id,comment) VALUES (?,?,?)");
            $cStmt->execute([$id, $user['id'], $comment]);
            // Notify ticket owner if commenter isn't the owner
            if ($ticket['user_id'] != $user['id']) {
                addNotif($ticket['user_id'], $user['name'].' commented on ticket: '.$ticket['title'], 'comment', $id);
            }
            $_SESSION['flash_success'] = 'Comment added.';
        }
        header("Location: ticket.php?id=$id"); exit;
    }

    // Update ticket (staff only)
    if ($action==='update' && isStaff($user)) {
        $newStatus   = $_POST['status']   ?? $ticket['status'];
        $newPriority = $_POST['priority'] ?? $ticket['priority'];
        $newAssign   = $_POST['assigned_to'] ? (int)$_POST['assigned_to'] : null;

        $allowed_s = ['open','in_progress','resolved','closed'];
        $allowed_p = ['low','medium','high','critical'];
        if (!in_array($newStatus,   $allowed_s)) $newStatus   = $ticket['status'];
        if (!in_array($newPriority, $allowed_p)) $newPriority = $ticket['priority'];

        $upd = $db->prepare("UPDATE tickets SET status=?,priority=?,assigned_to=?,updated_at=CURRENT_TIMESTAMP WHERE id=?");
        $upd->execute([$newStatus, $newPriority, $newAssign, $id]);

        // Notify submitter of status change
        if ($newStatus !== $ticket['status']) {
            addNotif($ticket['user_id'], "Ticket #$id status changed to: ".strtoupper($newStatus), 'status', $id);
        }
        $_SESSION['flash_success'] = 'Ticket updated successfully.';
        header("Location: ticket.php?id=$id"); exit;
    }
}

// Fetch comments
$cStmt = $db->prepare("
    SELECT c.*, u.name as author_name, u.role as author_role
    FROM comments c JOIN users u ON c.user_id=u.id
    WHERE c.ticket_id=? ORDER BY c.created_at ASC
");
$cStmt->execute([$id]);
$comments = $cStmt->fetchAll();

// Technicians for assignment dropdown
$techs = [];
if (isStaff($user)) {
    $techs = $db->query("SELECT id,name FROM users WHERE role IN ('technician','admin') ORDER BY name")->fetchAll();
}

$pageTitle  = 'Ticket #'.$id;
$activePage = $user['role']==='user' ? 'tickets' : 'all-tickets';

require_once 'includes/header.php';
?>

<!-- BREADCRUMB -->
<nav class="breadcrumb">
  <a href="dashboard.php">Dashboard</a> ›
  <a href="<?= isStaff($user)?'all-tickets.php':'tickets.php' ?>">Tickets</a> ›
  <span>#<?= $id ?></span>
</nav>

<div class="ticket-detail-wrap">

  <!-- ── LEFT: TICKET BODY ── -->
  <div class="ticket-detail-main">

    <!-- HEADER -->
    <div class="detail-card">
      <div class="detail-header">
        <h2 class="detail-title"><?= h($ticket['title']) ?></h2>
        <div class="detail-badges">
          <?= statusBadge($ticket['status']) ?>
          <?= priorityBadge($ticket['priority']) ?>
          <span class="badge badge-cat"><?= h($ticket['category']) ?></span>
        </div>
      </div>

      <div class="detail-meta-grid">
        <div class="meta-item">
          <label>Submitted by</label>
          <span><?= h($ticket['submitter_name']) ?></span>
        </div>
        <div class="meta-item">
          <label>Assigned to</label>
          <span><?= $ticket['tech_name'] ? h($ticket['tech_name']) : '—' ?></span>
        </div>
        <div class="meta-item">
          <label>Created</label>
          <span><?= date('d M Y, H:i', strtotime($ticket['created_at'])) ?></span>
        </div>
        <div class="meta-item">
          <label>Last Updated</label>
          <span><?= date('d M Y, H:i', strtotime($ticket['updated_at'])) ?></span>
        </div>
      </div>

      <div class="detail-section-title">Description</div>
      <div class="detail-description"><?= nl2br(h($ticket['description'])) ?></div>

      <?php if ($ticket['attachment']): ?>
      <div class="detail-section-title" style="margin-top:1rem">Attachment</div>
      <div class="attachment-chip">📎 <?= h($ticket['attachment']) ?></div>
      <?php endif; ?>
    </div>

    <!-- COMMENTS -->
    <div class="detail-card">
      <div class="detail-section-title">Comments (<?= count($comments) ?>)</div>

      <?php if (!$comments): ?>
        <p class="muted-text">No comments yet. Be the first to add one.</p>
      <?php else: ?>
        <div class="comments-thread">
          <?php foreach ($comments as $c): ?>
          <div class="comment-bubble <?= $c['author_role']==='user'?'comment-user':'comment-staff' ?>">
            <div class="comment-head">
              <strong><?= h($c['author_name']) ?></strong>
              <span class="badge badge-<?= h($c['author_role']) ?>"><?= h($c['author_role']) ?></span>
              <span class="comment-time"><?= date('d M Y, H:i', strtotime($c['created_at'])) ?></span>
            </div>
            <div class="comment-body"><?= nl2br(h($c['comment'])) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- ADD COMMENT -->
      <form method="POST" class="comment-form">
        <input type="hidden" name="action" value="comment">
        <textarea name="comment" placeholder="Write a comment…" rows="3" required></textarea>
        <button type="submit" class="btn-primary">Post Comment</button>
      </form>
    </div>

  </div><!-- /ticket-detail-main -->

  <!-- ── RIGHT: SIDEBAR PANEL ── -->
  <aside class="ticket-detail-side">

    <!-- ADMIN CONTROLS -->
    <?php if (isStaff($user)): ?>
    <div class="detail-card">
      <div class="detail-section-title">Update Ticket</div>
      <form method="POST" class="control-form">
        <input type="hidden" name="action" value="update">
        <div class="field">
          <label>Status</label>
          <select name="status">
            <?php foreach (['open','in_progress','resolved','closed'] as $s): ?>
            <option value="<?= $s ?>" <?= $ticket['status']===$s?'selected':'' ?>><?= str_replace('_',' ',$s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Priority</label>
          <select name="priority">
            <?php foreach (['low','medium','high','critical'] as $p): ?>
            <option value="<?= $p ?>" <?= $ticket['priority']===$p?'selected':'' ?>><?= $p ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Assign to</label>
          <select name="assigned_to">
            <option value="">— Unassigned —</option>
            <?php foreach ($techs as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $ticket['assigned_to']==$t['id']?'selected':'' ?>><?= h($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn-primary full">Save Changes</button>
      </form>
    </div>
    <?php endif; ?>

    <!-- QUICK INFO -->
    <div class="detail-card info-sidebar">
      <div class="detail-section-title">Quick Info</div>
      <div class="info-row"><span>Ticket ID</span><strong>#<?= $id ?></strong></div>
      <div class="info-row"><span>Category</span><strong><?= h($ticket['category']) ?></strong></div>
      <div class="info-row"><span>Priority</span><?= priorityBadge($ticket['priority']) ?></div>
      <div class="info-row"><span>Status</span><?= statusBadge($ticket['status']) ?></div>
      <div class="info-row"><span>Comments</span><strong><?= count($comments) ?></strong></div>
    </div>

    <div class="detail-card-actions">
      <a href="<?= isStaff($user)?'all-tickets.php':'tickets.php' ?>" class="btn-secondary full">← Back to Tickets</a>
    </div>

  </aside>

</div><!-- /ticket-detail-wrap -->

<?php require_once 'includes/footer.php'; ?>
