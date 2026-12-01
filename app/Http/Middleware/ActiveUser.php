<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// المستخدم المعطَّل يُخرَج فوراً حتى لو كانت جلسته مفتوحة
class ActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && ! $u->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['username' => 'هذا الحساب معطّل.']);
        }
        return $next($request);
    }
}
