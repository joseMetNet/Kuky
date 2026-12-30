#!/usr/bin/env python3
"""Genera las páginas del blog de Kuky (blog/*.html, blog/index.html, sitemap.xml, robots.txt).
Uso: python3 gen_blog.py /ruta/al/sitio
Para cambiar de dominio, cambiar BASE y volver a correr."""
import json, sys, os, html, re

SITIO = sys.argv[1]
BASE = 'https://somoskuky.com'
WA = 'https://wa.me/573147867851'
FECHA_PUB = '2026-12-30'

ART = [
 {
  'slug': 'como-preparar-pasteles-congelados-crocantes',
  'cat': 'En tu cocina',
  'titulo': 'Cómo preparar los pasteles congelados Kuky para que queden crocantes',
  'corto': 'Pasteles congelados crocantes: la guía',
  'desc': 'Directo del congelador al aceite, al horno o a la freidora de aire: tiempos, temperaturas y los errores que le quitan el crac al hojaldre.',
  'img': 'congelados-crocantes', 'alt': 'Pastel Kuky dorado recién salido del horno',
  'min': 4,
  'cuerpo': '''
<p>El mejor pastel Kuky es el que acaba de salir de la cocina: dorado, con el hojaldre que suena al morderlo y el relleno calientico. La buena noticia es que ese momento también lo puedes tener en tu casa. Nuestros pasteles y albóndigas congelados están hechos para ir <b>directo del congelador al calor</b>, sin pasos raros. Aquí te contamos cómo dejarlos perfectos.</p>

<h2 id="regla">La regla de oro: no los descongeles</h2>
<p>Parece contradictorio, pero es el secreto. Si dejas el pastel en la nevera o en el mesón, el hojaldre se humedece y pierde sus capas. Cuando entra congelado al calor, la masa se infla, se separa en hojitas y queda crocante por fuera mientras el relleno se calienta por dentro.</p>
<div class="tip"><b>Tip Kuky</b>Sácalos del congelador justo cuando el aceite o el horno ya estén calientes. Ni un minuto antes.</div>

<h2 id="freidora">En freidora o sartén: el crac de siempre</h2>
<p>Es la forma más parecida a como los preparamos en nuestras sedes.</p>
<ol>
<li>Calienta suficiente aceite a fuego medio, entre <b>150 y 180 °C</b>. Si no tienes termómetro, echa un pedacito de pan: debe burbujear de inmediato, sin humear.</li>
<li>Pon los pasteles o las albóndigas directo del congelador, sin amontonarlos.</li>
<li>Déjalos <b>de 10 a 15 minutos</b>, volteándolos de vez en cuando, hasta que estén parejos y dorados.</li>
<li>Sácalos sobre papel absorbente un minuto antes de servir.</li>
</ol>

<h2 id="horno">En horno o freidora de aire: menos aceite, mismo antojo</h2>
<p>Si prefieres no freír, el horno y la freidora de aire funcionan muy bien.</p>
<ol>
<li>Precalienta a <b>200 °C</b>.</li>
<li>Pon los pasteles congelados con espacio entre uno y otro, para que el aire caliente los rodee.</li>
<li>Déjalos unos <b>30 minutos</b>, hasta que estén dorados por fuera y calientes por dentro.</li>
</ol>
<blockquote class="cita">Si el hojaldre está dorado parejo y suena al tocarlo, está listo.<span class="script">el crac del bueno</span></blockquote>

<h2 id="tamal">¿Y el tamal?</h2>
<p>El tamal es todavía más fácil. <b>Sin sacarlo de su bolsa al vacío</b>, sumérgelo congelado en agua caliente durante unos <b>30 minutos</b>. La bolsa mantiene todo el sabor adentro y lo calienta parejo. Ábrelo con cuidado, que sale humeante.</p>

<h2 id="errores">Errores que le quitan lo crocante</h2>
<ul>
<li><b>Descongelar antes.</b> Es el error número uno: el hojaldre queda blando.</li>
<li><b>Aceite frío.</b> Si el aceite no está caliente, el pastel lo absorbe y queda pesado.</li>
<li><b>Llenar la sartén o la canasta.</b> Al amontonarlos baja la temperatura y se cocinan al vapor.</li>
<li><b>Taparlos al servir.</b> El vapor atrapado ablanda la masa. Mejor en una canasta o plato destapado.</li>
<li><b>Volver a congelar.</b> Si un pastel ya se descongeló, prepáralo ese mismo día.</li>
</ul>

<h2 id="servir">Cómo servirlos</h2>
<p>Recién hechos, con un toque de salsa rosada y en buena compañía. Funcionan para las onces, para cuando llega visita sin avisar o para ese domingo en el que nadie quiere cocinar. Uno nunca es suficiente, así que mejor ten siempre una caja en el congelador.</p>
''',
  'faq': [
   ('¿Debo descongelar los pasteles Kuky antes de prepararlos?', 'No. Van directo del congelador al aceite, al horno o a la freidora de aire. Así el hojaldre queda crocante.'),
   ('¿A qué temperatura se fríen los pasteles congelados?', 'En aceite a fuego medio, entre 150 y 180 °C, de 10 a 15 minutos, hasta que estén dorados.'),
   ('¿Cuánto tiempo van en horno o freidora de aire?', 'A 200 °C durante unos 30 minutos, hasta que estén dorados por fuera y calientes por dentro.'),
   ('¿Cómo se prepara el tamal congelado?', 'Sin sacarlo de su bolsa al vacío, se sumerge congelado en agua caliente durante unos 30 minutos.'),
  ],
 },
 {
  'slug': 'historia-kuky-manizales-desde-1973',
  'cat': 'Nuestra historia',
  'titulo': 'Kuky, desde 1973: la historia del pastel que Manizales lleva en el corazón',
  'corto': 'Kuky, desde 1973',
  'desc': 'De un pequeño local a la Carrera 23: más de cinco décadas de hojaldre crocante, relleno generoso y la salsa rosada que solo nosotros sabemos hacer.',
  'img': 'historia-kuky', 'alt': 'Foto del álbum familiar de Kuky en sus primeros años',
  'min': 3,
  'cuerpo': '''
<p>Hay sabores que se vuelven parte de una ciudad. En Manizales, uno de ellos tiene nombre propio desde 1973. Kuky empezó en un pequeño local de pasteles y, apenas cuatro meses después, llegó a la Carrera 23, donde sigue hoy. Desde entonces, varias generaciones de manizaleños han crecido con el mismo antojo.</p>

<h2 id="receta">Una receta que nunca cambió</h2>
<p>Ivo Meza y Marina Naranjo han cuidado durante más de cinco décadas una receta que no se ha movido: <b>hojaldre crocante, relleno generoso y nuestra salsa rosada de la casa</b>. No buscamos ser modernos. Buscamos que el pastel que te comes hoy sepa igual al que se comieron tus papás.</p>
<figure><img src="../assets/img/kuky-1973-barra.jpg" alt="La barra de Kuky en sus primeros años" loading="lazy" width="677" height="900" style="max-width:420px;margin:0 auto"><figcaption>Del álbum familiar de Kuky.</figcaption></figure>

<h2 id="tradicion">No somos pastelería, somos tradición</h2>
<p>Muchos nos conocen como “el secreto mejor guardado del centro”. Otros cuentan que Kuky fue el primer plan de novios de sus papás, o el antojo a la salida del colegio. Esas historias son las que nos hacen decir, con orgullo, que <b>no somos una pastelería: somos una tradición</b>.</p>
<blockquote class="cita">Lo que más nos llena es ver a los hijos de nuestros clientes pidiendo lo mismo que pedían sus papás.<span class="script">deliciosa tradición</span></blockquote>

<h2 id="salsa">La salsa rosada</h2>
<p>Si hay algo que la gente nos pregunta es la salsa rosada. Es receta de la casa y la preparamos como desde el primer día. La respuesta corta es que es un secreto, y la larga es que hay que venir a probarla.</p>

<h2 id="hoy">Kuky hoy</h2>
<p>Hoy te esperamos en dos sedes en el centro de Manizales: <b>Kuky de la 23</b>, en la Carrera 23 # 28-39, y <b>Kuky del Pasaje</b>, en la Calle 20A # 21-15. Y para que el antojo llegue a tu casa, tenemos domicilios y congelados: pasteles y albóndigas con registro sanitario INVIMA, listos para preparar cuando quieras.</p>
''',
  'faq': [
   ('¿Desde cuándo existe Kuky?', 'Desde 1973. Empezó en un pequeño local y cuatro meses después llegó a la Carrera 23 de Manizales, donde sigue hoy.'),
   ('¿Dónde quedan las sedes de Kuky?', 'Kuky de la 23 en la Carrera 23 # 28-39 y Kuky del Pasaje en la Calle 20A # 21-15, en Manizales.'),
  ],
 },
 {
  'slug': 'cuantos-pasteles-pedir-para-una-reunion',
  'cat': 'Para compartir',
  'titulo': '¿Cuántos pasteles pedir para una reunión? Guía para armar tu caja Kuky',
  'corto': '¿Cuántos pasteles pedir?',
  'desc': 'Onces en la oficina, almuerzo de domingo o novena de diciembre: cuántos pasteles, albóndigas y tamales calcular por persona y cuánto cuesta cada caja.',
  'img': 'pasteles-para-compartir', 'alt': 'Pasteles, albóndigas y tamales Kuky servidos para compartir',
  'min': 4,
  'cuerpo': '''
<p>Se acerca la reunión y aparece la pregunta de siempre: ¿cuántos pido? Quedarse corto es lo peor que le puede pasar a un anfitrión, y con los pasteles Kuky pasa seguido, porque uno nunca es suficiente. Esta guía te ayuda a calcular sin estrés.</p>

<h2 id="calculo">La cuenta rápida</h2>
<p>Como punto de partida, piensa en el tipo de plan y en cuánta gente va a haber:</p>
<table class="tabla">
<thead><tr><th>Plan</th><th>Cuánto calcular</th></tr></thead>
<tbody>
<tr><td>Onces o reunión corta</td><td>1 o 2 pasteles por persona</td></tr>
<tr><td>Reunión larga o con niños grandes</td><td>2 o 3 por persona, mezclando pasteles y albóndigas</td></tr>
<tr><td>Almuerzo o comida</td><td>1 tamal por persona</td></tr>
</tbody>
</table>
<div class="tip"><b>Tip Kuky</b>Si dudas entre dos números, pide el más alto. Lo que sobra se queda congelado para el próximo antojo.</div>

<h2 id="cajas">Cajas que la gente más arma</h2>
<h3>Domingo en familia: 6 pasteles + 6 albóndigas</h3>
<p>Para cuatro a seis personas. Mitad y mitad para que cada quien escoja. Con los precios de congelados de hoy (pastel $5.000 y albóndiga $6.000), son <b>$66.000</b>.</p>
<h3>Oficina: 12 pasteles</h3>
<p>Para las onces de un equipo de seis a doce personas. Son <b>$60.000</b>, y en una freidora de aire o un horno de oficina quedan listos en media hora.</p>
<h3>Diciembre: 4 tamales</h3>
<p>Para la novena o el desayuno del 25. Con el tamal a $14.500, son <b>$58.000</b>. Recuerda: se calientan sin sacarlos de su bolsa al vacío.</p>

<h2 id="domicilio">Domicilio y forma de pedir</h2>
<p>No tenemos pedido mínimo y llevamos tu caja a casi toda Manizales. El domicilio cuesta entre $4.000 y $16.000, según el barrio, y <b>se suma al valor de la caja</b>. Puedes pedir por WhatsApp al 314 786 7851, por Rappi o en la tienda en línea de cada sede.</p>

<h2 id="preparar">Para que todo salga calientico</h2>
<p>Si vas a preparar muchos al tiempo, hazlo por tandas. En la sartén o la canasta de la freidora no los amontones, porque baja la temperatura y el hojaldre pierde lo crocante. Te dejamos <a href="como-preparar-pasteles-congelados-crocantes.html">la guía completa para prepararlos</a>.</p>
''',
  'faq': [
   ('¿Cuántos pasteles se calculan por persona?', 'Para onces, 1 o 2 por persona. Para una reunión larga, 2 o 3 por persona mezclando pasteles y albóndigas.'),
   ('¿Kuky tiene pedido mínimo para domicilio?', 'No. Llevan a casi toda Manizales y el domicilio cuesta entre $4.000 y $16.000 según el barrio, aparte del valor de la caja.'),
  ],
 },
]

