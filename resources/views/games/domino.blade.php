<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Domino Block' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #120804;
    font-family: "Trebuchet MS", "Segoe UI", system-ui, sans-serif;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
  }

  /* Centered Responsive Stage (Full height on desktop, full width/height on mobile) */
  #stage {
    position: relative;
    width: min(100vw, 100vh * 0.78);
    height: 100vh;
    max-width: 100vw;
    overflow: hidden;
    background: url('/games/domino/assets/bg_menu.png') center/cover no-repeat;
    box-shadow: 0 0 50px rgba(0,0,0,0.85);
  }
  @media (orientation: portrait) {
    #stage { width: 100vw; height: 100vh; }
  }

  /* ===== TOP ICON BAR ===== */
  .top-bar {
    position: absolute; top: 8px; left: 10px; right: 10px;
    display: flex; justify-content: space-between; align-items: center; z-index: 30;
    pointer-events: none;
  }
  .top-bar > * { pointer-events: auto; }
  .top-right { display: flex; gap: 6px; align-items: center; }

  .ico {
    width: clamp(36px, 6.2vh, 48px); height: clamp(36px, 6.2vh, 48px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-repeat: no-repeat; background-size: contain; background-position: center;
    transition: transform .1s;
  }
  .ico:active { transform: scale(0.9); }
  .ico-credits { background-image: url('/games/domino/assets/but_credits.png'); }
  .ico-restart { background-image: url('/games/domino/assets/but_restart_small.png'); }
  .ico-exit    { background-image: url('/games/domino/assets/but_exit.png'); }
  .ico-audio   { background-image: url('/games/domino/assets/audio_icon.png'); background-size: 200% 100%; background-position: 0% 0%; }
  .ico-audio.muted { background-position: 100% 0%; }
  .ico-hint    { background-image: url('/games/domino/assets/but_hint.png'); background-size: 200% 100%; background-position: 0% 0%; }
  .ico-hint.lit { background-position: 100% 0%; }

  /* ===== MENU & SELECTION SCREENS (EXACT SCREENSHOTS 1-4) ===== */
  .screen {
    position: absolute; inset: 0; display: none;
    flex-direction: column; align-items: center; justify-content: center; z-index: 15;
  }
  .screen.active { display: flex; }

  #screenMenu {
    justify-content: flex-end; padding-bottom: 7vh;
  }
  .btn-play-wood {
    width: clamp(86px, 14vh, 118px); height: clamp(86px, 14vh, 118px);
    border: 0; background: url('/games/domino/assets/but_play.png') center/contain no-repeat;
    cursor: pointer; transition: transform .14s;
    filter: drop-shadow(0 8px 16px rgba(0,0,0,0.65));
  }
  .btn-play-wood:hover { transform: scale(1.06); }
  .btn-play-wood:active { transform: scale(0.93); }

  .dark-veil {
    background: rgba(15, 7, 3, 0.72);
  }
  .wood-panel {
    width: min(86%, 410px); padding: 26px 20px 28px; text-align: center;
    background: rgba(18, 8, 3, 0.88);
    border: 5px solid #d4a64a;
    box-shadow: 0 18px 46px rgba(0,0,0,0.8), inset 0 0 24px rgba(212,166,74,0.18);
  }
  .panel-title {
    font-size: clamp(20px, 3.2vh, 28px); font-weight: 900; letter-spacing: 1px;
    color: #fff; text-transform: uppercase; margin: 0 0 22px;
    text-shadow: 0 2px 6px rgba(0,0,0,0.7);
  }
  .players-row { display: flex; justify-content: center; gap: 14px; }
  .btn-p-wood {
    width: clamp(76px, 13vh, 104px); height: clamp(76px, 13vh, 104px);
    border: 0; background-color: transparent; background-size: contain; background-repeat: no-repeat;
    background-position: center; cursor: pointer; transition: transform .12s;
  }
  .btn-p-wood:hover { transform: scale(1.08); }
  .btn-p2 { background-image: url('/games/domino/assets/but_2players.png'); }
  .btn-p3 { background-image: url('/games/domino/assets/but_3players.png'); }
  .btn-p4 { background-image: url('/games/domino/assets/but_4players.png'); }

  .goal-stack { display: flex; flex-direction: column; align-items: center; gap: 14px; }
  .btn-goal {
    width: min(200px, 64%); height: 56px; border: 0; cursor: pointer;
    background: url('/games/domino/assets/but_menu_bg.png') center/100% 100% no-repeat;
    color: #3d2108; font-family: inherit; font-size: 24px; font-weight: 900;
    transition: transform .12s;
  }
  .btn-goal:hover { transform: scale(1.05); }

  .how-copy {
    font-size: clamp(14px, 2.1vh, 18px); font-weight: 800; line-height: 1.45;
    color: #fff; text-transform: uppercase; margin: 14px 0;
  }

  /* ===== GAMEPLAY TABLE (PARCHMENT FRAME + MAHOGANY BOARD — EXACT SCREENSHOTS 5-7) ===== */
  #screenGame {
    position: absolute; inset: 0; display: none;
    background: url('/games/domino/assets/game_frame.png') center/100% 100% no-repeat, #e3cfa8;
    z-index: 12;
  }
  #screenGame.active { display: block; }

  /* Mahogany Wood Play Area */
  #boardWrap {
    position: absolute;
    left: 13.5%; right: 13.5%;
    top: 20.5%; bottom: 13.5%;
    background: url('/games/domino/assets/bg_game.png') center/cover no-repeat, #5c1f0e;
    border-radius: 6px;
    box-shadow: inset 0 0 22px rgba(0,0,0,0.72), 0 2px 6px rgba(255,255,255,0.4);
    overflow: hidden;
  }
  #boardChain {
    position: absolute; inset: 0;
    transform-origin: center center;
  }

  /* Dealing Wooden Box Overlay (Screenshot 5) */
  #dealOverlay {
    position: absolute; inset: 0; z-index: 25;
    display: none; flex-direction: column; align-items: center; justify-content: center; gap: 22px;
    background: rgba(35, 10, 4, 0.35);
  }
  #dealOverlay.show { display: flex; }
  .deal-box-img {
    width: min(76%, 300px); height: auto;
    filter: drop-shadow(0 12px 20px rgba(0,0,0,0.7));
  }
  .btn-fast-deal {
    width: 66px; height: 66px; border: 0; cursor: pointer;
    background: url('/games/domino/assets/but_continue.png') center/contain no-repeat;
  }

  /* Domino Tile Sprite (tiles.png = 504x690, 6 cols x 5 rows, each 84x138) */
  .dom-tile {
    --tw: clamp(28px, 4.4vh, 42px);
    --th: calc(var(--tw) * 1.6428);
    width: var(--tw); height: var(--th);
    background-image: url('/games/domino/assets/tiles.png');
    background-size: calc(var(--tw) * 6) calc(var(--th) * 5);
    background-repeat: no-repeat;
    position: relative; flex-shrink: 0;
    transition: transform .15s ease, filter .15s ease;
  }
  .dom-tile.playable {
    cursor: pointer;
    filter: drop-shadow(0 0 6px #facc15);
    outline: 2.5px solid #facc15;
    border-radius: 4px;
    background-color: rgba(250, 204, 21, 0.15);
  }
  .dom-tile.playable:hover { transform: translateY(-6px) scale(1.06); z-index: 10; }
  .dom-tile.hinted {
    outline: 3.5px solid #22c55e;
    filter: drop-shadow(0 0 12px #4ade80);
    transform: translateY(-8px) scale(1.08);
  }

  /* Placed Board Tiles */
  .board-tile {
    position: absolute;
    transform-origin: center center;
  }

  /* End Selection Glow Buttons (When a tile fits BOTH ends of the chain) */
  .end-pick-btn {
    position: absolute; z-index: 28; width: 42px; height: 42px;
    border-radius: 50%; border: 3px solid #fde047;
    background: rgba(234, 179, 8, 0.9); color: #1c0f04;
    font-weight: 900; font-size: 18px; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transform: translate(-50%, -50%);
    box-shadow: 0 0 16px #fde047;
    animation: pulseEnd 0.8s ease-in-out infinite;
  }
  @keyframes pulseEnd { 0%,100% { transform: translate(-50%, -50%) scale(1); } 50% { transform: translate(-50%, -50%) scale(1.16); } }

  /* ===== 4 PLAYER TRAYS ON PARCHMENT FRAME ===== */
  .tray {
    position: absolute; display: flex; align-items: center; justify-content: center;
    background: rgba(139, 98, 42, 0.12);
    border: 2px solid rgba(112, 74, 28, 0.35);
    border-radius: 10px;
    box-shadow: inset 0 2px 6px rgba(80, 45, 10, 0.22);
    color: #4a2e12; font-weight: 900;
  }
  .tray.active {
    border-color: #d97706;
    box-shadow: inset 0 0 14px rgba(245, 158, 11, 0.45), 0 0 10px rgba(245, 158, 11, 0.5);
  }
  .tray-label {
    font-size: clamp(10px, 1.5vh, 13px); line-height: 1.2; text-align: center;
    color: rgba(74, 46, 18, 0.65); padding: 0 6px; white-space: nowrap;
  }
  .tray.active .tray-label { color: #2a1404; }
  .lock-ico {
    width: clamp(18px, 3vh, 26px); height: clamp(22px, 3.6vh, 32px);
    background: url('/games/domino/assets/lock.png') center/contain no-repeat;
    opacity: 0.32; flex-shrink: 0; margin: 0 4px;
  }
  .lock-ico.locked { opacity: 1; filter: drop-shadow(0 0 6px #dc2626); }

  /* Bottom Tray: PLAYER 1 */
  #trayBottom {
    left: 13.5%; right: 13.5%; bottom: 1.6%; height: 10.6%;
    gap: 4px; padding: 2px 6px; justify-content: space-between;
  }
  #handBottom {
    display: flex; align-items: center; justify-content: center; gap: 3px;
    flex: 1; overflow: visible;
  }

  /* Top Tray: PLAYER 2 */
  #trayTop {
    left: 13.5%; right: 13.5%; top: 8.6%; height: 10.4%;
    gap: 4px; padding: 2px 6px; justify-content: space-between;
  }
  #handTop { display: flex; align-items: center; justify-content: center; gap: 3px; flex: 1; }
  #handTop .dom-tile { --tw: clamp(22px, 3.5vh, 34px); --th: calc(var(--tw) * 1.6428); }

  /* Right Tray: PLAYER 3 (3P/4P) */
  #trayRight {
    right: 1.4%; top: 20.5%; bottom: 13.5%; width: 10.8%;
    flex-direction: column; justify-content: space-between; padding: 8px 2px;
    display: none;
  }
  #trayRight.show { display: flex; }
  #handRight { display: flex; flex-direction: column; align-items: center; gap: 3px; }
  #handRight .dom-tile { --tw: clamp(18px, 2.8vh, 26px); --th: calc(var(--tw) * 1.6428); transform: rotate(90deg); margin: -5px 0; }
  #trayRight .tray-label { writing-mode: vertical-rl; transform: rotate(180deg); }

  /* Left Tray: PLAYER 4 (4P) */
  #trayLeft {
    left: 1.4%; top: 20.5%; bottom: 13.5%; width: 10.8%;
    flex-direction: column; justify-content: space-between; padding: 8px 2px;
    display: none;
  }
  #trayLeft.show { display: flex; }
  #handLeft { display: flex; flex-direction: column; align-items: center; gap: 3px; }
  #handLeft .dom-tile { --tw: clamp(18px, 2.8vh, 26px); --th: calc(var(--tw) * 1.6428); transform: rotate(90deg); margin: -5px 0; }
  #trayLeft .tray-label { writing-mode: vertical-rl; }

  /* Toast Banner */
  #toast {
    position: absolute; left: 50%; top: 23%; transform: translateX(-50%);
    background: rgba(24, 10, 3, 0.92); border: 2px solid #facc15; border-radius: 16px;
    padding: 6px 16px; font-size: 13px; font-weight: 900; color: #fde68a;
    z-index: 40; pointer-events: none; opacity: 0; transition: opacity .22s; white-space: nowrap;
  }
  #toast.show { opacity: 1; }

  /* Modals */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(10, 4, 1, 0.78);
    z-index: 60; display: none; align-items: center; justify-content: center; padding: 16px;
  }
  .modal-bg.open { display: flex; }
  .modal-btn-row { display: flex; justify-content: center; gap: 22px; margin-top: 18px; }
  .wood-sq-btn {
    width: 64px; height: 64px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .wood-sq-btn:hover { transform: scale(1.08); }
</style>
</head>
<body>
<div id="stage">
  <!-- TOP TOOLBAR -->
  <div class="top-bar">
    <div>
      <button class="ico ico-credits" id="btnInfo" title="Credits / Info"></button>
    </div>
    <div class="top-right">
      <button class="ico ico-hint" id="btnHint" style="display:none;" title="Hint"></button>
      <button class="ico ico-restart" id="btnRestart" style="display:none;" title="Restart"></button>
      <button class="ico ico-audio" id="btnAudio" title="Sound"></button>
      <button class="ico ico-exit" id="btnExit" style="display:none;" title="Exit"></button>
    </div>
  </div>

  <!-- SCREEN 1: TITLE MENU (EXACT SCREENSHOT 1) -->
  <div class="screen active" id="screenMenu">
    <button class="btn-play-wood" id="btnPlay" title="Play"></button>
  </div>

  <!-- SCREEN 2: SELECT PLAYERS (EXACT SCREENSHOT 2) -->
  <div class="screen dark-veil" id="screenPlayers">
    <div class="wood-panel">
      <div class="panel-title">SELECT PLAYERS</div>
      <div class="players-row">
        <button class="btn-p-wood btn-p2" onclick="choosePlayers(2)" title="2 Players"></button>
        <button class="btn-p-wood btn-p3" onclick="choosePlayers(3)" title="3 Players"></button>
        <button class="btn-p-wood btn-p4" onclick="choosePlayers(4)" title="4 Players"></button>
      </div>
    </div>
  </div>

  <!-- SCREEN 3: SELECT YOUR GOAL (EXACT SCREENSHOT 3) -->
  <div class="screen dark-veil" id="screenGoal">
    <div class="wood-panel">
      <div class="panel-title">SELECT YOUR GOAL</div>
      <div class="goal-stack">
        <button class="btn-goal" onclick="chooseGoal(100)">100</button>
        <button class="btn-goal" onclick="chooseGoal(150)">150</button>
        <button class="btn-goal" onclick="chooseGoal(200)">200</button>
      </div>
    </div>
  </div>

  <!-- SCREEN 4: HOW TO PLAY (EXACT SCREENSHOT 4) -->
  <div class="screen dark-veil" id="screenHow" onclick="beginDealing()">
    <div class="wood-panel" style="cursor:pointer;">
      <div class="panel-title">HOW TO PLAY</div>
      <div class="how-copy">MATCH TILES WITH THE SAME<br>NUMBER OF DOTS</div>
      <div class="how-copy">PLAY ALL YOUR TILES BEFORE<br>THE OTHERS, WITH THE LEAST<br>POSSIBLE MOVES</div>
      <div class="how-copy" id="howGoalCopy">THE FIRST PLAYER THAT<br>REACHES 100 POINTS WINS THE<br>GAME</div>
      <div style="font-size:12px;color:#fde68a;margin-top:14px;font-weight:800;">TAP TO START</div>
    </div>
  </div>

  <!-- SCREEN 5-7: GAMEPLAY BOARD -->
  <div id="screenGame">
    <!-- Top Tray (PLAYER 2) -->
    <div class="tray" id="trayTop">
      <div class="lock-ico" id="lockTop"></div>
      <div id="handTop"></div>
      <div class="tray-label" id="labelTop">PLAYER 2<br>0 PTS</div>
    </div>

    <!-- Left Tray (PLAYER 4 in 4P) -->
    <div class="tray" id="trayLeft">
      <div class="tray-label" id="labelLeft">PLAYER 4<br>0 PTS</div>
      <div id="handLeft"></div>
      <div class="lock-ico" id="lockLeft"></div>
    </div>

    <!-- Right Tray (PLAYER 3 in 3P/4P) -->
    <div class="tray" id="trayRight">
      <div class="lock-ico" id="lockRight"></div>
      <div id="handRight"></div>
      <div class="tray-label" id="labelRight">PLAYER 3<br>0 PTS</div>
    </div>

    <!-- Center Mahogany Board -->
    <div id="boardWrap">
      <div id="boardChain"></div>
      <div id="dealOverlay">
        <img class="deal-box-img" src="/games/domino/assets/box.png" alt="Domino Box">
        <button class="btn-fast-deal" onclick="finishDealingNow()" title="Skip Dealing"></button>
      </div>
    </div>

    <!-- Bottom Tray (PLAYER 1) -->
    <div class="tray active" id="trayBottom">
      <div class="tray-label" id="labelBottom">PLAYER 1<br>0 PTS</div>
      <div id="handBottom"></div>
      <div class="lock-ico" id="lockBottom"></div>
    </div>

    <div id="toast"></div>
  </div>
</div>

<!-- EXIT / ROUND / MATCH RESULT MODAL -->
<div class="modal-bg" id="resultModal">
  <div class="wood-panel">
    <div class="panel-title" id="resTitle">ROUND OVER</div>
    <div id="resBody" style="font-size:15px;font-weight:800;color:#fde68a;line-height:1.6;"></div>
    <div class="modal-btn-row">
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_restart.png');" onclick="onResultNext()"></button>
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_home.png');" onclick="closeModal('resultModal'); goHome();"></button>
    </div>
  </div>
</div>

<!-- CONFIRM EXIT MODAL -->
<div class="modal-bg" id="exitModal">
  <div class="wood-panel">
    <div class="panel-title">EXIT GAME?</div>
    <div class="modal-btn-row">
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_yes.png');" onclick="closeModal('exitModal'); goHome();"></button>
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_no.png');" onclick="closeModal('exitModal');"></button>
    </div>
  </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// Exact 6x5 sprite map of tiles.png (504x690 -> 84x138 per cell)
const TILE_GRID = [
  [[0,0],[1,2],[2,3],[2,4],[1,5],[5,5]],
  [[3,6],[0,1],[2,2],[3,3],[3,4],[2,5]],
  [[0,6],[4,6],[1,1],[0,3],[0,4],[4,4]],
  [[3,5],[1,6],[5,6],[0,2],[1,3],[1,4]],
  [[0,5],[4,5],[2,6],[6,6],null, null]
];

const TILE_POS = {};
TILE_GRID.forEach((row, r) => row.forEach((pair, c) => {
  if (pair) TILE_POS[`${pair[0]}-${pair[1]}`] = { c, r };
}));

function setTileSprite(el, a, b, faceDown = false) {
  let c = 4, r = 4; // tile back
  if (!faceDown) {
    const lo = Math.min(a, b), hi = Math.max(a, b);
    const pos = TILE_POS[`${lo}-${hi}`];
    if (pos) { c = pos.c; r = pos.r; }
  }
  el.style.backgroundPosition = `${(c / 5) * 100}% ${(r / 4) * 100}%`;
}

// ===== WEB AUDIO WOODEN CLACK =====
let audioCtx = null, soundOn = true;
function ensureAudio() {
  if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  }
}
function playWoodClack(pitch = 420) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = 'triangle';
  o.frequency.setValueAtTime(pitch + Math.random() * 90, t);
  o.frequency.exponentialRampToValueAtTime(120, t + 0.045);
  g.gain.setValueAtTime(0.24, t); g.gain.exponentialRampToValueAtTime(0.001, t + 0.055);
  o.connect(g).connect(audioCtx.destination);
  o.start(t); o.stop(t + 0.06);
}

