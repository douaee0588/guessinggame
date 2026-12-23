/* SYNKRA — Vitrine rotative des objets 3D sur les pages de connexion.
   Module ES : chargé avec type="module", donc différé et en mode strict. */
const root = document.querySelector('[data-auth-showcase]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (root) {
  const objects = Array.from(root.querySelectorAll('.auth-object'));
  const stage = root.querySelector('.auth-object-stage');
  let index = Math.max(0, objects.findIndex((el) => el.classList.contains('is-active')));
  let timer = null;

  const show = (next) => {
    if (next === index || !objects[next]) return;
    const leaving = objects[index];
    leaving.classList.remove('is-active');
    leaving.classList.add('is-leaving');
    setTimeout(() => leaving.classList.remove('is-leaving'), 1200);
    objects[next].classList.add('is-active');
    index = next;
  };

  const start = () => {
    if (reduceMotion || objects.length < 2 || timer) return;
    timer = setInterval(() => show((index + 1) % objects.length), 5200);
  };
  const stop = () => { clearInterval(timer); timer = null; };

  // Préchargement discret des images suivantes.
  objects.forEach((img) => { if (!img.complete) img.decode?.().catch(() => {}); });

  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
  root.addEventListener('click', () => { stop(); show((index + 1) % objects.length); start(); });

  // Parallaxe douce au pointeur.
  if (stage && !reduceMotion && window.matchMedia('(pointer: fine)').matches) {
    let frame = 0;
    root.addEventListener('pointermove', (event) => {
      const rect = root.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        stage.style.transform = `rotateY(${x * 14}deg) rotateX(${-y * 10}deg) translate3d(${x * 12}px, ${y * 12}px, 0)`;
      });
    });
    root.addEventListener('pointerleave', () => { stage.style.transform = ''; });
    stage.style.transition = 'transform .6s cubic-bezier(.2,.8,.2,1)';
  }

  start();
}
