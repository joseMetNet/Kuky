<?php
/* Kuky — blog público: /blog/ (lista) y /blog/nombre-del-articulo (artículo).
   El encabezado y el pie son los mismos de la portada (se toman de la página ya con los cambios del panel). */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/cms.php';

$slug = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['slug'] ?? ''));
$sitio = kuky_sitio();
$vista = false;   // vista previa de un borrador para quien tiene sesión en el panel

try {
    if ($slug !== '') {
        $st = db()->prepare('SELECT * FROM articulos WHERE slug = ?');
        $st->execute([$slug]);
        $a = $st->fetch();
        if ($a && ($a['estado'] !== 'publicado' || $a['publicado'] > ahora())) {
            $a = null;
            if (isset($_GET['vista'])) {
                define('KUKY_PUBLICO', true);
                require __DIR__ . '/../privado/lib/admin.php';
                if (usuario_actual()) { $st->execute([$slug]); $a = $st->fetch(); $vista = true; }
            }
        }
        if (!$a) {
            http_response_code(404);
            pagina_blog('Artículo no encontrado · Kuky', 'Este artículo no existe o ya no está publicado.', $sitio . '/blog/',
                '<header class="blog-cab wrap"><h1>No encontramos este artículo</h1><p>Puede que haya cambiado de nombre. <a href="/blog/">Ver todos los artículos</a></p></header>', '', true);
            exit;
        }
        $titulo = $a['titulo_seo'] ?: $a['titulo'];
        $url = $sitio . '/blog/' . $a['slug'];
        $img = $a['portada'] ? $sitio . '/' . ltrim($a['portada'], '/') : $sitio . '/blog/img/pasteles-para-compartir.jpg';
        $fecha = (string)($a['publicado'] ?: $a['creado']);
        [$cuerpo, $toc] = blog_con_indice((string)$a['contenido']);
        $org = ['@type' => 'Organization', 'name' => 'Kuky', 'url' => $sitio . '/', 'logo' => ['@type' => 'ImageObject', 'url' => $sitio . '/assets/img/favicon-512.png']];
        $ld = ['@context' => 'https://schema.org', '@graph' => [
            ['@type' => 'BlogPosting', 'headline' => $a['titulo'], 'description' => (string)$a['descripcion'], 'image' => [$img], 'url' => $url,
                'mainEntityOfPage' => $url, 'datePublished' => date('c', strtotime($fecha)), 'dateModified' => date('c', strtotime((string)($a['actualizado'] ?: $fecha))),
                'inLanguage' => 'es-CO', 'keywords' => (string)$a['palabra_clave'], 'articleSection' => (string)$a['categoria'],
                'wordCount' => str_word_count(strip_tags((string)$a['contenido'])), 'author' => $org, 'publisher' => $org],
            ['@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => $sitio . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => $sitio . '/blog/'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $a['titulo'], 'item' => $url]]],
        ]];
        $otros = array_slice(array_values(array_filter(blog_publicados(4), fn($x) => (int)$x['id'] !== (int)$a['id'])), 0, 3);
        $wa = 'https://wa.me/' . preg_replace('/\D/', '', (string)(cms_datos()['contacto']['whatsapp'] ?? '573147867851'));
        ob_start(); ?>
<div class="progreso" aria-hidden="true"></div>
<article>
  <?php if ($vista): ?><div class="wrap"><p class="tip"><b>Vista previa</b>Este artículo todavía no está publicado. Solo usted lo ve.</p></div><?php endif; ?>
  <div class="wrap"><nav class="migas" aria-label="Ruta"><ol><li><a href="/">Inicio</a></li><li><a href="/blog/">Blog</a></li><li aria-current="page"><?= e(mb_strimwidth((string)$a['titulo'], 0, 60, '…')) ?></li></ol></nav></div>
  <header class="art-cab">
    <span class="etq"><?= e($a['categoria'] ?: 'Blog Kuky') ?></span>
    <h1><?= e($a['titulo']) ?></h1>
    <?php if ($a['descripcion']): ?><p class="bajada"><?= e($a['descripcion']) ?></p><?php endif; ?>
    <div class="meta"><span>Por <b><?= e($a['autor'] ?: 'Equipo Kuky') ?></b></span><span><time datetime="<?= e(substr($fecha, 0, 10)) ?>"><?= e(blog_fecha($fecha)) ?></time></span><span><?= blog_minutos((string)$a['contenido']) ?> min de lectura</span></div>
  </header>
  <?php if ($a['portada']): ?><figure class="portada"><img src="/<?= e(ltrim($a['portada'], '/')) ?>" alt="<?= e($a['portada_alt'] ?: $a['titulo']) ?>" width="1200" height="675" fetchpriority="high"></figure><?php endif; ?>
  <div class="art-grid">
    <?php if ($toc): ?><aside class="indice" aria-label="En este artículo"><b>En este artículo</b><ol><?php foreach ($toc as [$id, $t]) echo '<li><a href="#' . e($id) . '">' . e($t) . '</a></li>'; ?></ol></aside><?php else: ?><div></div><?php endif; ?>
    <div class="cuerpo">
<?= $cuerpo ?>
      <section class="cta" aria-label="Pide Kuky">
        <span class="script"><i class="inv">?</i>Se te antojó?</span>
        <h2>Arma tu caja de congelados</h2>
        <p>Pasteles, albóndigas y tamales listos en tu congelador para cuando llegue el antojo. Sin pedido mínimo.</p>
        <div class="acciones"><a class="btn btn-amarillo" href="/#caja">Armar mi caja</a><a class="btn btn-naranja" href="<?= e($wa) ?>?text=<?= rawurlencode('Hola Kuky, leí el blog y quiero hacer un pedido.') ?>" target="_blank" rel="noopener">Pedir por WhatsApp</a></div>
      </section>
      <div class="compartir"><b>Compártelo:</b><a id="sh-wa" href="#" target="_blank" rel="noopener">WhatsApp</a><a id="sh-fb" href="#" target="_blank" rel="noopener">Facebook</a><button type="button" id="sh-cp">Copiar enlace</button></div>
    </div>
  </div>
</article>
<?php if ($otros): ?><section class="relacionados" aria-label="Sigue leyendo"><div class="wrap"><span class="etq">Sigue leyendo</span><h2>Más del blog Kuky</h2>
  <div class="tarjetas" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))"><?php foreach ($otros as $o) echo tarjeta($o); ?></div></div></section><?php endif;
        pagina_blog($titulo . ' | Blog Kuky', (string)$a['descripcion'], $url, (string)ob_get_clean(), json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $vista, $img, 'article', true);
        exit;
    }

    // lista de artículos
    $pag = max(1, (int)($_GET['p'] ?? 1)); $porPag = 12;
    $st = db()->prepare("SELECT COUNT(*) FROM articulos WHERE estado = 'publicado' AND publicado <= ?");
    $st->execute([ahora()]);
    $total = (int)$st->fetchColumn();
    $lista = blog_publicados($porPag, ($pag - 1) * $porPag);
    ob_start(); ?>
