<?php
// carrito_api.php - Versión Final y Completa

// Iniciamos la sesión para acceder al ID del usuario
require_once __DIR__ . '/sesion.php';
// Incluimos la conexión a la base de datos
require_once 'db.php';
require_once 'carrito.php';

// 1. SEGURIDAD: Nos aseguramos de que el usuario haya iniciado sesión para cualquier acción.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Error: Debes iniciar sesión para realizar esta acción.']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
// Leemos los datos enviados por JavaScript (en formato JSON)
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// Le decimos al navegador que la respuesta siempre será en formato JSON
header('Content-Type: application/json');

try {
    switch ($action) {
        case 'get':
            echo json_encode(['success' => true, 'cart' => carrito_items($pdo, $usuario_id)]);
            break;

        case 'add':
            // 1. LÓGICA SEGURA PARA ROLL PERSONALIZADO
            if (isset($data['custom_product']['ingredientes'])) {
                $ingredientes_ids = $data['custom_product']['ingredientes'];
                
                if (!is_array($ingredientes_ids) || empty($ingredientes_ids)) {
                    throw new Exception('No se seleccionaron ingredientes.');
                }

                // Normalizamos los IDs: enteros y sin repetidos
                $ingredientes_ids = array_values(array_unique(array_map('intval', $ingredientes_ids)));

                // Preparamos la consulta para buscar los ingredientes reales en la BD
                $placeholders = str_repeat('?,', count($ingredientes_ids) - 1) . '?';
                $stmt = $pdo->prepare("SELECT nombre, precio_adicional, disponible FROM ingredientes WHERE id IN ($placeholders)");
                $stmt->execute($ingredientes_ids);
                $ingredientes_db = $stmt->fetchAll();

                // Verificamos que no nos hayan enviado IDs falsos
                if (count($ingredientes_db) !== count($ingredientes_ids)) {
                    throw new Exception('Se enviaron ingredientes no válidos.');
                }

                $agotados = array_column(array_filter($ingredientes_db, fn($i) => !$i['disponible']), 'nombre');
                if ($agotados) {
                    echo json_encode(['success' => false, 'message' => 'Se agotó: ' . implode(', ', $agotados) . '. Elige otro ingrediente.']);
                    break;
                }

                $precio_base = 4990; // PRECIO BASE FIJADO EN EL SERVIDOR
                $precio_total = $precio_base;
                $nombres_ingredientes = [];

                foreach ($ingredientes_db as $ingrediente) {
                    $precio_total += $ingrediente['precio_adicional'];
                    $nombres_ingredientes[] = $ingrediente['nombre'];
                }

                $descripcion_custom = implode(', ', $nombres_ingredientes);
                $nombre_custom = 'Roll Personalizado';

                $sql = "INSERT INTO carrito_items (usuario_id, producto_id, is_custom, custom_nombre, custom_precio, custom_descripcion, cantidad) VALUES (?, NULL, 1, ?, ?, ?, 1)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$usuario_id, $nombre_custom, $precio_total, $descripcion_custom]);

            // 2. LÓGICA SEGURA PARA PRODUCTO NORMAL
            } elseif (isset($data['producto_id'])) {
                $producto_id = (int)$data['producto_id'];
                
                // VALIDACIÓN CLAVE: ¿Existe el producto en la BD?
                $stmt_check = $pdo->prepare("SELECT nombre, disponible FROM productos WHERE id = ?");
                $stmt_check->execute([$producto_id]);
                $producto = $stmt_check->fetch();
                if (!$producto) {
                    throw new Exception('El producto seleccionado no existe o fue eliminado.');
                }
                if (!$producto['disponible']) {
                    echo json_encode(['success' => false, 'message' => $producto['nombre'] . ' está agotado.']);
                    break;
                }

                $stmt = $pdo->prepare("SELECT * FROM carrito_items WHERE usuario_id = ? AND producto_id = ? AND is_custom = 0");
                $stmt->execute([$usuario_id, $producto_id]);
                $item = $stmt->fetch();
                
                if ($item) {
                    $stmt = $pdo->prepare("UPDATE carrito_items SET cantidad = cantidad + 1 WHERE id = ?");
                    $stmt->execute([$item['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO carrito_items (usuario_id, producto_id, cantidad) VALUES (?, ?, 1)");
                    $stmt->execute([$usuario_id, $producto_id]);
                }
            } else {
                throw new Exception('Datos de producto no válidos.');
            }
            
            echo json_encode(['success' => true]);
            break;

        case 'update':
            $item_id = (int)($data['item_id'] ?? 0);
            $cantidad = (int)($data['cantidad'] ?? 0);
            if (!$item_id) throw new Exception('ID de item no válido.');

            if ($cantidad > 0) {
                $stmt = $pdo->prepare("UPDATE carrito_items SET cantidad = ? WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$cantidad, $item_id, $usuario_id]);
            } else {
                $stmt = $pdo->prepare("DELETE FROM carrito_items WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$item_id, $usuario_id]);
            }
            echo json_encode(['success' => true, 'message' => 'Carrito actualizado.']);
            break;

        // El checkout no va aquí: lo manejan checkout.php, iniciar_pago.php y confirmar_pago.php (Webpay).

        default:
            throw new Exception('Acción no reconocida.');
    }
} catch (Exception $e) {
    // Si algo falla en el 'try', se captura el error aquí.
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // Revertir transacción si falló
    }
    http_response_code(500); // Código de error de servidor
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}
?>