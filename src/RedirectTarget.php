<?php

namespace TryHackX\AdvancedPages;

final class RedirectTarget
{
    public static function isSafe(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }

        return ($url[0] === '/' && ! str_starts_with($url, '//')) || preg_match('#^https?://[^/?\#]+#i', $url) === 1;
    }

    public static function resolve(?string $url, string $basePath = ''): ?string
    {
        $url = trim((string) $url);
        $basePath = rtrim($basePath, '/');

        if (! self::isSafe($url)) {
            return null;
        }

        return $url[0] === '/' && $basePath !== '' && $url !== $basePath && ! str_starts_with($url, "$basePath/") ? $basePath.$url : $url;
    }
}
