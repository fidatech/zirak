<x-filament-widgets::widget>
    <div class="zk-welcome">
        <div class="relative z-10 flex flex-col gap-4 ">
            <div>
                <h2 class="text-xl font-black tracking-tight text-gray-950 sm:text-2xl">Welcome back, {{ $name }}!</h2>
                <p class="mt-1 text-sm text-gray-600">{{ now()->format('l, j F Y') }} — here is what needs your attention at Zirak today.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($items as $item)
                    <a href="{{ $item['url'] }}" class="zk-pill text-gray-800 hover:text-primary-600">
                        @svg($item['icon'], 'zk-pill-icon', ['aria-hidden' => 'true']){{ $item['label'] }}
                        <span class="zk-pill-count" @style(['background: #e2e8f0; color: #64748b' => ! $item['count']])>{{ $item['count'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
