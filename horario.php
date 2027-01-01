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


// Como estado_local(), pero respeta si la tienda se abrió o cerró a mano desde el panel (admin/tienda.php)
// Devuelve [abierto, texto, a mano]
function estado_tienda(PDO $pdo): array
{
    $tienda = $pdo->query("SELECT forzar, hasta FROM tienda WHERE id = 1")->fetch();
    $ahora = new DateTimeImmutable('now', new DateTimeZone('America/Santiago'));
    if (!$tienda || $tienda['forzar'] === '' || ($tienda['hasta'] !== null && $tienda['hasta'] <= $ahora->format('Y-m-d H:i:s'))) {
        return [...estado_local($ahora), false];
    }
    if ($tienda['forzar'] === 'abierta') return [true, 'Abierto hoy', true];
    return [false, $tienda['hasta'] !== null ? 'Hoy no estamos atendiendo' : 'Cerrado por ahora', true];
}
