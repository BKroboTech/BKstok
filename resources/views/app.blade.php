<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#eaf2f8" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0c1929" media="(prefers-color-scheme: dark)">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="BKstok">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" sizes="180x180" href="/icons/bkstok-ios-180.png">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png?v=28">
<title>BKstok · Envanter</title>
@vite('resources/js/main.ts')
</head>
<body><div id="app" data-token="{{ csrf_token() }}" data-pending="{{ session('awaiting_tab') ? '1' : '0' }}" data-user="{{ session('awaiting_tab') ? '' : auth()->user()?->username }}" data-locked="{{ session('locked') ? '1' : '0' }}" data-change="{{ auth()->user()?->must_change ? '1' : '0' }}"></div></body>
</html>
