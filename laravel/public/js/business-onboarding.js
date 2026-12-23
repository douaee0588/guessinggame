/* SYNKRA — Création d'entreprise : villes de la région choisie, compteur de la
   présentation et rappel avant de quitter un formulaire modifié. */
(function () {
  'use strict';

  // Les villes affichées sont celles de la région choisie.
  var region = document.getElementById('region');
  var city = document.getElementById('city');
  if (region && city) {
    var groups = Array.prototype.slice.call(city.querySelectorAll('optgroup'));
    var help = document.querySelector('[data-city-help]');
    var showCities = function () {
      var current = city.value;
      groups.forEach(function (g) {
        var match = g.getAttribute('data-region') === region.value;
        if (match && !g.parentNode) city.appendChild(g);
        if (!match && g.parentNode) g.parentNode.removeChild(g);
      });
      city.value = current;
      if (city.selectedIndex < 0) city.value = '';
      city.disabled = region.value === '';
      if (help) help.textContent = region.value === '' ? help.getAttribute('data-pick') : '';
    };
    region.addEventListener('change', showCities);
    showCities();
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
})();
