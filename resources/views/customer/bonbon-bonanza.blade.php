<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>BonBon Bonanza™</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700;800&family=Nunito:wght@600;700;800;900&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  :root {
    --bg-dark-portal: #161e31;
    --topbar-bg: #1e293b;
    --gold-accent: #f59e0b;
    --gold-active: #eab308;
    --waffle-gold: #f3a027;
    --waffle-border: #b86208;
    --candy-pink: #ff2d87;
    --candy-purple: #3e0e64;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; user-select: none; -webkit-tap-highlight-color: transparent; }
  
  html, body {
    width: 100%;
    height: 100%;
    overflow: hidden;
    background: var(--bg-dark-portal);
    font-family: 'Nunito', sans-serif;
    color: #fff;
    display: flex;
    flex-direction: column;
  }

  /* Portal Top Navigation Bar */
  .casino-top-bar {
    width: 100%;
    height: 44px;
    background: var(--topbar-bg);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 16px;
    z-index: 100;
    flex-shrink: 0;
  }

  .casino-top-left {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .game-brand-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Fredoka', sans-serif;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.3px;
  }
  .brand-cherry-icon {
    font-size: 17px;
    color: #ff2d87;
  }

  /* Play For Real Money Toggle */
  .real-money-toggle-group {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
  }
  .toggle-track-slot {
    width: 38px;
    height: 20px;
    background: #334155;
    border-radius: 999px;
    position: relative;
    transition: background 0.25s;
    border: 1px solid rgba(255, 255, 255, 0.15);
  }
  .toggle-thumb-slot {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 14px;
    height: 14px;
    background: #94a3b8;
    border-radius: 50%;
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.25s;
  }
  .real-money-toggle-group.is-real .toggle-track-slot {
    background: #10b981;
  }
  .real-money-toggle-group.is-real .toggle-thumb-slot {
    transform: translateX(18px);
    background: #fff;
  }
  .real-money-toggle-text {
    font-size: 11px;
    font-weight: 800;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.6px;
  }
  .real-money-toggle-group.is-real .real-money-toggle-text {
    color: #6ee7b7;
  }

  .casino-top-right {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .top-icon-tool {
    color: #94a3b8;
    font-size: 15px;
    cursor: pointer;
    transition: color 0.15s, transform 0.15s;
    background: none;
    border: none;
  }
  .top-icon-tool:hover { color: #fff; transform: scale(1.1); }

  /* =========================================================
     GAME VIEWPORT STAGE (16:9 Landscape Canvas)
     NO TOP BAR ON LANDSCAPE! Pure Landscape View
     ========================================================= */
  .game-stage-wrapper {
    flex: 1;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    background: #0f172a;
  }

  .game-aspect-viewport {
    position: relative;
    width: 100%;
    max-width: 1280px;
    height: 100%;
    max-height: 720px;
    aspect-ratio: 16 / 9;
    background-image: url("{{ asset('bonbon-bonanza/bg_landscape.jpg') }}");
    background-size: cover;
    background-position: center bottom;
    background-repeat: no-repeat;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.8);
    overflow: hidden;
  }

  /* Clean Floating Speaker Button (Top-Left of Game Canvas) */
  .game-speaker-btn {
    position: absolute;
    top: 14px;
    left: 18px;
    color: #fff;
    font-size: 22px;
    cursor: pointer;
    z-index: 60;
    background: none;
    border: none;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.8));
    transition: transform 0.15s;
  }
  .game-speaker-btn:hover { transform: scale(1.15); }

  /* Animated Kawaii Marshmallow Ghost Characters */
  .ghost-char-left {
    position: absolute;
    bottom: 8%;
    left: 20%;
    width: 60px;
    height: 70px;
    z-index: 10;
    pointer-events: none;
    animation: ghostFloatAnim 3.8s ease-in-out infinite;
  }
  .ghost-char-center {
    position: absolute;
    bottom: 2%;
    left: 55%;
    width: 90px;
    height: 100px;
    z-index: 10;
    pointer-events: none;
    animation: ghostFloatAnim 3.2s ease-in-out infinite reverse;
  }
  @keyframes ghostFloatAnim {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-7px); }
  }

  /* Kawaii Blinking Eyes */
  .ghost-eyes-row {
    position: absolute;
    top: 36%;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 14px;
  }
  .ghost-single-eye {
    width: 9px;
    height: 13px;
    background: #1f102a;
    border-radius: 50%;
    position: relative;
    animation: eyeBlinkAnim 3.6s infinite;
  }
  .ghost-single-eye::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 4px;
    height: 4px;
    background: #fff;
    border-radius: 50%;
  }
  @keyframes eyeBlinkAnim {
    0%, 93%, 100% { transform: scaleY(1); }
    96% { transform: scaleY(0.08); }
  }
  .ghost-mouth-curve {
    position: absolute;
    top: 56%;
    left: 50%;
    transform: translateX(-50%);
    width: 14px;
    height: 8px;
    background: #ff5277;
    border-radius: 0 0 14px 14px;
  }

  /* =========================================================
     SLOT REEL CABINET (Matches Screenshot 1 & 3)
     ========================================================= */
  .cabinet-center-hub {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 92%;
    max-width: 470px;
    z-index: 30;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .waffle-cabinet-box {
    position: relative;
    width: 100%;
    background: linear-gradient(145deg, #f3a027 0%, #d87d10 100%);
    border: 5px solid var(--waffle-border);
    border-radius: 24px;
    padding: 8px 8px 10px;
    box-shadow: 0 18px 45px rgba(0, 0, 0, 0.75), inset 0 2px 0 rgba(255, 255, 255, 0.5), 0 0 0 2px #fde68a;
  }

  /* Top Whipped Cream Header with Cherries, Cane, Logo & Win Banner */
  .waffle-cream-header {
    position: absolute;
    top: -24px;
    left: 50%;
    transform: translateX(-50%);
    width: 86%;
    height: 42px;
    background: #fffdf7;
    border-radius: 30px 30px 18px 18px;
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.35), inset 0 -3px 0 #fde68a;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 35;
    transition: all 0.3s;
  }

  .cane-decor-left {
    position: absolute;
    left: -20px;
    top: -10px;
    font-size: 28px;
    transform: rotate(-24deg);
    filter: drop-shadow(0 3px 5px rgba(0,0,0,0.3));
  }
  .cherry-decor-left {
    position: absolute;
    left: 14%;
    top: -14px;
    font-size: 22px;
    filter: drop-shadow(0 3px 5px rgba(0,0,0,0.3));
  }
  .peppermint-decor-right {
    position: absolute;
    right: 14%;
    top: -12px;
    font-size: 20px;
    filter: drop-shadow(0 3px 5px rgba(0,0,0,0.3));
    animation: rotateSpiral 8s linear infinite;
  }

  /* Default 3D BonBon Bonanza Logo */
  .cabinet-3d-logo {
    font-family: 'Fredoka', sans-serif;
    font-size: clamp(20px, 4vw, 25px);
    font-weight: 800;
    letter-spacing: 0.5px;
    background: linear-gradient(180deg, #ff007f 0%, #ffc820 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    filter: drop-shadow(0 2px 2px rgba(255, 255, 255, 0.9)) drop-shadow(0 3px 6px rgba(180, 20, 80, 0.8));
    line-height: 1;
    margin-top: 2px;
    transition: opacity 0.25s, transform 0.25s;
  }

  /* Top Win Golden Pill Banner (Audio & Screenshot 1: Replaces logo on win!) */
  .top-win-pill-banner {
    position: absolute;
    top: 4px;
    left: 50%;
    transform: translateX(-50%) scale(0.6);
    background: linear-gradient(180deg, #fef08a 0%, #fde047 50%, #eab308 100%);
    border: 3px solid #b45309;
    border-radius: 999px;
    padding: 3px 32px;
    font-family: 'Fredoka', sans-serif;
    font-size: 22px;
    font-weight: 800;
    color: #6b105a;
    text-shadow: 0 1px 0 rgba(255, 255, 255, 0.8);
    box-shadow: 0 6px 16px rgba(180, 83, 9, 0.6), inset 0 2px 0 #fff;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    white-space: nowrap;
    z-index: 40;
  }
  .waffle-cream-header.is-win-state .cabinet-3d-logo {
    opacity: 0;
    transform: scale(0.6);
  }
  .waffle-cream-header.is-win-state .top-win-pill-banner {
    opacity: 1;
    transform: translateX(-50%) scale(1);
  }

  /* 6 Columns x 5 Rows Grid */
  .grid-royal-purple {
    margin-top: 14px;
    width: 100%;
    background: rgba(56, 12, 94, 0.94);
    border-radius: 16px;
    border: 2px solid rgba(255, 214, 107, 0.4);
    box-shadow: inset 0 0 25px rgba(0, 0, 0, 0.85);
    padding: 6px;
    position: relative;
    overflow: hidden;
  }

  .slot-grid-matrix {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    grid-template-rows: repeat(5, 1fr);
    gap: 4px;
    width: 100%;
    aspect-ratio: 6 / 5;
  }

  .grid-candy-cell {
    background: rgba(255, 255, 255, 0.04);
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: visible;
  }

  .cell-sym-img {
    width: 86%;
    height: 86%;
    object-fit: contain;
    filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.45));
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    pointer-events: none;
  }

  /* SCATTER Lollipop Animation with Rotating Swirl Behind Text */
  .cell-scatter-unit {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .scatter-rotating-spiral {
    position: absolute;
    width: 82%;
    height: 82%;
    border-radius: 50%;
    background: conic-gradient(from 0deg, #ff1493, #ffd700, #00e5ff, #ff1493);
    animation: rotateSpiral 3s linear infinite;
    opacity: 0.85;
    filter: blur(1.5px);
    z-index: 1;
  }
  @keyframes rotateSpiral {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .scatter-main-img {
    position: relative;
    z-index: 2;
    filter: drop-shadow(0 4px 10px rgba(255, 20, 147, 0.75));
    animation: scatterPulseAnim 1.6s ease-in-out infinite alternate;
  }
  @keyframes scatterPulseAnim {
    0% { transform: scale(0.96); }
    100% { transform: scale(1.06); }
  }

  /* Multiplier Jelly Badge in Cell */
  .cell-multiplier-unit {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .cell-multiplier-badge {
    position: absolute;
    font-family: 'Fredoka', sans-serif;
    font-size: clamp(14px, 3.2vw, 17px);
    font-weight: 800;
    color: #fff;
    text-shadow: 0 0 6px #ff007f, 0 2px 4px #000, 0 0 12px #ffc820;
    z-index: 5;
    letter-spacing: -0.5px;
    animation: multBounceAnim 1.2s infinite alternate ease-in-out;
  }
  @keyframes multBounceAnim {
    0% { transform: scale(0.92); }
    100% { transform: scale(1.15); }
  }

  /* =========================================================
     MOTION GRAPHICS SPIN & TUMBLE CASCADE ANIMATIONS
     ========================================================= */
  /* Drop Down on Spin Out */
  .grid-candy-cell.reel-drop-out {
    animation: reelDropOut 0.28s cubic-bezier(0.5, 0, 0.75, 0) forwards;
  }
  @keyframes reelDropOut {
    0% { transform: translateY(0) scaleY(1); opacity: 1; filter: blur(0); }
    100% { transform: translateY(130%) scaleY(1.4); opacity: 0; filter: blur(8px); }
  }

  /* Tumble In with Elastic Candy Bounce */
  .grid-candy-cell.reel-tumble-in {
    animation: reelTumbleIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
  }
  @keyframes reelTumbleIn {
    0% { transform: translateY(-130%) scaleY(1.3); opacity: 0; filter: blur(6px); }
    70% { transform: translateY(8%) scaleY(0.95); opacity: 1; filter: blur(0); }
    88% { transform: translateY(-3%) scaleY(1.02); }
    100% { transform: translateY(0) scaleY(1); opacity: 1; filter: blur(0); }
  }

  /* Sparkling Win Star Effect (Screenshot 1) */
  .grid-candy-cell.is-win-pulse {
    animation: cellWinGlow 0.5s ease-in-out infinite alternate;
    z-index: 20;
    border-color: #ffd66b;
  }
  .grid-candy-cell.is-win-pulse::after {
    content: '✨';
    position: absolute;
    top: -6px;
    right: -6px;
    font-size: 18px;
    animation: sparkleSpin 0.8s linear infinite;
  }
  @keyframes sparkleSpin {
    0% { transform: scale(0.7) rotate(0deg); opacity: 0.6; }
    50% { transform: scale(1.3) rotate(180deg); opacity: 1; }
    100% { transform: scale(0.7) rotate(360deg); opacity: 0.6; }
  }
  @keyframes cellWinGlow {
    0% { transform: scale(1); filter: brightness(1.1) drop-shadow(0 0 10px #ffd66b); }
    100% { transform: scale(1.22); filter: brightness(1.4) drop-shadow(0 0 24px #ff2d87); }
  }

  .grid-candy-cell.is-pop-blast {
    animation: cellPopBlast 0.35s forwards cubic-bezier(0.175, 0.885, 0.32, 1.275);
  }
  @keyframes cellPopBlast {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.4) rotate(15deg); opacity: 0.9; }
    100% { transform: scale(0); opacity: 0; }
  }

  /* Flying Fish / Candy Leap Particles from Win Cells to Top Banner */
  .flying-leap-particle {
    position: absolute;
    top: 0;
    left: 0;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 35%, #ffffff 0%, #ffd66b 45%, #f59e0b 80%, #ff2d87 100%);
    box-shadow: 0 0 18px #ffd66b, 0 0 32px #ff2d87, inset 0 2px 3px #fff;
    pointer-events: none;
    z-index: 120;
    will-change: transform, opacity;
  }
  .flying-leap-particle::after {
    content: '✦';
    position: absolute;
    top: -5px;
    right: -5px;
    font-size: 13px;
    color: #fff;
    text-shadow: 0 0 8px #ffd66b, 0 0 14px #ff2d87;
    animation: rotateSpiral 1.2s linear infinite;
  }

  .top-win-pill-banner.is-bumped {
    animation: winBannerBumpAnim 0.24s cubic-bezier(0.34, 1.56, 0.64, 1);
  }
  @keyframes winBannerBumpAnim {
    0% { transform: translateX(-50%) scale(1); }
    50% { transform: translateX(-50%) scale(1.18); filter: brightness(1.3) drop-shadow(0 0 20px #ffd66b); }
    100% { transform: translateX(-50%) scale(1); }
  }

  /* Under-Cabinet Feature Buttons (Ante Bet & Bonus) */
  .cabinet-bottom-row {
    width: 100%;
    margin-top: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  .btn-ante-bet-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #0284c7, #0369a1);
    border: 3px solid #7dd3fc;
    border-radius: 999px;
    padding: 3px 12px;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(2, 132, 199, 0.45);
    transition: transform 0.15s, filter 0.15s;
  }
  .btn-ante-bet-pill:hover { transform: scale(1.03); filter: brightness(1.1); }
  .ante-slider-switch {
    width: 32px;
    height: 18px;
    background: rgba(0, 0, 0, 0.4);
    border-radius: 999px;
    position: relative;
    border: 1px solid rgba(255, 255, 255, 0.4);
  }
  .ante-slider-knob {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #fff;
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.25s;
  }
  .btn-ante-bet-pill.is-active-ante {
    background: linear-gradient(135deg, #10b981, #059669);
    border-color: #6ee7b7;
    box-shadow: 0 0 16px rgba(16, 185, 129, 0.6);
  }
  .btn-ante-bet-pill.is-active-ante .ante-slider-knob {
    transform: translateX(14px);
    background: #fef08a;
  }
  .ante-text-label {
    font-family: 'Fredoka', sans-serif;
    font-size: 13px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.5px;
  }
  .ante-question-badge {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 800;
  }

  /* BONUS Button (Using authentic pink button from assets) */
  .btn-bonus-pink-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #ff2d87, #d91b68);
    border: 3px solid #ff94c2;
    border-radius: 999px;
    padding: 5px 20px;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(255, 45, 135, 0.55), inset 0 2px 0 rgba(255, 255, 255, 0.4);
    transition: transform 0.15s, box-shadow 0.15s;
  }
  .btn-bonus-pink-pill:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 24px rgba(255, 45, 135, 0.8);
  }
  .bonus-pill-text {
    font-family: 'Fredoka', sans-serif;
    font-size: 14px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.5px;
  }

  /* =========================================================
     RIGHT CONTROLS DECK (Menu, Turbo, Big Spin, Auto, Bet)
     Matches Screenshot 1 & 3
     ========================================================= */
  .right-side-dock {
    position: absolute;
    right: 28px;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
    z-index: 45;
  }

  .dock-hexagon-btn {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(38, 12, 64, 0.95), rgba(18, 5, 34, 0.98));
    border: 2px solid #ffc820;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.5);
    transition: transform 0.15s, filter 0.15s;
  }
  .dock-hexagon-btn:hover { transform: scale(1.1); filter: brightness(1.2); }
  .dock-hexagon-btn.is-active-turbo {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    box-shadow: 0 0 20px #f59e0b;
    border-color: #fff;
  }

  .dock-circle-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(38, 12, 64, 0.95), rgba(18, 5, 34, 0.98));
    border: 2px solid #ffc820;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.5);
    transition: transform 0.15s, filter 0.15s;
  }
  .dock-circle-btn:hover { transform: scale(1.1); filter: brightness(1.2); }
  .dock-circle-btn.is-active-auto {
    background: linear-gradient(135deg, #10b981, #059669);
    box-shadow: 0 0 20px #10b981;
    border-color: #fff;
  }

  /* Giant Golden Spin Button with Circular Arrows */
  .giant-golden-spin-btn {
    position: relative;
    width: 94px;
    height: 94px;
    border-radius: 50%;
    background: radial-gradient(circle, #ffe169 0%, #eab308 60%, #ca8a04 100%);
    border: 4px solid #fff;
    box-shadow: 0 10px 32px rgba(234, 179, 8, 0.85), inset 0 4px 0 rgba(255, 255, 255, 0.8);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    transition: transform 0.15s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.15s;
  }
  .giant-golden-spin-btn:hover:not(:disabled) {
    transform: scale(1.08);
    box-shadow: 0 14px 40px rgba(234, 179, 8, 0.95);
  }
  .giant-golden-spin-btn:active:not(:disabled) { transform: scale(0.92); }
  .giant-golden-spin-btn:disabled { opacity: 0.65; cursor: not-allowed; }

  .spin-arrow-icon-wrap {
    font-size: 42px;
    color: #fff;
    text-shadow: 0 3px 8px rgba(161, 98, 7, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .giant-golden-spin-btn.is-spinning .spin-arrow-icon-wrap {
    animation: rotateClockwise 0.8s linear infinite;
  }
  @keyframes rotateClockwise {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  .spin-hold-subtext {
    position: absolute;
    bottom: -18px;
    font-family: 'Fredoka', sans-serif;
    font-size: 9px;
    font-weight: 800;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    white-space: nowrap;
    text-shadow: 0 2px 4px rgba(0,0,0,0.85);
  }

  /* =========================================================
     FLOATING HUD AT BOTTOM OF LANDSCAPE (NO SOLID TOP BAR!)
     Matches Screenshot 1 & 3 & 4
     ========================================================= */
  .hud-stat-balance {
    position: absolute;
    bottom: 14px;
    left: 24px;
    z-index: 40;
    display: flex;
    flex-direction: column;
    pointer-events: none;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9), 0 0 10px rgba(0, 0, 0, 0.6);
  }

  .hud-stat-win {
    position: absolute;
    bottom: 14px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 40;
    display: flex;
    flex-direction: column;
    align-items: center;
    pointer-events: none;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9), 0 0 10px rgba(0, 0, 0, 0.6);
  }

  .hud-stat-bet {
    position: absolute;
    bottom: 14px;
    right: 24px;
    z-index: 40;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    pointer-events: none;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9), 0 0 10px rgba(0, 0, 0, 0.6);
  }

  .hud-dim-title {
    font-size: 11px;
    font-weight: 800;
    color: #e2e8f0;
    letter-spacing: 0.4px;
    line-height: 1.1;
  }
  .hud-bold-amount {
    font-family: 'Space Grotesk', sans-serif;
    font-size: clamp(16px, 2.5vw, 21px);
    font-weight: 800;
    color: #fff;
    line-height: 1.1;
  }

  /* =========================================================
     INTRO SPLASH SCREEN (Matches Screenshot 1 & 2)
     Opens initially on load! Clicking Jelly or Scatter enters game!
     ========================================================= */
  .intro-splash-overlay {
    position: absolute;
    inset: 0;
    background: rgba(14, 2, 26, 0.88);
    backdrop-filter: blur(10px);
    z-index: 80;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 16px;
    transition: opacity 0.4s ease, transform 0.4s ease;
  }
  .intro-splash-overlay.is-hidden {
    opacity: 0;
    pointer-events: none;
    transform: scale(1.08);
  }

  .intro-hero-container {
    width: 100%;
    max-width: 740px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 12px;
  }

  .intro-main-headline {
    font-family: 'Fredoka', sans-serif;
    font-size: clamp(24px, 5.5vw, 42px);
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #ffd66b;
    text-shadow: 0 4px 18px rgba(255, 45, 135, 0.85);
  }

  .intro-cards-row {
    width: 100%;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 8px 0;
  }

  .intro-hero-card {
    background: linear-gradient(165deg, rgba(68, 14, 115, 0.85), rgba(30, 6, 56, 0.95));
    border: 2px solid rgba(255, 200, 32, 0.45);
    border-radius: 20px;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    box-shadow: 0 14px 35px rgba(0, 0, 0, 0.65);
    transition: transform 0.2s, border-color 0.2s;
  }
  .intro-hero-card:hover {
    transform: translateY(-5px) scale(1.03);
    border-color: #ffd66b;
  }

  /* Bouncing Hopping Animation */
  .hero-bouncing-unit {
    position: relative;
    width: 105px;
    height: 105px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: heroHopAnim 1.6s ease-in-out infinite alternate;
  }
  @keyframes heroHopAnim {
    0% { transform: translateY(0) scale(1); }
    100% { transform: translateY(-12px) scale(1.06); }
  }

  .hero-sym-pic {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.5));
  }

  .hero-card-headline {
    font-family: 'Fredoka', sans-serif;
    font-size: 16px;
    font-weight: 800;
    color: #ffd66b;
    letter-spacing: 0.5px;
  }
  .hero-card-subtext {
    font-size: 12px;
    color: #e9d5ff;
    font-weight: 700;
    line-height: 1.3;
  }

  /* Multiplier Bell Live Text */
  .bell-multiplier-number {
    position: absolute;
    font-family: 'Fredoka', sans-serif;
    font-size: 26px;
    font-weight: 800;
    color: #fff;
    text-shadow: 0 0 12px #ff007f, 0 3px 6px #000;
    z-index: 5;
    animation: bellNumberPulse 0.9s infinite alternate;
  }
  @keyframes bellNumberPulse {
    0% { transform: scale(0.95); }
    100% { transform: scale(1.2); }
  }

  .btn-press-to-continue {
    background: linear-gradient(135deg, #10b981, #059669);
    border: 3px solid #6ee7b7;
    border-radius: 999px;
    padding: 13px 48px;
    font-family: 'Fredoka', sans-serif;
    font-size: 19px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 1px;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.6);
    transition: transform 0.15s, box-shadow 0.15s;
    animation: ctaPulsing 1.8s infinite alternate;
  }
  .btn-press-to-continue:hover {
    transform: scale(1.08);
    box-shadow: 0 14px 40px rgba(16, 185, 129, 0.85);
  }
  @keyframes ctaPulsing {
    0% { transform: scale(1); }
    100% { transform: scale(1.05); }
  }

  .intro-bottom-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    font-size: 13px;
    font-weight: 800;
    color: #d8b4fe;
    padding: 0 12px;
  }
  .volatility-lightning-row {
    color: #fbbf24;
    letter-spacing: 2px;
  }

  /* =========================================================
     BET MODAL (Matches Screenshot 5)
     14 Chips in 4 Columns
     ========================================================= */
  .modal-overlay-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(10, 2, 20, 0.85);
    backdrop-filter: blur(8px);
    z-index: 90;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.25s ease;
  }
  .modal-overlay-backdrop.is-modal-open {
    opacity: 1;
    pointer-events: auto;
  }

  .bet-modal-box {
    width: 100%;
    max-width: 480px;
    background: #242938;
    border: 2px solid rgba(255, 255, 255, 0.15);
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
    position: relative;
    text-align: center;
  }

  .modal-close-cross {
    position: absolute;
    top: 16px;
    right: 18px;
    font-size: 20px;
    color: #fff;
    cursor: pointer;
    background: none;
    border: none;
    transition: transform 0.15s;
  }
  .modal-close-cross:hover { transform: scale(1.2); }

  .bet-modal-title {
    font-family: 'Fredoka', sans-serif;
    font-size: 22px;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.5px;
    margin-bottom: 20px;
  }

  /* 4 Columns Grid matching Screenshot 5 */
  .bet-chips-4col-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
  }

  .bet-chip-tile {
    padding: 14px 6px;
    background: #383e50;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    font-family: 'Space Grotesk', sans-serif;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    cursor: pointer;
    transition: transform 0.15s, background 0.15s;
  }
  .bet-chip-tile:hover {
    background: #475066;
    transform: scale(1.04);
  }
  /* Active Bet Tile (Golden Yellow from Screenshot 5) */
  .bet-chip-tile.is-active-bet {
    background: #eab308;
    color: #1e1b4b;
    box-shadow: 0 0 16px rgba(234, 179, 8, 0.75);
    border-color: #fff;
  }

  /* Deposit Limit Modal */
  .deposit-card-box {
    width: 100%;
    max-width: 420px;
    background: linear-gradient(165deg, #3d1474, #1b0738);
    border: 2px solid #ffd66b;
    border-radius: 24px;
    padding: 24px;
    text-align: center;
  }
  .btn-gold-deposit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #10b981, #059669);
    border: 2px solid #34d399;
    border-radius: 999px;
    color: #fff;
    font-family: 'Fredoka', sans-serif;
    font-size: 16px;
    font-weight: 700;
    text-decoration: none;
    margin-top: 16px;
    cursor: pointer;
  }

  /* Paytable List */
  .paytable-card-box {
    width: 100%;
    max-width: 480px;
    max-height: 85vh;
    overflow-y: auto;
    background: #242938;
    border: 2px solid rgba(255, 255, 255, 0.15);
    border-radius: 20px;
    padding: 20px;
  }
  .paytable-sym-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 10px;
    margin-bottom: 6px;
    font-size: 12px;
  }

  /* Responsive Mobile Viewport */
  @media (max-width: 768px) {
    .game-aspect-viewport {
      aspect-ratio: unset;
      height: calc(100vh - 110px);
      min-height: 540px;
    }
    .right-side-dock { right: 8px; gap: 8px; }
    .giant-golden-spin-btn { width: 68px; height: 68px; }
    .spin-arrow-icon-wrap { font-size: 30px; }
    .dock-hexagon-btn, .dock-circle-btn { width: 36px; height: 36px; font-size: 14px; }
    .cabinet-center-hub { max-width: 90%; }
    .waffle-cream-header { height: 36px; top: -20px; }
    .cabinet-3d-logo { font-size: 18px; }
    .top-win-pill-banner { font-size: 18px; padding: 2px 20px; }
    .hud-bold-amount { font-size: 15px; }
    .bet-chips-4col-grid { grid-template-columns: repeat(3, 1fr); }
  }

  /* Splash Overlay: disabled for instant load as requested */
  .intro-splash-overlay {
    display: none !important;
  }

  @media (max-width: 768px) {
    .spin-hold-subtext { display: none !important; }
    .game-aspect-viewport {
      aspect-ratio: auto !important;
      height: calc(100vh - 46px) !important;
      height: calc(100dvh - 46px) !important;
      max-height: none !important;
      width: 100% !important;
      overflow: hidden !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }
    .ghost-char-left, .ghost-char-center { display: none !important; }
    .cabinet-center-hub {
      max-width: 82% !important;
      width: 82% !important;
      left: 42% !important;
      top: 50% !important;
      transform: translate(-50%, -50%) !important;
    }
    .waffle-cream-header { height: 34px !important; top: -18px !important; }
    .cabinet-3d-logo { font-size: 16px !important; }
    .top-win-pill-banner { font-size: 16px !important; padding: 2px 16px !important; }
    
    .grid-royal-purple {
      padding: 6px 4px !important;
    }
    .slot-grid-matrix {
      gap: 3px !important;
    }
    .grid-candy-cell {
      border-radius: 8px !important;
    }
    .grid-candy-cell img {
      pointer-events: none !important;
      -webkit-user-drag: none !important;
    }

    .cabinet-bottom-row {
      margin-top: 6px !important;
      gap: 6px !important;
    }
    .btn-ante-bet-pill {
      padding: 2px 8px !important;
      gap: 6px !important;
    }
    .ante-text-label { font-size: 11px !important; }
    .btn-bonus-pink-pill {
      padding: 4px 14px !important;
    }
    .bonus-pill-text { font-size: 12px !important; }

    /* Right side dock with NO overlapping text */
    .right-side-dock {
      right: 6px !important;
      gap: 8px !important;
      top: 50% !important;
      transform: translateY(-50%) !important;
      z-index: 50 !important;
    }
    .giant-golden-spin-btn {
      width: 56px !important;
      height: 56px !important;
      border-width: 3px !important;
    }
    .spin-arrow-icon-wrap { font-size: 26px !important; }
    .dock-hexagon-btn, .dock-circle-btn {
      width: 34px !important;
      height: 34px !important;
      font-size: 13px !important;
      border-radius: 10px !important;
    }
    .spin-hold-subtext {
      display: none !important;
    }

    .floating-bottom-hud {
      bottom: 8px !important;
      left: 12px !important;
      padding: 4px 10px !important;
      gap: 14px !important;
    }
    .hud-stat-label { font-size: 9px !important; }
    .hud-bold-amount { font-size: 13px !important; }
  }

  @media (max-width: 380px) {
    .cabinet-center-hub {
      max-width: 80% !important;
      width: 80% !important;
      left: 41% !important;
    }
    .right-side-dock { right: 4px !important; gap: 6px !important; }
    .giant-golden-spin-btn { width: 50px !important; height: 50px !important; }
    .spin-arrow-icon-wrap { font-size: 22px !important; }
    .dock-hexagon-btn, .dock-circle-btn { width: 30px !important; height: 30px !important; font-size: 12px !important; }
  }

</style>
</head>
<body>
@include('customer.header')

<!-- Casino Portal Top Header (Matches Screenshot 1 & 3) -->
<header class="casino-top-bar">
  <div class="casino-top-left">
    <div class="game-brand-pill">
      <i class="fas fa-cherry brand-cherry-icon"></i>
      <span>BonBon Bonanza</span>
    </div>
    <!-- Play For Real Money Switch -->
    <div class="real-money-toggle-group" id="realMoneyToggleGroup" onclick="togglePlayMode()">
      <div class="toggle-track-slot">
        <div class="toggle-thumb-slot"></div>
      </div>
      <span class="real-money-toggle-text" id="realMoneyToggleText">PLAY FOR REAL MONEY</span>
    </div>
  </div>

  <div class="casino-top-right">
    <button class="top-icon-tool" onclick="toggleFullscreen()" title="Fullscreen"><i class="fas fa-expand"></i></button>
    <button class="top-icon-tool" onclick="location.reload()" title="Reload"><i class="fas fa-rotate-right"></i></button>
    <button class="top-icon-tool" onclick="openPaytableModal()" title="Paytable"><i class="fas fa-star"></i></button>
    <a href="{{ route('dashboard') }}" class="top-icon-tool" title="Exit"><i class="fas fa-xmark"></i></a>
  </div>
</header>

<!-- Main Game Stage -->
<main class="game-stage-wrapper">
  <div class="game-aspect-viewport" id="gameAspectViewport">

    <!-- Floating Sound Speaker Button (Top-Left of Game Canvas) -->
    <button class="game-speaker-btn" id="gameSpeakerBtn" onclick="toggleAudio()" title="Sound On/Off">
      <i class="fas fa-volume-high"></i>
    </button>

    <!-- Animated Kawaii Marshmallow Ghost Characters -->
    <div class="ghost-char-left">
      <div class="ghost-eyes-row">
        <div class="ghost-single-eye"></div>
        <div class="ghost-single-eye"></div>
      </div>
      <div class="ghost-mouth-curve"></div>
    </div>
    <div class="ghost-char-center">
      <div class="ghost-eyes-row">
        <div class="ghost-single-eye"></div>
        <div class="ghost-single-eye"></div>
      </div>
      <div class="ghost-mouth-curve"></div>
    </div>

    <!-- =========================================================
         SLOT REEL CABINET (Matches Screenshot 1 & 3)
         ========================================================= -->
    <div class="cabinet-center-hub">
      <div class="waffle-cabinet-box">
        <!-- Dripping Frosting Header with Cherries, Cane, Logo & Win Banner -->
        <div class="waffle-cream-header" id="waffleCreamHeader">
          <span class="cane-decor-left">🦯</span>
          <span class="cherry-decor-left">🍒</span>
          <!-- Default Logo -->
          <div class="cabinet-3d-logo" id="cabinet3dLogo">BonBon Bonanza</div>
          <!-- Win Pill Banner (Replaces logo when win hits!) -->
          <div class="top-win-pill-banner" id="topWinPillBanner">0.00</div>
          <span class="peppermint-decor-right">🍥</span>
        </div>

        <!-- 6x5 Candy Grid Container -->
        <div class="grid-royal-purple">
          <div class="slot-grid-matrix" id="slotGridMatrix">
            <!-- 30 Cells Rendered by JS -->
          </div>
        </div>

        <!-- Under-Cabinet Features (Ante Bet & Bonus) -->
        <div class="cabinet-bottom-row">
          <!-- Ante Bet Button -->
          <div class="btn-ante-bet-pill" id="btnAnteBetPill" onclick="toggleAnteBet()">
            <div class="ante-slider-switch">
              <div class="ante-slider-knob"></div>
            </div>
            <span class="ante-text-label">ANTE BET</span>
            <div class="ante-question-badge" onclick="event.stopPropagation(); alert('Ante Bet boosts bet by 25% and doubles the chance of triggering Free Spins!');">?</div>
          </div>

          <!-- Bonus Button -->
          <div class="btn-bonus-pink-pill" onclick="triggerBonusModal()">
            <i class="fas fa-circle-dot" style="font-size:14px;"></i>
            <span class="bonus-pill-text">BONUS</span>
          </div>
        </div>
      </div>
    </div>

    <!-- =========================================================
         RIGHT CONTROLS DECK
         ========================================================= -->
    <div class="right-side-dock">
      <!-- Menu Button -->
      <button class="dock-hexagon-btn" onclick="openPaytableModal()" title="Game Rules">
        <i class="fas fa-bars"></i>
      </button>

      <!-- Turbo Mode Button -->
      <button class="dock-hexagon-btn" id="btnTurboHex" onclick="toggleTurboMode()" title="Turbo Mode">
        <i class="fas fa-bolt"></i>
      </button>

      <!-- Giant Spin Button -->
      <button class="giant-golden-spin-btn" id="btnGiantGoldenSpin" onclick="handleSpinClick()" onmousedown="startSpinHold()" onmouseup="stopSpinHold()" onmouseleave="stopSpinHold()" ontouchstart="startSpinHold()" ontouchend="stopSpinHold()">
        <div class="spin-arrow-icon-wrap">
          <i class="fas fa-rotate"></i>
        </div>
        <span class="spin-hold-subtext">HOLD FOR TURBO</span>
      </button>

      <!-- Autoplay Button -->
      <button class="dock-circle-btn" id="btnAutoCircle" onclick="toggleAutoPlay()" title="Auto Play">
        <i class="fas fa-play"></i>
      </button>

      <!-- Bet Selector Button (Opens 14 Chips Modal) -->
      <button class="dock-circle-btn" onclick="openBetModal()" title="Bet Menu">
        <i class="fas fa-coins"></i>
      </button>
    </div>

    <!-- =========================================================
         FLOATING HUD STATS ON GRASS (NO SOLID TOP BAR!)
         Matches Screenshot 1 & 3 & 4
         ========================================================= -->
    <!-- Bottom-Left: Balance -->
    <div class="hud-stat-balance" style="display:none;">
      <span class="hud-dim-title" id="balanceLabelText">Balance DEMO</span>
      <span class="hud-bold-amount" id="balanceAmountText">999,998.18</span>
    </div>

    <!-- Bottom-Center: Win (Audio requirement: updates during win) -->
    <div class="hud-stat-win" id="hudStatWin">
      <span class="hud-dim-title" id="winLabelTitle">Win</span>
      <span class="hud-bold-amount" id="winNumberDisplay">0.00</span>
    </div>

    <!-- Bottom-Right: Bet -->
    <div class="hud-stat-bet">
      <span class="hud-dim-title" id="betLabelText">Bet DEMO</span>
      <span class="hud-bold-amount" id="betAmountText">0.40</span>
    </div>

    <!-- =========================================================
         INTRO SPLASH SCREEN (Matches Screenshot 1 & 2)
         Initial screen on game entry
         ========================================================= -->
    <div class="intro-splash-overlay" id="introSplashOverlay">
      <div class="intro-hero-container">
        <!-- 3D Title -->
        <h1 class="intro-main-headline">WIN UP TO 25,000X</h1>

        <!-- 2 Main Feature Cards -->
        <div class="intro-cards-row">
          <!-- Scatter Card (Bouncing with rotating spiral behind it) -->
          <div class="intro-hero-card" onclick="dismissIntroScreen()">
            <div class="hero-bouncing-unit">
              <div style="position:absolute; width:92px; height:92px; border-radius:50%; background:conic-gradient(#ff1493, #ffd700, #00e5ff, #ff1493); animation:rotateSpiral 3s linear infinite; opacity:0.85; filter:blur(1.5px);"></div>
              <img src="{{ asset('bonbon-bonanza/Scatter_1.webp') }}" class="hero-sym-pic" style="position:relative; z-index:2;" alt="Scatter">
            </div>
            <div class="hero-card-headline">LAUNCH FREE SPINS</div>
            <div class="hero-card-subtext">4+ SCATTERS TRIGGER 10 FREE SPINS</div>
          </div>

          <!-- Multiplier Bell Card (Toggles between Golden & Rainbow Jelly!) -->
          <div class="intro-hero-card" id="introMultiplierBellCard" onclick="dismissIntroScreen()">
            <div class="hero-bouncing-unit">
              <!-- Alternating Jelly Image -->
              <img src="{{ asset('bonbon-bonanza/Multiplier_2.webp') }}" id="introBellJellyImg" class="hero-sym-pic" alt="Multiplier Jelly">
              <!-- Live Multiplier Number -->
              <div class="bell-multiplier-number" id="introBellLiveMultText">×50</div>
            </div>
            <div class="hero-card-headline">RANDOM MULTIPLIER</div>
            <div class="hero-card-subtext">DURING FREE SPINS (UP TO 1,000X)</div>
          </div>
        </div>

        <!-- PRESS TO CONTINUE CTA -->
        <button class="btn-press-to-continue" onclick="dismissIntroScreen()">
          PRESS TO CONTINUE
        </button>

        <!-- Meta Footer -->
        <div class="intro-bottom-meta">
          <div>RTP <strong>96.5%</strong></div>
          <div>Volatility <span class="volatility-lightning-row">⚡⚡⚡⚡⚡</span></div>
        </div>
      </div>
    </div>

    <!-- =========================================================
         BET SELECTION MODAL (Matches Screenshot 5)
         14 Chips in 4 Columns
         ========================================================= -->
    <div class="modal-overlay-backdrop" id="betModalBackdrop">
      <div class="bet-modal-box">
        <button class="modal-close-cross" onclick="closeBetModal()">✕</button>
        <h3 class="bet-modal-title" id="betModalTitleText">BET DEMO</h3>
        <div class="bet-chips-4col-grid" id="betChipsGrid">
          <!-- 14 Chips generated by JS -->
        </div>
      </div>
    </div>

    <!-- =========================================================
         DEPOSIT LIMIT MODAL (3 Free Spins Demo Limit Guard)
         ========================================================= -->
    <div class="modal-overlay-backdrop" id="depositModalBackdrop">
      <div class="deposit-card-box">
        <div style="font-size:36px; color:#ffd66b; margin-bottom:8px;"><i class="fas fa-lock"></i></div>
        <h3 style="font-family:'Fredoka',sans-serif; font-size:22px; color:#ffd66b; margin-bottom:8px;">Demo Limit Reached!</h3>
        <p style="font-size:13.5px; color:#d8b4fe; line-height:1.5;">
          You have completed your 3 free demo spins. Deposit now to enjoy unlimited spins and win real cash!
        </p>
        <a href="{{ route('dashboard') }}#depositModal" class="btn-gold-deposit">
          <i class="fas fa-wallet"></i> DEPOSIT NOW
        </a>
        <button onclick="closeDepositModal()" style="margin-top:12px; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:8px 16px; border-radius:999px; cursor:pointer;">Close</button>
      </div>
    </div>

    <!-- =========================================================
         PAYTABLE MODAL
         ========================================================= -->
    <div class="modal-overlay-backdrop" id="paytableModalBackdrop">
      <div class="paytable-card-box">
        <button class="modal-close-cross" onclick="closePaytableModal()">✕</button>
        <h3 style="font-family:'Fredoka',sans-serif; font-size:20px; color:#ffd66b; margin-bottom:12px;">🍭 BonBon Bonanza™ Paytable</h3>
        <div id="paytableListRows">
          <!-- Populated by JS -->
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Audio Elements -->
<audio id="audioBgMusic" loop preload="auto">
  <source src="{{ asset('assets/audio/games/bonbon_bonanza_bg.mp3') }}" type="audio/mpeg">
</audio>
<audio id="audioSpin" preload="auto">
  <source src="{{ asset('assets/audio/slots/slot_spin.wav') }}" type="audio/wav">
</audio>
<audio id="audioStop" preload="auto">
  <source src="{{ asset('assets/audio/slots/1.wav') }}" type="audio/wav">
</audio>
<audio id="audioPop" preload="auto">
  <source src="{{ asset('assets/audio/slots/2.wav') }}" type="audio/wav">
</audio>
<audio id="audioWin" preload="auto">
  <source src="{{ asset('assets/audio/slots/slot_win.wav') }}" type="audio/wav">
</audio>

<!-- JavaScript Core Engine -->
<script>
// Base asset URL
const BONBON_BASE = "{{ asset('bonbon-bonanza') }}/";

// Symbols configuration
const SYMBOLS_DB = {
  'HEART_RED': { name: 'Pink Heart Candy', img: BONBON_BASE + 'Medium_1.webp', pays: '8+: 10× · 10+: 25× · 12+: 50×' },
  'SQUARE_PURPLE': { name: 'Strawberry Charlotte Cake', img: BONBON_BASE + 'Medium_2.webp', pays: '8+: 2.5× · 10+: 10× · 12+: 25×' },
  'PENTAGON_GREEN': { name: 'Green Striped Candy', img: BONBON_BASE + 'Low_2.webp', pays: '8+: 2.0× · 10+: 5.0× · 12+: 15×' },
  'OVAL_BLUE': { name: 'Blue Striped Candy', img: BONBON_BASE + 'Low_1.webp', pays: '8+: 1.5× · 10+: 2.0× · 12+: 12×' },
  'APPLE': { name: 'Strawberry Cake Slice', img: BONBON_BASE + 'High_1.webp', pays: '8+: 1.0× · 10+: 1.5× · 12+: 10×' },
  'PLUM': { name: 'Blueberry Eclair', img: BONBON_BASE + 'High_2.webp', pays: '8+: 0.8× · 10+: 1.2× · 12+: 8.0×' },
  'WATERMELON': { name: 'Vanilla Cupcake', img: BONBON_BASE + 'High_4.webp', pays: '8+: 0.5× · 10+: 1.0× · 12+: 5.0×' },
  'GRAPES': { name: 'Yellow Diamond Candy', img: BONBON_BASE + 'Low_3.webp', pays: '8+: 0.4× · 10+: 0.9× · 12+: 4.0×' },
  'BANANA': { name: 'Cinnamon Swirl Roll', img: BONBON_BASE + 'High_3.webp', pays: '8+: 0.25× · 10+: 0.75× · 12+: 2.0×' },
  'LOLLIPOP_SCATTER': { name: 'Lollipop Scatter', img: BONBON_BASE + 'Scatter_1.webp', isScatter: true, pays: '4+ Scatters launch 10 Free Spins!' },
  'MULTIPLIER_RAINBOW': { name: 'Rainbow Multiplier Jelly', img: BONBON_BASE + 'Multiplier_2.webp', isMultiplier: true, pays: 'Multiplies tumble win up to 100X' },
  'MULTIPLIER_GOLD': { name: 'Golden Multiplier Jelly', img: BONBON_BASE + 'Multiplier_Gold.webp', isMultiplier: true, pays: 'Multiplies tumble win up to 1,000X' }
};

// 14 Bet values exactly matching Screenshot 5
const BET_TIERS_14 = [
  0.04, 0.08, 0.20, 0.40,
  0.60, 0.80, 1.20, 2.00,
  3.20, 4.00, 8.00, 20.00,
  30.00, 40.00
];

// Game State
let currentBetIndex = 3; // Default 0.40 (matches screenshot 1 & 3 & 5)
let isRealMode = false;
let demoSpinsDone = 0;
let demoBalance = 999998.18;
let realBalance = parseFloat("{{ auth()->check() ? auth()->user()->balance : 0 }}") || 0.00;
let isSpinning = false;
let anteBetActive = false;
let isTurbo = false;
let isAuto = false;
let soundEnabled = true;
let spinHoldTimeout = null;

// Multiplier Bell cycling between Golden (×1000) & Rainbow (×50)
const BELL_STATES = [
  { img: BONBON_BASE + 'Multiplier_2.webp', text: '×50' },
  { img: BONBON_BASE + 'Multiplier_Gold.webp', text: '×1000' },
  { img: BONBON_BASE + 'Multiplier_2.webp', text: '×10' },
  { img: BONBON_BASE + 'Multiplier_Gold.webp', text: '×100' }
];
let bellStateIndex = 0;
setInterval(() => {
  bellStateIndex = (bellStateIndex + 1) % BELL_STATES.length;
  const imgEl = document.getElementById('introBellJellyImg');
  const txtEl = document.getElementById('introBellLiveMultText');
  if (imgEl && txtEl) {
    imgEl.src = BELL_STATES[bellStateIndex].img;
    txtEl.innerText = BELL_STATES[bellStateIndex].text;
  }
}, 1800);

// =========================================================
// BONBON AUDIO ENGINE (Web Audio API + Preloaded Buffers)
// Ensures 100% reliable, zero-latency, beautiful slot sound
// =========================================================
const BonbonAudioEngine = {
  ctx: null,
  buffers: {},
  isInitialized: false,

  init() {
    if (this.isInitialized && this.ctx && this.ctx.state === 'running') return;
    try {
      if (!this.ctx) {
        this.ctx = new (window.AudioContext || window.webkitAudioContext)();
        this.loadBuffers();
      }
      if (this.ctx.state === 'suspended') {
        this.ctx.resume().catch(() => {});
      }
      this.isInitialized = true;
    } catch(e) {
      console.warn('AudioContext init warning', e);
    }
  },

  async loadBuffers() {
    const urls = {
      clack: '/assets/audio/slots/1.wav',
      pop: '/assets/audio/slots/2.wav',
      spin: '/assets/audio/slots/slot_spin.wav',
      win: '/assets/audio/slots/slot_win.wav'
    };
    for (const [key, url] of Object.entries(urls)) {
      try {
        const resp = await fetch(url);
        const ab = await resp.arrayBuffer();
        if (this.ctx) {
          this.ctx.decodeAudioData(ab, (buf) => {
            this.buffers[key] = buf;
          });
        }
      } catch(e) {}
    }
  },

  play(name, rate = 1.0, vol = 0.8) {
    if (!soundEnabled) return;
    this.init();
    if (this.ctx && this.ctx.state === 'suspended') {
      this.ctx.resume().catch(() => {});
    }
    if (this.buffers[name] && this.ctx) {
      try {
        const src = this.ctx.createBufferSource();
        const gain = this.ctx.createGain();
        src.buffer = this.buffers[name];
        src.playbackRate.value = rate;
        gain.gain.value = vol;
        src.connect(gain);
        gain.connect(this.ctx.destination);
        src.start(0);
        return src;
      } catch(e) {}
    }
    // HTML5 Audio Fallback
    const map = { clack: 'audioStop', pop: 'audioPop', spin: 'audioSpin', win: 'audioWin' };
    const elId = map[name];
    if (elId) {
      const el = document.getElementById(elId);
      if (el) {
        try {
          const clone = el.cloneNode();
          clone.volume = Math.min(vol, 1);
          clone.play().catch(() => {});
        } catch(e) {}
      }
    }
  },

  playChime(freq = 980, dur = 0.16) {
    if (!soundEnabled) return;
    this.init();
    if (!this.ctx) return;
    try {
      const osc = this.ctx.createOscillator();
      const gain = this.ctx.createGain();
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
      gain.gain.setValueAtTime(0.08, this.ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.0001, this.ctx.currentTime + dur);
      osc.connect(gain);
      gain.connect(this.ctx.destination);
      osc.start();
      osc.stop(this.ctx.currentTime + dur);
    } catch(e) {}
  }
};

// Global audio unlock on first user gesture
['pointerdown', 'touchstart', 'click', 'keydown'].forEach(evt => {
  document.addEventListener(evt, () => {
    BonbonAudioEngine.init();
  }, { once: true });
});

// Build Initial 6x5 Grid (Populated with matching screenshot layout)
function buildInitialGrid() {
  const container = document.getElementById('slotGridMatrix');
  container.innerHTML = '';
  const initialMatrix = [
    ['GRAPES', 'BANANA', 'WATERMELON', 'APPLE', 'HEART_RED', 'SQUARE_PURPLE'],
    ['OVAL_BLUE', 'PLUM', 'OVAL_BLUE', 'PENTAGON_GREEN', 'OVAL_BLUE', 'PLUM'],
    ['GRAPES', 'BANANA', 'SQUARE_PURPLE', 'HEART_RED', 'HEART_RED', 'SQUARE_PURPLE'],
    ['PENTAGON_GREEN', 'WATERMELON', 'OVAL_BLUE', 'WATERMELON', 'OVAL_BLUE', 'PLUM'],
    ['HEART_RED', 'BANANA', 'SQUARE_PURPLE', 'BANANA', 'HEART_RED', 'SQUARE_PURPLE']
  ];

  for (let r = 0; r < 5; r++) {
    for (let c = 0; c < 6; c++) {
      const cell = document.createElement('div');
      cell.className = 'grid-candy-cell';
      cell.dataset.row = r;
      cell.dataset.col = c;
      const symKey = initialMatrix[r][c];
      setCellSymbol(cell, symKey);
      container.appendChild(cell);
    }
  }
}

// Set cell symbol with animation
function setCellSymbol(cell, symKey) {
  cell.dataset.symbol = symKey;
  cell.innerHTML = '';

  if (symKey === 'LOLLIPOP_SCATTER') {
    const unit = document.createElement('div');
    unit.className = 'cell-scatter-unit';
    unit.innerHTML = `
      <div class="scatter-rotating-spiral"></div>
      <img src="${SYMBOLS_DB['LOLLIPOP_SCATTER'].img}" class="cell-sym-img scatter-main-img" alt="Scatter">
    `;
    cell.appendChild(unit);
  } else if (symKey === 'MULTIPLIER_GOLD' || symKey === 'MULTIPLIER_RAINBOW') {
    const unit = document.createElement('div');
    unit.className = 'cell-multiplier-unit';
    const isGold = symKey === 'MULTIPLIER_GOLD';
    const val = isGold ? [100, 1000][Math.floor(Math.random() * 2)] : [4, 10, 50][Math.floor(Math.random() * 3)];
    unit.innerHTML = `
      <img src="${SYMBOLS_DB[symKey].img}" class="cell-sym-img" alt="Multiplier">
      <div class="cell-multiplier-badge">×${val}</div>
    `;
    cell.appendChild(unit);
  } else if (SYMBOLS_DB[symKey]) {
    const img = document.createElement('img');
    img.src = SYMBOLS_DB[symKey].img;
    img.className = 'cell-sym-img';
    img.alt = SYMBOLS_DB[symKey].name;
    cell.appendChild(img);
  }
}

// Render 6x5 matrix with staggered tumble animation and physical reel stop clacks
function renderMatrixAnimated(grid, onComplete) {
  for (let c = 0; c < 6; c++) {
    setTimeout(() => {
      // Physical reel clack stop with rising pitch per column!
      BonbonAudioEngine.play('clack', 0.95 + c * 0.025, 0.85);
      for (let r = 0; r < 5; r++) {
        const cell = document.querySelector(`.grid-candy-cell[data-row="${r}"][data-col="${c}"]`);
        if (cell) {
          cell.classList.remove('reel-drop-out');
          setCellSymbol(cell, grid[r][c]);
          cell.classList.add('reel-tumble-in');
          setTimeout(() => cell.classList.remove('reel-tumble-in'), 450);
        }
      }
      if (c === 5 && onComplete) {
        setTimeout(onComplete, 220);
      }
    }, c * (isTurbo ? 45 : 85));
  }
}

// Flying Fish / Candy Leap Particles from Win Cells to Top Banner
function spawnFlyingLeapParticles(winAmount) {
  const header = document.getElementById('waffleCreamHeader');
  const banner = document.getElementById('topWinPillBanner');
  const winCells = document.querySelectorAll('.grid-candy-cell.is-win-pulse');
  const viewport = document.getElementById('gameAspectViewport');
  if (!viewport || !banner || winCells.length === 0) return;

  const viewRect = viewport.getBoundingClientRect();
  const targetRect = banner.getBoundingClientRect();

  const targetX = targetRect.left + targetRect.width / 2 - viewRect.left;
  const targetY = targetRect.top + targetRect.height / 2 - viewRect.top;

  winCells.forEach((cell, cellIdx) => {
    const cellRect = cell.getBoundingClientRect();
    const startX = cellRect.left + cellRect.width / 2 - viewRect.left;
    const startY = cellRect.top + cellRect.height / 2 - viewRect.top;

    // 2 leaping bonbon fish per winning cell for a lavish fountain effect
    for (let p = 0; p < 2; p++) {
      const delay = (cellIdx * 75) + (p * 50);
      setTimeout(() => {
        const particle = document.createElement('div');
        particle.className = 'flying-leap-particle';
        viewport.appendChild(particle);

        const startTime = performance.now();
        const duration = 520 + Math.random() * 80;
        // Apex control point: arches high up into the air
        const controlX = (startX + targetX) / 2 + (Math.random() - 0.5) * 80;
        const controlY = Math.min(startY, targetY) - (70 + Math.random() * 50);

        function leapStep(now) {
          const elapsed = now - startTime;
          const t = Math.min(elapsed / duration, 1);
          // Quadratic bezier curve: B(t) = (1-t)^2 P0 + 2(1-t)t P1 + t^2 P2
          const invT = 1 - t;
          const curX = invT * invT * startX + 2 * invT * t * controlX + t * t * targetX;
          const curY = invT * invT * startY + 2 * invT * t * controlY + t * t * targetY;
          // Scale arches like a jumping fish leaping out of water
          const scale = 0.75 + Math.sin(t * Math.PI) * 0.75;

          particle.style.transform = `translate(${curX - 11}px, ${curY - 11}px) scale(${scale})`;
          particle.style.opacity = t > 0.85 ? (1 - (t - 0.85) / 0.15) : 1;

          if (t < 1) {
            requestAnimationFrame(leapStep);
          } else {
            particle.remove();
            // Impact bump on top banner
            banner.classList.remove('is-bumped');
            void banner.offsetWidth; // trigger reflow
            banner.classList.add('is-bumped');
            BonbonAudioEngine.playChime(1100 + Math.random() * 400, 0.12);
          }
        }
        requestAnimationFrame(leapStep);
      }, delay);
    }
  });
}

// Dynamic Win Display Count-Up (Audio Requirement: "Win" text updates & Top Banner shows amount!)
function runWinCountUp(targetAmount, duration = 850) {
  const numDisplay = document.getElementById('winNumberDisplay');
  const header = document.getElementById('waffleCreamHeader');
  const topWinBanner = document.getElementById('topWinPillBanner');

  // Trigger win state on top banner and bottom status
  header.classList.add('is-win-state');
  topWinBanner.innerText = targetAmount.toFixed(2);

  spawnFlyingLeapParticles(targetAmount);

  const startTime = performance.now();
  function animate(now) {
    const elapsed = now - startTime;
    const progress = Math.min(elapsed / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);
    const curr = (targetAmount * ease);

    numDisplay.innerText = curr.toFixed(2);
    if (progress < 1) {
      requestAnimationFrame(animate);
    } else {
      numDisplay.innerText = targetAmount.toFixed(2);
      // Keep win banner visible for celebration
      setTimeout(() => {
        header.classList.remove('is-win-state');
      }, 2600);
    }
  }
  requestAnimationFrame(animate);
}

// Update UI Numbers & Labels
function updateUI() {
  const baseBet = BET_TIERS_14[currentBetIndex];
  const totalBet = anteBetActive ? baseBet * 1.25 : baseBet;

  document.getElementById('betAmountText').innerText = totalBet.toFixed(2);

  if (isRealMode) {
    document.getElementById('realMoneyToggleGroup').classList.add('is-real');
    document.getElementById('balanceLabelText').innerText = 'Balance REAL';
    document.getElementById('betLabelText').innerText = 'Bet REAL';
    document.getElementById('betModalTitleText').innerText = 'BET REAL';
    document.getElementById('balanceAmountText').innerText = realBalance.toFixed(2);
    if (typeof window.updateGlobalBalance === 'function') {
      window.updateGlobalBalance(realBalance);
    }
  } else {
    document.getElementById('realMoneyToggleGroup').classList.remove('is-real');
    document.getElementById('balanceLabelText').innerText = 'Balance DEMO';
    document.getElementById('betLabelText').innerText = 'Bet DEMO';
    document.getElementById('betModalTitleText').innerText = 'BET DEMO';
    document.getElementById('balanceAmountText').innerText = demoBalance.toFixed(2);
  }
}

// Dismiss Intro Screen
function dismissIntroScreen() {
  document.getElementById('introSplashOverlay').classList.add('is-hidden');
  if (soundEnabled) {
    const bg = document.getElementById('audioBgMusic');
    if (bg) { bg.volume = 0.35; bg.play().catch(() => {}); }
  }
}

// Toggle Play Mode (Real / Demo)
function togglePlayMode() {
  if (isSpinning) return;
  isRealMode = !isRealMode;
  updateUI();
  playTone(500, 0.08, 'sine', 0.05);
}

// Toggle Ante Bet
function toggleAnteBet() {
  if (isSpinning) return;
  anteBetActive = !anteBetActive;
  document.getElementById('btnAnteBetPill').classList.toggle('is-active-ante', anteBetActive);
  updateUI();
  playTone(600, 0.08, 'triangle', 0.05);
}

// Toggle Turbo Mode
function toggleTurboMode() {
  isTurbo = !isTurbo;
  document.getElementById('btnTurboHex').classList.toggle('is-active-turbo', isTurbo);
  playTone(isTurbo ? 850 : 450, 0.08, 'sine', 0.05);
}

// Toggle Auto Play
function toggleAutoPlay() {
  isAuto = !isAuto;
  document.getElementById('btnAutoCircle').classList.toggle('is-active-auto', isAuto);
  if (isAuto && !isSpinning) {
    executeSpin();
  }
}

// Toggle Sound
function toggleAudio() {
  soundEnabled = !soundEnabled;
  const btn = document.getElementById('gameSpeakerBtn');
  const bg = document.getElementById('audioBgMusic');
  if (soundEnabled) {
    btn.innerHTML = '<i class="fas fa-volume-high"></i>';
    if (bg) bg.play().catch(() => {});
  } else {
    btn.innerHTML = '<i class="fas fa-volume-xmark"></i>';
    if (bg) bg.pause();
  }
}

// Spin Hold for Turbo
function startSpinHold() {
  spinHoldTimeout = setTimeout(() => {
    isTurbo = true;
    document.getElementById('btnTurboHex').classList.add('is-active-turbo');
    if (!isSpinning) executeSpin();
  }, 450);
}
function stopSpinHold() {
  if (spinHoldTimeout) clearTimeout(spinHoldTimeout);
}

function handleSpinClick() {
  if (!isSpinning) executeSpin();
}

// Execute Spin with Motion Graphics Animation
async function executeSpin() {
  if (isSpinning) return;

  const baseBet = BET_TIERS_14[currentBetIndex];
  const effectiveBet = anteBetActive ? baseBet * 1.25 : baseBet;

  // Demo Limit Guard (3 Spins limit)
  if (!isRealMode && demoSpinsDone >= 3) {
    openDepositModal();
    isAuto = false;
    document.getElementById('btnAutoCircle').classList.remove('is-active-auto');
    return;
  }

  // Real Money Balance Check
  if (isRealMode && realBalance < effectiveBet) {
    openDepositModal();
    isAuto = false;
    document.getElementById('btnAutoCircle').classList.remove('is-active-auto');
    return;
  }

  isSpinning = true;
  document.getElementById('btnGiantGoldenSpin').disabled = true;
  document.getElementById('btnGiantGoldenSpin').classList.add('is-spinning');

  BonbonAudioEngine.play('spin');

  // Motion Graphics: Column-by-column drop out downwards
  for (let c = 0; c < 6; c++) {
    setTimeout(() => {
      for (let r = 0; r < 5; r++) {
        const cell = document.querySelector(`.grid-candy-cell[data-row="${r}"][data-col="${c}"]`);
        if (cell) {
          cell.classList.remove('is-win-pulse', 'is-pop-blast');
          cell.classList.add('reel-drop-out');
        }
      }
    }, c * (isTurbo ? 20 : 40));
  }

  try {
    const response = await fetch("{{ route('bonbon.spin') }}", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: JSON.stringify({
        bet_amount: baseBet,
        is_demo: !isRealMode,
        demo_spins_count: demoSpinsDone,
        scatter_boost: anteBetActive
      })
    });

    const data = await response.json();

    if (data.status === 'deposit_required') {
      document.querySelectorAll('.grid-candy-cell').forEach(c => c.classList.remove('reel-drop-out'));
      openDepositModal();
      resetSpinState();
      return;
    }

    if (data.error) {
      alert(data.error);
      document.querySelectorAll('.grid-candy-cell').forEach(c => c.classList.remove('reel-drop-out'));
      resetSpinState();
      return;
    }

    const waitSpin = isTurbo ? 300 : 650;
    setTimeout(() => {
      // Motion Graphics: Staggered column tumble in with clack sounds
      renderMatrixAnimated(data.grid, () => {
        // Handle win
        if (data.is_win) {
          BonbonAudioEngine.play('win');

          if (data.matched_symbols && data.matched_symbols.length > 0) {
            const winSym = data.matched_symbols[0].symbol;
            document.querySelectorAll(`.grid-candy-cell[data-symbol="${winSym}"]`).forEach(c => {
              c.classList.add('is-win-pulse');
            });
          }

          // Run win count up & top win pill banner with fish leap fountain
          runWinCountUp(parseFloat(data.win_amount));

          setTimeout(() => {
            BonbonAudioEngine.play('pop');
            document.querySelectorAll('.grid-candy-cell.is-win-pulse').forEach(c => {
              c.classList.remove('is-win-pulse');
              c.classList.add('is-pop-blast');
            });
          }, 950);
        } else {
          document.getElementById('winNumberDisplay').innerText = '0.00';
        }

        // Balance update
        if (!isRealMode) {
          demoSpinsDone++;
          demoBalance = demoBalance - effectiveBet + data.win_amount;
          updateUI();
        } else if (data.new_balance !== null && data.new_balance !== undefined) {
          realBalance = parseFloat(data.new_balance);
          updateUI();
        }

        setTimeout(() => {
          resetSpinState();
          if (isAuto) {
            setTimeout(executeSpin, isTurbo ? 350 : 800);
          }
        }, data.is_win ? 1300 : 250);
      });

    }, waitSpin);

  } catch(err) {
    console.error("Spin error:", err);
    document.querySelectorAll('.grid-candy-cell').forEach(c => c.classList.remove('reel-drop-out'));
    resetSpinState();
  }
}

