<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Get system setting value by key.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function setting(?string $key = null, $default = null)
    {
        if (is_null($key)) {
            return new Setting();
        }

        return Setting::get($key, $default);
    }
}

if (! function_exists('native_ui_device')) {
    /**
     * Detect the device UI type strictly from the current HTTP User-Agent.
     */
    function native_ui_device(?\Illuminate\Http\Request $request = null): string
    {
        $request ??= request();
        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return 'desktop';
        }

        return preg_match('/Mobile|iPhone|iPod|BlackBerry|IEMobile|Opera Mini|webOS/i', $ua)
            ? 'mobile'
            : 'desktop';
    }
}

if (! function_exists('set_ui_mode_cookie')) {
    /**
     * Persist manual UI override for the current browser session only,
     * tagged with the originating User-Agent device class so switching
     * back to native mode or changing devices resets automatically.
     */
    function set_ui_mode_cookie(string $targetMode, ?\Illuminate\Http\Request $request = null): void
    {
        if (! in_array($targetMode, ['mobile', 'desktop'], true)) {
            return;
        }

        $nativeDevice = native_ui_device($request);
        if ($targetMode === $nativeDevice) {
            cookie()->queue(cookie()->forget('sans_ui_mode', '/'));
            return;
        }

        cookie()->queue(cookie('sans_ui_mode', "{$targetMode}|{$nativeDevice}", 0, '/', null, false, false));
    }
}

if (! function_exists('is_mobile_ui')) {
    /**
     * Determine whether the current request should render the dedicated mobile UI.
     */
    function is_mobile_ui(): bool
    {
        $request = request();

        $forced = $request->attributes->get('sans_ui_mode') ?: $request->query('ui');
        if (in_array($forced, ['mobile', 'desktop'], true)) {
            return $forced === 'mobile';
        }

        $nativeDevice = native_ui_device($request);
        $cookieMode = (string) $request->cookie('sans_ui_mode', '');
        if ($cookieMode !== '' && str_contains($cookieMode, '|')) {
            [$target, $originDevice] = explode('|', $cookieMode, 2);
            if ($originDevice === $nativeDevice && in_array($target, ['mobile', 'desktop'], true)) {
                return $target === 'mobile';
            }
        }

        return $nativeDevice === 'mobile';
    }
}

if (! function_exists('mobile_view')) {
    /**
     * Render dedicated mobile view when on mobile UI, preserving desktop views untouched.
     */
    function mobile_view(string $view, array $data = [])
    {
        if (is_mobile_ui()) {
            $mobileView = 'mobile.' . $view;
            if (view()->exists($mobileView)) {
                return view($mobileView, $data);
            }
        }

        return view($view, $data);
    }
}
