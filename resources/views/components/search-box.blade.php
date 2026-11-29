@props(['value' => '', 'placeholder' => null, 'label' => null, 'size' => 'md', 'button' => false])
{{--
    One search box for the whole site: the frame (not the text field) shows focus, an × clears the text,
    and phones show a "Search" key. Put it inside a <form role="search">; extra hidden fields go in the slot.
--}}
<div x-data="{ q: @js((string) $value) }" {{ $attributes->class(['search-box group flex min-w-0 items-center rounded-full border border-slate-300 bg-white transition-colors hover:border-slate-400',
    'h-11 ps-4 pe-1.5' => $size === 'md', 'h-13 ps-5 pe-2' => $size === 'lg']) }}>
    <x-svg-icon name="search" :size="$size === 'lg' ? 20 : 18" class="shrink-0 text-slate-500 transition-colors group-focus-within:text-brand-600" />
    <input type="search" name="q" x-model="q" x-ref="q" value="{{ $value }}" placeholder="{{ $placeholder ?? __('app.courseui.search_hint') }}" aria-label="{{ $label ?? __('app.nav.search') }}"
           enterkeyhint="search" autocomplete="off" autocapitalize="none" spellcheck="false"
           @class(['h-full min-w-0 flex-1 bg-transparent px-3 text-ink placeholder:text-slate-500', 'text-[15px]' => $size === 'md', 'text-base' => $size === 'lg'])>
    <button type="button" x-show="q.length" x-cloak @click="q = ''; $refs.q.focus()" aria-label="{{ __('app.nav.clear_search') }}"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-ink">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    @if ($button)
        <button class="btn-primary ms-1 h-9 shrink-0 rounded-full px-5 text-sm font-extrabold">{{ __('app.catalog.search_btn') }}</button>
    @endif
    {{ $slot }}
</div>
