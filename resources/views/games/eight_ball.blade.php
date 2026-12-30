<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Treetop Rack — 8 Ball Pool 3D' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #1a0f08;
    font-family: "Fredoka", "Nunito", "Segoe UI", system-ui, sans-serif;
    color: #fff;
  }
  #stage {
    position: relative; width: 100vw; height: 100vh; overflow: hidden;
    background-image: url('/games/8ball/assets/fundo-deitado.webp');
    background-size: cover; background-position: center;
  }
  @media (orientation: portrait) {
    #stage { background-image: url('/games/8ball/assets/fundo-pe.webp'); }
  }
  #lampTop {
    position: absolute; top: -18px; left: 50%; transform: translateX(-50%);
    width: min(190px, 28vw); pointer-events: none; z-index: 2;
  }
  #glWrap {
    position: absolute; inset: 0; width: 100%; height: 100%; z-index: 3; touch-action: none; cursor: crosshair;
  }

  /* ===== TOP ICON BUTTONS ===== */
  .hud-top {
    position: absolute; top: max(10px, env(safe-area-inset-top)); left: 12px; right: 12px;
    display: flex; align-items: flex-start; justify-content: space-between;
    z-index: 20; pointer-events: none;
  }
  .hud-top > * { pointer-events: auto; }
  .icon-btn {
    width: 48px; height: 48px; border-radius: 50%; border: 3px solid #fde047;
    display: flex; align-items: center; justify-content: center; cursor: pointer;
    box-shadow: 0 5px 14px rgba(0,0,0,0.45), inset 0 2px 4px rgba(255,255,255,0.4);
    transition: transform .12s ease; padding: 0;
  }
  .icon-btn:active { transform: scale(0.92); }
  .btn-pause { background: linear-gradient(180deg, #fb923c 0%, #ea580c 100%); color: #fff; font-weight: 900; font-size: 20px; letter-spacing: 2px; }
  .btn-back  { background: linear-gradient(180deg, #fb923c 0%, #ea580c 100%); color: #fff; font-weight: 900; font-size: 22px; }
  .btn-sound { background: linear-gradient(180deg, #22d3ee 0%, #0284c7 100%); }
  .btn-gear  { background: linear-gradient(180deg, #e879f9 0%, #9333ea 100%); }
  .icon-btn img { width: 72%; height: 72%; object-fit: contain; pointer-events: none; }
  .top-right { display: flex; gap: 10px; }

  /* ===== GAMEPLAY PLAYER CARDS ===== */
  .hud-players {
    display: none; align-items: flex-start; justify-content: center; gap: 72px;
    max-width: min(760px, 72vw);
  }
  .hud-players.show { display: flex; }
  .p-card-wrap { position: relative; display: flex; flex-direction: column; align-items: center; }
  .turn-arrow {
    color: #facc15; font-size: 16px; line-height: 1; margin-bottom: 2px;
    text-shadow: 0 2px 6px rgba(0,0,0,0.75);
    animation: bob 0.9s ease-in-out infinite; visibility: hidden;
  }
  .p-card-wrap.active .turn-arrow { visibility: visible; }
  @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(4px); } }

  .p-card {
    position: relative; display: flex; align-items: center; gap: 10px;
    min-width: 215px; padding: 6px 14px 6px 8px;
    background: linear-gradient(180deg, #0b4a48 0%, #062b2d 100%);
    border: 3px solid #22d3ee; border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.5), inset 0 1px 0 rgba(255,255,255,0.18);
  }
  .p-card-wrap.active .p-card {
    border-color: #facc15;
    box-shadow: 0 0 18px rgba(250,204,21,0.55), 0 6px 18px rgba(0,0,0,0.5);
  }
  .p-ava {
    width: 52px; height: 52px; border-radius: 11px; overflow: hidden; flex-shrink: 0;
    background: linear-gradient(180deg, #ea580c, #c2410c);
    border: 3px solid #fb923c; box-shadow: 0 3px 8px rgba(0,0,0,0.45);
  }
  .p-ava.p2 { background: linear-gradient(180deg, #a855f7, #6b21a8); border-color: #c084fc; }
  .p-ava img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .p-meta { display: flex; flex-direction: column; min-width: 115px; }
  .p-name { font-size: 16px; font-weight: 800; color: #fff; line-height: 1.15; }
  .p-sub  { font-size: 12px; font-weight: 700; color: #fde68a; margin-top: 2px; }
  .p-balls { display: flex; gap: 4px; margin-top: 4px; flex-wrap: wrap; min-height: 14px; }
  .mini-ball {
    width: 14px; height: 14px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
    font-size: 8px; font-weight: 900; color: #111; border: 1px solid rgba(255,255,255,0.65);
    box-shadow: inset -2px -2px 3px rgba(0,0,0,0.35);
  }
  .mini-ball.potted { opacity: 0.22; filter: grayscale(1); }
  .emote-bubble {
    position: absolute; top: 100%; margin-top: 6px; left: 50%; transform: translateX(-50%);
    background: #fff; color: #0f172a; font-weight: 800; font-size: 12px;
    padding: 5px 12px; border-radius: 14px; white-space: nowrap;
    box-shadow: 0 6px 16px rgba(0,0,0,0.45); z-index: 25;
  }

  /* ===== TITLE & MAIN MENU OVERLAYS (EXACT IMAGES 2 & 3) ===== */
  #titleOverlay {
    position: absolute; inset: 0; z-index: 16; display: flex; flex-direction: column;
    align-items: center; justify-content: space-between;
    padding: 48px 16px 26px; cursor: pointer;
  }
  #titleOverlay.hidden { display: none; }
  .brand-lockup { text-align: center; pointer-events: none; }
  .brand-lockup img { width: min(230px, 52vw); display: block; margin: 0 auto; filter: drop-shadow(0 8px 18px rgba(0,0,0,0.6)); }
  .brand-sub { font-size: 15px; font-weight: 800; color: #fff; text-shadow: 0 2px 6px rgba(0,0,0,0.85); margin-top: 2px; }
  .tap-start {
    font-size: 22px; font-weight: 900; color: #fde047;
    text-shadow: 0 3px 10px rgba(0,0,0,0.85);
    animation: pulseTap 1.4s ease-in-out infinite;
  }
  @keyframes pulseTap { 0%,100% { transform: scale(1); opacity: 0.92; } 50% { transform: scale(1.07); opacity: 1; } }

  #mainMenuOverlay {
    position: absolute; inset: 0; z-index: 17; display: none; flex-direction: column;
    align-items: center; justify-content: space-between;
    padding: 42px 16px 36px; pointer-events: none;
  }
  #mainMenuOverlay.open { display: flex; }
  .menu-stack {
    display: flex; flex-direction: column; align-items: center; gap: 10px;
    width: min(290px, 76vw); margin-bottom: auto; margin-top: auto; pointer-events: auto;
  }
  .pill-btn {
    width: 100%; height: 54px; border: 0; cursor: pointer;
    background: url('/games/8ball/assets/btn-green.webp') center/100% 100% no-repeat;
    color: #fff; font-family: inherit; font-size: 19px; font-weight: 900;
    text-shadow: 0 2px 4px rgba(0,0,0,0.45); transition: transform .12s;
  }
  .pill-btn.gold {
    background-image: url('/games/8ball/assets/btn-gold.webp');
    color: #3b1d06; text-shadow: 0 1px 0 rgba(255,255,255,0.45);
  }
  .pill-btn.sm { width: 68%; height: 42px; font-size: 15px; }
  .pill-btn:active { transform: scale(0.95); }

  /* ===== GAMEPLAY CONTROLS (ONLY VISIBLE DURING GAMEPLAY) ===== */
  .play-only { display: none; }
  body.in-game .play-only { display: flex; }

  .spin-btn {
    position: absolute; left: 14px; bottom: max(14px, env(safe-area-inset-bottom));
    width: 68px; height: 68px; border-radius: 50%; z-index: 14; cursor: pointer;
    background: radial-gradient(circle, #0d9488 55%, #064e3b 100%);
    border: 4px solid #facc15;
    box-shadow: 0 6px 18px rgba(0,0,0,0.55), 0 0 0 3px rgba(6,78,59,0.7);
    align-items: center; justify-content: center;
  }
  .spin-cue-mini {
    position: relative; width: 44px; height: 44px; border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #ffffff 0%, #e2e8f0 70%, #94a3b8 100%);
    box-shadow: inset -3px -3px 6px rgba(0,0,0,0.28), 0 2px 5px rgba(0,0,0,0.4);
  }
  .spin-dot-mini {
    position: absolute; width: 11px; height: 11px; border-radius: 50%;
    background: #dc2626; border: 1.5px solid #fff; left: 50%; top: 50%; transform: translate(-50%, -50%);
  }
  #spinPopup {
    position: absolute; left: 16px; bottom: 94px; z-index: 25;
    background: linear-gradient(180deg, #0b4a48, #062b2d);
    border: 3px solid #facc15; border-radius: 20px; padding: 14px;
    box-shadow: 0 14px 36px rgba(0,0,0,0.65); display: none; flex-direction: column; align-items: center; gap: 10px;
  }
  #spinPopup.open { display: flex; }
  #spinPad {
    position: relative; width: 136px; height: 136px; border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #ffffff 0%, #e2e8f0 68%, #94a3b8 100%);
    border: 3px solid #38bdf8; cursor: pointer; touch-action: none;
  }
  #spinDotBig {
    position: absolute; width: 20px; height: 20px; border-radius: 50%;
    background: #dc2626; border: 2.5px solid #fff; left: 50%; top: 50%;
    transform: translate(-50%, -50%); pointer-events: none;
  }

  .power-wrap {
    position: absolute; right: 14px; top: 52%; transform: translateY(-50%);
    z-index: 14; align-items: center;
  }
  #pullHint {
    background: linear-gradient(180deg, #0b4a48, #062b2d);
    border: 2.5px solid #facc15; border-radius: 20px;
    padding: 6px 14px; font-size: 13px; font-weight: 800; color: #fff;
    white-space: nowrap; box-shadow: 0 6px 16px rgba(0,0,0,0.45);
    position: absolute; right: 44px; top: -38px;
    pointer-events: none; transition: opacity .3s;
  }
  .power-track {
    position: relative; width: 30px; height: min(300px, 48vh);
    border-radius: 16px; border: 3px solid #facc15;
    background: linear-gradient(180deg, rgba(164,185,204,0.9) 0%, rgba(120,140,160,0.92) 100%);
    box-shadow: 0 8px 20px rgba(0,0,0,0.55), inset 0 2px 6px rgba(0,0,0,0.35);
    touch-action: none; cursor: ns-resize; overflow: visible;
  }
  .power-ticks {
    position: absolute; inset: 14px 4px;
    background-image: repeating-linear-gradient(to bottom, rgba(255,255,255,0.7) 0 2px, transparent 2px 26px);
    pointer-events: none;
  }
  .power-fill {
    position: absolute; left: 2px; right: 2px; bottom: 2px; height: 10%;
    border-radius: 0 0 12px 12px;
    background: url('/games/8ball/assets/track-fill.webp') center/cover no-repeat, linear-gradient(180deg, #fbbf24, #ea580c);
    pointer-events: none;
  }
  .power-knob {
    position: absolute; left: 50%; top: 8%; transform: translate(-50%, -50%);
    width: 40px; height: 40px; border-radius: 50%;
    background: radial-gradient(circle, #fed7aa 0%, #fb923c 55%, #ea580c 100%);
    border: 3px solid #fde047; box-shadow: 0 4px 12px rgba(0,0,0,0.55);
    display: flex; align-items: center; justify-content: center;
    font-size: 21px; pointer-events: none;
  }

  .bottom-right {
    position: absolute; right: 14px; bottom: max(12px, env(safe-area-inset-bottom));
    z-index: 20; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;
  }
  .view-toggle {
    display: none; background: #0f172a; border: 2.5px solid #38bdf8;
    border-radius: 20px; padding: 3px; gap: 2px;
    box-shadow: 0 6px 16px rgba(0,0,0,0.55);
  }
  body.in-game .view-toggle { display: flex; }
  .view-pill {
    border: 0; background: transparent; color: #94a3b8; font-weight: 900;
    font-size: 13px; padding: 4px 12px; border-radius: 16px; cursor: pointer;
  }
  .view-pill.active { background: linear-gradient(180deg, #4ade80, #16a34a); color: #052e16; }
  .chat-btn {
    width: 44px; height: 44px; border-radius: 50%; border: 3px solid #38bdf8;
    background: linear-gradient(180deg, #0ea5e9, #0369a1);
    color: #fff; font-size: 19px; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 16px rgba(0,0,0,0.5);
  }
  #emoteMenu {
    position: absolute; right: 66px; bottom: 14px; z-index: 25;
    background: linear-gradient(180deg, #0b4a48, #062b2d);
    border: 2.5px solid #38bdf8; border-radius: 16px; padding: 8px;
    display: none; gap: 6px; flex-wrap: wrap; width: 220px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.65);
  }
  #emoteMenu.open { display: flex; }
  .emote-opt {
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2);
    color: #fff; font-size: 12px; font-weight: 700; padding: 5px 10px; border-radius: 12px; cursor: pointer;
  }
  .emote-opt:hover { background: #facc15; color: #0f172a; }

  #toastBanner {
    position: absolute; left: 50%; bottom: 20px; transform: translateX(-50%);
    background: rgba(6,43,45,0.92); border: 2px solid #facc15; border-radius: 22px;
    padding: 8px 20px; font-size: 14px; font-weight: 800; color: #fef08a;
    z-index: 22; pointer-events: none; opacity: 0; transition: opacity .25s; white-space: nowrap;
  }
  #toastBanner.show { opacity: 1; }

  /* ===== ORANGE-HEADER GOLD-RIMMED MODALS (EXACT IMAGES 4, 6, 7) ===== */
  .modal-backdrop {
    position: fixed; inset: 0; background: rgba(6, 12, 18, 0.72);
    backdrop-filter: blur(4px); z-index: 40;
    display: none; align-items: center; justify-content: center; padding: 16px;
  }
  .modal-backdrop.open { display: flex; }
  .game-dialog {
    width: min(440px, 94vw); max-height: 92vh; overflow: visible;
    background: linear-gradient(180deg, #0b514e 0%, #053335 100%);
    border: 4px solid #facc15; border-radius: 24px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.8); position: relative;
  }
  .game-dialog.wide { width: min(640px, 95vw); }
  .dialog-header {
    background: linear-gradient(180deg, #fb923c 0%, #ea580c 100%);
    border-radius: 19px 19px 0 0; padding: 12px 20px; text-align: center;
    font-size: 22px; font-weight: 900; color: #fff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    border-bottom: 3px solid #9a3412;
  }
  .dialog-body { padding: 18px 20px 20px; text-align: center; max-height: 78vh; overflow-y: auto; }
  .close-x {
    position: absolute; top: -14px; right: -14px; width: 38px; height: 38px;
    border-radius: 50%; border: 3px solid #fde047; background: linear-gradient(180deg, #fb923c, #dc2626);
    color: #fff; font-weight: 900; font-size: 20px; cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.55); z-index: 5;
  }

  /* Choose Opponent 3-Card Grid (Exact Image 4) */
  .opp-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
  .opp-card {
    position: relative; background: rgba(4, 34, 36, 0.72);
    border: 3px solid #14b8a6; border-radius: 18px; padding: 14px 10px 12px;
    cursor: pointer; transition: all .15s ease;
  }
  .opp-card.active {
    border-color: #facc15; background: rgba(13, 82, 78, 0.9);
    box-shadow: 0 0 18px rgba(250,204,21,0.45); transform: translateY(-2px);
  }
  .opp-check {
    position: absolute; top: 8px; right: 8px; width: 24px; height: 24px; border-radius: 50%;
    background: #facc15; color: #1e1b4b; font-weight: 900; font-size: 14px;
    display: none; align-items: center; justify-content: center;
  }
  .opp-card.active .opp-check { display: flex; }
  .opp-ava {
    width: 82px; height: 82px; border-radius: 16px; margin: 0 auto 8px; overflow: hidden;
    border: 4px solid #4ade80; box-shadow: 0 4px 10px rgba(0,0,0,0.4);
  }
  .opp-ava.med { border-color: #c084fc; }
  .opp-ava.hard { border-color: #38bdf8; }
  .opp-ava img { width: 100%; height: 100%; object-fit: cover; }
  .opp-name { font-size: 20px; font-weight: 900; color: #fff; margin-bottom: 4px; }
  .opp-diff {
    display: inline-block; padding: 2px 14px; border-radius: 12px;
    font-size: 13px; font-weight: 900; color: #052e16;
    background: linear-gradient(180deg, #a3e635, #65a30d); margin-bottom: 8px;
  }
  .opp-balls { display: flex; justify-content: center; gap: 4px; }
  .opp-balls span {
    width: 18px; height: 18px; border-radius: 50%; font-size: 10px; font-weight: 900;
    color: #fff; display: inline-flex; align-items: center; justify-content: center;
    border: 1.5px solid rgba(255,255,255,0.7);
  }

  /* How To Play 3-Row Stack (Exact Image 7) */
  .how-row {
    display: flex; align-items: center; gap: 14px; text-align: left; margin-bottom: 12px;
  }
  .how-thumb {
    width: 132px; height: 74px; border-radius: 14px; overflow: hidden; flex-shrink: 0;
    border: 3px solid #facc15; box-shadow: 0 4px 10px rgba(0,0,0,0.4);
  }
  .how-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .how-label { font-size: 16px; font-weight: 900; color: #fff; line-height: 1.25; }

  .pill-row { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin: 8px 0 14px; }
  .choice-pill {
    padding: 8px 14px; border-radius: 14px; border: 2px solid rgba(255,255,255,0.22);
    background: rgba(255,255,255,0.08); color: #e2e8f0; font-weight: 800; font-size: 13px; cursor: pointer;
  }
  .choice-pill.active { background: #facc15; color: #1e1b4b; border-color: #fef08a; }

  @media (max-width: 760px) {
    .hud-players { gap: 10px; }
    .p-card { min-width: 135px; padding: 4px 8px 4px 5px; gap: 6px; }
    .p-ava { width: 36px; height: 36px; }
    .p-name { font-size: 13px; }
    .p-sub { font-size: 10px; }
    .icon-btn { width: 40px; height: 40px; font-size: 16px; }
    .opp-ava { width: 58px; height: 58px; }
    .opp-name { font-size: 15px; }
  }
</style>
</head>
<body>
<div id="stage">
  <img id="lampTop" src="/games/8ball/assets/lamp.webp" alt="">
  <div id="glWrap"></div>

  <!-- TOP HUD -->
  <div class="hud-top">
    <div>
      <button class="icon-btn btn-pause play-only" id="btnPause" title="Pause">II</button>
      <button class="icon-btn btn-back" id="btnBack" style="display:none;" title="Back">←</button>
    </div>

    <div class="hud-players" id="hudPlayers">
      <div class="p-card-wrap active" id="p1Wrap">
        <div class="turn-arrow">▼</div>
        <div class="p-card">
          <div class="p-ava"><img id="p1AvaImg" src="/games/8ball/assets/ava-milo-idle.webp" alt="P1"></div>
          <div class="p-meta">
            <div class="p-name" id="p1Name">Player 1</div>
            <div class="p-sub" id="p1Sub">Open table</div>
            <div class="p-balls" id="p1Balls"></div>
          </div>
        </div>
      </div>
      <div class="p-card-wrap" id="p2Wrap">
        <div class="turn-arrow">▼</div>
        <div class="p-card">
          <div class="p-ava p2"><img id="p2AvaImg" src="/games/8ball/assets/ava-hazel-idle.webp" alt="P2"></div>
          <div class="p-meta">
            <div class="p-name" id="p2Name">Player 2</div>
            <div class="p-sub" id="p2Sub">Open table</div>
            <div class="p-balls" id="p2Balls"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="top-right">
      <button class="icon-btn btn-sound" id="btnSound" title="Sound"><img src="/games/8ball/assets/ico-sound.webp" alt="Sound"></button>
      <button class="icon-btn btn-gear" id="btnSettings" title="Settings"><img src="/games/8ball/assets/ico-gear.webp" alt="Settings"></button>
    </div>
  </div>

  <!-- SCREEN 1: TITLE SCREEN ("Tap to start" — Exact Image 2) -->
  <div id="titleOverlay" onclick="showMainMenu()">
    <div class="brand-lockup">
      <img src="/games/8ball/assets/logo.webp" alt="Treetop Rack">
      <div class="brand-sub">3D 8-Ball Billiards</div>
    </div>
    <div class="tap-start">Tap to start</div>
  </div>

  <!-- SCREEN 2: MAIN MENU OVER LIVE 3D TABLE (Exact Image 3) -->
  <div id="mainMenuOverlay">
    <div class="brand-lockup">
      <img src="/games/8ball/assets/logo.webp" alt="Treetop Rack" style="width:min(195px,44vw);">
    </div>
    <div class="menu-stack">
      <button class="pill-btn gold" onclick="openChooseOpponent()">Play vs CPU</button>
      <button class="pill-btn" onclick="startNewGame('2p_local')">2 Players</button>
      <button class="pill-btn" onclick="startNewGame('practice')">Practice</button>
      <button class="pill-btn sm" onclick="openModal('howModal')">How to play</button>
    </div>
  </div>

  <!-- GAMEPLAY CONTROLS (Spin, Power Bar, 3D/2D) -->
  <div class="spin-btn play-only" id="spinBtn" title="Cue Ball Spin">
    <div class="spin-cue-mini"><div class="spin-dot-mini" id="spinDotMini"></div></div>
  </div>
  <div id="spinPopup">
    <div style="font-size:13px;font-weight:900;color:#fef08a;">Cue Ball Spin</div>
    <div id="spinPad"><div id="spinDotBig"></div></div>
    <button class="choice-pill" id="spinResetBtn" style="padding:5px 14px;font-size:12px;">Center Reset</button>
  </div>

  <div class="power-wrap play-only">
    <div id="pullHint">Pull down, let go</div>
    <div class="power-track" id="powerTrack">
      <div class="power-ticks"></div>
      <div class="power-fill" id="powerFill"></div>
      <div class="power-knob" id="powerKnob">🍊</div>
    </div>
  </div>

  <div class="bottom-right">
    <div class="view-toggle">
      <button class="view-pill" id="btn3D">3D</button>
      <button class="view-pill active" id="btn2D">2D</button>
    </div>
    <button class="chat-btn" id="btnChat" title="Quick Chat">✉️</button>
  </div>
  <div id="emoteMenu">
    <button class="emote-opt">Nice shot! 🎯</button>
    <button class="emote-opt">Good luck! 🍀</button>
    <button class="emote-opt">Oops! 😅</button>
    <button class="emote-opt">Play fast! ⚡</button>
    <button class="emote-opt">Amazing! 🔥</button>
    <button class="emote-opt">Rematch? 🎱</button>
  </div>

  <div id="toastBanner"></div>
</div>

<!-- SCREEN 3: CHOOSE OPPONENT MODAL (Exact Image 4) -->
<div class="modal-backdrop" id="opponentModal">
  <div class="game-dialog wide">
    <div class="dialog-header">Choose opponent</div>
    <div class="dialog-body">
      <div class="opp-grid">
        <div class="opp-card" data-opp="milo" data-diff="easy" data-ava="/games/8ball/assets/ava-milo-idle.webp" onclick="selectOpponent(this)">
          <div class="opp-check">✓</div>
          <div class="opp-ava"><img src="/games/8ball/assets/ava-milo-idle.webp" alt="Milo"></div>
          <div class="opp-name">Milo</div>
          <div class="opp-diff">Easy</div>
          <div class="opp-balls"><span style="background:#eab308;color:#111;">1</span></div>
        </div>
        <div class="opp-card active" data-opp="hazel" data-diff="medium" data-ava="/games/8ball/assets/ava-hazel-idle.webp" onclick="selectOpponent(this)">
          <div class="opp-check">✓</div>
          <div class="opp-ava med"><img src="/games/8ball/assets/ava-hazel-idle.webp" alt="Hazel"></div>
          <div class="opp-name">Hazel</div>
          <div class="opp-diff">Medium</div>
          <div class="opp-balls"><span style="background:#2563eb;">2</span><span style="background:#dc2626;">3</span></div>
        </div>
        <div class="opp-card" data-opp="bruno" data-diff="hard" data-ava="/games/8ball/assets/ava-bruno-idle.webp" onclick="selectOpponent(this)">
          <div class="opp-check">✓</div>
          <div class="opp-ava hard"><img src="/games/8ball/assets/ava-bruno-idle.webp" alt="Bruno"></div>
          <div class="opp-name">Bruno</div>
          <div class="opp-diff">Hard</div>
          <div class="opp-balls"><span style="background:#7c3aed;">4</span><span style="background:#ea580c;">5</span><span style="background:#16a34a;">6</span></div>
        </div>
      </div>
      <button class="pill-btn gold" style="max-width:260px;" onclick="closeModal('opponentModal'); startNewGame('vs_cpu');">Play</button>
    </div>
  </div>
</div>

<!-- PAUSED MODAL (Exact Image 6) -->
<div class="modal-backdrop" id="pauseModal">
  <div class="game-dialog" style="width:min(360px,90vw);">
    <div class="dialog-header">Paused</div>
    <div class="dialog-body" style="display:flex;flex-direction:column;gap:10px;">
      <button class="pill-btn gold" onclick="closeModal('pauseModal')">Resume</button>
      <button class="pill-btn" onclick="closeModal('pauseModal'); startNewGame(gameMode);">Restart</button>
      <button class="pill-btn" onclick="closeModal('pauseModal'); returnToMainMenu();">Menu</button>
    </div>
  </div>
</div>

<!-- HOW TO PLAY MODAL (Exact Image 7: All 3 visual rows!) -->
<div class="modal-backdrop" id="howModal">
  <div class="game-dialog" style="width:min(420px,94vw);">
    <button class="close-x" onclick="closeModal('howModal')">×</button>
    <div class="dialog-header">How to play</div>
    <div class="dialog-body">
      <div class="how-row">
        <div class="how-thumb"><img src="/games/8ball/assets/how-1.webp" alt="Drag to aim"></div>
        <div class="how-label">Drag to aim</div>
      </div>
      <div class="how-row">
        <div class="how-thumb"><img src="/games/8ball/assets/how-2.webp" alt="Pull bar"></div>
        <div class="how-label">Pull the bar down,<br>let go to shoot</div>
      </div>
      <div class="how-row">
        <div class="how-thumb"><img src="/games/8ball/assets/how-3.webp" alt="Pocket group"></div>
        <div class="how-label">Pocket your group,<br>then the 8</div>
      </div>
      <button class="pill-btn gold" style="margin-top:6px;" onclick="closeModal('howModal')">Got it</button>
    </div>
  </div>
</div>

<!-- SETTINGS MODAL -->
<div class="modal-backdrop" id="settingsModal">
  <div class="game-dialog" style="width:min(420px,92vw);">
    <button class="close-x" onclick="closeModal('settingsModal')">×</button>
    <div class="dialog-header">Settings</div>
    <div class="dialog-body">
      <div style="font-size:13px;font-weight:800;color:#99f6e4;margin-bottom:4px;">Table Felt Theme</div>
      <div class="pill-row" id="themePicker">
        <button class="choice-pill active" data-theme="blue">Blue Wood</button>
        <button class="choice-pill" data-theme="black">Black Obsidian</button>
        <button class="choice-pill" data-theme="green">Classic Green</button>
      </div>
      <div style="font-size:13px;font-weight:800;color:#99f6e4;margin-bottom:4px;">Camera View</div>
      <div class="pill-row" id="viewPicker">
        <button class="choice-pill" data-view="3d">3D Behind Cue</button>
        <button class="choice-pill active" data-view="2d">2D Overhead</button>
      </div>
      <button class="pill-btn gold" style="margin-top:6px;" onclick="closeModal('settingsModal')">Done</button>
    </div>
  </div>
</div>

<!-- WINNER MODAL -->
<div class="modal-backdrop" id="winModal">
  <div class="game-dialog" style="width:min(380px,92vw);">
    <div class="dialog-header" id="winTitle">Player 1 Wins!</div>
    <div class="dialog-body" style="display:flex;flex-direction:column;gap:10px;">
      <div style="font-size:48px;">🏆</div>
      <p id="winSub" style="font-size:14px;color:#cbd5e1;margin:0 0 8px;">8-Ball pocketed cleanly!</p>
      <button class="pill-btn gold" onclick="closeModal('winModal'); startNewGame(gameMode);">Play Again</button>
      <button class="pill-btn" onclick="closeModal('winModal'); returnToMainMenu();">Menu</button>
    </div>
  </div>
</div>

<script>
const SERVER_CFG = @json($gameConfig ?? null);
const LIVE_PLAYERS = @json($livePlayers ?? []);
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ===== WEB AUDIO SOUND =====
let audioCtx = null, soundOn = true;
function ensureAudio() {
  if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  }
}
function playClack(intensity = 0.6, pitch = 740) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const osc = audioCtx.createOscillator(), gain = audioCtx.createGain();
  osc.type = 'triangle';
  osc.frequency.setValueAtTime(pitch + Math.random() * 160, t);
  osc.frequency.exponentialRampToValueAtTime(170, t + 0.045);
  gain.gain.setValueAtTime(Math.min(0.28, intensity * 0.26), t);
  gain.gain.exponentialRampToValueAtTime(0.001, t + 0.055);
  osc.connect(gain).connect(audioCtx.destination);
  osc.start(t); osc.stop(t + 0.06);
}
function playPocketSound() {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const osc = audioCtx.createOscillator(), gain = audioCtx.createGain();
  osc.type = 'sine';
  osc.frequency.setValueAtTime(240, t);
  osc.frequency.exponentialRampToValueAtTime(70, t + 0.16);
  gain.gain.setValueAtTime(0.26, t);
  gain.gain.exponentialRampToValueAtTime(0.001, t + 0.18);
  osc.connect(gain).connect(audioCtx.destination);
  osc.start(t); osc.stop(t + 0.19);
}

// ===== THREE.JS 3D SCENE SETUP =====
const HALF_L = 5.0, HALF_W = 2.5, BALL_R = 0.165, POCKET_R = 0.28;
const POCKETS = [
  { x: -HALF_L + 0.05, z: -HALF_W + 0.05 },
  { x: 0,              z: -HALF_W - 0.06 },
  { x:  HALF_L - 0.05, z: -HALF_W + 0.05 },
  { x: -HALF_L + 0.05, z:  HALF_W - 0.05 },
  { x: 0,              z:  HALF_W + 0.06 },
  { x:  HALF_L - 0.05, z:  HALF_W - 0.05 },
];

const glWrap = document.getElementById('glWrap');
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(34, window.innerWidth / window.innerHeight, 0.1, 80);
const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(Math.min(2, window.devicePixelRatio || 1));
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.15;
glWrap.appendChild(renderer.domElement);

scene.add(new THREE.AmbientLight(0xffffff, 0.78));
const mainLight = new THREE.DirectionalLight(0xfff9eb, 1.32);
mainLight.position.set(1.0, 11.5, 2.2);
mainLight.castShadow = true;
mainLight.shadow.mapSize.set(2048, 2048);
mainLight.shadow.camera.left = -7; mainLight.shadow.camera.right = 7;
mainLight.shadow.camera.top = 5;   mainLight.shadow.camera.bottom = -5;
mainLight.shadow.bias = -0.0005;
scene.add(mainLight);

const texLoader = new THREE.TextureLoader();
const feltTex = texLoader.load('/games/8ball/assets/felt.webp');
feltTex.wrapS = feltTex.wrapT = THREE.RepeatWrapping;
feltTex.repeat.set(4, 2);
feltTex.colorSpace = THREE.SRGBColorSpace;

const woodTex = texLoader.load('/games/8ball/assets/wood.webp');
woodTex.wrapS = woodTex.wrapT = THREE.RepeatWrapping;
woodTex.repeat.set(3, 1);
woodTex.colorSpace = THREE.SRGBColorSpace;

const cueTex = texLoader.load('/games/8ball/assets/cue.webp');
cueTex.colorSpace = THREE.SRGBColorSpace;

// ===== BUILD SLEEK 3D POOL TABLE (EXACT TREETOP RACK PROPORTIONS!) =====
const tableGroup = new THREE.Group();
scene.add(tableGroup);

const feltMat = new THREE.MeshStandardMaterial({ map: feltTex, color: 0x6ec9ff, roughness: 0.86, metalness: 0.04 });
const feltMesh = new THREE.Mesh(new THREE.PlaneGeometry(HALF_L * 2 + 0.16, HALF_W * 2 + 0.16), feltMat);
feltMesh.rotation.x = -Math.PI / 2;
feltMesh.receiveShadow = true;
tableGroup.add(feltMesh);

// Kitchen break line (glowing white-cyan)
const headLine = new THREE.Mesh(
  new THREE.PlaneGeometry(0.045, HALF_W * 2),
  new THREE.MeshBasicMaterial({ color: 0xe0f2fe, transparent: true, opacity: 0.78, depthWrite: false })
);
headLine.rotation.x = -Math.PI / 2;
headLine.position.set(-HALF_L * 0.5, 0.005, 0);
tableGroup.add(headLine);

const railMat = new THREE.MeshStandardMaterial({ map: woodTex, color: 0xffffff, roughness: 0.34, metalness: 0.08 });
const cushionMat = new THREE.MeshStandardMaterial({ color: 0x1e88e5, roughness: 0.75, metalness: 0.04 });
const apronMat = new THREE.MeshStandardMaterial({ map: woodTex, color: 0xb45309, roughness: 0.48, metalness: 0.08 });

const railW = 0.44, railH = 0.28;
function addBox(w, h, d, x, y, z, mat) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  tableGroup.add(m); return m;
}
// 4 Wooden/Black Outer Rails
addBox(HALF_L * 2 + railW * 2, railH, railW, 0, railH * 0.42, -HALF_W - railW * 0.5, railMat);
addBox(HALF_L * 2 + railW * 2, railH, railW, 0, railH * 0.42,  HALF_W + railW * 0.5, railMat);
addBox(railW, railH, HALF_W * 2, -HALF_L - railW * 0.5, railH * 0.42, 0, railMat);
addBox(railW, railH, HALF_W * 2,  HALF_L + railW * 0.5, railH * 0.42, 0, railMat);
// Cabinet Apron & 4 Wooden Legs
addBox(HALF_L * 2 + railW * 1.8, 0.55, HALF_W * 2 + railW * 1.8, 0, -0.30, 0, apronMat);
for (const lx of [-4.1, 4.1]) for (const lz of [-2.0, 2.0]) {
  const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.18, 1.8, 16), apronMat);
  leg.position.set(lx, -1.35, lz);
  tableGroup.add(leg);
}

// Inner Cushions
const cH = 0.19, cD = 0.15;
addBox(HALF_L - 0.62, cH, cD, -HALF_L * 0.5, cH * 0.5, -HALF_W - cD * 0.25, cushionMat);
addBox(HALF_L - 0.62, cH, cD,  HALF_L * 0.5, cH * 0.5, -HALF_W - cD * 0.25, cushionMat);
addBox(HALF_L - 0.62, cH, cD, -HALF_L * 0.5, cH * 0.5,  HALF_W + cD * 0.25, cushionMat);
addBox(HALF_L - 0.62, cH, cD,  HALF_L * 0.5, cH * 0.5,  HALF_W + cD * 0.25, cushionMat);
addBox(cD, cH, HALF_W * 2 - 0.66, -HALF_L - cD * 0.25, cH * 0.5, 0, cushionMat);
addBox(cD, cH, HALF_W * 2 - 0.66,  HALF_L + cD * 0.25, cH * 0.5, 0, cushionMat);

// 18 White Diamond Inlays
const diaGeo = new THREE.PlaneGeometry(0.12, 0.12);
const diaMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
function addDia(x, z) {
  const d = new THREE.Mesh(diaGeo, diaMat);
  d.rotation.x = -Math.PI / 2; d.rotation.z = Math.PI / 4;
  d.position.set(x, railH * 0.92 + 0.012, z);
  tableGroup.add(d);
}
for (const x of [-3.75, -2.5, -1.25, 1.25, 2.5, 3.75]) {
  addDia(x, -HALF_W - railW * 0.52); addDia(x, HALF_W + railW * 0.52);
}
for (const z of [-1.25, 0, 1.25]) {
  addDia(-HALF_L - railW * 0.52, z); addDia(HALF_L + railW * 0.52, z);
}

// Sleek Low-Profile Olive-Green Corner & Side Pocket Castings (NOT giant round cylinders!)
const pocketCastMat = new THREE.MeshStandardMaterial({ color: 0x7c9742, roughness: 0.36, metalness: 0.22 });
const holeMat = new THREE.MeshBasicMaterial({ color: 0x06080a });

POCKETS.forEach((pk, idx) => {
  const isMid = (idx === 1 || idx === 4);
  if (isMid) {
    // Sleek rectangular-rounded side pocket cap
    const cap = new THREE.Mesh(new THREE.BoxGeometry(0.72, railH + 0.04, 0.54), pocketCastMat);
    cap.position.set(pk.x, railH * 0.44, pk.z < 0 ? -HALF_W - 0.25 : HALF_W + 0.25);
    tableGroup.add(cap);
  } else {
    // Sleek L-shaped corner pocket cap hugging outer corner
    const sx = pk.x < 0 ? -1 : 1, sz = pk.z < 0 ? -1 : 1;
    const armA = new THREE.Mesh(new THREE.BoxGeometry(0.82, railH + 0.04, 0.48), pocketCastMat);
    armA.position.set(sx * (HALF_L + 0.08), railH * 0.44, sz * (HALF_W + 0.24));
    tableGroup.add(armA);
    const armB = new THREE.Mesh(new THREE.BoxGeometry(0.48, railH + 0.04, 0.82), pocketCastMat);
    armB.position.set(sx * (HALF_L + 0.24), railH * 0.44, sz * (HALF_W + 0.08));
    tableGroup.add(armB);
  }
  // Crisp dark pocket hole
  const hole = new THREE.Mesh(new THREE.CylinderGeometry(POCKET_R, POCKET_R * 0.9, railH + 0.06, 24), holeMat);
  hole.position.set(pk.x, railH * 0.44, pk.z);
  tableGroup.add(hole);
});

// ===== 16 REAL 3D ROLLING BILLIARD BALLS =====
const ballGeo = new THREE.SphereGeometry(BALL_R, 36, 28);
const shadowGeo = new THREE.CircleGeometry(BALL_R * 1.12, 24);
const shadowMat = new THREE.MeshBasicMaterial({ color: 0x000000, transparent: true, opacity: 0.34, depthWrite: false });
const BALL_HEX = ['#ffffff','#eab308','#2563eb','#dc2626','#7c3aed','#ea580c','#16a34a','#7f1d1d','#111827','#eab308','#2563eb','#dc2626','#7c3aed','#ea580c','#16a34a','#7f1d1d'];

let balls = [];
for (let i = 0; i <= 15; i++) {
  const bTex = texLoader.load(`/games/8ball/assets/ball-${i}.webp`);
  bTex.colorSpace = THREE.SRGBColorSpace;
  const mat = new THREE.MeshPhysicalMaterial({
    map: bTex, roughness: 0.12, metalness: 0.04, clearcoat: 1.0, clearcoatRoughness: 0.06
  });
  const mesh = new THREE.Mesh(ballGeo, mat);
  mesh.castShadow = true; mesh.receiveShadow = true;
  scene.add(mesh);

  const sh = new THREE.Mesh(shadowGeo, shadowMat);
  sh.rotation.x = -Math.PI / 2; sh.position.y = 0.004;
  scene.add(sh);
  balls.push({ num: i, x: 0, z: 0, vx: 0, vz: 0, potted: false, mesh, shadow: sh });
}

// ===== 3D CUE STICK (FIXED ORIENTATION: THIN BLUE TIP POINTS AT CUE BALL!) =====
const cueLen = 3.9;
// CylinderGeometry(radiusTop=butt, radiusBottom=tip) -> cue.webp has butt at top, blue tip at bottom!
// rotateZ(+Math.PI/2) puts bottom(tip) at +X (toward cue ball) and top(butt) at -X (behind player)!
const cueGeo = new THREE.CylinderGeometry(0.062, 0.026, cueLen, 20);
cueGeo.rotateZ(Math.PI / 2);
const cueMat = new THREE.MeshStandardMaterial({ map: cueTex, roughness: 0.30, metalness: 0.08 });
const cueMesh = new THREE.Mesh(cueGeo, cueMat);
cueMesh.castShadow = true;
scene.add(cueMesh);

// ===== AIM LASER, CUE RING & GHOST BALL =====
const cueRing = new THREE.Mesh(
  new THREE.RingGeometry(BALL_R * 1.65, BALL_R * 1.98, 48),
  new THREE.MeshBasicMaterial({ color: 0xe0f2fe, transparent: true, opacity: 0.88, side: THREE.DoubleSide, depthWrite: false })
);
cueRing.rotation.x = -Math.PI / 2; cueRing.position.y = 0.012;
scene.add(cueRing);

const aimLine = new THREE.Line(
  new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(), new THREE.Vector3()]),
  new THREE.LineBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.94 })
);
scene.add(aimLine);

const deflLine = new THREE.Line(
  new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(), new THREE.Vector3()]),
  new THREE.LineBasicMaterial({ color: 0xfacc15, transparent: true, opacity: 0.92 })
);
scene.add(deflLine);

const ghostSphere = new THREE.Mesh(
  new THREE.SphereGeometry(BALL_R, 24, 18),
  new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.25, depthWrite: false })
);
scene.add(ghostSphere);

const ghostRing = new THREE.Mesh(
  new THREE.RingGeometry(BALL_R * 0.95, BALL_R * 1.15, 32),
  new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.8, side: THREE.DoubleSide, depthWrite: false })
);
ghostRing.rotation.x = -Math.PI / 2; ghostRing.position.y = 0.014;
scene.add(ghostRing);

// ===== THEME SWITCHING =====
let tableTheme = 'blue';
function applyTheme(theme) {
  tableTheme = theme;
  if (theme === 'black') {
    feltMat.color.setHex(0x3a3e42);
    railMat.map = null; railMat.color.setHex(0x111315); railMat.needsUpdate = true;
    apronMat.map = null; apronMat.color.setHex(0x0a0b0d); apronMat.needsUpdate = true;
    cushionMat.color.setHex(0x232629);
    cueRing.material.color.setHex(0xfde68a);
  } else if (theme === 'blue') {
    feltMat.color.setHex(0x7dd3fc);
    railMat.map = woodTex; railMat.color.setHex(0xffffff); railMat.needsUpdate = true;
    apronMat.map = woodTex; apronMat.color.setHex(0xb45309); apronMat.needsUpdate = true;
    cushionMat.color.setHex(0x1e88e5);
    cueRing.material.color.setHex(0xe0f2fe);
  } else {
    feltMat.color.setHex(0x22c55e);
    railMat.map = woodTex; railMat.color.setHex(0xd97706); railMat.needsUpdate = true;
    apronMat.map = woodTex; apronMat.color.setHex(0x78350f); apronMat.needsUpdate = true;
    cushionMat.color.setHex(0x15803d);
    cueRing.material.color.setHex(0xfef08a);
  }
  document.querySelectorAll('#themePicker .choice-pill').forEach(b => b.classList.toggle('active', b.dataset.theme === theme));
}

// ===== SCREEN NAVIGATION (TITLE -> MENU -> OPPONENT -> GAME) =====
let screenState = 'title'; // title, menu, playing
let viewMode = '2d';
let gameMode = 'vs_cpu';
let selectedOpp = { name: 'Hazel', diff: 'medium', ava: '/games/8ball/assets/ava-hazel-idle.webp' };
let currentMatchCode = null;
let turn = 1, state = 'demo';
let aimAngle = 0, power = 0, spin = { x: 0, y: 0 };
let p1Group = null, p2Group = null, shotPotted = [], firstHitBall = null;
let p1Avatar = LIVE_PLAYERS[0]?.avatar || '/games/8ball/assets/ava-milo-idle.webp';

function showMainMenu() {
  ensureAudio();
  screenState = 'menu';
  document.body.classList.remove('in-game');
  document.getElementById('titleOverlay').classList.add('hidden');
  document.getElementById('mainMenuOverlay').classList.add('open');
  document.getElementById('hudPlayers').classList.remove('show');
  document.getElementById('btnBack').style.display = 'none';
}
function returnToMainMenu() {
  closeModal('pauseModal'); closeModal('winModal');
  state = 'demo';
  showMainMenu();
}
function openChooseOpponent() {
  document.getElementById('mainMenuOverlay').classList.remove('open');
  document.getElementById('btnBack').style.display = 'flex';
  openModal('opponentModal');
}
document.getElementById('btnBack').onclick = () => {
  closeModal('opponentModal');
  showMainMenu();
};
function selectOpponent(card) {
  document.querySelectorAll('.opp-card').forEach(c => c.classList.remove('active'));
  card.classList.add('active');
  selectedOpp = {
    name: card.querySelector('.opp-name').textContent,
    diff: card.dataset.diff,
    ava: card.dataset.ava
  };
}

function rackBalls() {
  const cue = balls[0];
  cue.x = -HALF_L * 0.5; cue.z = 0; cue.vx = 0; cue.vz = 0; cue.potted = false;
  cue.mesh.quaternion.set(0, 0, 0, 1);

  const order = [1, 10, 3, 2, 8, 12, 6, 11, 5, 13, 9, 4, 14, 7, 15];
  const sp = BALL_R * 2.04, dx = sp * Math.cos(Math.PI / 6);
  let idx = 0;
  for (let row = 0; row < 5; row++) {
    for (let col = 0; col <= row; col++) {
      const b = balls[order[idx++]];
      b.x = 2.35 + row * dx; b.z = (col - row / 2) * sp;
      b.vx = 0; b.vz = 0; b.potted = false;
      b.mesh.quaternion.setFromEuler(new THREE.Euler(0.3, -Math.PI / 2, 0));
    }
  }
  syncBallMeshes();
}

function scatterDemoBalls() {
  rackBalls();
  // Scatter a few balls nicely for the Title/Menu background (exact Images 2 & 3!)
  const demoPos = [
    [0, -1.8, 1.5], [1, 1.2, -1.0], [2, -1.1, 1.5], [3, 2.2, 0.9], [4, -1.5, -1.3],
    [5, 2.8, 0.1], [6, 2.6, 0.4], [7, 2.0, -0.3], [8, 2.2, 0.0], [9, 0.0, 0.1],
    [10, 2.3, 0.4], [11, 1.1, -1.8], [12, 3.6, 0.5], [13, 2.8, -0.5], [14, 2.0, -0.35], [15, 3.1, 0.2]
  ];
  for (const [n, x, z] of demoPos) {
    balls[n].x = x; balls[n].z = z; balls[n].potted = false;
  }
  aimAngle = 0.05;
  syncBallMeshes();
}

function syncBallMeshes() {
  for (const b of balls) {
    b.mesh.visible = !b.potted; b.shadow.visible = !b.potted;
    if (!b.potted) {
      b.mesh.position.set(b.x, BALL_R, b.z);
      b.shadow.position.set(b.x + 0.03, 0.004, b.z + 0.04);
    }
  }
}

async function startNewGame(mode) {
  gameMode = mode || 'vs_cpu';
  screenState = 'playing';
  document.body.classList.add('in-game');
  document.getElementById('titleOverlay').classList.add('hidden');
  document.getElementById('mainMenuOverlay').classList.remove('open');
  document.getElementById('btnBack').style.display = 'none';
  document.getElementById('hudPlayers').classList.add('show');

  rackBalls();
  turn = 1; state = 'aim'; aimAngle = 0; power = 0;
  spin = { x: 0, y: 0 }; updateSpinUI();
  p1Group = null; p2Group = null; shotPotted = []; firstHitBall = null;
  document.getElementById('pullHint').style.opacity = '1';

  const p1Name = gameMode === 'practice' ? 'Practice' : (LIVE_PLAYERS[0]?.name || 'Player 1');
  const p2Name = gameMode === 'vs_cpu' ? selectedOpp.name : (LIVE_PLAYERS[1]?.name || 'Player 2');
  const p2Ava = gameMode === 'vs_cpu' ? selectedOpp.ava : (LIVE_PLAYERS[1]?.avatar || '/games/8ball/assets/ava-hazel-idle.webp');
  document.getElementById('p1Name').textContent = p1Name;
  document.getElementById('p2Name').textContent = p2Name;
  document.getElementById('p1AvaImg').src = p1Avatar;
  document.getElementById('p2AvaImg').src = p2Ava;
  document.getElementById('p2Wrap').style.display = gameMode === 'practice' ? 'none' : 'flex';
  updateHUD();

  try {
    const res = await fetch('/api/8ball/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        mode: gameMode, player1_name: p1Name, player2_name: p2Name,
        player1_avatar: p1Avatar, player2_avatar: p2Ava,
        table_theme: tableTheme, view_mode: viewMode
      })
    });
    const json = await res.json();
    if (json?.data?.match_code) currentMatchCode = json.data.match_code;
  } catch (_) {}
}

function updateHUD() {
  document.getElementById('p1Wrap').classList.toggle('active', turn === 1);
  document.getElementById('p2Wrap').classList.toggle('active', turn === 2);
  const lbl = g => g === 'solids' ? 'Solids (1-7)' : (g === 'stripes' ? 'Stripes (9-15)' : 'Open table');
  document.getElementById('p1Sub').textContent = gameMode === 'practice' ? '' : lbl(p1Group);
  document.getElementById('p2Sub').textContent = lbl(p2Group);
  renderMiniBalls('p1Balls', p1Group);
  renderMiniBalls('p2Balls', p2Group);
}
function renderMiniBalls(id, grp) {
  const el = document.getElementById(id); el.innerHTML = '';
  if (!grp) return;
  const nums = grp === 'solids' ? [1,2,3,4,5,6,7] : [9,10,11,12,13,14,15];
  for (const n of nums) {
    const sp = document.createElement('span');
    sp.className = 'mini-ball' + (balls[n].potted ? ' potted' : '');
    sp.style.background = n > 8 ? `linear-gradient(#fff 22%, ${BALL_HEX[n]} 22% 78%, #fff 78%)` : BALL_HEX[n];
    sp.textContent = n; el.appendChild(sp);
  }
}
function toast(msg) {
  const el = document.getElementById('toastBanner');
  el.textContent = msg; el.classList.add('show');
  clearTimeout(toast._t); toast._t = setTimeout(() => el.classList.remove('show'), 2500);
}

// ===== PHYSICS & 3D ROLLING =====
const rollAxis = new THREE.Vector3(), rollQuat = new THREE.Quaternion();
function fireShot(pwr) {
  const cue = balls[0]; if (cue.potted) return;
  const speed = 0.055 + Math.max(0.06, pwr) * 0.34;
  cue.vx = Math.cos(aimAngle) * speed; cue.vz = Math.sin(aimAngle) * speed;
  cue.spinX = spin.x; cue.spinY = spin.y;
  state = 'move'; shotPotted = []; firstHitBall = null;
  document.getElementById('pullHint').style.opacity = '0';
  playClack(0.45 + pwr * 0.55, 560);
}

function stepPhysics() {
  const SUB = 6;
  for (let s = 0; s < SUB; s++) {
    for (const b of balls) {
      if (b.potted) continue;
      const dx = b.vx / SUB, dz = b.vz / SUB;
      b.x += dx; b.z += dz;
      const dist = Math.hypot(dx, dz);
      if (dist > 1e-6) {
        rollAxis.set(dz / dist, 0, -dx / dist);
        rollQuat.setFromAxisAngle(rollAxis, dist / BALL_R);
        b.mesh.quaternion.premultiply(rollQuat);
      }
      for (const pk of POCKETS) {
        if (Math.hypot(b.x - pk.x, b.z - pk.z) < POCKET_R) {
          b.potted = true; b.vx = 0; b.vz = 0; shotPotted.push(b.num); playPocketSound(); break;
        }
      }
      if (b.potted) continue;
      let rail = false;
      if (b.x < -HALF_L + BALL_R) { b.x = -HALF_L + BALL_R; b.vx = Math.abs(b.vx) * 0.84; rail = true; }
      if (b.x >  HALF_L - BALL_R) { b.x =  HALF_L - BALL_R; b.vx = -Math.abs(b.vx) * 0.84; rail = true; }
      if (b.z < -HALF_W + BALL_R) { b.z = -HALF_W + BALL_R; b.vz = Math.abs(b.vz) * 0.84; rail = true; }
      if (b.z >  HALF_W - BALL_R) { b.z =  HALF_W - BALL_R; b.vz = -Math.abs(b.vz) * 0.84; rail = true; }
      if (rail) {
        if (b.num === 0 && b.spinX) { b.vz += b.spinX * 0.025; b.spinX *= 0.4; }
        playClack(Math.hypot(b.vx, b.vz) * 2.4, 390);
      }
    }
    for (let i = 0; i < balls.length; i++) {
      const a = balls[i]; if (a.potted) continue;
      for (let j = i + 1; j < balls.length; j++) {
        const b = balls[j]; if (b.potted) continue;
        const dx = b.x - a.x, dz = b.z - a.z, d = Math.hypot(dx, dz), minD = BALL_R * 2;
        if (d > 0 && d < minD) {
          const nx = dx / d, nz = dz / d, ov = (minD - d) * 0.51;
          a.x -= nx * ov; a.z -= nz * ov; b.x += nx * ov; b.z += nz * ov;
          const vn = (b.vx - a.vx) * nx + (b.vz - a.vz) * nz;
          if (vn < 0) {
            const imp = -vn * 0.96;
            a.vx -= imp * nx; a.vz -= imp * nz; b.vx += imp * nx; b.vz += imp * nz;
            if (a.num === 0) {
              if (firstHitBall === null) firstHitBall = b.num;
              if (a.spinY) { a.vx += nx * (-a.spinY) * Math.abs(vn) * 0.36; a.vz += nz * (-a.spinY) * Math.abs(vn) * 0.36; a.spinY *= 0.2; }
            }
            playClack(Math.min(1, Math.abs(vn) * 3.5), 780);
          }
        }
      }
    }
  }
  let moving = false;
  for (const b of balls) {
    if (b.potted) continue;
    const sp = Math.hypot(b.vx, b.vz), nsp = Math.max(0, sp * 0.986 - 0.00042);
    if (sp > 0) { b.vx *= nsp / sp; b.vz *= nsp / sp; }
    if (nsp > 0.0003) moving = true;
  }
  syncBallMeshes();
  if (!moving) onShotFinished();
}

function onShotFinished() {
  const scratch = shotPotted.includes(0), potted8 = shotPotted.includes(8);
  const solidsPotted = shotPotted.filter(n => n >= 1 && n <= 7);
  const stripesPotted = shotPotted.filter(n => n >= 9 && n <= 15);
  let foul = scratch || firstHitBall === null;

  if (currentMatchCode) {
    fetch(`/api/8ball/matches/${currentMatchCode}/shot`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        player_slot: turn, angle: aimAngle, power: power || 0.5,
        spin_x: spin.x, spin_y: spin.y, potted_balls: shotPotted, is_foul: foul,
        player1_group: p1Group, player2_group: p2Group,
        potted_solids: balls.filter(b => b.num >= 1 && b.num <= 7 && b.potted).length,
        potted_stripes: balls.filter(b => b.num >= 9 && b.num <= 15 && b.potted).length
      })
    }).catch(() => {});
  }

  if (gameMode === 'practice') {
    if (scratch) { respawnCueBall(); toast('Cue ball reset!'); }
    if (balls.filter(b => b.num > 0 && !b.potted).length === 0) { setTimeout(() => startNewGame('practice'), 1100); return; }
    state = 'aim'; updateHUD(); return;
  }

  const myGroup = turn === 1 ? p1Group : p2Group;
  const myRem = myGroup ? balls.filter(b => !b.potted && (myGroup === 'solids' ? (b.num >= 1 && b.num <= 7) : (b.num >= 9 && b.num <= 15))).length : 7;
  if (potted8) {
    const won = !scratch && myGroup !== null && myRem === 0;
    finishGame(won ? turn : (turn === 1 ? 2 : 1), won ? '8-Ball pocketed cleanly!' : 'Early 8-Ball or scratch!');
    return;
  }

  let keepTurn = false;
  if (!foul && myGroup === null && (solidsPotted.length > 0 || stripesPotted.length > 0)) {
    const chosen = solidsPotted.length >= stripesPotted.length ? 'solids' : 'stripes';
    const other = chosen === 'solids' ? 'stripes' : 'solids';
    if (turn === 1) { p1Group = chosen; p2Group = other; } else { p2Group = chosen; p1Group = other; }
    keepTurn = true;
    toast(`${turn === 1 ? document.getElementById('p1Name').textContent : document.getElementById('p2Name').textContent} takes ${chosen.toUpperCase()}!`);
  } else if (!foul && myGroup !== null) {
    if ((myGroup === 'solids' ? solidsPotted.length : stripesPotted.length) > 0) keepTurn = true;
  }

  if (scratch) respawnCueBall();
  if (foul) {
    turn = turn === 1 ? 2 : 1;
    toast(`Foul! Ball in hand`);
    state = (gameMode === 'vs_cpu' && turn === 2) ? 'ai' : 'place';
  } else if (!keepTurn) {
    turn = turn === 1 ? 2 : 1;
    state = (gameMode === 'vs_cpu' && turn === 2) ? 'ai' : 'aim';
  } else {
    state = (gameMode === 'vs_cpu' && turn === 2) ? 'ai' : 'aim';
  }
  updateHUD();
  if (state === 'ai') setTimeout(runCpuTurn, 850);
}

