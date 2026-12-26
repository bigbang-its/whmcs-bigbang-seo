<?php
/**
 * Schema.org Service - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class SchemaService
{
    public const SCHEMA_TYPES = [
        'Organization'   => 'Organization',
        'Product'        => 'Product',
        'Article'        => 'Article',
        'FAQ'            => 'FAQ Page',
        'BreadcrumbList' => 'Breadcrumb List',
        'WebSite'        => 'WebSite',
        'LocalBusiness'  => 'Local Business',
        'Service'        => 'Service',
    ];

    /** JSON that is safe inside a script tag. */
    public static function encode($data): string
    {
        return (string)json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    public function getAll(): array
    {
        return Capsule::table('seo_schema')
            ->orderBy('id', 'desc')
            ->get()
            ->toArray();
    }

    public function getById(int $id): ?object
    {
        return Capsule::table('seo_schema')->where('id', $id)->first();
    }

    public function getGlobal(): array
    {
        return Capsule::table('seo_schema')
            ->where('scope', 'global')
            ->where('is_active', 1)
            ->get()
            ->toArray();
    }

    public function getForPage(string $pageType, int $pageId): array
    {
        return Capsule::table('seo_schema')
            ->where('scope', 'page')
            ->where('page_type', $pageType)
            ->where('page_id', $pageId)
            ->where('is_active', 1)
            ->get()
            ->toArray();
    }

    public function create(array $data): int
    {
        return Capsule::table('seo_schema')->insertGetId([
            'scope'       => $data['scope'] ?? 'global',
            'page_id'     => !empty($data['page_id']) ? (int)$data['page_id'] : null,
            'page_type'   => $data['page_type'] ?? null,
            'schema_type' => $data['schema_type'],
            'schema_json' => $data['schema_json'],
            'is_active'   => 1,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        return (bool) Capsule::table('seo_schema')->where('id', $id)->update([
            'scope'       => $data['scope'] ?? 'global',
            'page_id'     => !empty($data['page_id']) ? (int)$data['page_id'] : null,
            'page_type'   => $data['page_type'] ?? null,
            'schema_type' => $data['schema_type'],
            'schema_json' => $data['schema_json'],
            'is_active'   => (int)(bool)($data['is_active'] ?? 1),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function delete(int $id): bool
    {
        return (bool) Capsule::table('seo_schema')->where('id', $id)->delete();
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (empty($data['schema_type'])) {
            $errors[] = 'Schema type is required.';
        }

        if (empty($data['schema_json'])) {
            $errors[] = 'Schema JSON is required.';
        } elseif (json_decode($data['schema_json']) === null) {
            $errors[] = 'Schema JSON is invalid. Please check your JSON syntax.';
        }

        return $errors;
    }

    /**
     * Generate schema JSON-LD for output
     */
    public function generateJsonLd(array $schemas): string
    {
        if (empty($schemas)) {
            return '';
        }

        $output = '';
        foreach ($schemas as $schema) {
            $data = json_decode((string)$schema->schema_json, true);
            if ($data) {
                $json = self::encode($data);
                $output .= '<script type="application/ld+json">' . "\n";
                $output .= $json . "\n";
                $output .= '</script>' . "\n";
            }
        }

        return $output;
    }

    /**
     * Auto-generate Organization schema
     */
    public function generateOrganizationSchema(): array
    {
        $config = $GLOBALS['CONFIG'] ?? [];
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $config['CompanyName'] ?? '',
            'url'      => $config['SystemURL'] ?? '',
        ];
        $logo = trim((string)($config['LogoURL'] ?? ''));
        if (strpos($logo, '//') === 0) {
            $logo = 'https:' . $logo;
        }
        if (preg_match('#^https?://#i', $logo)) {
            $schema['logo'] = $logo;
        }
        return $schema;
    }

    /**
     * Auto-generate WebSite schema
     */
    public function generateWebSiteSchema(): array
    {
        $config = $GLOBALS['CONFIG'] ?? [];
        return [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => $config['CompanyName'] ?? '',
            'url'      => $config['SystemURL'] ?? '',
        ];
    }
}


/**
 * SEO Audit Service - BIGBANG SEO
 */
class AuditService
{
    private ?array $lastReport = null;

    public function countMissingMeta(): int
    {
        return Capsule::table('seo_pages')
            ->where(function ($q) {
                $q->whereNull('meta_title')->orWhere('meta_title', '');
            })
            ->count();
    }

    public function countMissingDesc(): int
    {
        return Capsule::table('seo_pages')
            ->where(function ($q) {
                $q->whereNull('meta_description')->orWhere('meta_description', '');
            })
            ->count();
    }

    public function countDuplicateTitles(): int
    {
        $result = Capsule::select(
            "SELECT COUNT(*) as cnt FROM (
                SELECT meta_title FROM seo_pages 
                WHERE meta_title IS NOT NULL AND meta_title != '' 
                GROUP BY meta_title HAVING COUNT(*) > 1
            ) t"
        );
        return $result[0]->cnt ?? 0;
    }

    public function countDuplicateDescs(): int
    {
        $result = Capsule::select(
            "SELECT COUNT(*) as cnt FROM (
                SELECT meta_description FROM seo_pages 
                WHERE meta_description IS NOT NULL AND meta_description != '' 
                GROUP BY meta_description HAVING COUNT(*) > 1
            ) t"
        );
        return $result[0]->cnt ?? 0;
    }

    public function calculateScore(): int
    {
        $total   = Capsule::table('seo_pages')->count();
        if ($total === 0) {
            return 0;
        }

        $score   = 100;
        $penalty = 0;

        $missingMeta  = $this->countMissingMeta();
        $missingDesc  = $this->countMissingDesc();
        $dupTitles    = $this->countDuplicateTitles();
        $dupDescs     = $this->countDuplicateDescs();

        // Penalties
        if ($total > 0) {
            $penalty += ($missingMeta / $total) * 30;
            $penalty += ($missingDesc / $total) * 20;
            $penalty += min(15, $dupTitles * 3);
            $penalty += min(10, $dupDescs * 2);
        }

        // Sitemap bonus/penalty
        $sitemapPath = ROOTDIR . '/sitemap.xml';
        if (!file_exists($sitemapPath)) {
            $penalty += 10;
        }

        return max(0, (int)round($score - $penalty));
    }

    public function runFullAudit(): array
    {
        $report = [
            'run_at'              => date('Y-m-d H:i:s'),
            'total_pages'         => Capsule::table('seo_pages')->count(),
            'indexed_pages'       => Capsule::table('seo_pages')->where('noindex', 0)->count(),
            'noindex_pages'       => Capsule::table('seo_pages')->where('noindex', 1)->count(),
            'missing_meta_title'  => $this->countMissingMeta(),
            'missing_meta_desc'   => $this->countMissingDesc(),
            'duplicate_titles'    => $this->countDuplicateTitles(),
            'duplicate_descs'     => $this->countDuplicateDescs(),
            'total_redirects'     => Capsule::table('seo_redirects')->where('is_active', 1)->count(),
            'sitemap_exists'      => file_exists(ROOTDIR . '/sitemap.xml'),
            'robots_exists'       => file_exists(ROOTDIR . '/robots.txt'),
            'seo_score'           => $this->calculateScore(),
            'issues'              => [],
            'warnings'            => [],
        ];

        // Build issue list
        if ($report['missing_meta_title'] > 0) {
            $report['issues'][] = "{$report['missing_meta_title']} pages are missing meta titles.";
        }
        if ($report['missing_meta_desc'] > 0) {
            $report['issues'][] = "{$report['missing_meta_desc']} pages are missing meta descriptions.";
        }
        if ($report['duplicate_titles'] > 0) {
            $report['warnings'][] = "{$report['duplicate_titles']} duplicate meta titles detected.";
        }
        if ($report['duplicate_descs'] > 0) {
            $report['warnings'][] = "{$report['duplicate_descs']} duplicate meta descriptions detected.";
        }
        if (!$report['sitemap_exists']) {
            $report['issues'][] = 'sitemap.xml not found. Please generate your sitemap.';
        }
        if (!$report['robots_exists']) {
            $report['warnings'][] = 'robots.txt not found. Please configure your robots.txt file.';
        }

        // Save report to settings
        $settings = new SettingsHelper();
        $settings->set('audit_last_report', json_encode($report));
        $settings->set('audit_last_run', date('Y-m-d H:i:s'));

        return $report;
    }

    public function getLastReport(): ?array
    {
        $settings = new SettingsHelper();
        $raw      = $settings->get('audit_last_report');
        if ($raw) {
            return json_decode($raw, true);
        }
        return null;
    }

    public function getTopIssues(): array
    {
        $issues = [];

        $missingMeta = $this->countMissingMeta();
        if ($missingMeta) {
            $issues[] = ['type' => 'danger', 'message' => "{$missingMeta} pages missing meta title", 'action' => 'pages'];
        }

        $missingDesc = $this->countMissingDesc();
        if ($missingDesc) {
            $issues[] = ['type' => 'warning', 'message' => "{$missingDesc} pages missing meta description", 'action' => 'pages'];
        }

        $dupTitles = $this->countDuplicateTitles();
        if ($dupTitles) {
            $issues[] = ['type' => 'warning', 'message' => "{$dupTitles} duplicate meta titles detected", 'action' => 'audit'];
        }

        return $issues;
    }

    /**
     * Get pages with duplicate meta titles
     */
    public function getDuplicateTitlePages(): array
    {
        return Capsule::select(
            "SELECT p.id, p.slug, p.meta_title, p.page_type
             FROM seo_pages p
             INNER JOIN (
                 SELECT meta_title FROM seo_pages
                 WHERE meta_title IS NOT NULL AND meta_title != ''
                 GROUP BY meta_title HAVING COUNT(*) > 1
             ) d ON p.meta_title = d.meta_title
             ORDER BY p.meta_title, p.id"
        );
    }

    /**
     * Get pages with duplicate meta descriptions
     */
    public function getDuplicateDescPages(): array
    {
        return Capsule::select(
            "SELECT p.id, p.slug, p.meta_description, p.page_type
             FROM seo_pages p
             INNER JOIN (
                 SELECT meta_description FROM seo_pages
                 WHERE meta_description IS NOT NULL AND meta_description != ''
                 GROUP BY meta_description HAVING COUNT(*) > 1
             ) d ON p.meta_description = d.meta_description
             ORDER BY p.meta_description, p.id"
        );
    }

    /**
     * Get pages missing meta title
     */
    public function getMissingMetaPages(int $limit = 20): array
    {
        return Capsule::table('seo_pages')
            ->where(function($q) {
                $q->whereNull('meta_title')->orWhere('meta_title', '');
            })
            ->select(['id', 'slug', 'page_type', 'meta_title'])
            ->take($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get pages missing meta description
     */
    public function getMissingDescPages(int $limit = 20): array
    {
        return Capsule::table('seo_pages')
            ->where(function($q) {
                $q->whereNull('meta_description')->orWhere('meta_description', '');
            })
            ->select(['id', 'slug', 'page_type', 'meta_description'])
            ->take($limit)
            ->get()
            ->toArray();
    }
}


/**
 * Hreflang Service - BIGBANG SEO
 */
class HreflangService
{
    public function getAll(): array
    {
        return Capsule::table('seo_hreflang')
            ->orderBy('page_type')
            ->orderBy('page_id')
            ->get()
            ->toArray();
    }

    public function getForPage(string $pageType, int $pageId): array
    {
        return Capsule::table('seo_hreflang')
            ->where('page_type', $pageType)
            ->where('page_id', $pageId)
            ->get()
            ->toArray();
    }

    public function create(array $data): int
    {
        return Capsule::table('seo_hreflang')->insertGetId([
            'page_id'    => (int)$data['page_id'],
            'page_type'  => $data['page_type'],
            'lang_code'  => $data['lang_code'],
            'url'        => $data['url'],
            'is_default' => (int)(bool)($data['is_default'] ?? 0),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        return (bool) Capsule::table('seo_hreflang')->where('id', $id)->update([
            'page_id'    => (int)$data['page_id'],
            'page_type'  => $data['page_type'],
            'lang_code'  => $data['lang_code'],
            'url'        => $data['url'],
            'is_default' => (int)(bool)($data['is_default'] ?? 0),
        ]);
    }

    public function delete(int $id): bool
    {
        return (bool) Capsule::table('seo_hreflang')->where('id', $id)->delete();
    }

    /**
     * Generate hreflang HTML tags for a page
     */
    public function generateTags(string $pageType, int $pageId): string
    {
        $entries = $this->getForPage($pageType, $pageId);
        if (empty($entries)) {
            return '';
        }

        $html = '';
        foreach ($entries as $entry) {
            $html .= sprintf(
                '<link rel="alternate" hreflang="%s" href="%s">' . "\n",
                htmlspecialchars($entry->lang_code),
                htmlspecialchars($entry->url)
            );

            if ($entry->is_default) {
                $html .= sprintf(
                    '<link rel="alternate" hreflang="x-default" href="%s">' . "\n",
                    htmlspecialchars($entry->url)
                );
            }
        }

        return $html;
    }
}
