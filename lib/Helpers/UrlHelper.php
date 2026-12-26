<?php
/**
 * Builds and reads WHMCS front-end URLs in every "Friendly URLs" mode and in sub-folder installs.
 * Inside the module a path is always the friendly form, such as /knowledgebase/5/Title.html
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

class SeoUrlHelper
{
    /** Folder WHMCS lives in: '' or '/billing'. */
    public static function basePath(): string
    {
        $path = parse_url((string)($GLOBALS['CONFIG']['SystemURL'] ?? ''), PHP_URL_PATH);
        return rtrim((string)$path, '/');
    }

    /** Public base URL, without a trailing slash. */
    public static function baseUrl(?string $canonicalDomain = ''): string
    {
        $canonicalDomain = trim((string)$canonicalDomain);
        return rtrim($canonicalDomain !== '' ? $canonicalDomain : (string)($GLOBALS['CONFIG']['SystemURL'] ?? ''), '/');
    }

    /** What this install puts before a routed path: '', '/index.php' or '/index.php?rp='. */
    public static function routePrefix(): string
    {
        static $prefix = null;
        if ($prefix !== null) {
            return $prefix;
        }
        $prefix = '';
        try {
            if (function_exists('routePath')) {
                $route = self::withoutBase(html_entity_decode(rawurldecode((string)routePath('knowledgebase-index'))));
                $at    = strpos($route, '/knowledgebase');
                if ($at !== false && in_array(substr($route, 0, $at), ['', '/index.php', '/index.php?rp='], true)) {
                    $prefix = substr($route, 0, $at);
                }
            }
        } catch (\Throwable $e) {
            $prefix = '';
        }
        return $prefix;
    }

    /** Full URL of a friendly path. Hand-made pages keep the path the admin typed. */
    public static function url(string $baseUrl, string $path, bool $routed = true): string
    {
        return $baseUrl . (($routed && $path !== '/') ? self::routePrefix() : '') . $path;
    }

    /** True when the page being served is a WHMCS route rather than a .php file. */
    public static function isRouted(): bool
    {
        return !preg_match('#\.php$#i', self::currentPath()) && self::currentPath() !== '/';
    }

    /** Friendly path of the page being served, without the query string. */
    public static function currentPath(): string
    {
        $rp = $_GET['rp'] ?? '';
        if (is_string($rp) && $rp !== '') {
            $path = '/' . ltrim($rp, '/');
        } else {
            $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
            $path = self::withoutBase($path);
            $path = preg_replace('#^/index\.php(?=/|$)#', '', $path);
        }
        $path = preg_replace('#/{2,}#', '/', (string)$path);
        return $path === '' ? '/' : $path;
    }

    private static function withoutBase(string $path): string
    {
        $path = (string)preg_replace('#^https?://[^/]+#i', '', $path);
        $base = self::basePath();
        if ($base !== '' && ($path === $base || strpos($path, $base . '/') === 0)) {
            $path = substr($path, strlen($base));
        }
        return $path === '' ? '/' : $path;
    }
}
