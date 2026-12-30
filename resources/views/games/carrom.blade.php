<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<title>Carrom 3D — Chinchins Live</title>
<style>
:root{
  --bg:#21140d;
  --panel:rgba(28,17,11,0.92);
  --glass:rgba(36,23,15,0.88);
  --line:#5a4332;
  --gold:#f5b830;
  --text:#f6eee2;
}
*{box-sizing:border-box;user-select:none;-webkit-tap-highlight-color:transparent}
html,body{
  margin:0;padding:0;width:100%;height:100%;overflow:hidden;
  background:radial-gradient(ellipse at center,#2c1b11 0%,#1a0f09 100%);
  color:var(--text);font-family:"Segoe UI",system-ui,-apple-system,sans-serif;
}

/* ── MAIN GAME CONTAINER ─────────────────────────── */
.shell{
  position:relative;width:100%;height:100%;
  display:flex;flex-direction:column;align-items:center;justify-content:space-between;
  padding:8px 10px calc(10px + env(safe-area-inset-bottom,0));
}

/* TOP HUD & PLAYER CARDS (2P or 4P with Live Profile Pictures!) */
.top-bar{
  width:100%;max-width:860px;display:flex;align-items:center;gap:8px;z-index:10;
}
.hud-btn{
  width:38px;height:38px;border-radius:12px;border:1px solid var(--line);
  background:var(--panel);color:var(--text);font-size:17px;cursor:pointer;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
  transition:transform .12s,border-color .15s;
}
.hud-btn:hover{border-color:var(--gold)}
.hud-btn:active{transform:scale(.92)}

.players-strip{
  flex:1;display:grid;gap:8px;
  grid-template-columns:repeat(2,minmax(0,1fr));
}
.players-strip.four-p{grid-template-columns:repeat(4,minmax(0,1fr))}
.players-strip.one-p{grid-template-columns:1fr}

.p-card{
  display:flex;align-items:center;gap:9px;padding:6px 10px;
  border:1.5px solid var(--line);border-radius:14px;background:var(--panel);
  transition:border-color .2s,box-shadow .2s;min-width:0;
}
.p-card.on{border-color:var(--gold);box-shadow:0 0 0 2.5px rgba(245,184,48,.32)}
.p-card.r{flex-direction:row-reverse;text-align:right}

.p-avatar-wrap{
  position:relative;width:36px;height:36px;border-radius:10px;flex-shrink:0;
  border:2px solid var(--line);overflow:hidden;background:#3a2416;
  display:flex;align-items:center;justify-content:center;font-weight:900;font-size:14px;color:#fff;
}
.p-card.on .p-avatar-wrap{border-color:var(--gold)}
.p-avatar-wrap img{width:100%;height:100%;object-fit:cover;display:block}
.p-coin-dot{
  position:absolute;right:-3px;bottom:-3px;width:14px;height:14px;border-radius:50%;
  border:1.5px solid #22150e;
}
.p-coin-dot.w{background:#f1e8d4}
.p-coin-dot.b{background:#1d1c22;border-color:#888}

.p-info{min-width:0;flex:1}
.p-name{font-size:13px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block}
.p-sub{font-size:10.5px;opacity:.75;display:block}
.p-score{font-size:20px;font-weight:900;color:var(--gold);flex-shrink:0}

#msg{
  margin:4px auto;padding:5px 16px;border:1px solid var(--line);border-radius:30px;
  background:rgba(20,12,8,.78);font-size:12.5px;font-weight:600;text-align:center;
  max-width:94%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;z-index:10;
}

/* CANVAS BOARD STAGE */
.board-wrap{
  flex:1;min-height:0;width:100%;max-width:840px;
  display:flex;align-items:center;justify-content:center;position:relative;
}
canvas{
  display:block;max-width:100%;max-height:100%;
  width:auto;height:auto;aspect-ratio:4/3;
  touch-action:none;cursor:crosshair;
}

/* BOTTOM CONTROLS + GRADIENT POWER BAR (Exact Screenshot 5!) */
.controls{
  width:100%;max-width:740px;display:flex;flex-direction:column;gap:6px;z-index:10;
}
.power-bar-wrap{
  width:100%;height:14px;border-radius:999px;background:rgba(255,255,255,.1);
  border:1px solid var(--line);overflow:hidden;position:relative;
}
.power-bar-fill{
  height:100%;width:65%;border-radius:999px;
  background:linear-gradient(90deg,#4ade80 0%,#facc15 55%,#f87171 100%);
  transition:width .06s linear;
}
.power-bar-lbl{
  position:absolute;left:10px;top:50%;transform:translateY(-50%);
  font-size:9px;font-weight:900;letter-spacing:1px;color:#1b120b;text-shadow:0 1px 0 rgba(255,255,255,.4);
}
.ctrl-row{display:flex;gap:10px;align-items:center}
.slider-box{
  flex:1;font-size:10px;font-weight:700;letter-spacing:.7px;color:rgba(246,238,226,.7);
  padding:8px 14px;border:1px solid var(--line);border-radius:14px;background:var(--panel);
}
.slider-box input{width:100%;margin-top:4px;accent-color:var(--gold);cursor:pointer}
.btn-gold{
  background:linear-gradient(180deg,#ffcf56,#efa81d);color:#2a1a05;border:0;
  border-radius:14px;padding:14px 22px;font-family:inherit;font-weight:800;font-size:15px;
  cursor:pointer;box-shadow:0 4px 14px rgba(245,184,48,.3);
}
.btn-gold:disabled{opacity:.4;cursor:not-allowed}

/* ── OVERLAY MENUS (EXACT Screenshots 1, 2, 3!) ──── */
.overlay{
  position:fixed;inset:0;z-index:50;display:none;align-items:center;justify-content:center;
  padding:16px;background:rgba(16,9,5,.48);backdrop-filter:blur(4px);
}
.overlay.open{display:flex}

.menu-card{
  width:100%;max-width:390px;max-height:92vh;overflow-y:auto;
  background:var(--glass);backdrop-filter:blur(16px);
  border:1.5px solid rgba(255,255,255,.16);border-radius:22px;
  padding:24px 22px 20px;box-shadow:0 24px 60px rgba(0,0,0,.7);text-align:center;
}
.coin-emblem{
  display:grid;grid-template-columns:repeat(2,14px);gap:4px;justify-content:center;margin-bottom:10px;
}
.coin-emblem span{width:14px;height:14px;border-radius:50%;display:block}
.menu-title{margin:0 0 6px;font-size:34px;font-weight:900;letter-spacing:-.5px;color:#fff}
.menu-sub{margin:0 0 18px;font-size:13px;color:rgba(246,238,226,.72);line-height:1.45}

.m-btn{
  width:100%;padding:13px 16px;border-radius:12px;border:1px solid rgba(255,255,255,.18);
  background:rgba(255,255,255,.08);color:#fff;font-family:inherit;font-size:15px;font-weight:700;
  cursor:pointer;margin-bottom:9px;transition:background .15s,transform .1s;
}
.m-btn:hover{background:rgba(255,255,255,.14)}
.m-btn:active{transform:scale(.98)}
.m-btn.primary{
  background:linear-gradient(180deg,#ffcf56,#efa81d);color:#261604;border:none;font-weight:800;
}
.m-row{display:flex;gap:9px;margin-bottom:10px}
.m-row .m-btn{margin-bottom:0}
.m-link{
  background:none;border:none;color:rgba(246,238,226,.8);text-decoration:underline;
  font-size:13px;font-weight:600;cursor:pointer;margin:4px 0 8px;
}
.m-foot{font-size:11px;color:rgba(246,238,226,.45);line-height:1.5}

.modal-head{
  display:flex;align-items:center;gap:12px;margin-bottom:16px;text-align:left;
}
.back-sq{
  width:34px;height:34px;border-radius:10px;border:1px solid rgba(255,255,255,.18);
  background:rgba(0,0,0,.3);color:#fff;font-size:16px;cursor:pointer;
}
.modal-head h2{margin:0;font-size:21px;font-weight:800}

.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px}
.stat-box{
  background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);
  border-radius:12px;padding:10px 4px;
}
.stat-box b{display:block;font-size:20px;color:#fff}
.stat-box small{font-size:10px;color:rgba(246,238,226,.65)}
.stat-row{
  display:flex;justify-content:space-between;padding:9px 2px;
  border-bottom:1px solid rgba(255,255,255,.09);font-size:13.5px;font-weight:600;
}
.stat-row span:last-child{opacity:.75}
.m-btn.danger{color:#f87171;border-color:rgba(248,113,113,.3);margin-top:12px;margin-bottom:0}

@media (max-width: 640px){
  .players-strip.four-p{grid-template-columns:repeat(2,minmax(0,1fr))}
  .p-avatar-wrap{width:30px;height:30px}
  .p-name{font-size:11.5px}
  .p-score{font-size:17px}
}
</style>
</head>
<body>
<div class="shell">
  <!-- TOP HUD & LIVE PLAYER CARDS -->
  <div class="top-bar">
    <button class="hud-btn" title="Main Menu" onclick="openMenu()">🏠</button>
    <div class="players-strip" id="playersStrip"></div>
    <button class="hud-btn" title="Rotate Board 90°" onclick="rotateManual()">↻</button>
    <button class="hud-btn" title="Settings" onclick="openSettings()">⚙️</button>
  </div>

  <div id="msg" aria-live="polite"></div>

  <!-- 3D ROTATING CARROM CANVAS -->
  <div class="board-wrap">
    <canvas id="cv" width="1440" height="1080"></canvas>
  </div>

  <!-- POWER BAR + STRIKER POSITION + SHOOT -->
  <div class="controls">
    <div class="power-bar-wrap">
      <div class="power-bar-fill" id="powerFill"></div>
      <span class="power-bar-lbl">POWER</span>
    </div>
    <div class="ctrl-row">
      <label class="slider-box">STRIKER POSITION<input type="range" id="pos" min="230" max="770" value="500"></label>
      <button class="btn-gold" id="shoot">Shoot</button>
    </div>
  </div>
</div>

<!-- 1. MAIN MENU OVERLAY (Exact Screenshot 1!) -->
<div class="overlay open" id="menuOverlay">
  <div class="menu-card">
    <div class="coin-emblem">
      <span style="background:#f1e8d4"></span>
      <span style="background:#24222a;border:1px solid #666"></span>
      <span style="background:#24222a;border:1px solid #666"></span>
      <span style="background:#c8162f"></span>
    </div>
    <h1 class="menu-title">Carrom 3D</h1>
    <p class="menu-sub">A realistic 3D carrom board. Flick, bank and pocket your coins.</p>

    <button class="m-btn primary" onclick="openCpuDiff()">Play vs Computer</button>
    <button class="m-btn" onclick="startMatch('2p')">Two players</button>
    <button class="m-btn" onclick="startMatch('4p')">Four players (2 vs 2)</button>
    <button class="m-btn" onclick="startMatch('practice')">Practice</button>

    <div class="m-row">
      <button class="m-btn" onclick="openStats()">Statistics</button>
      <button class="m-btn" onclick="openSettings()">Settings</button>
    </div>
    <button class="m-link" onclick="openHowTo()">How to play</button>
    <div class="m-foot">Live Streaming Multiplayer Ready<br>Chinchins Live • Carrom 3D</div>
  </div>
</div>

<!-- CPU DIFFICULTY PICKER -->
<div class="overlay" id="cpuOverlay">
  <div class="menu-card">
    <div class="modal-head">
      <button class="back-sq" onclick="showOnly('menuOverlay')">←</button>
      <h2>Select Difficulty</h2>
    </div>
    <button class="m-btn" onclick="startMatch('cpu','easy')">Easy</button>
    <button class="m-btn primary" onclick="startMatch('cpu','medium')">Medium</button>
    <button class="m-btn" onclick="startMatch('cpu','hard')">Hard</button>
  </div>
</div>

<!-- 2. SETTINGS MODAL (Exact Screenshot 2!) -->
<div class="overlay" id="settingsOverlay">
  <div class="menu-card">
    <div class="modal-head">
      <button class="back-sq" onclick="closeSubModal()">←</button>
      <h2>Settings</h2>
    </div>
    <button class="m-btn" id="setSound" onclick="cycleOpt('sound')">Sound: on</button>
    <button class="m-btn" id="setVib" onclick="cycleOpt('vibration')">Vibration: on</button>
    <button class="m-btn" id="setAim" onclick="cycleOpt('aimGuide')">Aim guide: short</button>
    <button class="m-btn" id="setBoard" onclick="cycleOpt('boardTheme')">Board: Classic wood</button>
    <button class="m-btn" id="setCam" onclick="cycleOpt('camera')">3D mode: off</button>
    <button class="m-btn" id="setGfx" onclick="cycleOpt('graphics')">Graphics: high</button>
  </div>
</div>

<!-- 3. STATISTICS MODAL (Exact Screenshot 3!) -->
<div class="overlay" id="statsOverlay">
  <div class="menu-card">
    <div class="modal-head">
      <button class="back-sq" onclick="showOnly('menuOverlay')">←</button>
      <h2>Statistics</h2>
    </div>
    <div class="stat-grid">
      <div class="stat-box"><b id="stCpu">0</b><small>vs computer</small></div>
      <div class="stat-box"><b id="stWins">0</b><small>wins</small></div>
      <div class="stat-box"><b id="stCoins">0</b><small>coins pocketed</small></div>
      <div class="stat-box"><b id="stBest">-</b><small>best practice</small></div>
    </div>
    <div class="stat-row"><span>Easy</span><span id="stEasy">0 wins</span></div>
    <div class="stat-row"><span>Medium</span><span id="stMed">0 wins</span></div>
    <div class="stat-row"><span>Hard</span><span id="stHard">0 wins</span></div>
    <div class="stat-row"><span>Two player games</span><span id="st2p">0</span></div>
    <div class="stat-row"><span>Four player games</span><span id="st4p">0</span></div>
    <button class="m-btn danger" onclick="resetStats()">Reset statistics</button>
  </div>
</div>

<!-- HOW TO PLAY MODAL -->
<div class="overlay" id="howOverlay">
  <div class="menu-card" style="text-align:left">
    <div class="modal-head">
      <button class="back-sq" onclick="showOnly('menuOverlay')">←</button>
      <h2>How to play</h2>
    </div>
    <p style="font-size:13.5px;line-height:1.55;color:#e8dfd3;margin:0 0 14px">
      • Slide the <b>Striker Position</b> bar to place your striker on your baseline.<br>
      • <b>Pull back</b> from the striker on the board and release (or tap <b>Shoot</b>) to strike.<br>
      • Pocket all 9 of your coins (White or Black) and cover the <b>Red Queen (+3 pts)</b> with your own coin.<br>
      • In <b>Two players</b> &amp; <b>Four players (2 vs 2)</b>, the board automatically rotates to the active player's side!
    </p>
    <button class="m-btn primary" onclick="showOnly('menuOverlay')">Got it</button>
  </div>
</div>

<script>
window.CARROM_LIVE_PLAYERS = @json($livePlayers ?? []);

const cv = document.getElementById('cv'), g = cv.getContext('2d');
g.scale(2, 2);
const $ = id => document.getElementById(id);

const CR = 21, SR = 29, D = 4500, M = .56, CX = 360, CY = 268, MAX = 42;
const POCKETS = [[38,38],[962,38],[38,962],[962,962]];
const STATS_KEY = 'chinchins_carrom3d_stats_v1';
const SET_KEY = 'chinchins_carrom3d_set_v1';

// Settings (3D mode OFF by default — board stays fixed in 2D until user enables 3D mode)
let opts = {
  sound: true,
  vibration: true,
  aimGuide: 'short', // short | long | off
  boardTheme: 'Classic wood', // Classic wood | Dark walnut | Tournament blue
  camera: 'Top-down 2D', // Top-down 2D (3D mode off) | 3D view (3D mode on)
  graphics: 'high',
};
try { Object.assign(opts, JSON.parse(localStorage.getItem(SET_KEY) || '{}')); } catch(_) {}

let stats = { cpu:0, wins:0, coins:0, bestPractice:null, easy:0, medium:0, hard:0, twoP:0, fourP:0 };
try { Object.assign(stats, JSON.parse(localStorage.getItem(STATS_KEY) || '{}')); } catch(_) {}

let matchMode = 'cpu'; // cpu | 2p | 4p | practice
let cpuDiff = 'medium';
let inMenu = true;
let menuAngle = 0;
let boardAngle = 0, targetAngle = 0; // smooth board rotation in radians!

let players = [];
let coins = [], striker = {x:500,y:820,vx:0,vy:0,r:SR,m:2.4,t:'s'};
let turn = 0, state = 'aim', got = {w:0,b:0}, queenBy = null, pending = null;
let drag = null, aim = {x:0,y:-1}, power = .65, shot = [], practiceShots = 0, ac = null;

// Hydrate Live Streaming User Avatars & Names
function buildPlayers(mode) {
  let live = Array.isArray(window.CARROM_LIVE_PLAYERS) ? window.CARROM_LIVE_PLAYERS : [];
  try {
    const qp = new URLSearchParams(location.search).get('players');
    if (qp) { const parsed = JSON.parse(qp); if (Array.isArray(parsed) && parsed.length) live = parsed; }
  } catch(_) {}

  const p0 = live[0] || { name: 'You', avatar: null };
  if (mode === 'practice') {
    return [{ name: p0.name || 'You', avatar: p0.avatar, color: 'w', seatAngle: 0, isAi: false }];
  }
  if (mode === 'cpu') {
    return [
      { name: p0.name || 'You', avatar: p0.avatar, color: 'w', seatAngle: 0, isAi: false },
      { name: 'Computer', avatar: null, color: 'b', seatAngle: Math.PI, isAi: true },
    ];
  }
  if (mode === '2p') {
    const p1 = live[1] || { name: 'Player 2', avatar: null };
    return [
      { name: p0.name || 'Player 1', avatar: p0.avatar, color: 'w', seatAngle: 0, isAi: false },
      { name: p1.name || 'Player 2', avatar: p1.avatar, color: 'b', seatAngle: Math.PI, isAi: false },
    ];
  }
  // 4-player 2 vs 2 Team Carrom (Seats 0 & 2 = Team A White, Seats 1 & 3 = Team B Black)
  return [
    { name: (live[0]?.name) || 'Player 1', avatar: live[0]?.avatar || null, color: 'w', seatAngle: 0, isAi: false, team: 'Team A' },
    { name: (live[1]?.name) || 'Player 2', avatar: live[1]?.avatar || null, color: 'b', seatAngle: Math.PI/2, isAi: false, team: 'Team B' },
    { name: (live[2]?.name) || 'Player 3', avatar: live[2]?.avatar || null, color: 'w', seatAngle: Math.PI, isAi: false, team: 'Team A' },
    { name: (live[3]?.name) || 'Player 4', avatar: live[3]?.avatar || null, color: 'b', seatAngle: 3*Math.PI/2, isAi: false, team: 'Team B' },
  ];
}

// ── ROTATION + 3D/2D PROJECTION ───────────────────────────────
function rotPt(x, y, ang) {
  const dx = x - 500, dy = y - 500, ca = Math.cos(ang), sa = Math.sin(ang);
  return [500 + dx * ca - dy * sa, 500 + dx * sa + dy * ca];
}
function getC() { return opts.camera === 'Top-down 2D' ? 0.98 : 0.83; }
function P(x, y, z = 0) {
  const [rx, ry] = rotPt(x, y, boardAngle);
  const C = getC(), v = ry - 500, s = opts.camera === 'Top-down 2D' ? 1 : (D / (D - v));
  return [CX + (rx - 500) * s * M, CY + v * C * s * M - (opts.camera === 'Top-down 2D' ? 0 : z * s * M), s * M];
}
function unP(sx, sy) {
  const C = getC();
  let rx, ry;
  if (opts.camera === 'Top-down 2D') {
    rx = 500 + (sx - CX) / M;
    ry = 500 + (sy - CY) / (M * C);
  } else {
    const q = (sy - CY) / (M * C), v = q * D / (D + q), s = D / (D - v);
    rx = 500 + (sx - CX) / (M * s);
    ry = 500 + v;
  }
  const [bx, by] = rotPt(rx, ry, -boardAngle);
  return { x: bx, y: by };
}

// Striker baseline placement along current player's side (supports all 4 seats!)
function setStrikerForSeat(sliderVal) {
  const seatAng = players[turn]?.seatAngle || 0;
  // In player's local view, baseline is always y=820, x=sliderVal
  const [bx, by] = rotPt(sliderVal, 820, -seatAng);
  striker.x = bx; striker.y = by;
}
function placeStrikerSafe(sliderVal) {
  const seatAng = players[turn]?.seatAngle || 0;
  for (let d = 0; d < 540; d += 5) {
    for (const n of [sliderVal + d, sliderVal - d]) {
      if (n >= 230 && n <= 770) {
        const [bx, by] = rotPt(n, 820, -seatAng);
        if (!blocked(bx, by)) { striker.x = bx; striker.y = by; return; }
      }
    }
  }
  setStrikerForSeat(sliderVal);
}

const blocked = (x, y) => coins.some(c => Math.hypot(c.x - x, c.y - y) < SR + CR);

// ── GAME SETUP & HUD ──────────────────────────────────────────
function coin(x, y, t) { return { x, y, vx: 0, vy: 0, r: CR, m: 1, t }; }

function startMatch(mode, diff = 'medium') {
  matchMode = mode; cpuDiff = diff; inMenu = false;
  showOnly(null);
  players = buildPlayers(mode);
  if (mode === 'cpu') { stats.cpu++; saveStats(); }
  else if (mode === '2p') { stats.twoP++; saveStats(); }
  else if (mode === '4p') { stats.fourP++; saveStats(); }
  resetBoard();
}

function resetBoard() {
  coins = [coin(500, 500, 'q')];
  for (let i = 0; i < 6; i++) {
    const a = i * Math.PI / 3 - Math.PI / 2;
    coins.push(coin(500 + 43 * Math.cos(a), 500 + 43 * Math.sin(a), i % 2 ? 'b' : 'w'));
  }
  for (let i = 0; i < 12; i++) {
    const a = i * Math.PI / 6 - Math.PI / 2, d = i % 2 ? 75 : 86;
    coins.push(coin(500 + d * Math.cos(a), 500 + d * Math.sin(a), [1,2,5,6,9,10].includes(i) ? 'w' : 'b'));
  }
  got = { w: 0, b: 0 }; queenBy = null; pending = null; turn = 0; practiceShots = 0;
  renderPlayerCards();
  ready();
}

function renderPlayerCards() {
  const strip = $('playersStrip');
  strip.className = 'players-strip ' + (players.length === 4 ? 'four-p' : (players.length === 1 ? 'one-p' : ''));
  strip.innerHTML = players.map((p, i) => {
    const avHtml = p.avatar
      ? `<img src="${p.avatar}" alt="" onerror="this.remove()">`
      : `<span>${(p.name || 'P')[0].toUpperCase()}</span>`;
    return `<div class="p-card ${i % 2 === 1 ? 'r' : ''}" id="pc${i}">
      <div class="p-avatar-wrap">${avHtml}<i class="p-coin-dot ${p.color}"></i></div>
      <div class="p-info">
        <span class="p-name">${p.name}</span>
        <span class="p-sub" id="psub${i}"></span>
      </div>
      <b class="p-score" id="psc${i}">0</b>
    </div>`;
  }).join('');
}

function ready(msg) {
  const p = players[turn];
  state = p.isAi ? 'ai' : 'aim';
  drag = null; power = .65; updatePowerBar();

  // Only auto-rotate the board when 3D mode is ON; in default 2D mode, board stays fixed and striker moves to each player's side!
  if (opts.camera === '3D view' && !p.isAi) {
    targetAngle = p.seatAngle;
  } else {
    targetAngle = 0;
  }

  const [ax, ay] = rotPt(500, 400, -p.seatAngle);
  const [sx, sy] = rotPt(500, 820, -p.seatAngle);
  aim = { x: ax - sx, y: ay - sy };
  striker = { x: sx, y: sy, vx: 0, vy: 0, r: SR, m: 2.4, t: 's' };
  $('pos').value = 500;
  if (!p.isAi) placeStrikerSafe(500);

  hud(msg || (p.isAi ? 'Computer is thinking…' : `${p.name}: place the striker, then pull back and release`));
  if (p.isAi) setTimeout(think, 850, coins);
}

function hud(msg) {
  players.forEach((p, i) => {
    const el = $('pc' + i);
    if (!el) return;
    el.classList.toggle('on', i === turn);
    if (matchMode === 'practice') {
      $('psub' + i).textContent = `${coins.length} coins • ${practiceShots} shots`;
      $('psc' + i).textContent = 19 - coins.length;
    } else {
      const k = p.color;
      $('psub' + i).textContent = (p.team ? `${p.team} • ` : '') + `${9 - got[k]} left`;
      $('psc' + i).textContent = got[k] + (queenBy === k ? 3 : 0);
    }
  });
  if (msg !== undefined && msg !== null) $('msg').textContent = msg;
  $('shoot').disabled = $('pos').disabled = (state !== 'aim');
}

function updatePowerBar() {
  $('powerFill').style.width = `${Math.round(power * 100)}%`;
}

function clickSfx(v) {
  if (!opts.sound || !ac || v < 1) return;
  const o = ac.createOscillator(), a = ac.createGain(), t = ac.currentTime;
  o.frequency.value = 900 + Math.random() * 500;
  a.gain.setValueAtTime(Math.min(.15, v / 150), t);
  a.gain.exponentialRampToValueAtTime(.001, t + .05);
  o.connect(a).connect(ac.destination); o.start(); o.stop(t + .06);
}

function fire() {
  const l = Math.hypot(aim.x, aim.y) || 1, v = 8 + power * (MAX - 8);
  striker.vx = aim.x / l * v; striker.vy = aim.y / l * v;
  state = 'move'; shot = [];
  if (matchMode === 'practice') practiceShots++;
  if (opts.vibration && navigator.vibrate) try { navigator.vibrate(15); } catch(_) {}
  hud('');
}

// ── PHYSICS ENGINE ────────────────────────────────────────────
function step() {
  const all = striker.out ? coins : [striker, ...coins], N = 8;
  for (let k = 0; k < N; k++) {
    for (const a of all) {
      a.x += a.vx / N; a.y += a.vy / N;
      if (a.x < a.r) { a.x = a.r; a.vx = Math.abs(a.vx) * .75; clickSfx(a.vx); }
      if (a.x > 1000 - a.r) { a.x = 1000 - a.r; a.vx = -Math.abs(a.vx) * .75; clickSfx(-a.vx); }
      if (a.y < a.r) { a.y = a.r; a.vy = Math.abs(a.vy) * .75; clickSfx(a.vy); }
      if (a.y > 1000 - a.r) { a.y = 1000 - a.r; a.vy = -Math.abs(a.vy) * .75; clickSfx(-a.vy); }
    }
    for (let i = 0; i < all.length; i++) for (let j = i + 1; j < all.length; j++) {
      const a = all[i], b = all[j], dx = b.x - a.x, dy = b.y - a.y, d = Math.hypot(dx, dy), min = a.r + b.r;
      if (d >= min || !d) continue;
      const nx = dx / d, ny = dy / d, o = min - d, t = a.m + b.m;
      a.x -= nx * o * b.m / t; a.y -= ny * o * b.m / t; b.x += nx * o * a.m / t; b.y += ny * o * a.m / t;
      const rv = (b.vx - a.vx) * nx + (b.vy - a.vy) * ny;
      if (rv < 0) {
        const J = -1.92 * rv / (1 / a.m + 1 / b.m);
        a.vx -= J * nx / a.m; a.vy -= J * ny / a.m; b.vx += J * nx / b.m; b.vy += J * ny / b.m;
        clickSfx(-rv);
      }
    }
    for (const a of all) if (!a.out && POCKETS.some(p => Math.hypot(a.x - p[0], a.y - p[1]) < 40)) {
      a.out = true; a.vx = a.vy = 0; shot.push(a.t); clickSfx(30);
      if (a.t !== 's') { stats.coins++; saveStats(); }
    }
    coins = coins.filter(c => !c.out);
  }
  let moving = false;
  for (const a of [striker, ...coins]) {
    const v = Math.hypot(a.vx, a.vy), n = Math.max(0, v * .988 - .07);
    if (v) { a.vx *= n / v; a.vy *= n / v; }
    if (n > 0 && !a.out) moving = true;
  }
  if (!moving) endTurn();
}

function respawn(t) {
  for (let i = 0; i < 300; i++) {
    const d = i * .7, a = i * 2.4, x = 500 + d * Math.cos(a), y = 500 + d * Math.sin(a);
    if (!coins.some(c => Math.hypot(c.x - x, c.y - y) < CR * 2)) { coins.push(coin(x, y, t)); return; }
  }
}

function endTurn() {
  if (matchMode === 'practice') {
    if (coins.length === 0) {
      if (stats.bestPractice === null || practiceShots < stats.bestPractice) { stats.bestPractice = practiceShots; saveStats(); }
      state = 'over'; striker.out = true;
      hud(`Cleared board in ${practiceShots} shots! Tap 🏠 for Menu.`);
      return;
    }
    ready(`Practice: ${coins.length} coins left`);
    return;
  }

  const me = players[turn].color, foul = shot.includes('s');
  const own = shot.filter(t => t === me).length;
  let note = '', again = false;
  for (const t of shot) if (t === 'w' || t === 'b') got[t]++;
  const q = shot.includes('q');
  if (q || pending === me) {
    if (own && !foul) { queenBy = me; pending = null; note = 'Queen covered! '; }
    else if (q && !foul) { pending = me; again = true; note = 'Pocket your coin to cover the queen. '; }
    else { pending = null; respawn('q'); note = 'Queen returns to centre. '; }
  }
  if (foul) { note += 'Foul: striker pocketed. '; if (got[me]) { got[me]--; respawn(me); } }
  else if (own) again = true;

  for (const k of ['w', 'b']) if (got[k] === 9 && queenBy === null && pending === null) {
    got[k]--; respawn(k); again = false; note += 'Cover queen before last coin. ';
  }

  const winSide = (got.w === 9 && pending === null) ? 'w' : ((got.b === 9 && pending === null) ? 'b' : null);
  if (winSide) {
    state = 'over'; striker.out = true;
    if (matchMode === 'cpu' && winSide === 'w') {
      stats.wins++; stats[cpuDiff] = (stats[cpuDiff] || 0) + 1; saveStats();
    }
    const label = matchMode === '4p'
      ? (winSide === 'w' ? 'Team A (White) wins!' : 'Team B (Black) wins!')
      : (winSide === 'w' ? `${players[0].name} wins!` : `${players[1].name} wins!`);
    hud(`🏆 ${label} Tap 🏠 for New Match.`);
    return;
  }
  if (!again) turn = (turn + 1) % players.length;
  ready(note + `${players[turn].name}'s turn`);
}

// ── COMPUTER AI (Easy / Medium / Hard) ────────────────────────
function clearPath(ax, ay, bx, by, skip, r) {
  const dx = bx - ax, dy = by - ay, L = dx * dx + dy * dy;
  return !coins.some(c => {
    if (c === skip) return false;
    const t = Math.max(0, Math.min(1, ((c.x - ax) * dx + (c.y - ay) * dy) / L));
    return Math.hypot(ax + dx * t - c.x, ay + dy * t - c.y) < r + CR;
  });
}
function think(game) {
  if (game !== coins || state !== 'ai') return;
  let best = null, T = coins.filter(c => c.t === 'b' || (c.t === 'q' && got.b));
  if (!T.length) T = coins;
  for (let x = 230; x <= 770; x += 30) {
    if (blocked(x, 180)) continue;
    for (const c of T) for (const [px, py] of POCKETS) {
      const d2 = Math.hypot(px - c.x, py - c.y), ux = (px - c.x) / d2, uy = (py - c.y) / d2;
      const gx = c.x - ux * (CR + SR), gy = c.y - uy * (CR + SR), d1 = Math.hypot(gx - x, gy - 180);
      const cut = ((gx - x) * ux + (gy - 180) * uy) / d1;
      if (cut < .35 || !clearPath(x, 180, gx, gy, c, SR) || !clearPath(c.x, c.y, px, py, c, CR)) continue;
      const sc = cut ** 3 * 1000 / (d1 + d2);
      if (!best || sc > best.sc) best = { sc, x, dx: gx - x, dy: gy - 180, p: Math.min(1, .25 + (d1 + d2) / 2200 / cut) };
    }
  }
  if (!best) {
    const c = T[Math.random() * T.length | 0];
    let x = 500; for (let i = 230; i <= 770; i += 30) if (!blocked(i, 180)) { x = i; if (Math.random() < .2) break; }
    best = { x, dx: c.x - x, dy: c.y - 180, p: .8 };
  }
  striker.x = best.x;
  const jitter = cpuDiff === 'easy' ? 0.14 : (cpuDiff === 'hard' ? 0.015 : 0.045);
  const a = Math.atan2(best.dy, best.dx) + (Math.random() - .5) * jitter;
  aim = { x: Math.cos(a), y: Math.sin(a) }; power = best.p; updatePowerBar();
  setTimeout(() => { if (game === coins && state === 'ai') fire(); }, 650);
}

// ── BOARD THEMES & DRAWING ────────────────────────────────────
function themeColors() {
  if (opts.boardTheme === 'Dark walnut') return { frame1:'#1f1108', frame2:'#4a2812', surf:'#d8b074', rail1:'#361b0b', rail2:'#4c2812' };
  if (opts.boardTheme === 'Tournament blue') return { frame1:'#10213d', frame2:'#1f4278', surf:'#ebd09b', rail1:'#18335e', rail2:'#264e8c' };
  return { frame1:'#2d180b', frame2:'#6b3d1c', surf:'#e9c486', rail1:'#4b2812', rail2:'#5e3417' };
}
function quad(pts, fill, z = 0) { g.beginPath(); pts.forEach(([x, y], i) => { const p = P(x, y, z); i ? g.lineTo(p[0], p[1]) : g.moveTo(p[0], p[1]); }); g.closePath(); g.fillStyle = fill; g.fill(); }
const box = (x, y, w, h, f, z) => quad([[x,y],[x+w,y],[x+w,y+h],[x,y+h]], f, z);
function disc(x, y, r, fill, stroke, z = 0) { const [a, b, s] = P(x, y, z); g.beginPath(); g.ellipse(a, b, r * s, r * s * getC(), 0, 0, 7); if (fill) { g.fillStyle = fill; g.fill(); } if (stroke) { g.strokeStyle = stroke; g.lineWidth = 1.3; g.stroke(); } }
function line(x1, y1, x2, y2) { g.beginPath(); g.moveTo(...P(x1, y1)); g.lineTo(...P(x2, y2)); g.strokeStyle = '#4a2f1a'; g.lineWidth = 1.3; g.stroke(); }
function piece(c) {
  const col = { w:['#efe6d0','#b9ab8a'], b:['#24222a','#08070b'], q:['#b8132a','#6c0815'], s:['#f2c23c','#a97c12'] }[c.t];
  disc(c.x + 5, c.y + 9, c.r * 1.05, '#0004');
  disc(c.x, c.y, c.r, col[1], null, 2); disc(c.x, c.y, c.r, col[0], col[1], 13);
  disc(c.x, c.y, c.r * .6, null, c.t === 'b' ? '#55515f' : col[1], 13);
}
function draw() {
  const th = themeColors();
  g.clearRect(0, 0, 720, 540);
  box(-62,-62,1124,1124,th.frame1,-18); box(-62,-62,1124,1124,th.frame2,14);
  box(0,0,1000,1000,th.surf);
  for (let i = 20; i < 1000; i += 37) box(i,0,5,1000,'#c8964e1c');
  for (const [x,y] of POCKETS) { disc(x,y,47,'#2a1a10'); disc(x,y,40,'#060403'); }
  for (const [a,b] of [[70,70],[930,930]]) line(100,a,900,b), line(a,100,b,900);
  for (const a of [162,198,802,838]) line(200,a,800,a), line(a,200,a,800);
  for (const x of [180,820]) for (const y of [180,820]) disc(x,y,37,null,'#4a2f1a');
  for (const a of [180,820]) for (const b of [215,785]) for (const [x,y] of [[a,b],[b,a]]) { disc(x,y,18,'#b7241d','#4a2f1a'); disc(x,y,8,th.surf); }
  for (const [x,y,dx,dy] of [[95,95,1,1],[905,95,-1,1],[95,905,1,-1],[905,905,-1,-1]]) line(x,y,x+dx*225,y+dy*225);
  disc(500,500,118,null,'#4a2f1a');
  for (const [x,y,w,h] of [[60,-52,880,48],[-52,60,48,880],[1004,60,48,880],[60,1004,880,48]]) box(x,y,w,h,th.rail1,20), box(x,y,w,h,th.rail2,32);
  for (const x of [-66,1000]) for (const y of [-66,1000]) box(x,y,66,66,th.rail1,28), box(x,y,66,66,th.frame2,42);

  if (!inMenu && (state === 'aim' || state === 'ai') && opts.aimGuide !== 'off') {
    const l = Math.hypot(aim.x, aim.y) || 1;
    const count = opts.aimGuide === 'long' ? Math.round(7 + power * 14) : Math.round(4 + power * 8);
    for (let i = 1; i <= count; i++) disc(striker.x + aim.x / l * (20 + i * 30), striker.y + aim.y / l * (20 + i * 30), 7, '#7a4a1e88');
    if (drag && drag.p) {
      g.beginPath(); g.moveTo(...P(striker.x, striker.y)); g.lineTo(...P(drag.p.x, drag.p.y));
      g.strokeStyle = '#fff8'; g.lineWidth = 2; g.stroke();
    }
  }
  coins.forEach(piece);
  if (!inMenu && !striker.out) piece(striker);
}

// ── INPUT & CONTROLS ──────────────────────────────────────────
function pointer(e) { const r = cv.getBoundingClientRect(); return unP((e.clientX - r.left) / r.width * 720, (e.clientY - r.top) / r.height * 540); }
cv.onpointerdown = e => { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); if (inMenu || state !== 'aim') return; cv.setPointerCapture(e.pointerId); drag = { p: null, start: pointer(e), len: 0 }; };
cv.onpointermove = e => { if (!drag || state !== 'aim') return; const p = pointer(e), dx = striker.x - p.x, dy = striker.y - p.y; drag.p = p; drag.len = Math.hypot(dx, dy); if (drag.len > 22) { aim = { x: dx, y: dy }; power = Math.min(1, drag.len / 260); updatePowerBar(); } };
cv.onpointerup = () => { const d = drag; drag = null; if (d && d.p && d.len > 36 && state === 'aim' && !blocked(striker.x, striker.y)) fire(); };
cv.onpointercancel = () => drag = null;
$('pos').oninput = e => { if (state === 'aim') placeStrikerSafe(+e.target.value); };
$('shoot').onclick = () => { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); if (state === 'aim' && !blocked(striker.x, striker.y)) fire(); };

function rotateManual() { targetAngle += Math.PI / 2; }

// ── MENUS, SETTINGS & STATS ───────────────────────────────────
function showOnly(id) {
  ['menuOverlay','cpuOverlay','settingsOverlay','statsOverlay','howOverlay'].forEach(k => $(k).classList.toggle('open', k === id));
}
function openMenu() { inMenu = true; showOnly('menuOverlay'); }
function openCpuDiff() { showOnly('cpuOverlay'); }
function openSettings() { syncSetUi(); showOnly('settingsOverlay'); }
function closeSubModal() { showOnly(inMenu ? 'menuOverlay' : null); }
function openHowTo() { showOnly('howOverlay'); }
function openStats() {
  $('stCpu').textContent = stats.cpu;
  $('stWins').textContent = stats.wins;
  $('stCoins').textContent = stats.coins;
  $('stBest').textContent = stats.bestPractice === null ? '-' : stats.bestPractice;
  $('stEasy').textContent = `${stats.easy} wins`;
  $('stMed').textContent = `${stats.medium} wins`;
  $('stHard').textContent = `${stats.hard} wins`;
  $('st2p').textContent = stats.twoP;
  $('st4p').textContent = stats.fourP;
  showOnly('statsOverlay');
}
function resetStats() {
  stats = { cpu:0, wins:0, coins:0, bestPractice:null, easy:0, medium:0, hard:0, twoP:0, fourP:0 };
  saveStats(); openStats();
}
function saveStats() { try { localStorage.setItem(STATS_KEY, JSON.stringify(stats)); } catch(_) {} }
function syncSetUi() {
  $('setSound').textContent = `Sound: ${opts.sound ? 'on' : 'off'}`;
  $('setVib').textContent = `Vibration: ${opts.vibration ? 'on' : 'off'}`;
  $('setAim').textContent = `Aim guide: ${opts.aimGuide}`;
  $('setBoard').textContent = `Board: ${opts.boardTheme}`;
  $('setCam').textContent = `3D mode: ${opts.camera === '3D view' ? 'on' : 'off'}`;
  $('setGfx').textContent = `Graphics: ${opts.graphics}`;
}
function cycleOpt(k) {
  if (k === 'sound' || k === 'vibration') opts[k] = !opts[k];
  else if (k === 'aimGuide') opts.aimGuide = ['short','long','off'][(['short','long','off'].indexOf(opts.aimGuide)+1)%3];
  else if (k === 'boardTheme') opts.boardTheme = ['Classic wood','Dark walnut','Tournament blue'][(['Classic wood','Dark walnut','Tournament blue'].indexOf(opts.boardTheme)+1)%3];
  else if (k === 'camera') {
    opts.camera = opts.camera === '3D view' ? 'Top-down 2D' : '3D view';
    targetAngle = (opts.camera === '3D view' && players[turn] && !players[turn].isAi) ? players[turn].seatAngle : 0;
  }
  else if (k === 'graphics') opts.graphics = opts.graphics === 'high' ? 'medium' : 'high';
  try { localStorage.setItem(SET_KEY, JSON.stringify(opts)); } catch(_) {}
  syncSetUi();
}

// ── 60FPS LOOP WITH SMOOTH BOARD ROTATION ─────────────────────
let last = 0, acc = 0;
function loop(t) {
  const dt = Math.min(100, t - last); last = t;
  if (inMenu) {
    if (opts.camera === '3D view') {
      menuAngle += dt * 0.00025;
      boardAngle = menuAngle;
    } else {
      boardAngle += (0 - boardAngle) * 0.12;
    }
  } else {
    // Shortest-path smooth interpolation toward targetAngle
    let diff = targetAngle - boardAngle;
    while (diff > Math.PI) diff -= Math.PI * 2;
    while (diff < -Math.PI) diff += Math.PI * 2;
    boardAngle += diff * 0.12;
  }
  acc += dt;
  while (acc > 16.6) { if (!inMenu && state === 'move') step(); acc -= 16.6; }
  draw();
  requestAnimationFrame(loop);
}

players = buildPlayers('cpu');
resetBoard();
inMenu = true;
syncSetUi();
requestAnimationFrame(loop);
</script>
</body>
</html>
