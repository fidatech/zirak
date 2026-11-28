{{-- Error pages: self-contained (no database, no built assets) so they work even when something is broken. --}}
@php
    $code = (string) ($code ?? 500);
    $rtl = in_array(app()->getLocale(), ['prs', 'ps'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'prs' ? 'fa-AF' : app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#4B2A99">
    <title>{{ __('app.errors.'.$code.'_t') }} — {{ __('app.brand') }}</title>
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <style>
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;font-family:system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;background:#F7F6FB;color:#1D1B2C}
        header{background:#fff;border-bottom:1px solid #E2DFEC;padding:14px 20px}
        .logo{display:inline-flex;align-items:center;gap:10px;color:#1D1B2C;text-decoration:none;font-weight:900;font-size:20px}
        .z{width:40px;height:40px;border-radius:12px;background:#4B2A99;color:#fff;display:flex;align-items:center;justify-content:center}
        main{flex:1;display:flex;align-items:center;justify-content:center;padding:32px 20px}
        .box{max-width:520px;text-align:center}
        .code{display:inline-block;background:#FFC83D;color:#231A00;font-weight:800;border-radius:10px;padding:4px 12px;font-size:14px}
        h1{font-size:30px;line-height:1.3;margin:16px 0 8px}
        p{color:#5B5870;font-size:17px;line-height:1.8;margin:0 0 24px}
        .row{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
        a.btn{display:inline-block;padding:13px 22px;border-radius:12px;font-weight:700;text-decoration:none;background:#4B2A99;color:#fff}
        a.btn.o{background:#fff;color:#4B2A99;border:1.5px solid #4B2A99}
    </style>
</head>
<body>
<header><a class="logo" href="/"><span class="z">{{ mb_substr(__('app.brand'), 0, 1) }}</span>{{ __('app.brand') }}</a></header>
<main>
    <div class="box">
        <span class="code" dir="ltr">{{ $code }}</span>
        <h1>{{ __('app.errors.'.$code.'_t') }}</h1>
        <p>{{ __('app.errors.'.$code) }}</p>
        @unless ($code === '503')
            <div class="row"><a class="btn" href="/">{{ __('app.errors.home') }}</a><a class="btn o" href="/courses">{{ __('app.errors.courses') }}</a></div>
        @endunless
    </div>
</main>
</body>
</html>
