<?php

namespace App\Http\Controllers\Auth;




use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    //protected $redirectTo = RouteServiceProvider::HOME;

    // public function redirectTo() {
    //     $usertype = Auth::user()->usertype; 
    //     switch ($usertype) {
    //       case 'internal':
    //         return '/internal_dashboard';
    //         break;
    //       case 'external':
    //         return '/external_dashboard';
    //         break; 

    //       default:
    //         return '/home'; 
    //       break;
    //     }
    //   }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        Auth::logout();

        $this->middleware('guest')->except('logout');
    }

    /**
     * Redirect to login screen when logged out due to inactivity.
     */
    protected function loggedOut(Request $request)
    {
        if ($request->boolean('inactive')) {
            return redirect()->route('login')
                ->with('warning', 'You have been logged out due to 5 minutes of inactivity.');
        }

        return redirect('/');
    }
}
