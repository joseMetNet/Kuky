<?php
/* Panel Kuky — precios de los congelados, combos de cada momento, cajas sugeridas y valor del domicilio */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$D = cms_datos();
$ok = ''; $err = [];
$precio = function ($v): ?int { $v = preg_replace('/[^\d]/', '', (string)$v); return $v === '' ? null : min(9999999, (int)$v); };
$txt = fn($v, int $max = 120) => mb_substr(trim(strip_tags((string)$v)), 0, $max);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    else {
        // congelados
        $cong = $D['congelados'];
        foreach ($cong as $id => &$c) {
            $p = $precio($_POST['cong'][$id]['p'] ?? '');
            if (!$p) { $err[] = 'Falta el precio de «' . $c['n'] . '».'; continue; }
            $c['p'] = $p;
            $c['n'] = $txt($_POST['cong'][$id]['n'] ?? $c['n'], 60) ?: $c['n'];
            $c['reg'] = $txt($_POST['cong'][$id]['reg'] ?? '', 40);
        }
        unset($c);
        // momentos y combos
        $mom = $D['momentos'];
        foreach ($mom as $i => &$m) {
            $f = $_POST['mom'][$i] ?? null;
            if (!is_array($f)) continue;
            $m['titulo'] = $txt($f['titulo'] ?? '', 60) ?: $m['titulo'];
            $m['kicker'] = $txt($f['kicker'] ?? '', 60);
            $items = [];
            foreach (($f['items'] ?? []) as $it) {
                $n = $txt($it['n'] ?? '', 80);
                if ($n === '') continue;
                $items[] = [$n, $precio($it['p'] ?? '')];
            }
            if (!$items) { $err[] = 'El momento «' . $m['label'] . '» necesita al menos un producto.'; continue; }
            $m['items'] = $items;
            $t = $precio($f['total'] ?? '');
            if ($t) $m['total'] = $t; else unset($m['total']);
            if (!$t && !array_filter($items, fn($x) => $x[1])) $err[] = 'El momento «' . $m['label'] . '» necesita el precio del combo o el de cada producto.';
        }
        unset($m);
        // domicilio
        $dd = $precio($_POST['dom_desde'] ?? ''); $dh = $precio($_POST['dom_hasta'] ?? '');
        if (!$dd || !$dh || $dd > $dh) $err[] = 'Revise el valor del domicilio: «desde» debe ser menor o igual que «hasta».';
        if (!$err) {
            datos_guardar('congelados', $cong, $u['usuario']);
            datos_guardar('momentos', $mom, $u['usuario']);
            datos_guardar('domicilio', ['desde' => $dd, 'hasta' => $dh], $u['usuario']);
            header('Location: precios.php?ok=1'); exit;
        }
    }
}
if (isset($_GET['ok'])) $ok = 'Listo: los precios ya se ven en la página.';
$D = cms_datos();
cabecera('Precios y combos', 'precios.php');
?>
<div class="det-head"><div><h1>Precios y combos</h1><p class="sub">Cambie un valor y toque <b>Guardar y publicar</b>. Escriba los precios sin puntos ni signo pesos (por ejemplo 5000). Se actualizan en «Arma tu caja», en los momentos Kuky y en las tarjetas de congelados.</p></div>
<a class="btn-sec" href="/#caja" target="_blank" rel="noopener">Ver la página ↗</a></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" class="form">
<?= csrf_campo() ?>
<section class="caja">
  <h2 style="margin-top:0">Congelados («Arma tu caja»)</h2>
  <div class="tabla-env"><table class="tabla-ed"><thead><tr><th>Producto</th><th>Precio por unidad</th><th>Registro INVIMA</th></tr></thead><tbody>
  <?php foreach ($D['congelados'] as $id => $c): ?>
    <tr><td><input type="text" name="cong[<?= e((string)$id) ?>][n]" value="<?= e($c['n']) ?>" maxlength="60"></td>
    <td class="precio"><input type="number" name="cong[<?= e((string)$id) ?>][p]" value="<?= (int)$c['p'] ?>" min="0" step="50" required></td>
    <td><input type="text" name="cong[<?= e((string)$id) ?>][reg]" value="<?= e($c['reg'] ?? '') ?>" maxlength="40" placeholder="Sin registro"></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="caja">
  <h2 style="margin-top:0">Momentos Kuky (combos del inicio)</h2>
  <p class="sub peq">Cada momento muestra sus productos. Si escribe un <b>precio del combo</b>, la tarjeta dice «El combo por» con ese valor; si lo deja vacío, suma el precio de cada producto. Deje vacía una fila para quitar ese producto.</p>
  <?php foreach ($D['momentos'] as $i => $m): ?>
  <fieldset class="campo-ed" style="display:block;margin-bottom:14px">
    <legend><?= e($m['label']) ?> <small class="peq">(<?= e($m['cuando']) ?>)</small></legend>
    <div class="grid2 estrecho" style="margin-top:0">
      <label>Nombre del combo<input type="text" name="mom[<?= $i ?>][titulo]" value="<?= e($m['titulo']) ?>" maxlength="60"></label>
      <label>Frase de arriba<input type="text" name="mom[<?= $i ?>][kicker]" value="<?= e($m['kicker'] ?? '') ?>" maxlength="60"></label>
    </div>
    <table class="tabla-ed" style="margin-top:12px"><thead><tr><th>Producto</th><th style="width:180px">Precio</th></tr></thead><tbody>
    <?php $items = $m['items']; for ($j = 0; $j < max(4, count($items) + 1); $j++): $it = $items[$j] ?? ['', null]; ?>
      <tr><td><input type="text" name="mom[<?= $i ?>][items][<?= $j ?>][n]" value="<?= e((string)$it[0]) ?>" maxlength="80" placeholder="Agregar producto"></td>
      <td class="precio"><input type="number" name="mom[<?= $i ?>][items][<?= $j ?>][p]" value="<?= is_numeric($it[1]) ? (int)$it[1] : '' ?>" min="0" step="50" placeholder="(en el combo)"></td></tr>
    <?php endfor; ?>
      <tr><th style="text-align:right">Precio del combo (opcional)</th><td class="precio"><input type="number" name="mom[<?= $i ?>][total]" value="<?= isset($m['total']) ? (int)$m['total'] : '' ?>" min="0" step="50"></td></tr>
    </tbody></table>
  </fieldset>
  <?php endforeach; ?>
</section>

<section class="caja angosta">
  <h2 style="margin-top:0">Valor del domicilio</h2>
  <div class="grid2 estrecho" style="margin-top:0">
    <label>Desde<span class="precio"><input type="number" name="dom_desde" value="<?= (int)$D['domicilio']['desde'] ?>" min="0" step="500" required></span></label>
    <label>Hasta<span class="precio"><input type="number" name="dom_hasta" value="<?= (int)$D['domicilio']['hasta'] ?>" min="0" step="500" required></span></label>
  </div>
</section>
<div class="barra-guardar"><button class="btn" type="submit">Guardar y publicar</button><span>Los cambios se ven de inmediato en la página.</span></div>
</form>
<?php pie();
