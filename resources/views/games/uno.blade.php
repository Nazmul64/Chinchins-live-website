<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? '4 Colors (UNO)' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #041d38;
    font-family: "Trebuchet MS", "Segoe UI", system-ui, sans-serif;
    color: #fff;
  }
  #app {
    position: relative; width: 100vw; height: 100vh; overflow: hidden;
    background: url('/games/uno/assets/bg_menu.jpg') center/cover no-repeat;
  }
  #app.mode-select { background-image: url('/games/uno/assets/bg_select_players.jpg'); }
  #app.mode-game   { background-image: url('/games/uno/assets/bg_game.jpg'); }

  /* ===== TOP BAR BUTTONS (EXACT ORIGINAL SPRITES) ===== */
  .top-left, .top-right {
    position: absolute; top: 12px; z-index: 30; display: flex; gap: 10px; align-items: center;
  }
  .top-left  { left: 12px; }
  .top-right { right: 12px; }

  .spr-btn {
    width: 52px; height: 52px; border: 0; padding: 0; cursor: pointer;
    background-color: transparent; background-repeat: no-repeat;
    transition: transform .1s ease;
  }
  .spr-btn:active { transform: scale(0.9); }
  .btn-info { background-image: url('/games/uno/assets/but_info.png'); background-size: contain; background-position: center; }
  .btn-exit { background-image: url('/games/uno/assets/but_exit.png'); background-size: contain; background-position: center; }
  .btn-full {
    background-image: url('/games/uno/assets/but_fullscreen.png');
    background-size: 200% 100%; background-position: 0% 0%;
  }
  .btn-full.active { background-position: 100% 0%; }
  .btn-audio {
    background-image: url('/games/uno/assets/audio_icon.png');
    background-size: 200% 100%; background-position: 0% 0%;
  }
  .btn-audio.muted { background-position: 100% 0%; }

  /* ===== SMOOTH SCREEN TRANSITIONS ===== */
  .screen {
    position: absolute; inset: 0; display: flex;
    align-items: center; justify-content: center; flex-direction: column;
    opacity: 0; transform: scale(0.96); pointer-events: none; visibility: hidden;
    transition: opacity 0.35s cubic-bezier(.22,.8,.36,1), transform 0.35s cubic-bezier(.22,.8,.36,1), visibility 0.35s;
  }
  .screen.active { opacity: 1; transform: scale(1); pointer-events: auto; visibility: visible; }

  #screenMenu .play-wrap {
    margin-top: min(36vh, 250px);
  }
  .btn-play-main {
    width: 112px; height: 112px; border: 0; cursor: pointer;
    background: url('/games/uno/assets/but_play.png') center/contain no-repeat;
    transition: transform .14s ease;
  }
  .btn-play-main:hover { transform: scale(1.06); }
  .btn-play-main:active { transform: scale(0.93); }

  /* ===== SCREEN 2: SELECT PLAYERS (EXACT SCREENSHOT 2) ===== */
  .select-title {
    font-size: clamp(22px, 3.2vw, 34px); font-weight: 900; letter-spacing: 1px;
    text-transform: uppercase; color: #fff; text-shadow: 0 3px 10px rgba(0,0,0,0.7);
    margin-bottom: 42px; text-align: center;
  }
  .player-diamonds {
    display: flex; gap: clamp(26px, 7vw, 110px); align-items: center; justify-content: center;
  }
  .btn-p-diamond {
    width: clamp(110px, 16vw, 175px); height: clamp(110px, 16vw, 175px);
    border: 0; background-color: transparent; background-size: contain; background-repeat: no-repeat;
    background-position: center; cursor: pointer; transition: transform .15s ease;
    filter: drop-shadow(0 10px 22px rgba(0,0,0,0.55));
  }
  .btn-p-diamond:hover { transform: scale(1.08); }
  .btn-p-diamond:active { transform: scale(0.94); }
  .btn-p2 { background-image: url('/games/uno/assets/but_p2.png'); }
  .btn-p3 { background-image: url('/games/uno/assets/but_p3.png'); }
  .btn-p4 { background-image: url('/games/uno/assets/but_p4.png'); }

  #screenGame {
    display: block; position: absolute; inset: 0;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.38s ease, visibility 0.38s;
  }
  #screenGame.active { opacity: 1; pointer-events: auto; visibility: visible; }

  /* Card Sprite Component (Fully Responsive with vh/vw clamp) */
  .uno-card {
    --cw: clamp(58px, min(11.5vw, 13.5vh), 106px);
    --ch: calc(var(--cw) * 1.551);
    width: var(--cw); height: var(--ch);
    background-image: url('/games/uno/assets/cards.png');
    background-size: calc(var(--cw) * 13) calc(var(--ch) * 5);
    background-repeat: no-repeat;
    border-radius: clamp(6px, 0.9vw, 10px);
    filter: drop-shadow(0 5px 10px rgba(0,0,0,0.45));
    position: relative; flex-shrink: 0;
    transition: transform .18s ease, filter .18s ease;
  }
  .uno-card.playable {
    cursor: pointer;
    filter: drop-shadow(0 0 12px rgba(255,255,255,0.88));
  }
  .uno-card.playable:hover {
    transform: translateY(-20px) scale(1.06);
    z-index: 40 !important;
  }
  .uno-card.dimmed {
    filter: brightness(0.68) drop-shadow(0 4px 8px rgba(0,0,0,0.4));
  }

  /* Flying card animation when AI or Player plays */
  .flying-card {
    position: fixed; z-index: 58; pointer-events: none;
    transition: left 0.36s cubic-bezier(.22,.8,.36,1), top 0.36s cubic-bezier(.22,.8,.36,1), transform 0.36s ease;
  }

  /* Center Board (Draw Pile + Discard Pile + Active Color + UNO '1' Button) */
  .center-zone {
    position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);
    display: flex; align-items: center; gap: clamp(8px, 1.8vw, 18px); z-index: 10;
  }
  .pile-frame {
    position: relative; display: flex; align-items: center; gap: clamp(6px, 1vw, 12px);
    padding: clamp(5px, 0.8vw, 10px); border-radius: 16px;
    border: 2.5px solid rgba(125, 211, 252, 0.72);
    background: rgba(14, 116, 144, 0.22);
    box-shadow: 0 0 26px rgba(56, 189, 248, 0.3);
  }
  .draw-pile-wrap { position: relative; cursor: pointer; }
  .draw-pile-wrap:hover .uno-card { transform: scale(1.03); }
  .discard-pile-wrap { position: relative; }

  .side-indicators {
    display: flex; flex-direction: column; align-items: center; gap: clamp(8px, 1.4vh, 14px);
  }
  .color-diamond {
    width: clamp(42px, min(7vw, 8vh), 66px); height: clamp(42px, min(7vw, 8vh), 65px);
    background-image: url('/games/uno/assets/colors.png');
    background-size: 400% 100%; background-repeat: no-repeat;
    filter: drop-shadow(0 5px 10px rgba(0,0,0,0.45));
    transition: transform .2s ease;
  }
  .btn-uno-call {
    width: clamp(44px, min(7.2vw, 8.2vh), 66px); height: clamp(44px, min(7.2vw, 8.2vh), 66px);
    border: 0; padding: 0; cursor: pointer;
    background: url('/games/uno/assets/but_uno.png') center/contain no-repeat;
    filter: drop-shadow(0 5px 10px rgba(0,0,0,0.5));
    transition: transform .15s ease;
  }
  .btn-uno-call.pulse { animation: unoPulse 0.65s ease-in-out infinite; }
  @keyframes unoPulse {
    0%,100% { transform: scale(1); filter: drop-shadow(0 0 8px #facc15); }
    50% { transform: scale(1.18); filter: drop-shadow(0 0 20px #facc15); }
  }

  .dir-badge {
    position: absolute; top: -26px; left: 50%; transform: translateX(-50%);
    font-size: clamp(10px, 1.2vw, 12px); font-weight: 800; color: rgba(255,255,255,0.75);
    letter-spacing: 1px; white-space: nowrap;
  }

  /* ===== ANIMATED POINTING HAND (ONLY ON DRAW DECK WHEN NO PLAYABLE CARD!) ===== */
  .hint-finger {
    position: fixed;
    width: clamp(54px, min(8vw, 10vh), 82px);
    height: clamp(74px, min(11vw, 13.7vh), 112px);
    background-image: url('/games/uno/assets/finger.png');
    background-size: 500% 200%; background-repeat: no-repeat;
    pointer-events: none; z-index: 60; display: none;
    filter: drop-shadow(0 6px 10px rgba(0,0,0,0.55));
  }
  .hint-finger.show { display: block; }

  /* ===== PLAYER HANDS & LABELS ===== */
  .player-bar {
    display: flex; align-items: center; justify-content: space-between;
    width: min(390px, 72vw); padding-bottom: 4px;
    border-bottom: 2px solid rgba(255,255,255,0.28);
    font-size: clamp(12px, 1.6vw, 16px); font-weight: 900; letter-spacing: 0.6px;
    color: rgba(255,255,255,0.38); transition: color .2s, border-color .2s;
  }
  .player-bar.active { color: #fff; border-bottom-color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.5); }
  .score-box { display: flex; align-items: center; gap: 5px; }
  .score-box img { width: clamp(15px, 1.8vw, 20px); height: clamp(15px, 1.8vw, 20px); }

  /* Bottom: PLAYER 1 */
  .seat-bottom {
    position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%);
    display: flex; flex-direction: column; align-items: center; gap: clamp(4px, 0.8vh, 8px); z-index: 15;
    width: 96vw; pointer-events: none;
  }
  .seat-bottom > * { pointer-events: auto; }
  .hand-row {
    display: flex; align-items: flex-end; justify-content: center;
    padding: 16px 12px 0; max-width: 96vw;
  }

  /* Top: OPPONENT TOP */
  .seat-top {
    position: absolute; top: -16px; left: 50%; transform: translateX(-50%);
    display: flex; flex-direction: column-reverse; align-items: center; gap: clamp(4px, 0.8vh, 8px); z-index: 12;
    max-width: 92vw;
  }
  .seat-top .hand-row { padding: 0 12px; }
  .seat-top .uno-card {
    --cw: clamp(46px, min(8.2vw, 10.5vh), 78px);
    --ch: calc(var(--cw) * 1.551);
    transform: rotate(180deg);
  }

  /* Left & Right Seats (3P / 4P) */
  .seat-left, .seat-right {
    position: absolute; top: 50%; transform: translateY(-50%);
    display: none; flex-direction: column; align-items: center; gap: 6px; z-index: 12;
  }
  .seat-left  { left: clamp(4px, 1vw, 12px); }
  .seat-right { right: clamp(4px, 1vw, 12px); }
  .seat-left.show, .seat-right.show { display: flex; }
  .side-hand { display: flex; flex-direction: column; align-items: center; }
  .side-hand .uno-card {
    --cw: clamp(36px, min(5.5vw, 7.5vh), 56px);
    --ch: calc(var(--cw) * 1.551);
    margin-top: calc(var(--ch) * -0.62);
  }
  .side-hand .uno-card:first-child { margin-top: 0; }
  .side-label {
    background: rgba(0,0,0,0.5); padding: 3px 8px; border-radius: 10px;
    font-size: clamp(10px, 1.2vw, 12px); font-weight: 900; color: rgba(255,255,255,0.55);
    border: 1.5px solid rgba(255,255,255,0.18); white-space: nowrap;
  }
  .side-label.active { color: #fff; border-color: #facc15; background: rgba(14,116,144,0.88); }

  /* Action FX Overlay (Skip, Reverse, +2, +4, UNO!) */
  #fxOverlay {
    position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%) scale(0.5);
    z-index: 55; pointer-events: none; opacity: 0; transition: all .22s ease;
    text-align: center;
  }
  #fxOverlay.show { opacity: 1; transform: translate(-50%, -50%) scale(1); }
  #fxOverlay img { width: 150px; height: auto; filter: drop-shadow(0 8px 20px rgba(0,0,0,0.65)); }
  #fxText {
    font-size: 36px; font-weight: 900; color: #fde047;
    text-shadow: 0 4px 14px rgba(0,0,0,0.85);
  }

  /* ===== MODALS (TUTORIAL, COLOR PICKER, EXIT, ROUND/GAME OVER) ===== */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(0, 12, 26, 0.72);
    z-index: 70; display: none; align-items: center; justify-content: center; padding: 16px;
  }
  .modal-bg.open { display: flex; }

  /* Exact Tutorial Box (Screenshot 3) */
  .tut-box {
    position: relative; width: min(560px, 94vw); min-height: 310px;
    background: url('/games/uno/assets/msg_box.png') center/100% 100% no-repeat;
    padding: 34px 36px 26px; display: flex; flex-direction: column; justify-content: space-between;
  }
  .tut-title { text-align: center; font-size: clamp(18px, 2.5vw, 24px); font-weight: 900; letter-spacing: 1px; margin-bottom: 14px; }
  .tut-content { display: flex; align-items: center; gap: 22px; flex: 1; }
  .tut-text { flex: 1; text-align: center; font-size: 13px; font-weight: 800; line-height: 1.55; text-transform: uppercase; color: #f1f5f9; }
  .tut-next {
    background: transparent; border: 0; color: #fff; font-size: 40px; font-weight: 900;
    cursor: pointer; padding: 0 6px;
  }
  .tut-skip {
    position: absolute; right: 16px; bottom: 16px; width: 50px; height: 50px;
    border: 0; background: url('/games/uno/assets/but_skip.png') center/contain no-repeat; cursor: pointer;
  }

  /* Wild Color Picker Panel */
  .color-box {
    width: min(400px, 92vw); padding: 28px 24px; text-align: center;
    background: url('/games/uno/assets/select_color_panel.png') center/100% 100% no-repeat;
  }
  .color-grid { display: flex; justify-content: center; gap: 16px; margin-top: 18px; }
  .color-pick-btn {
    width: 68px; height: 68px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .color-pick-btn:hover { transform: scale(1.14); }

  /* Generic Dark Dialog (Exit / Round Over / Credits) */
  .dark-box {
    width: min(430px, 92vw); padding: 28px 24px; text-align: center;
    background: url('/games/uno/assets/credits_panel.png') center/100% 100% no-repeat;
  }
  .btn-row { display: flex; justify-content: center; gap: 24px; margin-top: 20px; }
  .img-action-btn {
    width: 66px; height: 66px; border: 0; background-color: transparent;
    background-size: contain; background-repeat: no-repeat; background-position: center;
    cursor: pointer; transition: transform .12s;
  }
  .img-action-btn:hover { transform: scale(1.08); }

  @media (max-width: 740px) {
    .spr-btn { width: 40px; height: 40px; }
    .tut-box { padding: 24px 20px 20px; min-height: 240px; }
    .tut-text { font-size: 11px; }
  }

  /* ===== MOBILE PORTRAIT ZERO-GAP FULLSCREEN LAYOUT ===== */
  @media (orientation: portrait) and (max-width: 820px) {
    .top-left, .top-right { top: 8px; }
    .top-left { left: 8px; }
    .top-right { right: 8px; }
    .spr-btn { width: 38px; height: 38px; }

    /* Top player cleanly below top icons, no overlap */
    .seat-top {
      top: 52px; width: 94vw; gap: 4px;
    }
    .seat-top .uno-card {
      --cw: clamp(46px, 12.5vw, 66px);
      --ch: calc(var(--cw) * 1.551);
    }

    /* Left & Right opponents occupy the upper-middle band cleanly (eliminating upper gap & center overlap!) */
    .seat-left, .seat-right {
      top: 29%; transform: translateY(-50%);
      max-width: 46vw;
    }
    .seat-left  { left: 8px; align-items: flex-start; }
    .seat-right { right: 8px; align-items: flex-end; }
    .side-hand {
      flex-direction: row; align-items: center;
    }
    .side-hand .uno-card {
      --cw: clamp(34px, 9.5vw, 52px);
      --ch: calc(var(--cw) * 1.551);
      margin-top: 0;
      margin-left: calc(var(--cw) * -0.58);
    }
    .side-hand .uno-card:first-child { margin-left: 0; }

    /* Center Draw/Discard + Color + UNO fills middle boldly */
    .center-zone {
      top: 53%; flex-direction: column; gap: 12px; width: 92vw;
    }
    .pile-frame {
      padding: 10px 14px; gap: 14px;
    }
    .center-zone .uno-card {
      --cw: clamp(82px, 24vw, 118px);
      --ch: calc(var(--cw) * 1.551);
    }
    .side-indicators {
      flex-direction: row; gap: 22px;
    }
    .color-diamond, .btn-uno-call {
      width: clamp(54px, 14vw, 68px); height: clamp(54px, 14vw, 68px);
    }

    /* Bottom Player 1 fills lower area cleanly with large tappable cards (eliminating lower gap!) */
    .seat-bottom {
      bottom: max(10px, env(safe-area-inset-bottom));
      width: 96vw; gap: 6px;
    }
    .seat-bottom .player-bar {
      width: 90vw; font-size: 14px;
    }
    .seat-bottom .uno-card {
      --cw: clamp(72px, 21vw, 108px);
      --ch: calc(var(--cw) * 1.551);
    }
    .hand-row { padding: 12px 6px 0; }
  }
</style>
</head>
<body>
<div id="app">
  <!-- TOP CONTROLS -->
  <div class="top-left">
    <button class="spr-btn btn-info" id="btnInfo" title="Rules & Info"></button>
    <button class="spr-btn btn-full" id="btnFull" title="Fullscreen"></button>
  </div>
  <div class="top-right">
    <button class="spr-btn btn-audio" id="btnAudio" title="Sound"></button>
    <button class="spr-btn btn-exit" id="btnExit" style="display:none;" title="Exit"></button>
  </div>

  <!-- SCREEN 1: MAIN MENU (bg_menu.jpg + Play button) -->
  <div class="screen active" id="screenMenu">
    <div class="play-wrap">
      <button class="btn-play-main" id="btnMenuPlay" title="Play"></button>
    </div>
  </div>

  <!-- SCREEN 2: SELECT NUMBER OF PLAYERS (bg_select_players.jpg + 2P/3P/4P Diamonds) -->
  <div class="screen" id="screenSelect">
    <div class="select-title">SELECT THE NUMBER OF PLAYERS!</div>
    <div class="player-diamonds">
      <button class="btn-p-diamond btn-p2" onclick="selectPlayers(2)" title="2 Players"></button>
      <button class="btn-p-diamond btn-p3" onclick="selectPlayers(3)" title="3 Players"></button>
      <button class="btn-p-diamond btn-p4" onclick="selectPlayers(4)" title="4 Players"></button>
    </div>
  </div>

  <!-- SCREEN 3: GAMEPLAY TABLE -->
  <div id="screenGame">
    <!-- Top Opponent -->
    <div class="seat-top" id="seatTop">
      <div class="player-bar" id="barTop">
        <div class="score-box"><img src="/games/uno/assets/score_icon.png" alt=""> <span id="scoreTop">0</span></div>
        <span id="nameTop">PLAYER 2</span>
      </div>
      <div class="hand-row" id="handTop"></div>
    </div>

    <!-- Left Opponent (3P/4P) -->
    <div class="seat-left" id="seatLeft">
      <div class="side-label" id="barLeft">PLAYER 2 • <span id="scoreLeft">0</span> ★</div>
      <div class="side-hand" id="handLeft"></div>
    </div>

    <!-- Right Opponent (4P) -->
    <div class="seat-right" id="seatRight">
      <div class="side-label" id="barRight">PLAYER 4 • <span id="scoreRight">0</span> ★</div>
      <div class="side-hand" id="handRight"></div>
    </div>

    <!-- Center Draw + Discard + Color + UNO Button -->
    <div class="center-zone">
      <div class="pile-frame">
        <div class="dir-badge" id="dirBadge">↻ CLOCKWISE</div>
        <div class="draw-pile-wrap" id="drawPileWrap" onclick="onDrawClick()">
          <div class="uno-card" id="drawDeckCard"></div>
        </div>
        <div class="discard-pile-wrap">
          <div class="uno-card" id="discardCard"></div>
        </div>
      </div>
      <div class="side-indicators">
        <div class="color-diamond" id="activeColorDiamond"></div>
        <button class="btn-uno-call" id="btnUnoCall" onclick="onUnoClick()" title="Call 1!"></button>
      </div>
    </div>

    <!-- Bottom: PLAYER 1 -->
    <div class="seat-bottom">
      <div class="player-bar active" id="barBottom">
        <span id="nameBottom">PLAYER 1</span>
        <div class="score-box"><span id="scoreBottom">0</span> <img src="/games/uno/assets/score_icon.png" alt=""></div>
      </div>
      <div class="hand-row" id="handBottom"></div>
    </div>
  </div>

  <!-- ANIMATED POINTING HAND (finger.png 10-frame sprite) -->
  <div class="hint-finger" id="hintFinger"></div>

  <!-- SPECIAL CARD FX OVERLAY -->
  <div id="fxOverlay">
    <img id="fxImg" src="" alt="" style="display:none;">
    <div id="fxText"></div>
  </div>
</div>

<!-- TUTORIAL MODAL (EXACT SCREENSHOT 3) -->
<div class="modal-bg" id="tutModal">
  <div class="tut-box">
    <div class="tut-title" id="tutTitle">WELCOME TO FOUR COLORS!</div>
    <div class="tut-content">
      <div class="uno-card" id="tutCardPreview" style="--cw:90px;--ch:140px;"></div>
      <div class="tut-text" id="tutText"></div>
      <button class="tut-next" id="tutNextBtn" onclick="nextTutorial()">›</button>
    </div>
    <button class="tut-skip" onclick="closeTutorial()" title="Skip"></button>
  </div>
</div>

<!-- WILD COLOR PICKER MODAL -->
<div class="modal-bg" id="colorModal">
  <div class="color-box">
    <div style="font-size:20px;font-weight:900;letter-spacing:1px;">SELECT A COLOR!</div>
    <div class="color-grid">
      <button class="color-pick-btn" style="background-image:url('/games/uno/assets/_oButRed.png');" onclick="chooseWildColor(0)"></button>
      <button class="color-pick-btn" style="background-image:url('/games/uno/assets/_oButGreen.png');" onclick="chooseWildColor(1)"></button>
      <button class="color-pick-btn" style="background-image:url('/games/uno/assets/_oButBlue.png');" onclick="chooseWildColor(2)"></button>
      <button class="color-pick-btn" style="background-image:url('/games/uno/assets/_oButYellow.png');" onclick="chooseWildColor(3)"></button>
    </div>
  </div>
</div>

<!-- EXIT CONFIRM MODAL -->
<div class="modal-bg" id="exitModal">
  <div class="dark-box">
    <div style="font-size:22px;font-weight:900;">ARE YOU SURE?</div>
    <p style="font-size:13px;color:#cbd5e1;margin:8px 0 0;">Return to Main Menu?</p>
    <div class="btn-row">
      <button class="img-action-btn" style="background-image:url('/games/uno/assets/but_yes_big.png');" onclick="confirmExit()"></button>
      <button class="img-action-btn" style="background-image:url('/games/uno/assets/but_exit_big.png');" onclick="closeModal('exitModal')"></button>
    </div>
  </div>
</div>

<!-- ROUND / GAME OVER MODAL -->
<div class="modal-bg" id="resultModal">
  <div class="dark-box">
    <div style="font-size:24px;font-weight:900;color:#fde047;" id="resTitle">PLAYER 1 WINS!</div>
    <p style="font-size:15px;font-weight:800;color:#e2e8f0;margin:10px 0 4px;" id="resSub">+45 PTS</p>
    <p style="font-size:13px;color:#94a3b8;margin:0;" id="resScores"></p>
    <div class="btn-row">
      <button class="img-action-btn" id="resNextBtn" style="background-image:url('/games/uno/assets/but_restart.png');" onclick="onResultContinue()"></button>
      <button class="img-action-btn" style="background-image:url('/games/uno/assets/but_home.png');" onclick="closeModal('resultModal'); goToMenu();"></button>
    </div>
  </div>
</div>

<!-- INFO / CREDITS MODAL -->
<div class="modal-bg" id="infoModal">
  <div class="dark-box">
    <div style="font-size:22px;font-weight:900;color:#fde047;">4 COLORS (UNO)</div>
    <p style="font-size:13px;color:#e2e8f0;line-height:1.6;">
      Match cards by color or number and be the first to empty your hand!<br>
      Reach <strong>{{ $gameConfig->target_score ?? 250 }} PTS</strong> to win the match.
    </p>
    <div class="btn-row">
      <button class="img-action-btn" style="background-image:url('/games/uno/assets/but_yes_big.png');" onclick="closeModal('infoModal')"></button>
    </div>
  </div>
</div>

<script>
const TARGET_SCORE = {{ (int) ($gameConfig->target_score ?? 250) }};
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// Colors: 0=Red, 1=Green, 2=Blue, 3=Yellow, 4=Wild
// Values: 0..9 = digits, 10=Skip, 11=Reverse, 12=+2, 13=Wild, 14=Wild+4
const COLOR_NAMES = ['RED', 'GREEN', 'BLUE', 'YELLOW'];

// ===== WEB AUDIO SOUND =====
let audioCtx = null, soundOn = true;
function ensureAudio() {
  if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  }
}
function playTone(freq, dur = 0.08, type = 'triangle', vol = 0.16) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = type; o.frequency.setValueAtTime(freq, t);
  o.frequency.exponentialRampToValueAtTime(freq * 0.65, t + dur);
  g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  o.connect(g).connect(audioCtx.destination);
  o.start(t); o.stop(t + dur + 0.02);
}
const sfxCard = () => playTone(520, 0.06, 'triangle', 0.18);
const sfxDraw = () => playTone(380, 0.07, 'sine', 0.15);
const sfxSpecial = () => { playTone(660, 0.09); setTimeout(() => playTone(880, 0.12), 70); };
const sfxUno = () => { playTone(740, 0.1); setTimeout(() => playTone(980, 0.18), 90); };

// ===== CARD SPRITE HELPER (cards.png: 13x5 grid) =====
function setCardSprite(el, card, faceDown = false) {
  let col = 2, row = 4; // Card Back ('4 COLORS')
  if (!faceDown && card) {
    if (card.val === 13) { col = 0; row = 4; }       // Wild
    else if (card.val === 14) { col = 1; row = 4; }  // Wild +4
    else { col = card.val; row = card.color; }       // 0..12 in rows 0..3
  }
  el.style.backgroundPosition = `${(col / 12) * 100}% ${(row / 4) * 100}%`;
}

// ===== ANIMATED HINT FINGER (finger.png: 5 cols x 2 rows = 10 frames) =====
const hintFinger = document.getElementById('hintFinger');
let fingerFrame = 0, fingerTargetEl = null;
setInterval(() => {
  if (!hintFinger.classList.contains('show') || !fingerTargetEl) return;
  fingerFrame = (fingerFrame + 1) % 10;
  const col = fingerFrame % 5, row = Math.floor(fingerFrame / 5);
  hintFinger.style.backgroundPosition = `${(col / 4) * 100}% ${row * 100}%`;
  positionFingerOn(fingerTargetEl);
}, 75);

function positionFingerOn(el) {
  const r = el.getBoundingClientRect();
  const fw = hintFinger.offsetWidth || 76;
  const fh = hintFinger.offsetHeight || 104;
  // Exact position right over the top-center of the 4 COLORS Draw Deck (matching user's checkmark!)
  hintFinger.style.left = (r.left + r.width * 0.5 - fw * 0.5) + 'px';
  hintFinger.style.top  = (r.top - fh * 0.42) + 'px';
}
function showHintFinger(el) {
  fingerTargetEl = el;
  if (!el) { hintFinger.classList.remove('show'); return; }
  positionFingerOn(el);
  hintFinger.classList.add('show');
}
function hideHintFinger() {
  fingerTargetEl = null;
  hintFinger.classList.remove('show');
}

// ===== GAME STATE =====
let playerCount = 2;
let deck = [], discard = [];
let players = []; // [{ name, hand:[], score:0, isHuman:bool, calledUno:false }]
let currentTurn = 0;
let direction = 1; // 1 = clockwise, -1 = counter-clockwise
let activeColor = 0;
let pendingWildCardIdx = null;
let busy = false;
let roundNum = 1, totalTurns = 0, matchCode = null;
let matchFinished = false;
let tutPage = 0;

function buildDeck() {
  const d = [];
  for (let c = 0; c < 4; c++) {
    d.push({ color: c, val: 0 });
    for (let v = 1; v <= 12; v++) {
      d.push({ color: c, val: v });
      d.push({ color: c, val: v });
    }
  }
  for (let i = 0; i < 4; i++) {
    d.push({ color: 4, val: 13 }); // Wild
    d.push({ color: 4, val: 14 }); // Wild +4
  }
  for (let i = d.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [d[i], d[j]] = [d[j], d[i]];
  }
  return d;
}

function drawFromDeck() {
  if (deck.length === 0) {
    const top = discard.pop();
    deck = discard.splice(0);
    for (let i = deck.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [deck[i], deck[j]] = [deck[j], deck[i]];
    }
    discard = [top];
  }
  return deck.pop();
}

function canPlay(card) {
  if (!card) return false;
  if (card.color === 4) return true; // Wild / Wild+4 always playable
  const top = discard[discard.length - 1];
  return card.color === activeColor || card.val === top.val;
}

function cardPoints(card) {
  if (card.val <= 9) return card.val;
  if (card.val <= 12) return 20;
  return 50;
}

// ===== NAVIGATION =====
const appEl = document.getElementById('app');
function showScreen(name) {
  document.getElementById('screenMenu').classList.toggle('active', name === 'menu');
  document.getElementById('screenSelect').classList.toggle('active', name === 'select');
  document.getElementById('screenGame').classList.toggle('active', name === 'game');
  appEl.classList.toggle('mode-select', name === 'select');
  appEl.classList.toggle('mode-game', name === 'game');
  document.getElementById('btnInfo').style.display = name === 'menu' ? 'block' : 'none';
  document.getElementById('btnExit').style.display = name === 'menu' ? 'none' : 'block';
  if (name !== 'game') hideHintFinger();
}

function goToMenu() {
  busy = false; hideHintFinger();
  showScreen('menu');
}

document.getElementById('btnMenuPlay').onclick = () => { ensureAudio(); sfxCard(); showScreen('select'); };
document.getElementById('btnInfo').onclick = () => openModal('infoModal');
document.getElementById('btnExit').onclick = () => {
  if (document.getElementById('screenSelect').classList.contains('active')) showScreen('menu');
  else openModal('exitModal');
};
document.getElementById('btnAudio').onclick = function() {
  soundOn = !soundOn;
  this.classList.toggle('muted', !soundOn);
};
document.getElementById('btnFull').onclick = function() {
  if (!document.fullscreenElement) { document.documentElement.requestFullscreen?.(); this.classList.add('active'); }
  else { document.exitFullscreen?.(); this.classList.remove('active'); }
};
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function confirmExit() { closeModal('exitModal'); goToMenu(); }

// ===== SELECT PLAYERS & START MATCH =====
async function selectPlayers(cnt) {
  sfxCard();
  playerCount = cnt;
  roundNum = 1; totalTurns = 0; matchFinished = false;
  players = [];
  for (let i = 0; i < cnt; i++) {
    players.push({ name: `PLAYER ${i + 1}`, hand: [], score: 0, isHuman: i === 0, calledUno: false });
  }
  showScreen('game');
  startRound();
  openTutorial();

  try {
    const res = await fetch('/api/uno/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ player_count: cnt, player1_name: 'PLAYER 1' })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

// ===== TUTORIAL (EXACT SCREENSHOT 3) =====
const TUT_PAGES = [
  {
    title: 'WELCOME TO FOUR COLORS!',
    card: { color: 3, val: 8 },
    text: `MATCH CARDS BY COLOR OR NUMBER AND BE THE FIRST TO GET RID OF THEM!<br><br>THE WINNER'S SCORE WILL BE THE SAME AS THE VALUE OF OTHER PLAYERS CARDS. REACH ${TARGET_SCORE} PTS TO WIN THE GAME!<br><br>NUMBER CARDS VALUE: DIGIT ON THE CARD`
  },
  {
    title: 'ACTION CARDS!',
    card: { color: 0, val: 12 },
    text: `<strong>+2</strong>: NEXT PLAYER DRAWS 2 CARDS &amp; LOSES TURN.<br><strong>SKIP</strong>: NEXT PLAYER LOSES TURN.<br><strong>REVERSE</strong>: REVERSES PLAY DIRECTION.<br><br>ACTION CARDS VALUE: 20 PTS`
  },
  {
    title: 'WILD CARDS & CALL "1"!',
    card: { color: 4, val: 14 },
    text: `<strong>WILD</strong>: CHOOSE ANY COLOR.<br><strong>WILD +4</strong>: CHOOSE COLOR &amp; NEXT PLAYER DRAWS 4.<br>PRESS THE <strong>"1"</strong> BUTTON WHEN YOU HAVE 1 CARD LEFT!<br><br>WILD CARDS VALUE: 50 PTS`
  }
];
function openTutorial() {
  tutPage = 0; renderTutorial(); openModal('tutModal');
}
function renderTutorial() {
  const p = TUT_PAGES[tutPage];
  document.getElementById('tutTitle').textContent = p.title;
  document.getElementById('tutText').innerHTML = p.text;
  setCardSprite(document.getElementById('tutCardPreview'), p.card, false);
}
function nextTutorial() {
  sfxCard();
  if (tutPage < TUT_PAGES.length - 1) { tutPage++; renderTutorial(); }
  else closeTutorial();
}
function closeTutorial() {
  closeModal('tutModal');
  updateHintForHuman();
}

// ===== ROUND SETUP & RENDERING =====
function startRound() {
  deck = buildDeck();
  discard = [];
  direction = 1;
  currentTurn = 0;
  busy = false;
  pendingWildCardIdx = null;

  for (const p of players) {
    p.hand = [];
    p.calledUno = false;
    for (let k = 0; k < 7; k++) p.hand.push(drawFromDeck());
  }

  // First discard must be a normal colored number card (0-9)
  let first = drawFromDeck();
  while (first.color === 4 || first.val > 9) {
    deck.unshift(first);
    first = drawFromDeck();
  }
  discard.push(first);
  activeColor = first.color;

  setCardSprite(document.getElementById('drawDeckCard'), null, true);
  renderBoard();
}

function getSeatMap() {
  if (playerCount === 2) return { top: 1, left: -1, right: -1 };
  if (playerCount === 3) return { left: 1, top: 2, right: -1 };
  return { left: 1, top: 2, right: 3 };
}

function renderBoard() {
  const seats = getSeatMap();
  const topCard = discard[discard.length - 1];
  setCardSprite(document.getElementById('discardCard'), topCard, false);

  // Active color diamond (colors.png: 0=Red, 1=Green, 2=Blue, 3=Yellow)
  document.getElementById('activeColorDiamond').style.backgroundPosition = `${(activeColor / 3) * 100}% 0%`;
  document.getElementById('dirBadge').textContent = direction === 1 ? '↻ CLOCKWISE' : '↺ COUNTER-CLOCKWISE';

  // Bottom (PLAYER 1) with dynamic responsive overlap so cards NEVER overflow screen
  document.getElementById('barBottom').classList.toggle('active', currentTurn === 0);
  document.getElementById('scoreBottom').textContent = players[0].score;
  const handBottom = document.getElementById('handBottom');
  handBottom.innerHTML = '';
  const isMyTurn = currentTurn === 0 && !busy;
  const myCount = players[0].hand.length;
  const isMobilePortrait = window.innerHeight > window.innerWidth && window.innerWidth <= 820;
  const availW = isMobilePortrait ? window.innerWidth * 0.92 : Math.min(window.innerWidth * 0.90, 760);
  const estCardW = isMobilePortrait
    ? Math.max(72, Math.min(window.innerWidth * 0.21, 108))
    : Math.max(58, Math.min(window.innerWidth * 0.115, window.innerHeight * 0.135, 106));
  const overlapBottom = myCount > 1 ? Math.min(-estCardW * 0.30, (availW - estCardW * myCount) / (myCount - 1)) : 0;

  players[0].hand.forEach((card, idx) => {
    const div = document.createElement('div');
    const playable = isMyTurn && canPlay(card);
    div.className = 'uno-card' + (playable ? ' playable' : (isMyTurn ? ' dimmed' : ''));
    div.dataset.idx = idx;
    if (idx > 0) div.style.marginLeft = Math.round(overlapBottom) + 'px';
    setCardSprite(div, card, false);
    if (playable) div.onclick = () => onHumanPlayCard(idx);
    handBottom.appendChild(div);
  });

  // Pulse UNO "1" button when Player 1 has 1 or 2 cards
  document.getElementById('btnUnoCall').classList.toggle('pulse', players[0].hand.length <= 2 && !players[0].calledUno);

  // Top Seat — renders EXACT remaining card count so top cards visually decrease every time AI plays!
  const pTop = players[seats.top];
  document.getElementById('nameTop').textContent = `${pTop.name} (${pTop.hand.length})`;
  document.getElementById('scoreTop').textContent = pTop.score;
  document.getElementById('barTop').classList.toggle('active', currentTurn === seats.top);
  const handTop = document.getElementById('handTop');
  handTop.innerHTML = '';
  const topCount = pTop.hand.length;
  const topAvailW = Math.min(window.innerWidth * 0.80, 560);
  const topCardW = Math.max(46, Math.min(window.innerWidth * 0.082, window.innerHeight * 0.105, 78));
  const overlapTop = topCount > 1 ? Math.min(-topCardW * 0.28, (topAvailW - topCardW * topCount) / (topCount - 1)) : 0;
  for (let i = 0; i < topCount; i++) {
    const d = document.createElement('div');
    d.className = 'uno-card';
    if (i > 0) d.style.marginLeft = Math.round(overlapTop) + 'px';
    setCardSprite(d, null, true);
    handTop.appendChild(d);
  }

  // Left Seat
  const leftEl = document.getElementById('seatLeft');
  if (seats.left >= 0) {
    leftEl.classList.add('show');
    const pL = players[seats.left];
    document.getElementById('barLeft').innerHTML = `${pL.name} (${pL.hand.length}) • <span id="scoreLeft">${pL.score}</span> ★`;
    document.getElementById('barLeft').classList.toggle('active', currentTurn === seats.left);
    const hL = document.getElementById('handLeft'); hL.innerHTML = '';
    for (let i = 0; i < Math.min(pL.hand.length, 10); i++) {
      const d = document.createElement('div'); d.className = 'uno-card'; setCardSprite(d, null, true); hL.appendChild(d);
    }
  } else leftEl.classList.remove('show');

  // Right Seat
  const rightEl = document.getElementById('seatRight');
  if (seats.right >= 0) {
    rightEl.classList.add('show');
    const pR = players[seats.right];
    document.getElementById('barRight').innerHTML = `${pR.name} (${pR.hand.length}) • <span id="scoreRight">${pR.score}</span> ★`;
    document.getElementById('barRight').classList.toggle('active', currentTurn === seats.right);
    const hR = document.getElementById('handRight'); hR.innerHTML = '';
    for (let i = 0; i < Math.min(pR.hand.length, 10); i++) {
      const d = document.createElement('div'); d.className = 'uno-card'; setCardSprite(d, null, true); hR.appendChild(d);
    }
  } else rightEl.classList.remove('show');

  updateHintForHuman();
}

function updateHintForHuman() {
  if (document.getElementById('tutModal').classList.contains('open') || !document.getElementById('screenGame').classList.contains('active')) {
    hideHintFinger(); return;
  }
  if (currentTurn !== 0 || busy) { hideHintFinger(); return; }

  const hasPlayable = players[0].hand.some(c => canPlay(c));
  if (!hasPlayable) {
    // ONLY show animated hand on the 4 COLORS Draw Deck when player has NO playable card!
    showHintFinger(document.getElementById('drawDeckCard'));
  } else {
    hideHintFinger();
  }
}

function animateCardFlight(fromEl, card, onDone) {
  const destEl = document.getElementById('discardCard');
  if (!fromEl || !destEl) { onDone(); return; }
  const sr = fromEl.getBoundingClientRect();
  const dr = destEl.getBoundingClientRect();
  const fly = document.createElement('div');
  fly.className = 'uno-card flying-card';
  setCardSprite(fly, card, false);
  fly.style.left = sr.left + 'px';
  fly.style.top = sr.top + 'px';
  document.body.appendChild(fly);
  requestAnimationFrame(() => {
    fly.style.left = dr.left + 'px';
    fly.style.top = dr.top + 'px';
    fly.style.transform = 'scale(1)';
  });
  setTimeout(() => { fly.remove(); onDone(); }, 370);
}

window.addEventListener('resize', () => {
  if (document.getElementById('screenGame').classList.contains('active')) renderBoard();
});

// ===== GAMEPLAY ACTIONS =====
function showFx(text, imgSrc = null) {
  const ov = document.getElementById('fxOverlay');
  const im = document.getElementById('fxImg');
  const tx = document.getElementById('fxText');
  tx.textContent = text;
  if (imgSrc) { im.src = imgSrc; im.style.display = 'block'; }
  else im.style.display = 'none';
  ov.classList.add('show');
  clearTimeout(showFx._t);
  showFx._t = setTimeout(() => ov.classList.remove('show'), 900);
}

function onUnoClick() {
  if (players[0].hand.length <= 2) {
    players[0].calledUno = true;
    sfxUno();
    showFx('ONE CARD LEFT! 1', null);
    document.getElementById('btnUnoCall').classList.remove('pulse');
  }
}

function onDrawClick() {
  if (currentTurn !== 0 || busy) return;
  hideHintFinger();
  sfxDraw();
  const drawn = drawFromDeck();
  players[0].hand.push(drawn);
  players[0].calledUno = false;

  if (canPlay(drawn)) {
    // Player can immediately play the drawn card or draw again — render and point to it!
    renderBoard();
  } else {
    renderBoard();
    busy = true;
    setTimeout(() => advanceTurn(1), 550);
  }
}

function onHumanPlayCard(idx) {
  if (currentTurn !== 0 || busy) return;
  const card = players[0].hand[idx];
  if (!canPlay(card)) return;
  hideHintFinger();

  if (card.color === 4) {
    pendingWildCardIdx = idx;
    openModal('colorModal');
    return;
  }
  executePlay(0, idx, card.color);
}

function chooseWildColor(colIdx) {
  closeModal('colorModal');
  if (pendingWildCardIdx === null) return;
  const idx = pendingWildCardIdx;
  pendingWildCardIdx = null;
  executePlay(0, idx, colIdx);
}

function executePlay(playerIdx, cardIdx, chosenColor) {
  busy = true;
  totalTurns++;
  const p = players[playerIdx];
  const seats = getSeatMap();
  let sourceEl = document.querySelector(`#handBottom .uno-card[data-idx="${cardIdx}"]`);
  if (playerIdx === seats.top) sourceEl = document.querySelector('#handTop .uno-card:last-child');
  else if (playerIdx === seats.left) sourceEl = document.querySelector('#handLeft .uno-card:last-child');
  else if (playerIdx === seats.right) sourceEl = document.querySelector('#handRight .uno-card:last-child');

  const [card] = p.hand.splice(cardIdx, 1);
  // Immediately update hands so top/side/bottom player's card visually disappears before flying to center!
  renderBoard();

  animateCardFlight(sourceEl, card, () => {
    discard.push(card);
    activeColor = card.color === 4 ? chosenColor : card.color;

    if (card.val >= 10) sfxSpecial(); else sfxCard();

    if (p.hand.length === 1 && !p.isHuman) {
      p.calledUno = true;
      showFx(`${p.name}: UNO!`, null);
    }

    if (p.hand.length === 0) {
      renderBoard();
      setTimeout(() => finishRound(playerIdx), 500);
      return;
    }

    let step = 1;
    const nextIdx = (playerIdx + direction + playerCount) % playerCount;

    if (card.val === 10) {
      showFx('SKIP!', '/games/uno/assets/stop_turn.png');
      step = 2;
    } else if (card.val === 11) {
      showFx('REVERSE!', '/games/uno/assets/change_clockwise.png');
      if (playerCount === 2) step = 2;
      else direction *= -1;
    } else if (card.val === 12) {
      showFx('+2 CARDS!', null);
      players[nextIdx].hand.push(drawFromDeck(), drawFromDeck());
      players[nextIdx].calledUno = false;
      step = 2;
    } else if (card.val === 13) {
      showFx(COLOR_NAMES[activeColor] + '!', null);
    } else if (card.val === 14) {
      showFx('+4 ' + COLOR_NAMES[activeColor] + '!', null);
      for (let k = 0; k < 4; k++) players[nextIdx].hand.push(drawFromDeck());
      players[nextIdx].calledUno = false;
      step = 2;
    }

    renderBoard();
    setTimeout(() => advanceTurn(step), 650);
  });
}

function advanceTurn(step = 1) {
  currentTurn = (currentTurn + direction * step + playerCount * 4) % playerCount;
  busy = false;
  renderBoard();
  if (!players[currentTurn].isHuman) {
    busy = true;
    setTimeout(runAiTurn, 850);
  }
}

function runAiTurn() {
  const p = players[currentTurn];
  let bestIdx = -1;
  for (let i = 0; i < p.hand.length; i++) {
    if (canPlay(p.hand[i])) {
      bestIdx = i;
      if (p.hand[i].color !== 4) break; // prefer non-wild first
    }
  }

  if (bestIdx >= 0) {
    const c = p.hand[bestIdx];
    let chosenCol = c.color;
    if (c.color === 4) {
      const counts = [0, 0, 0, 0];
      p.hand.forEach(x => { if (x.color < 4) counts[x.color]++; });
      chosenCol = counts.indexOf(Math.max(...counts));
    }
    executePlay(currentTurn, bestIdx, chosenCol);
  } else {
    sfxDraw();
    const drawn = drawFromDeck();
    p.hand.push(drawn);
    renderBoard();
    if (canPlay(drawn)) {
      const col = drawn.color === 4 ? Math.floor(Math.random() * 4) : drawn.color;
      setTimeout(() => executePlay(currentTurn, p.hand.length - 1, col), 500);
    } else {
      setTimeout(() => advanceTurn(1), 500);
    }
  }
}

function finishRound(winnerIdx) {
  let gained = 0;
  players.forEach((p, idx) => {
    if (idx !== winnerIdx) {
      p.hand.forEach(c => gained += cardPoints(c));
    }
  });
  players[winnerIdx].score += gained;
  sfxUno();

  const w = players[winnerIdx];
  matchFinished = w.score >= TARGET_SCORE;

  document.getElementById('resTitle').textContent = matchFinished ? `🏆 ${w.name} WINS THE GAME!` : `${w.name} WINS ROUND ${roundNum}!`;
  document.getElementById('resSub').textContent = `+${gained} PTS (Total: ${w.score} / ${TARGET_SCORE} PTS)`;
  document.getElementById('resScores').textContent = players.map(x => `${x.name}: ${x.score}★`).join('   •   ');
  openModal('resultModal');

  if (matchFinished && matchCode) {
    fetch(`/api/uno/matches/${matchCode}/finish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        winner_name: w.name,
        winner_slot: winnerIdx + 1,
        final_score: w.score,
        rounds_played: roundNum,
        total_turns: totalTurns
      })
    }).catch(() => {});
  }
}

function onResultContinue() {
  closeModal('resultModal');
  if (matchFinished) {
    selectPlayers(playerCount);
  } else {
    roundNum++;
    startRound();
  }
}
</script>
</body>
</html>
