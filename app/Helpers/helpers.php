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

        $cookieMode = $request->cookie('sans_ui_mode');
        if (in_array($cookieMode, ['mobile', 'desktop'], true)) {
            return $cookieMode === 'mobile';
        }

        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match('/Mobile|iPhone|iPod|BlackBerry|IEMobile|Opera Mini|webOS/i', $ua);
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
