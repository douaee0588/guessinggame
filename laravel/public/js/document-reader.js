/* SYNKRA — Lecture des documents légaux dans le navigateur.
   PDF : texte du fichier (PDF.js) ; photo ou PDF scanné : reconnaissance de texte français + arabe (Tesseract).
   Le document n'est envoyé à aucun service extérieur. Le texte lu part avec le fichier et
   app/Synkra/document_check.php cherche les mots-clés. Outils chargés seulement au premier document. */
(function () {
  'use strict';
  var forms = document.querySelectorAll('[data-document-form]');
  if (!forms.length) return;
  var words = JSON.parse(document.getElementById('document-words').textContent);
  var base = new URL('../assets/platform/vendor/ocr/', document.currentScript.src).href;
  var MAX_BYTES = 5 * 1024 * 1024;
  var MAX_SIDE = 2200;
  var workerPromise = null;
  var onProgress = function () {};

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src; s.onload = resolve; s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  function reader() {
    if (!workerPromise) {
      workerPromise = loadScript(base + 'tesseract.min.js').then(function () {
        return window.Tesseract.createWorker(['fra', 'ara'], 1, {
          workerPath: base + 'worker.min.js', corePath: base + 'tesseract-core-simd-lstm.wasm.js', langPath: base.replace(/\/$/, ''),
          gzip: true, logger: function (m) { if (m.status === 'recognizing text') onProgress(m.progress); }
        });
      });
      workerPromise.catch(function () { workerPromise = null; });
    }
    return workerPromise;
  }

  /* Image réduite ou agrandie à une taille lisible, sur fond blanc, en gris. */
  function toCanvas(source, width, height) {
    var scale = Math.min(MAX_SIDE / Math.max(width, height), Math.max(1, 1500 / Math.max(width, height)));
    var canvas = document.createElement('canvas');
    canvas.width = Math.round(width * scale); canvas.height = Math.round(height * scale);
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.filter = 'grayscale(1) contrast(1.15)';
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    return canvas;
  }

  function rotated(canvas, degrees) {
    var turned = document.createElement('canvas');
    var side = degrees % 180 !== 0;
    turned.width = side ? canvas.height : canvas.width; turned.height = side ? canvas.width : canvas.height;
    var ctx = turned.getContext('2d');
    ctx.translate(turned.width / 2, turned.height / 2); ctx.rotate(degrees * Math.PI / 180);
    ctx.drawImage(canvas, -canvas.width / 2, -canvas.height / 2);
    return turned;
  }

  /* Lit l'image ; si presque rien n'est lisible, essaie la photo tournée. */
  function readCanvas(canvas) {
    return reader().then(function (worker) {
      var best = { text: '', score: -1 };
      var tryTurn = function (turns) {
        if (!turns.length) return best.text;
        return worker.recognize(turns[0] ? rotated(canvas, turns[0]) : canvas).then(function (r) {
          var letters = (r.data.text.match(/[A-Za-zÀ-ÿ\u0600-\u06FF]{3,}/g) || []).join('').length;
          var score = letters * (r.data.confidence || 0);
          if (score > best.score) best = { text: r.data.text, score: score };
          return (r.data.confidence || 0) >= 55 && letters >= 40 ? r.data.text : tryTurn(turns.slice(1));
        });
      };
      return tryTurn([0, 90, 270, 180]);
    });
  }

  function readImage(file) {
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
      return readCanvas(toCanvas(bitmap, bitmap.width, bitmap.height));
    });
  }

  function readPdf(file) {
    return Promise.all([import(base + 'pdf.min.js'), file.arrayBuffer()]).then(function (loaded) {
      var pdfjs = loaded[0];
      pdfjs.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js';
      return pdfjs.getDocument({ data: loaded[1], isEvalSupported: false }).promise;
    }).then(function (pdf) {
      var pages = Math.min(pdf.numPages, 3);
      var eachPage = function (n, text, work) {
        if (n > pages) return Promise.resolve(text);
        return pdf.getPage(n).then(work).then(function (more) { return eachPage(n + 1, text + '\n' + more, work); });
      };
      return eachPage(1, '', function (page) {
        return page.getTextContent().then(function (content) { return content.items.map(function (i) { return i.str + (i.hasEOL ? '\n' : ' '); }).join(''); });
      }).then(function (text) {
        if (text.replace(/\s/g, '').length >= 60) return text;
        return eachPage(1, '', function (page) { // PDF scanné : chaque page devient une image
          var view = page.getViewport({ scale: 2 });
          var canvas = document.createElement('canvas');
          canvas.width = view.width; canvas.height = view.height;
          return page.render({ canvasContext: canvas.getContext('2d'), viewport: view }).promise
            .then(function () { return readCanvas(toCanvas(canvas, canvas.width, canvas.height)); });
        });
      });
    });
  }

  forms.forEach(function (form) {
    var input = form.querySelector('input[type="file"]');
    var status = form.querySelector('[data-reader-status]');
    var bar = form.querySelector('progress');
    var legal = form.getAttribute('data-document-form') !== 'supporting_document';

    function say(text, tone) { status.textContent = text; status.className = 'reader-status' + (tone ? ' is-' + tone : ''); }

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      if (!/\.(pdf|jpe?g|png)$/i.test(file.name) || (!legal && /\.pdf$/i.test(file.name))) { input.value = ''; say(legal ? words.format : words.photo, 'error'); return; }
      if (file.size > MAX_BYTES) { input.value = ''; say(words.size, 'error'); return; }
      if (!legal) { say(words.sending); form.submit(); return; }

      var isPdf = /\.pdf$/i.test(file.name);
      form.classList.add('is-reading');
      bar.hidden = false; bar.removeAttribute('value');
      say(words.preparing);
      onProgress = function (p) { bar.value = p; say(words.reading + ' ' + Math.round(p * 100) + ' %'); };
      (isPdf ? readPdf(file) : readImage(file)).then(function (text) {
        form.querySelector('[name="document_text"]').value = text.slice(0, 20000);
        form.querySelector('[name="document_reader"]').value = isPdf ? 'pdf' : 'photo';
        bar.value = 1; say(words.checking);
        form.submit();
      }).catch(function (error) {
        console.error(error);
        form.classList.remove('is-reading'); bar.hidden = true; input.value = '';
        say(words.failed, 'error');
      });
    });
  });
})();
