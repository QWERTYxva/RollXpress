<?php
// admin/api_dashboard.php - Cuántos pedidos llegaron desde el último que se vio
define('ADMIN_API', true);
require_once 'seguridad.php';

$stmt = $pdo->prepare("SELECT COUNT(*) AS nuevos, COALESCE(MAX(id), 0) AS ultimo FROM pedidos WHERE id > ?");
$stmt->execute([(int)($_GET['ultimo_pedido_id'] ?? 0)]);
header('Content-Type: application/json');
echo json_encode($stmt->fetch());
