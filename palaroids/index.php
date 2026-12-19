<?php
$cfg = json_decode(file_get_contents(__DIR__ . '/words.json'), true);
if (!$cfg) { http_response_code(500); exit('Erro ao ler words.json'); }
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#070514">
<title><?= htmlspecialchars($cfg['titulo']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
<style>
  :root{--bg:#070514;--ink:#f4e9d0;--amber:#ffb000;--mag:#ff2e97;--cyan:#00e5ff;--lime:#b6ff3c}
  *{box-sizing:border-box}
  html,body{margin:0;height:100%;background:#000;color:var(--ink);font-family:'Press Start 2P','Courier New',monospace}
  body{display:flex;align-items:center;justify-content:center}
  #wrap{position:relative;width:min(100vw,calc(100vh*4/3));aspect-ratio:4/3;background:var(--bg);overflow:hidden;
    box-shadow:0 0 0 4px #1c1440,0 0 60px #ff2e9744}
  canvas{width:100%;height:100%;display:block}
  #wrap::after{content:"";position:absolute;inset:0;pointer-events:none;
    background:repeating-linear-gradient(0deg,rgba(0,0,0,.28) 0 2px,transparent 2px 4px);
    box-shadow:inset 0 0 120px rgba(0,0,0,.65)}
  #ov{position:absolute;inset:0;z-index:2;display:flex;flex-direction:column;align-items:center;justify-content:center;
    gap:16px;text-align:center;background:rgba(7,5,20,.86);padding:4%;font-size:clamp(8px,1.5vw,13px);line-height:1.8}
  #ov.off{display:none}
  h1{margin:0;font-size:clamp(20px,5vw,42px);color:var(--amber);text-shadow:4px 4px 0 var(--mag)}
  h2{margin:0;font-size:clamp(16px,3.5vw,28px);color:var(--mag);text-shadow:3px 3px 0 #4b0f35}
  .c{color:var(--cyan)}.l{color:var(--lime)}.a{color:var(--amber)}.m{color:var(--mag)}
  .blink{animation:bl 1s steps(2) infinite}@keyframes bl{50%{opacity:0}}
  @media (prefers-reduced-motion:reduce){.blink{animation:none}}
  input,button{font:inherit;font-size:1em;padding:.7em 1em;border:3px solid var(--cyan);background:#0d0a26;color:var(--ink);text-transform:uppercase}
  button{cursor:pointer;border-color:var(--amber);color:var(--amber)}
  button:hover,button:focus-visible,input:focus-visible{outline:3px solid var(--mag);outline-offset:2px}
  table{border-collapse:collapse;min-width:60%}td{padding:.2em 1em}td:last-child{text-align:right;color:var(--amber)}
  #kb,#pz{display:none}

  /* ---------- celular / tablet ---------- */
  body.touch{display:block;position:fixed;inset:0;overflow:hidden;overscroll-behavior:none;
    -webkit-user-select:none;user-select:none;-webkit-touch-callout:none;-webkit-tap-highlight-color:transparent}
  .touch #app{display:flex;flex-direction:column;height:100vh;height:100dvh;
    padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}
  .touch #wrap{flex:1;min-height:0;width:100%;aspect-ratio:auto;box-shadow:none}
  .touch canvas{position:absolute;inset:0;touch-action:none}
  .touch #kb{display:flex;flex-direction:column;gap:6px;padding:6px 3px;background:#0d0a26;border-top:2px solid #2a1f5c;touch-action:none}
  .row{display:flex;gap:4px;justify-content:center}
  #kb button{flex:1 1 0;min-width:0;max-width:76px;height:clamp(40px,6.4dvh,54px);padding:0;border-width:2px;border-radius:6px;
    font:bold 20px 'Courier New',monospace;color:var(--ink);border-color:#3b2d7a;background:#171040;outline:0;touch-action:none}
  #kb .num button{color:var(--cyan)}
  #kb .row.mid{padding:0 2%}
  #kb button.w{flex-grow:1.5;font-size:clamp(10px,3.2vw,13px);color:var(--amber)}
  #kb button.down{background:var(--amber);border-color:var(--amber);color:#070514}
  .touch #pz{display:block;position:absolute;right:8px;top:38px;z-index:1;width:44px;height:40px;padding:0;font-size:11px;opacity:.75}
  .touch #ov{position:fixed;z-index:10;justify-content:safe center;overflow-y:auto;font-size:clamp(9px,2.8vw,13px);
    padding:calc(16px + env(safe-area-inset-top)) 16px calc(16px + env(safe-area-inset-bottom))}
  .touch #ov>*{flex-shrink:0}
  .touch h1{font-size:clamp(18px,6.4vw,40px)}
  .touch input{font-size:16px;width:12em;max-width:100%;-webkit-user-select:text;user-select:text}
  .touch #ov button{min-height:48px}
  @media (orientation:landscape){
    .touch #kb{gap:4px;padding:4px}
    #kb button{height:clamp(30px,8.8dvh,46px);font-size:17px}
    .touch #ov{gap:10px;font-size:10px}
  }
</style>
</head>
<body>
<div id="app">
  <div id="wrap">
    <canvas id="cv" width="800" height="600"></canvas>
    <button id="pz" type="button" aria-label="Pausar">II</button>
    <div id="ov"></div>
  </div>
  <div id="kb" aria-label="Teclado do jogo"></div>
</div>
<script>
const CFG = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE) ?>;
let W = 800, H = 600, PX = W / 2, PY = H - 52;
const TOUCH = matchMedia('(pointer: coarse)').matches || /[?&]touch=1/.test(location.search);
if (TOUCH) document.body.classList.add('touch');
const GLOW = TOUCH ? 0 : 1;               // brilho desligado no celular (desempenho)
const MAX_AST = TOUCH ? 3 : 4, MAX_SHIP = TOUCH ? 2 : 3;
const RITMO = TOUCH ? .75 : 1;            // velocidade no toque (menor = mais fácil)
const pace = () => TOUCH ? RITMO * (PY / 548) : 1;  // mesmo tempo de queda em qualquer altura de tela
const buzz = ms => { if (TOUCH && navigator.vibrate) navigator.vibrate(ms); };
const cv = document.getElementById('cv'), ctx = cv.getContext('2d'), ov = document.getElementById('ov');
const norm = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const HUD = "12px 'Press Start 2P','Courier New',monospace";
const WORDF = "bold 18px 'Courier New',monospace";
const SPR = ["00100000100","00010001000","00111111100","01101110110","11111111111","10111111101","10100000101","00011011000"];

