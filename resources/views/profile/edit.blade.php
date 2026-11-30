<x-layouts.app :title="__('app.profile.title')">
    <div class="mx-auto flex max-w-xl flex-col gap-4 px-4 py-6">
        <h1 class="text-2xl font-extrabold">{{ __('app.profile.title') }}</h1>
        <form method="POST" action="{{ route('profile.update') }}" class="flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white p-6">
            @csrf @method('PUT')
            <label class="flex flex-col gap-1.5 font-bold">{{ __('app.profile.name') }}
                <input name="name" value="{{ old('name', $user->name) }}" class="h-12 rounded-xl border border-slate-300 px-4 font-normal">
            </label>
            <label class="flex flex-col gap-1.5 font-bold">{{ __('app.profile.nickname') }}
                <input name="nickname" value="{{ old('nickname', $user->nickname) }}" class="h-12 rounded-xl border border-slate-300 px-4 font-normal">
            </label>
            <label class="flex flex-col gap-1.5 font-bold">{{ __('app.profile.language') }}
                <select name="locale" class="h-12 rounded-xl border border-slate-300 bg-white px-3 font-normal">
                    @foreach (config('zirak.locales') as $code => $locale)
                        <option value="{{ $code }}" @selected($user->locale === $code)>{{ $locale['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1">
                    <span class="font-bold">{{ __('app.profile.gender') }}</span>
                    <select name="gender" class="rounded-xl border border-slate-300 px-4 py-3">
                        <option value="">{{ __('app.profile.not_said') }}</option>
                        @foreach (['female', 'male'] as $g)<option value="{{ $g }}" @selected(old('gender', $user->gender) === $g)>{{ __('app.profile.gender_'.$g) }}</option>@endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1">
                    <span class="font-bold">{{ __('app.profile.province') }}</span>
                    <select name="province" class="rounded-xl border border-slate-300 px-4 py-3">
                        <option value="">{{ __('app.profile.not_said') }}</option>
                        @foreach (\App\Support\Provinces::options() as $slug => $name)<option value="{{ $slug }}" @selected(old('province', $user->province) === $slug)>{{ $name }}</option>@endforeach
                    </select>
                </label>
                <span class="text-sm text-slate-600 sm:col-span-2">{{ __('app.profile.about_help') }}</span>
            </div>
            <label class="flex items-start gap-3">
                <input type="checkbox" name="data_saver" value="1" @checked(old('data_saver', $user->data_saver)) class="mt-1 h-5 w-5 accent-brand-600">
                <span><span class="font-bold">{{ __('app.offline.data_saver') }}</span><span class="block text-sm text-slate-600">{{ __('app.offline.data_saver_help') }}</span></span>
            </label>
            <label class="flex flex-col gap-1">
                <span class="font-bold">{{ __('app.profile.email') }}</span>
                <input name="email" type="email" value="{{ old('email', $user->email) }}" required dir="ltr" autocomplete="email" autocapitalize="none" class="rounded-xl border border-slate-300 px-4 py-3 text-start">
                <span class="text-sm text-slate-600">{{ __('app.profile.email_help') }}</span>
                @error('email')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
            </label>
            <button class="rounded-xl bg-brand-600 py-3 font-bold text-white">{{ __('app.save') }}</button>
        </form>
        <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white p-6">
            @csrf @method('PUT')
            <div class="font-extrabold">{{ __('app.profile.password_title') }}</div>
            @if (filled($user->password))
                <label class="flex flex-col gap-1"><span class="font-bold">{{ __('app.profile.password_current') }}</span>
                    <input name="current_password" type="password" required dir="ltr" autocomplete="current-password" class="rounded-xl border border-slate-300 px-4 py-3">
                    @error('current_password')<span class="text-sm text-red-700">{{ $message }}</span>@enderror</label>
            @endif
            <label class="flex flex-col gap-1"><span class="font-bold">{{ __('app.auth.password_new') }}</span>
                <input name="password" type="password" required minlength="8" dir="ltr" autocomplete="new-password" class="rounded-xl border border-slate-300 px-4 py-3">
                <span class="text-sm text-slate-600">{{ __('app.auth.password_hint') }}</span>
                @error('password')<span class="text-sm text-red-700">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1"><span class="font-bold">{{ __('app.auth.password_confirm') }}</span>
                <input name="password_confirmation" type="password" required minlength="8" dir="ltr" autocomplete="new-password" class="rounded-xl border border-slate-300 px-4 py-3"></label>
            <button class="rounded-xl border border-brand-600 py-3 font-bold text-brand-700">{{ __('app.profile.password_title') }}</button>
        </form>
        @if (app(\App\Services\Telegram\TelegramClient::class)->configured())
            <section class="flex flex-col gap-3 rounded-3xl border border-slate-200 bg-white p-6">
                <div class="flex items-center gap-2 font-extrabold"><x-svg-icon name="send" :size="20" class="text-[#229ED9]" />{{ __('app.telegram.section') }}</div>
                @error('telegram')<div class="rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>@enderror
                @if ($user->telegram_id)
                    <div class="text-sm text-slate-700">{{ __('app.telegram.connected') }}@if($user->telegram_username){{ sep() }}<bdi dir="ltr">{{ '@'.$user->telegram_username }}</bdi>@endif</div>
                    <form method="POST" action="{{ route('profile.telegram.reminders') }}" class="flex items-center gap-2 text-sm">
                        @csrf @method('PUT')
                        <input type="hidden" name="enabled" value="{{ $user->telegram_reminders ? 0 : 1 }}">
                        <button class="flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2">
                            <span @class(['flex h-5 w-9 items-center rounded-full p-0.5', 'justify-end bg-brand-600' => $user->telegram_reminders, 'bg-slate-300' => ! $user->telegram_reminders])><span class="h-4 w-4 rounded-full bg-white"></span></span>
                            {{ __('app.telegram.reminders') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('profile.telegram.unlink') }}">@csrf @method('DELETE')
                        <button class="text-sm text-slate-600 underline">{{ __('app.telegram.disconnect') }}</button>
                    </form>
                @else
                    <p class="text-sm text-slate-600">{{ __('app.telegram.not_connected') }}</p>
                    <a href="{{ route('profile.telegram') }}" class="self-start rounded-xl bg-[#229ED9] px-4 py-2.5 font-bold text-white">{{ __('app.telegram.connect') }}</a>
                @endif
            </section>
        @endif
        <x-offline-list />
        @if ($user->isTeacher())
            <a href="/teach" class="rounded-2xl border border-brand-600 bg-brand-50 p-4 font-bold text-brand-700">{{ __('app.teach.open_area') }}</a>
        @else
            <a href="{{ route('teach.apply') }}" class="rounded-2xl border border-slate-200 bg-white p-4 font-bold">{{ __('app.teach.cta') }}</a>
        @endif
        @if (config('zirak.subscription.enabled'))
            @php($planEnds = auth()->user()->planEndsAt())
            <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <span class="bg-brand-gradient flex h-10 w-10 items-center justify-center rounded-xl text-white"><x-svg-icon name="sparkle" :size="18" /></span>
                <div class="min-w-0 flex-1">
                    <div class="font-bold">{{ __('app.plan.profile_title') }}</div>
                    <div class="text-sm text-slate-600">{{ $planEnds ? __('app.plan.active_until', ['date' => n($planEnds->translatedFormat('j F Y'))]) : __('app.plan.profile_none') }}</div>
                </div>
                <a href="{{ route('subscription') }}" class="rounded-xl bg-brand-50 px-4 py-2 text-sm font-bold text-brand-700">{{ $planEnds ? __('app.plan.extend', ['days' => n(config('zirak.subscription.days'))]) : __('app.plan.see_plan') }}</a>
            </div>
        @endif
        <a href="{{ route('certificates.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 font-bold">{{ __('app.cert.mine') }}</a>
        <form method="POST" action="{{ route('logout') }}" data-logout>@csrf<button class="w-full rounded-2xl border border-slate-200 bg-white p-4 text-start text-slate-700">{{ __('app.nav.logout') }}</button></form>
    </div>
</x-layouts.app>
