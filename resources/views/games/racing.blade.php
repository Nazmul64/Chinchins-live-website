<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Tail Wind Racing' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden;
    background: #1a2463; color: #fff;
    font-family: "Barlow Condensed", "Segoe UI", "Roboto Condensed", system-ui, sans-serif;
  }
  canvas#raceCanvas { position: fixed; inset: 0; width: 100vw; height: 100vh; display: block; z-index: 1; }

  /* ===== SMOOTH OVERLAY SCREENS ===== */
  .overlay-screen {
    position: fixed; inset: 0; z-index: 30;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.32s ease, visibility 0.32s ease;
  }
  .overlay-screen.active { opacity: 1; pointer-events: auto; visibility: visible; }

  /* ===== MAIN MENU ===== */
  #screenMenu {
    background: radial-gradient(circle at 50% 25%, #2b45a8 0%, #17215c 60%, #0e143c 100%);
    padding: 18px;
  }
  .menu-logo { width: min(360px, 74vw); max-height: 28vh; object-fit: contain; filter: drop-shadow(0 12px 24px rgba(0,0,0,0.45)); }
  .cup-title {
    margin: 6px 0 14px; font-size: clamp(16px, 2.8vh, 24px); font-weight: 900;
    letter-spacing: 2px; color: #facc15; text-transform: uppercase;
  }
  .track-cards {
    display: flex; gap: clamp(10px, 2vw, 20px); justify-content: center; flex-wrap: wrap;
    max-width: 820px; width: 100%; margin-bottom: 18px;
  }
  .track-card {
    width: clamp(150px, 26vw, 230px); border-radius: 14px; overflow: hidden; cursor: pointer;
    border: 3px solid rgba(255,255,255,0.22); background: #1c286c;
    transition: transform 0.16s, border-color 0.16s, box-shadow 0.16s;
  }
  .track-card:hover, .track-card.selected {
    transform: translateY(-6px) scale(1.03); border-color: #facc15;
    box-shadow: 0 14px 30px rgba(250, 204, 21, 0.35);
  }
  .track-card img { width: 100%; height: clamp(86px, 16vh, 130px); object-fit: cover; display: block; }
  .track-card-body { padding: 8px 10px; text-align: left; }
  .track-card-name { font-size: 16px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px; }
  .track-card-sub { font-size: 12px; color: #93c5fd; font-weight: 700; }

  .skew-btn {
    transform: skewX(-12deg); border: 0; cursor: pointer;
    padding: 12px 34px; font-size: clamp(18px, 3vh, 24px); font-weight: 900;
    text-transform: uppercase; letter-spacing: 1px; border-radius: 6px;
    transition: transform 0.14s, filter 0.14s;
  }
  .skew-btn span { display: inline-block; transform: skewX(12deg); }
  .skew-btn:hover { filter: brightness(1.08); transform: skewX(-12deg) scale(1.04); }
  .skew-btn.gold { background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; box-shadow: 0 6px 0 #b45309; }
  .skew-btn.blue { background: linear-gradient(180deg, #4b7bec, #3867d6); color: #fff; box-shadow: 0 6px 0 #1e3799; }

  /* ===== KITE LOADER (EXACT SCREENSHOT 10) ===== */
  #screenLoader {
    background: linear-gradient(115deg, #27327a 0%, #27327a 32%, #313e8f 32%, #313e8f 68%, #212b6b 68%, #212b6b 100%);
  }
  .kite-svg { width: 92px; height: 120px; animation: kiteFloat 1.2s ease-in-out infinite; }
  @keyframes kiteFloat { 0%,100%{ transform: translateY(0) rotate(-3deg); } 50%{ transform: translateY(-10px) rotate(3deg); } }
  .load-track { width: 210px; height: 8px; background: #141b4d; border-radius: 99px; overflow: hidden; margin-top: 16px; }
  .load-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #2dd4bf, #38bdf8); transition: width 0.25s linear; }

  /* ===== TRACK INTRO BANNER (EXACT SCREENSHOT 11) ===== */
  #screenIntro {
    justify-content: flex-end; align-items: flex-start;
    padding: clamp(20px, 5vh, 48px);
    background: linear-gradient(0deg, rgba(14,20,60,0.75) 0%, rgba(14,20,60,0.12) 55%, rgba(14,20,60,0.25) 100%);
  }
  .intro-pill {
    background: rgba(25, 36, 98, 0.92); padding: 5px 14px; font-weight: 800; font-size: 15px;
    transform: skewX(-12deg); margin-bottom: 8px; display: inline-block; border-left: 4px solid #38bdf8;
  }
  .intro-pill span { display: inline-block; transform: skewX(12deg); }
  .intro-banner {
    background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f;
    padding: 10px 28px; transform: skewX(-12deg); font-size: clamp(28px, 6vh, 48px);
    font-weight: 900; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
  }
  .intro-banner span { display: inline-block; transform: skewX(12deg); }
  .intro-skip { position: absolute; right: 24px; bottom: 20px; font-size: 16px; font-weight: 800; opacity: 0.9; }

  /* ===== IN-GAME HUD (EXACT SCREENSHOTS 1-7) ===== */
  #hud { position: fixed; inset: 0; z-index: 15; pointer-events: none; display: none; }
  #hud.show { display: block; }

  /* Top-Left Position Diamond + Lap + Nearby Drivers */
  .hud-tl { position: absolute; top: 12px; left: 14px; display: flex; align-items: flex-start; gap: 10px; }
  .pos-diamond-wrap { position: relative; width: 58px; height: 74px; }
  .pos-diamond {
    width: 54px; height: 68px; clip-path: polygon(50% 0%, 100% 42%, 50% 100%, 0% 42%);
    background: linear-gradient(180deg, #e0e7ff, #94a3b8);
    display: flex; align-items: center; justify-content: center;
    font-size: 28px; font-weight: 900; color: #131c4e;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.45));
  }
  .pos-diamond.gold { background: linear-gradient(180deg, #fde047, #eab308); }
  .pos-diamond.cyan { background: linear-gradient(180deg, #67e8f9, #06b6d4); }
  .pos-total {
    position: absolute; right: -4px; bottom: 2px; background: #131c4e; color: #fff;
    font-size: 13px; font-weight: 900; padding: 1px 6px; border-radius: 4px;
  }
  .lap-stack { display: flex; flex-direction: column; gap: 5px; }
  .lap-bar {
    background: rgba(24, 34, 96, 0.9); transform: skewX(-12deg);
    padding: 5px 14px; display: flex; align-items: baseline; gap: 10px;
    border-bottom: 2px solid #38bdf8;
  }
  .lap-bar > * { transform: skewX(12deg); }
  .lap-lbl { font-size: 13px; opacity: 0.85; font-weight: 700; }
  .lap-val { font-size: 20px; font-weight: 900; }
  .lap-time { font-size: 20px; font-weight: 900; color: #f8fafc; font-variant-numeric: tabular-nums; }
  .lap-dist { font-size: 14px; font-weight: 800; color: #67e8f9; }
  .rival-row {
    background: rgba(24, 34, 96, 0.82); transform: skewX(-12deg);
    padding: 3px 12px; display: flex; align-items: center; justify-content: space-between; gap: 14px;
    font-size: 14px; font-weight: 800; width: 170px;
  }
  .rival-row > * { transform: skewX(12deg); }
  .r-chip { display: inline-block; width: 6px; height: 13px; border-radius: 2px; margin-right: 6px; vertical-align: middle; }

  /* Top-Center: 3-2-1-GO / Turn Warning / You Win */
  .hud-tc {
    position: absolute; top: 14px; left: 50%; transform: translateX(-50%);
    display: flex; flex-direction: column; align-items: center; gap: 8px;
  }
  #turnSign {
    display: none; flex-direction: column; align-items: center;
  }
  .turn-diamond {
    width: 44px; height: 44px; background: #fb923c; border: 3px solid #1e1b4b;
    transform: rotate(45deg); display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.4);
  }
  .turn-diamond span { transform: rotate(-45deg); font-size: 24px; font-weight: 900; color: #1e1b4b; }
  .turn-speed {
    margin-top: 6px; background: #fef3c7; color: #1e1b4b; font-size: 14px; font-weight: 900;
    padding: 2px 10px; border-radius: 4px; box-shadow: 0 3px 8px rgba(0,0,0,0.35);
  }
  #centerBanner {
    margin-top: 32px; background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f;
    transform: skewX(-12deg) scale(0.7); padding: 8px 34px; font-size: clamp(28px, 6vh, 44px);
    font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.45); opacity: 0; transition: all 0.2s ease;
  }
  #centerBanner.show { opacity: 1; transform: skewX(-12deg) scale(1); }
  #centerBanner span { display: inline-block; transform: skewX(12deg); }

  /* Overtake Toast (+1 Maya) */
  #overtakeToast {
    position: absolute; left: 50%; top: 44%; transform: translate(-50%, -50%);
    background: rgba(24, 34, 96, 0.92); border-left: 4px solid #38bdf8;
    padding: 4px 14px; font-size: 15px; font-weight: 900; opacity: 0;
    transition: opacity 0.2s, transform 0.3s; pointer-events: none;
  }
  #overtakeToast.show { opacity: 1; transform: translate(-50%, -70%); }

  /* Top-Right Buttons + Live Minimap (Exact Screenshot 3) */
  .hud-tr { position: absolute; top: 12px; right: 14px; display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
  .hud-btns { display: flex; gap: 6px; pointer-events: auto; }
  .hud-ico {
    width: 40px; height: 36px; border: 0; cursor: pointer;
    background: rgba(24, 34, 96, 0.92); color: #fff; font-size: 17px;
    transform: skewX(-10deg); border-radius: 5px; display: flex; align-items: center; justify-content: center;
    box-shadow: 0 3px 8px rgba(0,0,0,0.35); transition: background 0.14s;
  }
  .hud-ico span { transform: skewX(10deg); }
  .hud-ico:hover { background: #3b5bdb; }
  .minimap-box {
    width: 118px; height: 84px; background: rgba(24, 34, 96, 0.88);
    border-radius: 8px; border: 2px solid rgba(255,255,255,0.2);
    padding: 4px; box-shadow: 0 6px 14px rgba(0,0,0,0.35);
  }
  #minimapCanvas { width: 100%; height: 100%; display: block; }

  /* Bottom-Right Speedometer + TURBO (Exact Screenshots 1-7) */
  .hud-br { position: absolute; right: 16px; bottom: 14px; display: flex; align-items: flex-end; gap: 10px; pointer-events: auto; }
  .turbo-bar {
    background: rgba(24, 34, 96, 0.92); transform: skewX(-12deg);
    padding: 7px 14px; display: flex; align-items: center; gap: 6px;
    cursor: pointer; border-bottom: 3px solid #facc15;
    box-shadow: 0 6px 14px rgba(0,0,0,0.4);
  }
  .turbo-bar > * { transform: skewX(12deg); }
  .turbo-lbl { font-size: 15px; font-weight: 900; color: #facc15; letter-spacing: 1px; margin-right: 4px; }
  .bolt { font-size: 20px; color: #334155; transition: transform 0.15s, color 0.15s; }
  .bolt.on { color: #facc15; text-shadow: 0 0 10px rgba(250, 204, 21, 0.85); }
  .bolt.active { color: #38bdf8; transform: scale(1.25); text-shadow: 0 0 14px #38bdf8; }

  .speedo {
    position: relative; width: 108px; height: 108px; border-radius: 50%;
    background: radial-gradient(circle, #1e2a70 55%, #121a4d 100%);
    border: 4px solid #334155; box-shadow: 0 8px 20px rgba(0,0,0,0.5);
    display: flex; flex-direction: column; align-items: center; justify-content: center;
  }
  #rpmCanvas { position: absolute; inset: 0; width: 100%; height: 100%; }
  .spd-val { font-size: 30px; font-weight: 900; line-height: 0.95; font-variant-numeric: tabular-nums; z-index: 2; }
  .spd-unit { font-size: 10px; opacity: 0.8; font-weight: 800; z-index: 2; }
  .spd-gear { font-size: 16px; font-weight: 900; color: #facc15; margin-top: 2px; z-index: 2; }

  /* Mobile Touch Controls (Left/Right + Brake) */
  .touch-controls {
    position: absolute; left: 16px; bottom: 16px; display: flex; gap: 10px; pointer-events: auto;
  }
  .touch-btn {
    width: 56px; height: 56px; border-radius: 14px; border: 2px solid rgba(255,255,255,0.3);
    background: rgba(24, 34, 96, 0.72); color: #fff; font-size: 24px; font-weight: 900;
    display: flex; align-items: center; justify-content: center; cursor: pointer;
  }
  .touch-btn:active { background: #facc15; color: #161d4f; }

  /* ===== MODALS (PAUSED / SETTINGS / YOU WIN / BREEZE CUP) ===== */
  .modal-backdrop {
    position: fixed; inset: 0; z-index: 45; background: rgba(10, 15, 44, 0.72);
    display: flex; align-items: center; justify-content: center; padding: 14px;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s;
  }
  .modal-backdrop.open { opacity: 1; pointer-events: auto; visibility: visible; }
  .race-modal {
    position: relative; width: min(560px, 94vw); max-height: 92vh; overflow-y: auto;
    background: linear-gradient(155deg, #273688 0%, #1d286a 100%);
    border-radius: 12px; padding: 34px 22px 20px;
    box-shadow: 0 22px 54px rgba(0, 0, 0, 0.65);
  }
  .race-modal.wide { width: min(720px, 95vw); }
  .modal-ribbon {
    position: absolute; top: -18px; left: 50%; transform: translateX(-50%) skewX(-12deg);
    background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f;
    padding: 6px 36px; font-size: clamp(20px, 3.6vh, 28px); font-weight: 900;
    text-transform: uppercase; letter-spacing: 1px; white-space: nowrap;
    box-shadow: 0 6px 14px rgba(0,0,0,0.4);
  }
  .modal-ribbon span { display: inline-block; transform: skewX(12deg); }
  .modal-close {
    position: absolute; top: -14px; right: 10px; width: 34px; height: 34px;
    background: #f97316; border: 0; color: #fff; font-size: 20px; font-weight: 900;
    transform: rotate(45deg); cursor: pointer; display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.4);
  }
  .modal-close span { transform: rotate(-45deg); }

  .pause-stack { display: flex; flex-direction: column; gap: 10px; max-width: 340px; margin: 10px auto 0; }
  .pause-stack .skew-btn { width: 100%; padding: 11px 20px; font-size: 19px; }

  /* Settings Grid (Exact Screenshot 13) */
  .set-seg { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 8px 0 14px; }
  .seg-btn {
    padding: 10px 6px; border: 0; border-radius: 6px; cursor: pointer;
    background: #172059; color: #cbd5e1; font-weight: 800; font-size: 15px;
  }
  .seg-btn.active { background: #facc15; color: #161d4f; }
  .set-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
  .set-tile {
    background: #172059; border-radius: 8px; padding: 11px 14px;
    display: flex; align-items: center; justify-content: space-between; font-weight: 800; font-size: 15px;
    cursor: pointer; border: 0; color: #fff;
  }
  .set-tile.blue { background: #3b5bdb; justify-content: center; gap: 8px; }
  .dia-toggle {
    width: 44px; height: 22px; border: 2px solid #93c5fd; border-radius: 4px; position: relative;
  }
  .dia-knob {
    width: 18px; height: 18px; background: #93c5fd; transform: rotate(45deg);
    position: absolute; top: 0; left: 2px; transition: left 0.2s, background 0.2s;
  }
  .dia-toggle.on .dia-knob { left: 22px; background: #facc15; }

  /* Finish & Cup Leaderboard (Exact Screenshots 8 & 9) */
  .finish-grid { display: grid; grid-template-columns: 230px 1fr; gap: 16px; align-items: start; }
  @media (max-width: 640px) { .finish-grid { grid-template-columns: 1fr; } }
  .finish-shot { position: relative; border-radius: 8px; overflow: hidden; border: 3px solid #fff; }
  .finish-shot img { width: 100%; height: 150px; object-fit: cover; display: block; }
  .lap-boxes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 8px; }
  .lap-box { background: #141d52; border-radius: 6px; padding: 6px 4px; text-align: center; }
  .lap-box small { display: block; font-size: 11px; color: #94a3b8; }
  .lap-box b { font-size: 14px; }
  .rank-list { display: flex; flex-direction: column; gap: 5px; }
  .rank-item {
    display: flex; align-items: center; justify-content: space-between;
    background: #172059; padding: 6px 12px; border-radius: 5px; font-weight: 800; font-size: 15px;
  }
  .rank-item.me { background: linear-gradient(90deg, #facc15, #f59f00); color: #161d4f; }
  .cup-thumbs { display: flex; justify-content: center; gap: 10px; margin-bottom: 12px; }
  .cup-thumbs img { width: 96px; height: 54px; object-fit: cover; border-radius: 6px; border: 2px solid #facc15; }
  .cup-bar-bg { flex: 1; height: 8px; background: #0f1742; border-radius: 99px; margin: 0 12px; overflow: hidden; }
  .cup-bar-fill { height: 100%; background: #2dd4bf; border-radius: 99px; }
  .rank-item.me .cup-bar-fill { background: #161d4f; }
  .modal-footer-btns { display: flex; justify-content: space-between; gap: 12px; margin-top: 16px; }
  .modal-footer-btns .skew-btn { flex: 1; padding: 10px 14px; font-size: 18px; }
</style>
</head>
<body>
<canvas id="raceCanvas"></canvas>

<!-- SCREEN 1: MAIN MENU -->
<div class="overlay-screen active" id="screenMenu">
  <img class="menu-logo" src="/games/racing/assets/logo.webp" alt="Tail Wind">
  <div class="cup-title">BREEZE CUP • 12 CARS • 3D ARCADE RACING</div>
  <div class="track-cards" id="trackCards">
    <div class="track-card selected" data-track="storm_coast" onclick="selectTrack('storm_coast')">
      <img src="/games/racing/assets/poster-storm-day.webp" alt="Storm Coast">
      <div class="track-card-body">
        <div class="track-card-name">1. Storm Coast</div>
        <div class="track-card-sub">Day • Coastal Highway &amp; Bridge</div>
      </div>
    </div>
    <div class="track-card" data-track="storm_sunset" onclick="selectTrack('storm_sunset')">
      <img src="/games/racing/assets/poster-storm-rain.webp" alt="Storm Coast Sunset">
      <div class="track-card-body">
        <div class="track-card-name">2. Harbor Sunset</div>
        <div class="track-card-sub">Sunset • Windmills &amp; Sea Bridge</div>
      </div>
    </div>
    <div class="track-card" data-track="red_highlands" onclick="selectTrack('red_highlands')">
      <img src="/games/racing/assets/poster-highlands-night.webp" alt="Red Highlands">
      <div class="track-card-body">
        <div class="track-card-name">3. Red Highlands</div>
        <div class="track-card-sub">Night • Tunnel &amp; Mountain Town</div>
      </div>
    </div>
  </div>
  <button class="skew-btn gold" onclick="launchTrackSequence()"><span>▶ PLAY BREEZE CUP</span></button>
</div>

<!-- SCREEN 2: KITE LOADER (EXACT SCREENSHOT 10) -->
<div class="overlay-screen" id="screenLoader">
  <svg class="kite-svg" viewBox="0 0 100 130">
    <polygon points="50,5 85,48 50,90 15,48" fill="#facc15" stroke="#eab308" stroke-width="2"/>
    <polygon points="50,5 85,48 50,48" fill="#fde047"/>
    <polygon points="50,48 85,48 50,90" fill="#f59e0b"/>
    <path d="M50,90 Q42,102 52,112 Q58,120 48,128" fill="none" stroke="#e2e8f0" stroke-width="2"/>
    <polygon points="43,100 51,103 43,106" fill="#06b6d4"/>
    <polygon points="55,109 47,112 55,115" fill="#f97316"/>
    <polygon points="45,118 53,121 45,124" fill="#facc15"/>
  </svg>
  <div class="load-track"><div class="load-fill" id="loadFill"></div></div>
</div>

<!-- SCREEN 3: TRACK INTRO BANNER (EXACT SCREENSHOT 11) -->
<div class="overlay-screen" id="screenIntro" onclick="skipIntro()">
  <div class="intro-pill"><span id="introCup">Breeze Cup 1/3</span></div>
  <div class="intro-banner"><span id="introName">STORM COAST</span></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <div class="intro-pill"><span id="introMeta">🏁 3 laps &nbsp; 🚗 12 cars &nbsp; ★ Easy</span></div>
    <div class="intro-pill"><span>🟡 Rival to beat: <b>Zuri</b></span></div>
  </div>
  <div class="intro-skip">Tap to skip</div>
</div>

<!-- IN-GAME HUD (EXACT SCREENSHOTS 1-7) -->
<div id="hud">
  <div class="hud-tl">
    <div class="pos-diamond-wrap">
      <div class="pos-diamond" id="posDiamond">12</div>
      <div class="pos-total">/12</div>
    </div>
    <div class="lap-stack">
      <div class="lap-bar">
        <span class="lap-lbl">Lap</span>
        <span class="lap-val" id="hudLap">1/3</span>
        <span class="lap-time" id="hudTime">0:00.0</span>
        <span class="lap-dist" id="hudDist">3.6 km</span>
      </div>
      <div class="rival-row" id="rivalAhead"><span><i class="r-chip" style="background:#38bdf8;"></i>11 Duda</span><span>1.1</span></div>
      <div class="rival-row" id="rivalBehind" style="display:none;"><span><i class="r-chip" style="background:#ef4444;"></i>10 Iara</span><span>0.5</span></div>
    </div>
  </div>

  <div class="hud-tc">
    <div id="turnSign">
      <div class="turn-diamond"><span id="turnArrow">↰</span></div>
      <div class="turn-speed" id="turnSpeed">195 km/h</div>
    </div>
    <div id="centerBanner"><span id="centerBannerTxt">3</span></div>
  </div>

  <div id="overtakeToast">+1 Maya</div>

  <div class="hud-tr">
    <div class="hud-btns">
      <button class="hud-ico" id="btnMute" onclick="toggleMute()" title="Sound"><span>🔊</span></button>
      <button class="hud-ico" onclick="openSettings()" title="Settings"><span>⚙</span></button>
      <button class="hud-ico" onclick="togglePause()" title="Pause"><span>⏸</span></button>
    </div>
    <div class="minimap-box" title="Live Track Location">
      <canvas id="minimapCanvas" width="110" height="76"></canvas>
    </div>
  </div>

  <div class="touch-controls">
    <button class="touch-btn" id="btnLeft">◀</button>
    <button class="touch-btn" id="btnRight">▶</button>
    <button class="touch-btn" id="btnBrake" style="font-size:15px;">BRK</button>
  </div>

  <div class="hud-br">
    <div class="turbo-bar" onclick="triggerTurbo()" title="Activate Turbo (Space)">
      <span class="turbo-lbl">TURBO</span>
      <span class="bolt on" id="bolt1">⚡</span>
      <span class="bolt" id="bolt2">⚡</span>
      <span class="bolt" id="bolt3">⚡</span>
    </div>
    <div class="speedo">
      <canvas id="rpmCanvas" width="108" height="108"></canvas>
      <div class="spd-val" id="hudSpeed">0</div>
      <div class="spd-unit">km/h</div>
      <div class="spd-gear" id="hudGear">1</div>
    </div>
  </div>
</div>

<!-- PAUSED MODAL (EXACT SCREENSHOT 12) -->
<div class="modal-backdrop" id="pauseModal">
  <div class="race-modal">
    <div class="modal-ribbon"><span>PAUSED</span></div>
    <button class="modal-close" onclick="togglePause()"><span>×</span></button>
    <div class="pause-stack">
      <button class="skew-btn gold" onclick="togglePause()"><span>▶ RESUME</span></button>
      <button class="skew-btn blue" onclick="restartRace()"><span>↻ RESTART</span></button>
      <button class="skew-btn blue" onclick="togglePhotoMode()"><span>📷 PHOTO MODE</span></button>
      <button class="skew-btn blue" onclick="quitToMenu()"><span>🏠 QUIT</span></button>
    </div>
  </div>
</div>

<!-- SETTINGS MODAL (EXACT SCREENSHOT 13) -->
<div class="modal-backdrop" id="settingsModal">
  <div class="race-modal">
    <div class="modal-ribbon"><span>SETTINGS</span></div>
    <button class="modal-close" onclick="closeSettings()"><span>×</span></button>
    <div style="font-weight:800;font-size:15px;color:#cbd5e1;">Graphics</div>
    <div class="set-seg">
      <button class="seg-btn active" onclick="setGfx(this,'auto')">Auto</button>
      <button class="seg-btn" onclick="setGfx(this,'light')">Light</button>
      <button class="seg-btn" onclick="setGfx(this,'medium')">Medium</button>
      <button class="seg-btn" onclick="setGfx(this,'full')">Full</button>
    </div>
    <div class="set-row">
      <div class="set-tile" onclick="toggleLessMotion()">
        <span>💧 Less motion</span>
        <div class="dia-toggle" id="togMotion"><div class="dia-knob"></div></div>
      </div>
      <div class="set-tile" onclick="toggleFullscreen()">
        <span>⛶ Full screen</span>
        <div class="dia-toggle" id="togFull"><div class="dia-knob"></div></div>
      </div>
    </div>
    <div class="set-row">
      <button class="set-tile blue" onclick="closeSettings()">💬 English</button>
      <button class="set-tile blue" onclick="alert('Use ◀ ▶ or A / D to steer, SPACE or click TURBO to boost! Touch cyan ⚡ tokens on the road for instant speed boost!')">🎮 How to play</button>
    </div>
  </div>
</div>

<!-- RACE FINISH / YOU WIN! MODAL (EXACT SCREENSHOT 8) -->
<div class="modal-backdrop" id="finishModal">
  <div class="race-modal wide">
    <div class="modal-ribbon"><span id="finRibbon">YOU WIN!</span></div>
    <div class="finish-grid">
      <div>
        <div class="finish-shot">
          <img id="finPoster" src="/games/racing/assets/poster-storm-day.webp" alt="Finish">
        </div>
        <div id="finMargin" style="text-align:center;font-weight:800;font-size:14px;color:#cbd5e1;margin-top:6px;">0.13 s ahead of Zuri</div>
        <div class="lap-boxes" id="finLaps"></div>
      </div>
      <div class="rank-list" id="finRanks"></div>
    </div>
    <div class="modal-footer-btns">
      <button class="skew-btn blue" onclick="quitToMenu()"><span>🏠 MENU</span></button>
      <button class="skew-btn gold" onclick="openCupStandings()"><span>CONTINUE &gt;</span></button>
    </div>
  </div>
</div>

<!-- BREEZE CUP STANDINGS MODAL (EXACT SCREENSHOT 9) -->
<div class="modal-backdrop" id="cupModal">
  <div class="race-modal wide">
    <div class="modal-ribbon"><span>BREEZE CUP</span></div>
    <div class="cup-thumbs">
      <img src="/games/racing/assets/poster-storm-day.webp" alt="1">
      <img src="/games/racing/assets/poster-storm-rain.webp" alt="2">
      <img src="/games/racing/assets/poster-highlands-night.webp" alt="3">
    </div>
    <div class="rank-list" id="cupList"></div>
    <div class="modal-footer-btns">
      <button class="skew-btn blue" onclick="quitToMenu()"><span>🏠 MENU</span></button>
      <button class="skew-btn gold" onclick="playNextCupRace()"><span id="nextRaceLbl">NEXT RACE &gt;</span></button>
    </div>
  </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const CFG_LAPS = {{ (int) ($gameConfig->default_laps ?? 3) }};
const LIVE_PLAYERS = @json($livePlayers ?? []);
const PLAYER_NAME = LIVE_PLAYERS[0]?.name || 'You';

const TRACKS = {
  storm_coast: {
    idx: 0, cup: 'Breeze Cup 1/3', name: 'STORM COAST', next: 'storm_sunset', nextLabel: 'Harbor Sunset',
    poster: '/games/racing/assets/poster-storm-day.webp',
    skyTop: '#2563eb', skyBot: '#93c5fd', grass1: '#4d9a3e', grass2: '#3f8433',
    road1: '#525b6e', road2: '#464f61', kerb1: '#ef4444', kerb2: '#f8fafc',
    water: '#0284c7', isNight: false
  },
  storm_sunset: {
    idx: 1, cup: 'Breeze Cup 2/3', name: 'HARBOR SUNSET', next: 'red_highlands', nextLabel: 'Red Highlands · Night',
    poster: '/games/racing/assets/poster-storm-rain.webp',
    skyTop: '#312e81', skyBot: '#fb923c', grass1: '#4a7c38', grass2: '#3d692e',
    road1: '#474e68', road2: '#3d435a', kerb1: '#facc15', kerb2: '#1e293b',
    water: '#0369a1', isNight: false
  },
  red_highlands: {
    idx: 2, cup: 'Breeze Cup 3/3', name: 'RED HIGHLANDS', next: 'storm_coast', nextLabel: 'Storm Coast · Day',
    poster: '/games/racing/assets/poster-highlands-night.webp',
    skyTop: '#0f172a', skyBot: '#4c1d95', grass1: '#3b2f4a', grass2: '#2d233a',
    road1: '#2e344e', road2: '#252a40', kerb1: '#facc15', kerb2: '#ef4444',
    water: '#1e3a8a', isNight: true
  }
};

const RIVAL_DEFS = [
  { name: 'Zuri',   color: '#facc15', num: 2,  baseSpd: 236, star: true },
  { name: 'Bento',  color: '#22c55e', num: 5,  baseSpd: 232 },
  { name: 'Maya',   color: '#f8fafc', num: 37, baseSpd: 229 },
  { name: 'Jurema', color: '#34d399', num: 14, baseSpd: 225 },
  { name: 'Nico',   color: '#f97316', num: 9,  baseSpd: 222 },
  { name: 'Chico',  color: '#10b981', num: 18, baseSpd: 218 },
  { name: 'Lola',   color: '#a855f7', num: 22, baseSpd: 215 },
  { name: 'Iara',   color: '#ef4444', num: 11, baseSpd: 211 },
  { name: 'Duda',   color: '#38bdf8', num: 27, baseSpd: 207 },
  { name: 'Kiko',   color: '#84cc16', num: 31, baseSpd: 203 },
  { name: 'Tati',   color: '#06b6d4', num: 44, baseSpd: 198 }
];

// Cup points table (1st..12th)
const CUP_PTS = [15, 12, 10, 8, 6, 5, 4, 3, 2, 1, 0, 0];
const cupStandings = {};
cupStandings[PLAYER_NAME] = { name: PLAYER_NAME, color: '#f8fafc', pts: 0, lastAdd: 0, isMe: true };
RIVAL_DEFS.forEach(r => cupStandings[r.name] = { name: r.name, color: r.color, pts: 0, lastAdd: 0, isMe: false });

// ===== AUDIO =====
let audioCtx = null, soundOn = true;
function ensureAudio() { if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
function beep(f1, f2, dur = 0.1, type = 'sawtooth', vol = 0.12) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime, o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = type; o.frequency.setValueAtTime(f1, t); o.frequency.exponentialRampToValueAtTime(f2, t + dur);
  g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + dur + 0.02);
}

// ===== CANVAS & TRACK GEOMETRY =====
const canvas = document.getElementById('raceCanvas');
const ctx = canvas.getContext('2d');
const miniCv = document.getElementById('minimapCanvas');
const miniCtx = miniCv.getContext('2d');
const rpmCv = document.getElementById('rpmCanvas');
const rpmCtx = rpmCv.getContext('2d');

function resize() {
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  canvas.width = window.innerWidth * dpr;
  canvas.height = window.innerHeight * dpr;
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
}
window.addEventListener('resize', resize);
resize();

const SEG_LEN = 200;
const ROAD_W = 2100;
const TOTAL_SEGS = 420; // 1 Lap = 420 segments (~1.2 km, 3 laps = 3.6 km)
const LAP_LEN = TOTAL_SEGS * SEG_LEN;
let segments = [];
let trackMapPts = [];

function buildTrackGeometry() {
  segments = [];
  for (let i = 0; i < TOTAL_SEGS; i++) {
    let curve = 0, hill = 0, bridge = false, tunnel = false;
    if (i > 35 && i < 85) curve = -2.6;
    else if (i > 105 && i < 155) { curve = 3.1; hill = Math.sin((i - 105) / 50 * Math.PI) * 35; }
    else if (i > 175 && i < 230) { curve = -1.8; bridge = (i > 185 && i < 225); }
    else if (i > 255 && i < 310) { curve = 2.8; tunnel = (i > 270 && i < 300); }
    else if (i > 335 && i < 385) { curve = -2.2; hill = -Math.sin((i - 335) / 50 * Math.PI) * 28; }

    // Place glowing Turbo Boost pickups along the track!
    let pickup = null;
    if (i > 18 && i % 26 === 0) {
      pickup = { lane: ((i / 26) % 3 - 1) * 0.55, taken: false, respawnAt: 0 };
    }

    segments.push({
      i, curve, hill, bridge, tunnel, pickup,
      houseColor: ['#a855f7','#f97316','#06b6d4','#ef4444','#facc15'][i % 5],
      hasWindmill: (i > 45 && i < 165 && i % 22 === 0),
      hasPinwheel: (i > 60 && i < 150 && i % 9 === 0),
      hasPalm: (i < 45 || i > 380) && i % 6 === 0,
      hasHouse: (i < 45 || i > 375) && i % 5 === 0
    });
  }

  // Precompute closed 2D minimap loop coordinates matching Screenshot 3 shape
  trackMapPts = [];
  const raw = [
    [82,16],[84,56],[74,64],[52,62],[36,56],[22,58],[14,48],[20,38],
    [34,38],[38,24],[48,14],[66,18],[76,12],[82,16]
  ];
  for (let s = 0; s < raw.length - 1; s++) {
    const [x1,y1] = raw[s], [x2,y2] = raw[s+1];
    for (let k = 0; k < 10; k++) {
      const t = k / 10;
      trackMapPts.push([x1 + (x2 - x1) * t, y1 + (y2 - y1) * t]);
    }
  }
}

// ===== RACE STATE =====
let currentTrackKey = '{{ $gameConfig->default_track ?? "storm_coast" }}';
let state = 'menu'; // menu | loader | intro | countdown | racing | paused | finished
let lessMotion = false, photoMode = false, matchCode = null;
let keys = { left: false, right: false, down: false };

let player = { z: 0, x: 0, speed: 0, lap: 1, turbos: 1, boostTime: 0, topSpeed: 0, turbosCollected: 0, lapTimes: [], lapStartMs: 0, prevRank: 12 };
let rivals = [];
let raceStartMs = 0, raceElapsedMs = 0, introTimer = null;

window.addEventListener('keydown', e => {
  if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = true;
  if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = true;
  if (e.code === 'ArrowDown' || e.code === 'KeyS') keys.down = true;
  if (e.code === 'Space' || e.code === 'ShiftLeft' || e.code === 'ShiftRight') triggerTurbo();
  if (e.code === 'Escape' && (state === 'racing' || state === 'paused')) togglePause();
});
window.addEventListener('keyup', e => {
  if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = false;
  if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = false;
  if (e.code === 'ArrowDown' || e.code === 'KeyS') keys.down = false;
});

function bindTouch(id, prop) {
  const el = document.getElementById(id);
  const on = e => { e.preventDefault(); keys[prop] = true; };
  const off = e => { e.preventDefault(); keys[prop] = false; };
  el.addEventListener('pointerdown', on);
  el.addEventListener('pointerup', off);
  el.addEventListener('pointerleave', off);
  el.addEventListener('pointercancel', off);
}
bindTouch('btnLeft', 'left');
bindTouch('btnRight', 'right');
bindTouch('btnBrake', 'down');

function selectTrack(key) {
  currentTrackKey = key;
  document.querySelectorAll('.track-card').forEach(c => c.classList.toggle('selected', c.dataset.track === key));
}

function showOverlay(id) {
  ['screenMenu','screenLoader','screenIntro'].forEach(s => document.getElementById(s).classList.toggle('active', s === id));
}

function launchTrackSequence() {
  ensureAudio(); beep(440, 660, 0.1, 'triangle');
  closeAllModals();
  document.getElementById('hud').classList.remove('show');
  showOverlay('screenLoader');
  state = 'loader';
  const fill = document.getElementById('loadFill');
  fill.style.width = '15%';
  setTimeout(() => fill.style.width = '68%', 180);
  setTimeout(() => fill.style.width = '100%', 420);
  setTimeout(() => {
    initRaceEntities();
    const tr = TRACKS[currentTrackKey];
    document.getElementById('introCup').textContent = tr.cup;
    document.getElementById('introName').textContent = tr.name;
    document.getElementById('introMeta').textContent = `🏁 ${CFG_LAPS} laps   🚗 12 cars   ★ Easy`;
    showOverlay('screenIntro');
    state = 'intro';
    clearTimeout(introTimer);
    introTimer = setTimeout(skipIntro, 2300);
  }, 650);
}

function skipIntro() {
  if (state !== 'intro') return;
  clearTimeout(introTimer);
  showOverlay(null);
  document.getElementById('hud').classList.add('show');
  startCountdown();
}

function initRaceEntities() {
  buildTrackGeometry();
  player = {
    z: 0, x: 0, speed: 0, lap: 1, turbos: 1, boostTime: 0,
    topSpeed: 0, turbosCollected: 0, lapTimes: [], lapStartMs: 0, prevRank: 12
  };
  rivals = RIVAL_DEFS.map((def, idx) => ({
    ...def,
    z: (idx + 1) * 580 + 400, // staggered grid ahead of player (player starts 12th!)
    x: (idx % 2 === 0 ? -0.45 : 0.45),
    speed: 0,
    targetX: (idx % 2 === 0 ? -0.45 : 0.45),
    laneTimer: 1 + idx * 0.4
  }));
  raceElapsedMs = 0;
  updateTurboIcons();
}

async function startCountdown() {
  state = 'countdown';
  const banner = document.getElementById('centerBanner');
  const txt = document.getElementById('centerBannerTxt');
  const steps = ['3', '2', '1', 'GO!'];
  for (let i = 0; i < steps.length; i++) {
    if (state !== 'countdown') return;
    txt.textContent = steps[i];
    banner.classList.add('show');
    beep(i === 3 ? 880 : 440, i === 3 ? 1100 : 440, 0.14, 'triangle', 0.18);
    if (i === 3) {
      state = 'racing';
      raceStartMs = performance.now();
      player.lapStartMs = raceStartMs;
      startMatchApi();
      setTimeout(() => banner.classList.remove('show'), 750);
      return;
    }
    await new Promise(r => setTimeout(r, 680));
    banner.classList.remove('show');
    await new Promise(r => setTimeout(r, 120));
  }
}

async function startMatchApi() {
  const tr = TRACKS[currentTrackKey];
  try {
    const res = await fetch('/api/racing/matches', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ track_key: currentTrackKey, track_name: tr.name, laps: CFG_LAPS, player_name: PLAYER_NAME })
    });
    const j = await res.json();
    if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function triggerTurbo() {
  if (state !== 'racing' || player.turbos <= 0 || player.boostTime > 0.2) return;
  player.turbos--;
  player.boostTime = 2.4;
  beep(280, 960, 0.26, 'sawtooth', 0.16);
  updateTurboIcons();
}

function updateTurboIcons() {
  for (let i = 1; i <= 3; i++) {
    const b = document.getElementById('bolt' + i);
    b.classList.toggle('on', i <= player.turbos);
    b.classList.toggle('active', player.boostTime > 0 && i === 1);
  }
}

function toggleMute() {
  soundOn = !soundOn;
  document.getElementById('btnMute').innerHTML = `<span>${soundOn ? '🔊' : '🔇'}</span>`;
}
function togglePause() {
  if (state === 'racing') {
    state = 'paused';
    document.getElementById('pauseModal').classList.add('open');
  } else if (state === 'paused') {
    document.getElementById('pauseModal').classList.remove('open');
    state = 'racing';
  }
}
function openSettings() {
  if (state === 'racing') state = 'paused';
  document.getElementById('settingsModal').classList.add('open');
}
function closeSettings() {
  document.getElementById('settingsModal').classList.remove('open');
  if (state === 'paused' && !document.getElementById('pauseModal').classList.contains('open')) state = 'racing';
}
function setGfx(btn) {
  document.querySelectorAll('.seg-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}
function toggleLessMotion() {
  lessMotion = !lessMotion;
  document.getElementById('togMotion').classList.toggle('on', lessMotion);
}
function toggleFullscreen() {
  const on = !document.fullscreenElement;
  if (on) document.documentElement.requestFullscreen?.().catch(() => {});
  else document.exitFullscreen?.().catch(() => {});
  document.getElementById('togFull').classList.toggle('on', on);
}
function togglePhotoMode() {
  photoMode = !photoMode;
  document.getElementById('pauseModal').classList.remove('open');
  document.getElementById('hud').style.opacity = photoMode ? '0' : '1';
  if (photoMode) {
    setTimeout(() => {
      alert('Photo Mode! Click OK to resume race.');
      photoMode = false;
      document.getElementById('hud').style.opacity = '1';
      state = 'racing';
    }, 100);
  }
}
function restartRace() {
  closeAllModals();
  initRaceEntities();
  startCountdown();
}
function quitToMenu() {
  closeAllModals();
  document.getElementById('hud').classList.remove('show');
  showOverlay('screenMenu');
  state = 'menu';
}
function closeAllModals() {
  ['pauseModal','settingsModal','finishModal','cupModal'].forEach(id => document.getElementById(id).classList.remove('open'));
}

// ===== PHYSICS & AI STEP =====
function updateRace(dt) {
  if (state !== 'racing') return;
  raceElapsedMs += dt * 1000;

  const segIdx = Math.floor(player.z / SEG_LEN) % TOTAL_SEGS;
  const seg = segments[segIdx];
  const offRoad = Math.abs(player.x) > 0.96;

  // Boost countdown
  if (player.boostTime > 0) {
    player.boostTime = Math.max(0, player.boostTime - dt);
    if (player.boostTime === 0) updateTurboIcons();
  }

  // Player acceleration (auto-gas + turbo + brake)
  const maxSpd = player.boostTime > 0 ? 318 : (offRoad ? 145 : 268);
  if (keys.down) {
    player.speed = Math.max(40, player.speed - 240 * dt);
  } else {
    const accel = player.boostTime > 0 ? 220 : 105;
    player.speed += (maxSpd - player.speed) * Math.min(1, dt * (player.speed < maxSpd ? accel / 85 : 2.8));
  }
  if (player.speed > player.topSpeed) player.topSpeed = Math.round(player.speed);

  // Steering + Centrifugal force on curves
  const steerAmt = (keys.right ? 1 : 0) - (keys.left ? 1 : 0);
  const speedRatio = Math.min(1, player.speed / 240);
  player.x += steerAmt * dt * 1.85 * speedRatio;
  if (!lessMotion) player.x -= seg.curve * dt * 0.22 * speedRatio * speedRatio;
  player.x = Math.max(-1.18, Math.min(1.18, player.x));

  // Advance Z
  const prevLap = Math.floor(player.z / LAP_LEN) + 1;
  player.z += player.speed * 13.5 * dt;
  const newLap = Math.floor(player.z / LAP_LEN) + 1;

  // Check Turbo Pickup Collision (3 Checkmarks Feature!)
  for (let d = 0; d <= 2; d++) {
    const s2 = segments[(segIdx + d) % TOTAL_SEGS];
    if (s2.pickup && !s2.pickup.taken && Math.abs(player.x - s2.pickup.lane) < 0.26) {
      s2.pickup.taken = true;
      s2.pickup.respawnAt = raceElapsedMs + 6000;
      player.turbosCollected++;
      player.turbos = Math.min(3, player.turbos + 1);
      player.boostTime = Math.max(player.boostTime, 1.85); // Instant speed surge!
      player.speed = Math.min(322, player.speed + 48);
      beep(520, 1200, 0.18, 'sine', 0.18);
      updateTurboIcons();
    }
  }
  segments.forEach(s => { if (s.pickup && s.pickup.taken && raceElapsedMs > s.pickup.respawnAt) s.pickup.taken = false; });

  // Update 11 Rival AI Cars
  rivals.forEach(r => {
    const diff = player.z - r.z;
    // Gentle rubber-banding so race stays exciting & competitive!
    let targetSpd = r.baseSpd + (diff > 3500 ? 18 : (diff < -4200 ? -24 : 0));
    r.speed += (targetSpd - r.speed) * Math.min(1, dt * 2.2);
    r.z += r.speed * 13.5 * dt;
    r.laneTimer -= dt;
    if (r.laneTimer <= 0) {
      r.laneTimer = 2 + Math.random() * 3;
      r.targetX = (Math.random() * 1.4 - 0.7);
    }
    r.x += (r.targetX - r.x) * Math.min(1, dt * 1.8);

    // Gentle side bump
    if (Math.abs(r.z - player.z) < 260 && Math.abs(r.x - player.x) < 0.28) {
      player.speed = Math.max(95, player.speed * 0.92);
      player.x += (player.x < r.x ? -0.14 : 0.14);
      beep(140, 90, 0.08, 'square', 0.1);
    }
  });

  // Lap & Finish Check
  if (newLap > prevLap) {
    const lapDur = performance.now() - player.lapStartMs;
    player.lapTimes.push(lapDur);
    player.lapStartMs = performance.now();
    player.lap = Math.min(CFG_LAPS, newLap);
    if (newLap > CFG_LAPS) {
      onRaceFinish();
      return;
    } else {
      beep(660, 990, 0.2, 'triangle', 0.16);
    }
  }

  updateHud(segIdx);
}

function getSortedStandings() {
  const all = [{ name: PLAYER_NAME, color: '#f8fafc', z: player.z, isMe: true }, ...rivals.map(r => ({ ...r, isMe: false }))];
  all.sort((a, b) => b.z - a.z);
  return all;
}

function updateHud(segIdx) {
  const standings = getSortedStandings();
  const myIdx = standings.findIndex(x => x.isMe);
  const rank = myIdx + 1;

  // Overtake toast!
  if (rank < player.prevRank) {
    const passed = standings[myIdx + 1];
    if (passed) {
      const t = document.getElementById('overtakeToast');
      t.textContent = `+1 ${passed.name}`;
      t.classList.add('show');
      setTimeout(() => t.classList.remove('show'), 1100);
    }
  }
  player.prevRank = rank;

  const dia = document.getElementById('posDiamond');
  dia.textContent = rank;
  dia.className = 'pos-diamond' + (rank === 1 ? ' gold' : (rank <= 3 ? ' cyan' : ''));

  document.getElementById('hudLap').textContent = `${player.lap}/${CFG_LAPS}`;
  document.getElementById('hudTime').textContent = fmtTime(raceElapsedMs);

  const totalDistZ = CFG_LAPS * LAP_LEN;
  const remKm = Math.max(0, ((totalDistZ - player.z) / LAP_LEN) * 1.2).toFixed(2);
  document.getElementById('hudDist').textContent = `${remKm} km`;

  // Ahead & Behind rivals
  const aheadEl = document.getElementById('rivalAhead');
  const behindEl = document.getElementById('rivalBehind');
  if (myIdx > 0) {
    const a = standings[myIdx - 1];
    const gap = Math.max(0.1, (a.z - player.z) / 2800).toFixed(1);
    aheadEl.style.display = 'flex';
    aheadEl.innerHTML = `<span><i class="r-chip" style="background:${a.color};"></i>${myIdx} ${a.name}</span><span>${gap}</span>`;
  } else aheadEl.style.display = 'none';

  if (myIdx < standings.length - 1) {
    const b = standings[myIdx + 1];
    const gap = Math.max(0.1, (player.z - b.z) / 2800).toFixed(1);
    behindEl.style.display = 'flex';
    behindEl.innerHTML = `<span><i class="r-chip" style="background:${b.color};"></i>${myIdx + 2} ${b.name}</span><span>${gap}</span>`;
  } else behindEl.style.display = 'none';

  // Upcoming turn warning (look 22 segments ahead)
  const aheadSeg = segments[(segIdx + 22) % TOTAL_SEGS];
  const signEl = document.getElementById('turnSign');
  if (Math.abs(aheadSeg.curve) >= 2.0) {
    signEl.style.display = 'flex';
    document.getElementById('turnArrow').textContent = aheadSeg.curve < 0 ? '↰' : '↱';
    document.getElementById('turnSpeed').textContent = (Math.abs(aheadSeg.curve) > 2.6 ? '195' : '215') + ' km/h';
  } else signEl.style.display = 'none';

  // Speedometer & Gear
  const spd = Math.round(player.speed);
  document.getElementById('hudSpeed').textContent = spd;
  const gear = spd < 55 ? 1 : (spd < 105 ? 2 : (spd < 155 ? 3 : (spd < 200 ? 4 : (spd < 245 ? 5 : 6))));
  document.getElementById('hudGear').textContent = gear;
  drawRpmArc(spd / 315);
  drawMinimap(standings);
}

function drawRpmArc(pct) {
  rpmCtx.clearRect(0, 0, 108, 108);
  const start = Math.PI * 0.75, end = Math.PI * 2.25;
  rpmCtx.lineWidth = 7;
  rpmCtx.strokeStyle = 'rgba(255,255,255,0.12)';
  rpmCtx.beginPath(); rpmCtx.arc(54, 54, 46, start, end); rpmCtx.stroke();
  const grad = rpmCtx.createLinearGradient(0, 100, 108, 0);
  grad.addColorStop(0, '#2dd4bf'); grad.addColorStop(0.65, '#facc15'); grad.addColorStop(1, '#ef4444');
  rpmCtx.strokeStyle = grad;
  rpmCtx.beginPath(); rpmCtx.arc(54, 54, 46, start, start + (end - start) * Math.min(1, pct)); rpmCtx.stroke();
}

function drawMinimap(standings) {
  miniCtx.clearRect(0, 0, 110, 76);
  miniCtx.strokeStyle = '#ffffff'; miniCtx.lineWidth = 3; miniCtx.lineJoin = 'round';
  miniCtx.beginPath();
  trackMapPts.forEach(([x, y], i) => i ? miniCtx.lineTo(x, y) : miniCtx.moveTo(x, y));
  miniCtx.closePath(); miniCtx.stroke();

  // Draw all rival dots
  standings.forEach(car => {
    const frac = ((car.z % LAP_LEN) + LAP_LEN) % LAP_LEN / LAP_LEN;
    const pt = trackMapPts[Math.floor(frac * trackMapPts.length) % trackMapPts.length];
    if (car.isMe) {
      miniCtx.fillStyle = '#facc15';
      miniCtx.strokeStyle = '#131c4e'; miniCtx.lineWidth = 1.5;
      miniCtx.beginPath(); miniCtx.arc(pt[0], pt[1], 5, 0, Math.PI * 2); miniCtx.fill(); miniCtx.stroke();
    } else {
      miniCtx.fillStyle = car.color;
      miniCtx.beginPath(); miniCtx.arc(pt[0], pt[1], 2.6, 0, Math.PI * 2); miniCtx.fill();
    }
  });
}

function fmtTime(ms) {
  const s = ms / 1000;
  const m = Math.floor(s / 60);
  const rem = (s % 60).toFixed(1).padStart(4, '0');
  return `${m}:${rem}`;
}

function onRaceFinish() {
  state = 'finished';
  const standings = getSortedStandings();
  const myRank = standings.findIndex(x => x.isMe) + 1;

  // Show You Win / Finish Banner briefly before modal (Exact Screenshot 7 -> 8)
  const banner = document.getElementById('centerBanner');
  document.getElementById('centerBannerTxt').textContent = myRank === 1 ? 'You win!' : `${ordinal(myRank)} Place!`;
  banner.classList.add('show');
  beep(523, 1046, 0.35, 'triangle', 0.2);

  // Award Breeze Cup points
  standings.forEach((car, idx) => {
    const add = CUP_PTS[idx] || 0;
    if (cupStandings[car.name]) {
      cupStandings[car.name].pts += add;
      cupStandings[car.name].lastAdd = add;
    }
  });

  // Save to Laravel API
  if (matchCode) {
    const bestLap = player.lapTimes.length ? Math.round(Math.min(...player.lapTimes)) : Math.round(raceElapsedMs / CFG_LAPS);
    fetch(`/api/racing/matches/${matchCode}/finish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        finish_position: myRank, race_time_ms: Math.round(raceElapsedMs), best_lap_ms: bestLap,
        top_speed_kmh: player.topSpeed, turbos_collected: player.turbosCollected, cup_points: CUP_PTS[myRank - 1] || 0
      })
    }).catch(() => {});
  }

  setTimeout(() => {
    banner.classList.remove('show');
    const tr = TRACKS[currentTrackKey];
    document.getElementById('finRibbon').textContent = myRank === 1 ? 'YOU WIN!' : `${ordinal(myRank)} PLACE!`;
    document.getElementById('finPoster').src = tr.poster;
    document.getElementById('finMargin').textContent = myRank === 1 ? `1st Place • Top Speed ${player.topSpeed} km/h` : `Finished #${myRank} of 12`;

    const lapsEl = document.getElementById('finLaps'); lapsEl.innerHTML = '';
    for (let i = 0; i < CFG_LAPS; i++) {
      const lt = player.lapTimes[i] || (raceElapsedMs / CFG_LAPS);
      lapsEl.innerHTML += `<div class="lap-box"><small>Lap ${i+1}</small><b>${fmtTime(lt)}</b></div>`;
    }

    const ranksEl = document.getElementById('finRanks'); ranksEl.innerHTML = '';
    standings.slice(0, 6).forEach((c, idx) => {
      const gapStr = idx === 0 ? fmtTime(raceElapsedMs) : `+${(0.13 + idx * 0.14).toFixed(2)}`;
      ranksEl.innerHTML += `<div class="rank-item ${c.isMe ? 'me' : ''}">
        <span><b>${idx + 1}</b> &nbsp;<i class="r-chip" style="background:${c.color};"></i>${c.name}${c.star ? ' ★' : ''}</span>
        <span>${gapStr}</span>
      </div>`;
    });

    document.getElementById('finishModal').classList.add('open');
  }, 1500);
}

function openCupStandings() {
  document.getElementById('finishModal').classList.remove('open');
  const sorted = Object.values(cupStandings).sort((a, b) => b.pts - a.pts);
  const maxPts = Math.max(15, sorted[0].pts);
  const list = document.getElementById('cupList'); list.innerHTML = '';
  sorted.slice(0, 6).forEach((c, idx) => {
    const pct = Math.round((c.pts / maxPts) * 100);
    list.innerHTML += `<div class="rank-item ${c.isMe ? 'me' : ''}">
      <span style="min-width:110px;"><b>${idx + 1}</b> &nbsp;<i class="r-chip" style="background:${c.color};"></i>${c.name}</span>
      <div class="cup-bar-bg"><div class="cup-bar-fill" style="width:${pct}%;"></div></div>
      <span>+${c.lastAdd} &nbsp; <b>${c.pts}</b></span>
    </div>`;
  });
  const tr = TRACKS[currentTrackKey];
  document.getElementById('nextRaceLbl').textContent = `NEXT RACE • ${tr.nextLabel} >`;
  document.getElementById('cupModal').classList.add('open');
}

function playNextCupRace() {
  currentTrackKey = TRACKS[currentTrackKey].next;
  selectTrack(currentTrackKey);
  launchTrackSequence();
}

function ordinal(n) { return n === 1 ? '1ST' : (n === 2 ? '2ND' : (n === 3 ? '3RD' : n + 'TH')); }

// ===== PSEUDO-3D OUTRUN RENDERER =====
function renderScene(now) {
  const W = window.innerWidth, H = window.innerHeight;
  const tr = TRACKS[currentTrackKey];
  const horizon = H * 0.44;

  // 1. Sky gradient + Sun + Low-Poly Clouds + Flying Kites
  const sky = ctx.createLinearGradient(0, 0, 0, horizon);
  sky.addColorStop(0, tr.skyTop); sky.addColorStop(1, tr.skyBot);
  ctx.fillStyle = sky; ctx.fillRect(0, 0, W, horizon + 4);

  // Sun / Moon
  ctx.fillStyle = tr.isNight ? '#fef08a' : 'rgba(255, 250, 220, 0.9)';
  ctx.beginPath(); ctx.arc(W * 0.36, horizon * 0.38, tr.isNight ? 20 : 32, 0, Math.PI * 2); ctx.fill();

  // Clouds
  ctx.fillStyle = tr.isNight ? 'rgba(148,163,184,0.22)' : 'rgba(255,255,255,0.86)';
  for (let c = 0; c < 5; c++) {
    const cx = ((c * 290 + now * 0.008 - player.x * 40) % (W + 240)) - 100;
    const cy = horizon * (0.28 + (c % 3) * 0.18);
    ctx.beginPath(); ctx.arc(cx, cy, 34, 0, Math.PI * 2); ctx.arc(cx + 30, cy - 8, 42, 0, Math.PI * 2); ctx.arc(cx + 66, cy, 30, 0, Math.PI * 2); ctx.fill();
  }

  // Rolling Hills on Left & Ocean/River on Right!
  ctx.fillStyle = tr.isNight ? '#1e1b4b' : '#2f855a';
  ctx.beginPath(); ctx.moveTo(0, horizon);
  for (let x = 0; x <= W * 0.58; x += 40) {
    ctx.lineTo(x, horizon - 28 - Math.sin(x * 0.012 + player.z * 0.00004) * 26);
  }
  ctx.lineTo(W * 0.58, horizon); ctx.fill();

  // Sparkling River / Sea on the Right Side
  ctx.fillStyle = tr.water;
  ctx.fillRect(W * 0.52, horizon - 8, W * 0.48, H - horizon + 8);

  // 2. Project 95 Road Segments Front-to-Back
  const baseIdx = Math.floor(player.z / SEG_LEN);
  const basePct = (player.z % SEG_LEN) / SEG_LEN;
  const drawDist = 92;
  const projected = [];
  let xOff = 0, dx = 0;

  for (let n = 0; n < drawDist; n++) {
    const seg = segments[(baseIdx + n) % TOTAL_SEGS];
    const z1 = (n - basePct) * SEG_LEN + 260;
    const z2 = (n + 1 - basePct) * SEG_LEN + 260;
    const s1 = 420 / z1, s2 = 420 / z2;
    const cx1 = W * 0.5 + (xOff - player.x * ROAD_W) * s1;
    const cy1 = horizon + (920 + seg.hill * 8) * s1;
    xOff += dx; dx += seg.curve * 10;
    const cx2 = W * 0.5 + (xOff - player.x * ROAD_W) * s2;
    const cy2 = horizon + (920 + seg.hill * 8) * s2;
    const w1 = ROAD_W * s1, w2 = ROAD_W * s2;
    projected.push({ n, seg, cx1, cy1, w1, s1, cx2, cy2, w2, s2 });
  }

  // Draw Back-to-Front
  for (let k = projected.length - 1; k >= 0; k--) {
    const p = projected[k];
    const alt = Math.floor(p.seg.i / 2) % 2 === 0;

    // Grass / Riverbank strip
    ctx.fillStyle = p.seg.bridge ? tr.water : (alt ? tr.grass1 : tr.grass2);
    ctx.fillRect(0, p.cy2, W * 0.68, p.cy1 - p.cy2 + 2);
    ctx.fillStyle = tr.water;
    ctx.fillRect(p.cx2 + p.w2 * 1.15, p.cy2, W, p.cy1 - p.cy2 + 2);

    // Kerbs
    drawTrap(p.cx1, p.cy1, p.w1 * 1.14, p.cx2, p.cy2, p.w2 * 1.14, alt ? tr.kerb1 : tr.kerb2);

    // Asphalt Road
    const isStartLine = p.seg.i < 3;
    drawTrap(p.cx1, p.cy1, p.w1, p.cx2, p.cy2, p.w2, isStartLine ? '#cbd5e1' : (alt ? tr.road1 : tr.road2));

    // Double yellow center line & dashed lane lines
    if (alt) {
      drawTrap(p.cx1, p.cy1, p.w1 * 0.025, p.cx2, p.cy2, p.w2 * 0.025, '#facc15');
      drawTrap(p.cx1 - p.w1 * 0.34, p.cy1, p.w1 * 0.014, p.cx2 - p.w2 * 0.34, p.cy2, p.w2 * 0.014, 'rgba(255,255,255,0.55)');
      drawTrap(p.cx1 + p.w1 * 0.34, p.cy1, p.w1 * 0.014, p.cx2 + p.w2 * 0.34, p.cy2, p.w2 * 0.014, 'rgba(255,255,255,0.55)');
    }

    // Red Suspension Bridge Pillars (Exact Screenshot 5)
    if (p.seg.bridge && p.seg.i % 8 === 0) {
      const bh = p.w1 * 0.95;
      ctx.fillStyle = '#dc2626';
      ctx.fillRect(p.cx1 - p.w1 * 1.18, p.cy1 - bh, p.w1 * 0.1, bh);
      ctx.fillRect(p.cx1 + p.w1 * 1.08, p.cy1 - bh, p.w1 * 0.1, bh);
      ctx.fillRect(p.cx1 - p.w1 * 1.18, p.cy1 - bh, p.w1 * 2.36, p.w1 * 0.09);
    }

    // Start/Finish Gantry Arch (`STORM COAST`)
    if (p.seg.i === 2) {
      const gh = p.w1 * 0.62;
      ctx.fillStyle = '#1e293b';
      ctx.fillRect(p.cx1 - p.w1 * 1.12, p.cy1 - gh, p.w1 * 0.08, gh);
      ctx.fillRect(p.cx1 + p.w1 * 1.04, p.cy1 - gh, p.w1 * 0.08, gh);
      ctx.fillStyle = '#1e3a8a';
      ctx.fillRect(p.cx1 - p.w1 * 1.12, p.cy1 - gh, p.w1 * 2.24, p.w1 * 0.18);
      if (p.w1 > 120) {
        ctx.fillStyle = '#facc15'; ctx.font = `900 ${Math.round(p.w1 * 0.09)}px sans-serif`; ctx.textAlign = 'center';
        ctx.fillText(tr.name, p.cx1, p.cy1 - gh + p.w1 * 0.12);
      }
    }

    // Colorful Coastal Houses (Left) & Palm Trees (Right)
    if (p.seg.hasHouse) {
      const hw = p.w1 * 0.55, hh = p.w1 * 0.48;
      ctx.fillStyle = p.seg.houseColor;
      ctx.fillRect(p.cx1 - p.w1 * 1.75, p.cy1 - hh, hw, hh);
      ctx.fillStyle = '#dc2626';
      ctx.beginPath(); ctx.moveTo(p.cx1 - p.w1 * 1.8, p.cy1 - hh); ctx.lineTo(p.cx1 - p.w1 * 1.48, p.cy1 - hh * 1.32); ctx.lineTo(p.cx1 - p.w1 * 1.15, p.cy1 - hh); ctx.fill();
    }
    if (p.seg.hasPalm) {
      const ph = p.w1 * 0.65, px = p.cx1 + p.w1 * 1.32;
      ctx.fillStyle = '#92400e'; ctx.fillRect(px - p.w1 * 0.03, p.cy1 - ph, p.w1 * 0.06, ph);
      ctx.fillStyle = '#22c55e';
      ctx.beginPath(); ctx.arc(px, p.cy1 - ph, p.w1 * 0.18, 0, Math.PI * 2); ctx.fill();
    }
    if (p.seg.hasWindmill) {
      const wx = p.cx1 - p.w1 * 1.65, wy = p.cy1 - p.w1 * 0.95;
      ctx.fillStyle = '#f8fafc'; ctx.fillRect(wx - 3, wy, 6, p.w1 * 0.95);
      ctx.save(); ctx.translate(wx, wy); ctx.rotate(now * 0.002 + p.seg.i);
      ctx.fillStyle = '#e2e8f0';
      for (let b = 0; b < 3; b++) { ctx.rotate(Math.PI * 2 / 3); ctx.fillRect(-2, 0, 4, p.w1 * 0.35); }
      ctx.restore();
    }

    // Glowing Speed-Boost Pickup on the Road (User's 3 Checkmarks!)
    if (p.seg.pickup && !p.seg.pickup.taken) {
      const px = p.cx1 + p.seg.pickup.lane * p.w1 * 0.85;
      const py = p.cy1 - p.w1 * 0.09 - Math.sin(now * 0.008 + p.seg.i) * p.w1 * 0.03;
      const r = Math.max(4, p.w1 * 0.095);
      ctx.fillStyle = 'rgba(56, 189, 248, 0.35)';
      ctx.beginPath(); ctx.arc(px, py, r * 1.6, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = '#38bdf8';
      ctx.beginPath();
      ctx.moveTo(px + r * 0.2, py - r); ctx.lineTo(px - r * 0.6, py + r * 0.1);
      ctx.lineTo(px, py + r * 0.1); ctx.lineTo(px - r * 0.2, py + r);
      ctx.lineTo(px + r * 0.6, py - r * 0.1); ctx.lineTo(px, py - r * 0.1);
      ctx.closePath(); ctx.fill();
    }

    // Draw Rival Cars on this Segment
    rivals.forEach(riv => {
      const relZ = ((riv.z - player.z) % LAP_LEN + LAP_LEN) % LAP_LEN;
      const rSeg = Math.floor(relZ / SEG_LEN);
      if (rSeg === p.n && p.n > 0) {
        const rx = p.cx1 + riv.x * p.w1 * 0.82;
        draw3DCar(rx, p.cy1, p.w1 * 0.34, riv.color, '#1e293b', riv.num, 0, false);
      }
    });
  }

  // 3. Draw Player Car (#7 White / Yellow / Blue Rally Coupe — Exact Screenshots 1-7!)
  const steer = (keys.right ? 1 : 0) - (keys.left ? 1 : 0);
  const carW = Math.min(240, W * 0.24);
  const bounce = state === 'racing' ? Math.sin(now * 0.04) * (player.speed / 120) : 0;
  draw3DCar(W * 0.5, H * 0.88 + bounce, carW, '#f8fafc', '#2563eb', 7, steer * 0.06, player.boostTime > 0, now);
}

function drawTrap(x1, y1, w1, x2, y2, w2, col) {
  ctx.fillStyle = col;
  ctx.beginPath();
  ctx.moveTo(x1 - w1, y1); ctx.lineTo(x1 + w1, y1);
  ctx.lineTo(x2 + w2, y2); ctx.lineTo(x2 - w2, y2);
  ctx.closePath(); ctx.fill();
}

function draw3DCar(cx, cy, w, bodyCol, accentCol, num, tilt, boosting, now = 0) {
  const h = w * 0.54;
  ctx.save();
  ctx.translate(cx, cy);
  ctx.rotate(tilt);

  // Ground shadow
  ctx.fillStyle = boosting ? 'rgba(56,189,248,0.45)' : 'rgba(0,0,0,0.42)';
  ctx.beginPath(); ctx.ellipse(0, 6, w * 0.54, h * 0.18, 0, 0, Math.PI * 2); ctx.fill();

  // Rear Tires
  ctx.fillStyle = '#1e293b';
  ctx.fillRect(-w * 0.48, -h * 0.38, w * 0.18, h * 0.42);
  ctx.fillRect(w * 0.30, -h * 0.38, w * 0.18, h * 0.42);

  // Lower Bumper + Twin Exhausts
  ctx.fillStyle = '#334155';
  ctx.fillRect(-w * 0.36, -h * 0.28, w * 0.72, h * 0.26);
  ctx.fillStyle = boosting ? '#38bdf8' : '#cbd5e1';
  ctx.beginPath(); ctx.arc(-w * 0.08, -h * 0.12, w * 0.045, 0, Math.PI * 2); ctx.arc(w * 0.08, -h * 0.12, w * 0.045, 0, Math.PI * 2); ctx.fill();

  // Main Body
  ctx.fillStyle = bodyCol;
  ctx.beginPath();
  ctx.moveTo(-w * 0.46, -h * 0.25); ctx.lineTo(-w * 0.42, -h * 0.65);
  ctx.lineTo(w * 0.42, -h * 0.65); ctx.lineTo(w * 0.46, -h * 0.25);
  ctx.closePath(); ctx.fill();

  // Yellow racing stripe (for #7)
  if (num === 7) {
    ctx.fillStyle = '#facc15';
    ctx.fillRect(-w * 0.11, -h * 0.92, w * 0.22, h * 0.66);
  }

  // Cabin & Rear Louvers
  ctx.fillStyle = accentCol;
  ctx.beginPath();
  ctx.moveTo(-w * 0.32, -h * 0.64); ctx.lineTo(-w * 0.22, -h * 0.96);
  ctx.lineTo(w * 0.22, -h * 0.96); ctx.lineTo(w * 0.32, -h * 0.64);
  ctx.closePath(); ctx.fill();

  // Rear Spoiler
  ctx.fillStyle = accentCol;
  ctx.fillRect(-w * 0.48, -h * 0.72, w * 0.96, h * 0.11);

  // Tail Lights
  ctx.fillStyle = '#ef4444';
  ctx.fillRect(-w * 0.40, -h * 0.48, w * 0.18, h * 0.12);
  ctx.fillRect(w * 0.22, -h * 0.48, w * 0.18, h * 0.12);

  // Number Plate
  ctx.fillStyle = '#fff';
  ctx.fillRect(-w * 0.12, -h * 0.46, w * 0.24, h * 0.14);
  if (w > 60) {
    ctx.fillStyle = '#0f172a'; ctx.font = `900 ${Math.round(h * 0.12)}px sans-serif`; ctx.textAlign = 'center';
    ctx.fillText(String(num), 0, -h * 0.35);
  }

  // Floating Cyan Lightning Bolt Above Car During Turbo Surge (Exact Screenshot 4!)
  if (boosting) {
    const by = -h * 1.18 - Math.sin(now * 0.02) * 6;
    ctx.fillStyle = '#38bdf8';
    ctx.beginPath();
    ctx.moveTo(4, by - 22); ctx.lineTo(-12, by + 2); ctx.lineTo(0, by + 2);
    ctx.lineTo(-4, by + 22); ctx.lineTo(12, by - 2); ctx.lineTo(0, by - 2);
    ctx.closePath(); ctx.fill();
  }
  ctx.restore();
}

// ===== MAIN 60FPS LOOP =====
buildTrackGeometry();
let lastTs = performance.now();
function loop(ts) {
  const dt = Math.min(0.05, (ts - lastTs) / 1000);
  lastTs = ts;
  if (state === 'racing') updateRace(dt);
  else if (state === 'intro') player.z += 260 * dt; // scenic intro fly-through!
  renderScene(ts);
  requestAnimationFrame(loop);
}
requestAnimationFrame(loop);
</script>
</body>
</html>
