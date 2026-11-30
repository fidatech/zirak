<x-layouts.app :title="__('app.community.title')">
    <div class="wrap flex flex-col gap-5 py-6">
        <div>
            <h1 class="text-2xl font-black">{{ __('app.community.title') }}</h1>
            <p class="mt-1 max-w-3xl leading-7 text-muted">{{ __('app.community.intro') }}</p>
        </div>
        @forelse ($courses as $course)
            @php($info = $last[$course->id] ?? null)
            <a href="{{ route('community.show', $course) }}" class="flex items-center gap-4 rounded-2xl border border-line bg-white p-4 transition hover:border-brand-600">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-svg-icon name="chat" :size="24" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-lg font-extrabold"><bdi>{{ $course->title }}</bdi></span>
                    <span class="text-sm text-muted">{{ __('app.community.n_messages', ['n' => n((int) ($info->total ?? 0))]) }}@if ($info?->latest){{ sep() }}{{ \Illuminate\Support\Carbon::parse($info->latest)->diffForHumans() }}@endif</span>
                </span>
                <span class="btn-primary shrink-0 rounded-lg px-4 py-2 text-sm font-extrabold">{{ __('app.community.open_room') }}</span>
            </a>
        @empty
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-line bg-white p-10 text-center">
                <x-svg-icon name="chat" :size="36" class="text-muted" />
                <p class="text-lg font-bold">{{ __('app.community.no_rooms') }}</p>
                <a href="{{ route('levels') }}" class="btn-primary rounded-xl px-5 py-3 font-extrabold">{{ __('app.nav.all_levels') }}</a>
            </div>
        @endforelse
    </div>
</x-layouts.app>
