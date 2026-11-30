@php($money = fn ($order) => $order->currency === 'USD' ? '$'.n(number_format($order->total / 100, 2)) : afn($order->total))
@php($tones = ['paid' => 'bg-emerald-50 text-emerald-800', 'pending' => 'bg-accent-100 text-accent-900', 'failed' => 'bg-rose-50 text-rose-800', 'cancelled' => 'bg-slate-100 text-slate-700', 'refunded' => 'bg-slate-100 text-slate-700'])
<x-layouts.app :title="__('app.sub.title')">
    <div class="wrap flex flex-col gap-6 py-6 lg:py-8">
        <header class="max-w-2xl">
            <h1 class="text-2xl font-black sm:text-3xl">{{ __('app.sub.title') }}</h1>
            <p class="mt-1.5 leading-7 text-slate-600">{{ __('app.sub.intro') }}</p>
        </header>

        @if ($enabled)
            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <section @class(['flex flex-col gap-4 rounded-2xl border p-5 sm:p-6', 'border-brand-600 bg-white' => $endsAt, 'border-line bg-white' => ! $endsAt])>
                    <div class="flex items-start gap-4">
                        <span @class(['flex h-12 w-12 shrink-0 items-center justify-center rounded-xl', 'bg-brand-600 text-white' => $endsAt, 'bg-slate-100 text-slate-600' => ! $endsAt])><x-svg-icon :name="$endsAt ? 'check' : 'sparkle'" :size="24" /></span>
                        <div class="min-w-0 flex-1">
                            @if ($endsAt)
                                <h2 class="text-xl font-black">{{ __('app.sub.active_title') }}</h2>
                                <p class="mt-0.5 text-slate-600">{{ __('app.sub.until', ['date' => n($endsAt->translatedFormat('j F Y'))]) }}</p>
                            @elseif ($hadPlan)
                                <h2 class="text-xl font-black">{{ __('app.sub.ended_title') }}</h2>
                                <p class="mt-1 leading-7 text-slate-600">{{ __('app.sub.ended_text') }}</p>
                            @else
                                <h2 class="text-xl font-black">{{ __('app.sub.none_title') }}</h2>
                                <p class="mt-1 leading-7 text-slate-600">{{ __('app.sub.none_text', ['days' => n($days)]) }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($endsAt)
                        <div>
                            <div class="mb-1.5 text-sm font-bold text-brand-700">{{ __('app.sub.days_left', ['n' => n($daysLeft)]) }}</div>
                            <x-progress :value="min(100, (int) round($daysLeft / max(1, $days) * 100))" class="h-2.5" />
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
                        <span class="text-lg font-black">{{ __('app.sub.price_line', ['price' => afn($price), 'days' => n($days)]) }}</span>
                        <form method="POST" action="{{ route('plans.subscribe') }}" class="ms-auto">@csrf
                            <button class="btn-primary rounded-xl px-6 py-3 font-extrabold">{{ $endsAt ? __('app.plan.extend', ['days' => n($days)]) : ($hadPlan ? __('app.plan.renew') : __('app.plan.subscribe')) }}</button>
                        </form>
                    </div>
                    <a href="{{ route('plans') }}" class="self-start text-sm font-bold text-brand-700 hover:underline">{{ __('app.sub.see_what') }}</a>
                </section>

                <section class="rounded-2xl border border-line bg-white p-5">
                    <h2 class="font-black">{{ __('app.sub.how_title') }}</h2>
                    <ul class="mt-3 flex flex-col gap-3 text-sm leading-6 text-slate-700">
                        @foreach (['how1', 'how2', 'how3'] as $key)
                            <li class="flex gap-2.5"><x-svg-icon name="check" :size="16" class="mt-1 shrink-0 text-brand-600" />{{ __('app.sub.'.$key) }}</li>
                        @endforeach
                    </ul>
                </section>
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-black">{{ __('app.sub.owned_title') }} <span class="text-slate-400">{{ n($owned->count()) }}</span></h2>
                @if ($owned->isEmpty())
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('app.sub.owned_none') }}</p>
                @else
                    <ul class="mt-3 flex flex-col divide-y divide-line">
                        @foreach ($owned as $e)
                            <li class="py-2.5 first:pt-0 last:pb-0"><a href="{{ route('courses.show', $e->course) }}" class="font-bold hover:text-brand-700"><bdi>{{ $e->course->title }}</bdi></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            @if ($withPlan->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-5">
                    <h2 class="font-black">{{ __('app.sub.with_plan_title') }} <span class="text-slate-400">{{ n($withPlan->count()) }}</span></h2>
                    <ul class="mt-3 flex flex-col divide-y divide-line">
                        @foreach ($withPlan as $e)
                            <li class="flex items-center gap-2 py-2.5 first:pt-0 last:pb-0">
                                @unless ($endsAt)<x-svg-icon name="lock" :size="15" class="shrink-0 text-slate-500" />@endunless
                                <a href="{{ route('courses.show', $e->course) }}" class="font-bold hover:text-brand-700"><bdi>{{ $e->course->title }}</bdi></a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <section class="rounded-2xl border border-line bg-white p-5">
            <h2 class="font-black">{{ __('app.sub.payments_title') }}</h2>
            @if ($orders->isEmpty())
                <p class="mt-2 text-sm text-slate-600">{{ __('app.sub.payments_none') }}</p>
            @else
                <ul class="mt-3 flex flex-col divide-y divide-line">
                    @foreach ($orders as $order)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0 flex-1 basis-56">
                                <div class="font-bold"><bdi>{{ $order->itemName() }}</bdi></div>
                                <div class="text-sm text-slate-600">{{ n($order->created_at->translatedFormat('j F Y')) }}{{ sep() }}<span dir="ltr">{{ $order->number }}</span></div>
                            </div>
                            <span class="font-black">{{ $money($order) }}</span>
                            <span class="rounded-full px-3 py-1 text-xs font-extrabold {{ $tones[$order->status->value] ?? 'bg-slate-100 text-slate-700' }}">{{ __('app.sub.status_'.$order->status->value) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
