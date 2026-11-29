{{-- For NGOs, agencies and companies: what a sponsored cohort is, and how to ask for one. --}}
<x-public-page :title="__('app.partners.title')">
    <section class="bg-brand-600 text-white">
        <div class="wrap section-y grid items-center gap-8 lg:grid-cols-[1.2fr_0.8fr]">
            <div>
                <span class="rounded-lg bg-accent-400 px-3 py-1 text-sm font-extrabold text-accent-900">{{ __('app.partners.kicker') }}</span>
                <h1 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">{{ __('app.partners.title') }}</h1>
                <p class="mt-4 max-w-2xl text-lg leading-8 text-white/90">{{ __('app.partners.lead') }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="#contact" class="btn-accent rounded-xl px-6 py-3.5 font-extrabold">{{ __('app.partners.contact_title') }}</a>
                    <a href="{{ route('impact') }}" class="rounded-xl border border-white/40 px-6 py-3.5 font-bold text-white hover:bg-white/10">{{ __('app.impact.title') }}</a>
                </div>
            </div>
            <div class="rounded-3xl bg-white p-6 text-ink">
                <div class="text-sm font-extrabold uppercase tracking-wider text-brand-600">{{ __('app.partners.numbers_title') }}</div>
                <dl class="mt-4 grid grid-cols-2 gap-4">
                    @foreach ([['learners', 's_learners'], ['lessons', 's_lessons'], ['certificates', 's_certs'], ['courses', 's_courses']] as [$key, $label])
                        <div><dd class="text-3xl font-black">{{ n($stats[$key]) }}</dd><dt class="text-sm font-semibold text-muted">{{ __('app.impact.'.$label) }}</dt></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <section class="bg-ground">
        <div class="wrap section-y">
            <h2 class="mb-7 text-3xl font-black">{{ __('app.partners.offer_title') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['user', 'chart', 'cloud-off', 'award'] as $i => $icon)
                    <div class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-6">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-600 text-white"><x-svg-icon :name="$icon" :size="21" /></span>
                        <h3 class="text-lg font-extrabold leading-snug">{{ __('app.partners.o'.($i + 1).'_t') }}</h3>
                        <p class="leading-7 text-muted">{{ __('app.partners.o'.($i + 1)) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="border-t border-line bg-white">
        <div class="wrap section-y grid gap-10 lg:grid-cols-2 lg:gap-14">
            <div>
                <h2 class="text-3xl font-black">{{ __('app.partners.steps_title') }}</h2>
                <ol class="mt-6 flex flex-col gap-5">
                    @foreach (['st1', 'st2', 'st3', 'st4'] as $i => $key)
                        <li class="flex items-start gap-4"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-400 text-lg font-black text-accent-900">{{ n($i + 1) }}</span><span class="pt-1.5 text-lg leading-8">{{ __('app.partners.'.$key) }}</span></li>
                    @endforeach
                </ol>
            </div>
            <div id="contact" class="scroll-mt-28 rounded-3xl border border-line bg-ground p-6 sm:p-8">
                <h2 class="text-2xl font-black">{{ __('app.partners.contact_title') }}</h2>
                @if (session('partner_sent'))
                    <p class="mt-4 flex items-start gap-3 rounded-2xl bg-emerald-50 p-5 font-bold leading-7 text-emerald-800" role="status"><x-svg-icon name="check" :size="22" class="mt-0.5 shrink-0" />{{ __('app.partners.sent') }}</p>
                @else
                    <p class="mt-2 leading-7 text-muted">{{ __('app.partners.contact_text') }}</p>
                    <form method="POST" action="{{ route('partners.send') }}" class="mt-5 flex flex-col gap-4">
                        @csrf
                        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ([['name', 'f_name', 'text', true, 'name'], ['organization', 'f_org', 'text', true, 'organization'], ['email', 'f_email', 'email', true, 'email'], ['phone', 'f_phone', 'text', false, 'tel']] as [$field, $label, $type, $required, $auto])
                                <label class="flex flex-col gap-1.5">
                                    <span class="font-bold">{{ __('app.partners.'.$label) }}</span>
                                    <input name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $auto }}" @required($required) @if (in_array($field, ['email', 'phone'])) dir="ltr" @endif class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-start outline-none focus:border-brand-600">
                                    @error($field)<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                                </label>
                            @endforeach
                        </div>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-bold">{{ __('app.partners.f_message') }}</span>
                            <textarea name="message" rows="5" required class="rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-brand-600">{{ old('message') }}</textarea>
                            @error('message')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <button class="btn-primary self-start rounded-xl px-7 py-3.5 font-extrabold">{{ __('app.partners.f_send') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-public-page>
