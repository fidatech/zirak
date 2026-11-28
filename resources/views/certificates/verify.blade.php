{{-- Public certificate check: a site page (not the app frame), for employers, schools and families. --}}
<x-public-page :title="__('app.cert.v_title')">
    <section class="bg-brand-600 text-white">
        <div class="mx-auto flex max-w-3xl flex-col items-center gap-4 px-5 py-12 text-center sm:py-16">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15"><x-svg-icon name="shield" :size="28" /></span>
            <span class="rounded-lg bg-accent-400 px-3 py-1 text-sm font-extrabold text-accent-900">{{ __('app.cert.v_kicker') }}</span>
            <h1 class="text-3xl font-black leading-tight sm:text-5xl">{{ __('app.cert.v_title') }}</h1>
            <p class="max-w-2xl text-lg leading-8 text-white/90">{{ __('app.cert.v_text') }}</p>
            <form method="GET" action="{{ route('certificates.verify') }}" class="mt-2 flex w-full max-w-xl flex-col gap-2 rounded-2xl bg-white p-2 sm:flex-row" role="search">
                <label for="cert-code" class="sr-only">{{ __('app.cert.v_code_label') }}</label>
                <input id="cert-code" name="code" value="{{ $code }}" placeholder="ZRK-26-XXXXXX" dir="ltr" autocomplete="off" autocapitalize="characters" spellcheck="false" required
                       class="h-13 min-w-0 flex-1 rounded-xl bg-ground px-4 text-center font-mono text-lg font-bold uppercase tracking-wider text-ink outline-none placeholder:font-normal placeholder:text-slate-400 focus:ring-4 focus:ring-brand-100 sm:text-start">
                <button class="btn-accent h-13 shrink-0 rounded-xl px-7 text-base font-extrabold">{{ __('app.cert.verify_btn') }}</button>
            </form>
        </div>
    </section>

    @if ($code)
        <section class="mx-auto max-w-3xl px-5 pt-10">
            @if ($certificate && $certificate->isValid())
                <div class="overflow-hidden rounded-2xl border-2 border-emerald-500 bg-white">
                    <div class="flex items-center gap-3 bg-emerald-50 px-6 py-4">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white"><x-svg-icon name="check" :size="22" /></span>
                        <div class="text-lg font-black text-emerald-800">{{ __('app.cert.v_valid_badge') }}</div>
                        <span class="ms-auto font-mono text-sm font-bold text-emerald-800" dir="ltr">{{ $certificate->code }}</span>
                    </div>
                    <div class="flex flex-col gap-5 px-6 py-6">
                        <div>
                            <div class="text-sm text-muted">{{ __('app.cert.given_to') }}</div>
                            <div class="mt-1 text-2xl font-black text-ink sm:text-3xl" dir="auto">{{ $certificate->name_on_certificate }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-muted">{{ __('app.cert.for_course') }}</div>
                            <div class="mt-1 text-lg font-extrabold text-ink" dir="auto">{{ $certificate->course->title }}</div>
                        </div>
                        <dl class="grid gap-4 border-t border-line pt-5 sm:grid-cols-3">
                            <div><dt class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.cert.v_issued') }}</dt><dd class="mt-1 font-bold text-ink">{{ n($certificate->issued_at->translatedFormat('j F Y')) }}</dd></div>
                            @if ($certificate->score !== null)<div><dt class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.cert.score') }}</dt><dd class="mt-1 font-bold text-ink">{{ pct($certificate->score) }}</dd></div>@endif
                            <div><dt class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('app.cert.code') }}</dt><dd class="mt-1 font-mono font-bold text-ink" dir="ltr">{{ $certificate->code }}</dd></div>
                        </dl>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                            <p class="text-xs text-muted">{{ __('app.cert.note') }}</p>
                            @if ($certificate->course->status === \App\Enums\CourseStatus::Published)
                                <a href="{{ route('courses.show', $certificate->course) }}" class="btn-outline rounded-lg px-4 py-2 text-sm font-bold">{{ __('app.cert.v_view_course') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @elseif ($certificate)
                <div class="flex flex-col gap-2 rounded-2xl border-2 border-red-400 bg-red-50 p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-red-600 text-xl font-black text-white" aria-hidden="true">!</span>
                        <div class="text-lg font-black text-red-800">{{ __('app.cert.v_revoked_badge') }}</div>
                        <span class="ms-auto font-mono text-sm font-bold text-red-800" dir="ltr">{{ $certificate->code }}</span>
                    </div>
                    <p class="text-red-900">{{ __('app.cert.v_revoked_text') }}</p>
                </div>
            @else
                <div class="flex flex-col gap-2 rounded-2xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-ground text-muted"><x-svg-icon name="search" :size="20" /></span>
                        <div class="text-lg font-black text-ink">{{ __('app.cert.v_not_found_title') }}</div>
                    </div>
                    <p class="text-muted">{{ __('app.cert.v_not_found_text') }}</p>
                </div>
            @endif
        </section>
    @endif

    <section class="mx-auto max-w-6xl px-5 py-14">
        <h2 class="mb-8 text-center text-2xl font-black sm:text-3xl">{{ __('app.cert.v_where_title') }}</h2>
        <div class="grid gap-6 sm:grid-cols-3">
            @foreach (['award', 'search', 'check'] as $i => $icon)
                <div class="flex flex-col items-center gap-3 rounded-2xl border border-line bg-white p-6 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-svg-icon :name="$icon" :size="22" /></span>
                    <div class="text-lg font-extrabold">{{ n($i + 1) }}. {{ __('app.cert.v_where'.($i + 1).'_t') }}</div>
                    <p class="leading-7 text-muted">{{ __('app.cert.v_where'.($i + 1)) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-brand-50">
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-5 px-5 py-12 md:flex-row md:items-center">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white text-brand-600"><x-svg-icon name="award" :size="28" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-2xl font-black">{{ __('app.cert.v_about_title') }}</h2>
                <p class="mt-2 max-w-3xl leading-7 text-muted">{{ __('app.cert.v_about_text', ['mark' => pct(config('zirak.pass_mark'))]) }}</p>
            </div>
            <a href="{{ route('levels') }}" class="btn-primary shrink-0 rounded-xl px-6 py-3.5 font-bold">{{ __('app.cert.v_cta') }}</a>
        </div>
    </section>
</x-public-page>
