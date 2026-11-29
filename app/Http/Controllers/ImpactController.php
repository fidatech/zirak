<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\Outcome;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Public numbers about who learns on Zirak and what happens next. Totals only; small groups are not shown. */
class ImpactController extends Controller
{
    /** Shares are hidden until this many people answered, so nobody can be singled out and the number means something. */
    public const MIN_ANSWERS = 20;

    public function __invoke(): View
    {
        $stats = Cache::remember('impact.stats', 600, fn () => $this->stats());

        seo()->index()->title(__('app.impact.title').sep().__('app.brand'))->describe(__('app.impact.seo'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.impact.title'), route('impact')]]);

        return view('impact', ['stats' => $stats]);
    }

    /** @return array<string, int|null> */
    public function stats(): array
    {
        $students = User::where('role', UserRole::Student);
        $withGender = (clone $students)->whereNotNull('gender')->count();
        $answers = Outcome::count();

        return [
            'learners' => (clone $students)->count(),
            'enrollments' => Enrollment::count(),
            'lessons' => LessonCompletion::count(),
            'certificates' => Certificate::count(),
            'courses' => Course::published()->count(),
            'fields' => Category::active()->whereHas('courses', fn ($q) => $q->published())->count(),
            'provinces' => (clone $students)->whereNotNull('province')->where('province', '!=', 'abroad')->distinct()->count('province'),
            'women' => $withGender >= self::MIN_ANSWERS ? (int) round((clone $students)->where('gender', 'female')->count() * 100 / $withGender) : null,
            'answers' => $answers,
            'working' => $answers >= self::MIN_ANSWERS ? (int) round(Outcome::whereIn('status', Outcome::WORKING)->count() * 100 / $answers) : null,
            'earned' => $answers >= self::MIN_ANSWERS ? (int) round(Outcome::where('earned', true)->count() * 100 / $answers) : null,
        ];
    }
}
