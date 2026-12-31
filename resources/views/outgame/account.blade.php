@extends('outgame.layout')

@section('title', __("t_external.{$form}.title") . ' - ' . config('app.name'))

{{-- Forms of the account outside the game: ask for a new password, choose it, or confirm the email address. --}}
@section('hero')
    <section class="access alone">
        <h1>{{ __("t_external.{$form}.title") }}</h1>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') === 'verification-link-sent' ? __('t_external.confirm.sent') : session('status') }}</p>
        @endif
        @foreach ($errors->all() as $message)
            <p class="error" role="alert">{{ $message }}</p>
        @endforeach

        @if ($form === 'forgot')
            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <p>{{ __('t_external.forgot.text') }}</p>
                <label for="email">{{ __('t_external.login.email_label') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
                <button type="submit">{{ __('t_external.forgot.submit') }}</button>
                <a class="aside" href="{{ route('login') }}">{{ __('t_external.forgot.back') }}</a>
            </form>
        @elseif ($form === 'reset')
            <form method="post" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">{{ __('t_external.login.email_label') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
                <label for="password">{{ __('t_external.reset.password_label') }}</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="128" autocomplete="new-password" aria-describedby="passwordHint" required>
                <small id="passwordHint">{{ __('t_external.register.password_hint') }}</small>
                <button type="submit">{{ __('t_external.reset.submit') }}</button>
                <a class="aside" href="{{ route('password.request') }}">{{ __('t_external.reset.again') }}</a>
            </form>
        @else
            <form method="post" action="{{ route('verification.send') }}">
                @csrf
                <p>{{ __($isOverdue ? 't_external.confirm.overdue' : 't_external.confirm.text') }}</p>
                <p><b>{{ $email }}</b></p>
                <p>{{ __('t_external.confirm.spam') }}</p>
                <button type="submit">{{ __('t_external.confirm.submit') }}</button>
                @unless ($isOverdue)
                    <a class="aside" href="{{ route('overview.index') }}">{{ __('t_external.confirm.play') }}</a>
                @endunless
            </form>
            <details @if ($errors->any()) open @endif>
                <summary>{{ __('t_external.confirm.wrong') }}</summary>
                <form method="post" action="{{ route('email.change') }}">
                    @csrf
                    <label for="email">{{ __('t_external.confirm.new_label') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                    <label for="password">{{ __('t_external.confirm.password_label') }}</label>
                    <input type="password" id="password" name="password" maxlength="128" autocomplete="current-password" required>
                    <button type="submit">{{ __('t_external.confirm.change') }}</button>
                </form>
            </details>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="quiet">{{ __('t_external.confirm.logout') }}</button>
            </form>
        @endif
    </section>
@endsection
