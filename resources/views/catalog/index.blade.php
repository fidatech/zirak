@php
    $sorts = ['newest' => 'sort_newest', 'popular' => 'sort_popular', 'price_asc' => 'sort_price_low', 'price_desc' => 'sort_price_high'];
    $keep = fn (array $except) => collect(request()->except(array_merge($except, ['page'])));
    $activeFilters = count(array_diff_key($filters, ['q' => 1, 'sort' => 1])) + ($category ? 1 : 0);
    $check = 'flex cursor-pointer items-center gap-3 py-1.5 text-[15px] text-ink';
@endphp
<x-public-page :title="$category?->name() ?? __('app.catalog.title')">
    {{-- Title area --}}
    <section class="border-b border-line bg-white">
        <div class="wrap pb-6 pt-6">
            <nav class="mb-3 flex flex-wrap items-center gap-1.5 text-sm font-semibold text-brand-700" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:underline">{{ __('app.nav.home') }}</a>
                <x-svg-icon name="forward" :size="13" class="text-muted rtl:rotate-180" />
                @if ($category)
                    <a href="{{ route('catalog') }}" class="hover:underline">{{ __('app.catalog.courses_word') }}</a>
                    <x-svg-icon name="forward" :size="13" class="text-muted rtl:rotate-180" />
                    <span class="text-muted">{{ $category->name() }}</span>
                @else
                    <span class="text-muted">{{ __('app.catalog.courses_word') }}</span>
                @endif
            </nav>
            <h1 class="text-3xl font-black leading-tight text-ink sm:text-4xl">{{ $category?->name() ?? __('app.catalog.title') }}</h1>
            <p class="mt-2 max-w-3xl text-[15px] leading-7 text-muted">{{ __('app.catalog.intro2') }}</p>
            <form method="GET" class="mt-5 flex max-w-2xl items-center rounded-full border border-ink/70 bg-ground px-4 focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100" role="search">
                <x-svg-icon name="search" :size="19" class="shrink-0 text-muted" />
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('app.courseui.search_hint') }}" aria-label="{{ __('app.catalog.search') }}"
                       class="h-12 min-w-0 flex-1 bg-transparent px-3 text-[15px] text-ink outline-none placeholder:text-slate-500">
                @foreach ($keep(['q']) as $key => $value)
                    @foreach ((array) $value as $v)<input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $v }}">@endforeach
                @endforeach
                <button class="shrink-0 rounded-full px-3 py-1.5 text-sm font-bold text-brand-700 hover:bg-brand-50">{{ __('app.catalog.search_btn') }}</button>
            </form>
            {{-- Subjects --}}
            <div class="-mb-6 mt-6 flex gap-6 overflow-x-auto [scrollbar-width:none]">
                <a href="{{ route('catalog', request()->except(['page'])) }}" @class(['shrink-0 border-b-2 pb-3 text-[15px] font-bold', 'border-ink text-ink' => ! $category, 'border-transparent text-muted hover:text-ink' => $category])>{{ __('app.catalog.all_subjects') }}</a>
                @foreach ($categories->where('courses_count', '>', 0) as $cat)
                    <a href="{{ route('catalog.category', [$cat] + request()->except(['page'])) }}" @class(['shrink-0 border-b-2 pb-3 text-[15px] font-bold', 'border-ink text-ink' => $category?->is($cat), 'border-transparent text-muted hover:text-ink' => ! $category?->is($cat)])>{{ $cat->name() }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="bg-white" x-data="{ filters: window.innerWidth >= 1024 }">
        <div class="wrap py-6">
            @if ($planOn)
                <div class="mb-6 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-brand-50 px-4 py-3 text-sm">
                    <x-svg-icon name="sparkle" :size="18" class="text-brand-600" />
                    <span class="font-bold text-ink">{{ __('app.catalog.plus_title') }}</span>
                    <span class="text-muted">{{ __('app.catalog.plus_text', ['price' => afn(config('zirak.subscription.price_afn')), 'days' => n(config('zirak.subscription.days'))]) }}</span>
                    <a href="{{ route('plans') }}" class="ms-auto font-bold text-brand-700 underline underline-offset-2">{{ __('app.plan.see_plan') }}</a>
                </div>
            @endif

            {{-- Toolbar: filter toggle, sort, clear, count --}}
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <button type="button" @click="filters = ! filters" :aria-expanded="filters.toString()" aria-controls="catalog-filters"
                        class="flex h-12 items-center gap-2 rounded-lg border border-ink px-4 font-bold text-ink hover:bg-ground">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                    {{ __('app.catalog.filter_btn') }}@if ($activeFilters)<span class="rounded-full bg-brand-600 px-2 text-xs text-white">{{ n($activeFilters) }}</span>@endif
                </button>
                <form method="GET" class="flex h-12 items-center rounded-lg border border-ink">
                    @foreach ($keep(['sort']) as $key => $value)
                        @foreach ((array) $value as $v)<input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $v }}">@endforeach
                    @endforeach
                    <label for="sort" class="ps-4 text-xs font-bold text-muted">{{ __('app.courseui.sort') }}</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="h-full cursor-pointer rounded-lg bg-transparent pe-3 ps-2 text-[15px] font-bold text-ink outline-none">
                        @foreach ($sorts as $value => $key)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ __('app.courseui.'.$key) }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="pe-3 font-bold text-brand-700">{{ __('app.catalog.apply') }}</button></noscript>
                </form>
                @if ($chips)
                    <a href="{{ route('catalog') }}" class="font-bold text-brand-700 hover:underline">{{ __('app.courseui.clear') }}</a>
                @endif
                <div class="ms-auto text-[15px] font-bold text-muted">{{ __('app.catalog.results', ['count' => n($courses->total())]) }}</div>
            </div>
            @if ($chips)
                <div class="mb-2 flex flex-wrap gap-2">
                    @foreach ($chips as [$label, $url])
                        <a href="{{ $url }}" class="flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-sm font-semibold text-ink hover:border-brand-300" aria-label="{{ __('app.catalog.remove', ['name' => $label]) }}">
                            {{ $label }}<span aria-hidden="true" class="text-muted">✕</span>
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
                {{-- Filters --}}
                <form id="catalog-filters" method="GET" x-show="filters" x-cloak x-transition.opacity.duration.150ms @change="$el.submit()"
                      class="w-full shrink-0 lg:sticky lg:top-24 lg:w-64">
                    <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                    <input type="hidden" name="sort" value="{{ $filters['sort'] ?? '' }}">
                    <details open class="group border-t border-line py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-extrabold text-ink">{{ __('app.catalog.level') }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="transition group-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
                        <div class="mt-3 flex flex-col">
                            @foreach ($levels as $value => $label)
                                <label class="{{ $check }}"><input type="checkbox" name="level[]" value="{{ $value }}" class="h-4 w-4 accent-brand-600" @checked(in_array($value, $filters['level'] ?? []))>{{ $label }}</label>
                            @endforeach
                        </div>
                    </details>
                    <details open class="group border-t border-line py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-extrabold text-ink">{{ __('app.catalog.language') }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="transition group-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
                        <div class="mt-3 flex flex-col">
                            @foreach (['prs', 'ps', 'en'] as $lang)
                                <label class="{{ $check }}"><input type="checkbox" name="language[]" value="{{ $lang }}" class="h-4 w-4 accent-brand-600" @checked(in_array($lang, $filters['language'] ?? []))>{{ __('app.lang.'.$lang) }}</label>
                            @endforeach
                        </div>
                    </details>
                    <details open class="group border-t border-line py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-lg font-extrabold text-ink">{{ __('app.catalog.price') }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="transition group-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
                        <div class="mt-3 flex flex-col">
                            @foreach (['' => __('app.all'), 'free' => __('app.free'), 'paid' => __('app.paid')] as $value => $label)
                                <label class="{{ $check }}"><input type="radio" name="price" value="{{ $value }}" class="h-4 w-4 accent-brand-600" @checked(($filters['price'] ?? '') === $value)>{{ $label }}</label>
                            @endforeach
                        </div>
                    </details>
                    <noscript><button class="btn-primary mt-2 w-full rounded-lg py-3 font-bold">{{ __('app.catalog.show_results') }}</button></noscript>
                </form>

                {{-- Results --}}
                <div class="min-w-0 flex-1">
                    @if ($courses->isEmpty())
                        <div class="flex flex-col items-center gap-2 border-t border-line py-16 text-center">
                            @if ($category && count($chips) === 1)
                                {{-- A field with no courses yet --}}
                                <span class="flex h-20 w-20 items-center justify-center rounded-2xl" style="background: {{ $category->palette()[0] }}"><x-subject-art :category="$category" :size="56" /></span>
                                <div class="mt-2 text-xl font-extrabold text-ink">{{ __('app.catalog.soon_title', ['name' => $category->name()]) }}</div>
                                <p class="max-w-md text-muted">{{ __('app.catalog.soon_text') }}</p>
                                <div class="mt-3 flex flex-wrap justify-center gap-2">
                                    <a href="{{ route('levels') }}" class="btn-primary rounded-lg px-5 py-2.5 font-bold">{{ __('app.nav.all_levels') }}</a>
                                    <a href="{{ route('catalog') }}" class="btn-outline rounded-lg px-5 py-2.5 font-bold">{{ __('app.nav.all_courses') }}</a>
                                </div>
                            @else
                            <x-svg-icon name="search" :size="36" class="text-muted" />
                            <div class="text-lg font-extrabold text-ink">{{ __('app.catalog.empty') }}</div>
                            <p class="text-muted">{{ __('app.catalog.empty_text') }}</p>
                            @endif
                            @if ($chips && ! ($category && count($chips) === 1))<a href="{{ route('catalog') }}" class="btn-outline mt-3 rounded-lg px-5 py-2.5 font-bold">{{ __('app.courseui.clear') }}</a>@endif
                        </div>
                    @else
                        <div class="border-t border-line">
                            @foreach ($courses as $course)
                                <x-course-row :course="$course" :plan-on="$planOn" />
                            @endforeach
                        </div>
                        <div class="mt-8">{{ $courses->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-public-page>
