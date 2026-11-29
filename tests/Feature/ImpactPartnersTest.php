<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Outcome;
use App\Models\PartnerInquiry;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ImpactPartnersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_impact_and_partner_pages_in_three_languages(): void
    {
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/impact?lang='.$lang)->assertOk()
                ->assertSee(__('app.impact.title', [], $lang))
                ->assertSee(__('app.impact.s_lessons', [], $lang))
                ->assertSee(__('app.impact.how_title', [], $lang));
            $this->get('/partners?lang='.$lang)->assertOk()
                ->assertSee(__('app.partners.title', [], $lang))
                ->assertSee(__('app.partners.f_send', [], $lang));
            // Home: motivation without a promise of income.
            $this->get('/?lang='.$lang)->assertOk()->assertSee(__('app.home2.earn_note', [], $lang));
        }
        $this->get('/sitemap.xml')->assertSee(route('impact'))->assertSee(route('partners'));
    }

    public function test_shares_stay_hidden_until_enough_people_answered(): void
    {
        $users = User::factory()->count(20)->create(['gender' => 'female', 'province' => 'herat']);
        $users->take(19)->each(fn (User $u) => Outcome::create(['user_id' => $u->id, 'status' => 'freelance', 'earned' => true]));
        Cache::forget('impact.stats');
        $this->get('/impact?lang=en')->assertOk()->assertSee('19 answers so far');

        Outcome::create(['user_id' => $users->last()->id, 'status' => 'looking', 'earned' => false]);
        Cache::forget('impact.stats');
        $this->get('/impact?lang=en')->assertOk()->assertDontSee('answers so far')->assertSee('95%');
    }

    public function test_an_organization_can_send_an_enquiry(): void
    {
        $this->post('/partners', ['name' => 'Laila', 'organization' => 'Skills NGO', 'email' => 'laila@example.org', 'message' => 'We want to train 200 young women in Herat.'])
            ->assertRedirect();
        $this->assertSame('Skills NGO', PartnerInquiry::firstOrFail()->organization);

        // Bots that fill the hidden field are ignored; a short message is refused.
        $this->post('/partners', ['name' => 'x', 'organization' => 'x', 'email' => 'x@example.org', 'message' => 'A long enough message.', 'website' => 'http://spam'])->assertRedirect();
        $this->post('/partners', ['name' => 'x', 'organization' => 'x', 'email' => 'x@example.org', 'message' => 'short'])->assertSessionHasErrors('message');
        $this->assertSame(1, PartnerInquiry::count());
    }

    public function test_learners_join_a_cohort_with_its_code_and_the_partner_sees_a_report_without_private_details(): void
    {
        $course = Course::published()->where('is_free', false)->firstOrFail();
        $cohort = Cohort::create(['name' => 'Herat women', 'partner' => 'Skills NGO', 'code' => 'herat1', 'seats' => 1]);
        $cohort->courses()->attach($course);
        $this->assertSame('HERAT1', $cohort->code);

        $shabnam = User::factory()->create(['nickname' => 'Shabnam', 'email' => 'shabnam@example.org']);
        $this->get('/join')->assertRedirect('/login');
        $this->actingAs($shabnam)->get('/join?lang=en')->assertOk()->assertSee(__('app.cohort.title', [], 'en'));
        $this->post('/join', ['code' => 'nope'])->assertSessionHasErrors('code');
        $this->post('/join', ['code' => ' herat1 '])->assertRedirect(route('dashboard'));
        $this->assertSame('cohort', Enrollment::where('user_id', $shabnam->id)->where('course_id', $course->id)->value('source'));
        $this->post('/join', ['code' => 'HERAT1'])->assertRedirect(route('dashboard')); // again: still one seat used
        $this->assertSame(1, $cohort->users()->count());

        // The only seat is taken.
        $this->actingAs(User::factory()->create())->post('/join', ['code' => 'HERAT1'])->assertSessionHasErrors('code');

        $this->post('/logout');
        $this->get('/partners/report/wrong-token')->assertNotFound();
        $this->get($cohort->reportUrl().'?lang=en')->assertOk()
            ->assertSee('Herat women')->assertSee('Shabnam')->assertSee('1 / 1')
            ->assertDontSee('shabnam@example.org');
        $csv = $this->get($cohort->reportUrl().'?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Shabnam', $csv);
        $this->assertStringNotContainsString('shabnam@example.org', $csv);
    }

    public function test_a_learner_is_asked_about_work_some_weeks_after_a_certificate(): void
    {
        $user = User::factory()->create();
        $course = Course::published()->firstOrFail();
        $certificate = Certificate::create(['user_id' => $user->id, 'course_id' => $course->id, 'code' => 'ZRK-26-TEST01', 'name_on_certificate' => 'Test Learner', 'type' => $course->certificate_type, 'issued_at' => now()->subDays(5)]);

        $this->actingAs($user)->get('/dashboard?lang=en')->assertOk()->assertDontSee(__('app.outcome.title', [], 'en'));

        $certificate->update(['issued_at' => now()->subDays(40)]);
        $this->get('/dashboard?lang=en')->assertOk()->assertSee(__('app.outcome.title', [], 'en'));

        $this->post('/outcome', ['status' => 'astronaut'])->assertSessionHasErrors('status');
        $this->post('/outcome', ['status' => 'freelance', 'earned' => '1'])->assertRedirect();
        $this->assertTrue(Outcome::where('user_id', $user->id)->firstOrFail()->earned);
        $this->get('/dashboard?lang=en')->assertOk()->assertDontSee(__('app.outcome.title', [], 'en'));
    }

    public function test_gender_and_province_are_optional_profile_fields(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee(__('app.profile.gender', [], 'en'));
        $this->put('/profile', ['name' => 'A', 'locale' => 'en', 'gender' => 'female', 'province' => 'herat'])->assertSessionHasNoErrors();
        $this->assertSame(['female', 'herat'], [$user->fresh()->gender, $user->fresh()->province]);
        $this->put('/profile', ['name' => 'A', 'locale' => 'en', 'gender' => '', 'province' => 'atlantis'])->assertSessionHasErrors('province');
    }

    public function test_admin_can_manage_cohorts_and_read_enquiries(): void
    {
        $cohort = Cohort::create(['name' => 'Group A']);
        $this->assertNotEmpty($cohort->code);
        PartnerInquiry::create(['name' => 'Laila', 'organization' => 'Skills NGO', 'email' => 'laila@example.org', 'message' => 'Hello there, we have a project.']);

        $this->actingAs(User::factory()->admin()->create());
        foreach (['/admin/cohorts', '/admin/cohorts/create', '/admin/cohorts/'.$cohort->id.'/edit', '/admin/partner-enquiries'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/admin/partner-enquiries')->assertSee('Skills NGO');
    }
}
