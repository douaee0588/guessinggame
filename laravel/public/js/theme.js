/* SYNKRA — bouton clair / sombre : le choix est gardé un an dans un cookie. */
(function () {
  'use strict';
  if (window.synkraTheme) return;
  window.synkraTheme = true;
  var html = document.documentElement;
  function set(dark, save) {
    if (dark) html.setAttribute('data-theme', 'dark'); else html.removeAttribute('data-theme');
    if (save) document.cookie = 'synkra_theme=' + (dark ? 'dark' : 'light') + ';path=/;max-age=31536000;samesite=lax' + (location.protocol === 'https:' ? ';secure' : '');
    document.querySelectorAll('[data-theme-switch]').forEach(function (b) { b.setAttribute('aria-pressed', dark ? 'true' : 'false'); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-theme-switch]');
    if (b) set(html.getAttribute('data-theme') !== 'dark', true);
  });
  // Retour avec la flèche du navigateur : la page gardée en mémoire suit le dernier choix.
  window.addEventListener('pageshow', function () { set(/(?:^|; )synkra_theme=dark/.test(document.cookie), false); });
})();
