@extends('layouts.admin')

@section('title', 'App Colors & Live Preview Studio')

@section('content')
<div class="container-fluid py-3">
    <div id="colorStudioToast" class="alert alert-success d-none rounded-3 shadow-sm position-fixed" style="top:20px;right:20px;z-index:9999;min-width:300px;"></div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">🎨 App Colors &amp; Live Preview Studio (Real-Time AJAX)</h4>
            <div class="text-muted small">Customize every color of your Flutter App (Background, Cards, Buttons, Navigation Bar, Text &amp; Gold Highlights) — preview live right here and push to the app without reload!</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="resetColorsBtn" class="btn btn-outline-danger rounded-pill px-4 fw-semibold" onclick="resetAppColors()">
                ♻️ Reset to Default Colors
            </button>
            <button type="button" id="saveColorsBtn" class="btn btn-success rounded-pill px-4 fw-bold" onclick="saveAppColors()">
                ⚡ Save &amp; Push Live (AJAX)
            </button>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left: Color Controls + Quick Presets -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">⚡ Quick Theme Presets</h6>
                    <span id="customStatusBadge" class="badge rounded-pill {{ $colors['is_custom_active'] ? 'bg-success' : 'bg-secondary' }}">
                        {{ $colors['is_custom_active'] ? 'Custom Theme Active' : 'Default Theme Active' }}
                    </span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" onclick="applyPreset('default')">🌙 Chinchins Default</button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="applyPreset('royal_blue')">💎 Royal Ocean Blue</button>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-semibold" onclick="applyPreset('luxury_gold')">👑 Luxury Black &amp; Gold</button>
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" onclick="applyPreset('emerald')">🌿 Emerald Neon</button>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="applyPreset('crimson')">🔥 Crimson Velvet</button>
                </div>
            </div>

            <form id="appColorsForm" class="card border-0 shadow-sm rounded-4 p-4">
                @csrf
                <h6 class="fw-bold mb-3">🎛️ Fine-Tune Every App Color</h6>
                @php
                    $fields = [
                        ['key' => 'primary_color',        'label' => 'Primary Accent Color',      'desc' => 'Active indicators, icons & highlights'],
                        ['key' => 'secondary_color',      'label' => 'Secondary Accent Color',    'desc' => 'Gradient accents & badges'],
                        ['key' => 'background_color',     'label' => 'App Main Background',       'desc' => 'Main screen scaffold background'],
                        ['key' => 'surface_color',        'label' => 'Cards & Box Surface',       'desc' => 'Profile cards, modals & containers'],
                        ['key' => 'button_start_color',   'label' => 'Button Gradient Start',     'desc' => 'Left color of Video Call & CTA buttons'],
                        ['key' => 'button_end_color',     'label' => 'Button Gradient End',       'desc' => 'Right color of Video Call & CTA buttons'],
                        ['key' => 'button_text_color',    'label' => 'Button Text Color',         'desc' => 'Text inside main action buttons'],
                        ['key' => 'nav_bar_bg_color',     'label' => 'Bottom Nav Bar Background', 'desc' => 'Bottom navigation bar strip'],
                        ['key' => 'nav_bar_active_color', 'label' => 'Bottom Nav Active & (+) Btn','desc' => 'Active tab icon & center + button'],
                        ['key' => 'text_primary_color',   'label' => 'Primary Text Color',        'desc' => 'Headings & user names'],
                        ['key' => 'text_secondary_color', 'label' => 'Secondary Text Color',      'desc' => 'Subtitles & muted labels'],
                        ['key' => 'accent_gold_color',    'label' => 'Gold / VIP / Coins Accent', 'desc' => 'SVIP badges, Gems & Rewards'],
                    ];
                @endphp

                <div class="row g-3">
                    @foreach($fields as $f)
                        <div class="col-md-6">
                            <div class="border rounded-3 p-2.5 d-flex align-items-center justify-content-between gap-2 bg-light">
                                <div>
                                    <div class="fw-semibold small">{{ $f['label'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $f['desc'] }}</div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <input type="color"
                                           id="picker_{{ $f['key'] }}"
                                           name="{{ $f['key'] }}"
                                           value="{{ $colors[$f['key']] }}"
                                           class="form-control form-control-color p-0 border-0"
                                           style="width: 36px; height: 32px; cursor: pointer;"
                                           oninput="syncHexFromPicker('{{ $f['key'] }}', this.value)">
                                    <input type="text"
                                           id="hex_{{ $f['key'] }}"
                                           value="{{ $colors[$f['key']] }}"
                                           maxlength="7"
                                           class="form-control form-control-sm text-uppercase fw-bold"
                                           style="width: 78px; font-size: 11px;"
                                           oninput="syncPickerFromHex('{{ $f['key'] }}', this.value)">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Right: Live Interactive Mobile App Preview -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 80px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">📱 Live Mobile App Preview</h6>
                    <span class="badge bg-info bg-opacity-10 text-primary rounded-pill">Instant Preview</span>
                </div>

                <!-- Phone Frame -->
                <div class="mx-auto shadow-lg" style="width: 310px; border-radius: 34px; border: 8px solid #1e293b; overflow: hidden; background: {{ $colors['background_color'] }};" id="pvPhone">
                    <!-- Top Header -->
                    <div class="px-3 pt-3 pb-2 d-flex justify-content-between align-items-center" id="pvHeader">
                        <div class="d-flex gap-3 fw-bold" style="font-size: 13px;">
                            <span id="pvTabActive" style="color: {{ $colors['text_primary_color'] }}; border-bottom: 2px solid {{ $colors['primary_color'] }}; padding-bottom: 2px;">Hot</span>
                            <span class="pv-text-sec" style="color: {{ $colors['text_secondary_color'] }};">Live</span>
                            <span class="pv-text-sec" style="color: {{ $colors['text_secondary_color'] }};">Party</span>
                        </div>
                        <span class="badge rounded-pill" id="pvGoldBadge" style="background: rgba(255,213,79,0.18); color: {{ $colors['accent_gold_color'] }}; font-size: 10px;">👑 SVIP1 • 💎 5K</span>
                    </div>

                    <!-- Sample Home Grid Cards -->
                    <div class="px-3 py-2">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <div class="rounded-4 p-2 pv-surface" style="background: {{ $colors['surface_color'] }}; height: 112px; position: relative;">
                                    <span class="badge bg-success rounded-pill" style="font-size: 9px;">● Online</span>
                                    <div style="position:absolute; bottom:8px; left:8px; right:8px;">
                                        <div class="fw-bold pv-text-pri" style="font-size: 12px; color: {{ $colors['text_primary_color'] }};">Nazmul</div>
                                        <div class="pv-text-sec" style="font-size: 10px; color: {{ $colors['text_secondary_color'] }};">🇧🇩 Bangladesh</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="rounded-4 p-2 pv-surface" style="background: {{ $colors['surface_color'] }}; height: 112px; position: relative;">
                                    <span class="badge bg-danger rounded-pill" style="font-size: 9px;">● LIVE</span>
                                    <div style="position:absolute; bottom:8px; left:8px; right:8px;">
                                        <div class="fw-bold pv-text-pri" style="font-size: 12px; color: {{ $colors['text_primary_color'] }};">Ruma</div>
                                        <div class="pv-text-sec" style="font-size: 10px; color: {{ $colors['text_secondary_color'] }};">🇧🇩 Bangladesh</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Profile / Wallet Card Preview -->
                        <div class="rounded-4 p-3 mb-3 pv-surface" style="background: {{ $colors['surface_color'] }};">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold pv-text-pri" style="font-size: 12px; color: {{ $colors['text_primary_color'] }};">My Gems</span>
                                <span class="fw-bold pv-gold" style="font-size: 14px; color: {{ $colors['accent_gold_color'] }};">💎 571,420</span>
                            </div>
                            <div class="pv-text-sec mb-2" style="font-size: 10.5px; color: {{ $colors['text_secondary_color'] }};">Spend Less, Get More Gems! VIP Perks</div>
                            <!-- Main Gradient CTA Button -->
                            <div id="pvMainBtn" class="rounded-pill text-center py-2 fw-bold" style="background: linear-gradient(90deg, {{ $colors['button_start_color'] }}, {{ $colors['button_end_color'] }}); color: {{ $colors['button_text_color'] }}; font-size: 12px;">
                                📞 Video Call! • 💎 100/min
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Navigation Bar -->
                    <div id="pvNavBar" class="px-3 py-2 d-flex justify-content-between align-items-center" style="background: {{ $colors['nav_bar_bg_color'] }}; border-top: 1px solid rgba(255,255,255,0.08);">
                        <div class="text-center" id="pvNavActive" style="color: {{ $colors['nav_bar_active_color'] }}; font-size: 10px; font-weight: 700;">🏠<br>Home</div>
                        <div class="text-center pv-text-sec" style="color: {{ $colors['text_secondary_color'] }}; font-size: 10px;">🎮<br>Games</div>
                        <div id="pvPlusBtn" class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white" style="width: 36px; height: 36px; background: {{ $colors['nav_bar_active_color'] }}; font-size: 18px;">+</div>
                        <div class="text-center pv-text-sec" style="color: {{ $colors['text_secondary_color'] }}; font-size: 10px;">💬<br>Inbox</div>
                        <div class="text-center pv-text-sec" style="color: {{ $colors['text_secondary_color'] }}; font-size: 10px;">👤<br>Profile</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const DEFAULT_COLORS = @json($defaults);
const PRESETS = {
    default: DEFAULT_COLORS,
    royal_blue: {
        primary_color: '#38BDF8', secondary_color: '#6366F1', background_color: '#091124',
        surface_color: '#13203D', button_start_color: '#2563EB', button_end_color: '#06B6D4',
        button_text_color: '#FFFFFF', nav_bar_bg_color: '#0B152C', nav_bar_active_color: '#38BDF8',
        text_primary_color: '#F8FAFC', text_secondary_color: '#94A3B8', accent_gold_color: '#FACC15'
    },
    luxury_gold: {
        primary_color: '#F59E0B', secondary_color: '#D97706', background_color: '#0D0B08',
        surface_color: '#1C1710', button_start_color: '#D97706', button_end_color: '#FACC15',
        button_text_color: '#111111', nav_bar_bg_color: '#14110B', nav_bar_active_color: '#F59E0B',
        text_primary_color: '#FFFBEB', text_secondary_color: '#B8A88A', accent_gold_color: '#FFD54F'
    },
    emerald: {
        primary_color: '#10B981', secondary_color: '#14B8A6', background_color: '#071713',
        surface_color: '#102A23', button_start_color: '#059669', button_end_color: '#14B8A6',
        button_text_color: '#FFFFFF', nav_bar_bg_color: '#091D18', nav_bar_active_color: '#10B981',
        text_primary_color: '#ECFDF5', text_secondary_color: '#86B6A7', accent_gold_color: '#FDE047'
    },
    crimson: {
        primary_color: '#F43F5E', secondary_color: '#BE123C', background_color: '#16090F',
        surface_color: '#27111B', button_start_color: '#BE123C', button_end_color: '#F43F5E',
        button_text_color: '#FFFFFF', nav_bar_bg_color: '#1B0B13', nav_bar_active_color: '#F43F5E',
        text_primary_color: '#FFF1F2', text_secondary_color: '#C998A6', accent_gold_color: '#FBBF24'
    }
};

function showColorToast(msg, ok = true) {
    const t = document.getElementById('colorStudioToast');
    t.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger') + ' rounded-3 shadow-sm position-fixed';
    t.textContent = msg;
    t.classList.remove('d-none');
    setTimeout(() => t.classList.add('d-none'), 3500);
}

function getVal(key) {
    return document.getElementById('picker_' + key)?.value || DEFAULT_COLORS[key];
}

function updateLivePreview() {
    document.getElementById('pvPhone').style.background = getVal('background_color');
    document.querySelectorAll('.pv-surface').forEach(el => el.style.background = getVal('surface_color'));
    document.querySelectorAll('.pv-text-pri').forEach(el => el.style.color = getVal('text_primary_color'));
    document.querySelectorAll('.pv-text-sec').forEach(el => el.style.color = getVal('text_secondary_color'));
    document.querySelectorAll('.pv-gold').forEach(el => el.style.color = getVal('accent_gold_color'));

    const tabAct = document.getElementById('pvTabActive');
    tabAct.style.color = getVal('text_primary_color');
    tabAct.style.borderBottomColor = getVal('primary_color');

    document.getElementById('pvGoldBadge').style.color = getVal('accent_gold_color');

    const btn = document.getElementById('pvMainBtn');
    btn.style.background = `linear-gradient(90deg, ${getVal('button_start_color')}, ${getVal('button_end_color')})`;
    btn.style.color = getVal('button_text_color');

    document.getElementById('pvNavBar').style.background = getVal('nav_bar_bg_color');
    document.getElementById('pvNavActive').style.color = getVal('nav_bar_active_color');
    document.getElementById('pvPlusBtn').style.background = getVal('nav_bar_active_color');
}

function syncHexFromPicker(key, val) {
    document.getElementById('hex_' + key).value = val.toUpperCase();
    updateLivePreview();
}

function syncPickerFromHex(key, val) {
    const clean = val.trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(clean)) {
        document.getElementById('picker_' + key).value = clean;
        updateLivePreview();
    }
}