GTM = '<!-- Etiqueta de Google (GTM-MD4CSZKP) -->\n<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-MD4CSZKP"></script>\n<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag(\'js\', new Date());\n  dataLayer.push({ \'gtm.start\': new Date().getTime(), event: \'gtm.js\' });\n  document.addEventListener(\'click\', function (e) {\n    var a = e.target.closest && e.target.closest(\'a[href]\'); if (!a) return;\n    var h = a.getAttribute(\'href\') || \'\';\n    if (h.indexOf(\'wa.me\') > -1) dataLayer.push({ event: \'clic_whatsapp\', texto: (a.textContent || \'\').trim().slice(0, 60) });\n    else if (h.indexOf(\'google.com/maps\') > -1) dataLayer.push({ event: \'clic_mapa\', texto: (a.textContent || \'\').trim().slice(0, 60) });\n  });\n</script>\n'

def e(s): return html.escape(s, quote=True)

def tarjeta(a, pref='', nueva=False):
    t = ' target="_blank" rel="noopener"' if nueva else ''
    return f'''<a class="tarjeta" href="{pref}{a['slug']}.html"{t}>
  <div class="foto"><img src="{pref}img/{a['img']}-640.jpg" alt="{e(a['alt'])}" loading="lazy" width="640" height="360"></div>
  <div class="txt"><span class="cat">{e(a['cat'])}</span><h3>{e(a['titulo'])}</h3><p>{e(a['desc'])}</p><span class="leer"><span>{a['min']} min de lectura</span><span>Leer →</span></span></div>
</a>'''

