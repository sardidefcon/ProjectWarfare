@php
    $registerErrors = $errors->getBag('register');
    $showRegister = $registerErrors->any() || request()->routeIs('register');
    $loginError = session('ban_message') ?? $errors->first('email') ?: $errors->first('password');
@endphp
@extends('outgame.layout')

@section('title', __('t_external.login.page_title'))

@section('hero')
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
            @if (session('status'))
                <p class="notice" role="status">{{ session('status') }}</p>
            @endif
            <label for="usernameLogin">{{ __('t_external.login.email_label') }}</label>
            <input type="email" id="usernameLogin" name="email" value="{{ $showRegister ? '' : old('email') }}" autocomplete="username" required>
            <label for="passwordLogin">{{ __('t_external.login.password_label') }}</label>
            <input type="password" id="passwordLogin" name="password" maxlength="128" autocomplete="current-password" required>
            <button type="submit" id="loginSubmit">{{ __('t_external.login.submit') }}</button>
            <a class="aside" href="{{ route('password.request') }}">{{ __('t_external.forgot.link') }}</a>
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
@endsection

@section('below')
<section class="features">
    @foreach (['bases' => 'facilities-normal', 'arsenal' => 'shipyard', 'fleet' => 'fleet3'] as $feature => $image)
        <article>
            <img src="/img/brand/home-{{ $image }}.jpg" alt="" width="760" height="400" loading="lazy">
            <h2>{{ __('t_external.home.' . $feature . '_title') }}</h2>
            <p>{{ __('t_external.home.' . $feature . '_text') }}</p>
        </article>
    @endforeach
</section>
@endsection

@section('script')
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
</script>
@endsection
