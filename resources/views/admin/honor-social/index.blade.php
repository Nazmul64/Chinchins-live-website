@extends('layouts.admin')

@section('title', 'User Honor & Social Management')

@section('content')
<div class="container-fluid py-3">
    <div id="ajaxToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px;"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">🏆 User Honor & Social Management (Real-Time AJAX)</h4>
            <div class="text-muted small">Configure Gift Earnings Split, Close Friends & Relationships, Charm Levels, Achievements, Host Withdrawals & Refund Reversals — every change syncs live to Flutter without reload.</div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">TOTAL HOST DIAMONDS</div>
                <div class="fs-4 fw-bold text-primary">💎 {{ number_format($stats['total_host_diamonds']) }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">PENDING HOST WITHDRAWALS</div>
                <div class="fs-4 fw-bold text-warning">{{ $stats['pending_withdrawals'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">ACTIVE RELATIONSHIPS</div>
                <div class="fs-4 fw-bold text-danger">💖 {{ $stats['active_relationships'] }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">ACTIVE ACHIEVEMENTS</div>
                <div class="fs-4 fw-bold text-success">🏅 {{ $stats['total_achievements'] }}</div>
            </div>
        </div>
    </div>

    @php $isCardBgsTab = request()->query('tab') === 'card-bgs'; @endphp
    <!-- Tabs -->
    <ul class="nav nav-pills mb-3 gap-2" role="tablist">
        <li class="nav-item"><button class="nav-link {{ !$isCardBgsTab ? 'active' : '' }} rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-economy">💰 Wallet, Gift Split & Close Friends</button></li>
        <li class="nav-item"><button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-charm">✨ Charm Levels</button></li>
        <li class="nav-item"><button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-achievements">🏅 Achievements</button></li>
        <li class="nav-item"><button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-withdrawals">💸 Host Withdrawals</button></li>
        <li class="nav-item"><button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-refunds">↩️ Gift Ledger & Refunds</button></li>
        <li class="nav-item"><button class="nav-link {{ $isCardBgsTab ? 'active' : '' }} rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-card-bgs">🎨 Profile Card Backgrounds & Icons ({{ count($cardBackgrounds) }})</button></li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: Financial Split + Close Friends Config -->
        <div class="tab-pane fade {{ !$isCardBgsTab ? 'show active' : '' }}" id="tab-economy">
            <form id="honorSettingsForm" class="card border-0 shadow-sm rounded-4 p-4">
                @csrf
                <h6 class="fw-bold mb-3 text-primary">1. Gift-to-Host Earnings Split & Withdrawal Limits</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Host Gift Share (%)</label>
                        <input type="number" step="0.1" name="host_gift_share_percent" value="{{ $settings['host_gift_share_percent'] ?? 70 }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Platform Commission (%)</label>
                        <input type="number" step="0.1" name="platform_gift_share_percent" value="{{ $settings['platform_gift_share_percent'] ?? 30 }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Coin → Diamond Rate</label>
                        <input type="number" step="0.01" name="coin_to_diamond_rate" value="{{ $settings['coin_to_diamond_rate'] ?? 1 }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Min Withdrawal (💎)</label>
                        <input type="number" name="min_host_withdrawal_diamonds" value="{{ $settings['min_host_withdrawal_diamonds'] ?? 1000 }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Max Withdrawal (💎)</label>
                        <input type="number" name="max_host_withdrawal_diamonds" value="{{ $settings['max_host_withdrawal_diamonds'] ?? 500000 }}" class="form-control">
                    </div>
                </div>

                <h6 class="fw-bold mb-3 text-danger">2. Close Friends Invitation Cost & Separate Reward Configuration</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Max Slots</label>
                        <input type="number" name="close_friends_max_slots" value="{{ $settings['close_friends_max_slots'] ?? 3 }}" class="form-control" min="1" max="10">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Invitation Coin Cost</label>
                        <input type="number" name="close_friends_invite_cost" value="{{ $settings['close_friends_invite_cost'] ?? 0 }}" class="form-control" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Expire Hours</label>
                        <input type="number" name="close_friends_invite_expire_hours" value="{{ $settings['close_friends_invite_expire_hours'] ?? 48 }}" class="form-control" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Daily Invite Limit</label>
                        <input type="number" name="close_friends_daily_limit" value="{{ $settings['close_friends_daily_limit'] ?? 10 }}" class="form-control" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Reward Enabled?</label>
                        <select name="close_friends_reward_enabled" class="form-select">
                            <option value="0" {{ ($settings['close_friends_reward_enabled'] ?? '0') == '0' ? 'selected' : '' }}>Disabled</option>
                            <option value="1" {{ ($settings['close_friends_reward_enabled'] ?? '0') == '1' ? 'selected' : '' }}>Enabled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Reward Recipient</label>
                        <select name="close_friends_reward_recipient" class="form-select">
                            <option value="receiver" {{ ($settings['close_friends_reward_recipient'] ?? 'receiver') == 'receiver' ? 'selected' : '' }}>Receiver Only</option>
                            <option value="sender" {{ ($settings['close_friends_reward_recipient'] ?? '') == 'sender' ? 'selected' : '' }}>Sender Only</option>
                            <option value="both" {{ ($settings['close_friends_reward_recipient'] ?? '') == 'both' ? 'selected' : '' }}>Both</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sender Reward (Coins)</label>
                        <input type="number" name="close_friends_sender_reward" value="{{ $settings['close_friends_sender_reward'] ?? 0 }}" class="form-control" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Receiver Reward (Coins)</label>
                        <input type="number" name="close_friends_receiver_reward" value="{{ $settings['close_friends_receiver_reward'] ?? 0 }}" class="form-control" min="0">
                    </div>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">💾 Save All Configuration (AJAX Live Sync)</button>
                    <a href="{{ route('admin.relationship-goals.index') }}" class="btn btn-outline-danger rounded-pill px-4 ms-2 fw-semibold">💖 Manage Couple / Bestie / Soulmate Costs</a>
                </div>
            </form>
        </div>

        <!-- TAB 2: Charm Levels -->
        <div class="tab-pane fade" id="tab-charm">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <form id="charmLevelForm" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-2"><input type="number" name="level" class="form-control" placeholder="Level #" required></div>
                    <div class="col-md-3"><input type="text" name="title" class="form-control" placeholder="Title (e.g. Charm LV11)" required></div>
                    <div class="col-md-3"><input type="number" name="required_coins" class="form-control" placeholder="Required Points" required></div>
                    <div class="col-md-2"><input type="text" name="badge_icon" class="form-control" value="💎" placeholder="Icon"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">+ Add Level</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Level</th><th>Title</th><th>Required Points</th><th>Icon</th></tr></thead>
                        <tbody>
                            @foreach($charmLevels as $cl)
                                <tr>
                                    <td class="fw-bold">LV{{ $cl->level }}</td>
                                    <td>{{ $cl->title }}</td>
                                    <td class="fw-semibold text-primary">{{ number_format($cl->required_coins) }}</td>
                                    <td>{{ $cl->badge_icon }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: Achievements -->
        <div class="tab-pane fade" id="tab-achievements">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <form id="achievementForm" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Achievement Name" required></div>
                    <div class="col-md-3">
                        <select name="requirement_type" class="form-select">
                            <option value="gifts_received_count">Gifts Received Count</option>
                            <option value="gifts_sent_count">Gifts Sent Count</option>
                            <option value="close_friends_count">Close Friends Count</option>
                            <option value="charm_level">Charm Level</option>
                        </select>
                    </div>
                    <div class="col-md-2"><input type="number" name="requirement_value" class="form-control" placeholder="Target" min="1" required></div>
                    <div class="col-md-2"><input type="number" name="reward_amount" class="form-control" placeholder="Reward Coins" value="0"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">+ Add</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Icon</th><th>Name</th><th>Requirement</th><th>Reward</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($achievements as $ach)
                                <tr>
                                    <td class="fs-5">{{ $ach->icon }}</td>
                                    <td><div class="fw-bold">{{ $ach->name }}</div><div class="small text-muted">{{ $ach->description }}</div></td>
                                    <td><code>{{ $ach->requirement_type }}</code> ≥ {{ number_format($ach->requirement_value) }}</td>
                                    <td>{{ number_format($ach->reward_amount) }}</td>
                                    <td><span class="badge bg-{{ $ach->is_active ? 'success' : 'secondary' }}">{{ $ach->is_active ? 'Active' : 'Disabled' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: Host Withdrawals -->
        <div class="tab-pane fade" id="tab-withdrawals">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Ref</th><th>Host</th><th>Diamonds</th><th>Method & Account</th><th>Status</th><th>Action (AJAX)</th></tr></thead>
                        <tbody>
                            @forelse($withdrawals as $w)
                                <tr id="wd-row-{{ $w->id }}">
                                    <td class="fw-semibold">{{ $w->reference_code }}</td>
                                    <td>{{ $w->user_name ?? 'User #'.$w->user_id }}</td>
                                    <td class="fw-bold text-primary">💎 {{ number_format($w->rcoins_amount) }}</td>
                                    <td>{{ $w->payment_method }} — {{ $w->account_number }}</td>
                                    <td><span class="badge bg-info wd-status">{{ strtoupper($w->status) }}</span></td>
                                    <td>
                                        @if(in_array($w->status, ['pending', 'approved']))
                                            <button class="btn btn-sm btn-success rounded-pill" onclick="processWd({{ $w->id }}, 'complete')">Complete</button>
                                            <button class="btn btn-sm btn-danger rounded-pill" onclick="processWd({{ $w->id }}, 'reject')">Reject</button>
                                        @else
                                            <span class="text-muted small">Done</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No host withdrawal requests yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 5: Gift Transactions & Refund Reversal -->
        <div class="tab-pane fade" id="tab-refunds">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>#ID</th><th>Sender → Receiver</th><th>Gift</th><th>Coins</th><th>Status</th><th>Refund Reversal (AJAX)</th></tr></thead>
                        <tbody>
                            @forelse($recentGifts as $gt)
                                <tr id="gt-row-{{ $gt->id }}">
                                    <td>#{{ $gt->id }}</td>
                                    <td>{{ $gt->sender_name ?? '#'.$gt->sender_id }} → <strong>{{ $gt->receiver_name ?? '#'.$gt->receiver_id }}</strong></td>
                                    <td>{{ $gt->gift_name ?? 'Gift #'.$gt->gift_id }} ×{{ $gt->quantity }}</td>
                                    <td class="fw-bold">💎 {{ number_format($gt->total_coins) }}</td>
                                    <td><span class="badge bg-{{ $gt->status === 'refunded' ? 'danger' : 'success' }} gt-status">{{ strtoupper($gt->status ?? 'completed') }}</span></td>
                                    <td>
                                        @if(($gt->status ?? 'completed') !== 'refunded')
                                            <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="refundGiftTx({{ $gt->id }})">↩️ Refund & Reverse</button>
                                        @else
                                            <span class="text-muted small">Reversed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No gift transactions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 6: 6 Host Profile Card Backgrounds & Icons (Charm Level, Top Fans, Gifts Received, Gallery — 100% AJAX) -->
        <div class="tab-pane fade {{ $isCardBgsTab ? 'show active' : '' }}" id="tab-card-bgs">
            <div class="row g-3">
                @foreach($cardBackgrounds as $bg)
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-bold text-dark">{{ $bg->label }}</div>
                                    <div class="small text-muted">Key: <code>{{ $bg->card_key }}</code> • Recommended: {{ $bg->recommended_size ?? '1000×360 px' }}</div>
                                </div>
                                <span class="badge bg-{{ $bg->image_url ? 'success' : 'secondary' }}" id="bg-badge-{{ $bg->card_key }}">{{ $bg->image_url ? 'Active' : 'Default' }}</span>
                            </div>

                            <div class="rounded-3 overflow-hidden mb-3 d-flex align-items-center justify-content-center" style="height:120px;background:#161224;border:1px dashed rgba(255,255,255,0.18);">
                                <img id="bg-preview-{{ $bg->card_key }}" src="{{ $bg->image_url ?? '' }}" class="{{ $bg->image_url ? '' : 'd-none' }}" style="width:100%;height:100%;object-fit:{{ str_ends_with($bg->card_key, '_icon') ? 'contain' : 'cover' }};">
                                <span id="bg-empty-{{ $bg->card_key }}" class="text-white-50 small {{ $bg->image_url ? 'd-none' : '' }}">No custom image/video uploaded yet</span>
                            </div>

                            <div class="d-flex gap-2">
                                <input type="file" id="bg-file-{{ $bg->card_key }}" class="d-none" accept="image/*,video/mp4,video/webm,.svga,.json" onchange="uploadCardBg('{{ $bg->card_key }}', this)">
                                <button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill fw-semibold" onclick="document.getElementById('bg-file-{{ $bg->card_key }}').click()">
                                    📤 Upload / Edit Image or Video
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold" onclick="deleteCardBg('{{ $bg->card_key }}')">
                                    🗑️ Delete
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
function showToast(msg, ok = true) {
    const el = document.getElementById('ajaxToast');
    el.className = `alert alert-${ok ? 'success' : 'danger'} rounded-3 shadow-sm position-fixed`;
    el.textContent = msg;
    el.classList.remove('d-none');
    setTimeout(() => el.classList.add('d-none'), 3500);
}

async function ajaxPostForm(formEl, url) {
    const fd = new FormData(formEl);
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    });
    const data = await res.json();
    showToast(data.message || (res.ok ? 'Saved!' : 'Error'), res.ok && data.status !== false);
}

document.getElementById('honorSettingsForm').addEventListener('submit', e => {
    e.preventDefault();
    ajaxPostForm(e.target, '{{ route("admin.honor-social.settings") }}');
});
document.getElementById('charmLevelForm').addEventListener('submit', async e => {
    e.preventDefault();
    await ajaxPostForm(e.target, '{{ route("admin.honor-social.charm-level") }}');
    e.target.reset();
});
document.getElementById('achievementForm').addEventListener('submit', async e => {
    e.preventDefault();
    await ajaxPostForm(e.target, '{{ route("admin.honor-social.achievement") }}');
    e.target.reset();
});

async function processWd(id, action) {
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('action', action);
    const res = await fetch(`/admin/honor-social/withdrawals/${id}`, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    });
    const data = await res.json();
    showToast(data.message || 'Updated', res.ok && data.status);
    if (res.ok && data.status) {
        const row = document.getElementById('wd-row-' + id);
        if (row) row.querySelector('.wd-status').textContent = (data.new_status || action).toUpperCase();
    }
}

async function refundGiftTx(id) {
    if (!confirm('Refund this gift and reverse Host Diamonds + Charm Level?')) return;
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    const res = await fetch(`/admin/honor-social/gifts/${id}/refund`, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    });
    const data = await res.json();
    showToast(data.message || 'Refunded', res.ok && data.status);
    if (res.ok && data.status) {
        const row = document.getElementById('gt-row-' + id);
        if (row) row.querySelector('.gt-status').textContent = 'REFUNDED';
    }
}

async function uploadCardBg(cardKey, inputEl) {
    if (!inputEl.files || !inputEl.files[0]) return;
    const fd = new FormData();
    fd.append('_token', '{{ csrf_token() }}');
    fd.append('card_key', cardKey);
    fd.append('image', inputEl.files[0]);
    const res = await fetch('{{ route("admin.host-profile-backgrounds.upload") }}', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    });
    const data = await res.json();
    showToast(data.message || 'Uploaded!', res.ok && data.status);
    if (res.ok && data.status && data.image_url) {
        const img = document.getElementById('bg-preview-' + cardKey);
        const empty = document.getElementById('bg-empty-' + cardKey);
        const badge = document.getElementById('bg-badge-' + cardKey);
        if (img) { img.src = data.image_url + '?t=' + Date.now(); img.classList.remove('d-none'); }
        if (empty) empty.classList.add('d-none');
        if (badge) { badge.className = 'badge bg-success'; badge.textContent = 'Active'; }
    }
    inputEl.value = '';
}

async function deleteCardBg(cardKey) {
    if (!confirm('Remove this card background image?')) return;
    const res = await fetch(`/admin/host-profile-backgrounds/${cardKey}`, {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });
    const data = await res.json();
    showToast(data.message || 'Removed!', res.ok && data.status);
    if (res.ok && data.status) {
        const img = document.getElementById('bg-preview-' + cardKey);
        const empty = document.getElementById('bg-empty-' + cardKey);
        const badge = document.getElementById('bg-badge-' + cardKey);
        if (img) { img.src = ''; img.classList.add('d-none'); }
        if (empty) empty.classList.remove('d-none');
        if (badge) { badge.className = 'badge bg-secondary'; badge.textContent = 'Default'; }
    }
}
</script>
@endsection
