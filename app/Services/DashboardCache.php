<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class DashboardCache
{
    private const VERSION_KEY = 'dashboard:data-version';

    private const QUERY_VERSION = 3;

    public static function key(array $filters): string
    {
        return 'dashboard:v'.self::QUERY_VERSION.':'.Cache::get(self::VERSION_KEY, 1).':'.sha1(json_encode($filters));
    }

    public static function forget(): void
    {
        Cache::forever(self::VERSION_KEY, ((int) Cache::get(self::VERSION_KEY, 1)) + 1);
    }
}
