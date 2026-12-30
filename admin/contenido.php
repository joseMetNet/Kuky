<?php
/* Panel Kuky — textos, fotos, videos y enlaces de la página, por secciones */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$man = cms_manifiesto();
$secs = [];
foreach ($man['secciones'] as $s) $secs[$s['id']] = $s;
$sec = (string)($_GET['s'] ?? '');
$ok = ''; $err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    elseif ($sec === '_seo') {
        $t = mb_substr(trim(strip_tags((string)($_POST['titulo'] ?? ''))), 0, 120);
        $d = mb_substr(trim(strip_tags((string)($_POST['descripcion'] ?? ''))), 0, 320);
        foreach (['titulo' => $t, 'descripcion' => $d] as $c => $v) {
            if ($v === '') cms_restaurar('_seo', $c, $u['usuario']); else cms_guardar('_seo', $c, $v, null, $u['usuario']);
        }
        $ok = 'Datos para Google guardados.';
    } elseif (isset($secs[$sec])) {
        $n = 0; $vals0 = cms_valores_actuales();
        foreach ($secs[$sec]['claves'] as $k) {
            $m = $man['campos'][$k];
            foreach (['texto', 'href', 'alt'] as $campo) {
                if (!isset($m['campos'][$campo]) || !isset($_POST[$k][$campo . '_es'])) continue;
                if ($campo === 'href' && es_whatsapp($m)) continue;   // el número se cambia en «WhatsApp y contacto»
                $antes = $vals0[$k][$campo];
                $es = (string)$_POST[$k][$campo . '_es']; $en = (string)($_POST[$k][$campo . '_en'] ?? '');
                if (str_replace("\r\n", "\n", $es) === $antes['es'] && str_replace("\r\n", "\n", $en) === $antes['en']) continue;
                if ($e = cms_guardar_campo($k, $campo, $es, $en, $u['usuario'])) $err[] = '«' . mb_strimwidth($antes['es'], 0, 50, '…') . '»: ' . $e; else $n++;
            }
            if (isset($m['campos']['src']) && !empty($_FILES['foto']['name'][$k])) {
                $f = ['name' => $_FILES['foto']['name'][$k], 'type' => $_FILES['foto']['type'][$k], 'tmp_name' => $_FILES['foto']['tmp_name'][$k], 'error' => $_FILES['foto']['error'][$k], 'size' => $_FILES['foto']['size'][$k]];
                if ($e = cms_guardar_campo($k, 'src', '', '', $u['usuario'], $f)) $err[] = 'Foto: ' . $e; else $n++;
            }
            foreach (['video' => 'video', 'poster' => 'portada'] as $campo => $inp) {
                if (isset($m['campos'][$campo]) && !empty($_FILES[$inp]['name'][$k])) {
                    $f = ['name' => $_FILES[$inp]['name'][$k], 'type' => $_FILES[$inp]['type'][$k], 'tmp_name' => $_FILES[$inp]['tmp_name'][$k], 'error' => $_FILES[$inp]['error'][$k], 'size' => $_FILES[$inp]['size'][$k]];
                    if ($e = cms_guardar_campo($k, $campo, '', '', $u['usuario'], $f)) $err[] = ($campo === 'video' ? 'Video: ' : 'Imagen del video: ') . $e; else $n++;
                }
            }
            if (!empty($_POST['restaurar'][$k])) { foreach (['texto', 'href', 'alt', 'src', 'video', 'poster'] as $c) cms_restaurar($k, $c, $u['usuario']); $n++; }
        }
        if (!$err) { header('Location: contenido.php?s=' . rawurlencode($sec) . '&ok=' . $n); exit; }
        $ok = $n ? "Se guardaron $n cambios." : '';
    }
}
if (isset($_GET['ok'])) $ok = (int)$_GET['ok'] ? 'Listo: ' . (int)$_GET['ok'] . ' cambio(s) publicados en la página.' : 'No había cambios por guardar.';

$val = cms_valores_actuales();
$ed = cms_ediciones();
cabecera('Textos, fotos y videos', 'contenido.php');

