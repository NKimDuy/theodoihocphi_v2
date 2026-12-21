<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChiAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->laAdmin(), 403, 'Chỉ quản trị viên được vào trang này.');

        return $next($request);
    }
}
