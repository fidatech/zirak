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
                ->assertSee(__('app.levels.enroll_btn', ['n' => n(2)], $lang));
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
            ->assertSee(__('app.levels.enroll_btn', ['n' => 1], 'en'))
            ->assertSee('action="'.route('levels.join', 1).'"', false);
        // On the list, the button leads to the level's page, where one press enrols.
        $this->get('/levels?lang=en')->assertSee(__('app.levels.enroll_btn', ['n' => 1], 'en'))->assertSee('href="'.route('levels.show', 1).'"', false);
    }

    public function test_a_learner_enrolls_in_a_closed_level_and_is_emailed_once_when_it_opens(): void
    {
        Notification::fake();
        $level = AiLevel::active()->where('number', 3)->firstOrFail();
        $level->update(['course_id' => null]);

        // A visitor is sent to sign up, and comes back to this level afterwards.
        $this->post('/levels/3/enroll')->assertRedirect('/login');
        $this->get('/levels/3/join')->assertRedirect(route('register'));
        $this->assertSame(route('levels.join', 3), session('url.intended'));

        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user)->post('/levels/3/enroll')->assertRedirect(route('levels.show', 3));
        $this->post('/levels/3/enroll'); // twice: still enrolled once
        $this->assertSame(1, LevelInterest::count());
        $this->get('/levels/3?lang=en')->assertOk()->assertSee(__('app.levels.enrolled_title', [], 'en'))->assertDontSee(__('app.levels.enroll_btn', ['n' => 3], 'en'));
        // The level is on their dashboard.
        $this->get('/dashboard?lang=en')->assertOk()->assertSee(__('app.levels.my_levels', [], 'en'))->assertSee($level->text('title'));

        // Nothing is sent while the level is closed.
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertNothingSent();

        $level->update(['course_id' => Course::published()->firstOrFail()->id]);
        $this->artisan('zirak:level-notify')->assertSuccessful();
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertSentToTimes($user, LevelOpened::class, 1);
    }

    public function test_enrolling_in_an_open_level_starts_its_course_and_several_levels_can_run_side_by_side(): void
    {
        $free = Course::published()->where('is_free', true)->firstOrFail();
        $paid = Course::published()->where('is_free', false)->firstOrFail();
        AiLevel::active()->where('number', 1)->firstOrFail()->update(['course_id' => $free->id]);
        AiLevel::active()->where('number', 2)->firstOrFail()->update(['course_id' => $paid->id]);
        $user = User::factory()->create(['locale' => 'en']);

        // Free level: one press and the course is open.
        $this->actingAs($user)->post('/levels/1/enroll')->assertRedirect(route('courses.welcome', $free));
        $this->assertTrue($user->fresh()->isEnrolledIn($free));

        // A second level at the same time: joined, and the course page offers how to get it (no access yet without paying).
        $this->post('/levels/2/enroll')->assertRedirect(route('courses.join', $paid));
        $this->assertFalse($user->fresh()->isEnrolledIn($paid));
        $this->assertSame(1, LevelInterest::where('user_id', $user->id)->count()); // not in Level 2 until they have access

        // Both are on the dashboard, and the first one is still there to continue.
        $this->get('/dashboard?lang=en')->assertOk()->assertSee(__('app.levels.my_levels', [], 'en'))->assertSee(__('app.levels.join_another', [], 'en'));
        $this->get('/levels/1?lang=en')->assertOk()->assertSee(__('app.levels.enrolled_title', [], 'en'))->assertSee('href="'.route('courses.continue', $free).'"', false);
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
