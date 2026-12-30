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
    background: #0d0603;
    font-family: "Trebuchet MS", "Segoe UI", system-ui, sans-serif;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
  }

  #stage {
    position: relative;
    width: min(100vw, 100vh * 0.78);
    height: 100vh; max-width: 100vw; overflow: hidden;
    background: url('/games/domino/assets/bg_menu.png') center/cover no-repeat;
    box-shadow: 0 0 50px rgba(0,0,0,0.85);
  }
  @media (orientation: portrait) {
    #stage { width: 100vw; height: 100vh; }
  }

  /* ===== TOP BAR ===== */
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

  /* ===== SMOOTH SCREEN TRANSITIONS ===== */
  .screen {
    position: absolute; inset: 0; display: flex;
    flex-direction: column; align-items: center; justify-content: center; z-index: 15;
    opacity: 0; transform: scale(0.96); pointer-events: none; visibility: hidden;
    transition: opacity 0.35s cubic-bezier(.22,.8,.36,1), transform 0.35s cubic-bezier(.22,.8,.36,1), visibility 0.35s;
  }
  .screen.active { opacity: 1; transform: scale(1); pointer-events: auto; visibility: visible; }
  #screenMenu { justify-content: flex-end; padding-bottom: 7vh; }
  .btn-play-wood {
    width: clamp(86px, 14vh, 118px); height: clamp(86px, 14vh, 118px);
    border: 0; background: url('/games/domino/assets/but_play.png') center/contain no-repeat;
    cursor: pointer; transition: transform .14s;
    filter: drop-shadow(0 8px 16px rgba(0,0,0,0.65));
  }
  .btn-play-wood:hover { transform: scale(1.06); }
  .dark-veil { background: rgba(15, 7, 3, 0.72); }

  .wood-panel {
    width: min(86%, 410px); padding: 26px 20px 26px; text-align: center;
    background: url('/games/domino/assets/bg_end_panel.png') center/cover no-repeat, rgba(18, 8, 3, 0.92);
    border: 5px solid #d4a64a;
    box-shadow: 0 18px 46px rgba(0,0,0,0.85), inset 0 0 24px rgba(212,166,74,0.18);
  }
  .panel-title {
    font-size: clamp(20px, 3.2vh, 28px); font-weight: 900; letter-spacing: 1px;
    color: #fff; text-transform: uppercase; margin: 0 0 20px;
    text-shadow: 0 2px 6px rgba(0,0,0,0.8);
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
  }
  .how-copy {
    font-size: clamp(14px, 2.1vh, 18px); font-weight: 800; line-height: 1.45;
    color: #fff; text-transform: uppercase; margin: 14px 0;
  }

  #screenGame {
    position: absolute; inset: 0; display: block;
    background: url('/games/domino/assets/game_frame.png') center/100% 100% no-repeat, #e3cfa8;
    z-index: 12;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.38s ease, visibility 0.38s;
  }
  #screenGame.active { opacity: 1; pointer-events: auto; visibility: visible; }

  #boardWrap {
    position: absolute;
    left: 13.5%; right: 13.5%;
    top: 20.5%; bottom: 13.5%;
    background: url('/games/domino/assets/bg_game.png') center/cover no-repeat, #5c1f0e;
    border-radius: 6px;
    box-shadow: inset 0 0 22px rgba(0,0,0,0.72), 0 2px 6px rgba(255,255,255,0.4);
    overflow: hidden;
  }
  #boardChain { position: absolute; inset: 0; }

  /* ===== WOODEN DRAWER BOX + SLIDING COVER ANIMATION (EXACT IMAGES 1, 2, 10) ===== */
  #dealOverlay {
    position: absolute; inset: 0; z-index: 25;
    display: none; flex-direction: column; align-items: center; justify-content: center; gap: 22px;
  }
  #dealOverlay.show { display: flex; }
  .drawer-stage {
    position: relative; width: min(82%, 310px); aspect-ratio: 310 / 128;
    filter: drop-shadow(0 12px 18px rgba(0,0,0,0.75));
  }
  .drawer-box {
    position: absolute; inset: 0; width: 100%; height: 100%;
    background: url('/games/domino/assets/box.png') center/100% 100% no-repeat;
    display: flex; align-items: flex-start; justify-content: center;
    padding: 4% 4.5% 24%; gap: 1.8%;
  }
  .drawer-slot {
    flex: 1; height: 100%;
    background: url('/games/domino/assets/tiles.png') no-repeat;
    background-size: 600% 500%; background-position: 80% 100%;
    border-radius: 2px; box-shadow: inset 0 0 3px rgba(0,0,0,0.45);
    transition: opacity .2s ease;
  }
  .drawer-slot.empty { opacity: 0.08; }
  .drawer-cover {
    position: absolute; left: 0; top: 0; width: 100%; height: 78%;
    background: url('/games/domino/assets/cover.png') center/100% 100% no-repeat;
    transition: transform 0.75s cubic-bezier(.35,.05,.25,1);
    z-index: 4;
  }
  .drawer-cover.open { transform: translateX(96%); }
  .btn-fast-deal {
    width: 64px; height: 64px; border: 0; cursor: pointer;
    background: url('/games/domino/assets/but_continue.png') center/contain no-repeat;
    transition: transform .1s;
  }
  .btn-fast-deal:active { transform: scale(0.92); }

  /* ===== CENTER IN-BOARD POPUPS: PLAYER X LOCKED / DOMINO / SELECT SIDE ===== */
  #boardPopup {
    position: absolute; inset: 0; z-index: 32;
    display: none; align-items: center; justify-content: center;
    background: rgba(10, 4, 1, 0.25);
  }
  #boardPopup.show { display: flex; }
  .board-msg-box {
    width: min(74%, 250px); padding: 24px 16px 20px; text-align: center;
    background: url('/games/domino/assets/bg_end_panel.png') center/cover no-repeat, rgba(16, 7, 2, 0.94);
    border: 4px solid #d4a64a;
    box-shadow: 0 16px 36px rgba(0,0,0,0.85);
    display: flex; flex-direction: column; align-items: center; gap: 16px;
  }
  .board-msg-title {
    font-size: clamp(18px, 2.8vh, 24px); font-weight: 900; color: #fff;
    text-transform: uppercase; line-height: 1.25; text-shadow: 0 2px 6px rgba(0,0,0,0.85);
  }

  /* EXACT "< SELECT SIDE TO ATTACH >" PANEL (IMAGE 13) */
  #sideSelectOverlay {
    position: absolute; inset: 0; z-index: 34;
    display: none; align-items: center; justify-content: center;
  }
  #sideSelectOverlay.show { display: flex; }
  .side-select-box {
    width: min(82%, 270px); padding: 14px 10px;
    background: rgba(12, 6, 3, 0.82);
    border: 2.5px solid #d4a64a; border-radius: 6px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.75);
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
  }
  .side-arrow-btn {
    width: 44px; height: 48px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .side-arrow-btn:hover { transform: scale(1.15); }
  .side-select-text {
    font-size: 14px; font-weight: 900; color: #fff; text-align: center; line-height: 1.25;
    text-transform: uppercase;
  }

  /* ===== DOMINO TILE SPRITE ===== */
  .dom-tile {
    --tw: clamp(26px, 4.2vh, 40px);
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
    outline: 2.5px solid #facc15;
    border-radius: 4px;
    filter: drop-shadow(0 0 6px #facc15);
  }
  .dom-tile.playable:hover { transform: translateY(-6px) scale(1.06); z-index: 10; }
  .dom-tile.hinted {
    outline: 3.5px solid #4ade80;
    filter: drop-shadow(0 0 12px #4ade80);
    transform: translateY(-8px) scale(1.08);
  }
  .board-tile { position: absolute; transform-origin: center center; }

  /* ===== 4 PARCHMENT PLAYER TRAYS ===== */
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
    box-shadow: inset 0 0 14px rgba(245, 158, 11, 0.4), 0 0 8px rgba(245, 158, 11, 0.45);
  }
  .tray-label {
    font-size: clamp(10px, 1.45vh, 13px); line-height: 1.2; text-align: center;
    color: rgba(74, 46, 18, 0.52); padding: 0 5px; white-space: nowrap;
  }
  .tray.active .tray-label { color: #241002; }

  /* Engraved Lock -> Solid 3D Golden Padlock when LOCKED (EXACT Images 6, 7, 12, 14!) */
  .lock-ico {
    width: clamp(20px, 3.2vh, 28px); height: clamp(24px, 3.8vh, 34px);
    background: url('/games/domino/assets/lock.png') center/contain no-repeat;
    opacity: 0.22; filter: grayscale(1) sepia(0.5);
    flex-shrink: 0; margin: 0 4px; transition: all .2s ease;
  }
  .lock-ico.locked {
    opacity: 1; filter: drop-shadow(0 3px 6px rgba(0,0,0,0.55));
    transform: scale(1.12);
  }

  #trayBottom { left: 13.5%; right: 13.5%; bottom: 1.6%; height: 10.6%; gap: 4px; padding: 2px 6px; justify-content: space-between; }
  #handBottom { display: flex; align-items: center; justify-content: center; gap: 3px; flex: 1; }

  #trayTop { left: 13.5%; right: 13.5%; top: 8.6%; height: 10.4%; gap: 4px; padding: 2px 6px; justify-content: space-between; }
  #handTop { display: flex; align-items: center; justify-content: center; gap: 3px; flex: 1; }
  #handTop .dom-tile { --tw: clamp(22px, 3.5vh, 34px); --th: calc(var(--tw) * 1.6428); }

  #trayRight { right: 1.4%; top: 20.5%; bottom: 13.5%; width: 10.8%; flex-direction: column; justify-content: space-between; padding: 8px 2px; display: none; }
  #trayRight.show { display: flex; }
  #handRight { display: flex; flex-direction: column; align-items: center; gap: 3px; }
  #handRight .dom-tile { --tw: clamp(18px, 2.7vh, 26px); --th: calc(var(--tw) * 1.6428); transform: rotate(90deg); margin: -5px 0; }
  #trayRight .tray-label { writing-mode: vertical-rl; transform: rotate(180deg); }

  #trayLeft { left: 1.4%; top: 20.5%; bottom: 13.5%; width: 10.8%; flex-direction: column; justify-content: space-between; padding: 8px 2px; display: none; }
  #trayLeft.show { display: flex; }
  #handLeft { display: flex; flex-direction: column; align-items: center; gap: 3px; }
  #handLeft .dom-tile { --tw: clamp(18px, 2.7vh, 26px); --th: calc(var(--tw) * 1.6428); transform: rotate(90deg); margin: -5px 0; }
  #trayLeft .tray-label { writing-mode: vertical-rl; }

  /* ===== MATCH OVER & GAME SUMMARY MODALS (EXACT IMAGES 8, 9, 15) ===== */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(10, 4, 1, 0.78);
    z-index: 60; display: none; align-items: center; justify-content: center; padding: 16px;
  }
  .modal-bg.open { display: flex; }
  .modal-btn-row { display: flex; justify-content: center; gap: 22px; margin-top: 22px; }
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
    <div><button class="ico ico-credits" id="btnInfo" title="Info"></button></div>
    <div class="top-right">
      <button class="ico ico-hint" id="btnHint" style="display:none;" title="Hint"></button>
      <button class="ico ico-restart" id="btnRestart" style="display:none;" title="Restart"></button>
      <button class="ico ico-audio" id="btnAudio" title="Sound"></button>
      <button class="ico ico-exit" id="btnExit" style="display:none;" title="Exit"></button>
    </div>
  </div>

  <!-- SCREEN 1: TITLE MENU -->
  <div class="screen active" id="screenMenu">
    <button class="btn-play-wood" id="btnPlay" title="Play"></button>
  </div>

  <!-- SCREEN 2: SELECT PLAYERS -->
  <div class="screen dark-veil" id="screenPlayers">
    <div class="wood-panel">
      <div class="panel-title">SELECT PLAYERS</div>
      <div class="players-row">
        <button class="btn-p-wood btn-p2" onclick="choosePlayers(2)"></button>
        <button class="btn-p-wood btn-p3" onclick="choosePlayers(3)"></button>
        <button class="btn-p-wood btn-p4" onclick="choosePlayers(4)"></button>
      </div>
    </div>
  </div>

  <!-- SCREEN 3: SELECT YOUR GOAL -->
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

  <!-- SCREEN 4: HOW TO PLAY -->
  <div class="screen dark-veil" id="screenHow" onclick="beginMatch()">
    <div class="wood-panel" style="cursor:pointer;">
      <div class="panel-title">HOW TO PLAY</div>
      <div class="how-copy">MATCH TILES WITH THE SAME<br>NUMBER OF DOTS</div>
      <div class="how-copy">PLAY ALL YOUR TILES BEFORE<br>THE OTHERS, WITH THE LEAST<br>POSSIBLE MOVES</div>
      <div class="how-copy" id="howGoalCopy">THE FIRST PLAYER THAT<br>REACHES 100 POINTS WINS THE<br>GAME</div>
    </div>
  </div>

  <!-- SCREEN 5-7: GAMEPLAY BOARD -->
  <div id="screenGame">
    <div class="tray" id="trayTop">
      <div class="lock-ico" id="lockTop"></div>
      <div id="handTop"></div>
      <div class="tray-label" id="labelTop">PLAYER 2<br>0 PTS</div>
    </div>
    <div class="tray" id="trayLeft">
      <div class="tray-label" id="labelLeft">PLAYER 4<br>0 PTS</div>
      <div id="handLeft"></div>
      <div class="lock-ico" id="lockLeft"></div>
    </div>
    <div class="tray" id="trayRight">
      <div class="lock-ico" id="lockRight"></div>
      <div id="handRight"></div>
      <div class="tray-label" id="labelRight">PLAYER 3<br>0 PTS</div>
    </div>

    <div id="boardWrap">
      <div id="boardChain"></div>

      <!-- WOODEN DRAWER + SLIDING LID + ONE-BY-ONE DEALING (EXACT IMAGES 1, 2, 10) -->
      <div id="dealOverlay">
        <div class="drawer-stage">
          <div class="drawer-box" id="drawerBox">
            <div class="drawer-slot"></div><div class="drawer-slot"></div><div class="drawer-slot"></div>
            <div class="drawer-slot"></div><div class="drawer-slot"></div><div class="drawer-slot"></div>
            <div class="drawer-slot"></div>
          </div>
          <div class="drawer-cover" id="drawerCover"></div>
        </div>
        <button class="btn-fast-deal" onclick="skipDealing()" title="Fast Deal"></button>
      </div>

      <!-- CENTER BOARD POPUP: PLAYER X LOCKED! / PLAYER X DOMINO! (EXACT IMAGES 6, 7, 12, 14) -->
      <div id="boardPopup">
        <div class="board-msg-box">
          <div class="board-msg-title" id="boardPopupTitle">PLAYER 2<br>LOCKED!</div>
          <button class="btn-fast-deal" id="boardPopupBtn" title="Continue"></button>
        </div>
      </div>

      <!-- EXACT "< SELECT SIDE TO ATTACH >" OVERLAY (IMAGE 13) -->
      <div id="sideSelectOverlay">
        <div class="side-select-box">
          <button class="side-arrow-btn" style="background-image:url('/games/domino/assets/arrow_left.png');" onclick="confirmSide('left')"></button>
          <div class="side-select-text">SELECT SIDE<br>TO ATTACH</div>
          <button class="side-arrow-btn" style="background-image:url('/games/domino/assets/arrow_right.png');" onclick="confirmSide('right')"></button>
        </div>
      </div>
    </div>

    <div class="tray active" id="trayBottom">
      <div class="tray-label" id="labelBottom">PLAYER 1<br>0 PTS</div>
      <div id="handBottom"></div>
      <div class="lock-ico" id="lockBottom"></div>
    </div>
  </div>
</div>

<!-- MATCH OVER! / GAME SUMMARY MODAL (EXACT IMAGES 8, 9, 15) -->
<div class="modal-bg" id="resultModal">
  <div class="wood-panel">
    <div class="panel-title" id="resTitle">MATCH OVER!</div>
    <div id="resBody" style="font-size:17px;font-weight:900;color:#fff;line-height:1.7;"></div>
    <div class="modal-btn-row">
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_home.png');" onclick="closeModal('resultModal'); goHome();" title="Home"></button>
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_check.png');" onclick="toggleSummaryView()" title="Game Summary"></button>
      <button class="wood-sq-btn" style="background-image:url('/games/domino/assets/but_continue.png');" onclick="onResultContinue()" title="Continue"></button>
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

const TILE_GRID = [
  [[0,0],[1,2],[2,3],[2,4],[1,5],[5,5]],
  [[3,6],[0,1],[2,2],[3,3],[3,4],[2,5]],
  [[0,6],[4,6],[1,1],[0,3],[0,4],[4,4]],
  [[3,5],[1,6],[5,6],[0,2],[1,3],[1,4]],
  [[0,5],[4,5],[2,6],[6,6],null, null]
];
const TILE_POS = {};
TILE_GRID.forEach((row, r) => row.forEach((pair, c) => { if (pair) TILE_POS[`${pair[0]}-${pair[1]}`] = { c, r }; }));

function setTileSprite(el, a, b, faceDown = false) {
  let c = 4, r = 4;
  if (!faceDown) {
    const pos = TILE_POS[`${Math.min(a,b)}-${Math.max(a,b)}`];
    if (pos) { c = pos.c; r = pos.r; }
  }
  el.style.backgroundPosition = `${(c / 5) * 100}% ${(r / 4) * 100}%`;
}

let audioCtx = null, soundOn = true;
function ensureAudio() {
  if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
}
function playWoodClack(pitch = 420) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = 'triangle'; o.frequency.setValueAtTime(pitch + Math.random() * 80, t);
  o.frequency.exponentialRampToValueAtTime(120, t + 0.045);
  g.gain.setValueAtTime(0.24, t); g.gain.exponentialRampToValueAtTime(0.001, t + 0.055);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + 0.06);
}

