@props(['solid' => true])
{{-- Public top bar: an announcement strip, then a white header with menus for the AI levels and course subjects, and search. --}}
@php
    $menuLevels = \App\Models\AiLevel::forMenu();
    // Fields with courses first; the rest are shown as "coming soon".
    $menuSubjects = \App\Models\Category::active()->withCount(['courses' => fn ($q) => $q->published()])->get()->sortByDesc(fn ($c) => $c->courses_count > 0)->values();
    $teachUrl = auth()->check() ? route('teach.apply') : route('register', ['as' => 'teacher']);
    $telegram = config('services.telegram.bot_username') ? 'https://t.me/'.config('services.telegram.bot_username') : null;
    $planOn = config('zirak.subscription.enabled');
    $top = 'flex items-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-2 transition hover:bg-brand-50 hover:text-brand-700';
    $chevron = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
@endphp
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-bold focus:text-brand-700 focus:shadow-soft">{{ __('app.nav.skip') }}</a>
<div class="no-print bg-brand-800 text-sm text-white">
    <div class="wrap flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
        @if ($planOn)
            <span class="rounded bg-accent-400 px-2 py-0.5 text-xs font-extrabold text-accent-900">{{ __('app.home2.new') }}</span>
            <span class="min-w-0 flex-1">{{ __('app.home2.strip', ['price' => afn(config('zirak.subscription.price_afn')), 'days' => n(config('zirak.subscription.days'))]) }}
                <a href="{{ route('plans') }}" class="font-bold text-white underline underline-offset-2">{{ __('app.home2.strip_link') }}</a></span>
        @else
            <span class="min-w-0 flex-1">{{ __('app.home2.tagline') }}</span>
        @endif
        <a href="{{ $teachUrl }}" class="hidden font-semibold text-white hover:underline md:block">{{ __('app.landing.nav_teach') }}</a>
        @if ($telegram)<a href="{{ $telegram }}" rel="noopener" class="hidden items-center gap-1.5 text-white hover:underline sm:flex"><x-svg-icon name="send" :size="15" />{{ __('app.home2.help_tg') }}</a>@endif
    </div>
