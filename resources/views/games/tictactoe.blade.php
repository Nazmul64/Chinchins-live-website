<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Play Tic Tac Toe' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #001f66;
    font-family: "Fredoka", "Nunito", "Segoe UI", system-ui, sans-serif;
    color: #fff;
  }

  #stage {
    position: relative; width: 100vw; height: 100vh; overflow: hidden;
    background: #001f66 url('/games/tictactoe/assets/background.png') center/cover no-repeat;
  }
  @media (orientation: portrait) {
    #stage { background-image: url('/games/tictactoe/assets/background_p.png'); }
  }

  /* ===== SMOOTH SCREENS ===== */
  .screen {
    position: absolute; inset: 0; display: flex;
    flex-direction: column; align-items: center; justify-content: center;
    opacity: 0; transform: scale(0.95); pointer-events: none; visibility: hidden;
    transition: opacity 0.32s cubic-bezier(.22,.8,.36,1), transform 0.32s cubic-bezier(.22,.8,.36,1), visibility 0.32s;
    z-index: 10; padding: 16px;
  }
  .screen.active { opacity: 1; transform: scale(1); pointer-events: auto; visibility: visible; }

  /* ===== TOP-RIGHT SETTINGS DROPDOWN (EXACT SCREENSHOT 11) ===== */
  .settings-wrap {
    position: absolute; top: 14px; right: 16px; z-index: 50;
    display: flex; flex-direction: column; align-items: center; gap: 10px;
  }
  .circ-btn {
    width: clamp(44px, 6.8vh, 56px); height: clamp(44px, 6.8vh, 56px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    transition: transform 0.14s ease, opacity 0.2s ease;
  }
  .circ-btn:hover { transform: scale(1.08); }
  .circ-btn:active { transform: scale(0.92); }
  .settings-menu {
    display: flex; flex-direction: column; align-items: center; gap: 10px;
    max-height: 0; opacity: 0; overflow: hidden; pointer-events: none;
    transform: translateY(-10px);
    transition: max-height 0.28s ease, opacity 0.22s ease, transform 0.24s ease;
  }
  .settings-menu.open {
    max-height: 240px; opacity: 1; pointer-events: auto; transform: translateY(0);
  }

  /* ===== LOGO & MAIN BUTTONS (SCREENSHOTS 1-3) ===== */
  .logo-wrap {
    width: min(470px, 84vw);
    aspect-ratio: 16 / 9;
    background: url('/games/tictactoe/assets/logo.png') center 38% / 145% auto no-repeat;
    margin-bottom: clamp(12px, 2.5vh, 24px);
    filter: drop-shadow(0 8px 20px rgba(0, 12, 48, 0.55));
  }
  @media (orientation: portrait) {
    .logo-wrap { width: min(360px, 86vw); aspect-ratio: 4 / 3; background-size: 165% auto; }
  }
  .btn-row { display: flex; justify-content: center; gap: clamp(14px, 3vw, 28px); flex-wrap: wrap; }
  .img-btn {
    width: clamp(150px, 24vw, 210px);
    aspect-ratio: 254 / 104;
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    transition: transform 0.14s ease, filter 0.14s ease;
  }
  .img-btn:hover { transform: scale(1.06); filter: brightness(1.08); }
  .img-btn:active { transform: scale(0.95); }

  /* ===== TEAL POPUP CARD (EXACT SCREENSHOTS 4, 5, 12) ===== */
  .pop-card {
    position: relative;
    width: min(560px, 92vw);
    background: linear-gradient(180deg, #6cb6c5 0%, #57a1b3 35%, #519cad 100%);
    border: 6px solid #143bb0;
    border-radius: 34px;
    box-shadow: inset 0 0 0 4px #e4f4fa, 0 18px 46px rgba(0, 10, 40, 0.65);
    padding: clamp(22px, 4vh, 34px) clamp(18px, 4vw, 36px);
    text-align: center;
    overflow: hidden;
  }
  .pop-card::before {
    content: ''; position: absolute; left: -10%; right: -10%; top: -45%; height: 85%;
    background: rgba(255, 255, 255, 0.14); border-radius: 50%; pointer-events: none;
  }
  .pop-title {
    position: relative; z-index: 2;
    font-size: clamp(26px, 5vh, 42px); font-weight: 900; color: #11349f;
    margin: 0 0 clamp(14px, 2.5vh, 22px); letter-spacing: 0.4px;
  }
  .stepper-row {
    position: relative; z-index: 2;
    display: flex; align-items: center; justify-content: center; gap: clamp(12px, 3vw, 24px);
    margin-bottom: clamp(12px, 2.2vh, 18px);
  }
  .step-btn {
    width: clamp(46px, 8vh, 62px); height: clamp(46px, 8vh, 62px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    transition: transform 0.12s;
  }
  .step-btn:active { transform: scale(0.9); }
  .step-pill {
    width: clamp(170px, 38vw, 236px); height: clamp(46px, 8vh, 62px);
    background: url('/games/tictactoe/assets/item_number.png') center/100% 100% no-repeat;
    display: flex; align-items: center; justify-content: center;
    font-size: clamp(20px, 3.6vh, 30px); font-weight: 900; color: #11349f;
  }

  /* ===== VS SCREEN (EXACT SCREENSHOT 6) ===== */
  .vs-layout {
    display: flex; align-items: center; justify-content: center;
    gap: clamp(18px, 6vw, 68px); margin-bottom: clamp(18px, 3.5vh, 28px);
  }
  .vs-card {
    width: clamp(118px, 22vh, 162px);
    aspect-ratio: 161 / 206;
    background: url('/games/tictactoe/assets/item_player.png') center/100% 100% no-repeat;
    display: flex; flex-direction: column; align-items: center; justify-content: space-between;
    padding: 16px 10px 14px;
  }
  .vs-icon-box {
    width: 64%; aspect-ratio: 1; display: flex; align-items: center; justify-content: center;
    margin-top: 4%;
  }
  .vs-icon-box img { width: 88%; height: 88%; object-fit: contain; }
  .vs-name {
    font-size: clamp(14px, 2.5vh, 19px); font-weight: 900; color: #052554;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 92%;
  }
  .vs-center { display: flex; flex-direction: column; align-items: center; gap: 16px; }
  .vs-text {
    font-size: clamp(32px, 6.5vh, 52px); font-weight: 900; color: #fff;
    text-shadow: 0 4px 12px rgba(0,0,0,0.4);
  }
  .vs-tools { display: flex; gap: 14px; }
  .tool-btn {
    width: clamp(50px, 8.5vh, 66px); height: clamp(50px, 8.5vh, 66px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    transition: transform 0.14s;
  }
  .tool-btn:hover { transform: scale(1.08); }
  .tool-btn:active { transform: scale(0.92); }

  /* ===== GAMEPLAY SCREEN (EXACT SCREENSHOTS 7-11) ===== */
  .timer-pill {
    position: absolute; top: 14px; left: 18px; z-index: 30;
    width: clamp(98px, 16vh, 128px); height: clamp(44px, 7.2vh, 58px);
    background: url('/games/tictactoe/assets/item_timer.png') center/100% 100% no-repeat;
    display: flex; align-items: center; justify-content: center;
    font-size: clamp(18px, 3.2vh, 25px); font-weight: 900; color: #092b7c;
  }
  .game-arena {
    display: flex; align-items: center; justify-content: center;
    gap: clamp(16px, 5vw, 64px); width: 100%; max-width: 1120px;
  }
  .player-col {
    display: flex; flex-direction: column; align-items: center;
    width: clamp(112px, 20vh, 160px);
  }
  .gp-card {
    width: 100%; aspect-ratio: 161 / 236;
    background: url('/games/tictactoe/assets/item_gameplayer.png') center/100% 100% no-repeat;
    display: flex; flex-direction: column; align-items: center; justify-content: space-between;
    padding: 16% 10% 12%;
    transition: transform 0.2s ease, filter 0.2s ease;
  }
  .gp-card.active-card { transform: scale(1.05); filter: drop-shadow(0 0 14px rgba(56, 189, 248, 0.7)); }
  .gp-avatar {
    width: 24px; height: 24px; border-radius: 50%; object-fit: cover;
    border: 2px solid #fff; margin-bottom: 2px; display: none;
  }
  .gp-icon {
    width: 64%; aspect-ratio: 1; display: flex; align-items: center; justify-content: center;
  }
  .gp-icon img { width: 90%; height: 90%; object-fit: contain; }
  .gp-meta { text-align: center; line-height: 1.2; width: 100%; }
  .gp-name {
    font-size: clamp(13px, 2.3vh, 18px); font-weight: 900; color: #052554;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .gp-wins { font-size: clamp(13px, 2.2vh, 17px); font-weight: 800; color: #07336e; }
  .turn-caption {
    margin-top: 8px; min-height: 24px;
    font-size: clamp(14px, 2.4vh, 19px); font-weight: 900; color: #fff;
    text-shadow: 0 2px 6px rgba(0,0,0,0.45);
  }

  /* ===== BOARD GRID ===== */
  .board-frame {
    position: relative;
    width: min(74vh, 52vw, 480px);
    height: min(74vh, 52vw, 480px);
    background: #0764c8;
    border-radius: 16px;
    padding: 8px;
    box-shadow: 0 14px 36px rgba(0, 12, 48, 0.55);
  }
  .board-grid {
    width: 100%; height: 100%;
    display: grid; gap: 7px;
  }
  .cell {
    background: #04296f;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; position: relative;
    transition: background-color 0.2s ease, transform 0.1s ease;
  }
  .cell:hover:not(.filled) { background: #083992; }
  .cell.win-cell { background: #f2c922 !important; }
  .cell img {
    width: 74%; height: 74%; object-fit: contain;
    animation: popMark 0.2s cubic-bezier(.22,1.2,.36,1);
    pointer-events: none;
  }
  @keyframes popMark {
    0% { transform: scale(0.35); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
  }
  #winLineSvg {
    position: absolute; inset: 8px; width: calc(100% - 16px); height: calc(100% - 16px);
    pointer-events: none; z-index: 8;
  }
  #winLineSvg line {
    stroke: #ffffff; stroke-width: 10; stroke-linecap: round;
    filter: drop-shadow(0 2px 6px rgba(0,0,0,0.45));
  }

  /* Round Status Banner (DRAW! / WIN!) using item_status.png */
  #roundStatus {
    position: absolute; left: 50%; top: 50%;
    transform: translate(-50%, -50%) scale(0.6);
    width: clamp(190px, 34vh, 250px); height: clamp(64px, 11vh, 84px);
    background: url('/games/tictactoe/assets/item_status.png') center/100% 100% no-repeat;
    display: flex; align-items: center; justify-content: center;
    font-size: clamp(20px, 3.6vh, 28px); font-weight: 900; color: #092b7c;
    text-transform: uppercase; letter-spacing: 0.6px;
    opacity: 0; pointer-events: none; z-index: 15;
    filter: drop-shadow(0 10px 22px rgba(0, 10, 40, 0.65));
    transition: opacity 0.22s ease, transform 0.24s cubic-bezier(.22,1.2,.36,1);
  }
  #roundStatus.show { opacity: 1; transform: translate(-50%, -50%) scale(1); }
  #roundStatus.draw-mode { color: #b45309; }

  .draw-pill {
    position: absolute; top: 14px; left: 50%; transform: translateX(-50%); z-index: 30;
    min-width: clamp(106px, 18vh, 140px); height: clamp(42px, 6.8vh, 54px);
    padding: 0 16px;
    background: url('/games/tictactoe/assets/item_timer.png') center/100% 100% no-repeat;
    display: flex; align-items: center; justify-content: center;
    font-size: clamp(14px, 2.5vh, 19px); font-weight: 900; color: #092b7c;
  }

  /* ===== GAME OVER (EXACT SCREENSHOT 12) ===== */
  .over-sub {
    position: relative; z-index: 2;
    font-size: clamp(22px, 4.2vh, 34px); font-weight: 900; color: #fff;
    text-shadow: 0 3px 8px rgba(0, 20, 60, 0.35); margin-bottom: 12px;
  }
  .share-lbl {
    position: relative; z-index: 2;
    font-size: clamp(14px, 2.4vh, 18px); font-weight: 800; color: #fff; margin-bottom: 8px;
  }
  .share-btn {
    position: relative; z-index: 2;
    width: clamp(50px, 8.5vh, 64px); height: clamp(50px, 8.5vh, 64px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-image: url('/games/tictactoe/assets/button_share.png');
    background-size: contain; background-repeat: no-repeat; background-position: center;
    margin-bottom: 16px; transition: transform 0.14s;
  }
  .share-btn:hover { transform: scale(1.1); }
  #toast {
    position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(20px);
    background: rgba(6, 26, 78, 0.94); border: 2px solid #38bdf8; color: #fff;
    padding: 8px 18px; border-radius: 999px; font-weight: 800; font-size: 14px;
    opacity: 0; pointer-events: none; transition: all 0.25s; z-index: 90;
  }
  #toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

  /* ===== PORTRAIT MOBILE RESPONSIVE ===== */
  @media (orientation: portrait) {
    .game-arena { flex-direction: column; gap: 14px; margin-top: 46px; }
    .player-col { flex-direction: row; width: 92vw; justify-content: center; gap: 14px; }
    .gp-card { width: 108px; aspect-ratio: 161 / 215; }
    .board-frame { width: min(88vw, 52vh); height: min(88vw, 52vh); }
    .vs-layout { gap: 16px; }
  }
</style>
</head>
<body>
<div id="stage">
  <!-- TOP-RIGHT SETTINGS DROPDOWN (EXACT SCREENSHOT 11) -->
  <div class="settings-wrap">
    <button class="circ-btn" id="btnGear" style="background-image:url('/games/tictactoe/assets/button_settings.png');" title="Settings"></button>
    <div class="settings-menu" id="settingsMenu">
      <button class="circ-btn" id="btnSound" style="background-image:url('/games/tictactoe/assets/button_sound_on.png');" title="Sound"></button>
      <button class="circ-btn" id="btnFull" style="background-image:url('/games/tictactoe/assets/button_fullscreen.png');" title="Fullscreen"></button>
      <button class="circ-btn" id="btnExit" style="background-image:url('/games/tictactoe/assets/button_exit.png');display:none;" title="Exit to Menu"></button>
    </div>
  </div>

  <!-- SCREEN 1: TITLE (EXACT SCREENSHOT 1) -->
  <div class="screen active" id="screenTitle">
    <div class="logo-wrap"></div>
    <div class="btn-row">
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_classic.png');" onclick="chooseMode('classic')" title="Classic"></button>
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_custom.png');" onclick="chooseMode('custom')" title="Custom"></button>
    </div>
  </div>

  <!-- SCREEN 2: 1 PLAYER / 2 PLAYERS (EXACT SCREENSHOTS 2 & 3) -->
  <div class="screen" id="screenPlayers">
    <div class="logo-wrap"></div>
    <div class="btn-row">
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_oneplayer.png');" onclick="chooseOpponent('1p')" title="1 Player"></button>
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_twoplayer.png');" onclick="chooseOpponent('2p')" title="2 Players"></button>
    </div>
  </div>

  <!-- SCREEN 3: CUSTOM BOARD (EXACT SCREENSHOTS 4 & 5) -->
  <div class="screen" id="screenCustom">
    <div class="pop-card">
      <div class="pop-title">Custom Board</div>
      <div class="stepper-row">
        <button class="step-btn" style="background-image:url('/games/tictactoe/assets/button_minus.png');" onclick="adjSize(-1)"></button>
        <div class="step-pill" id="lblSize">3 x 3 size</div>
        <button class="step-btn" style="background-image:url('/games/tictactoe/assets/button_plus.png');" onclick="adjSize(1)"></button>
      </div>
      <div class="stepper-row">
        <button class="step-btn" style="background-image:url('/games/tictactoe/assets/button_minus.png');" onclick="adjWin(-1)"></button>
        <div class="step-pill" id="lblWin">3 win</div>
        <button class="step-btn" style="background-image:url('/games/tictactoe/assets/button_plus.png');" onclick="adjWin(1)"></button>
      </div>
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_start.png');position:relative;z-index:2;" onclick="openVsScreen()" title="Start"></button>
    </div>
  </div>

  <!-- SCREEN 4: VS & SYMBOL CUSTOMIZATION (EXACT SCREENSHOT 6) -->
  <div class="screen" id="screenVs">
    <div class="vs-layout">
      <div class="vs-card">
        <div class="vs-icon-box"><img id="vsIcon1" src="/games/tictactoe/assets/icon_o_1.png" alt="P1"></div>
        <div class="vs-name" id="vsName1">Player 1</div>
      </div>
      <div class="vs-center">
        <div class="vs-text">VS</div>
        <div class="vs-tools">
          <button class="tool-btn" style="background-image:url('/games/tictactoe/assets/button_theme.png');" onclick="cycleTheme()" title="Change Style"></button>
          <button class="tool-btn" style="background-image:url('/games/tictactoe/assets/button_switch.png');" onclick="swapSymbols()" title="Swap X / O"></button>
        </div>
      </div>
      <div class="vs-card">
        <div class="vs-icon-box"><img id="vsIcon2" src="/games/tictactoe/assets/icon_x_1.png" alt="P2"></div>
        <div class="vs-name" id="vsName2">Computer</div>
      </div>
    </div>
    <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_start.png');" onclick="startMatch()" title="Start"></button>
  </div>

  <!-- SCREEN 5: GAMEPLAY (EXACT SCREENSHOTS 7-11) -->
  <div class="screen" id="screenGame">
    <div class="timer-pill" id="timerPill">03:00</div>
    <div class="draw-pill" id="drawPill">Draw: 0</div>
    <div class="game-arena">
      <div class="player-col">
        <div class="gp-card" id="cardP1">
          <div class="gp-icon"><img id="gpIcon1" src="/games/tictactoe/assets/icon_x_2.png" alt="P1"></div>
          <div class="gp-meta">
            <img class="gp-avatar" id="gpAva1" alt="">
            <div class="gp-name" id="gpName1">Player 1</div>
            <div class="gp-wins" id="gpWins1">0 win</div>
          </div>
        </div>
        <div class="turn-caption" id="capP1">Your turn</div>
      </div>

      <div class="board-frame">
        <div class="board-grid" id="boardGrid"></div>
        <svg id="winLineSvg" viewBox="0 0 100 100" preserveAspectRatio="none"></svg>
        <div id="roundStatus">DRAW!</div>
      </div>

      <div class="player-col">
        <div class="gp-card" id="cardP2">
          <div class="gp-icon"><img id="gpIcon2" src="/games/tictactoe/assets/icon_o_2.png" alt="P2"></div>
          <div class="gp-meta">
            <img class="gp-avatar" id="gpAva2" alt="">
            <div class="gp-name" id="gpName2">Computer</div>
            <div class="gp-wins" id="gpWins2">0 win</div>
          </div>
        </div>
        <div class="turn-caption" id="capP2"></div>
      </div>
    </div>
  </div>

  <!-- SCREEN 6: GAME OVER (EXACT SCREENSHOT 12) -->
  <div class="screen" id="screenOver">
    <div class="pop-card">
      <div class="pop-title">Game Over</div>
      <div class="over-sub" id="overSub">you won 0 round</div>
      <div class="share-lbl">Share your score:</div>
      <div><button class="share-btn" onclick="shareScore()" title="Share"></button></div>
      <button class="img-btn" style="background-image:url('/games/tictactoe/assets/button_continue.png');position:relative;z-index:2;" onclick="goHome()" title="Continue"></button>
    </div>
  </div>
</div>

<div id="toast"></div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const DEFAULT_DURATION = {{ (int) ($gameConfig->match_duration_seconds ?? 180) }};
const LIVE_PLAYERS = @json($livePlayers ?? []);

// All 5 authentic icon themes from C:\Users\nazmu\Downloads\tic-tac-toe
const THEMES = [
  { x: '/games/tictactoe/assets/icon_x_1.png', o: '/games/tictactoe/assets/icon_o_1.png' }, // Classic Cyan
  { x: '/games/tictactoe/assets/icon_x_2.png', o: '/games/tictactoe/assets/icon_o_2.png' }, // Yellow X / Red O (Screenshots 7-11)
  { x: '/games/tictactoe/assets/icon_x_4.png', o: '/games/tictactoe/assets/icon_o_4.png' }, // Style 3
  { x: '/games/tictactoe/assets/icon_x_6.png', o: '/games/tictactoe/assets/icon_o_6.png' }, // Style 4
  { x: '/games/tictactoe/assets/icon_x_3.png', o: '/games/tictactoe/assets/icon_5.png' }    // Style 5
];

// ===== WEB AUDIO =====
let audioCtx = null, soundOn = true;
function ensureAudio() { if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
function beep(f1, f2, dur = 0.09, type = 'sine') {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime, o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = type; o.frequency.setValueAtTime(f1, t); o.frequency.exponentialRampToValueAtTime(f2, t + dur);
  g.gain.setValueAtTime(0.18, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + dur + 0.02);
}

// ===== GAME STATE =====
let mode = 'classic';     // 'classic' | 'custom'
let oppMode = '1p';       // '1p' | '2p'
let boardSize = 3;
let winLen = 3;
let themeIdx = 0;         // starts cyan on VS screen, user can click brush to switch (e.g. Yellow X / Red O)
let p1Symbol = 'O';       // swapped via button_switch
let p1Name = LIVE_PLAYERS[0]?.name || 'Player 1';
let p2Name = 'Computer';

let cells = [];
let turn = 1;             // 1 = Player 1, 2 = Player 2 / Computer
let p1Wins = 0, p2Wins = 0, draws = 0, totalRounds = 0;
let timeLeft = DEFAULT_DURATION, timerHandle = null, roundLocked = false, matchActive = false;
let matchCode = null;

// ===== SETTINGS DROPDOWN (EXACT SCREENSHOT 11) =====
const settingsMenu = document.getElementById('settingsMenu');
document.getElementById('btnGear').onclick = () => {
  ensureAudio(); beep(520, 660, 0.06);
  settingsMenu.classList.toggle('open');
};
document.getElementById('btnSound').onclick = function() {
  soundOn = !soundOn;
  this.style.backgroundImage = soundOn
    ? "url('/games/tictactoe/assets/button_sound_on.png')"
    : "url('/games/tictactoe/assets/button_sound_off.png')";
  if (soundOn) beep(620, 820, 0.08);
};
document.getElementById('btnFull').onclick = () => {
  beep(500, 700, 0.06);
  if (!document.fullscreenElement) document.documentElement.requestFullscreen?.().catch(() => {});
  else document.exitFullscreen?.().catch(() => {});
};
document.getElementById('btnExit').onclick = () => {
  beep(420, 260, 0.08);
  settingsMenu.classList.remove('open');
  goHome();
};

function showScreen(id) {
  ['screenTitle','screenPlayers','screenCustom','screenVs','screenGame','screenOver'].forEach(s => {
    document.getElementById(s).classList.toggle('active', s === id);
  });
  document.getElementById('btnExit').style.display = id === 'screenTitle' ? 'none' : 'block';
  settingsMenu.classList.remove('open');
}

function goHome() {
  clearInterval(timerHandle);
  matchActive = false;
  showScreen('screenTitle');
}

function chooseMode(m) {
  ensureAudio(); beep(540, 760, 0.08);
  mode = m;
  if (m === 'classic') { boardSize = 3; winLen = 3; }
  showScreen('screenPlayers');
}

function chooseOpponent(o) {
  beep(540, 760, 0.08);
  oppMode = o;
  p1Name = LIVE_PLAYERS[0]?.name || 'Player 1';
  p2Name = o === '2p' ? (LIVE_PLAYERS[1]?.name || 'Player 2') : 'Computer';
  if (mode === 'custom') {
    updateCustomLabels();
    showScreen('screenCustom');
  } else {
    boardSize = 3; winLen = 3;
    openVsScreen();
  }
}

function adjSize(delta) {
  beep(480, 620, 0.05);
  boardSize = Math.max(3, Math.min(7, boardSize + delta));
  if (winLen > boardSize) winLen = boardSize;
  updateCustomLabels();
}
function adjWin(delta) {
  beep(480, 620, 0.05);
  winLen = Math.max(3, Math.min(boardSize, winLen + delta));
  updateCustomLabels();
}
function updateCustomLabels() {
  document.getElementById('lblSize').textContent = `${boardSize} x ${boardSize} size`;
  document.getElementById('lblWin').textContent = `${winLen} win`;
}

function getIconUrl(playerNum) {
  const th = THEMES[themeIdx];
  const sym = playerNum === 1 ? p1Symbol : (p1Symbol === 'X' ? 'O' : 'X');
  return sym === 'X' ? th.x : th.o;
}

function openVsScreen() {
  beep(540, 760, 0.08);
  document.getElementById('vsName1').textContent = p1Name;
  document.getElementById('vsName2').textContent = p2Name;
  refreshVsIcons();
  showScreen('screenVs');
}
function refreshVsIcons() {
  document.getElementById('vsIcon1').src = getIconUrl(1);
  document.getElementById('vsIcon2').src = getIconUrl(2);
}
function cycleTheme() {
  beep(600, 880, 0.07);
  themeIdx = (themeIdx + 1) % THEMES.length;
  refreshVsIcons();
}
function swapSymbols() {
  beep(520, 720, 0.07);
  p1Symbol = p1Symbol === 'X' ? 'O' : 'X';
  refreshVsIcons();
}

// ===== START MATCH =====
async function startMatch() {
  beep(580, 920, 0.11);
  p1Wins = 0; p2Wins = 0; draws = 0; totalRounds = 0;
  timeLeft = DEFAULT_DURATION;
  matchActive = true;
  matchCode = null;

  document.getElementById('gpIcon1').src = getIconUrl(1);
  document.getElementById('gpIcon2').src = getIconUrl(2);
  document.getElementById('gpName1').textContent = p1Name;
  document.getElementById('gpName2').textContent = p2Name;
  if (LIVE_PLAYERS[0]?.avatar) { const a = document.getElementById('gpAva1'); a.src = LIVE_PLAYERS[0].avatar; a.style.display = 'inline-block'; }
  if (LIVE_PLAYERS[1]?.avatar && oppMode === '2p') { const a = document.getElementById('gpAva2'); a.src = LIVE_PLAYERS[1].avatar; a.style.display = 'inline-block'; }

  updateScoreUI();
  buildBoard();
  showScreen('screenGame');
  startTimer();
  startRound(1);

  try {
    const res = await fetch('/api/tictactoe/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        mode, opponent_mode: oppMode, board_size: boardSize, win_length: winLen,
        player1_name: p1Name, player2_name: p2Name, duration_seconds: DEFAULT_DURATION
      })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function startTimer() {
  clearInterval(timerHandle);
  renderTimer();
  timerHandle = setInterval(() => {
    if (!matchActive) return;
    timeLeft--;
    renderTimer();
    if (timeLeft <= 0) {
      clearInterval(timerHandle);
      finishMatch();
    }
  }, 1000);
}
function renderTimer() {
  const m = String(Math.floor(Math.max(0, timeLeft) / 60)).padStart(2, '0');
  const s = String(Math.max(0, timeLeft) % 60).padStart(2, '0');
  document.getElementById('timerPill').textContent = `${m}:${s}`;
}

function buildBoard() {
  const grid = document.getElementById('boardGrid');
  grid.innerHTML = '';
  grid.style.gridTemplateColumns = `repeat(${boardSize}, 1fr)`;
  grid.style.gridTemplateRows = `repeat(${boardSize}, 1fr)`;
  grid.style.gap = boardSize >= 6 ? '5px' : '7px';
  document.getElementById('winLineSvg').innerHTML = '';

  cells = new Array(boardSize * boardSize).fill(0);
  for (let i = 0; i < cells.length; i++) {
    const c = document.createElement('div');
    c.className = 'cell';
    c.dataset.idx = i;
    c.onclick = () => onCellTap(i);
    grid.appendChild(c);
  }
}

function startRound(startingPlayer) {
  if (!matchActive) return;
  roundLocked = false;
  hideRoundStatus();
  cells.fill(0);
  document.getElementById('winLineSvg').innerHTML = '';
  document.querySelectorAll('#boardGrid .cell').forEach(el => {
    el.innerHTML = '';
    el.classList.remove('filled', 'win-cell');
  });
  turn = startingPlayer;
  updateTurnUI();
  if (oppMode === '1p' && turn === 2) {
    scheduleAiMove();
  }
}

function updateScoreUI() {
  document.getElementById('gpWins1').textContent = `${p1Wins} win`;
  document.getElementById('gpWins2').textContent = `${p2Wins} win`;
  document.getElementById('drawPill').textContent = `Draw: ${draws}`;
}

function showRoundStatus(text, isDraw = false) {
  const el = document.getElementById('roundStatus');
  el.textContent = text;
  el.classList.toggle('draw-mode', isDraw);
  el.classList.add('show');
}
function hideRoundStatus() {
  document.getElementById('roundStatus').classList.remove('show');
}

function updateTurnUI() {
  document.getElementById('cardP1').classList.toggle('active-card', turn === 1 && !roundLocked);
  document.getElementById('cardP2').classList.toggle('active-card', turn === 2 && !roundLocked);
  document.getElementById('capP1').textContent = (!roundLocked && turn === 1) ? 'Your turn' : '';
  document.getElementById('capP2').textContent = (!roundLocked && turn === 2)
    ? (oppMode === '1p' ? 'Thinking...' : 'Your turn')
    : '';
}

function onCellTap(idx) {
  if (!matchActive || roundLocked || cells[idx] !== 0) return;
  if (oppMode === '1p' && turn === 2) return;
  placeMark(idx, turn);
}

function placeMark(idx, player) {
  cells[idx] = player;
  const el = document.querySelector(`#boardGrid .cell[data-idx="${idx}"]`);
  if (el) {
    el.classList.add('filled');
    el.innerHTML = `<img src="${getIconUrl(player)}" alt="">`;
  }
  beep(player === 1 ? 520 : 380, player === 1 ? 740 : 480, 0.07);

  const winLine = findWinLine(player);
  if (winLine) {
    roundLocked = true;
    totalRounds++;
    if (player === 1) p1Wins++; else p2Wins++;
    updateScoreUI();
    highlightWin(winLine);
    showRoundStatus(`${player === 1 ? p1Name : p2Name} Wins!`, false);
    beep(player === 1 ? 580 : 320, player === 1 ? 1040 : 180, 0.25, 'triangle');
    const nextStarter = (totalRounds % 2 === 0) ? 1 : 2;
    setTimeout(() => startRound(nextStarter), 1350);
    return;
  }

  if (cells.every(v => v !== 0)) {
    roundLocked = true;
    totalRounds++;
    draws++;
    updateScoreUI();
    document.getElementById('capP1').textContent = '';
    document.getElementById('capP2').textContent = '';
    showRoundStatus('DRAW!', true);
    beep(360, 300, 0.18);
    const nextStarter = (totalRounds % 2 === 0) ? 1 : 2;
    setTimeout(() => startRound(nextStarter), 1250);
    return;
  }

  turn = player === 1 ? 2 : 1;
  updateTurnUI();
  if (oppMode === '1p' && turn === 2) {
    scheduleAiMove();
  }
}

// ===== WIN CHECK (ANY N x N BOARD WITH K IN A ROW) =====
function findWinLine(player) {
  const dirs = [[0,1],[1,0],[1,1],[1,-1]];
  for (let r = 0; r < boardSize; r++) {
    for (let c = 0; c < boardSize; c++) {
      if (cells[r * boardSize + c] !== player) continue;
      for (const [dr, dc] of dirs) {
        const line = [r * boardSize + c];
        for (let k = 1; k < winLen; k++) {
          const nr = r + dr * k, nc = c + dc * k;
          if (nr < 0 || nr >= boardSize || nc < 0 || nc >= boardSize) break;
          if (cells[nr * boardSize + nc] !== player) break;
          line.push(nr * boardSize + nc);
        }
        if (line.length === winLen) return line;
      }
    }
  }
  return null;
}

function highlightWin(line) {
  line.forEach(idx => {
    const el = document.querySelector(`#boardGrid .cell[data-idx="${idx}"]`);
    if (el) el.classList.add('win-cell');
  });
  const first = line[0], last = line[line.length - 1];
  const r1 = Math.floor(first / boardSize), c1 = first % boardSize;
  const r2 = Math.floor(last / boardSize),  c2 = last % boardSize;
  const x1 = ((c1 + 0.5) / boardSize) * 100, y1 = ((r1 + 0.5) / boardSize) * 100;
  const x2 = ((c2 + 0.5) / boardSize) * 100, y2 = ((r2 + 0.5) / boardSize) * 100;
  document.getElementById('winLineSvg').innerHTML =
    `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" />`;
  document.getElementById('capP1').textContent = '';
  document.getElementById('capP2').textContent = '';
}

// ===== SMART AI (3x3 MINIMAX + NxN HEURISTIC) =====
function scheduleAiMove() {
  setTimeout(() => {
    if (!matchActive || roundLocked || turn !== 2) return;
    const idx = pickAiMove();
    if (idx !== -1) placeMark(idx, 2);
  }, 520);
}

function pickAiMove() {
  const empty = [];
  for (let i = 0; i < cells.length; i++) if (cells[i] === 0) empty.push(i);
  if (!empty.length) return -1;

  // 1. Immediate winning move for AI
  for (const idx of empty) {
    cells[idx] = 2;
    const w = findWinLine(2);
    cells[idx] = 0;
    if (w) return idx;
  }
  // 2. Immediate block against Player 1
  for (const idx of empty) {
    cells[idx] = 1;
    const w = findWinLine(1);
    cells[idx] = 0;
    if (w) return idx;
  }

  // 3. Score every candidate cell by attack/defense line potential + center bias
  let bestScore = -1e9, bestMoves = [];
  const mid = (boardSize - 1) / 2;
  for (const idx of empty) {
    const r = Math.floor(idx / boardSize), c = idx % boardSize;
    let score = -(Math.abs(r - mid) + Math.abs(c - mid)) * 2;
    score += evalCellPotential(r, c, 2) * 1.15 + evalCellPotential(r, c, 1);
    if (score > bestScore) { bestScore = score; bestMoves = [idx]; }
    else if (Math.abs(score - bestScore) < 0.01) bestMoves.push(idx);
  }
  return bestMoves[Math.floor(Math.random() * bestMoves.length)];
}

function evalCellPotential(r, c, player) {
  const opp = player === 2 ? 1 : 2;
  const dirs = [[0,1],[1,0],[1,1],[1,-1]];
  let total = 0;
  for (const [dr, dc] of dirs) {
    let count = 1, openEnds = 0;
    for (const sign of [1, -1]) {
      for (let k = 1; k < winLen; k++) {
        const nr = r + dr * k * sign, nc = c + dc * k * sign;
        if (nr < 0 || nr >= boardSize || nc < 0 || nc >= boardSize) break;
        const v = cells[nr * boardSize + nc];
        if (v === player) count++;
        else if (v === 0) { openEnds++; break; }
        else break;
      }
    }
    if (count >= winLen - 1 && openEnds > 0) total += 600;
    else total += Math.pow(4, count) * (openEnds + 0.5);
  }
  return total;
}

// ===== GAME OVER & API SYNC =====
function finishMatch() {
  matchActive = false;
  roundLocked = true;
  beep(520, 880, 0.3, 'triangle');

  let winnerName = 'Draw';
  if (p1Wins > p2Wins) winnerName = p1Name;
  else if (p2Wins > p1Wins) winnerName = p2Name;

  document.getElementById('overSub').textContent = oppMode === '1p'
    ? (p1Wins === p2Wins ? `Match Draw! (${p1Wins} - ${p2Wins}, Draws: ${draws})` : `you won ${p1Wins} round${p1Wins === 1 ? '' : 's'} • Draw: ${draws}`)
    : (p1Wins === p2Wins ? `Match Draw! (${p1Wins} - ${p2Wins}, Draws: ${draws})` : `${winnerName} won ${Math.max(p1Wins, p2Wins)} round • Draw: ${draws}`);

  showScreen('screenOver');

  if (matchCode) {
    fetch(`/api/tictactoe/matches/${matchCode}/finish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        player1_wins: p1Wins, player2_wins: p2Wins, draws, total_rounds: totalRounds, winner_name: winnerName
      })
    }).catch(() => {});
  }
}

function shareScore() {
  beep(600, 840, 0.08);
  const text = `Play Tic Tac Toe (${boardSize}x${boardSize}): ${p1Name} won ${p1Wins} rounds vs ${p2Name} (${p2Wins})!`;
  if (navigator.share) {
    navigator.share({ title: 'Play Tic Tac Toe', text }).catch(() => {});
  } else {
    navigator.clipboard?.writeText(text).catch(() => {});
    const t = document.getElementById('toast');
    t.textContent = 'Score copied to clipboard!';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
  }
}
</script>
</body>
</html>
