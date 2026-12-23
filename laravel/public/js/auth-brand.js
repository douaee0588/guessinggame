/* SYNKRA — La phrase du logo change de langue toutes les 4,5 secondes : anglais, français, darija. */
(function () {
  var root = document.querySelector('[data-auth-brand]');
  if (!root) return;
  var lines = root.querySelectorAll('.auth-brand-line');
  if (lines.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var index = 0;
  setInterval(function () {
    if (document.hidden) return;
    var leaving = lines[index];
    leaving.classList.remove('is-active'); leaving.classList.add('is-leaving'); leaving.setAttribute('aria-hidden', 'true');
    setTimeout(function () { leaving.classList.remove('is-leaving'); }, 700);
    index = (index + 1) % lines.length;
    lines[index].classList.add('is-active'); lines[index].removeAttribute('aria-hidden');
  }, 4500);
})();
