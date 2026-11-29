<?php

namespace App\Http\Controllers;

use App\Services\EmailCodeService;
use App\Support\Provinces;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, EmailCodeService $codes): RedirectResponse
    {
        if ($request->has('email')) {
            $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:60'],
            'locale' => ['required', Rule::in(array_keys(config('zirak.locales')))],
            'gender' => ['nullable', Rule::in(['female', 'male'])],
            'province' => ['nullable', Rule::in(array_keys(Provinces::LIST))],
            'email' => ['sometimes', 'required', 'string', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($request->user()->id)],
        ], ['email.unique' => __('app.auth.email_taken')]);

        $user = $request->user();
        $email = $data['email'] ?? $user->email;
        unset($data['email']);
        $data['data_saver'] = $request->boolean('data_saver');
        $user->update($data);
        $request->session()->put('locale', $data['locale']);

        // A new address must be confirmed again before the account can be used.
        if ($email !== $user->email) {
            $user->forceFill(['email' => $email, 'email_verified_at' => null])->save();
            try {
                $codes->send($user, (string) $request->ip());
            } catch (ValidationException $e) {
                $request->session()->flash('mail_error', collect($e->errors())->flatten()->first());
            }

            return redirect()->route('email.confirm');
        }

        return back()->with('status', __('app.profile.saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => [filled($user->password) ? 'required' : 'nullable', 'string', 'max:200'],
            'password' => ['required', 'string', PasswordRule::min(8), 'max:200', 'confirmed'],
        ]);
        if (filled($user->password) && ! Hash::check((string) $data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('app.profile.password_wrong')]);
        }
        $user->forceFill(['password' => $data['password']])->save();

        return back()->with('status', __('app.profile.password_saved'));
    }
}
