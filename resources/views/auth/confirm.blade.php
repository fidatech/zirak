<x-auth-shell :title="__('app.auth.code_title')">
    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-svg-icon name="send" :size="22" /></span>
    <h1 class="mt-4 text-3xl font-black tracking-tight text-ink">{{ __('app.auth.code_title') }}</h1>
    <p class="mt-2 text-slate-600">{!! __('app.auth.code_text', ['email' => '<bdi dir="ltr" class="font-bold text-ink">'.e($email).'</bdi>', 'minutes' => n(\App\Services\EmailCodeService::MINUTES)]) !!}</p>
    @if (session('status'))<div class="mt-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-900">{{ session('status') }}</div>@endif
    @if (session('mail_error'))<div class="mt-4 rounded-xl bg-red-50 p-3 text-sm font-semibold text-red-800">{{ session('mail_error') }}</div>@endif
    <form method="POST" action="{{ route('email.confirm.send') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="text-sm font-bold text-slate-700">{{ __('app.auth.code') }}</span>
            <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required autofocus dir="ltr" placeholder="••••••"
                   class="h-16 rounded-2xl border border-slate-300 bg-white px-4 text-center text-3xl font-bold tracking-[0.6em] outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
            @error('code')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
        </label>
        <button class="btn-primary rounded-2xl py-4 text-lg font-bold">{{ __('app.auth.verify') }}</button>
    </form>
    <p class="mt-5 text-sm leading-relaxed text-slate-600">{{ __('app.auth.confirm_spam') }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
        <form method="POST" action="{{ route('email.resend') }}">@csrf<button class="font-bold text-brand-600">{{ __('app.auth.resend') }}</button></form>
        <a href="{{ route('email.add') }}" class="font-bold text-slate-600 hover:text-ink">{{ __('app.auth.change') }}</a>
        <form method="POST" action="{{ route('logout') }}" data-logout class="ms-auto">@csrf<button class="font-bold text-slate-600 hover:text-ink">{{ __('app.auth.logout_instead') }}</button></form>
    </div>
</x-auth-shell>
