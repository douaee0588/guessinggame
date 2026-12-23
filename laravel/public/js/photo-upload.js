/* SYNKRA — Photos : la photo choisie est réduite dans le navigateur (envoi rapide, sans position GPS) avant l'envoi. */
(function () {
  'use strict';
  function shrink(file) {
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
      var ratio = Math.min(1, 1800 / Math.max(bitmap.width, bitmap.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(bitmap.width * ratio);
      canvas.height = Math.round(bitmap.height * ratio);
      var context = canvas.getContext('2d');
      context.fillStyle = '#ffffff';
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      return new Promise(function (done) { canvas.toBlob(done, 'image/jpeg', 0.86); });
    }).then(function (blob) {
      return blob ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;
    });
  }
  document.addEventListener('change', function (event) {
    var input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.hasAttribute('data-photo-input') || !input.files || !input.files[0]) return;
    var form = input.form;
    var buttons = form ? form.querySelectorAll('button[type=submit], button:not([type])') : [];
    buttons.forEach(function (button) { button.disabled = true; });
    // Si le navigateur ne sait pas lire l'image, le fichier part tel quel et le serveur décide.
    shrink(input.files[0]).then(function (file) {
      var list = new DataTransfer();
      list.items.add(file);
      input.files = list.files;
    }).catch(function () {}).then(function () {
      buttons.forEach(function (button) { button.disabled = false; });
      if (form && input.hasAttribute('data-photo-auto')) form.submit();
      else {
        var field = input.closest('.module-photo-field');
        if (!field) return;
        var image = field.querySelector('img') || field.insertBefore(document.createElement('img'), field.firstChild);
        var reader = new FileReader();
        reader.onload = function () { image.src = reader.result; image.alt = ''; };
        reader.readAsDataURL(input.files[0]);
      }
    });
  });
})();
