<?php
// includes/header.php
// Usage: require_once 'includes/header.php';
// Expects: $pageTitle, $activePage, and $user (set before include)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? 'CloudDesk') ?> — CloudDesk</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>

<div class="app-shell">

<!-- ═══ SIDEBAR ═══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-mark">⚡</div>
    <span class="logo-text">CloudDesk</span>
  </div>

  <nav class="sidebar-nav">
    <a href="dashboard.php"   class="nav-item <?= $activePage==='dashboard'   ?'active':'' ?>">
      <span class="nav-icon">◉</span><span>Dashboard</span>
    </a>
    <a href="tickets.php"     class="nav-item <?= $activePage==='tickets'     ?'active':'' ?>">
      <span class="nav-icon">◈</span><span>My Tickets</span>
    </a>
    <a href="new-ticket.php"  class="nav-item <?= $activePage==='new-ticket'  ?'active':'' ?>">
      <span class="nav-icon">✦</span><span>New Ticket</span>
    </a>
    <?php if (isStaff($user)): ?>
    <a href="all-tickets.php" class="nav-item <?= $activePage==='all-tickets' ?'active':'' ?>">
      <span class="nav-icon">◧</span><span>All Tickets</span>
    </a>
    <a href="reports.php"     class="nav-item <?= $activePage==='reports'     ?'active':'' ?>">
      <span class="nav-icon">◰</span><span>Reports</span>
    </a>
    <?php endif; ?>
    <?php if ($user['role']==='admin'): ?>
    <a href="users.php"       class="nav-item <?= $activePage==='users'       ?'active':'' ?>">
      <span class="nav-icon">◑</span><span>Users</span>
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper($user['name'][0]) ?></div>
      <div class="user-chip-info">
        <div class="user-chip-name"><?= h($user['name']) ?></div>
        <div class="badge badge-<?= h($user['role']) ?>"><?= h($user['role']) ?></div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn" title="Sign out">⏻</a>
  </div>
</aside>

<!-- ═══ MAIN ═══ -->
<div class="main-wrap">

  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" onclick="toggleSidebar()">☰</button>
      <h1 class="topbar-title"><?= h($pageTitle ?? '') ?></h1>
    </div>
    <div class="topbar-right">
      <?php
        $nc = notifCount($user['id']);
      ?>
      <div class="notif-wrap" id="notif-wrap">
        <button class="notif-btn" onclick="toggleNotif()" id="notif-toggle">
          🔔
          <?php if ($nc > 0): ?>
          <span class="notif-dot"><?= $nc ?></span>
          <?php endif; ?>
        </button>
        <div class="notif-panel hidden" id="notif-panel">
          <div class="notif-panel-head">
            <span>Notifications</span>
            <a href="notifications.php?mark_read=1" class="notif-mark-read">Mark all read</a>
          </div>
          <div id="notif-panel-body">
            <?php
              $db    = getDB();
              $nstmt = $db->prepare("SELECT n.*,t.title as ticket_title FROM notifications n LEFT JOIN tickets t ON n.ticket_id=t.id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 15");
              $nstmt->execute([$user['id']]);
              $notifs = $nstmt->fetchAll();
              if (!$notifs): ?>
                <div class="notif-empty">No notifications yet</div>
            <?php else: foreach ($notifs as $n): ?>
              <a href="<?= $n['ticket_id'] ? 'ticket.php?id='.h($n['ticket_id']) : '#' ?>"
                 class="notif-item <?= $n['is_read']?'':'unread' ?>">
                <div class="notif-msg"><?= h($n['message']) ?></div>
                <div class="notif-time"><?= timeAgo($n['created_at']) ?></div>
              </a>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- PAGE CONTENT STARTS HERE -->
  <main class="page-content">
<?php
// Flash messages
if (!empty($_SESSION['flash_success'])) {
    echo '<div class="flash flash-success">' . h($_SESSION['flash_success']) . '</div>';
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    echo '<div class="flash flash-error">' . h($_SESSION['flash_error']) . '</div>';
    unset($_SESSION['flash_error']);
}
?>
