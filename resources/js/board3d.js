import * as T from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
const PI = Math.PI, LEN = .81, TH = .011, R62 = 62 * PI / 180;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
function height(y, x, W) { const t = Math.max(0, Math.abs(y) - .235); const k = t > .05 ? .42 * (t - .025) : .42 * t * t / .1; return k + .006 * (x / (W / 2)) ** 2 * (Math.abs(y) < .2 ? 1 : Math.max(0, 1 - (Math.abs(y) - .2) / .06)); }
function halfw(y, W) { const e = LEN / 2 - Math.abs(y), R = .125; return e >= R ? W / 2 : W / 2 * Math.sqrt(Math.max(0, 1 - ((R - e) / R) ** 2.1)); }
const NY = 150, NX = 20;
const YS = Array.from({ length: NY + 1 }, (_, i) => -Math.cos(PI * i / NY) * LEN / 2 * .9999);
function sheet(W, dz, up, inset = 0) {
  const p = [], u = [], ix = [];
  YS.forEach((y0) => { const y = y0 * (1 - inset * 2 / LEN), w = Math.max(halfw(y0, W) - inset, 1e-4); for (let j = 0; j <= NX; j++) { const x = w * Math.sin(PI / 2 * (2 * j / NX - 1)); p.push(x, y, height(y, x, W) + dz); u.push(.5 + x / W, .5 + y / LEN); } });
  for (let i = 0; i < NY; i++) for (let j = 0; j < NX; j++) { const a = i * (NX + 1) + j, b = a + 1, c = a + NX + 1, d = c + 1; up ? ix.push(a, b, d, a, d, c) : ix.push(a, d, b, a, c, d); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(u, 2)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
function rim(W) {
  const pts = []; YS.forEach((y) => pts.push([Math.max(halfw(y, W), 1e-4), y])); [...YS].reverse().forEach((y) => pts.push([-Math.max(halfw(y, W), 1e-4), y]));
  const p = [], u = [], n = [], ix = [], N = pts.length, B = .0011;
  /* small round-over at both edges */
  const prof = [[-B, 0, -.8], [0, B, 0], [0, TH - B, 0], [-B, TH, .8]];
  pts.forEach(([x, y], i) => { const a = pts[(i + N - 1) % N], b = pts[(i + 1) % N]; let nx = b[1] - a[1], ny = -(b[0] - a[0]); const l = Math.hypot(nx, ny) || 1; nx /= l; ny /= l; const z = height(y, x, W); prof.forEach(([o, h, nz]) => { p.push(x + nx * (o + B * .4), y + ny * (o + B * .4), z + h); const q = Math.hypot(1, nz); n.push(nx / q, ny / q, nz / q); u.push(i / N, h / TH); }); });
  const M = prof.length; for (let i = 0; i < N; i++) for (let k = 0; k < M - 1; k++) { const a = i * M + k, b = ((i + 1) % N) * M + k; ix.push(a, b, b + 1, a, b + 1, a + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('normal', new T.Float32BufferAttribute(n, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(u, 2)); g.setIndex(ix); return g;
}
function lathe(prof, seg = 64) {
  const S = []; for (let j = 0; j < prof.length - 1; j++) { const dx = prof[j + 1][0] - prof[j][0], dr = prof[j + 1][1] - prof[j][1], l = Math.hypot(dx, dr) || 1; S.push([-dr / l, dx / l]); }
  const closed = Math.hypot(prof[0][0] - prof.at(-1)[0], prof[0][1] - prof.at(-1)[1]) < 1e-9, p = [], n = [], ix = [];
  const mix = (a, b) => { if (!b || a[0] * b[0] + a[1] * b[1] < .72) return a; const x = a[0] + b[0], y = a[1] + b[1], l = Math.hypot(x, y); return [x / l, y / l]; };
  S.forEach((s, j) => { const A = mix(s, S[j - 1] || (closed ? S.at(-1) : null)), B = mix(s, S[j + 1] || (closed ? S[0] : null)), o = p.length / 3;
    for (let i = 0; i <= seg; i++) { const a = 2 * PI * i / seg, c = Math.cos(a), q = Math.sin(a); [[prof[j], A], [prof[j + 1], B]].forEach(([v, m]) => { p.push(v[0], v[1] * c, v[1] * q); n.push(m[0], m[1] * c, m[1] * q); }); }
    for (let i = 0; i < seg; i++) { const a = o + i * 2; ix.push(a, a + 3, a + 1, a, a + 2, a + 3); } });
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('normal', new T.Float32BufferAttribute(n, 3)); g.setIndex(ix); return g;
}
const cyl = (r, l, seg = 40, b = .0006) => lathe([[-l / 2, 0], [-l / 2, r - b], [-l / 2 + b, r], [l / 2 - b, r], [l / 2, r - b], [l / 2, 0]], seg);
const tube = (r1, r0, l, seg = 48, b = .0005) => lathe([[-l / 2, r0], [-l / 2, r1 - b], [-l / 2 + b, r1], [l / 2 - b, r1], [l / 2, r1 - b], [l / 2, r0], [-l / 2, r0]], seg);
const hex = (r, l) => { const g = cyl(r, l, 6, .0006).toNonIndexed(); g.computeVertexNormals(); return g; };
const phys = (o) => new T.MeshPhysicalMaterial(o);
const metal = (c, r = .28) => phys({ color: c, metalness: 1, roughness: r });
const paint = (c) => phys({ color: c, metalness: .1, roughness: .34, clearcoat: .7, clearcoatRoughness: .15 });
function put(root, g, m, pos = [0, 0, 0], ry = 0, rz = 0) { const o = new T.Mesh(g, m); o.position.set(...pos); o.rotation.set(0, ry, rz, 'ZYX'); root.add(o); return o; }
function truck(mm, color, silver) {
  const root = new T.Group(), hb = mm / 2000, al = silver ? metal('#c4c6c8', .3) : paint(color), st = metal('#d2d5d9', .2), bu = phys({ color: '#d9512a', roughness: .4 });
  put(root, new RoundedBoxGeometry(.054, .082, .006, 4, .002), al, [0, 0, .050]); put(root, new RoundedBoxGeometry(.030, .040, .018, 4, .005), al, [0, .006, .041]);
  put(root, lathe([[-.012, 0], [-.012, .010], [.010, .013], [.012, .012], [.012, 0]]), al, [0, -.026, .036], 65 * PI / 180, PI / 2);
  put(root, cyl(.0048, .062), st, [0, .016, .026], R62, PI / 2);
  const c = [0, .012, .030], at = (d) => [0, c[1] + Math.cos(R62) * d, c[2] - Math.sin(R62) * d];
  [[-.004, .0135, .011], [.017, .0125, .010]].forEach(([d, r, l]) => put(root, lathe([[-l / 2, .004], [-l / 2, r - .001], [-l / 2 + .001, r], [l / 2 - .001, r * .93], [l / 2, r * .93 - .001], [l / 2, .004]]), bu, at(d), R62, PI / 2));
  put(root, hex(.0085, .007), st, at(.029), R62, PI / 2);
  const p = [], ix = [], N = 48, Q = 32;
  for (let i = 0; i <= N; i++) { const x = -hb + 2 * hb * i / N, t = Math.abs(x) / hb, ry = .0088 + .010 * Math.max(0, 1 - t * 1.7) ** 1.2, rz = .0088 + .007 * Math.max(0, 1 - t * 1.6), cy = -.004 * Math.max(0, 1 - t * 1.5), cz = -cy; for (let q = 0; q < Q; q++) { const a = 2 * PI * q / Q; p.push(x, cy + ry * Math.cos(a), cz + rz * Math.sin(a)); } }
  for (let i = 0; i < N; i++) for (let q = 0; q < Q; q++) { const a = i * Q + q, b = i * Q + (q + 1) % Q; ix.push(a, b, b + Q, a, b + Q, a + Q); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setIndex(ix); g.computeVertexNormals(); put(root, g, al);
  [-1, 1].forEach((s) => put(root, cyl(.0088, .0006, 40, .0001), al, [s * hb, 0, 0]));
  put(root, tube(.0165, .011, .009, 56, .0012), al, at(.0065), R62, PI / 2); put(root, cyl(.0085, .030), al, [0, -.014, .013], 118 * PI / 180, PI / 2);
  put(root, cyl(.004, mm / 1000 + .066), st); [-1, 1].forEach((s) => put(root, hex(.0065, .006), st, [s * (hb + .031), 0, 0]));
  [-1, 1].forEach((x) => [-1, 1].forEach((y) => put(root, hex(.0044, .005), st, [x * .0206, y * .0268, .0445], PI / 2)));
  return root;
}
function wheelGeo(r, cone) { const w = .032, i = .012; const p = cone
  ? [[-w / 2, i], [-w / 2, .0165], [-w / 2 + .001, .0175], [-w / 2 + .0015, r - .013], [-w / 2 + .003, r - .0105], [-w / 2 + .013, r - .001], [-w / 2 + .015, r], [w / 2 - .015, r], [w / 2 - .013, r - .001], [w / 2 - .003, r - .0105], [w / 2 - .0015, r - .013], [w / 2 - .001, .0175], [w / 2, .0165], [w / 2, i], [-w / 2, i]]
  : [[-w / 2, i], [-w / 2, .0165], [-w / 2 + .001, .0175], [-w / 2 + .0012, r - .009], [-w / 2 + .0022, r - .0056], [-w / 2 + .0042, r - .0028], [-w / 2 + .0068, r - .0008], [-w / 2 + .0095, r], [w / 2 - .0095, r], [w / 2 - .0068, r - .0008], [w / 2 - .0042, r - .0028], [w / 2 - .0022, r - .0056], [w / 2 - .0012, r - .009], [w / 2 - .001, .0175], [w / 2, .0165], [w / 2, i], [-w / 2, i]]; return lathe(p, 88); }
/* wide cruiser wheel: x is measured from the middle between the bearings, + is the outside */
function cruiserGeo(r) { const a = -.0165, b = .0285; return lathe([[a + .001, .0120], [a, .0175], [a + .0012, r - .0085], [a + .0035, r - .0038], [a + .0070, r - .0010], [a + .0110, r], [b - .0110, r], [b - .0070, r - .0010], [b - .0035, r - .0038], [b - .0012, r - .0085], [b, .0190], [b - .003, .0172], [.0170, .0140], [.0165, .0120], [a + .001, .0120]], 96); }
function bearing(shield) { const g = new T.Group(), st = metal('#d5d8dc', .18); put(g, tube(.0118, .0092, .007), st); put(g, tube(.0061, .004, .007), st); put(g, tube(.0092, .006, .0056, 48, .0002), phys({ color: shield, roughness: .35 })); return g; }
/* textures */
function canvas(w, h, draw) { const c = document.createElement('canvas'); c.width = w; c.height = h; draw(c.getContext('2d'), w, h); const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 8; return t; }
let seed = 7; const rnd = () => (seed = seed * 16807 % 2147483647) / 2147483647;
const wood = () => canvas(512, 2048, (x, w, h) => { x.fillStyle = '#cfa470'; x.fillRect(0, 0, w, h); for (let i = 0; i < 900; i++) { x.strokeStyle = `rgba(${rnd() > .5 ? '120,74,36' : '236,204,158'},${.04 + rnd() * .1})`; x.lineWidth = .6 + rnd() * 2.4; const a = rnd() * w, y = rnd() * h, l = 200 + rnd() * 900; x.beginPath(); x.moveTo(a, y); x.bezierCurveTo(a + rnd() * 14 - 7, y + l / 3, a + rnd() * 14 - 7, y + l * .7, a + rnd() * 10 - 5, y + l); x.stroke(); } });
const ply = () => canvas(8, 140, (x, w) => ['#caa06a', '#b98650', '#d9b27f', '#a8542f', '#d9b27f', '#b98650', '#caa06a'].forEach((c, i) => { x.fillStyle = c; x.fillRect(0, i * 20, w, 20); }));
const noise = () => { const t = canvas(256, 256, (x, w, h) => { const d = x.createImageData(w, h); for (let i = 0; i < w * h; i++) { const v = 60 + rnd() * 195; d.data.set([v, v, v, 255], i * 4); } x.putImageData(d, 0, 0); }); t.colorSpace = T.NoColorSpace; t.wrapS = t.wrapT = T.RepeatWrapping; t.repeat.set(7, 27); return t; };
function paths(x, parts) { parts.forEach((q) => { const p = new Path2D(q.d); if (q.f && q.f !== 'none') { x.fillStyle = q.f; x.fill(p); } if (q.s && q.s !== 'none') { x.strokeStyle = q.s; x.lineWidth = q.sw; x.lineCap = 'round'; x.stroke(p); } }); }
const graphic = (base, parts) => canvas(832, 3200, (x, w, h) => { x.fillStyle = base; x.fillRect(0, 0, w, h); x.scale(8, 8); paths(x, parts); x.setTransform(1, 0, 0, 1, 0, 0); for (let i = 0; i < 260; i++) { x.fillStyle = `rgba(0,0,0,${rnd() * .022})`; x.fillRect(rnd() * w, 0, 1 + rnd() * 3, h); } });
/* Shop photo of a deck, straight from above on a plain background: find the deck, crop to it and
   stretch the edge colours outwards, so no background shows at the rounded nose and tail.
   The photo must come from the same website (or allow CORS), or the browser blocks reading it. */
async function photoTex(url) {
  const im = new Image(); im.crossOrigin = 'anonymous'; im.src = url; await im.decode();
  const w = im.naturalWidth, h = im.naturalHeight, c = document.createElement('canvas'); c.width = w; c.height = h;
  const x = c.getContext('2d', { willReadFrequently: true }); x.drawImage(im, 0, 0);
  const d = x.getImageData(0, 0, w, h).data, at = (i, j) => (j * w + i) * 4, bg = [0, 1, 2, 3].map((k) => d[at(2, 2) + k]);
  const hit = (i, j) => { const p = at(i, j); return bg[3] < 128 ? d[p + 3] > 128 : Math.abs(d[p] - bg[0]) + Math.abs(d[p + 1] - bg[1]) + Math.abs(d[p + 2] - bg[2]) > 60; };
  const rows = []; for (let j = 0; j < h; j++) { let a = 0, b = w - 1; while (a < w && !hit(a, j)) a++; while (b > a && !hit(b, j)) b--; if (b - a > 2) rows.push([j, a, b]); }
  if (!rows.length) throw new Error('No deck found in ' + url);
  const x0 = Math.min(...rows.map((q) => q[1])), x1 = Math.max(...rows.map((q) => q[2])), y0 = rows[0][0], y1 = rows.at(-1)[0];
  const cw = x1 - x0 + 1, ch = y1 - y0 + 1; if (ch < cw * 2.5) throw new Error('Photo is not a whole deck, standing upright: ' + url);
  const inset = Math.max(1, Math.round(cw * .012)), e = document.createElement('canvas'); e.width = cw; e.height = ch; const g = e.getContext('2d');
  rows.forEach(([j, a, b]) => { const l = Math.min(a + inset, b), r = Math.max(b - inset, l); g.drawImage(c, l, j, 1, 1, 0, j - y0, l - x0 + 1, 1); g.drawImage(c, r, j, 1, 1, r - x0, j - y0, x1 - r + 1, 1); g.drawImage(c, l, j, r - l + 1, 1, l - x0, j - y0, r - l + 1, 1); });
  /* mirrored, because the graphic is on the underside: this way text reads correctly */
  return canvas(832, 3200, (o, W, H) => { o.imageSmoothingQuality = 'high'; o.translate(W, 0); o.scale(-1, 1); o.drawImage(e, 0, 0, W, H); });
}
const gripTex = (parts, coarse) => canvas(840, 3240, (x, w, h) => { x.fillStyle = '#1c1c1b'; x.fillRect(0, 0, w, h); x.save(); x.translate(w / 2, h / 2); const k = w / 76; x.scale(k, k); x.translate(-100, -100); paths(x, parts); x.restore(); const n = coarse ? 60000 : 90000, s = coarse ? 3 : 1.7; for (let i = 0; i < n; i++) { const v = rnd(); x.fillStyle = v > .45 ? 'rgba(0,0,0,.42)' : 'rgba(150,150,146,.26)'; x.fillRect(rnd() * w, rnd() * h, s, s); } });
function studio(renderer) {
  const s = new T.Scene(); s.background = new T.Color('#4c4c49'); const panel = (w, h, p, i, c = '#ffffff') => { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: new T.Color(c).multiplyScalar(i), side: T.DoubleSide })); m.position.set(...p); m.lookAt(0, 0, 0); s.add(m); };
  panel(5, 2.2, [2.5, 0, 5], 7); panel(1.4, 5, [5, -4, 1.5], 5, '#fff3e2'); panel(1.4, 5, [4, 5, .5], 4, '#e8f1ff'); panel(5, 1.8, [3, 0, -5], 5); panel(6, 3, [-5, 0, 2], 2.2, '#dfe9f2'); panel(4, 1.4, [-3, 0, -4], 2.4);
  const g = new T.PMREMGenerator(renderer), e = g.fromScene(s, .03).texture; g.dispose(); return e;
}
const VIEWS = { schuin: { y: -.62, p: .5, d: 1 }, boven: { y: -.12, p: 1.32, d: 1 }, onder: { y: -.25, p: -1.12, d: 1 }, zij: { y: 0, p: .06, d: 1 }, truck: { y: -.75, p: -.5, d: .42, t: [0, -.18, -.04] }, bout: { y: -.55, p: .85, d: .21, t: [0, -.18, .01] }, wiel: { y: -.5, p: .12, d: .34, t: [.08, -.18, -.05] } };
class Board3D {
  constructor(cv) {
    this.cv = cv; this.calm = matchMedia('(prefers-reduced-motion: reduce)');
    const r = this.r = new T.WebGLRenderer({ canvas: cv, antialias: true, alpha: true, preserveDrawingBuffer: true });
    r.toneMapping = T.ACESFilmicToneMapping; r.toneMappingExposure = 1.0; r.setClearColor(0, 0);
    this.scene = new T.Scene(); this.scene.background = new T.Color('#45453f'); this.scene.environment = studio(r); this.scene.environmentIntensity = .85;
    const l = new T.DirectionalLight('#fff4e4', 1.3); l.position.set(2, -1.4, 3); this.scene.add(l); const l2 = new T.DirectionalLight('#e6efff', .9); l2.position.set(2.4, 1.6, -2.4); this.scene.add(l2);
    this.cam = new T.PerspectiveCamera(26, 1, .02, 20); this.cam.up.set(0, 0, 1);
    this.now = { ...VIEWS.schuin, t: [0, 0, 0], e: 0, z: 1 }; this.to = { ...this.now, t: [0, 0, 0] };
    this.root = new T.Group(); this.scene.add(this.root); this.bits = {}; this.keys = {}; this.tex = { wood: wood(), ply: ply(), noise: noise() };
    this.ptr = new Map(); this.L = [];
    const on = (t, e, f, o) => { t.addEventListener(e, f, o); this.L.push(() => t.removeEventListener(e, f, o)); };
    on(cv, 'pointerdown', (e) => { cv.setPointerCapture?.(e.pointerId); this.ptr.set(e.pointerId, [e.clientX, e.clientY]); this.pinch = null; this.spin = [0, 0]; cv.style.cursor = 'grabbing'; });
    on(cv, 'pointermove', (e) => { const a = this.ptr.get(e.pointerId); if (!a) return; const dx = e.clientX - a[0], dy = e.clientY - a[1]; this.ptr.set(e.pointerId, [e.clientX, e.clientY]);
      if (this.ptr.size === 2) { const [p, q] = [...this.ptr.values()], d = Math.hypot(p[0] - q[0], p[1] - q[1]); if (this.pinch) this.zoom(this.pinch / d); this.pinch = d; return; }
      const k = 5 / Math.max(260, cv.clientWidth); this.turn(-dx * k, dy * k); this.now.y = this.to.y; this.now.p = this.to.p; this.spin = [-dx * k, dy * k]; });
    const up = (e) => { if (!this.ptr.delete(e.pointerId)) return; this.pinch = null; cv.style.cursor = 'grab'; if (!this.calm.matches && this.spin && !this.ptr.size) { this.turn(this.spin[0] * 5, this.spin[1] * 3); } };
    on(cv, 'pointerup', up); on(cv, 'pointercancel', up); 
    on(cv, 'keydown', (e) => { const m = { ArrowLeft: [-.2, 0], ArrowRight: [.2, 0], ArrowUp: [0, .2], ArrowDown: [0, -.2] }[e.key]; if (m) { e.preventDefault(); this.turn(...m); } else if (e.key === '+' || e.key === '=') this.zoom(.85); else if (e.key === '-') this.zoom(1.18); });
    this.ro = new ResizeObserver(() => this.draw()); this.ro.observe(cv); cv.style.cursor = 'grab'; cv.style.touchAction = 'none';
  }
  turn(y, p) { this.to.y += y; this.to.p = clamp(this.to.p + p, -1.5, 1.5); this.go(); }
  zoom(f) { this.to.z = clamp(this.to.z * f, .35, 1.5); this.go(); }
  view(n) { const v = VIEWS[n]; if (!v) return; const turns = Math.round((this.now.y - v.y) / (2 * PI)) * 2 * PI; Object.assign(this.to, { y: v.y + turns, p: v.p, d: v.d, t: v.t || [0, 0, 0], z: 1 }); this.go(); }
  explode(on) { this.to.e = on ? 1 : 0; if (on && this.to.d < 1) { this.to.d = 1; this.to.t = [0, 0, 0]; } this.go(); }
  go() { if (this.raf || this.dead) return; const f = (t) => { this.raf = 0; const dt = Math.min(.05, (t - (this.last || t - 16)) / 1000); this.last = t; const k = this.calm.matches ? 1 : 1 - Math.exp(-dt * 7), a = this.now, b = this.to; let d = 0; ['y', 'p', 'd', 'e', 'z'].forEach((q) => { const s = (b[q] - a[q]) * k; a[q] += s; d += Math.abs(b[q] - a[q]); }); a.t = a.t.map((v, i) => { const n = v + (b.t[i] - v) * k; d += Math.abs(b.t[i] - n); return n; }); if (d < 1e-3) { Object.assign(a, b, { t: [...b.t] }); this.last = 0; } this.draw(); if (d >= 1e-3) this.raf = requestAnimationFrame(f); }; this.last = 0; this.raf = requestAnimationFrame(f); }
  part(name, key, make) { if (this.keys[name] === key) return; this.keys[name] = key; (this.bits[name] || []).forEach((o) => { this.root.remove(o); o.traverse((m) => { m.geometry?.dispose(); if (m.material) { if (m.material.map && !Object.values(this.tex).includes(m.material.map)) m.material.map.dispose(); m.material.dispose(); } }); }); this.bits[name] = make(); this.bits[name].forEach((o) => { o.userData.rest = o.position.clone(); this.root.add(o); }); }
  /* c: { deck:{id,inch,photo} or deck:{id,inch,base,parts}, grip:{id,parts,coarse}, truck:{id,mm,color,silver,lift}, wheel:{id,mm,color,cone}, bearing:{id,color} } */
  set(c) {
    const W = c.deck.inch * .0254, hb = c.truck.mm / 2000, wx = hb + .0190, lift = c.truck.lift || 0, tz = -.0532 - lift;
    const tag = (o, x, y, z) => { o.userData.out = new T.Vector3(x, y, z); return o; };
    this.part('deck', c.deck.id + W, () => { const g = new T.Group(); const gm = phys({ map: c.deck.photo ? null : graphic(c.deck.base, c.deck.parts), color: c.deck.photo ? '#8d8a82' : '#ffffff', roughness: .36, clearcoat: .8, clearcoatRoughness: .12 }), wm = phys({ map: this.tex.wood, roughness: .5, clearcoat: .25 }), pm = phys({ map: this.tex.ply, roughness: .6 });
      if (c.deck.photo) photoTex(c.deck.photo).then((t) => { if (this.dead || this.bits.deck[0] !== g) return t.dispose(); gm.map = t; gm.color.set('#ffffff'); gm.needsUpdate = true; this.draw(); }).catch((e) => console.warn(e.message));
      g.add(new T.Mesh(sheet(W, 0, false, .0004), gm), new T.Mesh(sheet(W, TH, true, .0004), wm), new T.Mesh(rim(W), pm)); return [tag(g, 0, 0, .03)]; });
    this.part('grip', c.grip.id + W, () => { const m = phys({ map: gripTex(c.grip.parts, c.grip.coarse), roughness: .97, bumpMap: this.tex.noise, bumpScale: c.grip.coarse ? 2.2 : 1.2, side: T.DoubleSide }); return [tag(new T.Mesh(sheet(W, TH + .0007, true, .0012), m), 0, 0, .135)]; });
    const bolt = c.bolt || { id: 'zwart', color: '#1b1b1c' };
    this.part('bolts', bolt.id + W, () => { const g = new T.Group(), hg = lathe([[-.0008, 0], [-.0008, .0023], [.0004, .0046], [.0011, .0046], [.0014, .0041], [.0014, 0]], 32), sg = cyl(.0022, .026, 16), kg = cyl(.0016, .0004, 6, .00005);
      const hm = bolt.shiny ? phys({ color: bolt.color, metalness: .55, roughness: .25, clearcoat: .6 }) : paint(bolt.color), sm = metal(bolt.shaft || '#35363a', .3), km = phys({ color: '#050505', roughness: .8 });
      [-1, 1].forEach((s) => [-1, 1].forEach((a) => [-1, 1].forEach((b) => { const x = a * .0206, y = s * .18 + b * .0268, z = height(y, x, W) + TH + .0012; put(g, hg, hm, [x, y, z], -PI / 2); put(g, kg, km, [x, y, z + .00135], -PI / 2); put(g, sg, sm, [x, y, z - .0135], PI / 2); }))); return [tag(g, 0, 0, .085)]; });
    this.part('truck', c.truck.id + c.truck.mm, () => [-1, 1].map((s) => { const t = truck(c.truck.mm, c.truck.color, c.truck.silver); t.rotation.z = s > 0 ? 0 : PI; t.position.set(0, s * .18, tz); return tag(t, 0, 0, -.055); }));
    this.part('wheel', c.wheel.id + c.wheel.mm + '|' + hb + tz, () => { const w = c.wheel, r = w.mm / 2000, g = w.wide ? cruiserGeo(r) : wheelGeo(r, w.cone);
      const m = () => (w.clear ? phys({ color: '#ffd9a0', roughness: .14, transmission: .82, thickness: .02, ior: 1.35, attenuationColor: new T.Color(w.color), attenuationDistance: .022, emissive: new T.Color('#7a3d06'), emissiveIntensity: .35, clearcoat: .5, clearcoatRoughness: .08 }) : phys({ color: w.color, roughness: .38, clearcoat: .15, clearcoatRoughness: .4 }));
      return [-1, 1].flatMap((s) => [-1, 1].map((x) => { const o = new T.Mesh(g, m()); if (w.clear) { const k = new T.Mesh(tube(.0140, .0119, .0300, 56), phys({ color: '#e8cf74', roughness: .25, clearcoat: .4 })); o.add(k); } o.position.set(x * wx, s * .18, tz); if (x < 0) o.rotation.z = PI; return tag(o, x * .055, 0, -.055); })); });
    this.part('bearing', c.bearing.id + '|' + hb + tz, () => [-1, 1].flatMap((s) => [-1, 1].flatMap((x) => [-1, 1].map((q) => { const o = bearing(c.bearing.color); o.position.set(x * wx + q * .0122, s * .18, tz); return tag(o, x * (q * x > 0 ? .105 : .085) + 0, 0, -.055); }))));
    this.draw();
  }
  draw() {
    const w = this.cv.clientWidth, h = this.cv.clientHeight; if (!w || !h || this.dead) return; const pr = Math.min(2, window.devicePixelRatio || 1);
    if (this.w !== w || this.h !== h || this.pr !== pr) { this.r.setPixelRatio(pr); this.r.setSize(w, h, false); this.cam.aspect = w / h; this.cam.updateProjectionMatrix(); this.w = w; this.h = h; this.pr = pr; }
    const a = this.now; Object.values(this.bits).flat().forEach((o) => o.position.copy(o.userData.rest).addScaledVector(o.userData.out, a.e));
    const v = Math.tan(13 * PI / 180), fit = Math.max(.455 / (v * this.cam.aspect), .26 / v) + .08, d = fit * a.d * a.z * (1 + .16 * a.e), c = Math.cos(a.p), cz = -.02 * (a.d >= 1 ? 1 : 0) + .02 * a.e;
    this.cam.position.set(a.t[0] + d * c * Math.cos(a.y), a.t[1] + d * c * Math.sin(a.y), a.t[2] + cz + d * Math.sin(a.p)); this.cam.lookAt(a.t[0], a.t[1], a.t[2] + cz); this.r.render(this.scene, this.cam);
  }
  dispose() { this.dead = true; cancelAnimationFrame(this.raf); this.ro.disconnect(); this.L.forEach((f) => f()); this.r.dispose(); this.r.forceContextLoss(); }
}
export { Board3D };
