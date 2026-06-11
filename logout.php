<?php
require_once 'config.php';

unset($_SESSION['vip_user_id'], $_SESSION['vip_session_token'], $_SESSION['vip_email']);
setcookie('vip_remember_user', '', time() - 3600, '/');
setcookie('vip_remember_token', '', time() - 3600, '/');
session_regenerate_id(true);
header('Location: index.php');
exit;