if ($sec === '' || (!isset($secs[$sec]) && $sec !== '_seo')): ?>
<div class="det-head"><div><h1>Textos, fotos y videos</h1><p class="sub">Elija una parte de la página. Puede cambiar lo que dice, las fotos, los videos y a dónde llevan los botones; el diseño se mantiene igual.</p></div>
  <a class="btn" href="visual.php">Editar sobre la página ✎</a></div>
<div class="secciones">
  <a class="sec-card" href="contenido.php?s=_seo"><b>Datos para Google</b><span><?= isset($ed['_seo']) ? 'Personalizados' : 'Los de la página' ?></span><small>Título y descripción que muestra Google del inicio.</small><em>Editar →</em></a>
<?php foreach ($secs as $id => $s):
    $nt = $nf = $nl = $ne = $nv = 0;
    foreach ($s['claves'] as $k) { $c = $man['campos'][$k]['campos']; $nt += isset($c['texto']); $nf += isset($c['src']); $nl += isset($c['href']); $nv += isset($c['video']); $ne += isset($ed[$k]); } ?>
  <a class="sec-card" href="contenido.php?s=<?= e($id) ?>"><b><?= e($s['nombre']) ?></b>
    <span><?= implode(' · ', array_filter([$nt ? $nt . ' textos' : '', $nf ? $nf . ' fotos' : '', $nv ? $nv . ' video' . ($nv > 1 ? 's' : '') : '', $nl ? $nl . ' enlaces' : ''])) ?></span>
    <small><?= $ne ? $ne . ' elemento(s) cambiados desde el panel' : 'Sin cambios todavía' ?></small><em>Editar →</em></a>
<?php endforeach; ?>
</div>
<p class="sub peq">Los precios, los combos, los horarios y el número de WhatsApp se cambian en su propio menú: <a href="precios.php">Precios y combos</a> · <a href="horarios.php">Horarios</a> · <a href="contacto.php">WhatsApp y contacto</a>.</p>
<?php pie(); exit; endif;

if ($sec === '_seo'):
    $h = (string)file_get_contents(kuky_raiz() . '/index.html');
    preg_match('#<title>(.*?)</title>#s', $h, $mt); preg_match('#<meta name="description" content="([^"]*)"#', $h, $md);
    $t = cms_valor('_seo', 'titulo', html_entity_decode($mt[1] ?? '')); $d = cms_valor('_seo', 'descripcion', html_entity_decode($md[1] ?? '')); ?>
<p class="migas"><a href="contenido.php">Textos, fotos y videos</a> /</p>
<h1>Datos para Google</h1>
<p class="sub">Así aparece el inicio de su página en los resultados de Google. Use las palabras que sus clientes buscan (vea <a href="palabras.php">Palabras clave</a>).</p>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" class="caja form" data-seo>
  <?= csrf_campo() ?>
  <label>Título (ideal: 50 a 60 caracteres) <small class="cont" data-cuenta="titulo" data-max="60"></small><input type="text" name="titulo" maxlength="120" value="<?= e($t) ?>" data-g="t"></label>
  <label>Descripción (ideal: 120 a 160 caracteres) <small class="cont" data-cuenta="descripcion" data-max="160"></small><textarea name="descripcion" rows="3" maxlength="320" data-g="d"><?= e($d) ?></textarea></label>
  <div class="gprev" aria-label="Vista previa en Google"><small>somoskuky.com</small><b data-gv="t"><?= e($t) ?></b><span data-gv="d"><?= e($d) ?></span></div>
  <button class="btn" type="submit">Guardar y publicar</button>
</form>
<?php pie(); exit; endif;