function respawnCueBall() {
  const cue = balls[0]; cue.potted = false; cue.vx = 0; cue.vz = 0; cue.x = -HALF_L * 0.5; cue.z = 0; syncBallMeshes();
}
function finishGame(winnerSlot, reason) {
  state = 'over';
  const wName = winnerSlot === 1 ? document.getElementById('p1Name').textContent : document.getElementById('p2Name').textContent;
  document.getElementById('winTitle').textContent = `${wName} Wins!`;
  document.getElementById('winSub').textContent = reason;
  openModal('winModal');
  if (currentMatchCode) {
    fetch(`/api/8ball/matches/${currentMatchCode}/finish`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ winner_slot: winnerSlot })
    }).catch(() => {});
  }
}

function runCpuTurn() {
  if (state !== 'ai') return;
  const cue = balls[0];
  let targets = balls.filter(b => {
    if (b.potted || b.num === 0) return false;
    if (p2Group === 'solids') return b.num >= 1 && b.num <= 7;
    if (p2Group === 'stripes') return b.num >= 9 && b.num <= 15;
    return b.num !== 8;
  });
  if (!targets.length) targets = balls.filter(b => !b.potted && b.num === 8);
  if (!targets.length) { state = 'aim'; return; }

  let best = null;
  for (const t of targets) {
    for (const pk of POCKETS) {
      const d2 = Math.hypot(pk.x - t.x, pk.z - t.z);
      const ux = (pk.x - t.x) / d2, uz = (pk.z - t.z) / d2;
      const gx = t.x - ux * (BALL_R * 2), gz = t.z - uz * (BALL_R * 2);
      const d1 = Math.hypot(gx - cue.x, gz - cue.z);
      const cut = ((gx - cue.x) * ux + (gz - cue.z) * uz) / (d1 || 1);
      if (cut < 0.35) continue;
      const sc = (cut * cut * 10) / (d1 + d2);
      if (!best || sc > best.sc) best = { sc, ang: Math.atan2(gz - cue.z, gx - cue.x), pwr: Math.min(0.85, 0.38 + (d1 + d2) / 14) };
    }
  }
  if (!best) {
    const t = targets[Math.floor(Math.random() * targets.length)];
    best = { ang: Math.atan2(t.z - cue.z, t.x - cue.x), pwr: 0.65 };
  }
  const jitter = selectedOpp.diff === 'easy' ? 0.08 : (selectedOpp.diff === 'hard' ? 0.012 : 0.035);
  aimAngle = best.ang + (Math.random() - 0.5) * jitter;
  power = best.pwr;
  setTimeout(() => { if (state === 'ai') fireShot(best.pwr); }, 650);
}

