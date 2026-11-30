<?php

namespace Tests\Feature;

use App\Models\AiLevel;
use App\Models\Course;
use App\Models\LevelInterest;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\LevelOpened;
use App\Services\LevelClasses;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** The live site's situation: learners joined levels that had no class yet, so they had no lessons page and no community. */
class LevelClassesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_level_gets_a_class_and_waiting_learners_get_its_lessons_page_and_community(): void
    {
        Notification::fake();
        $this->seed(DemoContentSeeder::class);
        AiLevel::query()->update(['course_id' => null]);
        AiLevel::where('number', 1)->update(['price_afn' => 0]);
        AiLevel::where('number', 4)->update(['price_afn' => null]);
        $student = User::factory()->create(['locale' => 'en']);
        $subscriber = User::factory()->create(['locale' => 'en']);
        Subscription::create(['user_id' => $subscriber->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(20)]);
        foreach ([1, 4] as $n) {
            foreach ([$student, $subscriber] as $user) {
                LevelInterest::create(['ai_level_id' => AiLevel::where('number', $n)->value('id'), 'user_id' => $user->id]);
            }
        }
        $before = Course::count();

        $this->assertSame(5, app(LevelClasses::class)->ensure());
        $this->assertSame(0, app(LevelClasses::class)->ensure()); // running again creates nothing
        $this->assertSame($before + 5, Course::count());

        $one = AiLevel::where('number', 1)->firstOrFail()->course;
        $four = AiLevel::where('number', 4)->firstOrFail()->course;
        $this->assertTrue($one->is_free);
        $this->assertFalse($four->is_free);
        $this->assertFalse($four->soldAlone()); // no price of its own: Zirak Plus only

        // Free level: both are in. Paid level: only the subscriber; the other is not pretended in.
        $this->assertTrue($student->isEnrolledIn($one));
        $this->assertFalse($student->isEnrolledIn($four));
        $this->assertTrue($subscriber->isEnrolledIn($four));

        // The student's communities and classes now show the level's class, and a click goes to the class, not back to /levels/1.
        $this->actingAs($student);
        $this->get('/community?lang=en')->assertOk()->assertSee('href="'.route('community.show', $one).'"', false)
            ->assertDontSee('href="'.route('community.show', $four).'"', false)->assertSee(__('app.community.enroll_to_join'));
        $this->get(route('community.show', $one))->assertOk();
        $this->get('/my-classes')->assertOk()->assertSee(__('app.learn.active'))->assertSee('href="'.route('courses.continue', $one).'"', false)
            ->assertSee(__('app.learn.no_lessons_title'))->assertDontSee(__('app.learn.waiting'))
            ->assertSee(__('app.learn.need_plus'))->assertSee('href="'.route('courses.join', $four).'"', false); // Level 4 is still there, with the way in
        $this->get(route('courses.continue', $one))->assertRedirect(route('courses.show', $one)); // no lessons yet: the class page says so
        $this->get(route('courses.show', $one))->assertOk()->assertSee(__('app.learn.no_lessons_title'))->assertSee(route('community.show', $one));
        $this->get('/levels/1')->assertOk()->assertSee(__('app.levels.enrolled_title'))->assertDontSee(__('app.levels.enroll_btn', ['n' => 1]));

        // The paid level asks for Zirak Plus only (it has no price of its own).
        $this->post('/levels/4/enroll')->assertRedirect(route('courses.join', $four));
        $this->get(route('courses.join', $four))->assertOk()->assertSee(__('app.join.plus_btn'))->assertDontSee(__('app.join.single_btn'));

        // An empty class is not advertised and nobody is emailed "it is open" until it has a lesson.
        $this->get('/courses')->assertOk()->assertDontSee($one->title);
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertNothingSent();

        // The owner adds the first lesson: the class is listed, people are told, and a click opens the lesson.
        $chapter = $one->chapters()->create(['title' => 'Start', 'sort' => 0]);
        $chapter->lessons()->create(['title' => 'First video', 'body' => 'Hello', 'sort' => 0]);
        $this->get(route('courses.continue', $one))->assertRedirect(route('chapters.show', [$one, $chapter, 'learn']));
        $this->get(route('chapters.show', [$one, $chapter, 'learn']))->assertOk()->assertSee('First video');
        $this->artisan('zirak:level-notify')->assertSuccessful();
        Notification::assertSentTo($student, LevelOpened::class);
    }
}
