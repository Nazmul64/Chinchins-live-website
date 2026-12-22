<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Royal Emirates: Hold and Spin™</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700;800;900&family=Outfit:wght@500;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  :root {
    --gold: #ffd54f;
    --gold-bright: #ffe066;
    --gold-border: #ffb300;
    --gold-dark: #b8860b;
    --bg-night: #030a16;
    --bg-panel: #07172e;
    --blue-glow: #38bdf8;
    --font-cabinet: 'Roboto Condensed', 'Outfit', sans-serif;
  }

  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    user-select: none;
    -webkit-user-select: none;
    -webkit-user-drag: none;
  }

  html, body {
    width: 100%;
    min-height: 100%;
    overflow-x: hidden;
    background-color: var(--bg-night);
    font-family: var(--font-cabinet);
    color: #ffffff;
  }

  /* Fullscreen Viewport & Ambient Background */
  .game-viewport {
    position: relative;
    width: 100vw;
    min-height: calc(100vh - 70px);
    display: flex;
    align-items: center;
    justify-content: center;
    background: radial-gradient(circle at 50% 30%, #0a2347 0%, #040e1e 70%, #02070f 100%);
    overflow: hidden;
  }

  #bgCanvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }

  /* 16:9 Auto-scale Slot Machine Cabinet */
  .cabinet {
    position: relative;
    width: 100%;
    max-width: 1200px;
    height: 100%;
    max-height: 720px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 6px 14px 10px 14px;
    z-index: 2;
  }

  @media (max-height: 600px) {
    .cabinet {
      padding: 2px 8px 4px 8px;
    }
  }

  /* Top Status Bar */
  .top-status-bar {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 24px;
    padding: 0 4px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1px;
    z-index: 10;
  }

  .clock-display {
    background: rgba(0, 0, 0, 0.7);
    padding: 2px 10px;
    border-radius: 2px;
    color: #e5e5e5;
    font-family: 'Roboto Condensed', sans-serif;
    font-weight: 700;
  }

  .mode-badge {
    background: #0284c7;
    color: #ffffff;
    padding: 2px 14px;
    border-radius: 2px;
    font-weight: 800;
    letter-spacing: 1.5px;
    font-size: 11px;
    cursor: pointer;
    text-transform: uppercase;
    box-shadow: 0 2px 6px rgba(0,0,0,0.5);
    transition: all 0.2s;
  }

  .mode-badge.real {
    background: #10b981;
  }

  .mode-badge:hover {
    filter: brightness(1.2);
    transform: scale(1.03);
  }

  /* ==================================================== */
  /* JACKPOT & LOGO MARQUEE                               */
  /* ==================================================== */
  .jackpot-marquee {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(180deg, rgba(14, 38, 77, 0.95), rgba(7, 20, 43, 0.98));
    border: 2px solid var(--gold-border);
    border-radius: 8px;
    padding: 4px 14px;
    margin-bottom: 4px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.7), inset 0 0 10px rgba(0, 0, 0, 0.5);
    gap: 8px;
  }

  .jp-box {
    text-align: center;
    min-width: 85px;
  }

  .jp-title {
    font-weight: 900;
    font-size: 11px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
  }

  .jp-box.grand .jp-title { color: #ff3366; text-shadow: 0 0 8px rgba(255, 51, 102, 0.8); }
  .jp-box.mega .jp-title  { color: #c084fc; text-shadow: 0 0 8px rgba(192, 132, 252, 0.8); }
  .jp-box.minor .jp-title { color: #38bdf8; text-shadow: 0 0 8px rgba(56, 189, 248, 0.8); }
  .jp-box.mini .jp-title  { color: #34d399; text-shadow: 0 0 8px rgba(52, 211, 153, 0.8); }

  .jp-val {
    display: block;
    color: #ffffff;
    font-weight: 900;
    font-size: 15px;
    font-family: 'Roboto Condensed', sans-serif;
    font-variant-numeric: tabular-nums;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9);
  }

  .logo-area {
    flex: 1;
    text-align: center;
    min-width: 220px;
  }

  .game-title-text {
    font-family: 'Brush Script MT', 'Outfit', cursive, sans-serif;
    font-size: 26px;
    line-height: 1;
    background: linear-gradient(180deg, #ffffff 0%, #ffe066 50%, #d49a1d 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.7);
    margin: 0;
  }

  .game-title-text span {
    color: #38bdf8;
    background: none;
    -webkit-text-fill-color: #7dd3fc;
    text-shadow: 0 0 12px rgba(56, 189, 248, 0.8);
  }

  .game-subtitle-text {
    font-size: 10px;
    font-weight: 900;
    color: var(--gold-bright);
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-top: 1px;
  }

  /* ==================================================== */
  /* REELS STAGE & CONTROLS ROW                           */
  /* ==================================================== */
  .stage-row {
    position: relative;
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    min-height: 0;
  }

  .reels-stage {
    position: relative;
    width: 100%;
    max-width: 960px;
    height: 100%;
    max-height: 460px;
    background: radial-gradient(circle at 50% 50%, rgba(10, 31, 64, 0.85) 0%, rgba(4, 14, 30, 0.95) 100%);
    border: 3px solid var(--gold-border);
    border-radius: 8px;
    padding: 6px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.9), inset 0 0 20px rgba(0, 0, 0, 0.8);
    display: flex;
    flex-direction: column;
    justify-content: center;
    overflow: hidden;
  }

  .reel-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    grid-template-rows: repeat(3, 1fr);
    gap: 6px;
    width: 100%;
    height: 100%;
    position: relative;
    z-index: 2;
  }

  .reel-cell {
    position: relative;
    width: 100%;
    height: 100%;
    background: linear-gradient(160deg, rgba(20, 52, 96, 0.75), rgba(10, 33, 71, 0.85));
    border: 1.5px solid rgba(56, 189, 248, 0.35);
    border-radius: 6px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: inset 0 0 10px rgba(0,0,0,0.5);
  }

  .reel-cell.locked {
    border-color: var(--gold-border) !important;
    box-shadow: 0 0 0 2px var(--gold-border), 0 0 16px 4px rgba(255, 213, 79, 0.85) !important;
    animation: pulseGold 1.2s ease-in-out infinite;
  }

  @keyframes pulseGold {
    0%, 100% { transform: scale(1); box-shadow: 0 0 12px rgba(255, 213, 79, 0.6); }
    50% { transform: scale(1.03); box-shadow: 0 0 22px rgba(255, 213, 79, 0.95); }
  }

  .symbol-canvas {
    width: 100%;
    height: 100%;
    display: block;
    pointer-events: none;
  }

  .symbol-canvas.spinning {
    filter: blur(3px) brightness(1.15);
  }

  .symbol-canvas.landing {
    animation: flipLanding 0.35s ease;
  }

  @keyframes flipLanding {
    0% { transform: scale(0.85); opacity: 0.5; }
    50% { transform: scale(1.08); opacity: 1; }
    100% { transform: scale(1); }
  }

  .lock-badge {
    position: absolute;
    left: 4px;
    right: 4px;
    bottom: 3px;
    text-align: center;
    font-size: 11px;
    font-weight: 900;
    color: #1a1306;
    background: linear-gradient(180deg, #ffe9a8, var(--gold));
    border-radius: 4px;
    padding: 2px 0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.7);
    display: none;
    font-family: 'Roboto Condensed', sans-serif;
    z-index: 4;
  }

  .reel-cell.locked .lock-badge {
    display: block;
  }

  #fxCanvas {
    position: absolute;
    inset: 6px;
    pointer-events: none;
    z-index: 5;
  }

  .bonus-banner {
    position: absolute;
    top: 12px;
    left: 50%;
    transform: translateX(-50%);
    background: linear-gradient(180deg, #990012, #500008);
    border: 2px solid var(--gold-border);
    border-radius: 8px;
    padding: 6px 24px;
    text-align: center;
    z-index: 10;
    box-shadow: 0 10px 30px rgba(0,0,0,0.85);
    display: none;
  }

  .bonus-banner.show {
    display: block;
    animation: popIn 0.35s ease;
  }

  @keyframes popIn {
    0% { transform: translateX(-50%) scale(0.6); opacity: 0; }
    100% { transform: translateX(-50%) scale(1); opacity: 1; }
  }

  .bonus-banner h5 {
    color: var(--gold-bright);
    margin: 0;
    font-weight: 900;
    font-size: 17px;
    letter-spacing: 1px;
  }

  .bonus-banner small {
    color: #ffffff;
    font-weight: 700;
    font-size: 12px;
  }

  /* ==================================================== */
  /* RIGHT-SIDE ACTION BUTTONS COLUMN                     */
  /* ==================================================== */
  .side-nav-column {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
    justify-content: center;
    z-index: 10;
    min-width: 48px;
  }

  .side-circle-btn {
    position: relative;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #ef233c 0%, #c90016 55%, #750009 100%);
    border: 2.5px solid #ffcc00;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffd54f;
    font-size: 19px;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.75), inset 0 2px 4px rgba(255, 255, 255, 0.4), inset 0 -2px 4px rgba(0,0,0,0.6);
    transition: transform 0.12s ease, filter 0.15s ease, box-shadow 0.15s ease;
    text-decoration: none;
    outline: none;
    padding: 0;
  }

  .side-circle-btn:hover {
    transform: scale(1.08);
    filter: brightness(1.18);
    border-color: #ffffff;
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.9), 0 4px 12px rgba(0, 0, 0, 0.8);
  }

  .side-circle-btn:active {
    transform: scale(0.95);
    filter: brightness(0.9);
  }

  .side-circle-btn .icon-char {
    font-family: 'Roboto Condensed', 'Arial Black', sans-serif;
    font-weight: 900;
    font-size: 24px;
    line-height: 1;
    color: #ffd54f;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
  }

  .side-circle-btn.muted {
    filter: grayscale(0.8) opacity(0.7);
  }

  /* ==================================================== */
  /* MESSAGE CONSOLE BANNER                               */
  /* ==================================================== */
  .message-banner-area {
    position: relative;
    width: 100%;
    max-width: 960px;
    margin: 4px auto 2px auto;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #000000;
    border: 2px solid #ffb300;
    border-radius: 4px;
    min-height: 38px;
    padding: 3px 12px;
    box-shadow: inset 0 0 10px rgba(0,0,0,0.8), 0 2px 8px rgba(0,0,0,0.5);
  }

  .message-text {
    color: #ffd54f;
    font-size: 18px;
    font-weight: 900;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
  }

  .message-win-highlight {
    color: #00e676;
    animation: textPulse 0.5s infinite alternate;
  }

  @keyframes textPulse {
    0% { transform: scale(1); }
    100% { transform: scale(1.03); filter: drop-shadow(0 0 6px #00e676); }
  }

  /* ==================================================== */
  /* BOTTOM CONSOLE CONTROLS                              */
  /* ==================================================== */
  .bottom-console {
    width: 100%;
    max-width: 980px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 2px;
  }

  .console-displays {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .display-group {
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .display-label {
    font-size: 11px;
    font-weight: 800;
    color: #ffd54f;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 2px;
  }

  .display-screen {
    background: #000000;
    border: 2px solid #ffb300;
    border-radius: 4px;
    padding: 5px 12px;
    min-width: 110px;
    text-align: center;
    font-size: 22px;
    font-weight: 900;
    color: #ffd54f;
    font-family: 'Roboto Condensed', sans-serif;
    font-variant-numeric: tabular-nums;
    box-shadow: inset 0 2px 6px rgba(0,0,0,0.9);
  }

  .display-screen.small-box {
    min-width: 75px;
    font-size: 20px;
  }

  .console-actions {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .gold-rect-btn {
    position: relative;
    width: 76px;
    height: 48px;
    background: url("{{ asset('games/lucky-joker-100/assets/ui/btn_rect1.webp') }}") center center / 100% 100% no-repeat;
    border: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #3e2723;
    font-weight: 900;
    font-size: 13.5px;
    line-height: 1.1;
    letter-spacing: 0.5px;
    text-shadow: 0 1px 0 rgba(255, 255, 255, 0.4);
    box-shadow: 0 4px 8px rgba(0,0,0,0.4);
    transition: transform 0.1s, filter 0.15s;
  }

  .gold-rect-btn:hover:not(:disabled) {
    filter: brightness(1.15);
    transform: translateY(-2px);
  }

  .gold-rect-btn:active:not(:disabled) {
    transform: translateY(1px);
  }

  .gold-rect-btn:disabled {
    filter: grayscale(0.8) opacity(0.5);
    cursor: not-allowed;
  }

  .auto-btn-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
  }

  .spin-cluster {
    display: flex;
    align-items: center;
    position: relative;
  }

  .bet-curve-btn {
    position: relative;
    width: 48px;
    height: 48px;
    border: none;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    color: #3e2723;
    text-shadow: 0 1px 0 rgba(255, 255, 255, 0.4);
    transition: transform 0.1s, filter 0.15s;
    z-index: 1;
  }

  .bet-curve-btn.minus-btn {
    background: url("{{ asset('games/lucky-joker-100/assets/ui/btn_curve_left.webp') }}") center center / 100% 100% no-repeat;
    margin-right: -4px;
    padding-right: 12px;
  }

  .bet-curve-btn.plus-btn {
    background: url("{{ asset('games/lucky-joker-100/assets/ui/btn_curve_right.webp') }}") center center / 100% 100% no-repeat;
    margin-left: -4px;
    padding-left: 12px;
  }

  .bet-curve-btn .sign {
    font-size: 18px;
    font-weight: 900;
    line-height: 1;
    margin-bottom: 2px;
  }

  .bet-curve-btn .label {
    font-size: 10.5px;
    font-weight: 900;
    line-height: 1;
  }

  .bet-curve-btn:hover:not(:disabled) {
    filter: brightness(1.2);
    transform: translateY(-2px);
  }

  .bet-curve-btn:active:not(:disabled) {
    transform: translateY(1px);
  }

  .bet-curve-btn:disabled {
    filter: grayscale(0.8) opacity(0.5);
    cursor: not-allowed;
  }

  .spin-btn-main {
    position: relative;
    width: 82px;
    height: 82px;
    border-radius: 50%;
    background: url("{{ asset('games/lucky-joker-100/assets/ui/btn_spin_complete.webp') }}") center center / 100% 100% no-repeat;
    border: none;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.75), 0 0 14px rgba(255, 179, 0, 0.45);
    transition: transform 0.15s, filter 0.15s, box-shadow 0.2s;
    z-index: 2;
  }

  .spin-btn-main:hover:not(:disabled) {
    transform: scale(1.06);
    filter: brightness(1.15);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.85), 0 0 20px rgba(255, 215, 0, 0.85);
  }

  .spin-btn-main:active:not(:disabled) {
    transform: scale(0.96);
  }

  .spin-btn-main:disabled {
    filter: grayscale(0.6) brightness(0.7);
    cursor: not-allowed;
  }

  .spin-btn-main.spinning {
    animation: spinBtnGlow 1.2s infinite alternate;
  }

  @keyframes spinBtnGlow {
    0% { filter: brightness(1); }
    100% { filter: brightness(1.3) drop-shadow(0 0 10px #ffb300); }
  }

  /* Modals */
  .modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(3, 10, 22, 0.9);
    z-index: 900;
    display: none;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(6px);
  }

  .modal-overlay.show {
    display: flex;
  }

  .modal-card {
    background: #091a33;
    border: 2px solid var(--gold-border);
    border-radius: 8px;
    padding: 20px 24px;
    max-width: 580px;
    width: 90%;
    box-shadow: 0 15px 40px rgba(0,0,0,0.9);
    color: #ffffff;
    max-height: 85vh;
    overflow-y: auto;
  }

  .modal-title-custom {
    color: var(--gold);
    font-size: 22px;
    font-weight: 800;
    text-align: center;
    margin-bottom: 16px;
    letter-spacing: 1px;
  }

  .paytable-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 16px;
  }

  .pay-item {
    background: rgba(14, 42, 80, 0.6);
    border: 1px solid rgba(255, 213, 79, 0.3);
    border-radius: 6px;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .pay-item img {
    width: 36px;
    height: 36px;
    object-fit: contain;
    border-radius: 4px;
  }

  .pay-item-info {
    flex: 1;
  }

  .pay-item-name {
    font-size: 12px;
    font-weight: 700;
    color: #cbd5e1;
  }

  .pay-item-val {
    font-size: 14px;
    font-weight: 800;
    color: var(--gold);
  }

  .btn-close-modal {
    width: 100%;
    background: linear-gradient(135deg, #ffb300, #ff8f00);
    border: none;
    border-radius: 4px;
    padding: 10px;
    color: #2e1c02;
    font-weight: 800;
    font-size: 14px;
    cursor: pointer;
    letter-spacing: 1px;
    margin-top: 8px;
  }

  .btn-close-modal:hover {
    filter: brightness(1.15);
  }

  /* Responsive fixes */
  @media (max-width: 768px) {
    .cabinet { padding: 4px; }
    .stage-row { gap: 8px; }
    .side-circle-btn { width: 36px; height: 36px; font-size: 15px; }
    .side-circle-btn .icon-char { font-size: 18px; }
    .display-screen { font-size: 17px; min-width: 80px; padding: 4px 6px; }
    .display-screen.small-box { min-width: 55px; font-size: 15px; }
    .gold-rect-btn { width: 62px; height: 42px; font-size: 11px; }
    .bet-curve-btn { width: 40px; height: 42px; }
    .spin-btn-main { width: 68px; height: 68px; }
    .message-text { font-size: 15px; }
    .jp-box { min-width: 60px; }
    .jp-title { font-size: 9px; }
    .jp-val { font-size: 12px; }
    .game-title-text { font-size: 18px; }
  }
</style>
</head>
<body oncontextmenu="return false;">
@include('customer.header')

<div class="game-viewport" id="gameViewport">
  <canvas id="bgCanvas"></canvas>

  <div class="cabinet">
    <!-- Top Status Bar -->
    <div class="top-status-bar">
      <div class="clock-display" id="clockDisplay">12:20</div>
      <div class="mode-badge" id="modeBadge" title="Click to toggle Demo / Real Mode" style="background: {{ auth()->check() ? '#2e7d32' : '#b71c1c' }};">{{ auth()->check() ? 'REAL MONEY' : 'FREEPLAY DEMO' }}</div>
    </div>

    <!-- Jackpot & Logo Marquee Bar -->
    <div class="jackpot-marquee">
      <div class="jp-box grand">
        <span class="jp-title">GRAND</span>
        <span class="jp-val" id="jpGrand">5,000.00</span>
      </div>
      <div class="jp-box mega">
        <span class="jp-title">MEGA</span>
        <span class="jp-val" id="jpMega">50.00</span>
      </div>

      <div class="logo-area">
        <h1 class="game-title-text">Royal <span>Emirates</span></h1>
        <div class="game-subtitle-text">Hold and Spin</div>
      </div>

      <div class="jp-box minor">
        <span class="jp-title">MINOR</span>
        <span class="jp-val" id="jpMinor">25.00</span>
      </div>
      <div class="jp-box mini">
        <span class="jp-title">MINI</span>
        <span class="jp-val" id="jpMini">10.00</span>
      </div>
    </div>

    <!-- Reels & Right Nav Row -->
    <div class="stage-row">
      <!-- 5x3 Reels Stage -->
      <div class="reels-stage" id="reelsStage">
        <div class="bonus-banner" id="bonusBanner">
          <h5>HOLD &amp; SPIN!</h5>
          <small id="bonusSub">3 respins remaining</small>
        </div>
        <canvas id="fxCanvas"></canvas>
        <div class="reel-grid" id="reelGrid"></div>
      </div>

      <!-- Right Side Circular Buttons Column -->
      <div class="side-nav-column">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="side-circle-btn" title="Back to Lobby">
          <i class="fas fa-home"></i>
        </a>
        <button class="side-circle-btn" id="btnHelp" title="Paytable & Rules">
          <span class="icon-char">?</span>
        </button>
        <button class="side-circle-btn" id="btnSound" title="Toggle Sound">
          <i class="fas fa-volume-up" id="soundIcon"></i>
        </button>
        <button class="side-circle-btn" id="btnSettings" title="Settings">
          <i class="fas fa-cog"></i>
        </button>
        <button class="side-circle-btn" id="btnFullscreen" title="Fullscreen">
          <i class="fas fa-expand"></i>
        </button>
      </div>
    </div>

    <!-- Message Banner Console -->
    <div class="message-banner-area">
      <div class="message-text" id="messageText">MIN. BET 1.00 - MAX. BET 500.00 BDT</div>
    </div>

    <!-- Bottom Console Controls -->
    <div class="bottom-console">
      <!-- Left Displays -->
      <div class="console-displays">
        <div class="display-group" style="display:none;">
          <span class="display-label" id="balanceLabel">BALANCE</span>
          <div class="display-screen" id="balanceDisplay">1,000.00</div>
        </div>
        <div class="display-group">
          <span class="display-label">LINES</span>
          <div class="display-screen small-box">25</div>
        </div>
        <div class="display-group">
          <span class="display-label">BET</span>
          <div class="display-screen small-box" id="betDisplay">1.00</div>
        </div>
      </div>

      <!-- Right Action Controls -->
      <div class="console-actions">
        <button class="gold-rect-btn" id="btnMaxBet" title="Max Bet">
          <span>MAX</span>
          <span>BET</span>
        </button>

        <button class="gold-rect-btn" id="btnAuto" title="Autoplay">
          <div class="auto-btn-inner">
            <svg viewBox="0 0 44 44" width="36" height="36">
              <path d="M 22,6 A 16,16 0 1,1 9,27" fill="none" stroke="#3e2723" stroke-width="3.5" stroke-linecap="round"/>
              <polygon points="22,1 28,6 22,11" fill="#3e2723"/>
              <text x="22" y="25" text-anchor="middle" font-family="'Roboto Condensed', sans-serif" font-weight="900" font-size="9" fill="#3e2723" letter-spacing="0.5">AUTO</text>
            </svg>
          </div>
        </button>

        <div class="spin-cluster">
          <button class="bet-curve-btn minus-btn" id="betMinus" title="Decrease Bet">
            <span class="sign">-</span>
            <span class="label">BET</span>
          </button>

          <button class="spin-btn-main" id="spinBtn" title="Spin"></button>

          <button class="bet-curve-btn plus-btn" id="betPlus" title="Increase Bet">
            <span class="sign">+</span>
            <span class="label">BET</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Paytable Modal -->
<div class="modal-overlay" id="paytableModal">
  <div class="modal-card">
    <h3 class="modal-title-custom"><i class="fas fa-coins"></i> Royal Emirates Paytable &amp; Rules</h3>
    <p style="font-size:12px; color:#cbd5e1; margin-bottom:12px;">All 25 fixed paylines pay leftmost to right. 3+ matching symbols award prizes:</p>
    
    <div class="paytable-grid" id="paytableGrid"></div>

    <div style="background:rgba(255,213,79,0.1); border:1px solid var(--gold-border); border-radius:6px; padding:10px; margin-bottom:14px; font-size:12px; line-height:1.5;">
      <strong style="color:var(--gold);">🌟 HOLD &amp; SPIN BONUS:</strong> Land <strong>6 or more Golden Horse Coins</strong> anywhere on the grid to trigger the feature!
      Locked coins award cash prizes or Jackpots (MINI 10x, MINOR 25x, MEGA 50x). Fill all 15 positions to win the <strong>GRAND JACKPOT (5,000x)</strong>!
    </div>

    <button class="btn-close-modal" id="btnClosePaytable">CLOSE</button>
  </div>
</div>

<!-- Settings Modal -->
<div class="modal-overlay" id="settingsModal">
  <div class="modal-card" style="max-width:440px;">
    <h3 class="modal-title-custom"><i class="fas fa-sliders-h"></i> Game Settings</h3>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <span>Sound Effects</span>
      <input type="checkbox" id="checkSound" checked style="width:20px; height:20px; accent-color:var(--gold);">
    </div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <span>Fast / Turbo Spin</span>
      <input type="checkbox" id="checkTurbo" style="width:20px; height:20px; accent-color:var(--gold);">
    </div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <span>Fullscreen Mode</span>
      <button class="gold-rect-btn" id="btnToggleFull" style="height:36px; width:90px;">TOGGLE</button>
    </div>
    <button class="btn-close-modal" id="btnCloseSettings">CLOSE</button>
  </div>
</div>

<!-- Deposit Required Modal -->
<div class="modal-overlay" id="depositPopupModal">
  <div class="modal-card" style="max-width:420px; text-align:center;">
    <div style="font-size:36px; color:var(--gold); margin-bottom:10px;"><i class="fas fa-wallet"></i></div>
    <h3 class="modal-title-custom">Demo Limit Reached!</h3>
    <p style="font-size:13px; color:#cbd5e1; line-height:1.6; margin-bottom:18px;">
      Your free demo spins limit is completed. Deposit funds now to play with real money and win the 5,000x Grand Jackpot!
    </p>
    <a href="{{ route('dashboard') }}" class="btn-close-modal" style="display:block; text-decoration:none; margin-bottom:8px;">
      DEPOSIT NOW
    </a>
    <button class="btn-close-modal" style="background:rgba(255,255,255,0.1); color:#fff;" id="btnCloseDeposit">
      CLOSE
    </button>
  </div>
</div>

<!-- Background Audio -->
<audio id="bgMusic" loop src="{{ asset('assets/audio/games/royal_emirates_bg.mp3') }}" preload="auto"></audio>

<script>
(function(){
"use strict";

const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const isUserLoggedIn = {{ auth()->check() ? 'true' : 'false' }};
const userRealBalance = {{ auth()->check() ? (float)auth()->user()->balance : 0.00 }};

/* ===================== DIGITAL CLOCK ===================== */
function updateClock() {
  const now = new Date();
  const hrs = String(now.getHours()).padStart(2, '0');
  const mins = String(now.getMinutes()).padStart(2, '0');
  document.getElementById('clockDisplay').textContent = `${hrs}:${mins}`;
}
setInterval(updateClock, 1000);
updateClock();

/* ===================== SOUND ENGINE ===================== */
class SlotSoundEngine {
  constructor() {
    this.ctx = null;
    this.muted = false;
  }

  ensureAudio() {
    if (!this.ctx) {
      try {
        this.ctx = new (window.AudioContext || window.webkitAudioContext)();
      } catch(e){}
    }
    if (this.ctx && this.ctx.state === 'suspended') {
      this.ctx.resume();
    }
  }

  beep(freq, dur, type = 'sine', vol = 0.15, delay = 0) {
    if (this.muted) return;
    this.ensureAudio();
    if (!this.ctx) return;
    setTimeout(() => {
      try {
        const osc = this.ctx.createOscillator();
        const gain = this.ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
        gain.gain.setValueAtTime(vol, this.ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, this.ctx.currentTime + dur);
        osc.connect(gain);
        gain.connect(this.ctx.destination);
        osc.start();
        osc.stop(this.ctx.currentTime + dur);
      } catch(e){}
    }, delay);
  }

  playSpin() {
    if (this.muted) return;
    this.beep(180, 0.08, 'triangle', 0.2);
  }

  playReelStop(c) {
    if (this.muted) return;
    this.beep(220 + c * 30, 0.1, 'triangle', 0.25);
  }

  playWin() {
    if (this.muted) return;
    [261.63, 329.63, 392.00, 523.25, 659.25, 783.99, 1046.50].forEach((f, i) => {
      this.beep(f, 0.25, 'square', 0.1, i * 70);
    });
  }

  playBonus() {
    if (this.muted) return;
    [440, 554, 659, 880].forEach((f, i) => {
      this.beep(f, 0.35, 'sawtooth', 0.15, i * 80);
    });
  }

  toggleMute() {
    this.muted = !this.muted;
    const icon = document.getElementById('soundIcon');
    const bgMusic = document.getElementById('bgMusic');
    if (this.muted) {
      icon.className = 'fas fa-volume-mute';
      if (bgMusic) bgMusic.pause();
    } else {
      icon.className = 'fas fa-volume-up';
      if (bgMusic) bgMusic.play().catch(()=>{});
    }
  }
}

const soundEngine = new SlotSoundEngine();
document.getElementById('btnSound').addEventListener('click', () => soundEngine.toggleMute());
document.addEventListener('click', () => {
  soundEngine.ensureAudio();
  const bgMusic = document.getElementById('bgMusic');
  if (bgMusic && !soundEngine.muted) {
    bgMusic.volume = 0.4;
    bgMusic.play().catch(()=>{});
  }
}, { once: true });

/* ===================== SYMBOLS & PAYTABLE ===================== */
const symbolKeys = ['SHEIKH', 'BURJ_AL_ARAB', 'RED_SUPERCAR', 'GOLD_DAGGER', 'GOLD_TEAPOT', 'A', 'K', 'Q', 'J', 'GOLD_COIN'];
const symbolImageFiles = {
  SHEIKH: '6.png',
  BURJ_AL_ARAB: '8.png',
  RED_SUPERCAR: '5.png',
  GOLD_DAGGER: '3.png',
  GOLD_TEAPOT: '4.png',
  A: '2.png',
  K: '1.png',
  Q: '4.png',
  J: '3.png',
  GOLD_COIN: '7.png'
};

const PAYTABLE = {
  SHEIKH: 25,
  BURJ_AL_ARAB: 20,
  RED_SUPERCAR: 15,
  GOLD_DAGGER: 12,
  GOLD_TEAPOT: 8,
  A: 6,
  K: 5,
  Q: 4,
  J: 3
};

const PAY_NAMES = {
  SHEIKH: 'Golden Sultan',
  BURJ_AL_ARAB: 'Burj Tower (Scatter)',
  RED_SUPERCAR: 'Emirates Supercar',
  GOLD_DAGGER: 'Royal Khanjar Dagger',
  GOLD_TEAPOT: 'Arabian Dallah',
  A: 'Princess A',
  K: 'Royal Hookah K',
  Q: 'Palace Pitcher Q',
  J: 'Silver Dagger J',
  GOLD_COIN: 'Gold Horse Coin (Hold & Spin)'
};

const imgCache = {};
Object.keys(symbolImageFiles).forEach(key => {
  const img = new Image();
  img.src = `{{ asset('assets/image/Royal Emirates Hold and Spin') }}/${symbolImageFiles[key]}`;
  img.onload = () => {
    if (cells && cells.length > 0) {
      cells.forEach(c => {
        if (c.key === key && !c.canvas.classList.contains('spinning')) {
          drawSymbol(c.ctx, key, RES, RES, key === 'GOLD_COIN');
        }
      });
    }
  };
  imgCache[key] = img;
});

function drawSymbol(ctx, key, w, h, glow) {
  ctx.clearRect(0, 0, w, h);
  const img = imgCache[key];
  if (img && img.complete) {
    ctx.save();
    if (glow || key === 'GOLD_COIN') {
      ctx.shadowColor = '#ffd700';
      ctx.shadowBlur = 16;
    }
    ctx.drawImage(img, 4, 4, w - 8, h - 8);
    ctx.restore();
  } else {
    ctx.fillStyle = 'rgba(14, 42, 80, 0.5)';
    ctx.fillRect(0, 0, w, h);
    ctx.fillStyle = '#fbbf24';
    ctx.font = 'bold 16px sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(key, w / 2, h / 2 + 5);
  }
}

/* ===================== GAME STATE ===================== */
const ROWS = 3, COLS = 5, RES = 130;
let cells = [];
let spinning = false;
let inBonus = false;
let isTurbo = false;
let isAutoPlaying = false;

const DENOMS = [1, 2, 5, 10, 20, 50, 100, 250, 500];
let betIndex = 0;

let realBalance = userRealBalance;
let isDemoMode = !isUserLoggedIn; // Default to Real Money for logged in players
let demoSpinsDone = 0;
let globalDemoSpinsLimit = parseInt("{{ \App\Models\Setting::getVal('demo_spins_limit', 3) }}") || 3;
let demoBalance = 1000.00;
let balance = isDemoMode ? demoBalance : realBalance;

let jackpots = {
  mini: parseFloat("{{ $settings->mini_multiplier ?? 10 }}"),
  minor: parseFloat("{{ $settings->minor_multiplier ?? 25 }}"),
  mega: parseFloat("{{ $settings->mega_multiplier ?? 50 }}"),
  grand: parseFloat("{{ $settings->grand_multiplier ?? 5000 }}")
};

const reelGridEl = document.getElementById('reelGrid');
const balanceDisplay = document.getElementById('balanceDisplay');
const balanceLabel = document.getElementById('balanceLabel');
const betDisplay = document.getElementById('betDisplay');
const messageText = document.getElementById('messageText');
const spinBtn = document.getElementById('spinBtn');
const btnMaxBet = document.getElementById('btnMaxBet');
const btnAuto = document.getElementById('btnAuto');
const betMinus = document.getElementById('betMinus');
const betPlus = document.getElementById('betPlus');
const modeBadge = document.getElementById('modeBadge');
const bonusBanner = document.getElementById('bonusBanner');
const bonusSub = document.getElementById('bonusSub');

function money(v) {
  return parseFloat(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function currentBet() {
  return DENOMS[betIndex];
}

function updateJackpotUi() {
  const bet = currentBet();
  document.getElementById('jpGrand').textContent = money(bet * jackpots.grand);
  document.getElementById('jpMega').textContent = money(bet * jackpots.mega);
  document.getElementById('jpMinor').textContent = money(bet * jackpots.minor);
  document.getElementById('jpMini').textContent = money(bet * jackpots.mini);
}

function updateBalanceUi() {
  balanceDisplay.textContent = money(balance);
  balanceLabel.textContent = isDemoMode ? 'FREEPLAY' : 'BALANCE';
  if (!isDemoMode && typeof window.updateGlobalBalance === 'function') {
    window.updateGlobalBalance(balance);
  }
}

function updateBetUi() {
  betDisplay.textContent = money(currentBet());
  updateJackpotUi();
}

/* ===================== MODE TOGGLE ===================== */
modeBadge.addEventListener('click', function() {
  if (spinning || inBonus) return;
  if (!isUserLoggedIn) {
    alert('Please log in with your account to play with real money.');
    return;
  }
  isDemoMode = !isDemoMode;
  if (isDemoMode) {
    modeBadge.textContent = 'FREEPLAY DEMO';
    modeBadge.classList.remove('real');
    balance = demoBalance;
  } else {
    modeBadge.textContent = 'REAL MONEY';
    modeBadge.classList.add('real');
    balance = realBalance;
  }
  updateBalanceUi();
});

/* ===================== BET BUTTONS ===================== */
betMinus.addEventListener('click', () => {
  if (spinning || inBonus) return;
  betIndex = Math.max(0, betIndex - 1);
  soundEngine.beep(440, 0.05);
  updateBetUi();
});

betPlus.addEventListener('click', () => {
  if (spinning || inBonus) return;
  betIndex = Math.min(DENOMS.length - 1, betIndex + 1);
  soundEngine.beep(520, 0.05);
  updateBetUi();
});

btnMaxBet.addEventListener('click', () => {
  if (spinning || inBonus) return;
  betIndex = DENOMS.length - 1;
  soundEngine.beep(660, 0.08);
  updateBetUi();
});

btnAuto.addEventListener('click', () => {
  isAutoPlaying = !isAutoPlaying;
  btnAuto.style.filter = isAutoPlaying ? 'brightness(1.3) hue-rotate(30deg)' : 'none';
  if (isAutoPlaying && !spinning) {
    triggerRoyalSpin();
  }
});

/* ===================== GRID INITIALIZATION ===================== */
function buildGrid() {
  reelGridEl.innerHTML = '';
  cells = [];
  const initialPool = ['BURJ_AL_ARAB', 'BURJ_AL_ARAB', 'GOLD_TEAPOT', 'BURJ_AL_ARAB', 'BURJ_AL_ARAB',
                       'A', 'RED_SUPERCAR', 'BURJ_AL_ARAB', 'K', 'GOLD_TEAPOT',
                       'BURJ_AL_ARAB', 'GOLD_COIN', 'GOLD_TEAPOT', 'SHEIKH', 'BURJ_AL_ARAB'];
  for (let r = 0; r < ROWS; r++) {
    for (let c = 0; c < COLS; c++) {
      const idx = r * COLS + c;
      const cell = document.createElement('div');
      cell.className = 'reel-cell';
      cell.dataset.row = r;
      cell.dataset.col = c;
      const canvas = document.createElement('canvas');
      canvas.className = 'symbol-canvas';
      canvas.width = RES; canvas.height = RES;
      const badge = document.createElement('div');
      badge.className = 'lock-badge';
      cell.appendChild(canvas);
      cell.appendChild(badge);
      reelGridEl.appendChild(cell);
      const key = initialPool[idx] || 'BURJ_AL_ARAB';
      const obj = { el: cell, canvas, ctx: canvas.getContext('2d'), badge, row: r, col: c, idx, key };
      cells.push(obj);
      drawSymbol(obj.ctx, key, RES, RES, key === 'GOLD_COIN');
    }
  }
}
buildGrid();
updateBalanceUi();
updateBetUi();

/* ===================== REEL ANIMATION & SPIN ===================== */
function animateReelColumn(colIndex, finalKeys, onDone) {
  const colCells = [0, 1, 2].map(r => cells[r * COLS + colIndex]);
  const pool = symbolKeys;
  const iv = setInterval(() => {
    colCells.forEach(c => {
      c.canvas.classList.add('spinning');
      drawSymbol(c.ctx, pool[Math.floor(Math.random() * pool.length)], RES, RES, false);
    });
  }, 50);

  const stopDelay = isTurbo ? (250 + colIndex * 120) : (500 + colIndex * 200);

  setTimeout(() => {
    clearInterval(iv);
    colCells.forEach((c, r) => {
      c.key = finalKeys[r] || 'GOLD_COIN';
      c.canvas.classList.remove('spinning');
      drawSymbol(c.ctx, c.key, RES, RES, c.key === 'GOLD_COIN');
      c.canvas.classList.add('landing');
      setTimeout(() => c.canvas.classList.remove('landing'), 350);
    });
    soundEngine.playReelStop(colIndex);
    if (onDone) onDone();
  }, stopDelay);
}

function triggerRoyalSpin() {
  if (spinning || inBonus) return;

  const bet = currentBet();

  if (isDemoMode && demoSpinsDone >= globalDemoSpinsLimit) {
    document.getElementById('depositPopupModal').classList.add('show');
    isAutoPlaying = false;
    btnAuto.style.filter = 'none';
    return;
  }

  if (balance < bet) {
    messageText.textContent = 'INSUFFICIENT BALANCE!';
    messageText.classList.add('message-win-highlight');
    if (!isDemoMode) {
      document.getElementById('depositPopupModal').classList.add('show');
    }
    isAutoPlaying = false;
    btnAuto.style.filter = 'none';
    return;
  }

  spinning = true;
  spinBtn.disabled = true;
  spinBtn.classList.add('spinning');
  messageText.textContent = 'GOOD LUCK!';
  messageText.classList.remove('message-win-highlight');

  balance -= bet;
  updateBalanceUi();

  fetch("{{ route('royalemirates.spin') }}", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-TOKEN": CSRF_TOKEN,
      "Accept": "application/json"
    },
    body: JSON.stringify({
      bet_amount: bet,
      is_demo: isDemoMode,
      demo_spins_count: demoSpinsDone
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.status === 'deposit_required') {
      spinning = false;
      spinBtn.disabled = false;
      spinBtn.classList.remove('spinning');
      balance += bet;
      updateBalanceUi();
      document.getElementById('depositPopupModal').classList.add('show');
      isAutoPlaying = false;
      btnAuto.style.filter = 'none';
      return;
    }

    if (data.error) {
      spinning = false;
      spinBtn.disabled = false;
      spinBtn.classList.remove('spinning');
      balance += bet;
      updateBalanceUi();
      messageText.textContent = data.error;
      isAutoPlaying = false;
      btnAuto.style.filter = 'none';
      return;
    }

    soundEngine.playSpin();

    let completedCols = 0;
    for (let c = 0; c < COLS; c++) {
      const colFinal = [data.grid[0][c], data.grid[1][c], data.grid[2][c]];
      animateReelColumn(c, colFinal, () => {
        completedCols++;
        if (completedCols === COLS) {
          handleSpinResult(data, bet);
        }
      });
    }
  })
  .catch(err => {
    spinning = false;
    spinBtn.disabled = false;
    spinBtn.classList.remove('spinning');
    balance += bet;
    updateBalanceUi();
    messageText.textContent = 'CONNECTION ERROR';
    isAutoPlaying = false;
    btnAuto.style.filter = 'none';
  });
}

function handleSpinResult(data, bet) {
  spinning = false;
  spinBtn.disabled = false;
  spinBtn.classList.remove('spinning');

  if (isDemoMode) {
    demoSpinsDone++;
    demoBalance = balance + (data.win_amount || 0);
    balance = demoBalance;
  } else if (data.new_balance !== null && data.new_balance !== undefined) {
    realBalance = parseFloat(data.new_balance);
    balance = realBalance;
  }
  updateBalanceUi();

  if (data.triggered_hold_spin) {
    startHoldAndSpin(data, bet);
    return;
  }

  if (data.is_win && data.win_amount > 0) {
    soundEngine.playWin();
    messageText.innerHTML = `WIN: ${money(data.win_amount)} BDT! &nbsp;|&nbsp; TOTAL: ${money(balance)} BDT`;
    messageText.classList.add('message-win-highlight');
    triggerCoinBurst(false);
  } else {
    messageText.textContent = 'MIN. BET 1.00 - MAX. BET 500.00 BDT';
    messageText.classList.remove('message-win-highlight');
  }

  if (isAutoPlaying) {
    setTimeout(() => {
      if (isAutoPlaying && !spinning) triggerRoyalSpin();
    }, isTurbo ? 600 : 1200);
  }
}

/* ===================== HOLD AND SPIN BONUS ===================== */
function startHoldAndSpin(data, bet) {
  inBonus = true;
  soundEngine.playBonus();
  bonusBanner.classList.add('show');
  bonusSub.textContent = '3 respins remaining';

  cells.forEach(c => {
    if (c.key === 'GOLD_COIN') {
      const valKey = `${c.row}_${c.col}`;
      const val = data.coin_values ? data.coin_values[valKey] : bet * 2;
      c.el.classList.add('locked');
      c.badge.textContent = money(val);
      drawSymbol(c.ctx, 'GOLD_COIN', RES, RES, true);
    }
  });

  messageText.textContent = '🌟 HOLD & SPIN BONUS ACTIVE!';
  messageText.classList.add('message-win-highlight');
  triggerCoinBurst(true);

  setTimeout(() => {
    endHoldAndSpin(data);
  }, 2400);
}

function endHoldAndSpin(data) {
  soundEngine.playWin();
  let winText = `🎉 BONUS WIN: ${money(data.win_amount)} BDT!`;
  if (data.jackpot_won) {
    winText = `🏆 ${data.jackpot_won} JACKPOT: ${money(data.win_amount)} BDT!`;
  }
  messageText.textContent = winText;
  triggerCoinBurst(true);

  setTimeout(() => {
    cells.forEach(c => {
      c.el.classList.remove('locked');
      c.badge.textContent = '';
    });
    inBonus = false;
    bonusBanner.classList.remove('show');
    if (isAutoPlaying) {
      setTimeout(() => { if (isAutoPlaying && !spinning) triggerRoyalSpin(); }, 1200);
    }
  }, 2200);
}

spinBtn.addEventListener('click', triggerRoyalSpin);

/* ===================== PARTICLES FX ===================== */
const fxCanvas = document.getElementById('fxCanvas');
const fxCtx = fxCanvas.getContext('2d');
let particles = [];
function resizeFx() {
  const rect = document.getElementById('reelsStage').getBoundingClientRect();
  fxCanvas.width = rect.width;
  fxCanvas.height = rect.height;
}
resizeFx();
window.addEventListener('resize', resizeFx);

function triggerCoinBurst(big) {
  const n = big ? 60 : 25;
  for (let i = 0; i < n; i++) {
    particles.push({
      x: fxCanvas.width * 0.5 + (Math.random() - 0.5) * fxCanvas.width * 0.6,
      y: fxCanvas.height * 0.3,
      vx: (Math.random() - 0.5) * 6,
      vy: -(Math.random() * 6 + 3),
      rot: Math.random() * Math.PI,
      vr: (Math.random() - 0.5) * 0.3,
      size: 7 + Math.random() * 8,
      life: 1
    });
  }
}

function fxLoop() {
  fxCtx.clearRect(0, 0, fxCanvas.width, fxCanvas.height);
  particles.forEach(p => {
    p.vy += 0.28; p.x += p.vx; p.y += p.vy; p.rot += p.vr; p.life -= 0.015;
    fxCtx.save();
    fxCtx.globalAlpha = Math.max(p.life, 0);
    fxCtx.translate(p.x, p.y);
    fxCtx.rotate(p.rot);
    const g = fxCtx.createLinearGradient(-p.size, -p.size, p.size, p.size);
    g.addColorStop(0, '#fff6da'); g.addColorStop(1, '#caa01f');
    fxCtx.fillStyle = g;
    fxCtx.beginPath();
    fxCtx.ellipse(0, 0, p.size * 0.5, p.size * 0.5, 0, 0, Math.PI * 2);
    fxCtx.fill();
    fxCtx.restore();
  });
  particles = particles.filter(p => p.life > 0 && p.y < fxCanvas.height + 40);
  requestAnimationFrame(fxLoop);
}
fxLoop();

/* ===================== STARFIELD CANVAS ===================== */
const bg = document.getElementById('bgCanvas');
const bgCtx = bg.getContext('2d');
let stars = [];
function resizeBg() {
  bg.width = window.innerWidth; bg.height = window.innerHeight;
  stars = [];
  const n = Math.floor((bg.width * bg.height) / 9000);
  for (let i = 0; i < n; i++) {
    stars.push({
      x: Math.random() * bg.width,
      y: Math.random() * bg.height,
      r: Math.random() * 1.5 + 0.3,
      phase: Math.random() * Math.PI * 2,
      speed: 0.02 + Math.random() * 0.03
    });
  }
}
resizeBg();
window.addEventListener('resize', resizeBg);

let t = 0;
function bgLoop() {
  t += 1;
  bgCtx.clearRect(0, 0, bg.width, bg.height);
  stars.forEach(s => {
    const tw = 0.5 + 0.5 * Math.sin(t * s.speed + s.phase);
    bgCtx.globalAlpha = 0.2 + tw * 0.8;
    bgCtx.fillStyle = '#e0f2fe';
    bgCtx.beginPath();
    bgCtx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
    bgCtx.fill();
  });
  bgCtx.globalAlpha = 1;
  requestAnimationFrame(bgLoop);
}
bgLoop();

/* ===================== MODAL HANDLERS ===================== */
const paytableModal = document.getElementById('paytableModal');
const settingsModal = document.getElementById('settingsModal');
const depositPopupModal = document.getElementById('depositPopupModal');

document.getElementById('btnHelp').addEventListener('click', () => paytableModal.classList.add('show'));
document.getElementById('btnClosePaytable').addEventListener('click', () => paytableModal.classList.remove('show'));

document.getElementById('btnSettings').addEventListener('click', () => settingsModal.classList.add('show'));
document.getElementById('btnCloseSettings').addEventListener('click', () => settingsModal.classList.remove('show'));

document.getElementById('btnCloseDeposit').addEventListener('click', () => depositPopupModal.classList.remove('show'));

document.getElementById('checkTurbo').addEventListener('change', (e) => { isTurbo = e.target.checked; });
document.getElementById('checkSound').addEventListener('change', (e) => {
  if (e.target.checked && soundEngine.muted) soundEngine.toggleMute();
  else if (!e.target.checked && !soundEngine.muted) soundEngine.toggleMute();
});

function toggleFullScreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(() => {});
  } else {
    document.exitFullscreen();
  }
}
document.getElementById('btnFullscreen').addEventListener('click', toggleFullScreen);
document.getElementById('btnToggleFull').addEventListener('click', toggleFullScreen);

/* ===================== PAYTABLE BUILDER ===================== */
(function buildPaytableUi() {
  const grid = document.getElementById('paytableGrid');
  Object.keys(PAYTABLE).forEach(k => {
    const item = document.createElement('div');
    item.className = 'pay-item';
    item.innerHTML = `
      <img src="{{ asset('assets/image/Royal Emirates Hold and Spin') }}/${symbolImageFiles[k]}" alt="${k}">
      <div class="pay-item-info">
        <div class="pay-item-name">${PAY_NAMES[k] || k}</div>
        <div class="pay-item-val">${PAYTABLE[k]}x Bet</div>
      </div>
    `;
    grid.appendChild(item);
  });
})();

})();
</script>
</body>
</html>
