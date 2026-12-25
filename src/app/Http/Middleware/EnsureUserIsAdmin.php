<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsAdmin
{
    /**
     * 管理者以外のアクセスを拒否する（authミドルウェアの後に使用する）
     */
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && $request->user()->isAdmin(), 403);

        return $next($request);
    }
}
