/* SYNKRA — Documents légaux : le champ « autre statut » apparaît seulement quand il sert. */
(function () {
  'use strict';
  var structure = document.getElementById('legal-structure');
  var field = document.getElementById('other-structure-field');
  var other = document.getElementById('legal-structure-other');
  if (!structure || !field || !other) return;
  var sync = function () { field.hidden = structure.value !== 'other'; other.required = !field.hidden; };
  structure.addEventListener('change', sync);
  sync();
})();
