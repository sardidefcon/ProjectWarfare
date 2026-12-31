@php
    $text = "t_external.mail.{$mail}.";
@endphp
{!! __($text . 'title') !!}

{!! __($text . 'text', ['game' => config('app.name')]) !!}

{!! $url !!}

{!! __('t_external.mail.expires', ['minutes' => $minutes]) !!} {!! __($text . 'ignore') !!}

{!! config('app.name') !!}
