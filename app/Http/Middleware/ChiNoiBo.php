<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chỉ kế toán và admin. */
class ChiNoiBo
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->laNoiBo(), 403, 'Chức năng này dành cho kế toán trường.');

        return $next($request);
    }
}
