@php
    $text = "t_external.mail.{$mail}.";
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __($text . 'title') }}</title>
</head>
<body style="margin:0;padding:0;background:#24261f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#24261f;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;font-family:Arial,Helvetica,sans-serif;">
                <tr>
                    <td style="padding:14px 20px;background:#3c3e37;color:#ecebdf;font-size:24px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;">
                        <img src="{{ asset('img/brand/emblem.png') }}" alt="" width="36" height="36" style="vertical-align:middle;margin-right:10px;border:0;">{{ config('app.name') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 20px;background:#e4e2d5;color:#23271d;font-size:16px;line-height:1.5;">
                        <h1 style="margin:0 0 12px;font-size:22px;line-height:1.25;">{{ __($text . 'title') }}</h1>
                        <p style="margin:0 0 20px;">{{ __($text . 'text', ['game' => config('app.name')]) }}</p>
                        <p style="margin:0 0 20px;"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;border-radius:4px;background:#e99a30;color:#211703;font-size:18px;font-weight:bold;text-decoration:none;">{{ __($text . 'button') }}</a></p>
                        <p style="margin:0 0 12px;">{{ __('t_external.mail.expires', ['minutes' => $minutes]) }} {{ __($text . 'ignore') }}</p>
                        <p style="margin:0;color:#565a4b;font-size:13px;">{{ __('t_external.mail.copy') }}<br><a href="{{ $url }}" style="color:#565a4b;word-break:break-all;">{{ $url }}</a></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
