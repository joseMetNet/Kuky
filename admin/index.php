<?php
/* Panel Kuky — inicio: resumen de visitas, blog y cambios */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/ga4.php';
$u = requiere_login();
$pub = (int)db()->query("SELECT COUNT(*) FROM articulos WHERE estado = 'publicado'")->fetchColumn();
$borr = (int)db()->query("SELECT COUNT(*) FROM articulos WHERE estado = 'borrador'")->fetchColumn();
$ultArt = db()->query("SELECT publicado FROM articulos WHERE estado = 'publicado' ORDER BY publicado DESC LIMIT 1")->fetchColumn();
$cambios = db()->query('SELECT creado, usuario, clave, campo FROM historial ORDER BY id DESC LIMIT 6')->fetchAll();
$nEd = (int)db()->query("SELECT COUNT(DISTINCT clave) FROM ediciones WHERE clave NOT LIKE '\\_%'")->fetchColumn();
$ga = null;
if (ga4_configurado()) { try { $ga = ga4_tablero(date('Y-m-d', strtotime('-29 days')), date('Y-m-d')); } catch (Throwable $ex) { registrar_error('GA4 inicio: ' . $ex->getMessage()); } }
$medicion = str_contains((string)@file_get_contents(kuky_raiz() . '/index.html'), 'googletagmanager.com');
$resN = (int)db()->query('SELECT COUNT(*) FROM resenas WHERE leida = 0')->fetchColumn();
$resProm = db()->query('SELECT COUNT(*) n, AVG(estrellas) p FROM resenas WHERE creado >= DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetch();
$dias = $ultArt ? (int)floor((time() - strtotime($ultArt)) / 86400) : null;
$h = (int)date('G');
$man = cms_manifiesto()['campos'];
cabecera('Inicio', 'index.php');
?>
<div class="det-head"><div><p class="migas"><?= $h < 12 ? 'Buenos días' : ($h < 19 ? 'Buenas tardes' : 'Buenas noches') ?>, <?= e(explode(' ', $u['nombre'] ?: $u['usuario'])[0]) ?></p><h1>Panel de tu página</h1></div>
  <a class="btn-sec" href="/" target="_blank" rel="noopener">Ver la página ↗</a></div>

<div class="kpis">
  <a href="analytics.php"><b><?= $ga ? num($ga['usuarios']) : '—' ?></b><span>Visitantes en 30 días<?= $ga ? '' : ' (conecte Analytics)' ?></span></a>
  <a href="analytics.php"><b><?= $ga ? num(($ga['eventos']['clic_whatsapp'] ?? 0) + ($ga['eventos']['clic_tienda'] ?? 0)) : '—' ?></b><span>Pedidos iniciados en 30 días (WhatsApp y tienda en línea)</span></a>
  <a href="resenas.php"><b><?= $resProm['n'] ? num((float)$resProm['p'], 1) . ' ★' : '—' ?></b><span><?= num((int)$resProm['n']) ?> reseña(s) en 30 días<?= $resN ? ' · ' . $resN . ' sin leer' : '' ?></span></a>
  <a href="blog.php"><b><?= num($pub) ?></b><span>Artículos publicados<?= $borr ? ' · ' . $borr . ' borrador(es)' : '' ?></span></a>
</div>

<div class="grid2">
  <section class="caja">
    <div class="caja-head"><h2>Visitas de los últimos 30 días</h2><a href="analytics.php">Ver métricas</a></div>
    <?= $ga ? barras_svg($ga['por_dia'], 'Visitantes por día', 150, '', 460) : '<p class="vacio">Cuando se conecte Google Analytics (guía, paso 7) aquí verá la gráfica de visitas.</p>' ?>
  </section>
  <section class="caja">
    <div class="caja-head"><h2>Blog</h2><a href="articulo.php">+ Escribir</a></div>
    <?php if ($dias === null): ?><p class="vacio">Todavía no hay artículos. El blog es lo que más ayuda a aparecer en Google: empiece con una idea de <a href="palabras.php">Palabras clave e ideas</a>.</p>
    <?php elseif ($dias > 10): ?><p class="aviso">Han pasado <?= $dias ?> días desde el último artículo. Lo ideal es publicar uno por semana.</p>
    <?php else: ?><p class="aviso ok">Último artículo hace <?= $dias ?> día(s). ¡Buen ritmo!</p><?php endif; ?>
    <p><a class="btn-sec" href="blog.php">Ver artículos</a> <a class="btn-sec" href="palabras.php">Ideas de artículos</a></p>
  </section>
</div>

<h2>¿Qué quiere hacer?</h2>
<div class="secciones">
  <a class="sec-card" href="visual.php"><b>Editar sobre la página</b><small>Abra su página y toque el texto, la foto o el botón que quiere cambiar.</small><em>Abrir →</em></a>
  <a class="sec-card" href="contenido.php"><b>Textos, fotos y videos</b><small>Todo lo editable de la página, ordenado por secciones.</small><em>Editar →</em></a>
  <a class="sec-card" href="precios.php"><b>Precios y combos</b><small>Precios de los congelados y de cada momento Kuky.</small><em>Editar →</em></a>
  <a class="sec-card" href="horarios.php"><b>Horarios de las sedes</b><small>A qué hora abre y cierra cada sede, entre semana y domingo.</small><em>Editar →</em></a>
  <a class="sec-card" href="contacto.php"><b>WhatsApp y contacto</b><small>El número de WhatsApp de toda la página, el correo e Instagram.</small><em>Editar →</em></a>
  <a class="sec-card" href="resenas.php"><b>Reseñas</b><small>Lo que escriben los clientes desde la página.</small><em>Ver →</em></a>
  <a class="sec-card" href="articulo.php"><b>Escribir un artículo</b><small>Con revisión SEO y vista previa en Google.</small><em>Escribir →</em></a>
  <a class="sec-card" href="palabras.php"><b>Palabras clave</b><small>Qué buscan sus clientes en Google y sobre qué escribir.</small><em>Ver →</em></a>
</div>

<?php if ($cambios): ?>
<section class="caja"><div class="caja-head"><h2>Últimos cambios</h2><a href="historial.php">Ver historial</a></div>
<ul class="lista-simple"><?php foreach ($cambios as $c): $m = $man[$c['clave']] ?? null; ?>
  <li><time><?= date('d/m g:i a', strtotime($c['creado'])) ?></time> @<?= e($c['usuario']) ?> cambió <?= e($m ? $m['etiqueta'] : ($c['clave'] === '_datos' ? (['congelados' => 'Precios de congelados', 'momentos' => 'Combos y momentos', 'horarios' => 'Horarios', 'contacto' => 'WhatsApp y contacto', 'domicilio' => 'Valor del domicilio', 'sugeridas' => 'Cajas sugeridas'][$c['campo']] ?? $c['campo']) : (['_seo' => 'Datos para Google'][$c['clave']] ?? $c['clave']))) ?></li>
<?php endforeach; ?></ul></section>
<?php endif; ?>

<section class="caja auto-teaser">
  <div class="caja-head"><h2>🔒 Automatiza tu negocio <small>Próximamente</small></h2><a href="bloqueado.php">Ver todo</a></div>
  <div class="hub hub-mini"><?php foreach (modulos_bloqueados() as $k => $x): ?><a class="hub-tarjeta" href="bloqueado.php?m=<?= e($k) ?>"><span class="hub-ico" aria-hidden="true"><?= $x['ico'] ?></span><b><?= e($x['titulo']) ?></b><span class="hub-candado">🔒</span></a><?php endforeach; ?></div>
</section>

<section class="caja estado">
  <h3>Estado</h3>
  <ul>
    <li class="<?= $medicion ? 'ok' : 'mal' ?>"><?= $medicion ? 'La página tiene la etiqueta de Google Analytics (G-1LQ9440MGT).' : 'Falta la etiqueta de Google Analytics en index.html.' ?></li>
    <li class="<?= ga4_configurado() ? 'ok' : 'mal' ?>"><?= ga4_configurado() ? 'Google Analytics conectado al panel.' : 'Las cifras de Google Analytics aún no se ven en el panel (guía, paso 7).' ?></li>
    <li class="<?= sc_configurado() ? 'ok' : 'mal' ?>"><?= sc_configurado() ? 'Search Console conectado: ve las búsquedas reales en Palabras clave.' : 'Falta conectar Google Search Console (guía, paso 8).' ?></li>
  </ul>
</section>
<?php pie();
