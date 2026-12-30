<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Master Chess' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #0b0502;
    font-family: "Trebuchet MS", "Segoe UI", system-ui, sans-serif;
    color: #fff;
    display: flex; align-items: center; justify-content: center;
  }

  #stage {
    position: relative;
    width: min(100vw, 100vh * 0.78);
    height: 100vh; max-width: 100vw; overflow: hidden;
    background: url('/games/chess/assets/bg_menu.jpg') center/cover no-repeat;
    box-shadow: 0 0 50px rgba(0,0,0,0.85);
  }
  @media (orientation: portrait) {
    #stage { width: 100vw; height: 100vh; }
  }
  #stage.bg-mod  { background-image: url('/games/chess/assets/bg_mod_menu.jpg'); }
  #stage.bg-game { background-image: url('/games/chess/assets/bg_game.jpg'); }

  /* ===== TOP ICON BUTTONS ===== */
  .top-bar {
    position: absolute; top: 10px; left: 10px; right: 10px;
    display: flex; justify-content: space-between; align-items: center; z-index: 30;
    pointer-events: none;
  }
  .top-bar > * { pointer-events: auto; }
  .top-right { display: flex; gap: 8px; }
  .ico {
    width: clamp(38px, 6.2vh, 50px); height: clamp(38px, 6.2vh, 50px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-repeat: no-repeat; background-size: contain; background-position: center;
    transition: transform .1s;
  }
  .ico:active { transform: scale(0.9); }
  .ico-info     { background-image: url('/games/chess/assets/but_credits.png'); }
  .ico-exit     { background-image: url('/games/chess/assets/but_exit.png'); }
  .ico-settings { background-image: url('/games/chess/assets/but_settings.png'); }
  .ico-audio    { background-image: url('/games/chess/assets/audio_icon.png'); background-size: 200% 100%; background-position: 0% 0%; }
  .ico-audio.muted { background-position: 100% 0%; }

  /* ===== SMOOTH FADE+SCALE SCREEN TRANSITIONS ===== */
  .screen {
    position: absolute; inset: 0; display: flex;
    flex-direction: column; align-items: center; justify-content: center; z-index: 15;
    opacity: 0; transform: scale(0.96); pointer-events: none; visibility: hidden;
    transition: opacity 0.36s cubic-bezier(.22,.8,.36,1), transform 0.36s cubic-bezier(.22,.8,.36,1), visibility 0.36s;
  }
  .screen.active { opacity: 1; transform: scale(1); pointer-events: auto; visibility: visible; }

  /* Smooth Gliding Chess Piece Overlay */
  .flying-piece {
    position: fixed; z-index: 55; pointer-events: none;
    background-size: 200% 100%; background-position: 0% 50%; background-repeat: no-repeat;
    filter: drop-shadow(0 12px 14px rgba(0,0,0,0.65));
    transition: left 0.28s cubic-bezier(.22,.8,.36,1), top 0.28s cubic-bezier(.22,.8,.36,1), transform 0.28s ease;
  }

  /* Screen 1: Menu */
  #screenMenu { justify-content: flex-end; padding-bottom: 6vh; }
  .btn-play-chess {
    width: clamp(92px, 15vh, 128px); height: clamp(92px, 15vh, 128px);
    border: 0; background: url('/games/chess/assets/but_play.png') center/contain no-repeat;
    cursor: pointer; transition: transform .14s;
    filter: drop-shadow(0 10px 20px rgba(0,0,0,0.7));
  }
  .btn-play-chess:hover { transform: scale(1.06); }

  /* Screen 2: Choose Game Mode (Exact Screenshot 2) */
  #screenMode { gap: 22px; padding-top: 32px; }
  .mode-title {
    font-size: clamp(22px, 3.8vh, 34px); font-weight: 900; text-align: center;
    line-height: 1.15; letter-spacing: 1px; text-shadow: 0 3px 10px rgba(0,0,0,0.85);
    margin-bottom: 8px;
  }
  .mode-panel-btn {
    width: min(74%, 290px); aspect-ratio: 290 / 215;
    border: 0; background-color: transparent; background-size: contain; background-repeat: no-repeat;
    background-position: center; cursor: pointer; transition: transform .14s;
    filter: drop-shadow(0 10px 22px rgba(0,0,0,0.7));
  }
  .mode-panel-btn:hover { transform: scale(1.04); }
  .vs-man { background-image: url('/games/chess/assets/vs_man_panel.png'); }
  .vs-pc  { background-image: url('/games/chess/assets/vs_pc_panel.png'); }

  .diff-row {
    display: flex; justify-content: center; gap: 10px; margin-top: -12px;
  }
  .diff-btn {
    width: clamp(46px, 7.5vh, 60px); height: clamp(46px, 7.5vh, 60px);
    border: 0; padding: 0; cursor: pointer; background-color: transparent;
    background-size: 200% 100%; background-repeat: no-repeat; background-position: 100% 0%;
    transition: transform .12s;
  }
  .diff-btn.active { background-position: 0% 0%; transform: scale(1.08); }
  .diff-easy { background-image: url('/games/chess/assets/toggle_easy.png'); }
  .diff-med  { background-image: url('/games/chess/assets/toggle_medium.png'); }
  .diff-hard { background-image: url('/games/chess/assets/toggle_hard.png'); }

  /* ===== SCREEN 3: GAMEPLAY (EXACT SCREENSHOTS 3, 4, 5) ===== */
  #screenGame {
    justify-content: space-between; padding: 10px 3% 14px;
  }

  /* Top & Bottom Player Timer Panels (player_panel.png = 2 cols x 1 row) */
  .hud-row {
    width: 100%; display: flex; align-items: center; justify-content: space-between;
    z-index: 18;
  }
  .timer-panel {
    position: relative;
    width: min(56%, 260px); height: clamp(50px, 8.2vh, 68px);
    background-image: url('/games/chess/assets/player_panel.png');
    background-size: 200% 100%; background-position: 0% 0%; background-repeat: no-repeat;
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 18px 0 22%;
    transition: filter .2s;
  }
  .timer-panel.active {
    background-position: 100% 0%;
  }
  .timer-val {
    font-size: clamp(18px, 3vh, 25px); font-weight: 900; color: #fff;
    letter-spacing: 1px; text-shadow: 0 2px 5px rgba(0,0,0,0.85);
  }
  .king-marker { height: 66%; width: auto; object-fit: contain; }

  .score-box {
    width: min(36%, 155px); height: clamp(32px, 5vh, 42px);
    background: url('/games/chess/assets/score_panel.png') center/100% 100% no-repeat;
    display: flex; align-items: center; justify-content: flex-end;
    padding-right: 16px; font-size: clamp(14px, 2.2vh, 18px); font-weight: 900; color: #fff;
    text-shadow: 0 1px 4px rgba(0,0,0,0.8);
  }

  /* Wooden 8x8 Chessboard (grid_8.png has 9% shadow + 3.6% A-H/1-8 rim -> squares at 12.6% inset!) */
  .board-container {
    position: relative;
    width: min(108%, 84vh, 650px);
    aspect-ratio: 1 / 1;
    background: url('/games/chess/assets/grid_8.png') center/100% 100% no-repeat;
    flex-shrink: 0;
    margin: -4% 0;
  }
  .squares-grid {
    position: absolute;
    left: 12.65%; right: 12.65%; top: 12.65%; bottom: 12.65%;
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    grid-template-rows: repeat(8, 1fr);
  }
  .sq {
    position: relative; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
  }
  .sq-hl {
    position: absolute; inset: 0; pointer-events: none; z-index: 2;
    background-size: 100% 100%; background-repeat: no-repeat;
  }
  .sq-hl.move   { background-image: url('/games/chess/assets/highlight.png'); }
  .sq-hl.threat { background-image: url('/games/chess/assets/threat.png'); }
  .sq-hl.last   { background: rgba(250, 204, 21, 0.25); }

  /* 2-Frame Chess Piece Sprite (Left = normal, Right = glowing selected!) */
  .piece-spr {
    position: relative; z-index: 4;
    width: 112%; height: 132%;
    margin-top: -28%;
    background-size: 200% 100%;
    background-position: 0% 50%;
    background-repeat: no-repeat;
    pointer-events: none;
    transition: transform .14s ease;
  }
  .sq.selected .piece-spr {
    background-position: 100% 50%;
    transform: translateY(-6px) scale(1.06);
  }

  /* Status Banner (CHECK! / THINKING...) */
  #checkBanner {
    position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);
    padding: 12px 28px; z-index: 35; pointer-events: none;
    background: url('/games/chess/assets/message.png') center/100% 100% no-repeat, rgba(20,8,2,0.92);
    font-size: 24px; font-weight: 900; color: #fef08a; letter-spacing: 1px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.9);
    opacity: 0; transition: opacity .2s;
  }
  #checkBanner.show { opacity: 1; }

  /* ===== MODALS ===== */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(8, 3, 1, 0.78);
    z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.26s ease, visibility 0.26s;
  }
  .modal-bg.open { opacity: 1; pointer-events: auto; visibility: visible; }
  .chess-dialog {
    width: min(88vw, 390px); padding: 28px 22px; text-align: center;
    background: url('/games/chess/assets/msg_box.png') center/100% 100% no-repeat, rgba(26,12,4,0.96);
    border: 4px solid #d4a64a; border-radius: 10px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.85);
    transform: scale(0.92); transition: transform 0.26s cubic-bezier(.22,.8,.36,1);
  }
  .modal-bg.open .chess-dialog { transform: scale(1); }
  .dlg-title { font-size: 24px; font-weight: 900; color: #fef08a; margin: 0 0 12px; text-shadow: 0 2px 6px rgba(0,0,0,0.8); }
  .dlg-text  { font-size: 15px; font-weight: 800; color: #f1f5f9; margin: 0 0 18px; line-height: 1.5; }
  .dlg-btns  { display: flex; justify-content: center; gap: 18px; flex-wrap: wrap; }
  .dlg-btn {
    width: 62px; height: 62px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .dlg-btn:hover { transform: scale(1.08); }
  .promo-grid { display: flex; justify-content: center; gap: 12px; margin-top: 10px; }
  .promo-btn {
    width: 64px; height: 74px; border: 2px solid #d4a64a; border-radius: 10px;
    background: rgba(255,255,255,0.1); cursor: pointer; padding: 6px;
    display: flex; align-items: center; justify-content: center;
  }
  .promo-btn .piece-spr { width: 100%; height: 100%; margin-top: 0; }
  /* Settings Modal Mode Toggle */
  .mode-badge {
    display: inline-block; padding: 4px 12px; border-radius: 12px;
    background: rgba(250, 204, 21, 0.2); border: 1.5px solid #d4a64a;
    color: #fef08a; font-size: 12px; font-weight: 900; margin-bottom: 12px; cursor: pointer;
  }
</style>
</head>
<body>
<div id="stage">
  <!-- TOP BAR (Menu & Mode Screens) -->
  <div class="top-bar" id="menuTopBar">
    <div><button class="ico ico-info" id="btnInfo" title="Credits"></button></div>
    <div class="top-right">
      <button class="ico ico-audio" id="btnAudio" title="Sound"></button>
      <button class="ico ico-exit" id="btnModeExit" style="display:none;" title="Back"></button>
    </div>
  </div>

  <!-- SCREEN 1: TITLE MENU (EXACT SCREENSHOT 1) -->
  <div class="screen active" id="screenMenu">
    <button class="btn-play-chess" id="btnPlay" title="Play"></button>
  </div>

  <!-- SCREEN 2: CHOOSE GAME MODE (EXACT SCREENSHOT 2) -->
  <div class="screen" id="screenMode">
    <div class="mode-title">CHOOSE<br>GAME MODE</div>
    <button class="mode-panel-btn vs-man" onclick="startChess('vs_man')" title="2 Players"></button>
    <button class="mode-panel-btn vs-pc" onclick="startChess('vs_cpu')" title="Play vs CPU"></button>
    <div class="diff-row">
      <button class="diff-btn diff-easy" data-diff="easy" onclick="setDiff('easy')" title="Easy"></button>
      <button class="diff-btn diff-med active" data-diff="medium" onclick="setDiff('medium')" title="Medium"></button>
      <button class="diff-btn diff-hard" data-diff="hard" onclick="setDiff('hard')" title="Hard"></button>
    </div>
  </div>

  <!-- SCREEN 3: GAMEPLAY BOARD (EXACT SCREENSHOTS 3, 4, 5) -->
  <div class="screen" id="screenGame">
    <!-- Top Row: Black Timer + Settings -->
    <div class="hud-row">
      <div class="timer-panel" id="panelBlack">
        <span class="timer-val" id="timeBlack">00:00</span>
        <img class="king-marker" src="/games/chess/assets/black_king_marker.png" alt="Black">
      </div>
      <button class="ico ico-settings" id="btnSettings" title="Settings"></button>
    </div>

    <!-- Center Wooden 8x8 Board -->
    <div class="board-container">
      <div class="squares-grid" id="chessGrid"></div>
      <div id="checkBanner">CHECK!</div>
    </div>

    <!-- Bottom Row: Score + White Timer -->
    <div class="hud-row">
      <div class="score-box" id="scoreBox">5000</div>
      <div class="timer-panel active" id="panelWhite">
        <span class="timer-val" id="timeWhite">00:00</span>
        <img class="king-marker" src="/games/chess/assets/white_king_marker.png" alt="White">
      </div>
    </div>
  </div>
</div>

<!-- SETTINGS MODAL -->
<div class="modal-bg" id="settingsModal">
  <div class="chess-dialog">
    <div class="dlg-title">SETTINGS</div>
    <div class="mode-badge" id="settingsModeToggle" onclick="toggleGameModeInSettings()">MODE: VS COMPUTER (TAP TO SWITCH)</div>
    <div class="dlg-text">Restart or Return to Menu</div>
    <div class="dlg-btns">
      <button class="dlg-btn" style="background-image:url('/games/chess/assets/but_restart.png');" onclick="closeModal('settingsModal'); startChess(gameMode);" title="Restart"></button>
      <button class="dlg-btn" style="background-image:url('/games/chess/assets/but_home.png');" onclick="closeModal('settingsModal'); goMenu();" title="Home"></button>
      <button class="dlg-btn" style="background-image:url('/games/chess/assets/but_exit.png');" onclick="closeModal('settingsModal');" title="Resume"></button>
    </div>
  </div>
</div>

<!-- PAWN PROMOTION MODAL -->
<div class="modal-bg" id="promoModal">
  <div class="chess-dialog">
    <div class="dlg-title">PROMOTE PAWN</div>
    <div class="promo-grid" id="promoGrid"></div>
  </div>
</div>

<!-- GAME OVER MODAL -->
<div class="modal-bg" id="endModal">
  <div class="chess-dialog">
    <div class="dlg-title" id="endTitle">CHECKMATE!</div>
    <div class="dlg-text" id="endBody">WHITE WINS</div>
    <div class="dlg-btns">
      <button class="dlg-btn" style="background-image:url('/games/chess/assets/but_restart.png');" onclick="closeModal('endModal'); startChess(gameMode);" title="Play Again"></button>
      <button class="dlg-btn" style="background-image:url('/games/chess/assets/but_home.png');" onclick="closeModal('endModal'); goMenu();" title="Home"></button>
    </div>
  </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const LIVE_PLAYERS = @json($livePlayers ?? []);

const PIECE_IMG = {
  wK: '/games/chess/assets/white_king.png',   wQ: '/games/chess/assets/white_queen.png',
  wR: '/games/chess/assets/white_rook.png',   wB: '/games/chess/assets/white_bishop.png',
  wN: '/games/chess/assets/white_knight.png', wP: '/games/chess/assets/white_pawn.png',
  bK: '/games/chess/assets/black_king.png',   bQ: '/games/chess/assets/black_queen.png',
  bR: '/games/chess/assets/black_rook.png',   bB: '/games/chess/assets/black_bishop.png',
  bN: '/games/chess/assets/black_knight.png', bP: '/games/chess/assets/black_pawn.png',
};
const PIECE_VAL = { P: 100, N: 320, B: 330, R: 500, Q: 900, K: 20000 };

// ===== WEB AUDIO =====
let audioCtx = null, soundOn = true;
function ensureAudio() { if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
function playMoveSfx(capture = false) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime, o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = capture ? 'sawtooth' : 'triangle';
  o.frequency.setValueAtTime(capture ? 260 : 420, t);
  o.frequency.exponentialRampToValueAtTime(110, t + 0.06);
  g.gain.setValueAtTime(0.22, t); g.gain.exponentialRampToValueAtTime(0.001, t + 0.07);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + 0.08);
}

// ===== CHESS ENGINE STATE =====
let gameMode = 'vs_cpu', difficulty = '{{ $gameConfig->default_difficulty ?? "medium" }}';
let board = [], turn = 'w', selected = null, legalMoves = [], lastMove = null;
let castling = { wK: true, wQ: true, bK: true, bQ: true };
let enPassant = null; // { r, c }
let whiteSec = 0, blackSec = 0, score = 5000, totalMoves = 0;
let timerId = null, gameOver = false, aiThinking = false, matchCode = null;

function setDiff(d) {
  difficulty = d;
  document.querySelectorAll('.diff-btn').forEach(b => b.classList.toggle('active', b.dataset.diff === d));
}
setDiff(difficulty);

function showScreen(id) {
  const st = document.getElementById('stage');
  ['screenMenu','screenMode','screenGame'].forEach(s => document.getElementById(s).classList.toggle('active', s === id));
  st.classList.toggle('bg-mod', id === 'screenMode');
  st.classList.toggle('bg-game', id === 'screenGame');
  document.getElementById('menuTopBar').style.display = id === 'screenGame' ? 'none' : 'flex';
  document.getElementById('btnInfo').style.display = id === 'screenMenu' ? 'block' : 'none';
  document.getElementById('btnModeExit').style.display = id === 'screenMode' ? 'block' : 'none';
}
function goMenu() { clearInterval(timerId); aiThinking = false; showScreen('screenMenu'); }
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.getElementById('btnPlay').onclick = () => { ensureAudio(); playMoveSfx(false); showScreen('screenMode'); };
document.getElementById('btnModeExit').onclick = () => showScreen('screenMenu');
document.getElementById('btnSettings').onclick = () => openModal('settingsModal');
document.getElementById('btnAudio').onclick = function() { soundOn = !soundOn; this.classList.toggle('muted', !soundOn); };
document.getElementById('btnInfo').onclick = () => {
  document.getElementById('endTitle').textContent = 'MASTER CHESS';
  document.getElementById('endBody').textContent = 'Play 2 Players or Challenge the 3-Level AI.\nFull FIDE Chess Rules!';
  openModal('endModal');
};

function fmtTime(sec) {
  const m = String(Math.floor(sec / 60)).padStart(2, '0');
  const s = String(sec % 60).padStart(2, '0');
  return `${m}:${s}`;
}

function initBoard() {
  board = [
    ['bR','bN','bB','bQ','bK','bB','bN','bR'],
    ['bP','bP','bP','bP','bP','bP','bP','bP'],
    [null,null,null,null,null,null,null,null],
    [null,null,null,null,null,null,null,null],
    [null,null,null,null,null,null,null,null],
    [null,null,null,null,null,null,null,null],
    ['wP','wP','wP','wP','wP','wP','wP','wP'],
    ['wR','wN','wB','wQ','wK','wB','wN','wR'],
  ];
  turn = 'w'; selected = null; legalMoves = []; lastMove = null;
  castling = { wK: true, wQ: true, bK: true, bQ: true };
  enPassant = null; whiteSec = 0; blackSec = 0; score = 5000; totalMoves = 0;
  gameOver = false; aiThinking = false;
}

function updateModeBadge() {
  const el = document.getElementById('settingsModeToggle');
  if (el) el.textContent = gameMode === 'vs_cpu' ? `MODE: VS COMPUTER (${difficulty.toUpperCase()}) • TAP TO SWITCH` : 'MODE: 2 PLAYERS LOCAL • TAP TO SWITCH';
}
function toggleGameModeInSettings() {
  gameMode = gameMode === 'vs_cpu' ? 'vs_man' : 'vs_cpu';
  updateModeBadge();
  if (gameMode === 'vs_cpu' && turn === 'b' && !gameOver && !aiThinking) {
    closeModal('settingsModal');
    aiThinking = true;
    setTimeout(runCpuMove, 350);
  }
}

async function startChess(mode) {
  gameMode = mode || 'vs_cpu';
  initBoard();
  updateModeBadge();
  showScreen('screenGame');
  renderBoard();
  updateTimersUI();

  clearInterval(timerId);
  timerId = setInterval(() => {
    if (gameOver) return;
    if (turn === 'w') { whiteSec++; score = Math.max(100, score - 2); }
    else { blackSec++; }
    updateTimersUI();
  }, 1000);

  try {
    const res = await fetch('/api/chess/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        mode: gameMode, difficulty,
        white_name: LIVE_PLAYERS[0]?.name || 'White',
        black_name: gameMode === 'vs_cpu' ? `CPU (${difficulty})` : (LIVE_PLAYERS[1]?.name || 'Black')
      })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function updateTimersUI() {
  document.getElementById('timeWhite').textContent = fmtTime(whiteSec);
  document.getElementById('timeBlack').textContent = fmtTime(blackSec);
  document.getElementById('scoreBox').textContent = score;
  document.getElementById('panelWhite').classList.toggle('active', turn === 'w');
  document.getElementById('panelBlack').classList.toggle('active', turn === 'b');
}

// ===== CHESS MOVE GENERATOR & VALIDATION =====
const inBounds = (r, c) => r >= 0 && r < 8 && c >= 0 && c < 8;
const cloneBoard = b => b.map(row => row.slice());

function pseudoMovesFor(b, r, c, cast, ep) {
  const p = b[r][c]; if (!p) return [];
  const col = p[0], type = p[1], opp = col === 'w' ? 'b' : 'w';
  const moves = [];

  if (type === 'P') {
    const dir = col === 'w' ? -1 : 1, startRow = col === 'w' ? 6 : 1;
    if (inBounds(r + dir, c) && !b[r + dir][c]) {
      moves.push({ fr: r, fc: c, tr: r + dir, tc: c });
      if (r === startRow && !b[r + 2 * dir][c]) moves.push({ fr: r, fc: c, tr: r + 2 * dir, tc: c, dbl: true });
    }
    for (const dc of [-1, 1]) {
      const nr = r + dir, nc = c + dc;
      if (inBounds(nr, nc)) {
        if (b[nr][nc] && b[nr][nc][0] === opp) moves.push({ fr: r, fc: c, tr: nr, tc: nc, cap: true });
        else if (ep && ep.r === nr && ep.c === nc) moves.push({ fr: r, fc: c, tr: nr, tc: nc, cap: true, ep: true });
      }
    }
  } else if (type === 'N') {
    for (const [dr, dc] of [[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]]) {
      const nr = r + dr, nc = c + dc;
      if (inBounds(nr, nc) && (!b[nr][nc] || b[nr][nc][0] === opp)) moves.push({ fr: r, fc: c, tr: nr, tc: nc, cap: !!b[nr][nc] });
    }
  } else if (type === 'K') {
    for (let dr = -1; dr <= 1; dr++) for (let dc = -1; dc <= 1; dc++) {
      if (!dr && !dc) continue;
      const nr = r + dr, nc = c + dc;
      if (inBounds(nr, nc) && (!b[nr][nc] || b[nr][nc][0] === opp)) moves.push({ fr: r, fc: c, tr: nr, tc: nc, cap: !!b[nr][nc] });
    }
    // Castling
    if (col === 'w' && r === 7 && c === 4) {
      if (cast.wK && !b[7][5] && !b[7][6] && b[7][7] === 'wR') moves.push({ fr: 7, fc: 4, tr: 7, tc: 6, castle: 'K' });
      if (cast.wQ && !b[7][3] && !b[7][2] && !b[7][1] && b[7][0] === 'wR') moves.push({ fr: 7, fc: 4, tr: 7, tc: 2, castle: 'Q' });
    }
    if (col === 'b' && r === 0 && c === 4) {
      if (cast.bK && !b[0][5] && !b[0][6] && b[0][7] === 'bR') moves.push({ fr: 0, fc: 4, tr: 0, tc: 6, castle: 'K' });
      if (cast.bQ && !b[0][3] && !b[0][2] && !b[0][1] && b[0][0] === 'bR') moves.push({ fr: 0, fc: 4, tr: 0, tc: 2, castle: 'Q' });
    }
  } else {
    const dirs = [];
    if (type === 'B' || type === 'Q') dirs.push([-1,-1],[-1,1],[1,-1],[1,1]);
    if (type === 'R' || type === 'Q') dirs.push([-1,0],[1,0],[0,-1],[0,1]);
    for (const [dr, dc] of dirs) {
      let nr = r + dr, nc = c + dc;
      while (inBounds(nr, nc)) {
        if (!b[nr][nc]) moves.push({ fr: r, fc: c, tr: nr, tc: nc });
        else { if (b[nr][nc][0] === opp) moves.push({ fr: r, fc: c, tr: nr, tc: nc, cap: true }); break; }
        nr += dr; nc += dc;
      }
    }
  }
  return moves;
}

function isSquareAttacked(b, tr, tc, byColor) {
  for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) {
    const p = b[r][c];
    if (!p || p[0] !== byColor) continue;
    const t = p[1];
    if (t === 'P') {
      const d = byColor === 'w' ? -1 : 1;
      if (r + d === tr && (c - 1 === tc || c + 1 === tc)) return true;
    } else {
      const pm = pseudoMovesFor(b, r, c, { wK:false,wQ:false,bK:false,bQ:false }, null);
      if (pm.some(m => m.tr === tr && m.tc === tc)) return true;
    }
  }
  return false;
}

function isInCheck(b, col) {
  const opp = col === 'w' ? 'b' : 'w';
  for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) {
    if (b[r][c] === col + 'K') return isSquareAttacked(b, r, c, opp);
  }
  return false;
}

function applyMoveOn(b, m, promo = 'Q') {
  const nb = cloneBoard(b);
  const p = nb[m.fr][m.fc];
  nb[m.fr][m.fc] = null;
  if (m.ep) nb[m.fr][m.tc] = null;
  if (m.castle === 'K') { nb[m.tr][5] = nb[m.tr][7]; nb[m.tr][7] = null; }
  if (m.castle === 'Q') { nb[m.tr][3] = nb[m.tr][0]; nb[m.tr][0] = null; }
  nb[m.tr][m.tc] = (p[1] === 'P' && (m.tr === 0 || m.tr === 7)) ? (p[0] + promo) : p;
  return nb;
}

function getAllLegalMoves(b, col, cast, ep) {
  const opp = col === 'w' ? 'b' : 'w';
  const out = [];
  for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) {
    if (!b[r][c] || b[r][c][0] !== col) continue;
    for (const m of pseudoMovesFor(b, r, c, cast, ep)) {
      if (m.castle) {
        if (isInCheck(b, col)) continue;
        const midC = m.castle === 'K' ? 5 : 3;
        if (isSquareAttacked(b, m.fr, midC, opp)) continue;
      }
      const nb = applyMoveOn(b, m);
      if (!isInCheck(nb, col)) out.push(m);
    }
  }
  return out;
}

