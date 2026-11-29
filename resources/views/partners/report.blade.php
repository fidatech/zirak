{{-- A partner's private cohort report (secret link). Public names only: never email or phone. --}}
@php($s = $report['summary'])
<x-public-page :title="$cohort->name">
    <section class="bg-brand-600 text-white">
        <div class="wrap py-10">
            <div class="text-sm font-extrabold uppercase tracking-wider text-accent-400">{{ __('app.partners.report_title') }}@if ($cohort->partner){{ sep() }}{{ $cohort->partner }}@endif</div>
            <h1 class="mt-2 text-3xl font-black sm:text-4xl">{{ $cohort->name }}</h1>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-white/90">
                <span>{{ __('app.partners.r_code') }}: <strong class="font-mono" dir="ltr">{{ $cohort->code }}</strong></span>
                @if ($cohort->courses->isNotEmpty())<span>{{ __('app.partners.r_courses') }}: {{ $cohort->courses->pluck('title')->join(sep()) }}</span>@endif
            </div>
        </div>
    </section>
    <section class="bg-ground">
        <div class="wrap flex flex-col gap-6 py-8">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach ([
                    [__('app.partners.r_joined'), n($s['joined']).($s['seats'] ? ' / '.n($s['seats']) : '')],
                    [__('app.partners.r_active'), n($s['active'])],
                    [__('app.partners.r_lessons'), n($s['lessons'])],
                    [__('app.partners.r_certs'), n($s['certificates'])],
                    [__('app.partners.r_progress'), pct($s['progress'])],
                ] as [$label, $value])
                    <div class="rounded-2xl border border-line bg-white p-5"><div class="text-3xl font-black text-ink">{{ $value }}</div><div class="mt-1 text-sm font-semibold text-muted">{{ $label }}</div></div>
                @endforeach
            </div>
            @if ($s['women'] !== null && $s['joined'] >= 10)
                <p class="text-muted">{{ __('app.partners.r_women') }}: <strong class="text-ink">{{ pct($s['women']) }}</strong></p>
            @endif

            <div class="overflow-hidden rounded-2xl border border-line bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-4">
                    <p class="max-w-2xl text-sm leading-6 text-muted">{{ __('app.partners.r_privacy') }}</p>
                    <a href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}" class="btn-outline flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold"><x-svg-icon name="download" :size="16" />{{ __('app.partners.r_download') }}</a>
                </div>
                @if ($report['learners'])
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-start">
                            <thead class="bg-ground text-sm text-muted">
                                <tr>
                                    <th class="px-4 py-3 text-start font-bold">{{ __('app.partners.r_learner') }}</th>
                                    <th class="px-4 py-3 text-start font-bold">{{ __('app.partners.r_joined_on') }}</th>
                                    <th class="px-4 py-3 text-start font-bold">{{ __('app.partners.r_lessons') }}</th>
                                    <th class="px-4 py-3 text-start font-bold">{{ __('app.partners.r_progress') }}</th>
                                    <th class="px-4 py-3 text-start font-bold">{{ __('app.partners.r_certs') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['learners'] as $row)
                                    <tr class="border-t border-line">
                                        <td class="px-4 py-3 font-bold text-ink">{{ $row['name'] }}</td>
                                        <td class="px-4 py-3 text-muted" dir="ltr">{{ substr((string) $row['joined'], 0, 10) }}</td>
                                        <td class="px-4 py-3">{{ n($row['lessons']) }}</td>
                                        <td class="px-4 py-3"><div class="flex items-center gap-2"><div class="h-2 w-24 rounded-full bg-brand-50"><div class="h-2 rounded-full bg-brand-600" style="width: {{ $row['percent'] }}%"></div></div><span class="text-sm font-bold">{{ pct($row['percent']) }}</span></div></td>
                                        <td class="px-4 py-3">{{ n($row['certificates']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="p-8 text-center text-muted">{{ __('app.partners.r_empty') }}</p>
                @endif
            </div>
        </div>
    </section>
</x-public-page>
