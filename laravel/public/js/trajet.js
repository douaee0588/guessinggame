/*
 * Trajet du chauffeur sur une vraie carte.
 * Fond : OpenStreetMap. Adresses : Nominatim (une recherche par adresse validée, jamais à chaque lettre). Route : OSRM.
 * Si un de ces services ne répond pas, les repères et une ligne directe restent affichés et la réservation fonctionne.
 */
(() => {
  const LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  const tr = (fr, en, ar) => (LANG === 'en' ? en : LANG === 'ar' ? ar : fr);
  const point = (text) => { const m = /^(-?[\d.]+),(-?[\d.]+)$/.exec(text || ''); return m ? L.latLng(+m[1], +m[2]) : null; };
  const pin = (letter) => L.divIcon({ className: `trip-pin trip-pin-${letter.toLowerCase()}`, html: letter, iconSize: [30, 30] });
  const fetchJson = async (url) => { const r = await fetch(url, { signal: AbortSignal.timeout(10000) }); if (!r.ok) throw new Error(String(r.status)); return r.json(); };

  const start = (box) => {
    const edit = box.dataset.trip === 'edit';
    const info = box.querySelector('.trip-info');
    const map = L.map(box.querySelector('.trip-map'), { scrollWheelZoom: false }).setView([31.8, -7.1], 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
    const form = box.closest('form');
    const ends = ['from', 'to'].map((side, i) => ({
      letter: 'AB'[i], marker: null, turn: 0,
      hidden: edit ? form.elements[`trip_${side}`] : null,
      text: edit ? form.elements[['pickup_address', 'destination'][i]] : null,
      initial: edit ? form.elements[`trip_${side}`].value : box.dataset[side],
    }));
    let line = null; let turn = 0;

    const draw = async () => {
      const mine = ++turn;
      if (line) { line.remove(); line = null; }
      const [a, b] = ends.map((e) => e.marker && e.marker.getLatLng());
      if (!a || !b) { if (a || b) map.setView(a || b, 13); info.textContent = ''; return; }
      const show = (layer) => { line = layer.addTo(map); map.fitBounds(line.getBounds().extend(a).extend(b), { padding: [30, 30] }); };
      try {
        const data = await fetchJson(`https://router.project-osrm.org/route/v1/driving/${a.lng},${a.lat};${b.lng},${b.lat}?overview=full&geometries=geojson`);
        if (mine !== turn) return;
        const route = data.routes[0]; const minutes = Math.round(route.duration / 60);
        show(L.geoJSON(route.geometry, { style: { color: '#1f5fbf', weight: 5 } }));
        info.textContent = `${tr('Trajet', 'Trip', 'المسافة')} : ${(route.distance / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} km, ${tr('environ', 'about', 'حوالي')} ${minutes >= 60 ? `${Math.floor(minutes / 60)} h ${String(minutes % 60).padStart(2, '0')}` : `${minutes} min`} sans embouteillage.`;
      } catch (e) {
        if (mine !== turn) return;
        show(L.polyline([a, b], { color: '#1f5fbf', weight: 4, dashArray: '8 8' }));
        info.textContent = `${tr('Route indisponible pour le moment. Distance directe', 'Route unavailable for now. Direct distance', 'الطريق غير متاح حاليا. المسافة المباشرة')} : ${(a.distanceTo(b) / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} km.`;
      }
    };
    const place = (end, at) => {
      if (end.marker) end.marker.remove();
      end.marker = at ? L.marker(at, { icon: pin(end.letter), draggable: edit, title: end.letter === 'A' ? tr('Départ', 'Pick-up', 'الانطلاق') : tr('Arrivée', 'Drop-off', 'الوصول') }).addTo(map) : null;
      if (end.marker && edit) end.marker.on('dragend', () => { end.turn++; end.hidden.value = coords(end.marker.getLatLng()); describe(end); draw(); });
      if (edit) end.hidden.value = at ? coords(at) : '';
      draw();
    };
    const coords = (p) => `${p.lat.toFixed(6)},${p.lng.toFixed(6)}`;
    /* Adresse d'un point touché ou déplacé. */
    const describe = async (end) => {
      const mine = ++end.turn; const at = end.marker.getLatLng();
      end.text.value = `${tr('Point sur la carte', 'Point on the map', 'نقطة على الخريطة')} (${at.lat.toFixed(5)}, ${at.lng.toFixed(5)})`;
      try {
        const data = await fetchJson(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=${LANG}&lat=${at.lat}&lon=${at.lng}`);
        if (mine === end.turn && data.display_name) end.text.value = data.display_name.slice(0, 200);
      } catch (e) { /* les coordonnées suffisent */ }
    };
    const search = async (end) => {
      const mine = ++end.turn; const words = end.text.value.trim();
      place(end, null);
      if (words.length < 3) return;
      const known = JSON.parse(box.dataset.places).find(([name]) => name.toLowerCase() === words.toLowerCase());
      if (known) { place(end, L.latLng(known[1], known[2])); return; }
      info.textContent = tr('Recherche de l’adresse…', 'Looking up the address…', 'جاري البحث عن العنوان…');
      try {
        const [found] = await fetchJson(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=ma&accept-language=${LANG}&q=${encodeURIComponent(words)}`);
        if (mine !== end.turn) return;
        if (found) { place(end, L.latLng(+found.lat, +found.lon)); return; }
      } catch (e) { if (mine !== end.turn) return; }
      info.textContent = end.letter === 'A' ? tr('Adresse de départ introuvable : touchez la carte pour la placer.', 'Pick-up address not found: tap the map to place it.', 'لم يتم العثور على عنوان الانطلاق: المس الخريطة لتحديده.')
        : tr('Adresse d’arrivée introuvable : touchez la carte pour la placer.', 'Drop-off address not found: tap the map to place it.', 'لم يتم العثور على عنوان الوصول: المس الخريطة لتحديده.');
    };

    ends.forEach((end) => { if (point(end.initial)) place(end, point(end.initial)); });
    if (!edit) return;
    ends.forEach((end) => end.text.addEventListener('change', () => search(end)));
    map.on('click', (e) => { const end = ends.find((x) => !x.marker) || ends[1]; place(end, e.latlng); describe(end); });
  };

  document.querySelectorAll('[data-trip]').forEach((box) => {
    if (box.tagName !== 'DETAILS') { start(box); return; }
    box.addEventListener('toggle', () => { if (box.open) start(box); }, { once: true });
  });
})();
