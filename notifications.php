<?php
require_once 'includes/db.php';
$user = requireLogin();
if (isset($_GET['mark_read'])) {
    $db = getDB();
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user['id']]);
}
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
exit;
