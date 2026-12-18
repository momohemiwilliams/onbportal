<?php

namespace App\Http\Controllers\External;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\PasswordPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct() {
        $this->middleware('auth');
      }


    public function index()
    {
        return view('external.profile');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $user = Auth::user();
        $user->name = trim($validated['name']);
        $user->phone = trim($validated['phone']);
        $user->save();

        return redirect()->back()->with('success', 'Personal information updated successfully.');
    }

    public function profilepasssword()
    {
        return view('external.profile_password');
    }

    public function userpasswordupdate(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
            'new_password' => PasswordPolicy::rules(),
        ], PasswordPolicy::messages('new_password'));

        $user = Auth::user();

        if (!Hash::check($request->password, $user->password)) {
            return redirect()->back()->with('error', 'Your current password does not match.');
        }

        if (PasswordPolicy::isReused($user, $request->new_password)) {
            return redirect()->back()->with('error', 'You cannot reuse any of your last ' . PasswordPolicy::settings()['history_count'] . ' passwords.');
        }

        $user->password = Hash::make($request->new_password);
        $user->password_changed_at = now();
        $user->save();

        PasswordPolicy::recordHistory($user);

        return redirect()->back()->with('success', 'Password updated successfully.');
    }
}
