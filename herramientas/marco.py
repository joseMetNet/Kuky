#!/usr/bin/env python3
"""Saca de index.html el encabezado, el pie, el botón de WhatsApp y la ventana de pedido, con sus estilos,
para que el blog se vea igual que la página principal.
Escribe assets/css/marco.css. El HTML lo usa gen_blog.py (marco_html) y en el hosting lo saca blog/index.php."""
import re, sys, os

SEL = ('.cabecera', '.nav', '.estados', '.pill', 'footer', '.pie', '.modal', '.cajita', '.op', '.wa-flotante', '@keyframes')
BASE_REGLAS = ('@font-face', ':root', '*', 'html', 'body', 'a', 'img', 'h1, h2, h3', '.script', '.etq', '.wrap', '.btn', ':focus-visible', '.inv', '[hidden]')

def reglas(css):
    """Lista de (selector, cuerpo) de primer nivel; @media trae su contenido como texto."""
    out, i, n = [], 0, len(css)
    while i < n:
        j = css.find('{', i)
        if j < 0: break
        sel = css[i:j].strip(); prof, k = 1, j + 1
        while k < n and prof:
            prof += {'{': 1, '}': -1}.get(css[k], 0); k += 1
        out.append((re.sub(r'/\*.*?\*/', '', sel, flags=re.S).strip(), css[j + 1:k - 1])); i = k
    return out

def sirve(sel):
    s = sel.split('{')[0]
    if any(s == b or s.startswith(b + ' ') or s.startswith(b + ':') or s.startswith(b + '-') or s.startswith(b + '.') for b in BASE_REGLAS): return True
    return any(x in s for x in SEL)

def filtrar(css):
    r = []
    for sel, cuerpo in reglas(css):
        if sel.startswith('@media'):
            dentro = [f'{s} {{{c}}}' for s, c in reglas(cuerpo) if sirve(s)]
            if dentro: r.append(f'{sel} {{ ' + ' '.join(dentro) + ' }')
        elif sel.startswith('@keyframes'):
            r.append(f'{sel} {{{cuerpo}}}')
        elif sirve(sel):
            r.append(f'{sel} {{{cuerpo}}}')
    return '\n'.join(r)

def marco_css(index_html):
    css = re.search(r'<style>(.*?)</style>', index_html, re.S).group(1)
    css = filtrar(css).replace("url('assets/", "url('/assets/")
    return '/* Generado por herramientas/marco.py desde index.html: no editar a mano */\n' + css + '\n'

def absolutas(h):
    h = re.sub(r'href="#', 'href="/#', h)
    h = re.sub(r'(src|href)="(assets|blog)/', r'\1="/\2/', h)
    h = re.sub(r'\sdata-k="k\d+"', '', h)
    return h

def marco_html(index_html):
    cab = re.search(r'<header class="cabecera">.*?</header>', index_html, re.S).group(0)
    pie = re.search(r'<footer>.*?</footer>', index_html, re.S).group(0)
    wa = re.search(r'<a class="wa-flotante".*?</a>', index_html, re.S).group(0)
    modal = re.search(r'<div class="modal" id="modal".*?\n</div>', index_html, re.S).group(0)
    datos = re.search(r'<script type="application/json" id="cms-datos">.*?</script>', index_html, re.S).group(0)
    cab = absolutas(cab).replace('href="/#blog"', 'href="/blog/"')
    return {'cab': cab, 'pie': absolutas(pie), 'extra': absolutas(wa) + '\n' + absolutas(modal) + '\n' + datos}

if __name__ == '__main__':
    sitio = sys.argv[1] if len(sys.argv) > 1 else '.'
    h = open(os.path.join(sitio, 'index.html'), encoding='utf-8').read()
    os.makedirs(os.path.join(sitio, 'assets/css'), exist_ok=True)
    open(os.path.join(sitio, 'assets/css/marco.css'), 'w', encoding='utf-8').write(marco_css(h))
    print('marco.css listo')
