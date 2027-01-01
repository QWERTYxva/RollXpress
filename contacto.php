<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Incluimos los archivos de la librería PHPMailer
require 'src/Exception.php';
require 'src/PHPMailer.php';
require 'src/SMTP.php';
require_once 'config.php';
$page_title = "Contacto";
require 'header.php';

$mensaje_usuario = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = strip_tags(trim($_POST["nombre"]));
    $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $asunto = strip_tags(trim($_POST["asunto"]));
    $mensaje = trim($_POST["mensaje"]);

    if (empty($nombre) || empty($asunto) || empty($mensaje) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje_usuario = "Por favor, completa todos los campos correctamente.";
    } elseif (SMTP_HOST === '') {
        $mensaje_usuario = 'El formulario no está disponible por ahora. Escríbenos por WhatsApp al +56 9 8268 4951.';
    } else {
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USUARIO;
            $mail->Password   = SMTP_CLAVE;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Remitente y Destinatario
            $mail->setFrom(SMTP_USUARIO, 'Sitio Web RollXpress'); // Quien envía
            $mail->addAddress(CORREO_CONTACTO, 'RollXpress Admin'); // Quien recibe
            $mail->addReplyTo($email, $nombre); // Para poder responder directamente al cliente

            // Contenido del Email
            $mail->isHTML(true); // Permite usar HTML en el cuerpo
            $mail->Subject = "Nuevo Mensaje de Contacto: $asunto";
            $mail->Body    = "<h2>Has recibido un nuevo mensaje desde el sitio web:</h2>
                              <p><b>Nombre:</b> " . htmlspecialchars($nombre) . "</p>
                              <p><b>Email:</b> " . htmlspecialchars($email) . "</p>
                              <hr>
                              <p><b>Mensaje:</b><br>" . nl2br(htmlspecialchars($mensaje)) . "</p>";
            $mail->AltBody = "Nombre: $nombre\nEmail: $email\n\nMensaje:\n$mensaje";

            $mail->send();
            $mensaje_usuario = '¡Gracias! Tu mensaje ha sido enviado exitosamente.';
        } catch (Exception $e) {
            error_log('Contacto: ' . $mail->ErrorInfo);
            $mensaje_usuario = 'No pudimos enviar tu mensaje. Inténtalo más tarde o escríbenos por WhatsApp.';
        }
    }
}
?>

<main>
    <div class="page-head">
        <div class="container">
            <h1>Contacto</h1>
            <p>Para dudas sobre un pedido en curso, lo más rápido es WhatsApp.</p>
        </div>
    </div>
    <section class="section">
        <div class="container dos-columnas">
            <div class="panel">
                <h2>Encuéntranos</h2>
                <ul class="contacto-datos">
                    <li><i class="fab fa-whatsapp" aria-hidden="true"></i><a href="https://wa.me/56982684951">+56 9 8268 4951</a></li>
                    <li><i class="fas fa-envelope" aria-hidden="true"></i><a href="mailto:contacto@rollxpress.cl">contacto@rollxpress.cl</a></li>
                    <li><i class="fas fa-location-dot" aria-hidden="true"></i><span>Gran Av. José Miguel Carrera 8790, La Cisterna</span></li>
                    <li><i class="fas fa-clock" aria-hidden="true"></i><span>Martes a domingo, 13:00 a 22:30</span></li>
                </ul>
            </div>

            <form action="contacto.php" method="POST" class="panel">
                <h2>Envíanos un mensaje</h2>
                <?php if ($mensaje_usuario): ?>
                <div class="form-message" role="status"><?php echo $mensaje_usuario; ?></div>
                <?php endif; ?>
                <?php
                // Si el mensaje no se envió, se conserva lo escrito
                $previo = fn(string $campo) => str_starts_with($mensaje_usuario, '¡Gracias!') ? '' : htmlspecialchars($_POST[$campo] ?? '');
                ?>
                <div class="form-group">
                    <label for="nombre">Nombre</label>
                    <input type="text" name="nombre" id="nombre" autocomplete="name" value="<?php echo $previo('nombre'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" name="email" id="email" autocomplete="email" value="<?php echo $previo('email'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="asunto">Asunto</label>
                    <input type="text" name="asunto" id="asunto" value="<?php echo $previo('asunto'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="mensaje">Mensaje</label>
                    <textarea name="mensaje" id="mensaje" rows="5" required><?php echo $previo('mensaje'); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Enviar mensaje</button>
            </form>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
