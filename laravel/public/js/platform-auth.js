/* SYNKRA — Compléments du thème « plateforme » des pages de connexion :
   indicateur de robustesse du mot de passe et entrée animée (GSAP si présent).
   Les onglets, le mot de passe visible et Turnstile sont gérés par script.js. */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* --- Robustesse du mot de passe ----------------------------------------- */
  var meter = document.getElementById('platform-password-strength');
  var password = document.getElementById('password');
  var label = document.getElementById('platform-password-label');
  var LABELS = [L('Force du mot de passe', 'Password strength', 'قوة كلمة المرور'), L('Trop faible', 'Too weak', 'ضعيفة جدا'), L('Peut mieux faire', 'Could be better', 'يمكن تحسينها'), L('Bon mot de passe', 'Good password', 'كلمة مرور جيدة'), L('Très bon mot de passe', 'Very good password', 'كلمة مرور قوية')];

  function score(value) {
    if (!value) return 0;
    var points = 0;
    if (value.length >= 8) points++;
    if (value.length >= 12) points++;
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
    if (/\d/.test(value)) points++;
    if (/[^A-Za-z0-9]/.test(value)) points++;
    if (value.length < 8) return 1;
    return Math.max(1, Math.min(4, points - 1));
  }

  function refreshMeter() {
    if (!meter || !password) return;
    var signup = document.body.getAttribute('data-mode') === 'signup';
    meter.hidden = !signup || password.value === '';
    var s = score(password.value);
    meter.setAttribute('data-score', String(s));
    if (label) label.textContent = LABELS[s];
  }
  if (password) password.addEventListener('input', refreshMeter);
  document.addEventListener('synkra:auth-mode', refreshMeter);
  refreshMeter();

  // Pas d'animation d'entrée : le formulaire s'affiche net tout de suite.
})();
