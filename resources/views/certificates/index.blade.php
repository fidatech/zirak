<x-layouts.app :title="__('app.cert.mine')">
    <div class="wrap flex flex-col gap-6 py-6 lg:py-8">
        <header class="max-w-2xl">
            <h1 class="text-2xl font-black sm:text-3xl">{{ __('app.cert.mine') }}</h1>
            <p class="mt-1.5 leading-7 text-slate-600">{{ __('app.cert.intro') }}</p>
        </header>

        @if ($certificates->isEmpty() && $onTheWay->isEmpty() && empty($awards))
            <section class="rounded-2xl border border-line bg-white p-6 text-center sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-100 text-accent-900"><x-svg-icon name="award" :size="28" /></span>
                <h2 class="mt-4 text-xl font-black">{{ __('app.cert.none_title') }}</h2>
                <p class="mx-auto mt-2 max-w-md leading-7 text-slate-600">{{ __('app.cert.none_text') }}</p>
                <a href="{{ route('levels') }}" class="btn-primary mt-5 inline-block rounded-xl px-5 py-3 font-extrabold">{{ __('app.learn.see_levels') }}</a>
            </section>
        @endif

        @if ($certificates->isNotEmpty())
            <section aria-labelledby="ce-earned" class="flex flex-col gap-3">
                <h2 id="ce-earned" class="text-lg font-black">{{ __('app.cert.earned') }} <span class="text-slate-400">{{ n($certificates->count()) }}</span></h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($certificates as $certificate)
                        <article class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-5" x-data="{ copied: false }">
                            <div class="flex items-start gap-3">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-accent-400 text-accent-900"><x-svg-icon name="award" :size="26" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-extrabold leading-snug"><bdi>{{ $certificate->course->title }}</bdi></h3>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $certificate->type->label() }}{{ sep() }}{{ n($certificate->issued_at->translatedFormat('j F Y')) }}@if ($certificate->score !== null){{ sep() }}{{ pct($certificate->score) }}@endif</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-700" dir="ltr">{{ $certificate->code }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('certificates.show', $certificate) }}" class="btn-primary rounded-xl px-5 py-2.5 font-extrabold">{{ __('app.cert.open') }}</a>
                                <button type="button" @click="navigator.clipboard?.writeText(@js($certificate->verifyUrl())).then(() => { copied = true; setTimeout(() => copied = false, 2500) })" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:border-brand-600 hover:text-brand-700">
                                    <span x-show="! copied">{{ __('app.cert.copy_link') }}</span><span x-show="copied" x-cloak role="status">{{ __('app.cert.copied') }}</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="max-w-2xl text-sm leading-6 text-slate-600">{{ __('app.cert.share_text') }}</p>
            </section>
        @endif

        @if (! empty($awards))
            <section aria-labelledby="ce-awards" class="flex flex-col gap-3">
                <h2 id="ce-awards" class="text-lg font-black">{{ __('app.awards.mine') }}</h2>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($awards as $award)
                        <li class="flex items-center gap-3 rounded-2xl border border-accent-400 bg-accent-100 p-4">
                            <x-svg-icon name="award" :size="26" class="shrink-0 text-accent-900" />
                            <span class="min-w-0 flex-1"><span class="block font-extrabold text-ink">{{ __('app.awards.cert_title') }}{{ sep() }}{{ n($award['month']->translatedFormat('F Y')) }}</span><span class="text-sm text-slate-700">{{ __('app.awards.place_'.$award['rank']) }}</span></span>
                            <a href="{{ route('awards.certificate', $award['month']->format('Y-m')) }}" class="shrink-0 rounded-xl bg-white px-4 py-2 text-sm font-extrabold text-brand-700">{{ __('app.awards.open') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($onTheWay->isNotEmpty())
            <section aria-labelledby="ce-way" class="flex flex-col gap-3">
                <div class="max-w-2xl"><h2 id="ce-way" class="text-lg font-black">{{ __('app.cert.on_way') }}</h2><p class="text-sm leading-6 text-slate-600">{{ __('app.cert.on_way_text', ['mark' => pct($passMark)]) }}</p></div>
                <ul class="flex flex-col gap-2">
                    @foreach ($onTheWay as $row)
                        @php($step = $row['state']['next'])
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl border border-line bg-white p-4">
                            <div class="min-w-0 flex-1 basis-64">
                                <div class="font-extrabold"><bdi>{{ $row['course']->title }}</bdi></div>
                                <div class="mt-2 flex items-center gap-2"><x-progress :value="$row['state']['percent']" class="max-w-xs" /><span class="shrink-0 text-sm font-bold text-slate-600">{{ pct($row['state']['percent']) }}</span></div>
                            </div>
                            @if ($step)
                                <a href="{{ route('chapters.show', [$row['course'], $step['chapter'], $step['tab']]) }}" class="btn-outline rounded-xl px-5 py-2.5 text-sm font-extrabold">{{ __('app.learn.continue') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <a href="{{ route('certificates.verify') }}" class="self-start text-sm font-bold text-brand-700 hover:underline">{{ __('app.nav.verify') }}</a>
    </div>
</x-layouts.app>
