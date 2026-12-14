<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\User;
use App\Support\Logging\BusinessLog;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $phone = PhoneNumber::normalizePhoneNumber($data['phone']);
        $phoneIpKey = 'login:phone-ip:'.hash('sha256', $phone.'|'.$request->ip());
        $phoneKey = 'login:phone:'.hash('sha256', $phone);
        $lockKey = 'login:lock:'.hash('sha256', $phone);

        if (Cache::has($lockKey)) {
            $user = User::query()->where('phone', $phone)->first();
            BusinessLog::warning('auth.login_locked', 'Login locked', ['reason' => 'phone_rate_limit', 'phone' => $phone]);

            return back()->withErrors([
                'password' => 'Too many login attempts. Try again later. / උත්සාහයන් වැඩිය. පසුව නැවත උත්සාහ කරන්න.',
            ])->onlyInput('phone');
        }

        if (Cache::get($phoneIpKey, 0) >= 5) {
            $user = User::query()->where('phone', $phone)->first();
            BusinessLog::warning('auth.login_locked', 'Login locked', ['reason' => 'phone_ip_rate_limit', 'phone' => $phone]);

            return back()->withErrors([
                'password' => 'Too many login attempts. Try again later. / උත්සාහයන් වැඩිය. පසුව නැවත උත්සාහ කරන්න.',
            ])->onlyInput('phone');
        }

        if (Auth::attempt(['phone' => $phone, 'password' => $data['password'], 'is_active' => 1], true)) {
            $request->session()->regenerate();
            Cache::forget($phoneIpKey);
            Cache::forget($phoneKey);

            /** @var User $user */
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['phone' => __('Invalid phone or PIN.')]);
            }

            $user->forceFill(['last_login_at' => now()])->save();

            if (Hash::needsRehash($user->password)) {
                $user->forceFill([
                    'password' => Hash::make($data['password']),
                ])->save();
            }
            BusinessLog::info('auth.login_succeeded', 'Login succeeded', ['phone' => $phone, 'role' => $user->role]);

            return redirect()->intended($user->isOwner() ? '/owner/dashboard' : '/worker/dashboard');
        }

        $user = User::query()->where('phone', $phone)->first();
        $reason = $user && ! $user->is_active ? 'inactive_user' : 'invalid_credentials';
        BusinessLog::warning('auth.login_failed', 'Login failed', ['reason' => $reason, 'phone' => $phone, 'user_id' => $user?->id]);

        Cache::add($phoneIpKey, 0, now()->addMinutes(5));
        $phoneIpFailures = Cache::increment($phoneIpKey);

        Cache::add($phoneKey, 0, now()->addHour());
        $phoneFailures = Cache::increment($phoneKey);

        if ($phoneIpFailures >= 5 || $phoneFailures >= 10) {
            Cache::put($lockKey, true, now()->addMinutes(30));
            BusinessLog::warning('auth.login_locked', 'Login locked', ['reason' => $phoneFailures >= 10 ? 'phone_rate_limit' : 'phone_ip_rate_limit', 'phone' => $phone, 'user_id' => $user?->id]);
        }

        return back()->withErrors([
            'password' => 'Invalid phone or PIN / password. / වලංගු නොවන දුරකථන අංකයක් හෝ PIN / මුරපදය.',
        ])->onlyInput('phone');
    }

    private static function maskPhone(string $phone): string
    {
        if (strlen($phone) < 7) {
            return '***';
        }

        return substr($phone, 0, 3).'***'.substr($phone, -4);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
