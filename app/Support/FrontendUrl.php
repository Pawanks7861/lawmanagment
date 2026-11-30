<?php

namespace App\Support;

final class FrontendUrl
{
    public static function base(): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url')), '/');
    }

    public static function apiBase(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    /** True when the developed Next UI is hosted separately from Laravel. */
    public static function isExternal(): bool
    {
        $frontend = self::base();
        $api = self::apiBase();

        return $frontend !== '' && $api !== '' && $frontend !== $api;
    }

    public static function login(): string
    {
        return self::base().'/login';
    }

    public static function dashboard(): string
    {
        return self::base().'/dashboard';
    }
}
