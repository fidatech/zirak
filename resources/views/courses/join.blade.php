{{-- "How do you want to join?" Shown when a class needs access the learner does not have yet. --}}
<x-public-page :title="__('app.join.gate_title', ['title' => $course->title])">
    <div class="wrap section-y">
        <div class="mx-auto max-w-3xl">
            <a href="{{ route('courses.show', $course) }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-brand-700 hover:underline"><x-svg-icon name="back" :size="15" />{{ __('app.join.back') }}</a>
            <h1 class="mt-3 text-2xl font-black leading-snug sm:text-3xl">
                @if ($level)<span class="block text-base font-extrabold text-brand-700">{{ __('app.levels.level_n', ['n' => n($level->number)]) }}</span>@endif
                <bdi>{{ $course->title }}</bdi>
            </h1>
            <p class="mt-2 text-lg leading-8 text-slate-600">{{ __('app.join.gate_text') }}</p>

            <div @class(['mt-6 grid gap-4', 'md:grid-cols-2' => $planOn && $course->soldAlone()])>
                @if ($planOn)
                    <section class="flex flex-col gap-3 rounded-2xl border-2 border-brand-600 bg-white p-5 sm:p-6" aria-labelledby="join-plus">
                        <span class="self-start rounded-full bg-accent-400 px-3 py-1 text-xs font-extrabold text-accent-900">{{ __('app.join.plus_badge') }}</span>
                        <h2 id="join-plus" class="text-xl font-black">{{ __('app.plan.name') }}</h2>
                        <div class="flex flex-wrap items-end gap-x-2"><span class="text-3xl font-black">{{ afn($price) }}</span><span class="pb-1 text-slate-600">{{ __('app.plan.per_period', ['days' => n($days)]) }}</span></div>
                        <p class="leading-7 text-slate-700">{{ __('app.join.plus_text', ['count' => n($courseCount), 'days' => n($days)]) }}</p>
                        <form method="POST" action="{{ route('plans.subscribe') }}" class="mt-auto pt-2">
                            @csrf
                            <input type="hidden" name="course" value="{{ $course->slug }}">
                            <button class="btn-primary w-full rounded-xl px-6 py-3.5 text-lg font-extrabold">{{ __('app.join.plus_btn') }}</button>
                        </form>
                        <p class="text-sm leading-6 text-slate-600">{{ __('app.join.plus_after') }}</p>
                    </section>
                @endif
                @if ($course->soldAlone())
                <section class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="join-single">
                    <h2 id="join-single" class="text-xl font-black @if ($planOn) md:mt-9 @endif">{{ __('app.join.single_title') }}</h2>
                    <div class="text-3xl font-black">{{ $course->priceLabel() }}</div>
                    <p class="leading-7 text-slate-700">{{ __('app.join.single_text') }}</p>
                    <form method="POST" action="{{ route('courses.purchase', $course) }}" class="mt-auto flex flex-col gap-3 pt-2">
                        @csrf
                        <label class="text-sm font-semibold text-slate-700">{{ __('app.course.coupon') }}
                            <input name="coupon" value="{{ old('coupon') }}" class="mt-1 h-11 w-full rounded-xl border border-slate-300 px-3 uppercase" dir="ltr" autocomplete="off">
                        </label>
                        @error('coupon')<div class="text-sm font-semibold text-red-700" role="alert">{{ $message }}</div>@enderror
                        <button @class(['w-full rounded-xl px-6 py-3.5 text-lg font-extrabold', 'btn-outline' => $planOn, 'btn-primary' => ! $planOn])>{{ __('app.join.single_btn') }}</button>
                    </form>
                </section>
                @endif
            </div>
        </div>
    </div>
</x-public-page>
