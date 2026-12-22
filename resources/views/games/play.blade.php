<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $game->name }} - Chinchins Live Games</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: radial-gradient(circle at top, #281056, #0b0914 70%); color: #fff; min-height: 100vh; font-family: 'Inter', system-ui, sans-serif; }
  .game-shell { max-width: 460px; margin: 24px auto; background: #15112a; border: 1.5px solid {{ $game->accent_color }}88; border-radius: 26px; overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,0.6); }
  .game-stage { background: linear-gradient(135deg, #0b0914, {{ $game->accent_color }}33); padding: 34px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.08); }
  .reel-box { display: inline-flex; align-items: center; justify-content: center; width: 76px; height: 76px; font-size: 38px; border-radius: 18px; background: rgba(255,255,255,0.08); border: 1.5px solid {{ $game->accent_color }}; margin: 0 6px; box-shadow: 0 0 20px {{ $game->accent_color }}55; }
  .bet-chip { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); color: #fff; border-radius: 20px; padding: 6px 14px; font-weight: 700; cursor: pointer; }
  .bet-chip.active { background: linear-gradient(135deg, #e91e63, #9c27b0); border-color: transparent; }
  .play-btn { background: linear-gradient(135deg, #e91e63, #9c27b0); border: none; color: #fff; font-weight: 800; padding: 14px; border-radius: 16px; width: 100%; font-size: 16px; box-shadow: 0 8px 24px rgba(233,30,99,0.4); }
</style>
</head>
<body>
<div class="game-shell">
  <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom border-secondary border-opacity-25">
    <div class="fw-bold">{{ $game->icon_emoji }} {{ $game->name }}</div>
    <span class="badge rounded-pill text-uppercase" style="background:{{ $game->accent_color }};">{{ $game->category }}</span>
  </div>

  <div class="game-stage">
    <div class="mb-3">
      <span class="reel-box" id="r1">{{ $game->icon_emoji }}</span>
      <span class="reel-box" id="r2">💎</span>
      <span class="reel-box" id="r3">{{ $game->icon_emoji }}</span>
    </div>
    <div id="resultBanner" class="fw-bold fs-5 text-warning">Ready to Play!</div>
    <div class="small text-white-50 mt-1">{{ $game->description }}</div>
  </div>

  <div class="p-4">
    <div class="d-flex justify-content-between small text-white-50 mb-2">
      <span>Select Bet (Diamonds)</span>
      <span>RTP: {{ $game->rtp_percent }}%</span>
    </div>
    <div class="d-flex justify-content-between gap-2 mb-3">
      <button type="button" class="bet-chip active" onclick="setBet(10, this)">10</button>
      <button type="button" class="bet-chip" onclick="setBet(50, this)">50</button>
      <button type="button" class="bet-chip" onclick="setBet(100, this)">100</button>
      <button type="button" class="bet-chip" onclick="setBet(500, this)">500</button>
    </div>
    <button type="button" class="play-btn" id="playBtn" onclick="playRound()">⚡ PLAY NOW</button>
    <div class="text-center small text-white-50 mt-3">
      API Endpoint: <code>POST /api/games/{{ $game->slug }}/play</code>
    </div>
  </div>
</div>

<script>
let selectedBet = 10;
function setBet(val, el) {
  selectedBet = val;
  document.querySelectorAll('.bet-chip').forEach(b => b.classList.remove('active'));
  el.classList.add('active');
}
async function playRound() {
  const btn = document.getElementById('playBtn');
  const banner = document.getElementById('resultBanner');
  btn.disabled = true;
  banner.textContent = 'Spinning...';
  try {
    const res = await fetch("{{ url('/api/games/' . $game->slug . '/play') }}", {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
      body: JSON.stringify({ bet_coins: selectedBet })
    });
    const json = await res.json();
    banner.textContent = json.message || 'Round finished';
    if (json.data && json.data.result_payload && json.data.result_payload.reels) {
      document.getElementById('r1').textContent = json.data.result_payload.reels[0];
      document.getElementById('r2').textContent = json.data.result_payload.reels[1];
      document.getElementById('r3').textContent = json.data.result_payload.reels[2];
    }
  } catch (e) {
    banner.textContent = 'Sign in from App/Web to play with live balance.';
  }
  btn.disabled = false;
}
</script>
</body>
</html>