/* ---------- som ---------- */
let AC;
function beep(f, d, t = 'square', v = .04) {
  try {
    AC = AC || new (window.AudioContext || window.webkitAudioContext)();
    if (AC.state === 'suspended') AC.resume();
    const o = AC.createOscillator(), g = AC.createGain();
    o.type = t; o.frequency.value = f; g.gain.value = v;
    o.connect(g); g.connect(AC.destination); o.start();
    g.gain.exponentialRampToValueAtTime(.0001, AC.currentTime + d); o.stop(AC.currentTime + d);
  } catch (e) {}
}

/* ---------- estado ---------- */
let S = { mode: 'menu' }, last = 0;
const stars = Array.from({ length: 70 }, () => ({ x: Math.random() * W, y: Math.random() * H, s: .3 + Math.random() }));
const lvl = () => 1 + Math.floor(S.kills / CFG.kills_por_nivel);
const tier = () => CFG.niveis[Math.min(lvl() - 1, CFG.niveis.length - 1)];
const mult = () => Math.min(5, 1 + Math.floor(S.streak / 10));
const R = n => 1 + Math.floor(Math.random() * n);

function reset() {
  S = { mode: 'play', score: 0, kills: 0, lives: CFG.vidas, streak: 0, t: 0, ast: [], ships: [], bul: [], fx: [],
        buf: '', lock: null, tA: 0, tS: 2, aim: -Math.PI / 2, shake: 0, flash: 0, banner: 0, lastLvl: 1 };
  ov.className = 'off';
}

