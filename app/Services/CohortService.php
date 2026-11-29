<?php

namespace App\Services;

use App\Models\Cohort;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CohortService
{
    public function __construct(private EnrollmentService $enrollments) {}

    /** Join with a partner's code: takes one seat and opens the cohort's courses. Safe to repeat. */
    public function join(User $user, string $code): Cohort
    {
        return DB::transaction(function () use ($user, $code) {
            $cohort = Cohort::where('code', strtoupper(trim($code)))->lockForUpdate()->first();
            if (! $cohort || ! $cohort->isOpen()) {
                throw ValidationException::withMessages(['code' => __('app.cohort.bad_code')]);
            }

            if (! $cohort->users()->whereKey($user->id)->exists()) {
                if ($cohort->seatsLeft() === 0) {
                    throw ValidationException::withMessages(['code' => __('app.cohort.full')]);
                }
                $cohort->users()->attach($user->id, ['joined_at' => now()]);
            }

            foreach ($cohort->courses as $course) {
                $this->enrollments->enroll($user, $course, 'cohort');
            }

            return $cohort;
        });
    }

    /**
     * Numbers and the learner list for a partner's report. Names are public names only (never email or phone).
     *
     * @return array{summary: array<string, int|null>, learners: list<array<string, mixed>>}
     */
    public function report(Cohort $cohort): array
    {
        $courseIds = $cohort->courses()->pluck('courses.id');
        $users = $cohort->users()->orderBy('cohort_user.joined_at')->get();
        $userIds = $users->pluck('id');

        $lessonsTotal = DB::table('lessons')->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->whereIn('chapters.course_id', $courseIds)->count();
        $done = DB::table('lesson_completions')
            ->join('lessons', 'lessons.id', '=', 'lesson_completions.lesson_id')
            ->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->whereIn('chapters.course_id', $courseIds)->whereIn('lesson_completions.user_id', $userIds)
            ->groupBy('lesson_completions.user_id')->selectRaw('lesson_completions.user_id as user_id, COUNT(*) as total')
            ->pluck('total', 'user_id');
        $certs = DB::table('certificates')->whereIn('course_id', $courseIds)->whereIn('user_id', $userIds)
            ->groupBy('user_id')->selectRaw('user_id, COUNT(*) as total')->pluck('total', 'user_id');

        $learners = $users->map(fn (User $u) => [
            'name' => $u->publicName(),
            'joined' => $u->pivot->joined_at,
            'lessons' => (int) ($done[$u->id] ?? 0),
            'percent' => $lessonsTotal ? (int) round(min(100, ($done[$u->id] ?? 0) * 100 / $lessonsTotal)) : 0,
            'certificates' => (int) ($certs[$u->id] ?? 0),
        ])->all();

        $withGender = $users->whereNotNull('gender')->count();

        return [
            'summary' => [
                'joined' => $users->count(),
                'seats' => $cohort->seats,
                'active' => count(array_filter($learners, fn ($l) => $l['lessons'] > 0)),
                'lessons' => (int) $done->sum(),
                'certificates' => (int) $certs->sum(),
                'progress' => $learners ? (int) round(array_sum(array_column($learners, 'percent')) / count($learners)) : 0,
                'women' => $withGender ? (int) round($users->where('gender', 'female')->count() * 100 / $withGender) : null,
            ],
            'learners' => $learners,
        ];
    }
}
