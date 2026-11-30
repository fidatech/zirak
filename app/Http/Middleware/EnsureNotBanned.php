<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A banned account is signed out on its next request and told why. */
class EnsureNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->banned_at && ! $user->isAdmin()) {
            $reason = $user->ban_reason;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('app.community.banned').($reason ? ' '.$reason : '')]);
        }

        return $next($request);
    }
}
