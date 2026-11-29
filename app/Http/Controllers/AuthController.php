<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\EmailCodeService;
use App\Support\Digits;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign-up and login by email and password for everyone (students and teachers; admins use /admin/login).
 * A 6-digit code sent to the address confirms it before the account can be used.
 */
class AuthController extends Controller
{
    public function __construct(private EmailCodeService $codes) {}

    public function showLogin(Request $request): View
    {
        return $this->authPage($request, 'login');
    }

    public function showRegister(Request $request): View
    {
        return $this->authPage($request, 'register');
    }

    /** One page, two tabs. "?as=teacher" sends the person to the teacher application (or /teach) afterwards. */
    private function authPage(Request $request, string $mode): View
    {
        $as = $request->query('as') === 'teacher' ? 'teacher' : 'student';
        if ($as === 'teacher') {
            $request->session()->put('url.intended', route('teach.apply'));
        } elseif (is_string($next = $request->query('next')) && preg_match('#^/(?![/\\\\])[\w\-./?=&%]*$#', $next)) {
            $request->session()->put('url.intended', url($next));
        }

        return view('auth.login', ['mode' => $mode, 'as' => old('as', $as)]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', PasswordRule::min(8), 'max:200'],
            'as' => ['nullable', 'in:student,teacher'],
        ], ['email.unique' => __('app.auth.email_taken')]);

        $user = new User;
        $user->forceFill([
            'name' => trim(strip_tags($data['name'])),
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the model
            'role' => UserRole::Student,
            'locale' => app()->getLocale(),
        ])->save();

        if (($data['as'] ?? null) === 'teacher') {
            $request->session()->put('url.intended', route('teach.apply'));
        }
        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $this->sendCodeQuietly($user, $request);

        return redirect()->route('email.confirm');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
            'as' => ['nullable', 'in:student,teacher'],
        ]);
        $email = Str::lower(trim($data['email']));
        $key = 'login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['email' => __('app.auth.too_many', ['seconds' => n(RateLimiter::availableIn($key))])]);
        }
        if (! Auth::attempt(['email' => $email, 'password' => $data['password']], remember: true)) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages(['email' => __('app.auth.wrong_login')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        if (($data['as'] ?? null) === 'teacher') {
            $request->session()->put('url.intended', route('teach.apply'));
        }

        $user = $request->user();
        if (! $user->hasConfirmedEmail()) {
            $this->sendCodeQuietly($user, $request);

            return redirect()->route('email.confirm');
        }

        return redirect()->intended($request->user()->homeUrl());
    }

    // ---------- Email confirmation ----------

    public function showConfirm(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (blank($user->email)) {
            return redirect()->route('email.add');
        }

        return $user->hasConfirmedEmail() ? redirect()->intended($user->homeUrl()) : view('auth.confirm', ['email' => $user->email]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $request->user();
        if (! $user->hasConfirmedEmail()) {
            abort_if(blank($user->email), 403);
            $this->codes->confirm($user, preg_replace('/\D/', '', Digits::toLatin($request->input('code'))));
        }

        return redirect()->intended($request->user()->homeUrl())->with('status', __('app.auth.confirmed'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasConfirmedEmail() || blank($user->email)) {
            return redirect()->to($request->user()->homeUrl());
        }
        $this->codes->send($user, (string) $request->ip());

        return back()->with('status', __('app.auth.code_sent'));
    }

    /** For accounts without an email (made with Telegram, or before email login) and for fixing a mistyped address. */
    public function showAddEmail(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return $user->hasConfirmedEmail() ? redirect()->to($user->homeUrl()) : view('auth.add-email', ['user' => $user]);
    }

    public function addEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasConfirmedEmail(), 403);
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => [blank($user->password) ? 'required' : 'nullable', 'string', PasswordRule::min(8), 'max:200'],
        ], ['email.unique' => __('app.auth.email_taken')]);

        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null] + (filled($data['password'] ?? null) ? ['password' => $data['password']] : []))->save();
        $this->codes->send($user, (string) $request->ip());

        return redirect()->route('email.confirm');
    }

    // ---------- Forgotten password ----------

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:190']]);
        try {
            Password::sendResetLink(['email' => Str::lower(trim($data['email']))]);
        } catch (\Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['email' => __('app.auth.mail_failed')]);
        }

        // The same answer whether or not the address has an account.
        return back()->with('status', __('app.auth.reset_sent'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', PasswordRule::min(8), 'max:200', 'confirmed'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::reset($data, function (User $user, string $password) {
            // Opening the link proves the address is theirs.
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('app.auth.reset_invalid')]);
        }

        return redirect()->route('login')->with('status', __('app.auth.reset_done'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Lessons saved on the phone are removed by the page script before this request (resources/js/app.js).
        // No Clear-Site-Data header: browsers hold the page back for many seconds while they wipe the whole cache.
        return redirect()->route('home');
    }

    /** Send the code; if sending fails the confirm page still opens and shows the reason with a "send again" button. */
    private function sendCodeQuietly(User $user, Request $request): void
    {
        try {
            $this->codes->send($user, (string) $request->ip());
        } catch (ValidationException $e) {
            $request->session()->flash('mail_error', collect($e->errors())->flatten()->first());
        }
    }
}
