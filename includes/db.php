<?php
// ── DATABASE CONNECTION ───────────────────────────────────────────────────────
function getDB() {
    static $db = null;
    if ($db) return $db;
    $path = __DIR__ . '/../clouddesk.db';
    $db   = new PDO('sqlite:' . $path);
    $db->setAttribute(PDO::ATTR_ERRMODE,          PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON;');
    return $db;
}

// ── INITIALISE SCHEMA + SEED ──────────────────────────────────────────────────
function initDB() {
    $db = getDB();

    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'user',
        department TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        description TEXT NOT NULL,
        category TEXT NOT NULL,
        priority TEXT NOT NULL DEFAULT 'medium',
        status TEXT NOT NULL DEFAULT 'open',
        user_id INTEGER NOT NULL,
        assigned_to INTEGER,
        attachment TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id)     REFERENCES users(id),
        FOREIGN KEY (assigned_to) REFERENCES users(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS comments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL,
        user_id   INTEGER NOT NULL,
        comment   TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES tickets(id),
        FOREIGN KEY (user_id)   REFERENCES users(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id   INTEGER NOT NULL,
        message   TEXT NOT NULL,
        type      TEXT DEFAULT 'info',
        is_read   INTEGER DEFAULT 0,
        ticket_id INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // Seed if empty
    $count = $db->query("SELECT COUNT(*) as c FROM users")->fetch()['c'];
    if ($count == 0) {
        $a = password_hash('admin123', PASSWORD_DEFAULT);
        $t = password_hash('tech123',  PASSWORD_DEFAULT);
        $u = password_hash('user123',  PASSWORD_DEFAULT);
        $db->exec("INSERT INTO users (name,email,password,role,department) VALUES
            ('Admin User',   'admin@clouddesk.com', '$a', 'admin',      'IT Management'),
            ('Tech Support', 'tech@clouddesk.com',  '$t', 'technician', 'IT Support'),
            ('Jane Smith',   'user@clouddesk.com',  '$u', 'user',       'Finance')");

        $db->exec("INSERT INTO tickets (title,description,category,priority,status,user_id,assigned_to) VALUES
            ('Cannot connect to VPN',    'Timeout error when connecting from home.',              'Network',  'high',     'open',        3, 2),
            ('Printer not working',      'Floor 2 printer shows offline even when powered on.',   'Hardware', 'medium',   'in_progress', 3, 2),
            ('Password reset request',   'Forgot email password, need it reset urgently.',        'Account',  'critical', 'resolved',    3, 2)");
    }
}

// ── AUTH HELPERS ──────────────────────────────────────────────────────────────
function startSess() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function currentUser() {
    startSess();
    if (empty($_SESSION['user_id'])) return null;
    $db   = getDB();
    $stmt = $db->prepare("SELECT id,name,email,role,department FROM users WHERE id=?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function requireLogin() {
    $u = currentUser();
    if (!$u) { header('Location: index.php'); exit; }
    return $u;
}

function requireRole(array $roles) {
    $u = requireLogin();
    if (!in_array($u['role'], $roles)) { header('Location: dashboard.php'); exit; }
    return $u;
}

function isStaff($user) {
    return in_array($user['role'], ['admin','technician']);
}

// ── NOTIFICATION HELPERS ──────────────────────────────────────────────────────
function notifCount($userId) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetch()['c'];
}

function addNotif($userId, $message, $type = 'info', $ticketId = null) {
    $db   = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id,message,type,ticket_id) VALUES (?,?,?,?)");
    $stmt->execute([$userId, $message, $type, $ticketId]);
}

// ── TINY HELPERS ──────────────────────────────────────────────────────────────
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function statusBadge($s) {
    $map = ['open'=>'badge-open','in_progress'=>'badge-inprog','resolved'=>'badge-resolved','closed'=>'badge-closed'];
    $cls = $map[$s] ?? 'badge-open';
    return "<span class='badge {$cls}'>" . h(str_replace('_',' ',$s)) . "</span>";
}
function priorityBadge($p) {
    return "<span class='pri pri-{$p}'>" . h($p) . "</span>";
}

function timeAgo($dt) {
    $diff = time() - strtotime($dt);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return round($diff/60)   . 'm ago';
    if ($diff < 86400)  return round($diff/3600)  . 'h ago';
    return round($diff/86400) . 'd ago';
}

initDB();
?>
