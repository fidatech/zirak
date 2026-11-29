<x-auth-shell :title="__('app.auth.forgot_title')">
    <h1 class="text-3xl font-black tracking-tight text-ink">{{ __('app.auth.forgot_title') }}</h1>
    <p class="mt-2 text-slate-600">{{ __('app.auth.forgot_text') }}</p>
    @if (session('status'))<div class="mt-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-900">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        <x-auth-field name="email" type="email" :label="__('app.auth.email')" :placeholder="__('app.auth.email_hint')" autocomplete="email" inputmode="email" required autofocus />
        <button class="btn-primary rounded-2xl py-4 text-lg font-bold">{{ __('app.auth.forgot_send') }}</button>
    </form>
    <a href="{{ route('login') }}" class="mt-5 inline-block text-sm font-bold text-brand-600">{{ __('app.auth.back_login') }}</a>
</x-auth-shell>