// ===== GAME STATE =====
let playerCount = 2, goalPoints = {{ (int) ($gameConfig->default_goal ?? 100) }};
let bestScore = parseInt(localStorage.getItem('domino_best_score') || '0', 10) || 0;
let players = [], fullDealHands = [], chain = [];
let leftVal = null, rightVal = null;
let currentTurn = 0, consecutivePasses = 0, roundNum = 1, matchOver = false, busy = false;
let revealAllHands = false, matchCode = null, dealInterval = null;
let pendingSideTileIdx = null, lastWinnerIdx = 0, lastGainedPts = 0, showingSummary = false;

function showScreen(id) {
  ['screenMenu','screenPlayers','screenGoal','screenHow','screenGame'].forEach(s => document.getElementById(s).classList.toggle('active', s === id));
  const inGame = id === 'screenGame';
  document.getElementById('btnInfo').style.display = id === 'screenMenu' ? 'block' : 'none';
  document.getElementById('btnHint').style.display = inGame ? 'block' : 'none';
  document.getElementById('btnRestart').style.display = inGame ? 'block' : 'none';
  document.getElementById('btnExit').style.display = inGame ? 'block' : 'none';
}
function goHome() { clearInterval(dealInterval); busy = false; hideBoardPopups(); showScreen('screenMenu'); }
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function hideBoardPopups() {
  document.getElementById('boardPopup').classList.remove('show');
  document.getElementById('sideSelectOverlay').classList.remove('show');
}

