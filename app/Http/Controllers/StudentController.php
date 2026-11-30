<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\LevelInterest;
use App\Services\ProgressService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The learner's own pages: every class they joined, and their subscription and payments. */
class StudentController extends Controller
{
    /** Everything the learner joined, in one place: studying now, finished, waiting, and locked. */
    public function classes(Request $request, ProgressService $progress): View
    {
        $user = $request->user();
        seo()->title(__('app.learn.title').sep().__('app.brand'));
        $onPlan = $user->hasActivePlan();
        $certificates = Certificate::where('user_id', $user->id)->get()->keyBy('course_id');

        $rows = Enrollment::where('user_id', $user->id)->with('course.category')->latest('updated_at')->get()
            ->filter(fn (Enrollment $e) => $e->course)
            ->map(fn (Enrollment $e) => [
                'course' => $e->course,
                'state' => $progress->courseState($user, $e->course),
                'with_plan' => $e->source === 'subscription',
                'locked' => $e->source === 'subscription' && ! $onPlan,
                'certificate' => $certificates->get($e->course_id),
                'joined' => $e->created_at,
            ]);

        return view('student.classes', [
            'active' => $rows->filter(fn ($r) => ! $r['locked'] && ! $r['state']['complete'])->values(),
            'finished' => $rows->filter(fn ($r) => ! $r['locked'] && $r['state']['complete'])->values(),
            'locked' => $rows->filter(fn ($r) => $r['locked'])->values(),
            'waiting' => ($levels = LevelInterest::where('user_id', $user->id)->with('level.course')->get()->pluck('level')->filter()->sortBy('number')->values())
                ->reject(fn ($level) => $level->isOpen())->values(),
            // Levels they asked for whose class needs Zirak Plus (or a purchase) before they can enter.
            'needAccess' => $levels->filter(fn ($level) => $level->isOpen() && ! $level->joinedBy($user) && ! $rows->contains(fn ($r) => $r['course']->id === $level->course_id))->values(),
            'planEnabled' => app(SubscriptionService::class)->enabled(),
        ]);
    }

    /** Zirak Plus status, what the learner owns, and every payment they made. */
    public function subscription(Request $request, SubscriptionService $plans): View
    {
        $user = $request->user();
        seo()->title(__('app.sub.title').sep().__('app.brand'));
        $endsAt = $user->planEndsAt();
        $enrollments = Enrollment::where('user_id', $user->id)->with('course')->get()->filter(fn ($e) => $e->course);

        return view('student.subscription', [
            'enabled' => $plans->enabled(),
            'price' => (int) config('zirak.subscription.price_afn'),
            'days' => (int) config('zirak.subscription.days'),
            'endsAt' => $endsAt,
            'daysLeft' => $endsAt ? max(0, (int) ceil(now()->diffInHours($endsAt, false) / 24)) : 0,
            'hadPlan' => $user->subscriptions()->exists(),
            'owned' => $enrollments->where('source', '!=', 'subscription')->values(),
            'withPlan' => $enrollments->where('source', 'subscription')->values(),
            'orders' => $user->orders()->with('course')->latest()->take(30)->get(),
        ]);
    }
}
