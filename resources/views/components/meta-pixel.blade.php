@props([
    'landingPage',
    'activePixels',
    'eventsConfig' => [],
    'pageViewEventId' => '',
])

@php
    $uniquePixels = ($activePixels ?? collect())
        ->filter(fn ($p) => $p->isOperational() && !empty($p->pixel_id))
        ->unique('pixel_id')
        ->values();

    $hasActivePixels = $uniquePixels->isNotEmpty();
    $pageViewEnabled = ($eventsConfig['PageView']['is_enabled'] ?? true) && ($eventsConfig['PageView']['send_browser'] ?? true);
@endphp

@if($hasActivePixels)
<!-- Meta Pixel Code (Dynamic, Deduplicated, Multi-Pixel Safe) -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');

(function() {
    window.__chInitializedPixels = window.__chInitializedPixels || {};
    var pixels = @json($uniquePixels->map(fn ($p) => [
        'id' => (string) $p->pixel_id,
        'adv' => (bool) $p->enable_advanced_matching,
    ])->values());

    pixels.forEach(function(px) {
        if (px.id && !window.__chInitializedPixels[px.id]) {
            fbq('init', px.id);
            window.__chInitializedPixels[px.id] = true;
        }
    });

    @if($pageViewEnabled && $pageViewEventId)
        fbq('track', 'PageView', {
            content_name: @json($landingPage->title),
            content_category: 'App Landing Page'
        }, { eventID: @json($pageViewEventId) });
    @endif
})();
</script>
<noscript>
    @foreach($uniquePixels as $px)
        <img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ urlencode($px->pixel_id) }}&ev=PageView&noscript=1" alt="" />
    @endforeach
</noscript>
<!-- End Meta Pixel Code -->
@endif

<script>
window.ChinchinsTracker = (function() {
    var hasPixel = {{ $hasActivePixels ? 'true' : 'false' }};
    var eventsConfig = @json($eventsConfig);
    var trackEndpoint = @json(route('landing-page.track-event', ['slug' => $landingPage->slug]));
    var csrfToken = @json(csrf_token());

    function generateEventId(eventName) {
        var prefix = String(eventName || 'evt').toLowerCase().replace(/[^a-z0-9]/g, '') || 'evt';
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return prefix + '_' + window.crypto.randomUUID();
        }
        return prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
    }

    function fireBrowserPixel(eventName, params, eventId) {
        if (!hasPixel || typeof window.fbq !== 'function') return;
        var cfg = eventsConfig[eventName] || {};
        if (cfg.is_enabled === false || cfg.send_browser === false) return;

        var isCustom = (cfg.event_type === 'custom') || eventName === 'DownloadClick';
        var method = isCustom ? 'trackCustom' : 'track';
        window.fbq(method, eventName, params || {}, { eventID: eventId });
    }

    function sendToBackend(eventName, eventId, customData, useBeacon) {
        var cfg = eventsConfig[eventName] || {};
        if (cfg.is_enabled === false) return;

        var payload = {
            _token: csrfToken,
            event_name: eventName,
            event_id: eventId,
            event_source_url: window.location.href,
            custom_data: customData || {}
        };

        if (useBeacon && navigator.sendBeacon) {
            var fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('event_name', eventName);
            fd.append('event_id', eventId);
            fd.append('event_source_url', window.location.href);
            if (customData) {
                Object.keys(customData).forEach(function(k) {
                    fd.append('custom_data[' + k + ']', customData[k]);
                });
            }
            navigator.sendBeacon(trackEndpoint, fd);
            return;
        }

        fetch(trackEndpoint, {
            method: 'POST',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        }).catch(function() {});
    }

    function track(eventName, customData, options) {
        options = options || {};
        var cfg = eventsConfig[eventName] || {};
        if (cfg.is_enabled === false) return null;

        var eventId = options.eventId || generateEventId(eventName);
        var mergedData = Object.assign({}, cfg.custom_params || {}, customData || {});

        fireBrowserPixel(eventName, mergedData, eventId);
        if (!options.skipBackend) {
            sendToBackend(eventName, eventId, mergedData, Boolean(options.useBeacon));
        }
        return eventId;
    }

    return {
        generateEventId: generateEventId,
        fireBrowserPixel: fireBrowserPixel,
        track: track
    };
})();
</script>