/* ---------- criação de inimigos ---------- */
// sorteia algumas posições e fica com a mais afastada do que ainda está no alto
function freeX(r) {
  const near = [...S.ast, ...S.ships].filter(o => o.y < H * .35);
  let best = W / 2, score = -Infinity;
  for (let i = 0; i < 8; i++) {
    const x = r + Math.random() * Math.max(0, W - 2 * r);
    const d = Math.min(W, ...near.map(o => Math.abs(o.x - x)));
    if (d > score) { score = d; best = x; }
  }
  return best;
}

function spawnAst() {
  const T = tier();
  const usedLetters = S.ast.map(a => a.n[0]), usedWords = S.ast.map(a => a.w);
  let pool = T.palavras.filter(w => !usedWords.includes(w));
  const free = pool.filter(w => !usedLetters.includes(norm(w)[0]));
  if (free.length) pool = free;
  const w = pool[Math.floor(Math.random() * pool.length)];
  const r = w.length * 5.8 + 14;
  S.ast.push({
    w, n: norm(w), i: 0, shots: 0, hits: 0, done: false, r,
    x: freeX(r), y: -r * .6,
    vy: (20 + Math.random() * 10) * (1 + .08 * lvl()),
    rot: 0, vr: (Math.random() - .5) * 1.2,
    pts: Array.from({ length: 11 }, () => .8 + Math.random() * .3)
  });
}

function mathQ(T) {
  const op = T.operacoes[Math.floor(Math.random() * T.operacoes.length)];
  let a, b, r;
  if (op === '+') { a = R(T.max); b = R(T.max); r = a + b; }
  else if (op === '-') { a = R(T.max); b = R(a); r = a - b; }
  else if (op === '×') { a = R(T.mult); b = R(T.mult); r = a * b; }
  else { b = R(T.mult); r = R(T.mult); a = b * r; }
  return { q: `${a} ${op} ${b}`, ans: String(r) };
}

function spawnShip() {
  const T = tier(); let m, tries = 0;
  do { m = mathQ(T); tries++; } while (S.ships.some(s => s.ans === m.ans) && tries < 12);
  const bx = freeX(90);
  S.ships.push({ ...m, bx, x: bx, y: -30, ph: Math.random() * 6, vy: (14 + Math.random() * 6) * (1 + .06 * lvl()), done: false, r: 24 });
}

/* ---------- tiro e entrada ---------- */
function fire(t, kind) {
  S.bul.push({ x: PX, y: PY, t, k: kind });
  S.aim = Math.atan2(t.y - PY, t.x - PX);
  beep(kind === 'a' ? 520 : 860, .06);
}
function wrong() { S.streak = 0; S.flash = .15; beep(110, .15, 'sawtooth'); buzz(40); }

function letterKey(c) {
  S.buf = '';
  let pool = (S.lock && !S.lock.done) ? [S.lock] : S.ast.filter(a => !a.done);
  pool = pool.filter(a => a.n[a.i] === c);
  if (!pool.length) return wrong();
  const a = pool.sort((p, q) => q.i - p.i || q.y - p.y)[0];
  S.lock = a; a.i++; a.shots++;
  S.streak++; S.score += 10 * mult();
  fire(a, 'a');
  if (a.i >= a.n.length) { a.done = true; S.lock = null; }
}

function checkBuf(force) {
  const live = S.ships.filter(s => !s.done);
  if (!live.some(s => s.ans.startsWith(S.buf))) { S.buf = ''; return wrong(); }
  const hit = live.filter(s => s.ans === S.buf);
  const longer = live.some(s => s.ans !== S.buf && s.ans.startsWith(S.buf));
  if (hit.length && (!longer || force)) {
    const s = hit.sort((p, q) => q.y - p.y)[0];
    s.done = true; S.buf = ''; S.streak++;
    fire(s, 's');
  } else if (force) { S.buf = ''; wrong(); }
}

function press(k) {
  if (S.mode !== 'play') return;
  if (k === 'Escape') { S.lock = null; S.buf = ''; return; }
  if (k === 'Backspace') { S.buf = S.buf.slice(0, -1); return; }
  if (k === 'Enter' || k === ' ') { if (S.buf) checkBuf(true); return; }
  if (/^[0-9]$/.test(k)) { if (S.buf.length < 4) { S.buf += k; checkBuf(false); } return; }
  const c = norm(k);
  if (/^[a-z]$/.test(c)) letterKey(c);
}

