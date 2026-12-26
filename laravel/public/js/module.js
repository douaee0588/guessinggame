/*
 * SYNKRA — comportements des pages de modules (aucune dépendance).
 *
 *  - apparition en cascade des éléments [data-reveal] au défilement ;
 *  - compteurs animés pour les indicateurs [data-count] ;
 *  - menu latéral sur mobile ;
 *  - envoi automatique des listes [data-autosubmit] ;
 *  - fermeture des messages (automatique après 6 s pour les confirmations).
 *
 * Tout reste utilisable sans JavaScript, et rien ne bouge si le système
 * demande moins de mouvement.
 */
(() => {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Apparition en cascade ------------------------------------------------ */
  // Les cartes, indicateurs et lignes de liste reçoivent data-reveal automatiquement.
  document.querySelectorAll('.module-main > .module-card, .module-main > form.module-card, .module-two > .module-card, .module-list > li, .module-grid > .module-kpi')
    .forEach((el) => el.setAttribute('data-reveal', ''));

  const items = [...document.querySelectorAll('[data-reveal]')];
  // Index de cascade : compté entre frères, pour que chaque groupe démarre à 0.
  items.forEach((el) => {
    const siblings = [...el.parentElement.children].filter((s) => s.hasAttribute('data-reveal'));
    el.style.setProperty('--i', String(Math.min(siblings.indexOf(el), 8)));
  });

  const show = (el) => {
    el.classList.add('is-visible');
    el.querySelectorAll('[data-count]').forEach(countUp);
    if (el.matches('[data-count]')) countUp(el);
  };

  if (reduceMotion || !('IntersectionObserver' in window)) {
    items.forEach((el) => el.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        show(entry.target);
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
    items.forEach((el) => observer.observe(el));
  }

  /* Compteurs ------------------------------------------------------------ */
  // Le texte final (formaté côté serveur) est restauré à la fin : seule la partie
  // numérique défile, le reste (devise, %, « / 5 ») ne change pas.
  function countUp(el) {
    if (reduceMotion || el.dataset.counted) return;
    el.dataset.counted = '1';
    const target = parseFloat(el.dataset.count);
    const finalText = el.textContent;
    const match = finalText.match(/-?[\d\s  ]+(?:,\d+)?/);
    if (!isFinite(target) || !match) return;
    const decimals = (match[0].split(',')[1] || '').length;
    const format = (v) => v.toLocaleString('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    const duration = 1100;
    const start = performance.now();
    const step = (now) => {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 4);
      el.textContent = finalText.replace(match[0].trim(), format(target * eased));
      if (t < 1) requestAnimationFrame(step); else el.textContent = finalText;
    };
    requestAnimationFrame(step);
  }

  /* Menu mobile ---------------------------------------------------------- */
  const sidebar = document.getElementById('module-sidebar');
  const toggle = document.querySelector('[data-menu-toggle]');
  const scrim = document.querySelector('[data-menu-close]');
  const setMenu = (open) => {
    if (!sidebar || !toggle) return;
    sidebar.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    if (scrim) scrim.hidden = !open;
    if (open) sidebar.querySelector('a, select')?.focus();
  };
  toggle?.addEventListener('click', () => setMenu(!sidebar.classList.contains('is-open')));
  scrim?.addEventListener('click', () => setMenu(false));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar?.classList.contains('is-open')) { setMenu(false); toggle.focus(); }
  });

  /* Listes à envoi automatique ------------------------------------------ */
  document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit ? select.form.requestSubmit() : select.form?.submit());
  });

  /* Messages ------------------------------------------------------------- */
  const dismiss = (flash) => {
    if (!flash || flash.classList.contains('is-leaving')) return;
    if (reduceMotion) { flash.remove(); return; }
    flash.classList.add('is-leaving');
    flash.addEventListener('animationend', () => flash.remove(), { once: true });
  };
  document.querySelectorAll('.module-flash').forEach((flash) => {
    flash.querySelector('[data-dismiss]')?.addEventListener('click', () => dismiss(flash));
    // Les confirmations disparaissent seules ; les erreurs restent jusqu'à fermeture.
    if (flash.classList.contains('module-flash-notice')) {
      let timer = setTimeout(() => dismiss(flash), 6000);
      flash.addEventListener('mouseenter', () => clearTimeout(timer));
      flash.addEventListener('mouseleave', () => { timer = setTimeout(() => dismiss(flash), 2500); });
    }
  });

  /* Copier un code ---------------------------------------------------- */
  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(button.dataset.copy); } catch { return; }
      const label = button.querySelector('span');
      button.classList.add('is-copied');
      if (label) label.textContent = L('Copié', 'Copied', 'تم النسخ');
      setTimeout(() => { button.classList.remove('is-copied'); if (label) label.textContent = L('Copier', 'Copy', 'نسخ'); }, 1800);
    });
  });

  /* Aperçu en direct du coupon ----------------------------------------- */
  const couponForm = document.querySelector('[data-coupon-form]');
  if (couponForm) {
    const preview = (key) => document.querySelector(`[data-preview="${key}"]`);
    const set = (el, text) => {
      if (!el || el.textContent === text) return;
      el.textContent = text;
      el.classList.remove('is-bumped'); void el.offsetWidth; el.classList.add('is-bumped');
    };
    const update = () => {
      const f = couponForm.elements;
      set(preview('code'), (f.code.value.trim() || preview('code').dataset.fallback).toUpperCase());
      set(preview('description'), f.description.value.trim() || preview('description').dataset.fallback);
      const amount = (f.discount_value.value.trim() || '10').replace('.', ',');
      set(preview('discount'), '-' + amount + (f.discount_type.value === 'percent' ? ' %' : ' ' + (f.currency.value.trim().toUpperCase() || 'MAD')));
    };
    couponForm.addEventListener('input', update);
    couponForm.addEventListener('change', update);
    update();
  }

  /* Compteur de caractères ------------------------------------------- */
  document.querySelectorAll('textarea[data-counter][maxlength]').forEach((area) => {
    const max = Number(area.maxLength);
    const counter = document.createElement('span');
    counter.className = 'module-counter';
    counter.setAttribute('aria-live', 'polite');
    area.insertAdjacentElement('afterend', counter);
    const update = () => {
      counter.textContent = `${area.value.length} / ${max}`;
      counter.classList.toggle('is-near', area.value.length > max * 0.9);
    };
    area.addEventListener('input', update);
    update();
  });

  /* Calcul du total en direct (voiture, repas, chef) ----------------------
   * Le serveur recalcule toujours le prix : ceci n'est qu'un aperçu. */
  const money = (cents, currency) =>
    (cents / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
  const cents = (value) => Math.round(parseFloat(value || '0') * 100) || 0;
  const bump = (el, text) => {
    if (!el || el.textContent === text) return;
    el.textContent = text;
    if (reduceMotion) return;
    el.classList.remove('is-bumped'); void el.offsetWidth; el.classList.add('is-bumped');
  };

  // Boutons − / + autour des champs de quantité
  document.querySelectorAll('.module-qty').forEach((box) => {
    const input = box.querySelector('input');
    box.querySelectorAll('button[data-step]').forEach((button) => {
      button.addEventListener('click', () => {
        const next = Math.min(Number(input.max || 99), Math.max(Number(input.min || 0), (Number(input.value) || 0) + Number(button.dataset.step)));
        input.value = String(next);
        input.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  });

  document.querySelectorAll('form[data-quote]').forEach((form) => {
    const currency = form.dataset.currency || 'MAD';
    const out = (key) => form.querySelector(`[data-out="${key}"]`) || document.querySelector(`[data-out="${key}"][data-for="${form.id}"]`);
    const kind = form.dataset.quote;

    const update = () => {
      let total = 0;
      if (kind === 'food') {
        let items = 0;
        form.querySelectorAll('input[data-price]').forEach((input) => {
          const qty = Math.max(0, Number(input.value) || 0);
          items += qty * cents(input.dataset.price);
          input.closest('.module-dish')?.classList.toggle('is-picked', qty > 0);
        });
        const mode = form.querySelector('input[name="fulfillment"]:checked');
        let fee = mode && mode.value === 'delivery' ? cents(form.dataset.deliveryFee) : 0;
        const freeFrom = cents(form.dataset.freeFrom);
        if (freeFrom > 0 && items >= freeFrom) fee = 0;
        form.querySelectorAll('[data-when-delivery]').forEach((el) => { el.hidden = !(mode && mode.value === 'delivery'); });
        form.querySelectorAll('[data-when-event]').forEach((el) => { el.hidden = !(mode && mode.value === 'event'); });
        bump(out('items'), money(items, currency));
        bump(out('fee'), money(fee, currency));
        total = items + fee;
      } else if (kind === 'car') {
        const from = Date.parse(form.elements.pickup_at?.value || '');
        const to = Date.parse(form.elements.return_at?.value || '');
        const days = isFinite(from) && isFinite(to) && to > from ? Math.max(1, Math.ceil((to - from) / 86400000)) : 0;
        let extras = 0;
        form.querySelectorAll('input[data-per-day]:checked').forEach((input) => { extras += cents(input.dataset.perDay) * days; });
        const place = form.querySelector('input[name="pickup_place"]:checked');
        const placeFee = place ? cents(place.dataset.fee) : 0;
        const rent = days * cents(form.dataset.daily);
        bump(out('days'), days ? days + (days > 1 ? ' jours' : ' jour') : '—');
        bump(out('rent'), money(rent, currency));
        bump(out('extras'), money(extras + placeFee, currency));
        total = rent + extras + placeFee;
      } else if (kind === 'chef') {
        const menu = form.querySelector('input[name="menu"]:checked');
        const guests = Math.max(0, Number(form.elements.guests?.value) || 0);
        const food = menu ? cents(menu.dataset.price) * guests : 0;
        const travel = cents(form.dataset.travelFee);
        bump(out('food'), money(food, currency));
        total = food + (menu && guests ? travel : 0);
      } else if (kind === 'experience') {
        total = Math.max(0, Number(form.elements.participants?.value) || 0) * cents(form.dataset.price);
      }
      bump(out('total'), money(total, currency));
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
  });

  /* Carte de chaleur : cascade diagonale des cases ----------------------- */
  document.querySelectorAll('.analytics-heatmap tbody tr').forEach((row, r) => {
    row.querySelectorAll('td').forEach((cell, c) => cell.style.setProperty('--d', String(r + c)));
  });

  /* Actions lourdes : demander confirmation (form[data-confirm]) --------- */
  document.addEventListener('submit', (event) => {
    const message = event.target instanceof HTMLFormElement ? event.target.dataset.confirm : '';
    if (message && !window.confirm(message)) event.preventDefault();
  });

  /* Recherche instantanée dans une liste (input[data-filter-input]) ------- */
  document.querySelectorAll('input[data-filter-input]').forEach((input) => {
    const name = input.dataset.filterInput;
    const list = document.querySelector(`[data-filter-list="${name}"]`);
    const empty = document.querySelector(`[data-filter-empty="${name}"]`);
    const words = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    input.addEventListener('input', () => {
      const query = words(input.value.trim());
      let shown = 0;
      document.querySelectorAll('[data-filter-item]').forEach((item) => {
        const match = query === '' || words(item.dataset.filterItem).includes(query);
        item.hidden = !match;
        if (match && list && list.contains(item)) shown++;
      });
      if (empty) empty.hidden = shown > 0 || !list;
    });
  });
})();
