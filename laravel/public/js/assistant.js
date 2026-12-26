/* SYNKRA — Assistant intégré.
   Les boutons répondent localement ; une question écrite librement part vers la route « assistant »,
   qui répond seulement sur les services du site. Pour un propriétaire, interroge aussi la route « assistant » pour un résumé en direct de son entreprise.
   Tout le contenu est inséré avec textContent : rien n'est interprété comme du HTML. */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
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
  var base = config.base || '';
  var history = [];

  /* --- Base de connaissances -------------------------------------------- */
  // Chaque réponse : liste de blocs { p: texte } ou { list: [...] } ou { link: [libellé, url] }.
  var KB = [
    { id: 'start', label: L('Comment commencer ?', 'How do I start?', 'كيف أبدأ؟'), keys: ['commenc', 'créer', 'start', 'begin', 'create', 'new business', 'أنشئ', 'إنشاء', 'ابدأ'],
      answer: [{ p: L('Créer votre entreprise se fait en cinq étapes :', 'Creating a business takes five steps:', 'إنشاء مقاولتك يتم في خمس مراحل:') },
        { list: [L('Choisissez votre métier.', 'Choose your trade.', 'اختر مهنتك.'), L('Remplissez toutes les informations.', 'Fill in all the information.', 'املأ كل المعلومات.'), L('Ajoutez vos documents légaux : ils sont obligatoires.', 'Add your legal documents: they are required.', 'أضف وثائقك القانونية: هي إلزامية.'), L('Préparez votre page.', 'Prepare your page.', 'جهز صفحتك.'), L('Envoyez le dossier à SYNKRA.', 'Send the application to SYNKRA.', 'أرسل الملف إلى SYNKRA.')] },
        { link: [L('Créer une entreprise', 'Create a business', 'إنشاء مقاولة'), 'business-onboarding'] }] },
    { id: 'verify', label: L('Documents légaux', 'Legal documents', 'الوثائق القانونية'), keys: ['document', 'vérif', 'verif', 'légal', 'legal', 'approv', 'ice', 'registre', 'cin', 'dossier', 'وثائق', 'تحقق'],
      answer: [{ p: L('Il faut trois papiers et une photo (PDF, JPEG ou PNG, 5 Mo au maximum) :', 'You need three papers and one photo (PDF, JPEG or PNG, 5 MB maximum):', 'تحتاج ثلاث وثائق وصورة (PDF أو JPEG أو PNG، 5 ميغابايت كحد أقصى):') },
        { list: [L('Votre carte nationale.', 'Your national ID card.', 'بطاقتك الوطنية.'), L('Le registre de commerce ou la carte d’auto-entrepreneur.', 'The trade register or auto-entrepreneur card.', 'السجل التجاري أو بطاقة المقاول الذاتي.'), L('Un document fiscal avec votre ICE.', 'A tax document with your ICE.', 'وثيقة ضريبية تحمل رقم ICE.'), L('Une vraie photo de votre lieu, équipe ou véhicules.', 'A real photo of your place, team or vehicles.', 'صورة حقيقية لمحلك أو فريقك أو سياراتك.')] },
        { p: L('Chaque papier est contrôlé tout de suite. L’équipe SYNKRA donne ensuite la réponse finale par e-mail.', 'Each paper is checked right away. The SYNKRA team then gives the final answer by email.', 'تتم مراقبة كل وثيقة فورا، ثم يرسل فريق SYNKRA الجواب النهائي بالبريد الإلكتروني.') }] },
    { id: 'publish', label: L('Publier ma page', 'Publishing my page', 'نشر صفحتي'), keys: ['publi', 'en ligne', 'online', 'live', 'site', 'page', 'نشر'],
      answer: [{ p: L('Votre page se publie quand l’entreprise est approuvée, les informations complètes, le design enregistré et les horaires remplis.', 'You can publish once the business is approved, the information complete, the design saved and the hours set.', 'تنشر صفحتك بعد الموافقة على المقاولة وإكمال المعلومات وحفظ التصميم وتحديد الأوقات.') },
        { p: L('Ensuite, chaque changement de design reste privé jusqu’à votre clic sur « Publier ».', 'After that, each design change stays private until you click “Publish”.', 'بعد ذلك يبقى كل تعديل خاصا حتى تضغط على «نشر».') }] },
    { id: 'reservations', label: L('Réservations', 'Bookings', 'الحجوزات'), keys: ['réserv', 'reserv', 'book', 'demande', 'request', 'confirm', 'refus', 'حجز', 'طلب'],
      answer: [{ p: L('Le client envoie une demande et vous répondez depuis votre espace pro.', 'The customer sends a request and you answer from your pro space.', 'يرسل الزبون طلبا وتجيبه من فضائك المهني.') },
        { list: [L('Confirmer : le créneau est bloqué pour les autres.', 'Confirm: the slot is blocked for others.', 'تأكيد: يحجز الوقت أمام الآخرين.'), L('Refuser : le créneau est libre tout de suite.', 'Refuse: the slot is free right away.', 'رفض: يصبح الوقت متاحا فورا.')] },
        { p: L('Le client reçoit un e-mail avec votre réponse.', 'The customer gets an email with your answer.', 'يتوصل الزبون ببريد إلكتروني يحمل جوابك.') }] },
    { id: 'resources', label: L('Prestations et prix', 'Services and prices', 'الخدمات والأسعار'), keys: ['prix', 'prestation', 'salle', 'capacit', 'price', 'resource', 'space', 'room', 'ثمن', 'خدمة'],
      answer: [{ p: L('Ajoutez vos prestations avec leur prix et leurs photos. Seules celles qui sont actives sont visibles par les clients.', 'Add your services with their price and photos. Customers only see the active ones.', 'أضف خدماتك بأسعارها وصورها. يرى الزبائن النشطة فقط.') },
        { p: L('Changer un prix ne modifie jamais une réservation déjà faite.', 'Changing a price never changes an existing booking.', 'تغيير الثمن لا يغير حجزا سابقا.') }] },
    { id: 'hours', label: L('Horaires', 'Opening hours', 'الأوقات'), keys: ['horaire', 'heure', 'ouvert', 'ferm', 'hour', 'open', 'close', 'أوقات', 'ساعة'],
      answer: [{ p: L('Vos horaires disent quand les clients peuvent réserver. Tout est à l’heure du Maroc.', 'Your hours decide when customers can book. Everything uses Moroccan time.', 'تحدد أوقاتك متى يمكن للزبائن الحجز. كل شيء بتوقيت المغرب.') }] },
    { id: 'design', label: L('Studio de ma page', 'My page studio', 'استوديو صفحتي'), keys: ['design', 'studio', 'couleur', 'logo', 'color', 'colour', 'font', 'theme', 'تصميم'],
      answer: [{ p: L('Changez les couleurs, l’écriture, la grande photo et les textes, avec un aperçu immédiat.', 'Change colours, fonts, the main photo and texts, with an instant preview.', 'غير الألوان والخط والصورة الكبيرة والنصوص مع معاينة فورية.') },
        { p: L('Tout reste privé tant que vous n’avez pas publié.', 'Everything stays private until you publish.', 'يبقى كل شيء خاصا حتى تنشر.') }] },
    { id: 'security', label: L('Mon compte', 'My account', 'حسابي'), keys: ['mot de passe', 'sécurit', 'compte', 'password', 'security', 'account', 'email', 'كلمة', 'حساب'],
      answer: [{ p: L('Changer votre mot de passe déconnecte vos autres appareils.', 'Changing your password signs out your other devices.', 'تغيير كلمة المرور يسجل خروج أجهزتك الأخرى.') },
        { link: [L('Ouvrir mon compte', 'Open my account', 'فتح حسابي'), 'account?theme=platform'] }] },
    { id: 'pricing', label: L('C’est gratuit ?', 'Is it free?', 'هل هو مجاني؟'), keys: ['gratuit', 'tarif', 'commission', 'payer', 'free', 'cost', 'pay', 'مجاني'],
      answer: [{ p: L('Créer un compte, une entreprise et sa page est gratuit. SYNKRA n’encaisse pas les paiements à votre place.', 'Creating an account, a business and its page is free. SYNKRA does not collect payments for you.', 'إنشاء الحساب والمقاولة وصفحتها مجاني. SYNKRA لا يحصل المدفوعات بدلا عنك.') }] }
  ];
  var SUMMARY = { id: 'summary', label: L('Résumé de mon entreprise', 'Summarise my business', 'ملخص مقاولتي') };

  /* --- Rendu -------------------------------------------------------------- */
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
  /* Seulement des pages de ce site : jamais une adresse extérieure. */
  function isPage(href) { try { return new URL(href, base).href.indexOf(base) === 0; } catch (e) { return false; } }
  function scroll() { log.scrollTop = log.scrollHeight; }
  /* Écriture en direct : les mots de la réponse arrivent l'un après l'autre, puis les liens et les chiffres.
     Un lecteur d'écran lit la réponse une seule fois, à la fin (aria-busy). */
  var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finish = null;
  function write(bubble) {
    if (finish) finish();
    var words = [], late = [];
    Array.prototype.forEach.call(bubble.children, function (part) {
      var texts = part.tagName === 'UL' ? Array.prototype.slice.call(part.children) : [part];
      if (part.querySelector('a') || part.tagName === 'DIV') { part.hidden = true; late.push([words.length, part]); return; }
      texts.forEach(function (node) {
        var tokens = node.textContent.match(/\s*\S+/g) || [];
        node.textContent = ''; node.hidden = true;
        tokens.forEach(function (w) { words.push([node, w]); });
      });
    });
    var i = 0, timer = null;
    // Une longue réponse s'écrit plus vite : jamais plus de sept secondes environ.
    var pace = Math.max(18, Math.min(75, 7000 / Math.max(1, words.length)));
    function put() { var w = words[i++]; w[0].hidden = false; w[0].appendChild(document.createTextNode(w[1])); }
    function showLate() { late = late.filter(function (l) { if (l[0] > i) return true; l[1].hidden = false; return false; }); }
    function end() { clearTimeout(timer); while (i < words.length) put(); showLate(); bubble.classList.remove('is-writing'); log.removeAttribute('aria-busy'); finish = null; scroll(); }
    function next() {
      if (i >= words.length) { end(); return; }
      put(); showLate(); scroll();
      // Une petite pause après une phrase, comme quelqu'un qui écrit.
      timer = setTimeout(next, pace * (/[.!?؟:]$/.test(words[i - 1][1]) ? 3 : .7 + Math.random() * .6));
    }
    finish = end;
    bubble.classList.add('is-writing'); log.setAttribute('aria-busy', 'true');
    next();
  }
  function say(blocks, from) {
    if (from === 'user' && finish) finish();
    var bubble = el('div', 'assistant-msg ' + (from === 'user' ? 'from-user' : 'from-bot'));
    bubble.dir = 'auto';
    (Array.isArray(blocks) ? blocks : [{ p: String(blocks) }]).forEach(function (b) {
      if (b.p) bubble.appendChild(el('p', '', b.p));
      if (b.list) { var ul = el('ul'); b.list.forEach(function (t) { ul.appendChild(el('li', '', t)); }); bubble.appendChild(ul); }
      if (b.link && isPage(b.link[1])) { var p = el('p'); var a = el('a', '', b.link[0] + ' →'); a.href = new URL(b.link[1], base).href; p.appendChild(a); bubble.appendChild(p); }
      if (b.node) bubble.appendChild(b.node);
    });
    log.appendChild(bubble); scroll();
    if (from !== 'user' && !calm) write(bubble);
    return bubble;
  }
  function typing() { var t = el('div', 'assistant-msg from-bot is-typing'); t.setAttribute('aria-label', L('SYNKRA réfléchit', 'SYNKRA is thinking', 'SYNKRA يفكر')); t.append(el('i'), el('i'), el('i'), el('span', '', L('Je réfléchis…', 'Thinking…', 'أفكر…'))); log.appendChild(t); scroll(); return t; }
  function reply(blocks, delay) { var t = typing(); setTimeout(function () { t.remove(); say(blocks); }, delay || 900); }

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
    if (!business.id) { reply([{ p: L('Choisissez une de vos entreprises ci-dessus.', 'Choose one of your businesses above.', 'اختر إحدى مقاولاتك أعلاه.') }]); return; }
    var t = typing();
    fetch(base + (config.endpoint), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf || '' },
      body: JSON.stringify({ intent: 'summary', business_public_id: business.id })
    }).then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (r) {
        t.remove();
        if (!r.ok) { say([{ p: (r.data && r.data.message) || L('Je n’arrive pas à charger cette entreprise.', 'I could not load this business right now.', 'تعذر تحميل هذه المقاولة.') }]); return; }
        var d = r.data;
        var stats = el('div', 'assistant-stats');
        [[d.pending, L('à confirmer', 'to confirm', 'في انتظار التأكيد')], [d.upcoming, L('confirmées à venir', 'upcoming confirmed', 'مؤكدة قادمة')], [d.next_week, L('dans les 7 jours', 'in the next 7 days', 'خلال 7 أيام')], [d.resources_active + '/' + d.resources_total, L('prestations actives', 'active services', 'خدمات نشطة')]].forEach(function (s) {
          var box = el('div'); box.append(el('strong', '', String(s[0])), el('span', '', s[1])); stats.appendChild(box);
        });
        var status = d.published ? (d.operational === 'active' ? L('est en ligne', 'is online', 'منشورة') : L('est hors ligne', 'is offline', 'غير منشورة')) : (d.verification === 'approved' ? L('est approuvée, sa page est à publier', 'is approved, its page can be published', 'مقبولة وصفحتها جاهزة للنشر') : L('n’est pas encore approuvée', 'is not approved yet', 'لم تتم الموافقة عليها بعد'));
        var blocks = [{ p: d.business + ' ' + status + '.' }, { node: stats }];
        if (d.pending > 0 && d.next_hold_expires_at) {
          blocks.push({ p: L('Prochaine demande : répondez avant le ', 'Next request: answer before ', 'الطلب القادم: أجب قبل ') + new Date(d.next_hold_expires_at).toLocaleString(LANG === 'ar' ? 'ar-MA' : LANG, { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Casablanca' }) + '.' });
          blocks.push({ link: [L('Voir les demandes', 'View requests', 'عرض الطلبات'), 'business-dashboard?business=' + encodeURIComponent(business.id) + '#reservations'] });
        }
        if (d.todo && d.todo.length) blocks.push({ p: L('À faire :', 'To do:', 'للإنجاز:') }, { list: d.todo.map(function (x) { return x.label + (x.required ? '' : L(' (conseillé)', ' (recommended)', ' (مستحسن)')) + ' — ' + x.detail; }) });
        else blocks.push({ p: L('Tout est prêt. ✓', 'Everything is ready. ✓', 'كل شيء جاهز. ✓') });
        say(blocks);
      })
      .catch(function () { t.remove(); say([{ p: L('La connexion a échoué. Réessayez.', 'The connection failed. Try again.', 'فشل الاتصال. حاول من جديد.') }]); });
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
    if (!id) { question(text); return; }
    var item = KB.filter(function (k) { return k.id === id; })[0];
    if (item) reply(item.answer);
  }

  /* Question libre : le serveur répond ; sans réponse, on cherche dans les questions fréquentes. */
  function question(text) {
    var t = typing();
    var asked = Date.now();
    var button = form.querySelector('button[type=submit]');
    button.disabled = true;
    fetch(base + (config.endpoint), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf || '' },
      body: JSON.stringify({ intent: 'question', question: text, history: history.slice(-6) })
    }).then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      // Un court temps de réflexion, même si le serveur répond tout de suite.
      .then(function (r) { return new Promise(function (done) { setTimeout(function () { done(r); }, Math.max(0, 900 - (Date.now() - asked))); }); })
      .then(function (r) {
        t.remove();
        if (!r.ok && r.data && r.data.message) { say([{ p: r.data.message }]); return; }
        // Les questions fréquentes de l'espace pro ne servent que si le serveur n'a rien trouvé.
        var item = r.data.source === 'ai' || r.data.off || (r.data.sure && r.data.source !== 'none') || (!owner && !asksHow(text)) ? null : match(text);
        if (r.ok && r.data.text && !item) {
          var blocks = r.data.text.split(/\n+/).map(function (line) { return { p: line }; });
          (r.data.links || []).forEach(function (l) { blocks.push({ link: l }); });
          say(blocks).dir = r.data.dir || 'auto';
          if (r.data.source !== 'none' && !r.data.off) history.push({ role: 'user', content: text }, { role: 'assistant', content: r.data.text });
        } else if (item) say(item.answer);
      })
      .catch(function () { t.remove(); say([{ p: L('La connexion a échoué. Réessayez.', 'The connection failed. Try again.', 'فشل الاتصال. حاول من جديد.') }]); })
      .then(function () { button.disabled = false; });
  }
  function asksHow(text) { return /comment|how|créer|creer|create|document|publi|gratuit|free|compte|account|كيف|وثائق|مجاني/i.test(text); }

  /* --- Ouverture / fermeture --------------------------------------------- */
  function open() {
    panel.hidden = false; toggle.setAttribute('aria-expanded', 'true');
    if (!started) {
      started = true; renderChips();
      var hello = owner
        ? (business.name ? L('Bonjour ! Je peux résumer ', 'Hello! I can summarise ', 'مرحبا! يمكنني تلخيص ') + business.name + L(' ou répondre à vos questions.', ' or answer your questions.', ' أو الإجابة عن أسئلتك.') : L('Bonjour ! Choisissez une entreprise pour son résumé, ou posez votre question.', 'Hello! Pick a business for its summary, or ask your question.', 'مرحبا! اختر مقاولة لعرض ملخصها أو اطرح سؤالك.'))
        : L('Bonjour ! Écrivez votre question : un plat, une voiture, un prix, une ville, ou comment créer votre entreprise.', 'Hello! Type your question: a dish, a car, a price, a city, or how to create your business.', 'مرحبا! اكتب سؤالك: طبق أو سيارة أو ثمن أو مدينة أو كيفية إنشاء مقاولتك.');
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
    input.value = ''; ask(text.slice(0, 400));
  });
  if (picker) picker.addEventListener('change', function () {
    var chosen = (config.businesses || []).filter(function (b) { return b.id === picker.value; })[0];
    business = chosen || { id: '', name: '' };
    if (chosen) ask(SUMMARY.label + ' : ' + chosen.name, 'summary');
  });
})();
