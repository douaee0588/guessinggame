/* SYNKRA — Compléments du thème « plateforme » des pages de connexion :
   indicateur de robustesse du mot de passe et entrée animée (GSAP si présent).
   Les onglets, le mot de passe visible et Turnstile sont gérés par script.js. */
(function () {
  'use strict';
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* --- Robustesse du mot de passe ----------------------------------------- */
  var meter = document.getElementById('platform-password-strength');
  var password = document.getElementById('password');
  var label = document.getElementById('platform-password-label');
  var LABELS = ['Password strength', 'Too weak', 'Could be stronger', 'Good password', 'Strong password'];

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

  /* --- Entrée animée ------------------------------------------------------ */
  if (reduceMotion || typeof window.gsap === 'undefined') return;
  var gsap = window.gsap;
  var card = document.querySelector('.platform-auth-page .auth-card');
  var copy = document.querySelector('.platform-auth-visual-copy');
  var tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
  tl.from('.platform-auth-header', { y: -24, opacity: 0, duration: .9 })
    .from('.platform-auth-page .auth-visual', { clipPath: 'inset(8% 8% 8% 8% round 30px)', opacity: 0, duration: 1.4 }, 0.05);
  if (copy) tl.from(copy.children, { y: 40, opacity: 0, stagger: .12, duration: 1.1 }, 0.35);
  if (card) {
    tl.from(card, { y: 30, opacity: 0, duration: 1.1 }, 0.2)
      .from(card.querySelectorAll('.eyebrow, h2, .auth-description, .auth-tabs, form > *, .auth-switch'), { y: 14, opacity: 0, stagger: .035, duration: .8 }, 0.45);
  }

  // Légère inclinaison de la carte qui suit le pointeur.
  if (card && window.matchMedia('(pointer: fine)').matches) {
    var qx = gsap.quickTo(card, 'rotationY', { duration: .8, ease: 'power3' });
    var qy = gsap.quickTo(card, 'rotationX', { duration: .8, ease: 'power3' });
    gsap.set(card, { transformPerspective: 1200 });
    window.addEventListener('pointermove', function (e) {
      var x = e.clientX / window.innerWidth - .5;
      var y = e.clientY / window.innerHeight - .5;
      qx(x * 3); qy(-y * 3);
    });
  }
})();
