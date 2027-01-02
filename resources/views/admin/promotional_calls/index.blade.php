@extends('layouts.admin')

@section('title', 'Promotional Video Calling Management')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="mb-0 fw-bold">Promotional Video Calling Management</h4>
            <small class="text-muted">Smart Host Calling, Platform-Sponsored Free Trial Engine, Paid Transition &amp; Host-Side Snapshot Control</small>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCampaignModal">
            <i class="fa-solid fa-plus me-1"></i> Create Free Trial Campaign
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Dashboard Real-Time KPIs --}}
    <div class="row g-3 mb-4">
        @php
            $kpis = [
                ['label' => 'Online Users', 'val' => number_format($totalOnlineUsers), 'color' => 'primary'],
                ['label' => 'Available Users', 'val' => number_format($totalAvailableUsers), 'color' => 'success'],
                ['label' => 'Online Hosts', 'val' => number_format($onlineHosts), 'color' => 'info'],
                ['label' => 'Active Video Calls', 'val' => number_format($activeVideoCalls), 'color' => 'danger'],
                ['label' => 'Free Calls Today', 'val' => number_format($freeCallsToday), 'color' => 'warning'],
                ['label' => 'Paid Calls Today', 'val' => number_format($paidCallsToday), 'color' => 'success'],
                ['label' => 'New User Free Calls', 'val' => number_format($newUserFreeCalls), 'color' => 'primary'],
                ['label' => 'Total Promo Calls', 'val' => number_format($totalPromotionalCalls), 'color' => 'secondary'],
                ['label' => 'Total Paid Coins', 'val' => number_format($totalPaidCoins), 'color' => 'warning'],
                ['label' => 'Host Earnings', 'val' => number_format($totalHostEarnings), 'color' => 'info'],
                ['label' => 'Platform Promo Cost', 'val' => '$' . number_format($totalPlatformPromoCost, 2), 'color' => 'danger'],
            ];
        @endphp
        @foreach($kpis as $kpi)
            <div class="col-6 col-md-3 col-xl-2">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-2 px-3">
                        <div class="text-muted small">{{ $kpi['label'] }}</div>
                        <div class="fs-5 fw-bold text-{{ $kpi['color'] }}">{{ $kpi['val'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- 2. Global Promotional, Billing & Follow-up Settings --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent fw-bold">Global Engine &amp; Paid Billing Policy</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.promotional-calls.settings.update') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="free_trial_enabled" value="1" {{ $settings->free_trial_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Free Trial Active</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="host_calling_enabled" value="1" {{ $settings->host_calling_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Host Calling</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="random_calling_enabled" value="1" {{ $settings->random_calling_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Random Calling</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="direct_calling_enabled" value="1" {{ $settings->direct_calling_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Direct Calling</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="host_snapshot_enabled" value="1" {{ $settings->host_snapshot_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Host Snapshots</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_followup_chat_enabled" value="1" {{ $settings->auto_followup_chat_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold">Auto Post-Call Chat</label>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Default Trial (sec)</label>
                        <input type="number" name="default_trial_duration" class="form-control form-control-sm" value="{{ $settings->default_trial_duration }}" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Daily Free Call Limit</label>
                        <input type="number" name="daily_free_call_limit" class="form-control form-control-sm" value="{{ $settings->daily_free_call_limit }}" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Repeat Cooldown (min)</label>
                        <input type="number" name="repeat_call_cooldown_minutes" class="form-control form-control-sm" value="{{ $settings->repeat_call_cooldown_minutes }}" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Coins / Min Rate</label>
                        <input type="number" name="per_minute_coin_rate" class="form-control form-control-sm" value="{{ $settings->per_minute_coin_rate }}" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Billing Interval (sec)</label>
                        <input type="number" name="billing_interval_seconds" class="form-control form-control-sm" value="{{ $settings->billing_interval_seconds }}" min="10">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Min Wallet Balance</label>
                        <input type="number" name="minimum_wallet_balance" class="form-control form-control-sm" value="{{ $settings->minimum_wallet_balance }}" min="0">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Host Commission (%)</label>
                        <input type="number" name="host_commission_percent" class="form-control form-control-sm" value="{{ $settings->host_commission_percent }}" min="0" max="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Platform Commission (%)</label>
                        <input type="number" name="platform_commission_percent" class="form-control form-control-sm" value="{{ $settings->platform_commission_percent }}" min="0" max="100">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="recharge_continuation_enabled" value="1" {{ $settings->recharge_continuation_enabled ? 'checked' : '' }}>
                            <label class="form-check-label small">Recharge Continue</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="auto_matching_enabled" value="1" {{ ($settings->auto_matching_enabled ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label small">Auto Matching</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="recharge_popup_enabled" value="1" {{ ($settings->recharge_popup_enabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small">In-Call Recharge Popup</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="call_end_on_x" value="1" {{ ($settings->call_end_on_x ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small">End Call on X</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Grace Period (sec)</label>
                        <input type="number" name="recharge_grace_period_seconds" class="form-control form-control-sm" value="{{ $settings->recharge_grace_period_seconds ?? 45 }}" min="10">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">RTC Policy on Popup</label>
                        <select name="rtc_media_policy_on_popup" class="form-select form-select-sm">
                            @foreach(['keep_alive' => 'Keep Alive', 'pause_media' => 'Pause Media', 'disconnect' => 'Disconnect'] as $val => $lbl)
                                <option value="{{ $val }}" {{ ($settings->rtc_media_policy_on_popup ?? 'keep_alive') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="carousel_enabled" value="1" {{ ($settings->carousel_enabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small">Host Carousel</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="carousel_auto_slide" value="1" {{ ($settings->carousel_auto_slide ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small">Auto Slide</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Slide Duration (ms)</label>
                        <input type="number" name="carousel_slide_duration_ms" class="form-control form-control-sm" value="{{ $settings->carousel_slide_duration_ms ?? 3500 }}" min="1200">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Carousel Anim</label>
                        <select name="carousel_animation_type" class="form-select form-select-sm">
                            @foreach(['fade', 'slide', 'scale'] as $anim)
                                <option value="{{ $anim }}" {{ ($settings->carousel_animation_type ?? 'fade') === $anim ? 'selected' : '' }}>{{ ucfirst($anim) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Max Carousel Hosts</label>
                        <input type="number" name="carousel_max_hosts" class="form-control form-control-sm" value="{{ $settings->carousel_max_hosts ?? 10 }}" min="1" max="30">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Snapshot Retain (d)</label>
                        <input type="number" name="snapshot_retention_days" class="form-control form-control-sm" value="{{ $settings->snapshot_retention_days ?? 30 }}" min="1">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small mb-1">Automatic Post-Call Follow-up Message</label>
                        <input type="text" name="followup_message_template" class="form-control form-control-sm" value="{{ $settings->followup_message_template }}">
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-success btn-sm px-4">Save Policy Settings</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 3. Free Trial Campaigns Management --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent fw-bold">Promotional Free Trial Campaigns (Priority Order)</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Priority</th>
                        <th>Campaign Name</th>
                        <th>Type / Mode</th>
                        <th>Durations (sec)</th>
                        <th>User / Host Eligibility</th>
                        <th>Limits</th>
                        <th>Host Comp.</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $c)
                        <tr>
                            <td><span class="badge bg-dark">{{ $c->priority }}</span></td>
                            <td class="fw-semibold">{{ $c->name }}</td>
                            <td>
                                <span class="badge bg-info text-dark">{{ $c->campaign_type }}</span>
                                <span class="badge bg-secondary">{{ $c->duration_mode }}</span>
                            </td>
                            <td>
                                <strong>{{ $c->default_trial_duration }}s</strong>
                                @if(!empty($c->trial_duration_options))
                                    <div class="small text-muted">Options: {{ implode('s, ', $c->trial_duration_options) }}s</div>
                                @endif
                            </td>
                            <td class="small">
                                User: <strong>{{ $c->user_eligibility }}</strong><br>
                                Host: <strong>{{ $c->host_eligibility }}</strong>
                            </td>
                            <td class="small">
                                Daily: {{ $c->daily_limit }} / Max: {{ $c->max_total_trials }} ({{ $c->reset_policy }})
                            </td>
                            <td class="small">
                                @if($c->host_compensation_enabled)
                                    <span class="text-success fw-semibold">{{ $c->host_compensation_coins }} ({{ $c->host_compensation_policy }})</span>
                                @else
                                    <span class="text-muted">Disabled</span>
                                @endif
                            </td>
                            <td>{{ $c->usages_count }}</td>
                            <td>
                                <span class="badge bg-{{ $c->status === 'active' ? 'success' : ($c->status === 'paused' ? 'warning text-dark' : 'secondary') }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.promotional-calls.campaigns.toggle', $c) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-outline-warning btn-sm py-0 px-2">{{ $c->status === 'active' ? 'Pause' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.promotional-calls.campaigns.delete', $c) }}" class="d-inline" onsubmit="return confirm('Delete this campaign?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm py-0 px-2">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-3">No promotional campaigns created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Host Calling & Host-Side Snapshot Management --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent fw-bold">Host Calling &amp; Snapshot Controls (Host Own Camera Only)</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Host</th>
                        <th>Host Calling</th>
                        <th>Random / Direct</th>
                        <th>Promo / Comp</th>
                        <th>Snapshot</th>
                        <th>Mode / Freq / Interval</th>
                        <th class="text-end">Save</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hosts as $h)
                        @php $hs = $hostSettings->get($h->id); @endphp
                        <tr>
                            <form method="POST" action="{{ route('admin.promotional-calls.hosts.update', $h->id) }}">
                                @csrf
                                <td class="small fw-semibold">#{{ $h->id }} {{ $h->name }}</td>
                                <td>
                                    <input type="checkbox" name="host_calling_enabled" value="1" {{ ($hs->host_calling_enabled ?? true) ? 'checked' : '' }}>
                                </td>
                                <td class="small">
                                    <label class="me-2"><input type="checkbox" name="random_calling_enabled" value="1" {{ ($hs->random_calling_enabled ?? true) ? 'checked' : '' }}> Rand</label>
                                    <label><input type="checkbox" name="direct_calling_enabled" value="1" {{ ($hs->direct_calling_enabled ?? true) ? 'checked' : '' }}> Dir</label>
                                </td>
                                <td class="small">
                                    <label class="me-2"><input type="checkbox" name="promotional_eligible" value="1" {{ ($hs->promotional_eligible ?? true) ? 'checked' : '' }}> Promo</label>
                                    <label><input type="checkbox" name="promotional_compensation_eligible" value="1" {{ ($hs->promotional_compensation_eligible ?? true) ? 'checked' : '' }}> Comp</label>
                                </td>
                                <td>
                                    <input type="checkbox" name="enabled" value="1" {{ ($hs->enabled ?? false) ? 'checked' : '' }}>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <select name="capture_mode" class="form-select form-select-sm" style="width: 105px;">
                                            @foreach(['manual', 'auto', 'event_based'] as $mode)
                                                <option value="{{ $mode }}" {{ ($hs->capture_mode ?? 'manual') === $mode ? 'selected' : '' }}>{{ $mode }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="frequency_limit" class="form-control form-control-sm" style="width: 60px;" value="{{ $hs->frequency_limit ?? 3 }}" min="1" title="Max Snapshots / Call">
                                        <input type="number" name="interval_seconds" class="form-control form-control-sm" style="width: 65px;" value="{{ $hs->interval_seconds ?? 20 }}" min="5" title="Interval Sec">
                                    </div>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-primary btn-sm py-0 px-2">Save</button>
                                </td>
                            </form>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No hosts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4.5. Background Host Promotional Carousel Management --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent fw-bold d-flex justify-content-between align-items-center">
            <span>Background Host Promotional Carousel (Displayed Behind In-Call Recharge Popup)</span>
            <small class="text-muted">Strictly promotional UI — never replaces active Call Host</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.promotional-calls.carousel.store') }}" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label small mb-1">Select Host</label>
                    <select name="host_id" class="form-select form-select-sm" required>
                        @foreach($hosts as $h)
                            <option value="{{ $h->id }}">#{{ $h->id }} {{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Promotional Message</label>
                    <input type="text" name="promotional_message" class="form-control form-control-sm" value="Recharge & call me now!">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Priority</label>
                    <input type="number" name="display_priority" class="form-control form-control-sm" value="50" min="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Add to Carousel</button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Priority</th>
                            <th>Host</th>
                            <th>Promotional Message</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($carouselItems ?? [] as $ci)
                            <tr>
                                <td><span class="badge bg-dark">{{ $ci->display_priority }}</span></td>
                                <td class="fw-semibold">#{{ $ci->host_id }} {{ $ci->host->name ?? 'Host' }}</td>
                                <td>{{ $ci->promotional_message }}</td>
                                <td><span class="badge bg-{{ $ci->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($ci->status) }}</span></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.promotional-calls.carousel.delete', $ci) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm py-0 px-2">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-2">No pinned carousel hosts (auto-uses active online hosts).</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 5. Immutable Promotional Cost Audit & Recent Host Snapshots --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-bold">Immutable Promotional Call Cost Audit</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Session</th>
                                <th>Campaign</th>
                                <th>Host &rarr; User</th>
                                <th>Trial Sec</th>
                                <th>Host Comp</th>
                                <th>Platform Cost</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentCosts as $rc)
                                <tr>
                                    <td>#{{ $rc->call_session_id }}</td>
                                    <td>{{ $rc->campaign->name ?? '-' }}</td>
                                    <td>{{ $rc->host->name ?? ('#' . $rc->host_id) }} &rarr; {{ $rc->user->name ?? ('#' . $rc->user_id) }}</td>
                                    <td>{{ $rc->promotional_duration }}s</td>
                                    <td>{{ $rc->host_compensation }}</td>
                                    <td>${{ number_format($rc->platform_cost, 2) }}</td>
                                    <td>{{ $rc->created_at }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">No promotional call costs recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-bold">Recent Host-Side Snapshots (Delivered to Chat)</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Preview</th>
                                <th>Host &rarr; User</th>
                                <th>Call</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSnapshots as $sn)
                                <tr>
                                    <td>
                                        <a href="{{ $sn->media_url }}" target="_blank">
                                            <img src="{{ $sn->media_url }}" alt="snap" style="width:36px;height:36px;object-fit:cover;border-radius:6px;">
                                        </a>
                                    </td>
                                    <td>{{ $sn->host->name ?? ('#' . $sn->host_id) }} &rarr; {{ $sn->user->name ?? ('#' . $sn->user_id) }}</td>
                                    <td>#{{ $sn->call_session_id }}</td>
                                    <td><span class="badge bg-success">{{ $sn->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No host snapshots uploaded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Create Campaign Modal --}}
<div class="modal fade" id="createCampaignModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.promotional-calls.campaigns.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create Promotional Free Trial Campaign</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">Campaign Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. Weekend 7-30s Free Trial">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Campaign Type</label>
                        <select name="campaign_type" class="form-select form-select-sm">
                            <option value="campaign">Campaign-Based</option>
                            <option value="fixed">Fixed Duration</option>
                            <option value="random">Random Duration</option>
                            <option value="new_user">New User Promo</option>
                            <option value="returning_user">Returning User Promo</option>
                            <option value="host_specific">Host-Specific</option>
                            <option value="user_specific">User-Specific</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Duration Mode</label>
                        <select name="duration_mode" class="form-select form-select-sm">
                            <option value="fixed">Fixed</option>
                            <option value="random">Random from Options</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Default Trial (sec)</label>
                        <input type="number" name="default_trial_duration" class="form-control form-control-sm" value="10" min="1" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Trial Duration Options (CSV seconds)</label>
                        <input type="text" name="trial_duration_options_csv" class="form-control form-control-sm" value="7,10,20,25,30" placeholder="7,10,20,25,30">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Daily Limit</label>
                        <input type="number" name="daily_limit" class="form-control form-control-sm" value="3" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Max Trials</label>
                        <input type="number" name="max_total_trials" class="form-control form-control-sm" value="10" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">User Eligibility</label>
                        <select name="user_eligibility" class="form-select form-select-sm">
                            <option value="all">All Users (incl. Zero Balance)</option>
                            <option value="new_user">New Users Only</option>
                            <option value="existing_user">Existing Users Only</option>
                            <option value="zero_balance_only">Zero-Balance Users Only</option>
                            <option value="specific_users">Specific User IDs</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Host Eligibility</label>
                        <select name="host_eligibility" class="form-select form-select-sm">
                            <option value="all">All Eligible Hosts</option>
                            <option value="verified_hosts">Verified Hosts Only</option>
                            <option value="specific_hosts">Specific Host IDs</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Reset Policy</label>
                        <select name="reset_policy" class="form-select form-select-sm">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="lifetime">Lifetime</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Host Compensation Policy</label>
                        <select name="host_compensation_policy" class="form-select form-select-sm">
                            <option value="none">None (0 Coins)</option>
                            <option value="fixed_per_call">Fixed Coins / Call</option>
                            <option value="per_second">Coins / Second</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Comp. Coins</label>
                        <input type="number" name="host_compensation_coins" class="form-control form-control-sm" value="0" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Platform Cost ($)</label>
                        <input type="number" step="0.01" name="platform_cost_per_call" class="form-control form-control-sm" value="0.00" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Priority</label>
                        <input type="number" name="priority" class="form-control form-control-sm" value="50" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="active">Active</option>
                            <option value="paused">Paused</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Starts At (Optional)</label>
                        <input type="datetime-local" name="starts_at" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Ends At (Optional)</label>
                        <input type="datetime-local" name="ends_at" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="host_compensation_enabled" value="1">
                            <label class="form-check-label small">Enable Host Compensation for this Promotional Campaign</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Campaign</button>
            </div>
        </form>
    </div>
</div>
@endsection
