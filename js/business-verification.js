/* SYNKRA — Dossier de vérification : champ « autre structure », nom du fichier choisi,
   glisser-déposer, contrôle de taille avant envoi et animation du pourcentage. */
(function () {
  'use strict';
  var MAX_BYTES = 5 * 1024 * 1024;
  var ALLOWED = /\.(pdf|jpe?g|png)$/i;

  var structure = document.getElementById('legal-structure');
  var otherField = document.getElementById('other-structure-field');
  var otherInput = document.getElementById('legal-structure-other');
  function syncStructure() {
    if (!structure || !otherField) return;
    var isOther = structure.value === 'other';
    otherField.hidden = !isOther;
    if (otherInput) otherInput.required = isOther;
  }
  if (structure) { structure.addEventListener('change', syncStructure); syncStructure(); }

  var uploadForm = document.querySelector('[data-upload-form]');
  var fileInput = document.getElementById('supporting-document');
  var fileLabel = document.getElementById('selected-file-name');
  var defaultLabel = fileLabel ? fileLabel.textContent : '';
  function describe(file) {
    if (!file) return defaultLabel;
    var size = file.size >= 1048576 ? (file.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(file.size / 1024)) + ' KB';
    return file.name + ' · ' + size;
  }
  function validate(file) {
    if (!file) return '';
    if (!ALLOWED.test(file.name)) return 'Choose a PDF, JPEG or PNG file.';
    if (file.size > MAX_BYTES) return 'This file is larger than 5 MB.';
    return '';
  }
  if (fileInput && fileLabel) {
    fileInput.addEventListener('change', function () {
      var file = fileInput.files && fileInput.files[0];
      var problem = validate(file);
      fileInput.setCustomValidity(problem);
      fileLabel.textContent = problem || describe(file);
      fileLabel.style.color = problem ? '#ffaaa1' : '';
    });
  }
  if (uploadForm && fileInput) {
    ['dragenter', 'dragover'].forEach(function (type) {
      uploadForm.addEventListener(type, function (e) { e.preventDefault(); uploadForm.classList.add('is-dragging'); });
    });
    ['dragleave', 'drop'].forEach(function (type) {
      uploadForm.addEventListener(type, function (e) { e.preventDefault(); uploadForm.classList.remove('is-dragging'); });
    });
    uploadForm.addEventListener('drop', function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      try { fileInput.files = e.dataTransfer.files; } catch (_) { return; }
      fileInput.dispatchEvent(new Event('change'));
    });
  }

  // Le compteur de complétude monte jusqu'à sa valeur.
  var counter = document.querySelector('.completeness-head strong');
  var progress = document.querySelector('.completeness-card progress');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (counter && progress && !reduce) {
    var target = parseInt(progress.value, 10) || 0;
    var start = null;
    progress.value = 0;
    requestAnimationFrame(function step(ts) {
      if (start === null) start = ts;
      var t = Math.min(1, (ts - start) / 1100);
      var eased = 1 - Math.pow(1 - t, 3);
      var value = Math.round(target * eased);
      counter.textContent = value + '%';
      progress.value = value;
      if (t < 1) requestAnimationFrame(step);
    });
  }

  if (window.gsap && !reduce) {
    window.gsap.from('.verification-card', { y: 24, opacity: 0, stagger: .08, duration: .9, ease: 'expo.out', clearProps: 'all' });
  }
})();
