<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Question;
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

        $url = $checkout->start($request->user(), $course, $coupon);

        if ($request->user()->isEnrolledIn($course)) {
            session()->flash('status', __('app.course.enrolled'));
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
