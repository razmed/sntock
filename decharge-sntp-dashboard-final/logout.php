<?php
require_once __DIR__ . '/config.php';

unset($_SESSION['is_admin']);
unset($_SESSION['admin_username']);
session_destroy();

header('Location: login.php');
exit;
