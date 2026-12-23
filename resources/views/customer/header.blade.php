@php
    $isEmbedded = request()->boolean('embedded') || request()->query('embedded') === '1';
    $authUser = auth()->user();
    $isAdminTester = $authUser && method_exists($authUser, 'canAccessAdmin') && $authUser->canAccessAdmin();
    $liveCoins = $authUser ? (float) ($authUser->coins ?? $authUser->wallet_balance ?? 0) : 0.0;
    $currencyCode = ($authUser && !empty($authUser->currency_code)) ? $authUser->currency_code : '💎';
@endphp

<style>
.chinchins-game-topbar {
    display: {{ $isEmbedded ? 'none' : 'flex' }};
    justify-content: space-between;
    align-items: center;
    height: 54px;
    padding: 0 18px;
    background: linear-gradient(90deg, #0b0914 0%, #17102e 100%);
    border-bottom: 1px solid rgba(156, 39, 176, 0.35);
    width: 100%;
    position: sticky;
    top: 0;
    z-index: 9999;
    box-sizing: border-box;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
}
.chinchins-brand-wrap {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #fff;
}
.chinchins-brand-pill {
    background: linear-gradient(135deg, #e91e63, #9c27b0);
    color: #fff;
    font-weight: 800;
    font-size: 13px;
    padding: 5px 12px;
    border-radius: 999px;
    letter-spacing: 0.3px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.chinchins-back-link {
    color: #cbd5e1;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    padding: 5px 10px;
    border-radius: 999px;
    background: rgba(255,255,255,0.07);
    transition: background 0.15s ease, color 0.15s ease;
}
.chinchins-back-link:hover {
    background: rgba(233, 30, 99, 0.25);
    color: #fff;
}
.chinchins-balance-pill {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 190, 26, 0.45);
    border-radius: 999px;
    padding: 5px 14px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.chinchins-balance-val {
    color: #ffbe1a;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 14px;
}
</style>

<header class="chinchins-game-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
        <a href="{{ route('games.lobby') }}" class="chinchins-brand-wrap">
            <span class="chinchins-brand-pill">🎮 Chinchins Live</span>
        </a>
        <a href="{{ route('games.lobby') }}" class="chinchins-back-link">← All Games</a>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
        @if($isAdminTester)
            <div class="chinchins-balance-pill" style="border-color:rgba(16,185,129,0.65);background:rgba(16,185,129,0.16);cursor:default;">
                <span>🛡️</span>
                <span style="color:#34d399;font-size:12px;font-weight:800;">Admin Free Test Mode</span>
                <span id="header-live-balance" style="display:none;">999999.00</span>
            </div>
        @else
            <div class="chinchins-balance-pill" onclick="window.refreshLiveBalance && window.refreshLiveBalance()" title="Tap to refresh Chinchins App Balance">
                <span>💎</span>
                <span class="chinchins-balance-val" id="header-live-balance">{{ number_format($liveCoins, 2) }}</span>
                <span style="font-size:11px;color:#94a3b8;">{{ $currencyCode }}</span>
            </div>
        @endif
    </div>
</header>

<script>
(function () {
    window.updateHeaderBalance = function (val) {
        var el = document.getElementById('header-live-balance');
        var num = parseFloat(val);
        if (el && !isNaN(num)) {
            el.textContent = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    };

    window.refreshLiveBalance = function () {
        return fetch("{{ route('user.live-balance') }}", {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
            if (d && d.success && typeof d.balance !== 'undefined') {
                window.updateHeaderBalance(d.balance);
            }
            return d;
        })
        .catch(function () { return null; });
    };

    // Safe stubs so existing game JS never errors if balance is low — directs user to Chinchins App Wallet
    if (typeof window.openDepositModal !== 'function') {
        window.openDepositModal = function (msg) {
            if (window.ChinchinsGameBridge && typeof window.ChinchinsGameBridge.postMessage === 'function') {
                window.ChinchinsGameBridge.postMessage(JSON.stringify({ type: 'open_wallet', message: msg || 'Please recharge Diamonds in your Chinchins Live Wallet.' }));
            } else if (msg) {
                console.info('[Chinchins Wallet]', msg);
            }
        };
    }
    if (typeof window.openWithdrawModal !== 'function') {
        window.openWithdrawModal = function () {};
    }
})();
</script>
