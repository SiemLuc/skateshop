import * as T from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { DecalGeometry } from 'three/examples/jsm/geometries/DecalGeometry.js';
const PI = Math.PI, LEN = .81, TH = .011, R62 = 62 * PI / 180;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
function height(y, x, W) { const t = Math.max(0, Math.abs(y) - .235); const k = t > .05 ? .42 * (t - .025) : .42 * t * t / .1; return k + .006 * (x / (W / 2)) ** 2 * (Math.abs(y) < .2 ? 1 : Math.max(0, 1 - (Math.abs(y) - .2) / .06)); }
function halfw(y, W) { const e = LEN / 2 - Math.abs(y), R = .125; return e >= R ? W / 2 : W / 2 * Math.sqrt(Math.max(0, 1 - ((R - e) / R) ** 2.1)); }
const NY = 150, NX = 20;
const YS = Array.from({ length: NY + 1 }, (_, i) => -Math.cos(PI * i / NY) * LEN / 2 * .9999);
/* Half the width at YS[i]: from the shape found in the deck photo (0..1 per YS), or the usual popsicle. */
const half = (i, W, shape) => (shape ? W / 2 * shape[i] : halfw(YS[i], W));
function sheet(W, dz, up, inset = 0, shape = null) {
  const p = [], u = [], ix = [];
  YS.forEach((y0, i) => { const y = y0 * (1 - inset * 2 / LEN), w = Math.max(half(i, W, shape) - inset, 1e-4); for (let j = 0; j <= NX; j++) { const x = w * Math.sin(PI / 2 * (2 * j / NX - 1)); p.push(x, y, height(y, x, W) + dz); u.push(.5 + x / W, .5 + y / LEN); } });
  for (let i = 0; i < NY; i++) for (let j = 0; j < NX; j++) { const a = i * (NX + 1) + j, b = a + 1, c = a + NX + 1, d = c + 1; up ? ix.push(a, b, d, a, d, c) : ix.push(a, d, b, a, c, d); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(u, 2)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
function rim(W, shape = null) {
  const pts = []; YS.forEach((y, i) => pts.push([Math.max(half(i, W, shape), 1e-4), y])); for (let i = NY; i >= 0; i--) pts.push([-Math.max(half(i, W, shape), 1e-4), YS[i]]);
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
/* k: { color, silver, shiny, matte, bushing }. Polished silver shines, raw silver is duller, matte paint has no gloss. */
function truck(mm, k) {
  const root = new T.Group(), hb = mm / 2000, st = metal('#d2d5d9', .2), bu = phys({ color: k.bushing || '#d9512a', roughness: .4 });
  const al = k.silver ? phys({ color: '#d4d6d8', metalness: .6, roughness: k.shiny ? .24 : .38, clearcoat: k.shiny ? .5 : 0 }) : k.matte ? phys({ color: k.color, metalness: .15, roughness: .75 }) : paint(k.color);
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
function wheelProf(r, cone) { const w = .032, i = .012; return cone
  /* conical: the inside like a normal wheel, the outside tapers off towards the core */
  ? [[-w / 2, i], [-w / 2, .0165], [-w / 2 + .001, .0175], [-w / 2 + .0012, r - .009], [-w / 2 + .0022, r - .0056], [-w / 2 + .0042, r - .0028], [-w / 2 + .0068, r - .0008], [-w / 2 + .0095, r], [w / 2 - .0075, r], [w / 2 - .004, r - .0025], [w / 2 - .0018, r - .0075], [w / 2 - .0012, r - .011], [w / 2 - .001, .0175], [w / 2, .0165], [w / 2, i], [-w / 2, i]]
  : [[-w / 2, i], [-w / 2, .0165], [-w / 2 + .001, .0175], [-w / 2 + .0012, r - .009], [-w / 2 + .0022, r - .0056], [-w / 2 + .0042, r - .0028], [-w / 2 + .0068, r - .0008], [-w / 2 + .0095, r], [w / 2 - .0095, r], [w / 2 - .0068, r - .0008], [w / 2 - .0042, r - .0028], [w / 2 - .0022, r - .0056], [w / 2 - .0012, r - .009], [w / 2 - .001, .0175], [w / 2, .0165], [w / 2, i], [-w / 2, i]]; }
const wheelGeo = (r, cone) => lathe(wheelProf(r, cone), 88);
/* wide cruiser wheel: x is measured from the middle between the bearings, + is the outside */
function cruiserProf(r) { const a = -.0165, b = .0285; return [[a + .001, .0120], [a, .0175], [a + .0012, r - .0085], [a + .0035, r - .0038], [a + .0070, r - .0010], [a + .0110, r], [b - .0110, r], [b - .0070, r - .0010], [b - .0035, r - .0038], [b - .0012, r - .0085], [b, .0190], [b - .003, .0172], [.0170, .0140], [.0165, .0120], [a + .001, .0120]]; }
const cruiserGeo = (r) => lathe(cruiserProf(r), 96);
function bearing(shield) { const g = new T.Group(), st = metal('#d5d8dc', .18); put(g, tube(.0118, .0092, .007), st); put(g, tube(.0061, .004, .007), st); put(g, tube(.0092, .006, .0056, 48, .0002), phys({ color: shield, roughness: .35 })); return g; }
/* textures */
function canvas(w, h, draw) { const c = document.createElement('canvas'); c.width = w; c.height = h; draw(c.getContext('2d'), w, h); const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 8; return t; }
let seed = 7; const rnd = () => (seed = seed * 16807 % 2147483647) / 2147483647;
const wood = () => canvas(512, 2048, (x, w, h) => { x.fillStyle = '#cfa470'; x.fillRect(0, 0, w, h); for (let i = 0; i < 900; i++) { x.strokeStyle = `rgba(${rnd() > .5 ? '120,74,36' : '236,204,158'},${.04 + rnd() * .1})`; x.lineWidth = .6 + rnd() * 2.4; const a = rnd() * w, y = rnd() * h, l = 200 + rnd() * 900; x.beginPath(); x.moveTo(a, y); x.bezierCurveTo(a + rnd() * 14 - 7, y + l / 3, a + rnd() * 14 - 7, y + l * .7, a + rnd() * 10 - 5, y + l); x.stroke(); } });
const ply = () => canvas(8, 140, (x, w) => ['#caa06a', '#b98650', '#d9b27f', '#a8542f', '#d9b27f', '#b98650', '#caa06a'].forEach((c, i) => { x.fillStyle = c; x.fillRect(0, i * 20, w, 20); }));
const noise = () => { const t = canvas(256, 256, (x, w, h) => { const d = x.createImageData(w, h); for (let i = 0; i < w * h; i++) { const v = 60 + rnd() * 195; d.data.set([v, v, v, 255], i * 4); } x.putImageData(d, 0, 0); }); t.colorSpace = T.NoColorSpace; t.wrapS = t.wrapT = T.RepeatWrapping; t.repeat.set(7, 27); return t; };
function paths(x, parts) { parts.forEach((q) => { const p = new Path2D(q.d); if (q.f && q.f !== 'none') { x.fillStyle = q.f; x.fill(p); } if (q.s && q.s !== 'none') { x.strokeStyle = q.s; x.lineWidth = q.sw; x.lineCap = 'round'; x.stroke(p); } }); }
const graphic = (base, parts) => canvas(832, 3200, (x, w, h) => { x.fillStyle = base; x.fillRect(0, 0, w, h); x.scale(8, 8); paths(x, parts); x.setTransform(1, 0, 0, 1, 0, 0); for (let i = 0; i < 260; i++) { x.fillStyle = `rgba(0,0,0,${rnd() * .022})`; x.fillRect(rnd() * w, 0, 1 + rnd() * 3, h); } });
/* Shop photos of a deck or a griptape sheet on a plain background. The photo must come from the same
   website (or allow CORS), or the browser blocks reading its pixels.
   find(): which pixels are the part. When the photo shows several side by side (front and back,
   two colours), keep the biggest; skip loose text above or below it; measure how it is tilted. */
function find(c, bg, narrow = false) {
  const w = c.width, h = c.height, d = c.getContext('2d', { willReadFrequently: true }).getImageData(0, 0, w, h).data, at = (i, j) => (j * w + i) * 4;
  const hit = (i, j) => { const p = at(i, j); return bg[3] < 128 ? d[p + 3] > 128 : Math.abs(d[p] - bg[0]) + Math.abs(d[p + 1] - bg[1]) + Math.abs(d[p + 2] - bg[2]) > 40; };
  const col = new Array(w).fill(0); for (let j = 0; j < h; j += 2) for (let i = 0; i < w; i++) if (hit(i, j)) col[i]++;
  const segs = []; col.forEach((n, i) => { if (n <= h * .01) return; const s = segs.at(-1); if (s && i - s[1] <= 3) { s[1] = i; s[2] += n; } else segs.push([i, i, n]); });
  if (!segs.length) return null;
  /* The biggest part, unless something else is much more solid: on a flyer, a block of text next to
     the deck can be bigger, but the deck fills its columns and loose letters do not. */
  const most = Math.max(...segs.map((s) => s[2])), dense = (s) => s[2] / (s[1] - s[0] + 1), big = segs.find((s) => s[2] >= most * .75);
  const solid = segs.filter((s) => s[2] >= most * .25 && s[1] - s[0] >= w * .04).reduce((a, s) => (!a || dense(s) > dense(a) ? s : a), null);
  let [sx0, sx1] = solid && dense(solid) > dense(big) * 1.25 ? solid : big;
  /* Text right next to the deck merges with it into one wide part. The deck is the run of columns
     filled almost top to bottom around the fullest one; use it when it is clearly narrower. */
  let top = sx0; for (let i = sx0; i <= sx1; i++) if (col[i] > col[top]) top = i;
  /* How much of the photo's edge is not background: a lot means a wall or floor behind the part. */
  let rim = 0; for (let i = 0; i < w; i += 2) rim += hit(i, 1) + hit(i, h - 2); for (let j = 0; j < h; j += 2) rim += hit(1, j) + hit(w - 2, j); const noisy = rim / (w + h) > .3;
  let r0 = top, r1 = top, narrowed = false; while (r0 > sx0 && col[r0 - 1] >= col[top] * .8) r0--; while (r1 < sx1 && col[r1 + 1] >= col[top] * .8) r1++;
  if (narrow && !noisy && r1 - r0 < (sx1 - sx0) * .7 && r1 - r0 >= w * .08) { sx0 = r0; sx1 = r1; narrowed = true; }



  let run = [], rows = []; for (let j = 0; j < h; j++) { let a = sx0, b = sx1; while (a < b && !hit(a, j)) a++; while (b > a && !hit(b, j)) b--; if (b - a > 2) { if (run.length && j - run.at(-1)[0] > 3) run = []; run.push([j, a, b]); if (run.length > rows.length) rows = run; } }
  if (!rows.length) return null;
  /* Text around the deck (a flyer): near nose and tail keep only what joins the middle of the deck,
     and drop end rows where the middle is not deck, like a heading just above the nose. */
  if (narrowed) {
    const cx = Math.round((sx0 + sx1) / 2), k = Math.round(rows.length * .2), along = (j, a, b) => { if (!hit(cx, j)) return null; let l = cx, r = cx;
      for (let i = cx - 1, g = 0; i >= a && g <= 2; i--) if (hit(i, j)) { l = i; g = 0; } else g++;
      for (let i = cx + 1, g = 0; i <= b && g <= 2; i++) if (hit(i, j)) { r = i; g = 0; } else g++; return [j, l, r]; };
    rows = rows.map((q, i) => (i < k || i >= rows.length - k ? along(...q) || [q[0]] : q));
    while (rows.length && rows[0].length < 3) rows.shift(); while (rows.length && rows.at(-1).length < 3) rows.pop();
    for (let i = 1; i < rows.length; i++) if (rows[i].length < 3) rows[i] = [rows[i][0], rows[i - 1][1], rows[i - 1][2]];


    if (!rows.length) return null;
  }

  let n = 0, sx = 0, sy = 0, sxx = 0, syy = 0, sxy = 0, cr = 0, cg = 0, cb = 0;
  for (let k = 0; k < rows.length; k += 2) { const [j, a, b] = rows[k]; for (let i = a; i <= b; i += 2) if (hit(i, j)) { const p = at(i, j); n++; sx += i; sy += j; sxx += i * i; syy += j * j; sxy += i * j; cr += d[p]; cg += d[p + 1]; cb += d[p + 2]; } }
  if (!n) return null;
  /* the long axis from the second moments; turn is how far to rotate to stand it upright */
  const mx = sx / n, my = sy / n, u20 = sxx / n - mx * mx, u02 = syy / n - my * my, u11 = sxy / n - mx * my, r = Math.hypot((u20 - u02) / 2, u11);
  let turn = PI / 2 - .5 * Math.atan2(2 * u11, u20 - u02); turn = ((turn + PI / 2) % PI + PI) % PI - PI / 2;
  const long = (u20 + u02) / 2 + r > 4 * ((u20 + u02) / 2 - r);
  /* The whole height the part's columns have anything in: for a sheet whose print has background-coloured bits. */
  let ty = 0, by = h - 1; const any = (j) => { for (let i = sx0; i <= sx1; i++) if (hit(i, j)) return true; return false; }; while (ty < h - 1 && !any(ty)) ty++; while (by > ty && !any(by)) by--;
  return { rows, mx, my, turn: long ? turn : 0, noisy, sheet: [sx0, sx1, ty, by], color: `rgb(${cr / n | 0},${cg / n | 0},${cb / n | 0})` };
}
/* A deck photographed against a wall: there is no one background colour to cut away. Look for the
   deck's two long straight sides instead: the columns where the colour jumps hard in most rows,
   a deck's width apart, around the middle. Nose and tail: where the colour jumps hardest going down
   the middle. The outline in between is the usual popsicle. Returns what find() returns, or null. */
function sides(c) {
  const w = c.width, h = c.height, d = c.getContext('2d', { willReadFrequently: true }).getImageData(0, 0, w, h).data;
  const jump = (a, b) => { a *= 4; b *= 4; return Math.abs(d[a] - d[b]) + Math.abs(d[a + 1] - d[b + 1]) + Math.abs(d[a + 2] - d[b + 2]) > 70; };
  const col = new Float32Array(w); let n = 0;
  for (let j = Math.round(h * .3); j < h * .7; j++, n++) for (let i = 2; i < w - 2; i++) if (jump(j * w + i - 2, j * w + i + 2)) col[i]++;
  const near = (i) => Math.max(col[i - 1] || 0, col[i], col[i + 1] || 0);
  let best = 0, l = 0, r = 0;
  for (let a = 2; a < w * .5; a++) for (let b = Math.round(a + w * .12); b < Math.min(w - 2, a + w * .55); b++) {
    const m = (a + b) / 2; if (m < w * .3 || m > w * .7) continue; const s = Math.min(near(a), near(b)); if (s > best) { best = s; l = a; r = b; }
  }
  if (best < n * .6) return null;
  const mid = (l + r) / 2, band = (r - l) * .15, row = (j) => { let k = 0, t = 0; for (let i = Math.round(mid - band); i <= mid + band; i++, t++) if (jump((j - 2) * w + i, (j + 2) * w + i)) k++; return k / t; };
  const end = (from, to) => { let bj = -1, bs = .35; for (let j = Math.max(2, from); j < Math.min(h - 2, to); j++) { const s = row(j); if (s > bs) { bs = s; bj = j; } } return bj; };
  const top = end(2, h * .25), bot = end(h * .75, h - 2), y0 = top < 0 ? 0 : top, y1 = bot < 0 ? h - 1 : bot, cw = r - l, ch = y1 - y0 + 1;
  const rows = []; let n2 = 0, cr = 0, cg = 0, cb = 0;
  for (let j = y0; j <= y1; j++) {
    const hw = halfw((.5 - (j - y0) / (ch - 1)) * LEN, 2) * cw / 2, a = Math.round(mid - hw), b = Math.round(mid + hw); if (b - a <= 2) continue; rows.push([j, a, b]);
    if (j % 4 === 0) for (let i = a; i <= b; i += 4) { const p = (j * w + i) * 4; cr += d[p]; cg += d[p + 1]; cb += d[p + 2]; n2++; }
  }
  return rows.length && n2 ? { rows, mx: mid, my: (y0 + y1) / 2, turn: 0, edge: .04, color: `rgb(${cr / n2 | 0},${cg / n2 | 0},${cb / n2 | 0})` } : null;
}
/* Cut the part out, standing upright, with the edge colours stretched outwards so no background
   shows at the rounded nose and tail. ratio: how much longer than wide it must be to count.
   Returns { canvas, shape, color }, only { color } when the photo shows something else, or null. */
async function cutOut(url, ratio, busy = false, rect = false) {
  const im = new Image(); im.crossOrigin = 'anonymous'; im.src = url; await im.decode();
  let c = document.createElement('canvas'); c.width = im.naturalWidth; c.height = im.naturalHeight; c.getContext('2d', { willReadFrequently: true }).drawImage(im, 0, 0);
  const p = c.getContext('2d').getImageData(2, 2, 1, 1).data, bg = [p[0], p[1], p[2], p[3]];
  let f = find(c, bg);
  if (f && Math.abs(f.turn) > .04) {
    const D = Math.ceil(Math.hypot(c.width, c.height)), o = document.createElement('canvas'); o.width = o.height = D; const x = o.getContext('2d', { willReadFrequently: true });
    if (bg[3] >= 128) { x.fillStyle = `rgb(${bg[0]},${bg[1]},${bg[2]})`; x.fillRect(0, 0, D, D); }
    x.translate(D / 2, D / 2); x.rotate(f.turn); x.drawImage(c, -f.mx, -f.my); c = o; f = find(c, bg);
  }
  const box = (q) => q && { x0: Math.min(...q.rows.map((r) => r[1])), x1: Math.max(...q.rows.map((r) => r[2])), y0: q.rows[0][0], y1: q.rows.at(-1)[0] };
  const tall = (b) => b && b.y1 - b.y0 + 1 >= (b.x1 - b.x0 + 1) * ratio;
  /* Nothing long found: maybe the part stands next to text, as on a flyer. Try again for the solid part only. */
  if (!tall(box(f))) { const n = find(c, bg, true); if (tall(box(n))) f = n; }
  /* busy: the part may stand in front of a wall or a floor, not on one plain colour. Then look for its sides. */
  if (busy && (!tall(box(f)) || f?.noisy)) {
 const s = sides(c); if (s && tall(box(s))) f = s; }
  if (!f) return null;
  /* rect: a griptape sheet is a rectangle. Take all of it, even where its print is as light as the background. */
  if (rect && f.sheet) { const [a, b, t, u] = f.sheet; if (u - t + 1 >= (b - a + 1) * ratio) f = { ...f, rows: Array.from({ length: u - t + 1 }, (_, k) => [t + k, a, b]) }; }
  const { rows } = f, { x0, x1, y0, y1 } = box(f);
  const cw = x1 - x0 + 1, ch = y1 - y0 + 1; if (ch < cw * ratio) return { color: f.color };
  const inset = Math.max(1, Math.round(cw * (f.edge || .012)))
, e = document.createElement('canvas'); e.width = cw; e.height = ch; const g = e.getContext('2d');
  const at = new Map(rows.map((q) => [q[0], q])); let last = rows[0];
  for (let j = y0; j <= y1; j++) { const [, a, b] = last = at.get(j) || last; const l = Math.min(a + inset, b), r = Math.max(b - inset, l); g.drawImage(c, l, j, 1, 1, 0, j - y0, l - x0 + 1, 1); g.drawImage(c, r, j, 1, 1, r - x0, j - y0, x1 - r + 1, 1); g.drawImage(c, l, j, r - l + 1, 1, l - x0, j - y0, r - l + 1, 1); }
  /* the outline: half the width at each YS, as part of the widest point, smoothed over a few rows.
     YS runs from tail to nose; the top of the photo is the nose end of the texture. */
  /* The first rows of a photo are too blunt, so round the last 5 cm off like a real nose. */
  const shape = YS.map((y) => { const j = Math.round(y0 + (.5 - y / LEN) * (ch - 1)); let s = 0, m = 0; for (let k = -3; k <= 3; k++) { const q = at.get(j + k); if (q) { s += (q[2] - q[1] + 1) / cw; m++; } } const R = .05, t = Math.max(0, R - (LEN / 2 - Math.abs(y))) / R; return clamp(Math.min(m ? s / m : 0, Math.sqrt(Math.max(0, 1 - t * t))), .02, 1); });
  /* Keep the usual popsicle when the outline is close to it (on average under 7% of the width off)
     and nose and tail are alike. Old school shapes differ from front to back: in the shop's photos
     a popsicle's ends differ under 3% on average, shaped decks (Grosso, Jalopi Freeloader) 3.7% or more. */
  const off = YS.reduce((sum, y, i) => sum + Math.abs(shape[i] - halfw(y, 2)), 0) / YS.length;
  const lopsided = YS.reduce((sum, y, i) => sum + Math.abs(shape[i] - shape[NY - i]), 0) / YS.length;

  return { canvas: e, shape: off < .07 && lopsided < .033 ? null : shape, color: f.color };



}
/* The colour of a part in its photo (trucks, bushings): how much of it is grey, how light it is,
   and the average of its coloured pixels. Small, so it is quick. */
async function tone(url) {
  const im = new Image(); im.crossOrigin = 'anonymous'; im.src = url; await im.decode();
  const s = 96, c = document.createElement('canvas'); c.width = c.height = s; const x = c.getContext('2d', { willReadFrequently: true }); x.drawImage(im, 0, 0, s, s);
  const d = x.getImageData(0, 0, s, s).data, bg = [d[0], d[1], d[2], d[3]], hex = (...v) => '#' + v.map((q) => Math.round(q).toString(16).padStart(2, '0')).join('');
  let n = 0, grey = 0, light = 0, cr = 0, cg = 0, cb = 0, cn = 0;
  for (let i = 0; i < d.length; i += 4) { const r = d[i], g = d[i + 1], b = d[i + 2]; if (bg[3] < 128 ? d[i + 3] < 128 : Math.abs(r - bg[0]) + Math.abs(g - bg[1]) + Math.abs(b - bg[2]) < 40) continue;
    const hi = Math.max(r, g, b), lo = Math.min(r, g, b); n++; light += (hi + lo) / 510; if (!hi || (hi - lo) / hi < .2) grey++; else { cr += r; cg += g; cb += b; cn++; } }
  return n ? { grey: grey / n, light: light / n, color: cn ? hex(cr / cn, cg / cn, cb / cn) : null } : null;
}
/* A wheel photo from the side: the print as a round sticker for the outside of the wheel, and the
   urethane colour. The print covers the face, but the thin outer rim is bare urethane: take the
   median colour there. A photo at an angle (an oval, not a circle) gives only the colour. */
async function wheelFace(url) {
  const im = new Image(); im.crossOrigin = 'anonymous'; im.src = url; await im.decode();
  const c = document.createElement('canvas'); c.width = im.naturalWidth; c.height = im.naturalHeight; c.getContext('2d', { willReadFrequently: true }).drawImage(im, 0, 0);
  const p = c.getContext('2d').getImageData(2, 2, 1, 1).data, f = find(c, [p[0], p[1], p[2], p[3]]); if (!f) return null;
  const { rows } = f, x0 = Math.min(...rows.map((q) => q[1])), x1 = Math.max(...rows.map((q) => q[2])), y0 = rows[0][0], y1 = rows.at(-1)[0], w = x1 - x0 + 1, h = y1 - y0 + 1;
  const S = 512, e = document.createElement('canvas'); e.width = e.height = S; const g = e.getContext('2d', { willReadFrequently: true });
  g.beginPath(); g.arc(S / 2, S / 2, S / 2, 0, 2 * PI); g.clip(); g.imageSmoothingQuality = 'high'; g.drawImage(c, x0, y0, w, h, 0, 0, S, S);
  const d = g.getImageData(0, 0, S, S).data, rim = [[], [], []];
  for (let a = 0; a < 2 * PI; a += PI / 180) for (const q of [.955, .97, .985]) { const k = (Math.round(S / 2 + Math.sin(a) * q * S / 2) * S + Math.round(S / 2 + Math.cos(a) * q * S / 2)) * 4; if (d[k + 3] > 200) rim.forEach((c, n) => c.push(d[k + n])); }
  const color = rim[0].length ? '#' + rim.map((c) => c.sort((x, y) => x - y)[c.length >> 1].toString(16).padStart(2, '0')).join('') : null;

  return { canvas: Math.abs(w / h - 1) < .08 ? e : null, color };
}
/* A thin skin over the outside of a wheel (+x), from the core (radius core) round the shoulder to
   the tread, with the photo projected straight from the side, the way it was taken. */
function sideGeo(prof, R, core, seg = 88) {
  const q = prof.filter(([x, r]) => x > 0 && r >= core).sort((a, b) => a[1] - b[1]), p = [], uv = [], ix = [];
  q.forEach(([x, r]) => { for (let i = 0; i <= seg; i++) { const a = 2 * PI * i / seg, y = r * 1.004 * Math.cos(a), z = r * 1.004 * Math.sin(a); p.push(x + .0003, y, z); uv.push(.5 + y / (2 * R), .5 + z / (2 * R)); } });
  for (let j = 0; j < q.length - 1; j++) for (let i = 0; i < seg; i++) { const a = j * (seg + 1) + i, b = a + seg + 1; ix.push(a, b, b + 1, a, b + 1, a + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
/* mirrored, because the graphic is on the underside: this way text reads correctly */
const deckTex = (e) => canvas(832, 3200, (o, W, H) => { o.imageSmoothingQuality = 'high'; o.translate(W, 0); o.scale(-1, 1); o.drawImage(e, 0, 0, W, H); });
/* photo: a griptape sheet cut out of its shop photo, drawn instead of the paths */
/* cut: a thin line cut out of the grip ('tail', 'midden', 'nose'), showing the wood. The nose is +y.
   Nose and tail: on the middle side of the bolts (the holes are at 0.153 and 0.207), as skaters cut it. */
const CUTS = { tail: -.135, midden: 0, nose: .135 };

const gripTex = (parts, coarse, photo = null, cut = null, color = null) => canvas(840, 3240, (x, w, h) => { x.fillStyle = color || '#1c1c1b'; x.fillRect(0, 0, w, h); if (photo) { /* leave out the sheet's own edge in the photo: often a light line or shadow */ const mx = photo.width * .05, my = photo.height * .012; x.imageSmoothingQuality = 'high'; x.drawImage(photo, mx, my, photo.width - 2 * mx, photo.height - 2 * my, 0, 0, w, h); }
 else { x.save(); x.translate(w / 2, h / 2); const k = w / 76; x.scale(k, k); x.translate(-100, -100); paths(x, parts); x.restore(); } const n = coarse ? 60000 : 90000, s = coarse ? 3 : 1.7; for (let i = 0; i < n; i++) { const v = rnd(); x.fillStyle = v > .45 ? 'rgba(0,0,0,.42)' : 'rgba(150,150,146,.26)'; x.fillRect(rnd() * w, rnd() * h, s, s); }
  if (cut in CUTS) { const y = (.5 - CUTS[cut] / LEN) * h, b = .005 / LEN * h; x.fillStyle = '#d6b789'; x.fillRect(0, y - b / 2, w, b); x.fillStyle = 'rgba(0,0,0,.35)'; x.fillRect(0, y - b / 2, w, 2); x.fillRect(0, y + b / 2 - 2, w, 2); } });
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
    this.root = new T.Group(); this.scene.add(this.root); this.bits = {}; this.tones = new Map(); this.keys = {}; this.tex = { wood: wood(), ply: ply(), noise: noise() };
    this.ptr = new Map(); this.L = []; this.stickers = []; this.stickerId = 0; this.images = new Map();
    const on = (t, e, f, o) => { t.addEventListener(e, f, o); this.L.push(() => t.removeEventListener(e, f, o)); };
    on(cv, 'pointerdown', (e) => { cv.setPointerCapture?.(e.pointerId); this.ptr.set(e.pointerId, [e.clientX, e.clientY]); this.pinch = null; this.spin = [0, 0]; cv.style.cursor = 'grabbing'; });
    on(cv, 'pointermove', (e) => { const a = this.ptr.get(e.pointerId); if (!a || this.dragging) return; const dx = e.clientX - a[0], dy = e.clientY - a[1]; this.ptr.set(e.pointerId, [e.clientX, e.clientY]);
      if (this.ptr.size === 2) { const [p, q] = [...this.ptr.values()], d = Math.hypot(p[0] - q[0], p[1] - q[1]); if (this.pinch) this.zoom(this.pinch / d); this.pinch = d; return; }
      const k = 5 / Math.max(260, cv.clientWidth); this.turn(-dx * k, dy * k); this.now.y = this.to.y; this.now.p = this.to.p; this.spin = [-dx * k, dy * k]; });
    const up = (e) => { if (!this.ptr.delete(e.pointerId)) return; this.pinch = null; cv.style.cursor = 'grab'; if (!this.calm.matches && this.spin && !this.ptr.size) { this.turn(this.spin[0] * 5, this.spin[1] * 3); } };
    on(cv, 'pointerup', up); on(cv, 'pointercancel', up);
    /* a click (not a drag) with a sticker picked: put it where the click hits the board */
    /* pressing on a sticker picks it and drags it over the board, instead of turning the board */
    on(cv, 'pointerdown', (e) => { this.down = [e.clientX, e.clientY]; if (this.armed) return; const hit = this.ray(e, this.stickers.map((p) => p.mesh).filter(Boolean)); this.dragging = hit && this.stickers.find((p) => p.mesh === hit.object); if (this.dragging) this.choose(this.dragging.id); });
    on(cv, 'pointermove', (e) => { if (this.dragging) this.slide(this.dragging, e); });
    on(cv, 'pointerup', (e) => { this.dragging = null; if (this.armed && this.down && Math.hypot(e.clientX - this.down[0], e.clientY - this.down[1]) < 6) this.stick(e); });
    on(cv, 'keydown', (e) => { const m = { ArrowLeft: [-.2, 0], ArrowRight: [.2, 0], ArrowUp: [0, .2], ArrowDown: [0, -.2] }[e.key]; if (m) { e.preventDefault(); this.turn(...m); } else if (e.key === '+' || e.key === '=') this.zoom(.85); else if (e.key === '-') this.zoom(1.18); });
    this.ro = new ResizeObserver(() => this.draw()); this.ro.observe(cv); cv.style.cursor = 'grab'; cv.style.touchAction = 'none';
  }
  turn(y, p) { this.to.y += y; this.to.p = clamp(this.to.p + p, -1.5, 1.5); this.go(); }
  zoom(f) { this.to.z = clamp(this.to.z * f, .35, 1.5); this.go(); }
  view(n) { const v = VIEWS[n]; if (!v) return; const turns = Math.round((this.now.y - v.y) / (2 * PI)) * 2 * PI; Object.assign(this.to, { y: v.y + turns, p: v.p, d: v.d, t: v.t || [0, 0, 0], z: 1 }); this.go(); }
  explode(on) { this.to.e = on ? 1 : 0; if (on && this.to.d < 1) { this.to.d = 1; this.to.t = [0, 0, 0]; } this.go(); }
  go() { if (this.raf || this.dead) return; const f = (t) => { this.raf = 0; const dt = Math.min(.05, (t - (this.last || t - 16)) / 1000); this.last = t; const k = this.calm.matches ? 1 : 1 - Math.exp(-dt * 7), a = this.now, b = this.to; let d = 0; ['y', 'p', 'd', 'e', 'z'].forEach((q) => { const s = (b[q] - a[q]) * k; a[q] += s; d += Math.abs(b[q] - a[q]); }); a.t = a.t.map((v, i) => { const n = v + (b.t[i] - v) * k; d += Math.abs(b.t[i] - n); return n; }); if (d < 1e-3) { Object.assign(a, b, { t: [...b.t] }); this.last = 0; } this.draw(); if (d >= 1e-3) this.raf = requestAnimationFrame(f); }; this.last = 0; this.raf = requestAnimationFrame(f); }
  part(name, key, make) { if (this.keys[name] === key) return; this.keys[name] = key; (this.bits[name] || []).forEach((o) => { this.root.remove(o); o.traverse((m) => { m.geometry?.dispose(); if (m.material) { if (m.material.map && !Object.values(this.tex).includes(m.material.map)) m.material.map.dispose(); m.material.dispose(); } }); }); this.bits[name] = make(); this.bits[name].forEach((o) => { o.userData.rest = o.position.clone(); this.root.add(o); }); }
  /* The 3D board knows a part only from its photo: read it once, then draw the board again. */
  photo(url, read) {
    if (!url) return null; const key = read.name + url; if (this.tones.has(key)) return this.tones.get(key); this.tones.set(key, null);
    read(url).then((t) => { this.tones.set(key, t); if (t && !this.dead && this.cfg) this.set(this.cfg); }).catch((e) => console.warn(e.message)); return null;
  }

  /* The deck takes the outline
 of its photo (old school, cruiser, square nose); the griptape follows. */
  /* Stickers. arm() picks one ({ name, url, width in metres }); the next click on the board sticks it there,
     on the griptape or on the bottom. A sticker is a decal: it follows the curve of the deck. */
  arm(s) { this.armed = s; this.cv.style.cursor = s ? 'crosshair' : 'grab'; }
  target(on) { return on === 'grip' ? this.bits.grip?.[0] : this.bits.deck?.[0]?.children[0]; }
  /* the first hit of the pointer on these objects */
  ray(e, objects) {
    if (!objects.length) return null; const r = this.cv.getBoundingClientRect(), rc = new T.Raycaster(); this.root.updateMatrixWorld(true); this.cam.updateMatrixWorld();
    rc.setFromCamera(new T.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), this.cam); return rc.intersectObjects(objects, false)[0] || null;
  }
  stick(e) {
    const hit = this.ray(e, [this.target('grip'), this.target('deck')].filter(Boolean)); if (!hit) return;
    const p = { ...this.armed, id: ++this.stickerId, rot: 0, on: hit.object === this.target('grip') ? 'grip' : 'deck', point: hit.object.worldToLocal(hit.point.clone()), normal: hit.face.normal.clone() };
    this.stickers.push(p); this.arm(null); this.selected = p.id; this.decal(p); this.onStickers?.(this.stickerList());
  }
  /* move a sticker to where the pointer is, on the same side of the board; at most once per frame */
  slide(p, e) {
    if (this.sliding) return; this.sliding = requestAnimationFrame(() => { this.sliding = 0;
      const t = this.target(p.on), hit = t && this.ray(e, [t]); if (!hit) return; p.point = t.worldToLocal(hit.point.clone()); p.normal = hit.face.normal.clone(); this.decal(p); });
  }
  /* turn a sticker by deg degrees */
  turnSticker(id, deg) { const p = this.stickers.find((q) => q.id === id); if (!p) return; p.rot = (p.rot + deg * PI / 180) % (2 * PI); this.choose(id); this.decal(p); }
  choose(id) { this.selected = id; this.onStickers?.(this.stickerList()); }
  stickerList() { return this.stickers.map((p) => ({ id: p.id, name: p.name, on: p.on, selected: p.id === this.selected })); }
  unstick(id) { this.stickers = this.stickers.filter((p) => { if (p.id !== id && id !== 'all') return true; this.drop(p); return false; }); this.draw(); this.onStickers?.(this.stickerList()); }
  drop(p) { if (!p.mesh) return; p.mesh.removeFromParent(); p.mesh.geometry.dispose(); p.mesh.material.map?.dispose(); p.mesh.material.dispose(); p.mesh = null; }
  image(url) { if (!this.images.has(url)) { const im = new Image(); im.crossOrigin = 'anonymous'; im.src = url; this.images.set(url, im.decode().then(() => im)); } return this.images.get(url); }
  async decal(p) {
    const t = this.target(p.on); if (!t) return; p.geo = t.geometry; const im = await this.image(p.url);
    if (this.dead || !this.stickers.includes(p) || this.target(p.on) !== t || t.geometry !== p.geo) return;
    this.root.updateMatrixWorld(true); this.drop(p);
    /* the sticker's width runs along the deck, its height across */
    const at = t.localToWorld(p.point.clone()), n = p.normal.clone().transformDirection(t.matrixWorld), o = new T.Object3D(); o.position.copy(at); o.up.set(1, 0, 0); o.lookAt(at.clone().add(n)); o.rotateZ(p.rot || 0);

    const g = new DecalGeometry(t, at, o.rotation, new T.Vector3(p.width, p.width * im.naturalHeight / im.naturalWidth, .04)); g.applyMatrix4(t.matrixWorld.clone().invert());
    const map = new T.Texture(im); map.colorSpace = T.SRGBColorSpace; map.anisotropy = 8; map.needsUpdate = true;
    p.mesh = new T.Mesh(g, phys({ map, transparent: true, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4, roughness: .45, clearcoat: .3 })); t.add(p.mesh); this.draw();
  }
  /* after the deck or griptape changed shape: lay every sticker again on the new surface */
  restick() { this.stickers.forEach((p) => { const t = this.target(p.on); if (t && (p.mesh?.parent !== t || p.geo !== t.geometry)) this.decal(p); }); }
  reshape(shape) {
    this.shape = shape; const swap = (m, g) => { m.geometry.dispose(); m.geometry = g; }, [bottom, top, edge] = this.bits.deck[0].children;
    swap(bottom, sheet(this.W, 0, false, .0004, shape)); swap(top, sheet(this.W, TH, true, .0004, shape)); swap(edge, rim(this.W, shape)); this.fitGrip(); this.restick();
  }
  fitGrip() { const m = this.bits.grip?.[0]; if (m && m.userData.shape !== this.shape) { m.geometry.dispose(); m.geometry = sheet(this.W, TH + .0007, true, 0, this.shape);
 m.userData.shape = this.shape; } }
  /* c: { deck:{id,inch,photo} or deck:{id,inch,base,parts}, grip:{id,parts,coarse,photo?}, truck:{id,mm,color,silver,lift}, wheel:{id,mm,color,cone,wide,clear}, bearing:{id,color}, bolt:{id,color,shiny,shaft} } */
  set(c) {
    this.cfg = c;
    const W = this.W = c.deck.inch * .0254, hb = c.truck.mm / 2000, wx = hb + .0190, lift = c.truck.lift || 0, tz = -.0532 - lift;
    const tag = (o, x, y, z) => { o.userData.out = new T.Vector3(x, y, z); return o; };
    this.part('deck', c.deck.id + W, () => { this.shape = null; const g = new T.Group(); const gm = phys({ map: c.deck.photo ? null : graphic(c.deck.base, c.deck.parts), color: c.deck.photo ? '#8d8a82' : '#ffffff', roughness: .36, clearcoat: .8, clearcoatRoughness: .12 }), wm = phys({ map: this.tex.wood, roughness: .5, clearcoat: .25 }), pm = phys({ map: this.tex.ply, roughness: .6 });

      /* no single deck in the photo: at least its main colour, instead of grey */
      if (c.deck.photo) cutOut(c.deck.photo, 2.4, true).then(
(r) => { if (this.dead || this.bits.deck[0] !== g || !r) return; if (r.canvas) { gm.map = deckTex(r.canvas); gm.color.set('#ffffff'); gm.needsUpdate = true; this.reshape(r.shape); } else gm.color.set(r.color); this.draw(); }).catch((e) => console.warn(e.message));
      g.add(new T.Mesh(sheet(W, 0, false, .0004), gm), new T.Mesh(sheet(W, TH, true, .0004), wm), new T.Mesh(rim(W), pm)); return [tag(g, 0, 0, .03)]; });
    this.part('grip', [c.grip.id, W, c.grip.cut, c.grip.color].join('|'), () => { const m = phys({ map: gripTex(c.grip.parts, c.grip.coarse, null, c.grip.cut, c.grip.color), roughness: .97, bumpMap: this.tex.noise, bumpScale: c.grip.coarse ? 2.2 : 1.2, side: T.DoubleSide }), o = tag(new T.Mesh(sheet(W, TH + .0007, true, 0, this.shape), m), 0, 0, .135); o.userData.shape = this.shape;
      /* 2.5: a 9 x 33 inch sheet on its side, cut a little short in the photo, is under 3 times as long */
      if (c.grip.photo) cutOut(c.grip.photo, 2.5, false, true).then(

(r) => { if (this.dead || this.bits.grip[0] !== o || !r?.canvas) return; m.map.dispose(); m.map = gripTex([], c.grip.coarse, r.canvas, c.grip.cut); m.needsUpdate = true; this.draw(); }).catch((e) => console.warn(e.message));
      return [o]; });
    this.fitGrip();

    const bolt = c.bolt || { id: 'zwart', color: '#1b1b1c' };
    this.part('bolts', bolt.id + W + (bolt.colors || []).join(), () => { const g = new T.Group(), hg = lathe([[-.0008, 0], [-.0008, .0023], [.0004, .0046], [.0011, .0046], [.0014, .0041], [.0014, 0]], 32), sg = cyl(.0022, .026, 16), kg = cyl(.0016, .0004, 6, .00005);
      const hm = bolt.shiny ? phys({ color: bolt.color, metalness: .55, roughness: .25, clearcoat: .6 }) : paint(bolt.color), sm = metal(bolt.shaft || '#35363a', .3), km = phys({ color: '#050505', roughness: .8 });
      /* colors: a bag with bolts in several colours (like rasta): each truck gets one of each, head and shaft alike */
      const mix = bolt.colors?.length ? bolt.colors.map((c) => paint(c)) : null;
      [-1, 1].forEach((s) => [-1, 1].forEach((a) => [-1, 1].forEach((b) => { const x = a * .0206, y = s * .18 + b * .0268, z = height(y, x, W) + TH + .0012, own = mix && mix[((a > 0) * 2 + (b > 0) + (s > 0)) % mix.length];
        put(g, hg, own || hm, [x, y, z], -PI / 2); put(g, kg, km, [x, y, z + .00135], -PI / 2); put(g, sg, own || sm, [x, y, z - .0135], PI / 2); }))); return [tag(g, 0, 0, .085)]; });

    /* Colours that only the photo tells: mostly grey and light is silver, mostly grey and dark is black. */
    const k = { ...c.truck, bushing: c.truck.bushingColor }, tt = this.photo(c.truck.photo, tone), bt = this.photo(c.truck.bushingPhoto, tone);
    if (tt) Object.assign(k, tt.grey > .75 && tt.light > .38 ? { silver: true, shiny: k.shiny || tt.light > .6 } : { silver: false, color: tt.grey > .75 || !tt.color ? '#1d1d1e' : tt.color });
    if (bt) k.bushing = bt.grey > .75 || !bt.color ? (bt.light > .55 ? '#ece9df' : '#1d1d1e') : bt.color;
    this.part('truck', [c.truck.id, c.truck.mm, k.color, k.silver, k.shiny, k.matte, k.bushing].join('|'), () => [-1, 1].map((s) => { const t = truck(c.truck.mm, k); t.rotation.z = s > 0 ? 0 : PI; t.position.set(0, s * .18, tz); return tag(t, 0, 0, -.055); }));
    /* The colour from the photo, unless the admin set one (named). The name is only the fallback. */

    const fc = this.photo(c.wheel.photo, wheelFace), wc = c.wheel.named || !fc?.color ? c.wheel.color : fc.color;
    this.part('wheel', [c.wheel.id, c.wheel.mm, hb, tz, wc, !!fc?.canvas].join('|'), () => { const w = { ...c.wheel, color: wc }, r = w.mm / 2000, prof = w.wide ? cruiserProf(r) : wheelProf(r, w.cone), g = lathe(prof, w.wide ? 96 : 88);
      /* the print, over the whole outside of the wheel */
      let dm = null; if (fc?.canvas) { const t = new T.CanvasTexture(fc.canvas); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 8; dm = phys({ map: t, transparent: true, roughness: .38, clearcoat: .15, polygonOffset: true, polygonOffsetFactor: -2 }); }
      const fg = dm && sideGeo(prof, r, w.wide ? .019 : .0165);
      const m = () => (w.clear ? phys({ color: '#ffd9a0', roughness: .14, transmission: .82, thickness: .02, ior: 1.35, attenuationColor: new T.Color(w.color), attenuationDistance: .022, emissive: new T.Color('#7a3d06'), emissiveIntensity: .35, clearcoat: .5, clearcoatRoughness: .08 }) : phys({ color: w.color, roughness: .38, clearcoat: .15, clearcoatRoughness: .4 }));
      return [-1, 1].flatMap((s) => [-1, 1].map((x) => { const o = new T.Mesh(g, m()); if (dm) o.add(new T.Mesh(fg, dm));
 if (w.clear) { const k = new T.Mesh(tube(.0140, .0119, .0300, 56), phys({ color: '#e8cf74', roughness: .25, clearcoat: .4 })); o.add(k); } o.position.set(x * wx, s * .18, tz); if (x < 0) o.rotation.z = PI; return tag(o, x * .055, 0, -.055); })); });
    this.part('bearing', c.bearing.id + '|' + hb + tz, () => [-1, 1].flatMap((s) => [-1, 1].flatMap((x) => [-1, 1].map((q) => { const o = bearing(c.bearing.color); o.position.set(x * wx + q * .0122, s * .18, tz); return tag(o, x * (q * x > 0 ? .105 : .085) + 0, 0, -.055); }))));
    this.restick();
    this.draw();
  }

  draw() {
    const w = this.cv.clientWidth, h = this.cv.clientHeight; if (!w || !h || this.dead) return; const pr = Math.min(2, window.devicePixelRatio || 1);
    if (this.w !== w || this.h !== h || this.pr !== pr) { this.r.setPixelRatio(pr); this.r.setSize(w, h, false); this.cam.aspect = w / h; this.cam.updateProjectionMatrix(); this.w = w; this.h = h; this.pr = pr; }
    const a = this.now; Object.values(this.bits).flat().forEach((o) => o.position.copy(o.userData.rest).addScaledVector(o.userData.out, a.e));
    const v = Math.tan(13 * PI / 180), fit = Math.max(.455 / (v * this.cam.aspect), .26 / v) + .08, d = fit * a.d * a.z * (1 + .16 * a.e), c = Math.cos(a.p), cz = -.02 * (a.d >= 1 ? 1 : 0) + .02 * a.e;
    this.cam.position.set(a.t[0] + d * c * Math.cos(a.y), a.t[1] + d * c * Math.sin(a.y), a.t[2] + cz + d * Math.sin(a.p)); this.cam.lookAt(a.t[0], a.t[1], a.t[2] + cz); this.r.render(this.scene, this.cam);
  }
  /* a kickflip: pop up, spin once around the long axis (y), land flat again */
  kickflip() {
    if (this.flipping || this.dead) return; const t0 = performance.now(), ms = 950, ease = (x) => (x < .5 ? 2 * x * x : 1 - (2 - 2 * x) ** 2 / 2);
    const f = (t) => { if (this.dead) return; const s = Math.min(1, (t - t0) / ms), o = this.root;
      o.position.z = .9 * s * (1 - s); o.rotation.y = -2 * PI * ease(clamp((s - .08) / .74, 0, 1)); o.rotation.x = .35 * Math.sin(PI * Math.min(1, s * 1.6)) * (1 - s);
      if (s < 1) this.flipping = requestAnimationFrame(f); else { this.flipping = 0; o.position.z = 0; o.rotation.set(0, 0, 0); } this.draw(); };
    this.flipping = requestAnimationFrame(f);
  }
  dispose() { this.dead = true; cancelAnimationFrame(this.raf); cancelAnimationFrame(this.flipping);
 this.ro.disconnect(); this.L.forEach((f) => f()); this.r.dispose(); this.r.forceContextLoss(); }
}
export { Board3D };
