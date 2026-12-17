/* SYNKRA — Assistant de création d'entreprise : effet de profondeur sur les cartes
   de modèles, mise en majuscules du code pays, suggestion du fuseau horaire et
   rappel avant de quitter un formulaire modifié. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Inclinaison des cartes de modèles qui suit le pointeur.
  if (!reduce && window.matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('.template-card.is-available').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - .5;
        var y = (e.clientY - r.top) / r.height - .5;
        card.style.transform = 'perspective(1100px) rotateY(' + (x * 6) + 'deg) rotateX(' + (-y * 6) + 'deg) translateY(-6px)';
      });
      card.addEventListener('pointerleave', function () { card.style.transform = ''; });
    });
  }

  var country = document.getElementById('country-code');
  if (country) country.addEventListener('input', function () { country.value = country.value.replace(/[^a-z]/gi, '').toUpperCase().slice(0, 2); });

  var zone = document.getElementById('time-zone');
  if (zone && !zone.value) {
    try { zone.value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'Africa/Casablanca'; } catch (_) { zone.value = 'Africa/Casablanca'; }
  }

  var form = document.querySelector('.business-details-form');
  if (form) {
    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    var description = document.getElementById('description');
    if (description) {
      var counter = document.createElement('small');
      var max = parseInt(description.getAttribute('maxlength'), 10) || 5000;
      var update = function () { counter.textContent = description.value.length + ' / ' + max; };
      description.insertAdjacentElement('afterend', counter); update();
      description.addEventListener('input', update);
    }
  }

  if (window.gsap && !reduce) {
    var gsap = window.gsap;
    gsap.from('.onboarding-intro > *', { y: 30, opacity: 0, stagger: .08, duration: 1, ease: 'expo.out', clearProps: 'all' });
    gsap.from('.template-card, .business-details-form, .review-card', { y: 40, opacity: 0, stagger: .1, duration: 1.1, delay: .15, ease: 'expo.out', clearProps: 'all' });
  }
})();
