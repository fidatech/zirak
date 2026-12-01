<?php

namespace App\Services\Telegram;

use App\Models\AiLevel;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\LessonCompletion;
use App\Models\LevelInterest;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\ProgressService;
use App\Services\SubscriptionService;
use App\Services\Tutor\TutorService;
use App\Support\Badges;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The Zirak bot. Handles updates sent by Telegram to the webhook: a menu of buttons (each press redraws the same
 * message), the same screens as commands, one-press enrolment, and questions to the AI tutor as plain messages.
 * Paying always happens on the website; the bot only links there.
 */
class TelegramBot
{
    /** Command → screen. The same names are registered with Telegram by zirak:telegram-setup. */
    public const COMMANDS = ['menu', 'next', 'classes', 'levels', 'progress', 'certificates', 'plus', 'ask', 'settings', 'help'];

    private const LANGUAGES = ['en' => 'English', 'prs' => 'دری', 'ps' => 'پښتو'];

    public function __construct(
        private TelegramClient $telegram,
        private TelegramAuthService $auth,
        private ProgressService $progress,
        private EnrollmentService $enrollments,
        private TutorService $tutor,
    ) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->callback($update['callback_query']);

            return;
        }

        $message = $update['message'] ?? null;
        if (! $message || ($message['chat']['type'] ?? '') !== 'private' || ! isset($message['from']['id'])) {
            return; // only private chats with the bot
        }

        $from = $message['from'];
        $chatId = $message['chat']['id'];
        $user = $this->person($from);

        $text = trim($message['text'] ?? '');
        if ($text === '') {
            return; // photos, stickers and the like: nothing to do
        }
        if (! str_starts_with($text, '/')) {
            $this->question($chatId, $user, $text);

            return;
        }

        [$command, $payload] = array_pad(explode(' ', $text, 2), 2, '');
        $command = strtolower(ltrim(explode('@', $command)[0], '/'));

        if ($command === 'start' && str_starts_with($payload, 'login_')) {
            $this->auth->received(substr($payload, 6), $from, $chatId);

            return;
        }
        if ($command === 'ask' && trim($payload) !== '') {
            $this->question($chatId, $user, trim($payload));

            return;
        }
        if ($command === 'stop' && $user) {
            $user->forceFill(['telegram_reminders' => false])->save();
        }

        $screen = match ($command) {
            'start', 'menu' => 'home',
            'next', 'classes', 'levels', 'progress', 'plus', 'ask', 'settings', 'help' => $command,
            'certificates' => 'certs',
            'language', 'reminders', 'stop' => 'settings',
            default => 'help',
        };
        $this->telegram->send($chatId, ...$this->screen($screen, $user));
    }

    /** Sets the language for this update and returns the Zirak account behind the Telegram account, if any. */
    private function person(array $from): ?User
    {
        $user = isset($from['id']) ? User::where('telegram_id', $from['id'])->first() : null;
        App::setLocale($user?->locale ?: TelegramClient::locale($from['language_code'] ?? null));

        return $user;
    }

    private function callback(array $query): void
    {
        $from = $query['from'] ?? [];
        $data = (string) ($query['data'] ?? '');
        $chatId = $query['message']['chat']['id'] ?? null;
        $messageId = $query['message']['message_id'] ?? null;

        // "Yes, it's me" / "No" on a login request.
        if (preg_match('/^tg_(ok|no):(\d+)$/', $data, $m)) {
            App::setLocale(TelegramClient::locale($from['language_code'] ?? null));
            $login = $this->auth->answer((int) $m[2], $m[1] === 'ok', $from['id'] ?? 0);
            $text = match (true) {
                $login === null => __('app.telegram.expired'),
                $login->status === 'confirmed' => __('app.telegram.confirmed'),
                default => __('app.telegram.cancelled'),
            };
            $this->telegram->answerCallback($query['id']);
            if ($chatId && $messageId) {
                $this->telegram->edit($chatId, $messageId, $text);
            }

            return;
        }

        $user = $this->person($from);
        $this->telegram->answerCallback($query['id']);
        if (! $chatId || ! $messageId || ! preg_match('/^m:([a-z]+)(?::([a-z0-9]+))?$/', $data, $m)) {
            return;
        }
        [$text, $buttons] = $this->screen($m[1], $user, $m[2] ?? null);
        $this->telegram->edit($chatId, $messageId, $text, $buttons);
    }

    /**
     * One screen of the bot: its text and its rows of buttons.
     *
     * @return array{0:string,1:array}
     */
    public function screen(string $name, ?User $user, ?string $arg = null): array
    {
        // Screens anyone can open; everything else needs a connected Zirak account.
        if (! $user && ! in_array($name, ['levels', 'level', 'help'], true)) {
            return [__('app.telegram.welcome')."\n\n".__('app.telegram.not_linked'), [
                [$this->link('b_signup', route('login'))],
                [$this->press('b_levels', 'levels'), $this->press('b_help', 'help')],
            ]];
        }

        return match ($name) {
            'next' => $this->nextScreen($user),
            'classes' => $this->classesScreen($user),
            'class' => $this->classScreen($user, (int) $arg),
            'levels' => $this->levelsScreen($user),
            'level' => $this->levelScreen($user, (int) $arg),
            'enroll' => $this->enrolScreen($user, (int) $arg),
            'progress' => $this->progressScreen($user),
            'certs' => $this->certificatesScreen($user),
            'plus' => $this->plusScreen($user),
            'ask' => $this->askScreen($user, $arg ? (int) $arg : null),
            'settings' => $this->settingsScreen($user),
            'lang' => $this->languageChosen($user, (string) $arg),
            'rem' => $this->remindersChosen($user, $arg === '1'),
            'help' => [__('app.telegram.commands'), [[$user ? $this->back() : $this->link('open_site', route('home'))]]],
            default => $this->homeScreen($user),
        };
    }

    private function homeScreen(User $user): array
    {
        $step = $this->nextStep($user);

        return [
            __('app.telegram.menu_hello', ['name' => $user->displayName()]).($step ? "\n\n".$step['text'] : ''),
            array_values(array_filter([
                $step ? [$this->link('b_continue', $step['url'])] : null,
                [$this->press('b_classes', 'classes'), $this->press('b_levels', 'levels')],
                [$this->press('b_progress', 'progress'), $this->press('b_certs', 'certs')],
                [$this->press('b_ask', 'ask'), $this->press('cmd_plus', 'plus')],
                [$this->press('b_settings', 'settings'), $this->press('b_help', 'help')],
            ])),
        ];
    }

    private function nextScreen(User $user): array
    {
        $step = $this->nextStep($user);

        return $step
            ? [$step['text'], [[$this->link('b_continue', $step['url'])], [$this->back()]]]
            : [__('app.telegram.no_course'), [[$this->press('b_levels', 'levels')], [$this->back()]]];
    }

    private function classesScreen(User $user): array
    {
        $courses = Course::whereIn('id', $user->openCourseIds())->orderBy('id')->take(10)->get();
        if ($courses->isEmpty()) {
            return [__('app.telegram.classes_none'), [[$this->press('b_levels', 'levels')], [$this->back()]]];
        }

        $lines = [];
        $buttons = [];
        foreach ($courses as $i => $course) {
            $percent = $this->progress->courseState($user, $course)['percent'];
            $lines[] = n($i + 1).'. '.$course->title.sep().pct($percent);
            $buttons[] = [$this->press(n($i + 1).'. '.Str::limit($course->title, 40), 'class', (string) $course->id, raw: true)];
        }
        $buttons[] = [$this->press('b_join_more', 'levels'), $this->back()];

        return [__('app.telegram.classes_title')."\n\n".implode("\n", $lines), $buttons];
    }

    private function classScreen(User $user, int $courseId): array
    {
        $course = Course::find($courseId);
        if (! $course || ! in_array($course->id, $user->openCourseIds(), true)) {
            return [__('app.telegram.not_enrolled'), [[$this->press('b_classes', 'classes')]]];
        }
        $state = $this->progress->courseState($user, $course);
        $next = $state['next'];
        $status = match (true) {
            $state['complete'] => __('app.telegram.class_done'),
            $next !== null => __('app.telegram.class_next', ['step' => __('app.chapter.'.$next['tab']), 'chapter' => $next['chapter']->title]),
            default => __('app.learn.no_lessons_title'),
        };

        return [$course->title."\n".pct($state['percent']).sep().$status, [
            [$this->link($next ? 'b_continue' : 'b_open_class', route('courses.continue', $course))],
            [$this->link('b_community', route('community.show', $course)), $this->press('b_ask', 'ask', (string) $course->id)],
            [$this->press('b_classes', 'classes'), $this->back()],
        ]];
    }

    private function levelsScreen(?User $user): array
    {
        $levels = AiLevel::active()->with('course')->orderBy('number')->get();
        $lines = [];
        $buttons = [];
        foreach ($levels as $level) {
            $status = $level->joinedBy($user) ? 'st_in' : ($level->isOpen() ? 'st_open' : 'st_soon');
            $lines[] = __('app.telegram.level_line', ['n' => n($level->number), 'title' => $level->text('title'), 'status' => __('app.telegram.'.$status)]);
            $buttons[] = [$this->press(__('app.levels.level_n', ['n' => n($level->number)]).sep().Str::limit($level->text('title'), 30), 'level', (string) $level->number, raw: true)];
        }
        $buttons[] = [$user ? $this->back() : $this->link('b_signup', route('login'))];

        return [__('app.telegram.levels_title')."\n\n".implode("\n", $lines), $buttons];
    }

    private function levelScreen(?User $user, int $number): array
    {
        $level = AiLevel::active()->with('course')->where('number', $number)->first();
        if (! $level) {
            return $this->levelsScreen($user);
        }
        $text = __('app.levels.level_n', ['n' => n($level->number)]).sep().$level->text('title')
            ."\n".$level->text('tagline')
            ."\n\n".__('app.telegram.level_price', ['price' => $level->priceLabel() ?? __('app.plan.name')]);

        $action = match (true) {
            ! $user => $this->link(__('app.telegram.b_enroll', ['n' => n($level->number)]), route('levels.join', $level->number), raw: true),
            $level->joinedBy($user) && $level->isOpen() => $this->link('b_continue', $level->continueUrl()),
            $level->joinedBy($user) => null, // already on the list of a level that has not opened
            default => $this->press(__('app.telegram.b_enroll', ['n' => n($level->number)]), 'enroll', (string) $level->number, raw: true),
        };

        return [$text, array_values(array_filter([
            $action ? [$action] : null,
            [$this->link('b_site', $level->url())],
            [$this->press('b_levels', 'levels'), $user ? $this->back() : $this->press('b_help', 'help')],
        ]))];
    }

    /** One-press enrolment, by the same rule as the website: free or Zirak Plus gets in, anyone else is shown how. */
    private function enrolScreen(User $user, int $number): array
    {
        $level = AiLevel::active()->with('course')->where('number', $number)->first();
        if (! $level) {
            return $this->levelsScreen($user);
        }
        if (! $level->isOpen()) {
            LevelInterest::firstOrCreate(['ai_level_id' => $level->id, 'user_id' => $user->id]);

            return [__('app.levels.enrolled_done', ['n' => n($level->number)])."\n".__('app.learn.waiting_text'), [[$this->press('b_levels', 'levels'), $this->back()]]];
        }

        // The bot answers here itself, so the automatic "you are enrolled" notice stays quiet.
        $result = TelegramNotifier::quietly(fn () => $this->enrollments->join($user, $level->course));
        if ($result === 'needs_access') {
            return [__('app.join.level_needs', ['n' => n($level->number)]), [
                [$this->link('b_subscribe', route('courses.join', $level->course))],
                [$this->press('b_levels', 'levels'), $this->back()],
            ]];
        }
        LevelInterest::firstOrCreate(['ai_level_id' => $level->id, 'user_id' => $user->id]);

        return [__('app.telegram.enrolled_msg', ['title' => $level->course->title]), [
            [$this->link('b_start', route('courses.continue', $level->course))],
            [$this->link('b_community', route('community.show', $level->course))],
            [$this->press('b_classes', 'classes'), $this->back()],
        ]];
    }

    private function progressScreen(User $user): array
    {
        $lines = [
            __('app.telegram.progress_title'),
            '',
            __('app.telegram.progress_lessons', ['n' => n(LessonCompletion::where('user_id', $user->id)->count())]),
            __('app.telegram.progress_classes', ['n' => n(count($user->openCourseIds()))]),
            __('app.telegram.progress_certs', ['n' => n(Certificate::where('user_id', $user->id)->count())]),
            __('app.telegram.progress_badges', ['n' => n(count(Badges::keys($user)))]),
        ];

        return [implode("\n", $lines), [[$this->link('b_report', route('report'))], [$this->press('b_classes', 'classes'), $this->back()]]];
    }

    private function certificatesScreen(User $user): array
    {
        $certificates = Certificate::where('user_id', $user->id)->with('course')->latest('issued_at')->take(8)->get();
        if ($certificates->isEmpty()) {
            return [__('app.telegram.certs_none'), [[$this->press('b_classes', 'classes'), $this->back()]]];
        }
        $lines = $certificates->map(fn ($c) => $c->course?->title.sep().$c->code)->all();
        $buttons = $certificates->map(fn ($c) => [$this->link($c->code, $c->verifyUrl(), raw: true)])->all();
        $buttons[] = [$this->back()];

        return [__('app.telegram.certs_title')."\n\n".implode("\n", $lines), $buttons];
    }

    private function plusScreen(User $user): array
    {
        if (! app(SubscriptionService::class)->enabled()) {
            return [__('app.telegram.plus_off'), [[$this->back()]]];
        }
        $days = (int) config('zirak.subscription.days');
        $ends = $user->planEndsAt();
        $text = $ends
            ? __('app.telegram.plus_active', ['date' => n($ends->translatedFormat('j F Y')), 'days' => n(max(0, (int) ceil(now()->diffInHours($ends, false) / 24)))])
            : __('app.telegram.plus_none', ['price' => afn((int) config('zirak.subscription.price_afn')), 'days' => n($days)]);

        return [$text, [
            [$this->link($ends ? __('app.telegram.b_plus_extend', ['days' => n($days)]) : __('app.telegram.b_plus_get'), route('subscription'), raw: true)],
            [$this->back()],
        ]];
    }

    private function settingsScreen(User $user): array
    {
        $text = __('app.telegram.b_settings')."\n\n"
            .__('app.telegram.settings_lang', ['lang' => self::LANGUAGES[$user->locale] ?? self::LANGUAGES[App::getLocale()] ?? ''])."\n"
            .__('app.telegram.'.($user->telegram_reminders ? 'settings_rem_on' : 'settings_rem_off'));

        return [$text, [
            array_map(fn ($code) => $this->press(self::LANGUAGES[$code], 'lang', $code, raw: true), array_keys(self::LANGUAGES)),
            [$this->press($user->telegram_reminders ? 'b_rem_off' : 'b_rem_on', 'rem', $user->telegram_reminders ? '0' : '1')],
            [$this->back()],
        ]];
    }

    private function languageChosen(User $user, string $code): array
    {
        if (isset(self::LANGUAGES[$code])) {
            $user->forceFill(['locale' => $code])->save();
            App::setLocale($code);
        }

        return $this->settingsScreen($user);
    }

    private function remindersChosen(User $user, bool $on): array
    {
        $user->forceFill(['telegram_reminders' => $on])->save();

        return $this->settingsScreen($user);
    }

    /** "Ask the tutor": remembers which class the next plain message is about. */
    private function askScreen(User $user, ?int $courseId): array
    {
        $course = $this->askClass($user, $courseId);
        if (! $course) {
            return [__('app.telegram.ask_no_class'), [[$this->press('b_levels', 'levels')], [$this->back()]]];
        }
        if (! $this->tutor->available()) {
            return [__('app.telegram.ask_off'), [[$this->back()]]];
        }
        Cache::put('tg-ask:'.$user->id, $course->id, now()->addHours(6));

        return [
            __('app.telegram.ask_intro', ['title' => $course->title])."\n".__('app.telegram.ask_left', ['n' => n($this->tutor->remainingToday($user))]),
            [[$this->back()]],
        ];
    }

    /** A plain message is a question for the AI tutor about the class they chose (or the one they studied last). */
    private function question(int|string $chatId, ?User $user, string $text): void
    {
        if (! $user) {
            $this->telegram->send($chatId, ...$this->screen('home', null));

            return;
        }
        $course = $this->askClass($user, Cache::get('tg-ask:'.$user->id));
        if (! $course) {
            $this->telegram->send($chatId, __('app.telegram.ask_no_class'), [[$this->press('b_levels', 'levels')], [$this->back()]]);

            return;
        }
        if (! $this->tutor->available()) {
            $this->telegram->send($chatId, __('app.telegram.ask_off'), [[$this->back()]]);

            return;
        }

        $this->telegram->call('sendChatAction', ['chat_id' => $chatId, 'action' => 'typing']);
        try {
            [, $answer] = $this->tutor->ask($user, $course, null, Str::limit($text, 1000, ''));
            $reply = Str::limit($answer->content, 3800);
        } catch (ValidationException $e) {
            $reply = collect($e->errors())->flatten()->first() ?? __('app.tutor.error'); // daily limit, or the tutor did not answer
        }
        $this->telegram->send($chatId, $reply, [
            [$this->link('b_open_class', route('courses.continue', $course)), $this->press('b_menu', 'home')],
        ]);
    }

    private function askClass(User $user, ?int $courseId): ?Course
    {
        $open = $user->openCourseIds();
        if ($courseId && in_array($courseId, $open, true)) {
            return Course::find($courseId);
        }

        return $open ? $user->courses()->whereIn('courses.id', $open)->latest('enrollments.updated_at')->first() : null;
    }

    /** @return array{text:string,url:string}|null */
    public function nextStep(User $user): ?array
    {
        $open = $user->openCourseIds();
        foreach ($open ? $user->courses()->whereIn('courses.id', $open)->latest('enrollments.updated_at')->get() : [] as $course) {
            $state = $this->progress->courseState($user, $course);
            if ($state['next']) {
                $next = $state['next'];

                return [
                    'text' => __('app.telegram.next_step', [
                        'course' => $course->title,
                        'chapter' => $next['chapter']->title,
                        'step' => __('app.chapter.'.$next['tab']),
                        'percent' => pct($state['percent']),
                    ]),
                    'url' => route('chapters.show', [$course, $next['chapter'], $next['tab']]),
                ];
            }
        }

        return null;
    }

    /** A button that redraws the message as another screen. */
    private function press(string $label, string $screen, ?string $arg = null, bool $raw = false): array
    {
        return ['text' => $raw ? $label : __('app.telegram.'.$label), 'callback_data' => 'm:'.$screen.($arg !== null ? ':'.$arg : '')];
    }

    /** A button that opens a page of the website. */
    private function link(string $label, string $url, bool $raw = false): array
    {
        return ['text' => $raw ? $label : __('app.telegram.'.$label), 'url' => $url];
    }

    private function back(): array
    {
        return $this->press('b_menu', 'home');
    }
}
