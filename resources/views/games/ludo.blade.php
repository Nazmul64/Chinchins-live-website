<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Ludo Classic — Chinchins Live</title>
<style>
  :root {
    --red: #e52629;
    --red-dark: #a61417;
    --green: #008c45;
    --green-dark: #005c2c;
    --yellow: #f6b90e;
    --yellow-dark: #b88300;
    --blue: #1864d8;
    --blue-dark: #0c3e8f;
    --cream-card: #fffaf0;
    --navy: #162b4d;
    --navy-dark: #10203a;
    --gold: #f8c636;
  }

  * {
    box-sizing: border-box;
    user-select: none;
    -webkit-tap-highlight-color: transparent;
  }

  html, body {
    margin: 0;
    padding: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    font-family: 'Segoe UI', system-ui, -apple-system, Roboto, sans-serif;
    color: #fff;
    background: #3d1f0b url('/games/ludo/assets/oak.webp') center center / cover no-repeat;
  }

  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background: radial-gradient(ellipse at center, rgba(0,0,0,0) 44%, rgba(0,0,0,0.44) 100%);
    pointer-events: none;
    z-index: 0;
  }

  /* ── TITLE / HOME SCREEN (Exact Screenshot 8!) ─────────── */
  .title-screen {
    position: fixed;
    inset: 0;
    z-index: 80;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 36px 7vw;
    gap: 32px;
    background: #3d1f0b url('/games/ludo/assets/portrait.webp') center center / cover no-repeat;
    transition: opacity 0.3s ease, visibility 0.3s ease;
  }
  .title-screen::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at center, rgba(0,0,0,0.05) 35%, rgba(0,0,0,0.48) 100%);
    pointer-events: none;
  }
  .title-screen.hidden {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
  }

  .title-top-bar {
    position: absolute;
    top: 14px;
    right: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 5;
  }

  .title-left {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: min(360px, 44vw);
    gap: 14px;
  }

  .ludo-logo-wrap {
    text-align: center;
    margin-bottom: 8px;
  }
  .ludo-logo-letters {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2px;
    font-size: clamp(54px, 7vw, 82px);
    font-weight: 900;
    line-height: 0.95;
    letter-spacing: -2px;
    filter: drop-shadow(0 8px 12px rgba(0,0,0,0.65));
  }
  .ludo-logo-letters span {
    display: inline-block;
    -webkit-text-stroke: 3px #fff7df;
    paint-order: stroke fill;
    text-shadow: 0 5px 0 rgba(40, 18, 4, 0.78);
  }
  .ludo-logo-letters .l-r { color: #e52629; transform: rotate(-6deg); }
  .ludo-logo-letters .l-u { color: #1864d8; transform: rotate(2deg) translateY(-3px); }
  .ludo-logo-letters .l-d { color: #f6b90e; transform: rotate(-2deg) translateY(-3px); }
  .ludo-logo-letters .l-o { color: #008c45; transform: rotate(6deg); }

  .ludo-logo-sub {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 4px;
    font-size: 16px;
    font-weight: 900;
    letter-spacing: 5px;
    color: #fff6db;
    text-shadow: 0 3px 6px rgba(0,0,0,0.8);
  }
  .ludo-logo-sub::before,
  .ludo-logo-sub::after {
    content: '';
    width: 34px;
    height: 2px;
    background: linear-gradient(90deg, transparent, #ffd97a, transparent);
  }

  .title-btn-gold {
    width: 100%;
    padding: 16px 24px;
    border: none;
    border-radius: 16px;
    background: linear-gradient(180deg, #ffe26a 0%, #f8c636 60%, #e5a912 100%);
    color: #162238;
    font-size: 21px;
    font-weight: 900;
    letter-spacing: 0.6px;
    cursor: pointer;
    box-shadow: 0 5px 0 #a97305, 0 12px 24px rgba(0,0,0,0.48), inset 0 2px 1px rgba(255,255,255,0.65);
    transition: transform 0.1s ease, filter 0.14s ease;
  }
  .title-btn-gold:hover { filter: brightness(1.06); }
  .title-btn-gold:active { transform: translateY(3px); }

  .title-btn-navy {
    width: 100%;
    padding: 14px 24px;
    border: 1.5px solid rgba(154, 184, 232, 0.35);
    border-radius: 16px;
    background: linear-gradient(180deg, #223b66 0%, #162847 100%);
    color: #fff;
    font-size: 17px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 4px 0 #0c172b, 0 10px 20px rgba(0,0,0,0.45);
    transition: transform 0.1s ease, filter 0.14s ease;
  }
  .title-btn-navy:hover { filter: brightness(1.1); }
  .title-btn-navy:active { transform: translateY(2px); }

  .title-sub-row {
    width: 100%;
    display: flex;
    gap: 12px;
  }
  .title-btn-cream {
    flex: 1;
    padding: 12px 16px;
    border: 1.5px solid #e6d7b8;
    border-radius: 999px;
    background: linear-gradient(180deg, #fffdf6 0%, #f4ebd4 100%);
    color: #162b4d;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 4px 0 #b8a378, 0 8px 16px rgba(0,0,0,0.35);
    transition: transform 0.1s ease;
  }
  .title-btn-cream:active { transform: translateY(2px); }

  .title-right {
    position: relative;
    z-index: 2;
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    perspective: 1000px;
  }
  .title-preview-board {
    width: min(56vh, 42vw, 450px);
    height: min(56vh, 42vw, 450px);
    padding: 12px;
    border-radius: 12px;
    background: linear-gradient(145deg, #c28748, #6d3d16);
    border: 2px solid #4e280d;
    box-shadow: 0 28px 55px rgba(0,0,0,0.68);
    transform: rotateX(18deg) rotateZ(11deg);
    position: relative;
  }
  .title-preview-board .preview-die {
    position: absolute;
    left: 50%;
    top: 46%;
    width: 72px;
    height: 72px;
    transform: translate(-50%, -50%) rotate(-12deg);
    filter: drop-shadow(0 12px 14px rgba(0,0,0,0.55));
    pointer-events: none;
  }

  /* ── MAIN GAME SHELL ───────────────────────────────────── */
  .game-shell {
    position: relative;
    z-index: 1;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
  }

  .top-hud {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 18px 4px;
    flex-shrink: 0;
    z-index: 25;
  }

  .hud-group { display: flex; align-items: center; gap: 10px; }

  .hud-icon-btn {
    width: 44px;
    height: 44px;
    border: none;
    padding: 0;
    background: transparent;
    cursor: pointer;
    border-radius: 50%;
    transition: transform 0.16s ease;
    position: relative;
  }
  .hud-icon-btn img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: contain;
    filter: drop-shadow(0 3px 5px rgba(0,0,0,0.48));
  }
  .hud-icon-btn:hover { transform: scale(1.09); }
  .hud-icon-btn:active { transform: scale(0.92); }
  .hud-icon-btn.spin-click img { animation: btnRotate90 0.35s ease; }
  @keyframes btnRotate90 { from { transform: rotate(0deg); } to { transform: rotate(90deg); } }
  .hud-icon-btn.muted::after {
    content: '';
    position: absolute;
    left: 6px; right: 6px; top: 50%;
    height: 4px;
    background: #ff3b3b;
    border: 1px solid #fff;
    border-radius: 3px;
    transform: rotate(-40deg);
  }

  .turn-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 7px 26px;
    border-radius: 999px;
    background: linear-gradient(180deg, #1d3153 0%, #121f36 100%);
    border: 1.5px solid rgba(154, 184, 232, 0.36);
    box-shadow: 0 6px 18px rgba(0,0,0,0.48), inset 0 1px 0 rgba(255,255,255,0.14);
    font-size: 18px;
    font-weight: 800;
    color: #fff;
    min-width: 190px;
    justify-content: center;
  }
  .turn-pill .turn-avatar {
    width: 28px; height: 28px; border-radius: 50%;
    object-fit: cover; border: 2px solid #ffd54f; display: none;
  }
  .turn-pill .turn-pin {
    width: 24px; height: 28px; object-fit: contain;
    filter: drop-shadow(0 2px 3px rgba(0,0,0,0.4));
  }

  /* ── MAIN ARENA ────────────────────────────────────────── */
  .arena {
    flex: 1;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 34px 16px;
    gap: 22px;
  }

  .score-panel {
    width: 205px;
    background: linear-gradient(180deg, rgba(22, 36, 62, 0.94) 0%, rgba(14, 24, 44, 0.96) 100%);
    border: 1.5px solid rgba(130, 165, 220, 0.32);
    border-radius: 18px;
    padding: 10px;
    box-shadow: 0 14px 32px rgba(0,0,0,0.48), inset 0 1px 0 rgba(255,255,255,0.08);
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex-shrink: 0;
  }

  .player-row {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 12px;
    border-radius: 12px;
    transition: all 0.22s ease;
    border: 1.5px solid transparent;
  }
  .player-row.active {
    background: linear-gradient(180deg, #fff6da 0%, #fce8b2 100%);
    border-color: #f3c654;
    box-shadow: 0 4px 14px rgba(247, 201, 72, 0.35);
    color: #162238;
  }
  .player-row.disabled { opacity: 0.3; }

  .p-visual {
    position: relative;
    width: 34px; height: 36px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  }
  .p-visual .p-pin { width: 30px; height: 36px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.35)); }
  .p-visual .p-avatar {
    width: 34px; height: 34px; border-radius: 50%; object-fit: cover;
    border: 2.5px solid var(--p-color, #fff); box-shadow: 0 2px 6px rgba(0,0,0,0.4); display: none;
  }
  .p-visual .p-mini-pin {
    position: absolute; right: -4px; bottom: -3px; width: 15px; height: 18px;
    object-fit: contain; display: none; filter: drop-shadow(0 1px 2px rgba(0,0,0,0.65));
  }
  .p-visual.has-avatar .p-pin { display: none; }
  .p-visual.has-avatar .p-avatar, .p-visual.has-avatar .p-mini-pin { display: block; }

  .player-meta { display: flex; flex-direction: column; min-width: 0; flex: 1; }
  .player-name { font-size: 15.5px; font-weight: 800; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .player-progress { display: flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 700; opacity: 0.85; margin-top: 2px; }
  .player-progress img { width: 15px; height: 15px; object-fit: contain; }

  /* ── CENTER WOODEN LUDO BOARD ──────────────────────────── */
  .board-stage {
    flex: 1; display: flex; align-items: center; justify-content: center;
    min-width: 0; min-height: 0; height: 100%; perspective: 1100px;
  }
  .board-frame {
    position: relative;
    width: min(79vh, 56vw, 660px);
    height: min(79vh, 56vw, 660px);
    padding: 15px; border-radius: 10px;
    background: linear-gradient(145deg, #c28748 0%, #8e5624 38%, #6d3d16 70%, #9b6029 100%);
    box-shadow: 0 22px 48px rgba(0,0,0,0.65), 0 4px 10px rgba(0,0,0,0.45), inset 0 2px 2px rgba(255,224,175,0.45), inset 0 -3px 5px rgba(45,20,5,0.65);
    border: 2px solid #4e280d;
  }
  .rivet {
    position: absolute; width: 8px; height: 8px; border-radius: 50%;
    background: radial-gradient(circle at 35% 35%, #ffe6a3, #c98e2c 65%, #6e450a);
    box-shadow: 0 1px 2px rgba(0,0,0,0.55); z-index: 5;
  }
  .rivet.tl { top: 5px; left: 5px; } .rivet.tr { top: 5px; right: 5px; }
  .rivet.bl { bottom: 5px; left: 5px; } .rivet.br { bottom: 5px; right: 5px; }

  .board-inner-trim {
    position: relative; width: 100%; height: 100%; padding: 4px;
    background: linear-gradient(135deg, #f3d284, #c5953c, #f3d284);
    border-radius: 4px; box-shadow: inset 0 0 0 1.5px #4e2b10;
  }
  .ludo-board {
    position: relative; width: 100%; height: 100%;
    background: #fff8e2; border: 1.5px solid #4e2b10; overflow: hidden;
  }
  .board-rotator {
    position: absolute; inset: 0; width: 100%; height: 100%;
    transition: transform 0.45s cubic-bezier(.34, 1.2, .64, 1);
    transform: rotate(0deg);
  }
  .board-svg { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
  .token-layer { position: absolute; inset: 0; z-index: 10; pointer-events: none; }

  .token-wrap {
    position: absolute; width: 6.6667%; height: 6.6667%;
    transform: translate(-50%, -50%);
    transition: left 0.16s cubic-bezier(.34,1.35,.64,1), top 0.16s cubic-bezier(.34,1.35,.64,1);
    pointer-events: auto; display: flex; align-items: center; justify-content: center; cursor: default;
  }
  .token-upright {
    position: relative; width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    transition: transform 0.45s cubic-bezier(.34, 1.2, .64, 1);
    transform: rotate(calc(var(--board-rot, 0deg) * -1));
  }
  .token-wrap.hopping .token-upright {
    transform: rotate(calc(var(--board-rot, 0deg) * -1)) translateY(-28%) scale(1.18);
  }
  .token-wrap.hopping { z-index: 45 !important; }
  .token-wrap.movable { cursor: pointer; z-index: 40 !important; }

  .token-ring {
    position: absolute; width: 118%; height: 118%; border-radius: 50%;
    border: 3.5px solid #ffe047; box-shadow: 0 0 14px #ffd000, inset 0 0 8px rgba(255,224,71,0.55);
    display: none; pointer-events: none;
  }
  .token-wrap.movable .token-ring { display: block; animation: pulseRing 0.85s infinite ease-in-out; }
  .token-wrap.in-base.movable .token-ring { width: 162%; height: 162%; }
  @keyframes pulseRing { 0%, 100% { transform: scale(0.94); opacity: 1; } 50% { transform: scale(1.14); opacity: 0.55; } }

  .token-shadow {
    position: absolute; bottom: 2%; width: 92%; height: 44%;
    background: radial-gradient(ellipse at center, rgba(0,0,0,0.48) 0%, rgba(0,0,0,0) 72%);
    pointer-events: none;
  }
  .token-img {
    position: relative; width: 98%; height: 124%; object-fit: contain;
    transform: translateY(-12%); transition: transform 0.14s ease;
    filter: drop-shadow(0 3px 3px rgba(0,0,0,0.45)); pointer-events: none;
  }
  .token-wrap.movable:hover .token-img { transform: translateY(-20%) scale(1.12); }
  .token-wrap.in-base .token-img { width: 140%; height: 168%; transform: translateY(-14%); }
  .token-wrap.in-home .token-img { width: 78%; height: 95%; opacity: 0.94; }
  .token-wrap.stacked .token-img { width: 82%; height: 104%; }

  .choice-num-badge {
    position: absolute; top: -66%; left: 50%; transform: translateX(-50%);
    width: 22px; height: 22px; border-radius: 50%;
    background: #ffffff; color: #111827; border: 2px solid #1e293b;
    font-size: 12px; font-weight: 900; display: none;
    align-items: center; justify-content: center;
    box-shadow: 0 3px 8px rgba(0,0,0,0.45); z-index: 60; pointer-events: none;
  }
  .token-wrap.in-base .choice-num-badge { top: -85%; }
  .token-wrap.has-choice-num .choice-num-badge { display: flex; }

  .stack-badge {
    position: absolute; top: -28%; right: -30%; min-width: 20px; height: 18px;
    padding: 0 4px; border-radius: 999px; background: #0f172a; color: #fff;
    border: 1.5px solid #fff; font-size: 10px; font-weight: 900; display: none;
    align-items: center; justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.55); z-index: 50; pointer-events: none;
  }
  .token-wrap.show-stack-badge .stack-badge { display: flex; }

  /* ── 3D BOARD DICE ─────────────────────────────────────── */
  .board-dice-layer {
    position: absolute; inset: 0; z-index: 55; pointer-events: none;
    display: flex; align-items: center; justify-content: center;
    opacity: 0; transition: opacity 0.18s ease;
  }
  .board-dice-layer.active { opacity: 1; }
  .board-dice-shadow {
    position: absolute; width: 78px; height: 26px; border-radius: 50%;
    background: radial-gradient(ellipse at center, rgba(0,0,0,0.55) 0%, rgba(0,0,0,0) 72%);
    transform: translateY(38px); transition: transform 0.18s ease;
  }
  .cube-scene { width: 74px; height: 74px; perspective: 420px; }
  .cube-3d {
    width: 100%; height: 100%; position: relative; transform-style: preserve-3d;
    transition: transform 0.24s cubic-bezier(.22, 1.25, .36, 1);
  }
  .cube-3d.tumbling { transition: transform 0.08s linear; }
  .cube-face {
    position: absolute; width: 74px; height: 74px; border-radius: 14px;
    overflow: hidden; backface-visibility: hidden;
    box-shadow: inset 0 0 8px rgba(0,0,0,0.16); background: #fdf6e3;
  }
  .cube-face img, .cube-face svg { width: 100%; height: 100%; display: block; }
  .face-1 { transform: rotateY(0deg) translateZ(37px); }
  .face-2 { transform: rotateY(90deg) translateZ(37px); }
  .face-3 { transform: rotateX(90deg) translateZ(37px); }
  .face-4 { transform: rotateX(-90deg) translateZ(37px); }
  .face-5 { transform: rotateY(-90deg) translateZ(37px); }
  .face-6 { transform: rotateY(180deg) translateZ(37px); }

  .board-toast {
    position: absolute; left: 50%; bottom: 16px;
    transform: translateX(-50%) translateY(10px) scale(0.92);
    background: linear-gradient(135deg, rgba(24,41,72,0.96), rgba(13,23,42,0.96));
    border: 1.5px solid #ffd54f; color: #fff; font-weight: 800; font-size: 14px;
    padding: 8px 18px; border-radius: 999px; box-shadow: 0 10px 26px rgba(0,0,0,0.6);
    opacity: 0; pointer-events: none; z-index: 65; transition: all 0.22s ease; white-space: nowrap;
  }
  .board-toast.show { opacity: 1; transform: translateX(-50%) translateY(0) scale(1); }

  /* ── RIGHT DICE & CHOICE PANEL ─────────────────────────── */
  .dice-panel {
    width: 265px; display: flex; flex-direction: column;
    align-items: center; justify-content: center; min-height: 240px; flex-shrink: 0;
  }
  .right-state {
    width: 100%; display: none; flex-direction: column;
    align-items: center; justify-content: center; gap: 14px;
  }
  .right-state.visible { display: flex; animation: fadeInState 0.2s ease; }
  @keyframes fadeInState { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

  .dice-tray-btn { position: relative; width: 158px; height: 158px; cursor: pointer; transition: transform 0.16s ease; }
  .dice-tray-btn:hover { transform: scale(1.05); }
  .dice-tray-btn:active { transform: scale(0.95); }
  .dice-tray-btn img { width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 12px 22px rgba(0,0,0,0.55)); }

  .roll-btn {
    width: 220px; max-width: 100%; padding: 15px 24px; border: none; border-radius: 16px;
    background: linear-gradient(180deg, #ffe26a 0%, #f8c636 60%, #e5a912 100%);
    color: #18181b; font-size: 20px; font-weight: 900; letter-spacing: 0.6px; cursor: pointer;
    box-shadow: 0 6px 0 #a97305, 0 12px 24px rgba(0,0,0,0.45), inset 0 2px 1px rgba(255,255,255,0.65);
    transition: transform 0.1s ease, box-shadow 0.1s ease, filter 0.15s ease;
  }
  .roll-btn:hover:not(:disabled) { filter: brightness(1.06); }
  .roll-btn:active:not(:disabled) { transform: translateY(4px); box-shadow: 0 2px 0 #a97305, 0 5px 12px rgba(0,0,0,0.4); }
  .roll-btn:disabled { opacity: 0.55; cursor: not-allowed; }

  .dice-hint {
    font-size: 14.5px; font-weight: 700; color: rgba(255,248,232,0.94);
    text-align: center; text-shadow: 0 2px 5px rgba(0,0,0,0.7); min-height: 20px;
  }

  .result-die-box {
    width: 82px; height: 82px; border-radius: 18px;
    filter: drop-shadow(0 10px 18px rgba(0,0,0,0.55)); transform: rotate(-5deg);
    animation: popIn 0.24s cubic-bezier(.34,1.56,.64,1);
  }
  .result-die-box img, .result-die-box svg { width: 100%; height: 100%; display: block; border-radius: 16px; }
  @keyframes popIn { from { transform: scale(0.55) rotate(-18deg); opacity: 0; } to { transform: scale(1) rotate(-5deg); opacity: 1; } }
  .result-caption { font-size: 16px; font-weight: 800; color: #fff; text-shadow: 0 2px 6px rgba(0,0,0,0.75); text-align: center; }

  .choice-cards-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; width: 100%; }
  .choice-card {
    position: relative; min-width: 110px; flex: 1 1 110px; max-width: 126px;
    padding: 12px 10px 10px; border-radius: 14px;
    background: linear-gradient(180deg, #1d355b 0%, #142442 100%);
    border: 1.5px solid rgba(147,181,234,0.42);
    box-shadow: 0 8px 20px rgba(0,0,0,0.45), inset 0 1px 0 rgba(255,255,255,0.14);
    color: #fff; cursor: pointer; display: flex; flex-direction: column;
    align-items: center; gap: 6px; transition: transform 0.14s ease, border-color 0.14s ease;
  }
  .choice-card:hover { transform: translateY(-3px) scale(1.03); border-color: #ffd54f; }
  .choice-card:active { transform: scale(0.96); }
  .choice-card-num {
    position: absolute; top: 7px; left: 7px; width: 20px; height: 20px; border-radius: 50%;
    background: #fff; color: #0f172a; font-size: 11px; font-weight: 900;
    display: flex; align-items: center; justify-content: center;
  }
  .choice-card-icon { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
  .choice-card-icon img { width: 30px; height: 34px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.45)); }
  .choice-card-icon .home-circle {
    width: 32px; height: 32px; border-radius: 50%; background: #1d4ed8; border: 2px solid #fff;
    display: flex; align-items: center; justify-content: center; font-size: 16px;
  }
  .choice-card-label { font-size: 13px; font-weight: 800; color: #f8fafc; text-align: center; white-space: nowrap; }
  .choose-footer { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 6px; }
  .choose-mini-die { width: 48px; height: 48px; border-radius: 11px; transform: rotate(-6deg); filter: drop-shadow(0 5px 10px rgba(0,0,0,0.5)); }
  .choose-mini-die img, .choose-mini-die svg { width: 100%; height: 100%; display: block; border-radius: 10px; }
  .choose-footer-text { font-size: 17px; font-weight: 800; color: #fff; text-shadow: 0 2px 6px rgba(0,0,0,0.75); }

  /* ── WARM CREAM MODALS (EXACT Screenshots 1, 3, 5, 6, 7, 9-12!) ── */
  .modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 10, 5, 0.52);
    backdrop-filter: blur(7px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 150;
    padding: 16px;
  }
  .modal-backdrop.open { display: flex; }

  .cream-modal {
    width: 100%;
    max-width: 440px;
    max-height: 92vh;
    overflow-y: auto;
    background: var(--cream-card);
    border-radius: 24px;
    padding: 20px 24px 22px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.55), 0 0 0 2px rgba(236, 214, 170, 0.7);
    color: var(--navy);
    position: relative;
    animation: modalPop 0.2s cubic-bezier(.34,1.4,.64,1);
  }
  .cream-modal.compact { max-width: 340px; }

  @keyframes modalPop {
    from { opacity: 0; transform: scale(0.92); }
    to   { opacity: 1; transform: scale(1); }
  }

  .cm-header {
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    margin-bottom: 16px;
    min-height: 34px;
  }
  .cm-title {
    margin: 0;
    font-size: 25px;
    font-weight: 900;
    color: var(--navy);
    letter-spacing: -0.3px;
  }
  .cm-left-btn {
    position: absolute;
    left: 0;
    width: 32px; height: 32px;
    border: none; padding: 0; background: transparent; cursor: pointer;
  }
  .cm-left-btn img { width: 100%; height: 100%; object-fit: contain; }

  .cm-close-btn {
    position: absolute;
    right: 0;
    width: 30px; height: 30px;
    border-radius: 50%;
    border: 2px solid #f7c948;
    background: linear-gradient(180deg, #ef4444 0%, #b91c1c 100%);
    color: #fff;
    font-size: 18px;
    font-weight: 900;
    line-height: 1;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
  }
  .cm-close-btn:hover { filter: brightness(1.08); }

  /* Segmented Tab Bar (General | Rules, Vs CPU | Local play) */
  .cm-seg-bar {
    display: flex;
    background: #ece7db;
    border-radius: 999px;
    padding: 3px;
    margin-bottom: 16px;
  }
  .cm-seg-btn {
    flex: 1;
    border: none;
    border-radius: 999px;
    padding: 9px 14px;
    font-size: 14px;
    font-weight: 800;
    color: #5b6577;
    background: transparent;
    cursor: pointer;
    transition: all 0.18s ease;
  }
  .cm-seg-btn.active {
    background: var(--navy);
    color: #fff;
    box-shadow: 0 2px 8px rgba(22, 43, 77, 0.32);
  }

  /* Paused Stacked Buttons */
  .cm-btn-gold {
    width: 100%;
    padding: 13px 20px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(180deg, #ffe26a 0%, #f8c636 65%, #e8ae14 100%);
    color: #162238;
    font-size: 16px;
    font-weight: 900;
    letter-spacing: 0.4px;
    cursor: pointer;
    box-shadow: 0 3px 0 #c68c08;
    margin-bottom: 10px;
  }
  .cm-btn-gold:active { transform: translateY(2px); }

  .cm-btn-navy {
    width: 100%;
    padding: 13px 20px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(180deg, #27416b 0%, #1a3054 100%);
    color: #fff;
    font-size: 15.5px;
    font-weight: 800;
    cursor: pointer;
    margin-bottom: 10px;
  }
  .cm-btn-soft {
    width: 100%;
    padding: 13px 20px;
    border: 1.5px solid #e6dfd0;
    border-radius: 14px;
    background: #f5f0e5;
    color: var(--navy);
    font-size: 15.5px;
    font-weight: 800;
    cursor: pointer;
  }

  /* Settings Rows + iOS Switch */
  .cm-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 0;
    border-bottom: 1px solid #ede6d7;
    font-size: 14.5px;
    font-weight: 700;
    color: var(--navy);
  }
  .cm-row:last-child { border-bottom: none; }

  .cm-pill-val {
    padding: 5px 14px;
    border-radius: 999px;
    background: #e9eff8;
    color: var(--navy);
    font-size: 13px;
    font-weight: 800;
    border: none;
    cursor: pointer;
  }

  .ios-switch {
    position: relative;
    width: 44px; height: 24px;
    border-radius: 999px;
    background: #cbd5e1;
    border: none;
    cursor: pointer;
    transition: background 0.18s ease;
    padding: 0;
  }
  .ios-switch::after {
    content: '';
    position: absolute;
    top: 2px; left: 2px;
    width: 20px; height: 20px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 3px rgba(0,0,0,0.3);
    transition: transform 0.18s ease;
  }
  .ios-switch.on { background: #16a34a; }
  .ios-switch.on::after { transform: translateX(20px); }

  /* Audio Sliders (Exact Screenshot 3!) */
  .audio-row { margin-bottom: 18px; }
  .audio-row-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
  }
  .audio-pct {
    padding: 4px 10px;
    border-radius: 999px;
    background: #eee7d7;
    font-size: 12.5px;
    font-weight: 800;
    color: var(--navy);
  }
  .gold-slider {
    -webkit-appearance: none;
    appearance: none;
    width: 100%;
    height: 10px;
    border-radius: 999px;
    background: linear-gradient(90deg, #f8c636 0%, #f59e0b 100%);
    outline: none;
    cursor: pointer;
  }
  .gold-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 24px; height: 24px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 35%, #fff3b0, #f59e0b);
    border: 2.5px solid #b45309;
    box-shadow: 0 2px 6px rgba(0,0,0,0.32);
  }

  /* New Game Mode Cards (Adventure | Classic | Express — Screenshots 9-12!) */
  .ng-modes {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-top: 8px;
    margin-bottom: 8px;
  }
  .ng-mode-card {
    position: relative;
    padding: 12px 6px 10px;
    border-radius: 14px;
    border: 2px solid #ebe5d8;
    background: #f4f1ea;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    transition: all 0.16s ease;
  }
  .ng-mode-card.adv { background: #e6f4ea; border-color: #cde8d5; }
  .ng-mode-card.active {
    background: #fff1c2;
    border-color: #f5b916;
    box-shadow: 0 4px 12px rgba(245, 185, 22, 0.28);
  }
  .ng-rec-tag {
    position: absolute;
    top: -10px;
    background: #0d6e43;
    color: #fff;
    font-size: 9.5px;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 999px;
    white-space: nowrap;
  }
  .ng-mode-icon { font-size: 26px; line-height: 1.1; }
  .ng-mode-name { font-size: 13px; font-weight: 900; color: var(--navy); }
  .ng-mode-desc {
    text-align: center;
    font-size: 12.5px;
    font-weight: 700;
    color: #4b5563;
    margin-bottom: 12px;
  }

  /* New Game Player Seat Rows */
  .ng-seat-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 4px;
    border-bottom: 1px solid #ede6d7;
    cursor: pointer;
    transition: background 0.12s ease;
  }
  .ng-seat-row:hover { background: rgba(248, 198, 54, 0.12); border-radius: 10px; }
  .ng-seat-left {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .ng-seat-left img {
    width: 26px; height: 32px; object-fit: contain;
    transition: opacity 0.15s ease, filter 0.15s ease;
  }
  .ng-seat-row.seat-off .ng-seat-left img { opacity: 0.35; filter: grayscale(0.75); }
  .ng-seat-row.seat-off .ng-seat-name { color: #8c96a6; }
  .ng-seat-name { font-size: 15.5px; font-weight: 800; color: var(--navy); }
  .ng-seat-right {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
    color: #5b6577;
  }
  .ng-replace-note {
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    color: #9a4a1c;
    margin: 12px 0 8px;
    min-height: 16px;
  }

  /* How to Play Numbered Rules (Exact Screenshot 7!) */
  .htp-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 11px 0;
    border-bottom: 1px solid #ede6d7;
    font-size: 13.5px;
    font-weight: 700;
    line-height: 1.45;
    color: #1e293b;
  }
  .htp-row:last-of-type { border-bottom: none; }
  .htp-num {
    width: 28px; height: 28px; border-radius: 50%;
    color: #fff; font-size: 14px; font-weight: 900;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; margin-top: 2px;
  }
  .htp-keys {
    text-align: center;
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    margin: 10px 0 14px;
    line-height: 1.45;
  }

  /* Records Grid */
  .rec-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-bottom: 16px;
  }
  .rec-box {
    background: #f5efe0;
    border: 1.5px solid #e6dbc2;
    border-radius: 14px;
    padding: 12px;
    text-align: center;
  }
  .rec-val { font-size: 24px; font-weight: 900; color: var(--navy); }
  .rec-lbl { font-size: 12px; font-weight: 700; color: #64748b; margin-top: 2px; }

  /* ── PORTRAIT / MOBILE RESPONSIVE ──────────────────────── */
  @media (max-width: 920px), (orientation: portrait) {
    body { background: #3d1f0b url('/games/ludo/assets/portrait.webp') center center / cover no-repeat; }
    .title-screen {
      flex-direction: column;
      justify-content: center;
      padding: 24px 20px;
      gap: 20px;
    }
    .title-left { width: min(340px, 90vw); }
    .title-right { flex: 0; }
    .title-preview-board {
      width: min(56vw, 240px);
      height: min(56vw, 240px);
      padding: 8px;
    }

    .top-hud { padding: 8px 12px 2px; }
    .hud-icon-btn { width: 38px; height: 38px; }
    .turn-pill { font-size: 15px; padding: 6px 16px; min-width: 145px; }

    .arena { flex-direction: column; justify-content: space-between; padding: 4px 10px 10px; gap: 6px; }
    .score-panel { width: 100%; max-width: 520px; flex-direction: row; padding: 6px; gap: 5px; }
    .player-row { flex: 1; padding: 6px; gap: 6px; justify-content: center; }
    .p-visual { width: 26px; height: 28px; }
    .p-visual .p-pin { width: 22px; height: 26px; }
    .p-visual .p-avatar { width: 26px; height: 26px; }
    .player-name { font-size: 12px; }
    .player-progress { font-size: 11px; }

    .board-stage { width: 100%; flex: 1; }
    .board-frame { width: min(94vw, 55vh, 520px); height: min(94vw, 55vh, 520px); padding: 10px; }

    .dice-panel { width: 100%; max-width: 480px; min-height: 110px; }
    .right-state.visible#rightIdleBox { flex-direction: row; gap: 14px; }
    .dice-tray-btn { width: 92px; height: 92px; flex-shrink: 0; }
    .roll-btn { width: 185px; padding: 12px 16px; font-size: 17px; }
    .dice-hint { font-size: 12.5px; }
    .right-state.visible#rightResultBox { flex-direction: row; gap: 14px; }
    .result-die-box { width: 58px; height: 58px; }
    .choice-card { min-width: 92px; padding: 8px 8px 6px; gap: 3px; }
    .choice-card-icon { width: 26px; height: 26px; }
    .choice-card-icon img { width: 22px; height: 26px; }
    .choice-card-label { font-size: 11.5px; }
    .choose-mini-die { width: 38px; height: 38px; }
    .choose-footer-text { font-size: 14px; }
  }
</style>
</head>
<body>

<!-- ====================================================================== -->
<!-- 1. TITLE / HOME SCREEN (Shown before entering game — Screenshot 8!)    -->
<!-- ====================================================================== -->
<section class="title-screen" id="titleScreen">
  <div class="title-top-bar">
    <button class="hud-icon-btn" title="Audio Settings" onclick="openModal('audioModal')">
      <img src="/games/ludo/assets/sound.webp" alt="Audio">
    </button>
    <button class="hud-icon-btn" title="Settings" onclick="openModal('settingsModal')">
      <img src="/games/ludo/assets/settings.webp" alt="Settings">
    </button>
  </div>

  <div class="title-left">
    <div class="ludo-logo-wrap">
      <div class="ludo-logo-letters">
        <span class="l-r">L</span><span class="l-u">U</span><span class="l-d">D</span><span class="l-o">O</span>
      </div>
      <div class="ludo-logo-sub">CHINCHINS</div>
    </div>

    <button class="title-btn-gold" id="btnTitleContinue" onclick="continueSavedGame()">CONTINUE</button>
    <button class="title-btn-navy" onclick="openNewGameModal()">New game</button>

    <div class="title-sub-row">
      <button class="title-btn-cream" onclick="openModal('howToPlayModal')">Tutorial</button>
      <button class="title-btn-cream" onclick="openRecordsModal()">Records</button>
    </div>
  </div>

  <div class="title-right">
    <div class="title-preview-board">
      <svg id="previewBoardSvg" viewBox="0 0 600 600" style="width:100%;height:100%;display:block;border-radius:4px;"></svg>
      <div class="preview-die" id="previewDieIcon"></div>
    </div>
  </div>
</section>

<!-- ====================================================================== -->
<!-- 2. MAIN PLAYABLE LUDO ARENA                                            -->
<!-- ====================================================================== -->
<div class="game-shell">
  <header class="top-hud">
    <div class="hud-group">
      <button class="hud-icon-btn" id="btnPause" title="Pause" onclick="openModal('pauseModal')">
        <img src="/games/ludo/assets/pause.webp" alt="Pause">
      </button>
      <button class="hud-icon-btn" id="btnRotate" title="Rotate Board 90° (R)" onclick="rotateBoard()">
        <img src="/games/ludo/assets/turn.webp" alt="Rotate Board">
      </button>
    </div>

    <div class="turn-pill" id="turnPill">
      <img class="turn-avatar" id="turnAvatarImg" src="" alt="">
      <img class="turn-pin" id="turnPinImg" src="/games/ludo/assets/pin0.webp" alt="Turn">
      <span id="turnText">Your turn!</span>
    </div>

    <div class="hud-group">
      <button class="hud-icon-btn" id="btnSound" title="Audio" onclick="openModal('audioModal')">
        <img src="/games/ludo/assets/sound.webp" alt="Audio">
      </button>
      <button class="hud-icon-btn" id="btnSettings" title="Settings" onclick="openModal('settingsModal')">
        <img src="/games/ludo/assets/settings.webp" alt="Settings">
      </button>
    </div>
  </header>

  <main class="arena">
    <!-- LEFT SCOREBOARD -->
    <aside class="score-panel" id="scorePanel">
      <div class="player-row active" data-player="0">
        <div class="p-visual" id="pVis0" style="--p-color:#e52629;">
          <img class="p-pin" src="/games/ludo/assets/pin0.webp" alt="You">
          <img class="p-avatar" id="pAv0" src="" alt="">
          <img class="p-mini-pin" src="/games/ludo/assets/pin0.webp" alt="">
        </div>
        <div class="player-meta">
          <div class="player-name" id="pName0">You</div>
          <div class="player-progress">
            <img src="/games/ludo/assets/pennant.webp" alt="">
            <span id="pScore0">0 / 4</span>
          </div>
        </div>
      </div>

      <div class="player-row" data-player="1">
        <div class="p-visual" id="pVis1" style="--p-color:#008c45;">
          <img class="p-pin" src="/games/ludo/assets/pin1.webp" alt="Green">
          <img class="p-avatar" id="pAv1" src="" alt="">
          <img class="p-mini-pin" src="/games/ludo/assets/pin1.webp" alt="">
        </div>
        <div class="player-meta">
          <div class="player-name" id="pName1">Green</div>
          <div class="player-progress">
            <img src="/games/ludo/assets/pennant.webp" alt="">
            <span id="pScore1">0 / 4</span>
          </div>
        </div>
      </div>

      <div class="player-row" data-player="2">
        <div class="p-visual" id="pVis2" style="--p-color:#f6b90e;">
          <img class="p-pin" src="/games/ludo/assets/pin2.webp" alt="Yellow">
          <img class="p-avatar" id="pAv2" src="" alt="">
          <img class="p-mini-pin" src="/games/ludo/assets/pin2.webp" alt="">
        </div>
        <div class="player-meta">
          <div class="player-name" id="pName2">Yellow</div>
          <div class="player-progress">
            <img src="/games/ludo/assets/pennant.webp" alt="">
            <span id="pScore2">0 / 4</span>
          </div>
        </div>
      </div>

      <div class="player-row" data-player="3">
        <div class="p-visual" id="pVis3" style="--p-color:#1864d8;">
          <img class="p-pin" src="/games/ludo/assets/pin3.webp" alt="Blue">
          <img class="p-avatar" id="pAv3" src="" alt="">
          <img class="p-mini-pin" src="/games/ludo/assets/pin3.webp" alt="">
        </div>
        <div class="player-meta">
          <div class="player-name" id="pName3">Blue</div>
          <div class="player-progress">
            <img src="/games/ludo/assets/pennant.webp" alt="">
            <span id="pScore3">0 / 4</span>
          </div>
        </div>
      </div>
    </aside>

    <!-- CENTER WOODEN LUDO BOARD -->
    <section class="board-stage">
      <div class="board-frame">
        <span class="rivet tl"></span><span class="rivet tr"></span>
        <span class="rivet bl"></span><span class="rivet br"></span>
        <div class="board-inner-trim">
          <div class="ludo-board" id="ludoBoard">
            <div class="board-rotator" id="boardRotator">
              <svg class="board-svg" id="boardSvg" viewBox="0 0 600 600" xmlns="http://www.w3.org/2000/svg"></svg>
              <div class="token-layer" id="tokenLayer"></div>
            </div>

            <!-- 3D Tumbling Dice ON TOP OF THE BOARD -->
            <div class="board-dice-layer" id="boardDiceLayer">
              <div class="board-dice-shadow" id="boardDiceShadow"></div>
              <div class="cube-scene">
                <div class="cube-3d" id="boardCube3d">
                  <div class="cube-face face-1" id="cubeFace1"></div>
                  <div class="cube-face face-2" id="cubeFace2"></div>
                  <div class="cube-face face-3" id="cubeFace3"></div>
                  <div class="cube-face face-4" id="cubeFace4"></div>
                  <div class="cube-face face-5" id="cubeFace5"></div>
                  <div class="cube-face face-6" id="cubeFace6"></div>
                </div>
              </div>
            </div>

            <div class="board-toast" id="boardToast"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- RIGHT PANEL -->
    <aside class="dice-panel">
      <div class="right-state visible" id="rightIdleBox">
        <div class="dice-tray-btn" onclick="onRollButtonClick()">
          <img src="/games/ludo/assets/tray.webp" alt="Dice Pedestal">
        </div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
          <button class="roll-btn" id="rollBtn" onclick="onRollButtonClick()">ROLL DICE</button>
          <div class="dice-hint" id="diceHint">Roll a six to leave the base</div>
        </div>
      </div>

      <div class="right-state" id="rightResultBox">
        <div class="result-die-box" id="resultDieFace"></div>
        <div class="result-caption" id="resultCaption">Green rolled 4</div>
      </div>

      <div class="right-state" id="rightChooseBox">
        <div class="choice-cards-grid" id="choiceCardsGrid"></div>
        <div class="choose-footer">
          <div class="choose-mini-die" id="chooseMiniDie"></div>
          <div class="choose-footer-text">Choose a pawn</div>
        </div>
      </div>
    </aside>
  </main>
</div>

<!-- ====================================================================== -->
<!-- MODAL: NEW GAME (Exact Screenshots 9, 10, 11, 12!)                     -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="newGameModal" onclick="if(event.target===this) closeModal('newGameModal')">
  <div class="cream-modal">
    <div class="cm-header">
      <h2 class="cm-title">New game</h2>
      <button class="cm-close-btn" onclick="closeModal('newGameModal')">&times;</button>
    </div>

    <div class="ng-modes">
      <div class="ng-mode-card adv" id="ngModeAdventure" onclick="selectNgRule('adventure')">
        <span class="ng-rec-tag">Recommended</span>
        <div class="ng-mode-icon">🗺️</div>
        <div class="ng-mode-name">Adventure</div>
      </div>
      <div class="ng-mode-card active" id="ngModeClassic" onclick="selectNgRule('classic')">
        <div class="ng-mode-icon">🎲</div>
        <div class="ng-mode-name">Classic</div>
      </div>
      <div class="ng-mode-card" id="ngModeExpress" onclick="selectNgRule('express')">
        <div class="ng-mode-icon">⚡</div>
        <div class="ng-mode-name">Express</div>
      </div>
    </div>
    <div class="ng-mode-desc" id="ngModeDesc">4 pawns in the base. Roll a 6 to start.</div>

    <div class="cm-seg-bar">
      <button class="cm-seg-btn active" id="ngTabCpu" onclick="selectNgPlayType('cpu')">Vs CPU</button>
      <button class="cm-seg-btn" id="ngTabLocal" onclick="selectNgPlayType('local')">Local play</button>
    </div>

    <div id="ngSeatList"></div>

    <div class="ng-replace-note" id="ngReplaceNote"></div>
    <button class="cm-btn-gold" style="margin-bottom:0;" onclick="startConfiguredGame()">START</button>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: PAUSED (Exact Screenshot 5!)                                    -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="pauseModal" onclick="if(event.target===this) closeModal('pauseModal')">
  <div class="cream-modal compact">
    <div class="cm-header">
      <button class="cm-left-btn" title="Audio" onclick="closeModal('pauseModal');openModal('audioModal')">
        <img src="/games/ludo/assets/sound.webp" alt="Audio">
      </button>
      <h2 class="cm-title">Paused</h2>
      <button class="cm-close-btn" onclick="closeModal('pauseModal')">&times;</button>
    </div>

    <button class="cm-btn-gold" onclick="closeModal('pauseModal')">CONTINUE</button>
    <button class="cm-btn-navy" onclick="closeModal('pauseModal');openModal('settingsModal')">Settings</button>
    <button class="cm-btn-navy" onclick="closeModal('pauseModal');openModal('howToPlayModal')">How to play</button>
    <button class="cm-btn-soft" onclick="saveAndExitToTitle()">Save &amp; exit</button>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: AUDIO (Exact Screenshot 3!)                                     -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="audioModal" onclick="if(event.target===this) closeModal('audioModal')">
  <div class="cream-modal compact">
    <div class="cm-header">
      <h2 class="cm-title">Audio</h2>
      <button class="cm-close-btn" onclick="closeModal('audioModal')">&times;</button>
    </div>

    <div class="audio-row">
      <div class="audio-row-head">
        <span>Music</span>
        <span class="audio-pct" id="musicPctLabel">100%</span>
      </div>
      <input type="range" min="0" max="100" value="100" class="gold-slider" id="musicSlider" oninput="onMusicVolume(this.value)">
    </div>

    <div class="audio-row" style="margin-bottom:4px;">
      <div class="audio-row-head">
        <span>Sound effects</span>
        <span class="audio-pct" id="sfxPctLabel">100%</span>
      </div>
      <input type="range" min="0" max="100" value="100" class="gold-slider" id="sfxSlider" oninput="onSfxVolume(this.value)">
    </div>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: SETTINGS (General & Rules — Exact Screenshots 1 & 6!)           -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="settingsModal" onclick="if(event.target===this) closeModal('settingsModal')">
  <div class="cream-modal">
    <div class="cm-header">
      <button class="cm-left-btn" title="Audio" onclick="closeModal('settingsModal');openModal('audioModal')">
        <img src="/games/ludo/assets/sound.webp" alt="Audio">
      </button>
      <h2 class="cm-title">Settings</h2>
      <button class="cm-close-btn" onclick="closeModal('settingsModal')">&times;</button>
    </div>

    <div class="cm-seg-bar">
      <button class="cm-seg-btn active" id="setTabGeneral" onclick="switchSettingsTab('general')">General</button>
      <button class="cm-seg-btn" id="setTabRules" onclick="switchSettingsTab('rules')">Rules</button>
    </div>

    <div id="settingsGeneralPane">
      <div class="cm-row">
        <span>Language</span>
        <button class="cm-pill-val" id="optLanguage" onclick="cycleSetting('language')">English</button>
      </div>
      <div class="cm-row">
        <span>Vibration</span>
        <button class="ios-switch on" id="optVibration" onclick="toggleSetting('vibration')"></button>
      </div>
      <div class="cm-row">
        <span>Animations</span>
        <button class="cm-pill-val" id="optAnimations" onclick="cycleSetting('animations')">Normal</button>
      </div>
      <div class="cm-row">
        <span>Graphics</span>
        <button class="cm-pill-val" id="optGraphics" onclick="cycleSetting('graphics')">Auto</button>
      </div>
      <div class="cm-row">
        <span>Auto-move a single choice</span>
        <button class="ios-switch on" id="optAutoMove" onclick="toggleSetting('autoMove')"></button>
      </div>
    </div>

    <div id="settingsRulesPane" style="display:none;">
      <div class="cm-row">
        <span>Exact roll to enter home</span>
        <button class="ios-switch on" id="optExactRoll" onclick="toggleSetting('exactRoll')"></button>
      </div>
      <div class="cm-row">
        <span>Three 6s end turn</span>
        <button class="ios-switch on" id="optThreeSixes" onclick="toggleSetting('threeSixes')"></button>
      </div>
      <div class="cm-row">
        <span>Safe stars protect pawns</span>
        <button class="ios-switch on" id="optSafeStars" onclick="toggleSetting('safeStars')"></button>
      </div>
    </div>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: HOW TO PLAY (Exact Screenshot 7!)                               -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="howToPlayModal" onclick="if(event.target===this) closeModal('howToPlayModal')">
  <div class="cream-modal">
    <div class="cm-header">
      <h2 class="cm-title">How to play</h2>
      <button class="cm-close-btn" onclick="closeModal('howToPlayModal')">&times;</button>
    </div>

    <div class="htp-row">
      <span class="htp-num" style="background:#e52629;">1</span>
      <span>Roll a 6 to leave the base and roll again. Three consecutive sixes end your turn.</span>
    </div>
    <div class="htp-row">
      <span class="htp-num" style="background:#008c45;">2</span>
      <span>Pick a glowing pawn. Tap it again or tap its choice card to confirm.</span>
    </div>
    <div class="htp-row">
      <span class="htp-num" style="background:#f59e0b;">3</span>
      <span>Capture rivals to roll again. Stars and starting squares are safe.</span>
    </div>
    <div class="htp-row">
      <span class="htp-num" style="background:#1864d8;">4</span>
      <span>Move clockwise and take your color's lane. Get everyone home first. By default, you need an exact roll.</span>
    </div>

    <div class="htp-keys">
      Arrows or 1–4 to choose. Enter or Space to roll. Esc to go back or pause. R rotates the board.
    </div>

    <button class="cm-btn-gold" style="margin-bottom:0;" onclick="closeModal('howToPlayModal')">GOT IT</button>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: RECORDS                                                         -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="recordsModal" onclick="if(event.target===this) closeModal('recordsModal')">
  <div class="cream-modal compact">
    <div class="cm-header">
      <h2 class="cm-title">Records</h2>
      <button class="cm-close-btn" onclick="closeModal('recordsModal')">&times;</button>
    </div>
    <div class="rec-grid">
      <div class="rec-box"><div class="rec-val" id="recMatches">0</div><div class="rec-lbl">Matches</div></div>
      <div class="rec-box"><div class="rec-val" id="recWins">0</div><div class="rec-lbl">Wins</div></div>
      <div class="rec-box"><div class="rec-val" id="recCaptures">0</div><div class="rec-lbl">Captures</div></div>
      <div class="rec-box"><div class="rec-val" id="recWinRate">0%</div><div class="rec-lbl">Win Rate</div></div>
    </div>
    <button class="cm-btn-gold" style="margin-bottom:0;" onclick="closeModal('recordsModal')">CLOSE</button>
  </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL: VICTORY                                                         -->
<!-- ====================================================================== -->
<div class="modal-backdrop" id="victoryModal">
  <div class="cream-modal compact" style="text-align:center;">
    <div style="font-size:52px;margin-bottom:4px;">🏆</div>
    <h2 class="cm-title" id="victoryTitle" style="margin-bottom:8px;">You Win!</h2>
    <p style="color:#475569;font-size:14.5px;font-weight:700;margin:0 0 18px;" id="victorySub">All pawns reached the center star!</p>
    <button class="cm-btn-gold" onclick="closeModal('victoryModal');openNewGameModal();">NEW MATCH</button>
    <button class="cm-btn-soft" onclick="closeModal('victoryModal');showTitleScreen();">MAIN MENU</button>
  </div>
</div>

<script>
window.LUDO_LIVE_PLAYERS = @json($livePlayers ?? []);

const SAVE_KEY = 'chinchins_ludo_saved_match_v2';
const RECORDS_KEY = 'chinchins_ludo_records_v2';
const SETTINGS_KEY = 'chinchins_ludo_settings_v2';

const PLAYERS = [
  { id: 0, name: 'You',    defaultName: 'Red',    color: '#e52629', dark: '#a61417', pin: '/games/ludo/assets/pin0.webp', startOffset: 0,  avatar: null },
  { id: 1, name: 'Green',  defaultName: 'Green',  color: '#008c45', dark: '#005c2c', pin: '/games/ludo/assets/pin1.webp', startOffset: 13, avatar: null },
  { id: 2, name: 'Yellow', defaultName: 'Yellow', color: '#f6b90e', dark: '#b88300', pin: '/games/ludo/assets/pin2.webp', startOffset: 26, avatar: null },
  { id: 3, name: 'Blue',   defaultName: 'Blue',   color: '#1864d8', dark: '#0c3e8f', pin: '/games/ludo/assets/pin3.webp', startOffset: 39, avatar: null },
];

const MAIN_TRACK = [
  [6,1],[6,2],[6,3],[6,4],[6,5],
  [5,6],[4,6],[3,6],[2,6],[1,6],[0,6],
  [0,7],
  [0,8],[1,8],[2,8],[3,8],[4,8],[5,8],
  [6,9],[6,10],[6,11],[6,12],[6,13],[6,14],
  [7,14],
  [8,14],[8,13],[8,12],[8,11],[8,10],[8,9],
  [9,8],[10,8],[11,8],[12,8],[13,8],[14,8],
  [14,7],
  [14,6],[13,6],[12,6],[11,6],[10,6],[9,6],
  [8,5],[8,4],[8,3],[8,2],[8,1],[8,0],
  [7,0],
  [6,0]
];

const HOME_STRETCH = {
  0: [[7,1],[7,2],[7,3],[7,4],[7,5]],
  1: [[1,7],[2,7],[3,7],[4,7],[5,7]],
  2: [[7,13],[7,12],[7,11],[7,10],[7,9]],
  3: [[13,7],[12,7],[11,7],[10,7],[9,7]],
};

const BASE_SLOTS = {
  0: [[1.95, 1.95], [1.95, 4.05], [4.05, 1.95], [4.05, 4.05]],
  1: [[1.95, 10.95], [1.95, 13.05], [4.05, 10.95], [4.05, 13.05]],
  2: [[10.95, 10.95], [10.95, 13.05], [13.05, 10.95], [13.05, 13.05]],
  3: [[10.95, 1.95], [10.95, 4.05], [13.05, 1.95], [13.05, 4.05]],
};

const HOME_FINISH_SLOTS = {
  0: [[7.15, 6.45], [7.55, 6.45], [7.85, 6.45], [7.50, 6.75]],
  1: [[6.45, 7.15], [6.45, 7.55], [6.45, 7.85], [6.75, 7.50]],
  2: [[7.15, 8.55], [7.55, 8.55], [7.85, 8.55], [7.50, 8.25]],
  3: [[8.55, 7.15], [8.55, 7.55], [8.55, 7.85], [8.25, 7.50]],
};

const SAFE_TRACK_INDICES = new Set([0, 8, 13, 21, 26, 34, 39, 47]);

/* ── SETTINGS & AUDIO ENGINE ─────────────────────────────────────────────── */
let appSettings = {
  language: 'English',
  vibration: true,
  animations: 'Normal',
  graphics: 'Auto',
  autoMove: true,
  exactRoll: true,
  threeSixes: true,
  safeStars: true,
  musicVol: 100,
  sfxVol: 100,
};

try {
  const savedSet = JSON.parse(localStorage.getItem(SETTINGS_KEY) || 'null');
  if (savedSet) appSettings = { ...appSettings, ...savedSet };
} catch (_) {}

function persistSettings() {
  try { localStorage.setItem(SETTINGS_KEY, JSON.stringify(appSettings)); } catch (_) {}
}

let audioCtx = null;
function getAudioCtx() {
  if (!audioCtx) {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (Ctx) audioCtx = new Ctx();
  }
  if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
  return audioCtx;
}

function vibrateMs(ms) {
  if (appSettings.vibration && navigator.vibrate) {
    try { navigator.vibrate(ms); } catch (_) {}
  }
}

function playTone(freq, duration, type = 'sine', vol = 0.14, delay = 0) {
  const scale = (appSettings.sfxVol || 0) / 100;
  if (scale <= 0.01) return;
  const ctx = getAudioCtx();
  if (!ctx) return;
  const t = ctx.currentTime + delay;
  const osc = ctx.createOscillator();
  const gain = ctx.createGain();
  osc.type = type;
  osc.frequency.setValueAtTime(freq, t);
  gain.gain.setValueAtTime(0.0001, t);
  gain.gain.exponentialRampToValueAtTime(vol * scale, t + 0.012);
  gain.gain.exponentialRampToValueAtTime(0.0001, t + duration);
  osc.connect(gain);
  gain.connect(ctx.destination);
  osc.start(t);
  osc.stop(t + duration + 0.02);
}

function playDiceTick() {
  const f = 250 + Math.random() * 260;
  playTone(f, 0.045, 'triangle', 0.14);
  playTone(f * 2.0, 0.025, 'square', 0.04);
}
function playDiceLand(val) {
  playTone(170, 0.10, 'triangle', 0.24);
  vibrateMs(val === 6 ? 45 : 18);
  if (val === 6) {
    playTone(587.33, 0.12, 'sine', 0.15, 0.05);
    playTone(880.00, 0.18, 'sine', 0.16, 0.13);
  }
}
function playStepHop(n) { playTone(420 + (n % 6) * 45, 0.07, 'sine', 0.14); }
function playLeaveBase() {
  playTone(523.25, 0.10, 'triangle', 0.16, 0);
  playTone(659.25, 0.12, 'triangle', 0.16, 0.08);
  playTone(783.99, 0.16, 'triangle', 0.18, 0.16);
}
function playCaptureSound() {
  vibrateMs([40, 30, 60]);
  playTone(320, 0.10, 'sawtooth', 0.15, 0);
  playTone(200, 0.14, 'sawtooth', 0.15, 0.07);
  playTone(660, 0.18, 'triangle', 0.18, 0.16);
  playTone(880, 0.22, 'triangle', 0.18, 0.25);
}
function playSafeChime() { playTone(740, 0.10, 'sine', 0.12, 0); playTone(987.77, 0.16, 'sine', 0.13, 0.07); }
function playHomeFinish() { [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => playTone(f, 0.22, 'triangle', 0.16, i * 0.08)); }
function playVictoryFanfare() { [523.25, 659.25, 783.99, 1046.5, 783.99, 1046.5, 1318.5].forEach((f, i) => playTone(f, 0.28, 'triangle', 0.18, i * 0.11)); }
function playBoardRotateSound() { playTone(310, 0.08, 'triangle', 0.14, 0); playTone(460, 0.10, 'sine', 0.12, 0.06); }

function onMusicVolume(val) {
  appSettings.musicVol = Number(val);
  document.getElementById('musicPctLabel').textContent = `${val}%`;
  persistSettings();
}
function onSfxVolume(val) {
  appSettings.sfxVol = Number(val);
  document.getElementById('sfxPctLabel').textContent = `${val}%`;
  document.getElementById('btnSound').classList.toggle('muted', appSettings.sfxVol === 0);
  persistSettings();
}

function syncSettingsUI() {
  document.getElementById('optLanguage').textContent = appSettings.language;
  document.getElementById('optAnimations').textContent = appSettings.animations;
  document.getElementById('optGraphics').textContent = appSettings.graphics;
  document.getElementById('optVibration').classList.toggle('on', appSettings.vibration);
  document.getElementById('optAutoMove').classList.toggle('on', appSettings.autoMove);
  document.getElementById('optExactRoll').classList.toggle('on', appSettings.exactRoll);
  document.getElementById('optThreeSixes').classList.toggle('on', appSettings.threeSixes);
  document.getElementById('optSafeStars').classList.toggle('on', appSettings.safeStars);
  document.getElementById('musicSlider').value = appSettings.musicVol;
  document.getElementById('musicPctLabel').textContent = `${appSettings.musicVol}%`;
  document.getElementById('sfxSlider').value = appSettings.sfxVol;
  document.getElementById('sfxPctLabel').textContent = `${appSettings.sfxVol}%`;
  document.getElementById('btnSound').classList.toggle('muted', appSettings.sfxVol === 0);
}

function toggleSetting(key) {
  playTone(520, 0.05, 'sine', 0.1);
  appSettings[key] = !appSettings[key];
  persistSettings();
  syncSettingsUI();
}
function cycleSetting(key) {
  playTone(520, 0.05, 'sine', 0.1);
  const cycles = {
    language: ['English', 'বাংলা'],
    animations: ['Normal', 'Fast'],
    graphics: ['Auto', 'High', 'Low'],
  };
  const arr = cycles[key];
  appSettings[key] = arr[(arr.indexOf(appSettings[key]) + 1) % arr.length];
  persistSettings();
  syncSettingsUI();
}
function switchSettingsTab(tab) {
  playTone(480, 0.05, 'sine', 0.09);
  document.getElementById('setTabGeneral').classList.toggle('active', tab === 'general');
  document.getElementById('setTabRules').classList.toggle('active', tab === 'rules');
  document.getElementById('settingsGeneralPane').style.display = tab === 'general' ? 'block' : 'none';
  document.getElementById('settingsRulesPane').style.display = tab === 'rules' ? 'block' : 'none';
}

/* ── RECORDS ─────────────────────────────────────────────────────────────── */
function loadRecords() {
  try {
    return JSON.parse(localStorage.getItem(RECORDS_KEY) || 'null') || { matches: 0, wins: 0, captures: 0 };
  } catch (_) { return { matches: 0, wins: 0, captures: 0 }; }
}
function updateRecords(delta) {
  const r = loadRecords();
  r.matches += delta.matches || 0;
  r.wins += delta.wins || 0;
  r.captures += delta.captures || 0;
  try { localStorage.setItem(RECORDS_KEY, JSON.stringify(r)); } catch (_) {}
}
function openRecordsModal() {
  const r = loadRecords();
  document.getElementById('recMatches').textContent = r.matches;
  document.getElementById('recWins').textContent = r.wins;
  document.getElementById('recCaptures').textContent = r.captures;
  document.getElementById('recWinRate').textContent = r.matches > 0 ? `${Math.round((r.wins / r.matches) * 100)}%` : '0%';
  openModal('recordsModal');
}

/* ── LIVE USER AVATARS ───────────────────────────────────────────────────── */
function hydrateLivePlayers() {
  let incoming = Array.isArray(window.LUDO_LIVE_PLAYERS) ? window.LUDO_LIVE_PLAYERS : [];
  try {
    const qp = new URLSearchParams(window.location.search).get('players');
    if (qp) {
      const parsed = JSON.parse(qp);
      if (Array.isArray(parsed) && parsed.length > 0) incoming = parsed;
    }
  } catch (_) {}

  incoming.slice(0, 4).forEach((lp, idx) => {
    if (!lp) return;
    if (lp.name) PLAYERS[idx].name = lp.name;
    if (lp.avatar) PLAYERS[idx].avatar = lp.avatar;
  });

  PLAYERS.forEach(p => {
    const vis = document.getElementById(`pVis${p.id}`);
    const av = document.getElementById(`pAv${p.id}`);
    document.getElementById(`pName${p.id}`).textContent = p.name;
    if (p.avatar) {
      av.src = p.avatar;
      av.onerror = () => vis.classList.remove('has-avatar');
      vis.classList.add('has-avatar');
    } else {
      vis.classList.remove('has-avatar');
    }
  });
}

/* ── DICE FACES & BOARD SVG ──────────────────────────────────────────────── */
function renderDiceFaceHtml(num) {
  if (num === 1) return `<img src="/games/ludo/assets/face1.webp" alt="1">`;
  if (num === 2) return `<img src="/games/ludo/assets/face2.webp" alt="2">`;
  if (num === 4) return `<img src="/games/ludo/assets/face4.webp" alt="4">`;
  const pipCoords = {
    3: [[28, 72], [50, 50], [72, 28]],
    5: [[27, 27], [73, 27], [50, 50], [27, 73], [73, 73]],
    6: [[28, 24], [72, 24], [28, 50], [72, 50], [28, 76], [72, 76]],
  };
  const pips = (pipCoords[num] || pipCoords[6]).map(([cx, cy]) =>
    `<circle cx="${cx}" cy="${cy}" r="10.2" fill="#141824"/>`
  ).join('');
  return `<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
    <defs><linearGradient id="dieBg${num}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#ffffff"/><stop offset="55%" stop-color="#fdf6e3"/><stop offset="100%" stop-color="#e5d7b8"/>
    </linearGradient></defs>
    <rect x="2" y="2" width="96" height="96" rx="20" fill="url(#dieBg${num})" stroke="#cbb994" stroke-width="3"/>
    <rect x="6" y="6" width="88" height="88" rx="16" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="2"/>
    ${pips}</svg>`;
}

function initCubeFaces() {
  for (let n = 1; n <= 6; n++) document.getElementById(`cubeFace${n}`).innerHTML = renderDiceFaceHtml(n);
  document.getElementById('previewDieIcon').innerHTML = renderDiceFaceHtml(5);
}

const CUBE_FACE_ROT = {
  1: { x: 0, y: 0 }, 2: { x: 0, y: -90 }, 3: { x: -90, y: 0 },
  4: { x: 90, y: 0 }, 5: { x: 0, y: 90 }, 6: { x: 0, y: 180 },
};

let boardRotation = 0;
function rotateBoard() {
  getAudioCtx();
  playBoardRotateSound();
  boardRotation += 90;
  document.getElementById('boardRotator').style.transform = `rotate(${boardRotation}deg)`;
  document.documentElement.style.setProperty('--board-rot', `${boardRotation}deg`);
  const btn = document.getElementById('btnRotate');
  btn.classList.remove('spin-click'); void btn.offsetWidth; btn.classList.add('spin-click');
}

function buildLudoBoardSvgMarkup() {
  const C = 40;
  const ns = [`<rect x="0" y="0" width="600" height="600" fill="#fff8e3"/>`];
  const cell = (r, c, fill = '#fff8e3', stroke = '#7c5c36') =>
    `<rect x="${c*C}" y="${r*C}" width="${C}" height="${C}" fill="${fill}" stroke="${stroke}" stroke-width="1.3"/>`;

  for (let r = 0; r < 15; r++) {
    for (let c = 0; c < 15; c++) {
      if ((r<6&&c<6)||(r<6&&c>8)||(r>8&&c>8)||(r>8&&c<6)||(r>=6&&r<=8&&c>=6&&c<=8)) continue;
      let fill = '#fff8e3';
      if (r===6&&c===1) fill='#e52629'; else if (r===1&&c===8) fill='#008c45';
      else if (r===8&&c===13) fill='#f6b90e'; else if (r===13&&c===6) fill='#1864d8';
      else if (r===7&&c>=1&&c<=5) fill='#e52629'; else if (c===7&&r>=1&&r<=5) fill='#008c45';
      else if (r===7&&c>=9&&c<=13) fill='#f6b90e'; else if (c===7&&r>=9&&r<=13) fill='#1864d8';
      ns.push(cell(r, c, fill));
    }
  }
  const star = (r, c, fill, stroke) => {
    const cx = c*C+C/2, cy = r*C+C/2, pts = [];
    for (let i=0;i<10;i++) {
      const a = (Math.PI/5)*i - Math.PI/2, rad = i%2===0 ? 12.5 : 5.4;
      pts.push(`${(cx+Math.cos(a)*rad).toFixed(1)},${(cy+Math.sin(a)*rad).toFixed(1)}`);
    }
    return `<polygon points="${pts.join(' ')}" fill="${fill}" stroke="${stroke}" stroke-width="1.3" stroke-linejoin="round"/>`;
  };
  ns.push(star(6,1,'#fff','#a61417'), star(1,8,'#fff','#005c2c'), star(8,13,'#fff','#9c6e00'), star(13,6,'#fff','#0c3e8f'));
  ns.push(star(2,6,'#ffd23f','#a66b00'), star(6,12,'#ffd23f','#a66b00'), star(12,8,'#ffd23f','#a66b00'), star(8,2,'#ffd23f','#a66b00'));

  const chev = (r, c, deg, color) =>
    `<g transform="translate(${c*C+C/2},${r*C+C/2}) rotate(${deg})"><path d="M -8 -9 L 4 0 L -8 9 L -3 9 L 9 0 L -3 -9 Z" fill="${color}"/></g>`;
  ns.push(chev(7,0,0,'#e52629'), chev(0,7,90,'#008c45'), chev(7,14,180,'#e5a400'), chev(14,7,-90,'#1864d8'));

  const yard = (x, y, color, dark, slots) => {
    let o = `<rect x="${x}" y="${y}" width="240" height="240" fill="${color}" stroke="#593616" stroke-width="2"/>
      <rect x="${x+10}" y="${y+10}" width="220" height="220" rx="6" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
      <rect x="${x+24}" y="${y+24}" width="192" height="192" rx="10" fill="#fff9e8" stroke="${dark}" stroke-width="2.5"/>`;
    slots.forEach(([sr, sc]) => {
      o += `<circle cx="${sc*C}" cy="${sr*C}" r="30" fill="#fffdf6" stroke="${color}" stroke-width="4"/>
            <circle cx="${sc*C}" cy="${sr*C}" r="24" fill="none" stroke="rgba(0,0,0,0.08)" stroke-width="2"/>`;
    });
    return o;
  };
  ns.push(yard(0,0,'#e52629','#a61417',BASE_SLOTS[0]), yard(360,0,'#008c45','#005c2c',BASE_SLOTS[1]),
          yard(360,360,'#f6b90e','#b88300',BASE_SLOTS[2]), yard(0,360,'#1864d8','#0c3e8f',BASE_SLOTS[3]));
  ns.push(`<polygon points="240,240 300,300 240,360" fill="#e52629" stroke="#593616" stroke-width="1.5"/>
    <polygon points="240,240 360,240 300,300" fill="#008c45" stroke="#593616" stroke-width="1.5"/>
    <polygon points="360,240 360,360 300,300" fill="#f6b90e" stroke="#593616" stroke-width="1.5"/>
    <polygon points="240,360 360,360 300,300" fill="#1864d8" stroke="#593616" stroke-width="1.5"/>
    <circle cx="300" cy="300" r="24" fill="#4f2b0d" stroke="#f5d076" stroke-width="3"/>
    <circle cx="300" cy="300" r="19" fill="#fff4cf" stroke="#b97b18" stroke-width="2"/>`);
  const cPts = [];
  for (let i=0;i<10;i++) {
    const a = (Math.PI/5)*i - Math.PI/2, rad = i%2===0 ? 14 : 6;
    cPts.push(`${(300+Math.cos(a)*rad).toFixed(1)},${(300+Math.sin(a)*rad).toFixed(1)}`);
  }
  ns.push(`<polygon points="${cPts.join(' ')}" fill="#d48912" stroke="#6c3e06" stroke-width="1.2"/>`);
  return ns.join('');
}

/* ── NEW GAME MODAL STATE (Adventure / Classic / Express + Vs CPU / Local) ─ */
let ngRule = 'classic'; // 'adventure' | 'classic' | 'express'
let ngPlayType = 'cpu'; // 'cpu' | 'local'
let ngSeats = ['human', 'cpu_medium', 'cpu_medium', 'cpu_medium']; // 'human' | 'cpu_easy' | 'cpu_medium' | 'cpu_hard' | 'off'

const NG_DESCRIPTIONS = {
  adventure: '2 pawns in play. Choose on your first roll.',
  classic:   '4 pawns in the base. Roll a 6 to start.',
  express:   '2 pawns per color',
};
const SEAT_LABELS = {
  human:      'Human',
  cpu_easy:   'CPU · Easy',
  cpu_medium: 'CPU · Medium',
  cpu_hard:   'CPU · Hard',
  off:        'Off',
};

function openNewGameModal() {
  playTone(540, 0.06, 'sine', 0.1);
  renderNgSeats();
  document.getElementById('ngReplaceNote').textContent = hasSavedMatch() ? 'This will replace the saved game.' : '';
  openModal('newGameModal');
}

function selectNgRule(rule) {
  playTone(500, 0.05, 'sine', 0.1);
  ngRule = rule;
  document.getElementById('ngModeAdventure').classList.toggle('active', rule === 'adventure');
  document.getElementById('ngModeClassic').classList.toggle('active', rule === 'classic');
  document.getElementById('ngModeExpress').classList.toggle('active', rule === 'express');
  document.getElementById('ngModeDesc').textContent = NG_DESCRIPTIONS[rule];
}

function selectNgPlayType(type) {
  playTone(500, 0.05, 'sine', 0.1);
  ngPlayType = type;
  document.getElementById('ngTabCpu').classList.toggle('active', type === 'cpu');
  document.getElementById('ngTabLocal').classList.toggle('active', type === 'local');
  if (type === 'cpu') {
    ngSeats = ['human', 'cpu_medium', 'cpu_medium', 'cpu_medium'];
  } else {
    // Exact Screenshot 10 default: Red = Human, Green = Off, Yellow = Human, Blue = Off
    ngSeats = ['human', 'off', 'human', 'off'];
  }
  renderNgSeats();
}

function cycleNgSeat(pid) {
  playTone(540, 0.05, 'sine', 0.09);
  const order = ngPlayType === 'cpu'
    ? ['human', 'cpu_easy', 'cpu_medium', 'cpu_hard', 'off']
    : ['human', 'off', 'cpu_medium'];
  let next = order[(order.indexOf(ngSeats[pid]) + 1) % order.length];
  // Ensure at least 2 players stay active
  const activeCountAfter = ngSeats.filter((s, i) => (i === pid ? next : s) !== 'off').length;
  if (activeCountAfter < 2 && next === 'off') {
    next = order[0];
  }
  ngSeats[pid] = next;
  renderNgSeats();
}

function renderNgSeats() {
  const list = document.getElementById('ngSeatList');
  list.innerHTML = '';
  PLAYERS.forEach(p => {
    const mode = ngSeats[p.id];
    const row = document.createElement('div');
    row.className = `ng-seat-row ${mode === 'off' ? 'seat-off' : ''}`;
    row.onclick = () => cycleNgSeat(p.id);
    row.innerHTML = `
      <div class="ng-seat-left">
        <img src="${p.pin}" alt="${p.defaultName}">
        <span class="ng-seat-name">${p.defaultName}</span>
      </div>
      <div class="ng-seat-right">
        <span>${SEAT_LABELS[mode]}</span>
        <span>✏️</span>
      </div>`;
    list.appendChild(row);
  });
}

/* ── MATCH STATE & SAVE / RESUME ─────────────────────────────────────────── */
let activeRule = 'classic';
let pawnsPerPlayer = 4;
let activePlayers = [0, 1, 2, 3];
let aiPlayers = new Set([1, 2, 3]);
let tokens = [];
let currentTurn = 0;
let diceValue = null;
let phase = 'ROLL';
let consecutiveSixes = 0;
let movableChoices = [];
let isBonusRoll = false;
let bonusReason = '';
let aiTimer = null;

function hasSavedMatch() {
  try { return !!localStorage.getItem(SAVE_KEY); } catch (_) { return false; }
}

function saveCurrentMatch() {
  if (phase === 'OVER' || !tokens.length) return;
  try {
    const payload = {
      activeRule,
      pawnsPerPlayer,
      activePlayers,
      aiPlayers: Array.from(aiPlayers),
      tokens,
      currentTurn,
      boardRotation,
    };
    localStorage.setItem(SAVE_KEY, JSON.stringify(payload));
  } catch (_) {}
}

function clearSavedMatch() {
  try { localStorage.removeItem(SAVE_KEY); } catch (_) {}
}

function showTitleScreen() {
  clearTimeout(aiTimer);
  const contBtn = document.getElementById('btnTitleContinue');
  if (hasSavedMatch()) {
    contBtn.textContent = 'CONTINUE';
    contBtn.style.display = 'block';
  } else {
    contBtn.textContent = 'PLAY NOW';
    contBtn.style.display = 'block';
  }
  document.getElementById('titleScreen').classList.remove('hidden');
}

function hideTitleScreen() {
  document.getElementById('titleScreen').classList.add('hidden');
}

function continueSavedGame() {
  getAudioCtx();
  playTone(620, 0.08, 'triangle', 0.14);
  if (!hasSavedMatch()) {
    startConfiguredGame();
    return;
  }
  try {
    const saved = JSON.parse(localStorage.getItem(SAVE_KEY));
    if (saved && Array.isArray(saved.tokens)) {
      activeRule = saved.activeRule || 'classic';
      pawnsPerPlayer = saved.pawnsPerPlayer || 4;
      activePlayers = saved.activePlayers || [0, 1, 2, 3];
      aiPlayers = new Set(saved.aiPlayers || []);
      tokens = saved.tokens;
      currentTurn = saved.currentTurn ?? activePlayers[0];
      boardRotation = saved.boardRotation || 0;
      document.getElementById('boardRotator').style.transform = `rotate(${boardRotation}deg)`;
      document.documentElement.style.setProperty('--board-rot', `${boardRotation}deg`);

      PLAYERS.forEach(p => {
        document.querySelector(`.player-row[data-player="${p.id}"]`).classList.toggle('disabled', !activePlayers.includes(p.id));
      });

      phase = 'ROLL';
      diceValue = null;
      consecutiveSixes = 0;
      movableChoices = [];
      isBonusRoll = false;
      bonusReason = '';

      hideTitleScreen();
      renderTokens();
      updateHud();
      showRightPanel(aiPlayers.has(currentTurn) ? 'none' : 'idle');
      scheduleAiIfNeeded();
      return;
    }
  } catch (_) {}
  startConfiguredGame();
}

function saveAndExitToTitle() {
  saveCurrentMatch();
  closeModal('pauseModal');
  showTitleScreen();
}

function startConfiguredGame() {
  getAudioCtx();
  playTone(640, 0.09, 'triangle', 0.15);
  closeModal('newGameModal');

  activeRule = ngRule;
  pawnsPerPlayer = (ngRule === 'express') ? 2 : 4;
  activePlayers = [];
  aiPlayers = new Set();

  ngSeats.forEach((mode, pid) => {
    if (mode !== 'off') {
      activePlayers.push(pid);
      if (mode.startsWith('cpu')) aiPlayers.add(pid);
    }
  });
  if (activePlayers.length < 2) {
    activePlayers = [0, 2];
    aiPlayers = new Set([2]);
  }

  PLAYERS.forEach(p => {
    document.querySelector(`.player-row[data-player="${p.id}"]`).classList.toggle('disabled', !activePlayers.includes(p.id));
  });

  clearTimeout(aiTimer);
  // Build tokens per mode:
  // - Classic: 4 pawns in base (-1)
  // - Express: 2 pawns per color in base (-1)
  // - Adventure: 2 pawns already in play (step 0 & step 8 safe star), 2 in base (-1)
  tokens = PLAYERS.map(p => {
    const arr = [];
    for (let idx = 0; idx < pawnsPerPlayer; idx++) {
      let startStep = -1;
      if (activeRule === 'adventure' && (idx === 0 || idx === 1)) {
        startStep = idx === 0 ? 0 : 8;
      }
      arr.push({ player: p.id, idx, step: startStep });
    }
    return arr;
  });

  // Clear old DOM tokens before re-rendering
  document.getElementById('tokenLayer').innerHTML = '';

  currentTurn = activePlayers[0];
  diceValue = null;
  phase = 'ROLL';
  consecutiveSixes = 0;
  movableChoices = [];
  isBonusRoll = false;
  bonusReason = '';

  saveCurrentMatch();
  hideTitleScreen();
  renderTokens();
  updateHud();
  showRightPanel(aiPlayers.has(currentTurn) ? 'none' : 'idle');
  scheduleAiIfNeeded();
}

/* ── COORDINATE & MOVE ENGINE ────────────────────────────────────────────── */
function showRightPanel(which) {
  document.getElementById('rightIdleBox').classList.toggle('visible', which === 'idle');
  document.getElementById('rightResultBox').classList.toggle('visible', which === 'result');
  document.getElementById('rightChooseBox').classList.toggle('visible', which === 'choose');
}

function getTokenGridCoord(playerId, tokenIdx, step) {
  if (step === -1) { const [r, c] = BASE_SLOTS[playerId][tokenIdx]; return { row: r, col: c }; }
  if (step >= 0 && step <= 50) {
    const [r, c] = MAIN_TRACK[(PLAYERS[playerId].startOffset + step) % 52];
    return { row: r + 0.5, col: c + 0.5 };
  }
  if (step >= 51 && step <= 55) {
    const [r, c] = HOME_STRETCH[playerId][step - 51];
    return { row: r + 0.5, col: c + 0.5 };
  }
  const [r, c] = HOME_FINISH_SLOTS[playerId][tokenIdx];
  return { row: r, col: c };
}

function getGlobalTrackIndex(playerId, step) {
  if (step < 0 || step > 50) return -1;
  return (PLAYERS[playerId].startOffset + step) % 52;
}

function findCapturedOpponentAt(playerId, targetStep) {
  if (targetStep < 0 || targetStep > 50) return null;
  const gIdx = getGlobalTrackIndex(playerId, targetStep);
  if (appSettings.safeStars && SAFE_TRACK_INDICES.has(gIdx)) return null;
  for (const oppId of activePlayers) {
    if (oppId === playerId) continue;
    for (const oppTk of tokens[oppId]) {
      if (oppTk.step >= 0 && oppTk.step <= 50 && getGlobalTrackIndex(oppId, oppTk.step) === gIdx) {
        return oppId;
      }
    }
  }
  return null;
}

function buildMovableChoices(playerId, roll) {
  const choices = [];
  let addedBaseChoice = false;
  tokens[playerId].forEach(tk => {
    if (tk.step === -1) {
      if (roll === 6 && !addedBaseChoice) {
        addedBaseChoice = true;
        choices.push({ tokenIdx: tk.idx, label: 'Leave base', type: 'base', targetOppId: null });
      }
    } else if (tk.step < 56) {
      const canFinish = appSettings.exactRoll ? (tk.step + roll <= 56) : true;
      if (!canFinish) return;
      const nextStep = Math.min(56, tk.step + roll);
      if (nextStep === 56) {
        choices.push({ tokenIdx: tk.idx, label: 'Reach home', type: 'home', targetOppId: null });
      } else {
        const oppId = findCapturedOpponentAt(playerId, nextStep);
        if (oppId !== null) {
          choices.push({ tokenIdx: tk.idx, label: 'Capture', type: 'capture', targetOppId: oppId });
        } else if (nextStep <= 50 && SAFE_TRACK_INDICES.has(getGlobalTrackIndex(playerId, nextStep))) {
          choices.push({ tokenIdx: tk.idx, label: 'Safe star', type: 'safe', targetOppId: null });
        } else {
          choices.push({ tokenIdx: tk.idx, label: `Move +${roll}`, type: 'move', targetOppId: null });
        }
      }
    }
  });
  return choices;
}

function renderTokens(hoppingKey = null) {
  const layer = document.getElementById('tokenLayer');
  const sameColorCellMap = new Map();
  const anyColorCellMap = new Map();

  activePlayers.forEach(pid => {
    tokens[pid].forEach(tk => {
      if (tk.step >= 0 && tk.step <= 55) {
        const pos = getTokenGridCoord(pid, tk.idx, tk.step);
        const cellKey = `${pos.row.toFixed(1)},${pos.col.toFixed(1)}`;
        const scKey = `${pid}:${cellKey}`;
        if (!sameColorCellMap.has(scKey)) sameColorCellMap.set(scKey, []);
        sameColorCellMap.get(scKey).push(tk.idx);
        if (!anyColorCellMap.has(cellKey)) anyColorCellMap.set(cellKey, new Set());
        anyColorCellMap.get(cellKey).add(pid);
      }
    });
  });

  const colorOffsets = [[-0.17, -0.13], [0.17, -0.13], [-0.17, 0.15], [0.17, 0.15]];
  const showChoiceNums = (phase === 'SELECT' && !aiPlayers.has(currentTurn) && movableChoices.length > 1);

  activePlayers.forEach(pid => {
    tokens[pid].forEach(tk => {
      const id = `tk-${pid}-${tk.idx}`;
      let el = document.getElementById(id);
      if (!el) {
        el = document.createElement('div');
        el.id = id;
        el.className = 'token-wrap';
        el.innerHTML = `<div class="token-upright">
          <div class="token-ring"></div><div class="token-shadow"></div>
          <img class="token-img" src="${PLAYERS[pid].pin}" alt="">
          <span class="choice-num-badge"></span><span class="stack-badge"></span>
        </div>`;
        el.addEventListener('click', () => onTokenClick(pid, tk.idx));
        layer.appendChild(el);
      }

      const pos = getTokenGridCoord(pid, tk.idx, tk.step);
      let row = pos.row, col = pos.col;
      let isMultiColorStacked = false, stackCount = 1, isTopOfStack = true;

      if (tk.step >= 0 && tk.step <= 55) {
        const cellKey = `${pos.row.toFixed(1)},${pos.col.toFixed(1)}`;
        const scList = sameColorCellMap.get(`${pid}:${cellKey}`) || [tk.idx];
        stackCount = scList.length;
        isTopOfStack = (scList[scList.length - 1] === tk.idx);
        const colorsHere = Array.from(anyColorCellMap.get(cellKey) || [pid]);
        if (colorsHere.length > 1) {
          isMultiColorStacked = true;
          const [ox, oy] = colorOffsets[colorsHere.indexOf(pid) % colorOffsets.length];
          col += ox; row += oy;
        }
      }

      const choiceIndex = (phase === 'SELECT' && pid === currentTurn && !aiPlayers.has(pid))
        ? movableChoices.findIndex(c => c.tokenIdx === tk.idx) : -1;
      const isMovable = choiceIndex !== -1;

      el.style.left = `${(col / 15) * 100}%`;
      el.style.top  = `${(row / 15) * 100}%`;
      el.style.zIndex = Math.round(row * 2) + (pid === currentTurn ? 16 : 6) + (isTopOfStack ? 2 : 0);

      el.classList.toggle('in-base', tk.step === -1);
      el.classList.toggle('in-home', tk.step === 56);
      el.classList.toggle('stacked', isMultiColorStacked);
      el.classList.toggle('movable', isMovable);
      el.classList.toggle('hopping', hoppingKey === `${pid}-${tk.idx}`);

      const numBadge = el.querySelector('.choice-num-badge');
      if (showChoiceNums && isMovable) {
        numBadge.textContent = String(choiceIndex + 1);
        el.classList.add('has-choice-num');
      } else {
        el.classList.remove('has-choice-num');
      }

      const stackBadge = el.querySelector('.stack-badge');
      if (stackCount > 1 && isTopOfStack) {
        stackBadge.textContent = `×${stackCount}`;
        el.classList.add('show-stack-badge');
      } else {
        el.classList.remove('show-stack-badge');
      }
    });
  });
}

function updateHud() {
  const p = PLAYERS[currentTurn];
  const isAi = aiPlayers.has(currentTurn);
  const turnAv = document.getElementById('turnAvatarImg');
  const turnPin = document.getElementById('turnPinImg');
  if (p.avatar) {
    turnAv.src = p.avatar; turnAv.style.display = 'block'; turnPin.style.display = 'none';
  } else {
    turnAv.style.display = 'none'; turnPin.style.display = 'block'; turnPin.src = p.pin;
  }

  document.getElementById('turnText').textContent =
    (currentTurn === 0 && !isAi) ? 'Your turn!' : `${p.name}'s turn`;

  PLAYERS.forEach(pl => {
    const done = tokens[pl.id] ? tokens[pl.id].filter(t => t.step === 56).length : 0;
    document.getElementById(`pScore${pl.id}`).textContent = `${done} / ${pawnsPerPlayer}`;
    document.querySelector(`.player-row[data-player="${pl.id}"]`).classList.toggle('active', pl.id === currentTurn);
  });

  const rollBtn = document.getElementById('rollBtn');
  rollBtn.disabled = !(phase === 'ROLL' && !isAi);
  rollBtn.textContent = isBonusRoll ? 'ROLL AGAIN' : 'ROLL DICE';

  const hintEl = document.getElementById('diceHint');
  if (isBonusRoll && bonusReason) hintEl.textContent = bonusReason;
  else if (phase === 'ROLL' && !isAi) {
    const allInBase = tokens[currentTurn].every(t => t.step === -1 || t.step === 56);
    hintEl.textContent = allInBase ? 'Roll a six to leave the base' : '';
  } else hintEl.textContent = '';
}

function renderChoiceCards(rollVal) {
  const grid = document.getElementById('choiceCardsGrid');
  grid.innerHTML = '';
  movableChoices.forEach((choice, i) => {
    const card = document.createElement('button');
    card.className = 'choice-card'; card.type = 'button';
    let iconHtml = `<img src="${PLAYERS[currentTurn].pin}" alt="">`;
    if (choice.type === 'capture' && choice.targetOppId !== null) iconHtml = `<img src="${PLAYERS[choice.targetOppId].pin}" alt="Capture">`;
    else if (choice.type === 'base') iconHtml = `<div class="home-circle">🏠</div>`;
    else if (choice.type === 'home') iconHtml = `<div class="home-circle" style="background:#d97706;">⭐</div>`;
    else if (choice.type === 'safe') iconHtml = `<div class="home-circle" style="background:#059669;">★</div>`;
    card.innerHTML = `<span class="choice-card-num">${i + 1}</span>
      <div class="choice-card-icon">${iconHtml}</div>
      <div class="choice-card-label">${choice.label}</div>`;
    card.addEventListener('click', () => { if (phase === 'SELECT') moveToken(currentTurn, choice.tokenIdx, diceValue); });
    grid.appendChild(card);
  });
  document.getElementById('chooseMiniDie').innerHTML = renderDiceFaceHtml(rollVal);
  showRightPanel('choose');
}

function showResultPanel(playerId, val, suffix = '') {
  document.getElementById('resultDieFace').innerHTML = renderDiceFaceHtml(val);
  const who = (playerId === 0 && !aiPlayers.has(0)) ? 'You' : PLAYERS[playerId].name;
  document.getElementById('resultCaption').textContent = `${who} rolled ${val}${suffix}`;
  showRightPanel('result');
}

let toastTimer = null;
function showBoardToast(msg) {
  const el = document.getElementById('boardToast');
  el.textContent = msg; el.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 1400);
}

/* ── 3D BOARD DICE ROLL ──────────────────────────────────────────────────── */
function onRollButtonClick() {
  if (phase !== 'ROLL' || aiPlayers.has(currentTurn)) return;
  getAudioCtx();
  executeRoll();
}

async function executeRoll() {
  if (phase !== 'ROLL') return;
  phase = 'ROLLING';
  showRightPanel('none');

  const finalVal = Math.floor(Math.random() * 6) + 1;
  const layer = document.getElementById('boardDiceLayer');
  const cube = document.getElementById('boardCube3d');
  const shadow = document.getElementById('boardDiceShadow');
  const speedMs = appSettings.animations === 'Fast' ? 40 : 66;

  layer.classList.add('active');
  cube.classList.add('tumbling');

  let rx = 0, ry = 0;
  for (let i = 0; i < 8; i++) {
    rx += 120 + Math.floor(Math.random() * 90);
    ry += 140 + Math.floor(Math.random() * 90);
    const bounceY = (i % 2 === 0) ? -22 : 4;
    const scale = (i % 2 === 0) ? 1.15 : 0.96;
    cube.style.transform = `translateY(${bounceY}px) scale(${scale}) rotateX(${rx}deg) rotateY(${ry}deg)`;
    shadow.style.transform = `translateY(38px) scale(${i % 2 === 0 ? 0.72 : 1.05})`;
    playDiceTick();
    await sleep(speedMs);
  }

  cube.classList.remove('tumbling');
  const target = CUBE_FACE_ROT[finalVal];
  const baseX = Math.round(rx / 360) * 360, baseY = Math.round(ry / 360) * 360;
  cube.style.transform = `translateY(0px) scale(1.06) rotateX(${baseX + target.x}deg) rotateY(${baseY + target.y}deg)`;
  shadow.style.transform = `translateY(38px) scale(1)`;
  playDiceLand(finalVal);
  diceValue = finalVal;

  await sleep(appSettings.animations === 'Fast' ? 220 : 350);
  layer.classList.remove('active');
  onDiceLanded(finalVal);
}

function onDiceLanded(val) {
  if (val === 6 && appSettings.threeSixes) {
    consecutiveSixes++;
    if (consecutiveSixes >= 3) {
      consecutiveSixes = 0;
      showResultPanel(currentTurn, val, ' (3 sixes — skipped)');
      showBoardToast('Three 6s in a row! Turn skipped');
      setTimeout(() => advanceTurn(), 900);
      return;
    }
  } else {
    consecutiveSixes = 0;
  }

  movableChoices = buildMovableChoices(currentTurn, val);
  if (movableChoices.length === 0) {
    showResultPanel(currentTurn, val);
    setTimeout(() => advanceTurn(), 780);
    return;
  }

  phase = 'SELECT';
  renderTokens();

  if (aiPlayers.has(currentTurn)) {
    showResultPanel(currentTurn, val);
    aiTimer = setTimeout(() => {
      const chosen = pickAiMove(currentTurn, movableChoices, val);
      moveToken(currentTurn, chosen.tokenIdx, val);
    }, appSettings.animations === 'Fast' ? 260 : 440);
  } else if (movableChoices.length === 1 && appSettings.autoMove) {
    showResultPanel(currentTurn, val);
    setTimeout(() => {
      if (phase === 'SELECT') moveToken(currentTurn, movableChoices[0].tokenIdx, val);
    }, 300);
  } else {
    renderChoiceCards(val);
  }
}

function onTokenClick(playerId, tokenIdx) {
  if (phase !== 'SELECT' || playerId !== currentTurn || aiPlayers.has(playerId)) return;
  const direct = movableChoices.find(c => c.tokenIdx === tokenIdx);
  if (direct) { moveToken(playerId, direct.tokenIdx, diceValue); return; }
  if (tokens[playerId][tokenIdx].step === -1 && diceValue === 6) {
    moveToken(playerId, tokenIdx, diceValue);
  }
}

async function moveToken(playerId, tokenIdx, roll) {
  phase = 'ANIMATING';
  movableChoices = [];
  const tk = tokens[playerId][tokenIdx];
  const stepDelay = appSettings.animations === 'Fast' ? 95 : 155;

  if (tk.step === -1 && roll === 6) {
    tk.step = 0;
    playLeaveBase();
    renderTokens(`${playerId}-${tokenIdx}`);
    await sleep(220);
    renderTokens();
    saveCurrentMatch();
    grantBonusTurn('A six!');
    return;
  }

  const stepsToMove = Math.min(roll, 56 - tk.step);
  for (let s = 1; s <= stepsToMove; s++) {
    tk.step += 1;
    playStepHop(s);
    renderTokens(`${playerId}-${tokenIdx}`);
    await sleep(stepDelay);
  }
  renderTokens();

  if (tk.step === 56) {
    playHomeFinish();
    renderTokens();
    updateHud();
    if (tokens[playerId].filter(t => t.step === 56).length === pawnsPerPlayer) {
      phase = 'OVER';
      clearSavedMatch();
      updateRecords({ matches: 1, wins: (playerId === 0 && !aiPlayers.has(0)) ? 1 : 0 });
      playVictoryFanfare();
      showVictory(playerId);
      return;
    }
    showBoardToast(`⭐ ${PLAYERS[playerId].name} reached Home!`);
    saveCurrentMatch();
    grantBonusTurn('Home bonus!');
    return;
  }

  let capturedAny = false;
  if (tk.step >= 0 && tk.step <= 50) {
    const myGlobal = getGlobalTrackIndex(playerId, tk.step);
    if (appSettings.safeStars && SAFE_TRACK_INDICES.has(myGlobal)) {
      playSafeChime();
    } else {
      activePlayers.forEach(oppId => {
        if (oppId === playerId) return;
        tokens[oppId].forEach(oppTk => {
          if (oppTk.step >= 0 && oppTk.step <= 50 && getGlobalTrackIndex(oppId, oppTk.step) === myGlobal) {
            oppTk.step = -1;
            capturedAny = true;
          }
        });
      });
    }
  }

  if (capturedAny) {
    if (playerId === 0 && !aiPlayers.has(0)) updateRecords({ captures: 1 });
    playCaptureSound();
    renderTokens();
    showBoardToast(`💥 ${PLAYERS[playerId].name} captured a pawn!`);
    await sleep(320);
    saveCurrentMatch();
    grantBonusTurn('Captured!');
    return;
  }

  if (roll === 6) {
    saveCurrentMatch();
    grantBonusTurn('A six!');
    return;
  }

  advanceTurn();
}

function grantBonusTurn(reason) {
  phase = 'ROLL';
  isBonusRoll = true;
  bonusReason = reason;
  updateHud();
  if (!aiPlayers.has(currentTurn)) showRightPanel('idle');
  scheduleAiIfNeeded();
}

function advanceTurn() {
  consecutiveSixes = 0;
  isBonusRoll = false;
  bonusReason = '';
  const idx = activePlayers.indexOf(currentTurn);
  currentTurn = activePlayers[(idx + 1) % activePlayers.length];
  phase = 'ROLL';
  movableChoices = [];
  saveCurrentMatch();
  renderTokens();
  updateHud();
  if (!aiPlayers.has(currentTurn)) showRightPanel('idle');
  scheduleAiIfNeeded();
}

function pickAiMove(playerId, choices, roll) {
  let best = choices[0], bestScore = -999;
  for (const c of choices) {
    const tk = tokens[playerId][c.tokenIdx];
    let score = 0;
    if (c.type === 'home') score += 210;
    else if (c.type === 'capture') score += 150;
    else if (c.type === 'base') score += 80;
    else if (c.type === 'safe') score += 50;
    if (tk.step <= 50 && tk.step + roll >= 51) score += 90;
    score += Math.max(0, tk.step) * 0.7 + Math.random() * 6;
    if (score > bestScore) { bestScore = score; best = c; }
  }
  return best;
}

function scheduleAiIfNeeded() {
  clearTimeout(aiTimer);
  if (phase === 'ROLL' && aiPlayers.has(currentTurn) && document.getElementById('titleScreen').classList.contains('hidden')) {
    aiTimer = setTimeout(() => executeRoll(), appSettings.animations === 'Fast' ? 400 : 650);
  }
}

/* ── MODALS & KEYBOARD SHORTCUTS ─────────────────────────────────────────── */
function openModal(id) {
  playTone(540, 0.06, 'sine', 0.1);
  document.getElementById(id).classList.add('open');
}
function closeModal(id) {
  playTone(420, 0.06, 'sine', 0.1);
  document.getElementById(id).classList.remove('open');
}
function showVictory(winnerId) {
  const w = PLAYERS[winnerId];
  document.getElementById('victoryTitle').textContent =
    (winnerId === 0 && !aiPlayers.has(0)) ? 'You Won!' : `${w.name} Wins!`;
  document.getElementById('victorySub').textContent = `All ${pawnsPerPlayer} ${w.name} pawns reached the center Star!`;
  openModal('victoryModal');
}
function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }

document.addEventListener('keydown', (e) => {
  const titleOpen = !document.getElementById('titleScreen').classList.contains('hidden');
  const openModals = document.querySelectorAll('.modal-backdrop.open');
  if (e.key === 'Escape') {
    if (openModals.length > 0) {
      openModals[openModals.length - 1].classList.remove('open');
    } else if (!titleOpen) {
      openModal('pauseModal');
    }
    return;
  }
  if (titleOpen || openModals.length > 0) return;

  if (e.key === 'r' || e.key === 'R') {
    rotateBoard();
  } else if (e.key === ' ' || e.key === 'Enter') {
    e.preventDefault();
    if (phase === 'ROLL') onRollButtonClick();
    else if (phase === 'SELECT' && movableChoices.length > 0) moveToken(currentTurn, movableChoices[0].tokenIdx, diceValue);
  } else if (['1', '2', '3', '4'].includes(e.key) && phase === 'SELECT') {
    const idx = Number(e.key) - 1;
    if (movableChoices[idx]) moveToken(currentTurn, movableChoices[idx].tokenIdx, diceValue);
  }
});

/* ── BOOTSTRAP ───────────────────────────────────────────────────────────── */
const svgMarkup = buildLudoBoardSvgMarkup();
document.getElementById('boardSvg').innerHTML = svgMarkup;
document.getElementById('previewBoardSvg').innerHTML = svgMarkup;
initCubeFaces();
syncSettingsUI();
hydrateLivePlayers();
renderNgSeats();
showTitleScreen();
</script>
</body>
</html>
