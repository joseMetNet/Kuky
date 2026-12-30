<?php
/* Panel Kuky — automatizaciones que se pueden activar más adelante (vista previa bloqueada, en gris) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
requiere_login();
$mods = modulos_bloqueados();
$clave = $_GET['m'] ?? '';
if (!isset($mods[$clave])) {
    cabecera('Automatiza tu negocio', 'bloqueado.php');
    ?>
<section class="bloqueo-hub">
  <span class="sello">🔒 Próximamente · módulos para activar</span>
  <h1>Automatiza los procesos de Kuky</h1>
  <p class="sub">Su panel puede crecer con estas herramientas. Están bloqueadas por ahora: toque cualquiera para ver lo que haría por su negocio.</p>
  <div class="hub">
  <?php foreach ($mods as $k => $x): ?>
    <a class="hub-tarjeta" href="bloqueado.php?m=<?= e($k) ?>">
      <span class="hub-ico" aria-hidden="true"><?= $x['ico'] ?></span>
      <b><?= e($x['titulo']) ?></b>
      <small><?= e($x['corto']) ?></small>
      <span class="hub-candado">🔒 Bloqueado</span>
    </a>
  <?php endforeach; ?>
  </div>
  <p class="cta"><b>¿Quiere activar alguno?</b> Escríbale a MetNet y lo configuramos para sus sedes.</p>
</section>
<?php
    pie();
    exit;
}
$m = $mods[$clave];
cabecera($m['titulo'], 'bloqueado.php?m=' . $clave);
?>
<section class="bloqueo">
  <span class="sello">🔒 Módulo bloqueado · disponible para activar</span>
  <h1><span aria-hidden="true"><?= $m['ico'] ?></span> <?= e($m['titulo']) ?></h1>
  <p class="sub"><?= e($m['texto']) ?></p>
  <ul><?php foreach ($m['puntos'] as $x) echo '<li>' . e($x) . '</li>'; ?></ul>
  <?php if (!empty($m['kpis'])): ?><div class="vista kpis-falsos" aria-hidden="true"><?php foreach ($m['kpis'] as [$n, $l]) echo '<div><b>' . e($n) . '</b><small>' . e($l) . '</small></div>'; ?></div><?php endif; ?>
  <div class="vista" aria-hidden="true"><table class="tabla-ed"><thead><tr><?php foreach ($m['cols'] as $c) echo '<th>' . e($c) . '</th>'; ?></tr></thead><tbody>
  <?php foreach ($m['filas'] as $f) echo '<tr><td>' . implode('</td><td>', array_map('e', $f)) . '</td></tr>'; ?></tbody></table></div>
  <div class="acciones-falsas" aria-hidden="true"><?php foreach ($m['botones'] as $b) echo '<button type="button" disabled>' . e($b) . '</button>'; ?></div>
  <p class="cta"><b>¿Le interesa?</b> Escríbale a MetNet para activarlo en su panel. <a href="bloqueado.php">Ver todas las automatizaciones</a></p>
</section>
<?php pie();
