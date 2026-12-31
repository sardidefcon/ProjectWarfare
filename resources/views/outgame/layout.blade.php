<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3c3e37">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('t_external.home.meta_description') }}">
    <title>@yield('title')</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/img/brand/app-icon.png">
    @vite(['resources/css/outgame.css'])
</head>
<body>
<main class="hero">
    <header>
        <a class="brand" href="{{ route('login') }}">
            <img src="/img/brand/emblem.png" alt="" width="48" height="48">
            <span>{{ config('app.name') }}</span>
        </a>
        @if (config('app.discord_url'))
            <a class="discord" href="{{ config('app.discord_url') }}" target="_blank" rel="noopener" aria-label="{{ __('t_external.discord') }}">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 12a1 1 0 1 0 2 0a1 1 0 0 0 -2 0" /> <path d="M14 12a1 1 0 1 0 2 0a1 1 0 0 0 -2 0" /> <path d="M15.5 17c0 1 1.5 3 2 3c1.5 0 2.833 -1.667 3.5 -3c.667 -1.667 .5 -5.833 -1.5 -11.5c-1.457 -1.015 -3 -1.34 -4.5 -1.5l-.972 1.923a11.913 11.913 0 0 0 -4.053 0l-.975 -1.923c-1.5 .16 -3.043 .485 -4.5 1.5c-2 5.667 -2.167 9.833 -1.5 11.5c.667 1.333 2 3 3.5 3c.5 0 2 -2 2 -3" /> <path d="M7 16.5c3.5 1 6.5 1 10 0" /></svg>
                <span>Discord</span>
            </a>
        @endif
    </header>
@yield('hero')
</main>

@yield('below')

<footer>
    <nav>
        <a data-dialog href="{{ route('legal.ajax') }}">{{ __('t_external.footer.legal') }}</a>
        <a data-dialog href="{{ route('privacypolicy.ajax') }}">{{ __('t_external.footer.privacy_policy') }}</a>
        <a data-dialog href="{{ route('terms.ajax') }}">{{ __('t_external.footer.terms') }}</a>
        <a data-dialog href="{{ route('contact.ajax') }}">{{ __('t_external.footer.contact') }}</a>
        <a data-dialog href="{{ route('rules.ajax') }}">{{ __('t_external.footer.rules') }}</a>
    </nav>
    <nav aria-label="{{ __('t_interface.menu.sections.language') }}">
        @foreach (config('app.languages') as $language => $label)
            <a href="{{ route('language.switch', ['lang' => $language]) }}" lang="{{ $language }}" @if (app()->getLocale() === $language) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <p>{{ __('t_external.footer.copyright') }} {{ \OGame\Facades\GitInfoUtil::getAppVersion() }}</p>
</footer>

<dialog id="infoDialog" aria-labelledby="infoTitle">
    <h2 id="infoTitle"></h2>
    <div id="infoBody"></div>
    <form method="dialog"><button type="submit">{{ __('t_external.home.close') }}</button></form>
</dialog>

<script>
    const dialog = document.getElementById('infoDialog');
    document.querySelectorAll('[data-dialog]').forEach((link) => link.addEventListener('click', async (event) => {
        event.preventDefault();
        document.getElementById('infoTitle').textContent = link.textContent;
        const body = document.getElementById('infoBody');
        body.textContent = '';
        dialog.showModal();
        try {
            const response = await fetch(link.href);
            if (!response.ok) {
                throw new Error(response.status);
            }
            body.innerHTML = await response.text();
        } catch {
            body.textContent = @json(__('t_external.home.load_error'));
        }
    }));
</script>
@yield('script')
</body>
</html>
