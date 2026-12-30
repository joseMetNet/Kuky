<?php
/* Kuky — contenido editable: textos, fotos, videos y enlaces de la página, precios, horarios, contacto y blog.
   La página es index.html (la misma que está en Vercel).
   Precios, combos, horarios y contacto están en el bloque JSON #cms-datos de index.html. Cada texto, foto o enlace editable lleva
   data-k="kN" y su lista está en privado/campos.json (la genera herramientas/cms_marcar.py).
   index.php toma index.html y le aplica lo que se cambió en el panel. */
declare(strict_types=1);

/* ---------- lista de campos editables ---------- */
function cms_manifiesto(): array {
    static $m = null;
    if ($m === null) $m = json_decode((string)file_get_contents(dirname(__DIR__) . '/campos.json'), true) ?: ['secciones' => [], 'campos' => []];
    return $m;
}
function cms_campo(string $clave): ?array { return cms_manifiesto()['campos'][$clave] ?? null; }

function cms_norm(string $s): string { return trim(preg_replace('/\s+/u', ' ', $s)); }
function cms_en_de(string $es): string { return ''; }

/* Todo lo guardado: [clave][campo] => ['valor' => ..., 'valor_en' => ...] */
function cms_ediciones(): array {
    static $e = null;
    if ($e !== null) return $e;
    $e = [];
    foreach (db()->query('SELECT clave, campo, valor, valor_en, actualizado, actualizado_por FROM ediciones') as $f) $e[$f['clave']][$f['campo']] = $f;
    return $e;
}
function cms_valor(string $clave, string $campo, string $defecto = ''): string { return (string)(cms_ediciones()[$clave][$campo]['valor'] ?? $defecto); }

/* Valor actual de cada campo (lo editado o el original), en español e inglés */
function cms_valores_actuales(): array {
    $ed = cms_ediciones(); $r = [];
    foreach (cms_manifiesto()['campos'] as $k => $m) {
        foreach ($m['campos'] as $campo => $o) {
            if ($campo === 'aria') continue;
            $g = $ed[$k][$campo] ?? null;
            $r[$k][$campo] = ['es' => $g ? (string)$g['valor'] : (string)$o['es'], 'en' => $g ? (string)($g['valor_en'] ?? '') : (string)($o['en'] ?? ''), 'editado' => (bool)$g];
        }
    }
    return $r;
}

/* Guarda un campo (y deja rastro en el historial) */
function cms_guardar(string $clave, string $campo, string $valor, ?string $en, string $usuario): void {
    $antes = cms_ediciones()[$clave][$campo] ?? null;
    if ($antes && $antes['valor'] === $valor && (string)$antes['valor_en'] === (string)$en) return;
    db()->prepare('REPLACE INTO ediciones (clave, campo, valor, valor_en, actualizado, actualizado_por) VALUES (?,?,?,?,?,?)')
        ->execute([$clave, $campo, $valor, $en, ahora(), $usuario]);
    db()->prepare('INSERT INTO historial (creado, usuario, clave, campo, antes, antes_en, despues) VALUES (?,?,?,?,?,?,?)')
        ->execute([ahora(), $usuario, $clave, $campo, $antes['valor'] ?? null, $antes['valor_en'] ?? null, $valor]);
    pagina_cambiada();
}
/* Vuelve al texto original de la página */
function cms_restaurar(string $clave, string $campo, string $usuario): void {
    $antes = cms_ediciones()[$clave][$campo] ?? null;
    if (!$antes) return;
    db()->prepare('DELETE FROM ediciones WHERE clave = ? AND campo = ?')->execute([$clave, $campo]);
    db()->prepare('INSERT INTO historial (creado, usuario, clave, campo, antes, antes_en, despues) VALUES (?,?,?,?,?,?,NULL)')
        ->execute([ahora(), $usuario, $clave, $campo, $antes['valor'], $antes['valor_en']]);
    pagina_cambiada();
}
function pagina_cambiada(): void { cache_borrar('pagina_'); }

