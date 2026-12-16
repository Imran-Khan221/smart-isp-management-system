<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'login' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('login');
        }

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::with('role')->where($loginField, $credentials['login'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'login' => 'Invalid username/email or password.',
            ])->onlyInput('login');
        }

        if ($user->status !== 'active') {
            return back()->withErrors([
                'login' => 'Your account is currently '.$user->status.'. Contact your administrator.',
            ])->onlyInput('login');
        }

        if ($user->isPopUser() && $user->activePop()?->is_locked) {
            return back()->withErrors([
                'login' => 'Your POP account is locked. Contact your administrator.',
            ])->onlyInput('login');
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);
        ActivityLogger::log('auth.login', "User {$user->username} ({$user->role?->display_name}) logged in", $user, [], $user);

        return $this->redirectAfterLogin($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            ActivityLogger::log('auth.logout', "User {$user->username} logged out", $user, [], $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out securely.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            ActivityLogger::log('auth.password_reset_requested', "Password reset requested for {$user->email}", $user, [], $user);

            // In local/log mail mode, store reset link in session flash for verification/demo without fabricating external email delivery
            if (app()->environment('local') && config('mail.default') === 'log') {
                return back()->with('status', 'Password reset token generated in local log mode.')
                    ->with('demo_reset_url', route('password.reset', ['token' => $token, 'email' => $user->email]));
            }
        }

        return back()->with('status', 'If that email exists in our records, a password reset link has been issued.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (! $record || ! Hash::check($request->token, $record->token) || now()->subMinutes(60)->isAfter($record->created_at)) {
            return back()->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $user->update(['password' => Hash::make($request->password)]);
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        ActivityLogger::log('auth.password_reset', "Password reset completed for {$user->email}", $user, [], $user);

        return redirect()->route('login')->with('success', 'Your password has been reset. You can now sign in.');
    }

    public function profile(): View
    {
        $user = Auth::user()->load(['role', 'employee.pop', 'client.package']);

        return view('profile.edit', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        $user->update($data);
        ActivityLogger::log('profile.updated', "Updated profile for {$user->username}", $user);

        return back()->with('success', 'Profile information updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = Auth::user();
        $user->update(['password' => Hash::make($request->password)]);
        ActivityLogger::log('profile.password_changed', "Changed password for {$user->username}", $user);

        return back()->with('success', 'Password changed successfully.');
    }

    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        if ($user->isCustomer()) {
            return redirect()->intended(route('portal.dashboard'));
        }

        $redirectUrl = trim((string) ($user->role?->redirect_url ?? ''));
        if ($redirectUrl !== '' && (str_starts_with($redirectUrl, '/') || str_starts_with($redirectUrl, url('/')))) {
            return redirect()->intended($redirectUrl);
        }

        $landingMap = [
            'dashboard.view' => route('dashboard'),
            'clients.view' => route('clients.index'),
            'requests.manage' => route('requests.index'),
            'invoices.view' => route('billing.index'),
            'packages.view' => route('packages.index'),
            'mikrotik.view' => route('mikrotik.index'),
            'pops.manage' => route('pops.index'),
            'employees.manage' => route('employees.index'),
            'tasks.view' => route('employees.tasks'),
            'tickets.view' => route('support.index'),
            'reports.view' => route('reports.index'),
            'roles.manage' => route('system.appUsers'),
            'settings.manage' => route('system.settings'),
            'logs.view' => route('system.logs'),
        ];

        $fallbackUrl = route('profile.edit');
        foreach ($landingMap as $perm => $url) {
            if ($user->hasPermission($perm)) {
                $fallbackUrl = $url;
                break;
            }
        }

        // Prevent redirecting a user without dashboard access to a stale /dashboard intended URL
        $intended = (string) session('url.intended', '');
        if ($intended !== '' && str_contains($intended, '/dashboard') && ! $user->hasPermission('dashboard.view')) {
            session()->forget('url.intended');
        }

        return redirect()->intended($fallbackUrl);
    }
}
