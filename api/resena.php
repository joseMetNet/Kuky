<?php
/* Kuky — guarda la reseña que el cliente deja en la página y avisa por correo.
   La llama index.html cuando el cliente toca «Enviar mi opinión» (solo en el hosting). */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/correo.php';

$d = api_entrada();
if (!empty($d['web'])) api_responder(200, ['ok' => true]);   // trampa para robots

try {
    if (!limite_ok('resena', 8, 3600)) api_responder(429, ['ok' => false, 'error' => 'Demasiadas reseñas seguidas. Intenta más tarde.']);
} catch (Throwable $ex) {
    registrar_error('BD: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'Servicio no disponible']);
}
$sedes = ['Kuky de la 23', 'Kuky del Pasaje', 'Domicilio'];
$sede = in_array($d['sede'] ?? '', $sedes, true) ? $d['sede'] : null;
$est = (int)($d['estrellas'] ?? 0);
$nps = isset($d['nps']) && is_numeric($d['nps']) ? (int)$d['nps'] : null;
if ($est < 1 || $est > 5 || ($nps !== null && ($nps < 0 || $nps > 10))) api_responder(422, ['ok' => false, 'error' => 'Datos incompletos']);
$r = ['sede' => $sede, 'estrellas' => $est, 'recomienda' => $nps, 'comentario' => texto_limpio($d, 'comentario', 2000), 'nombre' => texto_limpio($d, 'nombre', 120)];
try {
    db()->prepare('INSERT INTO resenas (creado, sede, estrellas, recomienda, comentario, nombre, ip_hash) VALUES (?,?,?,?,?,?,?)')
        ->execute([ahora(), $r['sede'], $est, $nps, $r['comentario'], $r['nombre'], ip_hash()]);
    $id = (int)db()->lastInsertId();
    limite_registrar('resena');
} catch (Throwable $ex) {
    registrar_error('Guardar reseña: ' . $ex->getMessage());
    api_responder(503, ['ok' => false, 'error' => 'No se pudo guardar la reseña']);
}
// Responder primero y avisar por correo después
api_responder_y_seguir(['ok' => true]);
if (aviso_resena($r)) db()->prepare('UPDATE resenas SET correo_ok = 1 WHERE id = ?')->execute([$id]);
