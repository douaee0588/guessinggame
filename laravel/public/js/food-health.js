/*
 * Module 38 — « Ma santé » : le client coche ses maladies et allergies ; chaque plat déconseillé
 * ou à limiter pour lui est signalé, avec la raison. Les choix restent dans ce navigateur
 * (localStorage) : ils ne sont jamais envoyés à la cuisine ni au serveur.
 */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  var KEY = 'synkra-food-health';
  function load() {
    try { return JSON.parse(window.localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; }
  }
  function save(state) {
    try { window.localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) { /* stockage indisponible : on continue sans */ }
  }
  function boot() {
    var panel = document.querySelector('[data-health-profile]');
    if (!panel) return;
    var choices = Array.prototype.slice.call(panel.querySelectorAll('[data-health-choice]'));
    var hide = panel.querySelector('[data-health-hide]');
    var state = load();
    choices.forEach(function (c) { c.checked = (state.choices || []).indexOf(c.value) !== -1; });
    if (hide) hide.checked = !!state.hide;

    function apply() {
      var selected = choices.filter(function (c) { return c.checked; });
      save({ choices: selected.map(function (c) { return c.value; }), hide: !!(hide && hide.checked) });
      document.querySelectorAll('[data-dish]').forEach(function (dish) {
        var box = dish.querySelector('.food-health');
        if (!box) return;
        var avoid = (box.getAttribute('data-avoid') || '').split(' ');
        var limit = (box.getAttribute('data-limit') || '').split(' ');
        var bad = selected.filter(function (c) { return avoid.indexOf(c.value) !== -1; });
        var care = selected.filter(function (c) { return limit.indexOf(c.value) !== -1; });
        var alert = box.querySelector('[data-health-alert]');
        dish.classList.toggle('is-avoid', bad.length > 0);
        dish.classList.toggle('is-limit', bad.length === 0 && care.length > 0);
        dish.hidden = bad.length > 0 && !!(hide && hide.checked);
        if (!alert) return;
        if (bad.length) alert.textContent = L('Déconseillé pour vous : ', 'Not advised for you: ', 'غير منصوح به لك: ') + bad.map(function (c) { return c.dataset.label; }).join(', ') + '.';
        else if (care.length) alert.textContent = L('Avec modération pour vous : ', 'In moderation for you: ', 'باعتدال بالنسبة لك: ') + care.map(function (c) { return c.dataset.label; }).join(', ') + '.';
        alert.hidden = !(bad.length || care.length);
        alert.className = 'food-health-alert ' + (bad.length ? 'is-avoid' : 'is-limit');
      });
    }
    panel.addEventListener('change', apply);
    apply();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