// ===== AIM LASER, CUE STICK & CAMERA =====
const camPosTarget = new THREE.Vector3(0, 8.6, 6.2), camLookTarget = new THREE.Vector3(0, -0.3, 0.1);

function updateAimAndCue() {
  const show = (state === 'aim' || state === 'ai' || state === 'demo') && !balls[0].potted;
  const showLaser = (state === 'aim' || state === 'ai') && !balls[0].potted;
  cueMesh.visible = show;
  cueRing.visible = showLaser || state === 'place';
  aimLine.visible = showLaser;
  ghostSphere.visible = showLaser;
  ghostRing.visible = showLaser;
  deflLine.visible = false;

  const cue = balls[0];
  cueRing.position.set(cue.x, 0.012, cue.z);
  if (!show) return;

  const pullDist = BALL_R + 0.12 + power * 1.45 + cueLen * 0.5;
  cueMesh.position.set(
    cue.x - Math.cos(aimAngle) * pullDist,
    BALL_R + 0.08 + power * 0.03,
    cue.z - Math.sin(aimAngle) * pullDist
  );
  cueMesh.rotation.set(0, -aimAngle, 0.045);

  if (!showLaser) return;
  const dx = Math.cos(aimAngle), dz = Math.sin(aimAngle);
  let bestT = 15, hitBall = null;
  if (dx > 1e-4) bestT = Math.min(bestT, (HALF_L - BALL_R - cue.x) / dx);
  if (dx < -1e-4) bestT = Math.min(bestT, (-HALF_L + BALL_R - cue.x) / dx);
  if (dz > 1e-4) bestT = Math.min(bestT, (HALF_W - BALL_R - cue.z) / dz);
  if (dz < -1e-4) bestT = Math.min(bestT, (-HALF_W + BALL_R - cue.z) / dz);

  for (const b of balls) {
    if (b.num === 0 || b.potted) continue;
    const fx = cue.x - b.x, fz = cue.z - b.z;
    const B = 2 * (fx * dx + fz * dz), C = fx * fx + fz * fz - (2 * BALL_R) * (2 * BALL_R);
    const disc = B * B - 4 * C;
    if (disc >= 0) {
      const t = (-B - Math.sqrt(disc)) / 2;
      if (t > 0 && t < bestT) { bestT = t; hitBall = b; }
    }
  }

  const gx = cue.x + dx * bestT, gz = cue.z + dz * bestT;
  const posArr = aimLine.geometry.attributes.position.array;
  posArr[0] = cue.x; posArr[1] = BALL_R; posArr[2] = cue.z;
  posArr[3] = gx;    posArr[4] = BALL_R; posArr[5] = gz;
  aimLine.geometry.attributes.position.needsUpdate = true;
  ghostSphere.position.set(gx, BALL_R, gz);
  ghostRing.position.set(gx, 0.014, gz);

  if (hitBall) {
    const nx = (hitBall.x - gx) / (2 * BALL_R), nz = (hitBall.z - gz) / (2 * BALL_R);
    const dArr = deflLine.geometry.attributes.position.array;
    dArr[0] = hitBall.x; dArr[1] = BALL_R; dArr[2] = hitBall.z;
    dArr[3] = hitBall.x + nx * 1.4; dArr[4] = BALL_R; dArr[5] = hitBall.z + nz * 1.4;
    deflLine.geometry.attributes.position.needsUpdate = true;
    deflLine.visible = true;
  }
}

