<?php
/**
 * Redirect Service - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class RedirectService
{
    /**
     * Find matching redirect for given URL path
     */
    public function findRedirect(string $requestPath): ?object
    {
        // Exact match first
        $redirect = Capsule::table('seo_redirects')
            ->where('source_url', $requestPath)
            ->where('is_active', 1)
            ->where('is_regex', 0)
            ->first();

        if ($redirect) {
            return $redirect;
        }

        // Regex matches
        $regexRedirects = Capsule::table('seo_redirects')
            ->where('is_active', 1)
            ->where('is_regex', 1)
            ->get();

        foreach ($regexRedirects as $r) {
            if (@preg_match($r->source_url, $requestPath) === 1) {
                return $r;
            }
        }

        return null;
    }

    /** A site path or an http(s) address, nothing else. */
    public static function isSafeTarget(string $target): bool
    {
        return (bool)preg_match('#^(/(?![/\\\\])|https?://[^/\s])[^\s]*$#i', $target) || $target === '/';
    }

    /**
     * Record a redirect hit
     */
    public function recordHit(int $id): void
    {
        Capsule::table('seo_redirects')
            ->where('id', $id)
            ->increment('hits', 1, ['last_hit' => date('Y-m-d H:i:s')]);
    }

    /**
     * Detect redirect loops
     */
    public function detectLoop(string $source, string $target): bool
    {
        if ($source === $target) {
            return true;
        }

        // Check if target redirects back to source
        $chain = [$source];
        $current = $target;

        for ($i = 0; $i < 10; $i++) {
            $next = Capsule::table('seo_redirects')
                ->where('source_url', $current)
                ->where('is_active', 1)
                ->value('target_url');

            if (!$next) {
                break;
            }

            if (in_array($next, $chain, true)) {
                return true;
            }

            $chain[]  = $current;
            $current  = $next;
        }

        return false;
    }

    /**
     * Get redirect chain
     */
    public function getChain(string $url): array
    {
        $chain   = [];
        $current = $url;

        for ($i = 0; $i < 10; $i++) {
            $redirect = Capsule::table('seo_redirects')
                ->where('source_url', $current)
                ->where('is_active', 1)
                ->first();

            if (!$redirect) {
                break;
            }

            $chain[] = [
                'from' => $current,
                'to'   => $redirect->target_url,
                'type' => $redirect->redirect_type,
            ];

            $current = $redirect->target_url;
        }

        return $chain;
    }

    /**
     * Get paginated redirects
     */
    public function getPaginated(int $page, int $perPage, string $search = ''): array
    {
        $query = Capsule::table('seo_redirects');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('source_url', 'LIKE', "%{$search}%")
                  ->orWhere('target_url', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('id', 'desc')
                     ->skip(($page - 1) * $perPage)
                     ->take($perPage)
                     ->get()
                     ->toArray();
    }

    /**
     * Get paginated count
     */
    public function getPaginatedCount(string $search = ''): int
    {
        $query = Capsule::table('seo_redirects');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('source_url', 'LIKE', "%{$search}%")
                  ->orWhere('target_url', 'LIKE', "%{$search}%");
            });
        }

        return $query->count();
    }

    /**
     * Create redirect
     */
    public function create(array $data): int
    {
        return Capsule::table('seo_redirects')->insertGetId([
            'source_url'    => $data['source_url'],
            'target_url'    => $data['target_url'],
            'redirect_type' => (int)($data['redirect_type'] ?? 301),
            'is_regex'      => (int)(bool)($data['is_regex'] ?? 0),
            'is_active'     => (int)(bool)($data['is_active'] ?? 1),
            'notes'         => $data['notes'] ?? '',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Update redirect
     */
    public function update(int $id, array $data): bool
    {
        return (bool) Capsule::table('seo_redirects')->where('id', $id)->update([
            'source_url'    => $data['source_url'],
            'target_url'    => $data['target_url'],
            'redirect_type' => (int)($data['redirect_type'] ?? 301),
            'is_regex'      => (int)(bool)($data['is_regex'] ?? 0),
            'is_active'     => (int)(bool)($data['is_active'] ?? 1),
            'notes'         => $data['notes'] ?? '',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Delete redirect
     */
    public function delete(int $id): bool
    {
        return (bool) Capsule::table('seo_redirects')->where('id', $id)->delete();
    }

    /**
     * Bulk delete
     */
    public function bulkDelete(array $ids): void
    {
        Capsule::table('seo_redirects')->whereIn('id', $ids)->delete();
    }

    /**
     * Bulk set active
     */
    public function bulkSetActive(array $ids, int $active): void
    {
        Capsule::table('seo_redirects')->whereIn('id', $ids)->update(['is_active' => $active]);
    }

    /**
     * Validate redirect data
     */
    public function validate(array $data): array
    {
        $errors = [];

        if (empty($data['source_url'])) {
            $errors[] = 'Source URL is required.';
        }

        if (empty($data['target_url'])) {
            $errors[] = 'Target URL is required.';
        }

        if (!empty($data['target_url']) && !self::isSafeTarget($data['target_url'])) {
            $errors[] = 'Target URL must start with / or with http:// or https://.';
        }

        if (!empty($data['source_url'])) {
            if (!empty($data['is_regex'])) {
                if (@preg_match($data['source_url'], '') === false) {
                    $errors[] = 'The source is not a valid regular expression. Example: #^/old/.*#';
                }
            } elseif ($data['source_url'][0] !== '/') {
                $errors[] = 'Source URL must be a path that starts with /.';
            } elseif (!empty($data['target_url']) && $this->detectLoop($data['source_url'], $data['target_url'])) {
                $errors[] = 'This redirect would create a loop.';
            }
        }

        if (!empty($data['redirect_type']) && !in_array((int)$data['redirect_type'], [301, 302], true)) {
            $errors[] = 'Redirect type must be 301 or 302.';
        }

        return $errors;
    }
}