// ===== INTERACTION =====
function onSquareClick(r, c) {
  if (gameOver || aiThinking) return;
  if (gameMode === 'vs_cpu' && turn === 'b') return;

  const mv = legalMoves.find(m => m.tr === r && m.tc === c);
  if (mv) {
    const p = board[mv.fr][mv.fc];
    if (p[1] === 'P' && (mv.tr === 0 || mv.tr === 7)) {
      openPromotion(mv, p[0]);
    } else {
      commitMove(mv, 'Q');
    }
    return;
  }

  const piece = board[r][c];
  if (piece && piece[0] === turn) {
    selected = { r, c };
    legalMoves = getAllLegalMoves(board, turn, castling, enPassant).filter(m => m.fr === r && m.fc === c);
    renderBoard();
  } else {
    selected = null; legalMoves = [];
    renderBoard();
  }
}

function openPromotion(mv, col) {
  const grid = document.getElementById('promoGrid'); grid.innerHTML = '';
  for (const t of ['Q','R','B','N']) {
    const btn = document.createElement('button');
    btn.className = 'promo-btn';
    btn.innerHTML = `<div class="piece-spr" style="background-image:url('${PIECE_IMG[col + t]}');"></div>`;
    btn.onclick = () => { closeModal('promoModal'); commitMove(mv, t); };
    grid.appendChild(btn);
  }
  openModal('promoModal');
}

