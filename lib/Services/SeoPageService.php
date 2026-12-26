<?php
/**
 * SEO Page Service - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class SeoPageService
{
    /** Content that WHMCS itself serves. */
    public const WHMCS_TYPES = ['homepage', 'product_group', 'kb_article', 'kb_category', 'announcement'];

    public const PAGE_TYPES = [
        'homepage'     => 'Homepage',
        'product_group'=> 'Product Group',
        'kb_article'   => 'KB Article',
        'kb_category'  => 'KB Category',
        'announcement' => 'Announcement',
        'static'       => 'Static Page',
        'custom'       => 'Custom Page',
    ];

    /**
     * Get paginated pages
     */
    public function getPaginated(int $page, int $perPage, string $search = '', string $type = ''): array
    {
        $query = Capsule::table('seo_pages');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('slug', 'LIKE', "%{$search}%")
                  ->orWhere('meta_title', 'LIKE', "%{$search}%")
                  ->orWhere('meta_description', 'LIKE', "%{$search}%");
            });
        }

        if ($type) {
            $query->where('page_type', $type);
        }

        return $query->orderBy('updated_at', 'desc')
                     ->skip(($page - 1) * $perPage)
                     ->take($perPage)
                     ->get()
                     ->toArray();
    }

    /**
     * Get count for pagination
     */
    public function getPaginatedCount(string $search = '', string $type = ''): int
    {
        $query = Capsule::table('seo_pages');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('slug', 'LIKE', "%{$search}%")
                  ->orWhere('meta_title', 'LIKE', "%{$search}%");
            });
        }

        if ($type) {
            $query->where('page_type', $type);
        }

        return $query->count();
    }

    /**
     * Get by ID
     */
    public function getById(int $id): ?object
    {
        return Capsule::table('seo_pages')->where('id', $id)->first();
    }

    /**
     * Get by slug
     */
    public function getBySlug(string $slug): ?object
    {
        return Capsule::table('seo_pages')
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->first();
    }

    /**
     * Get by page type and ID
     */
    public function getByPageRef(string $type, int $pageId): ?object
    {
        return Capsule::table('seo_pages')
            ->where('page_type', $type)
            ->where('page_id', $pageId)
            ->where('is_active', 1)
            ->first();
    }

    /** Also finds inactive records, so a scan never adds a second one. */
    public function hasPageRef(string $type, int $pageId): bool
    {
        return Capsule::table('seo_pages')->where('page_type', $type)->where('page_id', $pageId)->exists();
    }

    /**
     * Create new SEO page entry
     */
    public function create(array $data): int
    {
        $data['slug']       = $this->normalizeSlug($data['slug'] ?? '');
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        // Auto-generate slug if empty
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['meta_title'] ?? $data['page_type'] ?? 'page');
        }

        $data['slug'] = $this->ensureUniqueSlug($data['slug']);

        return Capsule::table('seo_pages')->insertGetId($this->prepareData($data));
    }

    /**
     * Update SEO page entry
     */
    public function update(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        // WHMCS decides the URL of its own content, so that path is never edited here
        $row = $this->getById($id);
        if ($row && in_array($row->page_type, self::WHMCS_TYPES, true)) {
            unset($data['slug'], $data['page_type'], $data['page_id']);
        }

        if (!empty($data['slug'])) {
            $data['slug'] = $this->normalizeSlug($data['slug']);
            $data['slug'] = $this->ensureUniqueSlug($data['slug'], $id);

        }

        return (bool) Capsule::table('seo_pages')
            ->where('id', $id)
            ->update($this->prepareData($data));
    }

    /**
     * Delete SEO page entry
     */
    public function delete(int $id): bool
    {
        return (bool) Capsule::table('seo_pages')->where('id', $id)->delete();
    }

    /**
     * Bulk set robots
     */
    public function bulkSetRobots(array $ids, array $fields): void
    {
        Capsule::table('seo_pages')->whereIn('id', $ids)->update($fields);
    }

    /**
     * Bulk set sitemap inclusion
     */
    public function bulkSetSitemap(array $ids, int $include): void
    {
        Capsule::table('seo_pages')->whereIn('id', $ids)->update(['sitemap_include' => $include]);
    }

    /**
     * Bulk delete
     */
    public function bulkDelete(array $ids): void
    {
        Capsule::table('seo_pages')->whereIn('id', $ids)->delete();
    }

    /**
     * Get total pages count
     */
    public function getTotalPages(): int
    {
        return Capsule::table('seo_pages')->count();
    }

    /**
     * Get indexed pages count
     */
    public function getIndexedCount(): int
    {
        return Capsule::table('seo_pages')->where('noindex', 0)->count();
    }

    /**
     * Get noindex pages count
     */
    public function getNoindexCount(): int
    {
        return Capsule::table('seo_pages')->where('noindex', 1)->count();
    }

    /**
     * Get pages for sitemap
     */
    public function getSitemapPages(): array
    {
        return Capsule::table('seo_pages')
            ->where('sitemap_include', 1)
            ->where('noindex', 0)
            ->where('is_active', 1)
            ->select(['slug', 'sitemap_priority', 'sitemap_changefreq', 'updated_at', 'page_type'])
            ->get()
            ->toArray();
    }

    /**
     * Get all page types
     */
    public function getPageTypes(): array
    {
        return self::PAGE_TYPES;
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug, int $excludeId = 0): bool
    {
        $query = Capsule::table('seo_pages')->where('slug', $slug);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        return $query->exists();
    }

    /**
     * Validate page data
     */
    public function validate(array $data): array
    {
        $errors = [];

        if (empty($data['page_type'])) {
            $errors[] = 'Page type is required.';
        }

        if (!empty($data['meta_title']) && mb_strlen($data['meta_title']) > 255) {
            $errors[] = 'Meta title must be 255 characters or less.';
        }

        if (!empty($data['meta_description']) && mb_strlen($data['meta_description']) > 500) {
            $errors[] = 'Meta description must be 500 characters or less.';
        }

        if (!empty($data['schema_data']) && json_decode($data['schema_data']) === null) {
            $errors[] = 'Schema JSON is not valid.';
        }

        if (!empty($data['slug'])) {
            $slug = $this->normalizeSlug($data['slug']);
            if ($this->slugExists($slug, (int)($data['id'] ?? 0))) {
                $errors[] = 'This slug is already in use. Please choose a different one.';
            }
        }

        return $errors;
    }

    /**
     * Get empty entry template
     */
    public function getEmptyEntry(): array
    {
        return [
            'id'                => 0,
            'page_type'         => 'custom',
            'page_id'           => null,
            'slug'              => '',
            'meta_title'        => '',
            'meta_description'  => '',
            'meta_keywords'     => '',
            'robots'            => 'index,follow',
            'canonical_url'     => '',
            'og_title'          => '',
            'og_description'    => '',
            'og_image'          => '',
            'twitter_card'      => 'summary_large_image',
            'schema_type'       => '',
            'schema_data'       => '',
            'head_code'         => '',
            'noindex'           => 0,
            'nofollow'          => 0,
            'noarchive'         => 0,
            'nosnippet'         => 0,
            'sitemap_include'   => 1,
            'sitemap_priority'  => 0.5,
            'sitemap_changefreq'=> 'weekly',
            'is_active'         => 1,
        ];
    }

    /**
     * Scan WHMCS content and import SEO pages
     */
    public function scanAndImport(): int
    {
        $imported = 0;

        // --- KB Articles ---
        try {
            $kbArticles = Capsule::table('tblknowledgebase')
                ->select(['id', 'title'])
                ->where('parentid', 0)
                ->get();
            foreach ($kbArticles as $article) {
                if (!empty($article->title) && !$this->hasPageRef('kb_article', $article->id)) {
                    $slug = '/knowledgebase/' . $this->generateSlug($article->title) . '/';
                    $this->create([
                        'page_type'        => 'kb_article',
                        'page_id'          => $article->id,
                        'slug'             => $slug,
                        'meta_title'       => $article->title,
                        'sitemap_priority' => '0.6',
                    ]);
                    $imported++;
                }
            }
        } catch (\Exception $e) {
            logActivity('BIGBANG SEO scan - KB articles skipped: ' . $e->getMessage());
        }

        // --- KB Categories ---
        try {
            $kbCategories = Capsule::table('tblknowledgebasecats')
                ->select(['id', 'name'])
                ->get();
            foreach ($kbCategories as $cat) {
                if (!empty($cat->name) && !$this->hasPageRef('kb_category', $cat->id)) {
                    $slug = '/knowledgebase/category/' . $this->generateSlug($cat->name) . '/';
                    $this->create([
                        'page_type'  => 'kb_category',
                        'page_id'    => $cat->id,
                        'slug'       => $slug,
                        'meta_title' => $cat->name,
                    ]);
                    $imported++;
                }
            }
        } catch (\Exception $e) {
            logActivity('BIGBANG SEO scan - KB categories skipped: ' . $e->getMessage());
        }

        // --- Product Groups ---
        try {
            $groups = Capsule::table('tblproductgroups')
                ->select(['id', 'name'])
                ->get();
            foreach ($groups as $group) {
                if (!empty($group->name) && !$this->hasPageRef('product_group', $group->id)) {
                    $slug = '/hosting/category/' . $this->generateSlug($group->name) . '/';
                    $this->create([
                        'page_type'        => 'product_group',
                        'page_id'          => $group->id,
                        'slug'             => $slug,
                        'meta_title'       => $group->name,
                        'sitemap_priority' => '0.7',
                    ]);
                    $imported++;
                }
            }
        } catch (\Exception $e) {
            logActivity('BIGBANG SEO scan - Product groups skipped: ' . $e->getMessage());
        }

        // --- Announcements ---
        try {
            $announcements = Capsule::table('tblannouncements')
                ->select(['id', 'title'])
                ->get();
            foreach ($announcements as $ann) {
                if (!empty($ann->title) && !$this->hasPageRef('announcement', $ann->id)) {
                    $slug = '/announcements/' . $this->generateSlug($ann->title) . '/';
                    $this->create([
                        'page_type'        => 'announcement',
                        'page_id'          => $ann->id,
                        'slug'             => $slug,
                        'meta_title'       => $ann->title,
                        'sitemap_priority' => '0.5',
                    ]);
                    $imported++;
                }
            }
        } catch (\Exception $e) {
            logActivity('BIGBANG SEO scan - Announcements skipped: ' . $e->getMessage());
        }

        // --- Homepage ---
        try {
            if (!$this->hasPageRef('homepage', 0)) {
                $this->create([
                    'page_type'        => 'homepage',
                    'page_id'          => 0,
                    'slug'             => '/',
                    'meta_title'       => (string)($GLOBALS['CONFIG']['CompanyName'] ?? 'Home'),
                    'sitemap_priority' => '1.0',
                ]);
                $imported++;
            }
        } catch (\Exception $e) {
            logActivity('BIGBANG SEO scan - Homepage skipped: ' . $e->getMessage());
        }

        $this->refreshRealSlugs();
        return $imported;
    }

    // =========================================================
    // PRIVATE HELPERS
    // =========================================================

    private function normalizeSlug(string $slug): string
    {
        $slug = trim($slug);
        if (empty($slug)) {
            return '';
        }
        // Ensure starts with /
        if ($slug[0] !== '/') {
            $slug = '/' . $slug;
        }
        // Ensure ends with / (except for file-like slugs)
        if (substr($slug, -1) !== '/' && !preg_match('/\.\w+$/', $slug)) {
            $slug .= '/';
        }
        // Remove duplicate slashes
        $slug = preg_replace('#/+#', '/', $slug);
        return $slug;
    }

    public function generateSlug(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug ?: 'page';
    }

    private function ensureUniqueSlug(string $slug, int $excludeId = 0): string
    {
        $original = $slug;
        $counter  = 1;

        while ($this->slugExists($slug, $excludeId)) {
            // Remove trailing slash, append counter, re-add slash
            $base = rtrim($slug, '/');
            $slug = $base . '-' . $counter . '/';
            $counter++;
        }

        return $slug;
    }

    private function prepareData(array $data): array
    {
        $allowed = [
            'page_type', 'page_id', 'slug', 'meta_title', 'meta_description',
            'meta_keywords', 'robots', 'canonical_url', 'og_title', 'og_description',
            'og_image', 'twitter_card', 'schema_type', 'schema_data', 'head_code',
            'noindex', 'nofollow', 'noarchive', 'nosnippet', 'sitemap_include',
            'sitemap_priority', 'sitemap_changefreq', 'is_active', 'created_at', 'updated_at',
        ];

        $clean = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $clean[$field] = $data[$field];
            }
        }

        // Sanitize boolean-ish fields
        foreach (['noindex', 'nofollow', 'noarchive', 'nosnippet', 'sitemap_include', 'is_active'] as $f) {
            if (isset($clean[$f])) {
                $clean[$f] = (int)(bool)$clean[$f];
            }
        }

        return $clean;
    }
    /** Keep the stored path equal to the public URL that WHMCS uses. */
    public function refreshRealSlugs(): int
    {
        if (!class_exists('SitemapService')) {
            require_once SEO_SUITE_PATH . '/lib/Services/SitemapService.php';
        }
        $n = 0;
        foreach (Capsule::table('seo_pages')->whereIn('page_type', self::WHMCS_TYPES)->get() as $row) {
            $real = SitemapService::realPathFor((string)$row->page_type, (int)$row->page_id, $row);
            if ($real !== null && $real !== (string)$row->slug && !$this->slugExists($real, (int)$row->id)) {
                Capsule::table('seo_pages')->where('id', $row->id)->update(['slug' => $real]);
                $n++;
            }
        }
        return $n;
    }
}