def cabeza(titulo, desc, url, img, tipo='article'):
    return f'''<!doctype html>
<html lang="es-CO">
<head>
<meta charset="utf-8">
{GTM}<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{e(titulo)}</title>
<meta name="description" content="{e(desc)}">
<link rel="canonical" href="{url}">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta name="theme-color" content="#FFF8DF">
<meta property="og:type" content="{tipo}">
<meta property="og:locale" content="es_CO">
<meta property="og:site_name" content="Kuky · Deliciosa tradición desde 1973">
<meta property="og:title" content="{e(titulo)}">
<meta property="og:description" content="{e(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{img}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="675">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="../assets/img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="../assets/img/favicon-512.png" sizes="512x512" type="image/png">
<link rel="apple-touch-icon" href="../assets/img/apple-touch-icon.png">
<link rel="preload" href="/assets/fonts/montserrat-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/marco.css?v=2">
<link rel="stylesheet" href="blog.css?v=2">
'''

# Encabezado y pie: los mismos de la portada (se sacan de index.html)
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import marco
_INDEX = open(os.path.join(SITIO, 'index.html'), encoding='utf-8').read()
open(os.path.join(SITIO, 'assets/css/marco.css'), 'w', encoding='utf-8').write(marco.marco_css(_INDEX))
_M = marco.marco_html(_INDEX)
GTM = re.search(r'<!-- Etiqueta de Google.*?</script>\s*<script>.*?</script>\n', _INDEX, re.S).group(0)
CAB = _M['cab']
PIE = _M['pie'] + '\n' + _M['extra'] + '\n<script src="/assets/js/marco.js" defer></script>'

