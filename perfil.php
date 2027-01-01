<?php
// perfil.php - Datos y contraseña del cliente. Todo cambio pide la contraseña actual.
require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'datos_usuario.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$usuario_id = (int)$_SESSION['user_id'];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$usuario = $stmt->fetch();
if (!$usuario) { // la cuenta ya no existe
    header('Location: logout.php');
    exit();
}

$form = array_map('strval', array_intersect_key($usuario, array_flip(['nombre', 'email', 'telefono', 'direccion'])));
$avisos = $_SESSION['perfil_avisos'] ?? []; // [formulario => [tipo, texto]]
unset($_SESSION['perfil_avisos']);

// Guarda el aviso y recarga, para que actualizar la página no repita el cambio
function perfil_listo(string $formulario, string $texto): never
{
    $_SESSION['perfil_avisos'] = [$formulario => ['success', $texto]];
    header('Location: perfil.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formulario = isset($_POST['cambiar_password']) ? 'clave' : 'datos';

    if (!hash_equals($_SESSION['csrf'], texto_post('csrf'))) {
        $error = 'El formulario caducó. Inténtalo de nuevo.';
    } elseif ($formulario === 'datos') {
        $anteriores = $form;
        $form = leer_datos_usuario();
        $error = match (true) {
            $form === $anteriores => 'No cambiaste ningún dato.',
            default => error_en_datos($form)
                ?? error_en_clave_actual(texto_post('confirmar_clave'), $usuario['password'])
                ?? (correo_en_uso($pdo, $form['email'], $usuario_id) ? 'Ese correo ya lo usa otra cuenta.' : null),
        };
        if ($error === null) {
            $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, direccion = ? WHERE id = ?")
                ->execute([$form['nombre'], $form['email'], $form['telefono'], $form['direccion'], $usuario_id]);
            $_SESSION['user_name'] = $form['nombre'];
            perfil_listo('datos', 'Datos guardados.');
        }
    } else {
        $nueva = texto_post('password_nueva');
        $error = error_en_clave_nueva($nueva, texto_post('password_confirmar'))
            ?? error_en_clave_actual(texto_post('password_actual'), $usuario['password'])
            ?? (password_verify($nueva, $usuario['password']) ? 'La contraseña nueva debe ser distinta de la actual.' : null);
        if ($error === null) {
            $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $usuario_id]);
            session_regenerate_id(true);
            perfil_listo('clave', 'Contraseña cambiada.');
        }
    }
    $avisos[$formulario] = ['error', $error];
}

$mostrar_aviso = function (string $formulario) use ($avisos): void {
    if (!isset($avisos[$formulario])) return;
    [$tipo, $texto] = $avisos[$formulario];
    echo '<div class="form-message ' . $tipo . '" role="' . ($tipo === 'error' ? 'alert' : 'status') . '">' . htmlspecialchars($texto) . '</div>';
};
$campo_csrf = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';

