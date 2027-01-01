<?php
// admin/guardar_producto.php
require_once 'seguridad.php';
exigir_post();

// Guarda la foto subida y devuelve su ruta, o null si no se subió ninguna.
function guardar_foto(?array $foto): ?string
{
    if (!$foto || $foto['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('No se pudo subir la foto. Comprueba que pese menos de 2 MB.');
    }
    // El tipo se mira en el contenido del archivo, no en el nombre que envía el navegador.
    $extensiones = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($foto['tmp_name']);
    $extension = $extensiones[$info[2] ?? 0] ?? null;
    if (!$extension) {
        throw new RuntimeException('La foto debe ser JPG, PNG o WebP.');
    }
    $ruta = 'img/productos/' . bin2hex(random_bytes(8)) . '.' . $extension;
    $carpeta = __DIR__ . '/../img/productos';
    if ((!is_dir($carpeta) && !mkdir($carpeta, 0755)) || !move_uploaded_file($foto['tmp_name'], __DIR__ . '/../' . $ruta)) {
        throw new RuntimeException('No se pudo guardar la foto en el servidor.');
    }
    return $ruta;
}

$id = (int)($_POST['id'] ?? 0);
$producto = [
    'id' => $id ?: '',
    'nombre' => trim((string)($_POST['nombre'] ?? '')),
    'descripcion' => trim((string)($_POST['descripcion'] ?? '')),
    'precio' => (int)($_POST['precio'] ?? 0),
    'categoria' => mb_strtolower(trim((string)($_POST['categoria'] ?? ''))),
    'imagen' => '',
    'popular' => isset($_POST['popular']) ? 1 : 0,
    'destacado' => isset($_POST['destacado']) ? 1 : 0,
];
if ($id) {
    $stmt = $pdo->prepare("SELECT imagen FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto['imagen'] = (string)$stmt->fetchColumn();
}

try {
    if ($producto['nombre'] === '' || $producto['categoria'] === '' || $producto['precio'] < 1) {
        throw new RuntimeException('Completa el nombre, la categoría y un precio mayor que cero.');
    }
    $producto['imagen'] = guardar_foto($_FILES['foto'] ?? null) ?? $producto['imagen'];
} catch (RuntimeException $e) {
    $error = $e->getMessage();
    $page_title = $id ? 'Editar producto' : 'Añadir producto';
    include 'formulario_producto.php';
    exit();
}

$valores = [$producto['nombre'], $producto['descripcion'], $producto['precio'], $producto['categoria'], $producto['imagen'], $producto['popular'], $producto['destacado']];
if ($id) {
    $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, categoria = ?, imagen = ?, popular = ?, destacado = ? WHERE id = ?")
        ->execute([...$valores, $id]);
} else {
    $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, categoria, imagen, popular, destacado) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute($valores);
}
avisar('Guardado: ' . $producto['nombre'] . '.');
header('Location: productos.php');