// ===== GAME STATE =====
let playerCount = 2, goalPoints = {{ (int) ($gameConfig->default_goal ?? 100) }};
let players = []; // [{ name, hand:[], score:0, isHuman:bool, locked:false }]
let chain = [];   // [{ a, b, x, y, rot }] — leftEnd = chain[0].leftVal, rightEnd = chain[last].rightVal
let leftVal = null, rightVal = null;
let currentTurn = 0, consecutivePasses = 0, roundNum = 1, matchOver = false, busy = false;
let matchCode = null, dealTimer = null, pendingChoiceTileIdx = null;

function showScreen(id) {
  ['screenMenu','screenPlayers','screenGoal','screenHow','screenGame'].forEach(s => {
    document.getElementById(s).classList.toggle('active', s === id);
  });
  const inGame = id === 'screenGame';
  document.getElementById('btnInfo').style.display = id === 'screenMenu' ? 'block' : 'none';
  document.getElementById('btnHint').style.display = inGame ? 'block' : 'none';
  document.getElementById('btnRestart').style.display = inGame ? 'block' : 'none';
  document.getElementById('btnExit').style.display = inGame ? 'block' : 'none';
}

function goHome() {
  clearTimeout(dealTimer); busy = false;
  showScreen('screenMenu');
}
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.getElementById('btnPlay').onclick = () => { ensureAudio(); playWoodClack(520); showScreen('screenPlayers'); };
document.getElementById('btnAudio').onclick = function() { soundOn = !soundOn; this.classList.toggle('muted', !soundOn); };
document.getElementById('btnExit').onclick = () => openModal('exitModal');
document.getElementById('btnRestart').onclick = () => { roundNum = 1; players.forEach(p => p.score = 0); beginDealing(); };
document.getElementById('btnInfo').onclick = () => {
  document.getElementById('resTitle').textContent = 'DOMINO BLOCK';
  document.getElementById('resBody').innerHTML = 'Match tiles with the same dots.<br>Block opponents &amp; reach your goal score!';
  openModal('resultModal');
};
document.getElementById('btnHint').onclick = () => {
  if (currentTurn !== 0 || busy) return;
  const playable = getPlayableIndices(0);
  if (!playable.length) return;
  // Pick highest pip value tile
  playable.sort((i, j) => (players[0].hand[j].a + players[0].hand[j].b) - (players[0].hand[i].a + players[0].hand[i].b));
  const el = document.querySelector(`#handBottom .dom-tile[data-idx="${playable[0]}"]`);
  if (el) { el.classList.add('hinted'); playWoodClack(640); }
};

