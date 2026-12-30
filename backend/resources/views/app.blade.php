<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="GSCDorm keeps a student dormitory in one place: rooms and beds, monthly invoices, payments, maintenance, announcements and every document the office hands out.">
    <link rel="icon" type="image/png" sizes="64x64" href="/Logo/gsc-mark-64.png">
    <link rel="apple-touch-icon" href="/Logo/gsc-touch-icon.png">
    <title>GSCDorm — Student Housing &amp; Dormitory Management</title>

    {{-- Apply the saved theme before first paint (no flash). --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            try {
                var s = localStorage.getItem('dormpay_theme') || localStorage.getItem('dormpay_fe_theme') || 'system';
                var d = s === 'dark' || (s === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                var e = document.documentElement;
                e.classList.toggle('dark', d);
                e.style.colorScheme = d ? 'dark' : 'light';
            } catch (e) { /* ignore */ }
        })();
    </script>

    {{--
        Where the dashboard lives, before any script needs it.

        The admin pages are mounted under a random segment instead of /dashboard
        (config/app.php, "The dashboard's address"); the router and every link
        read it from here, so a deploy can move the whole dashboard without
        rebuilding the assets. Sent as JSON so a quote in ADMIN_PATH cannot
        break out of the string.
    --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        window.__GSCDORM__ = { adminPath: @json(config('app.admin_path')) };
    </script>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Khmer:wght@400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-slate-800 antialiased dark:bg-canvas-dark dark:text-slate-100 min-h-dvh">
    <div id="app"></div>
</body>
</html>
