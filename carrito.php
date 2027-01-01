<?php
// carrito.php - Lo que el cliente tiene en su carrito, con precios de la base de datos.
// Lo usan carrito_api.php, checkout.php e iniciar_pago.php

function carrito_items(PDO $pdo, int $usuario_id): array
{
    $stmt = $pdo->prepare(
        "SELECT ci.id, ci.cantidad, ci.is_custom, ci.custom_nombre, ci.custom_precio, ci.custom_descripcion, p.nombre, p.precio, p.disponible
         FROM carrito_items ci LEFT JOIN productos p ON ci.producto_id = p.id
         WHERE ci.usuario_id = ? ORDER BY ci.id"
    );
    $stmt->execute([$usuario_id]);
    $agotados = $pdo->query("SELECT nombre FROM ingredientes WHERE disponible = 0")->fetchAll(PDO::FETCH_COLUMN);

    $items = [];
    foreach ($stmt as $fila) {
        $propio = (bool)$fila['is_custom'];
        $faltan = $propio ? array_intersect(explode(', ', (string)$fila['custom_descripcion']), $agotados) : [];
        $items[] = [
            'id' => (int)$fila['id'],
            'cantidad' => (int)$fila['cantidad'],
            'nombre' => $propio ? ($fila['custom_nombre'] ?: 'Roll Personalizado') : (string)$fila['nombre'],
            'precio' => (int)($propio ? $fila['custom_precio'] : $fila['precio']),
            'descripcion' => $propio ? (string)$fila['custom_descripcion'] : '',
            'agotado' => match (true) { // texto para el cliente, o '' si se puede pedir
                $faltan !== [] => 'Se agotó: ' . implode(', ', $faltan),
                !$propio && !$fila['disponible'] => 'Agotado',
                default => '',
            },
        ];
    }
    return $items;
}

function carrito_total(array $items): int
{
    return array_sum(array_map(fn($item) => $item['precio'] * $item['cantidad'], $items));
}
