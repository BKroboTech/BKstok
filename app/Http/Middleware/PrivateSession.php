<?php

namespace App\Http\Middleware;

use App\Models\SecurityEvents;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrivateSession
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && (! Auth::user()->active || Auth::user()->session_version !== $request->session()->get('version', 0))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (! $request->routeIs('login')) {
                abort(401);
            }
        }
        \App\Models\DeviceTrust::check($request);
        if (Auth::check() && ! $request->routeIs('login', 'logout', 'tab.open')) {
            if ($request->session()->get('locked')) {
                abort_unless($request->routeIs('account.update') && $request->input('action') === 'unlock', 423);
            } elseif (Auth::user()->must_change) {
                abort_unless($request->routeIs('account.status') || ($request->routeIs('account.update') && $request->input('action') === 'password'), 428);
            }
        }
        $actor = Auth::id();
        $response = $next($request);
        SecurityEvents::record($request, $actor, $response->getStatusCode());
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
