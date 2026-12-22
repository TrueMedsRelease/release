<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class TrueServService
{
    public const PRIMARY_HOST = 'true-serv.net';

    private const HOSTS = ['true-serv.net', 'tm-serv.net'];

    private const KEY = 'true_serv_host';
    private const CONNECT_TIMEOUT = 2;

    public static function available(): bool
    {
        return self::resolve() !== '';
    }

    public static function host(): string
    {
        return self::resolve() ?: self::PRIMARY_HOST;
    }

    public static function url(string $url): string
    {
        $host = self::host();

        if ($host === self::PRIMARY_HOST) {
            return $url;
        }

        return preg_replace(
            '~^(https?://)' . preg_quote(self::PRIMARY_HOST, '~') . '(?=[/:?#]|$)~i',
            '${1}' . $host,
            $url
        );
    }

    public static function refresh(): bool
    {
        $host = self::detect();
        Cache::put(self::KEY, $host, now()->addMinutes($host !== '' ? 10 : 2));

        return $host !== '';
    }

    private static function resolve(): string
    {
        $host = Cache::get(self::KEY);

        if (!is_string($host)) {
            $host = self::detect();
            Cache::put(self::KEY, $host, now()->addMinutes($host !== '' ? 10 : 2));
        }

        return $host;
    }

    private static function detect(): string
    {
        foreach (self::HOSTS as $host) {
            if (self::reachable($host)) {
                return $host;
            }
        }

        return '';
    }

    private static function reachable(string $host): bool
    {
        if (!checkdnsrr($host, 'A')) {
            return false;
        }

        foreach ([443, 80] as $port) {
            $fp = @fsockopen($host, $port, $errno, $errstr, self::CONNECT_TIMEOUT);
            if ($fp) {
                fclose($fp);
                return true;
            }
        }

        return false;
    }
}
