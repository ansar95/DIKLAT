<?php

namespace App\Support;

class UserAgentParser
{
    /**
     * @return array{browser: string|null, platform: string|null, device: string|null}
     */
    public static function parse(?string $userAgent): array
    {
        if (blank($userAgent)) {
            return [
                'browser' => null,
                'platform' => null,
                'device' => null,
            ];
        }

        return [
            'browser' => self::detectBrowser($userAgent),
            'platform' => self::detectPlatform($userAgent),
            'device' => self::detectDevice($userAgent),
        ];
    }

    protected static function detectBrowser(string $userAgent): ?string
    {
        $patterns = [
            'Edge' => '/Edg\/([\d.]+)/',
            'Opera' => '/OPR\/([\d.]+)/',
            'Chrome' => '/Chrome\/([\d.]+)/',
            'Firefox' => '/Firefox\/([\d.]+)/',
            'Safari' => '/Version\/([\d.]+).*Safari/',
            'IE' => '/MSIE ([\d.]+)/',
        ];

        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $userAgent, $matches)) {
                return $name.' '.$matches[1];
            }
        }

        return 'Unknown';
    }

    protected static function detectPlatform(string $userAgent): ?string
    {
        $patterns = [
            'Windows' => '/Windows NT/',
            'macOS' => '/Macintosh/',
            'Linux' => '/Linux/',
            'Android' => '/Android/',
            'iOS' => '/iPhone|iPad|iPod/',
        ];

        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }

    protected static function detectDevice(string $userAgent): ?string
    {
        if (preg_match('/Mobile|Android.*Mobile|iPhone/', $userAgent)) {
            return 'Mobile';
        }

        if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/', $userAgent)) {
            return 'Tablet';
        }

        return 'Desktop';
    }
}
