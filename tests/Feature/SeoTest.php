<?php

namespace Tests\Feature;

use App\Filament\Teach\Widgets\TeacherStats;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\StatsOverview;
use App\Models\Course;
use App\Models\User;
use App\Services\ProgressService;
use App\Support\Faq;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    /** @return list<array<string, mixed>> */
    private function schemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_home_page_has_description_language_versions_and_structured_data(): void
    {
        // English is the default language: its pages have no ?lang=, Dari and Pashto do.
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en" dir="ltr"', $html);
        $this->assertStringContainsString('<meta name="description" content="'.e(mb_substr(__('app.seo.home_desc', [], 'en'), 0, 80)), $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
        $this->assertStringContainsString('hreflang="ps-AF" href="'.url('/').'?lang=ps"', $html);
        $this->assertStringContainsString('hreflang="fa-AF" href="'.url('/').'?lang=prs"', $html);
        $this->assertStringContainsString('hreflang="x-default" href="'.url('/').'"', $html);
        $this->assertStringContainsString('content="index, follow', $html);
        $this->assertStringContainsString('property="og:image" content="'.url('/og/zirak.png').'"', $html);
        $this->assertFileExists(public_path('og/zirak.png'));

        $types = array_column($this->schemas($html), '@type');
        foreach (['EducationalOrganization', 'WebSite', 'FAQPage', 'ItemList'] as $type) {
            $this->assertContains($type, $types);
        }

        // The questions in the structured data are the ones people can read on the page.
        $en = $this->get('/?lang=en');
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $en->getContent());
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'?lang=prs">', $this->get('/?lang=prs')->getContent());
        app()->setLocale('en');
        foreach (Faq::items() as $item) {
            $en->assertSee($item['q']);
        }
        $this->assertCount(8, Faq::items());
    }

    public function test_course_and_catalog_pages_describe_themselves(): void
    {
        $course = Course::where('slug', 'mobile-filmmaking')->firstOrFail();
        $html = $this->get(route('courses.show', $course).'?lang=en')->assertOk()->getContent();
        $schemas = collect($this->schemas($html))->keyBy('@type');
        $this->assertSame($course->title, $schemas['Course']['name']);
        $this->assertSame((int) $course->price_afn, $schemas['Course']['offers']['price']);
        $this->assertSame('AFN', $schemas['Course']['offers']['priceCurrency']);
        $this->assertSame('Online', $schemas['Course']['hasCourseInstance']['courseMode']);
        $this->assertCount(4, $schemas['BreadcrumbList']['itemListElement']);
        $this->assertStringContainsString('content="index, follow', $html);

        $catalog = $this->get('/courses?lang=en')->getContent();
        $list = collect($this->schemas($catalog))->firstWhere('@type', 'ItemList');
        $this->assertSame(Course::published()->count(), $list['numberOfItems']);
        $this->assertStringContainsString('content="index, follow', $catalog);
    }

    public function test_private_filtered_and_draft_pages_are_not_indexed(): void
    {
        foreach (['/login', '/register', '/courses?price=free', '/courses?q=film', '/verify/ZRK-00-NOPE', '/levels?from=2'] as $url) {
            $this->assertStringContainsString('content="noindex, follow"', $this->get($url)->assertOk()->getContent(), $url);
        }
        $this->actingAs(User::factory()->create());
        $this->assertStringContainsString('content="noindex, follow"', $this->get('/profile')->getContent());
    }

    public function test_sitemap_robots_and_llms_files(): void
    {
        Course::where('slug', 'first-book')->update(['status' => 'draft']);
        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($sitemap));
        $this->assertStringContainsString('<loc>'.route('courses.show', 'mobile-filmmaking').'</loc>', $sitemap);
        $this->assertStringContainsString('<loc>'.route('levels').'</loc>', $sitemap);
        $this->assertStringContainsString('hreflang="ps-AF" href="'.route('levels').'?lang=ps"', $sitemap);
        $this->assertStringNotContainsString('first-book', $sitemap);
        $this->assertStringNotContainsString('/admin', $sitemap);

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('User-agent: GPTBot', $robots);
        $this->assertStringContainsString('User-agent: ClaudeBot', $robots);

        $llms = $this->get('/llms.txt?lang=prs')->assertOk()->getContent();
        $this->assertStringStartsWith('# Zirak', $llms);
        $this->assertStringContainsString('Level 1: AI Basics', $llms); // always English
        $this->assertStringContainsString(route('courses.show', 'mobile-filmmaking'), $llms);
        $this->assertStringNotContainsString('first-book', $llms);
        $this->assertStringContainsString('What is Zirak?', $llms);
    }

    public function test_header_menus_and_error_page(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee(__('app.nav.find_level', [], 'en'))
            ->assertSee(__('app.nav.all_courses', [], 'en'))
            ->assertSee('action="'.route('catalog').'" role="search"', false)
            ->assertSee(__('app.nav.skip', [], 'en'));
        $this->get('/no-such-page')->assertNotFound()->assertSee(__('app.errors.404_t'))->assertSee('noindex', false);
    }

    public function test_speed_guards(): void
    {
        // Dashboard widgets must not re-ask the server every few seconds.
        foreach ([StatsOverview::class, RevenueChart::class, TeacherStats::class] as $widget) {
            $property = new \ReflectionProperty($widget, 'pollingInterval');
            $this->assertNull($property->getValue(app($widget)), $widget);
        }

        // Progress for a whole course costs the same number of queries however many chapters it has.
        $user = User::factory()->create();
        $course = Course::where('slug', 'ai-beginner')->firstOrFail()->load('chapters');
        $this->assertGreaterThan(1, $course->chapters->count());
        DB::enableQueryLog();
        app(ProgressService::class)->courseState($user, $course);
        $this->assertLessThanOrEqual(5, count(DB::getQueryLog()));

        // Static files are compressed and cached by the web server.
        $htaccess = file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('mod_deflate', $htaccess);
        $this->assertStringContainsString('immutable', $htaccess);
    }
}
