<?php

namespace Tests\Feature;

use App\Models\AiLevel;
use App\Models\Course;
use App\Models\LevelInterest;
use App\Models\User;
use App\Notifications\LevelOpened;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LevelPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_every_level_has_its_own_page_and_the_buttons_lead_there(): void
    {
        $level = AiLevel::active()->where('number', 2)->firstOrFail();
        $level->update(['course_id' => null]);

        foreach (['prs', 'ps', 'en'] as $lang) {
            // The level list links to the level's page, not back to itself.
            $this->get('/levels?lang='.$lang)->assertOk()->assertSee('href="'.route('levels.show', 2).'"', false)
                ->assertSee(__('app.levels.view', ['n' => n(2)], $lang));
            app()->setLocale($lang);
            $this->get('/levels/2?lang='.$lang)->assertOk()
                ->assertSee($level->text('title'))
                ->assertSee(__('app.levels.coming_title', [], $lang))
                ->assertSee(__('app.levels.notify_btn', [], $lang));
        }
        $this->get('/levels/99')->assertNotFound();
        $this->get('/sitemap.xml')->assertSee(route('levels.show', 2));
    }

    public function test_an_open_level_starts_its_course(): void
    {
        $course = Course::published()->firstOrFail();
        $level = AiLevel::active()->where('number', 1)->firstOrFail();
        $level->update(['course_id' => $course->id]);

        $this->get('/levels/1?lang=en')->assertOk()
            ->assertSee(__('app.levels.start_now', [], 'en'))
            ->assertSee('href="'.route('courses.show', $course).'"', false)
            ->assertDontSee(__('app.levels.notify_btn', [], 'en'));
        // On the list, the button goes straight to the course.
        $this->get('/levels?lang=en')->assertSee(__('app.levels.start_level', ['n' => 1], 'en'))->assertSee('href="'.route('courses.show', $course).'"', false);
    }

    public function test_a_learner_joins_the_waiting_list_and_is_emailed_once_when_the_level_opens(): void
    {
        Notification::fake();
        $level = AiLevel::active()->where('number', 3)->firstOrFail();
        $level->update(['course_id' => null]);

        // A visitor is sent to sign up, and comes back to this level afterwards.
        $this->post('/levels/3/notify')->assertRedirect('/login');
        $this->get('/levels/3/join')->assertRedirect(route('register'));
        $this->assertSame(route('levels.show', 3), session('url.intended'));

        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user)->post('/levels/3/notify')->assertRedirect(route('levels.show', 3));
        $this->post('/levels/3/notify'); // twice: still one place on the list
        $this->assertSame(1, LevelInterest::count());
        $this->get('/levels/3?lang=en')->assertOk()->assertSee(__('app.levels.notify_done', ['n' => 3], 'en')); // right after joining
        $this->get('/levels/3?lang=en')->assertOk()->assertSee(__('app.levels.notify_on', [], 'en'))->assertDontSee(__('app.levels.notify_btn', [], 'en'));

        // Nothing is sent while the level is closed.
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertNothingSent();

        $level->update(['course_id' => Course::published()->firstOrFail()->id]);
        $this->artisan('zirak:level-notify')->assertSuccessful();
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertSentToTimes($user, LevelOpened::class, 1);
    }

    public function test_the_level_opened_email_reads_well(): void
    {
        $course = Course::published()->firstOrFail();
        $level = AiLevel::active()->where('number', 1)->firstOrFail();
        $level->update(['course_id' => $course->id]);
        $user = User::factory()->create(['locale' => 'en']);
        app()->setLocale('en');

        $mail = (new LevelOpened($level->fresh('course')))->toMail($user);
        $this->assertStringContainsString('is open on Zirak', $mail->subject);
        $this->assertStringContainsString(route('courses.show', $course), (string) $mail->render());
    }
}