/* Valida y guarda lo que llega del panel para un campo. Devuelve '' si salió bien o el error. */
function cms_guardar_campo(string $k, string $campo, string $es, string $en, string $usuario, ?array $archivo = null): string {
    $m = cms_campo($k);
    if (!$m || !isset($m['campos'][$campo]) || $campo === 'aria') return 'Ese campo no se puede editar.';
    $o = $m['campos'][$campo];
    if ($campo === 'texto') {
        $es = marcas_limpiar($es); $en = marcas_limpiar($en);
        if ($es === '') return 'El texto no puede quedar vacío.';
        if ($en !== '' && marcas_parejas($es, $en) === null) return 'El texto en inglés debe tener los mismos renglones y resaltados (** y *) que el español.';
    } elseif ($campo === 'href') {
        $es = url_valida($es); $en = '';
        if ($es === '') return 'El enlace no es válido. Escriba una dirección que empiece por https://, un correo o un teléfono.';
    } elseif ($campo === 'alt') {
        $es = mb_substr(trim(strip_tags($es)), 0, 200); $en = mb_substr(trim(strip_tags($en)), 0, 200);
    } elseif ($campo === 'video') {
        if (!$archivo) return '';
        try { $es = subir_video($archivo); } catch (RuntimeException $ex) { return $ex->getMessage(); }
        $en = '';
    } elseif ($campo === 'poster') {
        if (!$archivo) return '';
        try { $es = subir_imagen($archivo, 1600); } catch (RuntimeException $ex) { return $ex->getMessage(); }
        $en = '';
    } elseif ($campo === 'src') {
        if (!$archivo) return '';
        try { $es = subir_imagen($archivo, ($m['etiqueta'] ?? '') === 'Logo' ? 700 : 1800); } catch (RuntimeException $ex) { return $ex->getMessage(); }
        $en = '';
    }
    $orig = (string)$o['es']; $origEn = (string)($o['en'] ?? '');
    if ($es === $orig && ($en === $origEn || $en === '')) cms_restaurar($k, $campo, $usuario);
    else cms_guardar($k, $campo, $es, $en === '' ? null : $en, $usuario);
    return '';
}

/* ---------- texto con marcas sencillas ----------
   **negrita**, *cursiva* y saltos de línea. Nada más: así el cliente no puede romper el diseño. */
function marcas_limpiar(string $s, int $max = 4000): string {
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    $s = strip_tags($s);
    $s = preg_replace("/[ \t]+/u", ' ', $s) ?? '';
    $s = preg_replace("/ *\n */u", "\n", $s) ?? '';
    return trim(mb_substr($s, 0, $max));
}
function marcas_html(string $s, string $negrita = 'b'): string {
    $h = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $h = preg_replace('/\*\*(.+?)\*\*/su', "<$negrita>$1</$negrita>", $h);
    $h = preg_replace('/\*(.+?)\*/su', '<em>$1</em>', $h);
    return str_replace("\n", '<br>', $h);
}
/* Trozos de texto que el traductor de la página ve por separado */
function marcas_segmentos(string $s): array {
    $p = preg_split('/\*\*|\*|\n|^\s*-\s+/mu', $s) ?: [];
    return array_values(array_filter(array_map('cms_norm', $p), fn($x) => $x !== ''));
}
/* Parejas español → inglés; null si no tienen la misma forma */
function marcas_parejas(string $es, string $en): ?array {
    $a = marcas_segmentos($es); $b = marcas_segmentos($en);
    if (count($a) !== count($b)) return null;
    return $a ? array_combine($a, $b) : [];
}

