/*
 * SYNKRA — tour à 360° d'une voiture de location, en vraies photos (rien de dessiné).
 *
 * <div data-car-spin data-frames='["…/01.jpg", "…/02.jpg", …]'><img src="…/01.jpg" alt=""></div>
 *   Les photos sont prises en tournant autour de la voiture, dans l'ordre. Faire glisser (souris ou doigt)
 *   change de photo : la voiture tourne. Flèches gauche et droite au clavier. Zoom : molette, deux doigts,
 *   boutons + et −.
 *   À l'ouverture, animation d'entrée : la voiture fait un tour complet puis s'arrête.
 *
 * Onglets [data-car-view="ext" | "int"] : « Entrer dans la voiture » zoome dans l'extérieur puis ouvre
 * l'intérieur à 360° (photo équirectangulaire, js/synkra-3d.js).
 */
(function () {
  'use strict';
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initSpin(host) {
    if (host.dataset.ready) return;
    host.dataset.ready = '1';
    var frames;
    try { frames = JSON.parse(host.dataset.frames || '[]'); } catch (e) { frames = []; }
    var img = host.querySelector('img');
    if (!img || frames.length < 2) return;
    var n = frames.length, index = 0, zoom = 1, loaded = 0, intro = null;

    // Préchargement : le tour ne démarre que lorsque toutes les photos sont prêtes.
    host.classList.add('is-loading');
    var cache = frames.map(function (src) {
      var im = new Image();
      im.onload = im.onerror = function () {
        loaded++;
        host.style.setProperty('--loaded', Math.round(loaded / n * 100) + '%');
        if (loaded === n) { host.classList.remove('is-loading'); playIntro(); }
      };
      im.src = src;
      return im;
    });

    function show(i) {
      index = ((Math.round(i) % n) + n) % n;
      img.src = cache[index].src;
    }
    function stopIntro() { if (intro) { cancelAnimationFrame(intro); intro = null; } }

    // Animation d'entrée : un tour complet, qui ralentit à la fin.
    function playIntro() {
      if (reduceMotion) return;
      var start = null, duration = 2600;
      function step(t) {
        if (start === null) start = t;
        var p = Math.min(1, (t - start) / duration);
        show((1 - Math.pow(1 - p, 3)) * n);
        intro = p < 1 ? requestAnimationFrame(step) : null;
      }
      intro = requestAnimationFrame(step);
    }

    function setZoom(z) {
      zoom = Math.min(2.5, Math.max(1, z));
      img.style.transform = 'scale(' + zoom + ')';
      host.classList.toggle('is-zoomed', zoom > 1.01);
    }

    // Glisser : toute la largeur = un tour complet.
    var drag = null, pointers = {}, pinch = null;
    host.addEventListener('pointerdown', function (e) {
      stopIntro();
      pointers[e.pointerId] = e;
      host.setPointerCapture(e.pointerId);
      var ids = Object.keys(pointers);
      if (ids.length === 2) {
        var a = pointers[ids[0]], b = pointers[ids[1]];
        pinch = { d: Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY), z: zoom };
        drag = null;
      } else drag = { x: e.clientX, i: index };
    });
    host.addEventListener('pointermove', function (e) {
      if (!pointers[e.pointerId]) return;
      pointers[e.pointerId] = e;
      var ids = Object.keys(pointers);
      if (pinch && ids.length === 2) {
        var a = pointers[ids[0]], b = pointers[ids[1]];
        setZoom(pinch.z * Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY) / Math.max(pinch.d, 1));
      } else if (drag) {
        var perFrame = Math.max(4, host.clientWidth / n);
        show(drag.i - (e.clientX - drag.x) / perFrame);
      }
    });
    function release(e) { delete pointers[e.pointerId]; pinch = null; drag = null; }
    host.addEventListener('pointerup', release);
    host.addEventListener('pointercancel', release);
    host.addEventListener('wheel', function (e) { e.preventDefault(); stopIntro(); setZoom(zoom - e.deltaY * 0.0015); }, { passive: false });
    host.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { stopIntro(); show(index - 1); e.preventDefault(); }
      else if (e.key === 'ArrowRight') { stopIntro(); show(index + 1); e.preventDefault(); }
      else if (e.key === '+' || e.key === '=') setZoom(zoom + 0.25);
      else if (e.key === '-') setZoom(zoom - 0.25);
    });
    if (window.SynkraZoomButtons) {
      var buttons = window.SynkraZoomButtons(function (dir) { stopIntro(); setZoom(zoom + dir * 0.35); });
      buttons.addEventListener('pointerdown', function (e) { e.stopPropagation(); });
      host.appendChild(buttons);
    }
  }

  /** Passe de l'extérieur à l'intérieur (et inversement), avec l'animation « on entre dans la voiture ». */
  function switchView(root, view) {
    var panes = root.querySelectorAll('[data-car-pane]');
    var target = root.querySelector('[data-car-pane="' + view + '"]');
    if (!target || !target.hidden) return;
    var current = Array.prototype.filter.call(panes, function (p) { return !p.hidden; })[0];
    root.querySelectorAll('[data-car-view]').forEach(function (b) {
      var on = b.getAttribute('data-car-view') === view;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.classList.toggle('module-button-light', !on);
    });
    function reveal() {
      if (current) { current.hidden = true; current.classList.remove('is-leaving'); }
      target.hidden = false;
      target.classList.add('is-arriving');
      target.querySelectorAll('[data-car-spin]').forEach(initSpin);
      target.querySelectorAll('[data-car3d], [data-panorama]').forEach(function (el) { if (window.SynkraViewerShow) window.SynkraViewerShow(el); });
      setTimeout(function () { target.classList.remove('is-arriving'); }, 700);
    }
    if (current && !reduceMotion) {
      current.classList.add(view === 'int' ? 'is-leaving' : 'is-leaving-out');
      setTimeout(function () { current.classList.remove('is-leaving-out'); reveal(); }, 550);
    } else reveal();
  }

  function initVisible(scope) {
    scope.querySelectorAll('[data-car-spin]').forEach(function (el) { if (!el.closest('[hidden]')) initSpin(el); });
  }

  function boot() {
    // Vues dans la page : créées quand elles deviennent visibles.
    var inline = document.querySelectorAll('[data-car-spin]:not(dialog [data-car-spin])');
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); initSpin(e.target); } });
      }, { rootMargin: '200px' });
      inline.forEach(function (el) { io.observe(el); });
    } else inline.forEach(initSpin);

    document.addEventListener('click', function (e) {
      var opener = e.target.closest('[data-open-3d]');
      if (opener) {
        var dialog = document.getElementById(opener.getAttribute('data-open-3d'));
        if (dialog) setTimeout(function () { initVisible(dialog); }, 0);
        return;
      }
      var tab = e.target.closest('[data-car-view]');
      if (tab) switchView(tab.closest('[data-car-view-root]'), tab.getAttribute('data-car-view'));
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
