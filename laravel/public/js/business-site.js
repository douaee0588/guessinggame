/* SYNKRA — site d'entreprise : animations, filtres, tiroir de réservation et aperçu en direct du studio. */
(() => {
  'use strict';
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  const body = document.body;
  const dataNode = document.getElementById('site-data');
  let data = {};
  try { data = JSON.parse(dataNode ? dataNode.textContent : '{}'); } catch (e) { data = {}; }
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Titre : chaque mot glisse à son tour.
  const splitTitle = (node) => {
    const text = node.textContent.trim();
    node.textContent = '';
    text.split(/\s+/).forEach((word, i) => {
      const outer = document.createElement('span'); outer.className = 'word';
      const inner = document.createElement('span'); inner.textContent = word; outer.style.setProperty('--w', i);
      outer.appendChild(inner); node.appendChild(outer); node.appendChild(document.createTextNode(' '));
    });
    node.setAttribute('aria-label', text);
  };
  document.querySelectorAll('[data-split]').forEach(splitTitle);

  // Apparition au défilement.
  const reveal = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
    }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveal.forEach((node) => observer.observe(node));
  } else reveal.forEach((node) => node.classList.add('is-visible'));

  // En-tête qui se solidifie au défilement + léger parallaxe du hero.
  const header = document.querySelector('[data-site-header]');
  const heroImage = document.querySelector('[data-bind-hero]');
  const onScroll = () => {
    const y = window.scrollY;
    if (header) header.classList.toggle('is-scrolled', y > 40);
    if (heroImage && !reduceMotion && y < window.innerHeight) heroImage.style.translate = '0 ' + (y * 0.18).toFixed(1) + 'px';
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Jour d'aujourd'hui dans les horaires.
  const isoDay = ((new Date().getDay() + 6) % 7) + 1;
  document.querySelectorAll('[data-weekday="' + isoDay + '"]').forEach((row) => row.classList.add('is-today'));

  // Filtres par type et par ville.
  document.querySelectorAll('[data-filter]').forEach((chip) => chip.addEventListener('click', () => {
    const value = chip.dataset.filter;
    document.querySelectorAll('[data-filter]').forEach((c) => { const on = c === chip; c.classList.toggle('is-active', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    document.querySelectorAll('[data-card]').forEach((card) => {
      let show = value === 'all';
      if (value.startsWith('type:')) show = card.dataset.type === value.slice(5);
      if (value.startsWith('city:')) show = card.dataset.city === value.slice(5);
      card.classList.toggle('is-hidden', !show);
    });
  }));

  // ------------------------------------------------------------------
  // Tiroir de réservation
  // ------------------------------------------------------------------
  const drawer = document.querySelector('[data-drawer]');
  const form = document.querySelector('[data-booking-form]');
  const resources = Array.isArray(data.resources) ? data.resources : [];
  let current = null;
  let idempotencyKey = '';
  let lastFocus = null;
  const pad = (n) => String(n).padStart(2, '0');
  const toMinutes = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };
  const fromMinutes = (m) => pad(Math.floor(m / 60)) + ':' + pad(m % 60);
  const money = (amount, currency) => {
    const value = Number(amount);
    return (Number.isInteger(value) ? value.toLocaleString('en-US') : value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })).replace(/,/g, ' ') + ' ' + currency;
  };
  const newKey = () => (window.crypto && crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
  const hoursFor = (dateValue) => {
    if (!dateValue) return null;
    const d = new Date(dateValue + 'T12:00:00');
    const weekday = ((d.getDay() + 6) % 7) + 1;
    return (data.hours || []).find((h) => h.weekday === weekday) || null;
  };

  const fillTimes = () => {
    if (!form || !current) return;
    const time = form.elements.start_time;
    const note = form.querySelector('[data-hours-note]');
    time.innerHTML = '';
    const hours = hoursFor(form.elements.date.value);
    if (!hours || hours.closed || !hours.opens || !hours.closes) {
      note.textContent = form.elements.date.value ? L('Fermé ce jour-là, choisissez une autre date.', 'Closed on this day, choose another date.', 'مغلق في هذا اليوم، اختر تاريخا آخر.') : '';
      const option = new Option('—', ''); option.disabled = true; time.appendChild(option);
    } else {
      note.textContent = L('Ouvert ', 'Open ', 'مفتوح ') + hours.opens + ' – ' + hours.closes;
      for (let m = toMinutes(hours.opens); m + 60 <= toMinutes(hours.closes); m += 30) time.appendChild(new Option(fromMinutes(m), fromMinutes(m)));
    }
    fillDurations();
  };
  const fillDurations = () => {
    if (!form || !current) return;
    const select = form.elements.duration_units;
    const previous = Number(select.value) || 1;
    select.innerHTML = '';
    let max = 30;
    if (current.pricing_unit === 'hour') {
      const hours = hoursFor(form.elements.date.value);
      const start = form.elements.start_time.value;
      max = hours && start && hours.closes ? Math.min(12, Math.floor((toMinutes(hours.closes) - toMinutes(start)) / 60)) : 1;
    }
    for (let i = 1; i <= Math.max(1, max); i++) select.appendChild(new Option(i + (current.pricing_unit === 'day' ? (i === 1 ? ' day' : ' days') : (i === 1 ? ' hour' : ' hours')), String(i)));
    select.value = String(Math.min(previous, Math.max(1, max)));
    updateTotal();
  };
  const updateTotal = () => {
    if (!form || !current) return;
    const units = Number(form.elements.duration_units.value) || 1;
    form.querySelector('[data-total]').textContent = money(Number(current.price) * units, current.currency);
  };
  const showMessage = (text) => {
    const box = form.querySelector('[data-booking-message]');
    box.textContent = text; box.hidden = !text;
  };
  const openDrawer = (publicId) => {
    current = resources.find((r) => r.public_id === publicId);
    if (!drawer || !current) return;
    lastFocus = document.activeElement;
    drawer.querySelector('[data-drawer-name]').textContent = current.name;
    drawer.querySelector('[data-drawer-type]').textContent = current.type === 'meeting' ? L('Salle de réunion', 'Meeting room', 'قاعة اجتماعات') : 'Coworking';
    drawer.querySelector('[data-drawer-meta]').textContent = [current.city, current.capacity ? current.capacity + L(' places', ' seats', ' مقعد') : L('Places libres', 'Open seating', 'مقاعد حرة'),
      money(current.price, current.currency) + ' / ' + current.pricing_unit].filter(Boolean).join(' · ');
    if (form) {
      form.hidden = false;
      drawer.querySelector('[data-booking-success]').hidden = true;
      showMessage('');
      const today = new Date();
      const min = new Date(today.getFullYear(), today.getMonth(), today.getDate() + (current.pricing_unit === 'day' ? 1 : 0));
      const max = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 180);
      const iso = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
      form.elements.date.min = iso(min); form.elements.date.max = iso(max);
      if (!form.elements.date.value || form.elements.date.value < iso(min)) form.elements.date.value = iso(min);
      form.querySelector('[data-time-field]').hidden = current.pricing_unit === 'day';
      form.querySelector('[data-duration-label]').textContent = current.pricing_unit === 'day' ? L('Nombre de jours', 'Number of days', 'عدد الأيام') : L('Durée', 'Duration', 'المدة');
      form.elements.guest_count.max = current.capacity || 50;
      form.elements.guest_count.value = 1;
      idempotencyKey = newKey();
      fillTimes();
    }
    drawer.hidden = false;
    drawer.classList.remove('is-closing');
    document.documentElement.style.overflow = 'hidden';
    (drawer.querySelector('input, select, a.site-button') || drawer.querySelector('[data-drawer-close]')).focus();
  };
  const closeDrawer = () => {
    if (!drawer || drawer.hidden) return;
    drawer.classList.add('is-closing');
    setTimeout(() => { drawer.hidden = true; drawer.classList.remove('is-closing'); document.documentElement.style.overflow = ''; if (lastFocus) lastFocus.focus(); }, reduceMotion ? 0 : 280);
  };
  document.querySelectorAll('[data-book]').forEach((button) => button.addEventListener('click', () => openDrawer(button.dataset.book)));
  document.querySelectorAll('[data-drawer-close]').forEach((n) => n.addEventListener('click', closeDrawer));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeDrawer();
    if (event.key === 'Tab' && drawer && !drawer.hidden) {
      const focusable = [...drawer.querySelectorAll('a, button, input, select, textarea')].filter((n) => !n.disabled && n.offsetParent !== null);
      if (!focusable.length) return;
      const first = focusable[0], last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });
  if (form) {
    form.elements.date.addEventListener('change', fillTimes);
    form.elements.start_time.addEventListener('change', fillDurations);
    form.elements.duration_units.addEventListener('change', updateTotal);
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!current) return;
      showMessage('');
      if (current.pricing_unit === 'hour' && !form.elements.start_time.value) { showMessage(L('Choisissez un jour ouvert et une heure.', 'Choose an open day and a start time.', 'اختر يوما مفتوحا ووقتا.')); return; }
      const button = form.querySelector('[data-booking-submit]');
      button.disabled = true; button.classList.add('is-loading');
      const payload = {
        business_public_id: data.business_public_id, site_booking_context: data.booking_context,
        resource_public_id: current.public_id, date: form.elements.date.value,
        start_time: current.pricing_unit === 'hour' ? form.elements.start_time.value : undefined,
        duration_units: Number(form.elements.duration_units.value), guest_count: Number(form.elements.guest_count.value),
        note: form.elements.note.value.trim(), idempotency_key: idempotencyKey,
      };
      try {
        const response = await fetch('reservation', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': data.csrf }, body: JSON.stringify(payload) });
        const result = await response.json().catch(() => ({}));
        if (response.status === 401) { window.location.href = data.login_url; return; }
        if (!response.ok || !result.success) throw new Error((result.error && result.error.message) || L('La demande n’a pas pu être envoyée. Réessayez.', 'The request could not be sent. Try again.', 'تعذر إرسال الطلب. حاول من جديد.'));
        const r = result.reservation;
        const when = r.pricing_unit === 'day'
          ? new Date(r.local_start_date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ' · ' + r.duration_units + (r.duration_units === 1 ? ' day' : ' days')
          : new Date(r.starts_at).toLocaleString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit', timeZone: r.time_zone });
        drawer.querySelector('[data-success-text]').textContent = r.resource_name + ' · ' + when + ' · ' + money(r.total_price, r.currency) + L('. Vous recevrez un e-mail dès la confirmation.', '. We’ll email you as soon as it is confirmed.', '. ستصلك رسالة بمجرد التأكيد.');
        form.hidden = true;
        drawer.querySelector('[data-booking-success]').hidden = false;
        idempotencyKey = newKey();
      } catch (error) {
        showMessage(error.message);
      } finally {
        button.disabled = false; button.classList.remove('is-loading');
      }
    });
  }

  // ------------------------------------------------------------------
  // Aperçu en direct depuis le studio (business-customization)
  // ------------------------------------------------------------------
  const classGroups = { theme: 'theme-', font_pair: 'font-', logo: 'logo-', 'layout.navigation': 'nav-', 'layout.density': 'density-', 'layout.card_style': 'cards-', 'layout.footer': 'footer-' };
  const read = (obj, path) => path.split('.').reduce((value, key) => (value == null ? undefined : value[key]), obj);
  const applySettings = (settings) => {
    if (!settings || typeof settings !== 'object') return;
    const palette = settings.palette || {};
    [['primary', '--site-primary'], ['secondary', '--site-secondary'], ['background', '--site-bg'], ['text', '--site-text'], ['accent', '--site-accent']].forEach(([key, variable]) => {
      if (!/^#[0-9a-f]{6}$/i.test(palette[key] || '')) return;
      body.style.setProperty(variable, palette[key]);
      // Texte posé sur la couleur : bleu nuit ou blanc, le plus lisible (comme business_site_on_color).
      const light = [1, 3, 5].map((at) => parseInt(palette[key].substr(at, 2), 16) / 255).map((v) => (v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4));
      if (key === 'accent' || key === 'primary') body.style.setProperty('--site-on-' + key, .2126 * light[0] + .7152 * light[1] + .0722 * light[2] > .2 ? '#0c1242' : '#ffffff');
    });
    Object.entries(classGroups).forEach(([path, prefix]) => {
      const value = read(settings, path);
      if (typeof value !== 'string' || !/^[a-z-]+$/.test(value)) return;
      [...body.classList].filter((c) => c.startsWith(prefix)).forEach((c) => body.classList.remove(c));
      body.classList.add(prefix + value);
    });
    document.querySelectorAll('[data-bind]').forEach((node) => {
      const value = read(settings, node.dataset.bind);
      if (typeof value !== 'string') return;
      if (node.hasAttribute('data-split')) { node.textContent = value; splitTitle(node); } else node.textContent = value;
    });
    const initial = document.querySelector('[data-bind-initial]');
    if (initial && typeof settings.business_name === 'string') initial.textContent = settings.business_name.trim().charAt(0).toUpperCase();
    const hero = read(settings, 'hero.image');
    if (heroImage && data.hero_images && data.hero_images[hero]) heroImage.src = data.hero_images[hero];
    const layout = settings.layout || {};
    [['resources', 'show_resources'], ['about', 'show_about'], ['contact', 'show_contact']].forEach(([section, key]) => {
      document.querySelectorAll('[data-section="' + section + '"]').forEach((node) => { node.hidden = layout[key] === false; });
      document.querySelectorAll('[data-section-link="' + section + '"]').forEach((node) => { node.hidden = layout[key] === false; });
    });
    document.querySelectorAll('[data-reveal]').forEach((node) => node.classList.add('is-visible'));
  };
  if (data.preview) {
    window.addEventListener('message', (event) => {
      if (event.origin !== window.location.origin || !event.data || event.data.type !== 'synkra:studio-settings') return;
      applySettings(event.data.settings);
    });
    if (window.parent !== window) window.parent.postMessage({ type: 'synkra:preview-ready' }, window.location.origin);
  }
})();