function animatePieceGlide(mv, pieceCode, onDone) {
  const grid = document.getElementById('chessGrid');
  const fromSq = grid.children[mv.fr * 8 + mv.fc];
  const toSq = grid.children[mv.tr * 8 + mv.tc];
  if (!fromSq || !toSq) { onDone(); return; }

  const fromSpr = fromSq.querySelector('.piece-spr');
  const sr = (fromSpr || fromSq).getBoundingClientRect();
  const tr = toSq.getBoundingClientRect();
  if (fromSpr) fromSpr.style.visibility = 'hidden';

  const fly = document.createElement('div');
  fly.className = 'flying-piece';
  fly.style.backgroundImage = `url('${PIECE_IMG[pieceCode]}')`;
  fly.style.width = sr.width + 'px';
  fly.style.height = sr.height + 'px';
  fly.style.left = sr.left + 'px';
  fly.style.top = sr.top + 'px';
  fly.style.transform = 'scale(1.1) translateY(-6px)';
  document.body.appendChild(fly);

  const destLeft = tr.left + (tr.width - sr.width) * 0.5;
  const destTop = tr.top + (tr.height - sr.height) * 0.5 - tr.height * 0.14;

  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      fly.style.left = destLeft + 'px';
      fly.style.top = destTop + 'px';
      fly.style.transform = 'scale(1) translateY(0)';
    });
  });

  setTimeout(() => { fly.remove(); onDone(); }, 290);
}

