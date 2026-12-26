/* SYNKRA — aperçu privé du studio : applique en direct les textes, la photo et les couleurs de l'entreprise. */
(() => {
  'use strict';
  const root = document.documentElement;
  root.classList.replace('module-no-js', 'module-js');
  document.addEventListener('click', (event) => { if (event.target.closest('a, button')) event.preventDefault(); }, true);
  const photosNode = document.querySelector('[data-preview-photos]');
  let photos = {};
  try { photos = JSON.parse(photosNode.dataset.previewPhotos); } catch (e) { photos = {}; }
  const read = (obj, path) => path.split('.').reduce((value, key) => (value == null ? undefined : value[key]), obj);
  const names = { primary: ['--module-accent', '--module-accent-strong', '--module-gradient'], background: ['--module-bg'], text: ['--module-ink'] };
  const apply = (settings) => {
    if (!settings || typeof settings !== 'object') return;
    const palette = settings.palette || {};
    const platform = String(palette.primary).toLowerCase() === '#2437c6';
    Object.entries(names).forEach(([key, variables]) => variables.forEach((name) => {
      if (platform || root.dataset.theme === 'dark' || !/^#[0-9a-f]{6}$/i.test(palette[key] || '')) root.style.removeProperty(name);
      else root.style.setProperty(name, palette[key]);
    }));
    document.querySelectorAll('[data-bind]').forEach((node) => {
      const value = read(settings, node.dataset.bind);
      if (typeof value === 'string') node.textContent = value;
    });
    const photo = photos[read(settings, 'hero.image')];
    if (photo) document.querySelectorAll('.module-hero-icon.has-photo img').forEach((img) => { img.src = photo; });
  };
  window.addEventListener('message', (event) => {
    if (event.origin === window.location.origin && event.data && event.data.type === 'synkra:studio-settings') apply(event.data.settings);
  });
  if (window.parent !== window) window.parent.postMessage({ type: 'synkra:preview-ready' }, window.location.origin);
})();
