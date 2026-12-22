<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $game->name }} - Chinchins Live</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: #0b0914; color: #fff; font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; }
  .stage { background: #15112a; border: 1.5px solid rgba(156,39,176,0.55); border-radius: 22px; padding: 24px; max-width: 520px; margin: 24px auto; box-shadow: 0 20px 50px rgba(0,0,0,0.45); }
  .reel-box { background: #0b0914; border: 2px solid #9c27b0; border-radius: 16px; padding: 24px; text-align: center; font-size: 46px; letter-spacing: 12px; min-height: 112px; display: flex; align-items: center; justify-content: center; }
  .btn-play { background: linear-gradient(135deg,#e91e63,#9c27b0); border: none; color: #fff; font-weight: 800; border-radius: 16px; padding: 14px; font-size: 16px; width: 100%; }
  .chip { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); color: #fff; border-radius: 20px; padding: 6px 14px; font-weight: 700; font-size: 13px; cursor: pointer; }
  .chip.active { background: #e91e63; border-color: #e91e63; }
</style>
</head>
<body class="px-3">
<div class="stage">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('games.lobby') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">← Lobby</a>
    <span class="badge rounded-pill px-3 py-2" style="background:{{ $game->banner_gradient }};">{{ $game->icon_emoji }} {{ $game->name }}</span>
    <span class="badge bg-dark border border-warning text-warning rounded-pill px-3 py-2">💎 <span id="balVal">{{ auth()->check() ? number_format((int) auth()->user()->coins) : 'Demo' }}</span></span>
  </div>

  <div class="reel-box mb-3" id="reelDisplay">{{ $game->icon_emoji }} {{ $game->icon_emoji }} {{ $game->icon_emoji }}</div>
  <div class="text-center mb-3 fw-bold" id="resultMsg" style="min-height:24px;color:#fbbf24;">Place your bet &amp; tap Play!</div>

  <div class="mb-3">
    <div class="small text-white-50 mb-2">Bet Amount (Diamonds) • Min {{ $game->min_bet_coins }}</div>
    <div class="d-flex flex-wrap gap-2">
      @foreach([10, 50, 100, 500, 1000] as $b)
        <button type="button" class="chip {{ $b === 100 ? 'active' : '' }}" onclick="selectBet({{ $b }}, this)">💎 {{ $b }}</button>
      @endforeach
    </div>
  </div>

  <button type="button" class="btn-play" id="playBtn" onclick="playRound()">PLAY NOW ⚡</button>
  <div class="text-center small text-white-50 mt-3">RTP: {{ $game->rtp_percent }}% • Category: {{ strtoupper($game->category) }}</div>
</div>

<script>
let selectedBet = 100;
function selectBet(val, el) {
  selectedBet = val;
  document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
  el.classList.add('active');
}
async function playRound() {
  const btn = document.getElementById('playBtn');
  const reel = document.getElementById('reelDisplay');
  const msg = document.getElementById('resultMsg');
  btn.disabled = true;
  reel.textContent = '✨ 🎲 ✨';
  msg.textContent = 'Spinning...';
  try {
    const res = await fetch("{{ url('/api/games/' . $game->slug . '/play') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
      },
      body: JSON.stringify({ bet_coins: selectedBet, choice: 'spin' })
    });
    const json = await res.json();
    if (json.status && json.data) {
      const d = json.data;
      if (d.result_payload && d.result_payload.reels) {
        reel.textContent = d.result_payload.reels.join(' ');
      } else if (d.result_payload && d.result_payload.dice) {
        reel.textContent = '🎲 ' + d.result_payload.dice.join(' + ') + ' = ' + d.result_payload.sum;
      } else if (d.result_payload && d.result_payload.crash_point) {
        reel.textContent = '🚀 ' + d.result_payload.crash_point + 'x';
      } else {
        reel.textContent = d.won ? '🏆 🎉 🏆' : '💫 💫 💫';
      }
      msg.textContent = d.won ? (d.result_summary + ' (+' + d.win_coins + ' 💎)') : d.result_summary;
      msg.style.color = d.won ? '#34d399' : '#f87171';
      document.getElementById('balVal').textContent = Number(d.balance_after).toLocaleString();
    } else {
      reel.textContent = '{{ $game->icon_emoji }}';
      msg.textContent = json.message || 'Sign in to play with real Diamonds';
      msg.style.color = '#fbbf24';
    }
  } catch (e) {
    msg.textContent = 'Network error';
  }
  btn.disabled = false;
}
</script>
</body>
</html>