function commitMove(mv, promo = 'Q') {
  const p = board[mv.fr][mv.fc];
  const captured = board[mv.tr][mv.tc] || (mv.ep ? true : false);
  selected = null; legalMoves = [];
  aiThinking = true;

  animatePieceGlide(mv, p, () => {
    board = applyMoveOn(board, mv, promo);

    if (p === 'wK') { castling.wK = false; castling.wQ = false; }
    if (p === 'bK') { castling.bK = false; castling.bQ = false; }
    if (mv.fr === 7 && mv.fc === 7) castling.wK = false;
    if (mv.fr === 7 && mv.fc === 0) castling.wQ = false;
    if (mv.fr === 0 && mv.fc === 7) castling.bK = false;
    if (mv.fr === 0 && mv.fc === 0) castling.bQ = false;
    enPassant = mv.dbl ? { r: (mv.fr + mv.tr) / 2, c: mv.fc } : null;

    lastMove = mv; totalMoves++;
    playMoveSfx(!!captured);

    turn = turn === 'w' ? 'b' : 'w';
    aiThinking = false;
    renderBoard();
    updateTimersUI();

    const nextLegal = getAllLegalMoves(board, turn, castling, enPassant);
    const inChk = isInCheck(board, turn);

    if (nextLegal.length === 0) {
      gameOver = true;
      clearInterval(timerId);
      const winner = inChk ? (turn === 'w' ? 'black' : 'white') : 'draw';
      const reason = inChk ? 'checkmate' : 'stalemate';
      document.getElementById('endTitle').textContent = inChk ? 'CHECKMATE!' : 'STALEMATE!';
      document.getElementById('endBody').textContent = inChk ? `${winner.toUpperCase()} WINS! (Score: ${score})` : 'Match Drawn!';
      openModal('endModal');
      if (matchCode) {
        fetch(`/api/chess/matches/${matchCode}/finish`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
          body: JSON.stringify({ winner_side: winner, end_reason: reason, total_moves: totalMoves, white_seconds: whiteSec, black_seconds: blackSec, score })
        }).catch(() => {});
      }
      return;
    }

    if (inChk) flashBanner('CHECK!');

    if (gameMode === 'vs_cpu' && turn === 'b') {
      aiThinking = true;
      setTimeout(runCpuMove, 360);
    }
  });
}

