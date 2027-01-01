<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'MensaSpa') · {{ $spaName ?? 'MensaSpa' }}</title>
<link rel="icon" href="/favicon.ico">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#072D59">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/spa.css') }}?v={{ filemtime(public_path('css/spa.css')) }}">
@stack('head')
</head>
<body class="@yield('bodyclass')">
@yield('body')
<div id="toasts" aria-live="polite"></div>
@auth<script>window.IDLE_MIN={{ (int) setting('idle_lock_minutes', 15) }};</script>@endauth
<script src="/js/core.js"></script>
@stack('scripts')
</body>
</html>