</div>
<header x-data="{ menu: false, open: null }" @keydown.escape.window="menu = false; open = null" class="no-print sticky top-0 z-40 border-b border-line bg-white text-ink">
    <div class="wrap flex items-center gap-2 py-3">
        <a href="{{ route('home') }}" class="me-1 flex shrink-0 items-center gap-2.5" aria-label="{{ __('app.brand') }}">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-xl font-black text-white">{{ mb_substr(__('app.brand'), 0, 1) }}</span>
            <span class="text-xl font-black">{{ __('app.brand') }}</span>
        </a>

        <nav class="hidden items-center gap-0.5 text-[15px] font-semibold lg:flex" aria-label="{{ __('app.nav.menu') }}" @click.outside="open = null">
            {{-- AI classes: the levels --}}
            <div class="relative" @mouseenter="open = 'levels'" @mouseleave="open = null">
                <a href="{{ route('levels') }}" @class([$top, 'text-brand-700' => request()->routeIs('levels')]) :aria-expanded="(open === 'levels').toString()" aria-haspopup="true" @focus="open = 'levels'">{{ __('app.levels.nav') }}{!! $chevron !!}</a>
                <div x-show="open === 'levels'" x-cloak x-transition.opacity.duration.100ms class="absolute start-0 top-full z-50 w-[22rem] pt-2">
                    <div class="rounded-2xl border border-line bg-white p-2 shadow-xl shadow-slate-900/10">
                        @foreach ($menuLevels as $level)
                            <a href="{{ $level->url() }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-brand-50">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-black text-brand-800">{{ n($level->number) }}</span>
                                <span class="min-w-0"><span class="block truncate font-bold text-ink">{{ $level->text('title') }}</span><span class="block truncate text-xs font-normal text-muted">{{ $level->text('tagline') }}</span></span>
                            </a>
                        @endforeach
                        <a href="{{ route('levels') }}" class="mt-1 flex items-center justify-between rounded-xl bg-brand-50 px-3 py-2.5 text-sm font-bold text-brand-700 hover:bg-brand-100">{{ __('app.nav.find_level') }}<x-svg-icon name="forward" :size="15" class="rtl:rotate-180" /></a>
                    </div>
                </div>
            </div>
            {{-- Courses: subjects --}}
            <div class="relative" @mouseenter="open = 'courses'" @mouseleave="open = null">
                <a href="{{ route('catalog') }}" @class([$top, 'text-brand-700' => request()->routeIs('catalog*', 'courses.show')]) :aria-expanded="(open === 'courses').toString()" aria-haspopup="true" @focus="open = 'courses'">{{ __('app.home2.courses_menu') }}{!! $chevron !!}</a>
                <div x-show="open === 'courses'" x-cloak x-transition.opacity.duration.100ms class="absolute start-0 top-full z-50 w-80 pt-2">
                    <div class="max-h-[75vh] overflow-y-auto rounded-2xl border border-line bg-white p-2 shadow-xl shadow-slate-900/10">
                        <a href="{{ route('catalog') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 font-bold text-ink hover:bg-brand-50">{{ __('app.nav.all_courses') }}<x-svg-icon name="forward" :size="15" class="text-brand-600 rtl:rotate-180" /></a>
                        @if ($menuSubjects->isNotEmpty())
                            <div class="px-3 pb-1 pt-2 text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.nav.subjects') }}</div>
                            @foreach ($menuSubjects as $subject)
                                <a href="{{ route('catalog.category', $subject) }}" class="flex items-center justify-between rounded-xl px-3 py-2 font-semibold text-ink hover:bg-brand-50">{{ $subject->name() }}@if ($subject->courses_count > 0)<span class="text-xs font-normal text-muted">{{ n($subject->courses_count) }}</span>@else<span class="rounded-full bg-accent-100 px-2 py-0.5 text-[11px] font-bold text-accent-900">{{ __('app.home2.coming_soon') }}</span>@endif</a>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
            @if ($planOn)<a href="{{ route('plans') }}" @class([$top, 'text-brand-700' => request()->routeIs('plans')])>{{ __('app.plan.nav') }}</a>@endif
        </nav>

        {{-- Search --}}
        <form method="GET" action="{{ route('catalog') }}" role="search" class="mx-2 hidden min-w-0 flex-1 md:block">
            <x-search-box :value="request()->routeIs('catalog*') ? request('q') : ''" class="bg-ground" />
        </form>

        <div class="ms-auto flex shrink-0 items-center gap-2">
            <a href="{{ route('catalog') }}" class="flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-50 md:hidden" aria-label="{{ __('app.nav.search') }}"><x-svg-icon name="search" :size="20" /></a>
            <x-lang-switch compact />
            @auth
                @php($me = auth()->user())
                {{-- Logged in: the website stays the website; the account menu leads to each person's own area. --}}
                <a href="{{ $me->homeUrl() }}" class="btn-primary hidden items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold sm:flex"><x-svg-icon name="home" :size="17" />{{ __('app.nav.dashboard_short') }}</a>
                <div class="relative hidden sm:block" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true" class="flex items-center gap-2 rounded-xl border border-line bg-white py-1.5 ps-1.5 pe-3 text-sm font-bold text-ink hover:border-brand-600">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 font-black text-white">{{ mb_substr($me->displayName(), 0, 1) }}</span>
                        <span class="max-w-28 truncate">{{ $me->displayName() }}</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="text-slate-500" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="open" x-cloak role="menu" class="absolute end-0 top-full z-50 mt-2 w-60 rounded-2xl border border-line bg-white p-2 shadow-xl shadow-slate-900/10">
                        <a href="{{ route('classes') }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="book" :size="18" class="text-brand-600" />{{ __('app.nav.classes') }}</a>
                        <a href="{{ route('community') }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="chat" :size="18" class="text-brand-600" />{{ __('app.community.nav') }}</a>
                        @if ($me->isTeacher())<a href="/teach" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="pencil" :size="18" class="text-brand-600" />{{ __('app.teach.open_area') }}</a>@endif
                        @if ($me->isAdmin())<a href="/admin" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="shield" :size="18" class="text-brand-600" />{{ __('app.nav.admin') }}</a>@endif
                        <a href="{{ route('subscription') }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="shield" :size="18" class="text-brand-600" />{{ __('app.nav.subscription') }}</a>
                        <a href="{{ route('profile') }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-ink hover:bg-brand-50"><x-svg-icon name="user" :size="18" class="text-brand-600" />{{ __('app.nav.profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}" data-logout class="mt-1 border-t border-line pt-1">@csrf
                            <button role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-slate-600 hover:bg-slate-50"><x-svg-icon name="logout" :size="18" />{{ __('app.nav.logout') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn-outline hidden whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold sm:block">{{ __('app.nav.login') }}</a>
                <a href="{{ route('register') }}" class="btn-primary hidden whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold xl:block">{{ __('app.auth.tab_register') }}</a>
            @endauth
            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl transition hover:bg-brand-50 lg:hidden"
                    @click="menu = ! menu" :aria-expanded="menu.toString()" aria-controls="site-menu" aria-label="{{ __('app.nav.menu') }}">
                <svg x-show="! menu" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="menu" x-cloak width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    {{-- Phone menu --}}
    <div id="site-menu" x-show="menu" x-cloak @click.outside="menu = false" class="max-h-[calc(100dvh-7rem)] overflow-y-auto border-t border-line bg-white lg:hidden">
        <div class="wrap flex flex-col gap-1 py-3 text-[15px] font-semibold">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary mb-2 flex items-center justify-center gap-2 rounded-xl px-4 py-3 font-extrabold sm:hidden"><x-svg-icon name="home" :size="18" />{{ __('app.nav.dashboard') }}</a>
            @endauth
            <form method="GET" action="{{ route('catalog') }}" role="search" class="mb-2 md:hidden">
                <x-search-box class="bg-ground" />
            </form>
            <div class="px-3 pt-1 text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.levels.nav') }}</div>
            @foreach ($menuLevels as $level)
                <a href="{{ $level->url() }}" class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-brand-50">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-black text-brand-800">{{ n($level->number) }}</span>{{ $level->text('title') }}
                </a>
            @endforeach
            <a href="{{ route('levels') }}" class="rounded-xl px-3 py-2 text-brand-700 hover:bg-brand-50">{{ __('app.nav.all_levels') }}</a>
            <div class="mt-2 border-t border-line px-3 pt-3 text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.home2.courses_menu') }}</div>
            <a href="{{ route('catalog') }}" class="rounded-xl px-3 py-2 hover:bg-brand-50">{{ __('app.nav.all_courses') }}</a>
            @foreach ($menuSubjects as $subject)
                <a href="{{ route('catalog.category', $subject) }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 font-normal hover:bg-brand-50">{{ $subject->name() }}@if ($subject->courses_count === 0)<span class="rounded-full bg-accent-100 px-2 py-0.5 text-[11px] font-bold text-accent-900">{{ __('app.home2.coming_soon') }}</span>@endif</a>
            @endforeach
            <div class="mt-2 flex flex-col gap-1 border-t border-line pt-2">
                @if ($planOn)<a href="{{ route('plans') }}" class="rounded-xl px-3 py-2.5 hover:bg-brand-50">{{ __('app.plan.nav') }}</a>@endif
                <a href="{{ $teachUrl }}" class="rounded-xl px-3 py-2.5 hover:bg-brand-50">{{ __('app.landing.nav_teach') }}</a>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                @auth
                    <a href="{{ route('home') }}" class="btn-primary col-span-2 rounded-xl py-3 text-center font-bold">{{ __('app.nav.my_courses') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn-outline rounded-xl py-3 text-center font-bold">{{ __('app.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary rounded-xl py-3 text-center font-bold">{{ __('app.auth.tab_register') }}</a>
                @endauth
            </div>
        </div>
    </div>
</header>