function flashBanner(txt) {
  const b = document.getElementById('checkBanner');
  b.textContent = txt; b.classList.add('show');
  clearTimeout(flashBanner._t);
  flashBanner._t = setTimeout(() => b.classList.remove('show'), 1100);
}

// ===== 3-LEVEL MINIMAX ALPHA-BETA CHESS AI =====
function evaluateBoard(b) {
  let s = 0;
  for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) {
    const p = b[r][c]; if (!p) continue;
    const centerBonus = (r >= 2 && r <= 5 && c >= 2 && c <= 5) ? 14 : 0;
    const val = (PIECE_VAL[p[1]] || 0) + centerBonus;
    s += p[0] === 'b' ? val : -val;
  }
  return s;
}

function minimax(b, depth, alpha, beta, maximizing) {
  const col = maximizing ? 'b' : 'w';
  const moves = getAllLegalMoves(b, col, { wK:false,wQ:false,bK:false,bQ:false }, null);
  if (depth === 0 || moves.length === 0) {
    if (moves.length === 0 && isInCheck(b, col)) return maximizing ? -99999 : 99999;
    return evaluateBoard(b);
  }
  moves.sort((a, z) => (z.cap ? 1 : 0) - (a.cap ? 1 : 0));
  if (maximizing) {
    let best = -Infinity;
    for (const m of moves) {
      const val = minimax(applyMoveOn(b, m), depth - 1, alpha, beta, false);
      if (val > best) best = val;
      if (best > alpha) alpha = best;
      if (beta <= alpha) break;
    }
    return best;
  } else {
    let best = Infinity;
    for (const m of moves) {
      const val = minimax(applyMoveOn(b, m), depth - 1, alpha, beta, true);
      if (val < best) best = val;
      if (best < beta) beta = best;
      if (beta <= alpha) break;
    }
    return best;
  }
}

