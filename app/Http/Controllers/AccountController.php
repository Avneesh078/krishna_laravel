<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\Catalog;
use App\Services\Marketplace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Customer login, registration and the "My account" page. */
class AccountController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('account');
        }
        // Older links ("/login?tab=register", used in WhatsApp messages) go to the sign up page.
        if ($request->query('tab') === 'register') {
            return redirect()->route('register.show', $request->boolean('dealer') ? ['type' => 'dealer'] : []);
        }

        return view('market.login');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('account');
        }
        $role = old('type', $request->query('type'));

        return view('market.register', ['role' => in_array($role, ['dealer', 'brand'], true) ? $role : 'customer']);
    }

    public function login(Request $request): RedirectResponse
    {
        $login = trim(self::text($request, 'login'));
        $back = fn (string $message) => back()->withInput($request->except('password'))->withErrors(['login' => $message]);

        $field = str_contains($login, '@') ? 'email' : 'phone';
        $value = $field === 'email' ? mb_strtolower($login) : Customer::normalizePhone($login);
        if (! $value) {
            return $back('Enter your 10-digit mobile number or your email address.');
        }

        // At most 5 tries a minute for one account from one address.
        $key = 'customer-login:'.$request->ip().'|'.$value;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $back('Too many tries. Wait a minute and try again.');
        }

        $credentials = [$field => $value, 'password' => self::text($request, 'password')];
        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return $back('That mobile number / email and password do not match.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $customer = Auth::guard('customer')->user();

        return redirect()->intended($customer->isDealer() ? route('dealer.panel') : route('account'));
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => Customer::normalizePhone(self::text($request, 'phone')) ?? $request->input('phone'),
            'email' => is_string($request->input('email')) ? (mb_strtolower(trim($request->input('email'))) ?: null) : $request->input('email'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:customers,phone'],
            'email' => ['nullable', 'email', 'max:150', 'unique:customers,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'is_dealer' => ['nullable', 'boolean'],
            'business_name' => ['nullable', 'required_if:is_dealer,1', 'string', 'max:150'],
        ], [
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'phone.unique' => 'This mobile number already has an account. Log in instead.',
            'email.unique' => 'This email already has an account. Log in instead.',
            'password.min' => 'Use at least 8 characters for your password.',
            'business_name.required_if' => 'Enter your shop or business name.',
        ]);

        $customer = Customer::create([
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_dealer' => (bool) ($data['is_dealer'] ?? false),
            'business_name' => ($data['is_dealer'] ?? false) ? trim((string) $data['business_name']) : null,
        ]);

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();

        // A new dealer goes on to the dealer application (KYC), with what they typed filled in.
        if ($customer->is_dealer && $request->input('type') === 'dealer') {
            return redirect()->route('dealer')->withInput([
                'business_name' => $customer->business_name,
                'owner_name' => $customer->name,
                'mobile' => $customer->phone,
                'email' => (string) $customer->email,
                'gstin' => self::text($request, 'gstin'),
                'city' => self::text($request, 'city') ?: config('site.city'),
                'categories' => array_values(array_filter((array) $request->input('categories'), 'is_string')),
            ]);
        }

        return redirect()->route('account')->with('status', 'Welcome, '.$customer->name.'! Your account is ready.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You are logged out.');
    }

    /** A form value as text; arrays and missing values become "". */
    private static function text(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? $value : '';
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $request->merge(['email' => mb_strtolower(trim(self::text($request, 'email'))) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customer->id)],
        ], ['email.unique' => 'Another account already uses this email.']);
        $customer->update(['name' => trim($data['name']), 'email' => $data['email']]);

        return redirect()->route('account')->with('status', 'Your details are saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'password.min' => 'Use at least 8 characters for your password.',
            'password.confirmed' => 'The two new passwords do not match.',
        ]);
        if (! Hash::check(self::text($request, 'current_password'), $customer->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }
        $customer->update(['password' => self::text($request, 'password')]);
        $request->session()->regenerate();

        return redirect()->route('account')->with('status', 'Your password is changed.');
    }

    public function account(Request $request, Catalog $catalog, Marketplace $market): Response
    {
        $customer = $request->user('customer');

        // Personal details and orders: never let the browser keep a copy (shared computers, Back after logout).
        return response()
            ->view('market.account', [
                'customer' => $customer,
                'orders' => $customer->orders(),
                'products' => $catalog->products()->keyBy('slug'),
                // Followed stores and brands are picked from these in the browser.
                'stores' => $market->stores()->whereNotNull('slug')->values(),
                'brands' => $catalog->products()->pluck('brand')->filter()->diff(['Generic', 'Other brands'])->unique()->values(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
