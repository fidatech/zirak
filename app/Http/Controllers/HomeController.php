<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\AiLevel;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CommunityMessage;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\LevelInterest;
use App\Models\Outcome;
use App\Models\PracticeAnswer;
use App\Models\Testimonial;
use App\Services\ProgressService;
use App\Services\SubscriptionService;
use App\Support\Badges;
use App\Support\Faq;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** The website's home page: the same for visitors and for people who are logged in. */
    public function site(): View
    {
        $categories = Category::active()->withCount(['courses' => fn ($q) => $q->published()])->get();

        $featured = Course::published()->forCards()->orderByDesc('is_featured')->latest('published_at')->take(6)->get();

        $stats = [
            'courses' => Course::published()->count(),
            'lessons' => Lesson::whereHas('chapter.course', fn ($q) => $q->published())->count(),
            'subjects' => $categories->where('courses_count', '>', 0)->count(),
        ];

        $levels = AiLevel::active()->with('course.chapters.lessons')->get();
        $first = $levels->first();
        $firstCourse = $first?->course?->status === CourseStatus::Published ? $first->course : null;
        $firstLessons = $firstCourse ? $firstCourse->chapters->flatMap->lessons->take(8) : collect();
        $previewIds = $firstCourse ? $firstCourse->previewLessonIds() : [];

        seo()->index()->title(__('app.seo.home_title'))->describe(__('app.seo.home_desc'))
            ->schema(Seo::organization())
            ->schema([
                '@type' => 'WebSite', '@id' => url('/').'#website', 'url' => url('/'), 'name' => 'Zirak', 'alternateName' => 'زیرک',
                'inLanguage' => ['fa-AF', 'ps', 'en'], 'publisher' => ['@id' => url('/').'#organization'],
                'potentialAction' => ['@type' => 'SearchAction', 'target' => route('catalog').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
            ])
            ->schema(Faq::schema());
        if ($levels->isNotEmpty()) {
            seo()->schema([
                '@type' => 'ItemList', 'name' => __('app.levels.kicker'), 'numberOfItems' => $levels->count(),
                'itemListElement' => $levels->values()->map(fn (AiLevel $l, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'url' => $l->url(),
                    'name' => __('app.levels.level_n', ['n' => $l->number]).': '.$l->text('title'), 'description' => $l->text('who'),
                ])->all(),
            ]);
        }

        $stories = Testimonial::approved()->with(['user', 'course'])->latest('reviewed_at')->take(3)->get();

        return view('home.guest', compact('categories', 'featured', 'stats', 'levels', 'first', 'firstCourse', 'firstLessons', 'previewIds', 'stories'));

    }

    /** The learner's own area: what they joined, where they stopped, what to do next. */
    public function dashboard(Request $request, ProgressService $progress): View
    {
        $categories = Category::active()->withCount(['courses' => fn ($q) => $q->published()])->get();
        $user = $request->user();
        seo()->title(__('app.nav.dashboard').sep().__('app.brand'));

        $myCourses = $user->courses()->with('category')->latest('enrollments.updated_at')->get()
            ->map(fn (Course $c) => ['course' => $c, 'state' => $progress->courseState($user, $c)]);

        $next = $myCourses->first(fn ($row) => $row['state']['next'] !== null);
        $featured = Course::published()->forCards()->whereNotIn('id', $myCourses->pluck('course.id'))
            ->orderByDesc('is_featured')->take(4)->get();

        // Ask once, some weeks after the first certificate, what happened next (totals feed the impact page).
        $askOutcome = ! Outcome::where('user_id', $user->id)->exists()
            && Certificate::where('user_id', $user->id)->where('issued_at', '<=', now()->subDays(config('zirak.outcome_after_days')))->exists();

        // Today's three small steps: a lesson, some practice, a word in the class community.
        $today = now()->startOfDay();
        $step = $next['state']['next'] ?? null;
        $todo = [
            ['lesson', LessonCompletion::where('user_id', $user->id)->where('completed_at', '>=', $today)->exists(),
                $step ? route('chapters.show', [$step['course'], $step['chapter'], 'learn']) : route('levels')],
            ['practice', PracticeAnswer::where('user_id', $user->id)->where('updated_at', '>=', $today)->exists(),
                $step ? route('chapters.show', [$step['course'], $step['chapter'], 'practice']) : route('levels')],
            ['community', CommunityMessage::where('user_id', $user->id)->where('created_at', '>=', $today)->exists(),
                $next ? route('community.show', $next['course']) : route('community')],
        ];

        return view('home.dashboard', [
            'todo' => $todo,
            'planEndsAt' => $user->planEndsAt(),
            'planEnabled' => app(SubscriptionService::class)->enabled(),
            'askOutcome' => $askOutcome,
            'newBadges' => Badges::sync($user),
            'badges' => Badges::keys($user),
            // Levels the learner joined: several can be open at once, and they move between them freely.
            'myLevels' => LevelInterest::where('user_id', $user->id)->with('level.course')->latest()->get()->pluck('level')->filter()->sortBy('number')->values(),
            'categories' => $categories,
            'myCourses' => $myCourses,
            'next' => $next,
            'weak' => $progress->weakTopics($user, 4),
            'streak' => $progress->streak($user),
            'featured' => $featured,
            'stats' => $progress->dashboard($user),
        ]);
    }
}