function runCpuMove() {
  if (gameOver || turn !== 'b') { aiThinking = false; return; }
  try {
    const moves = getAllLegalMoves(board, 'b', castling, enPassant);
    if (!moves.length) { aiThinking = false; return; }
    // Fast, responsive 3-level AI (never blocks or hangs)
    const depth = difficulty === 'hard' ? 2 : (difficulty === 'medium' ? 1 : 0);
    let bestVal = -Infinity, bestMoves = [];
    for (const m of moves) {
      const nb = applyMoveOn(board, m);
      const val = (depth === 0 ? evaluateBoard(nb) : minimax(nb, depth, -Infinity, Infinity, false))
        + (difficulty === 'easy' ? (Math.random() * 140 - 70) : (Math.random() * 10));
      if (val > bestVal) { bestVal = val; bestMoves = [m]; }
      else if (Math.abs(val - bestVal) < 2) bestMoves.push(m);
    }
    const chosen = bestMoves.length ? bestMoves[Math.floor(Math.random() * bestMoves.length)] : moves[0];
    aiThinking = false;
    commitMove(chosen, 'Q');
  } catch (err) {
    const fallback = getAllLegalMoves(board, 'b', castling, enPassant);
    aiThinking = false;
    if (fallback.length) commitMove(fallback[0], 'Q');
  }
}

