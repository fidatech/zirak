@props(['level', 'highlight' => false, 'connect' => false])
{{-- One step of the AI path. Colours deepen from Level 1 to Level 5; `connect` draws the arrow to the next step. --}}
@php
    $tints = [['#E7E0FA', '#2E1A63'], ['#D7CBF6', '#2E1A63'], ['#B9A6EE', '#2E1A63'], ['#7A5BD6', '#FFFFFF'], ['#4B2A99', '#FFFFFF']];
    [$bg, $fg] = $tints[min($level->number, 5) - 1];
    $price = $level->priceLabel();
@endphp
<article id="level-{{ $level->number }}" @class(['relative row-span-2 grid min-w-0 scroll-mt-28 grid-rows-subgrid gap-y-0 rounded-2xl border bg-white transition duration-200 hover:-translate-y-1 hover:shadow-soft', 'border-accent-400 ring-4 ring-accent-400/40' => $highlight, 'border-line hover:border-brand-600' => ! $highlight])>
    @if ($connect)
        <span class="absolute -end-[22px] top-9 z-10 hidden h-7 w-7 items-center justify-center rounded-full border border-line bg-white text-brand-600 xl:flex" aria-hidden="true"><x-svg-icon name="forward" :size="14" /></span>
    @endif
    <div class="flex flex-col gap-2 rounded-t-[15px] px-6 pb-5 pt-5" style="background: {{ $bg }}; color: {{ $fg }}">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-lg font-black text-ink">{{ n($level->number) }}</span>
            <span class="text-sm font-extrabold uppercase tracking-wider">{{ __('app.levels.level_n', ['n' => n($level->number)]) }}</span>
            @if ($price)<span class="ms-auto rounded-full bg-accent-400 px-3 py-1 text-xs font-extrabold text-accent-900">{{ $price }}</span>@endif
        </div>
        @if ($highlight)
            <span class="self-start rounded-md bg-accent-400 px-2 py-0.5 text-xs font-extrabold text-accent-900">{{ __('app.levels.recommended') }}</span>
        @endif
        <h3 class="mt-1 text-[22px] font-black leading-snug"><a href="{{ $level->url() }}" class="hover:underline">{{ $level->text('title') }}</a></h3>
        @if ($level->text('tagline'))<div class="text-[15px] font-semibold opacity-90">{{ $level->text('tagline') }}</div>@endif
    </div>
    <div class="flex flex-1 flex-col gap-4 px-6 pb-6 pt-5 text-[15px] leading-7 text-muted">
        @if ($level->text('who'))
            <div>
                <div class="mb-1 text-xs font-extrabold uppercase tracking-wider text-brand-600">{{ rtrim(__('app.levels.who'), ':：') }}</div>
                <p>{{ $level->text('who') }}</p>
            </div>
        @endif
        @if ($learn = $level->learnList())
            <ul class="flex flex-col gap-2 text-ink">
                @foreach ($learn as $item)
                    <li class="flex items-start gap-2.5"><span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-svg-icon name="check" :size="13" /></span><span>{{ $item }}</span></li>
                @endforeach
            </ul>
        @endif
        @if ($level->text('after'))
            <div class="rounded-xl bg-ground px-4 py-3 text-sm leading-6">
                <strong class="text-ink">{{ __('app.levels.after') }}</strong> {{ $level->text('after') }}
            </div>
        @endif
        <div class="mt-auto flex flex-col gap-3 pt-1">
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[13px]">
                @if ($level->text('duration'))<span class="flex items-center gap-1.5"><x-svg-icon name="calendar" :size="15" />{{ $level->text('duration') }}</span>@endif
                <span class="flex items-center gap-1.5"><x-svg-icon name="award" :size="15" />{{ __('app.levels.certificate') }}</span>
            </div>
            {{-- In the level already: continue. Otherwise its own page, where one press enrols (or joins the list for a level that is not open yet). --}}
            @php($joined = $level->joinedBy(auth()->user()))
            @if ($joined && $level->isOpen())
                <a href="{{ $level->continueUrl() }}" class="btn-primary flex items-center justify-center gap-1.5 rounded-xl px-4 py-3 font-extrabold"><x-svg-icon name="check" :size="16" />{{ __('app.join.continue_level', ['n' => n($level->number)]) }}</a>
            @elseif ($joined)
                <a href="{{ $level->url() }}" class="btn-outline flex items-center justify-center gap-1.5 rounded-xl px-4 py-3 font-extrabold"><x-svg-icon name="check" :size="16" />{{ __('app.join.enrolled_tag') }}</a>
            @else
                <a href="{{ $level->url() }}" @class(['flex items-center justify-center gap-1.5 rounded-xl px-4 py-3 font-extrabold', $level->isOpen() || $highlight ? 'btn-primary' : 'btn-outline'])>{{ $level->isOpen() ? __('app.levels.enroll_btn', ['n' => n($level->number)]) : __('app.levels.view', ['n' => n($level->number)]) }}</a>
            @endif
        </div>
    </div>
</article>
