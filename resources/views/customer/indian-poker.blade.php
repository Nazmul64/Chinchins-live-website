<!DOCTYPE html>
<html lang="en" class="{{ auth()->check() && auth()->user()->theme === 'light' ? 'light-theme' : '' }}">
<head>
  <meta charset="utf-8">
  <title>Indian Poker - 1XGAMES</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="Indian Poker card game with multipliers, 3-card poker hands, progressive jackpot and authentic Indian palace theme.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;900&family=Montserrat:wght@400;600;700;800&family=Playfair+Display:ital,wght@0,700;1,700&family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
  
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('indian-poker/assets/css/style.css') }}">
  
  <style>
    * {
      user-select: none;
      -webkit-user-select: none;
      -webkit-user-drag: none;
    }
    img { pointer-events: none; -webkit-user-drag: none; }
    html, body {
      margin: 0;
      padding: 0;
      width: 100%;
      height: 100%;
      background: #06040a;
      overflow: hidden !important;
      font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      display: block !important;
    }
    #wrap {
      width: 100vw;
      width: 100dvw;
      height: calc(100vh - 70px);
      height: calc(100dvh - 70px);
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background: radial-gradient(circle at center, #15091e 0%, #050208 100%);
      touch-action: manipulation;
    }
    @media (max-width: 768px) {
      #wrap {
        height: calc(100vh - 54px);
        height: calc(100dvh - 54px);
      }
    }
  </style>

  <script>
    window.INDIAN_POKER_BASE = "{{ asset('indian-poker') }}/";
    window.IS_AUTH = {{ Auth::check() ? 'true' : 'false' }};
    window.USER_BALANCE = {{ Auth::check() ? (float)(Auth::user()->balance ?? 0.00) : 1000.00 }};
    window.REAL_BALANCE = {{ Auth::check() ? (float)(Auth::user()->balance ?? 0.00) : 0.00 }};
    window.CSRF_TOKEN = "{{ csrf_token() }}";
    window.INITIAL_GAME_STATE = {
      success: true,
      user_balance: {{ Auth::check() ? (float)(Auth::user()->balance ?? 0.00) : 'null' }},
      user_currency: "{{ Auth::check() ? Auth::user()->currency : 'BDT' }}",
      user_name: "{{ Auth::check() ? Auth::user()->name : 'Guest' }}",
      settings: {
        min_bet: {{ (float)($settings->min_bet ?? 1) }},
        max_bet: {{ (float)($settings->max_bet ?? 50000) }},
        pair_multiplier: {{ (float)($settings->pair_multiplier ?? 1) }},
        flush_multiplier: {{ (float)($settings->flush_multiplier ?? 5) }},
        straight_multiplier: {{ (float)($settings->straight_multiplier ?? 10) }},
        three_multiplier: {{ (float)($settings->three_multiplier ?? 50) }},
        sf_multiplier: {{ (float)($settings->sf_multiplier ?? 75) }},
        demo_default_balance: {{ (float)($settings->demo_default_balance ?? 1000) }}
      }
    };
  </script>
