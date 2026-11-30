@php($user = auth()->user())
@php($avg = $myCourses->isNotEmpty() ? (int) round($myCourses->avg(fn ($r) => $r['state']['percent'])) : 0)
@php($trend = fn (?int $n) => $n === null ? null : ($n > 0 ? '+'.n($n) : n($n)))
<x-layouts.app>
    <div class="wrap flex flex-col gap-5 py-5 lg:py-7">

        {{-- Asked once, some weeks after the first certificate --}}
        @if ($askOutcome ?? false)
            <form method="POST" action="{{ route('outcome.store') }}" class="flex flex-col gap-4 rounded-2xl border border-accent-400 bg-accent-100 p-5">
                @csrf
                <div>
                    <h2 class="text-xl font-black text-ink">{{ __('app.outcome.title') }}</h2>
                    <p class="mt-1 max-w-3xl leading-7 text-slate-700">{{ __('app.outcome.text') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\Outcome::STATUSES as $status)
                        <label class="cursor-pointer"><input type="radio" name="status" value="{{ $status }}" required class="peer sr-only"><span class="block rounded-full border border-line bg-white px-4 py-2 font-bold text-ink peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600">{{ __('app.outcome.'.$status) }}</span></label>
                    @endforeach
                </div>
                <label class="flex items-start gap-3"><input type="checkbox" name="earned" value="1" class="mt-1 h-5 w-5 accent-brand-600"><span class="font-semibold text-ink">{{ __('app.outcome.earned') }}</span></label>
                <button class="btn-primary self-start rounded-xl px-6 py-3 font-extrabold">{{ __('app.outcome.save') }}</button>
            </form>
        @endif

        {{-- Stat cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            <x-stat-card icon="book" tint="bg-brand-50" ink="text-brand-600" :label="__('app.dash.stat_lessons')" :value="n($stats['lessons_total'])"
                :trend="$stats['lessons_trend']" :trend-text="__('app.dash.vs_week', ['n' => $trend($stats['lessons_trend'])])" />
            <x-stat-card icon="check" tint="bg-emerald-50" ink="text-emerald-700" :label="__('app.dash.stat_accuracy')" :value="$stats['accuracy'] === null ? '—' : pct($stats['accuracy'])"
                :trend="$stats['accuracy_trend']" :trend-text="$stats['accuracy'] === null ? __('app.dash.no_practice') : ($stats['accuracy_trend'] === null ? null : __('app.dash.vs_week', ['n' => $trend($stats['accuracy_trend'])]))" />
            <x-stat-card icon="flame" tint="bg-orange-50" ink="text-orange-600" :label="__('app.dash.stat_streak')" :value="n($streak)"
                :trend-text="__('app.dash.days_active', ['n' => n($stats['active_days'])])" />
            <x-stat-card icon="award" tint="bg-accent-100" ink="text-amber-700" :label="__('app.dash.stat_certs')" :value="n($stats['certificates'])"
                :trend-text="$stats['certificates'] ? null : __('app.dash.certs_hint')" />
        </div>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="flex min-w-0 flex-col gap-5">
                {{-- Today: where to continue, and three small steps --}}
                <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                    <h1 class="text-xl font-black sm:text-2xl">{{ __('app.dash.welcome', ['name' => $user->displayName()]) }}</h1>
                    @if ($next)
                        @php($step = $next['state']['next'])
                        @php([$soft] = $next['course']->category->palette())
                        <div class="mt-4 flex flex-col gap-4 rounded-2xl bg-brand-50 p-4 sm:flex-row sm:items-center">
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-white"><x-subject-art :category="$next['course']->category" :size="40" /></span>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-brand-700">{{ __('app.learn.resume') }}</div>
                                <div class="text-lg font-black leading-snug"><bdi>{{ $next['course']->title }}</bdi></div>
                                <div class="text-sm text-slate-700">{{ __('app.learn.next', ['step' => __('app.chapter.'.$step['tab'])]) }}{{ sep() }}<bdi>{{ $step['chapter']->title }}</bdi></div>
                                <div class="mt-2 flex items-center gap-2"><x-progress :value="$next['state']['percent']" class="max-w-xs" track="#fff" /><span class="text-xs font-bold text-slate-600">{{ pct($next['state']['percent']) }}</span></div>
                            </div>
                            <a href="{{ route('chapters.show', [$next['course'], $step['chapter'], $step['tab']]) }}" class="btn-primary flex items-center justify-center gap-2 rounded-xl px-6 py-3 font-extrabold"><x-svg-icon name="play" :size="16" />{{ __('app.course.continue') }}</a>
                        </div>
                    @elseif ($myCourses->isEmpty())
                        <div class="mt-4 rounded-2xl bg-brand-50 p-5">
                            <h2 class="text-lg font-black">{{ __('app.learn.empty_title') }}</h2>
                            <p class="mt-1 max-w-xl leading-7 text-slate-700">{{ __('app.learn.empty_text') }}</p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a href="{{ route('levels') }}" class="btn-primary rounded-xl px-5 py-2.5 font-extrabold">{{ __('app.learn.see_levels') }}</a>
                                <a href="{{ route('catalog') }}" class="btn-outline rounded-xl px-5 py-2.5 font-extrabold">{{ __('app.learn.browse') }}</a>
                            </div>
                        </div>
                    @endif

                    <div class="mt-5">
                        <h2 class="font-black">{{ __('app.learn.today_title') }}</h2>
                        <p class="text-sm text-slate-600">{{ __('app.learn.today_text') }}</p>
                        <ol class="mt-3 grid gap-2 sm:grid-cols-3">
                            @foreach ($todo as [$key, $done, $url])
                                <li>
                                    <a href="{{ $url }}" @class(['flex h-full items-center gap-3 rounded-xl border px-3 py-3 text-sm font-bold', 'border-emerald-200 bg-emerald-50 text-emerald-900' => $done, 'border-line bg-white text-ink hover:border-brand-600' => ! $done])>
                                        <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full', 'bg-emerald-600 text-white' => $done, 'border-2 border-slate-300 text-slate-500' => ! $done])>@if ($done)<x-svg-icon name="check" :size="15" />@else{{ n($loop->iteration) }}@endif</span>
                                        <span class="min-w-0">{{ __('app.learn.todo_'.$key) }}@if ($done)<span class="block text-xs font-semibold text-emerald-700">{{ __('app.learn.todo_done') }}</span>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>

                {{-- Badges earned so far --}}
                @if (! empty($badges))
                    <section class="rounded-2xl border border-line bg-white p-5">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="text-lg font-black">{{ __('app.badges.title') }}</h2>
                            @if (! empty($newBadges))<span class="rounded-full bg-accent-400 px-3 py-1 text-xs font-extrabold text-accent-900">{{ __('app.badges.new') }}</span>@endif
                        </div>
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($badges as $badge)
                                @php([$icon, $tone] = \App\Support\Badges::ALL[$badge] ?? ['award', 'bg-accent-400 text-accent-900'])
                                <li class="flex items-center gap-2 rounded-full py-1.5 ps-1.5 pe-3.5 text-sm font-bold {{ $tone }}" @if (! str_starts_with($badge, 'month:')) title="{{ __('app.badges.'.$badge.'_how') }}" @endif><span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/70"><x-svg-icon :name="$icon" :size="15" /></span>{{ \App\Support\Badges::name($badge) }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- Levels the learner joined: move between them at any time --}}
                @if (($myLevels ?? collect())->isNotEmpty())
                    <section class="rounded-2xl border border-line bg-white p-5">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="text-lg font-black">{{ __('app.levels.my_levels') }}</h2>
                            <a href="{{ route('levels') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('app.levels.join_another') }}</a>
                        </div>
                        <ul class="flex flex-col gap-2">
                            @foreach ($myLevels as $level)
                                <li class="flex items-center gap-3 rounded-xl border border-line px-3 py-2.5">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-600 font-black text-white">{{ n($level->number) }}</span>
                                    <span class="min-w-0 flex-1"><span class="block truncate font-extrabold">{{ $level->text('title') }}</span><span class="text-sm text-muted">{{ ! $level->isOpen() ? __('app.levels.status_soon') : ($level->joinedBy($user) ? __('app.join.enrolled_tag') : __('app.learn.need_plus')) }}</span></span>
                                    <a href="{{ $level->joinedBy($user) ? $level->continueUrl() : $level->url() }}" @class(['shrink-0 rounded-lg px-4 py-2 text-sm font-extrabold', 'btn-primary' => $level->joinedBy($user) && $level->isOpen(), 'btn-outline' => ! ($level->joinedBy($user) && $level->isOpen())])>{{ $level->joinedBy($user) && $level->isOpen() ? __('app.levels.continue') : __('app.levels.view', ['n' => n($level->number)]) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- My courses --}}
                @if ($myCourses->isNotEmpty())
                    <x-panel :title="__('app.learn.title')" icon="book" :link="route('classes')" :link-text="__('app.learn.all_classes')">
                        <div class="flex flex-col divide-y divide-slate-100">
                            @foreach ($myCourses as $row)
                                @php([$soft] = $row['course']->category->palette())
                                <a href="{{ route('courses.continue', $row['course']) }}" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl" style="background: {{ $soft }}"><x-subject-art :category="$row['course']->category" :size="32" /></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-bold"><bdi>{{ $row['course']->title }}</bdi></div>
                                        <div class="mt-1.5 flex items-center gap-2"><x-progress :value="$row['state']['percent']" class="max-w-48" /><span class="text-xs font-bold text-slate-500">{{ pct($row['state']['percent']) }}</span></div>
                                    </div>
                                    <x-svg-icon name="forward" :size="18" class="text-slate-300" />
                                </a>
                            @endforeach
                        </div>
                    </x-panel>
                @endif

                {{-- This week --}}
                @php($max = max(1, $stats['week']->max('count')))
                <x-panel :title="__('app.dash.activity')" icon="calendar">
                    <p class="-mt-2 mb-4 text-sm text-slate-500">{{ __('app.dash.activity_hint') }}</p>
                    <div class="flex h-36 items-end gap-1 sm:gap-4">
                        @foreach ($stats['week'] as $day)
                            @php($isToday = $day['date']->isToday())
                            <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                                <span class="text-xs font-bold text-slate-500">{{ $day['count'] ? n($day['count']) : '' }}</span>
                                <div class="flex h-24 w-full items-end justify-center">
                                    <div @class(['w-full max-w-10 rounded-t-lg', 'bg-brand-gradient' => $day['count'], 'bg-slate-100' => ! $day['count']]) style="height: {{ $day['count'] ? max(10, 100 * $day['count'] / $max) : 8 }}%"></div>
                                </div>
                                <span @class(['max-w-full truncate rounded-md px-1 text-[10px] sm:px-1.5 sm:text-xs', 'bg-brand-600 font-bold text-white' => $isToday, 'text-slate-500' => ! $isToday])>{{ $day['date']->translatedFormat('D') }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-panel>
            </div>

            {{-- Right column --}}
            <div class="flex flex-col gap-5">
                @if ($planEnabled)
                    <section @class(['rounded-2xl border p-5', 'border-brand-600 bg-white' => $planEndsAt, 'border-line bg-white' => ! $planEndsAt])>
                        <div class="flex items-center gap-3">
                            <span @class(['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', 'bg-brand-600 text-white' => $planEndsAt, 'bg-brand-50 text-brand-600' => ! $planEndsAt])><x-svg-icon name="sparkle" :size="20" /></span>
                            <div class="min-w-0 flex-1">
                                <h2 class="font-black">{{ __('app.plan.name') }}</h2>
                                <p class="text-sm leading-6 text-slate-600">{{ $planEndsAt ? __('app.plan.active_until', ['date' => n($planEndsAt->translatedFormat('j F Y'))]) : __('app.plan.profile_none') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('subscription') }}" @class(['mt-3 block rounded-xl px-4 py-2.5 text-center text-sm font-extrabold', 'btn-outline' => $planEndsAt, 'btn-primary' => ! $planEndsAt])>{{ $planEndsAt ? __('app.learn.manage') : __('app.plan.see_plan') }}</a>
                    </section>
                @endif
                <x-panel :title="__('app.dash.progress_title')" icon="chart">
                    <div class="flex items-center gap-4">
                        <x-ring :value="$avg" />
                        <p class="text-sm leading-7 text-slate-600">{{ __('app.dash.progress_text', ['n' => n($myCourses->count())]) }}</p>
                    </div>
                </x-panel>
                <x-panel :title="__('app.dash.accuracy_title')" icon="check">
                    <div class="flex items-center gap-4">
                        <x-ring :value="$stats['accuracy'] ?? 0" />
                        <p class="text-sm leading-7 text-slate-600">{{ $stats['accuracy'] === null ? __('app.dash.accuracy_empty') : __('app.dash.accuracy_text', ['n' => n($stats['answered'])]) }}</p>
                    </div>
                </x-panel>
                @if ($weak->isNotEmpty())
                    <x-panel :title="__('app.home.weak_topics')" icon="pencil" :link="route('report')" :link-text="__('app.home.full_report')">
                        <div class="flex flex-col gap-2">
                            @foreach ($weak as $topic)
                                <a href="{{ route('chapters.show', [$topic['chapter']->course, $topic['chapter'], 'practice']) }}" class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm hover:bg-brand-50">
                                    <span class="truncate font-semibold">{{ $topic['chapter']->title }}</span>
                                    <span @class(['shrink-0 rounded-full px-2 py-0.5 text-xs font-bold', 'bg-amber-100 text-amber-800' => $topic['percent'] < 70, 'bg-emerald-100 text-emerald-800' => $topic['percent'] >= 70])>{{ pct($topic['percent']) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </x-panel>
                @endif
                <x-panel :title="__('app.home.subjects')" icon="grid" :link="route('catalog')" :link-text="__('app.dash.see_all')">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($categories as $category)
                            @php([$soft, , $dark] = $category->palette())
                            <a href="{{ route('catalog.category', $category) }}" class="flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold" style="background: {{ $soft }}; color: {{ $dark }}">{{ $category->name() }}</a>
                        @endforeach
                    </div>
                </x-panel>
            </div>
        </div>

        @if ($featured->isNotEmpty())
            <section>
                <div class="mb-3 flex items-baseline justify-between">
                    <h2 class="text-lg font-black">{{ __('app.home.featured') }}</h2>
                    <a href="{{ route('catalog') }}" class="text-sm font-semibold text-brand-600">{{ __('app.dash.see_all') }}</a>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:gap-4">
                    @foreach ($featured as $course)
                        <x-course-card :course="$course" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
