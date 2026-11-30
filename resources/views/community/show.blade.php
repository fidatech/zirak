{{-- One class's community. The page asks for new messages every few seconds (no sockets on shared hosting). --}}
@php($muted = auth()->user()->isMuted())
<x-layouts.app :title="__('app.community.class_link').sep().$course->title">
    <div class="wrap grid gap-5 py-5 lg:grid-cols-[1fr_19rem]"
         x-data="classChat({ feed: @js(route('community.feed', $course)), post: @js(route('community.store', $course)), csrf: @js(csrf_token()), last: {{ (int) ($messages->last()->id ?? 0) }}, failed: @js(__('app.community.failed')), nomic: @js(__('app.community.no_mic')), reported: @js(__('app.community.reported')) })">
        <section class="flex min-h-[70dvh] flex-col overflow-hidden rounded-2xl border border-line bg-ground">
            <header class="flex items-center gap-3 border-b border-line bg-white px-4 py-3">
                <a href="{{ route('community') }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg hover:bg-brand-50" aria-label="{{ __('app.community.title') }}"><x-svg-icon name="back" :size="18" /></a>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-black"><bdi>{{ $course->title }}</bdi></h1>
                    <div class="text-sm text-muted">{{ __('app.community.class_link') }}{{ sep() }}{{ __('app.community.members', ['n' => n($members)]) }}</div>
                </div>
                <a href="{{ route('courses.show', $course) }}" class="btn-outline hidden shrink-0 rounded-lg px-3 py-2 text-sm font-bold sm:block">{{ __('app.levels.continue') }}</a>
            </header>

            <div x-ref="box" class="flex-1 overflow-y-auto px-4 py-4" style="max-height: 62dvh" @click="act($event)">
                @if ($messages->isEmpty())<p x-ref="empty" class="py-10 text-center text-muted">{{ __('app.community.empty') }}</p>@endif
                <ul x-ref="list" class="flex flex-col gap-4" aria-live="polite">
                    @foreach ($messages as $message)@include('community._message')@endforeach
                </ul>
            </div>

            <footer class="border-t border-line bg-white p-3">
                <p x-show="error" x-cloak x-text="error" class="mb-2 rounded-xl bg-red-50 px-4 py-2.5 text-sm font-bold leading-6 text-red-800" role="alert"></p>
                <p x-show="notice" x-cloak x-text="notice" class="mb-2 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-800" role="status"></p>
                @if ($muted)
                    <p class="rounded-xl bg-accent-100 px-4 py-3 font-bold text-accent-900">{{ __('app.community.muted', ['time' => auth()->user()->muted_until->diffForHumans()]) }}</p>
                @else
                    <form class="flex items-end gap-2" @submit.prevent="send()">
                        <label class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl text-slate-600 hover:bg-brand-50 hover:text-brand-700" title="{{ __('app.community.photo') }}">
                            <span class="sr-only">{{ __('app.community.photo') }}</span>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="1.6"/><path d="m4 17 5-4 4 3 3-2 4 3"/></svg>
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event)">
                        </label>
                        <button type="button" @click="voice()" :class="recording ? 'bg-red-600 text-white' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700'" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" title="{{ __('app.community.voice') }}" :aria-pressed="recording.toString()">
                            <span class="sr-only">{{ __('app.community.voice') }}</span>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                        </button>
                        <textarea x-model="body" rows="1" maxlength="1000" dir="auto" placeholder="{{ __('app.community.placeholder') }}" aria-label="{{ __('app.community.placeholder') }}"
                                  @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send(); }"
                                  class="max-h-32 min-h-11 flex-1 resize-none rounded-xl border border-slate-300 px-4 py-2.5 leading-6"></textarea>
                        <button :disabled="busy" class="btn-primary flex h-11 shrink-0 items-center gap-2 rounded-xl px-4 font-extrabold disabled:opacity-60"><x-svg-icon name="send" :size="17" /><span class="hidden sm:inline">{{ __('app.community.send') }}</span></button>
                    </form>
                    <p x-show="recording" x-cloak class="mt-2 text-sm font-bold text-red-700">{{ __('app.community.recording') }}</p>
                @endif
            </footer>
        </section>

        <aside class="flex flex-col gap-4">
            @if (app(\App\Services\Tutor\TutorService::class)->available())
                <div class="flex items-start gap-3 rounded-2xl bg-brand-600 p-5 text-white"><x-svg-icon name="sparkle" :size="22" class="mt-0.5 shrink-0 text-accent-400" /><p class="text-sm font-semibold leading-6">{{ __('app.community.assistant_hint') }}</p></div>
            @endif
            <div class="rounded-2xl border border-line bg-white p-5">
                <h2 class="flex items-center gap-2 font-black"><x-svg-icon name="shield" :size="18" class="text-brand-600" />{{ __('app.community.rules_title') }}</h2>
                <ol class="mt-3 flex list-decimal flex-col gap-2 ps-5 text-sm leading-6 text-slate-700">
                    @foreach (['rule1', 'rule2', 'rule3', 'rule4'] as $rule)<li>{{ __('app.community.'.$rule) }}</li>@endforeach
                </ol>
            </div>
        </aside>
    </div>

    <script>
        function classChat(cfg) {
            return {
                last: cfg.last, body: '', busy: false, error: '', notice: '', recording: false, rec: null,
                init() {
                    this.scroll();
                    setInterval(() => this.poll(), 7000);
                    document.addEventListener('visibilitychange', () => { if (! document.hidden) this.poll(); });
                },
                scroll() { this.$nextTick(() => { this.$refs.box.scrollTop = this.$refs.box.scrollHeight; }); },
                async poll() {
                    if (document.hidden) return;
                    try {
                        const res = await fetch(cfg.feed + '?after=' + this.last, { headers: { Accept: 'application/json' } });
                        if (! res.ok) return;
                        const data = await res.json();
                        if (data.html) {
                            const box = this.$refs.box, near = box.scrollHeight - box.scrollTop - box.clientHeight < 220;
                            this.$refs.list.insertAdjacentHTML('beforeend', data.html);
                            this.last = data.last;
                            if (this.$refs.empty) this.$refs.empty.remove();
                            if (near) this.scroll();
                        }
                        (data.gone || []).forEach((id) => this.$refs.list.querySelector('[data-id="' + id + '"]')?.remove());
                    } catch (e) {}
                },
                async send(file) {
                    const text = this.body.trim();
                    if (this.busy || (! text && ! file)) return;
                    this.busy = true; this.error = ''; this.notice = '';
                    const form = new FormData();
                    if (text) form.append('body', text);
                    if (file) form.append('attachment', file, file.name || 'voice.webm');
                    try {
                        const res = await fetch(cfg.post, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf }, body: form });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok) { if (! file || text) this.body = ''; await this.poll(); this.scroll(); }
                        else this.error = data.errors ? Object.values(data.errors)[0][0] : (data.message || cfg.failed);
                    } catch (e) { this.error = cfg.failed; }
                    this.busy = false;
                },
                pick(event) { const file = event.target.files[0]; event.target.value = ''; if (file) this.send(file); },
                async voice() {
                    if (this.recording) { this.rec.stop(); return; }
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: true }), parts = [];
                        this.rec = new MediaRecorder(stream);
                        this.rec.ondataavailable = (e) => parts.push(e.data);
                        this.rec.onstop = () => {
                            stream.getTracks().forEach((t) => t.stop());
                            clearTimeout(this.limit); this.recording = false;
                            const type = (this.rec.mimeType || 'audio/webm').split(';')[0];
                            const ext = type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm');
                            this.send(new File([new Blob(parts, { type })], 'voice.' + ext, { type }));
                        };
                        this.rec.start(); this.recording = true;
                        this.limit = setTimeout(() => this.rec.stop(), 60000); // one minute at most
                    } catch (e) { this.error = cfg.nomic; }
                },
                async act(event) {
                    const button = event.target.closest('[data-act]');
                    if (! button) return;
                    const remove = button.dataset.act === 'remove';
                    try {
                        const res = await fetch(button.dataset.url, { method: remove ? 'DELETE' : 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf } });
                        if (! res.ok) return;
                        if (remove) button.closest('[data-id]').remove(); else { button.remove(); this.notice = cfg.reported; }
                    } catch (e) {}
                },
            };
        }
    </script>
</x-layouts.app>
