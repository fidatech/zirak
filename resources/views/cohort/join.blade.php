<x-layouts.app :title="__('app.cohort.title')">
    <div class="mx-auto flex max-w-xl flex-col gap-5 px-5 py-10">
        <div class="rounded-2xl border border-line bg-white p-6 sm:p-8">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-svg-icon name="user" :size="24" /></span>
            <h1 class="mt-4 text-2xl font-black">{{ __('app.cohort.title') }}</h1>
            <p class="mt-2 leading-7 text-muted">{{ __('app.cohort.text') }}</p>
            <form method="POST" action="{{ route('cohort.join.send') }}" class="mt-5 flex flex-col gap-3">
                @csrf
                <label class="flex flex-col gap-1.5">
                    <span class="font-bold">{{ __('app.cohort.code') }}</span>
                    <input name="code" value="{{ old('code', $code) }}" required dir="ltr" autocomplete="off" autocapitalize="characters" spellcheck="false" class="rounded-xl border border-slate-300 px-4 py-3 text-center font-mono text-lg font-bold uppercase tracking-wider outline-none focus:border-brand-600">
                    @error('code')<span class="text-sm text-red-700">{{ $message }}</span>@enderror
                </label>
                <button class="btn-primary rounded-xl px-6 py-3.5 font-extrabold">{{ __('app.cohort.btn') }}</button>
            </form>
        </div>
    </div>
</x-layouts.app>