$s = $secs[$sec]; ?>
<p class="migas"><a href="contenido.php">Textos, fotos y videos</a> /</p>
<div class="det-head"><div><h1><?= e($s['nombre']) ?></h1>
<p class="sub">Cambie lo que necesite y toque <b>Guardar y publicar</b>. Para resaltar use <code>**negrita**</code> o <code>*cursiva*</code>.</p></div>
<a class="btn-sec" href="/?editar=1&amp;k=<?= e($s['claves'][0] ?? '') ?>" target="_blank" rel="noopener">Ver y editar sobre la página ↗</a></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" enctype="multipart/form-data" class="campos">
<?= csrf_campo() ?>
<?php foreach ($s['claves'] as $k):
    $m = $man['campos'][$k]; $v = $val[$k]; $c = $m['campos']; $cambiado = isset($ed[$k]); ?>
  <fieldset class="campo-ed<?= $cambiado ? ' cambiado' : '' ?>" id="<?= e($k) ?>">
    <legend><?= e($m['etiqueta']) ?><?= $cambiado ? ' <i class="chip">cambiado</i>' : '' ?></legend>
    <?php if (isset($c['src'])): ?>
      <div class="campo-foto">
        <img class="prev" src="/<?= e(ltrim($v['src']['es'], '/')) ?>" alt="" loading="lazy">
        <div>
          <label class="campo-archivo">Cambiar foto (JPG, PNG o WEBP)<input type="file" name="foto[<?= e($k) ?>]" accept="image/jpeg,image/png,image/webp"><small>Se ajusta sola de tamaño. Use una foto de la misma forma (horizontal, vertical o cuadrada) que la actual.</small></label>
          <label>Descripción de la foto (para Google y personas con discapacidad visual)<input type="text" name="<?= e($k) ?>[alt_es]" value="<?= e($v['alt']['es']) ?>" maxlength="200"></label>
        </div>
      </div>
    <?php endif; ?>
    <?php if (isset($c['video'])): ?>
      <div class="campo-foto">
        <video class="prev" src="/<?= e(ltrim($v['video']['es'], '/')) ?>" poster="/<?= e(ltrim($v['poster']['es'], '/')) ?>" muted loop playsinline controls preload="none"></video>
        <div>
          <label class="campo-archivo">Cambiar video (MP4, máximo 60 MB)<input type="file" name="video[<?= e($k) ?>]" accept="video/mp4,video/webm"><small>Sin sonido se ve mejor: la página lo reproduce en silencio. Para que cargue rápido, que pese menos de 8 MB (vea la guía).</small></label>
          <label class="campo-archivo">Imagen mientras carga (JPG, PNG o WEBP)<input type="file" name="portada[<?= e($k) ?>]" accept="image/jpeg,image/png,image/webp"><small>Use el primer cuadro del video para que el cambio no se note.</small></label>
        </div>
      </div>
    <?php endif; ?>
    <?php if (isset($c['texto'])): $largo = mb_strlen($v['texto']['es']) > 70 || str_contains($v['texto']['es'], "\n"); ?>
      <label>Texto<?= $largo ? '<textarea name="' . e($k) . '[texto_es]" rows="' . min(8, 2 + (int)(mb_strlen($v['texto']['es']) / 90)) . '">' . e($v['texto']['es']) . '</textarea>' : '<input type="text" name="' . e($k) . '[texto_es]" value="' . e($v['texto']['es']) . '">' ?></label>
    <?php endif; ?>
    <?php if (isset($c['href']) && es_whatsapp($m)): ?>
      <p class="peq">Este botón abre WhatsApp. El número se cambia en <a href="contacto.php">WhatsApp y contacto</a> y se actualiza en toda la página.</p>
    <?php elseif (isset($c['href'])): ?>
      <label>A dónde lleva<?= !isset($c['texto']) && !empty($c['aria']['es']) ? ' <small>(' . e($c['aria']['es']) . ')</small>' : '' ?><input type="text" name="<?= e($k) ?>[href_es]" value="<?= e($v['href']['es']) ?>" inputmode="url" spellcheck="false"><small>Página web (https://…), WhatsApp (https://wa.me/57…), correo o teléfono.</small></label>
    <?php endif; ?>
    <div class="campo-pie"><a href="/?editar=1&amp;k=<?= e($k) ?>" target="_blank" rel="noopener">Ver en la página ↗</a>
      <?php if ($cambiado): ?><label class="check"><input type="checkbox" name="restaurar[<?= e($k) ?>]" value="1"> Volver al original</label><?php endif; ?></div>
  </fieldset>
<?php endforeach; ?>
  <div class="barra-guardar"><button class="btn" type="submit">Guardar y publicar</button><span>Los cambios se ven de inmediato en la página.</span></div>
</form>
<?php pie();

function es_whatsapp(array $m): bool { return str_contains((string)($m['campos']['href']['es'] ?? ''), 'wa.me/'); }
