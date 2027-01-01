<?php
// logout.php
require_once __DIR__ . '/sesion.php';

// Elimina todas las variables de sesión.
$_SESSION = array();

// Destruye la sesión.
session_destroy();

// Redirige al usuario a la página de inicio.
header("Location: index.php");
exit();
?>