<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\CommunityMessage;
use App\Models\LessonCompletion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Badges a learner earns for what they have done. Once earned, a badge is kept.
 * "Student of the month" awards are stored the same way with the key month:YYYY-MM.
 */
class Badges
{
    /** key => [icon, colour classes]; names and descriptions are in lang (app.badges.*). */
    public const ALL = [
        'first_lesson' => ['play', 'bg-brand-50 text-brand-700'],
        'ten_lessons' => ['book', 'bg-brand-50 text-brand-700'],
        'fifty_lessons' => ['book', 'bg-brand-600 text-white'],
        'first_certificate' => ['award', 'bg-accent-100 text-accent-900'],
        'three_certificates' => ['award', 'bg-accent-400 text-accent-900'],
        'week_streak' => ['flame', 'bg-orange-50 text-orange-700'],
        'helper' => ['chat', 'bg-emerald-50 text-emerald-800'],
    ];

    /** Gives the learner every badge they now qualify for. Returns the keys that are new. */
    public static function sync(User $user): array
    {
        $lessons = LessonCompletion::where('user_id', $user->id)->count();
        $certificates = Certificate::where('user_id', $user->id)->count();
        $days = LessonCompletion::where('user_id', $user->id)->where('completed_at', '>=', now()->subDays(7)->startOfDay())
            ->selectRaw('DATE(completed_at) as day')->distinct()->pluck('day')->count();
        $messages = CommunityMessage::where('user_id', $user->id)->whereNull('hidden_at')->count();

        $earned = array_keys(array_filter([
            'first_lesson' => $lessons >= 1, 'ten_lessons' => $lessons >= 10, 'fifty_lessons' => $lessons >= 50,
            'first_certificate' => $certificates >= 1, 'three_certificates' => $certificates >= 3,
            'week_streak' => $days >= 7, 'helper' => $messages >= 25,
        ]));
        $new = array_values(array_diff($earned, self::keys($user)));
        foreach ($new as $badge) {
            DB::table('user_badges')->insertOrIgnore(['user_id' => $user->id, 'badge' => $badge, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $new;
    }

    /** @return list<string> */
    public static function keys(User $user): array
    {
        return DB::table('user_badges')->where('user_id', $user->id)->orderBy('id')->pluck('badge')->all();
    }

    /** A badge's name in the current language; monthly awards read "Student of the month, November 2026". */
    public static function name(string $badge): string
    {
        if (str_starts_with($badge, 'month:')) {
            return __('app.badges.month', ['month' => Carbon::parse(substr($badge, 6).'-01')->translatedFormat('F Y')]);
        }

        return __('app.badges.'.$badge);
    }

    /** The one badge shown beside a name in the community: an award first, otherwise the newest. */
    public static function top(array $keys): ?string
    {
        $awards = array_filter($keys, fn ($k) => str_starts_with($k, 'month:'));

        return $awards ? max($awards) : (end($keys) ?: null);
    }

    /**
     * Picks last month's three outstanding learners: most lessons completed, then most certificates.
     * Safe to run again for the same month.
     *
     * @return list<int> the winners' ids, best first
     */
    public static function awardMonth(?Carbon $month = null): array
    {
        $month = ($month ?? now()->subMonthNoOverflow())->copy()->startOfMonth();
        $key = 'month:'.$month->format('Y-m');
        if (DB::table('user_badges')->where('badge', $key)->exists()) {
            return DB::table('user_badges')->where('badge', $key)->orderBy('rank')->pluck('user_id')->all();
        }
        $winners = LessonCompletion::whereBetween('lesson_completions.completed_at', [$month, $month->copy()->endOfMonth()])
            ->join('users', 'users.id', '=', 'lesson_completions.user_id')->where('users.role', 'student')->whereNull('users.banned_at')
            ->selectRaw('lesson_completions.user_id as user_id, COUNT(*) as lessons')->groupBy('lesson_completions.user_id')
            ->having('lessons', '>=', 5)->orderByDesc('lessons')->orderBy('user_id')->take(3)->pluck('user_id')->all();
        foreach ($winners as $i => $id) {
            DB::table('user_badges')->insertOrIgnore(['user_id' => $id, 'badge' => $key, 'rank' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
            if ($user = User::find($id)) {
                Awards::give($user, $month, $i + 1); // whatever the owner chose in Admin → Settings → Monthly awards
            }
        }

        return $winners;
    }
}
