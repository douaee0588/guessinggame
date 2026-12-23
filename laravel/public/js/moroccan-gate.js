/* SYNKRA — Grande porte / grande fenêtre marocaine entre deux services.
   Chargé sans "defer" dans <head> : il masque la page d'arrivée avant son premier affichage,
   puis ouvre les battants. Au clic sur un service, il ferme les battants avant de partir. */
(function () {
  'use strict';
  var KEY = 'synkra-gate';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var root = document.documentElement;
  var arriving = null;
  try { arriving = sessionStorage.getItem(KEY); sessionStorage.removeItem(KEY); } catch (e) { arriving = null; }
  if (arriving !== 'door' && arriving !== 'window') arriving = null;
  if (arriving && !reduce) {
    root.classList.add('mg-arriving');
    setTimeout(function () { root.classList.remove('mg-arriving'); }, 4000);
  }
  var ZELLIGE = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96'%3E%3Cg stroke='%23f4efe6' stroke-width='1.1' stroke-linejoin='round'%3E%3Crect width='96' height='96' fill='%23f4efe6'/%3E%3Cpolygon points='48.0,33.0 43.3,21.4 48.0,7.0 52.7,21.4' fill='%231f7a4d'/%3E%3Cpolygon points='53.7,34.1 53.8,21.6 63.7,10.1 62.6,25.3' fill='%231e4fa0'/%3E%3Cpolygon points='58.6,37.4 63.4,25.8 77.0,19.0 70.2,32.6' fill='%231f7a4d'/%3E%3Cpolygon points='61.9,42.3 70.7,33.4 85.9,32.3 74.4,42.2' fill='%231e4fa0'/%3E%3Cpolygon points='63.0,48.0 74.6,43.3 89.0,48.0 74.6,52.7' fill='%231f7a4d'/%3E%3Cpolygon points='61.9,53.7 74.4,53.8 85.9,63.7 70.7,62.6' fill='%231e4fa0'/%3E%3Cpolygon points='58.6,58.6 70.2,63.4 77.0,77.0 63.4,70.2' fill='%231f7a4d'/%3E%3Cpolygon points='53.7,61.9 62.6,70.7 63.7,85.9 53.8,74.4' fill='%231e4fa0'/%3E%3Cpolygon points='48.0,63.0 52.7,74.6 48.0,89.0 43.3,74.6' fill='%231f7a4d'/%3E%3Cpolygon points='42.3,61.9 42.2,74.4 32.3,85.9 33.4,70.7' fill='%231e4fa0'/%3E%3Cpolygon points='37.4,58.6 32.6,70.2 19.0,77.0 25.8,63.4' fill='%231f7a4d'/%3E%3Cpolygon points='34.1,53.7 25.3,62.6 10.1,63.7 21.6,53.8' fill='%231e4fa0'/%3E%3Cpolygon points='33.0,48.0 21.4,52.7 7.0,48.0 21.4,43.3' fill='%231f7a4d'/%3E%3Cpolygon points='34.1,42.3 21.6,42.2 10.1,32.3 25.3,33.4' fill='%231e4fa0'/%3E%3Cpolygon points='37.4,37.4 25.8,32.6 19.0,19.0 32.6,25.8' fill='%231f7a4d'/%3E%3Cpolygon points='42.3,34.1 33.4,25.3 32.3,10.1 42.2,21.6' fill='%231e4fa0'/%3E%3Cpolygon points='56.2,6.6 57.0,11.0 54.6,14.8 53.8,10.4' fill='%231b1b1b'/%3E%3Cpolygon points='71.4,12.9 70.4,17.3 66.8,19.9 67.8,15.5' fill='%231b1b1b'/%3E%3Cpolygon points='83.1,24.6 80.5,28.2 76.1,29.2 78.7,25.6' fill='%231b1b1b'/%3E%3Cpolygon points='89.4,39.8 85.6,42.2 81.2,41.4 85.0,39.0' fill='%231b1b1b'/%3E%3Cpolygon points='89.4,56.2 85.0,57.0 81.2,54.6 85.6,53.8' fill='%231b1b1b'/%3E%3Cpolygon points='83.1,71.4 78.7,70.4 76.1,66.8 80.5,67.8' fill='%231b1b1b'/%3E%3Cpolygon points='71.4,83.1 67.8,80.5 66.8,76.1 70.4,78.7' fill='%231b1b1b'/%3E%3Cpolygon points='56.2,89.4 53.8,85.6 54.6,81.2 57.0,85.0' fill='%231b1b1b'/%3E%3Cpolygon points='39.8,89.4 39.0,85.0 41.4,81.2 42.2,85.6' fill='%231b1b1b'/%3E%3Cpolygon points='24.6,83.1 25.6,78.7 29.2,76.1 28.2,80.5' fill='%231b1b1b'/%3E%3Cpolygon points='12.9,71.4 15.5,67.8 19.9,66.8 17.3,70.4' fill='%231b1b1b'/%3E%3Cpolygon points='6.6,56.2 10.4,53.8 14.8,54.6 11.0,57.0' fill='%231b1b1b'/%3E%3Cpolygon points='6.6,39.8 11.0,39.0 14.8,41.4 10.4,42.2' fill='%231b1b1b'/%3E%3Cpolygon points='12.9,24.6 17.3,25.6 19.9,29.2 15.5,28.2' fill='%231b1b1b'/%3E%3Cpolygon points='24.6,12.9 28.2,15.5 29.2,19.9 25.6,17.3' fill='%231b1b1b'/%3E%3Cpolygon points='39.8,6.6 42.2,10.4 41.4,14.8 39.0,11.0' fill='%231b1b1b'/%3E%3Cpolygon points='48.0,33.0 51.1,40.6 58.6,37.4 55.4,44.9 63.0,48.0 55.4,51.1 58.6,58.6 51.1,55.4 48.0,63.0 44.9,55.4 37.4,58.6 40.6,51.1 33.0,48.0 40.6,44.9 37.4,37.4 44.9,40.6' fill='%23e8ac33'/%3E%3Cpolygon points='50.7,41.5 50.5,45.5 54.5,45.3 51.6,48.0 54.5,50.7 50.5,50.5 50.7,54.5 48.0,51.6 45.3,54.5 45.5,50.5 41.5,50.7 44.4,48.0 41.5,45.3 45.5,45.5 45.3,41.5 48.0,44.4' fill='%231b1b1b'/%3E%3Cpolygon points='0.0,-21.0 4.2,-10.2 14.8,-14.8 10.2,-4.2 21.0,-0.0 10.2,4.2 14.8,14.8 4.2,10.2 0.0,21.0 -4.2,10.2 -14.8,14.8 -10.2,4.2 -21.0,0.0 -10.2,-4.2 -14.8,-14.8 -4.2,-10.2' fill='%238a4b22'/%3E%3Cpolygon points='3.4,-8.3 3.3,-3.3 8.3,-3.4 4.6,-0.0 8.3,3.4 3.3,3.3 3.4,8.3 0.0,4.6 -3.4,8.3 -3.3,3.3 -8.3,3.4 -4.6,0.0 -8.3,-3.4 -3.3,-3.3 -3.4,-8.3 -0.0,-4.6' fill='%23e8ac33'/%3E%3Cpolygon points='96.0,-21.0 100.2,-10.2 110.8,-14.8 106.2,-4.2 117.0,-0.0 106.2,4.2 110.8,14.8 100.2,10.2 96.0,21.0 91.8,10.2 81.2,14.8 85.8,4.2 75.0,0.0 85.8,-4.2 81.2,-14.8 91.8,-10.2' fill='%238a4b22'/%3E%3Cpolygon points='99.4,-8.3 99.3,-3.3 104.3,-3.4 100.6,-0.0 104.3,3.4 99.3,3.3 99.4,8.3 96.0,4.6 92.6,8.3 92.7,3.3 87.7,3.4 91.4,0.0 87.7,-3.4 92.7,-3.3 92.6,-8.3 96.0,-4.6' fill='%23e8ac33'/%3E%3Cpolygon points='0.0,75.0 4.2,85.8 14.8,81.2 10.2,91.8 21.0,96.0 10.2,100.2 14.8,110.8 4.2,106.2 0.0,117.0 -4.2,106.2 -14.8,110.8 -10.2,100.2 -21.0,96.0 -10.2,91.8 -14.8,81.2 -4.2,85.8' fill='%238a4b22'/%3E%3Cpolygon points='3.4,87.7 3.3,92.7 8.3,92.6 4.6,96.0 8.3,99.4 3.3,99.3 3.4,104.3 0.0,100.6 -3.4,104.3 -3.3,99.3 -8.3,99.4 -4.6,96.0 -8.3,92.6 -3.3,92.7 -3.4,87.7 -0.0,91.4' fill='%23e8ac33'/%3E%3Cpolygon points='96.0,75.0 100.2,85.8 110.8,81.2 106.2,91.8 117.0,96.0 106.2,100.2 110.8,110.8 100.2,106.2 96.0,117.0 91.8,106.2 81.2,110.8 85.8,100.2 75.0,96.0 85.8,91.8 81.2,81.2 91.8,85.8' fill='%238a4b22'/%3E%3Cpolygon points='99.4,87.7 99.3,92.7 104.3,92.6 100.6,96.0 104.3,99.4 99.3,99.3 99.4,104.3 96.0,100.6 92.6,104.3 92.7,99.3 87.7,99.4 91.4,96.0 87.7,92.6 92.7,92.7 92.6,87.7 96.0,91.4' fill='%23e8ac33'/%3E%3Cpolygon points='48.0,-9.0 49.8,-4.4 54.4,-6.4 52.4,-1.8 57.0,-0.0 52.4,1.8 54.4,6.4 49.8,4.4 48.0,9.0 46.2,4.4 41.6,6.4 43.6,1.8 39.0,0.0 43.6,-1.8 41.6,-6.4 46.2,-4.4' fill='%23c8932f'/%3E%3Ccircle cx='48' cy='0' r='2.2' fill='%231b1b1b'/%3E%3Cpolygon points='0.0,39.0 1.8,43.6 6.4,41.6 4.4,46.2 9.0,48.0 4.4,49.8 6.4,54.4 1.8,52.4 0.0,57.0 -1.8,52.4 -6.4,54.4 -4.4,49.8 -9.0,48.0 -4.4,46.2 -6.4,41.6 -1.8,43.6' fill='%23c8932f'/%3E%3Ccircle cx='0' cy='48' r='2.2' fill='%231b1b1b'/%3E%3Cpolygon points='96.0,39.0 97.8,43.6 102.4,41.6 100.4,46.2 105.0,48.0 100.4,49.8 102.4,54.4 97.8,52.4 96.0,57.0 94.2,52.4 89.6,54.4 91.6,49.8 87.0,48.0 91.6,46.2 89.6,41.6 94.2,43.6' fill='%23c8932f'/%3E%3Ccircle cx='96' cy='48' r='2.2' fill='%231b1b1b'/%3E%3Cpolygon points='48.0,87.0 49.8,91.6 54.4,89.6 52.4,94.2 57.0,96.0 52.4,97.8 54.4,102.4 49.8,100.4 48.0,105.0 46.2,100.4 41.6,102.4 43.6,97.8 39.0,96.0 43.6,94.2 41.6,89.6 46.2,91.6' fill='%23c8932f'/%3E%3Ccircle cx='48' cy='96' r='2.2' fill='%231b1b1b'/%3E%3C/g%3E%3C/svg%3E";
  var SVGNS = 'http://www.w3.org/2000/svg';

  function el(name, attrs, ns) {
    var node = ns ? document.createElementNS(SVGNS, name) : document.createElement(name);
    for (var key in attrs) if (Object.prototype.hasOwnProperty.call(attrs, key)) node.setAttribute(key, attrs[key]);
    return node;
  }

  function archPath(w, h) {
    var ow = Math.min(w * (w < 700 ? 0.86 : 0.62), h * 0.95);
    var L = (w - ow) / 2, R = L + ow, cx = w / 2, top = h * 0.07, spring = top + ow * 0.55, i = ow * 0.05;
    return 'M' + (L + i) + ' ' + h + ' V' + spring +
      ' C' + (L - ow * 0.06) + ' ' + (spring - ow * 0.3) + ' ' + (L + ow * 0.1) + ' ' + (top + ow * 0.02) + ' ' + cx + ' ' + top +
      ' C' + (R - ow * 0.1) + ' ' + (top + ow * 0.02) + ' ' + (R + ow * 0.06) + ' ' + (spring - ow * 0.3) + ' ' + (R - i) + ' ' + spring +
      ' V' + h + ' Z';
  }

  function build(type, open) {
    var w = window.innerWidth, h = window.innerHeight, arch = archPath(w, h);
    var gate = el('div', { 'class': 'mg' + (open ? ' is-open' : ''), 'data-type': type, 'aria-hidden': 'true' });
    var leaves = el('div', { 'class': 'mg-leaves' });
    var left = el('div', { 'class': 'mg-leaf mg-leaf-l' });
    var right = el('div', { 'class': 'mg-leaf mg-leaf-r' });
    right.appendChild(el('span', { 'class': 'mg-knocker' }));
    leaves.appendChild(left); leaves.appendChild(right); gate.appendChild(leaves);

    var svg = el('svg', { 'class': 'mg-frame', viewBox: '0 0 ' + w + ' ' + h, preserveAspectRatio: 'none' }, true);
    var defs = el('defs', {}, true);
    var pattern = el('pattern', { id: 'mg-zellige', width: '96', height: '96', patternUnits: 'userSpaceOnUse' }, true);
    pattern.appendChild(el('image', { href: ZELLIGE, width: '96', height: '96' }, true));
    var clip = el('clipPath', { id: 'mg-clip' }, true);
    clip.appendChild(el('path', { d: 'M0 0 H' + w + ' V' + h + ' H0 Z ' + arch, 'clip-rule': 'evenodd' }, true));
    defs.appendChild(pattern); defs.appendChild(clip); svg.appendChild(defs);
    svg.appendChild(el('path', { 'class': 'mg-wall', d: 'M0 0 H' + w + ' V' + h + ' H0 Z ' + arch, 'fill-rule': 'evenodd' }, true));
    svg.appendChild(el('rect', { x: '0', y: String(h * 0.8), width: String(w), height: String(h * 0.2), fill: 'url(#mg-zellige)', 'clip-path': 'url(#mg-clip)' }, true));
    svg.appendChild(el('rect', { x: '0', y: '0', width: String(w), height: String(h * 0.05), fill: 'url(#mg-zellige)', 'clip-path': 'url(#mg-clip)' }, true));
    svg.appendChild(el('path', { 'class': 'mg-trim', d: arch }, true));
    svg.appendChild(el('path', { 'class': 'mg-trim2', d: arch, transform: 'translate(' + (w / 2) + ' ' + h + ') scale(1.03) translate(' + (-w / 2) + ' ' + (-h) + ')' }, true));
    gate.appendChild(svg);

    var medal = el('svg', { 'class': 'mg-medal', viewBox: '0 0 100 100' }, true);
    medal.appendChild(el('polygon', { points: '50.0,4.0 59.2,27.8 82.5,17.5 72.2,40.8 96.0,50.0 72.2,59.2 82.5,82.5 59.2,72.2 50.0,96.0 40.8,72.2 17.5,82.5 27.8,59.2 4.0,50.0 27.8,40.8 17.5,17.5 40.8,27.8' }, true));
    medal.appendChild(el('circle', { cx: '50', cy: '50', r: '12' }, true));
    gate.appendChild(medal);
    return gate;
  }

  function arrive(type) {
    var gate = build(type, false);
    document.body.appendChild(gate);
    root.classList.remove('mg-arriving');
    setTimeout(function () {
      gate.classList.add('is-open');
      setTimeout(function () { gate.classList.add('is-through'); }, 520);
      setTimeout(function () { if (gate.parentNode) gate.parentNode.removeChild(gate); }, 1700);
    }, 260);
  }

  /* « /vehicules/search » → « vehicules » ; '' si la page n'est pas un service. */
  function service(path) { var m = path.match(/\/(services|vehicules|cuisine|chef|location|activites|rendez-vous|coworking)(?:\/[^/]*)?\/?$/); return m ? m[1] : ''; }
  function isService(url) {
    return url.origin === window.location.origin && service(url.pathname) !== '' &&
      service(url.pathname) !== service(window.location.pathname);
  }
  function typeFor() { return 'door'; }

  document.addEventListener('click', function (event) {
    if (reduce || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest ? event.target.closest('a[href]') : null;
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    var url;
    try { url = new URL(link.href, window.location.href); } catch (e) { return; }
    if (!isService(url)) return;
    event.preventDefault();
    var type = typeFor(url);
    var gate = build(type, true);
    document.body.appendChild(gate);
    void gate.offsetWidth;
    gate.classList.remove('is-open');
    try { sessionStorage.setItem(KEY, type); } catch (e) { /* la transition d'arrivée sera simplement absente */ }
    setTimeout(function () { window.location.href = url.href; }, 950);
  });

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    root.classList.remove('mg-arriving');
    var gates = document.querySelectorAll('.mg');
    for (var i = 0; i < gates.length; i++) gates[i].parentNode.removeChild(gates[i]);
  });

  if (arriving && !reduce) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { arrive(arriving); });
    else arrive(arriving);
  }
})();
