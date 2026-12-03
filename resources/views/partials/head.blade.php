{{-- Bagian <head> bersama: meta HP, PWA (manifest, ikon), font & aset --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#12212c">
<meta name="color-scheme" content="light">
<meta name="description" content="FeedFormulation — formulasi ransum ternak presisi dengan Linear Programming dan Trial & Error.">
<title>{{ isset($title) ? $title.' · ' : '' }}FeedFormulation</title>

<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="icon" href="{{ asset('icons/favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('icons/icon-192.png') }}" sizes="192x192" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="FeedForm">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="application-name" content="FeedFormulation">

@vite(['resources/css/app.css', 'resources/js/app.js'])
