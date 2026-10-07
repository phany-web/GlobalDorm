<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('Logo/GlobalLogo.png') }}" type="image/png">
    <title>GSCDorm - Student Housing Management</title>

    {{-- Apply the saved theme + language before first paint (no flash). --}}
    <script>
        (function () {
            try {
                var mode = localStorage.getItem('dormpay_theme') || 'system';
                var dark = mode === 'dark' ||
                    (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) document.documentElement.classList.add('dark');

                var locale = localStorage.getItem('dormpay_locale');
                if (locale) document.documentElement.setAttribute('lang', locale);
            } catch (e) { /* ignore */ }
        })();
    </script>

    {{-- Noto Sans Khmer so Khmer renders consistently on every machine. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app"></div>
</body>
</html>