/* ---------- enlaces y fotos ---------- */
function url_valida(string $u): string {
    $u = trim($u);
    if ($u === '') return '';
    if (preg_match('#^(https?://|mailto:|tel:|/|\#|img/|assets/|blog/|subidas/)[^\s<>"\']*$#i', $u)) return $u;
    if (preg_match('/^\+?[\d\s().-]{7,}$/', $u)) return 'tel:' . preg_replace('/[^\d+]/', '', $u);   // escribieron solo un teléfono
    if (preg_match('/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $u)) return 'mailto:' . $u;                      // escribieron solo un correo
    if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/[^\s<>"\']*)?$/i', $u)) return 'https://' . $u;          // sin https://
    return '';
}

/* Guarda una imagen subida: la gira si viene de celular, la achica y la guarda en webp (o jpg/png).
   Devuelve la ruta pública (sin barra inicial, como las fotos de la página). */
function subir_imagen(array $f, int $anchoMax = 1600): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(error_subida((int)($f['error'] ?? 4)));
    if ($f['size'] > 12 * 1024 * 1024) throw new RuntimeException('La imagen pesa más de 12 MB.');
    $info = @getimagesize($f['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($tipos[$info[2]]) || !function_exists($tipos[$info[2]])) throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.');
    if ($info[0] * $info[1] > 40000000) throw new RuntimeException('La imagen es demasiado grande en píxeles.');
    $img = @$tipos[$info[2]]($f['tmp_name']);
    if (!$img) throw new RuntimeException('No se pudo leer la imagen.');
    $alfa = $info[2] !== IMAGETYPE_JPEG;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
        $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($giro) $img = imagerotate($img, $giro, 0);
    }
    $w = imagesx($img); $h = imagesy($img);
    if ($w > $anchoMax) {
        $nh = (int)round($h * $anchoMax / $w);
        $n = imagecreatetruecolor($anchoMax, $nh);
        if ($alfa) { imagealphablending($n, false); imagesavealpha($n, true); imagefill($n, 0, 0, imagecolorallocatealpha($n, 0, 0, 0, 127)); }
        imagecopyresampled($n, $img, 0, 0, 0, 0, $anchoMax, $nh, $w, $h);
        $img = $n;
    }
    if ($alfa) { imagealphablending($img, false); imagesavealpha($img, true); }
    $dir = 'subidas/' . date('Y-m');
    if (!is_dir(kuky_raiz() . '/' . $dir) && !mkdir(kuky_raiz() . '/' . $dir, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de subidas.');
    $base = $dir . '/' . date('d-His') . '-' . bin2hex(random_bytes(3));
    if (function_exists('imagewebp')) { imagewebp($img, kuky_raiz() . '/' . $base . '.webp', 82); return $base . '.webp'; }
    if ($alfa) { imagepng($img, kuky_raiz() . '/' . $base . '.png', 8); return $base . '.png'; }
    imagejpeg($img, kuky_raiz() . '/' . $base . '.jpg', 84);
    return $base . '.jpg';
}
/* Guarda un video subido (MP4 o WEBM, hasta 60 MB). Devuelve la ruta pública. */
function subir_video(array $f): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(error_subida((int)($f['error'] ?? 4)));
    if ($f['size'] > 60 * 1024 * 1024) throw new RuntimeException('El video pesa más de 60 MB. Comprímalo antes de subirlo (vea la guía).');
    $cab = (string)file_get_contents($f['tmp_name'], false, null, 0, 64);
    $ext = substr($cab, 4, 4) === 'ftyp' ? 'mp4' : (str_starts_with($cab, "\x1A\x45\xDF\xA3") ? 'webm' : '');
    if ($ext === '') throw new RuntimeException('El video debe ser MP4 (recomendado) o WEBM.');
    $dir = 'subidas/videos';
    if (!is_dir(kuky_raiz() . '/' . $dir) && !mkdir(kuky_raiz() . '/' . $dir, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de videos.');
    $ruta = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], kuky_raiz() . '/' . $ruta)) throw new RuntimeException('No se pudo guardar el video.');
    return $ruta;
}
function error_subida(int $c): string {
    return [UPLOAD_ERR_INI_SIZE => 'El archivo supera el límite de subida del hosting (vea la guía).',
        UPLOAD_ERR_FORM_SIZE => 'La imagen es demasiado grande.', UPLOAD_ERR_PARTIAL => 'La imagen se subió a medias. Intente de nuevo.',
        UPLOAD_ERR_NO_FILE => 'No se eligió ninguna imagen.'][$c] ?? 'No se pudo subir la imagen (código ' . $c . ').';
}

/* ---------- datos: precios, combos, horarios y contacto ---------- */
function cms_datos_original(): array {
    $h = (string)file_get_contents(kuky_raiz() . '/index.html');
    if (!preg_match('#<script type="application/json" id="cms-datos">(.*?)</script>#s', $h, $m)) return [];
    return json_decode($m[1], true) ?: [];
}
function cms_datos(bool $fresco = false): array {
    static $d = null;
    if ($d !== null && !$fresco) return $d;
    $d = cms_datos_original();
    foreach (db()->query('SELECT bloque, valor FROM datos') as $f) {
        $v = json_decode($f['valor'], true);
        if ($v !== null && array_key_exists($f['bloque'], $d)) $d[$f['bloque']] = $v;
    }
    return $d;
}
function datos_guardar(string $bloque, mixed $valor, string $usuario): void {
    $antes = cms_datos()[$bloque] ?? null;
    $j = json_encode($valor, JSON_UNESCAPED_UNICODE);
    if ($j === json_encode($antes, JSON_UNESCAPED_UNICODE)) return;
    db()->prepare('REPLACE INTO datos (bloque, valor, actualizado, actualizado_por) VALUES (?,?,?,?)')->execute([$bloque, $j, ahora(), $usuario]);
    db()->prepare('INSERT INTO historial (creado, usuario, clave, campo, antes, antes_en, despues) VALUES (?,?,?,?,?,NULL,?)')
        ->execute([ahora(), $usuario, '_datos', $bloque, json_encode($antes, JSON_UNESCAPED_UNICODE), $j]);
    cms_datos(true);
    pagina_cambiada();
}
function dinero(int|float $v): string { return '$' . number_format((float)$v, 0, ',', '.'); }
function hora_txt(?string $h): string {
    if (!$h || !preg_match('/^(\d{1,2}):(\d{2})$/', $h, $m)) return '';
    $hh = (int)$m[1]; $s = $hh >= 12 ? 'p. m.' : 'a. m.'; $hh = $hh % 12 ?: 12;
    return $hh . ':' . $m[2] . ' ' . $s;
}
function horario_txt(?array $r): string { return $r && !empty($r[0]) && !empty($r[1]) ? hora_txt($r[0]) . ' – ' . hora_txt($r[1]) : 'Cerrado'; }
/* "573147867851" → "314 786 7851" */
function wa_visible(string $n): string {
    $d = preg_replace('/\D/', '', $n);
    if (str_starts_with($d, '57') && strlen($d) === 12) $d = substr($d, 2);
    return strlen($d) === 10 ? substr($d, 0, 3) . ' ' . substr($d, 3, 3) . ' ' . substr($d, 6) : $d;
}
function reemplazo_seguro(string $s): string { return str_replace(['\\', '$'], ['\\\\', '\\$'], $s); }

function json_en_script(mixed $v): string {
    return str_replace('</', '<\/', json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/* ---------- la página con los cambios ---------- */
function pagina_render(bool $editar = false): string {
    // la clave cambia si se sube un index.html nuevo, así no queda la versión vieja en caché
    $clave = 'pagina_inicio_' . @filemtime(kuky_raiz() . '/index.html');
    if (!$editar && ($c = cache_get($clave))) return $c;
    $h = (string)file_get_contents(kuky_raiz() . '/index.html');
    $man = cms_manifiesto()['campos'];
    $extra = [];   // traducciones de lo editado: español => inglés
    foreach (cms_ediciones() as $k => $campos) {
        $m = $man[$k] ?? null;
        if (!$m) continue;
        $tag = $m['tag'];
        foreach ($campos as $campo => $f) {
            $v = (string)$f['valor']; $en = (string)($f['valor_en'] ?? '');
            if ($campo === 'texto') {
                $neg = $m['campos']['texto']['negrita'] ?? 'b';
                $h = preg_replace_callback('#(<' . $tag . '\b[^>]*\bdata-k="' . $k . '"[^>]*>)(.*?)(</' . $tag . '>)#s',
                    fn($x) => $x[1] . marcas_html($v, $neg) . $x[3], $h, 1);
                if ($en !== '' && ($p = marcas_parejas($v, $en))) $extra += $p;
            } elseif (in_array($campo, ['href', 'src', 'alt', 'video', 'poster'], true)) {
                $attr = $campo === 'video' ? 'data-src' : $campo;
                $h = preg_replace_callback('#<' . $tag . '\b[^>]*\bdata-k="' . $k . '"[^>]*>#',
                    fn($x) => atributo_poner($x[0], $attr, $v), $h);
                if ($campo === 'alt' && $en !== '') $extra[cms_norm($v)] = $en;
            }
        }
    }
    // precios, combos, horarios y contacto
    $D = cms_datos();
    $h = preg_replace_callback('#(<script type="application/json" id="cms-datos">).*?(</script>)#s', fn($x) => $x[1] . json_en_script($D) . $x[2], $h, 1);
    foreach (($D['horarios'] ?? []) as $sede => $hr) foreach (['sem', 'dom'] as $dia)
        $h = preg_replace('#(<[a-z]+\b[^<>]*\bdata-horario="' . preg_quote((string)$sede, '#') . '-' . $dia . '"[^<>]*>)[^<]*#', '${1}' . reemplazo_seguro(horario_txt($hr[$dia] ?? null)), $h);
    if (isset($D['domicilio'])) {
        $h = preg_replace('#(<[a-z]+\b[^<>]*\bdata-domicilio\b[^<>]*>)[^<]*#', '${1}' . reemplazo_seguro(dinero($D['domicilio']['desde']) . ' – ' . dinero($D['domicilio']['hasta'])), $h);
        $h = str_replace('Domicilios desde $4.000', 'Domicilios desde ' . dinero($D['domicilio']['desde']), $h);
    }
    $c = $D['contacto'] ?? [];
    $wa = preg_replace('/\D/', '', (string)($c['whatsapp'] ?? ''));
    if ($wa !== '' && $wa !== '573147867851') $h = str_replace('573147867851', $wa, $h);
    $vis = trim((string)($c['whatsapp_visible'] ?? '')) ?: wa_visible($wa);
    if ($vis !== '' && $vis !== '314 786 7851') $h = str_replace('314 786 7851', e($vis), $h);
    $correo = trim((string)($c['correo'] ?? ''));
    if ($correo !== '' && $correo !== 'info@somoskuky.com') $h = str_replace('info@somoskuky.com', e($correo), $h);
    $ig = trim((string)($c['instagram'] ?? ''), " @\t");
    if ($ig !== '' && $ig !== 'somoskuky') $h = str_replace(['instagram.com/somoskuky/', 'Instagram @somoskuky'], ['instagram.com/' . e($ig) . '/', 'Instagram @' . e($ig)], $h);

    // datos para Google
    $tit = cms_valor('_seo', 'titulo'); $des = cms_valor('_seo', 'descripcion');
    if ($tit !== '') $h = preg_replace('#<title>.*?</title>#s', '<title>' . e($tit) . '</title>', $h, 1);
    if ($des !== '') {
        $h = preg_replace('#(<meta name="description" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($des)) . '$2', $h, 1);
        $h = preg_replace('#(<meta property="og:description" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($des)) . '$2', $h, 1);
    }
    if ($tit !== '') $h = preg_replace('#(<meta property="og:title" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($tit)) . '$2', $h, 1);

    // blog: la sección y el enlace del menú solo aparecen si hay artículos publicados
    $art = blog_publicados(3);
    if ($art) $h = preg_replace_callback('#<!--BLOG-->.*?<!--/BLOG-->#s', fn($x) => blog_bloque_inicio($art, $x[0]), $h, 1);
    else {
        $h = preg_replace('#<!--BLOG-->.*?<!--/BLOG-->#s', '', $h, 1);
        $h = preg_replace('#\s*<li data-blog-nav>.*?</li>#s', '', $h, 1);
    }
    // la etiqueta de Google Analytics (G-1LQ9440MGT) ya viene en index.html
    // en el hosting las reseñas se guardan en el panel (el formulario lo detecta con esta marca)
    $h = preg_replace('#<meta charset="utf-8">#', '<meta charset="utf-8">' . "\n" . '<meta name="kuky-api" content="1">', $h, 1);
    if (!$editar) cache_set($clave, $h, 86400);
    return $h;
}
function atributo_poner(string $tagHtml, string $attr, string $valor): string {
    $v = htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (preg_match('#\s' . $attr . '="[^"]*"#', $tagHtml)) return preg_replace_callback('#\s' . $attr . '="[^"]*"#', fn() => ' ' . $attr . '="' . $v . '"', $tagHtml, 1);
    return preg_replace('#\s*/?>$#', ' ' . $attr . '="' . $v . '"$0', $tagHtml, 1);
}

/* ---------- blog ---------- */
function blog_publicados(int $limite = 50, int $saltar = 0): array {
    $st = db()->prepare("SELECT id, slug, titulo, descripcion, categoria, portada, portada_alt, publicado, autor, contenido FROM articulos WHERE estado = 'publicado' AND publicado <= ? ORDER BY publicado DESC LIMIT " . (int)$limite . ' OFFSET ' . (int)$saltar);
    $st->execute([ahora()]);
    return $st->fetchAll();
}
function blog_fecha(string $f): string {
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return date('j', $t) . ' de ' . $m[(int)date('n', $t) - 1] . ' de ' . date('Y', $t);
}
function blog_minutos(string $html): int { return max(1, (int)round(str_word_count(strip_tags($html)) / 200)); }
function blog_bloque_inicio(array $art, string $original): string {
    // conserva el título de la sección de la portada y cambia solo las tarjetas
    $i = strpos($original, '<div class="posts">');
    $cab = $i === false ? '<!--BLOG-->' : substr($original, 0, $i);
    $cab = str_replace('href="blog/index.html"', 'href="/blog/"', $cab);
    $h = $cab . '<div class="posts">';
    foreach ($art as $a) {
        $img = $a['portada'] ? '<img src="/' . e(ltrim($a['portada'], '/')) . '" alt="' . e($a['portada_alt'] ?: $a['titulo']) . '" loading="lazy" width="640" height="360">' : '';
        $h .= '<a class="post" href="/blog/' . e($a['slug']) . '" target="_blank" rel="noopener">'
            . '<div class="foto">' . $img . '</div><div class="txt"><span class="cat">' . e($a['categoria'] ?: 'Blog Kuky') . '</span><h3>' . e($a['titulo']) . '</h3>'
            . '<p>' . e(mb_strimwidth((string)$a['descripcion'], 0, 170, '…')) . '</p><span class="leer"><span>' . blog_minutos((string)$a['contenido']) . ' min de lectura</span><span>Leer →</span></span></div></a>';
    }
    return $h . "</div>\n  </div>\n</section>\n<!--/BLOG-->";
}
function slug_de(string $t): string {
    $t = mb_strtolower(trim($t));
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return trim(substr(trim($t, '-'), 0, 90), '-');
}

/* Limpia el HTML del editor del blog: solo deja etiquetas de texto, enlaces e imágenes */
function blog_limpiar(string $html): string {
    $permitidas = ['p' => [], 'h2' => [], 'h3' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'a' => ['href'], 'img' => ['src', 'alt'], 'br' => [], 'figure' => [], 'figcaption' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => []];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $raiz = $doc->getElementById('r') ?? $doc->documentElement;
    $limpiar = function (DOMNode $n) use (&$limpiar, $permitidas, $doc) {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if ($c instanceof DOMText) continue;
            if (!$c instanceof DOMElement) { $n->removeChild($c); continue; }
            $tag = strtolower($c->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math', 'noscript', 'template'], true)) { $n->removeChild($c); continue; }
            $limpiar($c);
            if ($tag === 'h1') $tag = 'h2';
            if (in_array($tag, ['h4', 'h5', 'h6'], true)) $tag = 'h3';
            if ($tag === 'div' || $tag === 'section' || $tag === 'article') $tag = 'p';
            if (!isset($permitidas[$tag])) {   // etiqueta no permitida: se queda solo el texto
                while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
                $n->removeChild($c); continue;
            }
            $nuevo = $doc->createElement($tag);
            foreach ($permitidas[$tag] as $at) {
                $v = trim((string)$c->getAttribute($at));
                if ($at === 'href') { $v = url_valida($v); if ($v === '') continue; }
                if ($at === 'src' && !preg_match('#^(/?subidas/|/?img/|/?assets/|/?blog/img/|https://)#', $v)) continue;
                if ($v !== '' || $at === 'alt') $nuevo->setAttribute($at, mb_substr($v, 0, 500));
            }
            if ($tag === 'a' && preg_match('#^https?://#', $nuevo->getAttribute('href')) && !str_contains($nuevo->getAttribute('href'), parse_url(kuky_sitio(), PHP_URL_HOST) ?: 'somoskuky.com')) {
                $nuevo->setAttribute('target', '_blank'); $nuevo->setAttribute('rel', 'noopener');
            }
            if ($tag === 'img') { if (!$nuevo->hasAttribute('src')) { $n->removeChild($c); continue; } $nuevo->setAttribute('loading', 'lazy'); }
            while ($c->firstChild) $nuevo->appendChild($c->firstChild);
            $n->replaceChild($nuevo, $c);
        }
    };
    $limpiar($raiz);
    $out = '';
    foreach ($raiz->childNodes as $c) $out .= $doc->saveHTML($c);
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);
    return trim(mb_substr($out, 0, 400000));
}

/* Revisión SEO de un artículo (la misma que muestra el editor). Devuelve [puntaje, lista de puntos] */
function seo_revision(array $a): array {
    $kw = mb_strtolower(trim((string)($a['palabra_clave'] ?? '')));
    $tit = (string)(($a['titulo_seo'] ?? '') ?: ($a['titulo'] ?? ''));
    $des = (string)($a['descripcion'] ?? ''); $html = (string)($a['contenido'] ?? '');
    $txt = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace('<', ' <', $html))));
    $pal = $txt === '' ? 0 : count(preg_split('/\s+/u', $txt));
    preg_match('#<p[^>]*>(.*?)</p>#s', $html, $p1);
    $tiene = fn(string $t) => $kw !== '' && str_contains(slug_de($t), slug_de($kw));
    $pts = [
        ['Tiene palabra clave principal', $kw !== '', 10],
        ['La palabra clave está en el título', $tiene($tit), 15],
        ['La palabra clave está en la descripción', $tiene($des), 10],
        ['La palabra clave está en la dirección (URL)', $tiene((string)($a['slug'] ?? '')), 10],
        ['La palabra clave está en el primer párrafo', $tiene(strip_tags($p1[1] ?? '')), 10],
        ['La palabra clave está en un subtítulo', (bool)preg_match_all('#<h[23][^>]*>(.*?)</h[23]>#s', $html, $hs) && array_filter($hs[1], fn($h) => $tiene(strip_tags($h))), 10],
        ['Título de 30 a 60 caracteres', mb_strlen($tit) >= 30 && mb_strlen($tit) <= 60, 5],
        ['Descripción de 120 a 160 caracteres', mb_strlen($des) >= 120 && mb_strlen($des) <= 160, 5],
        ['Al menos 600 palabras (' . $pal . ')', $pal >= 600, 10],
        ['Tiene subtítulos para ordenar el texto', (bool)preg_match('#<h2#', $html), 5],
        ['Tiene foto de portada con descripción', !empty($a['portada']) && !empty($a['portada_alt']), 5],
        ['Enlaza a otra página de Kuky', (bool)preg_match('#href="(/|https?://(www\.)?somoskuky\.com)#', $html), 5],
    ];
    $total = 0; foreach ($pts as $x) if ($x[1]) $total += $x[2];
    return [$total, $pts];
}
function seo_puntaje(array $a): int { return seo_revision($a)[0]; }

/* Carga los artículos que ya tenía la página (blog/*.html) la primera vez que se instala el panel */
function blog_sembrar(string $autor = 'Equipo Kuky'): int {
    if ((int)db()->query('SELECT COUNT(*) FROM articulos')->fetchColumn()) return 0;
    $arts = json_decode((string)@file_get_contents(dirname(__DIR__) . '/articulos-iniciales.json'), true) ?: [];
    $st = db()->prepare("INSERT INTO articulos (slug, titulo, titulo_seo, descripcion, palabra_clave, categoria, portada, portada_alt, contenido, estado, publicado, creado, autor) VALUES (?,?,?,?,?,?,?,?,?, 'publicado', ?, ?, ?)");
    $n = 0;
    foreach ($arts as $i => $a) {
        $f = date('Y-m-d H:i:s', min(strtotime($a['fecha'] . ' 09:00:00'), time() - 120) - $i * 60);
        $st->execute([$a['slug'], $a['titulo'], null, $a['desc'], $a['clave'] ?? null, $a['cat'], $a['portada'], $a['alt'], $a['cuerpo'], $f, ahora(), $autor]);
        $n++;
    }
    return $n;
}
