<?php
/* Panel Kuky — horarios de apertura de cada sede (lunes a sábado y domingo) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$D = cms_datos();
$ok = ''; $err = [];
$hora = fn($v) => is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    else {
        $hs = $D['horarios'];
        foreach ($hs as $id => &$h) {
            foreach (['sem' => 'lunes a sábado', 'dom' => 'domingo'] as $dia => $nom) {
                $f = $_POST['h'][$id][$dia] ?? [];
                if (!empty($f['cerrado'])) { $h[$dia] = null; continue; }
                $a = $hora($f['abre'] ?? ''); $c = $hora($f['cierra'] ?? '');
                if (!$a || !$c || $a >= $c) { $err[] = $h['nom'] . ', ' . $nom . ': la hora de cierre debe ser después de la de apertura.'; continue; }
                $h[$dia] = [$a, $c];
            }
        }
        unset($h);
        if (!$err) { datos_guardar('horarios', $hs, $u['usuario']); header('Location: horarios.php?ok=1'); exit; }
    }
}
if (isset($_GET['ok'])) $ok = 'Listo: los horarios ya se ven en la página y en el aviso de «abierta / cerrada».';
$D = cms_datos();
cabecera('Horarios de las sedes', 'horarios.php');
?>
<div class="det-head"><div><h1>Horarios de las sedes</h1><p class="sub">Con estos horarios la página muestra en el encabezado si cada sede está abierta ahora, y los escribe en «Sedes y domicilios» (hora de Colombia).</p></div>
<a class="btn-sec" href="/#sedes" target="_blank" rel="noopener">Ver la página ↗</a></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" class="form"><?= csrf_campo() ?>
<div class="grid2">
<?php foreach ($D['horarios'] as $id => $h): ?>
  <section class="caja">
    <h2 style="margin-top:0"><?= e($h['nom']) ?></h2>
    <table class="tabla-ed"><thead><tr><th>Días</th><th>Abre</th><th>Cierra</th><th>Cerrado</th></tr></thead><tbody>
    <?php foreach (['sem' => 'Lunes a sábado', 'dom' => 'Domingo y festivos'] as $dia => $nom): $r = $h[$dia] ?? null; ?>
      <tr><td><b><?= $nom ?></b></td>
      <td><input type="time" name="h[<?= e((string)$id) ?>][<?= $dia ?>][abre]" value="<?= e($r[0] ?? '09:00') ?>"></td>
      <td><input type="time" name="h[<?= e((string)$id) ?>][<?= $dia ?>][cierra]" value="<?= e($r[1] ?? '18:00') ?>"></td>
      <td><label class="check"><input type="checkbox" name="h[<?= e((string)$id) ?>][<?= $dia ?>][cerrado]" value="1"<?= $r ? '' : ' checked' ?>> Cerrado</label></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </section>
<?php endforeach; ?>
</div>
<div class="barra-guardar"><button class="btn" type="submit">Guardar y publicar</button><span>Los cambios se ven de inmediato en la página.</span></div>
</form>
<?php pie();
