<?php
// horario.php - Horario del local: martes a domingo, de 13:00 a 22:30 (hora de Chile)
// Devuelve [abierto, texto]. No conoce feriados.
function estado_local(?DateTimeImmutable $ahora = null): array
{
    $ahora ??= new DateTimeImmutable('now', new DateTimeZone('America/Santiago'));
    $dia = (int)$ahora->format('N'); // 1 = lunes
    $hora = $ahora->format('H:i');

    if ($dia !== 1 && $hora < '13:00') return [false, 'Abrimos hoy a las 13:00'];
    if ($dia !== 1 && $hora < '22:30') return [true, 'Abierto hasta las 22:30'];
    return $dia === 7
        ? [false, 'Cerrado, abrimos el martes a las 13:00']
        : [false, 'Cerrado, abrimos mañana a las 13:00'];
}
