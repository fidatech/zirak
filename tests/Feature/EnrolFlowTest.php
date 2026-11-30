<?php

namespace Tests\Feature;

use App\Models\AiLevel;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Services\EnrollmentService;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The scenario the owner described: sign up, press a level, enrol (free or with Zirak Plus), be welcomed, study. */
class EnrolFlowTest extends TestCase
{
    use RefreshDatabase;

    private Course $free;

    private Course $paid;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->free = Course::published()->where('is_free', true)->firstOrFail();
        $this->paid = Course::published()->where('is_free', false)->firstOrFail();
        AiLevel::where('number', 1)->update(['course_id' => $this->free->id]);
        AiLevel::where('number', 2)->update(['course_id' => $this->paid->id]);
        $this->student = User::factory()->create(['locale' => 'en', 'name' => 'Nadia']);
    }

    public function test_a_free_level_enrols_with_one_press_and_welcomes_the_student(): void
    {
        $this->actingAs($this->student);
        $this->get('/levels/1?lang=en')->assertOk()->assertSee(__('app.levels.enroll_btn', ['n' => 1]))->assertSee(__('app.join.free_note'));

        $this->post('/levels/1/enroll')->assertRedirect(route('courses.welcome', $this->free));
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get(route('courses.welcome', $this->free).'?lang='.$lang)->assertOk()->assertSee(__('app.join.welcome_kicker', [], $lang))
                ->assertSee(__('app.join.start', [], $lang))->assertSee($this->free->title)->assertSee(route('community.show', $this->free));
        }
        $this->get('/levels/1?lang=en'); // back to English for the rest

        // Enrolled: no enrol button anywhere, only "continue".
        $this->get('/levels/1')->assertOk()->assertSee(__('app.levels.enrolled_title'))->assertDontSee(__('app.levels.enroll_btn', ['n' => 1]));
        $this->get('/levels')->assertOk()->assertSee(__('app.join.continue_level', ['n' => 1]))->assertDontSee(__('app.levels.enroll_btn', ['n' => 1]));
        $this->get(route('courses.show', $this->free))->assertOk()->assertDontSee(__('app.course.enroll_free'));
        $this->get('/courses')->assertOk()->assertSee(__('app.join.enrolled_tag'));

        // Pressing enrol again (an old tab) changes nothing and does not celebrate twice.
        $this->post('/levels/1/enroll')->assertRedirect(route('courses.show', $this->free));
        $this->assertSame(1, $this->student->enrollments()->count());
    }

    public function test_a_paid_level_asks_for_zirak_plus_and_does_not_pretend_the_student_is_in(): void
    {
        $this->actingAs($this->student);
        $this->get('/levels/2?lang=en')->assertOk()->assertSee(__('app.join.paid_note', ['price' => afn(999), 'days' => 30]));

        $this->post('/levels/2/enroll')->assertRedirect(route('courses.join', $this->paid))->assertSessionHas('status', __('app.join.level_needs', ['n' => 2]));
        $this->assertFalse($this->student->fresh()->isEnrolledIn($this->paid));
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get(route('courses.join', $this->paid).'?lang='.$lang)->assertOk()->assertSee(__('app.join.plus_btn', [], $lang))->assertSee(__('app.join.single_btn', [], $lang));
        }
        $this->get('/levels/2?lang=en')->assertOk()->assertDontSee(__('app.levels.enrolled_title'))->assertSee(__('app.levels.enroll_btn', ['n' => 2]));
        $this->get(route('courses.welcome', $this->paid))->assertRedirect(route('courses.show', $this->paid));
        $this->get(route('chapters.show', [$this->paid, $this->paid->chapters()->first(), 'practice']))->assertRedirect(route('courses.show', $this->paid));

        // "Subscribe and enroll": the order remembers the class, and paying enrols them in it on the server.
        $this->post(route('plans.subscribe'), ['course' => $this->paid->slug])->assertRedirect();
        $order = Order::where('user_id', $this->student->id)->latest('id')->firstOrFail();
        $this->assertSame($this->paid->id, $order->join_course_id);
        $this->assertFalse($this->student->fresh()->isEnrolledIn($this->paid)); // nothing until the payment is confirmed
        $this->get(route('payments.return', ['order' => $order->number]))->assertOk()->assertSee(__('app.pay.pending_title'));

        app(EnrollmentService::class)->markPaid($order, 'T-1');
        app(EnrollmentService::class)->markPaid($order, 'T-1'); // a repeated webhook
        $this->assertTrue($this->student->fresh()->isEnrolledIn($this->paid));
        $this->assertSame(1, $this->student->subscriptions()->count());
        $this->get(route('payments.return', ['order' => $order->number]))->assertRedirect(route('courses.welcome', $this->paid));
        $this->get(route('courses.welcome', $this->paid))->assertOk()->assertSee(__('app.join.welcome_kicker'))->assertSee(__('app.join.included'));

        // Now a subscriber: any other paid class is one press.
        $other = Course::published()->where('is_free', false)->where('id', '!=', $this->paid->id)->firstOrFail();
        $this->get(route('courses.show', $other))->assertOk()->assertSee(__('app.join.enroll'))->assertSee(__('app.join.included'));
        $this->post(route('courses.enroll', $other))->assertRedirect(route('courses.welcome', $other));
        $this->get(route('courses.join', $this->paid))->assertRedirect(route('courses.show', $this->paid));
    }

    public function test_a_visitor_who_presses_enrol_is_enrolled_after_signing_up(): void
    {
        $this->get('/levels/1/join')->assertRedirect(route('register'));
        $this->assertSame(route('levels.join', 1), session('url.intended'));

        $this->actingAs($this->student)->get('/levels/1/join')->assertRedirect(route('courses.welcome', $this->free));
        $this->assertTrue($this->student->fresh()->isEnrolledIn($this->free));
        $this->get('/levels/2/join')->assertRedirect(route('courses.join', $this->paid));
    }

    public function test_the_student_follows_the_lessons_after_enrolling(): void
    {
        $this->actingAs($this->student)->post(route('courses.enroll', $this->free))->assertRedirect(route('courses.welcome', $this->free));
        $chapter = $this->free->chapters()->with('lessons')->first();
        $lesson = $chapter->lessons->first();

        $this->get(route('chapters.show', [$this->free, $chapter, 'learn']))->assertOk()->assertSee($lesson->title);
        $this->post(route('lessons.complete', [$this->free, $chapter, $lesson]))->assertRedirect();
        $this->assertDatabaseHas('lesson_completions', ['user_id' => $this->student->id, 'lesson_id' => $lesson->id]);
        $this->get('/my-classes')->assertOk()->assertSee($this->free->title)->assertSee(__('app.learn.active'));
    }
}