function choosePlayers(cnt) {
  playWoodClack(520);
  playerCount = cnt;
  showScreen('screenGoal');
}

function chooseGoal(pts) {
  playWoodClack(520);
  goalPoints = pts;
  document.getElementById('howGoalCopy').innerHTML = `THE FIRST PLAYER THAT<br>REACHES ${pts} POINTS WINS THE<br>GAME`;
  showScreen('screenHow');
}

async function beginDealing() {
  playWoodClack(480);
  roundNum = 1; matchOver = false;
  players = [];
  for (let i = 0; i < playerCount; i++) {
    players.push({ name: `PLAYER ${i + 1}`, hand: [], score: 0, isHuman: i === 0, locked: false });
  }
  showScreen('screenGame');
  startRound(true);

  try {
    const res = await fetch('/api/domino/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ player_count: playerCount, goal_points: goalPoints, player1_name: 'PLAYER 1' })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function buildAllTiles() {
  const all = [];
  for (let a = 0; a <= 6; a++) for (let b = a; b <= 6; b++) all.push({ a, b });
  for (let i = all.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [all[i], all[j]] = [all[j], all[i]];
  }
  return all;
}

function startRound(showDealAnim = false) {
  const all = buildAllTiles();
  chain = []; leftVal = null; rightVal = null;
  consecutivePasses = 0; pendingChoiceTileIdx = null; busy = true;

  for (let p = 0; p < playerCount; p++) {
    players[p].hand = all.splice(0, 7);
    players[p].locked = false;
  }

  // Player with highest double (or highest pip tile) goes first
  let starter = 0, bestScore = -1;
  players.forEach((pl, pi) => {
    pl.hand.forEach(t => {
      const sc = (t.a === t.b ? 100 : 0) + t.a + t.b;
      if (sc > bestScore) { bestScore = sc; starter = pi; }
    });
  });
  currentTurn = starter;

  renderAll();
  if (showDealAnim) {
    document.getElementById('dealOverlay').classList.add('show');
    dealTimer = setTimeout(finishDealingNow, 1200);
  } else {
    finishDealingNow();
  }
}

function finishDealingNow() {
  clearTimeout(dealTimer);
  document.getElementById('dealOverlay').classList.remove('show');
  busy = false;
  renderAll();
  if (!players[currentTurn].isHuman) {
    busy = true;
    setTimeout(runAiTurn, 750);
  }
}

function toast(msg) {
  const el = document.getElementById('toast');
  el.textContent = msg; el.classList.add('show');
  clearTimeout(toast._t); toast._t = setTimeout(() => el.classList.remove('show'), 1800);
}

function canPlayTileOn(tile, end) {
  if (chain.length === 0) return true;
  const target = end === 'left' ? leftVal : rightVal;
  return tile.a === target || tile.b === target;
}

function getPlayableIndices(pIdx) {
  const res = [];
  players[pIdx].hand.forEach((t, i) => {
    if (canPlayTileOn(t, 'left') || canPlayTileOn(t, 'right')) res.push(i);
  });
  return res;
}

// ===== CHAIN PLACEMENT & SNAKE LAYOUT ENGINE =====
function placeTile(pIdx, tileIdx, side) {
  const pl = players[pIdx];
  const [tile] = pl.hand.splice(tileIdx, 1);
  playWoodClack(460);
  players.forEach(x => x.locked = false);
  consecutivePasses = 0;

  if (chain.length === 0) {
    chain.push({ a: tile.a, b: tile.b, displayLeft: tile.a, displayRight: tile.b });
    leftVal = tile.a; rightVal = tile.b;
  } else if (side === 'left') {
    const matchVal = leftVal;
    const newLeft = (tile.a === matchVal) ? tile.b : tile.a;
    chain.unshift({ a: tile.a, b: tile.b, displayLeft: newLeft, displayRight: matchVal });
    leftVal = newLeft;
  } else {
    const matchVal = rightVal;
    const newRight = (tile.a === matchVal) ? tile.b : tile.a;
    chain.push({ a: tile.a, b: tile.b, displayLeft: matchVal, displayRight: newRight });
    rightVal = newRight;
  }

  renderAll();

  if (pl.hand.length === 0) {
    setTimeout(() => endRound(pIdx, false), 550);
    return;
  }

  nextTurn();
}

function nextTurn() {
  currentTurn = (currentTurn + 1) % playerCount;
  pendingChoiceTileIdx = null;
  busy = false;
  renderAll();

  const playable = getPlayableIndices(currentTurn);
  if (playable.length === 0) {
    players[currentTurn].locked = true;
    consecutivePasses++;
    toast(`${players[currentTurn].name} PASSES!`);
    renderAll();

    if (consecutivePasses >= playerCount) {
      // Blocked game: lowest pip sum wins!
      let winIdx = 0, minPips = 9999;
      players.forEach((p, idx) => {
        const sum = p.hand.reduce((s, t) => s + t.a + t.b, 0);
        if (sum < minPips) { minPips = sum; winIdx = idx; }
      });
      busy = true;
      setTimeout(() => endRound(winIdx, true), 900);
      return;
    }

    busy = true;
    setTimeout(nextTurn, 900);
    return;
  }

  if (!players[currentTurn].isHuman) {
    busy = true;
    setTimeout(runAiTurn, 750);
  }
}

function onHumanTileClick(tileIdx) {
  if (currentTurn !== 0 || busy) return;
  const tile = players[0].hand[tileIdx];
  const canL = canPlayTileOn(tile, 'left');
  const canR = canPlayTileOn(tile, 'right');
  if (!canL && !canR) return;

  if (chain.length === 0 || (canL && !canR) || (leftVal === rightVal)) {
    placeTile(0, tileIdx, 'left');
  } else if (canR && !canL) {
    placeTile(0, tileIdx, 'right');
  } else {
    // Fits BOTH ends -> show glowing Left / Right end markers on board!
    pendingChoiceTileIdx = tileIdx;
    renderBoardChain();
  }
}

function runAiTurn() {
  const playable = getPlayableIndices(currentTurn);
  if (!playable.length) { nextTurn(); return; }
  // Play highest pip value tile
  playable.sort((i, j) => (players[currentTurn].hand[j].a + players[currentTurn].hand[j].b) - (players[currentTurn].hand[i].a + players[currentTurn].hand[i].b));
  const idx = playable[0];
  const tile = players[currentTurn].hand[idx];
  const side = canPlayTileOn(tile, 'right') ? 'right' : 'left';
  placeTile(currentTurn, idx, side);
}

function endRound(winnerIdx, blocked) {
  busy = true;
  let gained = 0;
  players.forEach((p, idx) => {
    if (idx !== winnerIdx) {
      gained += p.hand.reduce((s, t) => s + t.a + t.b, 0);
    }
  });
  players[winnerIdx].score += gained;
  renderAll();

  const w = players[winnerIdx];
  matchOver = w.score >= goalPoints;
  document.getElementById('resTitle').textContent = matchOver ? `🏆 ${w.name} WINS!` : (blocked ? `BLOCKED! ${w.name} WINS ROUND` : `${w.name} WINS ROUND ${roundNum}`);
  document.getElementById('resBody').innerHTML = `+${gained} PTS<br><br>` + players.map(x => `${x.name}: ${x.score} / ${goalPoints} PTS`).join('<br>');
  openModal('resultModal');

  if (matchOver && matchCode) {
    fetch(`/api/domino/matches/${matchCode}/finish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ winner_name: w.name, winner_slot: winnerIdx + 1, final_score: w.score, rounds_played: roundNum })
    }).catch(() => {});
  }
}

function onResultNext() {
  closeModal('resultModal');
  if (matchOver) {
    beginDealing();
  } else {
    roundNum++;
    startRound(false);
  }
}

// ===== RENDER BOARD CHAIN (AUTO-FITS & SNAKES INSIDE MAHOGANY BOARD) =====
function renderBoardChain() {
  const wrap = document.getElementById('boardWrap');
  const container = document.getElementById('boardChain');
  container.innerHTML = '';
  if (chain.length === 0) return;

  const bw = wrap.clientWidth, bh = wrap.clientHeight;
  const tw = Math.max(22, Math.min(bw * 0.085, 34));
  const th = tw * 1.6428;

  // Lay out chain linearly then auto-scale/center to fit mahogany board cleanly
  const coords = [];
  let cursorX = 0;
  chain.forEach((item, idx) => {
    const isDouble = item.a === item.b;
    const w = isDouble ? tw : th;
    const cx = cursorX + w * 0.5;
    // Determine sprite rotation so displayLeft is on left and displayRight is on right
    // In tiles.png, top half is lo = min(a,b), bottom half is hi = max(a,b)
    let rot = 0;
    if (!isDouble) {
      const lo = Math.min(item.a, item.b);
      // If displayLeft === lo -> rotate -90deg (top->left); else +90deg (bottom->left)
      rot = (item.displayLeft === lo) ? -90 : 90;
    }
    coords.push({ item, cx, cy: 0, rot, w });
    cursorX += w - 2;
  });

  const totalW = cursorX;
  const scale = Math.min(1, (bw * 0.86) / Math.max(1, totalW));
  const startX = bw * 0.5 - (totalW * scale) * 0.5;
  const centerY = bh * 0.5;

  coords.forEach(c => {
    const div = document.createElement('div');
    div.className = 'dom-tile board-tile';
    div.style.setProperty('--tw', (tw * scale) + 'px');
    setTileSprite(div, c.item.a, c.item.b, false);
    div.style.left = (startX + c.cx * scale - (tw * scale) * 0.5) + 'px';
    div.style.top  = (centerY - (th * scale) * 0.5) + 'px';
    div.style.transform = `rotate(${c.rot}deg)`;
    container.appendChild(div);
  });

  if (pendingChoiceTileIdx !== null) {
    const first = coords[0], last = coords[coords.length - 1];
    const btnL = document.createElement('button');
    btnL.className = 'end-pick-btn'; btnL.textContent = '◀';
    btnL.style.left = Math.max(26, startX + first.cx * scale - first.w * scale * 0.65) + 'px';
    btnL.style.top  = centerY + 'px';
    btnL.onclick = () => placeTile(0, pendingChoiceTileIdx, 'left');
    container.appendChild(btnL);

    const btnR = document.createElement('button');
    btnR.className = 'end-pick-btn'; btnR.textContent = '▶';
    btnR.style.left = Math.min(bw - 26, startX + last.cx * scale + last.w * scale * 0.65) + 'px';
    btnR.style.top  = centerY + 'px';
    btnR.onclick = () => placeTile(0, pendingChoiceTileIdx, 'right');
    container.appendChild(btnR);
  }
}

function renderAll() {
  if (!players.length) return;
  const playableSet = (currentTurn === 0 && !busy) ? new Set(getPlayableIndices(0)) : new Set();

  // Bottom: PLAYER 1
  document.getElementById('trayBottom').classList.toggle('active', currentTurn === 0);
  document.getElementById('labelBottom').innerHTML = `${players[0].name}<br>${players[0].score} PTS`;
  document.getElementById('lockBottom').classList.toggle('locked', players[0].locked);
  const hb = document.getElementById('handBottom'); hb.innerHTML = '';
  players[0].hand.forEach((t, idx) => {
    const d = document.createElement('div');
    d.className = 'dom-tile' + (playableSet.has(idx) ? ' playable' : '');
    d.dataset.idx = idx;
    setTileSprite(d, t.a, t.b, false);
    if (playableSet.has(idx)) d.onclick = () => onHumanTileClick(idx);
    hb.appendChild(d);
  });

  // Top: PLAYER 2
  document.getElementById('trayTop').classList.toggle('active', currentTurn === 1);
  document.getElementById('labelTop').innerHTML = `${players[1].name}<br>${players[1].score} PTS`;
  document.getElementById('lockTop').classList.toggle('locked', players[1].locked);
  const ht = document.getElementById('handTop'); ht.innerHTML = '';
  players[1].hand.forEach(() => {
    const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, 0, 0, true); ht.appendChild(d);
  });

  // Right: PLAYER 3 (3P/4P)
  const tr = document.getElementById('trayRight');
  if (playerCount >= 3) {
    tr.classList.add('show'); tr.classList.toggle('active', currentTurn === 2);
    document.getElementById('labelRight').innerHTML = `${players[2].name}<br>${players[2].score} PTS`;
    document.getElementById('lockRight').classList.toggle('locked', players[2].locked);
    const hr = document.getElementById('handRight'); hr.innerHTML = '';
    players[2].hand.forEach(() => {
      const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, 0, 0, true); hr.appendChild(d);
    });
  } else tr.classList.remove('show');

  // Left: PLAYER 4 (4P)
  const tl = document.getElementById('trayLeft');
  if (playerCount >= 4) {
    tl.classList.add('show'); tl.classList.toggle('active', currentTurn === 3);
    document.getElementById('labelLeft').innerHTML = `${players[3].name}<br>${players[3].score} PTS`;
    document.getElementById('lockLeft').classList.toggle('locked', players[3].locked);
    const hl = document.getElementById('handLeft'); hl.innerHTML = '';
    players[3].hand.forEach(() => {
      const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, 0, 0, true); hl.appendChild(d);
    });
  } else tl.classList.remove('show');

  renderBoardChain();
}

window.addEventListener('resize', () => {
  if (document.getElementById('screenGame').classList.contains('active')) renderBoardChain();
});
</script>
</body>
</html>