document.getElementById('btnPlay').onclick = () => { ensureAudio(); playWoodClack(520); showScreen('screenPlayers'); };
document.getElementById('btnAudio').onclick = function() { soundOn = !soundOn; this.classList.toggle('muted', !soundOn); };
document.getElementById('btnExit').onclick = () => openModal('exitModal');
document.getElementById('btnRestart').onclick = () => { roundNum = 1; players.forEach(p => p.score = 0); startRound(); };
document.getElementById('btnInfo').onclick = () => {
  showingSummary = true;
  document.getElementById('resTitle').textContent = 'DOMINO BLOCK';
  document.getElementById('resBody').innerHTML = `MATCH TILES WITH THE SAME DOTS.<br>YOUR BEST SCORE: ${bestScore} PTS`;
  openModal('resultModal');
};
document.getElementById('btnHint').onclick = () => {
  if (currentTurn !== 0 || busy) return;
  const playable = getPlayableIndices(0);
  if (!playable.length) return;
  playable.sort((i, j) => (players[0].hand[j].a + players[0].hand[j].b) - (players[0].hand[i].a + players[0].hand[i].b));
  const el = document.querySelector(`#handBottom .dom-tile[data-idx="${playable[0]}"]`);
  if (el) { el.classList.add('hinted'); playWoodClack(640); }
};

