@props([
    'logoSrc' => asset('img/hd_logo.png'),
    'sessionKey' => 'himatif_splash_seen_v1',
    'forcePlay' => false,
    'mobileOnly' => false,
    'replayOnReload' => true,
])

@push('styles')
    <link rel="preload" as="image" href="{{ $logoSrc }}">
    <style>
        html.himatif-splash-active #himatif-splash {
            display: flex !important;
            position: fixed;
            inset: 0;
            z-index: 99999;
            background-color: #013049;
        }
    </style>
    <script>
        (function () {
            try {
                var force = {{ $forcePlay ? 'true' : 'false' }} || window.location.search.indexOf('splash=1') !== -1;
                var mobileOnly = {{ $mobileOnly ? 'true' : 'false' }};
                var replayOnReload = {{ $replayOnReload ? 'true' : 'false' }};
                var isPwa = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
                var isMobile = window.innerWidth < 1024;
                if (mobileOnly && !force && !isMobile && !isPwa) return;

                var navEntries = window.performance && window.performance.getEntriesByType
                    ? window.performance.getEntriesByType('navigation')
                    : [];
                var isReload = navEntries.length > 0 && navEntries[0].type === 'reload';
                var seen = sessionStorage.getItem(@js($sessionKey)) === '1';
                var sameOriginRef = document.referrer && document.referrer.indexOf(window.location.origin) === 0;

                if (force || (replayOnReload && isReload) || (!seen && (isPwa || !sameOriginRef || mobileOnly))) {
                    document.documentElement.classList.add('himatif-splash-active');
                }
            } catch (e) {}
        })();
    </script>
@endpush

<div id="himatif-splash"
    data-logo-src="{{ $logoSrc }}"
    data-session-key="{{ $sessionKey }}"
    data-force-play="{{ $forcePlay ? '1' : '0' }}"
    data-mobile-only="{{ $mobileOnly ? '1' : '0' }}"
    data-replay-on-reload="{{ $replayOnReload ? '1' : '0' }}"
    class="himatif-splash"
    role="presentation"
    aria-hidden="true"
    hidden>
    <canvas data-splash-canvas class="himatif-splash-canvas"></canvas>

    <button type="button" data-splash-skip class="himatif-splash-skip" aria-label="Lewati animasi pembuka">
        Lewati
    </button>
</div>