<div class="wrap"><nav class="migas" aria-label="Ruta"><ol><li><a href="/">Inicio</a></li><li aria-current="page">Blog</li></ol></nav></div>
<header class="blog-cab wrap"><span class="script">historias con sabor</span><h1>Blog Kuky</h1><p>Recetas para tus congelados, la historia de una tradición manizaleña y guías para que el antojo alcance para todos.</p></header>
<section class="blog-lista wrap" aria-label="Artículos">
<?php if (!$lista): ?><p style="text-align:center">Muy pronto publicaremos nuevos artículos. <a href="/">Volver al inicio</a></p>
<?php else: ?><div class="tarjetas"><?php foreach ($lista as $o) echo tarjeta($o); ?></div>
<?php if ($total > $porPag): ?><nav class="compartir" style="justify-content:center" aria-label="Páginas"><?php for ($i = 1; $i <= (int)ceil($total / $porPag); $i++): ?><a href="/blog/<?= $i > 1 ? '?p=' . $i : '' ?>"<?= $i === $pag ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
<?php endif; ?>
</section>
<?php
    $ld = ['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'Blog Kuky', 'url' => $sitio . '/blog/', 'inLanguage' => 'es-CO',
        'publisher' => ['@type' => 'Organization', 'name' => 'Kuky', 'url' => $sitio . '/'],
        'blogPost' => array_map(fn($o) => ['@type' => 'BlogPosting', 'headline' => $o['titulo'], 'url' => $sitio . '/blog/' . $o['slug'], 'datePublished' => date('c', strtotime((string)$o['publicado']))], $lista)];
    pagina_blog('Blog Kuky · Historias, recetas y antojos desde 1973', 'Cómo preparar tus congelados, la historia de Kuky y guías para compartir pasteles en Manizales.',
        $sitio . '/blog/' . ($pag > 1 ? '?p=' . $pag : ''), (string)ob_get_clean(), json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), !$lista);
} catch (Throwable $ex) {
    registrar_error('blog: ' . $ex->getMessage());
    http_response_code(503);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Blog Kuky</title><p style="font-family:sans-serif;padding:40px">El blog no está disponible en este momento. <a href="/">Volver al inicio</a></p>';
}

function tarjeta(array $o): string {
    $img = $o['portada'] ? '<img src="/' . e(ltrim($o['portada'], '/')) . '" alt="' . e($o['portada_alt'] ?: $o['titulo']) . '" loading="lazy" width="640" height="360">' : '';
    return '<a class="tarjeta" href="/blog/' . e($o['slug']) . '"><div class="foto">' . $img . '</div><div class="txt"><span class="cat">' . e($o['categoria'] ?: 'Blog Kuky') . '</span><h3>' . e($o['titulo']) . '</h3>'
        . '<p>' . e(mb_strimwidth((string)$o['descripcion'], 0, 170, '…')) . '</p><span class="leer"><span>' . blog_minutos((string)$o['contenido']) . ' min de lectura</span><span>Leer →</span></span></div></a>';
}