// Qué sección se está editando: la que pidió el cliente o la que tuvo un error
$editando = $_GET['editar'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') $editando = $formulario;

$stmt = $pdo->prepare("SELECT id, estado, total FROM pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC, id DESC LIMIT 1");
$stmt->execute([$usuario_id]);
$ultimo_pedido = $stmt->fetch();

// Iniciales para el avatar: primera letra del primer y del último nombre
$palabras = preg_split('/\s+/u', trim($usuario['nombre']), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
$iniciales = mb_substr($palabras[0], 0, 1) . (count($palabras) > 1 ? mb_substr(end($palabras), 0, 1) : '');
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$registro = strtotime($usuario['fecha_registro']);

$page_title = "Mi perfil";
include 'header.php';
?>
<main>
    <div class="page-head">
        <div class="container container-angosto perfil-cabeza">
            <span class="avatar" aria-hidden="true"><?php echo htmlspecialchars(mb_strtoupper($iniciales)); ?></span>
            <div>
                <h1><?php echo htmlspecialchars($usuario['nombre']); ?></h1>
                <p>Cliente desde <?php echo $meses[date('n', $registro) - 1] . ' de ' . date('Y', $registro); ?></p>
            </div>
        </div>
    </div>
    <section class="section">
        <div class="container container-angosto perfil">
            <nav class="perfil-menu" aria-label="Mi cuenta">
                <a href="#datos" class="perfil-ancla"><i class="fas fa-user" aria-hidden="true"></i>Mis datos</a>
                <a href="#seguridad" class="perfil-ancla"><i class="fas fa-lock" aria-hidden="true"></i>Seguridad</a>
                <a href="pedidos.php"><i class="fas fa-receipt" aria-hidden="true"></i>Mis pedidos</a>
                <a href="logout.php"><i class="fas fa-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</a>
            </nav>

            <div class="perfil-secciones">
                <section class="panel" id="datos">
                    <div class="panel-cabeza">
                        <h2>Mis datos</h2>
                        <?php if ($editando !== 'datos'): ?>
                        <a href="perfil.php?editar=datos#datos" class="btn btn-linea" aria-label="Editar mis datos">Editar</a>
                        <?php endif; ?>
                    </div>
                    <?php $mostrar_aviso('datos'); ?>

                    <?php if ($editando !== 'datos'): ?>
                    <dl class="ficha">
                        <?php foreach (['nombre' => 'Nombre', 'email' => 'Correo electrónico', 'telefono' => 'Teléfono', 'direccion' => 'Dirección de entrega'] as $campo => $etiqueta): ?>
                        <div><dt><?php echo $etiqueta; ?></dt><dd><?php echo htmlspecialchars(trim((string)$usuario[$campo]) ?: 'Sin agregar'); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <?php else: ?>
                    <form action="perfil.php#datos" method="POST">
                        <?php echo $campo_csrf; ?>
                        <div class="form-group">
                            <label for="nombre">Nombre y apellido</label>
                            <input type="text" name="nombre" id="nombre" autocomplete="name" value="<?php echo htmlspecialchars($form['nombre']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input type="email" name="email" id="email" autocomplete="email" value="<?php echo htmlspecialchars($form['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="tel" name="telefono" id="telefono" autocomplete="tel" value="<?php echo htmlspecialchars($form['telefono']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="direccion">Dirección de entrega</label>
                            <input type="text" name="direccion" id="direccion" autocomplete="street-address" value="<?php echo htmlspecialchars($form['direccion']); ?>" required>
                        </div>
                        <div class="form-group confirmar">
                            <label for="confirmar_clave">Tu contraseña actual</label>
                            <input type="password" name="confirmar_clave" id="confirmar_clave" autocomplete="current-password" aria-describedby="ayuda-confirmar" required>
                            <p class="form-ayuda" id="ayuda-confirmar">La pedimos para confirmar que eres tú.</p>
                        </div>
                        <div class="form-acciones">
                            <button type="submit" name="actualizar_datos" class="btn btn-primary">Guardar cambios</button>
                            <a href="perfil.php#datos" class="btn btn-linea">Cancelar</a>
                        </div>
                    </form>
                    <?php endif; ?>
                </section>

                <section class="panel" id="seguridad">
                    <div class="panel-cabeza">
                        <h2>Seguridad</h2>
                        <?php if ($editando !== 'clave'): ?>
                        <a href="perfil.php?editar=clave#seguridad" class="btn btn-linea" aria-label="Cambiar contraseña">Cambiar</a>
                        <?php endif; ?>
                    </div>
                    <?php $mostrar_aviso('clave'); ?>

                    <?php if ($editando !== 'clave'): ?>
                    <dl class="ficha">
                        <div><dt>Contraseña</dt><dd aria-label="Oculta">••••••••</dd></div>
                    </dl>
                    <?php else: ?>
                    <form action="perfil.php#seguridad" method="POST">
                        <?php echo $campo_csrf; ?>
                        <div class="form-group">
                            <label for="password_actual">Contraseña actual</label>
                            <input type="password" name="password_actual" id="password_actual" autocomplete="current-password" required>
                        </div>
                        <div class="form-group">
                            <label for="password_nueva">Contraseña nueva</label>
                            <input type="password" name="password_nueva" id="password_nueva" autocomplete="new-password" minlength="8" aria-describedby="ayuda-clave" required>
                            <p class="form-ayuda" id="ayuda-clave">Mínimo 8 caracteres y distinta de la actual.</p>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmar">Repite la contraseña nueva</label>
                            <input type="password" name="password_confirmar" id="password_confirmar" autocomplete="new-password" required>
                        </div>
                        <div class="form-acciones">
                            <button type="submit" name="cambiar_password" class="btn btn-primary">Cambiar contraseña</button>
                            <a href="perfil.php#seguridad" class="btn btn-linea">Cancelar</a>
                        </div>
                    </form>
                    <?php endif; ?>
                </section>

                <section class="panel">
                    <div class="panel-cabeza">
                        <h2>Último pedido</h2>
                        <?php if ($ultimo_pedido): ?>
                        <a href="pedidos.php" class="btn btn-linea">Ver todos</a>
                        <?php else: ?>
                        <a href="menu.php" class="btn btn-linea">Ver el menú</a>
                        <?php endif; ?>
                    </div>
                    <dl class="ficha">
                        <?php if ($ultimo_pedido): ?>
                        <div><dt>Pedido #<?php echo (int)$ultimo_pedido['id']; ?></dt><dd><?php echo htmlspecialchars($ultimo_pedido['estado']); ?>, $<?php echo number_format($ultimo_pedido['total'], 0, ',', '.'); ?></dd></div>
                        <?php else: ?>
                        <div><dt>Pedidos</dt><dd>Todavía no has pedido</dd></div>
                        <?php endif; ?>
                    </dl>
                </section>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
