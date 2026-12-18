<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordChnageController extends Controller
{
    public function showChangePasswordForm()
    {
        $email = session('user_email_for_password_change');
        if (!$email) {
            return redirect('login')->withErrors(['error' => 'Unauthorized access.']);
        }

        return view('auth.passwords.change', compact('email'));
    }





    public function changePassword(Request $request)
    {
        $request->validate([
            'password' => PasswordPolicy::rules(),
            'password_confirmation' => 'required',
        ], array_merge(PasswordPolicy::messages('password'), [
            'password_confirmation.required' => 'Please confirm your password.',
        ]));

        $email = session('user_email_for_password_change');
        if (!$email) {
            return redirect('login')->withErrors(['error' => 'Unauthorized access.']);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return redirect('login')->withErrors(['error' => 'User not found.']);
        }

        if (PasswordPolicy::isReused($user, $request->password)) {
            return back()->withErrors(['password' => 'You cannot reuse any of your last ' . PasswordPolicy::settings()['history_count'] . ' passwords.']);
        }

        // Update the password
        $user->password = Hash::make($request->password);
        $user->password_changed_at = now();
        $user->lockout_time = null;
        $user->failed_logins = 0;
        $user->save();

        PasswordPolicy::recordHistory($user);

        session()->forget('user_email_for_password_change');

        return redirect()->route('login')->with('success', 'Password changed successfully.');
    }
}
