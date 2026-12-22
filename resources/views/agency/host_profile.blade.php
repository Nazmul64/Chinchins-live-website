@extends('layouts.agency')
@section('title', 'Host Profile')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('agency.hosts') }}" class="btn btn-light border rounded-circle" style="width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">{{ $user?->display_name ?? 'Host Profile' }}</h4>
            <small class="text-muted">Account ID: {{ $user?->account_id ?? $host->user_id }}</small>
        </div>
    </div>
    <form method="POST" action="{{ route('agency.hosts.toggle-block', $host->id) }}">
        @csrf
        <button class="btn btn-sm {{ $host->status === 'active' ? 'btn-outline-danger' : 'btn-success' }} rounded-pill px-3">
            {{ $host->status === 'active' ? 'Suspend / Block Host' : 'Unblock Host' }}
        </button>
    </form>
</div>

<!-- Top 4 Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Host Coins</div>
            <div class="fs-4 fw-bold text-warning">{{ number_format((int) ($user?->received_coins ?? 0)) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Total Gifts</div>
            <div class="fs-4 fw-bold text-primary">{{ number_format($totalGifts) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Followers</div>
            <div class="fs-4 fw-bold text-success">{{ number_format($followers) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="ag-card p-3">
            <div class="text-muted small">Live Status</div>
            <div class="fs-5 fw-bold {{ $isLive ? 'text-danger' : 'text-muted' }}">{{ $isLive ? 'LIVE NOW' : 'Offline' }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Basic & Account Info -->
    <div class="col-lg-5">
        <div class="ag-card p-4 mb-4">
            <div class="text-center mb-3">
                <img src="{{ $user?->avatar_url ?? 'https://ui-avatars.com/api/?name=Host' }}" class="rounded-circle object-fit-cover border border-3 border-primary-subtle mb-2" style="width:92px;height:92px;">
                <h5 class="fw-bold mb-0">{{ $user?->display_name ?? 'Unknown' }}</h5>
                <div class="text-muted small">{{ $user?->email ?? 'No email' }}</div>
            </div>
            <hr>
            <h6 class="fw-bold mb-3">Basic Information</h6>
            <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Gender</span><span class="fw-semibold">{{ ucfirst($user?->gender ?? 'N/A') }}</span></div>
            <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Country</span><span class="fw-semibold">{{ $user?->country ?? 'Global' }}</span></div>
            <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Phone</span><span class="fw-semibold">{{ $user?->phone ?? 'N/A' }}</span></div>
            <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Joined Agency</span><span class="fw-semibold">{{ $host->joined_at?->format('d M Y') ?? $host->created_at?->format('d M Y') }}</span></div>
        </div>

        <div class="ag-card p-4">
            <h6 class="fw-bold mb-3">Account Status</h6>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Online</span>
                <span class="badge {{ $user?->is_online ? 'bg-success' : 'bg-secondary' }}">{{ $user?->is_online ? 'Online' : 'Offline' }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Busy (In 1-to-1 Call)</span>
                <span class="badge {{ ($user?->is_busy ?? false) ? 'bg-warning text-dark' : 'bg-light text-muted' }}">{{ ($user?->is_busy ?? false) ? 'Busy' : 'Available' }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Live Streaming</span>
                <span class="badge {{ $isLive ? 'bg-danger' : 'bg-light text-muted' }}">{{ $isLive ? 'Live' : 'No' }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Blocked</span>
                <span class="badge {{ $host->status !== 'active' ? 'bg-danger' : 'bg-success' }}">{{ $host->status !== 'active' ? 'Blocked' : 'Active' }}</span>
            </div>
        </div>
    </div>

    <!-- Identity Proof, Gallery & Video Proof -->
    <div class="col-lg-7">
        <div class="ag-card p-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-id-card me-2 text-primary"></i>Identity Proof (KYC)</h6>
            @if($user?->kycVerification)
                <div class="small text-muted mb-2">Document Type: <strong class="text-dark">{{ $user->kycVerification->document_type ?? 'ID Card' }}</strong></div>
                <div class="row g-3">
                    @if($user->kycVerification->front_image_url)
                        <div class="col-6">
                            <a href="{{ $user->kycVerification->front_image_url }}" target="_blank">
                                <img src="{{ $user->kycVerification->front_image_url }}" class="img-fluid rounded-3 border" style="max-height:180px;object-fit:cover;width:100%;">
                            </a>
                        </div>
                    @endif
                    @if($user->kycVerification->back_image_url)
                        <div class="col-6">
                            <a href="{{ $user->kycVerification->back_image_url }}" target="_blank">
                                <img src="{{ $user->kycVerification->back_image_url }}" class="img-fluid rounded-3 border" style="max-height:180px;object-fit:cover;width:100%;">
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <div class="text-muted small py-3 text-center bg-light rounded-3">No identity proof uploaded by this host yet.</div>
            @endif
        </div>

        <div class="ag-card p-4">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-photo-film me-2 text-primary"></i>Host Gallery &amp; Verification Video</h6>
            @php
                $gallery = is_array($user?->gallery_image_urls ?? null) ? $user->gallery_image_urls : [];
            @endphp
            @if(count($gallery) > 0)
                <div class="row g-2 mb-3">
                    @foreach($gallery as $imgUrl)
                        <div class="col-4">
                            <a href="{{ $imgUrl }}" target="_blank">
                                <img src="{{ $imgUrl }}" class="img-fluid rounded-3 border" style="height:110px;width:100%;object-fit:cover;">
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-muted small py-3 text-center bg-light rounded-3 mb-3">No gallery images uploaded yet.</div>
            @endif

            @if(!empty($user?->profile_video_url))
                <video controls class="w-100 rounded-3 border" style="max-height:280px;background:#000;">
                    <source src="{{ $user->profile_video_url }}" type="video/mp4">
                </video>
            @else
                <div class="text-muted small py-3 text-center bg-light rounded-3">No profile verification video uploaded yet.</div>
            @endif
        </div>
    </div>
</div>
@endsection
