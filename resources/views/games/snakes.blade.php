<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Snakes and Ladders' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #1d3606;
    font-family: "Fredoka", "Nunito", "Trebuchet MS", system-ui, sans-serif;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
  }

  #stage {
    position: relative; width: 100vw; height: 100vh; overflow: hidden;
    background: url('/games/snakes/assets/bg_menu.jpg') center/cover no-repeat;
  }

  /* ===== SMOOTH SCREENS ===== */
  .screen {
    position: absolute; inset: 0; display: flex;
    flex-direction: column; align-items: center; justify-content: center;
    opacity: 0; transform: scale(0.96); pointer-events: none; visibility: hidden;
    transition: opacity 0.35s cubic-bezier(.22,.8,.36,1), transform 0.35s cubic-bezier(.22,.8,.36,1), visibility 0.35s;
    z-index: 15;
  }
  .screen.active { opacity: 1; transform: scale(1); pointer-events: auto; visibility: visible; }

  /* Top Toolbar */
  .top-left, .top-right { position: absolute; top: 12px; z-index: 35; display: flex; gap: 10px; }
  .top-left  { left: 12px; }
  .top-right { right: 12px; }
  .ico {
    width: clamp(42px, 6.8vh, 56px); height: clamp(42px, 6.8vh, 56px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    transition: transform .12s;
  }
  .ico:active { transform: scale(0.9); }
  .ico-info     { background-image: url('/games/snakes/assets/but_info.png'); }
  .ico-exit     { background-image: url('/games/snakes/assets/but_exit.png'); }
  .ico-settings { background-image: url('/games/snakes/assets/but_settings.png'); }
  .ico-audio    { background-image: url('/games/snakes/assets/audio_icon.png'); background-size: 200% 100%; background-position: 0% 0%; }
  .ico-audio.muted { background-position: 100% 0%; }

  /* ===== SCREEN 1: MENU ===== */
  .menu-logo { width: min(460px, 84vw); max-height: 46vh; object-fit: contain; filter: drop-shadow(0 10px 22px rgba(0,0,0,0.55)); }
  .btn-play-sn {
    width: clamp(86px, 15vh, 118px); height: clamp(86px, 15vh, 118px);
    border: 0; margin-top: 24px; cursor: pointer;
    background: url('/games/snakes/assets/but_play.png') center/contain no-repeat;
    transition: transform .14s;
  }
  .btn-play-sn:hover { transform: scale(1.07); }

  /* ===== BLUE STRIPED ORANGE-BORDERED DIALOG (EXACT SCREENSHOTS 3-8) ===== */
  .sn-panel {
    width: min(620px, 92vw); max-height: 86vh; overflow-y: auto;
    padding: clamp(20px, 3.5vh, 32px) clamp(18px, 3vw, 34px);
    background: url('/games/snakes/assets/bg_help.png') center/100% 100% no-repeat;
    text-align: center; position: relative;
  }
  .sn-title {
    font-size: clamp(20px, 3.8vh, 32px); font-weight: 900; color: #fff;
    text-transform: uppercase; letter-spacing: 0.8px; margin: 0 0 20px;
    -webkit-text-stroke: 1.5px #0c4a6e; text-shadow: 0 4px 0 #0c4a6e;
  }
  .mode-row { display: flex; justify-content: center; gap: clamp(20px, 5vw, 56px); margin: 12px 0; }
  .mode-btn {
    width: clamp(110px, 22vh, 165px); height: clamp(110px, 22vh, 165px);
    border: 0; background-color: transparent; background-size: contain; background-repeat: no-repeat;
    background-position: center; cursor: pointer; transition: transform .14s;
  }
  .mode-btn:hover { transform: scale(1.08); }
  .opp-btn {
    width: clamp(140px, 28vw, 210px); height: clamp(86px, 16vh, 125px);
    border: 0; background-color: transparent; background-size: contain; background-repeat: no-repeat;
    background-position: center; cursor: pointer; transition: transform .14s;
  }
  .opp-btn:hover { transform: scale(1.06); }

  /* Select Players (2..6 circle buttons from but_play0.png / but_play1.png: 5 cols x 1 row) */
  .players-grid {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; max-width: 460px; margin: 0 auto;
  }
  .p-count-btn {
    width: clamp(82px, 16vh, 118px); height: clamp(88px, 17vh, 124px);
    border: 0; background-color: transparent; background-size: 500% 100%; background-repeat: no-repeat;
    cursor: pointer; transition: transform .14s;
  }
  .p-count-btn:hover { transform: scale(1.09); }

  /* Select Colour (6 pawns from playerbig_0.png or turns1.png) */
  .color-row { display: flex; justify-content: center; gap: clamp(8px, 2vw, 22px); align-items: flex-end; margin: 12px 0; }
  .color-pick {
    width: clamp(44px, 8.5vh, 66px); height: clamp(110px, 22vh, 165px);
    border: 0; background-color: transparent; background-size: 600% 100%; background-repeat: no-repeat;
    cursor: pointer; transition: transform .14s;
  }
  .color-pick.kids { width: clamp(56px, 11vh, 80px); height: clamp(56px, 11vh, 80px); background-size: 600% 200%; }
  .color-pick:hover { transform: translateY(-10px) scale(1.1); }

  /* Tutorial */
  .tut-copy {
    font-size: clamp(13px, 2.1vh, 18px); font-weight: 900; color: #fff;
    text-transform: uppercase; line-height: 1.35; margin-bottom: 14px;
    text-shadow: 0 2px 0 #0c4a6e;
  }
  .tut-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 10px 0; }
  .tut-row img { width: clamp(78px, 15vh, 114px); height: auto; }
  .tut-lbl { font-size: clamp(14px, 2.3vh, 20px); font-weight: 900; text-shadow: 0 2px 0 #0c4a6e; }
  .btn-skip-sn {
    width: 66px; height: 66px; border: 0; margin-top: 6px; cursor: pointer;
    background: url('/games/snakes/assets/but_skip_small.png') center/contain no-repeat;
  }

  /* ===== GAMEPLAY STAGE (PROPORTIONAL 1360x640 BOARD CONTAINER) ===== */
  #screenGame { padding: 0; background: #1d3606; }
  #boardCanvas {
    position: relative;
    width: min(100vw, 100vh * (1360 / 640));
    height: min(100vh, 100vw * (640 / 1360));
    background-size: 100% 100%; background-repeat: no-repeat;
    overflow: hidden;
  }
  @media (orientation: portrait) {
    /* On narrow portrait phones, zoom smoothly onto the board while keeping HUD visible */
    #boardCanvas {
      width: 100vw; height: 100vh;
      background-size: cover; background-position: center;
    }
  }

  /* Exact 10x10 Board Overlay (29.9%..70.2% X, 6.7%..92.8% Y on 1360x640!) */
  #boardArea {
    position: absolute;
    left: 29.9%; top: 6.7%; width: 40.3%; height: 86.1%;
    pointer-events: none;
  }
  @media (orientation: portrait) {
    #boardArea {
      left: 4vw; top: 14vh; width: 92vw; height: 92vw;
      background: rgba(245, 158, 11, 0.25);
    }
  }

  /* Ladders & Snakes SVG/IMG overlay */
  .overlay-item {
    position: absolute; pointer-events: none; object-fit: contain; z-index: 7;
    transform: translate(-50%, -50%);
  }
  .snake-sprite {
    position: absolute; pointer-events: none; z-index: 5;
    transform: translate(-50%, -50%);
    background-repeat: no-repeat;
    filter: drop-shadow(0 3px 4px rgba(0,0,0,0.4));
  }

  /* Pawns on Board */
  .pawn {
    position: absolute; z-index: 12; pointer-events: none;
    width: 6.2%; height: 11.5%;
    transform: translate(-50%, -82%);
    background-size: 600% 100%; background-repeat: no-repeat;
    transition: left 0.24s cubic-bezier(.22,.8,.36,1), top 0.24s cubic-bezier(.22,.8,.36,1);
    filter: drop-shadow(0 4px 4px rgba(0,0,0,0.5));
  }
  .pawn.kids {
    width: 8.5%; height: 9.2%;
    background-size: 600% 200%;
    transform: translate(-50%, -70%);
  }
  .pawn.climbing { transition: left 0.65s ease-in-out, top 0.65s ease-in-out; }
  .pawn-arrow {
    position: absolute; top: -30%; left: 50%; transform: translateX(-50%);
    width: 22px; height: 18px;
    background: url('/games/snakes/assets/arrow.png') center/contain no-repeat;
    animation: bobArr 0.7s ease-in-out infinite;
    display: none;
  }
  .pawn.active-turn .pawn-arrow { display: block; }
  @keyframes bobArr { 0%,100% { transform: translate(-50%, 0); } 50% { transform: translate(-50%, -6px); } }

  /* Left Turn Panel (Exact Screenshot 1 & 9) */
  #turnPanel {
    position: absolute; left: 1.6%; top: 4%;
    width: clamp(50px, 7.2vh, 68px); min-height: 46%;
    background: url('/games/snakes/assets/turn_panel.png') center/100% 100% no-repeat;
    padding: 14px 8px; z-index: 20;
    display: flex; flex-direction: column; align-items: center; gap: 10px;
  }
  .turn-dot {
    width: clamp(28px, 4.4vh, 38px); height: clamp(28px, 4.4vh, 38px);
    background-size: 600% 200%; background-repeat: no-repeat;
    transition: transform .15s;
  }
  .turn-dot.active { transform: scale(1.22); }

  /* Bottom-Right Dice Button & Floating Dice Roll Display */
  #btnDice {
    position: absolute; right: 1.8%; bottom: 3%; z-index: 22;
    width: clamp(64px, 11vh, 88px); height: clamp(64px, 11vh, 88px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-image: url('/games/snakes/assets/but_dice.png');
    background-size: 200% 100%; background-position: 0% 0%; background-repeat: no-repeat;
    transition: transform .12s;
  }
  #btnDice:active { transform: scale(0.92); }
  #btnDice.disabled { background-position: 100% 0%; cursor: default; }

  /* Real 3D Sprite Dice on Right Grass (Exact Screenshot ✓) */
  #diceLaunch {
    position: absolute; right: 3.5%; bottom: 8%; z-index: 25;
    width: 11.32%; height: 36.56%;
    pointer-events: none; display: none;
    background-image: url('/games/snakes/assets/launch_dices.png');
    background-size: 300% 300%; background-repeat: no-repeat;
  }
  #diceRoll {
    position: absolute; left: 72.5%; top: 10%; z-index: 26;
    width: 11.03%; height: 64.06%;
    pointer-events: none; display: none;
    background-size: 600% 200%; background-repeat: no-repeat;
  }
  @media (orientation: portrait) {
    #diceRoll { left: auto; right: 4vw; top: auto; bottom: 16vh; width: 22vw; height: 48vw; }
    #diceLaunch { right: 5vw; bottom: 10vh; width: 22vw; height: 32vw; }
  }

  /* Modals */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(10, 22, 4, 0.72);
    z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s;
  }
  .modal-bg.open { opacity: 1; pointer-events: auto; visibility: visible; }
  .dlg-row { display: flex; justify-content: center; gap: 20px; margin-top: 16px; }
  .dlg-ico {
    width: 66px; height: 66px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .dlg-ico:hover { transform: scale(1.08); }
</style>
</head>
<body>
<div id="stage">
  <!-- TOP ICONS (Menu/Selection Screens) -->
  <div class="top-left" id="topLeftBar">
    <button class="ico ico-info" id="btnInfo" title="Info"></button>
  </div>
  <div class="top-right" id="topRightBar">
    <button class="ico ico-audio" id="btnAudio" title="Sound"></button>
    <button class="ico ico-exit" id="btnExitTop" style="display:none;" title="Back"></button>
    <button class="ico ico-settings" id="btnSettings" style="display:none;" title="Settings"></button>
  </div>

  <!-- SCREEN 1: TITLE MENU (Exact Screenshot 2) -->
  <div class="screen active" id="screenMenu">
    <img class="menu-logo" src="/games/snakes/assets/logo_menu.png" alt="Snakes and Ladders">
    <button class="btn-play-sn" id="btnMenuPlay" title="Play"></button>
  </div>

  <!-- SCREEN 2: SELECT GAME MODE (Exact Screenshot 3) -->
  <div class="screen" id="screenMode">
    <div class="sn-panel">
      <div class="sn-title">SELECT GAME MODE</div>
      <div class="mode-row">
        <button class="mode-btn" style="background-image:url('/games/snakes/assets/but_mode0.png');" onclick="pickTheme('snakes')" title="Snakes and Ladders"></button>
        <button class="mode-btn" style="background-image:url('/games/snakes/assets/but_mode1.png');" onclick="pickTheme('chutes')" title="Chutes and Ladders"></button>
      </div>
    </div>
  </div>

  <!-- SCREEN 3: SELECT OPPONENTS (Exact Screenshot 6) -->
  <div class="screen" id="screenOpp">
    <div class="sn-panel">
      <div class="sn-title">SELECT OPPONENTS</div>
      <div class="mode-row">
        <button class="opp-btn" style="background-image:url('/games/snakes/assets/vs_man_panel.png');" onclick="pickOpp('vs_man')" title="Vs Players"></button>
        <button class="opp-btn" style="background-image:url('/games/snakes/assets/vs_pc_panel.png');" onclick="pickOpp('vs_cpu')" title="Vs CPU"></button>
      </div>
    </div>
  </div>

  <!-- SCREEN 4: SELECT PLAYERS 2..6 (Exact Screenshot 4) -->
  <div class="screen" id="screenPlayers">
    <div class="sn-panel">
      <div class="sn-title">SELECT PLAYERS</div>
      <div class="players-grid" id="playersGrid"></div>
    </div>
  </div>

  <!-- SCREEN 5: SELECT YOUR COLOUR (Exact Screenshot 7) -->
  <div class="screen" id="screenColor">
    <div class="sn-panel">
      <div class="sn-title">SELECT YOUR COLOUR</div>
      <div class="color-row" id="colorRow"></div>
    </div>
  </div>

  <!-- SCREEN 6: GAMEPLAY BOARD (Exact Screenshots 1, 5, 8, 9) -->
  <div class="screen" id="screenGame">
    <div id="boardCanvas">
      <div id="turnPanel"></div>
      <div id="boardArea"></div>
      <button id="btnDice" onclick="onRollDice()" title="Roll Dice"></button>
      <div id="diceLaunch"></div>
      <div id="diceRoll"></div>
    </div>
  </div>
</div>

<!-- TUTORIAL MODAL (Exact Screenshots 5 & 8) -->
<div class="modal-bg" id="tutModal">
  <div class="sn-panel" style="width:min(580px,92vw);">
    <div class="tut-copy">REACH THE END OF THE BOARD<br>LAUNCHING THE DICE. ROLLING A 6<br>WILL GIVE THE PLAYER AN EXTRA DICE</div>
    <div class="tut-row">
      <img id="tutImgUp" src="/games/snakes/assets/help_ladder_sn.png" alt="Ladder">
      <div class="tut-lbl">LADDER: YOU GO UP!</div>
    </div>
    <div class="tut-row">
      <div class="tut-lbl" id="tutDownLbl">SNAKE: YOU GO DOWN!</div>
      <img id="tutImgDown" src="/games/snakes/assets/help_snake.png" alt="Snake">
    </div>
    <button class="btn-skip-sn" onclick="closeModal('tutModal'); beginTurn();" title="Start"></button>
  </div>
</div>

<!-- SETTINGS MODAL -->
<div class="modal-bg" id="settingsModal">
  <div class="sn-panel" style="width:min(380px,90vw);">
    <div class="sn-title">SETTINGS</div>
    <div class="dlg-row">
      <button class="dlg-ico" style="background-image:url('/games/snakes/assets/but_restart.png');" onclick="closeModal('settingsModal'); startGameSession();"></button>
      <button class="dlg-ico" style="background-image:url('/games/snakes/assets/but_home.png');" onclick="closeModal('settingsModal'); goMenu();"></button>
      <button class="dlg-ico" style="background-image:url('/games/snakes/assets/but_exit.png');" onclick="closeModal('settingsModal');"></button>
    </div>
  </div>
</div>

<!-- WINNER MODAL -->
<div class="modal-bg" id="winModal">
  <div class="sn-panel" style="width:min(420px,90vw);">
    <div class="sn-title" id="winTitle">🏆 PLAYER 1 WINS!</div>
    <div id="winStats" style="font-size:15px;font-weight:800;margin-bottom:10px;"></div>
    <div class="dlg-row">
      <button class="dlg-ico" style="background-image:url('/games/snakes/assets/but_restart.png');" onclick="closeModal('winModal'); startGameSession();"></button>
      <button class="dlg-ico" style="background-image:url('/games/snakes/assets/but_home.png');" onclick="closeModal('winModal'); goMenu();"></button>
    </div>
  </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const EXTRA_TURN_6 = {{ ($gameConfig->extra_turn_on_6 ?? true) ? 'true' : 'false' }};
const LIVE_PLAYERS = @json($livePlayers ?? []);

// Exact classic Snakes & Ladders jump map matching all asset filenames!
const LADDERS = { 1:38, 4:14, 9:31, 21:42, 28:84, 36:44, 51:67, 71:91, 80:100 };
const SNAKES  = { 16:6, 47:26, 49:11, 56:53, 62:19, 64:60, 87:24, 93:73, 95:75, 98:78 };
const COLOR_NAMES = ['White', 'Purple', 'Blue', 'Green', 'Yellow', 'Red'];

// Exact 1:1 native pixel metadata (board area = 548x551 inside 1360x640)
const LADDER_META = {
  1:  { w:149, h:189, cx:15.5, cy:78.0 },
  4:  { w:172, h:94,  cx:51.0, cy:88.5 },
  9:  { w:99,  h:172, cx:89.5, cy:78.5 },
  21: { w:78,  h:101, cx:10.5, cy:62.5 },
  28: { w:250, h:348, cx:54.5, cy:45.5 },
  36: { w:74,  h:85,  cx:40.5, cy:59.0 },
  51: { w:166, h:93,  cx:80.5, cy:40.5 },
  71: { w:50,  h:96,  cx:95.0, cy:15.0 },
  80: { w:46,  h:95,  cx:5.0,  cy:15.0 }
};

// Exact sprite-sheet grid (cols x rows = 32 frames) & 1:1 placement for all 10 snakes!
const SNAKE_META = {
  16: { cols:4, rows:8, fw:150, fh:100, cx:46.5, cy:89.5, z:5 },
  47: { cols:8, rows:4, fw:150, fh:150, cx:67.5, cy:65.5, z:5 },
  49: { cols:8, rows:4, fw:120, fh:200, cx:93.5, cy:69.0, z:5 },
  56: { cols:4, rows:8, fw:190, fh:72,  cx:59.5, cy:44.5, z:5 },
  62: { cols:8, rows:4, fw:96,  fh:310, cx:21.5, cy:61.5, z:5 },
  64: { cols:4, rows:8, fw:170, fh:90,  cx:20.5, cy:41.5, z:6 },
  87: { cols:8, rows:4, fw:230, fh:380, cx:50.5, cy:48.0, z:5 },
  93: { cols:8, rows:4, fw:100, fh:130, cx:81.0, cy:16.5, z:5 },
  95: { cols:8, rows:4, fw:100, fh:130, cx:49.0, cy:16.5, z:5 },
  98: { cols:8, rows:4, fw:100, fh:130, cx:18.0, cy:16.5, z:5 }
};

const snakeElements = {};

// ===== WEB AUDIO =====
let audioCtx = null, soundOn = true;
function ensureAudio() { if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
function playBeep(f1, f2, dur = 0.12, type = 'triangle') {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime, o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = type; o.frequency.setValueAtTime(f1, t); o.frequency.exponentialRampToValueAtTime(f2, t + dur);
  g.gain.setValueAtTime(0.2, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + dur + 0.02);
}

// ===== GAME STATE =====
let themeMode = 'snakes'; // 'snakes' | 'chutes'
let oppMode = 'vs_cpu';   // 'vs_cpu' | 'vs_man'
let playerCount = 2;
let chosenColorIdx = 5;   // Red default
let players = [];         // [{ name, colorIdx, pos:0, isHuman:bool, el }]
let currentTurn = 0, busy = false, gameOver = false, matchCode = null;
let totalRolls = 0, laddersClimbed = 0, snakesBitten = 0;

function showScreen(id) {
  ['screenMenu','screenMode','screenOpp','screenPlayers','screenColor','screenGame'].forEach(s => {
    document.getElementById(s).classList.toggle('active', s === id);
  });
  document.getElementById('btnInfo').style.display = id === 'screenMenu' ? 'block' : 'none';
  document.getElementById('btnExitTop').style.display = (id !== 'screenMenu' && id !== 'screenGame') ? 'block' : 'none';
  document.getElementById('btnAudio').style.display = id === 'screenGame' ? 'none' : 'block';
  document.getElementById('btnSettings').style.display = id === 'screenGame' ? 'block' : 'none';
}
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function goMenu() { busy = false; showScreen('screenMenu'); }

document.getElementById('btnMenuPlay').onclick = () => { ensureAudio(); playBeep(520, 740, 0.09); showScreen('screenMode'); };
document.getElementById('btnExitTop').onclick = goMenu;
document.getElementById('btnSettings').onclick = () => openModal('settingsModal');
document.getElementById('btnAudio').onclick = function() { soundOn = !soundOn; this.classList.toggle('muted', !soundOn); };
document.getElementById('btnInfo').onclick = () => {
  document.getElementById('winTitle').textContent = 'SNAKES & LADDERS';
  document.getElementById('winStats').textContent = 'Climb ladders, avoid snakes, roll a 6 for an extra turn, and be the first to reach 100!';
  openModal('winModal');
};

function pickTheme(t) {
  playBeep(520, 740, 0.08);
  themeMode = t;
  showScreen('screenOpp');
}
function pickOpp(o) {
  playBeep(520, 740, 0.08);
  oppMode = o;
  // Build 2..6 player buttons using exact sprite sheet
  const grid = document.getElementById('playersGrid'); grid.innerHTML = '';
  const spr = themeMode === 'snakes' ? '/games/snakes/assets/but_play0.png' : '/games/snakes/assets/but_play1.png';
  for (let i = 0; i < 5; i++) {
    const cnt = i + 2;
    const btn = document.createElement('button');
    btn.className = 'p-count-btn';
    btn.style.backgroundImage = `url('${spr}')`;
    btn.style.backgroundPosition = `${(i / 4) * 100}% 0%`;
    btn.title = `${cnt} Players`;
    btn.onclick = () => pickPlayerCount(cnt);
    grid.appendChild(btn);
  }
  showScreen('screenPlayers');
}
function pickPlayerCount(cnt) {
  playBeep(520, 740, 0.08);
  playerCount = cnt;
  const row = document.getElementById('colorRow'); row.innerHTML = '';
  for (let c = 0; c < 6; c++) {
    const btn = document.createElement('button');
    btn.className = 'color-pick' + (themeMode === 'chutes' ? ' kids' : '');
    btn.style.backgroundImage = themeMode === 'snakes'
      ? `url('/games/snakes/assets/playerbig_0.png')`
      : `url('/games/snakes/assets/turns1.png')`;
    btn.style.backgroundPosition = `${(c / 5) * 100}% 0%`;
    btn.title = COLOR_NAMES[c];
    btn.onclick = () => { chosenColorIdx = c; startGameSession(); };
    row.appendChild(btn);
  }
  showScreen('screenColor');
}

// Convert square number 1..100 to percentage center (x%, y%) inside #boardArea
function squareToPercent(sq) {
  if (sq <= 0) return { x: -12, y: 92 }; // starting stone paddock
  const zero = sq - 1;
  const rowFromBottom = Math.floor(zero / 10); // 0..9
  const colInRow = zero % 10;
  const col = (rowFromBottom % 2 === 0) ? colInRow : (9 - colInRow);
  const rowFromTop = 9 - rowFromBottom;
  return { x: (col + 0.5) * 10, y: (rowFromTop + 0.5) * 10 };
}

function buildBoardOverlays() {
  const area = document.getElementById('boardArea');
  area.innerHTML = '';
  Object.keys(snakeElements).forEach(k => delete snakeElements[k]);

  // Render all 9 Ladders at exact 1:1 native proportions
  Object.entries(LADDER_META).forEach(([fromStr, m]) => {
    const im = document.createElement('img');
    im.className = 'overlay-item';
    im.src = `/games/snakes/assets/ladder_${fromStr}.png`;
    im.style.left = m.cx + '%';
    im.style.top = m.cy + '%';
    im.style.width = ((m.w / 548) * 100).toFixed(2) + '%';
    im.style.height = ((m.h / 551) * 100).toFixed(2) + '%';
    area.appendChild(im);
  });

  // Render all 10 animated Snakes (sliced from 8x4 / 4x8 32-frame sprite sheets!)
  Object.entries(SNAKE_META).forEach(([fromStr, s]) => {
    const el = document.createElement('div');
    el.className = 'snake-sprite';
    el.style.backgroundImage = `url('/games/snakes/assets/snake_${fromStr}.png')`;
    el.style.backgroundSize = `${s.cols * 100}% ${s.rows * 100}%`;
    el.style.backgroundPosition = '0% 0%';
    el.style.left = s.cx + '%';
    el.style.top = s.cy + '%';
    el.style.width = ((s.fw / 548) * 100).toFixed(2) + '%';
    el.style.height = ((s.fh / 551) * 100).toFixed(2) + '%';
    el.style.zIndex = s.z || 5;
    area.appendChild(el);
    snakeElements[fromStr] = el;
  });
}

function animateSnakeSwallow(fromSq) {
  const el = snakeElements[fromSq];
  const s = SNAKE_META[fromSq];
  if (!el || !s) return;
  const total = s.cols * s.rows;
  let frame = 0;
  const timer = setInterval(() => {
    const c = frame % s.cols;
    const r = Math.floor(frame / s.cols);
    const px = s.cols > 1 ? (c / (s.cols - 1)) * 100 : 0;
    const py = s.rows > 1 ? (r / (s.rows - 1)) * 100 : 0;
    el.style.backgroundPosition = `${px}% ${py}%`;
    if (++frame >= total) {
      clearInterval(timer);
      el.style.backgroundPosition = '0% 0%';
    }
  }, 32);
}

async function startGameSession() {
  const canvas = document.getElementById('boardCanvas');
  canvas.style.backgroundImage = themeMode === 'snakes'
    ? `url('/games/snakes/assets/bg_game0.jpg')`
    : `url('/games/snakes/assets/bg_game1.jpg')`;

  buildBoardOverlays();
  players = [];
  totalRolls = 0; laddersClimbed = 0; snakesBitten = 0;
  currentTurn = 0; busy = true; gameOver = false;

  const availColors = [chosenColorIdx];
  for (let c = 5; c >= 0; c--) if (!availColors.includes(c)) availColors.push(c);

  const area = document.getElementById('boardArea');
  for (let i = 0; i < playerCount; i++) {
    const cIdx = availColors[i];
    const pEl = document.createElement('div');
    pEl.className = 'pawn' + (themeMode === 'chutes' ? ' kids' : '');
    pEl.style.backgroundImage = themeMode === 'snakes'
      ? `url('/games/snakes/assets/players_0.png')`
      : `url('/games/snakes/assets/turns1.png')`;
    pEl.style.backgroundPosition = `${(cIdx / 5) * 100}% 0%`;
    pEl.innerHTML = '<div class="pawn-arrow"></div>';
    area.appendChild(pEl);

    players.push({
      name: LIVE_PLAYERS[i]?.name || (oppMode === 'vs_cpu' && i > 0 ? `CPU ${i}` : `Player ${i + 1}`),
      colorIdx: cIdx,
      pos: 0,
      isHuman: oppMode === 'vs_man' || i === 0,
      el: pEl
    });
  }

  renderTurnPanel();
  positionAllPawns();
  showScreen('screenGame');

  // Tutorial popup (Screenshots 5 & 8)
  document.getElementById('tutImgUp').src = themeMode === 'snakes' ? '/games/snakes/assets/help_ladder_sn.png' : '/games/snakes/assets/help_ladder_ch.png';
  document.getElementById('tutImgDown').src = themeMode === 'snakes' ? '/games/snakes/assets/help_snake.png' : '/games/snakes/assets/help_chute.png';
  document.getElementById('tutDownLbl').textContent = themeMode === 'snakes' ? 'SNAKE: YOU GO DOWN!' : 'CHUTE: YOU GO DOWN!';
  openModal('tutModal');

  try {
    const res = await fetch('/api/snakes/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ theme_mode: themeMode, opponent_mode: oppMode, player_count: playerCount })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function renderTurnPanel() {
  const panel = document.getElementById('turnPanel');
  panel.innerHTML = '';
  const spr = themeMode === 'snakes' ? '/games/snakes/assets/turns0.png' : '/games/snakes/assets/turns1.png';
  players.forEach((p, idx) => {
    const dot = document.createElement('div');
    const active = idx === currentTurn;
    dot.className = 'turn-dot' + (active ? ' active' : '');
    dot.style.backgroundImage = `url('${spr}')`;
    dot.style.backgroundPosition = `${(p.colorIdx / 5) * 100}% ${active ? '100%' : '0%'}`;
    dot.title = `${p.name} (Square ${p.pos})`;
    panel.appendChild(dot);
  });
}

function positionAllPawns() {
  const bySq = {};
  players.forEach((p, idx) => {
    p.el.classList.toggle('active-turn', idx === currentTurn);
    (bySq[p.pos] = bySq[p.pos] || []).push(p);
  });
  Object.entries(bySq).forEach(([sqStr, list]) => {
    const sq = Number(sqStr);
    const base = squareToPercent(sq);
    list.forEach((p, k) => {
      const offX = list.length > 1 ? ((k % 3) - (Math.min(list.length, 3) - 1) / 2) * 2.4 : 0;
      const offY = list.length > 3 ? (Math.floor(k / 3) * 3.2) : 0;
      p.el.style.left = (base.x + offX) + '%';
      p.el.style.top  = (base.y + offY) + '%';
    });
  });
}

function beginTurn() {
  if (gameOver) return;
  busy = false;
  renderTurnPanel();
  positionAllPawns();
  const p = players[currentTurn];
  const diceBtn = document.getElementById('btnDice');
  diceBtn.classList.toggle('disabled', !p.isHuman);
  if (!p.isHuman) {
    busy = true;
    setTimeout(performRoll, 650);
  }
}

function onRollDice() {
  if (busy || gameOver || !players[currentTurn].isHuman) return;
  busy = true;
  document.getElementById('btnDice').classList.add('disabled');
  performRoll();
}

function performRoll() {
  totalRolls++;
  const p = players[currentTurn];
  const roll = Math.floor(Math.random() * 6) + 1;
  const launchEl = document.getElementById('diceLaunch');
  const rollEl   = document.getElementById('diceRoll');

  rollEl.style.display = 'none';
  launchEl.style.display = 'block';
  launchEl.style.backgroundPosition = '0% 0%';

  // Phase 1: 9-frame dice launch from bottom-right button (3x3 sheet)
  let lf = 0;
  const launchTimer = setInterval(() => {
    const c = lf % 3, r = Math.floor(lf / 3);
    launchEl.style.backgroundPosition = `${(c / 2) * 100}% ${(r / 2) * 100}%`;
    if (lf % 2 === 0) playBeep(340 + lf * 30, 220, 0.04);
    if (++lf >= 9) {
      clearInterval(launchTimer);
      launchEl.style.display = 'none';

      // Phase 2: 12-frame 3D bouncing die on right grass landing on exact face 1..6 (6x2 sheet)
      rollEl.style.backgroundImage = `url('/games/snakes/assets/dice_${roll}.png')`;
      rollEl.style.backgroundPosition = '0% 0%';
      rollEl.style.display = 'block';
      let rf = 0;
      const rollTimer = setInterval(() => {
        const c2 = rf % 6, r2 = Math.floor(rf / 6);
        rollEl.style.backgroundPosition = `${(c2 / 5) * 100}% ${r2 * 100}%`;
        if (rf === 2 || rf === 6 || rf === 10) playBeep(420 + rf * 20, 260, 0.05);
        if (++rf >= 12) {
          clearInterval(rollTimer);
          // Hold final landed 3D die face (frame 11) visible right on the grass!
          rollEl.style.backgroundPosition = '100% 100%';
          setTimeout(() => stepPawn(p, roll), 280);
        }
      }, 42);
    }
  }, 30);
}

function stepPawn(p, steps) {
  let rem = steps;
  let dir = 1;
  const hop = () => {
    if (rem <= 0) {
      // Check Ladder or Snake/Chute!
      if (LADDERS[p.pos]) {
        laddersClimbed++;
        p.el.classList.add('climbing');
        p.pos = LADDERS[p.pos];
        playBeep(440, 880, 0.25, 'sine');
        positionAllPawns();
        setTimeout(() => { p.el.classList.remove('climbing'); checkTurnEnd(p, steps); }, 680);
      } else if (SNAKES[p.pos]) {
        snakesBitten++;
        const snakeHead = p.pos;
        animateSnakeSwallow(snakeHead);
        p.el.classList.add('climbing');
        p.pos = SNAKES[snakeHead];
        playBeep(520, 140, 0.28, 'sawtooth');
        positionAllPawns();
        setTimeout(() => { p.el.classList.remove('climbing'); checkTurnEnd(p, steps); }, 950);
      } else {
        checkTurnEnd(p, steps);
      }
      return;
    }
    p.pos += dir;
    if (p.pos >= 100) { p.pos = 100; dir = -1; } // exact 100 bounce-back rule
    rem--;
    playBeep(500, 620, 0.05);
    positionAllPawns();
    setTimeout(hop, 230);
  };
  hop();
}

function checkTurnEnd(p, roll) {
  if (p.pos === 100) {
    gameOver = true;
    playBeep(523, 1046, 0.35, 'sine');
    document.getElementById('winTitle').textContent = `🏆 ${p.name.toUpperCase()} WINS!`;
    document.getElementById('winStats').textContent = `Rolls: ${totalRolls} • Ladders: ${laddersClimbed} • Snakes: ${snakesBitten}`;
    openModal('winModal');
    if (matchCode) {
      fetch(`/api/snakes/matches/${matchCode}/finish`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
          winner_name: p.name, winner_slot: currentTurn + 1,
          total_rolls: totalRolls, ladders_climbed: laddersClimbed, snakes_bitten: snakesBitten
        })
      }).catch(() => {});
    }
    return;
  }

  if (!(roll === 6 && EXTRA_TURN_6)) {
    currentTurn = (currentTurn + 1) % playerCount;
  }
  beginTurn();
}
</script>
</body>
</html>
