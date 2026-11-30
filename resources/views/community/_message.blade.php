@php
    $mine = $message->user_id === auth()->id();
    $author = $message->user;
    $bot = (bool) $message->is_bot;
    $name = $bot ? __('app.community.assistant') : ($author?->publicName() ?? '?');
    $staff = $bot ? __('app.community.assistant_tag') : ($author?->isAdmin() ? __('app.community.team') : ($author && $message->course?->teacher_id === $author->id ? __('app.community.teacher') : null));
    $badge = $author ? \App\Support\Badges::top(\App\Support\Badges::keys($author)) : null;
@endphp
<li data-id="{{ $message->id }}" @class(['group flex gap-3', 'flex-row-reverse' => $mine])>
    <span @class(['mt-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black', 'bg-brand-600 text-white' => $mine, 'bg-accent-400 text-accent-900' => ! $mine && $staff, 'bg-brand-50 text-brand-700' => ! $mine && ! $staff]) aria-hidden="true">@if ($bot)<x-svg-icon name="sparkle" :size="18" />@else{{ mb_substr($name, 0, 1) }}@endif</span>
    <div @class(['flex max-w-[82%] flex-col gap-1 sm:max-w-[70%]', 'items-end' => $mine])>
        <div class="flex flex-wrap items-center gap-x-2 text-xs text-slate-600">
            <bdi class="font-bold text-ink">{{ $name }}</bdi>
            @if ($badge)<span class="flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 font-bold text-brand-700" title="{{ \App\Support\Badges::name($badge) }}"><x-svg-icon name="award" :size="12" />{{ \App\Support\Badges::name($badge) }}</span>@endif
            @if ($staff)<span class="rounded-full bg-accent-100 px-2 py-0.5 font-bold text-accent-900">{{ $staff }}</span>@endif
            <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->diffForHumans(null, true) }}</time>
        </div>
        <div @class(['rounded-2xl px-4 py-2.5 text-[15px] leading-7', 'rounded-se-md bg-brand-600 text-white' => $mine, 'rounded-ss-md border border-line bg-white text-ink' => ! $mine])>
            @if ($message->attachment_kind === 'image')
                <a href="{{ route('community.file', $message) }}" target="_blank" rel="noopener"><img src="{{ route('community.file', $message) }}" alt="" loading="lazy" class="mb-1 max-h-72 rounded-xl"></a>
            @elseif ($message->attachment_kind === 'audio')
                <audio controls preload="none" src="{{ route('community.file', $message) }}" class="max-w-full"></audio>
            @endif
            @if ($message->body)<p dir="auto" class="whitespace-pre-line break-words">{{ $message->body }}</p>@endif
        </div>
        <div class="flex gap-3 text-xs font-bold opacity-70 transition group-hover:opacity-100">
            @unless ($mine || $bot)<button type="button" data-act="report" data-url="{{ route('community.report', $message) }}" class="text-slate-600 hover:text-red-700">{{ __('app.community.report') }}</button>@endunless
            @if ($mine || ($moderator ?? false))<button type="button" data-act="remove" data-url="{{ route('community.destroy', $message) }}" class="text-slate-600 hover:text-red-700">{{ __('app.community.remove') }}</button>@endif
        </div>
    </div>
</li>
