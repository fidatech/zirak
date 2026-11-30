<?php

namespace App\Http\Controllers;

use App\Models\AiLevel;
use App\Models\LevelInterest;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /levels: the whole AI path. "?from=1..4" comes from the "Find your level" box and marks the recommended level. */
class LevelController extends Controller
{
    /** Answer in the finder → level number (by position on the path, so it still works with fewer or more levels). */
    public const FINDER = [1 => 1, 2 => 2, 3 => 3, 4 => 4];

    public function __invoke(Request $request): View
    {
        $levels = AiLevel::active()->with('course')->get();
        $from = (int) $request->query('from');
        $recommended = null;
        if (isset(self::FINDER[$from]) && $levels->isNotEmpty()) {
            $recommended = $levels->firstWhere('number', self::FINDER[$from]) ?? $levels->last();
        }

        seo()->index(! $request->has('from'))
            ->title(__('app.seo.levels_title', ['max' => n(max(1, (int) $levels->max('number')))]).sep().__('app.brand'))
            ->describe(__('app.seo.levels_desc'))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.levels.nav'), route('levels')]])
            ->schema([
                '@type' => 'ItemList', 'name' => __('app.levels.kicker'), 'numberOfItems' => $levels->count(),
                'itemListElement' => $levels->values()->map(fn (AiLevel $l, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'url' => $l->url(),
                    'name' => __('app.levels.level_n', ['n' => $l->number]).': '.$l->text('title'), 'description' => $l->text('who'),
                ])->all(),
            ]);

        return view('levels.index', compact('levels', 'recommended'));
    }

    /** One level: who it is for, what it covers, and a way to start it now or be told when it opens. */
    public function show(Request $request, int $number): View
    {
        $levels = AiLevel::active()->with('course.chapters.lessons')->get();
        $level = $levels->firstWhere('number', $number) ?? abort(404);
        $name = __('app.levels.level_n', ['n' => n($level->number)]).sep().$level->text('title');

        seo()->index()->title($name.sep().__('app.brand'))->describe(trim($level->text('who').' '.$level->text('after')))
            ->breadcrumbs([[__('app.brand'), route('home')], [__('app.levels.nav'), route('levels')], [$name, $level->url()]]);

        return view('levels.show', [
            'level' => $level,
            'levels' => $levels,
            'previous' => $levels->where('number', '<', $level->number)->last(),
            'next' => $levels->where('number', '>', $level->number)->first(),
            'enrolled' => $level->joinedBy($request->user()),
            'onPlan' => (bool) $request->user()?->hasActivePlan(),
            'planOn' => app(SubscriptionService::class)->enabled(),
            'lessons' => $level->isOpen() ? $level->course->chapters->flatMap->lessons->take(8) : collect(),
        ]);
    }

    /**
     * Enrol in a level with one press. A learner can be in several levels at once and move between them freely.
     * Open level: a free class, or an active Zirak Plus plan, enrols them and shows the welcome page;
     * otherwise they are NOT enrolled and are shown how to get access. Closed level: they are told the day it opens.
     */
    public function enroll(Request $request, int $number, EnrollmentService $enrollments): RedirectResponse
    {
        return $this->enrolIn($request->user(), AiLevel::active()->with('course')->where('number', $number)->firstOrFail(), $enrollments);
    }

    /** Visitors sign up first; when they come back (now logged in) the enrolment they asked for goes ahead. */
    public function join(Request $request, int $number, EnrollmentService $enrollments): RedirectResponse
    {
        $level = AiLevel::active()->with('course')->where('number', $number)->firstOrFail();
        if (! $request->user()) {
            redirect()->setIntendedUrl(route('levels.join', $level->number));

            return redirect()->route('register');
        }

        return $this->enrolIn($request->user(), $level, $enrollments);
    }

    private function enrolIn(User $user, AiLevel $level, EnrollmentService $enrollments): RedirectResponse
    {
        if (! $level->isOpen()) {
            LevelInterest::firstOrCreate(['ai_level_id' => $level->id, 'user_id' => $user->id]);

            return redirect($level->url())->with('status', __('app.levels.enrolled_done', ['n' => n($level->number)]));
        }

        $result = $enrollments->join($user, $level->course);
        if ($result === 'needs_access') {
            return redirect()->route('courses.join', $level->course)->with('status', __('app.join.level_needs', ['n' => n($level->number)]));
        }
        LevelInterest::firstOrCreate(['ai_level_id' => $level->id, 'user_id' => $user->id]);

        return $result === 'enrolled' ? redirect()->route('courses.welcome', $level->course) : redirect()->route('courses.show', $level->course);
    }
}
