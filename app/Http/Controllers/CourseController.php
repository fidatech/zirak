<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\AiLevel;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Question;
use App\Services\EnrollmentService;
use App\Services\Payments\CheckoutService;
use App\Services\ProgressService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function show(Request $request, Course $course, ProgressService $progress): View
    {
        abort_unless($course->status === CourseStatus::Published || $request->user()?->isAdmin()
            || ($course->teacher_id && $course->teacher_id === $request->user()?->id), 404); // teachers can preview their own drafts

        $course->load(['category', 'chapters.lessons', 'teacher']);
        $user = $request->user();
        $enrolled = $user?->isEnrolledIn($course) ?? false;

        $this->describe($course);

        return view('courses.show', [
            'course' => $course,
            'enrolled' => $enrolled,
            'state' => $enrolled ? $progress->courseState($user, $course) : null,
            'certificate' => $enrolled ? Certificate::where('user_id', $user->id)->where('course_id', $course->id)->first() : null,
            'lessonCount' => $course->chapters->sum(fn ($c) => $c->lessons->count()),
            'minutes' => (int) ceil($course->chapters->sum(fn ($c) => $c->lessons->sum('duration_seconds')) / 60),
            'students' => $course->enrollments()->count(),
            'onPlan' => $onPlan = ($user?->hasActivePlan() ?? false),
            'planOffer' => ! $enrolled && ! $course->is_free && ! $onPlan && app(SubscriptionService::class)->enabled(),
            'planExpired' => ! $enrolled && $user && $user->enrollments()->where('course_id', $course->id)->where('source', 'subscription')->exists(),
            'previewIds' => $previewIds = $course->previewLessonIds(),
            'firstPreview' => $enrolled ? null : $course->chapters->flatMap->lessons->firstWhere('id', $previewIds[0] ?? 0),
            'questionCount' => Question::whereIn('chapter_id', $course->chapters->pluck('id'))->count(),
            'related' => Course::published()->forCards()->where('category_id', $course->category_id)->whereKeyNot($course->id)
                ->orderByDesc('is_featured')->take(4)->get(),
        ]);
    }

    /** One press: free classes and Zirak Plus subscribers are enrolled and welcomed; others choose how to join. */
    public function enroll(Request $request, Course $course, EnrollmentService $enrollments): RedirectResponse
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        return match ($enrollments->join($request->user(), $course)) {
            'enrolled' => redirect()->route('courses.welcome', $course),
            'already' => redirect()->route('courses.show', $course),
            default => redirect()->route('courses.join', $course)->with('status', __('app.join.need_access')),
        };
    }

    /** "How do you want to join?": Zirak Plus (which enrols them here once paid) or this class alone. */
    public function join(Request $request, Course $course, SubscriptionService $plans): View|RedirectResponse
    {
        abort_unless($course->status === CourseStatus::Published, 404);
        if ($request->user()->isEnrolledIn($course)) {
            return redirect()->route('courses.show', $course);
        }
        if ($course->is_free || $request->user()->hasActivePlan()) {
            return $this->enroll($request, $course, app(EnrollmentService::class));
        }
        seo()->title(__('app.join.gate_title', ['title' => $course->title]).sep().__('app.brand'));

        return view('courses.join', [
            'course' => $course->load('category'),
            'level' => AiLevel::where('course_id', $course->id)->first(),
            'planOn' => $plans->enabled(),
            'price' => (int) config('zirak.subscription.price_afn'),
            'days' => (int) config('zirak.subscription.days'),
            'courseCount' => Course::published()->count(),
        ]);
    }

    /** "Open my class": straight to the lesson (or practice, or test) where the student stopped. */
    public function continue(Request $request, Course $course, ProgressService $progress): RedirectResponse
    {
        if (! $request->user()->isEnrolledIn($course)) {
            return redirect()->route('courses.show', $course);
        }
        $next = $progress->courseState($request->user(), $course)['next'];

        return $next ? redirect()->route('chapters.show', [$course, $next['chapter'], $next['tab']]) : redirect()->route('courses.show', $course);
    }

    /** The first thing a new student of a class sees: a welcome, and exactly what to do next. */
    public function welcome(Request $request, Course $course, ProgressService $progress): View|RedirectResponse
    {
        if (! $request->user()->isEnrolledIn($course)) {
            return redirect()->route('courses.show', $course);
        }
        $course->load(['category', 'chapters.lessons', 'teacher']);
        seo()->title(__('app.join.welcome_kicker').sep().$course->title);

        return view('courses.welcome', [
            'course' => $course,
            'level' => AiLevel::where('course_id', $course->id)->first(),
            'state' => $progress->courseState($request->user(), $course),
            'lessonCount' => $course->chapters->sum(fn ($c) => $c->lessons->count()),
            'onPlan' => $request->user()->enrollments()->where('course_id', $course->id)->value('source') === 'subscription',
        ]);
    }

    public function purchase(Request $request, Course $course, CheckoutService $checkout): RedirectResponse
    {
        abort_unless($course->status === CourseStatus::Published, 404);
        $request->validate(['coupon' => ['nullable', 'string', 'max:40']]);

        $coupon = null;
        if ($code = trim((string) $request->input('coupon'))) {
            $coupon = Coupon::where('code', strtoupper($code))->first();
            if (! $coupon || ! $coupon->isUsableFor($course)) {
                throw ValidationException::withMessages(['coupon' => __('app.course.coupon_invalid')]);
            }
        }

        $was = $request->user()->isEnrolledIn($course);
        $url = $checkout->start($request->user(), $course, $coupon);

        // Free class, Zirak Plus or a 100% coupon: they are in already, so welcome them.
        if (! $was && $request->user()->isEnrolledIn($course)) {
            return redirect()->route('courses.welcome', $course);
        }

        return redirect()->away($url);
    }

    /** Search and sharing details for a course page, with schema.org Course data. */
    private function describe(Course $course): void
    {
        $lessons = $course->chapters->sum(fn ($c) => $c->lessons->count());
        $minutes = (int) ceil($course->chapters->sum(fn ($c) => $c->lessons->sum('duration_seconds')) / 60);
        $teacher = $course->teacher?->publicName() ?: $course->instructor_name;
        $langTag = ['prs' => 'fa-AF', 'ps' => 'ps', 'en' => 'en'][$course->language] ?? 'fa-AF';
        $text = $course->subtitle ?: ($course->description ?: __('app.seo.course_desc', [
            'title' => $course->title, 'level' => $course->level->label(), 'language' => $course->languageLabel(), 'lessons' => n($lessons),
        ]));

        seo()->index($course->status === CourseStatus::Published)->type('article')
            ->title(__('app.seo.course_title', ['title' => $course->title, 'language' => $course->languageLabel()]).sep().__('app.brand'))
            ->describe($text)
            ->breadcrumbs([
                [__('app.brand'), route('home')], [__('app.catalog.courses_word'), route('catalog')],
                [$course->category->name(), route('catalog.category', $course->category)], [$course->title, route('courses.show', $course)],
            ])
            ->schema(array_filter([
                '@type' => 'Course',
                '@id' => route('courses.show', $course).'#course',
                'name' => $course->title,
                'description' => trim(strip_tags((string) ($course->description ?: $text))),
                'url' => route('courses.show', $course),
                'inLanguage' => $langTag,
                'educationalLevel' => $course->level->value,
                'about' => $course->category->name_en ?: $course->category->name(),
                'teaches' => is_array($course->outcomes) && $course->outcomes ? array_values($course->outcomes) : null,
                'isAccessibleForFree' => (bool) $course->is_free,
                'datePublished' => $course->published_at?->toDateString(),
                'dateModified' => $course->updated_at?->toDateString(),
                'provider' => ['@type' => 'EducationalOrganization', '@id' => url('/').'#organization', 'name' => 'Zirak', 'url' => url('/')],
                'instructor' => $teacher ? ['@type' => 'Person', 'name' => $teacher] : null,
                'offers' => [
                    '@type' => 'Offer', 'category' => $course->is_free ? 'Free' : 'Paid',
                    'price' => $course->is_free ? 0 : (int) $course->price_afn, 'priceCurrency' => 'AFN',
                    'availability' => 'https://schema.org/InStock', 'url' => route('courses.show', $course),
                ],
                'hasCourseInstance' => [
                    '@type' => 'CourseInstance', 'courseMode' => 'Online',
                    'courseWorkload' => 'PT'.max(1, $minutes).'M', 'inLanguage' => $langTag,
                ],
                'educationalCredentialAwarded' => 'Zirak certificate',
            ]));
    }
}
