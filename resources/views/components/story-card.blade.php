@props(['story'])
{{-- One approved student story. The video loads only when tapped (low data). --}}
<article class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-6">
    @if ($story->videoEmbedUrl())
        <div class="relative aspect-video overflow-hidden rounded-xl bg-brand-900" x-data="{ play: false }">
            <template x-if="play"><iframe src="{{ $story->videoEmbedUrl() }}" class="absolute inset-0 h-full w-full" allow="encrypted-media; picture-in-picture" allowfullscreen loading="lazy" title="{{ __('app.stories.watch') }}"></iframe></template>
            <button type="button" x-show="! play" @click="play = true" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-white">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-accent-400 text-accent-900"><x-svg-icon name="play" :size="24" /></span>
                <span class="font-bold">{{ __('app.stories.watch') }}</span>
            </button>
        </div>
    @endif
    <p dir="auto" class="flex-1 whitespace-pre-line text-[17px] leading-8 text-ink">{{ $story->body }}</p>
    <div class="flex items-center gap-3 border-t border-line pt-4">
        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-600 font-black text-white" aria-hidden="true">{{ mb_substr($story->user->publicName(), 0, 1) }}</span>
        <div class="min-w-0">
            <div class="font-extrabold"><bdi>{{ $story->user->publicName() }}</bdi></div>
            @if ($story->course)<div class="truncate text-sm text-muted"><bdi>{{ $story->course->title }}</bdi></div>@endif
        </div>
    </div>
</article>
