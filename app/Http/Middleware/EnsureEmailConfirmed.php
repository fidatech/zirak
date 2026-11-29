<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Signed-in people must have a confirmed email before using their account (students, teachers, everyone). */
class EnsureEmailConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $free = $request->routeIs('email.*', 'logout', 'sitemap', 'webhooks.*') || $request->is('robots.txt', 'llms.txt', 'livewire/*');
        // Admins are created by the owner (command or admin panel) and sign in at /admin/login.
        if ($user && ! $free && ! $user->isAdmin() && ! $user->hasConfirmedEmail()) {
            if ($request->expectsJson()) {
                abort(403, __('app.auth.confirm_first'));
            }
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route(blank($user->email) ? 'email.add' : 'email.confirm');
        }

        return $next($request);
    }
}
