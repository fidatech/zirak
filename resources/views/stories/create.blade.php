<x-layouts.app :title="__('app.stories.new_title')">
    <div class="wrap grid gap-6 py-6 lg:grid-cols-[1.2fr_0.8fr]">
        <form method="POST" action="{{ route('stories.store') }}" class="flex flex-col gap-5 rounded-2xl border border-line bg-white p-6"
              x-data="{ state: 'idle', progress: 0, videoId: '', error: '',
                  async pick(event) {
                      const file = event.target.files[0]; if (! file) return;
                      if (file.size > 200 * 1024 * 1024) { this.error = @js(__('app.stories.video_big')); event.target.value = ''; return; }
                      this.error = ''; this.state = 'uploading'; this.progress = 0;
                      try {
                          const res = await fetch(@js(route('stories.video')), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) } });
                          if (! res.ok) throw new Error();
                          window.zirakStoryUpload(file, await res.json(), { progress: (p) => this.progress = p, done: (id) => { this.videoId = id; this.state = 'done'; }, failed: () => this.state = 'failed' });
                      } catch (e) { this.state = 'failed'; }
                  } }">
            @csrf
            <div>
                <h1 class="text-2xl font-black">{{ __('app.stories.new_title') }}</h1>
                <p class="mt-2 leading-7 text-muted">{{ __('app.stories.new_text') }}</p>
            </div>
            <label class="flex flex-col gap-1.5">
                <span class="font-bold">{{ __('app.stories.f_body') }}</span>
                <textarea name="body" rows="6" required minlength="30" maxlength="1200" dir="auto" class="rounded-xl border border-slate-300 px-4 py-3 leading-7">{{ old('body') }}</textarea>
                <span class="text-sm text-slate-600">{{ __('app.stories.f_body_help') }}</span>
                @error('body')<span class="text-sm font-bold text-red-700">{{ $message }}</span>@enderror
            </label>
            @if ($courses->isNotEmpty())
                <label class="flex flex-col gap-1.5">
                    <span class="font-bold">{{ __('app.stories.f_course') }}</span>
                    <select name="course_id" class="rounded-xl border border-slate-300 px-4 py-3">
                        <option value="">{{ __('app.stories.f_course_none') }}</option>
                        @foreach ($courses as $course)<option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ $course->title }}</option>@endforeach
                    </select>
                </label>
            @endif
            @if ($video)
                <div class="flex flex-col gap-2 rounded-xl bg-ground p-4">
                    <span class="font-bold">{{ __('app.stories.f_video') }}</span>
                    <span class="text-sm leading-6 text-slate-600">{{ __('app.stories.f_video_help') }}</span>
                    <label x-show="state === 'idle' || state === 'failed'" class="btn-outline flex cursor-pointer items-center gap-2 self-start rounded-xl px-5 py-3 font-bold">
                        <x-svg-icon name="play" :size="17" />{{ __('app.stories.video_pick') }}
                        <input type="file" accept="video/*" class="sr-only" @change="pick($event)">
                    </label>
                    <div x-show="state === 'uploading'" x-cloak>
                        <div class="h-2.5 rounded-full bg-brand-100"><div class="h-2.5 rounded-full bg-brand-600 transition-all" :style="'width:' + progress + '%'"></div></div>
                        <p class="mt-1.5 text-sm font-bold text-brand-700" x-text="@js(__('app.stories.video_uploading')).replace(':p', progress)"></p>
                    </div>
                    <p x-show="state === 'done'" x-cloak class="flex items-center gap-2 font-bold text-emerald-700"><x-svg-icon name="check" :size="18" />{{ __('app.stories.video_done') }}</p>
                    <p x-show="state === 'failed'" x-cloak class="text-sm font-bold text-red-700">{{ __('app.stories.video_failed') }}</p>
                    <p x-show="error" x-cloak x-text="error" class="text-sm font-bold text-red-700"></p>
                    <input type="hidden" name="video_id" :value="videoId">
                </div>
            @endif
            <button :disabled="state === 'uploading'" class="btn-primary self-start rounded-xl px-7 py-3.5 font-extrabold disabled:opacity-60">{{ __('app.stories.send') }}</button>
        </form>

        <aside class="flex flex-col gap-3">
            <h2 class="text-lg font-black">{{ __('app.stories.mine') }}</h2>
            @forelse ($mine as $story)
                <div class="rounded-2xl border border-line bg-white p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class(['rounded-full px-2.5 py-0.5 text-xs font-extrabold', 'bg-accent-100 text-accent-900' => $story->status === 'pending', 'bg-emerald-50 text-emerald-800' => $story->status === 'approved', 'bg-red-50 text-red-800' => $story->status === 'rejected'])>{{ __('app.stories.st_'.$story->status) }}</span>
                        @if ($story->video_id)<span class="text-xs font-bold text-muted">{{ __('app.stories.has_video') }}</span>@endif
                        <span class="ms-auto text-xs text-muted">{{ $story->created_at->diffForHumans() }}</span>
                    </div>
                    <p dir="auto" class="mt-2 line-clamp-4 text-sm leading-6 text-slate-700">{{ $story->body }}</p>
                    @if ($story->status === 'rejected' && $story->reject_reason)
                        <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm leading-6 text-red-900"><strong>{{ __('app.stories.reason') }}</strong> {{ $story->reject_reason }}</p>
                    @endif
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-line bg-white p-6 text-center text-muted">{{ __('app.stories.empty') }}</p>
            @endforelse
            <a href="{{ route('stories') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('app.stories.see_all') }}</a>
        </aside>
    </div>
    @if ($video) @vite('resources/js/story-upload.js') @endif
</x-layouts.app>
