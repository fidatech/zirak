@props(['category', 'size' => 64])
@php([$soft, $strong] = $category->palette())
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" aria-hidden="true" {{ $attributes }}>
    <circle cx="32" cy="32" r="30" fill="#fff"/>
    @switch($category->icon)
        @case('film')<rect x="14" y="22" width="26" height="20" rx="4" fill="{{ $strong }}"/><path d="m40 28 10-5v18l-10-5z" fill="{{ $strong }}"/>@break
        @case('story')<path d="M16 18h32v22H26l-10 8z" fill="{{ $strong }}"/><path d="M23 26h18M23 32h11" stroke="#fff" stroke-width="3" stroke-linecap="round"/>@break
        @case('code')<rect x="12" y="16" width="40" height="30" rx="5" fill="{{ $strong }}"/><path d="m26 26-5 5 5 5M38 26l5 5-5 5" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round"/>@break
        @case('palette')<circle cx="26" cy="28" r="10" fill="{{ $strong }}"/><rect x="30" y="30" width="16" height="16" rx="3" fill="{{ $strong }}" opacity=".7"/><path d="m14 48 8-12 8 12z" fill="{{ $strong }}"/>@break
        @case('book')<path d="M14 18h16a4 4 0 0 1 4 4v24a4 4 0 0 0-4-4H14zM50 18H38a4 4 0 0 0-4 4v24a4 4 0 0 1 4-4h12z" fill="{{ $strong }}"/>@break
        @case('camera')<rect x="12" y="22" width="40" height="26" rx="5" fill="{{ $strong }}"/><path d="M24 22l3-5h10l3 5" fill="{{ $strong }}"/><circle cx="32" cy="35" r="7" fill="#fff"/>@break
        @case('music')<path d="M26 44V20l18-4v24" stroke="{{ $strong }}" stroke-width="4" fill="none"/><circle cx="22" cy="44" r="5" fill="{{ $strong }}"/><circle cx="40" cy="40" r="5" fill="{{ $strong }}"/>@break
        @case('chart')<path d="M16 46V30M26 46V20M36 46V34M46 46V24" stroke="{{ $strong }}" stroke-width="6" stroke-linecap="round"/>@break
        @case('language')<rect x="12" y="16" width="24" height="20" rx="4" fill="{{ $strong }}"/><rect x="28" y="28" width="24" height="20" rx="4" fill="{{ $strong }}" opacity=".6"/>@break
        @case('shield')<path d="M32 12 14 19v13c0 11 7.5 18 18 21 10.5-3 18-10 18-21V19z" fill="{{ $strong }}"/><path d="m24 32 6 6 11-12" stroke="#fff" stroke-width="3.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>@break
        @case('terminal')<rect x="11" y="16" width="42" height="32" rx="5" fill="{{ $strong }}"/><path d="m20 26 7 6-7 6M31 39h12" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>@break
        @case('network')<path d="M32 22v12M32 34 19 42M32 34l13 8" stroke="{{ $strong }}" stroke-width="3.5" stroke-linecap="round"/><circle cx="32" cy="19" r="7" fill="{{ $strong }}"/><circle cx="18" cy="43" r="7" fill="{{ $strong }}"/><circle cx="46" cy="43" r="7" fill="{{ $strong }}"/>@break
        @case('phone')<rect x="20" y="11" width="24" height="42" rx="5" fill="{{ $strong }}"/><rect x="24" y="17" width="16" height="24" rx="2" fill="#fff"/><circle cx="32" cy="47" r="2.5" fill="#fff"/>@break
        @case('megaphone')<path d="M14 27h8l20-10v30L22 37h-8z" fill="{{ $strong }}"/><path d="M20 37v9a3 3 0 0 0 3 3h3v-9" fill="{{ $strong }}"/><path d="M47 26c3 3 3 9 0 12" stroke="{{ $strong }}" stroke-width="3.5" fill="none" stroke-linecap="round"/>@break
        @case('motion')<circle cx="40" cy="32" r="13" fill="{{ $strong }}"/><path d="m36 26 10 6-10 6z" fill="#fff"/><path d="M12 24h10M10 32h12M12 40h10" stroke="{{ $strong }}" stroke-width="3.5" stroke-linecap="round"/>@break
        @case('briefcase')<path d="M25 22v-4a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v4" stroke="{{ $strong }}" stroke-width="3.5" fill="none"/><rect x="12" y="22" width="40" height="26" rx="5" fill="{{ $strong }}"/><path d="M12 33h40" stroke="#fff" stroke-width="3"/><rect x="28" y="30" width="8" height="6" rx="1.5" fill="#fff"/>@break
        @case('monitor')<rect x="11" y="15" width="42" height="27" rx="4" fill="{{ $strong }}"/><rect x="16" y="20" width="32" height="17" rx="1.5" fill="#fff"/><path d="M26 49h12M32 42v7" stroke="{{ $strong }}" stroke-width="3.5" stroke-linecap="round"/>@break
        @case('link')<path d="M28 36a8 8 0 0 0 11.3 0l7-7A8 8 0 0 0 35 17.7l-3 3M36 28a8 8 0 0 0-11.3 0l-7 7A8 8 0 0 0 29 46.3l3-3" stroke="{{ $strong }}" stroke-width="5" fill="none" stroke-linecap="round"/>@break
        @case('box')<path d="M32 13 13 22v20l19 9 19-9V22z" fill="{{ $strong }}"/><path d="M13 22l19 9 19-9M32 31v20" stroke="#fff" stroke-width="3" fill="none" stroke-linejoin="round"/>@break
        @case('translate')<rect x="10" y="14" width="26" height="22" rx="4" fill="{{ $strong }}"/><path d="M17 30l6-11 6 11M19 26.5h8" stroke="#fff" stroke-width="2.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/><rect x="28" y="28" width="26" height="22" rx="4" fill="{{ $strong }}" opacity=".65"/><path d="M35 35h12M41 35v-2M45 35c-1 5-4 8-9 10M38 39c2 3 5 5 9 6" stroke="#fff" stroke-width="2.5" fill="none" stroke-linecap="round"/>@break
        @default<rect x="18" y="18" width="28" height="28" rx="6" fill="{{ $strong }}"/><circle cx="27" cy="30" r="3" fill="#fff"/><circle cx="37" cy="30" r="3" fill="#fff"/><path d="M26 38h12" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
    @endswitch
</svg>
