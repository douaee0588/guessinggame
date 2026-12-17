/* SYNKRA — Assistant intégré.
   Répond localement aux questions fréquentes (aucun service externe) et, pour un
   propriétaire, interroge assistant.php pour un résumé en direct de son entreprise.
   Tout le contenu est inséré avec textContent : rien n'est interprété comme du HTML. */
(function () {
  'use strict';
  var root = document.querySelector('[data-synkra-assistant]');
  if (!root) return;
  var config = {};
  try { config = JSON.parse(document.getElementById('synkra-assistant-config').textContent || '{}'); } catch (_) { config = {}; }
  var toggle = root.querySelector('[data-assistant-toggle]');
  var panel = root.querySelector('.assistant-panel');
  var log = root.querySelector('[data-assistant-log]');
  var chips = root.querySelector('[data-assistant-chips]');
  var form = root.querySelector('[data-assistant-form]');
  var input = root.querySelector('[data-assistant-input]');
  var picker = root.querySelector('[data-assistant-business]');
  var owner = config.context === 'owner';
  var business = config.business || { id: '', name: '' };
  if (!business.id && config.businesses && config.businesses.length === 1) business = config.businesses[0];
  var started = false;

  /* --- Base de connaissances -------------------------------------------- */
  // Chaque réponse : liste de blocs { p: texte } ou { list: [...] } ou { link: [libellé, url] }.
  var KB = [
    { id: 'start', label: 'How do I start?', keys: ['start', 'begin', 'create', 'new business', 'commencer', 'créer'],
      answer: [{ p: 'Creating a business takes three steps:' }, { list: ['Choose a studio (Reservation Studio is available today).', 'Enter your business details — they stay in a private draft.', 'Design your website in the studio, then submit the verification application.'] }, { link: ['Create a business', 'business-onboarding.php'] }] },
    { id: 'verify', label: 'Verification', keys: ['verif', 'approval', 'approve', 'document', 'review', 'ice', 'registre', 'dossier'],
      answer: [{ p: 'SYNKRA reviews each business before it can go live. Add your registration details and at least one supporting document (PDF, JPEG or PNG, 5 MB maximum), then submit.' }, { p: 'Your files are stored privately and only reviewers and you can download them. You will receive an email once a decision is made.' }] },
    { id: 'publish', label: 'Publishing my site', keys: ['publish', 'online', 'live', 'website', 'site', 'publier', 'en ligne'],
      answer: [{ p: 'Publishing requires an approved business, saved business information, a saved website design and opening hours for all seven weekdays (with at least one open day).' }, { p: 'After publication, design changes stay private until you click “Publish changes” in the studio.' }] },
    { id: 'reservations', label: 'Reservations', keys: ['reserv', 'booking', 'book', 'request', 'confirm', 'refuse', 'hold'],
      answer: [{ p: 'Customers send a request for a time slot. The slot is held for up to 24 hours while you decide.' }, { list: ['Confirm: the time is blocked for everyone else.', 'Refuse: the time is released immediately.', 'No answer: the hold expires on its own.'] }, { p: 'Customers receive an email at each step.' }] },
    { id: 'resources', label: 'Spaces & prices', keys: ['resource', 'space', 'room', 'desk', 'price', 'prix', 'salle', 'capacity'],
      answer: [{ p: 'Each bookable space is a resource with its own price per hour or per day, capacity and photo. New resources start as drafts — publish them when they are ready.' }, { p: 'Changing a price never changes reservations that were already requested.' }] },
    { id: 'hours', label: 'Opening hours', keys: ['hour', 'open', 'close', 'horaire', 'schedule', 'time zone', 'timezone'],
      answer: [{ p: 'Opening hours define which slots customers can request. Hourly resources can only be booked inside opening hours, on the hour or half-hour.' }, { p: 'All times use your business time zone (for example Africa/Casablanca).' }] },
    { id: 'design', label: 'Website studio', keys: ['design', 'studio', 'theme', 'color', 'colour', 'font', 'custom', 'logo'],
      answer: [{ p: 'The website studio lets you change the theme, colours, fonts, layout, hero image and texts with a live preview.' }, { p: 'Every change is saved privately first. Nothing reaches your public site until you publish.' }] },
    { id: 'security', label: 'Account security', keys: ['password', 'security', 'account', 'delete', 'email', 'sécurité', 'mot de passe'],
      answer: [{ p: 'Your SYNKRA identity is shared across business websites. Changing your password signs out your other devices.' }, { link: ['Open account settings', 'account.php?theme=platform'] }] },
    { id: 'pricing', label: 'Is it free?', keys: ['free', 'cost', 'pay', 'pricing', 'gratuit', 'tarif', 'commission'],
      answer: [{ p: 'Creating an account, preparing a business and designing its website are free. Reservation amounts shown in your dashboard are reservation values only; SYNKRA does not collect payments for you.' }] }
  ];
  var SUMMARY = { id: 'summary', label: 'Summarize my business' };

  /* --- Rendu -------------------------------------------------------------- */
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
  function scroll() { log.scrollTop = log.scrollHeight; }
  function say(blocks, from) {
    var bubble = el('div', 'assistant-msg ' + (from === 'user' ? 'from-user' : 'from-bot'));
    (Array.isArray(blocks) ? blocks : [{ p: String(blocks) }]).forEach(function (b) {
      if (b.p) bubble.appendChild(el('p', '', b.p));
      if (b.list) { var ul = el('ul'); b.list.forEach(function (t) { ul.appendChild(el('li', '', t)); }); bubble.appendChild(ul); }
      if (b.link && /^[a-z0-9-]+\.php(\?[\w=&%.-]*)?(#[\w-]*)?$/i.test(b.link[1])) { var p = el('p'); var a = el('a', '', b.link[0] + ' →'); a.href = b.link[1]; p.appendChild(a); bubble.appendChild(p); }
      if (b.node) bubble.appendChild(b.node);
    });
    log.appendChild(bubble); scroll();
    return bubble;
  }
  function typing() { var t = el('div', 'assistant-msg from-bot is-typing'); t.setAttribute('aria-label', 'SYNKRA is typing'); t.append(el('i'), el('i'), el('i')); log.appendChild(t); scroll(); return t; }
  function reply(blocks, delay) { var t = typing(); setTimeout(function () { t.remove(); say(blocks); }, delay || 450); }

  function renderChips() {
    chips.textContent = '';
    var list = (owner ? [SUMMARY] : []).concat(KB.slice(0, owner ? 4 : 5));
    list.forEach(function (item) {
      var b = el('button', '', item.label); b.type = 'button';
      b.addEventListener('click', function () { ask(item.label, item.id); });
      chips.appendChild(b);
    });
  }

  /* --- Résumé de l'entreprise ------------------------------------------- */
  function summary() {
    if (!business.id) { reply([{ p: 'Choose one of your approved businesses above and I will summarize it.' }]); return; }
    var t = typing();
    fetch(config.endpoint || 'assistant.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf || '' },
      body: JSON.stringify({ intent: 'summary', business_public_id: business.id })
    }).then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (r) {
        t.remove();
        if (!r.ok) { say([{ p: (r.data && r.data.message) || 'I could not load this business right now.' }]); return; }
        var d = r.data;
        var stats = el('div', 'assistant-stats');
        [[d.pending, 'pending requests'], [d.upcoming, 'upcoming confirmed'], [d.next_week, 'in the next 7 days'], [d.resources_active + '/' + d.resources_total, 'active resources']].forEach(function (s) {
          var box = el('div'); box.append(el('strong', '', String(s[0])), el('span', '', s[1])); stats.appendChild(box);
        });
        var status = d.published ? (d.operational === 'active' ? 'is live' : 'is published but offline') : (d.verification === 'approved' ? 'is approved and ready to publish' : 'is ' + d.verification);
        var blocks = [{ p: d.business + ' ' + status + '.' }, { node: stats }];
        if (d.pending > 0 && d.next_hold_expires_at) {
          blocks.push({ p: 'The next pending hold expires ' + new Date(d.next_hold_expires_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) + '. Decide before then.' });
          blocks.push({ link: ['Review requests', 'business-dashboard.php?business=' + encodeURIComponent(business.id) + '#reservations'] });
        }
        if (d.todo && d.todo.length) blocks.push({ p: 'Still to do:' }, { list: d.todo.map(function (x) { return x.label + (x.required ? '' : ' (recommended)') + ' — ' + x.detail; }) });
        else blocks.push({ p: 'Everything on the readiness checklist is complete. ✓' });
        say(blocks);
      })
      .catch(function () { t.remove(); say([{ p: 'The connection failed. Check your network and try again.' }]); });
  }

  /* --- Questions libres --------------------------------------------------- */
  function match(text) {
    var q = text.toLowerCase();
    var best = null, bestScore = 0;
    KB.forEach(function (item) {
      var s = 0; item.keys.forEach(function (k) { if (q.indexOf(k) !== -1) s += k.length; });
      if (s > bestScore) { bestScore = s; best = item; }
    });
    return best;
  }
  function ask(text, id) {
    say(text, 'user');
    if (id === 'summary' || (owner && /summar|résum|status|stat|overview|aperçu/i.test(text) && !id)) { summary(); return; }
    var item = id ? KB.filter(function (k) { return k.id === id; })[0] : match(text);
    if (item) reply(item.answer);
    else reply([{ p: 'I can help with creating a business, verification, publishing, reservations, resources, opening hours and the website studio.' }, { p: 'Try one of the suggestions below.' }]);
  }

  /* --- Ouverture / fermeture --------------------------------------------- */
  function open() {
    panel.hidden = false; toggle.setAttribute('aria-expanded', 'true');
    if (!started) {
      started = true; renderChips();
      var hello = owner
        ? (business.name ? 'Hello! I can summarize ' + business.name + ' or answer questions about running it on SYNKRA.' : 'Hello! Pick a business to get a live summary, or ask me anything about SYNKRA.')
        : 'Hello! I can explain how SYNKRA works — from creating a business to taking reservations.';
      reply([{ p: hello }], 300);
    }
    setTimeout(function () { input.focus(); }, 50);
  }
  function close() { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); }
  toggle.addEventListener('click', function () { panel.hidden ? open() : close(); });
  root.querySelector('[data-assistant-close]').addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) close(); });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value.trim(); if (!text) return;
    input.value = ''; ask(text.slice(0, 240));
  });
  if (picker) picker.addEventListener('change', function () {
    var chosen = (config.businesses || []).filter(function (b) { return b.id === picker.value; })[0];
    business = chosen || { id: '', name: '' };
    if (chosen) ask('Summarize ' + chosen.name, 'summary');
  });
})();
