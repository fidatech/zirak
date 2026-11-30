{{-- Home page for visitors (Sample D): AI classes by level first, then the course marketplace. --}}
@php
    $telegram = config('services.telegram.bot_username') ? 'https://t.me/'.config('services.telegram.bot_username') : null;
    $planOn = config('zirak.subscription.enabled');
    $planPrice = afn(config('zirak.subscription.price_afn'));
    $planDays = n(config('zirak.subscription.days'));
@endphp
<x-layouts.app landing>
    <x-site-nav />

    {{-- ================= HERO ================= --}}
    <section class="bg-brand-600 text-white">
        <div class="wrap grid items-center gap-10 section-y lg:grid-cols-[1.15fr_1fr] lg:gap-14 lg:py-16">
            <div class="flex flex-col gap-5">
                <span class="self-start rounded-lg bg-accent-400 px-3 py-1.5 text-sm font-extrabold text-accent-900">{{ __('app.home2.badge') }}</span>
                <h1 class="text-4xl font-black leading-[1.15] sm:text-5xl lg:text-[3.4rem]">{{ __('app.home2.h1', ['max' => n(max(1, $levels->max('number') ?? 5))]) }}</h1>
                <p class="max-w-xl text-lg leading-8 text-white/90">{{ __('app.home2.lead') }}</p>
                <ul class="flex flex-col gap-2.5 text-base">
                    @foreach (['check1', 'check2', 'check3'] as $k)
                        <li class="flex items-center gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent-400 text-accent-900"><x-svg-icon name="check" :size="14" /></span>{{ __('app.home2.'.$k) }}</li>
                    @endforeach
                </ul>
                @if ($levels->isNotEmpty())
                    <a href="#levels" class="flex items-center gap-2 self-start border-b-2 border-accent-400 pb-0.5 font-bold text-white">{{ __('app.home2.see_levels', ['count' => n($levels->count())]) }}<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></a>
                @endif
            </div>
            @include('partials.level-finder', ['selected' => 1])
        </div>
    </section>

    {{-- ================= THE LEVELS ================= --}}
    @if ($levels->isNotEmpty())
        <section id="levels" class="scroll-mt-24 border-b border-line bg-white">
            <div class="wrap section-y">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl">
                        <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-50 px-3.5 py-1.5 text-sm font-extrabold uppercase tracking-wider text-brand-700"><span class="h-2 w-2 rounded-full bg-accent-400"></span>{{ __('app.levels.kicker') }}</div>
                        <h2 class="text-3xl font-black leading-tight sm:text-4xl">{{ __('app.levels.title', ['count' => n($levels->count())]) }}</h2>
                        <p class="mt-3 text-lg text-muted">{{ __('app.levels.text') }}</p>
                    </div>
                    <a href="{{ route('levels') }}" class="btn-outline rounded-xl px-5 py-3 font-bold">{{ __('app.levels.compare') }}</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    @foreach ($levels as $level)<x-level-card :level="$level" :connect="! $loop->last" />@endforeach
                </div>
            </div>
        </section>

        {{-- ================= INSIDE LEVEL 1 (deep purple band) ================= --}}
        <section class="bg-brand-800 text-white">
        <div class="wrap grid items-center gap-10 section-y lg:grid-cols-2 lg:gap-14">
            <div class="flex flex-col gap-4">
                <div class="inline-flex items-center gap-2 self-start rounded-full bg-accent-400 px-3.5 py-1.5 text-sm font-extrabold text-accent-900">{{ __('app.levels.level_n', ['n' => n($first->number)]) }}{{ sep() }}{{ $first->text('title') }}</div>
                <h2 class="text-3xl font-black leading-tight sm:text-4xl">{{ __('app.levels.inside_title') }}</h2>
                <p class="text-lg leading-8 text-white/85">{{ $first->text('who') }} {{ $first->text('after') }}</p>
                <div class="flex flex-wrap gap-2 text-sm font-semibold">
                    @if ($firstLessons->isNotEmpty())<span class="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-2"><x-svg-icon name="play" :size="15" class="text-accent-400" />{{ __('app.levels.n_classes', ['count' => n($firstCourse->chapters->sum(fn ($c) => $c->lessons->count()))]) }}</span>@endif
                    <span class="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-2"><x-svg-icon name="pencil" :size="15" class="text-accent-400" />{{ __('app.levels.practice') }}</span>
                    <span class="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-2"><x-svg-icon name="chart" :size="15" class="text-accent-400" />{{ __('app.levels.test') }}</span>
                    <span class="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-2"><x-svg-icon name="award" :size="15" class="text-accent-400" />{{ __('app.levels.cert_level') }}</span>
                    @if ($first->text('duration'))<span class="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-2"><x-svg-icon name="calendar" :size="15" class="text-accent-400" />{{ $first->text('duration') }}</span>@endif
                </div>
                <div class="mt-3 flex flex-wrap gap-3">
                    <a href="{{ $first->startUrl() }}" class="btn-accent flex items-center gap-2 rounded-xl px-6 py-3.5 font-extrabold">{{ __('app.levels.start_level', ['n' => n($first->number)]) }}<x-svg-icon name="forward" :size="17" /></a>
                    <a href="{{ route('levels') }}" class="rounded-xl border border-white/40 px-6 py-3.5 font-bold text-white hover:bg-white/10">{{ __('app.levels.compare') }}</a>
                </div>
            </div>
            <div class="rounded-3xl bg-white px-5 py-3 text-ink sm:px-7">
                @if ($firstLessons->isNotEmpty())
                    <div class="flex items-center justify-between py-3 font-extrabold"><span>{{ __('app.levels.classes_in') }}</span></div>
                    <ol>
                        @foreach ($firstLessons as $i => $lesson)
                            @php($open = in_array($lesson->id, $previewIds, true))
                            <li @class(['flex items-center gap-3 py-3', 'border-t border-line' => $i])>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-sm font-extrabold text-brand-600">{{ n($i + 1) }}</span>
                                @if ($open)
                                    <a href="{{ route('chapters.show', [$firstCourse, $lesson->chapter_id, 'learn', 'lesson' => $lesson->id]) }}" class="flex-1 font-semibold hover:text-brand-600"><bdi>{{ $lesson->title }}</bdi></a>
                                    <span class="text-xs font-bold text-brand-600">{{ __('app.levels.free_preview') }}</span><x-svg-icon name="play" :size="15" class="text-brand-600" />
                                @else
                                    <span class="flex-1 font-semibold"><bdi>{{ $lesson->title }}</bdi></span><x-svg-icon name="lock" :size="15" class="text-muted" />
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="py-3 font-extrabold">{{ __('app.levels.what_you_learn') }}</div>
                    <ol>
                        @foreach ($first->learnList() as $i => $item)
                            <li @class(['flex items-center gap-3 py-3', 'border-t border-line' => $i])>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-sm font-extrabold text-brand-600">{{ n($i + 1) }}</span>
                                <span class="flex-1 font-semibold">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <p class="border-t border-line py-3 text-sm text-muted">{{ __('app.levels.soon') }}</p>
                @endif
            </div>
        </div>
        </section>
    @endif

    {{-- ================= HOW EVERY CLASS WORKS: one line running through four steps ================= --}}
    <section class="bg-brand-50">
        <div class="wrap section-y">
            <div class="mx-auto mb-12 max-w-2xl text-center">
                <h2 class="text-3xl font-black sm:text-4xl">{{ __('app.home2.how_title') }}</h2>
                <p class="mt-3 text-lg leading-8 text-muted">{{ __('app.home2.how_text') }}</p>
            </div>
            <ol class="how-line relative grid gap-9 lg:grid-cols-4 lg:gap-6">
                {{-- The line: down the side on phones, across the middle of the circles on wide screens --}}
                <li class="how-track" aria-hidden="true"><span class="how-dot"></span></li>
                @foreach (['play', 'pencil', 'chart', 'award'] as $i => $icon)
                    <li class="relative z-10 flex items-start gap-5 lg:flex-col lg:items-center lg:gap-5 lg:text-center">
                        <span @class(['relative flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-[3px] lg:h-20 lg:w-20',
                            'border-brand-600 bg-white text-brand-600' => $i < 3, 'border-accent-500 bg-accent-400 text-accent-900' => $i === 3])>
                            <x-svg-icon :name="$icon" :size="28" />
                            <span class="absolute -top-2 -end-2 flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 text-sm font-black text-white ring-4 ring-brand-50">{{ n($i + 1) }}</span>
                        </span>
                        <div class="min-w-0 pt-1 lg:pt-0">
                            <h3 class="text-xl font-extrabold">{{ __('app.home2.how'.($i + 1).'_t') }}</h3>
                            <p class="mt-1.5 leading-7 text-muted lg:mx-auto lg:max-w-[17rem]">{{ __('app.home2.how'.($i + 1)) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================= MARKETPLACE ================= --}}
    <section class="bg-white">
        <div class="wrap section-y">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <h2 class="text-3xl font-black">{{ __('app.home2.market_title') }}</h2>
                    <p class="mt-2 text-lg text-muted">{{ __('app.home2.market_text') }}</p>
                </div>
                <a href="{{ route('catalog') }}" class="btn-outline rounded-xl px-5 py-3 font-bold">{{ __('app.home2.browse_all') }}</a>
            </div>
            {{-- The fields beside AI: open ones first, the rest marked as coming soon --}}
            @php($fields = $categories->where('slug', '!=', 'ai')->sortByDesc(fn ($c) => $c->courses_count > 0)->values())
            @if ($fields->isNotEmpty())
                <div class="mb-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($fields as $field)
                        <a href="{{ route('catalog.category', $field) }}" class="group flex flex-col items-center gap-2.5 rounded-2xl border border-line bg-white px-3 py-5 text-center transition duration-200 hover:-translate-y-1 hover:border-brand-600 hover:shadow-soft">
                            <span class="flex h-16 w-16 items-center justify-center rounded-2xl" style="background: {{ $field->palette()[0] }}"><x-subject-art :category="$field" :size="46" /></span>
                            <span class="font-extrabold leading-snug text-ink">{{ $field->name() }}</span>
                            @if ($field->courses_count > 0)
                                <span class="text-sm font-semibold text-brand-600">{{ trans_choice('app.home2.fields_count', $field->courses_count, ['n' => n($field->courses_count)]) }}</span>
                            @else
                                <span class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-extrabold text-accent-900">{{ __('app.home2.coming_soon') }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
            @if ($featured->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($featured->take(8) as $course)<x-course-card :course="$course" />@endforeach
                </div>
            @else
                <p class="rounded-2xl border border-dashed border-brand-300 bg-white p-6 text-center text-muted">{{ __('app.home2.market_empty') }}</p>
            @endif
        </div>
    </section>

    {{-- ================= FROM LEARNING TO EARNING (motivation without promises) ================= --}}
    <section id="earn" class="border-t border-line bg-ground">
        <div class="wrap section-y">
            <div class="mb-9 max-w-3xl">
                <div class="mb-2 text-sm font-extrabold uppercase tracking-wider text-brand-600">{{ __('app.home2.earn_kicker') }}</div>
                <h2 class="text-3xl font-black">{{ __('app.home2.earn_title') }}</h2>
            </div>
            <ol class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['book', 'award', 'search', 'chart'] as $i => $icon)
                    <li class="relative flex flex-col gap-3 rounded-2xl border border-line bg-white p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent-400 text-lg font-black text-accent-900">{{ n($i + 1) }}</span>
                            <x-svg-icon :name="$icon" :size="22" class="text-brand-600" />
                        </div>
                        <h3 class="text-lg font-extrabold">{{ __('app.home2.earn'.($i + 1).'_t') }}</h3>
                        <p class="leading-7 text-muted">{{ __('app.home2.earn'.($i + 1)) }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mt-6 flex max-w-4xl items-start gap-3 rounded-2xl bg-brand-50 p-5 text-lg leading-8 text-ink"><x-svg-icon name="shield" :size="22" class="mt-1 shrink-0 text-brand-600" />{{ __('app.home2.earn_note') }}</p>
        </div>
    </section>

    {{-- ================= STUDENT STORIES (only approved ones; hidden until there are some) ================= --}}
    @if (($stories ?? collect())->isNotEmpty())
        <section id="stories" class="border-t border-line bg-white">
            <div class="wrap section-y">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="text-3xl font-black">{{ __('app.stories.home_title') }}</h2>
                    <a href="{{ route('stories') }}" class="flex items-center gap-1.5 font-bold text-brand-700 hover:underline">{{ __('app.stories.see_all') }}<x-svg-icon name="forward" :size="16" /></a>
                </div>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($stories as $story)<x-story-card :story="$story" />@endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================= WHY ZIRAK ================= --}}
    <section id="why" class="border-t border-line bg-white">
        <div class="wrap section-y">
            <div class="mb-9 max-w-2xl">
                <div class="mb-2 text-sm font-extrabold uppercase tracking-wider text-brand-600">{{ __('app.home2.why_kicker') }}</div>
                <h2 class="text-3xl font-black">{{ __('app.home2.why_title') }}</h2>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['globe', 'chat', 'cloud-off', 'award'] as $i => $icon)
                    <div class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-white transition duration-200 hover:-translate-y-1 hover:border-brand-600 hover:shadow-soft">
                        {{-- A small picture of the promise itself --}}
                        <div @class(['flex h-36 items-center justify-center px-5', $i % 2 ? 'bg-accent-100' : 'bg-brand-50']) aria-hidden="true">
                            @if ($i === 0)
                                <div class="flex flex-wrap justify-center gap-2 text-sm font-extrabold">
                                    <span class="rounded-full bg-brand-600 px-3.5 py-1.5 text-white">دری</span>
                                    <span class="rounded-full bg-white px-3.5 py-1.5 text-brand-700 ring-1 ring-brand-200">پښتو</span>
                                    <span class="rounded-full bg-accent-400 px-3.5 py-1.5 text-ink">English</span>
                                </div>
                            @elseif ($i === 1)
                                <div class="flex w-full max-w-[220px] flex-col gap-2 text-[13px] font-bold leading-5">
                                    <span class="self-end rounded-2xl rounded-ee-sm bg-brand-600 px-3 py-1.5 text-white">{{ __('app.home2.why2_q') }}</span>
                                    <span class="flex items-start gap-1.5 self-start rounded-2xl rounded-ss-sm bg-white px-3 py-1.5 text-ink ring-1 ring-line"><x-svg-icon name="sparkle" :size="14" class="mt-0.5 shrink-0 text-brand-600" />{{ __('app.home2.why2_a') }}</span>
                                </div>
                            @elseif ($i === 2)
                                <div class="w-full max-w-[220px] rounded-xl bg-white p-3 ring-1 ring-brand-100">
                                    <div class="flex items-center gap-2 text-[13px] font-extrabold text-ink">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><x-svg-icon name="download" :size="14" /></span>
                                        {{ __('app.home2.why3_chip') }}
                                    </div>
                                    <div class="mt-2.5 h-2 rounded-full bg-brand-100"><div class="h-2 w-full rounded-full bg-brand-600"></div></div>
                                </div>
                            @else
                                <div class="w-full max-w-[220px] rounded-xl border-2 border-dashed border-accent-500 bg-white p-3 text-center">
                                    <div class="font-mono text-[15px] font-black tracking-wider text-ink" dir="ltr">ZRK-26-4F7K2A</div>
                                    <div class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-extrabold text-brand-700"><x-svg-icon name="check" :size="13" />{{ __('app.home2.why4_chip') }}</div>
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-6">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white"><x-svg-icon :name="$icon" :size="20" /></span>
                                <h3 class="text-[17px] font-extrabold leading-snug">{{ __('app.home2.why'.($i + 1).'_t') }}</h3>
                            </div>
                            <p class="leading-7 text-muted">{{ __('app.home2.why'.($i + 1)) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= ZIRAK PLUS + TEACH ================= --}}
    <section class="wrap grid gap-5 pb-14 lg:grid-cols-[1.2fr_1fr] lg:pb-16">
        @if ($planOn)
            <div class="flex flex-col gap-3 rounded-2xl bg-brand-600 p-8 text-white sm:p-9">
                <div class="text-sm font-extrabold uppercase tracking-wider text-white/85">{{ __('app.plan.name') }}</div>
                <div class="text-2xl font-black leading-snug sm:text-3xl">{{ __('app.home2.plus_title', ['price' => $planPrice, 'days' => $planDays]) }}</div>
                <p class="leading-7 text-white/90">{{ __('app.home2.plus_text') }}</p>
                <a href="{{ route('plans') }}" class="btn-accent mt-2 self-start rounded-xl px-6 py-3 font-extrabold">{{ __('app.plan.subscribe') }}</a>
            </div>
        @endif
        <div id="teach" class="flex flex-col gap-3 rounded-2xl bg-accent-100 p-8 sm:p-9">
            <div class="text-sm font-extrabold uppercase tracking-wider text-brand-600">{{ __('app.home2.teachers_menu') }}</div>
            <div class="text-2xl font-black leading-snug sm:text-3xl">{{ __('app.home2.teach_title') }}</div>
            <p class="leading-7 text-muted">{{ __('app.home2.teach_text') }}</p>
            <a href="{{ auth()->check() ? route('teach.apply') : route('register', ['as' => 'teacher']) }}" class="btn-primary mt-2 self-start rounded-xl px-6 py-3 font-bold">{{ __('app.home2.apply') }}</a>
        </div>
    </section>

    {{-- ================= QUESTIONS (also printed as FAQ structured data) ================= --}}
    <section id="faq" class="scroll-mt-24 border-t border-line bg-white">
        <div class="wrap grid gap-8 section-y lg:grid-cols-[0.7fr_1.3fr] lg:gap-10 lg:py-16">
            <div class="order-2 lg:sticky lg:top-24 lg:order-none lg:self-start">
                <div class="overflow-hidden rounded-3xl bg-brand-600 text-white">
                    <x-faq-art class="mx-auto block h-auto w-full max-w-[300px] px-6 pt-7 lg:max-w-none" />
                    <div class="flex flex-col gap-2 p-7 pt-5">
                        <div class="text-xl font-black leading-snug">{{ __('app.faq.side_title') }}</div>
                        <p class="leading-7 text-white/90">{{ __('app.faq.side_text') }}</p>
                        @if ($telegram)
                            <a href="{{ $telegram }}" rel="noopener" class="btn-accent mt-2 flex items-center gap-2 self-start rounded-xl px-5 py-3 font-extrabold"><x-svg-icon name="send" :size="17" />{{ __('app.home2.help_btn') }}</a>
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <h2 class="mb-6 text-3xl font-black">{{ __('app.faq.title') }}</h2>
                <div class="flex flex-col gap-3">
                    @foreach (\App\Support\Faq::items() as $i => $item)
                        <details class="group rounded-2xl border border-line bg-white px-5 transition-colors open:border-brand-600 open:bg-brand-50 hover:border-brand-600" @if ($i === 0) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-3 py-4 text-ink [&::-webkit-details-marker]:hidden">
                                <h3 class="flex-1 text-[17px] font-extrabold leading-7">{{ $item['q'] }}</h3>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600 transition group-open:rotate-45 group-open:bg-brand-600 group-open:text-white">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                </span>
                            </summary>
                            <p class="pb-5 leading-8 text-muted">{{ $item['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================= HELP ================= --}}
    @if ($telegram)
        <section class="bg-brand-800 text-white">
            <div class="wrap flex flex-wrap items-center gap-6 py-10">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-brand-600"><x-svg-icon name="chat" :size="28" /></span>
                <div class="min-w-0 flex-1">
                    <div class="text-2xl font-black">{{ __('app.home2.help_title') }}</div>
                    <div class="mt-1 text-white/85">{{ __('app.home2.help_text') }}</div>
                </div>
                <a href="{{ $telegram }}" rel="noopener" class="flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 font-bold text-brand-700 hover:bg-brand-50"><x-svg-icon name="send" :size="18" />{{ __('app.home2.help_btn') }}</a>
            </div>
        </section>
    @endif

    <x-site-footer />
</x-layouts.app>
