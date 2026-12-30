/* Blog Kuky: barra de lectura, índice activo y botones para compartir */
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
