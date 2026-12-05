<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Permission
{
    public function handle(Request $request, Closure $next, string ...$perms)
    {
        $u = $request->user();
        if (! $u || ! $u->is_active) {
            auth()->logout();

            return redirect()->route('login');
        }
        foreach ($perms as $p) {
            if ($u->canDo($p)) {
                return $next($request);
            }
        }
        abort(403, 'Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}
