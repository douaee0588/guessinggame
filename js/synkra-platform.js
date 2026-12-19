/*
 * SYNKRA — page d'accueil (platform.php) : aperçu en direct du studio d'identité visuelle.
 * Aucune animation de page. Sans JavaScript, la page reste complète.
 */
(() => {
  'use strict';
  const controls = document.getElementById('controls');
  const mini = document.querySelector('.mini');
  if (!controls || !mini) return;
  const name = document.getElementById('mini-name');
  const tag = document.getElementById('mini-tag');
  const defaults = { name: 'Dar Atlas', tag: 'L’hospitalité marocaine, réservée en un clic.' };
  const apply = () => {
    const f = controls.elements;
    name.textContent = f['business-name'].value.trim() || defaults.name;
    tag.textContent = f.tagline.value.trim() || defaults.tag;
    const accent = (controls.querySelector('input[name="accent"]:checked') || {}).value || '#c4673f';
    mini.style.setProperty('--accent', accent);
    mini.dataset.style = f.style.value;
  };
  controls.addEventListener('input', apply);
  controls.addEventListener('change', apply);
  controls.addEventListener('reset', () => setTimeout(apply, 0));
  const buttons = document.querySelectorAll('.device-picker [data-device]');
  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
      mini.dataset.device = button.dataset.device;
    });
  });
  apply();
})();
