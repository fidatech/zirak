{{-- One level of the AI path: what it is, then one clear action (start now, or join the waiting list). --}}
@php
    $tints = [['#E7E0FA', '#2E1A63'], ['#D7CBF6', '#2E1A63'], ['#B9A6EE', '#2E1A63'], ['#7A5BD6', '#FFFFFF'], ['#4B2A99', '#FFFFFF']];
    $open = $level->isOpen();
    $price = $level->priceLabel();
@endphp
<x-public-page :title="__('app.levels.level_n', ['n' => n($level->number)]).sep().$level->text('title')">
    <section class="bg-brand-600 text-white">
        <div class="wrap section-y grid items-center gap-10 lg:grid-cols-[1.25fr_0.75fr]">
            <div class="flex flex-col gap-4">
                <nav class="flex flex-wrap items-center gap-2 text-sm font-semibold text-white/80" aria-label="{{ __('app.levels.path') }}">
                    <a href="{{ route('levels') }}" class="hover:text-white">{{ __('app.levels.all') }}</a>
                    <x-svg-icon name="forward" :size="13" />
                    <span class="text-white">{{ __('app.levels.level_n', ['n' => n($level->number)]) }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-xl font-black text-ink">{{ n($level->number) }}</span>
                    <span @class(['rounded-full px-3 py-1 text-sm font-extrabold', 'bg-accent-400 text-accent-900' => $open, 'bg-white/15 text-white' => ! $open])>{{ $open ? __('app.levels.open_badge') : __('app.levels.soon_badge') }}</span>
                    @if ($price)<span class="rounded-full bg-white px-3 py-1 text-sm font-extrabold text-brand-700">{{ $price }}</span>@endif
                </div>
                <h1 class="text-4xl font-black leading-tight sm:text-5xl">{{ $level->text('title') }}</h1>
                @if ($level->text('tagline'))<p class="text-xl font-semibold text-white/90">{{ $level->text('tagline') }}</p>@endif
                <p class="max-w-2xl text-lg leading-8 text-white/85">{{ $level->text('who') }}</p>
                <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-white/90">
                    @if ($level->text('duration'))<span class="flex items-center gap-1.5"><x-svg-icon name="calendar" :size="16" />{{ $level->text('duration') }}</span>@endif
                    <span class="flex items-center gap-1.5"><x-svg-icon name="pencil" :size="16" />{{ __('app.levels.practice') }}</span>
                    <span class="flex items-center gap-1.5"><x-svg-icon name="award" :size="16" />{{ __('app.levels.cert_level') }}</span>
                </div>
            </div>

            {{-- The one action for this level --}}
            <div id="join" class="scroll-mt-28 rounded-3xl bg-white p-6 text-ink sm:p-7">
                @if ($enrolled)
                    {{-- Already in this level --}}
                    <div class="flex items-center gap-2 text-xl font-black"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-white"><x-svg-icon name="check" :size="17" /></span>{{ __('app.levels.enrolled_title') }}</div>
                    @if ($open)
                        <p class="mt-2 leading-7 text-muted"><bdi>{{ $level->course->title }}</bdi></p>
                        <a href="{{ $level->continueUrl() }}" class="btn-primary mt-5 flex items-center justify-center gap-2 rounded-xl px-6 py-4 text-lg font-extrabold">{{ __('app.levels.continue') }}<x-svg-icon name="forward" :size="18" /></a>
                        <a href="{{ route('community.show', $level->course) }}" class="btn-outline mt-3 flex items-center justify-center gap-2 rounded-xl px-6 py-3 font-extrabold"><x-svg-icon name="chat" :size="17" />{{ __('app.learn.community_open') }}</a>
                    @else
                        <p class="mt-2 leading-7 text-muted">{{ __('app.levels.enrolled_soon') }}</p>
                        <a href="{{ route('dashboard') }}" class="btn-outline mt-5 flex items-center justify-center gap-2 rounded-xl px-6 py-3.5 font-extrabold">{{ __('app.levels.go_dashboard') }}</a>
                    @endif
                @else
                    <div class="text-xl font-black leading-snug">{{ $open ? __('app.levels.start_level', ['n' => n($level->number)]) : __('app.levels.coming_title') }}</div>
                    @if ($open)<p class="mt-2 leading-7 text-muted"><bdi>{{ $level->course->title }}</bdi></p>@endif
                    @auth
                        <form method="POST" action="{{ route('levels.enroll', $level->number) }}" class="mt-5">
                            @csrf
                            <button class="btn-primary flex w-full items-center justify-center gap-2 rounded-xl px-6 py-4 text-lg font-extrabold">{{ __('app.levels.enroll_btn', ['n' => n($level->number)]) }}<x-svg-icon name="forward" :size="18" /></button>
                        </form>
                    @else
                        <form method="GET" action="{{ route('levels.join', $level->number) }}" class="mt-5">
                            <button class="btn-primary flex w-full items-center justify-center gap-2 rounded-xl px-6 py-4 text-lg font-extrabold">{{ __('app.levels.enroll_btn', ['n' => n($level->number)]) }}<x-svg-icon name="forward" :size="18" /></button>
                        </form>
                    @endauth
                    @if ($open && $level->course->is_free)
                        <p class="mt-3 text-sm leading-6 text-muted">{{ __('app.join.free_note') }}</p>
                    @elseif ($open && $onPlan)
                        <p class="mt-3 flex items-center gap-2 text-sm font-bold text-green-800"><x-svg-icon name="check" :size="16" />{{ __('app.join.included') }}</p>
                    @elseif ($open && $planOn)
                        <p class="mt-3 rounded-xl bg-accent-100 px-3.5 py-3 text-sm font-semibold leading-6 text-ink">{{ __('app.join.paid_note', ['price' => afn(config('zirak.subscription.price_afn')), 'days' => n(config('zirak.subscription.days'))]) }}</p>
                    @else
                        <p class="mt-3 text-sm leading-6 text-muted">{{ __('app.levels.enroll_note') }}</p>
                    @endif
                @endif
                @unless ($open)
                    <div class="mt-5 border-t border-line pt-4">
                        <div class="font-extrabold">{{ __('app.levels.meanwhile') }}</div>
                        <p class="mt-1 text-sm leading-6 text-muted">{{ __('app.levels.meanwhile_text') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($levels->filter->isOpen()->take(2) as $other)
                                <a href="{{ $other->url() }}" class="btn-outline rounded-lg px-4 py-2 text-sm font-bold">{{ __('app.levels.level_n', ['n' => n($other->number)]) }}</a>
                            @endforeach
                            <a href="{{ route('catalog') }}" class="btn-outline rounded-lg px-4 py-2 text-sm font-bold">{{ __('app.nav.all_courses') }}</a>
                        </div>
                    </div>
                @endunless
            </div>
        </div>
    </section>

    <section class="bg-white">
        <div class="wrap section-y grid gap-10 lg:grid-cols-2 lg:gap-14">
            <div>
                <h2 class="text-3xl font-black">{{ __('app.levels.what_you_learn') }}</h2>
                <ul class="mt-6 flex flex-col gap-4 text-lg leading-8">
                    @foreach ($level->learnList() as $item)
                        <li class="flex items-start gap-3"><span class="mt-1.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><x-svg-icon name="check" :size="14" /></span><span>{{ $item }}</span></li>
                    @endforeach
                </ul>
                @if ($level->text('after'))
                    <div class="mt-7 rounded-2xl bg-accent-100 p-5 text-lg leading-8 text-ink"><strong>{{ __('app.levels.after') }}</strong> {{ $level->text('after') }}</div>
                @endif
            </div>
            <div>
                @if ($lessons->isNotEmpty())
                    <h2 class="text-3xl font-black">{{ __('app.levels.classes_in') }}</h2>
                    <ol class="mt-6 rounded-2xl border border-line px-5">
                        @foreach ($lessons as $i => $lesson)
                            <li @class(['flex items-center gap-3 py-3.5', 'border-t border-line' => $i])>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-sm font-extrabold text-brand-600">{{ n($i + 1) }}</span>
                                <span class="flex-1 font-semibold"><bdi>{{ $lesson->title }}</bdi></span>
                            </li>
                        @endforeach
                    </ol>
                @endif
                {{-- Where this level sits on the path --}}
                <h2 @class(['text-2xl font-black', 'mt-10' => $lessons->isNotEmpty()])>{{ __('app.levels.path') }}</h2>
                <ol class="mt-5 flex flex-col gap-2">
                    @foreach ($levels as $step)
                        @php([$bg, $fg] = $tints[min($step->number, 5) - 1])
                        <li>
                            <a href="{{ $step->url() }}" @if ($step->is($level)) aria-current="step" @endif @class(['flex items-center gap-3 rounded-xl border px-4 py-3 transition', 'border-brand-600 bg-brand-50 font-extrabold' => $step->is($level), 'border-line font-semibold hover:border-brand-600' => ! $step->is($level)])>
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-black" style="background: {{ $bg }}; color: {{ $fg }}">{{ n($step->number) }}</span>
                                <span class="min-w-0 flex-1">{{ $step->text('title') }}</span>
                                @if ($step->isOpen())<span class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-extrabold text-accent-900">{{ __('app.levels.open_badge') }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

</x-public-page>
