<?php

namespace App\Models;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

final class DeviceTrust
{
    private static function cookieName(): string
    {
        return app()->environment('local', 'testing') ? 'bk_device' : '__Host-bk_device';
    }

    private static function remember(string $secret, int $minutes = 525600): void
    {
        // Browser persistence is renewed on use. There is no server-side expiry.
        Cookie::queue(cookie(self::cookieName(), $secret, $minutes, '/', null,
            ! app()->environment('local', 'testing') || request()->isSecure(), true, false, 'strict'));
    }

    public static function register(Request $request, User $user, int $at, string $label): void
    {
        $secret = bin2hex(random_bytes(32));
        $id = DB::transaction(function () use ($secret, $user, $at, $label) {
            $id = DB::table('trusted_devices')->insertGetId([
                'user_id' => $user->id, 'digest' => hash('sha256', $secret),
                'version' => $user->session_version, 'signed_at' => $at,
                'label' => $label, 'last_used' => now(),
            ]);
            $members = DB::table('inventory_members')->where('user_id', $user->id)
                ->where('state', 'active')->where('valid_after', '<=', $at)->get();
            foreach ($members as $member) {
                DB::table('device_grants')->insert(['device_id' => $id, 'user_id' => $user->id,
                    'workspace_id' => $member->workspace_id, 'inventory_id' => $member->inventory_id]);
            }
            DB::table('account_events')->insert(['action' => 'trust', 'success' => true, 'user_id' => $user->id]);

            return $id;
        });
        $request->session()->put('device_id', $id);
        self::remember($secret);
    }

    public static function forget(Request $request): void
    {
        if ($id = $request->session()->pull('device_id')) {
            DB::table('trusted_devices')->where('id', $id)->where('user_id', Auth::id())->delete();
        }
        self::remember('', -1);
    }

    public static function check(Request $request): void
    {
        $session = $request->session();
        $opening = $request->routeIs('login') && $request->isMethod('get');
        $id = $session->get('device_id');
        $secret = $request->cookie(self::cookieName());
        if ($id || ($opening && ! Auth::check() && $secret)) {
            $device = is_string($secret) ? DB::table('trusted_devices')
                ->where('digest', hash('sha256', $secret))->first() : null;
            $user = $device ? User::query()->find($device->user_id) : null;
            if (! $user?->active || $user->must_change || $user->session_version !== (int) $device->version
                || ($id && ($id !== (int) $device->id || Auth::id() !== $user->id))) {
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();
                self::remember('', -1);
                abort_unless($opening, 401);

                return;
            }
            if (! $id) {
                $session->invalidate();
                Auth::login($user);
                $session->regenerate();
                $session->put(['device_id' => (int) $device->id, 'signed_at' => (int) $device->signed_at,
                    'version' => $user->session_version]);
                DB::table('account_events')->insert(['action' => 'trusted_login', 'success' => true, 'user_id' => $user->id]);
            }
            if ($opening) {
                DB::table('trusted_devices')->where('id', $device->id)->update(['last_used' => now()]);
                self::remember($secret);
            }
        }
        if (! $opening && Auth::check() && ! $session->has('device_id') && $request->isMethod('get')
            && $request->header('Sec-Fetch-Dest') === 'document' && $request->is('api/*')) {
            abort(401);
        }
        if ($opening && Auth::check() && ! $session->has('device_id')) {
            $session->put('awaiting_tab', true);
        }
        if ($session->has('awaiting_tab') && ! $request->routeIs('login', 'tab.open', 'logout')) {
            abort(401);
        }
    }

    public static function open(Request $request)
    {
        $s = $request->session();
        abort_unless($s->has('awaiting_tab'), 409);
        $proof = $request->input('proof');
        if (! is_string($proof) || ! $s->has('tab_hash') || ! hash_equals($s->get('tab_hash'), hash('sha256', $proof))) {
            Auth::logout();
            $s->invalidate();
            $s->regenerateToken();

            return response()->json(['token' => $s->token()]);
        }
        $s->forget('awaiting_tab');

        return response()->json(['user' => Auth::user()->username, 'locked' => (bool) $s->get('locked'),
            'change' => Auth::user()->must_change, 'token' => $s->token()]);
    }
}
