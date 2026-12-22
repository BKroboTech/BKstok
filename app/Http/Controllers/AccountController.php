<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\DeviceTrust;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use OTPHP\TOTP;
use Symfony\Component\Clock\NativeClock;

class AccountController
{
    public static function passwordRules(): array
    {
        return ['required', 'string', 'min:12', function ($attribute, $value, $fail) {
            if (! is_string($value) || strlen($value) > 72) {
                $fail('Parola en fazla 72 bayt olabilir.');
            }
        }];
    }

    private function verifyCode(User $user, Request $request): void
    {
        if (! $user->otp_secret) {
            return;
        }
        $now = time();
        $step = intdiv($now, 30);
        $code = $request->input('code');
        abort_unless(is_string($code) && preg_match('/^[0-9]{6}$/D', $code) && $step > $user->otp_step
            && TOTP::createFromSecret($user->otp_secret, new NativeClock)->verify($code, $now), 401);
        $user->otp_step = $step;
        $user->save();
    }

    private function issueCodes(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = implode('-', str_split(bin2hex(random_bytes(16)), 8));
        }
        $user->recovery_hashes = array_map(fn ($code) => hash('sha256', $code), $codes);

        return $codes;
    }

    private function recover(User $user, Request $request)
    {
        $session = $request->session();
        $code = $request->input('recovery_code');
        abort_unless($user->otp_secret && is_string($code) && strlen($code) === 35, 401);
        $digest = hash('sha256', strtolower($code));
        $hashes = $user->recovery_hashes ?? [];
        $index = array_search($digest, $hashes, true);
        abort_if($index === false, 401);
        if ($request->input('recovery') === 'start') {
            $secret = TOTP::generate(new NativeClock)->getSecret();
            $session->regenerate(true);
            $session->put('replacement', encrypt([$user->id, $user->session_version, $digest, $secret, time() + 600]));

            return response()->json(['secret' => $secret, 'token' => $session->token()], 202)->header('Cache-Control', 'no-store');
        }
        abort_unless($request->input('recovery') === 'confirm' && $session->has('replacement'), 401);
        [$id,$version,$expected,$secret,$until] = decrypt($session->get('replacement'));
        abort_unless($id === $user->id && $version === $user->session_version && hash_equals($expected, $digest) && $until > time(), 401);
        $user->otp_secret = $secret;
        $user->otp_step = 0;
        unset($hashes[$index]);
        $user->recovery_hashes = array_values($hashes);
        $user->session_version++;
        $this->verifyCode($user, $request);
        Password::deleteToken($user);
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return $user;
    }

    public function login(Request $request)
    {
        $fields = $request->validate(['username' => 'required|string|max:64', 'password' => 'required|string|max:255']);
        $request->validate(['trust'=>'sometimes|boolean','device_label'=>'required_if:trust,1|nullable|string|max:64']);
        $at = (int) (microtime(true) * 1000000);
        $user = DB::transaction(function () use ($request, $fields) {
            $user = User::query()->where('username', $fields['username'])->lockForUpdate()->first();
            $request->attributes->set('event_owner', $user?->id);
            $valid = Hash::check($fields['password'], $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
            abort_unless($user?->active && $valid, 401);
            if ($request->has('recovery')) {
                return $this->recover($user, $request);
            }
            $this->verifyCode($user, $request);

            return $user;
        });
        if (! $user instanceof User) {
            return $user;
        }
        $request->session()->invalidate();
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(['signed_at' => $at, 'version' => $user->session_version]);
        DB::table('inventory_members')->where('user_id', $user->id)->where('state', 'active')->where('valid_after', '<=', $at)
            ->update(['last_login' => now()]);

        if ($request->boolean('trust') && !$user->must_change && !$request->has('recovery')) {
            DeviceTrust::register($request, $user, $at, $request->input('device_label'));
        }
        $proof = bin2hex(random_bytes(32));
        $request->session()->put('tab_hash', hash('sha256', $proof));
        if ($request->header('X-BK-Tab') === '1') {
            return response()->json(['proof'=>$proof]);
        }

        return redirect('/');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => self::passwordRules()]);
        $result = DB::transaction(function () use ($data, $request) {
            User::query()->where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, string $password) use ($request) {
                $request->attributes->set('event_owner', $user->id);
                $user->password = $password;
                $user->must_change = false;
                $user->session_version++;
                $user->save();
            });
        });
        abort_unless($result === Password::PASSWORD_RESET, 422);

        return response()->noContent();
    }

    public function status(Request $request)
    {
        $devices = [];
        if (config('session.driver') === 'database') {
            $devices = DB::table('sessions')->where('user_id', $request->user()->id)
                ->where('last_activity', '>=', time() - 60 * config('session.lifetime'))->orderByDesc('last_activity')
                ->get(['id', 'user_agent', 'last_activity'])->map(fn ($row) => [
                    'agent' => substr($row->user_agent ?? '', 0, 160), 'at' => $row->last_activity,
                    'current' => $row->id === $request->session()->getId(),
                    'key' => hash_hmac('sha256', $row->id, config('app.key'))]);
        }

        $events = DB::table('account_events')->where('user_id', $request->user()->id)->latest('id')->limit(50)
            ->get(['action', 'success', 'created_at']);

        return response()->json(['events' => $request->user()->must_change ? [] : $events, 'remaining' => count($request->user()->recovery_hashes ?? []), 'otp' => (bool) $request->user()->otp_secret, 'pin' => $request->session()->has('pin_hash'),
            'mustChange' => (bool) $request->user()->must_change, 'devices' => $devices,
            'trusted' => DB::table('trusted_devices')->where('user_id',$request->user()->id)
                ->where('version',$request->user()->session_version)->orderByDesc('last_used')
                ->get(['id','label','last_used'])->map(fn($d)=>['key'=>(string)$d->id,'label'=>$d->label,
                    'at'=>$d->last_used,'current'=>$d->id===$request->session()->get('device_id')])]);
    }

    public function update(Request $request)
    {
        $action = $request->validate(['action' => 'required|in:password,setup,enable,disable,renew,pin,lock,unlock,terminate,untrust'])['action'];
        $session = $request->session();
        if ($action === 'unlock') {
            $pin = $request->validate(['pin' => 'required|string|digits:6'])['pin'];
            abort_unless($session->get('locked') && Hash::check($pin, $session->get('pin_hash')), 403);
            $session->forget('locked');
            $session->regenerate(true);

            return response()->noContent();
        }
        if ($action === 'lock') {
            abort_unless($session->has('pin_hash'), 403);
            $session->put('locked', true);
            $session->regenerate(true);

            return response()->noContent();
        }

        return DB::transaction(function () use ($action, $request, $session) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->active && $user->session_version === $session->get('version', 0), 401);
            $request->validate(['current_password' => 'required|string|max:255']);
            abort_unless(Hash::check($request->current_password, $user->password), 403);
            if ($action === 'untrust') {
                $key = (int) $request->validate(['key'=>'required|integer|min:1'])['key'];
                abort_unless(DB::table('trusted_devices')->where('user_id',$user->id)->where('id',$key)->delete(),404);
                if ($session->get('device_id') === $key) {
                    DeviceTrust::forget($request);
                    Auth::logout();
                    $session->invalidate();
                    $session->regenerateToken();
                }
                return response()->noContent();
            }
            if ($action === 'terminate') {
                abort_unless(config('session.driver') === 'database', 409);
                $key = $request->validate(['key' => 'required|string|size:64'])['key'];
                $own = DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $session->getId());
                $id = $own->pluck('id')->first(fn ($id) => hash_equals(hash_hmac('sha256', $id, config('app.key')), $key));
                abort_unless($id, 404);
                $own->where('id', $id)->delete();

                return response()->noContent();
            }
            if ($action === 'pin') {
                $pin = $request->validate(['pin' => 'required|string|digits:6'])['pin'];
                $session->put('pin_hash', Hash::make($pin));

                return response()->noContent();
            }
            if ($action === 'setup') {
                abort_if($user->otp_secret, 409);
                $secret = TOTP::generate(new NativeClock)->getSecret();
                $session->put('otp_pending', encrypt([$secret, time() + 600]));

                return response()->json(['secret' => $secret]);
            }
            if ($action === 'enable') {
                abort_if($user->otp_secret || ! $session->has('otp_pending'), 409);
                [$secret,$until] = decrypt($session->get('otp_pending'));
                abort_if($until < time(), 409);
                $user->otp_secret = $secret;
                $this->verifyCode($user, $request);
                $session->forget('otp_pending');
                $codes = $this->issueCodes($user);
            } elseif ($action === 'renew') {
                abort_unless($user->otp_secret, 409);
                $this->verifyCode($user, $request);
                $codes = $this->issueCodes($user);
            } elseif ($action === 'disable') {
                abort_unless($user->otp_secret, 409);
                $this->verifyCode($user, $request);
                $user->recovery_hashes = null;
                $user->otp_secret = null;
                $user->otp_step = 0;
            } else {
                $data = $request->validate(['password' => [...self::passwordRules(), 'different:current_password']]);
                $user->password = $data['password'];
                $user->must_change = false;
                Password::deleteToken($user);
            }
            $user->session_version++;
            $user->save();
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            DeviceTrust::forget($request);
            $session->put('version', $user->session_version);
            $session->regenerate(true);
            if (isset($codes)) {
                return response()->json(['codes' => $codes, 'token' => $session->token()])->header('Cache-Control', 'no-store');
            }

            return response()->noContent();
        });
    }
}
