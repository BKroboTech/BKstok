<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class RequestLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $code = $request->header('X-BK-Language') ?? $request->query('lang');
        app()->setLocale(in_array($code, ['en', 'de'], true) ? $code : 'tr');

        return $next($request);
    }
}
