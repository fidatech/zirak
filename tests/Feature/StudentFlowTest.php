<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\AwardWon;
use App\Services\CertificateIssuer;
use App\Services\EnrollmentService;
use App\Services\Settings;
use App\Support\Awards;
use App\Support\Badges;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudentFlowTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->course = Course::published()->where('is_free', false)->firstOrFail();
        $this->student = User::factory()->create(['locale' => 'en', 'nickname' => 'Sara']);
    }

    public function test_my_classes_lists_what_the_learner_joined_in_every_language(): void
    {
        $this->get('/my-classes')->assertRedirect('/login');
        $this->actingAs($this->student);
        $this->get('/my-classes')->assertOk()->assertSee(__('app.learn.empty_title'));

        app(EnrollmentService::class)->enroll($this->student, $this->course, 'order');
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/my-classes?lang='.$lang)->assertOk()->assertSee(__('app.learn.active', [], $lang))
                ->assertSee($this->course->title)->assertSee(__('app.learn.kept', [], $lang))
                ->assertSee(route('community.show', $this->course));
        }
        $this->get('/dashboard?lang=en')->assertOk()->assertSee(__('app.learn.today_title'))->assertSee(__('app.learn.todo_lesson'))->assertSee(route('classes'));
    }

    public function test_a_class_opened_with_the_plan_locks_when_the_plan_ends_and_keeps_its_progress(): void
    {
        $this->actingAs($this->student);
        Subscription::create(['user_id' => $this->student->id, 'starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10)]);
        app(EnrollmentService::class)->enroll($this->student, $this->course, 'subscription');

        $this->get('/my-classes')->assertOk()->assertSee(__('app.learn.locked'))->assertSee(__('app.learn.renew'))->assertDontSee(__('app.learn.active'));
        $this->get('/subscription')->assertOk()->assertSee(__('app.sub.ended_title'))->assertSee(__('app.sub.with_plan_title'));

        Subscription::create(['user_id' => $this->student->id, 'starts_at' => now(), 'ends_at' => now()->addDays(12)]);
        $this->get('/my-classes')->assertOk()->assertSee(__('app.learn.active'))->assertSee(__('app.learn.with_plus'));
        $this->get('/subscription')->assertOk()->assertSee(__('app.sub.active_title'))->assertSee(__('app.sub.days_left', ['n' => 12]));
    }

    public function test_the_subscription_page_shows_only_my_own_payments(): void
    {
        $mine = Order::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => OrderStatus::Paid, 'gateway' => 'fake', 'currency' => 'AFN', 'subtotal' => 700, 'total' => 700]);
        $other = Order::create(['user_id' => User::factory()->create()->id, 'course_id' => $this->course->id, 'status' => OrderStatus::Failed, 'gateway' => 'fake', 'currency' => 'AFN', 'subtotal' => 700, 'total' => 700]);

        $this->get('/subscription')->assertRedirect('/login');
        $this->actingAs($this->student);
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/subscription?lang='.$lang)->assertOk()->assertSee(__('app.sub.payments_title', [], $lang))
                ->assertSee($mine->number)->assertDontSee($other->number)->assertSee(__('app.sub.status_paid', [], $lang));
        }
        $this->get(route('payments.return', ['order' => $mine->number]))->assertOk()->assertSee(__('app.pay.success_title')); // paid, but no enrolment row in this test: the plain result page
    }

    public function test_certificates_page_shows_earned_and_on_the_way(): void
    {
        $free = Course::published()->where('id', '!=', $this->course->id)->firstOrFail();
        app(EnrollmentService::class)->enroll($this->student, $this->course, 'order');
        app(EnrollmentService::class)->enroll($this->student, $free, 'free');
        $certificate = Certificate::create(['user_id' => $this->student->id, 'course_id' => $free->id, 'code' => app(CertificateIssuer::class)->newCode(),
            'type' => $free->certificate_type->value === 'none' ? 'completion' : $free->certificate_type, 'name_on_certificate' => 'Sara', 'score' => 90, 'issued_at' => now()]);

        $this->actingAs($this->student);
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/certificates?lang='.$lang)->assertOk()->assertSee(__('app.cert.earned', [], $lang))->assertSee($certificate->code)
                ->assertSee(__('app.cert.on_way', [], $lang))->assertSee($this->course->title);
        }
        $this->get(route('certificates.show', $certificate))->assertOk()->assertSee(__('app.cert.copy_link'));
    }

    public function test_a_new_learner_sees_the_teachers_welcome_and_the_class_community(): void
    {
        $this->course->update(['welcome_note' => 'Salaam, I am glad you are here.']);
        $this->actingAs($this->student);
        $this->get(route('courses.show', $this->course))->assertOk()->assertDontSee('Salaam, I am glad you are here.');

        app(EnrollmentService::class)->enroll($this->student, $this->course, 'order');
        $this->get(route('courses.show', $this->course))->assertOk()->assertSee('Salaam, I am glad you are here.')
            ->assertSee(__('app.learn.welcome_from'))->assertSee(route('community.show', $this->course));
    }

    public function test_the_owner_chooses_what_students_of_the_month_receive(): void
    {
        Notification::fake();
        $lessons = Lesson::take(6)->pluck('id');
        foreach ($lessons as $id) {
            LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $id, 'completed_at' => now()->subMonthNoOverflow()->startOfMonth()->addDays(3)]);
        }

        config(['zirak.awards.options' => 'plus,certificate,page,email']);
        $this->assertSame([$this->student->id], Badges::awardMonth());
        Badges::awardMonth(); // running twice gives nothing twice

        $this->assertSame(1, Subscription::where('user_id', $this->student->id)->count());
        $this->assertTrue($this->student->fresh()->hasActivePlan());
        Notification::assertSentToTimes($this->student, AwardWon::class, 1);

        $month = now()->subMonthNoOverflow()->format('Y-m');
        $this->get('/awards')->assertOk()->assertSee('Sara')->assertSee(__('app.awards.place_1'));
        $this->actingAs($this->student)->get('/certificates')->assertOk()->assertSee(__('app.awards.mine'));
        $this->get('/awards/certificate/'.$month)->assertOk()->assertSee(__('app.awards.cert_title'));
        $this->actingAs(User::factory()->create())->get('/awards/certificate/'.$month)->assertNotFound();

        // The owner turns everything off: the page is hidden and the award certificate is gone.
        app(Settings::class)->save(['awards_options' => 'none']);
        app(Settings::class)->apply();
        $this->assertSame([], Awards::options());
        $this->get('/awards')->assertNotFound();
        $this->actingAs($this->student)->get('/awards/certificate/'.$month)->assertNotFound();
    }

    public function test_awards_give_nothing_extra_when_no_option_is_chosen(): void
    {
        Notification::fake();
        config(['zirak.awards.options' => 'none']);
        foreach (Lesson::take(5)->pluck('id') as $id) {
            LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $id, 'completed_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay()]);
        }
        $this->assertSame([$this->student->id], Badges::awardMonth());
        $this->assertSame(0, Subscription::count());
        Notification::assertNothingSent();
        $this->assertContains('month:'.now()->subMonthNoOverflow()->format('Y-m'), Badges::keys($this->student));
    }
}