function choosePlayers(cnt) { playWoodClack(520); playerCount = cnt; showScreen('screenGoal'); }
function chooseGoal(pts) {
  playWoodClack(520); goalPoints = pts;
  document.getElementById('howGoalCopy').innerHTML = `THE FIRST PLAYER THAT<br>REACHES ${pts} POINTS WINS THE<br>GAME`;
  showScreen('screenHow');
}

async function beginMatch() {
  playWoodClack(480);
  roundNum = 1; matchOver = false;
  players = [];
  for (let i = 0; i < playerCount; i++) {
    players.push({ name: `PLAYER ${i + 1}`, hand: [], score: 0, isHuman: i === 0, locked: false });
  }
  showScreen('screenGame');
  startRound();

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

function buildDeck() {
  const all = [];
  for (let a = 0; a <= 6; a++) for (let b = a; b <= 6; b++) all.push({ a, b });
  for (let i = all.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [all[i], all[j]] = [all[j], all[i]];
  }
  return all;
}

// ===== EXACT WOODEN DRAWER LID OPENING + ONE-BY-ONE DEALING (IMAGES 1, 2, 10) =====
function startRound() {
  clearInterval(dealInterval);
  hideBoardPopups();
  const all = buildDeck();
  chain = []; leftVal = null; rightVal = null;
  consecutivePasses = 0; pendingSideTileIdx = null; revealAllHands = false; busy = true;

  fullDealHands = [];
  for (let p = 0; p < playerCount; p++) {
    fullDealHands.push(all.splice(0, 7));
    players[p].hand = [];
    players[p].locked = false;
  }

  // Show closed wooden drawer -> slide cover open -> deal 1 tile at a time to each player!
  const overlay = document.getElementById('dealOverlay');
  const cover = document.getElementById('drawerCover');
  const slots = document.querySelectorAll('#drawerBox .drawer-slot');
  slots.forEach(s => s.classList.remove('empty'));
  cover.classList.remove('open');
  overlay.classList.add('show');
  renderAll();

  setTimeout(() => {
    cover.classList.add('open');
    playWoodClack(320);
  }, 150);

  let dealStep = 0;
  const totalDeals = playerCount * 7;
  setTimeout(() => {
    dealInterval = setInterval(() => {
      if (dealStep >= totalDeals) {
        finishDealing();
        return;
      }
      const pIdx = dealStep % playerCount;
      const tIdx = Math.floor(dealStep / playerCount);
      players[pIdx].hand.push(fullDealHands[pIdx][tIdx]);
      if (pIdx === playerCount - 1 && slots[tIdx]) slots[tIdx].classList.add('empty');
      playWoodClack(480 + tIdx * 20);
      renderAll();
      dealStep++;
    }, 115);
  }, 650);
}

function skipDealing() {
  clearInterval(dealInterval);
  for (let p = 0; p < playerCount; p++) {
    players[p].hand = fullDealHands[p].slice();
  }
  finishDealing();
}

function finishDealing() {
  clearInterval(dealInterval);
  document.getElementById('dealOverlay').classList.remove('show');

  // Highest double (or highest pip tile) starts
  let starter = 0, bestScore = -1;
  players.forEach((pl, pi) => {
    pl.hand.forEach(t => {
      const sc = (t.a === t.b ? 100 : 0) + t.a + t.b;
      if (sc > bestScore) { bestScore = sc; starter = pi; }
    });
  });
  currentTurn = starter;
  busy = false;
  renderAll();
  if (!players[currentTurn].isHuman) {
    busy = true;
    setTimeout(runAiTurn, 700);
  }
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

function showBoardPopup(htmlTitle, onContinue) {
  document.getElementById('boardPopupTitle').innerHTML = htmlTitle;
  const btn = document.getElementById('boardPopupBtn');
  btn.onclick = () => {
    playWoodClack(500);
    document.getElementById('boardPopup').classList.remove('show');
    onContinue();
  };
  document.getElementById('boardPopup').classList.add('show');
}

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

  // EXACT Image 14: "PLAYER X DOMINO!" + flip all opponent tiles face-up!
  if (pl.hand.length === 0) {
    busy = true;
    revealAllHands = true;
    renderAll();
    showBoardPopup(`${pl.name}<br>DOMINO!`, () => endRound(pIdx, false));
    return;
  }

  nextTurn();
}

function nextTurn() {
  currentTurn = (currentTurn + 1) % playerCount;
  pendingSideTileIdx = null;
  busy = false;
  renderAll();

  const playable = getPlayableIndices(currentTurn);
  if (playable.length === 0) {
    // EXACT Images 6, 7, 12: Turn padlock gold & show "PLAYER X LOCKED!" popup with >> button!
    players[currentTurn].locked = true;
    consecutivePasses++;
    busy = true;

    const allBlocked = consecutivePasses >= playerCount;
    if (allBlocked) revealAllHands = true;
    renderAll();

    showBoardPopup(`${players[currentTurn].name}<br>LOCKED!`, () => {
      if (allBlocked) {
        let winIdx = 0, minPips = 9999;
        players.forEach((p, idx) => {
          const sum = p.hand.reduce((s, t) => s + t.a + t.b, 0);
          if (sum < minPips) { minPips = sum; winIdx = idx; }
        });
        endRound(winIdx, true);
      } else {
        nextTurn();
      }
    });
    return;
  }

  if (!players[currentTurn].isHuman) {
    busy = true;
    setTimeout(runAiTurn, 720);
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
    // EXACT Image 13: "< SELECT SIDE TO ATTACH >"
    pendingSideTileIdx = tileIdx;
    document.getElementById('sideSelectOverlay').classList.add('show');
  }
}

function confirmSide(side) {
  document.getElementById('sideSelectOverlay').classList.remove('show');
  if (pendingSideTileIdx === null) return;
  const idx = pendingSideTileIdx;
  pendingSideTileIdx = null;
  placeTile(0, idx, side);
}

function runAiTurn() {
  const playable = getPlayableIndices(currentTurn);
  if (!playable.length) { nextTurn(); return; }
  playable.sort((i, j) => (players[currentTurn].hand[j].a + players[currentTurn].hand[j].b) - (players[currentTurn].hand[i].a + players[currentTurn].hand[i].b));
  const idx = playable[0];
  const tile = players[currentTurn].hand[idx];
  const side = canPlayTileOn(tile, 'right') ? 'right' : 'left';
  placeTile(currentTurn, idx, side);
}

// ===== EXACT MATCH OVER! & GAME SUMMARY (IMAGES 8, 9, 15) =====
function endRound(winnerIdx, blocked) {
  busy = true;
  let gained = 0;
  players.forEach((p, idx) => {
    if (idx !== winnerIdx) gained += p.hand.reduce((s, t) => s + t.a + t.b, 0);
  });
  players[winnerIdx].score += gained;
  if (players[0].score > bestScore) {
    bestScore = players[0].score;
    localStorage.setItem('domino_best_score', String(bestScore));
  }
  lastWinnerIdx = winnerIdx;
  lastGainedPts = gained;
  matchOver = players[winnerIdx].score >= goalPoints;
  showingSummary = false;
  renderAll();
  renderResultModal();
  openModal('resultModal');

  if (matchOver && matchCode) {
    fetch(`/api/domino/matches/${matchCode}/finish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        winner_name: players[winnerIdx].name,
        winner_slot: winnerIdx + 1,
        final_score: players[winnerIdx].score,
        rounds_played: roundNum
      })
    }).catch(() => {});
  }
}

function renderResultModal() {
  const w = players[lastWinnerIdx];
  if (!showingSummary) {
    document.getElementById('resTitle').textContent = 'MATCH OVER!';
    document.getElementById('resBody').innerHTML = `${w.name} WINS<br>MATCH SCORE ${lastGainedPts} PTS`;
  } else {
    document.getElementById('resTitle').textContent = 'GAME SUMMARY';
    const lines = players.map((p, i) => `<div style="color:${i === lastWinnerIdx ? '#fde047' : '#fff'};">${p.name}: ${p.score} PTS</div>`).join('');
    document.getElementById('resBody').innerHTML = `${lines}<div style="margin-top:16px;font-size:15px;">YOUR BEST SCORE: ${bestScore} PTS</div>`;
  }
}
function toggleSummaryView() {
  playWoodClack(500);
  showingSummary = !showingSummary;
  renderResultModal();
}
function onResultContinue() {
  playWoodClack(500);
  closeModal('resultModal');
  if (matchOver) { beginMatch(); }
  else { roundNum++; startRound(); }
}

// ===== TRUE 90-DEGREE SNAKING DOMINO CHAIN ENGINE (EXACT IMAGES 12, 13, 14!) =====
function renderBoardChain() {
  const wrap = document.getElementById('boardWrap');
  const container = document.getElementById('boardChain');
  container.innerHTML = '';
  if (chain.length === 0) return;

  const bw = wrap.clientWidth, bh = wrap.clientHeight;
  const tw = Math.max(20, Math.min(bw * 0.068, bh * 0.068, 28));
  const th = tw * 1.6428;
  const padX = tw * 1.25, padY = tw * 1.25;

  // Build placements expanding outward from the anchor tile (middle of chain)
  // Left branch goes LEFT -> turns UP near left edge -> turns RIGHT near top edge!
  // Right branch goes RIGHT -> turns DOWN near right edge -> turns LEFT near bottom edge!
  const mid = Math.floor(chain.length / 2);
  const placed = [];

  function placeSegment(item, x, y, dir, isDouble) {
    // dir: 'R' (+x), 'L' (-x), 'U' (-y), 'D' (+y)
    // sprite default vertical: top = lo = min(a,b), bottom = hi = max(a,b)
    // displayLeft = incoming/leading end (left when going R/L), displayRight = trailing end
    const lo = Math.min(item.a, item.b);
    let rot = 0;
    if (dir === 'R' || dir === 'L') {
      if (isDouble) rot = 0;
      else rot = (item.displayLeft === lo) ? -90 : 90;
    } else if (dir === 'U') {
      if (isDouble) rot = 90;
      else rot = (item.displayLeft === lo) ? 0 : 180;
    } else if (dir === 'D') {
      if (isDouble) rot = 90;
      else rot = (item.displayRight === lo) ? 180 : 0;
    }
    placed.push({ item, x, y, rot });
  }

  // Anchor at board center
  const cx0 = bw * 0.5, cy0 = bh * 0.5;
  const anchor = chain[mid];
  const anchorDouble = anchor.a === anchor.b;
  placeSegment(anchor, cx0, cy0, 'R', anchorDouble);

  // Expand RIGHT branch (mid+1 .. end): R -> D -> L
  let rx = cx0 + (anchorDouble ? tw * 0.5 : th * 0.5), ry = cy0, rDir = 'R';
  for (let i = mid + 1; i < chain.length; i++) {
    const it = chain[i], dbl = it.a === it.b;
    const stepLen = dbl ? tw : th;
    if (rDir === 'R' && rx + stepLen > bw - padX) {
      rDir = 'D';
      rx -= tw * 0.5;
      ry += tw * 0.5;
    } else if (rDir === 'D' && ry + stepLen > bh - padY) {
      rDir = 'L';
      ry -= tw * 0.5;
      rx -= tw * 0.5;
    }
    if (rDir === 'R') { placeSegment(it, rx + stepLen * 0.5, ry, 'R', dbl); rx += stepLen - 1; }
    else if (rDir === 'D') { placeSegment(it, rx, ry + stepLen * 0.5, 'D', dbl); ry += stepLen - 1; }
    else { placeSegment(it, rx - stepLen * 0.5, ry, 'L', dbl); rx -= stepLen - 1; }
  }

  // Expand LEFT branch (mid-1 .. 0): L -> U -> R
  let lx = cx0 - (anchorDouble ? tw * 0.5 : th * 0.5), ly = cy0, lDir = 'L';
  for (let i = mid - 1; i >= 0; i--) {
    const it = chain[i], dbl = it.a === it.b;
    const stepLen = dbl ? tw : th;
    if (lDir === 'L' && lx - stepLen < padX) {
      lDir = 'U';
      lx += tw * 0.5;
      ly -= tw * 0.5;
    } else if (lDir === 'U' && ly - stepLen < padY) {
      lDir = 'R';
      ly += tw * 0.5;
      lx += tw * 0.5;
    }
    if (lDir === 'L') { placeSegment(it, lx - stepLen * 0.5, ly, 'L', dbl); lx -= stepLen - 1; }
    else if (lDir === 'U') { placeSegment(it, lx, ly - stepLen * 0.5, 'U', dbl); ly -= stepLen - 1; }
    else { placeSegment(it, lx + stepLen * 0.5, ly, 'R', dbl); lx += stepLen - 1; }
  }

  placed.forEach(p => {
    const div = document.createElement('div');
    div.className = 'dom-tile board-tile';
    div.style.setProperty('--tw', tw + 'px');
    setTileSprite(div, p.item.a, p.item.b, false);
    div.style.left = (p.x - tw * 0.5) + 'px';
    div.style.top  = (p.y - th * 0.5) + 'px';
    div.style.transform = `rotate(${p.rot}deg)`;
    container.appendChild(div);
  });
}

function renderAll() {
  if (!players.length) return;
  const playableSet = (currentTurn === 0 && !busy) ? new Set(getPlayableIndices(0)) : new Set();

  // Bottom: PLAYER 1
  document.getElementById('trayBottom').classList.toggle('active', currentTurn === 0 && !busy);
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
  players[1].hand.forEach(t => {
    const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, t.a, t.b, !revealAllHands); ht.appendChild(d);
  });

  // Right: PLAYER 3
  const tr = document.getElementById('trayRight');
  if (playerCount >= 3) {
    tr.classList.add('show'); tr.classList.toggle('active', currentTurn === 2);
    document.getElementById('labelRight').innerHTML = `${players[2].name}<br>${players[2].score} PTS`;
    document.getElementById('lockRight').classList.toggle('locked', players[2].locked);
    const hr = document.getElementById('handRight'); hr.innerHTML = '';
    players[2].hand.forEach(t => {
      const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, t.a, t.b, !revealAllHands); hr.appendChild(d);
    });
  } else tr.classList.remove('show');

  // Left: PLAYER 4
  const tl = document.getElementById('trayLeft');
  if (playerCount >= 4) {
    tl.classList.add('show'); tl.classList.toggle('active', currentTurn === 3);
    document.getElementById('labelLeft').innerHTML = `${players[3].name}<br>${players[3].score} PTS`;
    document.getElementById('lockLeft').classList.toggle('locked', players[3].locked);
    const hl = document.getElementById('handLeft'); hl.innerHTML = '';
    players[3].hand.forEach(t => {
      const d = document.createElement('div'); d.className = 'dom-tile'; setTileSprite(d, t.a, t.b, !revealAllHands); hl.appendChild(d);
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