function updateCamera() {
  const aspect = window.innerWidth / window.innerHeight;
  const distScale = aspect < 1.4 ? (1.4 / Math.max(0.6, aspect)) : 1.0;
  if (screenState === 'title') {
    camPosTarget.set(0, 7.6 * distScale, 8.8 * distScale);
    camLookTarget.set(0, -0.5, 0.0);
  } else if (viewMode === '2d' || screenState === 'menu') {
    camPosTarget.set(0, 8.8 * distScale, 6.4 * distScale);
    camLookTarget.set(0, -0.35, 0.22);
  } else {
    const cue = balls[0], back = 4.6;
    camPosTarget.set(cue.x - Math.cos(aimAngle) * back, 2.25, cue.z - Math.sin(aimAngle) * back);
    camLookTarget.set(cue.x + Math.cos(aimAngle) * 3.8, 0.12, cue.z + Math.sin(aimAngle) * 3.8);
  }
  camera.position.lerp(camPosTarget, 0.11);
  camera.lookAt(camLookTarget);
}

// ===== POINTER INPUT =====
const raycaster = new THREE.Raycaster(), mouseNDC = new THREE.Vector2();
const tablePlane = new THREE.Plane(new THREE.Vector3(0, 1, 0), -BALL_R), hitPt = new THREE.Vector3();
function getTablePoint(e) {
  const r = renderer.domElement.getBoundingClientRect();
  mouseNDC.x = ((e.clientX - r.left) / r.width) * 2 - 1;
  mouseNDC.y = -((e.clientY - r.top) / r.height) * 2 + 1;
  raycaster.setFromCamera(mouseNDC, camera);
  raycaster.ray.intersectPlane(tablePlane, hitPt);
  return hitPt;
}

