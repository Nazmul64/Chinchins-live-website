<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Roman Slots - 1XGAMES</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Montserrat:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

  <style>
    * { 
      margin:0; 
      padding:0; 
      box-sizing:border-box; 
      font-family:'Montserrat', sans-serif; 
      user-select:none; 
      -webkit-user-select:none; 
      -webkit-user-drag:none; 
    }
    img { pointer-events: none; -webkit-user-drag: none; }
    html, body { background: #060303; color: #f8fafc; min-height: 100vh; overflow-x: hidden; }

    .game-page-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 12px 16px 40px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 12px;
    }

    .top-nav-bar {
      width: 100%;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .breadcrumbs {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 700;
      color: #94a3b8;
    }
    .breadcrumbs a { color: #eab308; text-decoration: none; }

    .audio-controls {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .audio-btn {
      background: rgba(30, 20, 15, 0.85);
      border: 1px solid #ca8a04;
      color: #facc15;
      padding: 6px 12px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
    }
    .audio-btn:hover { background: #ca8a04; color: #000; }

    /* Native Game Stage (Seamless Background) */
    .stage-wrapper {
      width: 100%;
      max-width: 1100px;
      display: flex;
      justify-content: center;
    }

    #stage {
      position: relative;
      width: 100%;
      aspect-ratio: 1170 / 658;
      background: url("{{ asset('roman-slot/assets/background.jpg') }}") center / 100% 100% no-repeat;
      user-select: none;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 15px 50px rgba(0,0,0,0.9), 0 0 30px rgba(202, 138, 4, 0.2);
    }

    /* Transparent Reel Cells */
    .cell {
      position: absolute;
      background: transparent;
      overflow: hidden;
      transition: filter 0.2s ease, transform 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .cell img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }
    .cell.spinning img {
      animation: reelSpinDownward 0.08s linear infinite;
      filter: blur(2px);
    }
    @keyframes reelSpinDownward {
      0% { transform: translateY(-40%); }
      100% { transform: translateY(40%); }
    }
    @keyframes symbolTumbleIn {
      0% {
        transform: translateY(-90%) scaleY(1.2);
        opacity: 0.2;
      }
      60% {
        transform: translateY(10%) scaleY(0.92);
        opacity: 1;
      }
      80% {
        transform: translateY(-3%) scaleY(1.03);
      }
      100% {
        transform: translateY(0) scaleY(1);
        opacity: 1;
      }
    }
    .cell.symbol-tumble {
      animation: symbolTumbleIn 0.35s cubic-bezier(0.2, 0.9, 0.3, 1.2) forwards;
    }
    .cell.win {
      z-index: 5;
      filter: drop-shadow(0 0 12px #facc15) brightness(1.2);
      animation: pulseWin 0.5s infinite alternate ease-in-out;
    }
    .cell.dim {
      opacity: 0.35;
      filter: grayscale(0.5);
    }
    .cell.sc {
      z-index: 6;
      filter: drop-shadow(0 0 16px #ffffff) brightness(1.3);
      animation: pulseScatter 0.45s infinite alternate ease-in-out;
    }

    @keyframes pulseWin {
      from { transform: scale(1); }
      to { transform: scale(1.08); }
    }
    @keyframes pulseScatter {
      from { transform: scale(1) rotate(-2deg); }
      to { transform: scale(1.12) rotate(2deg); }
    }

    /* Native UI Readout Texts with Opaque Backplates covering background image art */
    .val {
      position: absolute;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff4c6;
      background: #170d06;
      border: 1.5px solid #854d0e;
      border-radius: 5px;
      box-shadow: inset 0 2px 5px rgba(0,0,0,0.9), 0 0 6px rgba(133, 77, 14, 0.4);
      font-family: 'Montserrat', sans-serif;
      font-weight: 900;
      font-size: clamp(10px, 1.4vw, 17px);
      text-shadow: 0 1px 2px #000;
      pointer-events: none;
      z-index: 4;
      white-space: nowrap;
      overflow: hidden;
      padding: 0 4px;
    }

    /* Clickable Hotspots overlaying native background buttons */
    .hit {
      position: absolute;
      cursor: pointer;
      border-radius: 6px;
      transition: background 0.15s;
    }
    .hit:hover {
      background: rgba(250, 204, 21, 0.15);
    }
    .hit:active {
      background: rgba(255, 255, 255, 0.3);
      transform: scale(0.96);
    }

    #spin {
      border-radius: 50%;
    }
    #spin.busy {
      pointer-events: none;
      opacity: 0.85;
      filter: grayscale(0.3);
    }

    #msg {
      position: absolute;
      left: 17.436%;
      top: 81.2%;
      width: 65.214%;
      height: 4.5%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #ffe9a8;
      font-family: 'Cinzel', 'Georgia', serif;
      font-weight: 800;
      font-size: clamp(10px, 1.6vw, 18px);
      text-shadow: 0 2px 6px #000, 0 0 10px rgba(250, 204, 21, 0.6);
      pointer-events: none;
      letter-spacing: 1px;
    }

    .auto-active {
      outline: 3px solid #facc15;
      background: rgba(250, 204, 21, 0.25) !important;
      border-radius: 8px;
    }

    /* Top Right Actions & Real/Demo Pill */
    .top-nav-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .mode-pill-toggle {
      display: inline-flex;
      align-items: center;
      background: rgba(18, 10, 6, 0.95);
      border: 1.5px solid #854d0e;
      border-radius: 20px;
      padding: 3px;
      gap: 3px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.5);
    }
    .mode-pill-btn {
      background: transparent;
      border: none;
      color: #94a3b8;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.5px;
      padding: 5px 12px;
      border-radius: 16px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
      transition: all 0.2s ease;
    }
    .mode-pill-btn .mode-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: #ca8a04;
      display: inline-block;
    }
    .mode-pill-btn .demo-dot {
      background: #64748b;
    }
    .mode-pill-btn.active {
      background: linear-gradient(180deg, #facc15 0%, #ca8a04 100%);
      color: #000;
      box-shadow: 0 0 10px rgba(250, 204, 21, 0.5);
    }
    .mode-pill-btn.active .mode-dot {
      background: #000;
    }
    .mode-pill-btn#mode-demo.active {
      background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
      color: #fff;
      box-shadow: 0 0 10px rgba(56, 189, 248, 0.5);
    }
    .mode-pill-btn#mode-demo.active .demo-dot {
      background: #fff;
    }

    /* Desktop default: mobile console is hidden */
    .mobile-cabinet-console {
      display: none;
    }

    #spin {
      box-shadow: 0 0 10px rgba(250, 204, 21, 0.7), inset 0 0 6px rgba(250, 204, 21, 0.4);
      border: 1.5px solid rgba(250, 204, 21, 0.8);
      animation: spinGlowPulse 2s infinite ease-in-out;
    }
    @keyframes spinGlowPulse {
      0%, 100% { box-shadow: 0 0 8px rgba(250, 204, 21, 0.5); }
      50% { box-shadow: 0 0 20px rgba(250, 204, 21, 0.95), inset 0 0 8px rgba(250, 204, 21, 0.6); }
    }

    @media (max-width: 768px) {
      body {
        background: radial-gradient(circle at 50% 25%, #221208 0%, #060303 100%) !important;
        min-height: 100vh;
        overflow-y: auto;
      }
      .game-page-container {
        padding: 4px 6px 20px !important;
        gap: 8px !important;
        width: 100% !important;
        max-width: 100% !important;
      }
      .top-nav-bar {
        padding: 4px 6px !important;
        margin-bottom: 2px !important;
      }
      .breadcrumbs {
        font-size: 11px !important;
        gap: 4px !important;
      }
      .top-nav-actions {
        gap: 5px !important;
      }
      .mode-pill-btn {
        padding: 4px 8px !important;
        font-size: 10px !important;
      }
      .audio-btn {
        padding: 4px 8px !important;
        font-size: 10px !important;
      }
      #sound-label {
        display: none;
      }

      /* Big Mobile Slot Frame - Zoom directly onto the 5 Reels */
      .stage-wrapper {
        width: 100% !important;
        max-width: 100% !important;
        overflow: hidden !important;
        border-radius: 12px !important;
        display: flex !important;
        justify-content: center !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.9), 0 0 20px rgba(202, 138, 4, 0.25) !important;
        border: 2px solid #854d0e !important;
      }
      #stage {
        position: relative !important;
        width: 140% !important;
        margin-left: -20% !important;
        aspect-ratio: 1170 / 658 !important;
        border-radius: 0 !important;
      }
      .val, .hit {
        display: none !important;
      }
      #msg {
        font-size: 14px !important;
        top: 80% !important;
        font-weight: 900 !important;
        text-shadow: 0 2px 8px #000, 0 0 15px rgba(250, 204, 21, 0.9) !important;
      }

      /* Dedicated Full-Width Mobile Arcade Console */
      .mobile-cabinet-console {
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        width: 100% !important;
        max-width: 100% !important;
        background: linear-gradient(180deg, #1b0e06 0%, #0d0603 100%) !important;
        border: 2px solid #854d0e !important;
        border-radius: 14px !important;
        padding: 10px 10px 12px !important;
        box-shadow: 0 8px 30px rgba(0,0,0,0.8), inset 0 1px 1px rgba(250, 204, 21, 0.2) !important;
      }
      .mob-stats-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
      }
      .mob-stat-box {
        background: #090402;
        border: 1px solid #78350f;
        border-radius: 8px;
        padding: 6px 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
      }
      .mob-stat-label {
        font-size: 8.5px;
        font-weight: 700;
        color: #a16207;
        letter-spacing: 0.5px;
        text-transform: uppercase;
      }
      .mob-stat-value {
        font-size: 13.5px;
        font-weight: 900;
        color: #fef08a;
        white-space: nowrap;
      }
      .mob-stat-value.win {
        color: #4ade80;
        text-shadow: 0 0 10px rgba(74, 222, 128, 0.6);
      }
      .mob-chips-row {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 4px;
      }
      .mob-chip {
        background: #271912;
        border: 1px solid #78350f;
        color: #fde047;
        font-size: 11px;
        font-weight: 800;
        padding: 7px 0;
        border-radius: 7px;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s;
      }
      .mob-chip.active {
        background: linear-gradient(180deg, #facc15 0%, #ca8a04 100%);
        color: #000;
        border-color: #fef08a;
        box-shadow: 0 0 10px rgba(250, 204, 21, 0.5);
      }
      .mob-controls-row {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr;
        gap: 6px;
      }
      .mob-stepper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #0a0503;
        border: 1.5px solid #854d0e;
        border-radius: 10px;
        padding: 3px 5px;
      }
      .mob-step-btn {
        width: 32px;
        height: 32px;
        background: #271912;
        border: 1px solid #78350f;
        color: #fde047;
        font-size: 18px;
        font-weight: 900;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
      }
      .mob-step-btn:active { background: #ca8a04; color: #000; }
      .mob-step-val {
        font-size: 14px;
        font-weight: 900;
        color: #fef08a;
        text-align: center;
      }
      .mob-sub-btn {
        height: 40px;
        border-radius: 10px;
        background: #271912;
        border: 1.5px solid #854d0e;
        color: #fde047;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
      }
      .mob-sub-btn.active {
        background: #854d0e;
        border-color: #facc15;
        color: #fff;
        box-shadow: 0 0 12px rgba(250, 204, 21, 0.6);
      }
      .mob-huge-spin-btn {
        width: 100%;
        height: 52px;
        background: linear-gradient(180deg, #facc15 0%, #ca8a04 45%, #854d0e 100%);
        border: 2px solid #fef08a;
        border-radius: 12px;
        color: #000;
        font-size: 17px;
        font-weight: 900;
        letter-spacing: 2px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-shadow: 0 4px 20px rgba(234, 179, 8, 0.6);
        transition: transform 0.1s, filter 0.15s;
      }
      .mob-huge-spin-btn:active {
        transform: scale(0.97);
      }
      .mob-huge-spin-btn.busy {
        opacity: 0.65;
        cursor: not-allowed;
      }
    }
  </style>
</head>
<body oncontextmenu="return false;">

  @include('customer.header')

  @php
    $romanBg = $settings->bg_music ? (str_starts_with($settings->bg_music, 'assets/') || str_starts_with($settings->bg_music, '/assets/') ? asset(ltrim($settings->bg_music, '/')) : asset('storage/' . $settings->bg_music)) : asset('assets/audio/games/roman_slot_bg.mp3');
    $romanSpin = $settings->spin_sound ? (str_starts_with($settings->spin_sound, 'assets/') || str_starts_with($settings->spin_sound, '/assets/') ? asset(ltrim($settings->spin_sound, '/')) : asset('storage/' . $settings->spin_sound)) : asset('assets/audio/slots/slot_spin.wav');
    $romanWin = $settings->win_sound ? (str_starts_with($settings->win_sound, 'assets/') || str_starts_with($settings->win_sound, '/assets/') ? asset(ltrim($settings->win_sound, '/')) : asset('storage/' . $settings->win_sound)) : asset('assets/audio/slots/slot_win.wav');
  @endphp

  <!-- Audio Elements -->
  <audio id="bgm-player" src="{{ $romanBg }}" loop preload="auto"></audio>
  <audio id="spin-sound" src="{{ $romanSpin }}" preload="auto"></audio>
  <audio id="win-sound" src="{{ $romanWin }}" preload="auto"></audio>

  <div class="game-page-container">
    <div class="top-nav-bar">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}">1XGAMES</a>
        <span>/</span>
        <a href="{{ route('dashboard') }}">SLOTS</a>
        <span>/</span>
        <span style="color:#f8fafc;">ROMAN SLOTS</span>
      </div>

      <div class="top-nav-actions">
        <!-- Real / Demo Mode Toggle in Top Corner -->
        <div class="mode-pill-toggle" title="Click to toggle Real Money / Demo Mode">
          <button id="mode-real" class="mode-pill-btn active" onclick="setDemo(false)">
            <span class="mode-dot"></span> REAL
          </button>
          <button id="mode-demo" class="mode-pill-btn" onclick="setDemo(true)">
            <span class="mode-dot demo-dot"></span> DEMO
          </button>
        </div>

        <button class="audio-btn" id="sound-toggle" onclick="toggleAudio()">
          <i class="fa-solid fa-volume-high" id="sound-icon"></i>
          <span id="sound-label">Sound: ON</span>
        </button>
      </div>
    </div>

    <!-- Authentic Stage directly over Background Art -->
    <div class="stage-wrapper">
      <div id="stage">
        <div id="msg">PRESS SPIN TO PLAY</div>

        <!-- Dynamic Output Displays on Background Graphics -->
        <div class="val" id="tb" style="left:27.179%; top:92.553%; width:6.154%; height:4.103%;">20</div>
        <div class="val" id="bal" style="left:65.470%; top:92.553%; width:11.453%; height:4.103%;">{{ number_format(Auth::check() ? (float)Auth::user()->balance : 1000, 2) }}</div>
        <div class="val" id="win" style="left:81.026%; top:92.553%; width:5.983%; height:4.103%;">0.00</div>

        <!-- Clickable Native Buttons on Background Artwork -->
        <div class="hit" id="minus" style="left:24.274%; top:92.705%; width:1.709%; height:3.647%;" title="Decrease Bet"></div>
        <div class="hit" id="plus" style="left:34.188%; top:92.705%; width:1.709%; height:3.647%;" title="Increase Bet"></div>
        <div class="hit" id="max" style="left:39.231%; top:91.793%; width:5.641%; height:5.623%;" title="Max Bet"></div>
        <div class="hit" id="spin" style="left:44.701%; top:84.802%; width:10.598%; height:15.198%;" title="Spin Reels"></div>
        <div class="hit" id="autob" style="left:55.299%; top:91.793%; width:5.641%; height:5.623%;" title="Auto Spin"></div>
      </div>
    </div>

    <!-- Dedicated Full-Width Mobile Arcade Console -->
    <div class="mobile-cabinet-console">
      <div class="mob-stats-row">
        <div class="mob-stat-box">
          <span class="mob-stat-label">TOTAL BET</span>
          <span class="mob-stat-value" id="mob-bet-display">20 BDT</span>
        </div>
        <div class="mob-stat-box">
          <span class="mob-stat-label">WIN</span>
          <span class="mob-stat-value win" id="mob-win-display">0.00 BDT</span>
        </div>
        <div class="mob-stat-box">
          <span class="mob-stat-label">BALANCE</span>
          <span class="mob-stat-value" id="mob-bal-display">{{ number_format(Auth::check() ? (float)Auth::user()->balance : 1000, 2) }} BDT</span>
        </div>
      </div>

      <div class="mob-chips-row">
        <button class="mob-chip" onclick="setBet(10)">10</button>
        <button class="mob-chip active" onclick="setBet(20)">20</button>
        <button class="mob-chip" onclick="setBet(50)">50</button>
        <button class="mob-chip" onclick="setBet(100)">100</button>
        <button class="mob-chip" onclick="setBet(500)">500</button>
        <button class="mob-chip" onclick="setBet(1000)">1000</button>
      </div>

      <div class="mob-controls-row">
        <div class="mob-stepper">
          <button class="mob-step-btn" onclick="setBet(Math.max(1, bet - 10))" title="Decrease Bet">−</button>
          <span class="mob-step-val" id="mob-stepper-val">20</span>
          <button class="mob-step-btn" onclick="setBet(bet + 10)" title="Increase Bet">+</button>
        </div>

        <button class="mob-sub-btn" id="mob-auto-btn" onclick="$('autob').click()" title="Auto Spin">
          <i class="fa-solid fa-arrows-rotate"></i>
          <span>AUTO</span>
        </button>

        <button class="mob-sub-btn" onclick="$('max').click()" title="Max Bet">
          <i class="fa-solid fa-bolt"></i>
          <span>MAX</span>
        </button>
      </div>

      <button class="mob-huge-spin-btn" id="mob-spin-btn" onclick="spin()" title="Spin">
        <i class="fa-solid fa-rotate-right"></i>
        <span>SPIN TO PLAY</span>
      </button>
    </div>
  </div>

  <script>
    const ROMAN_BASE = "{{ asset('roman-slot/assets') }}/";
    const IMG = {
      S: ROMAN_BASE + "scatter.jpg",
      A: ROMAN_BASE + "coin-arch.jpg",
      V: ROMAN_BASE + "vase.jpg",
      W: ROMAN_BASE + "wild.jpg",
      F: ROMAN_BASE + "coin-altar.jpg",
      K: ROMAN_BASE + "coin-column.jpg",
      H: ROMAN_BASE + "helmet.jpg",
      L: ROMAN_BASE + "wreath.jpg",
      N: ROMAN_BASE + "coin-lion.jpg",
      D: ROMAN_BASE + "dagger.jpg"
    };

    const SYMBOL_ALIAS = {
      'H1': 'H', 'H2': 'D', 'H3': 'V', 'H4': 'L',
      'L1': 'N', 'L2': 'F', 'L3': 'K', 'L4': 'A',
      'W': 'W', 'S': 'S',
      'wild': 'W', 'scatter': 'S', 'helmet': 'H', 'dagger': 'D', 'vase': 'V',
      'wreath': 'L', 'coin-lion': 'N', 'coin-altar': 'F', 'coin-column': 'K', 'coin-arch': 'A'
    };

    const W0 = 1170, H0 = 658;
    const x0 = 204, y0 = 147, cw = 152.6, ch = 130.0;
    const BAG = 'KKKAAAFFFNNNHHLLVVDDWSS'.split('');

    const $ = id => document.getElementById(id);
    const st = $('stage');

    let bet = 20;
    let bal = parseFloat("{{ Auth::check() ? (float)Auth::user()->balance : 1000 }}");
    let isDemo = false;
    let busy = false;
    let auto = false;
    let isMuted = false;
    let grid = [], cells = [];
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('dragstart', e => { if (e.target.tagName === 'IMG') e.preventDefault(); });

    // Audio Engine
    const bgm = $('bgm-player');
    const spinSnd = $('spin-sound');
    const winSnd = $('win-sound');

    function startBGM() {
      if (!isMuted && bgm) {
        bgm.volume = 0.4;
        bgm.play().catch(() => {});
      }
    }
    function playSpinSound() {
      if (!isMuted && spinSnd) {
        try {
          spinSnd.currentTime = 0;
          spinSnd.volume = 0.75;
          spinSnd.play().catch(() => {});
        } catch(e) {}
      }
    }
    function playWinSound() {
      if (!isMuted && winSnd) {
        try {
          winSnd.currentTime = 0;
          winSnd.volume = 0.85;
          winSnd.play().catch(() => {});
        } catch(e) {}
      }
    }
    window.addEventListener('click', startBGM, { once: true });
    window.addEventListener('keydown', startBGM, { once: true });

    function toggleAudio() {
      isMuted = !isMuted;
      if (isMuted) {
        if (bgm) bgm.pause();
        if (spinSnd) spinSnd.pause();
        if (winSnd) winSnd.pause();
        $('sound-icon').className = 'fa-solid fa-volume-xmark';
        $('sound-label').innerText = 'Sound: OFF';
      } else {
        if (bgm) bgm.play().catch(() => {});
        $('sound-icon').className = 'fa-solid fa-volume-high';
        $('sound-label').innerText = 'Sound: ON';
      }
    }

    const rnd = () => BAG[Math.random() * BAG.length | 0];

    // Build 15 cells directly on the stage
    for (let r = 0; r < 3; r++) {
      grid.push([]);
      for (let c = 0; c < 5; c++) {
        const d = document.createElement('div');
        d.className = 'cell';
        d.style.cssText = `left:${(x0 + c * cw + 1) / W0 * 100}%; top:${(y0 + r * ch + 1) / H0 * 100}%; width:${(cw - 2) / W0 * 100}%; height:${(ch - 2) / H0 * 100}%;`;
        d.innerHTML = '<img>';
        st.appendChild(d);
        cells.push(d);
        grid[r].push(rnd());
      }
    }

    const draw = (r, c) => {
      const sym = grid[r][c];
      const mapped = SYMBOL_ALIAS[sym] || sym;
      cells[r * 5 + c].firstChild.src = IMG[mapped] || IMG['H'];
    };

    const all = () => {
      for (let r = 0; r < 3; r++) {
        for (let c = 0; c < 5; c++) draw(r, c);
      }
    };

    const ui = () => {
      $('tb').textContent = bet;
      $('bal').textContent = (isDemo ? 1000 : bal).toFixed(2);
      if ($('mob-bet-display')) $('mob-bet-display').textContent = bet + ' BDT';
      if ($('mob-bal-display')) $('mob-bal-display').textContent = (isDemo ? 1000 : bal).toFixed(2) + ' BDT';
      if ($('mob-stepper-val')) $('mob-stepper-val').textContent = bet;
      document.querySelectorAll('.mob-chip').forEach(c => {
        c.classList.toggle('active', parseInt(c.textContent) === bet);
      });
    };

    all();
    ui();
    $('win').textContent = '0.00';
    if ($('mob-win-display')) $('mob-win-display').textContent = '0.00 BDT';

    const clr = () => cells.forEach(d => {
      d.className = 'cell';
    });

    function setBet(v) {
      bet = Math.max(1, Math.min(50000, v));
      ui();
    }

    function setDemo(val) {
      isDemo = val;
      $('mode-real').classList.toggle('active', !val);
      $('mode-demo').classList.toggle('active', val);
      if (isDemo) {
        $('msg').textContent = 'DEMO MODE - PLAY FOR FUN';
      } else {
        $('msg').textContent = 'REAL MODE - PRESS SPIN';
      }
      ui();
    }

    function playReelLandSound(reelIdx) {
      if (isMuted) return;
      try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!window._slotAudioCtx && AudioCtx) window._slotAudioCtx = new AudioCtx();
        const ctx = window._slotAudioCtx;
        if (!ctx) return;
        if (ctx.state === 'suspended') ctx.resume();

        // Mechanical heavy reel stop thump ("দুম দুম")
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'triangle';
        const baseFreq = 200 + reelIdx * 35;
        osc.frequency.setValueAtTime(baseFreq, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(50, ctx.currentTime + 0.12);
        gain.gain.setValueAtTime(0.45, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.12);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.12);

        // Chime snap ("টুং টুং")
        const chime = ctx.createOscillator();
        const chimeGain = ctx.createGain();
        chime.type = 'sine';
        chime.frequency.setValueAtTime(1100 + reelIdx * 120, ctx.currentTime);
        chime.frequency.exponentialRampToValueAtTime(400, ctx.currentTime + 0.08);
        chimeGain.gain.setValueAtTime(0.3, ctx.currentTime);
        chimeGain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.08);
        chime.connect(chimeGain);
        chimeGain.connect(ctx.destination);
        chime.start();
        chime.stop(ctx.currentTime + 0.08);
      } catch(e) {}
    }

    async function spin() {
      if (busy) return;
      if (!isDemo && bal < bet) {
        $('msg').textContent = 'INSUFFICIENT BALANCE (SWITCH TO DEMO)';
        alert('Insufficient wallet balance. Please deposit or switch to Demo mode.');
        auto = false;
        $('autob').classList.remove('auto-active');
        if ($('mob-auto-btn')) $('mob-auto-btn').classList.remove('active');
        return;
      }

      startBGM();
      playSpinSound();
      busy = true;
      $('spin').classList.add('busy');
      if ($('mob-spin-btn')) {
        $('mob-spin-btn').classList.add('busy');
        $('mob-spin-btn').setAttribute('disabled', 'true');
      }
      if (!isDemo) {
        bal -= bet;
      }
      ui();
      $('win').textContent = '0.00';
      if ($('mob-win-display')) $('mob-win-display').textContent = '0.00 BDT';
      $('msg').textContent = 'SPINNING ROMAN REELS...';
      clr();

      cells.forEach(d => {
        d.classList.remove('symbol-tumble', 'win', 'dim', 'sc');
        d.classList.add('spinning');
      });

      const animInterval = setInterval(() => {
        for (let c = 0; c < 5; c++) {
          for (let r = 0; r < 3; r++) {
            grid[r][c] = rnd();
            draw(r, c);
          }
        }
      }, 75);

      try {
        const res = await fetch("{{ route('romanslots.spin') }}", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "Accept": "application/json"
          },
          body: JSON.stringify({
            bet: bet,
            is_demo: isDemo
          })
        });

        const data = await res.json();
        clearInterval(animInterval);

        if (!data.success) {
          cells.forEach(d => d.classList.remove('spinning'));
          $('msg').textContent = data.error || 'SPIN ERROR';
          busy = false;
          $('spin').classList.remove('busy');
          if ($('mob-spin-btn')) {
            $('mob-spin-btn').classList.remove('busy');
            $('mob-spin-btn').removeAttribute('disabled');
          }
          auto = false;
          $('autob').classList.remove('auto-active');
          if ($('mob-auto-btn')) $('mob-auto-btn').classList.remove('active');
          return;
        }

        // Reel-by-reel cascading fall from top to bottom
        for (let c = 0; c < 5; c++) {
          setTimeout(() => {
            for (let r = 0; r < 3; r++) {
              const cellIdx = r * 5 + c;
              const cellEl = cells[cellIdx];
              cellEl.classList.remove('spinning');
              grid[r][c] = data.grid[r][c];
              draw(r, c);

              cellEl.classList.remove('symbol-tumble');
              void cellEl.offsetWidth; // trigger reflow for smooth animation
              cellEl.classList.add('symbol-tumble');
            }
            playReelLandSound(c);
          }, c * 160);
        }

        setTimeout(() => {
          if (data.new_balance !== undefined && !isDemo) {
            bal = parseFloat(data.new_balance);
          } else if (isDemo) {
            bal = Math.max(0, bal - bet + (parseFloat(data.win_amount) || 0));
          }

          const winAmount = parseFloat(data.win_amount || 0);
          $('win').textContent = winAmount.toFixed(2);
          if ($('mob-win-display')) $('mob-win-display').textContent = winAmount.toFixed(2) + ' BDT';
          ui();

          if (winAmount > 0) {
            playWinSound();
            $('msg').textContent = `🎉 TRIUMPH! WIN: +${winAmount.toFixed(2)} BDT`;
            if (typeof confetti === 'function') {
              confetti({ particleCount: 70, spread: 60, origin: { y: 0.65 } });
            }
            if (typeof window.triggerWinCelebration === 'function') {
              window.triggerWinCelebration({
                amount: winAmount,
                multiplier: bet > 0 ? (winAmount / bet) : 0,
                title: 'GLORY OF ROME WIN!'
              });
            }
            if (data.hit_cells && data.hit_cells.length > 0) {
              cells.forEach((d, i) => {
                const r = Math.floor(i / 5);
                const c = i % 5;
                const isHit = data.hit_cells.some(([hr, hc]) => hr === r && hc === c);
                if (isHit) {
                  d.classList.add('win');
                } else {
                  d.classList.add('dim');
                }
              });
            }
          } else {
            $('msg').textContent = 'BETTER LUCK NEXT TIME!';
          }

          busy = false;
          $('spin').classList.remove('busy');
          if ($('mob-spin-btn')) {
            $('mob-spin-btn').classList.remove('busy');
            $('mob-spin-btn').removeAttribute('disabled');
          }

          if (auto) {
            setTimeout(spin, 1200);
          }
        }, 5 * 160 + 200);
      } catch (err) {
        clearInterval(animInterval);
        cells.forEach(d => d.classList.remove('spinning'));
        busy = false;
        $('spin').classList.remove('busy');
        if ($('mob-spin-btn')) {
          $('mob-spin-btn').classList.remove('busy');
          $('mob-spin-btn').removeAttribute('disabled');
        }
      }
    }

    $('spin').onclick = spin;
    $('plus').onclick = () => setBet(bet + 10);
    $('minus').onclick = () => setBet(Math.max(1, bet - 10));
    $('max').onclick = () => { setBet(5000); spin(); };
    $('autob').onclick = () => {
      auto = !auto;
      $('autob').classList.toggle('auto-active', auto);
      if ($('mob-auto-btn')) $('mob-auto-btn').classList.toggle('active', auto);
      if (auto && !busy) spin();
    };
  </script>
</body>
</html>