ORG = {"@type": "Organization", "name": "Kuky", "url": BASE + "/", "logo": {"@type": "ImageObject", "url": BASE + "/assets/img/favicon-512.png"}}

JS = '''<script>
(function () {
  var bar = document.querySelector('.progreso'), cuerpo = document.querySelector('.cuerpo');
  function prog() {
    if (!cuerpo) return;
    var r = cuerpo.getBoundingClientRect(), total = r.height - innerHeight * .6;
    bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, -r.top / Math.max(total, 1))) + ')';
  }
  addEventListener('scroll', prog, { passive: true }); prog();
  var links = document.querySelectorAll('.indice a');
  if ('IntersectionObserver' in window && links.length) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) links.forEach(function (a) { a.classList.toggle('activo', a.getAttribute('href') === '#' + en.target.id); }); });
    }, { rootMargin: '-20% 0px -70% 0px' });
    document.querySelectorAll('.cuerpo h2[id]').forEach(function (h) { io.observe(h); });
  }
  var url = location.href.split('#')[0], tit = document.title;
  var wa = document.getElementById('sh-wa'), fb = document.getElementById('sh-fb'), cp = document.getElementById('sh-cp');
  if (wa) wa.href = 'https://wa.me/?text=' + encodeURIComponent(tit + ' ' + url);
  if (fb) fb.href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
  if (cp) cp.addEventListener('click', function () {
    var ok = function () { cp.textContent = '¡Enlace copiado!'; setTimeout(function () { cp.textContent = 'Copiar enlace'; }, 2000); };
    if (navigator.clipboard) navigator.clipboard.writeText(url).then(ok); else ok();
  });
})();
</script>'''

