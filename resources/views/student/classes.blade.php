@php($empty = $active->isEmpty() && $finished->isEmpty() && $locked->isEmpty() && $waiting->isEmpty() && $needAccess->isEmpty())
<x-layouts.app :title="__('app.learn.title')">
    <div class="wrap flex flex-col gap-6 py-6 lg:py-8">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div class="max-w-2xl">
                <h1 class="text-2xl font-black sm:text-3xl">{{ __('app.learn.title') }}</h1>
                <p class="mt-1.5 leading-7 text-slate-600">{{ __('app.learn.intro') }}</p>
            </div>
            @unless ($empty)
                <a href="{{ route('levels') }}" class="btn-outline rounded-xl px-4 py-2.5 text-sm font-extrabold">{{ __('app.learn.add') }}</a>
            @endunless
        </header>

        @if ($empty)
            <section class="rounded-2xl border border-line bg-white p-6 text-center sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-svg-icon name="book" :size="28" /></span>
                <h2 class="mt-4 text-xl font-black">{{ __('app.learn.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-md leading-7 text-slate-600">{{ __('app.learn.empty_text') }}</p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('levels') }}" class="btn-primary rounded-xl px-5 py-3 font-extrabold">{{ __('app.learn.see_levels') }}</a>
                    <a href="{{ route('catalog') }}" class="btn-outline rounded-xl px-5 py-3 font-extrabold">{{ __('app.learn.browse') }}</a>
                </div>
            </section>
        @endif

        @if ($active->isNotEmpty())
            <section aria-labelledby="cl-active" class="flex flex-col gap-3">
                <h2 id="cl-active" class="text-lg font-black">{{ __('app.learn.active') }} <span class="text-slate-400">{{ n($active->count()) }}</span></h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($active as $row)
                        @php([$soft] = $row['course']->category->palette())
                        @php($step = $row['state']['next'])
                        <article class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-4 sm:p-5">
                            <div class="flex items-start gap-3">
                                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl" style="background: {{ $soft }}"><x-subject-art :category="$row['course']->category" :size="36" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-extrabold leading-snug"><a href="{{ route('courses.continue', $row['course']) }}" class="hover:text-brand-700"><bdi>{{ $row['course']->title }}</bdi></a></h3>
                                    <span @class(['mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-bold', 'bg-brand-50 text-brand-700' => $row['with_plan'], 'bg-emerald-50 text-emerald-800' => ! $row['with_plan']])>{{ $row['with_plan'] ? __('app.learn.with_plus') : __('app.learn.kept') }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center gap-2"><x-progress :value="$row['state']['percent']" /><span class="shrink-0 text-sm font-bold text-slate-600">{{ pct($row['state']['percent']) }}</span></div>
                                @unless ($step)
                                    <p class="mt-2 text-sm font-semibold text-slate-700">{{ __('app.learn.no_lessons_title') }}</p>
                                @endunless
                                @if ($step)
                                    <p class="mt-2 text-sm text-slate-600">{{ __('app.learn.next', ['step' => __('app.chapter.'.$step['tab'])]) }}{{ sep() }}<bdi>{{ $step['chapter']->title }}</bdi></p>
                                @endif
                            </div>
                            <div class="mt-auto flex flex-wrap items-center gap-2">
                                @if ($step)
                                    <a href="{{ route('chapters.show', [$row['course'], $step['chapter'], $step['tab']]) }}" class="btn-primary flex items-center gap-2 rounded-xl px-5 py-2.5 font-extrabold"><x-svg-icon name="play" :size="16" />{{ __('app.learn.continue') }}</a>
                                @endif
                                <a href="{{ route('community.show', $row['course']) }}" class="flex items-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:border-brand-600 hover:text-brand-700"><x-svg-icon name="chat" :size="16" />{{ __('app.learn.community') }}</a>
                                <a href="{{ route('courses.show', $row['course']) }}" class="rounded-xl px-3 py-2.5 text-sm font-bold text-brand-700 hover:underline">{{ __('app.learn.class_page') }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($needAccess->isNotEmpty())
            <section aria-labelledby="cl-need" class="flex flex-col gap-3">
                <div><h2 id="cl-need" class="text-lg font-black">{{ __('app.learn.need_plus') }}</h2><p class="text-sm leading-6 text-slate-600">{{ __('app.learn.need_plus_text') }}</p></div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($needAccess as $level)
                        <li class="flex min-w-0 items-center gap-3 rounded-2xl border border-line bg-white p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent-100 font-black text-accent-900">{{ n($level->number) }}</span>
                            <span class="min-w-0 flex-1"><span class="block truncate font-extrabold">{{ $level->text('title') }}</span><span class="text-sm text-slate-600">{{ $level->priceLabel() }}</span></span>
                            <a href="{{ route('courses.join', $level->course) }}" class="btn-primary shrink-0 rounded-lg px-4 py-2 text-sm font-extrabold">{{ __('app.levels.enroll_btn', ['n' => n($level->number)]) }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($waiting->isNotEmpty())
            <section aria-labelledby="cl-waiting" class="flex flex-col gap-3">
                <div><h2 id="cl-waiting" class="text-lg font-black">{{ __('app.learn.waiting') }}</h2><p class="text-sm text-slate-600">{{ __('app.learn.waiting_text') }}</p></div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($waiting as $level)
                        <li class="flex min-w-0 items-center gap-3 rounded-2xl border border-line bg-white p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 font-black text-brand-700">{{ n($level->number) }}</span>
                            <span class="min-w-0 flex-1"><span class="block truncate font-extrabold">{{ $level->text('title') }}</span><span class="text-sm text-slate-600">{{ __('app.levels.status_soon') }}</span></span>
                            <a href="{{ $level->url() }}" class="shrink-0 text-sm font-bold text-brand-700 hover:underline">{{ __('app.levels.view', ['n' => n($level->number)]) }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($locked->isNotEmpty())
            <section aria-labelledby="cl-locked" class="flex flex-col gap-3 rounded-2xl border border-accent-400 bg-accent-100 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="max-w-2xl"><h2 id="cl-locked" class="text-lg font-black text-ink">{{ __('app.learn.locked') }}</h2><p class="text-sm leading-6 text-slate-700">{{ __('app.learn.locked_text') }}</p></div>
                    @if ($planEnabled)<a href="{{ route('subscription') }}" class="btn-primary rounded-xl px-5 py-2.5 font-extrabold">{{ __('app.learn.renew') }}</a>@endif
                </div>
                <ul class="flex flex-col gap-2">
                    @foreach ($locked as $row)
                        <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                            <x-svg-icon name="lock" :size="18" class="shrink-0 text-slate-500" />
                            <span class="min-w-0 flex-1 truncate font-bold"><bdi>{{ $row['course']->title }}</bdi></span>
                            <span class="shrink-0 text-sm font-bold text-slate-600">{{ pct($row['state']['percent']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($finished->isNotEmpty())
            <section aria-labelledby="cl-done" class="flex flex-col gap-3">
                <h2 id="cl-done" class="text-lg font-black">{{ __('app.learn.finished') }} <span class="text-slate-400">{{ n($finished->count()) }}</span></h2>
                <ul class="flex flex-col gap-2">
                    @foreach ($finished as $row)
                        <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-white p-4">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-svg-icon name="check" :size="20" /></span>
                            <span class="min-w-0 flex-1 font-extrabold"><bdi>{{ $row['course']->title }}</bdi></span>
                            @if ($row['certificate'])
                                <a href="{{ route('certificates.show', $row['certificate']) }}" class="flex items-center gap-2 rounded-xl bg-accent-400 px-4 py-2 text-sm font-extrabold text-accent-900"><x-svg-icon name="award" :size="16" />{{ __('app.learn.certificate') }}</a>
                            @endif
                            <a href="{{ route('courses.show', $row['course']) }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('app.learn.review') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
