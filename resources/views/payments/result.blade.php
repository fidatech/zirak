<x-layouts.app>
    <div class="wrap py-10 lg:py-14">
        <div class="mx-auto flex max-w-md flex-col items-center gap-4 rounded-2xl border border-line bg-white p-6 text-center sm:p-8">
            @if ($status === 'success')
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-svg-icon name="check" :size="34" /></span>
                <h1 class="text-2xl font-black">{{ __('app.pay.success_title') }}</h1>
                <p class="leading-7 text-slate-600">{{ $order->isSubscription() ? __('app.pay.success_plan') : __('app.pay.success_course') }}</p>
                <a href="{{ $order->isSubscription() || ! $order->course ? route('levels') : route('courses.show', $order->course) }}" class="btn-primary w-full rounded-xl px-6 py-3 font-extrabold">{{ $order->isSubscription() ? __('app.pay.go_classes') : __('app.pay.go_class') }}</a>
            @elseif ($status === 'pending')
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-accent-100 text-accent-900"><x-svg-icon name="calendar" :size="30" /></span>
                <h1 class="text-2xl font-black">{{ __('app.pay.pending_title') }}</h1>
                <p class="leading-7 text-slate-600">{{ __('app.pay.pending_text') }}</p>
                <a href="{{ request()->fullUrl() }}" class="btn-outline w-full rounded-xl px-6 py-3 font-extrabold">{{ __('app.pay.check_again') }}</a>
                <script>setTimeout(() => location.reload(), 7000)</script>
            @else
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-rose-50 text-rose-700"><x-svg-icon name="lock" :size="30" /></span>
                <h1 class="text-2xl font-black">{{ __('app.pay.failed_title') }}</h1>
                <p class="leading-7 text-slate-600">{{ __('app.pay.failed_text') }}</p>
                <a href="{{ $order->isSubscription() || ! $order->course ? route('subscription') : route('courses.show', $order->course) }}" class="btn-primary w-full rounded-xl px-6 py-3 font-extrabold">{{ __('app.pay.try_again') }}</a>
            @endif
            <p class="text-sm text-slate-600">{{ __('app.sub.col_number') }}: <span dir="ltr" class="font-bold">{{ $order->number }}</span></p>
            <a href="{{ route('subscription') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('app.pay.my_payments') }}</a>
        </div>
    </div>
</x-layouts.app>
