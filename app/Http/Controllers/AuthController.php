<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\WebdevRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->safe()->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
        }

        $request->session()->regenerate();
        $this->claimQuotes($request->user());

        return redirect()->intended(route('account.dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->safe()->except('terms');
        $data['role'] = 'client';

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();
        $this->claimQuotes($user);

        return redirect()->intended(route('account.dashboard'))
            ->with('success', '¡Bienvenido a HostingStore, '.$user->name.'! Tu cuenta está lista.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Vincula cotizaciones enviadas como visitante con el correo de la cuenta. */
    private function claimQuotes(User $user): void
    {
        WebdevRequest::whereNull('user_id')
            ->where('email', $user->email)
            ->update(['user_id' => $user->id]);
    }
}
