<x-public-page :title="__('app.stories.title')">
    <section class="bg-brand-600 text-white">
        <div class="wrap section-y">
            <div class="max-w-3xl">
                <span class="rounded-lg bg-accent-400 px-3 py-1 text-sm font-extrabold text-accent-900">{{ __('app.stories.kicker') }}</span>
                <h1 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">{{ __('app.stories.title') }}</h1>
                <p class="mt-4 text-lg leading-8 text-white/90">{{ __('app.stories.lead') }}</p>
                <a href="{{ route('stories.create') }}" class="btn-accent mt-6 inline-flex items-center gap-2 rounded-xl px-6 py-3.5 font-extrabold">{{ __('app.stories.share_btn') }}<x-svg-icon name="forward" :size="17" /></a>
            </div>
        </div>
    </section>
    <section class="bg-ground">
        <div class="wrap section-y">
            @if ($stories->isEmpty())
                <p class="rounded-2xl border border-dashed border-line bg-white p-10 text-center text-lg text-muted">{{ __('app.stories.empty') }}</p>
            @else
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($stories as $story)<x-story-card :story="$story" />@endforeach
                </div>
                <div class="mt-8">{{ $stories->links() }}</div>
            @endif
        </div>
    </section>
</x-public-page>