let draggingAim = false;
renderer.domElement.addEventListener('pointerdown', e => {
  if (screenState !== 'playing') return;
  ensureAudio();
  document.getElementById('spinPopup').classList.remove('open');
  document.getElementById('emoteMenu').classList.remove('open');
  if (state === 'place') { draggingAim = true; moveCueToPointer(e); return; }
  if (state !== 'aim') return;
  draggingAim = true; aimToPointer(e);
});
renderer.domElement.addEventListener('pointermove', e => {
  if (!draggingAim || screenState !== 'playing') return;
  if (state === 'place') moveCueToPointer(e);
  else if (state === 'aim') aimToPointer(e);
});
renderer.domElement.addEventListener('pointerup', () => {
  if (state === 'place' && draggingAim) { state = 'aim'; toast('Ball placed!'); }
  draggingAim = false;
});
function aimToPointer(e) { const p = getTablePoint(e), cue = balls[0]; aimAngle = Math.atan2(p.z - cue.z, p.x - cue.x); }
function moveCueToPointer(e) {
  const p = getTablePoint(e), cue = balls[0];
  const nx = Math.max(-HALF_L + BALL_R + 0.05, Math.min(HALF_L - BALL_R - 0.05, p.x));
  const nz = Math.max(-HALF_W + BALL_R + 0.05, Math.min(HALF_W - BALL_R - 0.05, p.z));
  if (!balls.some(b => b.num !== 0 && !b.potted && Math.hypot(b.x - nx, b.z - nz) < BALL_R * 2.1)) {
    cue.x = nx; cue.z = nz; syncBallMeshes();
  }
}

