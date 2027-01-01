<?php
// admin/seguridad.php - Se incluye al principio de cada página privada del panel
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/../db.php';

$admin = admin_actual($pdo);
if (!$admin) {
    if (defined('ADMIN_API')) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit('{"error":"sesion"}');
    }
    header('Location: login.php');
    exit();
}
if (!defined('ADMIN_API')) {
    $_SESSION['actividad'] = time(); // Las consultas automáticas no cuentan como actividad
}
