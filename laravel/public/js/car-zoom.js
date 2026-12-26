/*
 * SYNKRA — vue agrandie des véhicules : un clic sur la photo l'ouvre en grand.
 * Glisser ou bouger la souris incline la photo en perspective ; molette, deux doigts ou boutons pour zoomer.
 * C'est une photo mise en relief, pas un modèle 3D : on ne voit que le côté photographié.
 */
(() => {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const make = (tag, props = {}, ...kids) => { const el = Object.assign(document.createElement(tag), props); el.append(...kids); return el; };
  let dialog, stage, img, title, zoom = 1, x = 0, y = 0, rx = 0, ry = 0;

  const draw = () => { img.style.transform = `translate(${x}px, ${y}px) rotateX(${rx}deg) rotateY(${ry}deg) scale(${zoom})`; };
  const setZoom = (value) => {
    zoom = Math.min(4, Math.max(1, value));
    const mx = stage.clientWidth * (zoom - 1) / 2, my = stage.clientHeight * (zoom - 1) / 2;
    x = Math.min(mx, Math.max(-mx, x)); y = Math.min(my, Math.max(-my, y));
    if (zoom > 1.05) rx = ry = 0;
    draw();
  };
  const reset = () => { x = y = rx = ry = 0; setZoom(1); };

  function build() {
    img = make('img', { alt: '', draggable: false });
    stage = make('div', { className: 'car-show-stage' }, img);
    title = make('strong');
    const button = (text, label, action) => { const b = make('button', { type: 'button', textContent: text }); b.setAttribute('aria-label', label); b.addEventListener('click', action); return b; };
    dialog = make('dialog', { className: 'car-show' },
      make('header', {}, title, button(L('Fermer', 'Close', 'إغلاق'), L('Fermer la vue agrandie', 'Close the large view', 'إغلاق العرض المكبر'), () => dialog.close())),
      stage,
      make('footer', {}, make('p', { textContent: L('Bougez pour incliner la photo, zoomez puis glissez pour voir les détails.', 'Move to tilt the photo, zoom then drag to see the details.', 'حرّك لإمالة الصورة، ثم كبّر واسحب لرؤية التفاصيل.') }),
        make('div', {}, button('−', L('Dézoomer', 'Zoom out', 'تصغير'), () => setZoom(zoom - .5)), button('+', L('Zoomer', 'Zoom in', 'تكبير'), () => setZoom(zoom + .5)), button(L('Recentrer', 'Recentre', 'إعادة التوسيط'), L('Recentrer la photo', 'Recentre the photo', 'إعادة توسيط الصورة'), reset))));
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('keydown', (e) => { if (e.key === '+' || e.key === '=') setZoom(zoom + .5); else if (e.key === '-') setZoom(zoom - .5); });
    stage.addEventListener('wheel', (e) => { e.preventDefault(); setZoom(zoom - e.deltaY * .002); }, { passive: false });

    const pointers = new Map(); let gap = 0, startZoom = 1;
    const spread = () => { const [a, b] = [...pointers.values()]; return Math.hypot(a.x - b.x, a.y - b.y); };
    stage.addEventListener('pointerdown', (e) => { stage.setPointerCapture(e.pointerId); pointers.set(e.pointerId, { x: e.clientX, y: e.clientY }); if (pointers.size === 2) { gap = spread(); startZoom = zoom; } });
    stage.addEventListener('pointermove', (e) => {
      const last = pointers.get(e.pointerId);
      if (last) pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      if (pointers.size === 2) { setZoom(startZoom * spread() / Math.max(gap, 1)); return; }
      if (zoom > 1.05) { if (last) { x += e.clientX - last.x; y += e.clientY - last.y; setZoom(zoom); } return; }
      if (calm) return;
      const box = stage.getBoundingClientRect();
      ry = ((e.clientX - box.left) / box.width - .5) * 34; rx = -((e.clientY - box.top) / box.height - .5) * 14;
      draw();
    });
    const release = (e) => pointers.delete(e.pointerId);
    stage.addEventListener('pointerup', release); stage.addEventListener('pointercancel', release);
    stage.addEventListener('pointerleave', () => { if (zoom <= 1.05) { rx = ry = 0; draw(); } });
    document.body.append(dialog);
  }

  document.querySelectorAll('img[data-large]').forEach((photo) => {
    let frame = photo.closest('.car-photo-art, .module-bike-art');
    if (!frame) { frame = make('div', { className: 'car-frame' }); photo.replaceWith(frame); frame.append(photo); }
    const open = make('button', { type: 'button', className: 'car-zoom' }, make('span', { textContent: L('Agrandir', 'Enlarge', 'تكبير') }));
    open.setAttribute('aria-label', L('Agrandir : ', 'Enlarge: ', 'تكبير: ') + photo.alt);
    open.addEventListener('click', () => { if (!dialog) build(); img.src = photo.dataset.large; img.alt = photo.alt; title.textContent = photo.alt; dialog.showModal(); reset(); });
    frame.append(open);
  });
})();
