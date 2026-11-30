@props(['course', 'planOn' => false])
{{-- One course in the list (Udemy-style result row): picture, title, description, teacher, details, price. --}}
@php
    [$soft, $strong, $dark] = $course->category->palette();
    $minutes = isset($course->lessons_sum_duration_seconds) ? (int) ceil($course->lessons_sum_duration_seconds / 60) : null;
    $by = $course->relationLoaded('teacher') && $course->teacher ? $course->teacher->publicName() : ($course->instructor_name ?: __('app.brand'));
@endphp
<article class="group relative flex gap-4 border-b border-line py-5 sm:gap-5">
    <div class="relative flex h-20 w-28 shrink-0 items-center justify-center overflow-hidden rounded-lg sm:h-36 sm:w-60" style="background: {{ $soft }}">
        <x-subject-art :category="$course->category" :size="56" />
        @if (in_array($course->id, auth()->user()?->openCourseIds() ?? [], true))
            <span class="absolute bottom-2 start-2 flex items-center gap-1 rounded bg-brand-600 px-1.5 py-0.5 text-[11px] font-extrabold text-white"><x-svg-icon name="check" :size="12" />{{ __('app.join.enrolled_tag') }}</span>
        @endif
        @if ($course->is_featured)
            <span class="absolute start-2 top-2 hidden rounded bg-accent-400 px-1.5 py-0.5 text-[11px] font-extrabold text-accent-900 sm:block">{{ __('app.courseui.pick') }}</span>
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:gap-6">
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h3 class="text-base font-extrabold leading-snug text-ink sm:text-[17px]">
                <a href="{{ route('courses.show', $course) }}" dir="auto" class="after:absolute after:inset-0 group-hover:text-brand-700"><bdi>{{ $course->title }}</bdi></a>
            </h3>
            @if ($course->subtitle)<p dir="auto" class="line-clamp-2 hidden text-sm leading-6 text-slate-600 sm:block"><bdi>{{ $course->subtitle }}</bdi></p>@endif
            <div class="truncate text-xs text-muted">{{ __('app.courseui.by', ['name' => $by]) }}</div>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
                @if ($minutes)<span>{{ duration($minutes) }}</span><span aria-hidden="true">{{ sep() }}</span>@endif
                @isset($course->lessons_count)<span>{{ n($course->lessons_count) }} {{ __('app.lessons') }}</span><span aria-hidden="true">{{ sep() }}</span>@endisset
                <span>{{ $course->level->label() }}</span><span aria-hidden="true">{{ sep() }}</span>
                <span>{{ $course->languageLabel() }}</span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <span class="rounded px-1.5 py-0.5 text-[11px] font-bold" style="background: {{ $soft }}; color: {{ $dark }}">{{ $course->category->name() }}</span>
                @if (! empty($course->enrollments_count))<span class="text-xs text-muted">{{ __('app.courseui.students', ['n' => n($course->enrollments_count)]) }}</span>@endif
            </div>
        </div>
        <div class="flex shrink-0 flex-row items-center gap-3 sm:flex-col sm:items-end sm:gap-1 sm:text-end">
            @if ($course->is_free)
                <span class="text-base font-extrabold text-emerald-700 sm:text-lg">{{ __('app.free') }}</span>
            @else
                <span class="text-base font-extrabold text-ink sm:text-lg">{{ afn($course->price_afn) }}</span>
                @if ($planOn)<span class="text-[11px] font-semibold text-brand-700">{{ __('app.catalog.in_plus') }}</span>@endif
            @endif
        </div>
    </div>
</article>
