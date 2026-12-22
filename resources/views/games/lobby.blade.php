<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chinchins Live — Games Lobby</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: #0b0914; color: #fff; font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; }
  .g-hero { background: linear-gradient(135deg,#3b0764,#be185d); border-radius: 20px; padding: 26px; margin-bottom: 24px; }
  .g-card { background: #15112a; border: 1px solid rgba(156,39,176,0.4); border-radius: 18px; overflow: hidden; transition: transform .18s, box-shadow .18s; text-decoration: none; color: #fff; display: block; }
  .g-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(233,30,99,0.3); color: #fff; }
  .g-play-btn { background: linear-gradient(135deg,#e91e63,#9c27b0); border: none; color: #fff; border-radius: 20px; font-weight: 700; font-size: 12px; padding: 6px 14px; }
</style>
</head>
<body class="py-4">
<div class="container" style="max-width: 1040px;">
  <div class="g-hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="badge bg-dark bg-opacity-50 rounded-pill px-3 py-2 mb-2">🎮 CHINCHINS LIVE GAMES CENTER</span>
      <h2 class="fw-bold mb-1">Active Live Entertainment Games</h2>
      <p class="mb-0 small opacity-75">Showing {{ $games->count() }} Admin-enabled games synced live with the Chinchins Flutter App.</p>
    </div>
    @auth
      <div class="bg-dark bg-opacity-50 rounded-4 px-3 py-2 text-end">
        <div class="small opacity-75">Diamond Balance</div>
        <div class="fs-5 fw-bold text-warning">💎 {{ number_format((int) (auth()->user()->coins ?? 0)) }}</div>
      </div>
    @endauth
  </div>

  <div class="row g-3">
    @forelse($games as $g)
      <div class="col-6 col-md-4 col-lg-3">
        <a href="{{ $g->effective_launch_url }}" class="g-card h-100">
          <div class="position-relative text-center" style="background:{{ $g->banner_gradient }};height:150px;overflow:hidden;">
            @if(!empty($g->thumbnail_url))
              <img src="{{ str_starts_with($g->thumbnail_url, 'http') ? $g->thumbnail_url : asset($g->thumbnail_url) }}"
                   alt="{{ $g->name }}"
                   class="w-100 h-100"
                   style="object-fit:cover;">
            @else
              <div class="d-flex align-items-center justify-content-center h-100" style="font-size: 46px; line-height: 1;">{{ $g->icon_emoji ?: '🎮' }}</div>
            @endif
          </div>
          <div class="p-3">
            <div class="fw-bold mb-1 text-truncate">{{ $g->name }}</div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="small text-white-50 text-uppercase">{{ $g->category }}</span>
              <span class="g-play-btn">Play ▶</span>
            </div>
          </div>
        </a>
      </div>
    @empty
      <div class="col-12 text-center py-5 text-white-50">No active games enabled by Admin yet.</div>
    @endforelse
  </div>
</div>
</body>
</html>