// ===== POWER METER, SPIN PAD & HUD CONTROLS =====
const powerTrack = document.getElementById('powerTrack'), powerFill = document.getElementById('powerFill'), powerKnob = document.getElementById('powerKnob');
let pullingPower = false;
function setPowerVisual(v) {
  power = Math.max(0, Math.min(1, v));
  powerKnob.style.top = (8 + power * 84) + '%';
  powerFill.style.height = (8 + power * 90) + '%';
}
powerTrack.addEventListener('pointerdown', e => {
  ensureAudio(); if (state !== 'aim') return;
  pullingPower = true; powerTrack.setPointerCapture(e.pointerId);
  setPowerVisual((e.clientY - powerTrack.getBoundingClientRect().top) / powerTrack.getBoundingClientRect().height);
});
powerTrack.addEventListener('pointermove', e => {
  if (!pullingPower || state !== 'aim') return;
  setPowerVisual((e.clientY - powerTrack.getBoundingClientRect().top) / powerTrack.getBoundingClientRect().height);
});
powerTrack.addEventListener('pointerup', () => {
  if (!pullingPower) return;
  pullingPower = false; const p = power; setPowerVisual(0);
  if (p > 0.06 && state === 'aim') fireShot(p);
});
window.addEventListener('keydown', e => { if (e.code === 'Space' && state === 'aim') { e.preventDefault(); fireShot(0.74); } });

