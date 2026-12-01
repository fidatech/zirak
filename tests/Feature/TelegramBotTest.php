<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\AiLevel;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Subscription;
use App\Models\TutorMessage;
use App\Models\User;
use App\Services\CertificateIssuer;
use App\Services\EnrollmentService;
use App\Services\SubscriptionService;
use App\Services\Telegram\TelegramBot;
use App\Services\Telegram\TelegramNotifier;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    private Course $free;

    private Course $paid;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '123:ABC', 'services.telegram.bot_username' => 'ZirakBot', 'services.telegram.webhook_secret' => 'hook-secret']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        $this->seed(DemoContentSeeder::class);
        $this->free = Course::published()->where('is_free', true)->firstOrFail();
        $this->paid = Course::published()->where('is_free', false)->firstOrFail();
        AiLevel::where('number', 1)->update(['course_id' => $this->free->id]);
        AiLevel::where('number', 2)->update(['course_id' => $this->paid->id]);
        $this->student = User::factory()->create(['locale' => 'en', 'name' => 'Nadia', 'telegram_id' => 555, 'telegram_reminders' => true]);
    }

    private function say(string $text, int $from = 555, string $lang = 'en'): void
    {
        $this->postJson('/webhooks/telegram', ['update_id' => 1, 'message' => [
            'message_id' => 10, 'text' => $text, 'chat' => ['id' => $from, 'type' => 'private'], 'from' => ['id' => $from, 'first_name' => 'N', 'language_code' => $lang],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
    }

    private function press(string $data, int $from = 555): void
    {
        $this->postJson('/webhooks/telegram', ['update_id' => 2, 'callback_query' => [
            'id' => 'cb', 'data' => $data, 'from' => ['id' => $from, 'language_code' => 'en'], 'message' => ['message_id' => 11, 'chat' => ['id' => $from]],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
    }

    /** The last message the bot sent or redrew: [text, flat list of buttons]. */
    private function last(string $method = 'sendMessage'): array
    {
        $request = collect(Http::recorded())->map(fn ($pair) => $pair[0])->last(fn (Request $r) => str_ends_with($r->url(), '/'.$method));
        $this->assertNotNull($request, "The bot made no {$method} call.");

        return [$request['text'], collect($request['reply_markup']['inline_keyboard'] ?? [])->flatten(1)->all()];
    }

    private function assertButton(array $buttons, string $key, string $value): void
    {
        $this->assertContains($value, array_column($buttons, $key), "No button with {$key} = {$value}.");
    }

    public function test_the_menu_and_every_command_answer_in_three_languages(): void
    {
        foreach (['en', 'prs', 'ps'] as $locale) {
            $this->student->update(['locale' => $locale]);
            $this->say('/start');
            [$text, $buttons] = $this->last();
            $this->assertStringContainsString(__('app.telegram.menu_hello', ['name' => 'Nadia'], $locale), $text);
            $this->assertButton($buttons, 'callback_data', 'm:classes');
            $this->assertButton($buttons, 'callback_data', 'm:levels');
            $this->assertButton($buttons, 'text', __('app.telegram.b_ask', [], $locale));

            foreach (['/menu', '/next', '/classes', '/levels', '/progress', '/certificates', '/plus', '/ask', '/settings', '/help', '/nonsense'] as $command) {
                $this->say($command);
                $this->assertNotSame('', $this->last()[0], $command);
            }
        }
    }

    public function test_someone_without_a_zirak_account_is_shown_how_to_join_and_can_browse_levels(): void
    {
        $this->say('/start', from: 999);
        [$text, $buttons] = $this->last();
        $this->assertStringContainsString(__('app.telegram.not_linked', [], 'en'), $text);
        $this->assertButton($buttons, 'url', route('login'));

        $this->say('/classes', from: 999);
        $this->assertStringContainsString(__('app.telegram.not_linked', [], 'en'), $this->last()[0]);

        $this->press('m:level:1', from: 999);
        [$text, $buttons] = $this->last('editMessageText');
        $this->assertStringContainsString(AiLevel::where('number', 1)->first()->text('title'), $text);
        $this->assertButton($buttons, 'url', route('levels.join', 1)); // signs up on the site, then is enrolled

        $this->press('m:enroll:1', from: 999); // pressing an old button changes nothing
        $this->assertSame(0, Enrollment::count());
    }

    public function test_enrolling_from_the_bot_follows_the_same_rule_as_the_website(): void
    {
        // Free level: one press.
        $this->press('m:enroll:1');
        [$text, $buttons] = $this->last('editMessageText');
        $this->assertTrue($this->student->fresh()->isEnrolledIn($this->free));
        $this->assertStringContainsString(__('app.telegram.enrolled_msg', ['title' => $this->free->title], 'en'), $text);
        $this->assertButton($buttons, 'url', route('courses.continue', $this->free));
        Http::assertSentCount(2); // the callback answer and the redraw: no second "you are enrolled" message

        // Paid level without Zirak Plus: not enrolled, sent to the website to subscribe.
        $this->press('m:enroll:2');
        [$text, $buttons] = $this->last('editMessageText');
        $this->assertFalse($this->student->fresh()->isEnrolledIn($this->paid));
        $this->assertStringContainsString(__('app.join.level_needs', ['n' => 2], 'en'), $text);
        $this->assertButton($buttons, 'url', route('courses.join', $this->paid));

        // With Zirak Plus: one press.
        Subscription::create(['user_id' => $this->student->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(9)]);
        $this->press('m:enroll:2');
        $this->assertTrue($this->student->fresh()->isEnrolledIn($this->paid));

        // The level now shows Continue, not Enroll; classes and the class screen list it.
        $this->press('m:level:2');
        $buttons = $this->last('editMessageText')[1];
        $this->assertButton($buttons, 'url', route('courses.continue', $this->paid));
        $this->assertNotContains('m:enroll:2', array_column($buttons, 'callback_data'));
        $this->press('m:classes');
        $this->assertStringContainsString($this->paid->title, $this->last('editMessageText')[0]);
        $this->press('m:class:'.$this->paid->id);
        $this->assertButton($this->last('editMessageText')[1], 'url', route('community.show', $this->paid));

        // A class they are not in cannot be opened by guessing its number.
        $other = Course::published()->whereNotIn('id', [$this->free->id, $this->paid->id])->firstOrFail();
        $this->press('m:class:'.$other->id);
        $this->assertStringContainsString(__('app.telegram.not_enrolled', [], 'en'), $this->last('editMessageText')[0]);

        $this->press('m:plus');
        $this->assertStringContainsString('9', $this->last('editMessageText')[0]);
    }

    public function test_settings_change_language_and_reminders(): void
    {
        $this->press('m:lang:ps');
        $this->assertSame('ps', $this->student->fresh()->locale);
        $this->assertStringContainsString(__('app.telegram.settings_rem_on', [], 'ps'), $this->last('editMessageText')[0]);

        $this->press('m:rem:0');
        $this->assertFalse($this->student->fresh()->telegram_reminders);
        $this->press('m:lang:xx'); // not a language: ignored
        $this->assertSame('ps', $this->student->fresh()->locale);

        $this->student->update(['telegram_reminders' => true]);
        $this->say('/stop');
        $this->assertFalse($this->student->fresh()->telegram_reminders);
    }

    public function test_a_plain_message_is_a_question_for_the_tutor_about_the_students_class(): void
    {
        $this->say('What is a prompt?');
        $this->assertStringContainsString(__('app.telegram.ask_no_class', [], 'en'), $this->last()[0]); // no class yet

        app(EnrollmentService::class)->enroll($this->student, $this->free, 'free');
        $this->press('m:ask:'.$this->free->id);
        $this->assertStringContainsString($this->free->title, $this->last('editMessageText')[0]);

        $this->say('What is a prompt?');
        [$text, $buttons] = $this->last();
        $this->assertDatabaseHas('tutor_messages', ['user_id' => $this->student->id, 'course_id' => $this->free->id, 'role' => 'student', 'content' => 'What is a prompt?']);
        $this->assertSame(TutorMessage::where('role', 'ai')->latest('id')->value('content'), $text);
        $this->assertButton($buttons, 'url', route('courses.continue', $this->free));

        // The daily allowance is the same one as on the website.
        config(['zirak.tutor.daily_limit' => 1]);
        $this->say('/ask And another one?');
        $this->assertStringContainsString(__('app.tutor.limit', ['count' => 1], 'en'), $this->last()[0]);
        $this->assertSame(1, TutorMessage::where('role', 'student')->count());
    }

    public function test_the_bot_tells_connected_learners_what_happened(): void
    {
        // Enrolled on the website.
        app(EnrollmentService::class)->join($this->student, $this->free);
        $this->assertStringContainsString(__('app.telegram.n_enrolled', ['title' => $this->free->title], 'en'), $this->last()[0]);

        // Paid for Zirak Plus in order to join a class: one message, not two.
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $before = count(Http::recorded());
        app(SubscriptionService::class)->start($this->student, $this->paid);
        $order = $this->student->orders()->latest('id')->firstOrFail();
        app(EnrollmentService::class)->markPaid($order, 'T-9');
        app(EnrollmentService::class)->markPaid($order, 'T-9');
        $this->assertSame(1, count(Http::recorded()) - $before);
        [$text, $buttons] = $this->last();
        $this->assertStringContainsString('Zirak Plus', $text);
        $this->assertButton($buttons, 'url', route('courses.continue', $this->paid));

        // A learner who never connected Telegram gets nothing, and nothing breaks.
        $quiet = User::factory()->create();
        $count = count(Http::recorded());
        app(EnrollmentService::class)->join($quiet, $this->free);
        $this->assertSame($count, count(Http::recorded()));

        // Certificate.
        $certificate = Certificate::create(['user_id' => $this->student->id, 'course_id' => $this->free->id, 'code' => app(CertificateIssuer::class)->newCode(),
            'type' => 'completion', 'name_on_certificate' => 'Nadia', 'score' => 90, 'issued_at' => now()]);
        app(TelegramNotifier::class)->certificate($certificate);
        $this->assertStringContainsString($certificate->code, $this->last()[0]);
    }

    public function test_the_owner_sends_an_announcement_in_each_persons_language(): void
    {
        $pashto = User::factory()->create(['locale' => 'ps', 'telegram_id' => 777]);
        User::factory()->create(['locale' => 'en', 'telegram_id' => null]);
        User::factory()->create(['locale' => 'en', 'telegram_id' => 888, 'banned_at' => now()]);

        $this->assertNull(ListUsers::announce('all', []));
        $this->assertSame(2, ListUsers::announce('all', ['en' => 'New class today', 'ps' => 'نن نوی ټولګی']));
        $sent = collect(Http::recorded())->map(fn ($pair) => [$pair[0]['chat_id'], $pair[0]['text']])->all();
        $this->assertContains([555, 'New class today'], $sent);
        $this->assertContains([777, 'نن نوی ټولګی'], $sent);
        $this->assertNotContains(888, array_column($sent, 0));

        app(EnrollmentService::class)->enroll($pashto, $this->free, 'free');
        $this->assertSame(1, ListUsers::announce('class:'.$this->free->id, ['en' => 'Only English text']));
    }

    public function test_setup_registers_every_command(): void
    {
        $this->artisan('zirak:telegram-setup', ['--commands-only' => true])->assertSuccessful();
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/setWebhook'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/setMyCommands') && ($r['language_code'] ?? null) === 'ps'
            && array_column($r['commands'], 'command') === TelegramBot::COMMANDS);
    }
}
