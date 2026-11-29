<x-auth-shell :title="__('app.auth.add_title')">
    <h1 class="text-3xl font-black tracking-tight text-ink">{{ __('app.auth.add_title') }}</h1>
    <p class="mt-2 text-slate-600">{{ __('app.auth.add_text') }}</p>
    <form method="POST" action="{{ route('email.add.send') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        <x-auth-field name="email" type="email" :label="__('app.auth.email')" :value="$user->email" :placeholder="__('app.auth.email_hint')" autocomplete="email" inputmode="email" required autofocus />
        @if (blank($user->password))
            <x-auth-field name="password" type="password" :label="__('app.auth.password')" :hint="__('app.auth.password_hint')" autocomplete="new-password" required minlength="8" />
        @endif
        @error('code')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
        <button class="btn-primary rounded-2xl py-4 text-lg font-bold">{{ __('app.auth.add_send') }}</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" data-logout class="mt-5 text-sm">@csrf<button class="font-bold text-slate-600 hover:text-ink">{{ __('app.auth.logout_instead') }}</button></form>
</x-auth-shell>