const spinPopup = document.getElementById('spinPopup'), spinPad = document.getElementById('spinPad');
document.getElementById('spinBtn').onclick = () => spinPopup.classList.toggle('open');
document.getElementById('spinResetBtn').onclick = () => { spin = { x: 0, y: 0 }; updateSpinUI(); };
let draggingSpin = false;
spinPad.addEventListener('pointerdown', e => { draggingSpin = true; spinPad.setPointerCapture(e.pointerId); updateSpin(e); });
spinPad.addEventListener('pointermove', e => { if (draggingSpin) updateSpin(e); });
spinPad.addEventListener('pointerup', () => draggingSpin = false);
function updateSpin(e) {
  const r = spinPad.getBoundingClientRect();
  let x = ((e.clientX - r.left) / r.width - 0.5) * 2, y = ((e.clientY - r.top) / r.height - 0.5) * 2;
  const d = Math.hypot(x, y); if (d > 0.85) { x = (x / d) * 0.85; y = (y / d) * 0.85; }
  spin = { x, y }; updateSpinUI();
}
function updateSpinUI() {
  document.getElementById('spinDotBig').style.left = (50 + spin.x * 42) + '%';
  document.getElementById('spinDotBig').style.top  = (50 + spin.y * 42) + '%';
  document.getElementById('spinDotMini').style.left = (50 + spin.x * 38) + '%';
  document.getElementById('spinDotMini').style.top  = (50 + spin.y * 38) + '%';
}

