@php
    $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
{{--
    Shown by the service worker when a page is requested without network and
    no copy of it exists. Self-contained (no build assets), so it always works.
    It lists the content saved for offline from IndexedDB (see resources/js/lib/offline).
--}}
<html lang="{{ $locale }}" dir="{{ config('engine.locales.'.$locale.'.dir', 'ltr') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('ui.offline.title') }} · {{ $identity['name'] }}</title>
    <style>
        :root { color-scheme: light dark; --bg: #fff; --fg: #0f172a; --muted: #64748b; --border: #e2e8f0; --primary: hsl(207, 70%, 41%); }
        @media (prefers-color-scheme: dark) { :root { --bg: #0b1220; --fg: #e2e8f0; --muted: #94a3b8; --border: #1e293b; --primary: hsl(207, 70%, 55%); } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 1.5rem; background: var(--bg); color: var(--fg);
               font-family: ui-sans-serif, system-ui, 'Segoe UI', 'Noto Sans Arabic', sans-serif; line-height: 1.5; }
        main { width: 100%; max-width: 30rem; text-align: center; }
        svg { color: var(--muted); }
        h1 { font-size: 1.5rem; margin: 1rem 0 .5rem; }
        p { color: var(--muted); margin: 0 0 1.5rem; }
        button { font: inherit; font-weight: 600; color: #fff; background: var(--primary); border: 0; border-radius: .5rem; padding: .625rem 1.25rem; cursor: pointer; }
        button:focus-visible, a:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        section { margin-top: 2rem; text-align: start; }
        h2 { font-size: 1rem; margin: 0 0 .5rem; }
        ul { list-style: none; margin: 0; padding: 0; border: 1px solid var(--border); border-radius: .5rem; }
        li + li { border-top: 1px solid var(--border); }
        a { display: block; padding: .75rem 1rem; color: inherit; text-decoration: none; }
        a:hover { background: color-mix(in srgb, var(--primary) 8%, transparent); }
        small { display: block; color: var(--muted); }
        [hidden] { display: none; }
    </style>
</head>
<body>
<main>
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M2 2l20 20M8.5 16.5a5 5 0 0 1 7 0M2 8.82a15 15 0 0 1 4.17-2.65M10.66 5c4.01-.36 8.14.9 11.34 3.76M16.85 11.25a10 10 0 0 1 2.22 1.68M5 13a10 10 0 0 1 5.24-2.76M12 20h.01"/>
    </svg>
    <h1>{{ __('ui.offline.title') }}</h1>
    <p>{{ __('ui.offline.text') }}</p>
    <button type="button" onclick="location.reload()">{{ __('ui.offline.retry') }}</button>

    <section id="saved" hidden aria-labelledby="saved-title">
        <h2 id="saved-title">{{ __('ui.offline.saved') }}</h2>
        <ul id="saved-list"></ul>
    </section>
</main>
<script>
    // Back online: try the page again.
    window.addEventListener('online', function () { location.reload(); });

    // Content the user saved for offline (written by resources/js/lib/offline/db.ts).
    (function () {
        if (!('indexedDB' in window)) return;
        var open = indexedDB.open('engine-offline');
        open.onsuccess = function () {
            var db = open.result;
            if (!db.objectStoreNames.contains('downloads')) return;
            var request = db.transaction('downloads').objectStore('downloads').getAll();
            request.onsuccess = function () {
                var items = request.result || [];
                if (!items.length) return;
                var list = document.getElementById('saved-list');
                items.forEach(function (item) {
                    var li = document.createElement('li');
                    var a = document.createElement('a');
                    a.href = item.url;
                    a.textContent = item.title;
                    var kind = document.createElement('small');
                    kind.textContent = item.kindLabel || '';
                    a.appendChild(kind);
                    li.appendChild(a);
                    list.appendChild(li);
                });
                document.getElementById('saved').hidden = false;
            };
        };
    })();
</script>
</body>
</html>
