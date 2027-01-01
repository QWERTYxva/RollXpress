<?php
// correo.php - Envío de correos. Los datos del servidor van en config.local.php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/Exception.php';
require_once __DIR__ . '/src/PHPMailer.php';
require_once __DIR__ . '/src/SMTP.php';

function correo_configurado(): bool
{
    return SMTP_HOST !== '';
}

// Devuelve si se pudo enviar. $responder_a: [correo, nombre]
function enviar_correo(string $para, string $asunto, string $html, string $texto, ?array $responder_a = null): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USUARIO;
        $mail->Password = SMTP_CLAVE;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 15;
        $mail->setFrom(SMTP_USUARIO, 'RollXpress');
        $mail->addAddress($para);
        if ($responder_a) $mail->addReplyTo(...$responder_a);
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $html;
        $mail->AltBody = $texto;
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Correo no enviado: ' . $e->getMessage());
        return false;
    }
}
