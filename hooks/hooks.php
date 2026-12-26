<?php
/**
 * BIGBANG SEO - Hooks
 * Handles all frontend SEO injection
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

defined('SEO_SUITE_PATH') || define('SEO_SUITE_PATH', dirname(__DIR__));
require_once SEO_SUITE_PATH . '/lib/Helpers/SettingsHelper.php';
require_once SEO_SUITE_PATH . '/lib/Helpers/UrlHelper.php';
require_once SEO_SUITE_PATH . '/lib/Services/SitemapService.php';
require_once SEO_SUITE_PATH . '/lib/Services/SeoPageService.php';
require_once SEO_SUITE_PATH . '/lib/Services/SchemaService.php';
require_once SEO_SUITE_PATH . '/lib/Services/RedirectService.php';

// =========================================================
// HOOK: ClientAreaHeadOutput - Inject all SEO meta tags
// =========================================================
add_hook('ClientAreaHeadOutput', 1, function ($vars) {
    try {
        return _seo_suite_inject_head($vars);
    } catch (\Throwable $e) {
        logActivity('BIGBANG SEO head error: ' . $e->getMessage());
        return '';
    }
});

// =========================================================
// HOOK: Redirect handler
// =========================================================
add_hook('ClientAreaPage', 1, function ($vars) {
    try {
        _seo_suite_handle_redirects();
    } catch (\Throwable $e) {
        // Silent fail - never break the site
    }
});

// =========================================================
// HOOK: daily scan and sitemap
// =========================================================
add_hook('DailyCronJob', 1, function ($vars) {
    try {
        $settings = new SettingsHelper();
        if ($settings->get('enable_sitemap', 'yes') === 'yes') {
            (new SeoPageService())->scanAndImport();
            (new SitemapService())->generate();
        }
    } catch (\Throwable $e) {
        logActivity('BIGBANG SEO: sitemap error: ' . $e->getMessage());
    }
});

// =========================================================
// HELPER: Inject SEO head tags
// =========================================================
function _seo_suite_inject_head(array $vars): string
{
    $settings    = new SettingsHelper();
    $pageSvc     = new SeoPageService();
    $schemaSvc   = new SchemaService();
    $hreflangSvc = new HreflangService();

    // -- Resolve the current page's SEO record --
    $seoPge = _seo_suite_find_page_record($vars, $pageSvc, $settings);
    $realPath = !empty($seoPge->page_type)
        ? SitemapService::realPathFor((string)$seoPge->page_type, (int)($seoPge->page_id ?? 0), $seoPge)
        : null;
    if ($realPath === null && in_array($seoPge->page_type ?? '', SitemapService::ROUTED_TYPES, true)) {
        // hidden, private or unpublished: keep it out of search engines and print nothing about it
        return "\n<!-- BIGBANG SEO -->\n" . '<meta name="robots" content="noindex, nofollow">' . "\n"
            . $settings->get('global_head_code', '') . "\n<!-- /BIGBANG SEO -->\n";
    }

    $currentPath = SeoUrlHelper::currentPath();
    $baseUrl     = SeoUrlHelper::baseUrl($settings->get('canonical_domain'));
    $companyName = $GLOBALS['CONFIG']['CompanyName'] ?? '';
    $separator   = $settings->get('title_separator', ' | ');

    $output = "\n<!-- BIGBANG SEO -->\n";

    // ---- META TITLE ----
    $rawTitle  = $seoPge->meta_title ?? '';
    if (!$rawTitle) {
        $rawTitle = _seo_suite_derive_title_from_path($currentPath);
    }
    $titleTemplate = $settings->get('default_meta_title', '{title}{separator}{company}');
    $metaTitle = str_replace(
        ['{title}', '{company}', '{separator}'],
        [$rawTitle, $companyName, $separator],
        $titleTemplate
    );
    if ($rawTitle === $companyName) {
        $metaTitle = $companyName;
    }

    $metaDesc = $seoPge->meta_description ?? '';
    if (!$metaDesc) {
        $metaDesc = _seo_suite_generate_fallback_description($seoPge, $rawTitle, $companyName, $settings);
    }
    if ($metaDesc) {
        $output .= '<meta name="description" content="' . htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }

    // ---- META KEYWORDS ----
    if (!empty($seoPge->meta_keywords)) {
        $output .= '<meta name="keywords" content="' . htmlspecialchars($seoPge->meta_keywords, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }

    // ---- ROBOTS ----
    $robotsParts = [];
    $forceNoindex = (bool)preg_match('#^/(cart(\.php|/|$)|clientarea|login|logout|password|register|submitticket|supporttickets|viewticket|account|invoice|user/)#i', $currentPath);
    // ?language= copies: the admin may list the languages that search engines can index
    $langNoindex = false;
    $langAllowed = array_filter(array_map('trim', explode(',', strtolower((string)$settings->get('indexed_languages', '')))));
    if ($langAllowed && preg_match('/[?&;]language=([a-z\-]+)/i', (string)($_SERVER['REQUEST_URI'] ?? ''), $langM)) {
        $langNoindex = !in_array(strtolower($langM[1]), $langAllowed, true);
    }
    $robotsParts[] = (!empty($seoPge->noindex) || $forceNoindex || $langNoindex) ? 'noindex' : 'index';
    $robotsParts[] = !empty($seoPge->nofollow)  ? 'nofollow'  : 'follow';
    if (!empty($seoPge->noarchive))  $robotsParts[] = 'noarchive';
    if (!empty($seoPge->nosnippet))  $robotsParts[] = 'nosnippet';
    $output .= '<meta name="robots" content="' . implode(', ', $robotsParts) . '">' . "\n";

    if (!empty($seoPge->canonical_url)) {
        $canonical = $seoPge->canonical_url;
    } elseif ($realPath !== null) {
        $canonical = SeoUrlHelper::url($baseUrl, $realPath, in_array($seoPge->page_type, SitemapService::ROUTED_TYPES, true));
    } else {
        $canonical = SeoUrlHelper::url($baseUrl, $currentPath, SeoUrlHelper::isRouted()); // no query string: it never defines a page
    }
    $canonical = _seo_suite_strip_tracking_params($canonical);
    if (!$langNoindex) { // a noindex copy must not point its noindex at the main page
        $output .= '<link rel="canonical" href="' . htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }

    // ---- HREFLANG ----
    if (!empty($seoPge->page_type) && isset($seoPge->page_id)) {
        $hreflangTags = $hreflangSvc->generateTags($seoPge->page_type, (int)$seoPge->page_id);
        if ($hreflangTags) {
            $output .= $hreflangTags;
        }
    }

    // ---- OPENGRAPH + TWITTER ----
    if ($settings->get('enable_og_tags', 'yes') === 'yes') {
        $ogTitle = ($seoPge->og_title ?? '') ?: ($rawTitle ? $metaTitle : $companyName);
        $ogDesc  = ($seoPge->og_description ?? '') ?: $metaDesc;
        $ogImage = ($seoPge->og_image ?? '') ?: $settings->get('og_default_image', '');
        $ogUrl   = $canonical;

        // Ensure ogImage is absolute
        if ($ogImage && strpos($ogImage, 'http') !== 0) {
            $ogImage = rtrim($baseUrl, '/') . '/' . ltrim($ogImage, '/');
        }

        // OpenGraph
        $output .= '<meta property="og:type" content="website">' . "\n";
        $output .= '<meta property="og:url" content="' . htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $output .= '<meta property="og:site_name" content="' . htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        if ($ogTitle) {
            $output .= '<meta property="og:title" content="' . htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if ($ogDesc) {
            $output .= '<meta property="og:description" content="' . htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if ($ogImage) {
            $output .= '<meta property="og:image" content="' . htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $output .= '<meta property="og:image:alt" content="' . htmlspecialchars($ogTitle ?: $companyName, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        // Twitter Card
        $twitterCard = ($seoPge->twitter_card ?? '') ?: 'summary_large_image';
        $output .= '<meta name="twitter:card" content="' . htmlspecialchars($twitterCard, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $output .= '<meta name="twitter:url" content="' . htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        if ($ogTitle) {
            $output .= '<meta name="twitter:title" content="' . htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if ($ogDesc) {
            $output .= '<meta name="twitter:description" content="' . htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if ($ogImage) {
            $output .= '<meta name="twitter:image" content="' . htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $output .= '<meta name="twitter:image:alt" content="' . htmlspecialchars($ogTitle ?: $companyName, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
    }

    // ---- SCHEMA.ORG ----
    if ($settings->get('enable_schema', 'yes') === 'yes') {
        $globalSchemas = $schemaSvc->getGlobal();
        if (!empty($globalSchemas)) {
            $output .= $schemaSvc->generateJsonLd($globalSchemas);
        } else {
            $orgSchema = $schemaSvc->generateOrganizationSchema();
            $output .= '<script type="application/ld+json">' . "\n" . SchemaService::encode($orgSchema) . "\n</script>\n";
            $webSchema = $schemaSvc->generateWebSiteSchema();
            $output .= '<script type="application/ld+json">' . "\n" . SchemaService::encode($webSchema) . "\n</script>\n";
        }
        if (!empty($seoPge->page_type) && !empty($seoPge->page_id)) {
            $pageSchemas = $schemaSvc->getForPage($seoPge->page_type, (int)$seoPge->page_id);
            if (!empty($pageSchemas)) {
                $output .= $schemaSvc->generateJsonLd($pageSchemas);
            }
        }
        if (!empty($seoPge->schema_data) && json_decode($seoPge->schema_data) !== null) {
            $output .= '<script type="application/ld+json">' . "\n" . SchemaService::encode(json_decode($seoPge->schema_data, true)) . "\n</script>\n";
        }
    }

    // ---- CUSTOM HEAD CODE ----
    if (!empty($seoPge->head_code)) {
        $output .= "\n" . $seoPge->head_code . "\n";
    }
    $globalHeadCode = $settings->get('global_head_code', '');
    if ($globalHeadCode) {
        $output .= "\n" . $globalHeadCode . "\n";
    }

    $output .= "<!-- /BIGBANG SEO -->\n";
    return $output;
}

// =========================================================
// HELPER: Find SEO page record - matches WHMCS native URLs too
// =========================================================
function _seo_suite_find_page_record(array $vars, SeoPageService $pageSvc, SettingsHelper $settings): object
{
    $path = SeoUrlHelper::currentPath();

    // 1. WHMCS content: knowledgebase, announcements, product groups, homepage
    $resolved = _seo_suite_resolve_route($path, $pageSvc);
    if ($resolved) {
        return $resolved;
    }

    // 2. Pages the admin added by path
    $page = $pageSvc->getBySlug($path) ?: $pageSvc->getBySlug(rtrim($path, '/') . '/');
    if ($page) {
        return $page;
    }

    // Return empty object as fallback
    return (object) $pageSvc->getEmptyEntry();
}

// =========================================================
// HELPER: Handle redirects
// =========================================================
function _seo_suite_handle_redirects(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        return;
    }
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $current     = SeoUrlHelper::currentPath();
    $svc         = new RedirectService();
    $redirect    = $svc->findRedirect($requestPath) ?: ($current !== $requestPath ? $svc->findRedirect($current) : null);
    if (!$redirect) {
        return;
    }

    $target = trim((string)$redirect->target_url);
    if (!RedirectService::isSafeTarget($target)) {
        return;
    }
    $targetPath = parse_url($target, PHP_URL_PATH) ?: '/';
    $sameHost   = $target[0] === '/' || strcasecmp((string)parse_url($target, PHP_URL_HOST), (string)($_SERVER['HTTP_HOST'] ?? '')) === 0;
    if ($sameHost && in_array(rtrim($targetPath, '/'), [rtrim($requestPath, '/'), rtrim($current, '/')], true)) {
        return; // would loop
    }
    if ($target[0] === '/') {
        $target = SeoUrlHelper::baseUrl() . $target;
    }
    $svc->recordHit((int)$redirect->id);
    header('Location: ' . $target, true, (int)$redirect->redirect_type === 302 ? 302 : 301);
    exit;
}

// =========================================================
// HELPER: Strip tracking params
// =========================================================
function _seo_suite_strip_tracking_params(string $url): string
{
    $url = str_replace('&amp;', '&', $url);

    // Marketing/tracking params: never part of a page's canonical identity.
    $trackingParams = ['utm_source','utm_medium','utm_campaign','utm_term','utm_content',
                       'fbclid','gclid','ref','mc_cid','mc_eid','_ga'];
    $duplicateParams = ['language', 'seo_route'];
    $removeParams = array_flip(array_merge($trackingParams, $duplicateParams));

    $parsed = parse_url($url);
    if (empty($parsed['query'])) {
        return $url;
    }

    $pairs = explode('&', $parsed['query']);
    $kept = [];
    foreach ($pairs as $pair) {
        if ($pair === '') continue;
        $eqPos  = strpos($pair, '=');
        $rawKey = $eqPos === false ? $pair : substr($pair, 0, $eqPos);
        $key    = urldecode($rawKey);
        if (isset($removeParams[$key])) continue;
        $kept[] = $pair;
    }
    $newQuery = implode('&', $kept);

    $newUrl = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
    if (!empty($parsed['port'])) $newUrl .= ':' . $parsed['port'];
    $path    = $parsed['path'] ?? '/';
    $path    = preg_replace('#/{2,}#', '/', $path); // collapse accidental double slashes (e.g. corrupted REQUEST_URI)
    $newUrl .= $path;
    if ($newQuery !== '') $newUrl .= '?' . $newQuery;
    if (!empty($parsed['fragment'])) $newUrl .= '#' . $parsed['fragment'];
    return $newUrl;
}

// =========================================================
// HELPER: Derive a page-specific title from the URL path
// Used only when a page has no record of its own.
// =========================================================
function _seo_suite_derive_title_from_path(string $requestPath): string
{
    $segments = array_values(array_filter(explode('/', $requestPath)));
    if (empty($segments)) {
        return 'Home';
    }
    $last = end($segments);
    $last = preg_replace('/\.(php|html?)$/i', '', $last);
    $last = str_replace(['-', '_'], ' ', $last);
    $last = trim($last);
    if ($last === '') {
        return 'Home';
    }
    return ucwords($last);
}

// =========================================================
// HELPER: Generate a fallback meta description
// Used whenever a page's seo_pages row has no meta_description set - i.e.
// every page scanAndImport() ever auto-created, since that scan only ever
// pulls a title. Pulls real KB article / announcement body text where
// available; otherwise builds a per-page-type templated description from
// the page's own title so each page still gets a distinct description.
// =========================================================
function _seo_suite_generate_fallback_description(object $seoPge, string $title, string $companyName, SettingsHelper $settings): string
{
    $type = $seoPge->page_type ?? '';
    $id   = (int)($seoPge->page_id ?? 0);

    try {
        if ($type === 'kb_article' && $id) {
            $article = Capsule::table('tblknowledgebase')->where('id', $id)->select(['article'])->first();
            if ($article && !empty($article->article)) {
                $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($article->article, ENT_QUOTES, 'UTF-8'))));
                if ($text !== '') {
                    return _seo_suite_truncate_description($text);
                }
            }
        } elseif ($type === 'announcement' && $id) {
            $ann = Capsule::table('tblannouncements')->where('id', $id)->select(['text'])->first();
            if ($ann && !empty($ann->text)) {
                $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($ann->text, ENT_QUOTES, 'UTF-8'))));
                if ($text !== '') {
                    return _seo_suite_truncate_description($text);
                }
            }
        }
    } catch (\Throwable $e) {
        // Fall through to the templated description below - never break the page.
    }

    // Per-page-type template, built from this page's own title so it
    // doesn't collapse into one identical description sitewide.
    $templates = [
        'product_group' => 'Browse our %1$s plans and find the right fit for you at %2$s.',
        'kb_category'   => 'Help articles and guides about %1$s from the %2$s knowledge base.',
        'kb_article'    => '%1$s - a help guide from the %2$s knowledge base.',
        'announcement'  => 'Read the latest update from %2$s: %1$s.',
        'homepage'      => '%2$s - %1$s.',
    ];
    if (isset($templates[$type]) && $title) {
        return sprintf($templates[$type], $title, $companyName);
    }

    // A sitewide default still wins for anything else (e.g. cart/system
    // pages) if the admin has explicitly configured one.
    $siteDefault = $settings->get('default_meta_desc', '');
    if ($siteDefault) {
        return $siteDefault;
    }

    if ($title) {
        return trim($title . ' | ' . $companyName);
    }
    return $companyName;
}

// =========================================================
// HELPER: Truncate generated description text to a search-friendly length
// =========================================================
function _seo_suite_truncate_description(string $text, int $maxLen = 160): string
{
    if (mb_strlen($text) <= $maxLen) {
        return $text;
    }
    $truncated = mb_substr($text, 0, $maxLen - 1);
    $lastSpace = mb_strrpos($truncated, ' ');
    if ($lastSpace !== false && $lastSpace > 0) {
        $truncated = mb_substr($truncated, 0, $lastSpace);
    }
    return rtrim($truncated, " .,;:-") . '...';
}

// =========================================================
// HELPER: map a WHMCS route to its record
// =========================================================
function _seo_suite_resolve_route(string $path, SeoPageService $pageSvc): ?object
{
    try {
        $p = rtrim($path, '/');
        if ($p === '') {
            return $pageSvc->getByPageRef('homepage', 0) ?: null;
        }
        if (preg_match('#^/knowledgebase/(\d+)/[^/]+\.html$#', $p, $m)) {
            return _seo_suite_record_or_virtual($pageSvc, 'kb_article', (int)$m[1]);
        }
        if (preg_match('#^/knowledgebase/(\d+)(?:/[^/]*)?$#', $p, $m)) {
            return _seo_suite_record_or_virtual($pageSvc, 'kb_category', (int)$m[1]);
        }
        if (preg_match('#^/announcements/(\d+)(?:/|$)#', $p, $m)) {
            return _seo_suite_record_or_virtual($pageSvc, 'announcement', (int)$m[1]);
        }
        if (preg_match('#^/store/([^/]+)$#', $p, $m)) {
            $gid = Capsule::table('tblproductgroups')->where('slug', $m[1])->value('id');
            return $gid ? _seo_suite_record_or_virtual($pageSvc, 'product_group', (int)$gid) : null;
        }
    } catch (\Throwable $e) {
        // never break the page
    }
    return null;
}

// =========================================================
// HELPER: stored record, or one made from the item's own title
// =========================================================
function _seo_suite_record_or_virtual(SeoPageService $pageSvc, string $type, int $id): ?object
{
    $rec = $pageSvc->getByPageRef($type, $id);
    if ($rec) {
        return $rec;
    }
    $title = '';
    try {
        switch ($type) {
            case 'kb_article':    $title = (string)Capsule::table('tblknowledgebase')->where('id', $id)->value('title'); break;
            case 'kb_category':   $title = (string)Capsule::table('tblknowledgebasecats')->where('id', $id)->value('name'); break;
            case 'announcement':  $title = (string)Capsule::table('tblannouncements')->where('id', $id)->value('title'); break;
            case 'product_group': $title = (string)Capsule::table('tblproductgroups')->where('id', $id)->value('name'); break;
        }
    } catch (\Throwable $e) {
        // keep empty title
    }
    $v = (object)$pageSvc->getEmptyEntry();
    $v->page_type  = $type;
    $v->page_id    = $id;
    $v->meta_title = $title;
    return $v;
}

// =========================================================
// HOOK: page title, through WHMCS's own {$pagetitle}
// =========================================================
add_hook('ClientAreaPage', 5, function ($vars) {
    try {
        $pageSvc = new SeoPageService();
        $rec = _seo_suite_find_page_record($vars, $pageSvc, new SettingsHelper());
        if (empty($rec->page_type)) {
            return [];
        }
        $type    = (string)$rec->page_type;
        $id      = (int)($rec->page_id ?? 0);
        if (in_array($type, SitemapService::ROUTED_TYPES, true) && SitemapService::realPathFor($type, $id, $rec) === null) {
            return [];
        }
        $meta    = trim((string)($rec->meta_title ?? ''));
        $company = trim((string)($GLOBALS['CONFIG']['CompanyName'] ?? ''));
        if ($meta === $company) {
            $meta = '';
        }
        switch ($type) {
            case 'kb_article':
                return []; // WHMCS themes print the article title themselves
            case 'kb_category':
                $name = trim((string)Capsule::table('tblknowledgebasecats')->where('id', $id)->value('name'));
                $t = $meta !== '' ? $meta : $name;
                return $t !== '' ? ['pagetitle' => $t . ' - Knowledgebase'] : [];
            case 'announcement':
                $name = trim((string)Capsule::table('tblannouncements')->where('id', $id)->value('title'));
                $t = $meta !== '' ? $meta : $name;
                return $t !== '' ? ['pagetitle' => $t] : [];
            case 'product_group':
                $g = Capsule::table('tblproductgroups')->where('id', $id)->first();
                if (!$g || (int)($g->hidden ?? 0) === 1) {
                    return [];
                }
                $name = trim((string)$g->name);
                $tag  = trim((string)($g->tagline ?? ''));
                if ($meta !== '' && $meta !== $name) {
                    return ['pagetitle' => $meta];
                }
                return ['pagetitle' => ($tag !== '' && $tag !== $name) ? "$name - $tag" : $name];
            case 'homepage':
            case 'static':
            case 'custom':
                return $meta !== '' ? ['pagetitle' => $meta] : [];
        }
    } catch (\Throwable $e) {
        // never break the page
    }
    return [];
});
