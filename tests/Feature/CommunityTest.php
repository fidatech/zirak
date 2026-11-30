<?php

namespace Tests\Feature;

use App\Models\CommunityMessage;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Tutor\TutorService;
use App\Support\Badges;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->course = Course::published()->firstOrFail();
        $this->student = User::factory()->create(['locale' => 'en', 'nickname' => 'Sara', 'created_at' => now()->subWeek()]);
        app(EnrollmentService::class)->enroll($this->student, $this->course, 'free');
    }

    public function test_only_people_in_the_class_can_read_and_write_its_community(): void
    {
        $this->get(route('community.show', $this->course))->assertRedirect('/login');
        $outsider = User::factory()->create(['locale' => 'en']);
        $this->actingAs($outsider)->get(route('community.show', $this->course))->assertRedirect(route('community'));
        $this->get(route('community.feed', $this->course))->assertForbidden();
        $this->post(route('community.store', $this->course), ['body' => 'Let me in'])->assertForbidden();
        // The outsider sees every community listed, but locked, with a way to enrol.
        $this->get(route('community').'?lang=en')->assertOk()->assertSee($this->course->title)->assertSee(__('app.community.enroll_to_join', [], 'en'))
            ->assertDontSee('href="'.route('community.show', $this->course).'"', false);

        $this->actingAs($this->student);
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get(route('community').'?lang='.$lang)->assertOk()->assertSee(__('app.community.title', [], $lang))->assertSee($this->course->title);
        }
        // A member opens their own community; the others stay locked. The sidebar is for learning only.
        $other = Course::published()->where('id', '!=', $this->course->id)->firstOrFail();
        $this->get(route('community').'?lang=en')->assertSee('href="'.route('community.show', $this->course).'"', false)
            ->assertSee($other->title)->assertDontSee('href="'.route('community.show', $other).'"', false)
            ->assertDontSee(route('teach.apply'))->assertSee(__('app.nav.website', [], 'en'));
        $this->get(route('community.show', $this->course).'?lang='.$lang)->assertOk()->assertSee(__('app.community.rules_title', [], $lang));

        $this->postJson(route('community.store', $this->course), ['body' => 'Salam class, who is on lesson two?'])->assertOk();
        $this->getJson(route('community.feed', $this->course).'?after=0')->assertOk()->assertJsonPath('last', CommunityMessage::firstOrFail()->id)
            ->assertSee('Salam class')->assertSee('Sara');
        $this->postJson(route('community.store', $this->course), [])->assertStatus(422);
    }

    public function test_pictures_and_voice_notes_are_private_to_the_class(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student)->post(route('community.store', $this->course), ['attachment' => UploadedFile::fake()->image('board.jpg', 400, 300)], ['Accept' => 'application/json'])->assertOk();
        $message = CommunityMessage::firstOrFail();
        $this->assertSame('image', $message->attachment_kind);

        $this->get(route('community.file', $message))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('community.file', $message))->assertNotFound();
        // Other kinds of file are refused.
        $this->actingAs($this->student)->post(route('community.store', $this->course), ['attachment' => UploadedFile::fake()->create('virus.exe', 20, 'application/x-msdownload')], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_harsh_words_contact_details_and_link_spam_are_refused_with_a_warning_then_a_mute(): void
    {
        $this->actingAs($this->student);
        $post = fn (string $body) => $this->postJson(route('community.store', $this->course), ['body' => $body]);

        $post('you are a f.u.c.k.i.n.g idiot')->assertStatus(422)->assertSee(__('app.community.refused_words', [], 'en'));
        $post('تو یک حرامزاده هستی')->assertStatus(422);
        $this->assertSame(2, $this->student->fresh()->strikes);
        $this->assertSame(0, CommunityMessage::count());

        // Ordinary words that only look similar are fine.
        $post('The class on Scunthorpe data was a classic.')->assertOk();

        RateLimiter::clear('chat:'.$this->student->id);
        $post('call me on 0700 123 456')->assertStatus(422)->assertSee(__('app.community.now_muted', [], 'en'));
        $this->assertTrue($this->student->fresh()->isMuted());
        $post('Sorry everyone')->assertStatus(423);

        $other = User::factory()->create(['created_at' => now()->subWeek()]);
        app(EnrollmentService::class)->enroll($other, $this->course, 'free');
        $this->actingAs($other);
        $post('write to me: someone@example.com')->assertStatus(422)->assertSee(__('app.community.refused_contact', [], 'en'));
        $post('buy here https://a.example and https://b.example')->assertStatus(422)->assertSee(__('app.community.refused_links', [], 'en'));
        $post('This helped me: https://example.org/guide')->assertOk();
    }

    public function test_reports_hide_a_message_and_a_banned_account_is_signed_out(): void
    {
        $message = CommunityMessage::create(['course_id' => $this->course->id, 'user_id' => $this->student->id, 'body' => 'Something three classmates dislike']);
        foreach (range(1, 3) as $i) {
            $reporter = User::factory()->create();
            app(EnrollmentService::class)->enroll($reporter, $this->course, 'free');
            $this->actingAs($reporter)->postJson(route('community.report', $message))->assertOk();
            $this->postJson(route('community.report', $message))->assertOk(); // the same person again counts once
        }
        $this->assertNotNull($message->fresh()->hidden_at);
        $this->getJson(route('community.feed', $this->course).'?after=0')->assertOk()->assertDontSee('three classmates dislike');

        // A writer can remove their own message; a classmate cannot remove someone else's.
        $own = CommunityMessage::create(['course_id' => $this->course->id, 'user_id' => $this->student->id, 'body' => 'Oops']);
        $this->deleteJson(route('community.destroy', $own))->assertForbidden();
        $this->actingAs($this->student)->deleteJson(route('community.destroy', $own))->assertOk();

        $this->student->forceFill(['banned_at' => now(), 'ban_reason' => 'Repeated abuse.'])->save();
        $this->get('/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_class_assistant_answers_when_it_is_mentioned(): void
    {
        config(['zirak.tutor.enabled' => true, 'zirak.tutor.driver' => 'fake']);
        if (! app(TutorService::class)->available()) {
            $this->markTestSkipped('The fake tutor is not available in this setup.');
        }
        $this->actingAs($this->student)->postJson(route('community.store', $this->course), ['body' => '@zirak what is a prompt?'])->assertOk();

        $this->assertSame(2, CommunityMessage::count());
        $this->assertTrue(CommunityMessage::latest('id')->firstOrFail()->is_bot);
        $this->getJson(route('community.feed', $this->course).'?after=0')->assertSee(__('app.community.assistant', [], 'en'));

        // No mention, no answer.
        $this->postJson(route('community.store', $this->course), ['body' => 'Thanks all'])->assertOk();
        $this->assertSame(3, CommunityMessage::count());
    }

    public function test_a_story_is_public_only_after_an_admin_approves_it(): void
    {
        $this->actingAs($this->student)->get('/stories/new?lang=en')->assertOk()->assertSee(__('app.stories.new_title', [], 'en'));
        $this->post('/stories', ['body' => 'short'])->assertSessionHasErrors('body');
        $this->post('/stories', ['body' => 'I learned to write prompts and now I prepare reports for my office in half the time.', 'course_id' => $this->course->id])->assertRedirect(route('stories.create'));
        $this->post('/stories', ['body' => 'A second story while the first one is still waiting for review.'])->assertSessionHasErrors('body');

        $story = Testimonial::firstOrFail();
        $this->assertSame('pending', $story->status);
        $this->get('/stories?lang=en')->assertOk()->assertDontSee('half the time');
        $this->get('/?lang=en')->assertOk()->assertDontSee(__('app.stories.home_title', [], 'en'));

        $story->update(['status' => 'rejected', 'reject_reason' => 'Please do not mention prices.']);
        $this->get('/stories/new?lang=en')->assertSee('Please do not mention prices.')->assertSee(__('app.stories.st_rejected', [], 'en'));

        $story->update(['status' => 'approved', 'reviewed_at' => now()]);
        $this->post('/logout');
        $this->get('/stories?lang=en')->assertOk()->assertSee('half the time')->assertSee('Sara')->assertDontSee($this->student->email);
        $this->get('/?lang=en')->assertOk()->assertSee(__('app.stories.home_title', [], 'en'));
    }

    public function test_badges_are_earned_and_the_best_students_of_a_month_are_named(): void
    {
        $lessons = Lesson::take(12)->get();
        $this->assertSame([], Badges::keys($this->student));
        LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $lessons[0]->id, 'completed_at' => now()]);
        $this->assertSame(['first_lesson'], Badges::sync($this->student));
        $this->assertSame([], Badges::sync($this->student)); // kept, not given twice

        $this->actingAs($this->student)->get('/dashboard?lang=en')->assertOk()->assertSee(__('app.badges.title', [], 'en'))->assertSee(__('app.badges.first_lesson', [], 'en'));

        // Last month: this student finished six lessons, another only two.
        $last = now()->subMonthNoOverflow()->startOfMonth()->addDays(3);
        $lazy = User::factory()->create();
        foreach ($lessons->slice(1, 6) as $lesson) {
            LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $lesson->id, 'completed_at' => $last]);
        }
        foreach ($lessons->slice(1, 2) as $lesson) {
            LessonCompletion::create(['user_id' => $lazy->id, 'lesson_id' => $lesson->id, 'completed_at' => $last]);
        }
        $this->artisan('zirak:monthly-awards')->assertSuccessful();
        $this->artisan('zirak:monthly-awards')->assertSuccessful();

        $key = 'month:'.$last->format('Y-m');
        $this->assertContains($key, Badges::keys($this->student));
        $this->assertNotContains($key, Badges::keys($lazy));
        $this->assertSame($key, Badges::top(Badges::keys($this->student)));
    }

    public function test_admin_screens_for_messages_and_stories_open(): void
    {
        CommunityMessage::create(['course_id' => $this->course->id, 'user_id' => $this->student->id, 'body' => 'Hello admin']);
        Testimonial::create(['user_id' => $this->student->id, 'body' => 'A story that is waiting for the admin to read it.']);

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/community-messages')->assertOk()->assertSee('Hello admin');
        $this->get('/admin/student-stories')->assertOk()->assertSee('waiting for the admin');
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/settings')->assertOk()->assertSee('Extra blocked words');
    }
}
