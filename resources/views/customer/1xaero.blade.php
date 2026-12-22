@php
    $user = auth()->user();
    $currency = $user ? $user->currency : 'BDT';
    $balance = $user ? (float)$user->balance : 1000.00;
    $activeDesign = (int)\App\Models\Setting::getVal('active_helicopter_design_1xaero', \App\Models\Setting::getVal('active_helicopter_design', 1));
    $bgMusic = \App\Models\Setting::getVal('game_bg_music_1xaero', \App\Models\Setting::getVal('game_bg_music', ''));
    $countdownSound = \App\Models\Setting::getVal('game_countdown_sound_1xaero', \App\Models\Setting::getVal('game_countdown_sound', ''));
    $countdownTime = (int)\App\Models\Setting::getVal('game_countdown_time_1xaero', \App\Models\Setting::getVal('game_countdown_time', 10));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>1xAero™ — Turbo Games Official Flight</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg-main: #0c1527;
            --bg-panel: #111d33;
            --bg-card: #16243f;
            --bg-input: #0a1120;
            --accent-cyan: #00f2fe;
            --accent-blue: #0284c7;
            --accent-green: #10b981;
            --accent-green-bright: #22c55e;
            --accent-red: #ef4444;
            --accent-orange: #f97316;
            --accent-yellow: #fbbf24;
            --accent-purple: #a855f7;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border-subtle: rgba(255, 255, 255, 0.08);
            --border-accent: rgba(0, 242, 254, 0.3);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: #090e1a;
            color: var(--text-primary);
            overflow-x: hidden;
            min-height: 100vh;
            user-select: none;
        }
        .mono { font-family: 'JetBrains Mono', monospace; }

        /* Top Bar */
        .aero-sub-header {
            background: #080d1a;
            border-bottom: 1px solid var(--border-subtle);
            padding: 8px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
        }
        .aero-sub-header .left-controls {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .brand-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 900;
            font-size: 16px;
            color: #fff;
            text-decoration: none;
        }
        .brand-badge span { color: var(--accent-cyan); }
        .mode-toggle-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: var(--text-secondary);
        }
        .mode-switch {
            position: relative;
            width: 40px;
            height: 20px;
            background: #1e293b;
            border-radius: 20px;
            cursor: pointer;
            transition: 0.2s;
        }
        .mode-switch.active { background: var(--accent-cyan); }
        .mode-switch .knob {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #fff;
            transition: 0.2s;
        }
        .mode-switch.active .knob { left: 22px; }

        .aero-sub-header .right-tools {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .tool-icon-btn {
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 15px;
            cursor: pointer;
            padding: 4px;
            transition: 0.2s;
        }
        .tool-icon-btn:hover { color: #fff; }

        /* App Container */
        .aero-app {
            max-width: 1600px;
            margin: 0 auto;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* Game Header Navigation */
        .game-top-bar {
            background: var(--bg-panel);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .aero-logo {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 900;
            font-size: 22px;
            letter-spacing: -0.5px;
            color: #fff;
        }
        .aero-logo .logo-x {
            color: #3b82f6;
            font-style: italic;
        }
        .aero-logo .logo-aero {
            color: var(--accent-cyan);
            font-weight: 900;
        }

        /* History Multipliers Bar */
        .history-pills-container {
            display: flex;
            align-items: center;
            gap: 6px;
            overflow-x: auto;
            scrollbar-width: none;
            padding: 2px 0;
            max-width: 600px;
        }
        .history-pills-container::-webkit-scrollbar { display: none; }
        .history-pill {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
            white-space: nowrap;
            cursor: pointer;
            transition: transform 0.15s;
        }
        .history-pill:hover { transform: scale(1.05); }
        .pill-blue { background: rgba(2, 132, 199, 0.2); border: 1px solid rgba(2, 132, 199, 0.4); color: #38bdf8; }
        .pill-green { background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.4); color: #34d399; }
        .pill-gold { background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; }
        .pill-purple { background: rgba(168, 85, 247, 0.2); border: 1px solid rgba(168, 85, 247, 0.4); color: #c084fc; }

        .btn-history-clock {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-subtle);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }
        .btn-history-clock:hover { background: rgba(255, 255, 255, 0.1); color: #fff; }

        .header-wallet-card {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .wallet-amount-box {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 14px;
            font-weight: 800;
            color: #fff;
        }
        .wallet-amount-box i { color: var(--accent-cyan); }

        /* Main Game Layout */
        .game-main-grid {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 14px;
            align-items: start;
        }
        @media (max-width: 1024px) {
            .game-main-grid { grid-template-columns: 1fr; }
        }

        /* Left Side Panel */
        .sidebar-panel {
            background: var(--bg-panel);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            height: 680px;
        }
        .sidebar-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-subtle);
            background: rgba(0, 0, 0, 0.2);
        }
        .tab-btn {
            flex: 1;
            padding: 12px 6px;
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s;
            position: relative;
        }
        .tab-btn.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.04);
        }
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--accent-cyan);
        }
        .tab-badge {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 800;
        }

        .tab-content {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }
        .tab-content::-webkit-scrollbar { width: 5px; }
        .tab-content::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 4px; }

        /* Players List */
        .players-list {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .player-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            font-size: 12px;
            transition: background 0.15s;
        }
        .player-row:hover { background: rgba(255, 255, 255, 0.05); }
        .player-left {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-secondary);
            max-width: 130px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .player-left i { font-size: 8px; color: var(--text-muted); }
        .player-bet {
            font-weight: 700;
            color: #fff;
            font-family: 'JetBrains Mono', monospace;
        }
        .player-cashed {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 800;
        }
        .player-odds { color: #94a3b8; font-size: 11px; }
        .player-win { color: var(--accent-green); }

        /* Leaderboard Tab Styling */
        .leaderboard-header-banner {
            text-align: center;
            padding: 10px 0 6px 0;
        }
        .bet-masters-title {
            font-size: 15px;
            font-weight: 900;
            letter-spacing: 1px;
            color: #fff;
            text-transform: uppercase;
        }
        .bet-masters-subtitle {
            font-size: 10.5px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .leaderboard-filter-pills {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin: 10px 0 14px 0;
        }
        .filter-pill {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 3px 12px;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-secondary);
            cursor: pointer;
            transition: 0.2s;
        }
        .filter-pill.active {
            background: var(--accent-cyan);
            color: #000;
            border-color: var(--accent-cyan);
        }

        /* Podium Top 3 */
        .podium-container {
            display: grid;
            grid-template-columns: 1fr 1.15fr 1fr;
            gap: 6px;
            align-items: flex-end;
            margin-bottom: 16px;
            padding: 0 4px;
        }
        .podium-seat {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 10px 6px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .podium-seat:hover {
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.06);
        }
        .podium-seat.first-place {
            background: linear-gradient(180deg, rgba(251, 191, 36, 0.15) 0%, rgba(13, 20, 40, 0.8) 100%);
            border-color: rgba(251, 191, 36, 0.4);
            padding-top: 14px;
        }
        .podium-badge-img {
            width: 48px;
            height: 48px;
            object-fit: contain;
            margin: 0 auto 6px auto;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.5));
        }
        .podium-place-label {
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .first-place .podium-place-label { color: #fbbf24; }
        .second-place .podium-place-label { color: #cbd5e1; }
        .third-place .podium-place-label { color: #d97706; }
        .podium-username {
            font-size: 11px;
            font-weight: 700;
            color: #fff;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .podium-score {
            font-size: 12px;
            font-weight: 800;
            color: #ef4444;
            margin-top: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 3px;
            font-family: 'JetBrains Mono', monospace;
        }
        .podium-score i { font-size: 10px; }

        /* Leaderboard Ranked List */
        .rank-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 10px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            margin-bottom: 4px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.15s;
        }
        .rank-list-item:hover { background: rgba(255, 255, 255, 0.06); }
        .rank-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .rank-number {
            font-weight: 800;
            font-size: 11px;
            color: var(--text-muted);
            width: 14px;
            text-align: center;
        }
        .rank-badge-small {
            width: 22px;
            height: 22px;
            object-fit: contain;
        }
        .rank-user-name {
            font-weight: 600;
            color: var(--text-secondary);
        }
        .rank-score {
            font-weight: 800;
            color: #ef4444;
            font-family: 'JetBrains Mono', monospace;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        /* Flight Stage & Arena */
        .flight-stage-wrapper {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .arena-canvas-container {
            position: relative;
            width: 100%;
            height: 480px;
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid var(--border-subtle);
            background: #11081f;
        }

        #flight-canvas {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Sticky Demo Mode Tag */
        .sticky-demo-badge {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            background: #fff;
            color: #000;
            padding: 10px 4px;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: 1px;
            border-radius: 6px 0 0 6px;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.5);
            z-index: 20;
        }
        .sticky-demo-badge i { color: #ef4444; font-size: 11px; transform: rotate(90deg); }

        /* Countdown Overlay Center Widget */
        .countdown-widget-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 180px;
            height: 180px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 15;
            transition: opacity 0.3s;
        }
        .countdown-circle-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            transform: rotate(-90deg);
        }
        .countdown-track {
            stroke: rgba(255, 255, 255, 0.08);
            stroke-width: 8;
            fill: rgba(14, 22, 45, 0.85);
        }
        .countdown-progress {
            stroke: #22c55e;
            stroke-width: 8;
            stroke-linecap: round;
            fill: none;
            stroke-dasharray: 440;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 0.1s linear;
        }
        .spinning-propeller-blade {
            width: 50px;
            height: 50px;
            object-fit: contain;
            animation: spinFast 0.8s linear infinite;
        }
        @keyframes spinFast {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Center Multiplier Display */
        .multiplier-hud {
            position: absolute;
            top: 48%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            pointer-events: none;
            z-index: 16;
        }
        .multiplier-val {
            font-size: 78px;
            font-weight: 900;
            font-family: 'Outfit', sans-serif;
            color: #ffffff;
            text-shadow: 
                0 4px 0 #000,
                0 -2px 0 #000,
                -2px 0 0 #000,
                2px 0 0 #000,
                0 0 25px rgba(0, 242, 254, 0.4);
            letter-spacing: -1px;
            line-height: 1;
        }
        .multiplier-hud.crashed .multiplier-val {
            color: #f43f5e;
            text-shadow: 
                0 4px 0 #000,
                0 -2px 0 #000,
                -2px 0 0 #000,
                2px 0 0 #000,
                0 0 25px rgba(244, 63, 94, 0.5);
        }
        .round-over-label {
            font-size: 18px;
            font-weight: 800;
            color: #fb923c;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.8);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: none;
        }
        .multiplier-hud.crashed .round-over-label {
            display: block;
        }

        /* Bottom Dual Betting Deck */
        .betting-deck-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        @media (max-width: 768px) {
            .betting-deck-container { grid-template-columns: 1fr; }
        }

        .bet-card {
            background: var(--bg-panel);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 14px 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .bet-controls-row {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        /* Amount Stepper */
        .stepper-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            overflow: hidden;
            height: 48px;
        }
        .step-btn {
            width: 44px;
            height: 100%;
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 16px;
            cursor: pointer;
            transition: 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .step-btn:hover { background: rgba(255, 255, 255, 0.05); color: #fff; }
        .stepper-input {
            flex: 1;
            background: transparent;
            border: none;
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            outline: none;
            font-family: 'JetBrains Mono', monospace;
        }

        /* Action Bet Button */
        .btn-bet-action {
            flex: 1.15;
            height: 48px;
            border: none;
            border-radius: 12px;
            font-weight: 900;
            font-size: 16px;
            letter-spacing: 0.5px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
        }
        .btn-bet-action.place {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.35);
        }
        .btn-bet-action.place:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.5);
        }
        .btn-bet-action.waiting {
            background: #f59e0b;
            color: #000;
            cursor: not-allowed;
        }
        .btn-bet-action.cashout {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: #fff;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.4);
            animation: pulseCashout 1s infinite alternate;
        }
        @keyframes pulseCashout {
            0% { transform: scale(1); }
            100% { transform: scale(1.02); }
        }
        .cashout-sub-amount {
            font-size: 11px;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
        }

        /* Chips Bar & Autoplay */
        .presets-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .chips-group {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .chip-button {
            padding: 5px 12px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-subtle);
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            cursor: pointer;
            transition: 0.15s;
        }
        .chip-button:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.2);
        }
        .autoplay-group {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-secondary);
        }

        /* User Profile Modal */
        .profile-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }
        .profile-modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .profile-modal-box {
            background: #101a2f;
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            width: 100%;
            max-width: 440px;
            padding: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8);
            transform: scale(0.95);
            transition: transform 0.2s ease;
            position: relative;
        }
        .profile-modal-overlay.active .profile-modal-box {
            transform: scale(1);
        }
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .profile-header-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 800;
            color: #fff;
        }
        .profile-close-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 16px;
            cursor: pointer;
            transition: 0.15s;
        }
        .profile-close-btn:hover { color: #fff; }

        .profile-hero {
            text-align: center;
            margin-bottom: 20px;
        }
        .profile-name {
            font-size: 18px;
            font-weight: 900;
            color: #fff;
            letter-spacing: 0.5px;
        }
        .profile-hours {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .profile-hours strong { color: var(--accent-green); }

        .profile-badge-circle {
            width: 72px;
            height: 72px;
            margin: 14px auto;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.25) 0%, rgba(16, 26, 47, 0.8) 100%);
            border: 2px solid rgba(251, 191, 36, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 20px rgba(251, 191, 36, 0.2);
        }
        .profile-badge-circle img {
            width: 44px;
            height: 44px;
            object-fit: contain;
        }

        .profile-rank-info {
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            margin-bottom: 6px;
        }
        .rank-col-left { text-align: left; }
        .rank-col-right { text-align: right; }
        .rank-lbl { color: var(--text-muted); text-transform: uppercase; font-weight: 700; }
        .rank-val { color: #fff; font-weight: 800; }

        .rank-bar-bg {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .rank-bar-fill {
            width: 72%;
            height: 100%;
            background: linear-gradient(90deg, #10b981, #00f2fe);
            border-radius: 6px;
        }

        .activity-section-label {
            font-size: 11px;
            font-weight: 800;
            color: var(--accent-cyan);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .activity-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .activity-metric-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 12px 6px;
            text-align: center;
        }
        .metric-icon {
            font-size: 16px;
            color: var(--accent-cyan);
            margin-bottom: 6px;
        }
        .metric-value {
            font-size: 14px;
            font-weight: 800;
            color: #fff;
            font-family: 'JetBrains Mono', monospace;
        }
        .metric-title {
            font-size: 9.5px;
            color: var(--text-muted);
            margin-top: 3px;
        }

        /* Toast Popup */
        .aero-toast {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(30px);
            background: rgba(16, 26, 47, 0.95);
            border: 1px solid var(--accent-cyan);
            color: #fff;
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 800;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6);
            opacity: 0;
            pointer-events: none;
            transition: all 0.25s ease;
            z-index: 110;
        }
        .aero-toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    </style>
</head>
<body>
    @include('customer.header')

    <!-- Sub-Header Top Utility Bar -->
    <div class="aero-sub-header">
        <div class="left-controls">
            <a href="{{ route('dashboard') }}" class="brand-badge" title="Go to Dashboard">
                <i class="fas fa-arrow-left" style="font-size: 14px; margin-right: 4px;"></i>
                1x<span>Aero</span>
            </a>
            <div class="mode-toggle-wrap">
                <div class="mode-switch active" id="modeSwitch" onclick="togglePlayMode()">
                    <div class="knob"></div>
                </div>
                <span id="modeLabelText">PLAY FOR REAL MONEY</span>
            </div>
        </div>
        <div class="right-tools">
            <button class="tool-icon-btn" onclick="toggleFullscreen()" title="Fullscreen"><i class="fas fa-expand"></i></button>
            <button class="tool-icon-btn" onclick="location.reload()" title="Reload Game"><i class="fas fa-rotate-right"></i></button>
            <button class="tool-icon-btn" id="audioToggleBtn" onclick="toggleAudio()" title="Sound On/Off"><i class="fas fa-volume-high"></i></button>
            <button class="tool-icon-btn" onclick="openProfileModal(topPlayers[0])" title="My Stats"><i class="fas fa-star" style="color: #fbbf24;"></i></button>
        </div>
    </div>

    <div class="aero-app">

        <!-- Top Navigation / Header -->
        <header class="game-top-bar">
            <!-- Left Logo -->
            <div class="aero-logo">
                <span class="logo-1x">1x</span><span class="logo-aero">AERO</span>
            </div>

            <!-- Center Odds History -->
            <div style="display:flex; align-items:center; gap:8px;">
                <div class="history-pills-container" id="historyContainer">
                    <!-- Populated dynamically -->
                </div>
                <button class="btn-history-clock" onclick="showLiveToast('Recent rounds history updated')" title="History">
                    <i class="fas fa-clock-rotate-left"></i>
                </button>
            </div>

            <!-- Right Balance & Menu -->
            <div class="header-wallet-card">
                <div class="wallet-amount-box" style="display:none;">
                    <i class="fas fa-wallet"></i>
                    <span id="displayBalance" class="mono">{{ number_format($balance, 2) }}</span>
                    <span style="font-size:11px; color:var(--text-secondary);">{{ $currency }}</span>
                </div>
                <button class="tool-icon-btn" onclick="showLiveToast('1xAero Provably Fair Engine 100% Verified')">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </header>

        <!-- Main Layout Grid -->
        <div class="game-main-grid">

            <!-- Left Side: Players & Leaderboard Panel -->
            <aside class="sidebar-panel">
                <div class="sidebar-tabs">
                    <button class="tab-btn active" id="tabBtnPlayers" onclick="switchSidebarTab('players')">
                        <i class="fas fa-users"></i>
                        <span>Players</span>
                        <span class="tab-badge" id="playersCountBadge">38</span>
                    </button>
                    <button class="tab-btn" id="tabBtnMyBets" onclick="switchSidebarTab('mybets')">
                        <i class="fas fa-receipt"></i>
                        <span>My bets</span>
                    </button>
                    <button class="tab-btn" id="tabBtnLeaderboard" onclick="switchSidebarTab('leaderboard')">
                        <i class="fas fa-trophy"></i>
                        <span>Leaderboard</span>
                    </button>
                </div>

                <!-- Tab Pane 1: Live Players -->
                <div class="tab-content" id="panePlayers">
                    <div class="players-list" id="playersListContainer">
                        <!-- Populated dynamically -->
                    </div>
                </div>

                <!-- Tab Pane 2: My Bets -->
                <div class="tab-content" id="paneMyBets" style="display: none;">
                    <div class="players-list" id="myBetsListContainer">
                        <div style="text-align:center; padding: 40px 10px; color: var(--text-muted); font-size:12px;">
                            <i class="fas fa-receipt" style="font-size:28px; margin-bottom:8px; display:block; opacity:0.3;"></i>
                            No bets placed in this session yet.
                        </div>
                    </div>
                </div>

                <!-- Tab Pane 3: Leaderboard (Screenshots 3 & 4) -->
                <div class="tab-content" id="paneLeaderboard" style="display: none;">
                    <div class="leaderboard-header-banner">
                        <div class="bet-masters-title">BET MASTERS</div>
                        <div class="bet-masters-subtitle">Most rounds played in flight</div>
                    </div>

                    <div class="leaderboard-filter-pills">
                        <button class="filter-pill" onclick="filterLeaderboard('daily', this)">Daily</button>
                        <button class="filter-pill active" onclick="filterLeaderboard('monthly', this)">Monthly</button>
                        <button class="filter-pill" onclick="filterLeaderboard('alltime', this)">All time</button>
                    </div>

                    <!-- Podium Top 3 -->
                    <div class="podium-container">
                        <!-- 2nd Place -->
                        <div class="podium-seat second-place" onclick="openProfileModal(topPlayers[1])">
                            <div class="podium-place-label">2ND</div>
                            <img src="{{ asset('games/1xaero/241518862c57a877a40f.webp') }}" class="podium-badge-img" alt="2nd">
                            <div class="podium-username" id="podium2Name">in1UR0HDT62598...</div>
                            <div class="podium-score"><i class="fas fa-plane"></i> <span id="podium2Score">22534</span></div>
                        </div>

                        <!-- 1st Place -->
                        <div class="podium-seat first-place" onclick="openProfileModal(topPlayers[0])">
                            <div class="podium-place-label">1ST</div>
                            <img src="{{ asset('games/1xaero/2b16a250845e0ae72724.webp') }}" class="podium-badge-img" alt="1st">
                            <div class="podium-username" id="podium1Name">1741189761_ETB</div>
                            <div class="podium-score"><i class="fas fa-plane"></i> <span id="podium1Score">26934</span></div>
                        </div>

                        <!-- 3rd Place -->
                        <div class="podium-seat third-place" onclick="openProfileModal(topPlayers[2])">
                            <div class="podium-place-label">3RD</div>
                            <img src="{{ asset('games/1xaero/2e4351e5491509fe82fb.webp') }}" class="podium-badge-img" alt="3rd">
                            <div class="podium-username" id="podium3Name">1820578773_MAD</div>
                            <div class="podium-score"><i class="fas fa-plane"></i> <span id="podium3Score">16208</span></div>
                        </div>
                    </div>

                    <!-- Ranked 4+ List -->
                    <div id="leaderboardListRows">
                        <!-- Dynamically populated -->
                    </div>
                </div>
            </aside>

            <!-- Center Stage: Flight Arena & Betting Decks -->
            <div class="flight-stage-wrapper">

                <!-- Flight Screen Canvas Area -->
                <div class="arena-canvas-container" id="arenaContainer">
                    <canvas id="flight-canvas"></canvas>

                    <!-- Sticky Demo Mode Ribbon Badge -->
                    <div class="sticky-demo-badge" id="demoRibbonBadge" onclick="togglePlayMode()">
                        <span>DEMO MODE</span>
                        <i class="fas fa-times"></i>
                    </div>

                    <!-- Circular Radial Countdown Widget (Screenshot 1) -->
                    <div class="countdown-widget-center" id="countdownCenterWidget">
                        <svg class="countdown-circle-svg" viewBox="0 0 160 160">
                            <circle class="countdown-track" cx="80" cy="80" r="70"></circle>
                            <circle class="countdown-progress" id="countdownProgressCircle" cx="80" cy="80" r="70"></circle>
                        </svg>
                        <img src="{{ asset('games/1xaero/62ac28e898f027e1599f.webp') }}" class="spinning-propeller-blade" id="propellerSpinnerImg" alt="Propeller">
                    </div>

                    <!-- Center Multiplier HUD -->
                    <div class="multiplier-hud" id="multiplierHud" style="display:none;">
                        <div class="round-over-label">Round is over</div>
                        <div class="multiplier-val" id="multiplierNumber">1.00x</div>
                    </div>
                </div>

                <!-- Bottom Dual Betting Deck (Screenshot 1-4) -->
                <div class="betting-deck-container">

                    <!-- Deck 1 (Left) -->
                    <div class="bet-card" id="betCard1">
                        <div class="bet-controls-row">
                            <div class="stepper-wrap">
                                <button class="step-btn" onclick="adjustDeckBet(1, -1)"><i class="fas fa-minus"></i></button>
                                <input type="number" class="stepper-input" id="deckInput1" value="10" min="1" step="1">
                                <button class="step-btn" onclick="adjustDeckBet(1, 1)"><i class="fas fa-plus"></i></button>
                            </div>
                            <button class="btn-bet-action place" id="btnBet1" onclick="handleDeckAction(1)">
                                <span class="action-label" id="btnLabel1">PLACE BET</span>
                                <span class="cashout-sub-amount" id="subAmount1" style="display:none;">0.00</span>
                            </button>
                        </div>
                        <div class="presets-row">
                            <div class="chips-group">
                                <button class="chip-button" onclick="setDeckPreset(1, 10)">10</button>
                                <button class="chip-button" onclick="setDeckPreset(1, 20)">20</button>
                                <button class="chip-button" onclick="setDeckPreset(1, 50)">50</button>
                                <button class="chip-button" onclick="setDeckPreset(1, 100)">100</button>
                            </div>
                            <div class="autoplay-group">
                                <span>Autoplay</span>
                                <div class="mode-switch" id="autoSwitch1" onclick="toggleAutoBet(1)">
                                    <div class="knob"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Deck 2 (Right) -->
                    <div class="bet-card" id="betCard2">
                        <div class="bet-controls-row">
                            <div class="stepper-wrap">
                                <button class="step-btn" onclick="adjustDeckBet(2, -1)"><i class="fas fa-minus"></i></button>
                                <input type="number" class="stepper-input" id="deckInput2" value="10" min="1" step="1">
                                <button class="step-btn" onclick="adjustDeckBet(2, 1)"><i class="fas fa-plus"></i></button>
                            </div>
                            <button class="btn-bet-action place" id="btnBet2" onclick="handleDeckAction(2)">
                                <span class="action-label" id="btnLabel2">PLACE BET</span>
                                <span class="cashout-sub-amount" id="subAmount2" style="display:none;">0.00</span>
                            </button>
                        </div>
                        <div class="presets-row">
                            <div class="chips-group">
                                <button class="chip-button" onclick="setDeckPreset(2, 10)">10</button>
                                <button class="chip-button" onclick="setDeckPreset(2, 20)">20</button>
                                <button class="chip-button" onclick="setDeckPreset(2, 50)">50</button>
                                <button class="chip-button" onclick="setDeckPreset(2, 100)">100</button>
                            </div>
                            <div class="autoplay-group">
                                <span>Autoplay</span>
                                <div class="mode-switch" id="autoSwitch2" onclick="toggleAutoBet(2)">
                                    <div class="knob"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

    </div>

    <!-- User Profile Modal (Screenshot 5) -->
    <div class="profile-modal-overlay" id="profileModal" onclick="closeProfileModal(event)">
        <div class="profile-modal-box">
            <div class="profile-header">
                <div class="profile-header-title">
                    <i class="fas fa-user-astronaut text-cyan-400"></i>
                    <span>User Profile</span>
                </div>
                <button class="profile-close-btn" onclick="closeProfileModal()"><i class="fas fa-times"></i></button>
            </div>

            <div class="profile-hero">
                <div class="profile-name" id="modalProfileName">1820578773_MAD</div>
                <div class="profile-hours">Flying hours: <strong id="modalProfileHours">74h 10m 26s</strong></div>
                
                <div class="profile-badge-circle">
                    <img src="{{ asset('games/1xaero/2b16a250845e0ae72724.webp') }}" id="modalProfileBadgeImg" alt="Rank">
                </div>

                <div class="profile-rank-info">
                    <div class="rank-col-left">
                        <div class="rank-lbl">Rank</div>
                        <div class="rank-val" id="modalRankName">Lieutenant General</div>
                    </div>
                    <div class="rank-col-right">
                        <div class="rank-lbl">Next Rank</div>
                        <div class="rank-val" id="modalNextRankName">General of the Aero Force</div>
                    </div>
                </div>

                <div class="rank-bar-bg">
                    <div class="rank-bar-fill" id="modalRankProgressFill"></div>
                </div>
            </div>

            <div class="activity-section-label">
                <i class="fas fa-chart-line"></i> Activity
            </div>

            <div class="activity-cards-grid">
                <div class="activity-metric-card">
                    <div class="metric-icon"><i class="fas fa-plane-departure"></i></div>
                    <div class="metric-value" id="modalFlightsCount">20027</div>
                    <div class="metric-title">Flights</div>
                </div>
                <div class="activity-metric-card">
                    <div class="metric-icon"><i class="fas fa-arrow-trend-up"></i></div>
                    <div class="metric-value" id="modalMaxMultiplier">x52.56</div>
                    <div class="metric-title">Max multiplier</div>
                </div>
                <div class="activity-metric-card">
                    <div class="metric-icon"><i class="fas fa-chart-simple"></i></div>
                    <div class="metric-value" id="modalAvgMultiplier">x5.53</div>
                    <div class="metric-title">Average multiplier</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Toast Message -->
    <div class="aero-toast" id="liveToast"></div>

    <script>
        /* =========================================================================
           1XAERO FLIGHT ENGINE - DATA & CLIENT LOGIC
           ========================================================================= */
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const USER_CURRENCY = "{{ $currency }}";

        let realBalance = parseFloat("{{ $balance }}");
        let demoBalance = 1000.00;
        let isRealMoney = true; // Default to Real Money Mode for logged-in user

        // Real-time Active Flight Configuration from Admin Settings
        let activeFlightDesign = {{ (int)$activeDesign }};
        let customBgMusicUrl = "{{ $bgMusic }}";
        let customCountdownSoundUrl = "{{ $countdownSound }}";

        // Asset image paths
        const ASSETS = {
            propeller: "{{ asset('games/1xaero/62ac28e898f027e1599f.webp') }}",
            goldBadge: "{{ asset('games/1xaero/2b16a250845e0ae72724.webp') }}",
            silverBadge: "{{ asset('games/1xaero/241518862c57a877a40f.webp') }}",
            bronzeBadge: "{{ asset('games/1xaero/2e4351e5491509fe82fb.webp') }}",
            starBadge: "{{ asset('games/1xaero/946c4df96d1efc19d116.webp') }}"
        };

        // 10 Curated Palettes matching the Admin Panel 100 Models Catalog
        const DESIGN_PALETTES = [
            { main: '#ffd13b', sec: '#b28005', hi: '#ffffff', glow: '#f59e0b', dark: '#451a03' }, // 0: Supersonic Gold
            { main: '#00f2fe', sec: '#0284c7', hi: '#e0f2fe', glow: '#00f2fe', dark: '#082f49' }, // 1: Neon Cyan
            { main: '#ef4444', sec: '#991b1b', hi: '#fee2e2', glow: '#ef4444', dark: '#450a0a' }, // 2: Crimson Strike
            { main: '#10b981', sec: '#047857', hi: '#d1fae5', glow: '#10b981', dark: '#022c22' }, // 3: Bio-Hazard Lime
            { main: '#8b5cf6', sec: '#5b21b6', hi: '#ede9fe', glow: '#8b5cf6', dark: '#2e1065' }, // 4: Dark Void
            { main: '#334155', sec: '#0f172a', hi: '#94a3b8', glow: '#64748b', dark: '#020617' }, // 5: Carbon Stealth
            { main: '#f97316', sec: '#c2410c', hi: '#ffedd5', glow: '#f97316', dark: '#431407' }, // 6: Solar Reheat
            { main: '#e2e8f0', sec: '#64748b', hi: '#ffffff', glow: '#38bdf8', dark: '#1e293b' }, // 7: Frostbite Mach-5
            { main: '#ec4899', sec: '#9d174d', hi: '#fce7f3', glow: '#ec4899', dark: '#500724' }, // 8: Hyper Magenta
            { main: '#65a30d', sec: '#365314', hi: '#ecfccb', glow: '#84cc16', dark: '#1a2e05' }  // 9: Warzone Camo
        ];

        /* =========================================================================
           100 SUPERSONIC FIGHTER JET MODELS PROCEDURAL RENDERER
           ========================================================================= */
        function draw1xAeroJet(ctx, designIndex, x, y, isFlying, time, scale = 1.4) {
            const idx = parseInt(designIndex) || 1;
            const arch = (idx - 1) % 10;
            const palIdx = Math.floor((idx - 1) / 10) % 10;
            const pal = DESIGN_PALETTES[palIdx];

            ctx.save();
            ctx.translate(x, y);
            ctx.scale(scale, scale);

            // Dynamic Aerodynamic Hover Bobbing & Climbing Tilt
            let targetTilt = -18 * Math.PI / 180;
            if (isFlying) {
                const tiltOsc = Math.sin(time * 0.012 + idx) * 0.035;
                ctx.rotate(targetTilt + tiltOsc);
            } else {
                ctx.rotate(targetTilt);
            }

            // High Energy Jet Glow Aura
            ctx.shadowColor = pal.glow;
            ctx.shadowBlur = isFlying ? 16 : 8;

            // 1. Supersonic Afterburner Thruster Plume
            if (isFlying) {
                ctx.save();
                const flameLen = 28 + Math.sin(time * 0.08 + idx) * 9;

                // Shock Diamond / Mach Cones
                for (let r = 1; r <= 3; r++) {
                    const rx = -24 - (r * flameLen * 0.26);
                    ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
                    ctx.beginPath();
                    ctx.ellipse(rx, 0, 3, 2, 0, 0, Math.PI * 2);
                    ctx.fill();
                }

                const fireGrad = ctx.createLinearGradient(-24 - flameLen, 0, -24, 0);
                fireGrad.addColorStop(0, 'rgba(239, 68, 68, 0)');
                fireGrad.addColorStop(0.35, pal.glow);
                fireGrad.addColorStop(0.75, pal.hi);
                fireGrad.addColorStop(1, '#ffffff');
                ctx.fillStyle = fireGrad;

                if (arch === 3 || arch === 6) {
                    // Twin Exhaust Plumes (F-14 / Su-57)
                    ctx.beginPath();
                    ctx.moveTo(-24, -5); ctx.lineTo(-24 - flameLen, -4); ctx.lineTo(-24, -1);
                    ctx.closePath(); ctx.fill();
                    ctx.beginPath();
                    ctx.moveTo(-24, 1); ctx.lineTo(-24 - flameLen, 4); ctx.lineTo(-24, 5);
                    ctx.closePath(); ctx.fill();
                } else {
                    // Core Exhaust Plume
                    ctx.beginPath();
                    ctx.moveTo(-24, -4);
                    ctx.lineTo(-24 - flameLen, 0);
                    ctx.lineTo(-24, 4);
                    ctx.closePath();
                    ctx.fill();
                }
                ctx.restore();
            }

            // 2. Main Wings (Archetype Specific Geometry)
            ctx.fillStyle = pal.sec;
            if (arch === 1) {
                // Mirage Delta (Full Triangle Delta Wing)
                ctx.beginPath();
                ctx.moveTo(8, -1);
                ctx.lineTo(-22, -19);
                ctx.lineTo(-12, 0);
                ctx.lineTo(-22, 19);
                ctx.closePath();
                ctx.fill();
            } else if (arch === 2) {
                // Su-47 Berkut (Forward-Swept Wing)
                ctx.beginPath();
                ctx.moveTo(12, 1);
                ctx.lineTo(-8, 20);
                ctx.lineTo(-18, 16);
                ctx.lineTo(-4, 0);
                ctx.lineTo(-18, -16);
                ctx.lineTo(-8, -20);
                ctx.closePath();
                ctx.fill();
            } else if (arch === 4) {
                // B-2 Stealth Wing (Chevron Flying Wing)
                ctx.beginPath();
                ctx.moveTo(26, -1);
                ctx.lineTo(-18, -24);
                ctx.lineTo(-26, -16);
                ctx.lineTo(-18, 0);
                ctx.lineTo(-26, 16);
                ctx.lineTo(-18, 24);
                ctx.closePath();
                ctx.fill();
            } else if (arch === 7) {
                // Vampire Twin-Boom (Design 18) - Broad swept wings
                ctx.beginPath();
                ctx.moveTo(8, 2);
                ctx.lineTo(-14, 21);
                ctx.lineTo(-6, 21);
                ctx.lineTo(12, 2);
                ctx.lineTo(-6, -21);
                ctx.lineTo(-14, -21);
                ctx.closePath();
                ctx.fill();
            } else {
                // Swept Supersonic Wings (F-22, F-14, Aurora, Su-57, etc.)
                ctx.beginPath();
                ctx.moveTo(-6, 3);
                ctx.lineTo(-22, 18);
                ctx.lineTo(-7, 18);
                ctx.lineTo(10, 3);
                ctx.lineTo(-7, -18);
                ctx.lineTo(-22, -18);
                ctx.lineTo(-6, -3);
                ctx.closePath();
                ctx.fill();
            }

            // 3. Fuselage Hull
            const jetGrad = ctx.createLinearGradient(-26, 0, 30, 0);
            jetGrad.addColorStop(0, pal.sec);
            jetGrad.addColorStop(0.5, pal.main);
            jetGrad.addColorStop(1, pal.hi);
            ctx.fillStyle = jetGrad;

            ctx.beginPath();
            ctx.moveTo(30, -1);
            ctx.bezierCurveTo(20, -6, -2, -7, -23, -5);
            ctx.lineTo(-26, -4);
            ctx.lineTo(-26, 3);
            ctx.lineTo(-23, 5);
            ctx.bezierCurveTo(-2, 7, 20, 5, 30, -1);
            ctx.closePath();
            ctx.fill();

            // Accent Trim & Chined Edges
            ctx.strokeStyle = pal.hi;
            ctx.lineWidth = 1.0;
            ctx.beginPath();
            ctx.moveTo(28, -1);
            ctx.lineTo(-4, 0);
            ctx.stroke();

            // 4. Canopy Cockpit Glass
            const glassGrad = ctx.createLinearGradient(4, -4, 18, 1);
            glassGrad.addColorStop(0, 'rgba(255, 255, 255, 0.95)');
            glassGrad.addColorStop(0.35, 'rgba(125, 211, 252, 0.9)');
            glassGrad.addColorStop(1, 'rgba(14, 116, 144, 0.8)');
            ctx.fillStyle = glassGrad;
            ctx.beginPath();
            ctx.moveTo(5, -4);
            ctx.quadraticCurveTo(15, -4, 18, -1);
            ctx.quadraticCurveTo(10, 2, 3, 1);
            ctx.closePath();
            ctx.fill();

            // Cockpit Glass Specular Glint
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 0.8;
            ctx.beginPath();
            ctx.moveTo(7, -3);
            ctx.lineTo(14, -2.5);
            ctx.stroke();

            // 5. Tail Fin / Stabilizers
            ctx.fillStyle = pal.main;
            if (arch === 7) {
                // Vampire Twin-Boom (Design 18): Dual booms + crossbar bridge
                ctx.fillStyle = pal.sec;
                ctx.fillRect(-26, -14, 22, 2.8);
                ctx.fillRect(-26, 11.2, 22, 2.8);
                ctx.fillRect(-26, -14, 3, 28);
                ctx.fillStyle = pal.main;
                ctx.beginPath();
                ctx.moveTo(-22, -14); ctx.lineTo(-28, -21); ctx.lineTo(-26, -14); ctx.fill();
                ctx.beginPath();
                ctx.moveTo(-22, 14); ctx.lineTo(-28, 21); ctx.lineTo(-26, 14); ctx.fill();
            } else if (arch === 0 || arch === 3 || arch === 6) {
                // Dual Canted Stabilizers (F-22, F-14, Su-57)
                ctx.beginPath();
                ctx.moveTo(-8, -5); ctx.lineTo(-22, -18); ctx.lineTo(-26, -18); ctx.lineTo(-23, -5);
                ctx.closePath(); ctx.fill();
                ctx.beginPath();
                ctx.moveTo(-8, 5); ctx.lineTo(-22, 18); ctx.lineTo(-26, 18); ctx.lineTo(-23, 5);
                ctx.closePath(); ctx.fill();
            } else {
                // Single Dorsal Stabilizer
                ctx.beginPath();
                ctx.moveTo(-7, -5);
                ctx.lineTo(-22, -19);
                ctx.lineTo(-26, -19);
                ctx.lineTo(-22, -4);
                ctx.closePath();
                ctx.fill();
            }

            ctx.restore();
        }

        // Leaderboard mock dataset matching screenshots 3, 4, 5
        const topPlayers = [
            {
                name: '1741189761_ETB',
                score: 26934,
                hours: '82h 45m 12s',
                rank: 'Commander General',
                nextRank: 'Marshal of the Sky',
                progress: '85%',
                flights: 26934,
                maxMult: 'x184.58',
                avgMult: 'x6.12',
                badge: ASSETS.goldBadge
            },
            {
                name: 'in1UR0HDT62598...',
                score: 22534,
                hours: '68h 12m 44s',
                rank: 'Lieutenant General',
                nextRank: 'Commander General',
                progress: '70%',
                flights: 22534,
                maxMult: 'x74.20',
                avgMult: 'x5.44',
                badge: ASSETS.silverBadge
            },
            {
                name: '1820578773_MAD',
                score: 16208,
                hours: '74h 10m 26s',
                rank: 'Lieutenant General',
                nextRank: 'General of the Aero Force',
                progress: '72%',
                flights: 20027,
                maxMult: 'x52.56',
                avgMult: 'x5.53',
                badge: ASSETS.bronzeBadge
            },
            { name: '33g5k3jwj2f', score: 15167, flights: 15167, maxMult: 'x48.12', avgMult: 'x4.20', rank: 'Major General', badge: ASSETS.starBadge },
            { name: 'Condemned Mock...', score: 14925, flights: 14925, maxMult: 'x62.00', avgMult: 'x4.85', rank: 'Brigadier General', badge: ASSETS.starBadge },
            { name: '450x', score: 14453, flights: 14453, maxMult: 'x450.00', avgMult: 'x8.10', rank: 'Colonel', badge: ASSETS.starBadge },
            { name: '1771348759_DZDM', score: 13789, flights: 13789, maxMult: 'x31.40', avgMult: 'x3.90', rank: 'Colonel', badge: ASSETS.starBadge },
            { name: '15cxe82prbk', score: 13429, flights: 13429, maxMult: 'x29.80', avgMult: 'x3.55', rank: 'Lieutenant Colonel', badge: ASSETS.starBadge }
        ];

        // Seeded recent odds history
        let recentOdds = [1.19, 2.46, 1.12, 1.01, 1.10, 1.15, 1.33, 1.23, 1.24, 1.38, 2.97, 10.29, 2.91, 1.53, 14.95, 3.50, 184.58, 1.02];

        // Game State Engine
        let gameState = 'IDLE'; // 'COUNTDOWN', 'FLYING', 'CRASHED', 'IDLE'
        let currentMultiplier = 1.00;
        let targetCrashPoint = 2.45;
        let roundId = 'RND-' + Date.now();
        let countdownRemaining = 10;
        let countdownTotal = 10;
        let flightStartTime = 0;
        let animationFrameId = null;

        // Player bet states for 2 decks
        const decks = {
            1: { amount: 10, state: 'NONE', auto: false, betId: null }, // 'NONE', 'PLACED', 'IN_FLIGHT', 'CASHED_OUT'
            2: { amount: 10, state: 'NONE', auto: false, betId: null }
        };

        // Canvas & graphics
        const canvas = document.getElementById('flight-canvas');
        const ctx = canvas.getContext('2d');
        // Animated Moving Parallax Scenery & Particles
        let landscapeOffset = 0;
        let planeBobAngle = 0;
        let planePos = { x: 140, y: 350 };
        let planeAngle = -0.06;
        const trailPoints = [];
        const particles = [];
        let explosionParticles = [];
        const windStreaks = [];
        const stars = [];

        // Pre-generate stars in the upper sky
        for (let i = 0; i < 55; i++) {
            stars.push({
                x: Math.random(),
                y: Math.random() * 0.48,
                r: Math.random() * 1.5 + 0.6,
                twinkleSpeed: Math.random() * 0.04 + 0.015,
                phase: Math.random() * Math.PI * 2
            });
        }

        // Pre-generate supersonic wind streaks
        for (let i = 0; i < 18; i++) {
            windStreaks.push({
                x: Math.random(),
                y: 0.12 + Math.random() * 0.72,
                len: 45 + Math.random() * 95,
                speed: 14 + Math.random() * 22,
                alpha: 0.15 + Math.random() * 0.45
            });
        }

        function resizeCanvas() {
            const container = document.getElementById('arenaContainer');
            if (!container) return;
            canvas.width = container.clientWidth * window.devicePixelRatio;
            canvas.height = container.clientHeight * window.devicePixelRatio;
            ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        /* Audio synthesizer (Engine, Tick, Win, Crash) */
        let audioMuted = false;
        let audioCtx = null;

        function getAudioContext() {
            if (!audioCtx) {
                const AudioClass = window.AudioContext || window.webkitAudioContext;
                if (AudioClass) audioCtx = new AudioClass();
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            return audioCtx;
        }

        function playSound(type) {
            if (audioMuted) return;
            const ctx = getAudioContext();
            if (!ctx) return;

            const now = ctx.currentTime;
            if (type === 'tick') {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, now);
                gain.gain.setValueAtTime(0.08, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.05);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.05);
            } else if (type === 'win') {
                const freqs = [523.25, 659.25, 783.99, 1046.50];
                freqs.forEach((f, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(f, now + idx * 0.06);
                    gain.gain.setValueAtTime(0.15, now + idx * 0.06);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.06 + 0.25);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.06);
                    osc.stop(now + idx * 0.06 + 0.25);
                });
            } else if (type === 'crash') {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(180, now);
                osc.frequency.exponentialRampToValueAtTime(40, now + 0.35);
                gain.gain.setValueAtTime(0.2, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.35);
            }
        }

        function toggleAudio() {
            audioMuted = !audioMuted;
            const btn = document.getElementById('audioToggleBtn');
            btn.innerHTML = audioMuted ? '<i class="fas fa-volume-xmark"></i>' : '<i class="fas fa-volume-high"></i>';
            showLiveToast(audioMuted ? 'Sound muted' : 'Sound unmuted');
        }

        /* Mode Toggle */
        function togglePlayMode() {
            isRealMoney = !isRealMoney;
            const sw = document.getElementById('modeSwitch');
            const ribbon = document.getElementById('demoRibbonBadge');
            const lbl = document.getElementById('modeLabelText');

            if (isRealMoney) {
                sw.classList.add('active');
                ribbon.style.display = 'none';
                lbl.textContent = 'PLAY FOR REAL MONEY';
                showLiveToast('Switched to Real Money Wallet');
            } else {
                sw.classList.remove('active');
                ribbon.style.display = 'flex';
                lbl.textContent = 'DEMO TRIAL MODE';
                showLiveToast('Switched to Demo Mode');
            }
            updateBalanceUI();
        }

        function updateBalanceUI() {
            const active = isRealMoney ? realBalance : demoBalance;
            const el = document.getElementById('displayBalance');
            if (el) el.textContent = active.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (isRealMoney && typeof window.updateGlobalBalance === 'function') {
                window.updateGlobalBalance(realBalance);
            }
        }

        function showLiveToast(msg) {
            const toast = document.getElementById('liveToast');
            toast.textContent = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2200);
        }

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(()=>{});
            } else {
                document.exitFullscreen().catch(()=>{});
            }
        }

        /* Render Odds History */
        function renderHistoryPills() {
            const container = document.getElementById('historyContainer');
            container.innerHTML = recentOdds.slice(-14).reverse().map(val => {
                let cls = 'pill-blue';
                if (val >= 50.0) cls = 'pill-purple';
                else if (val >= 10.0) cls = 'pill-gold';
                else if (val >= 2.0) cls = 'pill-green';
                return `<div class="history-pill ${cls}">${val.toFixed(2)}x</div>`;
            }).join('');
        }

        /* Render Simulated Live Players */
        const playerNames = [
            'Exceptional M...', 'Crucial Barrac...', '1810761397__', '1652877469__',
            '1828808981__', '1813256089__', '561492011_B...', '1836835969__',
            '1833118731__', '1595713255__', '1767667673__', '1493521399__',
            '354365091__', '283693063__', 'Hurt Blizzard', 'Ideal Capybara'
        ];
        let currentRoundPlayers = [];

        function seedPlayersForRound() {
            currentRoundPlayers = playerNames.map((name, i) => {
                const bet = [10, 20, 50, 100, 200, 500][Math.floor(Math.random() * 6)];
                const targetOdds = parseFloat((1.05 + Math.random() * 8.0).toFixed(2));
                return {
                    name,
                    bet,
                    targetOdds,
                    cashed: false
                };
            });
            renderPlayersList();
        }

        function renderPlayersList() {
            const container = document.getElementById('playersListContainer');
            container.innerHTML = currentRoundPlayers.map(p => {
                let rightContent = `<span class="player-bet">${p.bet.toFixed(2)}</span>`;
                if (p.cashed) {
                    const win = (p.bet * p.targetOdds).toFixed(2);
                    rightContent = `
                        <div class="player-cashed">
                            <span class="player-odds">${p.targetOdds.toFixed(2)}x</span>
                            <span class="player-win">+${win}</span>
                        </div>
                    `;
                }
                return `
                    <div class="player-row">
                        <div class="player-left">
                            <i class="fas fa-chevron-right"></i>
                            <span>${p.name}</span>
                        </div>
                        ${rightContent}
                    </div>
                `;
            }).join('');
        }

        /* Render Leaderboard Rows */
        function renderLeaderboardList() {
            const container = document.getElementById('leaderboardListRows');
            container.innerHTML = topPlayers.slice(3).map((p, idx) => `
                <div class="rank-list-item" onclick="openProfileModal(topPlayers[${idx + 3}])">
                    <div class="rank-left">
                        <span class="rank-number">${idx + 4}</span>
                        <img src="${p.badge}" class="rank-badge-small" alt="Badge">
                        <span class="rank-user-name">${p.name}</span>
                    </div>
                    <div class="rank-score"><i class="fas fa-plane"></i> ${p.score}</div>
                </div>
            `).join('');
        }

        /* Sidebar Tab Switching */
        function switchSidebarTab(tab) {
            ['players', 'mybets', 'leaderboard'].forEach(t => {
                const btn = document.getElementById(`tabBtn${t.charAt(0).toUpperCase() + t.slice(1)}`);
                const pane = document.getElementById(`pane${t.charAt(0).toUpperCase() + t.slice(1)}`);
                if (t === tab) {
                    btn.classList.add('active');
                    pane.style.display = 'block';
                } else {
                    btn.classList.remove('active');
                    pane.style.display = 'none';
                }
            });
        }

        function filterLeaderboard(period, btn) {
            document.querySelectorAll('.filter-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            showLiveToast(`Leaderboard filtered by ${period}`);
        }

        /* User Profile Modal */
        function openProfileModal(player) {
            if (!player) return;
            document.getElementById('modalProfileName').textContent = player.name;
            document.getElementById('modalProfileHours').textContent = player.hours || '42h 18m';
            document.getElementById('modalProfileBadgeImg').src = player.badge;
            document.getElementById('modalRankName').textContent = player.rank || 'Major General';
            document.getElementById('modalNextRankName').textContent = player.nextRank || 'Lieutenant General';
            document.getElementById('modalRankProgressFill').style.width = player.progress || '65%';
            document.getElementById('modalFlightsCount').textContent = player.flights || player.score;
            document.getElementById('modalMaxMultiplier').textContent = player.maxMult || 'x45.20';
            document.getElementById('modalAvgMultiplier').textContent = player.avgMult || 'x4.80';

            document.getElementById('profileModal').classList.add('active');
        }

        function closeProfileModal(e) {
            if (!e || e.target === document.getElementById('profileModal') || e.target.closest('.profile-close-btn')) {
                document.getElementById('profileModal').classList.remove('active');
            }
        }

        /* Betting Deck Stepper & Presets */
        function adjustDeckBet(deckId, dir) {
            const input = document.getElementById(`deckInput${deckId}`);
            let val = parseFloat(input.value) || 10;
            val = Math.max(1, val + dir * 10);
            input.value = val;
            decks[deckId].amount = val;
        }

        function setDeckPreset(deckId, amt) {
            const input = document.getElementById(`deckInput${deckId}`);
            input.value = amt;
            decks[deckId].amount = amt;
        }

        function toggleAutoBet(deckId) {
            decks[deckId].auto = !decks[deckId].auto;
            const sw = document.getElementById(`autoSwitch${deckId}`);
            if (decks[deckId].auto) {
                sw.classList.add('active');
                showLiveToast(`Deck ${deckId} Autoplay enabled`);
            } else {
                sw.classList.remove('active');
                showLiveToast(`Deck ${deckId} Autoplay disabled`);
            }
        }

        function updateDeckUI(deckId) {
            const btn = document.getElementById(`btnBet${deckId}`);
            const lbl = document.getElementById(`btnLabel${deckId}`);
            const sub = document.getElementById(`subAmount${deckId}`);
            const d = decks[deckId];

            if (d.state === 'NONE') {
                btn.className = 'btn-bet-action place';
                lbl.textContent = 'PLACE BET';
                sub.style.display = 'none';
            } else if (d.state === 'PLACED') {
                btn.className = 'btn-bet-action waiting';
                lbl.textContent = 'WAITING ROUND...';
                sub.style.display = 'none';
            } else if (d.state === 'IN_FLIGHT') {
                btn.className = 'btn-bet-action cashout';
                lbl.textContent = 'CASH OUT';
                const winAmount = (d.amount * currentMultiplier).toFixed(2);
                sub.textContent = `${winAmount} ${USER_CURRENCY}`;
                sub.style.display = 'block';
            } else if (d.state === 'CASHED_OUT') {
                btn.className = 'btn-bet-action place';
                lbl.textContent = 'CASHED OUT';
                sub.style.display = 'none';
            }
        }

        function handleDeckAction(deckId) {
            const d = decks[deckId];
            const input = document.getElementById(`deckInput${deckId}`);
            d.amount = parseFloat(input.value) || 10;

            if (d.state === 'NONE') {
                // Place bet
                const currentBal = isRealMoney ? realBalance : demoBalance;
                if (currentBal < d.amount) {
                    showLiveToast('Insufficient balance to place bet.');
                    return;
                }

                if (isRealMoney) {
                    realBalance -= d.amount;
                    updateBalanceUI();

                    // Send place bet request to server
                    fetch('{{ route("game.bet.place") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            round_id: roundId,
                            bet_amount: d.amount
                        })
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            realBalance = res.new_balance;
                            updateBalanceUI();
                            d.betId = res.bet_id;
                            d.state = (gameState === 'FLYING') ? 'IN_FLIGHT' : 'PLACED';
                            updateDeckUI(deckId);
                            showLiveToast(`Deck ${deckId}: Bet placed!`);
                        } else {
                            realBalance += d.amount;
                            updateBalanceUI();
                            showLiveToast((res.errors || ['Error placing bet']).join(' '));
                        }
                    })
                    .catch(() => {
                        realBalance += d.amount;
                        updateBalanceUI();
                        showLiveToast('Connection error placing bet.');
                    });
                } else {
                    demoBalance -= d.amount;
                    updateBalanceUI();
                    d.state = (gameState === 'FLYING') ? 'IN_FLIGHT' : 'PLACED';
                    updateDeckUI(deckId);
                    showLiveToast(`Deck ${deckId}: Demo bet placed!`);
                }

            } else if (d.state === 'IN_FLIGHT') {
                // Cash out
                const cashOdds = currentMultiplier;
                const winnings = parseFloat((d.amount * cashOdds).toFixed(2));

                if (isRealMoney) {
                    fetch('{{ route("game.bet.cashout") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            round_id: roundId,
                            cashout_odds: cashOdds,
                            winnings: winnings
                        })
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            realBalance = res.new_balance;
                            updateBalanceUI();
                            d.state = 'CASHED_OUT';
                            updateDeckUI(deckId);
                            playSound('win');
                            showLiveToast(`🏆 WON +${winnings} ${USER_CURRENCY} at ${cashOdds.toFixed(2)}x!`);
                            logMyBet(d.amount, cashOdds, winnings);
                        } else {
                            showLiveToast(res.message || 'Cashed out failed');
                        }
                    })
                    .catch(() => showLiveToast('Cashout network error.'));
                } else {
                    demoBalance += winnings;
                    updateBalanceUI();
                    d.state = 'CASHED_OUT';
                    updateDeckUI(deckId);
                    playSound('win');
                    showLiveToast(`🏆 WON +${winnings} (Demo) at ${cashOdds.toFixed(2)}x!`);
                    logMyBet(d.amount, cashOdds, winnings);
                }
            }
        }

        function logMyBet(bet, odds, win) {
            const container = document.getElementById('myBetsListContainer');
            const row = document.createElement('div');
            row.className = 'player-row';
            row.innerHTML = `
                <div class="player-left">
                    <i class="fas fa-plane" style="color:var(--accent-cyan);"></i>
                    <span>${new Date().toLocaleTimeString()}</span>
                </div>
                <div class="player-cashed">
                    <span class="player-odds">${odds.toFixed(2)}x</span>
                    <span class="player-win">+${win}</span>
                </div>
            `;
            container.prepend(row);
        }

        /* =========================================================================
           ROUND LIFECYCLE & REAL-TIME ADMIN SYNC
           ========================================================================= */
        function fetchNextRoundConfig() {
            fetch('/game/next-crash-point?game=1xaero')
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        targetCrashPoint = parseFloat(data.crash_point) || 2.20;
                        roundId = data.round_id || ('RND-' + Date.now());
                        countdownTotal = parseInt(data.game_countdown_time) || 10;
                        if (data.active_helicopter_design) {
                            activeFlightDesign = parseInt(data.active_helicopter_design) || activeFlightDesign;
                        }
                        if (data.recent_history && Array.isArray(data.recent_history)) {
                            recentOdds = data.recent_history.map(Number);
                            renderHistoryPills();
                        }
                    } else {
                        targetCrashPoint = 1.85 + Math.random() * 3.5;
                        roundId = 'RND-' + Date.now();
                        countdownTotal = 10;
                    }
                    startCountdownStage();
                })
                .catch(() => {
                    targetCrashPoint = 1.85 + Math.random() * 3.5;
                    roundId = 'RND-' + Date.now();
                    countdownTotal = 10;
                    startCountdownStage();
                });
        }

        // Real-time synchronization of Active Fighter Jet Design from Admin Panel
        setInterval(() => {
            fetch('/game/active-settings?game=1xaero', {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.active_helicopter_design) {
                    const newDesign = parseInt(data.active_helicopter_design);
                    if (activeFlightDesign !== newDesign) {
                        console.log(`[1XAERO] Active design updated from admin: ${activeFlightDesign} -> ${newDesign}`);
                        activeFlightDesign = newDesign;
                    }
                }
            })
            .catch(() => {});
        }, 2000);

        // Real-time Admin Force-Crash Polling
        setInterval(() => {
            if (gameState === 'FLYING') {
                fetch('/game/check-force-crash?game=1xaero', {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.force_crash === true) {
                        console.warn('[1XAERO] Admin triggered force-crash!');
                        endRoundCrash();
                    }
                })
                .catch(() => {});
            }
        }, 1000);

        function startCountdownStage() {
            gameState = 'COUNTDOWN';
            countdownRemaining = countdownTotal;

            // Reset Deck Bets states
            [1, 2].forEach(id => {
                if (decks[id].auto && (isRealMoney ? realBalance : demoBalance) >= decks[id].amount) {
                    decks[id].state = 'PLACED';
                } else if (decks[id].state !== 'PLACED') {
                    decks[id].state = 'NONE';
                }
                updateDeckUI(id);
            });

            document.getElementById('countdownCenterWidget').style.display = 'flex';
            document.getElementById('multiplierHud').style.display = 'none';
            document.getElementById('multiplierHud').classList.remove('crashed');

            seedPlayersForRound();

            const trackLength = 440;
            const circle = document.getElementById('countdownProgressCircle');

            const countdownInterval = setInterval(() => {
                countdownRemaining -= 0.1;
                const ratio = Math.max(0, countdownRemaining / countdownTotal);
                if (circle) circle.style.strokeDashoffset = (trackLength * (1 - ratio));

                if (Math.floor(countdownRemaining) !== Math.floor(countdownRemaining + 0.1)) {
                    playSound('tick');
                }

                if (countdownRemaining <= 0) {
                    clearInterval(countdownInterval);
                    startFlightStage();
                }
            }, 100);
        }

        function startFlightStage() {
            gameState = 'FLYING';
            currentMultiplier = 1.00;
            flightStartTime = performance.now();
            trailPoints.length = 0;

            document.getElementById('countdownCenterWidget').style.display = 'none';
            document.getElementById('multiplierHud').style.display = 'block';
            document.getElementById('multiplierHud').classList.remove('crashed');

            // Shift placed bets to in-flight
            [1, 2].forEach(id => {
                if (decks[id].state === 'PLACED') {
                    decks[id].state = 'IN_FLIGHT';
                    updateDeckUI(id);
                }
            });
        }

        function endRoundCrash() {
            if (gameState === 'CRASHED') return;
            gameState = 'CRASHED';
            currentMultiplier = targetCrashPoint;

            playSound('crash');
            document.getElementById('multiplierNumber').textContent = targetCrashPoint.toFixed(2) + 'x';
            document.getElementById('multiplierHud').classList.add('crashed');

            // Spawn explosive sonic disintegration particles at jet coordinates
            triggerCrashParticles(planePos.x, planePos.y);

            // Fail any uncashed bets
            [1, 2].forEach(id => {
                if (decks[id].state === 'IN_FLIGHT') {
                    decks[id].state = 'NONE';
                    updateDeckUI(id);
                    showLiveToast(`Deck ${id}: Crashed at ${targetCrashPoint.toFixed(2)}x`);
                }
            });

            // Add to history
            recentOdds.push(targetCrashPoint);
            renderHistoryPills();

            // Next round after 3.2 seconds
            setTimeout(() => {
                fetchNextRoundConfig();
            }, 3200);
        }

        function triggerCrashParticles(x, y) {
            explosionParticles = [];
            const colors = ['#ffffff', '#fbbf24', '#f97316', '#ef4444', '#00f2fe'];
            for (let i = 0; i < 70; i++) {
                const angle = Math.random() * Math.PI * 2;
                const speed = 2 + Math.random() * 9;
                explosionParticles.push({
                    x: x,
                    y: y,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed - 1.8,
                    size: 3 + Math.random() * 10,
                    color: colors[Math.floor(Math.random() * colors.length)],
                    life: 1.0,
                    decay: 0.012 + Math.random() * 0.018,
                    isSmoke: Math.random() > 0.65
                });
            }
        }

        /* =========================================================================
           PROCEDURAL PARALLAX CANVAS ENGINE: SUN, MOUNTAINS, CLOUDS & JET FLIGHT
           ========================================================================= */

        // 1. Radiant Moving Sun
        function drawSun(ctx, w, h, time, offset) {
            ctx.save();
            const sunX = w * 0.72 - ((offset * 0.035) % (w * 0.22));
            const sunY = h * 0.28;
            const baseR = Math.min(w, h) * 0.088;
            const pulse = Math.sin(time * 0.0025) * 3.5;

            // Ambient Solar Glow Atmosphere
            const ambientGrad = ctx.createRadialGradient(sunX, sunY, baseR * 0.5, sunX, sunY, baseR * 3.6);
            ambientGrad.addColorStop(0, 'rgba(251, 191, 36, 0.45)');
            ambientGrad.addColorStop(0.35, 'rgba(249, 115, 22, 0.24)');
            ambientGrad.addColorStop(0.7, 'rgba(239, 68, 68, 0.09)');
            ambientGrad.addColorStop(1, 'rgba(239, 68, 68, 0)');
            ctx.fillStyle = ambientGrad;
            ctx.beginPath();
            ctx.arc(sunX, sunY, baseR * 3.6, 0, Math.PI * 2);
            ctx.fill();

            // Rotating Solar Shimmer Rays
            const rayCount = 14;
            const rayRot = time * 0.0003;
            ctx.save();
            ctx.translate(sunX, sunY);
            ctx.rotate(rayRot);
            for (let i = 0; i < rayCount; i++) {
                const angle = (i * Math.PI * 2) / rayCount;
                const rayLen = baseR * (2.1 + Math.sin(time * 0.004 + i) * 0.35);
                const rayW = 0.085;
                ctx.fillStyle = (i % 2 === 0) ? 'rgba(254, 240, 138, 0.13)' : 'rgba(251, 191, 36, 0.08)';
                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.arc(0, 0, rayLen, angle - rayW, angle + rayW);
                ctx.closePath();
                ctx.fill();
            }
            ctx.restore();

            // Pulsing Corona Ring
            const coronaGrad = ctx.createRadialGradient(sunX, sunY, baseR * 0.8, sunX, sunY, baseR + 13 + pulse);
            coronaGrad.addColorStop(0, 'rgba(255, 255, 255, 0.82)');
            coronaGrad.addColorStop(0.5, 'rgba(251, 191, 36, 0.55)');
            coronaGrad.addColorStop(1, 'rgba(249, 115, 22, 0)');
            ctx.fillStyle = coronaGrad;
            ctx.beginPath();
            ctx.arc(sunX, sunY, baseR + 13 + pulse, 0, Math.PI * 2);
            ctx.fill();

            // Brilliant Golden Solar Core Disc
            const coreGrad = ctx.createRadialGradient(sunX - baseR * 0.2, sunY - baseR * 0.2, 0, sunX, sunY, baseR);
            coreGrad.addColorStop(0, '#ffffff');
            coreGrad.addColorStop(0.35, '#fef08a');
            coreGrad.addColorStop(0.75, '#fbbf24');
            coreGrad.addColorStop(1, '#f97316');
            ctx.fillStyle = coreGrad;
            ctx.shadowColor = '#fbbf24';
            ctx.shadowBlur = 24;
            ctx.beginPath();
            ctx.arc(sunX, sunY, baseR, 0, Math.PI * 2);
            ctx.fill();

            ctx.restore();
        }

        // 2. High-Altitude Drifting Cirrus Clouds
        function drawCirrusClouds(ctx, w, h, time, offset) {
            ctx.save();
            const bands = [
                { yRatio: 0.22, speed: 0.16, hRatio: 0.03, alpha: 0.18, seed: 1 },
                { yRatio: 0.35, speed: 0.22, hRatio: 0.04, alpha: 0.22, seed: 4 }
            ];
            bands.forEach(b => {
                const cy = h * b.yRatio;
                const cHeight = h * b.hRatio;
                const cOffset = offset * b.speed + time * 0.01;
                ctx.fillStyle = `rgba(254, 215, 170, ${b.alpha})`;
                ctx.beginPath();
                ctx.moveTo(0, cy);
                for (let x = 0; x <= w + 20; x += 16) {
                    const wave = Math.sin((x + cOffset) * 0.006 + b.seed) * cHeight + Math.cos((x + cOffset) * 0.014) * (cHeight * 0.5);
                    ctx.lineTo(x, cy + wave);
                }
                ctx.lineTo(w, cy + cHeight * 2);
                ctx.lineTo(0, cy + cHeight * 2);
                ctx.closePath();
                ctx.fill();
            });
            ctx.restore();
        }

        // 3. Procedural Mountain Ridge Layer
        function drawMountainLayer(ctx, w, h, offset, baseY, amp, fillStyle, strokeStyle, seed) {
            ctx.save();
            ctx.fillStyle = fillStyle;
            ctx.beginPath();
            ctx.moveTo(0, h);

            const step = 6;
            for (let x = 0; x <= w + step; x += step) {
                const worldX = x + offset;
                const s1 = Math.sin(worldX * 0.0032 + seed) * amp;
                const s2 = Math.cos(worldX * 0.0078 + seed * 2.1) * (amp * 0.42);
                const s3 = Math.sin(worldX * 0.016 + seed * 3.6) * (amp * 0.18);
                const peak = Math.abs(((worldX * 0.0055 + seed) % 2) - 1) * (amp * 0.52);
                const y = baseY + s1 + s2 + s3 - peak;
                ctx.lineTo(x, y);
            }

            ctx.lineTo(w, h);
            ctx.closePath();
            ctx.fill();

            if (strokeStyle) {
                ctx.strokeStyle = strokeStyle;
                ctx.lineWidth = 1.2;
                ctx.stroke();
            }
            ctx.restore();
        }

        // 4. Parallax Mountain Sunset Scenery
        function drawParallaxMountainsAndSky(w, h, time, offset) {
            // Twilight Stratosphere to Sunset Orange/Gold Horizon
            const skyGrad = ctx.createLinearGradient(0, 0, 0, h);
            skyGrad.addColorStop(0, '#060b18');
            skyGrad.addColorStop(0.35, '#161434');
            skyGrad.addColorStop(0.58, '#3b163d');
            skyGrad.addColorStop(0.76, '#6b2440');
            skyGrad.addColorStop(0.88, '#b83f36');
            skyGrad.addColorStop(0.96, '#f97316');
            skyGrad.addColorStop(1.0, '#fbbf24');
            ctx.fillStyle = skyGrad;
            ctx.fillRect(0, 0, w, h);

            // Twinkling Stars in Upper Sky
            ctx.save();
            stars.forEach(s => {
                const alpha = 0.35 + Math.sin(time * s.twinkleSpeed + s.phase) * 0.35;
                ctx.fillStyle = `rgba(255, 255, 255, ${alpha})`;
                ctx.beginPath();
                ctx.arc(s.x * w, s.y * h, s.r, 0, Math.PI * 2);
                ctx.fill();
            });
            ctx.restore();

            // Radiant Moving Sun
            drawSun(ctx, w, h, time, offset);

            // Drifting Clouds Across Sun
            drawCirrusClouds(ctx, w, h, time, offset * 0.22);

            // Far Mountain Peaks
            const farGrad = ctx.createLinearGradient(0, h * 0.45, 0, h);
            farGrad.addColorStop(0, '#361e47');
            farGrad.addColorStop(0.5, '#221433');
            farGrad.addColorStop(1, '#140c20');
            drawMountainLayer(ctx, w, h, offset * 0.14, h * 0.62, 52, farGrad, 'rgba(251, 191, 36, 0.28)', 1.4);

            // Valley Atmospheric Mist 1
            const mist1 = ctx.createLinearGradient(0, h * 0.66, 0, h * 0.74);
            mist1.addColorStop(0, 'rgba(168, 85, 247, 0.16)');
            mist1.addColorStop(1, 'rgba(168, 85, 247, 0)');
            ctx.fillStyle = mist1;
            ctx.fillRect(0, h * 0.66, w, h * 0.08);

            // Mid Mountain Ridge
            const midGrad = ctx.createLinearGradient(0, h * 0.60, 0, h);
            midGrad.addColorStop(0, '#1c122e');
            midGrad.addColorStop(0.6, '#100a1c');
            midGrad.addColorStop(1, '#090510');
            drawMountainLayer(ctx, w, h, offset * 0.42, h * 0.75, 46, midGrad, 'rgba(255, 255, 255, 0.07)', 4.7);

            // Valley Atmospheric Mist 2
            const mist2 = ctx.createLinearGradient(0, h * 0.78, 0, h * 0.85);
            mist2.addColorStop(0, 'rgba(249, 115, 22, 0.12)');
            mist2.addColorStop(1, 'rgba(249, 115, 22, 0)');
            ctx.fillStyle = mist2;
            ctx.fillRect(0, h * 0.78, w, h * 0.07);

            // Near Foothills & Rugged Terrain
            const nearGrad = ctx.createLinearGradient(0, h * 0.80, 0, h);
            nearGrad.addColorStop(0, '#0d0817');
            nearGrad.addColorStop(1, '#030206');
            drawMountainLayer(ctx, w, h, offset * 0.90, h * 0.89, 32, nearGrad, null, 9.2);

            // Supersonic Mach Wind Streaks when Flying
            if (gameState === 'FLYING') {
                ctx.save();
                const streakSpeed = 16 + Math.min(30, (currentMultiplier - 1.0) * 8);
                windStreaks.forEach(ws => {
                    ws.x -= (ws.speed + streakSpeed) / w;
                    if (ws.x < -0.2) {
                        ws.x = 1.1 + Math.random() * 0.2;
                        ws.y = 0.1 + Math.random() * 0.75;
                    }
                    const sx = ws.x * w;
                    const sy = ws.y * h;
                    const grad = ctx.createLinearGradient(sx, sy, sx + ws.len, sy);
                    grad.addColorStop(0, `rgba(255, 255, 255, ${ws.alpha * 0.8})`);
                    grad.addColorStop(1, 'rgba(255, 255, 255, 0)');
                    ctx.strokeStyle = grad;
                    ctx.lineWidth = 1.4;
                    ctx.beginPath();
                    ctx.moveTo(sx, sy);
                    ctx.lineTo(sx + ws.len, sy);
                    ctx.stroke();
                });
                ctx.restore();
            }
        }

        // 5. Glowing Flight Trail Curve
        function drawFlightTrail(ctx, w, h) {
            if (trailPoints.length < 2) return;
            ctx.save();
            const startX = 0;
            const startY = h;

            // Translucent glowing fill under flight path
            ctx.beginPath();
            ctx.moveTo(startX, startY);
            for (let i = 0; i < trailPoints.length; i++) {
                ctx.lineTo(trailPoints[i].x, trailPoints[i].y);
            }
            ctx.lineTo(planePos.x, startY);
            ctx.closePath();

            const fillGrad = ctx.createLinearGradient(0, planePos.y, 0, startY);
            fillGrad.addColorStop(0, 'rgba(0, 242, 254, 0.32)');
            fillGrad.addColorStop(0.5, 'rgba(2, 132, 199, 0.15)');
            fillGrad.addColorStop(1, 'rgba(2, 132, 199, 0.0)');
            ctx.fillStyle = fillGrad;
            ctx.fill();

            // Glowing trajectory curve
            const lineGrad = ctx.createLinearGradient(0, startY, planePos.x, planePos.y);
            lineGrad.addColorStop(0, '#0284c7');
            lineGrad.addColorStop(0.6, '#00f2fe');
            lineGrad.addColorStop(1, '#ffffff');
            ctx.strokeStyle = lineGrad;
            ctx.lineWidth = 3.5;
            ctx.shadowColor = '#00f2fe';
            ctx.shadowBlur = 12;

            ctx.beginPath();
            for (let i = 0; i < trailPoints.length; i++) {
                if (i === 0) ctx.moveTo(trailPoints[i].x, trailPoints[i].y);
                else ctx.lineTo(trailPoints[i].x, trailPoints[i].y);
            }
            ctx.stroke();
            ctx.restore();
        }

        // 6. Condensation Smoke Trail Particles
        function updateAndDrawSmoke(ctx) {
            for (let i = particles.length - 1; i >= 0; i--) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.radius += 0.35;
                p.opacity -= 0.016;

                if (p.opacity <= 0) {
                    particles.splice(i, 1);
                    continue;
                }

                ctx.save();
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${p.opacity})`;
                ctx.shadowColor = 'rgba(255, 255, 255, 0.4)';
                ctx.shadowBlur = 6;
                ctx.fill();
                ctx.restore();
            }
        }

        // 7. Crash Combustion Explosion Particles
        function updateAndDrawExplosion(ctx) {
            for (let i = explosionParticles.length - 1; i >= 0; i--) {
                const ep = explosionParticles[i];
                ep.x += ep.vx;
                ep.y += ep.vy;
                ep.vx *= 0.95;
                ep.vy *= 0.95;
                ep.life -= ep.decay;
                ep.size *= 0.97;

                if (ep.life <= 0 || ep.size <= 0.5) {
                    explosionParticles.splice(i, 1);
                    continue;
                }

                ctx.save();
                ctx.globalAlpha = ep.life;
                if (ep.isSmoke) {
                    ctx.fillStyle = `rgba(120, 120, 120, ${ep.life * 0.5})`;
                } else {
                    ctx.fillStyle = ep.color;
                    ctx.shadowColor = ep.color;
                    ctx.shadowBlur = 12;
                }
                ctx.beginPath();
                ctx.arc(ep.x, ep.y, ep.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }
        }

        // 8. Plane Position Coordinates Update
        function updatePlaneCoordinates(w, h) {
            planeBobAngle += 0.05;
            const bobOffset = Math.sin(planeBobAngle) * 5;

            if (gameState === 'FLYING') {
                const flightProgress = Math.min(1.0, (currentMultiplier - 1.0) / 4.0);
                planePos.x = 140 + flightProgress * (w * 0.55);
                planePos.y = (h - 130) - (flightProgress * (h * 0.55)) + bobOffset;
                planeAngle = -0.22 + Math.sin(planeBobAngle * 0.5) * 0.04;

                trailPoints.push({ x: planePos.x, y: planePos.y });
                if (trailPoints.length > 250) trailPoints.shift();

                // Add condensation smoke puffs
                if (Math.random() > 0.35) {
                    particles.push({
                        x: planePos.x - 32,
                        y: planePos.y + 12,
                        radius: 4 + Math.random() * 5,
                        opacity: 0.55,
                        vx: -3 - Math.random() * 2,
                        vy: 0.5 - Math.random()
                    });
                }
            } else if (gameState === 'CRASHED') {
                planePos.x = w + 200; // Fly off screen
            } else {
                // Idle on takeoff runway
                planePos.x = 140;
                planePos.y = h - 130 + Math.sin(planeBobAngle * 0.4) * 2;
                planeAngle = -0.06;
                trailPoints.length = 0;
            }
        }

        /* =========================================================================
           CONTINUOUS 60FPS MASTER ANIMATION & SIMULATION LOOP
           ========================================================================= */
        function mainCanvasAnimationLoop(time) {
            const w = canvas.width / window.devicePixelRatio;
            const h = canvas.height / window.devicePixelRatio;

            // Parallax offset update based on game state
            if (gameState === 'FLYING') {
                const speedMult = 4.2 + Math.min(20, (currentMultiplier - 1.0) * 3.8);
                landscapeOffset += speedMult;

                // Update flight physics & multiplier progression
                const elapsedSec = (performance.now() - flightStartTime) / 1000;
                currentMultiplier = parseFloat((Math.pow(Math.E, 0.06 * elapsedSec)).toFixed(2));
                if (currentMultiplier < 1.00) currentMultiplier = 1.00;

                document.getElementById('multiplierNumber').textContent = currentMultiplier.toFixed(2) + 'x';

                // Simulate random players cashing out
                currentRoundPlayers.forEach(p => {
                    if (!p.cashed && currentMultiplier >= p.targetOdds) {
                        p.cashed = true;
                        renderPlayersList();
                    }
                });

                // Update live deck buttons with potential cashout amount
                [1, 2].forEach(id => {
                    if (decks[id].state === 'IN_FLIGHT') {
                        const sub = document.getElementById(`subAmount${id}`);
                        if (sub) {
                            const winAmount = (decks[id].amount * currentMultiplier).toFixed(2);
                            sub.textContent = `${winAmount} ${USER_CURRENCY}`;
                        }
                    }
                });

                // Check crash point reached
                if (currentMultiplier >= targetCrashPoint) {
                    endRoundCrash();
                }
            } else if (gameState === 'COUNTDOWN' || gameState === 'IDLE') {
                landscapeOffset += 0.6; // Gentle live drift: landscape, clouds & sun are ALWAYS moving!
            } else if (gameState === 'CRASHED') {
                landscapeOffset += 0.2; // Decelerating drift
            }

            // Clear frame
            ctx.clearRect(0, 0, w, h);

            // 1. Draw Moving Parallax Sky, Sun, Clouds, Mountains, Wind Streaks
            drawParallaxMountainsAndSky(w, h, time, landscapeOffset);

            // 2. Flight Trajectory Curve
            if (gameState === 'FLYING') {
                drawFlightTrail(ctx, w, h);
            }

            // 3. Smoke Particles
            updateAndDrawSmoke(ctx);

            // 4. Update plane coordinates
            updatePlaneCoordinates(w, h);

            // 5. Draw Selected Fighter Jet (1-100 procedural designs from Admin Panel!)
            if (gameState !== 'CRASHED') {
                draw1xAeroJet(ctx, activeFlightDesign, planePos.x, planePos.y, (gameState === 'FLYING'), time, 1.45);
            } else {
                updateAndDrawExplosion(ctx);
            }

            requestAnimationFrame(mainCanvasAnimationLoop);
        }

        // Initialize view once loaded
        window.addEventListener('DOMContentLoaded', () => {
            renderHistoryPills();
            renderLeaderboardList();
            updateBalanceUI();
            fetchNextRoundConfig();
            requestAnimationFrame(mainCanvasAnimationLoop);
        });
    </script>
</body>
</html>
