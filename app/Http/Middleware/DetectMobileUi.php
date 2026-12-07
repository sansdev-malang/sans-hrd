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
            set_ui_mode_cookie($requestedMode, $request);
        } else {
            // Auto-expire legacy persistent cookies or overrides created under a different device User-Agent
            $cookieMode = (string) $request->cookie('sans_ui_mode', '');
            if ($cookieMode !== '') {
                $nativeDevice = native_ui_device($request);
                $valid = false;
                if (str_contains($cookieMode, '|')) {
                    [$target, $originDevice] = explode('|', $cookieMode, 2);
                    $valid = $originDevice === $nativeDevice && in_array($target, ['mobile', 'desktop'], true);
                }
                if (! $valid) {
                    cookie()->queue(cookie()->forget('sans_ui_mode', '/'));
                }
            }
        }

        $response = $next($request);

        // Keep download toast in sync for every download/export endpoint
        if ($request->filled('download_token') && $response->isSuccessful()) {
            $token = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->query('download_token'));
            if ($token !== '') {
                $response->headers->setCookie(cookie('download_token', $token, 1, '/', null, false, false));
            }
        }

        return $response;
    }
}