def fecha_txt(f):
    a, m, d = f.split('-'); meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre']
    return f'{int(d)} de {meses[int(m)-1]} de {a}'

def script_txt(s):
    # Bambi no trae ¡ ni ¿: se dibujan girando ! y ?
    return s.replace('¡', '<i class="inv">!</i>').replace('¿', '<i class="inv">?</i>')

os.makedirs(os.path.join(SITIO, 'blog'), exist_ok=True)
for a in ART:
    url = f"{BASE}/blog/{a['slug']}.html"; img = f"{BASE}/blog/img/{a['img']}.jpg"
    toc = re.findall(r'<h2 id="([^"]+)">(.*?)</h2>', a['cuerpo'])
    texto = re.sub(r'<[^>]+>', ' ', a['cuerpo']); palabras = len(texto.split())
    ld = [
      {"@context": "https://schema.org", "@type": "BlogPosting", "headline": a['titulo'], "description": a['desc'],
       "image": [img], "datePublished": FECHA_PUB, "dateModified": FECHA_PUB, "inLanguage": "es-CO",
       "author": ORG, "publisher": ORG, "mainEntityOfPage": url, "wordCount": palabras,
       "articleSection": a['cat']},
      {"@context": "https://schema.org", "@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Inicio", "item": BASE + "/"},
        {"@type": "ListItem", "position": 2, "name": "Blog", "item": BASE + "/blog/"},
        {"@type": "ListItem", "position": 3, "name": a['corto'], "item": url}]},
    ]
    if a.get('faq'):
        ld.append({"@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [
            {"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": r}} for q, r in a['faq']]})
    otros = [x for x in ART if x is not a]
    pag = cabeza(a['titulo'] + ' | Blog Kuky', a['desc'], url, img) + \
      f'<meta property="article:published_time" content="{FECHA_PUB}">\n<meta property="article:section" content="{e(a["cat"])}">\n' + \
      ''.join(f'<script type="application/ld+json">{json.dumps(x, ensure_ascii=False)}</script>\n' for x in ld) + \
      '</head>\n<body>\n<div class="progreso" aria-hidden="true"></div>\n' + CAB + f'''
<main>
<article>
  <div class="wrap"><nav class="migas" aria-label="Ruta"><ol><li><a href="../index.html">Inicio</a></li><li><a href="index.html">Blog</a></li><li aria-current="page">{e(a['corto'])}</li></ol></nav></div>
  <header class="art-cab">
    <span class="etq">{e(a['cat'])}</span>
    <h1>{e(a['titulo'])}</h1>
    <p class="bajada">{e(a['desc'])}</p>
    <div class="meta"><span>Por <b>Equipo Kuky</b></span><span><time datetime="{FECHA_PUB}">{fecha_txt(FECHA_PUB)}</time></span><span>{a['min']} min de lectura</span></div>
  </header>
  <figure class="portada"><img src="img/{a['img']}.jpg" srcset="img/{a['img']}-640.jpg 640w, img/{a['img']}.jpg 1200w" sizes="(max-width: 1080px) 100vw, 1040px" alt="{e(a['alt'])}" width="1200" height="675" fetchpriority="high"></figure>
  <div class="art-grid">
    <aside class="indice" aria-label="En este artículo"><b>En este artículo</b><ol>{''.join(f'<li><a href="#{i}">{t}</a></li>' for i, t in toc)}</ol></aside>
    <div class="cuerpo">
{a['cuerpo']}
      <section class="cta" aria-label="Pide Kuky">
        <span class="script">{script_txt('¿Se te antojó?')}</span>
        <h2>Arma tu caja de congelados</h2>
        <p>Pasteles, albóndigas y tamales listos en tu congelador para cuando llegue el antojo. Sin pedido mínimo.</p>
        <div class="acciones"><a class="btn btn-amarillo" href="../index.html#caja">Armar mi caja</a><a class="btn btn-naranja" href="{WA}?text=Hola%20Kuky%2C%20le%C3%AD%20el%20blog%20y%20quiero%20hacer%20un%20pedido." target="_blank" rel="noopener">Pedir por WhatsApp</a></div>
      </section>
      <div class="compartir"><b>Compártelo:</b><a id="sh-wa" href="#" target="_blank" rel="noopener">WhatsApp</a><a id="sh-fb" href="#" target="_blank" rel="noopener">Facebook</a><button type="button" id="sh-cp">Copiar enlace</button></div>
    </div>
  </div>
</article>
<section class="relacionados" aria-label="Sigue leyendo">
  <div class="wrap"><span class="etq">Sigue leyendo</span><h2>Más del blog Kuky</h2>
  <div class="tarjetas" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">{''.join(tarjeta(x) for x in otros)}</div></div>
</section>
</main>
''' + PIE + '\n' + JS + '\n</body>\n</html>\n'
    open(os.path.join(SITIO, 'blog', a['slug'] + '.html'), 'w').write(pag)

