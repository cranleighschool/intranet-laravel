{{-- Google Analytics 4, only when GOOGLE_ANALYTICS_ID is set. Google signals and ad personalisation are off. --}}
@if ($measurementId = config('services.google_analytics.measurement_id'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($measurementId) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @js($measurementId), { allow_google_signals: false, allow_ad_personalization_signals: false });
    </script>
@endif
