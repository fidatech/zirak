<x-layouts.app :title="__('app.awards.cert_title')" bare>
    <div class="no-print mx-auto flex max-w-4xl items-center gap-3 px-4 py-4">
        <a href="{{ route('certificates.index') }}" class="rounded-xl border border-line bg-white px-4 py-2 font-bold">{{ __('app.back') }}</a>
        <button type="button" onclick="window.print()" class="btn-primary rounded-xl px-4 py-2 font-bold">{{ __('app.cert.print') }}</button>
    </div>
    <div class="mx-auto max-w-4xl px-4 pb-10">
        <div class="aspect-[1.414] border-[10px] border-brand-600 bg-white p-3">
            <div class="flex h-full flex-col items-center justify-center gap-3 border border-accent-400 p-6 text-center">
                <div class="text-lg font-extrabold tracking-wide text-brand-600">{{ __('app.brand') }}</div>
                <div class="text-3xl font-extrabold md:text-4xl">{{ __('app.awards.cert_title') }}</div>
                <div class="rounded-full bg-accent-400 px-4 py-1 text-sm font-extrabold text-accent-900">{{ __('app.awards.place_'.$award['rank']) }}</div>
                <div class="mt-3 text-slate-600">{{ __('app.cert.given_to') }}</div>
                <div class="border-b-2 border-slate-200 px-10 pb-1 text-3xl font-bold">{{ $user->displayName() }}</div>
                <div class="text-slate-700">{{ __('app.awards.cert_line', ['month' => n($award['month']->translatedFormat('F Y'))]) }}</div>
                <div class="mt-auto text-[11px] text-slate-500">{{ __('app.awards.text') }}</div>
            </div>
        </div>
    </div>
</x-layouts.app>
