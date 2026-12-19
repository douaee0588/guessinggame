/* SYNKRA — Diaporama des pages de connexion : une photo par service, qui change toutes les 5 secondes. */
(function () {
  var root = document.querySelector('[data-auth-slides]');
  if (!root) return;
  var slides = root.querySelectorAll('.auth-slide');
  var dots = root.querySelectorAll('.auth-slide-dots i');
  if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var index = 0;
  setInterval(function () {
    if (document.hidden) return;
    slides[index].classList.remove('is-active'); slides[index].setAttribute('aria-hidden', 'true');
    if (dots[index]) dots[index].classList.remove('is-active');
    index = (index + 1) % slides.length;
    slides[index].classList.add('is-active'); slides[index].removeAttribute('aria-hidden');
    if (dots[index]) dots[index].classList.add('is-active');
  }, 5000);
})();