function renderBoard() {
  const grid = document.getElementById('chessGrid');
  grid.innerHTML = '';
  const kingInCheck = isInCheck(board, turn);

  for (let r = 0; r < 8; r++) {
    for (let c = 0; c < 8; c++) {
      const sq = document.createElement('div');
      sq.className = 'sq' + (selected && selected.r === r && selected.c === c ? ' selected' : '');
      sq.onclick = () => onSquareClick(r, c);

      if (lastMove && ((lastMove.fr === r && lastMove.fc === c) || (lastMove.tr === r && lastMove.tc === c))) {
        const lh = document.createElement('div'); lh.className = 'sq-hl last'; sq.appendChild(lh);
      }

      const lm = legalMoves.find(m => m.tr === r && m.tc === c);
      if (lm) {
        const hl = document.createElement('div');
        hl.className = 'sq-hl ' + (lm.cap ? 'threat' : 'move');
        sq.appendChild(hl);
      }

      const piece = board[r][c];
      if (piece) {
        if (kingInCheck && piece === turn + 'K') {
          const ch = document.createElement('div'); ch.className = 'sq-hl threat'; sq.appendChild(ch);
        }
        const spr = document.createElement('div');
        spr.className = 'piece-spr';
        spr.style.backgroundImage = `url('${PIECE_IMG[piece]}')`;
        sq.appendChild(spr);
      }
      grid.appendChild(sq);
    }
  }
}
</script>
</body>
</html>
