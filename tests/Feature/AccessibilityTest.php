<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Services\EnrollmentService;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_have_a_skip_link_and_mark_the_current_menu_item(): void
    {
        $this->seed(DemoContentSeeder::class);

        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/?lang='.$lang)->assertOk()
                ->assertSee('<a href="#main" class="skip-link">'.__('app.nav.skip', [], $lang).'</a>', false)
                ->assertSee('<main id="main"', false);
        }

        $this->actingAs(User::factory()->create(['locale' => 'en']))->get('/')->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="'.__('app.nav.menu', [], 'en').'"', false);
    }

    public function test_a_dari_lesson_reads_right_to_left_even_with_the_english_menu(): void
    {
        $this->seed(DemoContentSeeder::class);
        $course = Course::published()->where('language', 'prs')->whereHas('chapters.lessons')->firstOrFail();
        $chapter = $course->chapters()->orderBy('position')->firstOrFail();
        $user = User::factory()->create(['locale' => 'en']);
        app(EnrollmentService::class)->enroll($user, $course, 'free');

        $html = $this->actingAs($user)->get(route('chapters.show', [$course, $chapter]).'?lang=en')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="en" dir="ltr"', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*dir="rtl" lang="fa-AF"[^>]*>/', $html);
        $this->assertStringContainsString('class="prose-lesson" dir="rtl" lang="fa-AF"', $html);
    }
}
