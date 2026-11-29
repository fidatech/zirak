<x-auth-shell :title="__('app.auth.reset_title')">
    <h1 class="text-3xl font-black tracking-tight text-ink">{{ __('app.auth.reset_title') }}</h1>
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-auth-field name="email" type="email" :label="__('app.auth.email')" :value="$email" autocomplete="email" required />
        <x-auth-field name="password" type="password" :label="__('app.auth.password_new')" :hint="__('app.auth.password_hint')" autocomplete="new-password" required minlength="8" autofocus />
        <x-auth-field name="password_confirmation" type="password" :label="__('app.auth.password_confirm')" autocomplete="new-password" required minlength="8" />
        <button class="btn-primary rounded-2xl py-4 text-lg font-bold">{{ __('app.auth.reset_save') }}</button>
    </form>
    <a href="{{ route('password.request') }}" class="mt-5 inline-block text-sm font-bold text-brand-600">{{ __('app.auth.forgot_title') }}</a>
</x-auth-shell>
