@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'autocomplete' => null])
{{-- One labelled input for the login pages. Passwords get a show/hide button. Emails and passwords are always left-to-right. --}}
@php($ltr = in_array($type, ['email', 'password'], true))
<label class="flex flex-col gap-1.5" @if ($type === 'password') x-data="{ show: false }" @endif>
    <span class="text-sm font-bold text-slate-700">{{ $label }}</span>
    <span class="flex h-13 items-center rounded-2xl border border-slate-300 bg-white transition focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-100">
        <input name="{{ $name }}" @if ($type === 'password') :type="show ? 'text' : 'password'" @endif type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
               @if ($ltr) dir="ltr" autocapitalize="none" spellcheck="false" @endif @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               {{ $attributes->merge(['class' => 'h-full min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-3 text-base outline-none placeholder:text-slate-400'.($ltr ? ' text-start' : '')]) }}>
        @if ($type === 'password')
            <button type="button" @click="show = ! show" class="shrink-0 px-4 text-sm font-bold text-brand-600" x-text="show ? @js(__('app.auth.hide')) : @js(__('app.auth.show'))">{{ __('app.auth.show') }}</button>
        @endif
    </span>
    @if ($hint)<span class="text-xs text-slate-500">{{ $hint }}</span>@endif
    @error($name)<span class="text-sm text-red-700">{{ $message }}</span>@enderror
</label>
