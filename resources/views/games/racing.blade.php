<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>{{ $gameConfig->name ?? 'Tail Wind Racing' }}</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<style>
  * { box-sizing: border-box; user-select: none; -webkit-user-select: none; -webkit-tap-highlight-color: transparent; }
  html, body {
    margin: 0; padding: 0; width: 100%; height: 100dvh; overflow: hidden;
    background: #141c54; color: #fff;
    font-family: "Barlow Condensed", "Segoe UI", "Roboto Condensed", system-ui, sans-serif;
  }
  #webglWrap { position: fixed; inset: 0; width: 100%; height: 100dvh; z-index: 1; }
  #webglWrap canvas { width: 100% !important; height: 100% !important; display: block; }

  /* Speed Motion-Lines Overlay */
  #speedFx {
    position: fixed; inset: 0; z-index: 5; pointer-events: none; opacity: 0;
    background: radial-gradient(circle at 50% 55%, transparent 48%, rgba(56, 189, 248, 0.28) 100%);
    transition: opacity 0.2s ease;
  }
  #speedFx.boost { opacity: 1; }

  /* ===== SMOOTH SCREENS ===== */
  .overlay-screen {
    position: fixed; inset: 0; z-index: 25;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    opacity: 0; pointer-events: none; visibility: hidden;
    transition: opacity 0.32s ease, visibility 0.32s ease;
  }
  .overlay-screen.active { opacity: 1; pointer-events: auto; visibility: visible; }

  /* Top-Right Utility Icons */
  .top-util {
    position: fixed; top: max(10px, env(safe-area-inset-top)); right: max(10px, env(safe-area-inset-right));
    z-index: 42; display: flex; gap: 6px;
  }
  .hud-ico {
    width: clamp(34px, 5.5vh, 42px); height: clamp(32px, 5vh, 38px); border: 0; cursor: pointer;
    background: rgba(24, 34, 96, 0.92); color: #fff; font-size: clamp(14px, 2.4vh, 17px);
    transform: skewX(-10deg); border-radius: 5px; display: flex; align-items: center; justify-content: center;
    box-shadow: 0 3px 8px rgba(0,0,0,0.4); transition: background 0.14s;
  }
  .hud-ico span { transform: skewX(10deg); }
  .hud-ico:hover { background: #3b5bdb; }

  /* ===== SCREEN 1: TAP TO START OVER LIVE 3D AUTO-DRIVING CAR ===== */
  #screenTap {
    background: radial-gradient(circle at 50% 45%, rgba(16,22,68,0.04) 0%, rgba(12,16,52,0.36) 100%);
    cursor: pointer; justify-content: space-between; padding: 6dvh 16px 5dvh;
  }
  .tap-logo {
    width: min(420px, 76vw); max-height: 40dvh; object-fit: contain;
    filter: drop-shadow(0 12px 24px rgba(0,0,0,0.55));
    animation: logoBob 2.2s ease-in-out infinite;
  }
  @keyframes logoBob { 0%,100%{ transform: translateY(0); } 50%{ transform: translateY(-6px); } }
  .tap-prompt {
    font-size: clamp(20px, 3.8dvh, 30px); font-weight: 900; font-style: italic;
    letter-spacing: 1px; text-shadow: 0 4px 12px rgba(0,0,0,0.85);
    animation: tapPulse 1.3s ease-in-out infinite;
  }
  @keyframes tapPulse { 0%,100%{ opacity: 1; transform: scale(1); } 50%{ opacity: 0.55; transform: scale(0.96); } }

  /* ===== SCREEN 2: LEFT SKEWED SIDEBAR OVER LIVE 3D CAR ===== */
  #screenMenu {
    align-items: flex-start; justify-content: center;
    background: linear-gradient(90deg, rgba(16,22,68,0.5) 0%, rgba(16,22,68,0.05) 55%, rgba(16,22,68,0) 100%);
  }
  .menu-sidebar {
    width: clamp(230px, 34vw, 330px); height: 100dvh;
    margin-left: clamp(12px, 5vw, 68px);
    background: linear-gradient(180deg, rgba(24, 34, 96, 0.94), rgba(18, 26, 78, 0.95));
    transform: skewX(-9deg);
    border-left: 4px solid #2dd4bf; border-right: 4px solid #facc15;
    padding: 14px 18px; display: flex; flex-direction: column; justify-content: center; gap: clamp(6px, 1.3dvh, 10px);
    box-shadow: 14px 0 36px rgba(0, 0, 0, 0.55);
  }
  .menu-sidebar > * { transform: skewX(9deg); }
  .side-logo { width: 68%; max-height: 16dvh; margin: 0 auto 4px; display: block; object-fit: contain; }
  .nav-pill {
    width: 100%; border: 0; cursor: pointer; padding: clamp(7px, 1.5dvh, 11px) 14px;
    transform: skewX(-9deg) !important; border-radius: 5px;
    background: linear-gradient(180deg, #4b7bec, #3867d6); color: #fff;
    font-size: clamp(13px, 2.3dvh, 19px); font-weight: 900; text-transform: uppercase;
    display: flex; align-items: center; justify-content: space-between;
    box-shadow: 0 4px 0 #1e3799; transition: transform 0.14s, filter 0.14s;
  }
  .nav-pill > * { transform: skewX(9deg); }
  .nav-pill.primary { background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; box-shadow: 0 4px 0 #b45309; }
  .nav-pill:hover { filter: brightness(1.1); transform: skewX(-9deg) translateX(5px) !important; }
  .nav-badge { font-size: clamp(12px, 2dvh, 14px); opacity: 0.9; font-weight: 800; }

  /* ===== SCREEN 3: CHAMPIONSHIP AERIAL MAP ===== */
  #screenChamp {
    background: #141c54 url('/games/racing/assets/map-highlands-night.webp') center/cover no-repeat;
    justify-content: space-between; padding: 14px 18px 16px; overflow-y: auto;
  }
  .champ-header { align-self: flex-start; margin-left: 2vw; z-index: 3; }
  .champ-sub {
    display: inline-block; background: rgba(24,34,96,0.92); padding: 3px 12px;
    transform: skewX(-12deg); font-size: clamp(11px, 1.9dvh, 14px); font-weight: 800; margin-bottom: 5px;
  }
  .champ-sub span { display: inline-block; transform: skewX(12deg); }
  .champ-title {
    background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f;
    padding: 5px 22px; transform: skewX(-12deg); font-size: clamp(20px, 4.2dvh, 36px);
    font-weight: 900; text-transform: uppercase; box-shadow: 0 6px 14px rgba(0,0,0,0.4);
  }
  .champ-title span { display: inline-block; transform: skewX(12deg); }
  .cup-cards { display: flex; gap: clamp(10px, 2.5vw, 24px); justify-content: center; align-items: flex-start; z-index: 4; flex-wrap: wrap; margin: 10px 0 26px; }
  .cup-card {
    width: clamp(135px, 24vw, 205px); background: #fff; border-radius: 6px; padding: 5px;
    cursor: pointer; position: relative; box-shadow: 0 12px 26px rgba(0,0,0,0.55); transition: transform 0.16s;
  }
  .cup-card:hover, .cup-card.selected { transform: translateY(-6px) scale(1.03); box-shadow: 0 16px 34px rgba(250,204,21,0.45); }
  .cup-strip { width: 100%; height: clamp(34px, 7.5dvh, 58px); object-fit: cover; display: block; margin-bottom: 3px; }
  .cup-label { padding: 6px 4px; text-align: center; font-size: clamp(14px, 2.4dvh, 20px); font-weight: 900; color: #161d4f; }
  .cup-diff {
    position: absolute; left: 50%; bottom: -24px; transform: translateX(-50%) skewX(-10deg);
    background: #1d286a; color: #fff; padding: 2px 14px; font-size: 12px; font-weight: 800; white-space: nowrap;
  }
  .cup-diff span { display: inline-block; transform: skewX(10deg); }

  .bottom-bar { width: 100%; max-width: 960px; display: flex; align-items: center; justify-content: space-between; gap: 8px; z-index: 5; flex-wrap: wrap; }
  .stage-chips { display: flex; gap: 6px; flex-wrap: wrap; justify-content: center; }
  .stage-chip { background: #0d9488; color: #fff; padding: 5px 12px; transform: skewX(-10deg); font-size: 12px; font-weight: 800; border-radius: 4px; }
  .stage-chip.gold { background: #facc15; color: #161d4f; }
  .stage-chip span { display: inline-block; transform: skewX(10deg); }

  /* ===== SCREEN 4: 3D GARAGE / CHOOSE YOUR CAR ===== */
  #screenGarage { justify-content: space-between; padding: 14px 20px 18px; }
  .garage-top { width: 100%; display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap; }
  .stat-panel {
    background: rgba(24, 34, 96, 0.92); transform: skewX(-8deg);
    padding: 10px 16px; width: clamp(190px, 28vw, 270px); border-radius: 6px; margin-right: 92px;
  }
  .stat-panel > * { transform: skewX(8deg); }
  .stat-row { display: flex; align-items: center; gap: 8px; margin-bottom: 5px; font-size: 13px; font-weight: 800; }
  .stat-row label { width: 58px; color: #cbd5e1; }
  .stat-bar { flex: 1; height: 7px; background: #0f1742; border-radius: 4px; overflow: hidden; }
  .stat-fill { height: 100%; background: linear-gradient(90deg, #2dd4bf, #38bdf8); transition: width 0.3s; }
  .garage-mid { width: 100%; max-width: 760px; display: flex; align-items: center; justify-content: space-between; }
  .car-arrow { width: 44px; height: 44px; border: 0; background: transparent; color: #facc15; font-size: 38px; font-weight: 900; cursor: pointer; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.6)); }

  .skew-btn {
    transform: skewX(-12deg); border: 0; cursor: pointer;
    padding: clamp(8px, 1.5dvh, 11px) clamp(16px, 3vw, 28px);
    font-size: clamp(14px, 2.5dvh, 21px); font-weight: 900; text-transform: uppercase; border-radius: 5px;
    transition: transform 0.14s, filter 0.14s;
  }
  .skew-btn span { display: inline-block; transform: skewX(12deg); }
  .skew-btn.gold { background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; box-shadow: 0 4px 0 #b45309; }
  .skew-btn.blue { background: linear-gradient(180deg, #4b7bec, #3867d6); color: #fff; box-shadow: 0 4px 0 #1e3799; }

  /* ===== KITE LOADER & INTRO ===== */
  #screenLoader { background: linear-gradient(115deg, #27327a 0 32%, #313e8f 32% 68%, #212b6b 68% 100%); }
  .kite-svg { width: 88px; height: 114px; animation: kiteFloat 1.2s ease-in-out infinite; }
  @keyframes kiteFloat { 0%,100%{ transform: translateY(0) rotate(-3deg); } 50%{ transform: translateY(-10px) rotate(3deg); } }
  .load-track { width: 200px; height: 8px; background: #141b4d; border-radius: 99px; overflow: hidden; margin-top: 14px; }
  .load-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #2dd4bf, #38bdf8); transition: width 0.25s linear; }

  #screenIntro { justify-content: flex-end; align-items: flex-start; padding: clamp(16px, 4dvh, 42px); background: linear-gradient(0deg, rgba(14,20,60,0.75) 0%, rgba(14,20,60,0.05) 60%); }
  .intro-pill { background: rgba(25, 36, 98, 0.92); padding: 4px 12px; font-weight: 800; font-size: clamp(12px, 2dvh, 15px); transform: skewX(-12deg); margin-bottom: 6px; display: inline-block; border-left: 4px solid #38bdf8; }
  .intro-pill span { display: inline-block; transform: skewX(12deg); }
  .intro-banner { background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; padding: 8px 24px; transform: skewX(-12deg); font-size: clamp(24px, 5.5dvh, 44px); font-weight: 900; text-transform: uppercase; margin-bottom: 8px; }
  .intro-banner span { display: inline-block; transform: skewX(12deg); }
  .intro-skip { position: absolute; right: 20px; bottom: 16px; font-size: 14px; font-weight: 800; opacity: 0.9; }

  /* ===== RESPONSIVE IN-GAME HUD ===== */
  #hud { position: fixed; inset: 0; z-index: 15; pointer-events: none; display: none; }
  #hud.show { display: block; }
  .hud-tl { position: absolute; top: max(10px, env(safe-area-inset-top)); left: max(10px, env(safe-area-inset-left)); display: flex; align-items: flex-start; gap: 8px; }
  .pos-diamond-wrap { position: relative; width: clamp(44px, 8dvh, 56px); height: clamp(56px, 10dvh, 72px); }
  .pos-diamond {
    width: 92%; height: 92%; clip-path: polygon(50% 0%, 100% 42%, 50% 100%, 0% 42%);
    background: linear-gradient(180deg, #e0e7ff, #94a3b8);
    display: flex; align-items: center; justify-content: center;
    font-size: clamp(20px, 3.8dvh, 28px); font-weight: 900; color: #131c4e;
  }
  .pos-diamond.gold { background: linear-gradient(180deg, #fde047, #eab308); }
  .pos-diamond.cyan { background: linear-gradient(180deg, #67e8f9, #06b6d4); }
  .pos-total { position: absolute; right: -4px; bottom: 2px; background: #131c4e; color: #fff; font-size: 11px; font-weight: 900; padding: 1px 5px; border-radius: 4px; }
  .lap-stack { display: flex; flex-direction: column; gap: 4px; }
  .lap-bar { background: rgba(24, 34, 96, 0.9); transform: skewX(-12deg); padding: 4px 10px; display: flex; align-items: baseline; gap: 8px; border-bottom: 2px solid #38bdf8; }
  .lap-bar > * { transform: skewX(12deg); }
  .lap-lbl { font-size: 11px; opacity: 0.85; font-weight: 700; }
  .lap-val, .lap-time { font-size: clamp(14px, 2.6dvh, 19px); font-weight: 900; font-variant-numeric: tabular-nums; }
  .lap-dist { font-size: clamp(11px, 2dvh, 14px); font-weight: 800; color: #67e8f9; }
  .rival-row { background: rgba(24, 34, 96, 0.82); transform: skewX(-12deg); padding: 2px 10px; display: flex; align-items: center; justify-content: space-between; font-size: clamp(11px, 1.9dvh, 13px); font-weight: 800; width: clamp(130px, 22vw, 168px); }
  .rival-row > * { transform: skewX(12deg); }
  .r-chip { display: inline-block; width: 5px; height: 11px; border-radius: 2px; margin-right: 5px; vertical-align: middle; }

  /* Live Streaming Players Avatar Strip (2, 4, 5, 10 Players) */
  #liveRoster {
    position: absolute; left: max(10px, env(safe-area-inset-left)); top: clamp(118px, 21dvh, 148px);
    display: flex; flex-direction: column; gap: 4px; max-height: 46dvh; overflow: hidden;
  }
  .lr-item {
    display: flex; align-items: center; gap: 6px;
    background: rgba(18, 26, 78, 0.84); border-left: 3px solid #38bdf8;
    padding: 3px 8px 3px 4px; border-radius: 0 999px 999px 0;
    font-size: 12px; font-weight: 800; width: clamp(128px, 20vw, 158px);
  }
  .lr-item.me { background: rgba(250, 204, 21, 0.92); color: #161d4f; border-left-color: #fff; }
  .lr-ava {
    width: 22px; height: 22px; border-radius: 50%; object-fit: cover;
    border: 2px solid #fff; flex-shrink: 0; background: #1e293b;
  }
  .lr-name { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .lr-rank { font-weight: 900; opacity: 0.9; }

  .hud-tc { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 6px; }
  #turnSign { display: none; flex-direction: column; align-items: center; }
  .turn-diamond { width: clamp(34px, 6dvh, 44px); height: clamp(34px, 6dvh, 44px); background: #fb923c; border: 3px solid #1e1b4b; transform: rotate(45deg); display: flex; align-items: center; justify-content: center; }
  .turn-diamond span { transform: rotate(-45deg); font-size: clamp(18px, 3dvh, 24px); font-weight: 900; color: #1e1b4b; }
  .turn-speed { margin-top: 5px; background: #fef3c7; color: #1e1b4b; font-size: 12px; font-weight: 900; padding: 1px 8px; border-radius: 4px; }
  #centerBanner { margin-top: 26px; background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; transform: skewX(-12deg) scale(0.7); padding: 6px 28px; font-size: clamp(24px, 5.5dvh, 42px); font-weight: 900; text-transform: uppercase; opacity: 0; transition: all 0.2s ease; }
  #centerBanner.show { opacity: 1; transform: skewX(-12deg) scale(1); }
  #centerBanner span { display: inline-block; transform: skewX(12deg); }
  #overtakeToast { position: absolute; left: 50%; top: 42%; transform: translate(-50%, -50%); background: rgba(24, 34, 96, 0.92); border-left: 4px solid #38bdf8; padding: 4px 12px; font-size: 14px; font-weight: 900; opacity: 0; transition: opacity 0.2s, transform 0.3s; }
  #overtakeToast.show { opacity: 1; transform: translate(-50%, -70%); }

  .hud-tr { position: absolute; top: clamp(48px, 8dvh, 56px); right: max(10px, env(safe-area-inset-right)); }
  .minimap-box { width: clamp(86px, 16vw, 118px); height: clamp(60px, 11vw, 84px); background: rgba(24, 34, 96, 0.88); border-radius: 8px; border: 2px solid rgba(255,255,255,0.2); padding: 3px; }
  #minimapCanvas { width: 100%; height: 100%; display: block; }

  /* Bottom-Left Steering + HORN + BRAKE */
  .touch-controls { position: absolute; left: max(10px, env(safe-area-inset-left)); bottom: max(12px, env(safe-area-inset-bottom)); display: flex; gap: 8px; pointer-events: auto; align-items: center; }
  .touch-btn {
    width: clamp(46px, 9dvh, 58px); height: clamp(46px, 9dvh, 58px);
    border-radius: 14px; border: 2px solid rgba(255,255,255,0.35);
    background: rgba(24, 34, 96, 0.78); color: #fff; font-size: clamp(18px, 3.2dvh, 24px); font-weight: 900;
    display: flex; align-items: center; justify-content: center; cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
  }
  .touch-btn:active, .touch-btn.pressed { background: #facc15; color: #161d4f; transform: scale(0.94); }
  .touch-btn.horn { background: rgba(234, 179, 8, 0.88); color: #161d4f; border-color: #fef08a; }
  .touch-btn.brake { background: rgba(220, 38, 38, 0.82); font-size: 13px; }

  /* Bottom-Right Speedometer + TURBO */
  .hud-br { position: absolute; right: max(10px, env(safe-area-inset-right)); bottom: max(12px, env(safe-area-inset-bottom)); display: flex; align-items: flex-end; gap: 8px; pointer-events: auto; }
  .turbo-bar { background: rgba(24, 34, 96, 0.92); transform: skewX(-12deg); padding: 6px 11px; display: flex; align-items: center; gap: 4px; cursor: pointer; border-bottom: 3px solid #facc15; }
  .turbo-bar > * { transform: skewX(12deg); }
  .turbo-lbl { font-size: clamp(12px, 2dvh, 15px); font-weight: 900; color: #facc15; margin-right: 2px; }
  .bolt { font-size: clamp(16px, 2.8dvh, 20px); color: #334155; }
  .bolt.on { color: #facc15; text-shadow: 0 0 10px rgba(250, 204, 21, 0.85); }
  .bolt.active { color: #38bdf8; transform: scale(1.22); }
  .speedo {
    position: relative; width: clamp(78px, 14dvh, 108px); height: clamp(78px, 14dvh, 108px);
    border-radius: 50%; background: radial-gradient(circle, #1e2a70 55%, #121a4d 100%);
    border: 3px solid #334155; display: flex; flex-direction: column; align-items: center; justify-content: center;
  }
  #rpmCanvas { position: absolute; inset: 0; width: 100%; height: 100%; }
  .spd-val { font-size: clamp(22px, 4dvh, 30px); font-weight: 900; line-height: 0.95; z-index: 2; }
  .spd-unit { font-size: 9px; opacity: 0.8; font-weight: 800; z-index: 2; }
  .spd-gear { font-size: clamp(12px, 2.2dvh, 16px); font-weight: 900; color: #facc15; z-index: 2; }

  /* ===== PORTRAIT MOBILE FULL RESPONSIVE (ZERO OVERLAP ON 320px–640px) ===== */
  @media (max-width: 640px) {
    .menu-sidebar { width: 82vw; margin-left: 9vw; height: auto; padding: 16px 14px; border-radius: 12px; }
    .stat-panel { width: 100%; margin-right: 0; }
    .rival-row { display: none !important; }
    .turbo-lbl { display: none; }

    /* Compact top bar so Lap never collides with Sound/Settings/Pause */
    .pos-diamond-wrap { width: 38px; height: 48px; }
    .pos-diamond { font-size: 18px; }
    .pos-total { font-size: 10px; padding: 1px 4px; }
    .lap-bar { padding: 3px 8px; gap: 5px; }
    .lap-lbl { display: none; }
    .lap-val, .lap-time { font-size: 13px; }
    .lap-dist { font-size: 11px; }
    .hud-ico { width: 32px; height: 30px; font-size: 14px; }

    /* Compact Minimap & Live Roster */
    .hud-tr { top: 46px; right: 8px; }
    .minimap-box { width: 76px; height: 52px; }
    #liveRoster { top: 66px; left: 8px; gap: 3px; }
    .lr-item { width: 108px; padding: 2px 6px 2px 3px; font-size: 11px; gap: 4px; }
    .lr-ava { width: 18px; height: 18px; }

    /* Clean centered banner below top HUD */
    .hud-tc { top: 18%; }
    #centerBanner { margin-top: 0; padding: 6px 20px; font-size: 24px; white-space: nowrap; }

    /* Zero-Overlap Bottom Controls Layout */
    .touch-controls { left: 8px; bottom: 12px; gap: 6px; }
    .touch-btn { width: 46px; height: 46px; font-size: 18px; border-radius: 12px; }
    #btnHorn { position: fixed; left: 8px; bottom: 66px; width: 42px; height: 42px; font-size: 17px; }
    #btnBrake { position: fixed; left: 56px; bottom: 66px; width: 42px; height: 42px; font-size: 11px; }

    .hud-br { right: 8px; bottom: 10px; flex-direction: column; align-items: flex-end; gap: 6px; }
    .turbo-bar { padding: 4px 10px; }
    .speedo { width: 72px; height: 72px; }
    .spd-val { font-size: 20px; }
    .spd-gear { font-size: 11px; }
  }

  /* ===== MODALS ===== */
  .modal-backdrop { position: fixed; inset: 0; z-index: 50; background: rgba(10, 15, 44, 0.75); display: flex; align-items: center; justify-content: center; padding: 14px; opacity: 0; pointer-events: none; visibility: hidden; transition: opacity 0.25s, visibility 0.25s; }
  .modal-backdrop.open { opacity: 1; pointer-events: auto; visibility: visible; }
  .race-modal { position: relative; width: min(540px, 94vw); max-height: 90dvh; overflow-y: auto; background: linear-gradient(155deg, #273688 0%, #1d286a 100%); border-radius: 12px; padding: 32px 18px 18px; box-shadow: 0 22px 54px rgba(0,0,0,0.65); }
  .race-modal.wide { width: min(700px, 95vw); }
  .modal-ribbon { position: absolute; top: -16px; left: 50%; transform: translateX(-50%) skewX(-12deg); background: linear-gradient(180deg, #ffd43b, #f59f00); color: #161d4f; padding: 5px 30px; font-size: clamp(18px, 3.2dvh, 26px); font-weight: 900; text-transform: uppercase; white-space: nowrap; }
  .modal-ribbon span { display: inline-block; transform: skewX(12deg); }
  .modal-close { position: absolute; top: -12px; right: 10px; width: 32px; height: 32px; background: #f97316; border: 0; color: #fff; font-size: 19px; font-weight: 900; transform: rotate(45deg); cursor: pointer; display: flex; align-items: center; justify-content: center; }
  .modal-close span { transform: rotate(-45deg); }
  .pause-stack { display: flex; flex-direction: column; gap: 10px; max-width: 320px; margin: 8px auto 0; }
  .pause-stack .skew-btn { width: 100%; }
  .set-seg { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin: 8px 0 12px; }
  .seg-btn { padding: 9px 4px; border: 0; border-radius: 6px; cursor: pointer; background: #172059; color: #cbd5e1; font-weight: 800; font-size: 14px; }
  .seg-btn.active { background: #facc15; color: #161d4f; }
  .set-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
  .set-tile { background: #172059; border-radius: 8px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; font-weight: 800; font-size: 14px; cursor: pointer; border: 0; color: #fff; }
  .set-tile.blue { background: #3b5bdb; justify-content: center; gap: 6px; }
  .dia-toggle { width: 42px; height: 20px; border: 2px solid #93c5fd; border-radius: 4px; position: relative; }
  .dia-knob { width: 16px; height: 16px; background: #93c5fd; transform: rotate(45deg); position: absolute; top: 0; left: 2px; transition: left 0.2s, background 0.2s; }
  .dia-toggle.on .dia-knob { left: 20px; background: #facc15; }
  .finish-grid { display: grid; grid-template-columns: 220px 1fr; gap: 14px; align-items: start; }
  @media (max-width: 640px) { .finish-grid { grid-template-columns: 1fr; } }
  .finish-shot { border-radius: 8px; overflow: hidden; border: 3px solid #fff; }
  .finish-shot img { width: 100%; height: 140px; object-fit: cover; display: block; }
  .lap-boxes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 8px; }
  .lap-box { background: #141d52; border-radius: 6px; padding: 5px 4px; text-align: center; }
  .lap-box small { display: block; font-size: 11px; color: #94a3b8; }
  .rank-list { display: flex; flex-direction: column; gap: 5px; }
  .rank-item { display: flex; align-items: center; justify-content: space-between; background: #172059; padding: 6px 10px; border-radius: 5px; font-weight: 800; font-size: 14px; }
  .rank-item.me { background: linear-gradient(90deg, #facc15, #f59f00); color: #161d4f; }
  .cup-thumbs { display: flex; justify-content: center; gap: 8px; margin-bottom: 10px; }
  .cup-thumbs img { width: 88px; height: 50px; object-fit: cover; border-radius: 6px; border: 2px solid #facc15; }
  .cup-bar-bg { flex: 1; height: 8px; background: #0f1742; border-radius: 99px; margin: 0 10px; overflow: hidden; }
  .cup-bar-fill { height: 100%; background: #2dd4bf; border-radius: 99px; }
  .rank-item.me .cup-bar-fill { background: #161d4f; }
  .modal-footer-btns { display: flex; justify-content: space-between; gap: 10px; margin-top: 14px; }
  .modal-footer-btns .skew-btn { flex: 1; padding: 9px 12px; }
</style>
</head>
<body>
<div id="webglWrap"></div>
<div id="speedFx"></div>

<!-- TOP-RIGHT UTILITY BUTTONS -->
<div class="top-util">
  <button class="hud-ico" id="btnMute" onclick="toggleMute()" title="Sound"><span>🔊</span></button>
  <button class="hud-ico" onclick="openSettings()" title="Settings"><span>⚙</span></button>
  <button class="hud-ico" id="btnPauseTop" style="display:none;" onclick="togglePause()" title="Pause"><span>⏸</span></button>
</div>

<!-- SCREEN 1: TAP TO START OVER LIVE 3D DEMO -->
<div class="overlay-screen active" id="screenTap" onclick="goMainMenu()">
  <div></div>
  <img class="tap-logo" src="/games/racing/assets/logo.webp" alt="Tail Wind">
  <div class="tap-prompt">Tap to start</div>
</div>

<!-- SCREEN 2: LEFT SKEWED SIDEBAR MENU OVER LIVE 3D CAR -->
<div class="overlay-screen" id="screenMenu">
  <div class="menu-sidebar">
    <img class="side-logo" src="/games/racing/assets/logo.webp" alt="Tail Wind">
    <button class="nav-pill primary" onclick="openGarage()"><span>🏁 RACE</span><span class="nav-badge">0/12</span></button>
    <button class="nav-pill" onclick="openChampionship()"><span>🏆 CHAMPIONSHIP</span><span class="nav-badge">0/3</span></button>
    <button class="nav-pill" onclick="openChampionship()"><span>🎯 CHALLENGES</span><span class="nav-badge">0/8</span></button>
    <button class="nav-pill" onclick="openGarage()"><span>⏱ TIME TRIAL</span><span class="nav-badge">0/4</span></button>
    <button class="nav-pill" onclick="openGarage()"><span>👥 2 PLAYERS</span></button>
    <button class="nav-pill" onclick="openGarage()"><span>🔧 GARAGE</span></button>
  </div>
</div>

<!-- SCREEN 3: CHAMPIONSHIP OVER REAL AERIAL MAP -->
<div class="overlay-screen" id="screenChamp">
  <div class="champ-header">
    <div class="champ-sub"><span>Three races, one cup</span></div>
    <div class="champ-title"><span>CHAMPIONSHIP</span></div>
  </div>
  <div class="cup-cards">
    <div class="cup-card selected" data-cup="breeze" onclick="selectCup('breeze','storm_coast')">
      <img class="cup-strip" src="/games/racing/assets/poster-highlands-day.webp" alt="1">
      <img class="cup-strip" src="/games/racing/assets/poster-storm-day.webp" alt="2">
      <img class="cup-strip" src="/games/racing/assets/poster-highlands-night.webp" alt="3">
      <div class="cup-label" style="background:#5eead4;">BREEZE CUP</div>
      <div class="cup-diff"><span>⭐ Easy</span></div>
    </div>
    <div class="cup-card" data-cup="gust" onclick="selectCup('gust','storm_sunset')">
      <img class="cup-strip" src="/games/racing/assets/poster-storm-rain.webp" alt="1">
      <img class="cup-strip" src="/games/racing/assets/poster-highlands-day.webp" alt="2">
      <img class="cup-strip" src="/games/racing/assets/poster-storm-night.webp" alt="3">
      <div class="cup-label" style="background:#facc15;">GUST CUP</div>
      <div class="cup-diff"><span>⭐ Normal</span></div>
    </div>
    <div class="cup-card" data-cup="gale" onclick="selectCup('gale','red_highlands')">
      <img class="cup-strip" src="/games/racing/assets/poster-storm-night.webp" alt="1">
      <img class="cup-strip" src="/games/racing/assets/poster-highlands-rain.webp" alt="2">
      <img class="cup-strip" src="/games/racing/assets/poster-storm-rain.webp" alt="3">
      <div class="cup-label" style="background:#fb923c;">GALE CUP</div>
      <div class="cup-diff"><span>⭐ Hard</span></div>
    </div>
  </div>
  <div class="bottom-bar">
    <button class="skew-btn blue" onclick="goMainMenu()"><span>&lt; BACK</span></button>
    <div class="stage-chips">
      <div class="stage-chip"><span>1 ☀ Red Highlands</span></div>
      <div class="stage-chip"><span>2 ☀ Storm Coast</span></div>
      <div class="stage-chip gold"><span>3 ☾ Red Highlands</span></div>
    </div>
    <button class="skew-btn gold" onclick="openGarage()"><span>CONTINUE &gt;</span></button>
  </div>
</div>

<!-- SCREEN 4: 3D GARAGE / CHOOSE YOUR CAR -->
<div class="overlay-screen" id="screenGarage">
  <div class="garage-top">
    <div>
      <div class="champ-sub"><span>Choose your car</span></div>
      <div class="champ-title"><span id="carNameLbl">GUARÁ</span></div>
    </div>
    <div class="stat-panel">
      <div class="stat-row"><label>Speed</label><div class="stat-bar"><div class="stat-fill" id="stSpd" style="width:53%;"></div></div><span id="stSpdV">53</span></div>
      <div class="stat-row"><label>Launch</label><div class="stat-bar"><div class="stat-fill" id="stLch" style="width:60%;"></div></div><span id="stLchV">60</span></div>
      <div class="stat-row"><label>Handling</label><div class="stat-bar"><div class="stat-fill" id="stHnd" style="width:56%;"></div></div><span id="stHndV">56</span></div>
      <div class="stat-row"><label>Turbo</label><div class="stat-bar"><div class="stat-fill" id="stTrb" style="width:72%;"></div></div><span id="stTrbV">72</span></div>
    </div>
  </div>
  <div class="garage-mid">
    <button class="car-arrow" onclick="cycleCar(-1)">◀</button>
    <button class="car-arrow" onclick="cycleCar(1)">▶</button>
  </div>
  <div class="bottom-bar">
    <button class="skew-btn blue" onclick="goMainMenu()"><span>&lt; BACK</span></button>
    <div style="display:flex;gap:6px;align-items:center;">
      <button class="skew-btn blue" id="btnPCount" onclick="cyclePlayerCount()" style="padding:8px 16px;font-size:15px;"><span id="pCountLbl">👥 5 PLAYERS</span></button>
      <button class="skew-btn blue" onclick="cyclePaint()" style="padding:8px 16px;font-size:15px;"><span>🖌 PAINT</span></button>
    </div>
    <button class="skew-btn gold" onclick="launchTrackSequence()"><span>🏁 START</span></button>
  </div>
</div>

<!-- KITE LOADER -->
<div class="overlay-screen" id="screenLoader">
  <svg class="kite-svg" viewBox="0 0 100 130">
    <polygon points="50,5 85,48 50,90 15,48" fill="#facc15" stroke="#eab308" stroke-width="2"/>
    <polygon points="50,5 85,48 50,48" fill="#fde047"/>
    <polygon points="50,48 85,48 50,90" fill="#f59e0b"/>
    <path d="M50,90 Q42,102 52,112 Q58,120 48,128" fill="none" stroke="#e2e8f0" stroke-width="2"/>
  </svg>
  <div class="load-track"><div class="load-fill" id="loadFill"></div></div>
</div>

<!-- TRACK INTRO -->
<div class="overlay-screen" id="screenIntro" onclick="skipIntro()">
  <div class="intro-pill"><span id="introCup">Breeze Cup 1/3</span></div>
  <div class="intro-banner"><span id="introName">STORM COAST</span></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <div class="intro-pill"><span id="introMeta">🏁 3 laps &nbsp; 🚗 12 cars &nbsp; ★ Easy</span></div>
    <div class="intro-pill"><span>🟡 Rival to beat: <b>Zuri</b></span></div>
  </div>
  <div class="intro-skip">Tap to skip</div>
</div>

<!-- IN-GAME HUD -->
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
  <div id="liveRoster"></div>
  <div class="hud-tc">
    <div id="turnSign"><div class="turn-diamond"><span id="turnArrow">↰</span></div><div class="turn-speed" id="turnSpeed">195 km/h</div></div>
    <div id="centerBanner"><span id="centerBannerTxt">3</span></div>
  </div>
  <div id="overtakeToast">+1 Maya</div>
  <div class="hud-tr">
    <div class="minimap-box" title="Live Track Location"><canvas id="minimapCanvas" width="110" height="76"></canvas></div>
  </div>
  <div class="touch-controls">
    <button class="touch-btn" id="btnLeft" title="Steer Left">◀</button>
    <button class="touch-btn" id="btnRight" title="Steer Right">▶</button>
    <button class="touch-btn horn" id="btnHorn" title="Car Horn (H)">📯</button>
    <button class="touch-btn brake" id="btnBrake" title="Brake">BRK</button>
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

<!-- MODALS -->
<div class="modal-backdrop" id="pauseModal">
  <div class="race-modal">
    <div class="modal-ribbon"><span>PAUSED</span></div>
    <button class="modal-close" onclick="togglePause()"><span>×</span></button>
    <div class="pause-stack">
      <button class="skew-btn gold" onclick="togglePause()"><span>▶ RESUME</span></button>
      <button class="skew-btn blue" onclick="restartRace()"><span>↻ RESTART</span></button>
      <button class="skew-btn blue" onclick="quitToMenu()"><span>🏠 QUIT</span></button>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="settingsModal">
  <div class="race-modal">
    <div class="modal-ribbon"><span>SETTINGS</span></div>
    <button class="modal-close" onclick="closeSettings()"><span>×</span></button>
    <div style="font-weight:800;font-size:14px;color:#cbd5e1;">Graphics</div>
    <div class="set-seg">
      <button class="seg-btn active" onclick="setGfx(this)">Auto</button>
      <button class="seg-btn" onclick="setGfx(this)">Light</button>
      <button class="seg-btn" onclick="setGfx(this)">Medium</button>
      <button class="seg-btn" onclick="setGfx(this)">Full</button>
    </div>
    <div class="set-row">
      <div class="set-tile" onclick="toggleLessMotion()"><span>💧 Less motion</span><div class="dia-toggle" id="togMotion"><div class="dia-knob"></div></div></div>
      <div class="set-tile" onclick="toggleFullscreen()"><span>⛶ Full screen</span><div class="dia-toggle" id="togFull"><div class="dia-knob"></div></div></div>
    </div>
    <div class="set-row">
      <button class="set-tile blue" onclick="closeSettings()">💬 English</button>
      <button class="set-tile blue" onclick="alert('Controls: ◀ ▶ or A/D to Steer • SPACE or ⚡ for Turbo • H or 📯 for Horn • Touch glowing ⚡ on road for Speed Boost!')">🎮 How to play</button>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="finishModal">
  <div class="race-modal wide">
    <div class="modal-ribbon"><span id="finRibbon">YOU WIN!</span></div>
    <div class="finish-grid">
      <div>
        <div class="finish-shot"><img id="finPoster" src="/games/racing/assets/poster-storm-day.webp" alt="Finish"></div>
        <div id="finMargin" style="text-align:center;font-weight:800;font-size:14px;color:#cbd5e1;margin-top:6px;"></div>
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

<div class="modal-backdrop" id="cupModal">
  <div class="race-modal wide">
    <div class="modal-ribbon"><span>BREEZE CUP</span></div>
    <div class="cup-thumbs">
      <img src="/games/racing/assets/poster-highlands-day.webp" alt="1">
      <img src="/games/racing/assets/poster-storm-day.webp" alt="2">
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

const CARS = [
  { name: 'GUARÁ',  num: 7,  spd: 53, lch: 60, hnd: 56, trb: 72, body: 0xf8fafc, accent: 0x2563eb, stripe: 0xfacc15 },
  { name: 'ARARA',  num: 12, spd: 64, lch: 58, hnd: 62, trb: 68, body: 0xef4444, accent: 0x1e293b, stripe: 0xf8fafc },
  { name: 'ONÇA',   num: 3,  spd: 72, lch: 70, hnd: 65, trb: 78, body: 0xfacc15, accent: 0x1e1b4b, stripe: 0xf97316 },
  { name: 'TUCANO', num: 21, spd: 60, lch: 74, hnd: 76, trb: 70, body: 0x22c55e, accent: 0x0f172a, stripe: 0xfde047 },
  { name: 'FALCÃO', num: 1,  spd: 82, lch: 78, hnd: 74, trb: 86, body: 0x38bdf8, accent: 0x1e3a8a, stripe: 0xffffff }
];
const PAINTS = [
  { body: 0xf8fafc, accent: 0x2563eb, stripe: 0xfacc15 },
  { body: 0xef4444, accent: 0x1e293b, stripe: 0xffffff },
  { body: 0xfacc15, accent: 0x1e1b4b, stripe: 0xef4444 },
  { body: 0xa855f7, accent: 0x0f172a, stripe: 0x38bdf8 },
  { body: 0x10b981, accent: 0x064e3b, stripe: 0xfde047 }
];
let carIdx = 0, paintIdx = 0;

const TRACKS = {
  storm_coast:   { cup: 'Breeze Cup 1/3', name: 'STORM COAST',   next: 'storm_sunset',  nextLabel: 'Harbor Sunset',         poster: '/games/racing/assets/poster-storm-day.webp',     sky: 0x3b82f6, fog: 0x93c5fd, ground: 0x3f8a36, road: 0x454e63, water: 0x0284c7, night: false },
  storm_sunset:  { cup: 'Breeze Cup 2/3', name: 'HARBOR SUNSET', next: 'red_highlands', nextLabel: 'Red Highlands · Night', poster: '/games/racing/assets/poster-storm-rain.webp',    sky: 0x4338ca, fog: 0xfb923c, ground: 0x426b32, road: 0x3d435a, water: 0x0369a1, night: false },
  red_highlands: { cup: 'Breeze Cup 3/3', name: 'RED HIGHLANDS', next: 'storm_coast',   nextLabel: 'Storm Coast · Day',     poster: '/games/racing/assets/poster-highlands-night.webp', sky: 0x171c5c, fog: 0x3b1d78, ground: 0x3d2848, road: 0x282d4a, water: 0x1e3a8a, night: true }
};

const RIVAL_DEFS = [
  { name: 'Zuri',   color: '#facc15', hex: 0xfacc15, baseSpd: 236, star: true },
  { name: 'Bento',  color: '#22c55e', hex: 0x22c55e, baseSpd: 232 },
  { name: 'Maya',   color: '#f8fafc', hex: 0xf8fafc, baseSpd: 229 },
  { name: 'Jurema', color: '#34d399', hex: 0x34d399, baseSpd: 225 },
  { name: 'Nico',   color: '#f97316', hex: 0xf97316, baseSpd: 222 },
  { name: 'Chico',  color: '#10b981', hex: 0x10b981, baseSpd: 218 },
  { name: 'Lola',   color: '#a855f7', hex: 0xa855f7, baseSpd: 215 },
  { name: 'Iara',   color: '#ef4444', hex: 0xef4444, baseSpd: 211 },
  { name: 'Duda',   color: '#38bdf8', hex: 0x38bdf8, baseSpd: 207 },
  { name: 'Kiko',   color: '#84cc16', hex: 0x84cc16, baseSpd: 203 },
  { name: 'Tati',   color: '#06b6d4', hex: 0x06b6d4, baseSpd: 198 }
];

const CUP_PTS = [15, 12, 10, 8, 6, 5, 4, 3, 2, 1, 0, 0];
const cupStandings = {};
cupStandings[PLAYER_NAME] = { name: PLAYER_NAME, color: '#f8fafc', pts: 0, lastAdd: 0, isMe: true };
RIVAL_DEFS.forEach(r => cupStandings[r.name] = { name: r.name, color: r.color, pts: 0, lastAdd: 0, isMe: false });

// ===== AUDIO: REAL DUAL-TONE CAR HORN + TRAIN HORN + VOICE COUNTDOWN =====
let audioCtx = null, soundOn = true, hornNodes = null, lastAutoHornMs = 0, lastTrainHornMs = 0, lastHeliSoundMs = 0;
function ensureAudio() { if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
function beep(f1, f2, dur = 0.1, type = 'triangle', vol = 0.14) {
  if (!soundOn) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime, o = audioCtx.createOscillator(), g = audioCtx.createGain();
  o.type = type; o.frequency.setValueAtTime(f1, t); o.frequency.exponentialRampToValueAtTime(f2, t + dur);
  g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + dur + 0.02);
}
function playShortAutoHorn() {
  const now = performance.now();
  if (!soundOn || now - lastAutoHornMs < 2400) return;
  lastAutoHornMs = now;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  [415, 523].forEach(freq => {
    const o = audioCtx.createOscillator(), g = audioCtx.createGain();
    o.type = 'sawtooth'; o.frequency.setValueAtTime(freq, t);
    g.gain.setValueAtTime(0.001, t); g.gain.linearRampToValueAtTime(0.09, t + 0.02);
    g.gain.exponentialRampToValueAtTime(0.001, t + 0.24);
    o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + 0.26);
  });
}
function playTrainHorn() {
  const now = performance.now();
  if (!soundOn || now - lastTrainHornMs < 5500) return;
  lastTrainHornMs = now;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  // Deep realistic 3-chime locomotive horn (185Hz + 233Hz + 277Hz)
  [185, 233, 277].forEach(freq => {
    const o = audioCtx.createOscillator(), g = audioCtx.createGain();
    o.type = 'sawtooth'; o.frequency.setValueAtTime(freq, t);
    g.gain.setValueAtTime(0.001, t);
    g.gain.linearRampToValueAtTime(0.075, t + 0.12);
    g.gain.setValueAtTime(0.075, t + 0.72);
    g.gain.exponentialRampToValueAtTime(0.001, t + 1.15);
    o.connect(g).connect(audioCtx.destination); o.start(t); o.stop(t + 1.2);
  });
}
function startHorn() {
  if (!soundOn || hornNodes) return;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  const o1 = audioCtx.createOscillator(), o2 = audioCtx.createOscillator(), g = audioCtx.createGain();
  o1.type = 'sawtooth'; o2.type = 'sawtooth';
  o1.frequency.setValueAtTime(415, t); o2.frequency.setValueAtTime(523, t); // Classic dual-tone car horn!
  g.gain.setValueAtTime(0.001, t); g.gain.linearRampToValueAtTime(0.14, t + 0.03);
  o1.connect(g); o2.connect(g); g.connect(audioCtx.destination);
  o1.start(t); o2.start(t);
  hornNodes = { o1, o2, g };
  document.getElementById('btnHorn').classList.add('pressed');
  // Nearby rival cars yield slightly when you honk!
  rivals.forEach(r => { if (Math.abs(r.z - player.z) < 40) r.targetX = (r.x >= player.x ? 5.2 : -5.2); });
}
function stopHorn() {
  document.getElementById('btnHorn').classList.remove('pressed');
  if (!hornNodes || !audioCtx) return;
  const t = audioCtx.currentTime;
  hornNodes.g.gain.exponentialRampToValueAtTime(0.001, t + 0.06);
  hornNodes.o1.stop(t + 0.08); hornNodes.o2.stop(t + 0.08);
  hornNodes = null;
}
function playHeliChopper() {
  const now = performance.now();
  if (!soundOn || now - lastHeliSoundMs < 3200) return;
  lastHeliSoundMs = now;
  ensureAudio(); if (!audioCtx) return;
  const t = audioCtx.currentTime;
  for (let i = 0; i < 10; i++) {
    const start = t + i * 0.11;
    const o = audioCtx.createOscillator(), g = audioCtx.createGain();
    o.type = 'triangle'; o.frequency.setValueAtTime(92, start); o.frequency.exponentialRampToValueAtTime(42, start + 0.08);
    g.gain.setValueAtTime(0.085, start); g.gain.exponentialRampToValueAtTime(0.001, start + 0.09);
    o.connect(g).connect(audioCtx.destination); o.start(start); o.stop(start + 0.1);
  }
}
function speakVoice(text) {
  if (!soundOn || !('speechSynthesis' in window)) return;
  try {
    window.speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = 'en-US'; u.rate = 1.12; u.pitch = 1.08;
    window.speechSynthesis.speak(u);
  } catch (_) {}
}

// ===== REAL THREE.JS 3D WEBGL SCENE =====
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(62, window.innerWidth / window.innerHeight, 0.2, 420);
const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.shadowMap.enabled = true;
document.getElementById('webglWrap').appendChild(renderer.domElement);

const hemiLight = new THREE.HemisphereLight(0xe0f2fe, 0x1e293b, 1.1);
scene.add(hemiLight);
const sunLight = new THREE.DirectionalLight(0xfffbeb, 1.35);
sunLight.position.set(30, 55, 20);
scene.add(sunLight);

// Road & World Container (infinite scrolling 3D world chunks!)
const worldGroup = new THREE.Group();
scene.add(worldGroup);

// Ground Plane + Ocean Plane + Road Mesh
const groundMat = new THREE.MeshLambertMaterial({ color: 0x3d2848 });
const groundMesh = new THREE.Mesh(new THREE.PlaneGeometry(500, 900), groundMat);
groundMesh.rotation.x = -Math.PI / 2; groundMesh.position.set(-140, -0.1, -180);
worldGroup.add(groundMesh);

const waterMat = new THREE.MeshPhongMaterial({ color: 0x0284c7, shininess: 90, specular: 0x7dd3fc });
const waterMesh = new THREE.Mesh(new THREE.PlaneGeometry(360, 900), waterMat);
waterMesh.rotation.x = -Math.PI / 2; waterMesh.position.set(170, -0.08, -180);
worldGroup.add(waterMesh);

const roadMat = new THREE.MeshPhongMaterial({ color: 0x282d4a, shininess: 40 });
const roadMesh = new THREE.Mesh(new THREE.PlaneGeometry(24, 900), roadMat);
roadMesh.rotation.x = -Math.PI / 2; roadMesh.position.set(0, 0, -180);
worldGroup.add(roadMesh);

// Procedural Realistic Building Window Texture (5-story & 10-story towers!)
function makeBuildingTexture(baseHex, floors) {
  const cv = document.createElement('canvas'); cv.width = 128; cv.height = 256;
  const c = cv.getContext('2d');
  c.fillStyle = baseHex; c.fillRect(0, 0, 128, 256);
  // Subtle concrete floor bands
  const fh = 256 / floors;
  for (let f = 0; f < floors; f++) {
    c.fillStyle = 'rgba(0,0,0,0.18)'; c.fillRect(0, f * fh, 128, 3);
    for (let w = 0; w < 4; w++) {
      const lit = Math.random() > 0.25;
      c.fillStyle = lit ? (Math.random() > 0.35 ? '#fef08a' : '#7dd3fc') : '#0f172a';
      c.fillRect(10 + w * 28, f * fh + 6, 18, Math.max(6, fh - 11));
      c.strokeStyle = 'rgba(255,255,255,0.25)'; c.lineWidth = 1;
      c.strokeRect(10 + w * 28, f * fh + 6, 18, Math.max(6, fh - 11));
    }
  }
  const tex = new THREE.CanvasTexture(cv);
  tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
  return tex;
}
const bldgTextures = [
  makeBuildingTexture('#334155', 10),
  makeBuildingTexture('#475569', 8),
  makeBuildingTexture('#52525b', 10),
  makeBuildingTexture('#3f3f46', 5),
  makeBuildingTexture('#1e3a5f', 10),
  makeBuildingTexture('#64748b', 5)
];
const bldgMats = bldgTextures.map(t => new THREE.MeshPhongMaterial({ map: t, shininess: 35 }));

// Procedural Realistic Leaf Cluster Texture (Real visible leaves!)
function makeLeafTexture(mainCol, hiCol) {
  const cv = document.createElement('canvas'); cv.width = 128; cv.height = 128;
  const c = cv.getContext('2d');
  for (let i = 0; i < 42; i++) {
    const a = Math.random() * Math.PI * 2, rad = 10 + Math.random() * 44;
    const x = 64 + Math.cos(a) * rad, y = 64 + Math.sin(a) * rad;
    c.save(); c.translate(x, y); c.rotate(Math.random() * Math.PI * 2);
    c.fillStyle = i % 3 === 0 ? hiCol : mainCol;
    c.beginPath(); c.ellipse(0, 0, 13, 6, 0, 0, Math.PI * 2); c.fill();
    c.strokeStyle = 'rgba(0,0,0,0.22)'; c.lineWidth = 1;
    c.beginPath(); c.moveTo(-10, 0); c.lineTo(10, 0); c.stroke();
    c.restore();
  }
  return new THREE.CanvasTexture(cv);
}
const leafMats = [
  new THREE.MeshLambertMaterial({ map: makeLeafTexture('#15803d', '#4ade80'), alphaTest: 0.25, side: THREE.DoubleSide }),
  new THREE.MeshLambertMaterial({ map: makeLeafTexture('#166534', '#22c55e'), alphaTest: 0.25, side: THREE.DoubleSide }),
  new THREE.MeshLambertMaterial({ map: makeLeafTexture('#3f6212', '#a3e635'), alphaTest: 0.25, side: THREE.DoubleSide })
];

// Procedural Realistic Train Coach Side Texture (Metallic doors + framed windows)
function makeTrainSideTexture(bodyHex, stripeHex) {
  const cv = document.createElement('canvas'); cv.width = 256; cv.height = 96;
  const c = cv.getContext('2d');
  c.fillStyle = bodyHex; c.fillRect(0, 0, 256, 96);
  c.fillStyle = stripeHex; c.fillRect(0, 62, 256, 12);
  c.fillStyle = '#0f172a'; c.fillRect(0, 82, 256, 14);
  for (let w = 0; w < 6; w++) {
    const x = 14 + w * 39;
    c.fillStyle = '#e2e8f0'; c.fillRect(x - 2, 16, 30, 34);
    c.fillStyle = '#fef08a'; c.fillRect(x, 18, 26, 30);
    c.fillStyle = 'rgba(255,255,255,0.4)'; c.fillRect(x + 2, 20, 8, 26);
  }
  // Sliding doors at both ends
  c.strokeStyle = '#94a3b8'; c.lineWidth = 2;
  c.strokeRect(2, 12, 10, 70); c.strokeRect(244, 12, 10, 70);
  return new THREE.CanvasTexture(cv);
}
const trainSideMat = new THREE.MeshPhongMaterial({ map: makeTrainSideTexture('#1d4ed8', '#facc15'), shininess: 95 });
const locoSideMat  = new THREE.MeshPhongMaterial({ map: makeTrainSideTexture('#b91c1c', '#facc15'), shininess: 100 });

// Parallel Adjacent Highway on the Left (x = -19) for REALISTIC BUSES & TRUCKS!
const adjRoad = new THREE.Mesh(new THREE.PlaneGeometry(10, 900), new THREE.MeshPhongMaterial({ color: 0x334155, shininess: 30 }));
adjRoad.rotation.x = -Math.PI / 2; adjRoad.position.set(-19, 0.01, -180); worldGroup.add(adjRoad);

function createBusMesh(colHex) {
  const b = new THREE.Group();
  const body = new THREE.Mesh(new THREE.BoxGeometry(2.8, 3.1, 10.5), new THREE.MeshPhongMaterial({ color: colHex, shininess: 85 }));
  body.position.y = 2.05; b.add(body);
  const win = new THREE.Mesh(new THREE.BoxGeometry(2.86, 1.1, 9.2), new THREE.MeshPhongMaterial({ color: 0xbae6fd, shininess: 120 }));
  win.position.y = 2.55; b.add(win);
  const wMat = new THREE.MeshLambertMaterial({ color: 0x111827 });
  [[-1.4, 3.2], [1.4, 3.2], [-1.4, -3.2], [1.4, -3.2]].forEach(([wx, wz]) => {
    const wh = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 0.55, 0.4, 10), wMat);
    wh.rotation.z = Math.PI / 2; wh.position.set(wx, 0.55, wz); b.add(wh);
  });
  const hl = new THREE.MeshBasicMaterial({ color: 0xfef08a });
  [-0.95, 0.95].forEach(hx => { const l = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.3, 0.1), hl); l.position.set(hx, 1.1, 5.28); b.add(l); });
  return b;
}
function createTruckMesh(containerHex) {
  const t = new THREE.Group();
  const cab = new THREE.Mesh(new THREE.BoxGeometry(2.7, 2.7, 3.2), new THREE.MeshPhongMaterial({ color: 0xdc2626, shininess: 90 }));
  cab.position.set(0, 1.85, 4.2); t.add(cab);
  const wsh = new THREE.Mesh(new THREE.BoxGeometry(2.4, 1.0, 0.12), new THREE.MeshPhongMaterial({ color: 0x7dd3fc, shininess: 120 }));
  wsh.position.set(0, 2.4, 5.82); t.add(wsh);
  const trailer = new THREE.Mesh(new THREE.BoxGeometry(2.9, 3.5, 9.2), new THREE.MeshPhongMaterial({ color: containerHex, shininess: 50 }));
  trailer.position.set(0, 2.45, -2.2); t.add(trailer);
  const wMat = new THREE.MeshLambertMaterial({ color: 0x111827 });
  [[-1.4, 4.2], [1.4, 4.2], [-1.4, -0.5], [1.4, -0.5], [-1.4, -4.5], [1.4, -4.5]].forEach(([wx, wz]) => {
    const wh = new THREE.Mesh(new THREE.CylinderGeometry(0.58, 0.58, 0.42, 10), wMat);
    wh.rotation.z = Math.PI / 2; wh.position.set(wx, 0.58, wz); t.add(wh);
  });
  return t;
}
const trafficVehicles = [
  { mesh: createBusMesh(0x0284c7),   x: -16.5, z: -60,  spd: 24 },
  { mesh: createTruckMesh(0xf59e0b), x: -21.2, z: -155, spd: 19 },
  { mesh: createBusMesh(0x16a34a),   x: -16.5, z: -260, spd: 26 },
  { mesh: createTruckMesh(0xe2e8f0), x: -21.2, z: -360, spd: 21 }
];
trafficVehicles.forEach(tv => { tv.mesh.position.set(tv.x, 0, tv.z); scene.add(tv.mesh); });

// Parallel Railway Track on the Right Side (x = +19.5)
const railBed = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.25, 900), new THREE.MeshLambertMaterial({ color: 0x57534e }));
railBed.position.set(19.5, 0.12, -180); worldGroup.add(railBed);
const steelMat = new THREE.MeshPhongMaterial({ color: 0xe2e8f0, shininess: 100 });
[-1.15, 1.15].forEach(rx => {
  const rail = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.24, 900), steelMat);
  rail.position.set(19.5 + rx, 0.36, -180); worldGroup.add(rail);
});

// Realistic Detailed Multi-Carriage 3D Express Train (Aerodynamic Nose, Bogies, Pantograph, Framed Windows!)
const trainGroup = new THREE.Group();
const darkMetal = new THREE.MeshLambertMaterial({ color: 0x1e293b });
const trainWinMat = new THREE.MeshBasicMaterial({ color: 0xfef08a });
const loco = new THREE.Mesh(new THREE.BoxGeometry(3.2, 3.4, 14), locoSideMat);
loco.position.set(0, 2.35, 0); trainGroup.add(loco);
const locoRoof = new THREE.Mesh(new THREE.CylinderGeometry(1.58, 1.62, 14, 10, 1, false, 0, Math.PI), darkMetal);
locoRoof.rotation.x = Math.PI / 2; locoRoof.rotation.z = Math.PI / 2; locoRoof.position.set(0, 4.0, 0); trainGroup.add(locoRoof);
const nose = new THREE.Mesh(new THREE.CylinderGeometry(0.9, 1.62, 3.6, 8), new THREE.MeshPhongMaterial({ color: 0xb91c1c, shininess: 100 }));
nose.rotation.x = -Math.PI / 2; nose.position.set(0, 1.85, -8.5); trainGroup.add(nose);
[-0.8, 0.8].forEach(hx => {
  const hl = new THREE.Mesh(new THREE.SphereGeometry(0.32, 8, 8), trainWinMat);
  hl.position.set(hx, 1.5, -10.1); trainGroup.add(hl);
});
const panto = new THREE.Mesh(new THREE.BoxGeometry(1.8, 1.1, 1.6), steelMat);
panto.position.set(0, 5.1, 2); trainGroup.add(panto);
for (let c = 1; c <= 5; c++) {
  const cz = c * 15.6;
  const coach = new THREE.Mesh(new THREE.BoxGeometry(3.15, 3.3, 14.4), trainSideMat);
  coach.position.set(0, 2.3, cz); trainGroup.add(coach);
  const bogie1 = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.7, 3.2), darkMetal); bogie1.position.set(0, 0.55, cz - 4.4); trainGroup.add(bogie1);
  const bogie2 = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.7, 3.2), darkMetal); bogie2.position.set(0, 0.55, cz + 4.4); trainGroup.add(bogie2);
  const coupler = new THREE.Mesh(new THREE.BoxGeometry(2.5, 2.8, 1.3), darkMetal); coupler.position.set(0, 2.2, cz - 7.8); trainGroup.add(coupler);
  const acUnit = new THREE.Mesh(new THREE.BoxGeometry(1.8, 0.45, 3.2), steelMat); acUnit.position.set(0, 4.15, cz); trainGroup.add(acUnit);
}
trainGroup.position.set(19.5, 0.2, -160);
scene.add(trainGroup);

// 60 Wind-Blown Floating Leaves Drifting Across the Highway!
const flyingLeaves = [];
const leafGeo = new THREE.PlaneGeometry(0.45, 0.22);
for (let i = 0; i < 60; i++) {
  const lm = new THREE.MeshBasicMaterial({ color: [0x22c55e, 0x4ade80, 0xfacc15, 0x84cc16][i % 4], side: THREE.DoubleSide });
  const m = new THREE.Mesh(leafGeo, lm);
  m.position.set((Math.random() - 0.5) * 34, 1 + Math.random() * 9, -Math.random() * 140);
  scene.add(m);
  flyingLeaves.push({ mesh: m, vx: 1.5 + Math.random() * 2.5, vy: -0.5 - Math.random() * 0.8, spin: 2 + Math.random() * 4 });
}

// ===== REALISTIC 3D FLYING HELICOPTER OVERHEAD =====
const heliGroup = new THREE.Group();
const heliBodyMat = new THREE.MeshPhongMaterial({ color: 0xf8fafc, shininess: 100 });
const heliRedMat  = new THREE.MeshPhongMaterial({ color: 0xdc2626, shininess: 95 });
const heliGlass   = new THREE.MeshPhongMaterial({ color: 0x38bdf8, shininess: 130, transparent: true, opacity: 0.82 });
const heliDark    = new THREE.MeshLambertMaterial({ color: 0x1e293b });

// Fuselage + Red Racing Stripe + Tinted Cockpit Bubble
const fuselage = new THREE.Mesh(new THREE.BoxGeometry(2.4, 1.9, 5.4), heliBodyMat);
heliGroup.add(fuselage);
const hStripe = new THREE.Mesh(new THREE.BoxGeometry(2.46, 0.45, 5.45), heliRedMat);
hStripe.position.y = -0.25; heliGroup.add(hStripe);
const cockpit = new THREE.Mesh(new THREE.SphereGeometry(1.35, 10, 8), heliGlass);
cockpit.scale.set(0.92, 0.78, 1.25); cockpit.position.set(0, 0.05, -2.5); heliGroup.add(cockpit);

// Tail Boom + Vertical Fin + Spinning Tail Rotor
const tailBoom = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.52, 5.8, 8), heliRedMat);
tailBoom.rotation.x = Math.PI / 2; tailBoom.position.set(0, 0.25, 5.2); heliGroup.add(tailBoom);
const tailFin = new THREE.Mesh(new THREE.BoxGeometry(0.18, 1.9, 1.1), heliRedMat);
tailFin.position.set(0, 0.9, 7.8); heliGroup.add(tailFin);
const tailRotor = new THREE.Group();
tailRotor.position.set(0.22, 1.35, 7.9);
const trB1 = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.7, 0.16), heliDark);
const trB2 = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.16, 1.7), heliDark);
tailRotor.add(trB1, trB2); heliGroup.add(tailRotor);

// Main Rotor Mast + Fast-Spinning 4-Blade Main Rotor
const mast = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.22, 0.9, 8), heliDark);
mast.position.set(0, 1.3, 0); heliGroup.add(mast);
const mainRotor = new THREE.Group();
mainRotor.position.set(0, 1.78, 0);
const mr1 = new THREE.Mesh(new THREE.BoxGeometry(10.5, 0.07, 0.36), heliDark);
const mr2 = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.07, 10.5), heliDark);
mainRotor.add(mr1, mr2); heliGroup.add(mainRotor);

// Twin Landing Skids
[-1.15, 1.15].forEach(sx => {
  const skid = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.09, 4.8, 6), heliDark);
  skid.rotation.x = Math.PI / 2; skid.position.set(sx, -1.45, -0.2); heliGroup.add(skid);
  const leg1 = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.07, 0.7, 6), heliDark); leg1.position.set(sx * 0.85, -1.1, 1.1); heliGroup.add(leg1);
  const leg2 = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.07, 0.7, 6), heliDark); leg2.position.set(sx * 0.85, -1.1, -1.2); heliGroup.add(leg2);
});

// Blinking Red Beacon + Downward Spotlight Cone
const heliBeacon = new THREE.Mesh(new THREE.SphereGeometry(0.22, 8, 8), new THREE.MeshBasicMaterial({ color: 0xff2222 }));
heliBeacon.position.set(0, -1.0, 2.2); heliGroup.add(heliBeacon);
const beam = new THREE.Mesh(
  new THREE.ConeGeometry(4.2, 16, 12, 1, true),
  new THREE.MeshBasicMaterial({ color: 0xfef08a, transparent: true, opacity: 0.14, side: THREE.DoubleSide })
);
beam.position.set(0, -8.5, -2.2); heliGroup.add(beam);

heliGroup.position.set(-14, 16, -90);
scene.add(heliGroup);
let heliZ = -130;

function updateHelicopter(dt, ts) {
  mainRotor.rotation.y += dt * 34;
  tailRotor.rotation.x += dt * 42;
  heliBeacon.visible = Math.floor(ts / 320) % 2 === 0;
  heliZ += 26 * dt;
  if (heliZ > 45) heliZ = -190;
  const hx = Math.sin(ts * 0.00075) * 14;
  const hy = 15.5 + Math.sin(ts * 0.0018) * 1.6;
  heliGroup.position.set(hx, hy, heliZ);
  heliGroup.rotation.y = Math.PI + Math.cos(ts * 0.00075) * 0.28;
  heliGroup.rotation.z = -Math.cos(ts * 0.00075) * 0.14;
  heliGroup.rotation.x = 0.12; // Slight forward pitch while flying!
  if (state === 'racing' && heliZ > -38 && heliZ < 16) playHeliChopper();
}

// Real 3D Exhaust & Tire Smoke Particle Pool!
const smokeParticles = [];
const smokeGeo = new THREE.SphereGeometry(0.42, 7, 7);
for (let i = 0; i < 42; i++) {
  const sm = new THREE.Mesh(smokeGeo, new THREE.MeshBasicMaterial({ color: 0xe2e8f0, transparent: true, opacity: 0 }));
  sm.visible = false;
  scene.add(sm);
  smokeParticles.push({ mesh: sm, life: 0, vx: 0, vy: 0, vz: 0 });
}
let smokeCursor = 0;
function spawnSmoke(x, y, z, isTurbo = false) {
  const sp = smokeParticles[smokeCursor];
  smokeCursor = (smokeCursor + 1) % smokeParticles.length;
  sp.mesh.visible = true;
  sp.mesh.position.set(x + (Math.random() - 0.5) * 0.4, y, z);
  sp.mesh.scale.setScalar(isTurbo ? 0.8 : 0.55);
  sp.mesh.material.color.setHex(isTurbo ? 0x7dd3fc : 0xd1d5db);
  sp.mesh.material.opacity = isTurbo ? 0.65 : 0.48;
  sp.life = 1.0;
  sp.vx = (Math.random() - 0.5) * 1.4;
  sp.vy = 1.1 + Math.random() * 1.2;
  sp.vz = 8 + Math.random() * 6;
}

// Scrolling road stripes, kerbs, realistic big trees, 5-10 story skyscrapers, railway sleepers & Turbo Pickups!
const roadProps = [];
const turboPickups = [];
const stripeMat = new THREE.MeshBasicMaterial({ color: 0xfacc15 });
const whiteMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
const kerbRed = new THREE.MeshLambertMaterial({ color: 0xef4444 });
const kerbWht = new THREE.MeshLambertMaterial({ color: 0xf8fafc });
const barkMat = new THREE.MeshLambertMaterial({ color: 0x5c3a21 });
const sleeperMat = new THREE.MeshLambertMaterial({ color: 0x44403c });

for (let i = 0; i < 48; i++) {
  const z = -i * 14;
  const g = new THREE.Group();
  g.position.z = z;

  // Checkered Start Line on chunk 0
  if (i === 0) {
    for (let cx = -11; cx <= 11; cx += 2) {
      const sq = new THREE.Mesh(new THREE.PlaneGeometry(2, 2.2), ((cx + 11) / 2) % 2 === 0 ? whiteMat : new THREE.MeshBasicMaterial({ color: 0x0f172a }));
      sq.rotation.x = -Math.PI / 2; sq.position.set(cx, 0.03, 0); g.add(sq);
    }
  }

  // Center double yellow lines + 4-lane dashes
  const l1 = new THREE.Mesh(new THREE.PlaneGeometry(0.26, 7), stripeMat); l1.rotation.x = -Math.PI/2; l1.position.set(-0.22, 0.02, 0);
  const l2 = new THREE.Mesh(new THREE.PlaneGeometry(0.26, 7), stripeMat); l2.rotation.x = -Math.PI/2; l2.position.set(0.22, 0.02, 0);
  const ld1 = new THREE.Mesh(new THREE.PlaneGeometry(0.2, 4.5), whiteMat); ld1.rotation.x = -Math.PI/2; ld1.position.set(-6, 0.02, 0);
  const ld2 = new THREE.Mesh(new THREE.PlaneGeometry(0.2, 4.5), whiteMat); ld2.rotation.x = -Math.PI/2; ld2.position.set(6, 0.02, 0);
  g.add(l1, l2, ld1, ld2);

  // Railway wooden sleepers + electric overhead catenary pole
  for (let s = 0; s < 4; s++) {
    const sl = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.14, 0.45), sleeperMat);
    sl.position.set(19.5, 0.25, -s * 3.5); g.add(sl);
  }
  if (i % 3 === 0) {
    const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.18, 8.2, 6), steelMat);
    pole.position.set(22.2, 4.1, 0); g.add(pole);
    const arm = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.14, 0.14), steelMat);
    arm.position.set(20.6, 7.6, 0); g.add(arm);
  }

  // Left & Right 3D Kerbs (wider 24m highway so 5+ cars fit side-by-side cleanly!)
  const km = i % 2 === 0 ? kerbRed : kerbWht;
  const kL = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.35, 14), km); kL.position.set(-12.4, 0.17, 0);
  const kR = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.35, 14), km); kR.position.set(12.4, 0.17, 0);
  g.add(kL, kR);

  // Realistic Tall Leafy Trees with Real Visible Leaf Clusters!
  if (i % 2 === 0) {
    const lMat = leafMats[i % leafMats.length];
    [-13.8, 15.2].forEach(side => {
      const h = 6.2 + (i % 3) * 1.4;
      const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.35, 0.62, h, 8), barkMat);
      trunk.position.set(side, h / 2, 0); g.add(trunk);
      // Crossed alpha-textured leafy bough planes so real leaves are clearly visible!
      for (let p = 0; p < 4; p++) {
        const plane = new THREE.Mesh(new THREE.PlaneGeometry(5.6, 5.6), lMat);
        plane.position.set(side, h + 1.8 + (p % 2) * 0.8, 0);
        plane.rotation.y = (p * Math.PI) / 4;
        g.add(plane);
      }
    });
  }

  // DENSE 5-Story to 12-Story Skyscrapers on EVERY chunk (Left City Skyline + Right Far Skyline!)
  {
    const isTenStory = (i % 2 === 0);
    const floorsH = isTenStory ? (30 + (i % 4) * 4) : (16 + (i % 3) * 3);
    const bw = isTenStory ? 11.5 : 9.5;
    const bm = bldgMats[i % bldgMats.length];
    const towerL = new THREE.Mesh(new THREE.BoxGeometry(bw, floorsH, 12.2), bm);
    towerL.position.set(-31 - (i % 2) * 3, floorsH / 2, 0);
    const rimL = new THREE.Mesh(new THREE.BoxGeometry(bw + 0.6, 0.8, 12.6), new THREE.MeshLambertMaterial({ color: 0x1e293b }));
    rimL.position.set(towerL.position.x, floorsH + 0.4, 0);
    g.add(towerL, rimL);
    if (isTenStory) {
      const ant = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.2, 6, 6), steelMat);
      ant.position.set(towerL.position.x, floorsH + 3.4, 0); g.add(ant);
    }
    // Second dense row of tall skyscrapers on far right behind railway!
    if (i % 2 === 1) {
      const hR = 22 + (i % 5) * 4;
      const towerR = new THREE.Mesh(new THREE.BoxGeometry(11, hR, 12), bldgMats[(i + 2) % bldgMats.length]);
      towerR.position.set(32 + (i % 3) * 3, hR / 2, 0); g.add(towerR);
    }
  }

  // Red Suspension Bridge Gantry every 18 chunks
  if (i % 18 === 6) {
    const bMat = new THREE.MeshLambertMaterial({ color: 0xdc2626 });
    const p1 = new THREE.Mesh(new THREE.BoxGeometry(1.1, 15, 1.1), bMat); p1.position.set(-13.2, 7.5, 0);
    const p2 = new THREE.Mesh(new THREE.BoxGeometry(1.1, 15, 1.1), bMat); p2.position.set(13.2, 7.5, 0);
    const bar = new THREE.Mesh(new THREE.BoxGeometry(27.5, 1.4, 1.1), bMat); bar.position.set(0, 14.2, 0);
    g.add(p1, p2, bar);
  }

  // Glowing 3D Cyan Speed-Boost Pickup (User's 3 Checkmarks!)
  if (i % 9 === 4) {
    const laneX = ((i % 3) - 1) * 5.2;
    const pMesh = new THREE.Mesh(
      new THREE.OctahedronGeometry(0.95, 0),
      new THREE.MeshPhongMaterial({ color: 0x38bdf8, emissive: 0x0284c7, shininess: 100 })
    );
    pMesh.position.set(laneX, 1.35, 0);
    g.add(pMesh);
    turboPickups.push({ group: g, mesh: pMesh, laneX, taken: false });
  }

  worldGroup.add(g);
  roadProps.push(g);
}

// ===== BUILD REAL 3D LOW-POLY RALLY CAR MESH =====
function create3DCar(bodyHex, accentHex, stripeHex) {
  const car = new THREE.Group();
  const bodyMat = new THREE.MeshPhongMaterial({ color: bodyHex, shininess: 85, flatShading: true });
  const accMat  = new THREE.MeshPhongMaterial({ color: accentHex, shininess: 60, flatShading: true });
  const strMat  = new THREE.MeshPhongMaterial({ color: stripeHex, shininess: 80 });
  const darkMat = new THREE.MeshLambertMaterial({ color: 0x1e293b });
  const glassMat= new THREE.MeshPhongMaterial({ color: 0x0f172a, shininess: 120 });

  // Lower chassis
  const base = new THREE.Mesh(new THREE.BoxGeometry(2.35, 0.65, 4.7), bodyMat);
  base.position.y = 0.62; car.add(base);
  car.userData.bodyMat = bodyMat; car.userData.accMat = accMat; car.userData.strMat = strMat;

  // Blue lower side skirts & rear bumper
  const skirt = new THREE.Mesh(new THREE.BoxGeometry(2.42, 0.34, 4.78), accMat);
  skirt.position.y = 0.38; car.add(skirt);

  // Racing Stripe
  const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.72, 4.72), strMat);
  stripe.position.y = 0.65; car.add(stripe);

  // Cabin
  const cabin = new THREE.Mesh(new THREE.BoxGeometry(1.86, 0.64, 2.2), glassMat);
  cabin.position.set(0, 1.18, -0.15); car.add(cabin);
  const roof = new THREE.Mesh(new THREE.BoxGeometry(1.78, 0.14, 1.85), bodyMat);
  roof.position.set(0, 1.52, -0.18); car.add(roof);

  // Rear Wing Spoiler
  const wing = new THREE.Mesh(new THREE.BoxGeometry(2.45, 0.14, 0.55), accMat);
  wing.position.set(0, 1.38, 2.08); car.add(wing);
  [-0.9, 0.9].forEach(sx => {
    const strut = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.55, 0.22), accMat);
    strut.position.set(sx, 1.1, 2.05); car.add(strut);
  });

  // Glowing Tail Lights + Twin Exhausts
  const tailMat = new THREE.MeshBasicMaterial({ color: 0xef4444 });
  [-0.78, 0.78].forEach(tx => {
    const tl = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.22, 0.1), tailMat);
    tl.position.set(tx, 0.68, 2.38); car.add(tl);
  });
  const flameMat = new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0 });
  const flames = [];
  [-0.3, 0.3].forEach(ex => {
    const pipe = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.14, 0.3, 8), darkMat);
    pipe.rotation.x = Math.PI / 2; pipe.position.set(ex, 0.32, 2.42); car.add(pipe);
    const fl = new THREE.Mesh(new THREE.ConeGeometry(0.18, 1.1, 6), flameMat);
    fl.rotation.x = Math.PI / 2; fl.position.set(ex, 0.32, 2.95); car.add(fl);
    flames.push(fl);
  });
  car.userData.flameMat = flameMat;

  // 4 Spinning 3D Wheels
  const wheels = [];
  const wheelGeo = new THREE.CylinderGeometry(0.42, 0.42, 0.38, 12);
  wheelGeo.rotateZ(Math.PI / 2);
  const rimGeo = new THREE.CylinderGeometry(0.24, 0.24, 0.4, 8);
  rimGeo.rotateZ(Math.PI / 2);
  [[-1.22, 1.45], [1.22, 1.45], [-1.22, -1.45], [1.22, -1.45]].forEach(([wx, wz]) => {
    const wg = new THREE.Group();
    wg.add(new THREE.Mesh(wheelGeo, darkMat), new THREE.Mesh(rimGeo, whiteMat));
    wg.position.set(wx, 0.42, wz);
    car.add(wg); wheels.push(wg);
  });
  car.userData.wheels = wheels;
  return car;
}

const playerCarMesh = create3DCar(CARS[0].body, CARS[0].accent, CARS[0].stripe);
scene.add(playerCarMesh);

// 11 3D Rival Cars
const rivalMeshes = RIVAL_DEFS.map(def => {
  const m = create3DCar(def.hex, 0x1e293b, 0xfacc15);
  scene.add(m);
  return m;
});

function applyTrackTheme(key) {
  const tr = TRACKS[key];
  scene.background = new THREE.Color(tr.sky);
  scene.fog = new THREE.Fog(tr.fog, 55, 290);
  groundMat.color.setHex(tr.ground);
  roadMat.color.setHex(tr.road);
  waterMat.color.setHex(tr.water);
  sunLight.intensity = tr.night ? 0.8 : 1.4;
}

// ===== GAME STATE & CONTROLS =====
const LAP_DIST = 1200; // meters per lap (3 laps = 3.6 km)
const PLAYER_COUNT_MODES = [2, 4, 5, 10];
let activePlayerCount = LIVE_PLAYERS.length >= 2 ? Math.min(10, LIVE_PLAYERS.length) : 5;
function defaultAvatar(name, bg) {
  const ch = ((name || 'P').charAt(0).toUpperCase()).replace(/[^A-Z0-9]/g, 'P');
  const col = bg || '#3b82f6';
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><circle cx="32" cy="32" r="32" fill="${col}"/><text x="32" y="43" font-size="30" font-weight="900" text-anchor="middle" fill="white" font-family="sans-serif">${ch}</text></svg>`;
  return 'data:image/svg+xml;base64,' + btoa(svg);
}
let currentTrackKey = '{{ $gameConfig->default_track ?? "red_highlands" }}';
let state = 'tap'; // tap | menu | champ | garage | loader | intro | countdown | racing | paused | finished
let lessMotion = false, matchCode = null;
let keys = { left: false, right: false, down: false };
let trainRelZ = -180;

function cyclePlayerCount() {
  beep(520, 720, 0.06);
  const idx = PLAYER_COUNT_MODES.indexOf(activePlayerCount);
  activePlayerCount = PLAYER_COUNT_MODES[(idx + 1) % PLAYER_COUNT_MODES.length];
  document.getElementById('pCountLbl').textContent = `👥 ${activePlayerCount} PLAYERS`;
}

let player = { z: 0, x: 0, speed: 185, lap: 1, turbos: 1, boostTime: 0, topSpeed: 0, turbosCollected: 0, lapTimes: [], lapStartMs: 0, prevRank: 12 };
let rivals = [];
let raceElapsedMs = 0, introTimer = null;

const trackMapPts = [];
{
  const raw = [[82,16],[84,56],[74,64],[52,62],[36,56],[22,58],[14,48],[20,38],[34,38],[38,24],[48,14],[66,18],[76,12],[82,16]];
  for (let s = 0; s < raw.length - 1; s++) {
    const [x1,y1] = raw[s], [x2,y2] = raw[s+1];
    for (let k = 0; k < 10; k++) trackMapPts.push([x1 + (x2-x1)*(k/10), y1 + (y2-y1)*(k/10)]);
  }
}

window.addEventListener('resize', () => {
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(window.innerWidth, window.innerHeight);
});

window.addEventListener('keydown', e => {
  if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = true;
  if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = true;
  if (e.code === 'ArrowDown' || e.code === 'KeyS') keys.down = true;
  if (e.code === 'KeyH') startHorn();
  if (e.code === 'Space' || e.code === 'ShiftLeft' || e.code === 'ShiftRight') triggerTurbo();
  if (e.code === 'Escape' && (state === 'racing' || state === 'paused')) togglePause();
});
window.addEventListener('keyup', e => {
  if (e.code === 'ArrowLeft' || e.code === 'KeyA') keys.left = false;
  if (e.code === 'ArrowRight' || e.code === 'KeyD') keys.right = false;
  if (e.code === 'ArrowDown' || e.code === 'KeyS') keys.down = false;
  if (e.code === 'KeyH') stopHorn();
});

function bindTouch(id, downFn, upFn) {
  const el = document.getElementById(id);
  el.addEventListener('pointerdown', e => { e.preventDefault(); downFn(); });
  el.addEventListener('pointerup', e => { e.preventDefault(); upFn(); });
  el.addEventListener('pointerleave', upFn);
  el.addEventListener('pointercancel', upFn);
}
bindTouch('btnLeft', () => keys.left = true, () => keys.left = false);
bindTouch('btnRight', () => keys.right = true, () => keys.right = false);
bindTouch('btnBrake', () => keys.down = true, () => keys.down = false);
bindTouch('btnHorn', startHorn, stopHorn);

function showOverlay(id) {
  ['screenTap','screenMenu','screenChamp','screenGarage','screenLoader','screenIntro'].forEach(s => {
    document.getElementById(s).classList.toggle('active', s === id);
  });
  document.getElementById('btnPauseTop').style.display = (id === null) ? 'flex' : 'none';
}
function goMainMenu() { ensureAudio(); beep(520, 740, 0.08); state = 'menu'; document.getElementById('hud').classList.remove('show'); showOverlay('screenMenu'); }
function openChampionship() { beep(520, 740, 0.08); state = 'champ'; showOverlay('screenChamp'); }
function selectCup(cup, key) { beep(560, 780, 0.07); currentTrackKey = key; applyTrackTheme(key); document.querySelectorAll('.cup-card').forEach(c => c.classList.toggle('selected', c.dataset.cup === cup)); }
function openGarage() { beep(520, 740, 0.08); state = 'garage'; renderGarageStats(); showOverlay('screenGarage'); }

function updateCarMeshColors() {
  const c = CARS[carIdx];
  playerCarMesh.userData.bodyMat.color.setHex(c.body);
  playerCarMesh.userData.accMat.color.setHex(c.accent);
  playerCarMesh.userData.strMat.color.setHex(c.stripe);
}
function cycleCar(d) { beep(480, 660, 0.06); carIdx = (carIdx + d + CARS.length) % CARS.length; updateCarMeshColors(); renderGarageStats(); }
function cyclePaint() {
  beep(600, 880, 0.07, 'sine');
  paintIdx = (paintIdx + 1) % PAINTS.length;
  CARS[carIdx].body = PAINTS[paintIdx].body; CARS[carIdx].accent = PAINTS[paintIdx].accent; CARS[carIdx].stripe = PAINTS[paintIdx].stripe;
  updateCarMeshColors();
}
function renderGarageStats() {
  const c = CARS[carIdx];
  document.getElementById('carNameLbl').textContent = c.name;
  document.getElementById('stSpd').style.width = c.spd + '%'; document.getElementById('stSpdV').textContent = c.spd;
  document.getElementById('stLch').style.width = c.lch + '%'; document.getElementById('stLchV').textContent = c.lch;
  document.getElementById('stHnd').style.width = c.hnd + '%'; document.getElementById('stHndV').textContent = c.hnd;
  document.getElementById('stTrb').style.width = c.trb + '%'; document.getElementById('stTrbV').textContent = c.trb;
}

function launchTrackSequence() {
  ensureAudio(); beep(440, 660, 0.1);
  closeAllModals(); applyTrackTheme(currentTrackKey);
  document.getElementById('hud').classList.remove('show');
  showOverlay('screenLoader'); state = 'loader';
  const fill = document.getElementById('loadFill'); fill.style.width = '18%';
  setTimeout(() => fill.style.width = '75%', 180);
  setTimeout(() => fill.style.width = '100%', 400);
  setTimeout(() => {
    initRaceEntities();
    const tr = TRACKS[currentTrackKey];
    document.getElementById('introCup').textContent = tr.cup;
    document.getElementById('introName').textContent = tr.name;
    document.getElementById('introMeta').textContent = `🏁 ${CFG_LAPS} laps   🚗 ${activePlayerCount} cars   ★ Easy`;
    document.querySelector('.pos-total').textContent = '/' + activePlayerCount;
    showOverlay('screenIntro'); state = 'intro';
    clearTimeout(introTimer); introTimer = setTimeout(skipIntro, 2000);
  }, 620);
}
function skipIntro() {
  if (state !== 'intro') return;
  clearTimeout(introTimer); showOverlay(null);
  document.getElementById('hud').classList.add('show');
  startCountdown();
}
function initRaceEntities() {
  const numRivals = Math.max(1, activePlayerCount - 1);
  // ALL cars start SIDE-BY-SIDE in ONE starting line at z = 0!
  const totalSlots = activePlayerCount;
  const maxSpan = Math.min(19, (totalSlots - 1) * 3.8);
  const slotX = idx => totalSlots === 1 ? 0 : -maxSpan / 2 + (idx / (totalSlots - 1)) * maxSpan;
  const mySlot = Math.floor(totalSlots / 2);

  player = { z: 0, x: slotX(mySlot), speed: 0, lap: 1, turbos: 1, boostTime: 0, topSpeed: 0, turbosCollected: 0, lapTimes: [], lapStartMs: 0, prevRank: activePlayerCount };
  rivals = [];
  let rSlot = 0;
  for (let i = 0; i < numRivals; i++) {
    if (rSlot === mySlot) rSlot++;
    const def = RIVAL_DEFS[i % RIVAL_DEFS.length];
    const lx = slotX(rSlot++);
    const liveName = LIVE_PLAYERS[i + 1]?.name || def.name;
    const liveAva  = LIVE_PLAYERS[i + 1]?.avatar || defaultAvatar(liveName, def.color);
    rivals.push({
      ...def, name: liveName, avatar: liveAva,
      z: 0, // Same starting line!
      x: lx, speed: 0, targetX: lx, laneTimer: 1.8 + i * 0.35
    });
  }
  rivalMeshes.forEach((m, idx) => {
    m.visible = idx < rivals.length;
    if (idx < rivals.length) m.position.set(rivals[idx].x, 0, 0);
  });
  trainRelZ = -190;
  raceElapsedMs = 0; updateTurboIcons();
}

async function startCountdown() {
  state = 'countdown';
  const banner = document.getElementById('centerBanner'), txt = document.getElementById('centerBannerTxt');
  const steps = [{ l: '3', v: 'Three' }, { l: '2', v: 'Two' }, { l: '1', v: 'One' }, { l: 'GO!', v: 'Go!' }];
  for (let i = 0; i < steps.length; i++) {
    if (state !== 'countdown') return;
    txt.textContent = steps[i].l; banner.classList.add('show');
    speakVoice(steps[i].v); beep(i === 3 ? 880 : 440, i === 3 ? 1100 : 440, 0.14);
    if (i === 3) {
      state = 'racing'; player.lapStartMs = performance.now();
      startMatchApi(); setTimeout(() => banner.classList.remove('show'), 750);
      return;
    }
    await new Promise(r => setTimeout(r, 760));
    banner.classList.remove('show');
    await new Promise(r => setTimeout(r, 90));
  }
}

async function startMatchApi() {
  const tr = TRACKS[currentTrackKey];
  try {
    const res = await fetch('/api/racing/matches', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ track_key: currentTrackKey, track_name: tr.name, laps: CFG_LAPS, player_name: PLAYER_NAME })
    });
    const j = await res.json(); if (j?.data?.match_code) matchCode = j.data.match_code;
  } catch (_) {}
}

function triggerTurbo() {
  if (state !== 'racing' || player.turbos <= 0 || player.boostTime > 0.2) return;
  player.turbos--; player.boostTime = 2.4;
  beep(280, 960, 0.26, 'sawtooth', 0.16); updateTurboIcons();
}
function updateTurboIcons() {
  for (let i = 1; i <= 3; i++) {
    const b = document.getElementById('bolt' + i);
    b.classList.toggle('on', i <= player.turbos);
    b.classList.toggle('active', player.boostTime > 0 && i === 1);
  }
  document.getElementById('speedFx').classList.toggle('boost', player.boostTime > 0);
}
function toggleMute() { soundOn = !soundOn; document.getElementById('btnMute').innerHTML = `<span>${soundOn ? '🔊' : '🔇'}</span>`; }
function togglePause() {
  if (state === 'racing') { state = 'paused'; document.getElementById('pauseModal').classList.add('open'); }
  else if (state === 'paused') { document.getElementById('pauseModal').classList.remove('open'); state = 'racing'; }
}
function openSettings() { if (state === 'racing') state = 'paused'; document.getElementById('settingsModal').classList.add('open'); }
function closeSettings() { document.getElementById('settingsModal').classList.remove('open'); if (state === 'paused' && !document.getElementById('pauseModal').classList.contains('open')) state = 'racing'; }
function setGfx(btn) { document.querySelectorAll('.seg-btn').forEach(b => b.classList.remove('active')); btn.classList.add('active'); }
function toggleLessMotion() { lessMotion = !lessMotion; document.getElementById('togMotion').classList.toggle('on', lessMotion); }
function toggleFullscreen() { const on = !document.fullscreenElement; if (on) document.documentElement.requestFullscreen?.().catch(()=>{}); else document.exitFullscreen?.().catch(()=>{}); document.getElementById('togFull').classList.toggle('on', on); }
function restartRace() { closeAllModals(); initRaceEntities(); startCountdown(); }
function quitToMenu() { closeAllModals(); document.getElementById('hud').classList.remove('show'); goMainMenu(); }
function closeAllModals() { ['pauseModal','settingsModal','finishModal','cupModal'].forEach(id => document.getElementById(id).classList.remove('open')); }

const miniCtx = document.getElementById('minimapCanvas').getContext('2d');
const rpmCtx = document.getElementById('rpmCanvas').getContext('2d');

function updateRace(dt) {
  raceElapsedMs += dt * 1000;
  if (player.boostTime > 0) {
    player.boostTime = Math.max(0, player.boostTime - dt);
    if (player.boostTime === 0) updateTurboIcons();
  }
  const carBonus = (CARS[carIdx].spd - 50) * 0.45;
  const maxSpd = player.boostTime > 0 ? (320 + carBonus) : (Math.abs(player.x) > 7.8 ? 145 : (268 + carBonus));
  if (keys.down) player.speed = Math.max(40, player.speed - 250 * dt);
  else player.speed += (maxSpd - player.speed) * Math.min(1, dt * (player.speed < maxSpd ? 1.5 : 2.8));
  if (player.speed > player.topSpeed) player.topSpeed = Math.round(player.speed);

  const steer = (keys.right ? 1 : 0) - (keys.left ? 1 : 0);
  player.x = Math.max(-10.4, Math.min(10.4, player.x + steer * dt * 13.5 * Math.min(1, player.speed / 150)));

  const prevLap = Math.floor(player.z / LAP_DIST) + 1;
  const dz = (player.speed / 3.6) * dt * 0.85;
  player.z += dz;
  const newLap = Math.floor(player.z / LAP_DIST) + 1;

  // Real 3D Exhaust & Tire Smoke when driving fast or boosting!
  if (player.speed > 120 && Math.random() < (player.boostTime > 0 ? 0.95 : 0.45)) {
    spawnSmoke(player.x - 0.55, 0.35, 2.5, player.boostTime > 0);
    spawnSmoke(player.x + 0.55, 0.35, 2.5, player.boostTime > 0);
  }
  smokeParticles.forEach(sp => {
    if (sp.life <= 0) return;
    sp.life -= dt * 1.9;
    if (sp.life <= 0) { sp.mesh.visible = false; return; }
    sp.mesh.position.x += sp.vx * dt;
    sp.mesh.position.y += sp.vy * dt;
    sp.mesh.position.z += sp.vz * dt;
    sp.mesh.scale.addScalar(dt * 1.8);
    sp.mesh.material.opacity = sp.life * 0.45;
  });

  // Moving 3D Express Train on Parallel Track + Train Horn when Passing!
  trainRelZ += (46 + (player.speed / 3.6) * 0.35) * dt;
  if (trainRelZ > 120) trainRelZ = -250;
  trainGroup.position.set(19.5, 0.2, trainRelZ);
  if (trainRelZ > -42 && trainRelZ < 24) {
    playTrainHorn();
    if (Math.random() < 0.3) spawnSmoke(19.5, 5.2, trainRelZ - 3.5, false);
  }

  // Moving Realistic Buses & Trucks on Adjacent Left Highway!
  trafficVehicles.forEach(tv => {
    tv.z += (tv.spd + (player.speed / 3.6) * 0.55) * dt;
    if (tv.z > 35) tv.z = -340 - Math.random() * 80;
    tv.mesh.position.set(tv.x, 0, tv.z);
  });

  // Wind-Blown Floating Leaves Drifting Across Highway!
  flyingLeaves.forEach(lf => {
    lf.mesh.position.x += lf.vx * dt;
    lf.mesh.position.y += lf.vy * dt;
    lf.mesh.position.z += (dz + 4 * dt);
    lf.mesh.rotation.x += lf.spin * dt;
    lf.mesh.rotation.y += lf.spin * 0.8 * dt;
    if (lf.mesh.position.y < 0.2 || lf.mesh.position.z > 14 || lf.mesh.position.x > 22) {
      lf.mesh.position.set(-18 + Math.random() * 34, 6 + Math.random() * 6, -15 - Math.random() * 120);
    }
  });

  // Scroll 3D road chunks smoothly & check glowing Turbo Pickups!
  const loopLen = 48 * 14;
  roadProps.forEach(g => {
    g.position.z += dz;
    if (g.position.z > 24) g.position.z -= loopLen;
  });
  turboPickups.forEach(pk => {
    pk.mesh.rotation.y += dt * 3.5;
    if (!pk.taken && Math.abs(pk.group.position.z) < 3.0 && Math.abs(player.x - pk.laneX) < 1.9) {
      pk.taken = true; pk.mesh.visible = false;
      player.turbosCollected++; player.turbos = Math.min(3, player.turbos + 1);
      player.boostTime = Math.max(player.boostTime, 2.0);
      player.speed = Math.min(332, player.speed + 50);
      beep(520, 1200, 0.18, 'sine', 0.18); updateTurboIcons();
      setTimeout(() => { pk.taken = false; pk.mesh.visible = true; }, 5000);
    }
  });

  // Update Active 3D Rivals + Auto-Proximity Horn when close!
  rivals.forEach((r, idx) => {
    const diff = player.z - r.z;
    const tSpd = r.baseSpd + (diff > 85 ? 20 : (diff < -110 ? -24 : 0));
    r.speed += (tSpd - r.speed) * Math.min(1, dt * 2.2);
    r.z += (r.speed / 3.6) * dt * 0.85;
    r.laneTimer -= dt;
    if (r.laneTimer <= 0) { r.laneTimer = 2 + Math.random() * 3; r.targetX = (Math.random() * 17 - 8.5); }
    r.x += (r.targetX - r.x) * Math.min(1, dt * 2.0);

    // Automatic Proximity Car Horn when close to another car!
    if (Math.abs(r.z - player.z) < 12 && Math.abs(r.x - player.x) < 3.6 && player.speed > 90) {
      playShortAutoHorn();
    }
    if (Math.abs(r.z - player.z) < 4.5 && Math.abs(r.x - player.x) < 2.2) {
      player.speed = Math.max(95, player.speed * 0.92);
      player.x += (player.x < r.x ? -0.9 : 0.9);
      beep(140, 90, 0.08, 'square', 0.1);
    }
    const rm = rivalMeshes[idx];
    const relZ = -(r.z - player.z);
    rm.visible = relZ < 20 && relZ > -260;
    rm.position.set(r.x, 0, relZ);
    rm.userData.wheels.forEach(w => w.rotation.x -= dt * 16);
  });

  if (newLap > prevLap) {
    player.lapTimes.push(performance.now() - player.lapStartMs);
    player.lapStartMs = performance.now();
    player.lap = Math.min(CFG_LAPS, newLap);
    if (newLap > CFG_LAPS) { onRaceFinish(); return; }
    beep(660, 990, 0.2);
  }
  updateHud();
}

function getSortedStandings() {
  const myAva = LIVE_PLAYERS[0]?.avatar || defaultAvatar(PLAYER_NAME, '#2563eb');
  return [{ name: PLAYER_NAME, avatar: myAva, color: '#f8fafc', z: player.z, isMe: true }, ...rivals.map(r => ({ ...r, isMe: false }))].sort((a, b) => b.z - a.z);
}

function updateHud() {
  const standings = getSortedStandings();
  const myIdx = standings.findIndex(x => x.isMe), rank = myIdx + 1;
  if (rank < player.prevRank && standings[myIdx + 1]) {
    const t = document.getElementById('overtakeToast');
    t.textContent = `+1 ${standings[myIdx + 1].name}`;
    t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 1100);
  }
  player.prevRank = rank;
  const dia = document.getElementById('posDiamond');
  dia.textContent = rank; dia.className = 'pos-diamond' + (rank === 1 ? ' gold' : (rank <= 3 ? ' cyan' : ''));
  document.getElementById('hudLap').textContent = `${player.lap}/${CFG_LAPS}`;
  document.getElementById('hudTime').textContent = fmtTime(raceElapsedMs);
  document.getElementById('hudDist').textContent = `${Math.max(0, (CFG_LAPS * LAP_DIST - player.z) / 1000).toFixed(2)} km`;

  const aheadEl = document.getElementById('rivalAhead'), behindEl = document.getElementById('rivalBehind');
  if (myIdx > 0) { const a = standings[myIdx-1]; aheadEl.style.display='flex'; aheadEl.innerHTML=`<span><i class="r-chip" style="background:${a.color};"></i>${myIdx} ${a.name}</span><span>${Math.max(0.1,(a.z-player.z)/35).toFixed(1)}</span>`; } else aheadEl.style.display='none';
  if (myIdx < standings.length - 1) { const b = standings[myIdx+1]; behindEl.style.display='flex'; behindEl.innerHTML=`<span><i class="r-chip" style="background:${b.color};"></i>${myIdx+2} ${b.name}</span><span>${Math.max(0.1,(player.z-b.z)/35).toFixed(1)}</span>`; } else behindEl.style.display='none';

  // Live Streaming Players Avatar Strip (shows all active players with profile pictures!)
  const roster = document.getElementById('liveRoster');
  roster.innerHTML = standings.slice(0, 10).map((c, idx) =>
    `<div class="lr-item ${c.isMe ? 'me' : ''}">
      <span class="lr-rank">#${idx + 1}</span>
      <img class="lr-ava" src="${c.avatar}" alt="">
      <span class="lr-name">${c.name}</span>
    </div>`
  ).join('');

  const spd = Math.round(player.speed);
  document.getElementById('hudSpeed').textContent = spd;
  document.getElementById('hudGear').textContent = spd < 55 ? 1 : (spd < 105 ? 2 : (spd < 155 ? 3 : (spd < 200 ? 4 : (spd < 245 ? 5 : 6))));

  // RPM Ring
  rpmCtx.clearRect(0, 0, 108, 108);
  const st = Math.PI * 0.75, en = Math.PI * 2.25;
  rpmCtx.lineWidth = 7; rpmCtx.strokeStyle = 'rgba(255,255,255,0.12)';
  rpmCtx.beginPath(); rpmCtx.arc(54, 54, 46, st, en); rpmCtx.stroke();
  const gr = rpmCtx.createLinearGradient(0, 100, 108, 0);
  gr.addColorStop(0, '#2dd4bf'); gr.addColorStop(0.65, '#facc15'); gr.addColorStop(1, '#ef4444');
  rpmCtx.strokeStyle = gr; rpmCtx.beginPath(); rpmCtx.arc(54, 54, 46, st, st + (en - st) * Math.min(1, spd / 320)); rpmCtx.stroke();

  // Live Minimap
  miniCtx.clearRect(0, 0, 110, 76);
  miniCtx.strokeStyle = '#fff'; miniCtx.lineWidth = 3; miniCtx.lineJoin = 'round';
  miniCtx.beginPath(); trackMapPts.forEach(([x, y], i) => i ? miniCtx.lineTo(x, y) : miniCtx.moveTo(x, y)); miniCtx.closePath(); miniCtx.stroke();
  standings.forEach(car => {
    const frac = ((car.z % LAP_DIST) + LAP_DIST) % LAP_DIST / LAP_DIST;
    const pt = trackMapPts[Math.floor(frac * trackMapPts.length) % trackMapPts.length];
    if (car.isMe) { miniCtx.fillStyle = '#facc15'; miniCtx.strokeStyle = '#131c4e'; miniCtx.lineWidth = 1.5; miniCtx.beginPath(); miniCtx.arc(pt[0], pt[1], 5, 0, Math.PI*2); miniCtx.fill(); miniCtx.stroke(); }
    else { miniCtx.fillStyle = car.color; miniCtx.beginPath(); miniCtx.arc(pt[0], pt[1], 2.5, 0, Math.PI*2); miniCtx.fill(); }
  });
}

function fmtTime(ms) { const s = ms / 1000; return `${Math.floor(s/60)}:${(s%60).toFixed(1).padStart(4,'0')}`; }
function ordinal(n) { return n === 1 ? '1ST' : (n === 2 ? '2ND' : (n === 3 ? '3RD' : n + 'TH')); }

function onRaceFinish() {
  state = 'finished';
  const standings = getSortedStandings(), myRank = standings.findIndex(x => x.isMe) + 1;
  const banner = document.getElementById('centerBanner');
  document.getElementById('centerBannerTxt').textContent = myRank === 1 ? 'You win!' : `${ordinal(myRank)} Place!`;
  banner.classList.add('show');
  speakVoice(myRank === 1 ? 'You win!' : `Finished ${ordinal(myRank)} place!`);
  beep(523, 1046, 0.35);

  standings.forEach((c, idx) => { if (cupStandings[c.name]) { cupStandings[c.name].pts += CUP_PTS[idx] || 0; cupStandings[c.name].lastAdd = CUP_PTS[idx] || 0; } });
  if (matchCode) {
    fetch(`/api/racing/matches/${matchCode}/finish`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ finish_position: myRank, race_time_ms: Math.round(raceElapsedMs), best_lap_ms: Math.round(raceElapsedMs / CFG_LAPS), top_speed_kmh: player.topSpeed, turbos_collected: player.turbosCollected, cup_points: CUP_PTS[myRank - 1] || 0 })
    }).catch(() => {});
  }
  setTimeout(() => {
    banner.classList.remove('show');
    document.getElementById('finRibbon').textContent = myRank === 1 ? 'YOU WIN!' : `${ordinal(myRank)} PLACE!`;
    document.getElementById('finPoster').src = TRACKS[currentTrackKey].poster;
    document.getElementById('finMargin').textContent = `Position #${myRank} of 12 • Top Speed ${player.topSpeed} km/h`;
    const lapsEl = document.getElementById('finLaps'); lapsEl.innerHTML = '';
    for (let i = 0; i < CFG_LAPS; i++) lapsEl.innerHTML += `<div class="lap-box"><small>Lap ${i+1}</small><b>${fmtTime(player.lapTimes[i] || (raceElapsedMs / CFG_LAPS))}</b></div>`;
    const ranksEl = document.getElementById('finRanks'); ranksEl.innerHTML = '';
    standings.slice(0, 6).forEach((c, idx) => {
      ranksEl.innerHTML += `<div class="rank-item ${c.isMe ? 'me' : ''}"><span><b>${idx+1}</b> &nbsp;<i class="r-chip" style="background:${c.color};"></i>${c.name}${c.star ? ' ★' : ''}</span><span>${idx === 0 ? fmtTime(raceElapsedMs) : '+' + (0.13 + idx*0.14).toFixed(2)}</span></div>`;
    });
    document.getElementById('finishModal').classList.add('open');
  }, 1500);
}
function openCupStandings() {
  document.getElementById('finishModal').classList.remove('open');
  const sorted = Object.values(cupStandings).sort((a, b) => b.pts - a.pts), maxP = Math.max(15, sorted[0].pts);
  const list = document.getElementById('cupList'); list.innerHTML = '';
  sorted.slice(0, 6).forEach((c, idx) => {
    list.innerHTML += `<div class="rank-item ${c.isMe ? 'me' : ''}"><span style="min-width:105px;"><b>${idx+1}</b> &nbsp;<i class="r-chip" style="background:${c.color};"></i>${c.name}</span><div class="cup-bar-bg"><div class="cup-bar-fill" style="width:${Math.round((c.pts/maxP)*100)}%;"></div></div><span>+${c.lastAdd} &nbsp; <b>${c.pts}</b></span></div>`;
  });
  document.getElementById('nextRaceLbl').textContent = `NEXT RACE • ${TRACKS[currentTrackKey].nextLabel} >`;
  document.getElementById('cupModal').classList.add('open');
}
function playNextCupRace() { currentTrackKey = TRACKS[currentTrackKey].next; launchTrackSequence(); }

// ===== 60FPS THREE.JS RENDER LOOP =====
applyTrackTheme(currentTrackKey);
let lastTs = performance.now();
function animate(ts) {
  requestAnimationFrame(animate);
  const dt = Math.max(0, Math.min(0.05, (ts - lastTs) / 1000));
  lastTs = ts;

  if (state === 'racing') {
    updateRace(dt);
    const steer = (keys.right ? 1 : 0) - (keys.left ? 1 : 0);
    playerCarMesh.position.set(player.x, 0, 0);
    playerCarMesh.rotation.y = -steer * 0.14;
    playerCarMesh.rotation.z = -steer * 0.06;
    playerCarMesh.userData.wheels.forEach(w => w.rotation.x -= dt * (player.speed * 0.12));
    playerCarMesh.userData.flameMat.opacity = player.boostTime > 0 ? (0.7 + Math.sin(ts * 0.05) * 0.3) : 0;

    // Dynamic chase camera + Portrait Mobile FOV & Distance Adjustment!
    const isPortrait = window.innerWidth < window.innerHeight;
    const baseFov = isPortrait ? 72 : 60;
    const targetFov = player.boostTime > 0 ? (baseFov + 14) : (baseFov + (player.speed / 280) * 7);
    camera.fov += (targetFov - camera.fov) * Math.min(1, dt * 6);
    camera.updateProjectionMatrix();
    const camZ = isPortrait ? 11.4 : 8.2;
    const camY = isPortrait ? 4.6 : 3.6;
    camera.position.lerp(new THREE.Vector3(player.x * 0.72, camY, camZ), Math.min(1, dt * 8));
    camera.lookAt(player.x * 0.45, 1.3, -18);
  } else if (state === 'garage') {
    // 3D Orbiting Garage Showcase Camera!
    rivalMeshes.forEach(m => m.visible = false);
    playerCarMesh.position.set(0, 0, 0);
    playerCarMesh.rotation.set(0, ts * 0.00055, 0);
    playerCarMesh.userData.flameMat.opacity = 0;
    camera.fov = 48; camera.updateProjectionMatrix();
    camera.position.set(0, 2.7, 7.6);
    camera.lookAt(0, 0.9, 0);
  } else {
    // Live Auto-Driving 3D Motion Demo behind Tap-to-Start, Main Menu, Intro!
    rivalMeshes.forEach((m, idx) => m.visible = idx < rivals.length && (state === 'countdown' || state === 'paused' || state === 'finished'));
    if (state === 'tap' || state === 'menu' || state === 'intro') {
      const dz = 46 * dt;
      roadProps.forEach(g => { g.position.z += dz; if (g.position.z > 24) g.position.z -= 48 * 14; });
      trainRelZ += 52 * dt; if (trainRelZ > 120) trainRelZ = -250;
      trainGroup.position.set(19.5, 0.2, trainRelZ);
      trafficVehicles.forEach(tv => { tv.z += (tv.spd + 16) * dt; if (tv.z > 35) tv.z = -340; tv.mesh.position.set(tv.x, 0, tv.z); });
      flyingLeaves.forEach(lf => {
        lf.mesh.position.x += lf.vx * dt; lf.mesh.position.y += lf.vy * dt; lf.mesh.position.z += 20 * dt;
        lf.mesh.rotation.x += lf.spin * dt; lf.mesh.rotation.y += lf.spin * 0.7 * dt;
        if (lf.mesh.position.y < 0.2 || lf.mesh.position.z > 14) lf.mesh.position.set(-18 + Math.random() * 34, 6 + Math.random() * 6, -15 - Math.random() * 120);
      });
      playerCarMesh.userData.wheels.forEach(w => w.rotation.x -= dt * 18);
    }
    const demoX = state === 'countdown' ? player.x : (state === 'menu' ? 2.4 : Math.sin(ts * 0.0009) * 1.4);
    playerCarMesh.position.set(demoX, 0, 0);
    playerCarMesh.rotation.set(0, state === 'menu' ? -0.35 : (state === 'countdown' ? 0 : -Math.cos(ts * 0.0009) * 0.08), 0);
    camera.fov = 58; camera.updateProjectionMatrix();
    camera.position.set(state === 'menu' ? 0.8 : demoX * 0.65, 3.4, 8.2);
    camera.lookAt(demoX, 1.1, -14);
  }

  updateHelicopter(dt, ts);
  renderer.render(scene, camera);
}
requestAnimationFrame(animate);
</script>
</body>
</html>
