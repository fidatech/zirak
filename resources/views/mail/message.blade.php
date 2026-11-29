{{-- One simple email layout: works in Dari/Pashto (right to left) and English, no images, no outside files. --}}
@php($rtl = in_array(app()->getLocale(), ['prs', 'ps'], true))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'prs' ? 'fa-AF' : app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;padding:24px 12px;background:#F7F6FB;font-family:Tahoma,Arial,sans-serif;color:#1D1B2C;direction:{{ $rtl ? 'rtl' : 'ltr' }};text-align:{{ $rtl ? 'right' : 'left' }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #E2DFEC;border-radius:16px">
        <tr><td style="padding:20px 28px;background:#4B2A99;border-radius:16px 16px 0 0;color:#ffffff;font-size:22px;font-weight:bold">{{ __('app.brand') }}</td></tr>
        <tr><td style="padding:28px">
            <h1 style="margin:0 0 12px;font-size:22px;line-height:1.5">{{ $heading }}</h1>
            @foreach ($lines as $line)
                <p style="margin:0 0 16px;font-size:16px;line-height:1.9;color:#5B5870">{{ $line }}</p>
            @endforeach
            @isset($code)
                <p dir="ltr" style="margin:8px 0 20px;text-align:center;font-family:Consolas,monospace;font-size:36px;font-weight:bold;letter-spacing:10px;color:#1D1B2C;background:#F5F3FB;border-radius:12px;padding:16px 8px">{{ $code }}</p>
            @endisset
            @isset($button)
                <p style="margin:8px 0 20px;text-align:center"><a href="{{ $button[1] }}" style="display:inline-block;background:#4B2A99;color:#ffffff;text-decoration:none;font-weight:bold;font-size:16px;padding:14px 28px;border-radius:12px">{{ $button[0] }}</a></p>
                <p dir="ltr" style="margin:0 0 16px;font-size:12px;line-height:1.6;color:#5B5870;word-break:break-all;text-align:left">{{ $button[1] }}</p>
            @endisset
            <p style="margin:0;font-size:13px;line-height:1.8;color:#5B5870">{{ $footer }}</p>
        </td></tr>
    </table>
    <p style="margin:16px 0 0;font-size:12px;color:#5B5870">{{ __('app.brand') }} — zirak.af</p>
</td></tr></table>
</body>
</html>
