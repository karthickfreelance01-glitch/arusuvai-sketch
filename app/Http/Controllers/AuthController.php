<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Email + password login and registration for customers and admin. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('Wrong email or password.')])->onlyInput('email');
        }

        $request->session()->regenerate();
        $this->applyLanguage($request);

        return $this->home($request);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'               => 'required|string|max:120',
            'email'              => 'required|email|max:190|unique:users,email',
            'phone'              => 'nullable|string|max:20',
            'preferred_language' => 'nullable|in:' . implode(',', array_keys(config('arusuvai.languages'))),
            'password'           => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name'               => $data['name'],
            'email'              => strtolower($data['email']),
            'phone'              => $data['phone'] ?? null,
            'preferred_language' => $data['preferred_language'] ?? app()->getLocale(),
            'password'           => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->applyLanguage($request);

        return $this->home($request)->with('status', __('Welcome to Arusuvai!'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Back to the page they wanted, but never an admin page for a customer. */
    private function home(Request $request)
    {
        $user = Auth::user();
        $intended = $request->session()->pull('url.intended');
        if ($intended && ($user->is_admin || ! str_contains(parse_url($intended, PHP_URL_PATH) ?? '', '/admin'))) {
            return redirect()->to($intended);
        }

        return redirect()->route($user->is_admin ? 'admin.home' : 'account.home');
    }

    private function applyLanguage(Request $request): void
    {
        $lang = Auth::user()->preferred_language;
        if ($lang && array_key_exists($lang, config('arusuvai.languages'))) {
            $request->session()->put('locale', $lang);
        }
    }
}
