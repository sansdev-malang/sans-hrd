<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DetectMobileUi
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestedMode = $request->query('ui');
        if (in_array($requestedMode, ['mobile', 'desktop'], true)) {
            $request->attributes->set('sans_ui_mode', $requestedMode);
            cookie()->queue(cookie('sans_ui_mode', $requestedMode, 60 * 24 * 30, '/', null, false, false));
        }

        return $next($request);
    }
}