/* Pone id a los subtítulos h2 y arma el índice "En este artículo" */
function blog_con_indice(string $html): array {
    $toc = []; $usados = [];
    $html = preg_replace_callback('#<h2([^>]*)>(.*?)</h2>#s', function ($m) use (&$toc, &$usados) {
        $t = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $id = slug_de($t) ?: 'seccion';
        $base = $id; $n = 2; while (isset($usados[$id])) $id = $base . '-' . $n++;
        $usados[$id] = true; $toc[] = [$id, $t];
        return '<h2 id="' . e($id) . '">' . $m[2] . '</h2>';
    }, $html) ?? $html;
    return [$html, count($toc) >= 2 ? $toc : []];
}

/* Encabezado, pie, botón de WhatsApp y ventana de pedido de la portada (con lo editado en el panel) */
function marco_portada(): array {
    $h = pagina_render();
    $tomar = fn(string $re) => preg_match($re, $h, $m) ? $m[0] : '';
    $abs = function (string $x): string {
        $x = preg_replace('#href="\##', 'href="/#', $x);
        $x = preg_replace('#(src|href)="(assets|blog|subidas)/#', '$1="/$2/', $x);
        return preg_replace('#\sdata-k="k\d+"#', '', $x);
    };
    $cab = str_replace('href="/#blog"', 'href="/blog/"', $abs($tomar('#<header class="cabecera">.*?</header>#s')));
    $gtm = preg_match('#<!-- Etiqueta de Google.*?</script>\s*<script>.*?</script>#s', $h, $m) ? $m[0] : '';
    return ['gtm' => $gtm, 'cab' => $cab, 'pie' => $abs($tomar('#<footer>.*?</footer>#s')),
        'extra' => $abs($tomar('#<a class="wa-flotante".*?</a>#s')) . "\n" . $abs($tomar('#<div class="modal" id="modal".*?\n</div>#s')) . "\n"
            . $tomar('#<script type="application/json" id="cms-datos">.*?</script>#s')];
}

function pagina_blog(string $titulo, string $desc, string $url, string $cuerpo, string $ld = '', bool $noindex = false, string $img = '', string $tipo = 'website', bool $articulo = false): void {
    header('Content-Type: text/html; charset=utf-8');
    if ($noindex) header('X-Robots-Tag: noindex'); else header('Cache-Control: no-cache');
    $img = $img ?: kuky_sitio() . '/blog/img/pasteles-para-compartir.jpg';
    $M = marco_portada();
    $v = (string)@filemtime(kuky_raiz() . '/assets/css/marco.css');
    echo '<!doctype html><html lang="es-CO"><head><meta charset="utf-8">' . "\n" . $M['gtm'] . "\n"
        . '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<title>' . e($titulo) . '</title>' . ($desc ? '<meta name="description" content="' . e($desc) . '">' : '')
        . ($noindex ? '<meta name="robots" content="noindex">' : '<link rel="canonical" href="' . e($url) . '"><meta name="robots" content="index, follow, max-image-preview:large">')
        . '<meta name="theme-color" content="#FFF8DF"><meta property="og:type" content="' . $tipo . '"><meta property="og:site_name" content="Kuky · Deliciosa tradición desde 1973"><meta property="og:locale" content="es_CO"><meta property="og:title" content="' . e($titulo) . '">'
        . ($desc ? '<meta property="og:description" content="' . e($desc) . '">' : '') . '<meta property="og:url" content="' . e($url) . '"><meta property="og:image" content="' . e($img) . '"><meta name="twitter:card" content="summary_large_image">'
        . '<link rel="icon" href="/assets/img/favicon-32.png" sizes="32x32" type="image/png"><link rel="icon" href="/assets/img/favicon-512.png" sizes="512x512" type="image/png"><link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">'
        . '<link rel="preload" href="/assets/fonts/montserrat-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="stylesheet" href="/assets/css/marco.css?v=' . $v . '"><link rel="stylesheet" href="/blog/blog.css?v=' . @filemtime(__DIR__ . '/blog.css') . '">'
        . ($ld ? '<script type="application/ld+json">' . str_replace('</', '<\/', $ld) . '</script>' : '') . '</head><body>' . "\n"
        . $M['cab'] . "\n<main>\n" . $cuerpo . "\n</main>\n" . $M['pie'] . "\n" . $M['extra'] . "\n"
        . '<script src="/assets/js/marco.js?v=' . @filemtime(kuky_raiz() . '/assets/js/marco.js') . '" defer></script>'
        . ($articulo ? '<script src="/assets/js/articulo.js?v=1" defer></script>' : '') . "\n</body></html>";
}