function pause() {
  if (S.mode !== 'play') return;
  S.mode = 'pause';
  showOv(`<h2>PAUSA</h2><button id="go">CONTINUAR</button>`);
  document.getElementById('go').onclick = resume;
}
function resume() { S.mode = 'play'; ov.className = 'off'; }

addEventListener('keydown', e => {
  if (e.target.tagName === 'INPUT' || e.ctrlKey || e.metaKey || e.altKey) return;
  const k = e.key;
  if (S.mode !== 'play') {
    if (k === 'Enter') { e.preventDefault(); if (S.mode === 'pause') resume(); else reset(); }
    return;
  }
  if (k === 'Backspace' || k === 'Enter' || k === ' ') e.preventDefault();
  press(k);
});
addEventListener('blur', pause);
document.addEventListener('visibilitychange', () => { if (document.hidden) pause(); });
document.getElementById('pz').onclick = pause;

/* ---------- teclado na tela ---------- */
const kb = document.getElementById('kb');
[['1234567890', 'num'], ['qwertyuiop', ''], ['asdfghjkl', 'mid'], ['zxcvbnm', '']].forEach(([keys, cls], n) => {
  const row = document.createElement('div'); row.className = 'row ' + cls;
  const add = (label, key, wide, aria) => {
    const b = document.createElement('button');
    b.type = 'button'; b.textContent = label; b.dataset.k = key; b.tabIndex = -1;
    if (wide) b.className = 'w';
    if (aria) b.setAttribute('aria-label', aria);
    row.appendChild(b);
  };
  if (n === 3) add('SOLTAR', 'Escape', true, 'Soltar a palavra atual');
  [...keys].forEach(c => add(c.toUpperCase(), c));
  if (n === 2) add('OK', 'Enter', true, 'Confirmar número');
  if (n === 3) add('⌫', 'Backspace', true, 'Apagar número');
  kb.appendChild(row);
});
// pointerdown responde no instante do toque e aceita dois polegares ao mesmo tempo
kb.addEventListener('pointerdown', e => {
  e.preventDefault();
  const b = e.target.closest('button'); if (!b) return;
  b.classList.add('down'); setTimeout(() => b.classList.remove('down'), 110);
  press(b.dataset.k);
});
kb.addEventListener('contextmenu', e => e.preventDefault());

// tocar num asteroide escolhe a palavra-alvo
cv.addEventListener('pointerdown', e => {
  if (S.mode !== 'play') return;
  const q = cv.getBoundingClientRect();
  const x = (e.clientX - q.left) * W / q.width, y = (e.clientY - q.top) * H / q.height;
  const hit = S.ast.filter(a => !a.done && Math.abs(a.x - x) < a.r && Math.abs(a.y - y) < a.r * .6 + 14)
    .sort((p, q) => Math.hypot(p.x - x, p.y - y) - Math.hypot(q.x - x, q.y - y))[0];
  if (hit) { S.lock = hit; S.buf = ''; }
});

/* ---------- tamanho da tela ---------- */
function resize() {
  if (!TOUCH) return;
  const q = document.getElementById('wrap').getBoundingClientRect();
  if (!q.width || !q.height) return;
  const ow = W, oy = PY, a = q.width / q.height, dpr = Math.min(2, devicePixelRatio || 1);
  if (a < 1) { W = 420; H = W / a; } else { H = Math.max(260, 420 / a); W = H * a; }
  PX = W / 2; PY = H - 52;
  cv.width = Math.round(q.width * dpr); cv.height = Math.round(q.height * dpr);
  ctx.setTransform(cv.width / W, 0, 0, cv.height / H, 0, 0);
  const kx = W / ow, ky = PY / oy;
  for (const o of [...stars, ...(S.ast || []), ...(S.ships || []), ...(S.bul || []), ...(S.fx || [])]) {
    o.x *= kx; o.y *= ky; if (o.bx !== undefined) o.bx *= kx;
  }
}
new ResizeObserver(resize).observe(document.getElementById('wrap'));

