<?php

namespace App\Support;

use App\Models\Subscription;
use App\Models\User;
use App\Notifications\AwardWon;
use App\Services\SubscriptionService;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What a "student of the month" receives. The owner picks any of these in Admin → Settings → Monthly awards:
 * plus (free Zirak Plus time), certificate (a printable award), page (name on the public awards page), email.
 */
class Awards
{
    public const OPTIONS = ['plus', 'certificate', 'page', 'email'];

    /** @return list<string> */
    public static function options(): array
    {
        return array_values(array_intersect(self::OPTIONS, array_map('trim', explode(',', (string) config('zirak.awards.options')))));
    }

    public static function has(string $option): bool
    {
        return in_array($option, self::options(), true);
    }

    /** Called once per winner, right after the award badge is stored. */
    public static function give(User $user, Carbon $month, int $rank): void
    {
        if (self::has('plus') && app(SubscriptionService::class)->enabled()) {
            $start = $user->subscriptions()->where('ends_at', '>', now())->max('ends_at');
            $start = $start ? Carbon::parse($start) : now();
            Subscription::create(['user_id' => $user->id, 'order_id' => null, 'starts_at' => $start, 'ends_at' => $start->copy()->addDays((int) config('zirak.subscription.days'))]);
        }

        app(TelegramNotifier::class)->award($user, $month, $rank); // whatever else they receive

        if (self::has('email') && $user->email) {
            try {
                $user->notify(new AwardWon($month, $rank));
            } catch (Throwable $e) {
                Log::warning('Award email not sent', ['user' => $user->id, 'error' => $e->getMessage()]); // the award itself stands
            }
        }
    }

    /** Months with winners, newest first: [['month' => Carbon, 'winners' => [[rank, User], …]], …] */
    public static function months(int $take = 12): array
    {
        $rows = DB::table('user_badges')->where('badge', 'like', 'month:%')->orderByDesc('badge')->orderBy('rank')->get();
        $users = User::whereIn('id', $rows->pluck('user_id'))->whereNull('banned_at')->get()->keyBy('id');

        return $rows->groupBy('badge')->take($take)->map(fn ($group, $badge) => [
            'month' => Carbon::parse(substr($badge, 6).'-01'),
            'winners' => $group->filter(fn ($r) => $users->has($r->user_id))->map(fn ($r) => [(int) $r->rank, $users[$r->user_id]])->values()->all(),
        ])->filter(fn ($m) => $m['winners'])->values()->all();
    }

    /** The learner's own monthly awards, newest first: [['month' => Carbon, 'rank' => int], …] */
    public static function of(User $user): array
    {
        return DB::table('user_badges')->where('user_id', $user->id)->where('badge', 'like', 'month:%')->orderByDesc('badge')->get()
            ->map(fn ($r) => ['month' => Carbon::parse(substr($r->badge, 6).'-01'), 'rank' => (int) $r->rank])->all();
    }
}
