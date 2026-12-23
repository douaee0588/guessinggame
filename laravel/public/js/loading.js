/* SYNKRA — Voile de chargement pour les formulaires marqués data-loading-form.
   Empêche aussi le double envoi. Annulé si la validation native échoue,
   si un confirm() est refusé, ou si l'utilisateur revient en arrière (bfcache). */
(function () {
  'use strict';
  var overlay = null;
  var DEFAULT_MESSAGE = ({ en: 'One moment', ar: 'لحظة من فضلك' })[document.documentElement.lang] || 'Un instant';

  function build() {
    if (overlay) return overlay;
    overlay = document.createElement('div');
    overlay.className = 'synkra-loading';
    overlay.setAttribute('role', 'status');
    overlay.setAttribute('aria-live', 'polite');
    overlay.innerHTML = '<div class="synkra-loading-card"><div class="synkra-loading-mark" aria-hidden="true"><span></span><span></span><span></span></div>' +
      '<p class="synkra-loading-text"></p></div>';
    document.body.appendChild(overlay);
    return overlay;
  }

  function show(form) {
    var el = build();
    var message = form.getAttribute('data-loading-message') || DEFAULT_MESSAGE;
    var text = el.querySelector('.synkra-loading-text');
    text.textContent = message.replace(/[.…]+$/, '');
    text.className = 'synkra-loading-text synkra-loading-dots';
    if (form.getAttribute('data-loading-context') === 'business') el.setAttribute('data-tone', 'light');
    form.setAttribute('aria-busy', 'true');
    requestAnimationFrame(function () { el.classList.add('is-visible'); });
  }

  function hide() {
    if (overlay) overlay.classList.remove('is-visible');
    document.querySelectorAll('form[aria-busy="true"]').forEach(function (f) { f.removeAttribute('aria-busy'); });
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-loading-form')) return;
    // Laisse d'abord les autres gestionnaires (confirm(), validation) décider.
    setTimeout(function () {
      if (event.defaultPrevented) return;
      if (form.getAttribute('aria-busy') === 'true') return;
      show(form);
    }, 0);
  }, false);

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form instanceof HTMLFormElement && form.getAttribute('aria-busy') === 'true') event.preventDefault();
  }, true);

  window.addEventListener('pageshow', hide);
  window.SynkraLoading = { show: function (form) { show(form || document.createElement('form')); }, hide: hide };
})();