function applyPreset(name) {
    const p = PRESETS[name] || DEFAULT_COLORS;
    Object.keys(p).forEach(k => {
        if (k === 'is_custom_active') return;
        const pk = document.getElementById('picker_' + k);
        const hx = document.getElementById('hex_' + k);
        if (pk && hx) {
            pk.value = p[k];
            hx.value = p[k].toUpperCase();
        }
    });
    updateLivePreview();
}

async function saveAppColors() {
    const btn = document.getElementById('saveColorsBtn');
    btn.disabled = true;
    btn.textContent = 'Syncing Live...';
    try {
        const res = await fetch('{{ route("admin.app-theme-colors.save") }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(document.getElementById('appColorsForm')),
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Save failed');
        const b = document.getElementById('customStatusBadge');
        b.className = 'badge rounded-pill bg-success';
        b.textContent = 'Custom Theme Active';
        showColorToast(data.message);
    } catch (err) {
        showColorToast(err.message || 'Error saving colors', false);
    } finally {
        btn.disabled = false;
        btn.textContent = '⚡ Save & Push Live (AJAX)';
    }
}

async function resetAppColors() {
    if (!confirm('Reset all app colors back to the original default theme?')) return;
    try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        const res = await fetch('{{ route("admin.app-theme-colors.reset") }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.status) throw new Error(data.message || 'Reset failed');
        applyPreset('default');
        const b = document.getElementById('customStatusBadge');
        b.className = 'badge rounded-pill bg-secondary';
        b.textContent = 'Default Theme Active';
        showColorToast(data.message);
    } catch (err) {
        showColorToast(err.message || 'Error resetting colors', false);
    }
}
</script>
@endpush
