/*
 * SYNKRA — visionneuses 3D (aucune dépendance en dehors de three.js, servi en local).
 *
 *  - Voitures de location : <div data-car3d data-model="assets/cars/dacia-duster.glb" data-style="suv" data-color="#1f3c6e">
 *    Le vrai modèle 3D (data-model) est chargé et repeint dans la teinte d'usine choisie par l'agence.
 *    Sans fichier de modèle, une silhouette du même type (citadine, berline, SUV, pick-up…) est dessinée.
 *    Le client tourne autour ; il ne change pas la couleur (c'est une location).
 *  - Salles en 360° : <div data-panorama data-src="assets/panoramas/salle.jpg" data-label="…">
 *    Photo équirectangulaire (2:1) prise avec un téléphone ou une caméra 360°.
 *
 *  Un bouton [data-open-3d="id"] ouvre la visionneuse d'un <dialog id="id"> ; la scène n'est
 *  créée qu'à l'ouverture (ou quand elle devient visible) pour ne pas multiplier les contextes WebGL.
 *  Sans WebGL, la visionneuse affiche un message et la page reste utilisable.
 */
(function () {
  'use strict';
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
   * Voitures : silhouettes par type de carrosserie
   * Repère : avant de la voiture vers +x, sol à y = 0, en mètres.
   *  body  : contour du bas de caisse (vue de profil), de l'arrière bas à l'avant bas
   *  cabin : habitacle [arrière bas, arrière haut, avant haut, avant bas]
   * ---------------------------------------------------------------- */
  var STYLES = {
    mini:      { L: 3.65, W: 1.62, R: 0.29, clr: 0.15, wheels: [0.58, 2.98],
                 body: [[0, 0.32], [0, 0.88], [0.22, 0.95], [2.62, 0.94], [3.2, 0.82], [3.6, 0.68], [3.65, 0.4]],
                 cabin: [[0.12, 0.92], [0.38, 1.46], [2.05, 1.48], [2.66, 0.93]] },
    hatch:     { L: 4.05, W: 1.76, R: 0.31, clr: 0.16, wheels: [0.68, 3.28],
                 body: [[0, 0.33], [0, 0.9], [0.25, 0.98], [2.95, 0.97], [3.6, 0.85], [3.98, 0.7], [4.05, 0.4]],
                 cabin: [[0.14, 0.95], [0.42, 1.46], [2.32, 1.48], [2.98, 0.95]] },
    sedan:     { L: 4.5, W: 1.8, R: 0.32, clr: 0.16, wheels: [0.95, 3.62],
                 body: [[0, 0.38], [0.02, 0.95], [0.95, 1.0], [3.3, 0.98], [4.0, 0.85], [4.45, 0.72], [4.5, 0.42]],
                 cabin: [[0.92, 0.97], [1.48, 1.43], [2.78, 1.45], [3.36, 0.97]] },
    fastback:  { L: 4.72, W: 1.85, R: 0.33, clr: 0.14, wheels: [0.95, 3.83], glassRoof: true,
                 body: [[0, 0.4], [0.02, 0.9], [0.5, 0.97], [3.5, 0.92], [4.3, 0.78], [4.7, 0.58], [4.72, 0.4]],
                 cabin: [[0.42, 0.94], [1.5, 1.42], [2.7, 1.44], [3.6, 0.91]] },
    suv:       { L: 4.35, W: 1.82, R: 0.36, clr: 0.21, wheels: [0.8, 3.45], cladding: true,
                 body: [[0, 0.45], [0, 1.05], [0.2, 1.1], [3.05, 1.1], [3.8, 1.0], [4.3, 0.88], [4.35, 0.48]],
                 cabin: [[0.12, 1.07], [0.35, 1.65], [2.55, 1.68], [3.1, 1.07]] },
    mpv:       { L: 4.55, W: 1.78, R: 0.33, clr: 0.19, wheels: [0.85, 3.75],
                 body: [[0, 0.42], [0, 1.0], [0.2, 1.04], [3.3, 1.02], [4.0, 0.92], [4.5, 0.8], [4.55, 0.45]],
                 cabin: [[0.1, 1.0], [0.25, 1.66], [2.9, 1.68], [3.35, 1.0]] },
    utility:   { L: 4.4, W: 1.8, R: 0.33, clr: 0.18, wheels: [0.85, 3.65], sideGlassFrom: 2.25,
                 body: [[0, 0.42], [0, 1.05], [3.4, 1.05], [4.0, 0.95], [4.38, 0.8], [4.4, 0.45]],
                 cabin: [[0, 1.02], [0.03, 1.85], [3.0, 1.85], [3.45, 1.02]] },
    pickup:    { L: 5.3, W: 1.86, R: 0.38, clr: 0.25, wheels: [0.95, 4.2], bed: [0.08, 1.55], cladding: true,
                 body: [[0, 0.55], [0, 1.1], [3.6, 1.1], [4.5, 1.05], [5.2, 0.9], [5.3, 0.55]],
                 cabin: [[1.6, 1.07], [1.72, 1.8], [3.12, 1.82], [3.78, 1.07]] },
    offroad:   { L: 4.85, W: 1.88, R: 0.38, clr: 0.24, wheels: [0.95, 3.75], spare: true, cladding: true,
                 body: [[0, 0.5], [0, 1.12], [3.75, 1.12], [4.4, 1.08], [4.8, 0.95], [4.85, 0.55]],
                 cabin: [[0.05, 1.1], [0.15, 1.85], [3.05, 1.87], [3.7, 1.1]] }
  };

  function linColor(hex) {
    var c = new T.Color(/^#[0-9a-f]{6}$/i.test(hex || '') ? hex : '#9aa0a6');
    return c.convertSRGBToLinear();
  }

  /** Décale vers l'intérieur un polygone convexe parcouru dans le sens horaire (arrière bas → haut → avant). */
  function inset(points, d) {
    var n = points.length, lines = [], out = [], i;
    for (i = 0; i < n; i++) {
      var a = points[i], b = points[(i + 1) % n];
      var dx = b[0] - a[0], dy = b[1] - a[1], len = Math.hypot(dx, dy) || 1;
      var nx = dy / len, ny = -dx / len; // normale intérieure pour un contour horaire
      lines.push([a[0] + nx * d, a[1] + ny * d, dx, dy]);
    }
    for (i = 0; i < n; i++) {
      var p = lines[(i + n - 1) % n], q = lines[i];
      var den = p[2] * q[3] - p[3] * q[2];
      if (Math.abs(den) < 1e-9) { out.push([q[0], q[1]]); continue; }
      var t = ((q[0] - p[0]) * q[3] - (q[1] - p[1]) * q[2]) / den;
      out.push([p[0] + p[2] * t, p[1] + p[3] * t]);
    }
    return out;
  }

  function shapeFrom(points) {
    var s = new T.Shape();
    s.moveTo(points[0][0], points[0][1]);
    for (var i = 1; i < points.length; i++) s.lineTo(points[i][0], points[i][1]);
    s.closePath();
    return s;
  }

  function extrude(shape, depth, bevel) {
    var g = new T.ExtrudeGeometry(shape, { depth: depth, bevelEnabled: true, bevelThickness: bevel, bevelSize: bevel, bevelSegments: 4, curveSegments: 24 });
    g.translate(0, 0, -depth / 2);
    return g;
  }

  /** Quadrilatère vitré entre deux points du profil, sur une largeur donnée. */
  function glassQuad(p1, p2, half, push, mat) {
    var dx = p2[0] - p1[0], dy = p2[1] - p1[1], len = Math.hypot(dx, dy) || 1;
    var nx = dy / len * push, ny = -dx / len * push;
    var g = new T.BufferGeometry();
    var v = [
      p1[0] + nx, p1[1] + ny, -half, p2[0] + nx, p2[1] + ny, -half, p2[0] + nx, p2[1] + ny, half,
      p1[0] + nx, p1[1] + ny, -half, p2[0] + nx, p2[1] + ny, half, p1[0] + nx, p1[1] + ny, half
    ];
    g.setAttribute('position', new T.Float32BufferAttribute(v, 3));
    g.computeVertexNormals();
    return new T.Mesh(g, mat);
  }

  function buildCar(styleKey, colorHex, roofHex) {
    var S = STYLES[styleKey] || STYLES.sedan;
    var car = new T.Group();
    var paint = new T.MeshPhysicalMaterial({ color: linColor(colorHex), metalness: 0.45, roughness: 0.35, clearcoat: 1, clearcoatRoughness: 0.05 });
    // Toit et montants d'une autre teinte (finitions bicolores)
    var roof = /^#[0-9a-f]{6}$/i.test(roofHex || '') ? new T.MeshPhysicalMaterial({ color: linColor(roofHex), metalness: 0.45, roughness: 0.35, clearcoat: 1, clearcoatRoughness: 0.05 }) : paint;
    var glass = new T.MeshPhysicalMaterial({ color: 0x0b1018, metalness: 0.2, roughness: 0.06, clearcoat: 1, side: T.DoubleSide });
    var trim = new T.MeshStandardMaterial({ color: 0x15171b, roughness: 0.7 });
    var tire = new T.MeshStandardMaterial({ color: 0x111214, roughness: 0.9 });
    var rim = new T.MeshStandardMaterial({ color: 0xb9bcc0, metalness: 0.9, roughness: 0.3 });
    var white = new T.MeshStandardMaterial({ color: 0xffffff, emissive: 0xdde6ff, emissiveIntensity: 0.9, roughness: 0.2 });
    var red = new T.MeshStandardMaterial({ color: 0xc4121c, emissive: 0x900000, emissiveIntensity: 0.7, roughness: 0.3 });
    var plate = new T.MeshStandardMaterial({ color: 0xf4f4f2, roughness: 0.6 });

    function add(geo, mat, x, y, z) { var m = new T.Mesh(geo, mat); m.position.set(x || 0, y || 0, z || 0); m.castShadow = true; car.add(m); return m; }

    // Bas de caisse avec passages de roue
    var b = S.body, s = new T.Shape(), Ra = S.R + 0.06, i;
    s.moveTo(b[0][0], S.clr);
    for (i = 0; i < b.length; i++) s.lineTo(b[i][0], b[i][1]);
    s.lineTo(b[b.length - 1][0], S.clr);
    var wf = S.wheels[1], wr = S.wheels[0];
    s.lineTo(wf + Ra, S.clr); s.lineTo(wf + Ra, S.R); s.absarc(wf, S.R, Ra, 0, Math.PI, false); s.lineTo(wf - Ra, S.clr);
    s.lineTo(wr + Ra, S.clr); s.lineTo(wr + Ra, S.R); s.absarc(wr, S.R, Ra, 0, Math.PI, false); s.lineTo(wr - Ra, S.clr);
    s.closePath();
    var bev = 0.1, W = S.W - 2 * bev;
    add(extrude(s, W, bev), paint);

    // Protections plastiques (SUV, 4×4, pick-up) : contour des passages de roue et bas de portes
    if (S.cladding) {
      [wr, wf].forEach(function (x) {
        var ring = new T.Shape();
        ring.moveTo(x + Ra + 0.08, S.R); ring.absarc(x, S.R, Ra + 0.08, 0, Math.PI, false);
        ring.lineTo(x - Ra, S.R); ring.absarc(x, S.R, Ra, Math.PI, 0, true); ring.closePath();
        add(extrude(ring, S.W + 0.02, 0.015), trim);
      });
      var sill = add(new T.BoxGeometry(wf - wr - 2 * Ra, 0.14, S.W + 0.02), trim, (wf + wr) / 2, S.clr + 0.08, 0);
      sill.castShadow = false;
    }

    // Habitacle (toit couleur carrosserie, ou entièrement vitré)
    var cab = S.cabin, cw = S.W * 0.86;
    add(extrude(shapeFrom(cab), cw - 0.1, 0.05), S.glassRoof ? glass : roof);
    // Pare-brise et lunette arrière
    car.add(glassQuad(cab[3], cab[2], cw / 2 - 0.06, 0.055, glass));
    if (!S.bed && styleKey !== 'utility') car.add(glassQuad(cab[1], cab[0], cw / 2 - 0.06, 0.055, glass));
    // Vitres latérales et montant central
    var win = inset(cab, 0.07);
    win[0][1] += 0.05; win[3][1] += 0.05;
    if (S.sideGlassFrom) { // fourgonnette : vitres sur les portes avant seulement
      win[0] = [S.sideGlassFrom, win[0][1]]; win[1] = [Math.max(S.sideGlassFrom, win[1][0]), win[1][1]];
    }
    var winGeo = new T.ShapeGeometry(shapeFrom(win));
    [1, -1].forEach(function (side) {
      var m = add(winGeo, glass, 0, 0, side * (cw / 2 + 0.002));
      if (side < 0) { m.rotation.y = Math.PI; m.scale.x = -1; } // même dessin, tourné vers l'extérieur
      var midX = (cab[1][0] + cab[2][0]) / 2 - 0.05;
      add(new T.BoxGeometry(0.09, cab[2][1] - cab[3][1], 0.02), roof, midX, (cab[2][1] + cab[3][1]) / 2, side * (cw / 2 + 0.006));
    });

    // Benne du pick-up
    if (S.bed) add(new T.BoxGeometry(S.bed[1] - S.bed[0], 0.02, W - 0.12), trim, (S.bed[0] + S.bed[1]) / 2, b[1][1] - 0.02, 0);

    // Roues
    var tireGeo = new T.CylinderGeometry(S.R, S.R, 0.24, 40).rotateX(Math.PI / 2);
    var rimGeo = new T.CylinderGeometry(S.R * 0.62, S.R * 0.62, 0.245, 32).rotateX(Math.PI / 2);
    var hubGeo = new T.CylinderGeometry(S.R * 0.18, S.R * 0.18, 0.25, 16).rotateX(Math.PI / 2);
    S.wheels.forEach(function (x) {
      [1, -1].forEach(function (side) {
        var z = side * (S.W / 2 - 0.14);
        add(tireGeo, tire, x, S.R, z);
        add(rimGeo, rim, x, S.R, z + side * 0.004);
        add(hubGeo, trim, x, S.R, z + side * 0.006);
        for (var k = 0; k < 5; k++) {
          var a = k / 5 * Math.PI * 2;
          var sp = add(new T.BoxGeometry(0.035, S.R * 0.42, 0.02), trim, x + Math.sin(a) * S.R * 0.36, S.R + Math.cos(a) * S.R * 0.36, z + side * 0.125);
          sp.rotation.z = -a;
        }
      });
    });

    // Optiques, calandre, plaques, rétroviseurs
    var front = b[b.length - 1][0] + bev, nose = b[b.length - 2], rear = b[0][0] - bev; // faces avant et arrière, arrondi compris
    var lightY = Math.max(nose[1] - 0.12, S.clr + 0.35);
    [1, -1].forEach(function (side) {
      add(new T.BoxGeometry(0.06, 0.09, 0.32), white, front - 0.04, lightY, side * (S.W / 2 - 0.3));
      add(new T.BoxGeometry(0.06, 0.1, 0.3), red, rear - 0.01, b[1][1] - 0.16, side * (S.W / 2 - 0.28));
      var mirror = add(new T.BoxGeometry(0.16, 0.1, 0.16), paint, cab[3][0] - 0.08, cab[3][1] + 0.06, side * (cw / 2 + 0.1));
      mirror.rotation.y = side * 0.2;
    });
    add(new T.BoxGeometry(0.05, 0.16, S.W * 0.42), trim, front - 0.01, lightY - 0.12, 0);
    add(new T.BoxGeometry(0.02, 0.11, 0.5), plate, front + 0.03, S.clr + 0.2, 0);
    add(new T.BoxGeometry(0.02, 0.11, 0.5), plate, rear - 0.03, S.clr + 0.28, 0);
    add(new T.BoxGeometry(0.06, 0.1, S.W - 0.1), trim, front - 0.01, S.clr + 0.06, 0);
    add(new T.BoxGeometry(0.06, 0.1, S.W - 0.1), trim, rear + 0.01, S.clr + 0.06, 0);
    if (S.spare) add(new T.CylinderGeometry(S.R, S.R, 0.22, 32).rotateZ(Math.PI / 2), tire, rear - 0.13, b[1][1] - 0.35, 0);

    car.position.x = -S.L / 2;
    var root = new T.Group();
    root.add(car);
    root.userData.size = S;
    return root;
  }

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
    if (!webglAvailable()) { fail(host, 'La vue 3D n’est pas disponible sur cet appareil.'); return; }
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
    function silhouette() {
      var car = buildCar(host.dataset.style, host.dataset.color, host.dataset.roof);
      var S = car.userData.size;
      scene.add(car, shadowBlob(S.L * 1.3, S.W * 1.6));
      frame(S.L, S.W, 1.5);
    }
    if (host.dataset.model && T.GLTFLoader) {
      // Vrai modèle 3D du constructeur (assets/cars/<modèle>.glb), repeint dans la teinte de la voiture louée.
      host.classList.add('is-loading');
      new T.GLTFLoader().load(host.dataset.model, function (gltf) {
        var model = realCar(gltf.scene, host.dataset.color, host.dataset.paint);
        var size = model.userData.size;
        scene.add(model, shadowBlob(size.x * 1.25, size.z * 1.6));
        frame(size.x, size.z, size.y);
        host.classList.remove('is-loading');
        host.classList.add('is-real');
      }, undefined, function () { host.classList.remove('is-loading'); silhouette(); });
    } else silhouette();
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
  function initPanorama(host) {
    if (host.dataset.ready) return;
    host.dataset.ready = '1';
    if (!webglAvailable()) { fail(host, 'La visite à 360° n’est pas disponible sur cet appareil.'); return; }
    var v = baseViewer(host, 75);
    v.camera.position.set(0, 0, 0.01);
    v.controls.target.set(0, 0, 0);
    v.controls.enableZoom = false;
    v.controls.rotateSpeed = -0.35;
    v.controls.autoRotate = !reduceMotion;
    v.controls.autoRotateSpeed = 0.4;
    v.controls.addEventListener('start', function () { v.controls.autoRotate = false; });
    v.renderer.domElement.addEventListener('wheel', function (e) {
      e.preventDefault();
      v.camera.fov = Math.min(95, Math.max(35, v.camera.fov + e.deltaY * 0.04));
      v.camera.updateProjectionMatrix();
    }, { passive: false });
    var geo = new T.SphereGeometry(50, 64, 40);
    geo.scale(-1, 1, 1);
    new T.TextureLoader().load(host.dataset.src, function (tex) {
      tex.encoding = T.sRGBEncoding;
      v.scene.add(new T.Mesh(geo, new T.MeshBasicMaterial({ map: tex })));
      host.classList.add('is-loaded');
    }, undefined, function () { fail(host, 'La photo 360° de cette salle n’a pas pu être chargée.'); });
  }

  function init(host) {
    if (host.hasAttribute('data-car3d')) initCar(host);
    else if (host.hasAttribute('data-panorama')) initPanorama(host);
  }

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
          init(el);
          viewers.forEach(function (v) { if (v.host === el) v.resize(); });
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
