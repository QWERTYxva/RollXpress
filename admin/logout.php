<?php
// admin/logout.php - Cierra solo la sesión del panel
require_once 'sesion.php';
exigir_post();

$cookie = session_get_cookie_params();
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', ['expires' => 1, 'path' => $cookie['path']]);
header('Location: login.php');
