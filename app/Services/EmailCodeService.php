<?php

namespace App\Services;

use App\Models\EmailCode;
use App\Models\User;
use App\Notifications\ConfirmEmailCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Confirms an email address with a 6-digit code sent to it. Codes are stored hashed and last 15 minutes. */
class EmailCodeService
{
    public const MAX_ATTEMPTS = 5;

    public const MINUTES = 15;

    public function send(User $user, string $ip): void
    {
        $email = $user->email;
        foreach (['mail-code:'.$email => [1, 60], 'mail-code-hour:'.$email => [6, 3600], 'mail-code-ip:'.$ip => [30, 3600]] as $key => [$max, $decay]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['code' => __('app.auth.too_many', ['seconds' => n(RateLimiter::availableIn($key))])]);
            }
            RateLimiter::hit($key, $decay);
        }

        $code = (string) random_int(100000, 999999);
        EmailCode::where('email', $email)->whereNull('used_at')->delete();
        EmailCode::create(['email' => $email, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::MINUTES)]);

        try {
            $user->notify(new ConfirmEmailCode($code));
        } catch (Throwable $e) {
            Log::error('Could not send the confirmation email: '.$e->getMessage());
            RateLimiter::clear('mail-code:'.$email); // let them try again straight away

            throw ValidationException::withMessages(['code' => __('app.auth.mail_failed')]);
        }
    }

    /** Marks the user's email as confirmed when the code is right. */
    public function confirm(User $user, string $code): void
    {
        $row = EmailCode::where('email', $user->email)->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->first();

        if (! $row || $row->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => __('app.auth.expired')]);
        }
        $row->increment('attempts');
        if (! Hash::check($code, $row->code_hash)) {
            throw ValidationException::withMessages(['code' => __('app.auth.wrong_code')]);
        }

        $row->forceFill(['used_at' => now()])->save();
        $user->forceFill(['email_verified_at' => now()])->save();
    }
}
