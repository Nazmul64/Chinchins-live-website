<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $seoTitle = $landingPage->meta_title ?: ($landingPage->heading . ' | ' . $landingPage->app_name);
        $seoDesc  = $landingPage->meta_description ?: ($landingPage->subheading ?: 'Join Chinchins Live for HD live video streaming, 1-on-1 video calls, live chat, and party rooms.');
        $ogImage  = $landingPage->banner_image ? asset($landingPage->banner_image) : ($landingPage->logo ? asset($landingPage->logo) : '');
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $landingPage->public_url }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 & FontAwesome 6 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @stack('styles')

    {{-- Dynamic Meta Pixel & CAPI Client Bridge --}}
    <x-meta-pixel
        :landing-page="$landingPage"
        :active-pixels="$activePixels"
        :events-config="$eventsConfig"
        :page-view-event-id="$pageViewEventId"
    />
</head>
<body>
    @yield('content')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
