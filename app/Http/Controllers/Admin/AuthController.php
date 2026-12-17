<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Admin sign-in. Team members use their mobile number or email and their own password.
 * The owner can also leave the first box empty and use the shop password (ADMIN_PASSWORD in .env).
 */
class AuthController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($member = TeamMember::current($request)) {
            return redirect($member->homeUrl());
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $login = trim(request_text('login', ''));
        $password = request_text('password', '');
        $fail = fn (string $message) => back()->withInput($request->only('login'))->withErrors(['password' => $message]);

        // At most 10 tries a minute from one address.
        $key = 'admin-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return $fail('Too many tries. Wait a minute and try again.');
        }

        if ($login === '') {
            $expected = (string) config('site.admin_password');
            if ($expected === '') {
                return $fail('Enter your mobile number or email. (The shop password is not set up: add ADMIN_PASSWORD to the .env file.)');
            }
            $ok = hash_equals(hash('sha256', $expected), hash('sha256', $password));
            $member = $ok ? TeamMember::shopOwner() : null;
        } else {
            $member = str_contains($login, '@')
                ? TeamMember::where('email', mb_strtolower($login))->first()
                : TeamMember::where('phone', Customer::normalizePhone($login) ?? '-')->first();
            $ok = $member && Hash::check($password, $member->password);
            if ($ok && ! $member->active) {
                return $fail('Your admin access is switched off. Ask the owner if this is a mistake.');
            }
        }

        if (! $ok) {
            RateLimiter::hit($key, 60);
            usleep(800_000); // Slows down password guessing.

            return $fail($login === '' ? 'Wrong shop password.' : 'That mobile number / email and password do not match.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        if ($member->exists) {
            $request->session()->forget('admin');
            $request->session()->put('admin_member', $member->id);
            $member->forceFill(['last_login_at' => now()])->save();
        } else {
            $request->session()->forget('admin_member');
            $request->session()->put('admin', true);
        }
        $request->attributes->remove('teamMember');

        return redirect($member->homeUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /** Shown to a team member who has not been given any section yet. */
    public function welcome(Request $request): View
    {
        return view('admin.welcome', ['member' => TeamMember::current($request)]);
    }
}
