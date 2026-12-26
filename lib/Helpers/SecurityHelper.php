<?php
/**
 * Security Helper - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

class SecurityHelper
{
    private const TOKEN_SESSION_KEY = 'seo_suite_csrf_token';

    /**
     * Generate or retrieve CSRF token
     */
    public function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION[self::TOKEN_SESSION_KEY])) {
            $_SESSION[self::TOKEN_SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::TOKEN_SESSION_KEY];
    }

    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $stored = $_SESSION[self::TOKEN_SESSION_KEY] ?? '';
        return is_string($stored) && $stored !== '' && hash_equals($stored, $token);
    }

    /**
     * Sanitize a single value
     */
    public function sanitize(mixed $value): string
    {
        if (!is_string($value)) {
            $value = (string)$value;
        }
        // plain text: it is escaped where it is printed
        return trim(strip_tags($value));
    }

    /**
     * Sanitize an array of values
     */
    public function sanitizeArray(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $cleanKey = $this->sanitizeKey($key);
            if (is_array($value)) {
                $clean[$cleanKey] = $this->sanitizeArray($value);
            } else {
                // Allow certain keys to pass raw (code fields, JSON fields)
                $rawAllowed = ['schema_json', 'head_code', 'global_head_code', 'robots_content', 'schema_data'];
                if (in_array($cleanKey, $rawAllowed, true)) {
                    $clean[$cleanKey] = trim((string)$value);
                } else {
                    $clean[$cleanKey] = $this->sanitize($value);
                }
            }
        }
        return $clean;
    }

    /**
     * Sanitize array key
     */
    public function sanitizeKey(string $key): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '', $key);
    }

    /**
     * Validate URL
     */
    public function isValidUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Sanitize URL path
     */
    public function sanitizeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug, '/'));
        $slug = preg_replace('/[^a-z0-9\-\/]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = '/' . ltrim($slug, '/');
        return $slug;
    }

    /**
     * Escape for HTML output
     */
    public function esc(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate JSON string
     */
    public function isValidJson(string $json): bool
    {
        json_decode($json);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
