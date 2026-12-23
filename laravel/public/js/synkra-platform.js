/*
 * SYNKRA — pages publiques (platform.php, entreprises.php).
 * Studio d'identité visuelle en direct et onglets des modèles de page.
 * Sans JavaScript, les pages restent complètes et lisibles.
 */
(() => {
  'use strict';

  // ------------------------------------------------------------------
  // Studio (entreprises.php)
  // ------------------------------------------------------------------
  const controls = document.getElementById('controls');
  const mini = document.querySelector('.mini');
  if (controls && mini) {
    let data = {};
    try { data = JSON.parse((document.getElementById('studio-data') || {}).textContent || '{}'); } catch (_) { data = {}; }
    const f = controls.elements;
    const name = document.getElementById('mini-name');
    const initial = document.getElementById('mini-initial');
    const tag = document.getElementById('mini-tag');
    const photo = document.getElementById('mini-photo');
    const cards = document.getElementById('mini-cards');
    const picked = (field, fallback) => (controls.querySelector('input[name="' + field + '"]:checked') || {}).value || fallback;
    let customColor = false;
    let lastTrade = f.trade.value;

    const fillTrade = (key, replaceText) => {
      const t = data[key];
      if (!t) return;
      if (replaceText) { f['business-name'].value = t.name; f.tagline.value = t.tag; }
      if (photo.getAttribute('src') !== t.photo) {
        photo.style.opacity = '0';
        setTimeout(() => { photo.src = t.photo; photo.style.opacity = '1'; }, 180);
      }
      cards.replaceChildren(...t.cards.map(([label, price]) => {
        const card = document.createElement('span');
        const small = document.createElement('small'); small.textContent = label;
        const b = document.createElement('b'); b.textContent = price;
        card.append(small, b);
        return card;
      }));
    };
    const apply = () => {
      if (f.trade.value !== lastTrade) { lastTrade = f.trade.value; fillTrade(lastTrade, true); }
      const t = data[f.trade.value] || {};
      const shownName = f['business-name'].value.trim() || t.name || 'Votre business';
      name.textContent = shownName;
      initial.textContent = shownName.charAt(0).toUpperCase();
      tag.textContent = f.tagline.value.trim() || t.tag || '';
      mini.style.setProperty('--accent', customColor ? f.custom.value : picked('accent', '#c4673f'));
      mini.dataset.style = picked('style', 'editorial');
      mini.dataset.font = picked('font', 'modern');
      mini.dataset.shape = picked('shape', 'round');
      mini.dataset.mode = picked('mode', 'light');
      mini.dataset.logo = picked('logo', 'round');
    };
    controls.addEventListener('input', (event) => {
      if (event.target.name === 'custom') customColor = true;
      if (event.target.name === 'accent') customColor = false;
      apply();
    });
    controls.addEventListener('change', apply);
    controls.addEventListener('reset', () => setTimeout(() => { customColor = false; lastTrade = ''; apply(); }, 0));
    const buttons = document.querySelectorAll('.device-picker [data-device]');
    buttons.forEach((button) => button.addEventListener('click', () => {
      buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
      mini.dataset.device = button.dataset.device;
    }));
    apply();
  }

  // ------------------------------------------------------------------
  // Onglets des modèles de page (entreprises.php)
  // ------------------------------------------------------------------
  const tabs = [...document.querySelectorAll('.journey-tabs [role="tab"]')];
  const select = (tab) => tabs.forEach((t) => {
    const on = t === tab;
    t.setAttribute('aria-selected', String(on));
    t.tabIndex = on ? 0 : -1;
    const panel = document.getElementById(t.getAttribute('aria-controls'));
    if (panel) panel.hidden = !on;
  });
  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => select(tab));
    tab.addEventListener('keydown', (event) => {
      if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
      event.preventDefault();
      const next = tabs[(i + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
      select(next); next.focus();
    });
  });
})();
