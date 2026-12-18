/*
 * SYNKRA — comportements de la page d'accueil (platform.php). Aucune dépendance.
 *
 *  1. Introduction de marque (une fois par session)
 *  2. En-tête : fond au défilement, masqué en descendant, lien actif
 *  3. Apparitions au défilement
 *  4. Hero : parallaxe à la souris, halo qui suit le curseur
 *  5. Onglets des modèles (clavier compris)
 *  6. Studio : aperçu en direct
 *  7. Cartes inclinables (bento)
 *  8. Espace pro : progression des étapes, exemples interactifs
 *
 * Sans JavaScript, la page reste complète. Si le système demande moins de
 * mouvement, aucune animation n'est lancée.
 */
(() => {
  'use strict';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(pointer: fine)').matches;
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const bump = (el) => { if (!el || reduceMotion) return; el.classList.remove('is-bumped'); void el.offsetWidth; el.classList.add('is-bumped'); };

  /* 1. Introduction ------------------------------------------------------ */
  try {
    if (!reduceMotion && sessionStorage.getItem('synkraIntroSeen') !== '1') {
      sessionStorage.setItem('synkraIntroSeen', '1');
      const intro = document.createElement('div');
      intro.className = 'intro';
      intro.setAttribute('aria-hidden', 'true');
      intro.innerHTML = '<span class="brand-mark"></span><span class="brand-word">SYNKRA</span><button type="button" tabindex="-1">Skip</button>';
      const ribbon = $('.site-head .brand-mark img');
      if (ribbon) intro.querySelector('.brand-mark').append(ribbon.cloneNode());
      document.body.append(intro);
      const remove = () => intro.remove();
      intro.addEventListener('animationend', (e) => { if (e.target === intro) remove(); });
      intro.querySelector('button').addEventListener('click', remove);
      setTimeout(remove, 3000); // sécurité
    }
  } catch { /* stockage indisponible : pas d'introduction */ }

  /* 2. En-tête ----------------------------------------------------------- */
  const head = $('[data-head]');
  let lastY = window.scrollY;
  const onScroll = () => {
    const y = window.scrollY;
    head?.classList.toggle('is-scrolled', y > 24);
    // Masqué en descendant, réapparaît dès qu'on remonte (sauf si un menu est ouvert).
    const menuOpen = $('.account-menu[open]');
    head?.classList.toggle('is-hidden', !menuOpen && y > 500 && y > lastY + 4);
    if (y < lastY - 4 || y <= 500) head?.classList.remove('is-hidden');
    lastY = y;
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const navLinks = $$('.site-nav a');
  const sections = navLinks.map((a) => $(a.getAttribute('href'))).filter(Boolean);
  if ('IntersectionObserver' in window && sections.length) {
    const navObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        navLinks.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === '#' + entry.target.id));
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    sections.forEach((s) => navObserver.observe(s));
  }

  /* 3. Apparitions ------------------------------------------------------- */
  const reveals = $$('.reveal');
  reveals.forEach((el) => {
    const siblings = [...el.parentElement.children].filter((s) => s.classList.contains('reveal'));
    el.style.setProperty('--i', String(Math.min(siblings.indexOf(el), 6)));
  });
  if (reduceMotion || !('IntersectionObserver' in window)) {
    reveals.forEach((el) => el.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -60px 0px', threshold: 0.1 });
    reveals.forEach((el) => observer.observe(el));
  }

  /* 4. Parallaxe et halo ------------------------------------------------- */
  if (finePointer && !reduceMotion) {
    const glow = $('.cursor-glow');
    const art = $('[data-parallax]');
    const layers = art ? $$('[data-depth]', art) : [];
    let frame = 0, mouseX = 0, mouseY = 0;
    document.documentElement.classList.add('has-pointer');
    window.addEventListener('pointermove', (e) => {
      mouseX = e.clientX; mouseY = e.clientY;
      if (frame) return;
      frame = requestAnimationFrame(() => {
        frame = 0;
        glow?.style.setProperty('--x', mouseX + 'px');
        glow?.style.setProperty('--y', mouseY + 'px');
        if (!art) return;
        const rect = art.getBoundingClientRect();
        if (rect.bottom < 0) return;
        const dx = (mouseX - (rect.left + rect.width / 2)) / window.innerWidth;
        const dy = (mouseY - (rect.top + rect.height / 2)) / window.innerHeight;
        layers.forEach((layer) => {
          const depth = Number(layer.dataset.depth) || 10;
          layer.style.setProperty('--px', (-dx * depth).toFixed(1) + 'px');
          layer.style.setProperty('--py', (-dy * depth).toFixed(1) + 'px');
        });
      });
    }, { passive: true });
  }

  /* 5. Onglets ----------------------------------------------------------- */
  const tablist = $('[role="tablist"]');
  if (tablist) {
    const tabs = $$('[role="tab"]', tablist);
    const indicator = $('.tab-indicator', tablist);
    const moveIndicator = (tab) => {
      indicator?.style.setProperty('--left', tab.offsetLeft + 'px');
      indicator?.style.setProperty('--width', tab.offsetWidth + 'px');
    };
    const select = (tab, focus = false) => {
      tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(t.getAttribute('aria-controls'));
        if (!panel) return;
        if (on) {
          panel.removeAttribute('data-hidden');
          panel.classList.remove('is-entering'); void panel.offsetWidth; panel.classList.add('is-entering');
        } else {
          panel.setAttribute('data-hidden', '');
        }
      });
      moveIndicator(tab);
      if (focus) tab.focus();
    };
    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => select(tab));
      tab.addEventListener('keydown', (e) => {
        const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (next === undefined) return;
        e.preventDefault();
        select(tabs[(next + tabs.length) % tabs.length], true);
      });
    });
    const current = tabs.find((t) => t.getAttribute('aria-selected') === 'true') || tabs[0];
    moveIndicator(current);
    window.addEventListener('resize', () => moveIndicator(tabs.find((t) => t.getAttribute('aria-selected') === 'true')));
    document.fonts?.ready.then(() => moveIndicator(tabs.find((t) => t.getAttribute('aria-selected') === 'true')));
  }

  /* 6. Studio ------------------------------------------------------------ */
  const controls = $('#controls');
  const mini = $('.mini');
  if (controls && mini) {
    const name = $('#mini-name'), tag = $('#mini-tag'), cta = $('.mini-cta');
    const defaults = { name: 'Atelier Nord', tag: 'Room for a different kind of work.' };
    const apply = (event) => {
      const f = controls.elements;
      const nameText = f['business-name'].value.trim() || defaults.name;
      const tagText = f.tagline.value.trim() || defaults.tag;
      if (name.textContent !== nameText) { name.textContent = nameText; bump(name); }
      if (tag.textContent !== tagText) { tag.textContent = tagText; bump(tag); }
      const accent = (controls.querySelector('input[name="accent"]:checked') || {}).value || '#f1cb7f';
      if (mini.style.getPropertyValue('--accent') !== accent) { mini.style.setProperty('--accent', accent); if (event) bump(cta); }
      mini.dataset.style = f.style.value;
    };
    controls.addEventListener('input', apply);
    controls.addEventListener('change', apply);
    controls.addEventListener('reset', () => setTimeout(apply, 0));

    const picker = $('.device-picker');
    const pickerIndicator = $('.picker-indicator', picker);
    const placePicker = (button) => {
      pickerIndicator?.style.setProperty('--left', button.offsetLeft + 'px');
      pickerIndicator?.style.setProperty('--width', button.offsetWidth + 'px');
    };
    $$('[data-device]', picker).forEach((button) => {
      button.addEventListener('click', () => {
        $$('[data-device]', picker).forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        mini.dataset.device = button.dataset.device;
        placePicker(button);
      });
    });
    placePicker($('[aria-pressed="true"]', picker));
    document.fonts?.ready.then(() => placePicker($('[aria-pressed="true"]', picker)));
    apply();
  }

  /* 7. Cartes inclinables ------------------------------------------------ */
  if (finePointer && !reduceMotion) {
    $$('[data-tilt]').forEach((card) => {
      card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        card.style.setProperty('--ry', ((x - 0.5) * 8).toFixed(2) + 'deg');
        card.style.setProperty('--rx', ((0.5 - y) * 8).toFixed(2) + 'deg');
        card.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
        card.style.setProperty('--my', (y * 100).toFixed(1) + '%');
      });
      card.addEventListener('pointerleave', () => { card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg'); });
    });
  }

  /* 8. Espace pro -------------------------------------------------------- */
  // Les exemples restent cachés sans JavaScript (ils ne feraient rien).
  $$('.workflow-example').forEach((example) => {
    example.hidden = false;
    const output = $('output', example);
    $$('button[data-outcome]', example).forEach((button) => {
      button.addEventListener('click', () => { output.textContent = '✓ ' + button.dataset.outcome; bump(output); });
    });
  });

  const steps = $('.steps');
  if (steps) {
    const items = $$('li', steps);
    const update = () => {
      const r = steps.getBoundingClientRect();
      const progress = Math.max(0, Math.min(1, (window.innerHeight * 0.7 - r.top) / r.height));
      steps.style.setProperty('--progress', progress.toFixed(3));
      items.forEach((li, i) => li.classList.toggle('is-done', progress >= i / Math.max(1, items.length - 1) - 0.01));
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
  }
})();
