/*
 * SYNKRA — visionneuses 3D (aucune dépendance en dehors de three.js, servi en local).
 *
 *  - Voitures de location : <div data-car3d data-model="assets/cars/dacia-duster.glb" data-color="#1f3c6e">
 *    Le vrai modèle 3D (data-model) est chargé et repeint dans la teinte d'usine choisie par l'agence.
 *    Le client tourne autour ; il ne change pas la couleur (c'est une location).
 *    (Le tour à 360° en vraies photos est dans js/car-360.js.)
 *  - Salles en 360° et intérieur des voitures : <div data-panorama data-src="assets/panoramas/salle.jpg">
 *    Photo équirectangulaire (2:1) prise avec un téléphone ou une caméra 360°.
 *    Zoom : boutons + et −, molette, ou deux doigts sur un écran tactile.
 *
 *  Un bouton [data-open-3d="id"] ouvre la visionneuse d'un <dialog id="id"> ; la scène n'est
 *  créée qu'à l'ouverture (ou quand elle devient visible) pour ne pas multiplier les contextes WebGL.
 *  Sans WebGL, la visionneuse affiche un message et la page reste utilisable.
 */
(function () {
  'use strict';
  // Langue de la page : L(français, anglais, arabe).
  var LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  function L(fr, en, ar) { return LANG === 'en' ? en : (LANG === 'ar' ? ar : fr); }
  if (!window.THREE) return;
  var T = window.THREE;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var webglChecked = null;
  function webglAvailable() { // testé une seule fois : chaque contexte WebGL compte (16 au plus par page)
    if (webglChecked !== null) return webglChecked;
    try {
      var c = document.createElement('canvas');
      var gl = window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl'));
      webglChecked = !!gl;
      var lose = gl && gl.getExtension('WEBGL_lose_context');
      if (lose) lose.loseContext();
    } catch (e) { webglChecked = false; }
    return webglChecked;
  }

  function fail(host, text) {
    host.classList.add('is-unavailable');
    var p = document.createElement('p');
    p.className = 'synkra-3d-message';
    p.textContent = text;
    host.appendChild(p);
  }

  /* Boucle de rendu partagée : seules les visionneuses visibles sont dessinées. */
  var viewers = [];
  function loop() {
    for (var i = 0; i < viewers.length; i++) {
      var v = viewers[i];
      if (!v.host.isConnected) continue;
      if (v.host.offsetParent === null && !v.host.closest('dialog[open]')) continue;
      v.controls.update();
      v.renderer.render(v.scene, v.camera);
    }
    window.requestAnimationFrame(loop);
  }

  function baseViewer(host, fov) {
    var renderer = new T.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputEncoding = T.sRGBEncoding;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    host.appendChild(renderer.domElement);
    var scene = new T.Scene();
    var camera = new T.PerspectiveCamera(fov, 1, 0.05, 200);
    var controls = new T.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.enablePan = false;
    var v = { host: host, renderer: renderer, scene: scene, camera: camera, controls: controls };
    function resize() {
      var w = host.clientWidth || 300, h = host.clientHeight || 200;
      renderer.setSize(w, h, false);
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
    }
    if (window.ResizeObserver) { var ro = new ResizeObserver(resize); ro.observe(host); }
    window.addEventListener('resize', resize);
    resize();
    v.resize = resize;
    viewers.push(v);
    if (viewers.length === 1) window.requestAnimationFrame(loop);
    return v;
  }

  /* ------------------------------------------------------------------
   * Voitures : vrai modèle 3D (.glb), repeint dans la teinte de la voiture louée
   * ---------------------------------------------------------------- */
  function linColor(hex) {
    var c = new T.Color(/^#[0-9a-f]{6}$/i.test(hex || '') ? hex : '#9aa0a6');
    return c.convertSRGBToLinear();
  }

  /** Décale vers l'intérieur un polygone convexe parcouru dans le sens horaire (arrière bas → haut → avant). */
  function shadowBlob(lengthM, widthM) {
    var c = document.createElement('canvas'); c.width = c.height = 128;
    var g = c.getContext('2d');
    var gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
    gr.addColorStop(0, 'rgba(0,0,0,0.55)'); gr.addColorStop(0.6, 'rgba(0,0,0,0.25)'); gr.addColorStop(1, 'rgba(0,0,0,0)');
    g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
    var m = new T.Mesh(new T.PlaneGeometry(lengthM, widthM), new T.MeshBasicMaterial({ map: new T.CanvasTexture(c), transparent: true, depthWrite: false }));
    m.rotation.x = -Math.PI / 2; m.position.y = 0.003;
    return m;
  }

  function initCar(host) {
    if (host.dataset.ready) return;
    host.dataset.ready = '1';
    if (!webglAvailable()) { fail(host, L('La vue 3D n’est pas disponible sur cet appareil.', 'The 3D view is not available on this device.', 'العرض ثلاثي الأبعاد غير متاح على هذا الجهاز.')); return; }
    var v = baseViewer(host, 34);
    var scene = v.scene;
    var env = new T.PMREMGenerator(v.renderer);
    scene.environment = env.fromScene(studioScene(), 0.04).texture;
    scene.add(new T.HemisphereLight(0xffffff, 0x666666, 0.5));
    var sun = new T.DirectionalLight(0xffffff, 0.9); sun.position.set(4, 8, 5); scene.add(sun);
    function frame(L, W, H) {
      v.camera.position.set(L * 0.95, Math.max(1.6, H * 1.2), L * 1.05);
      v.controls.target.set(0, H * 0.45, 0);
      v.controls.minDistance = L * 0.75;
      v.controls.maxDistance = L * 3;
    }
    // Vrai modèle 3D du constructeur (assets/cars/<modèle>.glb), repeint dans la teinte de la voiture louée.
    host.classList.add('is-loading');
    new T.GLTFLoader().load(host.dataset.model, function (gltf) {
      var model = realCar(gltf.scene, host.dataset.color, host.dataset.paint);
      var size = model.userData.size;
      scene.add(model, shadowBlob(size.x * 1.25, size.z * 1.6));
      frame(size.x, size.z, size.y);
      host.classList.remove('is-loading');
      host.classList.add('is-real');
    }, undefined, function () { host.classList.remove('is-loading'); fail(host, L('Le modèle 3D de cette voiture n’a pas pu être chargé.', 'The 3D model of this car could not be loaded.', 'تعذر تحميل النموذج ثلاثي الأبعاد لهذه السيارة.')); });
    v.controls.maxPolarAngle = Math.PI * 0.49;
    v.controls.autoRotate = !reduceMotion;
    v.controls.autoRotateSpeed = 1.2;
    v.controls.addEventListener('start', function () { v.controls.autoRotate = false; });
  }

  /**
   * Prépare un vrai modèle : posé au sol, centré, l'avant vers +x, longueur réelle d'une voiture,
   * et peinture remplacée par la teinte d'usine de la voiture louée.
   * Matériaux repeints : ceux dont le nom figure dans data-paint (séparés par des virgules), sinon
   * ceux qui s'appellent « paint », « body », « carpaint », « exterior » ou « carrosserie ».
   */
  function realCar(scene, colorHex, paintNames) {
    var wanted = (paintNames || '').split(',').map(function (n) { return n.trim().toLowerCase(); }).filter(Boolean);
    var pattern = /(paint|body|carpaint|car_paint|exterior|carross)/i;
    var paint = new T.MeshPhysicalMaterial({ color: linColor(colorHex), metalness: 0.5, roughness: 0.3, clearcoat: 1, clearcoatRoughness: 0.04 });
    scene.traverse(function (o) {
      if (!o.isMesh) return;
      o.castShadow = true;
      var mats = Array.isArray(o.material) ? o.material : [o.material];
      var repaint = mats.map(function (m) {
        var n = ((m && m.name) || '').toLowerCase();
        return (wanted.length ? wanted.indexOf(n) !== -1 : pattern.test(n)) ? paint : m;
      });
      o.material = Array.isArray(o.material) ? repaint : repaint[0];
    });
    var wrap = new T.Group();
    wrap.add(scene);
    var box = new T.Box3().setFromObject(scene), size = box.getSize(new T.Vector3());
    if (size.z > size.x) { scene.rotation.y = Math.PI / 2; box.setFromObject(scene); size = box.getSize(new T.Vector3()); }
    var k = 4.4 / Math.max(size.x, 0.01); // échelle d'une voiture réelle (~4,4 m)
    scene.scale.multiplyScalar(k);
    box.setFromObject(scene); size = box.getSize(new T.Vector3());
    var c = box.getCenter(new T.Vector3());
    scene.position.x -= c.x; scene.position.z -= c.z; scene.position.y -= box.min.y;
    wrap.userData.size = size;
    return wrap;
  }

  /** Petit studio photo (murs clairs, panneaux lumineux) pour les reflets de la peinture. */
  function studioScene() {
    var room = new T.Scene();
    var box = new T.Mesh(new T.BoxGeometry(30, 14, 30), new T.MeshBasicMaterial({ color: 0x6b6f76, side: T.BackSide }));
    box.position.y = 5;
    room.add(box);
    var panel = new T.MeshBasicMaterial({ color: 0xffffff });
    [[0, 11.9, 0, 16, 0.1, 6], [-14.9, 5, 0, 0.1, 6, 14], [14.9, 5, 0, 0.1, 6, 14], [0, 5, -14.9, 14, 6, 0.1]].forEach(function (p) {
      var m = new T.Mesh(new T.BoxGeometry(p[3], p[4], p[5]), panel);
      m.position.set(p[0], p[1], p[2]);
      room.add(m);
    });
    return room;
  }

  /* ------------------------------------------------------------------
   * Salles en 360° : photo équirectangulaire projetée dans une sphère
   * ---------------------------------------------------------------- */
  function touchGap(e) {
    var a = e.touches[0], b = e.touches[1];
    return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
  }

  /** Boutons « Zoomer » / « Dézoomer » posés sur une visionneuse ; onZoom(+1 ou -1). */
  function zoomButtons(onZoom) {
    var box = document.createElement('div');
    box.className = 'synkra-zoom';
    [['+', L('Zoomer', 'Zoom in', 'تكبير'), 1], ['−', L('Dézoomer', 'Zoom out', 'تصغير'), -1]].forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button'; btn.textContent = b[0]; btn.setAttribute('aria-label', b[1]);
      btn.addEventListener('click', function () { onZoom(b[2]); });
      box.appendChild(btn);
    });
    return box;
  }
  window.SynkraZoomButtons = zoomButtons;

  function initPanorama(host) {
    if (host.dataset.ready) return;
    host.dataset.ready = '1';
    if (!webglAvailable()) { fail(host, L('La visite à 360° n’est pas disponible sur cet appareil.', 'The 360° tour is not available on this device.', 'الجولة بزاوية 360° غير متاحة على هذا الجهاز.')); return; }
    var v = baseViewer(host, 75);
    v.camera.position.set(0, 0, 0.01);
    v.controls.target.set(0, 0, 0);
    v.controls.enableZoom = false;
    v.controls.rotateSpeed = -0.35;
    v.controls.autoRotate = !reduceMotion;
    v.controls.autoRotateSpeed = 0.9;
    v.controls.addEventListener('start', function () { v.controls.autoRotate = false; });
    // Vraie photo 360° (2:1) : sphère complète. Photo ordinaire : « visite immersive » sur l'arc
    // de vue réel de la photo, sans jamais sortir de l'image.
    var partial = null; // { hf, vf } en radians quand la photo n'est pas une 360°
    var fovMax = 95, fovMin = 30;
    function clampView() {
      if (!partial) return;
      var vfov = T.MathUtils.degToRad(v.camera.fov);
      var hfov = 2 * Math.atan(Math.tan(vfov / 2) * v.camera.aspect);
      var az = Math.max(0, (partial.hf - hfov) / 2), pol = Math.max(0, (partial.vf - vfov) / 2);
      v.controls.minAzimuthAngle = -az; v.controls.maxAzimuthAngle = az;
      v.controls.minPolarAngle = Math.PI / 2 - pol; v.controls.maxPolarAngle = Math.PI / 2 + pol;
    }
    function maxFov() { // une photo ordinaire : jamais plus large ni plus haut qu'elle (pas de bandes noires)
      if (!partial) return fovMax;
      return Math.min(fovMax, T.MathUtils.radToDeg(2 * Math.atan(Math.tan(partial.hf / 2) / v.camera.aspect)) * 0.98);
    }
    function zoomTo(fov) {
      v.camera.fov = Math.min(maxFov(), Math.max(fovMin, fov));
      v.camera.updateProjectionMatrix();
      clampView();
    }
    var canvas = v.renderer.domElement;
    canvas.addEventListener('wheel', function (e) { e.preventDefault(); zoomTo(v.camera.fov + e.deltaY * 0.04); }, { passive: false });
    // Deux doigts : rapprocher ou écarter pour zoomer
    var pinch = null;
    canvas.addEventListener('touchstart', function (e) {
      if (e.touches.length === 2) pinch = { d: touchGap(e), fov: v.camera.fov };
    }, { passive: true });
    canvas.addEventListener('touchmove', function (e) {
      if (pinch && e.touches.length === 2) { e.preventDefault(); zoomTo(pinch.fov * pinch.d / Math.max(touchGap(e), 1)); }
    }, { passive: false });
    canvas.addEventListener('touchend', function () { pinch = null; });
    host.appendChild(zoomButtons(function (dir) { v.controls.autoRotate = false; zoomTo(v.camera.fov - dir * 12); }));
    if (window.ResizeObserver) new ResizeObserver(function () { zoomTo(v.camera.fov); }).observe(host);
    new T.TextureLoader().load(host.dataset.src, function (tex) {
      tex.encoding = T.sRGBEncoding;
      var ratio = tex.image.width / tex.image.height, geo;
      if (ratio >= 1.9) {
        geo = new T.SphereGeometry(50, 64, 40);
      } else {
        // Une photo d'appareil couvre environ 100° en largeur ; la hauteur suit les proportions.
        var hf = T.MathUtils.degToRad(100), vf = Math.min(Math.PI * 0.9, hf / ratio);
        partial = { hf: hf, vf: vf };
        geo = new T.SphereGeometry(50, 64, 40, Math.PI * 1.5 - hf / 2, hf, (Math.PI - vf) / 2, vf);
        fovMax = T.MathUtils.radToDeg(vf) * 0.98; fovMin = 25;
        host.classList.add('is-partial');
        // Balayage doux de gauche à droite, au lieu de tourner sur 360°
        v.controls.autoRotateSpeed = 0.5;
        v.controls.addEventListener('change', function () {
          var a = v.controls.getAzimuthalAngle();
          if (a >= v.controls.maxAzimuthAngle - 0.002) v.controls.autoRotateSpeed = Math.abs(v.controls.autoRotateSpeed);
          else if (a <= v.controls.minAzimuthAngle + 0.002) v.controls.autoRotateSpeed = -Math.abs(v.controls.autoRotateSpeed);
        });
        zoomTo(Math.min(75, fovMax * 0.92));
      }
      geo.scale(-1, 1, 1);
      v.scene.add(new T.Mesh(geo, new T.MeshBasicMaterial({ map: tex, toneMapped: false })));
      host.classList.add('is-loaded');
    }, undefined, function () { fail(host, L('La photo de cette salle n’a pas pu être chargée.', 'The photo of this room could not be loaded.', 'تعذر تحميل صورة هذه القاعة.')); });
  }

  function init(host) {
    if (host.hasAttribute('data-car3d')) initCar(host);
    else if (host.hasAttribute('data-panorama')) initPanorama(host);
  }

  /** Crée la visionneuse si besoin, puis l'ajuste à sa taille (elle vient d'apparaître). */
  function show(el) {
    init(el);
    viewers.forEach(function (v) { if (v.host === el) v.resize(); });
  }
  window.SynkraViewerShow = show;

  function boot() {
    // Visionneuses affichées dans la page : créées quand elles deviennent visibles.
    var inline = document.querySelectorAll('[data-car3d]:not(dialog [data-car3d]), [data-panorama]:not(dialog [data-panorama])');
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); init(e.target); } });
      }, { rootMargin: '200px' });
      inline.forEach(function (el) { io.observe(el); });
    } else inline.forEach(init);

    // Visionneuses dans une fenêtre : créées à l'ouverture.
    document.addEventListener('click', function (e) {
      var opener = e.target.closest('[data-open-3d]');
      if (opener) {
        var dialog = document.getElementById(opener.getAttribute('data-open-3d'));
        if (!dialog || typeof dialog.showModal !== 'function') return;
        e.preventDefault();
        dialog.showModal();
        dialog.querySelectorAll('[data-car3d], [data-panorama]').forEach(function (el) {
          if (!el.closest('[hidden]')) show(el); // une vue cachée (intérieur) se crée quand on l'ouvre
        });
        return;
      }
      var closer = e.target.closest('[data-close-3d]');
      if (closer) closer.closest('dialog').close();
    });
    // Clic sur le fond sombre : fermer la fenêtre.
    document.querySelectorAll('dialog.synkra-3d-dialog').forEach(function (d) {
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
