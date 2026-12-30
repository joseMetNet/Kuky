/* Encabezado y pie de Kuky fuera de la portada (blog): estado de las sedes y ventana de pedido */
(function () {
  var D = {}; try { D = JSON.parse(document.getElementById('cms-datos').textContent); } catch (e) {}
  function ahora() {
    var o = {};
    new Intl.DateTimeFormat('es-CO', { timeZone: 'America/Bogota', weekday: 'short', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' })
      .formatToParts(new Date()).forEach(function (p) { o[p.type] = p.value; });
    var dias = { dom: 0, lun: 1, mar: 2, 'mié': 3, jue: 4, vie: 5, 'sáb': 6 };
    return { dia: dias[(o.weekday || '').replace('.', '').toLowerCase()], min: (+o.hour % 24) * 60 + (+o.minute) };
  }
  var hhmm = function (m) { var h = Math.floor(m / 60), mm = m % 60, s = h >= 12 ? 'p. m.' : 'a. m.'; h = h % 12 || 12; return h + ':' + (mm < 10 ? '0' : '') + mm + ' ' + s; };
  var amin = function (x) { var p = String(x).split(':'); return (+p[0]) * 60 + (+p[1] || 0); };
  var rango = function (r) { return r && r[0] && r[1] ? [amin(r[0]), amin(r[1])] : null; };
  var H = {};
  Object.keys(D.horarios || {}).forEach(function (k) { var h = D.horarios[k]; H[k] = { nom: h.nom, sem: rango(h.sem), dom: rango(h.dom) }; });
  function proxima(k, t) {
    for (var i = 0; i < 8; i++) {
      var d = (t.dia + i) % 7, r = d === 0 ? H[k].dom : H[k].sem;
      if (!r) continue;
      if (i === 0 && t.min < r[0]) return 'abre a las ' + hhmm(r[0]);
      if (i > 0) return 'abre ' + (i === 1 ? 'mañana' : ['el domingo', 'el lunes', 'el martes', 'el miércoles', 'el jueves', 'el viernes', 'el sábado'][d]) + ' a las ' + hhmm(r[0]);
    }
    return '';
  }
  function estados() {
    var t = ahora();
    Object.keys(H).forEach(function (k) {
      var r = t.dia === 0 ? H[k].dom : H[k].sem, abierto = !!r && t.min >= r[0] && t.min < r[1];
      var pill = document.querySelector('[data-pill="' + k + '"]');
      if (pill) {
        pill.classList.toggle('cerrada', !abierto);
        pill.querySelector('span').textContent = innerWidth < 560
          ? (k === '23' ? 'La 23' : 'El Pasaje') + ' · ' + (abierto ? 'hasta ' + hhmm(r[1]) : 'Cerrada')
          : H[k].nom + ' · ' + (abierto ? 'Abierta hasta ' + hhmm(r[1]) : 'Cerrada · ' + proxima(k, t));
      }
      document.querySelectorAll('[data-sede-txt="' + k + '"]').forEach(function (el) {
        el.textContent = el.textContent.split(' · ')[0] + ' · ' + (abierto ? 'Abierta ahora' : 'Cerrada ahora');
      });
    });
  }
  estados(); setInterval(estados, 60000);
  var modal = document.getElementById('modal');
  document.addEventListener('click', function (e) {
    if (!modal) return;
    if (e.target.closest('[data-pedir]')) modal.classList.add('abierto');
    if (e.target === modal || e.target.closest('#cerrar')) modal.classList.remove('abierto');
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal) modal.classList.remove('abierto'); });
})();