/* ---------- atualização ---------- */
function boom(x, y, col, n = 18) {
  for (let i = 0; i < n; i++) {
    const a = Math.random() * 6.28, v = 40 + Math.random() * 200;
    S.fx.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, life: .5 + Math.random() * .4, col });
  }
}
function loseLife(x, y) {
  S.lives--; S.streak = 0; S.shake = .4; S.buf = ''; boom(x, y, '#ff2e97', 26); beep(80, .4, 'sawtooth', .08); buzz(200);
  if (S.lives <= 0) gameOver();
}
function kill(t, isShip) {
  t.dead = true;
  const list = isShip ? S.ships : S.ast;
  list.splice(list.indexOf(t), 1);
  S.kills++;
  S.score += (isShip ? 100 : t.w.length * 10) * mult();
  boom(t.x, t.y, isShip ? '#ff2e97' : '#ffb000', isShip ? 22 : 30);
  beep(isShip ? 300 : 220, .2, 'sawtooth', .06);
  if (lvl() !== S.lastLvl) { S.lastLvl = lvl(); S.banner = 2; beep(880, .3, 'triangle', .06); }
}

function update(dt) {
  S.t += dt; S.shake = Math.max(0, S.shake - dt); S.flash = Math.max(0, S.flash - dt); S.banner = Math.max(0, S.banner - dt);
  const L = lvl();
  if ((S.tA -= dt) <= 0 && S.ast.length < MAX_AST) { spawnAst(); S.tA = Math.max(1.6, 4 - .25 * L); }
  if ((S.tS -= dt) <= 0 && S.ships.length < MAX_SHIP) { spawnShip(); S.tS = Math.max(2.6, 6 - .4 * L); }

  for (const a of [...S.ast]) {
    a.y += a.vy * pace() * dt; a.rot += a.vr * dt;
    if (a.y > PY - 30) { S.ast.splice(S.ast.indexOf(a), 1); a.dead = true; if (S.lock === a) S.lock = null; loseLife(a.x, a.y); if (S.mode !== 'play') return; }
  }
  for (const s of [...S.ships]) {
    s.y += s.vy * pace() * dt; s.x = s.bx + Math.sin(S.t * 1.3 + s.ph) * 55;
    if (s.y > PY - 30) { S.ships.splice(S.ships.indexOf(s), 1); s.dead = true; loseLife(s.x, s.y); if (S.mode !== 'play') return; }
  }
  for (const b of [...S.bul]) {
    if (b.t.dead) { S.bul.splice(S.bul.indexOf(b), 1); continue; }
    const dx = b.t.x - b.x, dy = b.t.y - b.y, d = Math.hypot(dx, dy), step = 760 * dt;
    if (d < step + 14) {
      S.bul.splice(S.bul.indexOf(b), 1);
      boom(b.x, b.y, '#00e5ff', 5);
      if (b.k === 'a') { b.t.hits++; if (b.t.done && b.t.hits >= b.t.shots) kill(b.t, false); }
      else kill(b.t, true);
    } else { b.x += dx / d * step; b.y += dy / d * step; }
  }
  for (const f of S.fx) { f.x += f.vx * dt; f.y += f.vy * dt; f.life -= dt; }
  S.fx = S.fx.filter(f => f.life > 0);
  for (const s of stars) { s.y += s.s * 20 * dt; if (s.y > H) s.y = 0; }
}

/* ---------- desenho ---------- */
function drawAst(a) {
  ctx.save(); ctx.translate(a.x, a.y);
  const prog = a.i / a.n.length;
  ctx.save(); ctx.rotate(a.rot); ctx.scale(1, .6);
  ctx.beginPath();
  a.pts.forEach((p, i) => { const ang = i / a.pts.length * 6.283; ctx[i ? 'lineTo' : 'moveTo'](Math.cos(ang) * a.r * p, Math.sin(ang) * a.r * p); });
  ctx.closePath(); ctx.fillStyle = '#1a0f2e'; ctx.fill();
  ctx.lineWidth = 3; ctx.strokeStyle = a === S.lock ? '#b6ff3c' : (prog > 0 ? '#ffd24a' : '#ffb000');
  ctx.shadowColor = ctx.strokeStyle; ctx.shadowBlur = 12 * GLOW; ctx.stroke(); ctx.restore();
  ctx.font = WORDF; ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
  const w = ctx.measureText(a.w).width, done = a.w.slice(0, a.i), rest = a.w.slice(a.i);
  ctx.fillStyle = '#b6ff3c'; ctx.fillText(done, -w / 2, 1);
  ctx.fillStyle = '#f4e9d0'; ctx.fillText(rest, -w / 2 + ctx.measureText(done).width, 1);
  ctx.restore();
}