# Índice del blog
url = BASE + '/blog/'
ld = {"@context": "https://schema.org", "@type": "Blog", "name": "Blog Kuky", "url": url, "inLanguage": "es-CO", "publisher": ORG,
      "blogPost": [{"@type": "BlogPosting", "headline": a['titulo'], "url": f"{BASE}/blog/{a['slug']}.html", "datePublished": FECHA_PUB, "image": f"{BASE}/blog/img/{a['img']}.jpg"} for a in ART]}
idx = cabeza('Blog Kuky · Historias, recetas y antojos desde 1973', 'Cómo preparar tus congelados, la historia de Kuky y guías para compartir pasteles en Manizales.', url, f"{BASE}/blog/img/{ART[0]['img']}.jpg", 'website') + \
  f'<script type="application/ld+json">{json.dumps(ld, ensure_ascii=False)}</script>\n</head>\n<body>\n' + CAB + f'''
<main>
  <div class="wrap"><nav class="migas" aria-label="Ruta"><ol><li><a href="../index.html">Inicio</a></li><li aria-current="page">Blog</li></ol></nav></div>
  <header class="blog-cab wrap"><span class="script">historias con sabor</span><h1>Blog Kuky</h1><p>Recetas para tus congelados, la historia de una tradición manizaleña y guías para que el antojo alcance para todos.</p></header>
  <section class="blog-lista wrap" aria-label="Artículos"><div class="tarjetas">{''.join(tarjeta(a) for a in ART)}</div></section>
</main>
''' + PIE + '\n</body>\n</html>\n'
open(os.path.join(SITIO, 'blog', 'index.html'), 'w').write(idx)

urls = [BASE + '/', BASE + '/blog/'] + [f"{BASE}/blog/{a['slug']}.html" for a in ART]
open(os.path.join(SITIO, 'sitemap.xml'), 'w').write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' +
  ''.join(f'  <url><loc>{u}</loc><lastmod>{FECHA_PUB}</lastmod></url>\n' for u in urls) + '</urlset>\n')
open(os.path.join(SITIO, 'robots.txt'), 'w').write(f'User-agent: *\nAllow: /\n\nSitemap: {BASE}/sitemap.xml\n')

# Artículos iniciales para el panel del hosting (se cargan al instalar)
CLAVES = {'como-preparar-pasteles-congelados-crocantes': 'pasteles congelados', 'historia-kuky-manizales-desde-1973': 'pasteles en Manizales', 'cuantos-pasteles-pedir-para-una-reunion': 'refrigerios para reuniones'}
os.makedirs(os.path.join(SITIO, 'privado'), exist_ok=True)
open(os.path.join(SITIO, 'privado', 'articulos-iniciales.json'), 'w').write(json.dumps([
    {'slug': a['slug'], 'titulo': a['titulo'], 'desc': a['desc'], 'cat': a['cat'], 'clave': CLAVES.get(a['slug']), 'portada': f"blog/img/{a['img']}.jpg",
     'alt': a['alt'], 'cuerpo': a['cuerpo'].strip(), 'fecha': FECHA_PUB} for a in ART], ensure_ascii=False, indent=1))

# Tarjetas para la portada (se insertan en index.html entre marcadores)
home = ''.join(tarjeta(a, 'blog/', True) for a in ART)
open('/tmp/blog-home-cards.html', 'w').write(home)
print('ok', [a['slug'] for a in ART])
