/*
 * Module 37 — formulaire de l'agence : quand l'agence choisit le modèle exact de sa voiture,
 * on n'affiche que les teintes d'usine de ce modèle et on propose catégorie, places, carburant et boîte.
 * Sans JavaScript, le serveur vérifie de toute façon que la teinte appartient au modèle.
 */
(function () {
  'use strict';
  function sync(block, fillDefaults) {
    var select = block.querySelector('[data-car-model]');
    var key = select.value;
    var other = block.querySelector('[data-other-model]');
    if (other) other.hidden = key !== '';
    block.querySelectorAll('[data-colors-for]').forEach(function (group) {
      var on = group.getAttribute('data-colors-for') === key;
      group.hidden = !on;
      group.querySelectorAll('input').forEach(function (input) {
        input.disabled = !on;
        if (!on) input.checked = false;
      });
    });
    if (!fillDefaults || key === '') return;
    var opt = select.options[select.selectedIndex];
    var form = block.closest('form');
    ['category', 'seats', 'fuel', 'transmission'].forEach(function (name) {
      var field = form && form.elements[name];
      if (field && opt.dataset[name]) field.value = opt.dataset[name];
    });
  }
  function boot() {
    document.querySelectorAll('[data-car-look]').forEach(function (block) {
      sync(block, false);
      block.querySelector('[data-car-model]').addEventListener('change', function () { sync(block, true); });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
