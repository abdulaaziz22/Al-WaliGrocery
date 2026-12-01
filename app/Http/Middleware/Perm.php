<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

// Perm::with('void', 'sales') يشترط الصلاحيتين معاً. و Perm::with('admin') للمدير فقط.
class Perm
{
    public static function with(string ...$perms): string { return static::class.':'.implode(',', $perms); }

    public function handle(Request $request, Closure $next, string ...$perms)
    {
        $u = $request->user();
        abort_unless($u && $u->hasPerm(...$perms), 403, 'ليست لديك صلاحية لهذا الإجراء.');
        return $next($request);
    }
}
