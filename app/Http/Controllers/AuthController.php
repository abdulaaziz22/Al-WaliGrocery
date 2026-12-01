<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, RateLimiter};
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function hasAdmin(): bool { return User::where('is_admin', true)->exists(); }

    public function showLogin()
    {
        if (! $this->hasAdmin()) return redirect()->route('setup');
        if (Auth::check()) return redirect()->route('dashboard');
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['username' => 'required|string', 'password' => 'required|string']);
        $key = Str::lower($d['username']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5))
            return back()->withErrors(['username' => 'محاولات كثيرة. حاول بعد '.RateLimiter::availableIn($key).' ثانية.']);

        if (Auth::attempt(['username' => $d['username'], 'password' => $d['password'], 'active' => 1], $r->boolean('remember'))) {
            RateLimiter::clear($key);
            $r->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }
        RateLimiter::hit($key, 60);
        return back()->withInput($r->only('username'))->withErrors(['username' => 'اسم المستخدم أو كلمة المرور غير صحيحة.']);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    // إنشاء أول مدير: يعمل فقط ما دام لا يوجد أي مدير
    public function showSetup()
    {
        abort_if($this->hasAdmin(), 404);
        return view('auth.setup');
    }

    public function setup(Request $r)
    {
        abort_if($this->hasAdmin(), 404);
        $d = $r->validate([
            'name' => 'required|string|max:100', 'username' => 'required|string|max:50|alpha_dash|unique:users,username',
            'password' => 'required|string|min:6|confirmed',
        ]);
        $u = User::create(['name' => $d['name'], 'username' => $d['username'], 'email' => $d['username'].'@local.invalid',
                           'password' => $d['password'], 'is_admin' => true, 'active' => true, 'permissions' => []]);
        Auth::login($u);
        $r->session()->regenerate();
        return redirect()->route('dashboard')->with('ok', 'تم إنشاء حساب المدير');
    }
}