function drawShip(s) {
  const px = 4, ox = s.x - 22, oy = s.y - 16, active = S.buf && s.ans.startsWith(S.buf);
  ctx.fillStyle = active ? '#ffd24a' : '#ff2e97'; ctx.shadowColor = ctx.fillStyle; ctx.shadowBlur = 10 * GLOW;
  SPR.forEach((row, j) => [...row].forEach((c, i) => { if (c === '1') ctx.fillRect(ox + i * px, oy + j * px, px, px); }));
  ctx.shadowBlur = 0;
  ctx.font = HUD; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
  const txt = s.q + ' = ?', tw = ctx.measureText(txt).width + 14;
  ctx.fillStyle = '#0d0a26'; ctx.fillRect(s.x - tw / 2, oy + 38, tw, 22);
  ctx.strokeStyle = active ? '#ffd24a' : '#00e5ff'; ctx.lineWidth = 2; ctx.strokeRect(s.x - tw / 2, oy + 38, tw, 22);
  ctx.fillStyle = active ? '#ffd24a' : '#00e5ff'; ctx.fillText(txt, s.x, oy + 54);
}

function drawPlayer() {
  ctx.save(); ctx.translate(PX, PY); ctx.rotate(S.aim + Math.PI / 2);
  ctx.strokeStyle = '#00e5ff'; ctx.lineWidth = 3; ctx.shadowColor = '#00e5ff'; ctx.shadowBlur = 12 * GLOW;
  ctx.beginPath(); ctx.moveTo(0, -24); ctx.lineTo(16, 16); ctx.lineTo(0, 8); ctx.lineTo(-16, 16); ctx.closePath(); ctx.stroke();
  ctx.restore();
}

function draw() {
  ctx.save();
  ctx.fillStyle = '#070514'; ctx.fillRect(0, 0, W, H);
  if (S.shake > 0) ctx.translate((Math.random() - .5) * 10, (Math.random() - .5) * 10);
  for (const s of stars) { ctx.fillStyle = s.s > 1 ? '#f4e9d0' : '#6a5fa8'; ctx.fillRect(s.x, s.y, 2, 2); }
  if (S.mode === 'menu') { ctx.restore(); return; }
  ctx.strokeStyle = '#2a1f5c'; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(0, PY + 34); ctx.lineTo(W, PY + 34); ctx.stroke();
  S.ast.forEach(a => { if (a !== S.lock) drawAst(a); }); if (S.lock && !S.lock.dead) drawAst(S.lock); S.ships.forEach(drawShip);
  for (const b of S.bul) { ctx.fillStyle = b.k === 'a' ? '#b6ff3c' : '#ffd24a'; ctx.shadowColor = ctx.fillStyle; ctx.shadowBlur = 10 * GLOW; ctx.fillRect(b.x - 3, b.y - 3, 6, 6); }
  ctx.shadowBlur = 0;
  for (const f of S.fx) { ctx.globalAlpha = Math.max(0, f.life * 2); ctx.fillStyle = f.col; ctx.fillRect(f.x, f.y, 3, 3); }
  ctx.globalAlpha = 1;
  drawPlayer();
  ctx.restore();

  ctx.font = HUD; ctx.textBaseline = 'alphabetic';
  ctx.textAlign = 'left'; ctx.fillStyle = '#ffb000'; ctx.fillText('PONTOS ' + String(S.score).padStart(6, '0'), 14, 28);
  ctx.textAlign = 'center'; ctx.fillStyle = '#00e5ff'; ctx.fillText('NÍVEL ' + lvl(), W / 2, 28);
  ctx.textAlign = 'right'; ctx.fillStyle = '#ff2e97'; ctx.fillText('♥'.repeat(Math.max(0, S.lives)), W - 14, 28);
  if (S.streak >= 10) { ctx.textAlign = 'left'; ctx.fillStyle = '#b6ff3c'; ctx.fillText('COMBO x' + mult(), 14, 50); }
  ctx.textAlign = 'left'; ctx.fillStyle = '#f4e9d0'; ctx.fillText('> ' + S.buf + (Math.floor(S.t * 2) % 2 ? '_' : ' '), 14, H - 14);
  if (S.banner > 0) { ctx.textAlign = 'center'; ctx.fillStyle = '#ffd24a'; ctx.font = "20px 'Press Start 2P','Courier New',monospace"; ctx.fillText('NÍVEL ' + lvl() + ' — ' + tier().nome.toUpperCase(), W / 2, H / 2, W - 20); }
  if (S.flash > 0) { ctx.fillStyle = 'rgba(255,46,151,.18)'; ctx.fillRect(0, 0, W, H); }
}

