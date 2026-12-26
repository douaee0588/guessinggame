/* SYNKRA — Studio de personnalisation du site.
   - Relie chaque champ data-path aux réglages et met à jour l'aperçu (postMessage, même origine).
   - Enregistre en privé (entreprise-site) avec le hash attendu, pour ne jamais
     écraser le travail d'une autre session.
   - Publie (business-publish-changes) ou annule (business-discard-changes) les
     modifications non publiées d'un site approuvé.
   Aucun texte saisi n'est inséré comme HTML. */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  // L'adresse de la page contient le nom de l'entreprise : les appels partent de la racine du site.
  var root = new URL('../', document.currentScript.src).href;
  var shell = document.querySelector('[data-business-studio]');
  if (!shell) return;
  var main = document.querySelector('.studio-main');
  var form = document.getElementById('studio-controls');
  var frame = document.getElementById('site-preview-frame');
  var frameWrap = document.querySelector('.studio-frame-wrap');
  var statusEl = document.getElementById('studio-save-status');
  var saveBtn = document.getElementById('studio-save');
  var publishBtn = document.getElementById('studio-publish');
  var discardBtn = document.getElementById('studio-discard');
  var previewBtn = document.getElementById('studio-preview');
  var liveBtn = document.getElementById('studio-view-live');
  var resetBtn = document.getElementById('studio-reset');
  var toastEl = document.getElementById('studio-toast');
  var sizeLabel = document.getElementById('studio-device-size');

  function readJson(id) { var n = document.getElementById(id); try { return n ? JSON.parse(n.textContent || 'null') : null; } catch (_) { return null; } }
  function clone(v) { return JSON.parse(JSON.stringify(v)); }
  var settings = readJson('studio-settings') || {};
  var defaults = readJson('studio-defaults') || clone(settings);
  var businessId = shell.getAttribute('data-business');
  var csrf = shell.getAttribute('data-csrf');
  var publishedSite = main.getAttribute('data-published-site') === 'true';
  var settingsHash = main.getAttribute('data-settings-hash');
  var publishedHash = main.getAttribute('data-published-hash');
  var liveUrl = main.getAttribute('data-live-url');
  var savedSnapshot = JSON.stringify(settings);
  var hasSavedSettings = shell.getAttribute('data-has-saved-settings') === 'true';
  var busy = false;
  var previewReady = false;

  /* --- Accès aux chemins "a.b.c" ------------------------------------------ */
  function getPath(obj, path) { return path.split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, obj); }
  function setPath(obj, path, value) {
    var keys = path.split('.'); var last = keys.pop();
    var target = keys.reduce(function (o, k) { if (typeof o[k] !== 'object' || o[k] === null) o[k] = {}; return o[k]; }, obj);
    target[last] = value;
  }
  var fields = Array.prototype.slice.call(form.querySelectorAll('[data-path]'));

  function fillForm() {
    fields.forEach(function (field) {
      var value = getPath(settings, field.getAttribute('data-path'));
      if (field.type === 'checkbox') field.checked = value !== false;
      else if (value !== undefined && value !== null) field.value = String(value);
    });
  }
  function readField(field) {
    if (field.type === 'checkbox') return field.checked;
    if (field.type === 'color') return field.value.toLowerCase();
    return field.value;
  }

  /* --- État : enregistré / modifié / publication en attente -------------- */
  function isDirty() { return JSON.stringify(settings) !== savedSnapshot || !hasSavedSettings; }
  function setStatus(state, text) { statusEl.setAttribute('data-state', state); statusEl.textContent = text; }
  function refreshState() {
    var dirty = isDirty();
    if (!busy) setStatus(dirty ? 'dirty' : 'saved', dirty ? (hasSavedSettings ? L('À enregistrer', 'Unsaved changes', 'تعديلات غير محفوظة') : L('Pas encore enregistré', 'Not saved yet', 'لم يحفظ بعد')) : L('Tout est enregistré', 'All changes saved', 'تم حفظ كل شيء'));
    saveBtn.disabled = busy || !dirty;
    var pending = publishedSite && settingsHash !== publishedHash;
    if (publishBtn) { publishBtn.disabled = busy || dirty || !pending; publishBtn.setAttribute('data-pending', pending && !dirty ? 'true' : 'false'); publishBtn.title = dirty ? L('Enregistrez avant de publier.', 'Save before publishing.', 'احفظ قبل النشر.') : (pending ? L('Publier le design enregistré.', 'Publish the saved design.', 'نشر التصميم المحفوظ.') : L('Ce design est déjà en ligne.', 'This design is already online.', 'هذا التصميم منشور من قبل.')); }
    if (discardBtn) discardBtn.disabled = busy || !pending;
  }

  /* --- Aperçu en direct -------------------------------------------------- */
  var previewTimer = 0;
  function pushPreview(flash) {
    if (!frame || !frame.contentWindow) return;
    clearTimeout(previewTimer);
    previewTimer = setTimeout(function () {
      try { frame.contentWindow.postMessage({ type: 'synkra:studio-settings', settings: clone(settings) }, window.location.origin); } catch (_) { /* aperçu pas encore prêt */ }
      if (flash && frameWrap) { frameWrap.classList.remove('is-refreshing'); void frameWrap.offsetWidth; frameWrap.classList.add('is-refreshing'); }
    }, 60);
  }
  window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin || !event.data || event.data.type !== 'synkra:preview-ready') return;
    previewReady = true; pushPreview(false);
  });
  if (frame) frame.addEventListener('load', function () { setTimeout(function () { if (!previewReady) pushPreview(false); }, 300); });

  function validateField(field) {
    var wrap = field.closest('.studio-field');
    var ok = field.type === 'checkbox' || field.type === 'color' || !field.required || field.value.trim() !== '';
    if (wrap) wrap.classList.toggle('is-invalid', !ok);
    return ok;
  }
  form.addEventListener('input', function (event) {
    var field = event.target;
    if (!field.hasAttribute || !field.hasAttribute('data-path')) return;
    validateField(field);
    setPath(settings, field.getAttribute('data-path'), readField(field));
    refreshState(); pushPreview(field.tagName === 'SELECT' || field.type === 'checkbox');
  });
  form.addEventListener('change', function (event) { if (event.target.tagName === 'SELECT' || event.target.type === 'checkbox') form.dispatchEvent(new Event('input')); });

  /* --- Appels au serveur -------------------------------------------------- */
  function post(url, data) {
    var body = new URLSearchParams();
    body.set('_token', csrf); body.set('business', businessId);
    Object.keys(data).forEach(function (k) { body.set(k, data[k]); });
    return fetch(root + url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: body })
      .then(function (res) {
        return res.json().catch(function () { return { ok: false, message: L('Une erreur est survenue. Réessayez.', 'Something went wrong. Try again.', 'حدث خطأ. حاول من جديد.') }; })
          .then(function (json) { json.httpStatus = res.status; return json; });
      })
      .catch(function () { return { ok: false, message: L('La connexion a échoué. Réessayez.', 'The connection failed. Try again.', 'فشل الاتصال. حاول من جديد.') }; });
  }
  function toast(message, tone) {
    toastEl.textContent = message; toastEl.setAttribute('data-tone', tone || 'info');
    toastEl.classList.add('is-visible'); clearTimeout(toast.t);
    toast.t = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 4200);
  }
  function setBusy(state, label) { busy = state; if (state) setStatus('saving', label); refreshState(); }

  function save() {
    if (busy) return Promise.resolve(false);
    var invalid = fields.filter(function (f) { return !validateField(f); });
    if (invalid.length) {
      var group = invalid[0].closest('details'); if (group) group.open = true;
      invalid[0].focus(); toast(L('Remplissez les champs signalés avant d’enregistrer.', 'Fill in the highlighted fields before saving.', 'املأ الخانات المعلمة قبل الحفظ.'), 'error'); return Promise.resolve(false);
    }
    setBusy(true, L('Enregistrement…', 'Saving…', 'جار الحفظ…'));
    return post('entreprise-site', { settings: JSON.stringify(settings), expected_settings_hash: settingsHash }).then(function (r) {
      busy = false;
      if (!r.ok) { setStatus('error', L('Non enregistré', 'Not saved', 'غير محفوظ')); refreshState(); setStatus('error', L('Non enregistré', 'Not saved', 'غير محفوظ')); toast(r.message || L('Vos modifications n’ont pas pu être enregistrées.', 'Your changes could not be saved.', 'تعذر حفظ تعديلاتك.'), 'error'); if (r.httpStatus === 401) setTimeout(function () { location.href = 'connexion?theme=platform&next=build'; }, 1500); return false; }
      if (r.settings) settings = r.settings;
      settingsHash = r.settings_hash; hasSavedSettings = true; savedSnapshot = JSON.stringify(settings);
      main.setAttribute('data-settings-hash', settingsHash);
      if (r.business_name) { var title = document.querySelector('.studio-identity strong'); if (title) title.textContent = r.business_name; }
      fillForm(); refreshState(); pushPreview(true);
      toast(publishedSite ? L('Enregistré. Publiez quand vous êtes prêt·e.', 'Saved. Publish when you are ready.', 'تم الحفظ. انشر عندما تكون جاهزا.') : (r.message || L('Design enregistré.', 'Design saved.', 'تم حفظ التصميم.')), 'success');
      return true;
    });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!saveBtn.disabled) save(); }
  });

  if (publishBtn) publishBtn.addEventListener('click', function () {
    if (busy || isDirty()) return;
    if (!window.confirm(L('Publier ce design ? Les clients le verront tout de suite.', 'Publish this design? Customers will see it right away.', 'نشر هذا التصميم؟ سيراه الزبائن فورا.'))) return;
    setBusy(true, L('Publication…', 'Publishing…', 'جار النشر…'));
    post('entreprise-publier-modifications', { expected_settings_hash: settingsHash, expected_published_hash: publishedHash }).then(function (r) {
      busy = false;
      if (!r.ok) { refreshState(); setStatus('error', L('Non publié', 'Not published', 'غير منشور')); toast(r.message || L('Le design n’a pas pu être publié.', 'The design could not be published.', 'تعذر نشر التصميم.'), 'error'); return; }
      settingsHash = r.settings_hash; publishedHash = r.published_hash;
      main.setAttribute('data-published-hash', publishedHash);
      refreshState(); toast(r.message || L('Votre design est en ligne.', 'Your design is online.', 'تصميمك منشور.'), 'success');
      if (window.gsap) window.gsap.fromTo(publishBtn, { scale: .9 }, { scale: 1, duration: .6, ease: 'elastic.out(1, .4)' });
    });
  });

  if (discardBtn) discardBtn.addEventListener('click', function () {
    if (busy) return;
    if (!window.confirm(L('Annuler les modifications pas encore publiées ?', 'Discard changes that are not published yet?', 'التراجع عن التعديلات غير المنشورة؟'))) return;
    setBusy(true, L('Annulation…', 'Restoring…', 'جار التراجع…'));
    post('entreprise-annuler-modifications', { expected_settings_hash: settingsHash, expected_published_hash: publishedHash }).then(function (r) {
      busy = false;
      if (!r.ok) { refreshState(); setStatus('error', L('Non annulé', 'Not restored', 'لم يتم التراجع')); toast(r.message || L('Les modifications n’ont pas pu être annulées.', 'The changes could not be discarded.', 'تعذر التراجع عن التعديلات.'), 'error'); return; }
      settings = r.settings; settingsHash = r.settings_hash; publishedHash = r.published_hash; savedSnapshot = JSON.stringify(settings); hasSavedSettings = true;
      fillForm(); refreshState(); pushPreview(true); toast(r.message || L('Modifications annulées.', 'Changes discarded.', 'تم التراجع عن التعديلات.'), 'success');
    });
  });

  if (resetBtn) resetBtn.addEventListener('click', function () {
    if (!window.confirm(L('Revenir au design de départ ? Rien n’est enregistré avant votre clic sur « Enregistrer ».', 'Go back to the original design? Nothing is saved until you click “Save”.', 'العودة إلى التصميم الأصلي؟ لا يحفظ شيء قبل الضغط على «حفظ».'))) return;
    var keepName = settings.business_name;
    settings = clone(defaults);
    if (keepName) settings.business_name = keepName;
    fillForm(); fields.forEach(validateField); refreshState(); pushPreview(true);
    toast(L('Design de départ remis. Enregistrez pour le garder.', 'Design reset. Save to keep it.', 'تمت العودة إلى التصميم الأصلي. احفظ للاحتفاظ به.'), 'info');
  });

  /* --- Taille de l'aperçu -------------------------------------------------- */
  var SIZES = { desktop: L('Écran d’ordinateur', 'Desktop screen', 'شاشة حاسوب'), tablet: L('Tablette · 820 px', 'Tablet · 820 px', 'لوحة · 820 px'), mobile: L('Téléphone · 390 px', 'Mobile · 390 px', 'هاتف · 390 px') };
  document.querySelectorAll('[data-preview-device]').forEach(function (button) {
    button.addEventListener('click', function () {
      var device = button.getAttribute('data-preview-device');
      document.querySelectorAll('[data-preview-device]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
      frameWrap.setAttribute('data-device', device);
      if (sizeLabel) sizeLabel.textContent = SIZES[device] || '';
    });
  });

  if (previewBtn) previewBtn.addEventListener('click', function () {
    // Ouvre l'aperçu privé enregistré dans un nouvel onglet.
    if (isDirty()) toast(L('L’onglet montre le dernier design enregistré.', 'The tab shows the last saved design.', 'تعرض الصفحة آخر تصميم محفوظ.'), 'info');
    window.open(root + 'entreprise-apercu?business=' + encodeURIComponent(businessId), '_blank', 'noopener');
  });
  if (liveBtn && liveUrl) liveBtn.addEventListener('click', function () { window.open(liveUrl, '_blank', 'noopener'); });

  window.addEventListener('beforeunload', function (e) { if (isDirty() && hasSavedSettings) { e.preventDefault(); e.returnValue = ''; } });

  /* --- Démarrage --------------------------------------------------------- */
  fillForm(); refreshState();
  if (window.gsap && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    window.gsap.from('.studio-sidebar-head > *, .studio-group', { x: -20, opacity: 0, stagger: .05, duration: .8, ease: 'expo.out', clearProps: 'all' });
    window.gsap.from('.studio-frame-wrap', { y: 30, opacity: 0, scale: .98, duration: 1.1, ease: 'expo.out', clearProps: 'all' });
  }

  /* Couleurs prêtes : remplit les cinq couleurs d'un coup. */
  document.querySelectorAll('[data-palette]').forEach(function (button) {
    button.addEventListener('click', function () {
      var colors = JSON.parse(button.dataset.palette);
      Object.keys(colors).forEach(function (key) {
        var field = document.querySelector('[data-path="palette.' + key + '"]');
        if (!field) return;
        field.value = colors[key];
        field.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  });
})();
