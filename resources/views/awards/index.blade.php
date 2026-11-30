<x-public-page :title="__('app.awards.title')">
    <section class="border-b border-line bg-white">
        <div class="wrap section-y">
            <div class="max-w-2xl">
                <h1 class="text-3xl font-black leading-tight sm:text-4xl">{{ __('app.awards.title') }}</h1>
                <p class="mt-3 text-lg leading-8 text-slate-600">{{ __('app.awards.text') }}</p>
            </div>
        </div>
    </section>
    <div class="wrap section-y flex flex-col gap-8">
        @forelse ($months as $i => $month)
            <section aria-labelledby="aw-{{ $i }}">
                <h2 id="aw-{{ $i }}" class="mb-3 text-xl font-black">{{ n($month['month']->translatedFormat('F Y')) }}</h2>
                <ol class="grid gap-3 sm:grid-cols-3">
                    @foreach ($month['winners'] as [$rank, $winner])
                        <li @class(['flex items-center gap-3 rounded-2xl border p-4', 'border-accent-400 bg-accent-100' => $rank === 1, 'border-line bg-white' => $rank !== 1])>
                            <span @class(['flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-lg font-black', 'bg-accent-400 text-accent-900' => $rank === 1, 'bg-brand-50 text-brand-700' => $rank !== 1])>{{ n($rank) }}</span>
                            <span class="min-w-0"><span class="block truncate font-extrabold text-ink">{{ $winner->publicName() }}</span><span class="text-sm text-slate-600">{{ __('app.awards.place_'.$rank) }}</span></span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @empty
            <p class="rounded-2xl border border-line bg-white p-6 text-slate-600">{{ __('app.awards.empty') }}</p>
        @endforelse

        <section class="flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-white p-5 sm:p-6">
            <div class="min-w-0 flex-1 basis-72"><h2 class="text-lg font-black">{{ __('app.awards.how_title') }}</h2><p class="mt-1 max-w-2xl leading-7 text-slate-600">{{ __('app.awards.how_text') }}</p></div>
            <a href="{{ route('levels') }}" class="btn-primary rounded-xl px-5 py-3 font-extrabold">{{ __('app.awards.start') }}</a>
        </section>
    </div>
</x-public-page>
