{{-- The first thing a new student of a class sees: a small celebration, then exactly what to do next. --}}
@php
    $first = $state['next'];
    $startUrl = $first ? route('chapters.show', [$course, $first['chapter'], $first['tab']]) : route('courses.show', $course);
    $teacherName = $course->teacher?->publicName() ?? $course->instructor_name;
@endphp
<x-layouts.app :title="__('app.join.welcome_kicker')">
    <style>
        @media (prefers-reduced-motion: no-preference) {
            .confetti > * { animation: confetti-drop .9s cubic-bezier(.2,.7,.3,1) both; transform-box: fill-box; transform-origin: center; }
            .confetti > :nth-child(2n) { animation-delay: .12s } .confetti > :nth-child(3n) { animation-delay: .24s } .confetti > :nth-child(5n) { animation-delay: .36s }
            .medal { animation: medal-in .6s cubic-bezier(.2,1.4,.4,1) both; transform-box: fill-box; transform-origin: center; }
            @keyframes confetti-drop { from { opacity: 0; transform: translateY(-26px) rotate(-40deg) } to { opacity: 1; transform: none } }
            @keyframes medal-in { from { opacity: 0; transform: scale(.6) } to { opacity: 1; transform: none } }
        }
    </style>
    <div class="wrap py-6 lg:py-10">
        <div class="mx-auto flex max-w-3xl flex-col gap-5">
            <section class="overflow-hidden rounded-3xl border border-brand-100 bg-white text-center">
                <div class="bg-brand-50 px-5 pb-2 pt-6">
                    <svg viewBox="0 0 320 150" class="mx-auto h-36 w-auto sm:h-40" role="img" aria-label="{{ __('app.join.welcome_kicker') }}">
                        <g class="confetti">
                            <rect x="38" y="30" width="14" height="8" rx="2" fill="#FFC83D" transform="rotate(-20 45 34)"/>
                            <circle cx="78" cy="72" r="6" fill="#4B2A99"/>
                            <rect x="58" y="108" width="12" height="12" rx="3" fill="#B9A6EE" transform="rotate(18 64 114)"/>
                            <path d="M96 22l5 10 10 2-8 7 2 10-9-5-9 5 2-10-8-7 10-2z" fill="#FFC83D"/>
                            <circle cx="30" cy="84" r="4" fill="#7A5BD6"/>
                            <rect x="262" y="26" width="14" height="8" rx="2" fill="#4B2A99" transform="rotate(24 269 30)"/>
                            <circle cx="244" cy="74" r="6" fill="#FFC83D"/>
                            <rect x="252" y="108" width="12" height="12" rx="3" fill="#7A5BD6" transform="rotate(-16 258 114)"/>
                            <path d="M224 20l4 8 9 2-7 6 2 9-8-4-8 4 2-9-7-6 9-2z" fill="#B9A6EE"/>
                            <circle cx="292" cy="88" r="4" fill="#4B2A99"/>
                        </g>
                        <g class="medal">
                            <path d="M138 78l-14 52 24-12 12 22 12-22 24 12-14-52z" fill="#7A5BD6"/>
                            <circle cx="160" cy="62" r="46" fill="#FFC83D"/>
                            <circle cx="160" cy="62" r="35" fill="#fff"/>
                            <path d="m144 62 12 12 22-24" fill="none" stroke="#4B2A99" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>
                    </svg>
                </div>
                <div class="px-5 pb-6 pt-4 sm:px-8">
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1.5 text-sm font-extrabold text-emerald-800"><x-svg-icon name="check" :size="15" />{{ __('app.join.welcome_kicker') }}</div>
                    <h1 class="mt-3 text-2xl font-black sm:text-3xl">{{ __('app.join.welcome_title', ['name' => auth()->user()->displayName()]) }}</h1>
                    <p class="mt-3 text-lg font-extrabold leading-snug text-brand-700">
                        @if ($level){{ __('app.levels.level_n', ['n' => n($level->number)]) }}{{ sep() }}@endif<bdi>{{ $course->title }}</bdi>
                    </p>
                    <p class="mx-auto mt-2 max-w-xl leading-7 text-slate-600">{{ $first ? __('app.join.welcome_text') : __('app.learn.no_lessons_text') }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-600">{{ __('app.join.meta', ['chapters' => n($course->chapters->count()), 'lessons' => n($lessonCount)]) }}@if ($onPlan){{ sep() }}{{ __('app.join.included') }}@endif</p>
                    <div class="mt-5 flex flex-col items-stretch justify-center gap-3 sm:flex-row">
                        @if ($first)
                            <a href="{{ $startUrl }}" class="btn-primary flex items-center justify-center gap-2 rounded-xl px-7 py-4 text-lg font-extrabold"><x-svg-icon name="play" :size="18" />{{ __('app.join.start') }}</a>
                        @endif
                        <a href="{{ route('community.show', $course) }}" class="btn-outline flex items-center justify-center gap-2 rounded-xl px-6 py-4 font-extrabold"><x-svg-icon name="chat" :size="18" />{{ __('app.join.hello') }}</a>
                    </div>
                </div>
            </section>

            @if ($course->welcome_note)
                <section class="rounded-2xl border border-line bg-white p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><x-svg-icon name="user" :size="22" /></span>
                        <div><div class="text-sm font-bold text-brand-700">{{ __('app.learn.welcome_from') }}</div>@if ($teacherName)<div class="font-black">{{ $teacherName }}</div>@endif</div>
                    </div>
                    <div @content($course) class="mt-3 whitespace-pre-line leading-8 text-slate-800">{{ $course->welcome_note }}</div>
                </section>
            @endif

            <section class="rounded-2xl border border-line bg-white p-5" aria-label="{{ __('app.join.welcome_text') }}">
                <ol class="grid gap-4 sm:grid-cols-3">
                    @foreach ([['play', 'step1', []], ['pencil', 'step2', []], ['award', 'step3', ['mark' => pct(config('zirak.pass_mark'))]]] as $i => [$icon, $key, $args])
                        <li class="flex gap-3 sm:flex-col">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-svg-icon :name="$icon" :size="20" /></span>
                            <div><div class="font-extrabold">{{ n($i + 1) }}. {{ __('app.join.'.$key.'_t') }}</div><p class="mt-1 text-sm leading-6 text-slate-600">{{ __('app.join.'.$key, $args) }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layouts.app>