function loop(ts) {
  const dt = Math.min(.05, (ts - last) / 1000 || 0); last = ts;
  if (S.mode === 'play') update(dt);
  else for (const s of stars) { s.y += s.s * 20 * dt; if (s.y > H) s.y = 0; }
  draw(); requestAnimationFrame(loop);
}

/* ---------- telas e ranking ---------- */
function showOv(html) { ov.innerHTML = html; ov.className = ''; }
const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const table = rows => rows.length ? '<table>' + rows.map((r, i) => `<tr><td>${i + 1}.</td><td>${esc(r.nome)}</td><td>${r.pontos}</td></tr>`).join('') + '</table>' : '<p>Nenhum recorde ainda.</p>';

async function getScores(post) {
  try {
    const r = await fetch('scores.php', post ? { method: 'POST', body: JSON.stringify(post) } : {});
    return await r.json();
  } catch (e) { return []; }
}

async function menu() {
  S = { mode: 'menu' };
  showOv(`<h1>${esc(CFG.titulo)}</h1>
    <p class="c">Palavras são asteroides: digite as letras, cada acerto é um tiro.<br>
    Naves invasoras trazem contas: digite o resultado para abatê-las.</p>
    <p class="a">${TOUCH ? 'Toque num asteroide para mirar nele · SOLTAR cancela · OK confirma o número'
      : 'ESC cancela a palavra atual · BACKSPACE apaga número · ENTER confirma'}</p>
    <button id="go">JOGAR</button>${TOUCH ? '' : '<p class="blink l">OU PRESSIONE ENTER</p>'}<div id="top"></div>`);
  document.getElementById('go').onclick = reset;
  const t = await getScores(); const el = document.getElementById('top'); if (el) el.innerHTML = '<p class="m">RECORDES</p>' + table(t);
}

function gameOver() {
  S.mode = 'over';
  showOv(`<h2>FIM DE JOGO</h2><p class="a">PONTOS: ${S.score}</p>
    <div><input id="nm" maxlength="10" placeholder="SEU NOME" autocomplete="off"> <button id="sv">SALVAR</button></div>
    <button id="go">JOGAR DE NOVO</button><div id="top"></div>`);
  const go = document.getElementById('go');
  // evita reiniciar sem querer quem ainda estava digitando
  go.disabled = true; setTimeout(() => go.disabled = false, 800); go.onclick = reset;
  let saved = false;
  const nm = document.getElementById('nm'), done = async () => {
    if (saved) return; saved = true;
    const t = await getScores({ nome: nm.value, pontos: S.score });
    nm.parentNode.remove(); document.getElementById('top').innerHTML = '<p class="m">RECORDES</p>' + table(t);
  };
  document.getElementById('sv').onclick = done;
  nm.addEventListener('keydown', e => { if (e.key === 'Enter') done(); });
  if (!TOUCH) setTimeout(() => nm.focus(), 50);
}

menu(); requestAnimationFrame(loop);
</script>
</body>
</html>
