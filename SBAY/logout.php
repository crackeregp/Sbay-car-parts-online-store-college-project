<?php
require_once __DIR__ . '/assets/config/db.php';

session_unset();
session_destroy();

session_start();
$_SESSION['flash']['success'] = 'You have been logged out.';

header('Location: login.php');
exit;
