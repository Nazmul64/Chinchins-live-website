<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lucky Joker 100 - Amatic</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700;800;900&family=Oswald:wght@500;600;700&family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --gold-bright: #ffd54f;
            --gold-border: #ffb300;
            --gold-dark: #b8860b;
            --red-cabinet: #990012;
            --font-amatic: 'Roboto Condensed', 'Oswald', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            user-select: none;
            -webkit-user-select: none;
        }

        html, body {
            width: 100%;
            min-height: 100%;
            overflow-x: hidden;
            background-color: #12011b;
            font-family: var(--font-amatic);
            color: #ffffff;
        }

        /* Ambient Casino / Amatic Wallpaper Background */
        .game-viewport {
            position: relative;
            width: 100vw;
            min-height: calc(100vh - 70px);
            display: flex;
            align-items: center;
            justify-content: center;
            background: #190123 url("{{ asset('games/lucky-joker-100/assets/m_bgr_2.webp') }}") center center / cover no-repeat;
            overflow-x: hidden;
        }

        .game-viewport::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("{{ asset('games/lucky-joker-100/assets/m_bgr_overlay_2.webp') }}") repeat;
            background-size: 500px 260px;
            opacity: 0.16;
            pointer-events: none;
            z-index: 1;
        }

        /* 16:9 Auto-scale Game Cabinet Container */
        .cabinet {
            position: relative;
            width: 100%;
            max-width: 1200px;
            min-height: 620px;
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

        /* Top Header Bar */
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
            background: #b71c1c;
            color: #ffffff;
            padding: 2px 14px;
            border-radius: 2px;
            font-weight: 800;
            letter-spacing: 1.5px;
            font-size: 11px;
            cursor: pointer;
            text-transform: uppercase;
            box-shadow: 0 2px 6px rgba(0,0,0,0.4);
            transition: all 0.2s;
        }

        .mode-badge:hover {
            filter: brightness(1.2);
            transform: scale(1.03);
        }

        /* Logo Area */
        .logo-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 48px;
            margin-top: -4px;
            margin-bottom: 2px;
        }

        .logo-img {
            max-height: 46px;
            max-width: 500px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.8));
            animation: logoGlow 4s ease-in-out infinite alternate;
        }

        @keyframes logoGlow {
            0% { filter: drop-shadow(0 0 6px rgba(255, 215, 0, 0.3)); }
            100% { filter: drop-shadow(0 0 16px rgba(255, 215, 0, 0.7)); }
        }

        /* ==================================================== */
        /* MAIN PLAY STAGE (Reels, Banner, Bottom Controls)     */
        /* ==================================================== */
        .main-play-stage {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            justify-content: space-between;
            gap: 4px;
        }

        .reels-and-nav-row {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            min-height: 480px;
        }

        /* Slot Machine Reels Grid (5 reels x 4 rows) */
        .reels-stage {
            position: relative;
            width: 100%;
            max-width: 960px;
            height: 480px;
            min-height: 480px;
            background: url("{{ asset('games/lucky-joker-100/assets/ui/reels_frame.webp') }}") center center / 100% 100% no-repeat;
            border-radius: 4px;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            padding: 3px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.9), inset 0 0 15px rgba(0, 0, 0, 0.6);
            overflow: hidden;
        }

        .reel-column {
            position: relative;
            height: 100%;
            overflow: hidden;
            border-right: 2px solid rgba(255, 215, 0, 0.35);
        }

        .reel-column:last-child {
            border-right: none;
        }

        .reel-strip {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            display: flex;
            flex-direction: column;
            will-change: transform;
        }

        .symbol-cell {
            position: relative;
            width: 100%;
            height: 118px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }

        @media (max-height: 680px) {
            .symbol-cell {
                height: 100px;
            }
        }

        .symbol-img {
            max-width: 86%;
            max-height: 86%;
            object-fit: contain;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.6));
            transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            pointer-events: none;
        }

        /* Full Reel Expanding Wild (spans 4 rows on reel 2, 3, or 4) */
        .expanding-wild-container {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 25;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.2) 0%, rgba(0, 0, 0, 0) 70%);
            animation: wildAppear 0.4s ease-out;
        }

        .expanding-wild-img {
            width: 100%;
            height: 100%;
            object-fit: fill;
            filter: drop-shadow(0 0 15px rgba(255, 215, 0, 0.9));
        }

        @keyframes wildAppear {
            0% { transform: scaleY(0.1); opacity: 0; }
            60% { transform: scaleY(1.05); opacity: 1; }
            100% { transform: scaleY(1); opacity: 1; }
        }

        /* Winning Symbol Frame Overlay */
        .win-frame-overlay {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            background: url("{{ asset('games/lucky-joker-100/assets/ui/win_cell_frame_h.webp') }}") center center / 98% 98% no-repeat;
            z-index: 15;
            pointer-events: none;
            animation: winFramePulse 0.9s infinite alternate;
        }

        @keyframes winFramePulse {
            0% { filter: brightness(1) drop-shadow(0 0 4px #ff00ea); transform: scale(0.97); }
            100% { filter: brightness(1.3) drop-shadow(0 0 12px #ff66ff); transform: scale(1.02); }
        }

        /* Winning Neon Lines Canvas */
        .win-lines-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 20;
        }

        /* ==================================================== */
        /* RIGHT-SIDE ACTION BUTTONS COLUMN                     */
        /* (Authentic Amatic Red Circles with Gold Beveled Edge)*/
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

        .side-circle-btn.active {
            box-shadow: 0 0 16px rgba(255, 215, 0, 1), inset 0 0 6px rgba(255, 255, 255, 0.6);
            border-color: #ffffff;
        }

        .side-circle-btn .icon-char {
            font-family: 'Roboto Condensed', 'Arial Black', sans-serif;
            font-weight: 900;
            font-size: 24px;
            line-height: 1;
            color: #ffd54f;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
        }

        .side-circle-btn .icon-section {
            font-family: Georgia, 'Times New Roman', serif;
            font-weight: 900;
            font-size: 26px;
            line-height: 1;
            color: #ffd54f;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
        }

        .side-circle-btn.muted {
            filter: grayscale(0.8) opacity(0.7);
        }

        .nav-spacer {
            flex: 1;
        }

        /* Message Console Banner (Below reels) */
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
            min-height: 40px;
            padding: 4px 12px;
            box-shadow: inset 0 0 10px rgba(0,0,0,0.8), 0 2px 8px rgba(0,0,0,0.5);
        }

        .message-text {
            color: #ffd54f;
            font-size: 19px;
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

        /* Bottom Console Controls (Amatic Classic Cabinet) */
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

        /* Left Display Boxes (Freeplay, Lines, Bet) */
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
            min-width: 100px;
            text-align: center;
            font-size: 24px;
            font-weight: 900;
            color: #ffd54f;
            font-family: 'Roboto Condensed', sans-serif;
            font-variant-numeric: tabular-nums;
            box-shadow: inset 0 2px 6px rgba(0,0,0,0.9);
        }

        .display-screen.small-box {
            min-width: 75px;
            font-size: 22px;
        }

        /* Right Action Buttons Console */
        .console-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Gold Rectangular Buttons (MAX BET, AUTO) */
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

        .gold-rect-btn.active-auto {
            filter: brightness(1.3) hue-rotate(30deg);
            animation: autoPulse 1s infinite alternate;
        }

        @keyframes autoPulse {
            0% { box-shadow: 0 0 6px #ffd54f; }
            100% { box-shadow: 0 0 16px #ff9100; }
        }

        .auto-btn-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        /* Spin Cluster: Minus Bet, Circular Spin Button, Plus Bet */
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

        /* Big Circular Gold Spin Button */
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

        /* ==================================================== */
        /* MAIN HELP STAGE (Paytable, Rules, Paylines)          */
        /* (Exact Match Screenshots 2 & 3 & 5)                  */
        /* ==================================================== */
        .main-help-stage {
            display: none;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            justify-content: center;
        }

        .help-and-nav-row {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            min-height: 0;
            height: 100%;
        }

        .help-content-wrapper {
            flex: 1;
            max-width: 960px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .help-page-view {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* PAGE 1: PAYTABLE VIEW (Screenshot 2) */
        .paytable-board {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .paytable-img-wrapper {
            position: relative;
            width: 100%;
            max-width: 960px;
            aspect-ratio: 1094 / 535;
            background: url("{{ asset('games/lucky-joker-100/assets/ui/paytable_panel.webp') }}") center center / 100% 100% no-repeat;
            border: 2.5px solid #ffb300;
            border-radius: 6px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.85);
            overflow: hidden;
        }

        /* Overlay text boxes positioned over paytable_panel.webp */
        .pay-overlay-box {
            position: absolute;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2px 8px;
            pointer-events: none;
        }

        .pay-overlay-box .pay-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            color: #ffd54f;
            font-size: clamp(13px, 1.7vw, 19px);
            font-weight: 800;
            font-family: 'Roboto Condensed', sans-serif;
            line-height: 1.35;
        }

        .pay-overlay-box .pay-row span {
            color: #ffd54f;
        }

        .pay-overlay-box .pay-row b {
            color: #ffd54f;
            font-weight: 900;
            text-align: right;
            min-width: 45px;
        }

        /* Exact percentage coordinates for 1094x535 panel */
        .box-horseshoe {
            left: 16%;
            top: 9%;
            width: 14.5%;
            height: 26%;
        }

        .box-seven {
            left: 44.5%;
            top: 9%;
            width: 21.5%;
            height: 33%;
        }

        .box-melon {
            left: 79%;
            top: 9%;
            width: 15.5%;
            height: 26%;
        }

        .box-grapes {
            left: 16%;
            top: 39%;
            width: 14.5%;
            height: 26%;
        }

        .box-wild {
            left: 33%;
            top: 76%;
            width: 34%;
            height: 17%;
            align-items: center;
            text-align: center;
        }

        .wild-desc-text {
            color: #ffd54f;
            font-size: clamp(10px, 1.25vw, 13.5px);
            font-weight: 700;
            line-height: 1.3;
            text-align: center;
            letter-spacing: 0.3px;
        }

        .box-fruits {
            left: 79%;
            top: 39%;
            width: 15.5%;
            height: 26%;
        }

        .box-bell {
            left: 16%;
            top: 69%;
            width: 14.5%;
            height: 26%;
        }

        .box-star {
            left: 79%;
            top: 69%;
            width: 15.5%;
            height: 26%;
        }

        .paytable-disclaimer {
            font-size: 11.5px;
            font-weight: 800;
            color: #ffffff;
            text-align: center;
            letter-spacing: 0.8px;
            margin-top: 10px;
            line-height: 1.4;
            font-family: 'Roboto Condensed', sans-serif;
            text-transform: uppercase;
        }

        /* PAGE 2: GAME RULES VIEW (Screenshot 3) */
        .rules-card-container {
            width: 100%;
            max-width: 960px;
            height: 100%;
            max-height: 540px;
            background: #24022a url("{{ asset('games/lucky-joker-100/assets/m_bgr_overlay_2.webp') }}") repeat;
            background-size: 400px 200px;
            border: 2.5px solid #ffb300;
            border-radius: 6px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.9);
            padding: 20px 28px;
            overflow-y: auto;
            position: relative;
        }

        .rules-card-container::-webkit-scrollbar {
            width: 8px;
        }

        .rules-card-container::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 4px;
        }

        .rules-card-container::-webkit-scrollbar-thumb {
            background: #616161;
            border-radius: 4px;
        }

        .rules-card-container::-webkit-scrollbar-thumb:hover {
            background: #9e9e9e;
        }

        .rules-title {
            font-size: 26px;
            font-weight: 900;
            color: #ffffff;
            text-align: center;
            margin-bottom: 22px;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 6px rgba(0,0,0,0.8);
        }

        .rules-section-title {
            font-size: 20px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 14px;
            letter-spacing: 0.5px;
        }

        .rules-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 14px;
            line-height: 1.48;
            color: #ffffff;
            font-family: 'Roboto Condensed', sans-serif;
        }

        .rules-list li {
            position: relative;
            padding-left: 20px;
        }

        .rules-list li::before {
            content: '•';
            position: absolute;
            left: 0;
            color: #ffffff;
            font-size: 20px;
            line-height: 1;
        }

        /* PAGE 3: 100 PAYLINES DIAGRAM VIEW */
        .paylines-card-container {
            width: 100%;
            max-width: 960px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .paylines-panel-img {
            max-width: 100%;
            max-height: 520px;
            object-fit: contain;
            border: 2px solid #ffb300;
            border-radius: 6px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.85);
        }

        /* Celebration Modal */
        .celebration-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            z-index: 999;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            backdrop-filter: blur(8px);
        }

        .celebration-modal.show {
            display: flex;
            animation: popIn 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .celebration-title-img {
            max-width: 480px;
            max-height: 240px;
            object-fit: contain;
            filter: drop-shadow(0 0 30px rgba(255, 215, 0, 0.9));
            animation: winBannerBounce 1.5s infinite alternate ease-in-out;
        }

        @keyframes winBannerBounce {
            0% { transform: scale(0.95); }
            100% { transform: scale(1.05); }
        }

        .celebration-amount {
            font-size: 64px;
            font-weight: 900;
            color: #ffd54f;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.9), 0 0 25px rgba(255, 215, 0, 0.8);
            margin-top: 10px;
            font-family: 'Roboto Condensed', sans-serif;
        }

        /* Settings Modal */
        .settings-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            z-index: 900;
            display: none;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }

        .settings-modal-overlay.show {
            display: flex;
        }

        .settings-card {
            background: #250228;
            border: 2px solid #ffb300;
            border-radius: 8px;
            padding: 24px;
            width: 90%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            gap: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.9);
        }

        .settings-title {
            font-size: 22px;
            font-weight: 800;
            color: #ffd54f;
            text-align: center;
            letter-spacing: 1px;
        }

        .settings-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 15px;
            font-weight: 700;
        }

        .settings-slider {
            width: 150px;
            accent-color: #ffd54f;
        }

        .btn-close-settings {
            background: linear-gradient(135deg, #ffb300, #ff8f00);
            border: none;
            border-radius: 4px;
            padding: 10px;
            color: #2e1c02;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            letter-spacing: 1px;
            margin-top: 6px;
        }

        .btn-close-settings:hover {
            filter: brightness(1.15);
        }

        /* Responsive Fixes - Mobile & Tablet Perfection */
        @media (max-width: 768px) {
            .game-viewport {
                min-height: calc(100vh - 60px);
                height: auto;
                padding: 4px 4px 16px 4px;
                align-items: flex-start;
            }
            .cabinet {
                padding: 4px;
                min-height: auto;
            .game-viewport {
                padding: 4px;
                min-height: calc(100vh - 60px);
                align-items: flex-start;
            }
            .cabinet {
                width: 100%;
                max-width: 100%;
                min-height: unset;
                padding: 4px 6px;
                box-sizing: border-box;
            }
            .top-status-bar {
                height: 22px;
                font-size: 11px;
                margin-bottom: 2px;
            }
            .logo-container {
                height: 36px;
                margin-bottom: 2px;
            }
            .logo-img {
                max-height: 32px;
            }
            .reels-and-nav-row, .help-and-nav-row {
                flex-direction: column;
                align-items: center;
                gap: 8px;
                min-height: unset;
                width: 100%;
            }
            .side-nav-column {
                order: -1;
                flex-direction: row;
                justify-content: center;
                width: 100%;
                gap: 16px;
                margin: 2px 0 6px 0;
            }
            .side-circle-btn {
                width: 38px;
                height: 38px;
                font-size: 16px;
                border-width: 2px;
            }
            .reels-stage {
                width: 100%;
                max-width: 100%;
                height: auto;
                min-height: unset;
                aspect-ratio: 5 / 4;
                padding: 2px;
                border-radius: 6px;
            }
            .reel-column {
                height: 100%;
            }
            .symbol-cell {
                height: auto;
                aspect-ratio: 1 / 1;
                min-height: 0;
                padding: 2px;
            }
            .symbol-img {
                width: 95%;
                height: 95%;
                object-fit: contain;
            }
            .message-banner-area {
                margin: 4px 0;
                height: auto;
                min-height: 28px;
                padding: 3px 6px;
            }
            .message-text {
                font-size: 12px;
                letter-spacing: 0.5px;
            }
            .bottom-console {
                flex-direction: column;
                gap: 8px;
                width: 100%;
                padding: 4px 0;
                align-items: center;
            }
            .console-displays {
                width: 100%;
                justify-content: center;
                gap: 16px;
            }
            .display-screen {
                font-size: 18px;
                min-width: 65px;
                padding: 3px 8px;
            }
            .display-screen.small-box {
                min-width: 65px;
                font-size: 18px;
            }
            .console-actions {
                width: 100%;
                justify-content: center;
                gap: 8px;
            }
            .gold-rect-btn {
                width: 62px;
                height: 44px;
                font-size: 11px;
            }
            .bet-curve-btn {
                width: 42px;
                height: 44px;
            }
            .spin-btn-main {
                width: 72px;
                height: 72px;
            }
            .paytable-img-wrapper {
                max-height: 380px;
            }
            .pay-val {
                font-size: 9px;
            }
        }

        @media (max-width: 480px) {
            .cabinet {
                padding: 2px 4px;
            }
            .side-circle-btn {
                width: 34px;
                height: 34px;
            }
            .side-circle-btn .icon-char { font-size: 15px; }
            .side-circle-btn .icon-section { font-size: 15px; }
            .gold-rect-btn {
                width: 54px;
                height: 40px;
                font-size: 10px;
            }
            .bet-curve-btn {
                width: 36px;
                height: 40px;
            }
            .bet-curve-btn .sign { font-size: 16px; }
            .bet-curve-btn .label { font-size: 9px; }
            .spin-btn-main {
                width: 66px;
                height: 66px;
            }
            .message-text {
                font-size: 11px;
            }
            .display-screen {
                font-size: 16px;
                min-width: 58px;
                padding: 2px 6px;
            }
            .meter-title {
                font-size: 9.5px;
            }
        }
    </style>
</head>
<body>
@include('customer.header')

<div class="game-viewport" id="gameViewport">
    <div class="cabinet">
        <!-- Top Status Bar (Always present) -->
        <div class="top-status-bar">
            <div class="clock-display" id="clockDisplay">10:38</div>
            <div class="mode-badge" id="modeBadge" title="Click to toggle Demo / Real Mode" style="background: {{ auth()->check() ? '#2e7d32' : '#b71c1c' }};">{{ auth()->check() ? 'REAL MONEY' : 'FREEPLAY' }}</div>
        </div>

        <!-- Logo Area (Always present) -->
        <div class="logo-container" id="logoContainer">
            <img src="{{ asset('games/lucky-joker-100/assets/ui/logo.webp') }}" alt="Lucky Joker 100" class="logo-img">
        </div>

        <!-- ==================================================== -->
        <!-- VIEW 1: MAIN GAME PLAY STAGE                         -->
        <!-- ==================================================== -->
        <div class="main-play-stage" id="mainPlayStage">
            <div class="reels-and-nav-row">
                <!-- 5 Reel Columns (5x4) -->
                <div class="reels-stage" id="reelsStage">
                    <canvas class="win-lines-canvas" id="winLinesCanvas"></canvas>
                    @for ($col = 0; $col < 5; $col++)
                        <div class="reel-column" id="reelCol{{ $col }}" data-col="{{ $col }}">
                            <div class="reel-strip" id="reelStrip{{ $col }}">
                                <!-- Injected dynamically via JS -->
                            </div>
                        </div>
                    @endfor
                </div>

                <!-- Right-Hand Side Vertical Action Buttons (Game Mode) -->
                <div class="side-nav-column" id="gameSideNav">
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
                </div>
            </div>

            <!-- Message Banner Console -->
            <div class="message-banner-area">
                <div class="message-text" id="messageText">MIN. BET 50 - MAX. BET 3000</div>
            </div>

            <!-- Bottom Console Controls (Amatic Classic Cabinet) -->
            <div class="bottom-console">
                <!-- Left Displays (Freeplay, Lines, Bet) -->
                <div class="console-displays">
                    <div class="display-group" style="display:none;">
                        <span class="display-label" id="balanceLabel">BALANCE</span>
                        <div class="display-screen" id="balanceDisplay">10000</div>
                    </div>
                    <div class="display-group">
                        <span class="display-label">LINES</span>
                        <div class="display-screen small-box" id="linesDisplay">100</div>
                    </div>
                    <div class="display-group">
                        <span class="display-label">BET</span>
                        <div class="display-screen small-box" id="betDisplay">50</div>
                    </div>
                </div>

                <!-- Right Action Buttons Console -->
                <div class="console-actions">
                    <button class="gold-rect-btn" id="btnMaxBet" title="Max Bet">
                        <span>MAX</span>
                        <span>BET</span>
                    </button>

                    <button class="gold-rect-btn" id="btnAuto" title="Autoplay">
                        <div class="auto-btn-inner">
                            <svg class="auto-circular-svg" viewBox="0 0 44 44" width="36" height="36">
                                <path d="M 22,6 A 16,16 0 1,1 9,27" fill="none" stroke="#3e2723" stroke-width="3.5" stroke-linecap="round"/>
                                <polygon points="22,1 28,6 22,11" fill="#3e2723"/>
                                <text x="22" y="25" text-anchor="middle" font-family="'Roboto Condensed', sans-serif" font-weight="900" font-size="9" fill="#3e2723" letter-spacing="0.5">AUTO</text>
                            </svg>
                        </div>
                    </button>

                    <div class="spin-cluster">
                        <button class="bet-curve-btn minus-btn" id="btnMinusBet" title="Decrease Bet">
                            <span class="sign">-</span>
                            <span class="label">BET</span>
                        </button>

                        <button class="spin-btn-main" id="btnSpin" title="Spin"></button>

                        <button class="bet-curve-btn plus-btn" id="btnPlusBet" title="Increase Bet">
                            <span class="sign">+</span>
                            <span class="label">BET</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================================================== -->
        <!-- VIEW 2: HELP / PAYTABLE / GAME RULES STAGE           -->
        <!-- (Replaces Game Stage when ? is clicked)              -->
        <!-- ==================================================== -->
        <div class="main-help-stage" id="mainHelpStage">
            <div class="help-and-nav-row">
                <div class="help-content-wrapper">
                    <!-- PAGE 1: PAYTABLE (Screenshot 2) -->
                    <div class="help-page-view" id="pagePaytable">
                        <div class="paytable-board">
                            <div class="paytable-img-wrapper">
                                <!-- Horseshoe Box (Top Left) -->
                                <div class="pay-overlay-box box-horseshoe">
                                    <div class="pay-row"><span>5 -</span><b id="payHorseshoe5">200</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="payHorseshoe4">50</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="payHorseshoe3">20</b></div>
                                </div>

                                <!-- Lucky 7 Box (Top Center) -->
                                <div class="pay-overlay-box box-seven">
                                    <div class="pay-row"><span>5 -</span><b id="paySeven5">2000</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="paySeven4">100</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="paySeven3">25</b></div>
                                    <div class="pay-row"><span>2 -</span><b id="paySeven2">5</b></div>
                                </div>

                                <!-- Watermelon Box (Top Right) -->
                                <div class="pay-overlay-box box-melon">
                                    <div class="pay-row"><span>5 -</span><b id="payMelon5">200</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="payMelon4">50</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="payMelon3">20</b></div>
                                </div>

                                <!-- Grapes Box (Middle Left) -->
                                <div class="pay-overlay-box box-grapes">
                                    <div class="pay-row"><span>5 -</span><b id="payGrapes5">80</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="payGrapes4">30</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="payGrapes3">10</b></div>
                                </div>

                                <!-- WILD Explanatory Box (Center) -->
                                <div class="pay-overlay-box box-wild">
                                    <div class="wild-desc-text">The WILD symbol replaces any symbol on the same reel.</div>
                                </div>

                                <!-- Fruit Combo Box (Middle Right) -->
                                <div class="pay-overlay-box box-fruits">
                                    <div class="pay-row"><span>5 -</span><b id="payFruit5">50</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="payFruit4">15</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="payFruit3">5</b></div>
                                </div>

                                <!-- Bell Scatter Box (Bottom Left) -->
                                <div class="pay-overlay-box box-bell">
                                    <div class="pay-row"><span>5 -</span><b id="payBell5">5000</b></div>
                                    <div class="pay-row"><span>4 -</span><b id="payBell4">1000</b></div>
                                    <div class="pay-row"><span>3 -</span><b id="payBell3">150</b></div>
                                </div>

                                <!-- Star Scatter Box (Bottom Right) -->
                                <div class="pay-overlay-box box-star">
                                    <div class="pay-row"><span>3 -</span><b id="payStar3">1000</b></div>
                                </div>
                            </div>

                            <div class="paytable-disclaimer">
                                MALFUNCTION VOIDS ALL PAYS AND PLAYS.<br>
                                FOR MORE INFORMATION, SEE THE GAME RULES.
                            </div>
                        </div>
                    </div>

                    <!-- PAGE 2: GAME RULES (Screenshot 3) -->
                    <div class="help-page-view" id="pageRules" style="display: none;">
                        <div class="rules-card-container">
                            <h2 class="rules-title">Lucky Joker 100 Game Rules</h2>
                            <h3 class="rules-section-title">Game Overview</h3>
                            <ul class="rules-list">
                                <li>Lucky Joker 100 is a 5 reel, 4 row slot featuring Stacked symbols, SCATTER symbols, WILD substitutions and EXPANDING WILD symbols.</li>
                                <li>The game is played with 100 lines (fixed).</li>
                                <li>Line wins pay leftmost to right on adjacent reels.</li>
                                <li>All wins only occur on active lines (except SCATTER wins).</li>
                                <li>Only the highest line win is paid on each line played.</li>
                                <li>Line wins are a multiple of the line bet.</li>
                                <li>Line wins from different lines are added.</li>
                                <li>Only the highest SCATTER win combination is paid.</li>
                                <li>SCATTER wins are a multiple of the total bet.</li>
                                <li>Wins from SCATTER symbols are added to the line wins.</li>
                                <li>The BELL symbol is a SCATTER symbol and pays on any position.</li>
                                <li>The STAR symbol is a SCATTER symbol and pays on any position.</li>
                                <li>The STAR symbol appears only on reel 1, 3 and 5.</li>
                                <li>All values in the paytable are based on the current bet level. These values will be changed automatically if the bet level will be changed.</li>
                                <li>Payouts according to the paytable are made only if the specified number of symbols is of a kind.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- PAGE 3: 100 PAYLINES DIAGRAM VIEW -->
                    <div class="help-page-view" id="pagePaylines" style="display: none;">
                        <div class="paylines-card-container">
                            <img src="{{ asset('games/lucky-joker-100/assets/ui/paylines_panel.webp') }}" alt="100 Paylines" class="paylines-panel-img">
                        </div>
                    </div>
                </div>

                <!-- Right-Hand Side Vertical Action Buttons (Help Mode) -->
                <div class="side-nav-column" id="helpSideNav">
                    <button class="side-circle-btn active" id="helpBtnPaytable" title="Paytable">
                        <span class="icon-char">i</span>
                    </button>
                    <button class="side-circle-btn" id="helpBtnRules" title="Game Rules">
                        <span class="icon-section">§</span>
                    </button>
                    <div class="nav-spacer"></div>
                    <button class="side-circle-btn" id="helpBtnNext" title="Next Page">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    <button class="side-circle-btn" id="helpBtnPrev" title="Previous Page">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <button class="side-circle-btn" id="helpBtnClose" title="Return to Game">
                        <i class="fas fa-reply"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Big Win / Mega Win Celebration Modal -->
<div class="celebration-modal" id="celebrationModal">
    <img src="{{ asset('games/lucky-joker-100/assets/ui/banner_big_win.webp') }}" alt="Big Win" class="celebration-title-img" id="celebrationImg">
    <div class="celebration-amount" id="celebrationAmount">0</div>
</div>

<!-- Settings Modal -->
<div class="settings-modal-overlay" id="settingsModal">
    <div class="settings-card">
        <h3 class="settings-title"><i class="fas fa-sliders-h"></i> Game Settings</h3>
        <div class="settings-row">
            <span>Sound Effects (SFX)</span>
            <input type="range" class="settings-slider" id="sliderSfx" min="0" max="100" value="80">
        </div>
        <div class="settings-row">
            <span>Background Music</span>
            <input type="range" class="settings-slider" id="sliderBgm" min="0" max="100" value="50">
        </div>
        <div class="settings-row">
            <span>Fast / Turbo Spin</span>
            <input type="checkbox" id="checkTurbo" style="width:20px; height:20px; accent-color:#ffd54f;">
        </div>
        <div class="settings-row">
            <span>Fullscreen Mode</span>
            <button class="gold-rect-btn" id="btnToggleFull" style="height:36px; width:100px;">TOGGLE</button>
        </div>
        <button class="btn-close-settings" id="btnCloseSettings">CLOSE</button>
    </div>
</div>

<!-- Background Audio -->
<audio id="bgMusic" loop src="{{ asset('assets/audio/games/lucky_joker_100_bg.mp3') }}" preload="auto"></audio>

<script>
(function() {
    'use strict';

    // -----------------------------------------------------------
    // Game State & Configuration
    // -----------------------------------------------------------
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const isUserLoggedIn = {{ auth()->check() ? 'true' : 'false' }};
    const userRealBalance = {{ auth()->check() ? (float)auth()->user()->balance : 0.00 }};
    
    let isDemoMode = !isUserLoggedIn; // Default to REAL MONEY for logged in players
    let balance = isDemoMode ? 10000.00 : userRealBalance;
    let demoSpinsCount = 0;
    const demoSpinLimit = {{ (int)($settings->demo_spin_limit ?? 3) }};

    // Bet levels from min 50 to max 3000
    const betSteps = [50, 100, 150, 200, 250, 300, 500, 750, 1000, 1500, 2000, 2500, 3000];
    let currentBetIndex = 0;
    let currentBet = betSteps[currentBetIndex];

    let isSpinning = false;
    let isAutoPlaying = false;
    let isTurbo = false;
    let isMuted = false;
    let sfxVolume = 0.8;
    let bgmVolume = 0.5;

    // Assets Base URL
    const LJ_ASSETS = "{{ asset('games/lucky-joker-100/assets') }}/";

    // Symbols Definition
    const SYMBOLS = {
        'SEVEN': { src: LJ_ASSETS + 'symbols/seven.webp', name: '7' },
        'HORSESHOE': { src: LJ_ASSETS + 'symbols/horseshoe.webp', name: 'Horseshoe' },
        'MELON': { src: LJ_ASSETS + 'symbols/watermelon.webp', name: 'Watermelon' },
        'GRAPES': { src: LJ_ASSETS + 'symbols/grapes.webp', name: 'Grapes' },
        'BELL': { src: LJ_ASSETS + 'symbols/bell.webp', name: 'Bell' },
        'CHERRY': { src: LJ_ASSETS + 'symbols/cherry.webp', name: 'Cherry' },
        'ORANGE': { src: LJ_ASSETS + 'symbols/orange.webp', name: 'Orange' },
        'PLUM': { src: LJ_ASSETS + 'symbols/plum.webp', name: 'Plum' },
        'LEMON': { src: LJ_ASSETS + 'symbols/lemon.webp', name: 'Lemon' },
        'STAR_SCATTER': { src: LJ_ASSETS + 'symbols/star.webp', name: 'Star' },
        'JOKER_WILD': { src: LJ_ASSETS + 'symbols/wild_head.webp', name: 'Wild' }
    };

    // Initial 5x4 Grid matching Screenshot 1
    let currentGrid = [
        ['CHERRY', 'CHERRY', 'ORANGE', 'SEVEN', 'HORSESHOE'],
        ['PLUM', 'PLUM', 'STAR_SCATTER', 'MELON', 'GRAPES'],
        ['PLUM', 'PLUM', 'GRAPES', 'MELON', 'GRAPES'],
        ['PLUM', 'PLUM', 'GRAPES', 'MELON', 'GRAPES']
    ];

    // Preloaded Wild Animation Frames
    const wildFrames = [];
    for (let i = 0; i < 30; i++) {
        const img = new Image();
        img.src = `${LJ_ASSETS}anim/wild_frame_${i}.webp`;
        wildFrames.push(img);
    }

    // Audio Synthesizer (Realistic Arcade Slot SFX)
    let audioCtx = null;
    function getAudioContext() {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        return audioCtx;
    }

    function playBeep(freq, type, duration, delay = 0, volMultiplier = 1) {
        if (isMuted) return;
        try {
            const ctx = getAudioContext();
            setTimeout(() => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, ctx.currentTime);
                gain.gain.setValueAtTime(sfxVolume * 0.25 * volMultiplier, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + duration);
            }, delay * 1000);
        } catch (e) {}
    }

    function playReelTick() {
        playBeep(320 + Math.random() * 80, 'triangle', 0.04, 0, 0.4);
    }

    function playReelStop() {
        playBeep(120, 'square', 0.08, 0, 0.8);
        playBeep(80, 'sine', 0.12, 0.02, 1);
    }

    function playWinJingle() {
        const notes = [523.25, 659.25, 783.99, 1046.50]; // C E G C
        notes.forEach((f, i) => playBeep(f, 'sine', 0.18, i * 0.08, 1));
    }

    function playWildExpandSound() {
        const notes = [392, 523.25, 659.25, 880, 1046.5];
        notes.forEach((f, i) => playBeep(f, 'triangle', 0.22, i * 0.06, 1.2));
    }

    const bgMusic = document.getElementById('bgMusic');
    function initBgm() {
        if (bgMusic && !isMuted) {
            bgMusic.volume = bgmVolume;
            bgMusic.play().catch(() => {});
        }
    }

    // Live Digital Clock (Matches Screenshots 10:38 / 10:39)
    function updateClock() {
        const now = new Date();
        const hrs = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        document.getElementById('clockDisplay').textContent = `${hrs}:${mins}`;
    }
    setInterval(updateClock, 1000);
    updateClock();

    // DOM Elements
    const mainPlayStage = document.getElementById('mainPlayStage');
    const mainHelpStage = document.getElementById('mainHelpStage');
    const gameSideNav = document.getElementById('gameSideNav');
    const helpSideNav = document.getElementById('helpSideNav');

    const balanceDisplay = document.getElementById('balanceDisplay');
    const balanceLabel = document.getElementById('balanceLabel');
    const betDisplay = document.getElementById('betDisplay');
    const messageText = document.getElementById('messageText');
    const btnSpin = document.getElementById('btnSpin');
    const btnMaxBet = document.getElementById('btnMaxBet');
    const btnAuto = document.getElementById('btnAuto');
    const btnMinusBet = document.getElementById('btnMinusBet');
    const btnPlusBet = document.getElementById('btnPlusBet');
    const modeBadge = document.getElementById('modeBadge');
    const celebrationModal = document.getElementById('celebrationModal');
    const celebrationImg = document.getElementById('celebrationImg');
    const celebrationAmount = document.getElementById('celebrationAmount');
    const winLinesCanvas = document.getElementById('winLinesCanvas');

    // Navigation and Help Buttons
    const btnHelp = document.getElementById('btnHelp');
    const helpBtnPaytable = document.getElementById('helpBtnPaytable');
    const helpBtnRules = document.getElementById('helpBtnRules');
    const helpBtnNext = document.getElementById('helpBtnNext');
    const helpBtnPrev = document.getElementById('helpBtnPrev');
    const helpBtnClose = document.getElementById('helpBtnClose');

    const pagePaytable = document.getElementById('pagePaytable');
    const pageRules = document.getElementById('pageRules');
    const pagePaylines = document.getElementById('pagePaylines');
    const helpPages = [pagePaytable, pageRules, pagePaylines];
    let currentHelpPage = 0;

    // Render Initial Grid in DOM
    function renderGrid(grid) {
        for (let col = 0; col < 5; col++) {
            const strip = document.getElementById(`reelStrip${col}`);
            strip.innerHTML = '';
            for (let row = 0; row < 4; row++) {
                const symKey = grid[row][col] || 'LEMON';
                const cell = document.createElement('div');
                cell.className = 'symbol-cell';
                cell.id = `cell_${row}_${col}`;
                cell.innerHTML = `<img src="${SYMBOLS[symKey].src}" alt="${symKey}" class="symbol-img">`;
                strip.appendChild(cell);
            }
        }
    }

    renderGrid(currentGrid);

    // Update Bet and Paytable Display Dynamically (Matches Screenshot 2)
    function updateBetUI() {
        betDisplay.textContent = currentBet;
        btnMinusBet.disabled = (currentBetIndex === 0) || isSpinning;
        btnPlusBet.disabled = (currentBetIndex === betSteps.length - 1) || isSpinning;
        btnMaxBet.disabled = isSpinning;

        if (!isSpinning) {
            messageText.textContent = `MIN. BET 50 - MAX. BET 3000`;
            messageText.classList.remove('message-win-highlight');
        }

        // Dynamically scale paytable based on current bet (Screenshot 2 exact values at bet 50)
        const ratio = currentBet / 50;

        document.getElementById('payHorseshoe5').textContent = Math.round(200 * ratio);
        document.getElementById('payHorseshoe4').textContent = Math.round(50 * ratio);
        document.getElementById('payHorseshoe3').textContent = Math.round(20 * ratio);

        document.getElementById('paySeven5').textContent = Math.round(2000 * ratio);
        document.getElementById('paySeven4').textContent = Math.round(100 * ratio);
        document.getElementById('paySeven3').textContent = Math.round(25 * ratio);
        document.getElementById('paySeven2').textContent = Math.round(5 * ratio);

        document.getElementById('payMelon5').textContent = Math.round(200 * ratio);
        document.getElementById('payMelon4').textContent = Math.round(50 * ratio);
        document.getElementById('payMelon3').textContent = Math.round(20 * ratio);

        document.getElementById('payGrapes5').textContent = Math.round(80 * ratio);
        document.getElementById('payGrapes4').textContent = Math.round(30 * ratio);
        document.getElementById('payGrapes3').textContent = Math.round(10 * ratio);

        document.getElementById('payFruit5').textContent = Math.round(50 * ratio);
        document.getElementById('payFruit4').textContent = Math.round(15 * ratio);
        document.getElementById('payFruit3').textContent = Math.round(5 * ratio);

        document.getElementById('payBell5').textContent = Math.round(5000 * ratio);
        document.getElementById('payBell4').textContent = Math.round(1000 * ratio);
        document.getElementById('payBell3').textContent = Math.round(150 * ratio);

        document.getElementById('payStar3').textContent = Math.round(1000 * ratio);
    }

    updateBetUI();

    // Mode Toggle (Demo Freeplay vs Real Money)
    modeBadge.addEventListener('click', function() {
        if (!isUserLoggedIn) {
            alert('To play with real money, please log in with your account.');
            return;
        }
        if (isSpinning) return;

        isDemoMode = !isDemoMode;
        if (isDemoMode) {
            modeBadge.textContent = 'FREEPLAY';
            modeBadge.style.background = '#b71c1c';
            balanceLabel.textContent = 'FREEPLAY';
            balance = 10000.00;
        } else {
            modeBadge.textContent = 'REAL MONEY';
            modeBadge.style.background = '#2e7d32';
            balanceLabel.textContent = 'BALANCE';
            balance = userRealBalance;
        }
        balanceDisplay.textContent = balance.toFixed(0);
    });

    // Bet Control Buttons
    btnMinusBet.addEventListener('click', function() {
        if (isSpinning || currentBetIndex <= 0) return;
        currentBetIndex--;
        currentBet = betSteps[currentBetIndex];
        playBeep(440, 'sine', 0.05);
        updateBetUI();
    });

    btnPlusBet.addEventListener('click', function() {
        if (isSpinning || currentBetIndex >= betSteps.length - 1) return;
        currentBetIndex++;
        currentBet = betSteps[currentBetIndex];
        playBeep(520, 'sine', 0.05);
        updateBetUI();
    });

    btnMaxBet.addEventListener('click', function() {
        if (isSpinning) return;
        currentBetIndex = betSteps.length - 1;
        currentBet = betSteps[currentBetIndex];
        playBeep(660, 'sine', 0.08);
        updateBetUI();
    });

    // Autoplay Toggle
    btnAuto.addEventListener('click', function() {
        isAutoPlaying = !isAutoPlaying;
        if (isAutoPlaying) {
            btnAuto.classList.add('active-auto');
            if (!isSpinning) startSpin();
        } else {
            btnAuto.classList.remove('active-auto');
        }
    });

    // Clear Winning Highlights
    function clearHighlights() {
        document.querySelectorAll('.win-frame-overlay').forEach(el => el.remove());
        document.querySelectorAll('.expanding-wild-container').forEach(el => el.remove());
        const ctx = winLinesCanvas.getContext('2d');
        ctx.clearRect(0, 0, winLinesCanvas.width, winLinesCanvas.height);
    }

    // Draw Winning Neon Lines across winning cells
    function drawWinLine(positions) {
        if (!positions || positions.length < 2) return;
        const rect = reelsStage.getBoundingClientRect();
        winLinesCanvas.width = rect.width;
        winLinesCanvas.height = rect.height;

        const ctx = winLinesCanvas.getContext('2d');
        ctx.clearRect(0, 0, rect.width, rect.height);

        const colWidth = rect.width / 5;
        const rowHeight = rect.height / 4;

        ctx.beginPath();
        positions.forEach(([r, c], idx) => {
            const x = c * colWidth + colWidth / 2;
            const y = r * rowHeight + rowHeight / 2;
            if (idx === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });

        ctx.strokeStyle = '#ff0055';
        ctx.lineWidth = 6;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.shadowColor = '#ff66ff';
        ctx.shadowBlur = 16;
        ctx.stroke();

        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2.5;
        ctx.stroke();
    }

    // Expanding Wild Animation
    function playExpandingWild(colIndex, callback) {
        playWildExpandSound();
        const reelCol = document.getElementById(`reelCol${colIndex}`);
        if (!reelCol) {
            if (callback) callback();
            return;
        }

        const container = document.createElement('div');
        container.className = 'expanding-wild-container';
        const img = document.createElement('img');
        img.className = 'expanding-wild-img';
        img.src = wildFrames[0].src;
        container.appendChild(img);
        reelCol.appendChild(container);

        let f = 0;
        const interval = setInterval(() => {
            f++;
            if (f < wildFrames.length) {
                img.src = wildFrames[f].src;
            } else {
                clearInterval(interval);
                if (callback) callback();
            }
        }, 50);
    }

    // -----------------------------------------------------------
    // Reel Spin Animation & Backend Integration
    // -----------------------------------------------------------
    btnSpin.addEventListener('click', function() {
        initBgm();
        getAudioContext();
        if (isSpinning) return;
        startSpin();
    });

    async function startSpin() {
        if (isSpinning) return;

        if (balance < currentBet) {
            messageText.textContent = 'INSUFFICIENT BALANCE!';
            messageText.classList.add('message-win-highlight');
            isAutoPlaying = false;
            btnAuto.classList.remove('active-auto');
            return;
        }

        balance -= currentBet;
        balanceDisplay.textContent = balance.toFixed(0);
        if (!isDemoMode && typeof window.updateGlobalBalance === 'function') {
            window.updateGlobalBalance(balance);
        }

        if (isDemoMode) {
            demoSpinsCount++;
        }

        isSpinning = true;
        btnSpin.disabled = true;
        btnSpin.classList.add('spinning');
        clearHighlights();
        messageText.textContent = 'GOOD LUCK!';
        messageText.classList.remove('message-win-highlight');

        const spinInterval = setInterval(playReelTick, 90);

        for (let c = 0; c < 5; c++) {
            const strip = document.getElementById(`reelStrip${c}`);
            strip.style.transition = 'none';
            strip.style.transform = 'translateY(0px)';
        }

        try {
            const response = await fetch("{{ route('luckyjoker.spin') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    bet_amount: currentBet,
                    is_demo: isDemoMode,
                    demo_spins_count: demoSpinsCount
                })
            });

            const data = await response.json();

            if (data.status === 'deposit_required') {
                clearInterval(spinInterval);
                alert(data.message || 'Demo limit reached. Please deposit to play.');
                isSpinning = false;
                btnSpin.disabled = false;
                btnSpin.classList.remove('spinning');
                isAutoPlaying = false;
                btnAuto.classList.remove('active-auto');
                return;
            }

            if (data.error) {
                throw new Error(data.error);
            }

            const finalGrid = data.grid;
            const isWin = data.is_win;
            const winAmount = data.win_amount || 0;
            const winningLines = data.winning_lines || [];
            const hasWild = data.has_expanding_wild;
            const wildCols = data.wild_columns || [];

            const stopDelays = isTurbo ? [300, 450, 600, 750, 900] : [700, 1000, 1300, 1600, 1900];

            stopDelays.forEach((delay, colIdx) => {
                setTimeout(() => {
                    playReelStop();
                    for (let r = 0; r < 4; r++) {
                        const cell = document.getElementById(`cell_${r}_${colIdx}`);
                        const sym = finalGrid[r][colIdx];
                        cell.querySelector('.symbol-img').src = SYMBOLS[sym].src;
                    }

                    if (colIdx === 4) {
                        clearInterval(spinInterval);
                        onAllReelsStopped(isWin, winAmount, winningLines, hasWild, wildCols, data.new_balance);
                    }
                }, delay);
            });

        } catch (err) {
            clearInterval(spinInterval);
            console.error('Spin error:', err);
            messageText.textContent = 'NETWORK / BALANCE ERROR';
            isSpinning = false;
            btnSpin.disabled = false;
            btnSpin.classList.remove('spinning');
            isAutoPlaying = false;
            btnAuto.classList.remove('active-auto');
        }
    }

    function onAllReelsStopped(isWin, winAmount, winningLines, hasWild, wildCols, newBalance) {
        if (hasWild && wildCols && wildCols.length > 0) {
            wildCols.forEach(col => {
                playExpandingWild(col, () => {
                    processWinOutcome(isWin, winAmount, winningLines, newBalance);
                });
            });
        } else {
            processWinOutcome(isWin, winAmount, winningLines, newBalance);
        }
    }

    function processWinOutcome(isWin, winAmount, winningLines, newBalance) {
        if (isWin && winAmount > 0) {
            playWinJingle();

            if (newBalance !== null && newBalance !== undefined) {
                balance = newBalance;
            } else {
                balance += winAmount;
            }
            balanceDisplay.textContent = balance.toFixed(0);
            if (!isDemoMode && typeof window.updateGlobalBalance === 'function') {
                window.updateGlobalBalance(balance);
            }

            winningLines.forEach(line => {
                if (line.positions) {
                    line.positions.forEach(([r, c]) => {
                        const cell = document.getElementById(`cell_${r}_${c}`);
                        if (cell && !cell.querySelector('.win-frame-overlay')) {
                            const overlay = document.createElement('div');
                            overlay.className = 'win-frame-overlay';
                            cell.appendChild(overlay);
                        }
                    });
                }
            });

            if (winningLines.length > 0 && winningLines[0].positions) {
                drawWinLine(winningLines[0].positions);
            }

            const firstLine = winningLines[0];
            messageText.innerHTML = `LINE ${firstLine.line}: WIN: ${firstLine.win} &nbsp;|&nbsp; TOTAL WIN: ${winAmount}`;
            messageText.classList.add('message-win-highlight');

            if (winAmount >= currentBet * 5) {
                showCelebration(winAmount);
            } else {
                finishSpinRound();
            }

        } else {
            messageText.textContent = 'MIN. BET 50 - MAX. BET 3000';
            messageText.classList.remove('message-win-highlight');
            finishSpinRound();
        }
    }

    function showCelebration(amount) {
        celebrationModal.classList.add('show');
        if (amount >= currentBet * 20) {
            celebrationImg.src = LJ_ASSETS + 'ui/banner_mega_win.webp';
        } else {
            celebrationImg.src = LJ_ASSETS + 'ui/banner_big_win.webp';
        }

        let start = 0;
        const dur = 1400;
        const stepTime = 30;
        const steps = dur / stepTime;
        const inc = amount / steps;
        const interval = setInterval(() => {
            start += inc;
            playBeep(880, 'sine', 0.03, 0, 0.4);
            if (start >= amount) {
                celebrationAmount.textContent = Math.round(amount);
                clearInterval(interval);
                setTimeout(() => {
                    celebrationModal.classList.remove('show');
                    finishSpinRound();
                }, 1200);
            } else {
                celebrationAmount.textContent = Math.round(start);
            }
        }, stepTime);
    }

    function finishSpinRound() {
        isSpinning = false;
        btnSpin.disabled = false;
        btnSpin.classList.remove('spinning');

        if (isAutoPlaying) {
            setTimeout(() => {
                if (isAutoPlaying && !isSpinning) {
                    startSpin();
                }
            }, isTurbo ? 600 : 1200);
        }
    }

    // -----------------------------------------------------------
    // HELP MODE & MULTI-PAGE NAVIGATION (Screenshots 2 & 3 & 5)
    // -----------------------------------------------------------
    function openHelpMode(pageIdx = 0) {
        if (isSpinning) return;
        currentHelpPage = pageIdx;
        showHelpPage(currentHelpPage);
        mainPlayStage.style.display = 'none';
        mainHelpStage.style.display = 'flex';
    }

    function closeHelpMode() {
        mainHelpStage.style.display = 'none';
        mainPlayStage.style.display = 'flex';
    }

    function showHelpPage(idx) {
        currentHelpPage = (idx + helpPages.length) % helpPages.length;
        helpPages.forEach((page, i) => {
            page.style.display = (i === currentHelpPage) ? 'flex' : 'none';
        });

        // Toggle active states
        helpBtnPaytable.classList.toggle('active', currentHelpPage === 0);
        helpBtnRules.classList.toggle('active', currentHelpPage === 1);

        // Matching Screenshot 3: When on Game Rules page, show only close/return at bottom
        if (currentHelpPage === 1) {
            helpBtnNext.style.display = 'none';
            helpBtnPrev.style.display = 'none';
        } else {
            helpBtnNext.style.display = 'flex';
            helpBtnPrev.style.display = 'flex';
        }
    }

    // Help Nav Events
    btnHelp.addEventListener('click', () => openHelpMode(0));
    helpBtnPaytable.addEventListener('click', () => showHelpPage(0));
    helpBtnRules.addEventListener('click', () => showHelpPage(1));
    helpBtnNext.addEventListener('click', () => showHelpPage(currentHelpPage + 1));
    helpBtnPrev.addEventListener('click', () => showHelpPage(currentHelpPage - 1));
    helpBtnClose.addEventListener('click', closeHelpMode);

    // -----------------------------------------------------------
    // Settings Modal
    // -----------------------------------------------------------
    const settingsModal = document.getElementById('settingsModal');
    const btnSettings = document.getElementById('btnSettings');
    const btnCloseSettings = document.getElementById('btnCloseSettings');
    const sliderSfx = document.getElementById('sliderSfx');
    const sliderBgm = document.getElementById('sliderBgm');
    const checkTurbo = document.getElementById('checkTurbo');
    const btnToggleFull = document.getElementById('btnToggleFull');

    btnSettings.addEventListener('click', () => settingsModal.classList.add('show'));
    btnCloseSettings.addEventListener('click', () => settingsModal.classList.remove('show'));
    settingsModal.addEventListener('click', (e) => {
        if (e.target === settingsModal) settingsModal.classList.remove('show');
    });

    sliderSfx.addEventListener('input', (e) => { sfxVolume = e.target.value / 100; });
    sliderBgm.addEventListener('input', (e) => {
        bgmVolume = e.target.value / 100;
        if (bgMusic) bgMusic.volume = bgmVolume;
    });
    checkTurbo.addEventListener('change', (e) => { isTurbo = e.target.checked; });

    // Sound Toggle Button
    const btnSound = document.getElementById('btnSound');
    const soundIcon = document.getElementById('soundIcon');
    btnSound.addEventListener('click', () => {
        isMuted = !isMuted;
        if (isMuted) {
            btnSound.classList.add('muted');
            soundIcon.className = 'fas fa-volume-mute';
            if (bgMusic) bgMusic.pause();
        } else {
            btnSound.classList.remove('muted');
            soundIcon.className = 'fas fa-volume-up';
            initBgm();
        }
    });

    // Fullscreen Support
    function toggleFullScreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    }

    btnToggleFull.addEventListener('click', toggleFullScreen);

})();
</script>
</body>
</html>
