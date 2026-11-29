<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_course_list_in_three_languages_with_subjects_and_results(): void
    {
        $count = Course::published()->count();
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->get('/courses?lang='.$lang)->assertOk()
                ->assertSee(__('app.catalog.title', [], $lang))
                ->assertSee(__('app.catalog.all_subjects', [], $lang))
                ->assertSee(__('app.catalog.results', ['count' => n($count)], $lang))
                ->assertSee(Course::published()->first()->title);
        }
        // Each course row says who made it.
        $own = Course::published()->whereNull('teacher_id')->whereNull('instructor_name')->first();
        if ($own) {
            $this->get('/courses?lang=en')->assertSee(__('app.courseui.by', ['name' => 'Zirak'], 'en'));
        }
    }

    public function test_filters_show_as_chips_that_each_remove_one_value(): void
    {
        $this->get('/courses?lang=en&level[]=beginner&language[]=prs&price=paid&q=film')->assertOk()
            ->assertSee(__('app.courseui.clear', [], 'en'))
            ->assertSee('“film”')
            // removing "film" keeps the other filters
            ->assertSee(e(route('catalog').'?'.http_build_query(['level' => ['beginner'], 'language' => ['prs'], 'price' => 'paid'])), false)
            // removing Dari keeps the rest
            ->assertSee(e(route('catalog').'?'.http_build_query(['q' => 'film', 'level' => ['beginner'], 'price' => 'paid'])), false);

        $paid = Course::published()->where('is_free', false)->count();
        $this->get('/courses?lang=en&price=paid')->assertSee(__('app.catalog.results', ['count' => $paid], 'en'));
        $this->get('/courses?lang=en&q=zzzz-nothing')->assertSee(__('app.catalog.empty', [], 'en'))->assertSee(__('app.catalog.empty_text', [], 'en'));
    }

    public function test_subject_page_and_sorting(): void
    {
        $category = Category::whereHas('courses', fn ($q) => $q->published())->firstOrFail();
        $this->get(route('catalog.category', $category).'?lang=en')->assertOk()
            ->assertSee($category->name())
            ->assertSee(__('app.catalog.courses_word', [], 'en'));

        $cheap = Course::published()->where('is_free', false)->orderBy('price_afn')->first();
        $dear = Course::published()->where('is_free', false)->orderByDesc('price_afn')->first();
        $this->get('/courses?lang=en&sort=price_desc&price=paid')->assertSeeInOrder([$dear->title, $cheap->title]);
        $this->get('/courses?lang=en&sort=price_asc&price=paid')->assertSeeInOrder([$cheap->title, $dear->title]);
    }

    public function test_fields_without_courses_are_shown_as_coming_soon(): void
    {
        $field = Category::where('slug', 'cyber-security')->firstOrFail();
        $this->assertSame(0, $field->courses()->count());

        foreach (['prs', 'ps', 'en'] as $lang) {
            // Home: listed beside AI with a "coming soon" label; a field with courses shows its count.
            $this->get('/?lang='.$lang)->assertOk()
                ->assertSee(__('app.home2.market_title', [], $lang))
                ->assertSee($field->{'name_'.$lang})
                ->assertSee(__('app.home2.coming_soon', [], $lang));

            // Its page explains that courses are on the way instead of "no courses found".
            $this->get('/subjects/'.$field->slug.'?lang='.$lang)->assertOk()
                ->assertSee(__('app.catalog.soon_title', ['name' => $field->{'name_'.$lang}], $lang))
                ->assertDontSee(__('app.catalog.empty', [], $lang));
        }

        // A search with no match inside a field still gets the normal "nothing found" message.
        $this->get('/subjects/'.$field->slug.'?q=zzzz&lang=en')->assertOk()->assertSee(__('app.catalog.empty', [], 'en'));
    }
}
