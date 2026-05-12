<?php
// logout.php
require_once 'includes/db.php';
startSess();
session_destroy();
header('Location: index.php');
exit;
