<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

unset($_SESSION['admin_logged_in'], $_SESSION['admin_username']);
session_regenerate_id(true);

header('Location: login.php');
exit;
