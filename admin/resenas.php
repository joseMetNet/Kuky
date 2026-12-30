<?php
/* Panel Kuky — reseñas que dejan los clientes en la página */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    if (isset($_POST['leidas'])) { db()->exec('UPDATE resenas SET leida = 1 WHERE leida = 0'); $ok = 'Todas quedaron como leídas.'; }
    if (isset($_POST['borrar']) && es_super($u)) { db()->prepare('DELETE FROM resenas WHERE id = ?')->execute([(int)$_POST['borrar']]); $ok = 'Reseña eliminada.'; }
}
$r = rango_fechas('todo');
$sede = in_array($_GET['sede'] ?? '', ['Kuky de la 23', 'Kuky del Pasaje', 'Domicilio'], true) ? $_GET['sede'] : '';
$min = max(0, min(5, (int)($_GET['min'] ?? 0)));
$w = 'creado BETWEEN ? AND ?'; $p = [$r['desde'] . ' 00:00:00', $r['hasta'] . ' 23:59:59'];
if ($sede !== '') { $w .= ' AND sede = ?'; $p[] = $sede; }
if ($min) { $w .= ' AND estrellas <= ?'; $p[] = $min; }
if (isset($_GET['csv'])) {
    $st = db()->prepare("SELECT creado, sede, estrellas, recomienda, comentario, nombre FROM resenas WHERE $w ORDER BY id DESC"); $st->execute($p);
    exportar_csv('resenas-kuky', ['Fecha', 'Sede', 'Estrellas', 'Recomendaría (0-10)', 'Comentario', 'Nombre'], $st->fetchAll(PDO::FETCH_NUM));
}
$st = db()->prepare("SELECT * FROM resenas WHERE $w ORDER BY id DESC LIMIT 300"); $st->execute($p); $lista = $st->fetchAll();
$st = db()->prepare("SELECT COUNT(*) n, AVG(estrellas) prom, SUM(recomienda >= 9) prom_nps, SUM(recomienda <= 6) det, COUNT(recomienda) con_nps FROM resenas WHERE $w"); $st->execute($p); $t = $st->fetch();
$nps = $t['con_nps'] ? round(((int)$t['prom_nps'] - (int)$t['det']) / (int)$t['con_nps'] * 100) : null;
$porEst = array_fill_keys(['5 ★', '4 ★', '3 ★', '2 ★', '1 ★'], 0);
foreach ($lista as $x) $porEst[$x['estrellas'] . ' ★']++;
$porSede = [];
foreach ($lista as $x) $porSede[$x['sede'] ?: 'Sin sede'] = ($porSede[$x['sede'] ?: 'Sin sede'] ?? 0) + 1;
$nuevas = array_filter($lista, fn($x) => !$x['leida']);
$correoOk = !empty(kuky_config()['correo']['activo']);
cabecera('Reseñas', 'resenas.php');
?>
<div class="det-head"><div><h1>Reseñas de los clientes</h1><p class="sub">Lo que escriben en «¿Ya probaste Kuky?». Cada reseña nueva también llega por correo a <?= e(implode(' y ', correo_para_txt())) ?>.</p></div>
  <a class="btn-sec" href="?<?= e(http_build_query(array_merge($_GET, ['csv' => 1]))) ?>">Descargar Excel (CSV)</a></div>
<?= $ok ? aviso($ok) : '' ?>
<?php if (!$correoOk): ?><p class="aviso">El aviso por correo todavía no está activo: falta poner los datos del buzón en <code>kuky-config.php</code> (guía, paso 6). Las reseñas igual quedan guardadas aquí.</p><?php endif; ?>
<?= filtro_fechas($r, '<label>Sede<select name="sede"><option value="">Todas</option>' . implode('', array_map(fn($s) => '<option' . ($s === $sede ? ' selected' : '') . '>' . $s . '</option>', ['Kuky de la 23', 'Kuky del Pasaje', 'Domicilio'])) . '</select></label><label>Estrellas<select name="min"><option value="0">Todas</option><option value="3"' . ($min === 3 ? ' selected' : '') . '>3 o menos (para mejorar)</option><option value="2"' . ($min === 2 ? ' selected' : '') . '>2 o menos</option></select></label>') ?>
<div class="kpis">
  <div><b><?= num((int)$t['n']) ?></b><span>Reseñas</span></div>
  <div><b><?= $t['n'] ? num((float)$t['prom'], 1) . ' ★' : '—' ?></b><span>Calificación promedio</span></div>
  <div><b><?= $nps === null ? '—' : $nps ?></b><span>NPS (recomendación, de −100 a 100)</span></div>
  <div><b><?= num(count($nuevas)) ?></b><span>Sin leer</span></div>
</div>
<?php if ($lista): ?>
<div class="grid2">
  <section class="caja"><h3>Por estrellas</h3><?= ranking(array_map(fn($k, $v) => [$k, $v], array_keys($porEst), $porEst)) ?></section>
  <section class="caja"><h3>Por sede</h3><?= ranking(array_map(fn($k, $v) => [$k, $v], array_keys($porSede), $porSede)) ?></section>
</div>
<?php if ($nuevas): ?><form method="post" style="margin:18px 0"><?= csrf_campo() ?><button class="btn-sec" name="leidas" value="1">Marcar todas como leídas</button></form><?php endif; ?>
<?php foreach ($lista as $x): ?>
  <article class="res-item<?= $x['leida'] ? '' : ' nueva' ?>">
    <div style="display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;justify-content:space-between">
      <div><span class="estrellas" aria-label="<?= (int)$x['estrellas'] ?> de 5"><?= str_repeat('★', (int)$x['estrellas']) . '<span style="color:#E3D3A8">' . str_repeat('★', 5 - (int)$x['estrellas']) . '</span>' ?></span>
      <b style="margin-left:8px"><?= e($x['nombre'] ?: 'Anónimo') ?></b> <small>· <?= e($x['sede'] ?: 'Sin sede') ?><?= $x['recomienda'] !== null ? ' · recomendaría ' . (int)$x['recomienda'] . '/10' : '' ?></small></div>
      <small><?= date('d/m/Y g:i a', strtotime($x['creado'])) ?><?= $x['leida'] ? '' : ' · <i class="chip">nueva</i>' ?></small>
    </div>
    <?php if ($x['comentario']): ?><p><?= e($x['comentario']) ?></p><?php endif; ?>
    <?php if (es_super($u)): ?><form method="post" style="margin-top:8px" data-confirmar="¿Eliminar esta reseña?"><?= csrf_campo() ?><button class="btn-sec peq rojo" name="borrar" value="<?= (int)$x['id'] ?>">Eliminar</button></form><?php endif; ?>
  </article>
<?php endforeach; ?>
<?php else: ?><section class="caja vacio"><p>Todavía no hay reseñas en este periodo.</p></section><?php endif; ?>
<?php
if ($nuevas) db()->exec('UPDATE resenas SET leida = 1 WHERE leida = 0 AND id <= ' . (int)max(array_column($nuevas, 'id')));
pie();

function correo_para_txt(): array {
    require_once __DIR__ . '/../privado/lib/correo.php';
    return correo_destinatarios() ?: ['(sin correos configurados)'];
}