function setViewMode(m) {
  viewMode = m;
  document.getElementById('btn3D').classList.toggle('active', m === '3d');
  document.getElementById('btn2D').classList.toggle('active', m === '2d');
  document.querySelectorAll('#viewPicker .choice-pill').forEach(b => b.classList.toggle('active', b.dataset.view === m));
}
document.getElementById('btn3D').onclick = () => setViewMode('3d');
document.getElementById('btn2D').onclick = () => setViewMode('2d');
document.getElementById('btnPause').onclick = () => openModal('pauseModal');
document.getElementById('btnSettings').onclick = () => openModal('settingsModal');
document.getElementById('btnSound').onclick = function() { soundOn = !soundOn; this.style.opacity = soundOn ? '1' : '0.45'; };
document.getElementById('btnChat').onclick = () => document.getElementById('emoteMenu').classList.toggle('open');
document.querySelectorAll('.emote-opt').forEach(btn => {
  btn.onclick = () => {
    document.getElementById('emoteMenu').classList.remove('open');
    const host = document.getElementById(turn === 1 ? 'p1Wrap' : 'p2Wrap');
    host.querySelectorAll('.emote-bubble').forEach(x => x.remove());
    const b = document.createElement('div'); b.className = 'emote-bubble'; b.textContent = btn.textContent;
    host.appendChild(b); setTimeout(() => b.remove(), 2500);
  };
});
document.querySelectorAll('#themePicker .choice-pill').forEach(b => { b.onclick = () => applyTheme(b.dataset.theme); });
document.querySelectorAll('#viewPicker .choice-pill').forEach(b => { b.onclick = () => setViewMode(b.dataset.view); });
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

window.addEventListener('resize', () => {
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(window.innerWidth, window.innerHeight);
});

let lastT = 0, acc = 0;
function animate(t) {
  requestAnimationFrame(animate);
  if (!lastT) lastT = t;
  acc += Math.min(80, t - lastT); lastT = t;
  while (acc >= 16.6) {
    if (state === 'move') stepPhysics();
    acc -= 16.6;
  }
  updateAimAndCue();
  updateCamera();
  renderer.render(scene, camera);
}

applyTheme('blue');
setViewMode('2d');
scatterDemoBalls();
camera.position.set(0, 7.6, 8.8);
camera.lookAt(0, -0.5, 0);
requestAnimationFrame(animate);
</script>
</body>
</html>
