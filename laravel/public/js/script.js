/* SYNKRA — Interactions communes des pages de connexion.
   Onglets connexion/inscription, affichage du mot de passe et widget Turnstile.
   Utilisé seul sur le thème coworking, et avant platform-auth.js sur le thème plateforme. */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  var TEST_SITE_KEY = /^[123]x0{10,}/;
  var DUMMY_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

  /* --- Afficher / masquer le mot de passe -------------------------------- */
  document.querySelectorAll('.show-password').forEach(function (button) {
    button.addEventListener('click', function () {
      var targetId = button.getAttribute('data-password-toggle');
      var input = targetId ? document.getElementById(targetId) : button.parentElement.querySelector('input');
      if (!input) return;
      var reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      button.textContent = reveal ? L('Masquer', 'Hide', 'إخفاء') : L('Afficher', 'Show', 'عرض');
      button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
      input.focus({ preventScroll: true });
    });
  });

  /* --- Turnstile ---------------------------------------------------------- */
  var rendered = new WeakSet();
  function ensureFallbackToken(container) {
    var key = container.getAttribute('data-sitekey') || '';
    if (!TEST_SITE_KEY.test(key)) return;
    var form = container.closest('form');
    if (!form || form.querySelector('input[name="cf-turnstile-response"]')) return;
    var input = document.createElement('input');
    input.type = 'hidden'; input.name = 'cf-turnstile-response'; input.value = DUMMY_TOKEN;
    form.appendChild(input);
  }
  function renderTurnstile(container) {
    if (!container || rendered.has(container) || container.offsetParent === null) return;
    if (window.turnstile && typeof window.turnstile.render === 'function') {
      rendered.add(container);
      window.turnstile.render(container, {
        sitekey: container.getAttribute('data-sitekey'),
        theme: container.getAttribute('data-theme') || 'auto',
        action: container.getAttribute('data-action') || 'signup'
      });
    }
  }
  // Clés de test Cloudflare hors production : si le script distant n'a pas pu être chargé,
  // on fournit le jeton factice accepté par le serveur de développement.
  window.addEventListener('load', function () {
    setTimeout(function () {
      if (window.turnstile) return;
      document.querySelectorAll('[data-sitekey]').forEach(ensureFallbackToken);
    }, 2500);
  });
  document.addEventListener('synkra:turnstile-ready', function () { renderTurnstile(document.getElementById('signup-turnstile')); });

  /* --- Bascule connexion / inscription ----------------------------------- */
  var form = document.getElementById('auth-form');
  if (!form) return;
  var loginTab = document.getElementById('login-tab');
  var signupTab = document.getElementById('signup-tab');
  var switchButton = document.getElementById('switch-mode');
  var platform = !!form.querySelector('input[name="theme"][value="platform"]');
  var copy = {
    login: platform
      ? { eyebrow: L('COMPTE SYNKRA', 'SYNKRA ACCOUNT', 'حساب SYNKRA'), title: L('Connectez-vous.', 'Sign in.', 'سجّل الدخول.'), description: L('Pour les clients et les entreprises.', 'For clients and businesses.', 'للزبناء والمقاولات.'), submit: L('Se connecter', 'Sign in', 'تسجيل الدخول'), switchCopy: L('Pas encore de compte ?', 'No account yet?', 'ليس لديك حساب؟'), switchLabel: L('Créer un compte', 'Create an account', 'إنشاء حساب') }
      : { eyebrow: L('BIENVENUE', 'WELCOME', 'مرحبا'), title: L('Connectez-vous.', 'Sign in.', 'سجّل الدخول.'), description: L('Pour les clients et les entreprises.', 'For clients and businesses.', 'للزبناء والمقاولات.'), submit: L('Se connecter', 'Sign in', 'تسجيل الدخول'), switchCopy: L('Pas encore de compte ?', 'No account yet?', 'ليس لديك حساب؟'), switchLabel: L('Créer un compte', 'Create an account', 'إنشاء حساب') },
    signup: platform
      ? { eyebrow: L('CRÉEZ VOTRE ENTREPRISE', 'CREATE YOUR BUSINESS', 'أنشئ مقاولتك'), title: L('Créez votre compte.', 'Create your account.', 'أنشئ حسابك.'), description: L('Un compte SYNKRA pour gérer votre entreprise. Elle sera vérifiée par notre équipe avant d’être en ligne.', 'A SYNKRA account to manage your business. Our team checks it before it goes online.', 'حساب SYNKRA لتدبير مقاولتك. يتحقق منها فريقنا قبل نشرها.'), submit: L('Créer mon compte', 'Create my account', 'إنشاء حسابي'), switchCopy: L('Déjà un compte ?', 'Already have an account?', 'لديك حساب؟'), switchLabel: L('Se connecter', 'Sign in', 'تسجيل الدخول') }
      : { eyebrow: L('VOTRE ESPACE', 'YOUR SPACE', 'فضاؤك'), title: L('Créez votre compte.', 'Create your account.', 'أنشئ حسابك.'), description: L('Un compte pour retrouver toutes vos réservations.', 'One account for all your bookings.', 'حساب واحد لجميع حجوزاتك.'), submit: L('Créer mon compte', 'Create my account', 'إنشاء حسابي'), switchCopy: L('Déjà un compte ?', 'Already have an account?', 'لديك حساب؟'), switchLabel: L('Se connecter', 'Sign in', 'تسجيل الدخول') }
  };

  function setText(id, value, html) {
    var el = document.getElementById(id);
    if (!el || value === undefined) return;
    if (html) el.innerHTML = value; else el.textContent = value;
  }

  function setMode(mode, focus) {
    var signup = mode === 'signup';
    document.body.setAttribute('data-mode', mode);
    document.getElementById('auth-action').value = mode;
    [['signup-fields', signup], ['confirm-field', signup], ['signup-extras', signup], ['forgot-password-link', !signup], ['remember-field', !signup]]
      .forEach(function (pair) { var el = document.getElementById(pair[0]); if (el) el.hidden = !pair[1]; });
    ['first-name', 'last-name', 'confirm-password', 'terms'].forEach(function (id) {
      var el = document.getElementById(id); if (el) el.required = signup;
    });
    var password = document.getElementById('password');
    if (password) password.autocomplete = signup ? 'new-password' : 'current-password';
    loginTab.classList.toggle('active', !signup); loginTab.setAttribute('aria-selected', String(!signup));
    signupTab.classList.toggle('active', signup); signupTab.setAttribute('aria-selected', String(signup));
    var target = signup ? form.getAttribute('data-signup-action') : form.getAttribute('data-login-action');
    try {
      var url = new URL(form.getAttribute('action'), window.location.href);
      url.pathname = new URL(target, window.location.href).pathname;
      if (url.searchParams.has('mode')) url.searchParams.set('mode', mode);
      form.action = url.pathname + url.search;
    } catch (e) { /* garde l'action actuelle */ }
    var c = copy[mode];
    setText('auth-eyebrow', c.eyebrow); setText('auth-title', c.title); setText('auth-description', c.description);
    setText('submit-label', c.submit); setText('switch-copy', c.switchCopy); setText('switch-mode', c.switchLabel);
    if (c.visual) setText('auth-visual-title', c.visual, true);
    document.title = (signup ? L('Créer un compte', 'Create an account', 'إنشاء حساب') : L('Connexion', 'Sign in', 'تسجيل الدخول')) + ' | SYNKRA';
    var message = document.getElementById('auth-message'); if (message) message.textContent = '';
    if (signup) {
      renderTurnstile(document.getElementById('signup-turnstile'));
      if (!window.turnstile) { var box = document.getElementById('signup-turnstile'); if (box) setTimeout(function () { ensureFallbackToken(box); }, 0); }
    }
    if (focus) { var first = document.getElementById(signup ? 'first-name' : 'email'); if (first) first.focus(); }
    document.dispatchEvent(new CustomEvent('synkra:auth-mode', { detail: { mode: mode } }));
  }

  loginTab.addEventListener('click', function () { setMode('login', true); });
  signupTab.addEventListener('click', function () { setMode('signup', true); });
  switchButton.addEventListener('click', function () { setMode(document.body.getAttribute('data-mode') === 'signup' ? 'login' : 'signup', true); });
  [loginTab, signupTab].forEach(function (tab) {
    tab.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); (tab === loginTab ? signupTab : loginTab).click(); }
    });
  });

  /* --- Vérifications avant envoi ------------------------------------------ */
  form.addEventListener('submit', function (event) {
    var message = document.getElementById('auth-message');
    var signup = document.body.getAttribute('data-mode') === 'signup';
    var problem = '';
    var email = document.getElementById('email');
    var password = document.getElementById('password');
    if (signup) {
      if (!document.getElementById('first-name').value.trim() || !document.getElementById('last-name').value.trim()) problem = L('Entrez votre prénom et votre nom.', 'Enter your first and last name.', 'أدخل اسمك الشخصي والعائلي.');
      else if (!email.value.trim() || !email.checkValidity()) problem = L('Entrez une adresse e-mail valide.', 'Enter a valid e-mail address.', 'أدخل بريدا إلكترونيا صحيحا.');
      else if (password.value.length < 8) problem = L('Le mot de passe doit avoir au moins 8 caractères.', 'The password must have at least 8 characters.', 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.');
      else if (password.value !== document.getElementById('confirm-password').value) problem = L('Les deux mots de passe sont différents.', 'The two passwords are different.', 'كلمتا المرور مختلفتان.');
      else if (!document.getElementById('terms').checked) problem = L('Acceptez les conditions pour continuer.', 'Accept the terms to continue.', 'وافق على الشروط للمتابعة.');
    } else if (!email.value.trim() || !email.checkValidity()) problem = L('Entrez une adresse e-mail valide.', 'Enter a valid e-mail address.', 'أدخل بريدا إلكترونيا صحيحا.');
    else if (!password.value) problem = L('Entrez votre mot de passe.', 'Enter your password.', 'أدخل كلمة المرور.');
    if (problem) {
      event.preventDefault();
      if (message) message.textContent = problem;
      form.classList.remove('is-shaking'); void form.offsetWidth; form.classList.add('is-shaking');
    }
  });

  setMode(document.body.getAttribute('data-mode') === 'signup' ? 'signup' : 'login', false);
})();
