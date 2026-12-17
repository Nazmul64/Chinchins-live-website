@php
    $footerBrand = 'ChinChins Live';
    try { $footerBrand = \App\Models\AppSetting::get('app_name', 'ChinChins Live') ?: 'ChinChins Live'; } catch (\Throwable $e) {}
@endphp
<footer class="app-footer">
    <div>
        &copy; {{ date('Y') }} <strong>{{ $footerBrand }}</strong>. All Rights Reserved.
    </div>
    <div>
        Crafted with <i class="fa-solid fa-heart" style="color: #ef4444; font-size: 0.75rem;"></i> for modern web performance &bull; v1.0.0
    </div>
</footer>
