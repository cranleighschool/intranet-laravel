{{--
    The maintenance page. Admin → System renders it once when it takes the intranet down, with its message, and
    it's then served without booting the app. So it's self-contained: inline styles rather than the built CSS
    (which an update may replace while the site is down), and only plain asset links.
--}}
@php($maintenanceMessage = config('intranet.maintenance_message') ?: 'The intranet is being updated and will be back in a few minutes.')
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Back soon | Cranleigh Intranet</title>
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://use.typekit.net/vhe0aoa.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: #f8fafc; color: #334155;
               font-family: 'proxima-nova', ui-sans-serif, system-ui, sans-serif; }
        header { background: #fff; box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1); display: flex; justify-content: center; padding: 2rem 1rem; }
        header img { height: 7rem; }
        main { flex: 1; display: flex; align-items: flex-start; justify-content: center; padding: 2rem 1rem; }
        .card { background: #fff; border-radius: .5rem; box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1); max-width: 40rem; width: 100%;
                padding: 3rem 1.5rem; text-align: center; }
        .eyebrow { margin: 0; color: #C09C83; font-size: .875rem; font-weight: 600; letter-spacing: .25em; text-transform: uppercase; }
        h1 { margin: 1rem 0 0; color: #021E42; font-family: 'anth', 'proxima-nova', ui-serif, Georgia, serif; font-weight: 400;
             font-size: clamp(2.25rem, 7vw, 3.5rem); line-height: 1.1; }
        .rule { width: 4rem; height: .25rem; border-radius: 9999px; background: #B0AA7E; margin: 1.5rem auto; }
        .message { max-width: 32rem; margin: 0 auto; font-size: 1.125rem; line-height: 1.6; white-space: pre-line; }
        .note { margin: 2rem 0 0; color: #64748b; font-size: .875rem; }
        footer { background: #1e293b; color: #cbd5e1; padding: 1.5rem 1rem; text-align: center; font-size: .875rem; }
        footer a { color: #C09C83; }
    </style>
</head>
<body>
    <header>
        <img src="{{ asset('images/CranleighSchoolLogo.png') }}" alt="Cranleigh School">
    </header>

    <main>
        <div class="card">
            <p class="eyebrow">Down for maintenance</p>
            <h1>We'll be back soon</h1>
            <div class="rule"></div>
            <p class="message">{{ $maintenanceMessage }}</p>
            @if (! empty($retryAfter))
                <p class="note">This page checks again every minute, so there's no need to refresh it.</p>
            @endif
        </div>
    </main>

    <footer>
        If you're worried about online abuse, report it to <a href="https://www.ceop.police.uk/safety-centre">CEOP</a>,
        or use the School's <a href="https://raiseaconcern.cranleigh.org">Raise a Concern</a> feature.
    </footer>
</body>
</html>