</head>
<body oncontextmenu="return false;" class="theme-Bettingsite-active {{ auth()->check() && auth()->user()->theme === 'light' ? 'light-theme' : '' }}">

  @include('customer.header')

  <div id="wrap">
    <div id="stage">
      <!-- Info Button -->
      <div id="btn-info" class="a info-btn" title="Game Rules & Payouts">i</div>

      <!-- Screen Orientation / Fullscreen Toggle Button -->
      <div id="btn-screen-rotate" class="a screen-rotate-toggle" title="Toggle Fullscreen Landscape" onclick="toggleLandscapeFullscreen()">
        <i class="fas fa-expand"></i>
      </div>

      <!-- Center Status / Win Message -->
      <div id="msg-wrap" class="a">
        <div id="msg">Place a bet!</div>
      </div>

      <!-- 3-Card Playing Area on Marble Pedestal -->
      <div id="cards-container" class="a">
        <!-- Card Slot 1 -->
        <div class="card-slot" data-index="0">
          <div class="card-inner">
            <div class="card-face back">
              <img src="{{ asset('indian-poker/assets/images/cards/back.svg') }}" alt="Card Back">
            </div>
            <div class="card-face front">
              <img src="{{ asset('indian-poker/assets/images/cards/8D.svg') }}" alt="Card 1">
            </div>
          </div>
        </div>

        <!-- Card Slot 2 -->
        <div class="card-slot" data-index="1">
          <div class="card-inner">
            <div class="card-face back">
              <img src="{{ asset('indian-poker/assets/images/cards/back.svg') }}" alt="Card Back">
            </div>
            <div class="card-face front">
              <img src="{{ asset('indian-poker/assets/images/cards/7C.svg') }}" alt="Card 2">
            </div>
          </div>
        </div>

        <!-- Card Slot 3 -->
        <div class="card-slot" data-index="2">
          <div class="card-inner">
            <div class="card-face back">
              <img src="{{ asset('indian-poker/assets/images/cards/back.svg') }}" alt="Card Back">
            </div>
            <div class="card-face front">
              <img src="{{ asset('indian-poker/assets/images/cards/10C.svg') }}" alt="Card 3">
            </div>
          </div>
        </div>
      </div>

      <!-- Multiplier Badges -->
      <div id="badges-container" class="a">
        <div class="badge-item" data-id="pair">
          <div class="badge-top"><span>x1</span></div>
          <div class="badge-bottom"><span>Pair</span></div>
        </div>
        <div class="badge-item" data-id="flush">
          <div class="badge-top"><span>x5</span></div>
          <div class="badge-bottom"><span>Flush</span></div>
        </div>
        <div class="badge-item" data-id="straight">
          <div class="badge-top"><span>x10</span></div>
          <div class="badge-bottom"><span>Straight</span></div>
        </div>
        <div class="badge-item" data-id="three">
          <div class="badge-top"><span>x50</span></div>
          <div class="badge-bottom"><span>3 of a Kind</span></div>
        </div>
        <div class="badge-item" data-id="sf">
          <div class="badge-top"><span>x75</span></div>
          <div class="badge-bottom"><span>Straight Flush</span></div>
        </div>
      </div>

      <!-- Particle FX Canvas (Rose petals & glows) -->
      <canvas id="fx" class="a"></canvas>

      <!-- Bottom Betting Control Panel -->
      <div id="bottom-controls" class="a">
        <!-- Bet Input Pill -->
        <div id="bet-input-pill">
          <span id="bet-val">10</span>
          <span id="bet-clr" title="Reset Bet">✕</span>
        </div>

        <!-- Quick Bet Chips -->
        <button class="chip-btn" data-val="10">10</button>
        <button class="chip-btn selected" data-val="20">20</button>
        <button class="chip-btn" data-val="50">50</button>
        <button class="chip-btn" data-val="100">100</button>
        <button class="chip-btn" data-val="500">500</button>
        <button class="chip-btn" data-val="1000">1000</button>

        <!-- Action Button -->
        <button id="btn-place-bet">Place a bet</button>
      </div>

      <!-- Right Side Indicators -->
      <div id="demo-badge" class="a demo-badge" title="Demo mode indicator">
        <span class="dot"></span> DEMO MODE &#x2303;
      </div>

      <!-- Rules & Info Modal -->
      <div id="modal-info" class="modal-overlay">
        <div class="modal-content">
          <div class="modal-header">
            <h3 class="modal-title">Indian Poker Rules</h3>
            <span class="modal-close">&times;</span>
          </div>
          <div class="modal-body">
            <p>Place your bet and receive 3 cards dealt from a standard 52-card deck. Win payouts for winning hand combinations:</p>
            <table class="payout-table">
              <thead>
                <tr>
                  <th>Combination</th>
                  <th>Description</th>
                  <th style="text-align:right">Payout</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><strong>Straight Flush</strong></td>
                  <td>3 sequential cards of the same suit</td>
                  <td class="mult">x75</td>
                </tr>
                <tr>
                  <td><strong>3 of a Kind</strong></td>
                  <td>3 cards of identical rank</td>
                  <td class="mult">x50</td>
                </tr>
                <tr>
                  <td><strong>Straight</strong></td>
                  <td>3 sequential cards of any suit</td>
                  <td class="mult">x10</td>
                </tr>
                <tr>
                  <td><strong>Flush</strong></td>
                  <td>3 cards of the same suit</td>
                  <td class="mult">x5</td>
                </tr>
                <tr>
                  <td><strong>Pair</strong></td>
                  <td>2 cards of the same rank</td>
                  <td class="mult">x1</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>


      <!-- Settings Modal -->
      <div id="modal-settings" class="modal-overlay">
        <div class="modal-content">
          <div class="modal-header">
            <h3 class="modal-title">Settings</h3>
            <span class="modal-close">&times;</span>
          </div>
          <div class="modal-body">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #333">
              <span>Sound Effects</span>
              <button id="btn-toggle-sound" style="padding:4px 12px;background:#1a7ec4;color:#fff;border:none;border-radius:4px;cursor:pointer">Enabled</button>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #333">
              <span>Fast Animation Mode</span>
              <button id="btn-toggle-speed" style="padding:4px 12px;background:#333;color:#fff;border:none;border-radius:4px;cursor:pointer">Disabled</button>
            </div>
            <div style="margin-top:14px;text-align:center">
              <button id="btn-reset-demo" style="padding:6px 16px;background:#8a2046;border:1px solid #d4af37;color:#fff;border-radius:4px;cursor:pointer;font-weight:bold">Reset Balance</button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="{{ asset('indian-poker/assets/js/engine.js') }}"></script>
  <script src="{{ asset('indian-poker/assets/js/game.js') }}"></script>
  <script>
    // Initialize State balance and mode from Laravel Authenticated User
    if (typeof State !== 'undefined') {
      State.demoMode = {{ Auth::check() ? 'false' : 'true' }};
      State.balance = typeof window.USER_BALANCE === 'number' ? window.USER_BALANCE : 1000.00;
      State.bet = 20;
      updateUI();
    }
  </script>

  <!-- Dedicated Game Background Music -->
  <audio id="indian-poker-bgm" src="{{ asset('assets/audio/games/indian_poker_bg.mp3') }}" loop preload="auto"></audio>

  <script>
    // Start background music seamlessly upon user interaction
    (function() {
      const bgm = document.getElementById('indian-poker-bgm');
      if (bgm) {
        bgm.volume = 0.35;
        const startMusic = function() {
          if (bgm.paused) {
            bgm.play().catch(function() {});
          }
        };
        document.addEventListener('click', startMusic, { once: true });
        document.addEventListener('touchstart', startMusic, { once: true });
      }
    })();

    // Settings modal interactions
    document.getElementById('btn-toggle-sound')?.addEventListener('click', function() {
      State.soundOn = !State.soundOn;
      AudioFX.enabled = State.soundOn;
      const bgm = document.getElementById('indian-poker-bgm');
      if (bgm) {
        if (!State.soundOn) bgm.pause();
        else bgm.play().catch(function() {});
      }
      this.textContent = State.soundOn ? 'Enabled' : 'Disabled';
      this.style.background = State.soundOn ? '#1a7ec4' : '#333';
    });

    document.getElementById('btn-toggle-speed')?.addEventListener('click', function() {
      State.fastPlay = !State.fastPlay;
      this.textContent = State.fastPlay ? 'Enabled' : 'Disabled';
      this.style.background = State.fastPlay ? '#1a7ec4' : '#333';
    });

    document.getElementById('btn-reset-demo')?.addEventListener('click', function() {
      State.balance = typeof window.USER_BALANCE === 'number' ? window.USER_BALANCE : 1000.00;
      updateUI();
      document.getElementById('modal-settings').classList.remove('show');
      setMessage('Balance reset');
    });

    function toggleLandscapeFullscreen() {
      if (!document.fullscreenElement) {
        const el = document.documentElement;
        if (el.requestFullscreen) {
          el.requestFullscreen().then(() => {
            if (screen.orientation && screen.orientation.lock) {
              screen.orientation.lock('landscape').catch(() => {});
            }
          }).catch(() => {});
        }
      } else {
        if (document.exitFullscreen) document.exitFullscreen();
      }
    }

    // Immediate responsive scale trigger
    function triggerResponsiveScale() {
      if (typeof Engine !== 'undefined' && Engine.scale) {
        Engine.scale();
      } else {
        const stage = document.getElementById('stage');
        if (!stage) return;
        const winW = window.innerWidth;
        const winH = window.innerHeight;
        const isMobilePortrait = winW <= 768 && winH >= winW;
        if (isMobilePortrait) {
          stage.style.transform = 'none';
          stage.style.webkitTransform = 'none';
          stage.classList.add('mobile-portrait');
        } else {
          stage.classList.remove('mobile-portrait');
          const wrap = document.getElementById('wrap') || document.body;
          const availW = wrap.clientWidth || winW;
          const isMobile = winW <= 768;
          const availH = wrap.clientHeight || (winH - (isMobile ? 52 : 70));
          const padX = isMobile ? 6 : 14;
          const padY = isMobile ? 6 : 14;
          const scale = Math.max(0.25, Math.min(1.25, Math.min((availW - padX) / 1024, (availH - padY) / 438)));
          stage.style.transform = `scale(${scale})`;
          stage.style.webkitTransform = `scale(${scale})`;
        }
      }
    }
    triggerResponsiveScale();
    window.addEventListener('resize', triggerResponsiveScale, { passive: true });
    window.addEventListener('orientationchange', triggerResponsiveScale, { passive: true });
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', triggerResponsiveScale, { passive: true });
    }
  </script>
</body>
</html>
