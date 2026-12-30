@php
    $registerErrors = $errors->getBag('register');
    $showRegister = $registerErrors->any();
    $loginError = session('ban_message') ?? $errors->first('email') ?: $errors->first('password');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3c3e37">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('t_external.home.meta_description') }}">
    <title>{{ __('t_external.login.page_title') }}</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/img/brand/app-icon.png">
    @vite(['resources/css/outgame.css'])
</head>
<body>
<main class="hero">
    <a class="brand" href="{{ route('login') }}">
        <img src="/img/brand/emblem.png" alt="" width="48" height="48">
        <span>{{ config('app.name') }}</span>
    </a>
    <div class="intro">
        <h1>{{ __('t_external.home.title') }}</h1>
        <p>{{ __('t_external.home.description') }}</p>
    </div>

    <section class="access" data-view="{{ $showRegister ? 'register' : 'login' }}">
        <div class="tabs" role="tablist">
            <button type="button" role="tab" id="loginBtn" aria-controls="login" aria-selected="{{ $showRegister ? 'false' : 'true' }}">{{ __('t_external.login.btn') }}</button>
            <button type="button" role="tab" id="registerBtn" aria-controls="register" aria-selected="{{ $showRegister ? 'true' : 'false' }}">{{ __('t_external.register.btn') }}</button>
        </div>

        <form id="login" role="tabpanel" aria-labelledby="loginBtn" method="post" action="{{ route('login') }}" @if ($showRegister) hidden @endif>
            @csrf
            @if ($loginError)
                <p class="error" role="alert">{{ $loginError }}</p>
            @endif
            <label for="usernameLogin">{{ __('t_external.login.email_label') }}</label>
            <input type="email" id="usernameLogin" name="email" value="{{ $showRegister ? '' : old('email') }}" autocomplete="username" required>
            <label for="passwordLogin">{{ __('t_external.login.password_label') }}</label>
            <input type="password" id="passwordLogin" name="password" maxlength="128" autocomplete="current-password" required>
            <button type="submit" id="loginSubmit">{{ __('t_external.login.submit') }}</button>
        </form>

        <form id="register" role="tabpanel" aria-labelledby="registerBtn" method="post" action="{{ route('register') }}" @if (!$showRegister) hidden @endif>
            @csrf
            @foreach ($registerErrors->all() as $message)
                <p class="error" role="alert">{{ $message }}</p>
            @endforeach
            <label for="email">{{ __('t_external.register.email_label') }}</label>
            <input type="email" id="email" name="email" value="{{ $showRegister ? old('email') : '' }}" autocomplete="email" required>
            <label for="password">{{ __('t_external.register.password_label') }}</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="128" autocomplete="new-password" aria-describedby="passwordHint" required>
            <small id="passwordHint">{{ __('t_external.register.password_hint') }}</small>
            <button type="submit" id="regSubmit">{{ __('t_external.register.submit') }}</button>
            <small>{!! __('t_external.register.terms_html', ['terms' => route('terms.ajax'), 'privacy' => route('privacypolicy.ajax')]) !!}</small>
        </form>
    </section>
</main>

<section class="features">
    @foreach (['bases' => 'facilities-normal', 'arsenal' => 'shipyard', 'fleet' => 'fleet3'] as $feature => $image)
        <article>
            <img src="/img/brand/home-{{ $image }}.jpg" alt="" width="760" height="400" loading="lazy">
            <h2>{{ __('t_external.home.' . $feature . '_title') }}</h2>
            <p>{{ __('t_external.home.' . $feature . '_text') }}</p>
        </article>
    @endforeach
</section>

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
    const access = document.querySelector('.access');
    const tabs = access.querySelectorAll('[role=tab]');
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        tabs.forEach((other) => {
            const active = other === tab;
            other.setAttribute('aria-selected', active);
            document.getElementById(other.getAttribute('aria-controls')).hidden = !active;
        });
    }));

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
</body>
</html>
