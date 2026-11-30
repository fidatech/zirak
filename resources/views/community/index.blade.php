<x-layouts.app :title="__('app.community.title')">
    <div class="wrap flex flex-col gap-6 py-6 lg:py-8">
        <header class="max-w-3xl">
            <h1 class="text-2xl font-black sm:text-3xl">{{ __('app.community.title') }}</h1>
            <p class="mt-1.5 leading-7 text-slate-600">{{ __('app.community.intro') }}</p>
        </header>

        <section aria-labelledby="co-mine" class="flex flex-col gap-3">
            <h2 id="co-mine" class="text-lg font-black">{{ __('app.community.yours') }} <span class="text-slate-400">{{ n($mine->count()) }}</span></h2>
            @forelse ($mine as $course)
                @php($info = $last[$course->id] ?? null)
                @php($level = $levels->get($course->id))
                <a href="{{ route('community.show', $course) }}" class="flex items-center gap-4 rounded-2xl border border-line bg-white p-4 transition hover:border-brand-600">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white"><x-svg-icon name="chat" :size="24" /></span>
                    <span class="min-w-0 flex-1">
                        @if ($level)<span class="block text-xs font-extrabold text-brand-700">{{ __('app.levels.level_n', ['n' => n($level->number)]) }}</span>@endif
                        <span class="block truncate text-lg font-extrabold"><bdi>{{ $course->title }}</bdi></span>
                        <span class="text-sm text-slate-600">{{ __('app.community.n_messages', ['n' => n((int) ($info->total ?? 0))]) }}@if ($info?->latest){{ sep() }}{{ \Illuminate\Support\Carbon::parse($info->latest)->diffForHumans() }}@endif</span>
                    </span>
                    <span class="btn-primary shrink-0 rounded-lg px-4 py-2 text-sm font-extrabold">{{ __('app.community.open_room') }}</span>
                </a>
            @empty
                <p class="rounded-2xl border border-dashed border-line bg-white p-5 font-semibold text-slate-700">{{ __('app.community.no_rooms') }}</p>
            @endforelse
        </section>

        @if ($others->isNotEmpty())
            <section aria-labelledby="co-others" class="flex flex-col gap-3">
                <div><h2 id="co-others" class="text-lg font-black">{{ __('app.community.others') }} <span class="text-slate-400">{{ n($others->count()) }}</span></h2><p class="text-sm leading-6 text-slate-600">{{ __('app.community.locked_hint') }}</p></div>
                <ul class="grid gap-3 lg:grid-cols-2">
                    @foreach ($others as $course)
                        @php($level = $levels->get($course->id))
                        <li class="flex min-w-0 items-center gap-3 rounded-2xl border border-line bg-white p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500"><x-svg-icon name="lock" :size="20" /></span>
                            <span class="min-w-0 flex-1">
                                @if ($level)<span class="block text-xs font-extrabold text-slate-600">{{ __('app.levels.level_n', ['n' => n($level->number)]) }}</span>@endif
                                <span class="block truncate font-extrabold"><bdi>{{ $course->title }}</bdi></span>
                                <span class="text-sm text-slate-600">{{ __('app.community.members', ['n' => n($course->enrollments_count)]) }}</span>
                            </span>
                            <a href="{{ $level ? $level->url() : route('courses.show', $course) }}" class="btn-outline shrink-0 rounded-lg px-3.5 py-2 text-sm font-extrabold">{{ __('app.community.enroll_to_join') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