function resetSpinState() {
  isSpinning = false;
  document.getElementById('btnGiantGoldenSpin').disabled = false;
  document.getElementById('btnGiantGoldenSpin').classList.remove('is-spinning');
}

// Bet Modal (Matches Screenshot 5)
function openBetModal() {
  const grid = document.getElementById('betChipsGrid');
  grid.innerHTML = '';
  BET_TIERS_14.forEach((val, idx) => {
    const tile = document.createElement('div');
    tile.className = 'bet-chip-tile' + (idx === currentBetIndex ? ' is-active-bet' : '');
    tile.innerText = val.toFixed(2);
    tile.onclick = () => {
      currentBetIndex = idx;
      updateUI();
      closeBetModal();
    };
    grid.appendChild(tile);
  });
  document.getElementById('betModalBackdrop').classList.add('is-modal-open');
}
function closeBetModal() { document.getElementById('betModalBackdrop').classList.remove('is-modal-open'); }

// Deposit & Paytable Modals
function openDepositModal() { document.getElementById('depositModalBackdrop').classList.add('is-modal-open'); }
function closeDepositModal() { document.getElementById('depositModalBackdrop').classList.remove('is-modal-open'); }

function openPaytableModal() {
  const list = document.getElementById('paytableListRows');
  list.innerHTML = '';
  for (const k in SYMBOLS_DB) {
    const item = SYMBOLS_DB[k];
    const row = document.createElement('div');
    row.className = 'paytable-sym-row';
    row.innerHTML = `
      <div style="display:flex; align-items:center; gap:8px;">
        <img src="${item.img}" style="width:30px; height:30px; object-fit:contain;" alt="${item.name}">
        <strong>${item.name}</strong>
      </div>
      <div style="color:#ffd66b; font-weight:800;">${item.pays}</div>
    `;
    list.appendChild(row);
  }
  document.getElementById('paytableModalBackdrop').classList.add('is-modal-open');
}
function closePaytableModal() { document.getElementById('paytableModalBackdrop').classList.remove('is-modal-open'); }

function triggerBonusModal() {
  document.getElementById('introSplashOverlay').classList.remove('is-hidden');
}

function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(() => {});
  } else {
    document.exitFullscreen().catch(() => {});
  }
}

// Initial Setup
window.addEventListener('DOMContentLoaded', () => {
  buildInitialGrid();
  updateUI();
});
</script>
</body>
</html>
