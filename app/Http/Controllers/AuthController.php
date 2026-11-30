<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], ['login' => 'username or email']);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            ActivityLog::record('login-failed', 'Failed sign-in attempt for "'.mb_substr($data['login'], 0, 60).'"', 'Auth', [], $user?->id);

            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'The username/email or password is incorrect.']);
        }

        if (! $user->is_active) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'This account is deactivated. Please contact the administrator.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        ActivityLog::record('login', "{$user->name} signed in", 'Auth');

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            ActivityLog::record('logout', "{$request->user()->name} signed out", 'Auth');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }

    /** First sign-in (or after an administrator reset): choose a new password. */
    public function showChangePassword(Request $request)
    {
        return view('auth.change-password', ['user' => $request->user()]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'password.different' => 'Choose a password that is different from the temporary one.',
        ]);

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        ActivityLog::record('password', "{$user->name} set a new password", $user);

        return redirect()->route('dashboard')->with('success', 'Your new password was saved. Welcome to LabTrack!');
    }
}
