<?php
require_once 'includes/db.php';
startSess();

// Already logged in → go to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php'); exit;
}

$error = '';
$tab   = 'login';

// ── HANDLE POST ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email=?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                header('Location: dashboard.php'); exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
        $tab = 'login';
    }

    if ($action === 'register') {
        $tab      = 'register';
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $dept     = trim($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$name || !$email || !$password) {
            $error = 'All required fields must be filled.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $db    = getDB();
            $check = $db->prepare("SELECT id FROM users WHERE email=?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'That email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $db->prepare("INSERT INTO users (name,email,password,role,department) VALUES (?,?,?,'user',?)");
                $ins->execute([$name, $email, $hash, $dept]);
                $_SESSION['user_id']   = $db->lastInsertId();
                $_SESSION['user_role'] = 'user';
                header('Location: dashboard.php'); exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CloudDesk — Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">

<div class="auth-bg">
  <div class="orb orb1"></div>
  <div class="orb orb2"></div>
  <div class="orb orb3"></div>
</div>

<div class="auth-wrap">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="logo-mark">⚡</div>
      <span class="logo-text">CloudDesk</span>
    </div>
    <p class="auth-sub">IT Support Portal</p>

    <!-- TAB SWITCHER -->
    <div class="auth-tabs">
      <a href="?tab=login"    class="auth-tab <?= $tab==='login'    ?'active':'' ?>">Sign In</a>
      <a href="?tab=register" class="auth-tab <?= $tab==='register' ?'active':'' ?>">Register</a>
    </div>

    <?php
      // Let GET tab override
      if (!$_POST && isset($_GET['tab'])) $tab = $_GET['tab'];
    ?>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <?php if ($tab === 'login'): ?>
    <form method="POST" class="auth-form">
      <input type="hidden" name="action" value="login">
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@company.com" required autofocus
               value="<?= h($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <div class="demo-box">
        <strong>Demo accounts:</strong><br>
        admin@clouddesk.com / admin123<br>
        tech@clouddesk.com &nbsp;/ tech123<br>
        user@clouddesk.com &nbsp;/ user123
      </div>
      <button type="submit" class="btn-primary full">Sign In →</button>
    </form>

    <!-- REGISTER FORM -->
    <?php else: ?>
    <form method="POST" class="auth-form">
      <input type="hidden" name="action" value="register">
      <div class="field">
        <label>Full Name *</label>
        <input type="text" name="name" placeholder="Jane Smith" required value="<?= h($_POST['name'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Email Address *</label>
        <input type="email" name="email" placeholder="jane@company.com" required value="<?= h($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Department</label>
        <input type="text" name="department" placeholder="Finance, HR, Sales…" value="<?= h($_POST['department'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Password * <small>(min 6 chars)</small></label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn-primary full">Create Account →</button>
    </form>
    <?php endif; ?>

  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
