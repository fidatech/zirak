<?php

namespace App\Services\Telegram;

use App\Jobs\SendTelegramMessage;
use App\Models\AiLevel;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Things the bot tells a learner on its own: enrolled, payment received, certificate, award, level open, story decision.
 * Only people who connected Telegram get them, each in their own language. A failure here never breaks what triggered it.
 */
class TelegramNotifier
{
    private static bool $quiet = false;

    public function __construct(private TelegramClient $telegram) {}

    /** Run something without the "you are enrolled" message (the caller sends its own, better one). */
    public static function quietly(callable $work): mixed
    {
        [$was, self::$quiet] = [self::$quiet, true];
        try {
            return $work();
        } finally {
            self::$quiet = $was;
        }
    }

    public function enrolled(User $user, Course $course): void
    {
        if (self::$quiet) {
            return;
        }
        $this->tell($user, fn () => [__('app.telegram.n_enrolled', ['title' => $course->title]), [
            [['text' => __('app.telegram.b_start'), 'url' => route('courses.continue', $course)]],
            [['text' => __('app.telegram.b_community'), 'url' => route('community.show', $course)]],
        ]]);
    }

    public function paid(Order $order): void
    {
        $this->tell($order->user, function () use ($order) {
            if ($order->isSubscription()) {
                $ends = $order->user->planEndsAt();
                $class = $order->joinCourse;

                return [__('app.telegram.n_paid_plus', ['date' => $ends ? n($ends->translatedFormat('j F Y')) : '']), [
                    [['text' => $class ? __('app.telegram.b_start') : __('app.telegram.b_levels'), 'url' => $class ? route('courses.continue', $class) : route('levels')]],
                ]];
            }

            return [__('app.telegram.n_paid_course', ['title' => (string) $order->course?->title]), $order->course ? [
                [['text' => __('app.telegram.b_start'), 'url' => route('courses.continue', $order->course)]],
            ] : []];
        });
    }

    public function certificate(Certificate $certificate): void
    {
        $this->tell($certificate->user, fn () => [
            __('app.telegram.n_cert', ['title' => (string) $certificate->course?->title, 'code' => $certificate->code]),
            [[['text' => __('app.telegram.b_view_cert'), 'url' => $certificate->verifyUrl()]]],
        ]);
    }

    public function award(User $user, Carbon $month, int $rank): void
    {
        $this->tell($user, fn () => [
            __('app.telegram.n_award', ['month' => n($month->translatedFormat('F Y')), 'place' => __('app.awards.place_'.$rank)]),
            [[['text' => __('app.awards.mail_button'), 'url' => route('certificates.index')]]],
        ]);
    }

    public function levelOpened(User $user, AiLevel $level): void
    {
        $this->tell($user, fn () => [
            __('app.telegram.n_level_open', ['n' => n($level->number)])."\n".$level->text('title'),
            [[['text' => __('app.telegram.b_open_class'), 'url' => $level->continueUrl()]]],
        ]);
    }

    public function story(Testimonial $story): void
    {
        $this->tell($story->user, fn () => $story->status === 'approved'
            ? [__('app.telegram.n_story_ok'), [[['text' => __('app.telegram.b_stories'), 'url' => route('stories')]]]]
            : [__('app.telegram.n_story_no', ['reason' => (string) $story->reject_reason]), []]);
    }

    /** @param  callable(): array{0:string,1:array}  $compose  builds the text and buttons, called in the person's language */
    public function tell(?User $user, callable $compose): void
    {
        if (! $user?->telegram_id || ! $this->telegram->configured()) {
            return;
        }
        $was = App::getLocale();
        try {
            App::setLocale($user->locale ?: config('zirak.default_locale'));
            [$text, $buttons] = $compose();
            SendTelegramMessage::dispatch($user->id, $text, $buttons);
        } catch (Throwable $e) {
            Log::warning('Telegram notice not sent', ['user' => $user->id, 'error' => $e->getMessage()]);
        } finally {
            App::setLocale($was);
        }
    }
}
