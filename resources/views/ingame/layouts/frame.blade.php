@php
    /** @var OGame\Services\PlayerService $currentPlayer */
    $jsonFlags = JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#3c3e37">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/img/brand/app-icon.png">
    <link rel="preload" href="/fonts/brand/saira-condensed-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
    @yield('head')
    @vite('resources/css/stratcom.css')
</head>
<body id="{{ $body_id ?: 'ingamepage' }}" class="@yield('body_class')">
<div id="sc-app" data-tab="{{ $tab }}">
    <header id="sc-top" class="sc"></header>
    <nav id="sc-bases" class="sc" aria-label="{{ __('t_interface.ui.your_bases') }}"></nav>
    <main id="sc-view" tabindex="-1">@yield('screen')</main>
    <section id="sc-ops" class="sc" aria-label="{{ __('t_interface.ui.operations') }}"></section>
    <aside id="sc-quests" class="sc" aria-label="{{ __('t_story.ui.log') }}" hidden></aside>
    <nav id="sc-dock" class="sc" aria-label="{{ __('t_interface.ui.main') }}"></nav>
    <div id="sc-scrim"></div>
    <aside id="sc-sheet" class="sc" hidden></aside>
    <div id="sc-talk" class="sc" hidden></div>
    <div id="sc-toast" class="sc" role="status"></div>
</div>
<script type="application/json" id="sc-state">{!! json_encode($state, $jsonFlags) !!}</script>
<script type="application/json" id="sc-interface">{!! json_encode($interface, $jsonFlags) !!}</script>
@yield('scripts')
<script type="module" src="{{ Vite::asset('resources/js/stratcom/main.js') }}"></script>
</body>
</html>
