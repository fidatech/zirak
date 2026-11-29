{{-- Public impact numbers: for learners, families, partners and donors. Totals only. --}}
@php($min = \App\Http\Controllers\ImpactController::MIN_ANSWERS)
<x-public-page :title="__('app.impact.title')">
    <section class="bg-brand-600 text-white">
        <div class="wrap section-y">
            <div class="max-w-3xl">
                <span class="rounded-lg bg-accent-400 px-3 py-1 text-sm font-extrabold text-accent-900">{{ __('app.impact.kicker') }}</span>
                <h1 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">{{ __('app.impact.title') }}</h1>
                <p class="mt-4 text-lg leading-8 text-white/90">{{ __('app.impact.lead') }}</p>
            </div>
        </div>
    </section>

    <section class="bg-ground">
        <div class="wrap section-y">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-5">
                @foreach ([['user', 'learners'], ['book', 'lessons'], ['award', 'certificates'], ['grid', 'enrollments']] as [$icon, $key])
                    <div class="rounded-2xl border border-line bg-white p-5 lg:p-7">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-svg-icon :name="$icon" :size="22" /></span>
                        <div class="mt-4 text-3xl font-black text-ink lg:text-5xl">{{ n($stats[$key]) }}</div>
                        <div class="mt-1 font-semibold text-muted">{{ __('app.impact.s_'.($key === 'certificates' ? 'certs' : $key)) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="border-t border-line bg-white">
        <div class="wrap section-y grid gap-10 lg:grid-cols-2 lg:gap-14">
            <div>
                <h2 class="text-3xl font-black">{{ __('app.impact.reach_title') }}</h2>
                <div class="mt-6 grid grid-cols-3 gap-3">
                    <div class="rounded-2xl bg-brand-50 p-5 text-center">
                        <div class="text-3xl font-black text-brand-700">{{ n($stats['courses']) }}</div>
                        <div class="mt-1 text-sm font-semibold text-muted">{{ __('app.impact.s_courses') }}</div>
                    </div>
                    <div class="rounded-2xl bg-brand-50 p-5 text-center">
                        <div class="text-3xl font-black text-brand-700">{{ $stats['provinces'] ? n($stats['provinces']) : '—' }}</div>
                        <div class="mt-1 text-sm font-semibold text-muted">{{ __('app.impact.s_provinces') }}</div>
                    </div>
                    <div class="rounded-2xl bg-accent-100 p-5 text-center">
                        <div class="text-3xl font-black text-accent-900">{{ $stats['women'] === null ? '—' : pct($stats['women']) }}</div>
                        <div class="mt-1 text-sm font-semibold text-muted">{{ __('app.impact.s_women') }}</div>
                    </div>
                </div>
                @if ($stats['women'] === null || ! $stats['provinces'])
                    <p class="mt-4 leading-7 text-muted">{{ __('app.impact.reach_wait') }}</p>
                @endif
            </div>
            <div>
                <h2 class="text-3xl font-black">{{ __('app.impact.after_title') }}</h2>
                <p class="mt-3 leading-7 text-muted">{{ __('app.impact.after_text') }}</p>
                @if ($stats['working'] !== null)
                    <div class="mt-6 flex flex-col gap-4">
                        @foreach (['working', 'earned'] as $key)
                            <div>
                                <div class="flex items-baseline justify-between gap-3 font-bold text-ink"><span>{{ __('app.impact.s_'.$key) }}</span><span class="text-2xl font-black text-brand-700">{{ pct($stats[$key]) }}</span></div>
                                <div class="mt-2 h-3 rounded-full bg-brand-50"><div class="h-3 rounded-full bg-brand-600" style="width: {{ $stats[$key] }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 rounded-2xl border border-dashed border-brand-300 bg-brand-50 p-5 leading-7 text-ink">{{ __('app.impact.after_wait', ['n' => n($stats['answers']), 'min' => n($min)]) }}</p>
                @endif
            </div>
        </div>
    </section>

    <section class="border-t border-line bg-ground">
        <div class="wrap section-y grid gap-8 lg:grid-cols-[1.2fr_0.8fr] lg:gap-12">
            <div>
                <h2 class="text-3xl font-black">{{ __('app.impact.how_title') }}</h2>
                <ul class="mt-5 flex flex-col gap-4 text-lg leading-8 text-ink">
                    @foreach (['how1', 'how2', 'how3'] as $key)
                        <li class="flex items-start gap-3"><span class="mt-1.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><x-svg-icon name="check" :size="14" /></span><span>{{ __('app.impact.'.$key) }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('certificates.verify') }}" class="btn-outline mt-6 inline-flex rounded-xl px-5 py-3 font-bold">{{ __('app.nav.verify') }}</a>
            </div>
            <div class="flex flex-col gap-3 self-start rounded-3xl bg-brand-600 p-7 text-white">
                <div class="text-2xl font-black leading-snug">{{ __('app.impact.cta_title') }}</div>
                <p class="leading-7 text-white/90">{{ __('app.impact.cta_text') }}</p>
                <a href="{{ route('partners') }}" class="btn-accent mt-2 flex items-center gap-2 self-start rounded-xl px-5 py-3 font-extrabold">{{ __('app.partners.nav') }}<x-svg-icon name="forward" :size="16" /></a>
            </div>
        </div>
    </section>
</x-public-page>
