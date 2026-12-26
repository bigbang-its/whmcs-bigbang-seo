<?php
/**
 * Admin Controller - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once SEO_SUITE_PATH . '/lib/Helpers/UrlHelper.php';
require_once SEO_SUITE_PATH . '/lib/Services/SeoPageService.php';
require_once SEO_SUITE_PATH . '/lib/Services/RedirectService.php';
require_once SEO_SUITE_PATH . '/lib/Services/SitemapService.php';
require_once SEO_SUITE_PATH . '/lib/Services/RobotsService.php';
require_once SEO_SUITE_PATH . '/lib/Services/SchemaService.php';
require_once SEO_SUITE_PATH . '/lib/Services/AuditService.php';
require_once SEO_SUITE_PATH . '/lib/Services/HreflangService.php';
require_once SEO_SUITE_PATH . '/lib/Helpers/SettingsHelper.php';
require_once SEO_SUITE_PATH . '/lib/Helpers/SecurityHelper.php';

use WHMCS\Database\Capsule;

class SeoSuiteAdminController
{
    private array $vars;
    private string $moduleLink;
    private SecurityHelper $security;
    private SettingsHelper $settings;

    public function __construct(array $vars)
    {
        $this->vars       = $vars;
        $this->moduleLink = $vars['modulelink'];
        $this->security   = new SecurityHelper();
        $this->settings   = new SettingsHelper();
    }

    public function dispatch(): void
    {
        $action = $_GET['action'] ?? 'dashboard';

        $allowedActions = [
            'dashboard', 'pages', 'pages_edit', 'pages_save', 'pages_delete',
            'pages_bulk', 'pages_scan', 'redirects', 'redirects_save', 'redirects_delete',
            'redirects_bulk', 'sitemap', 'sitemap_generate', 'sitemap_settings',
            'robots', 'robots_save', 'schema', 'schema_save', 'schema_delete',
            'audit', 'audit_run', 'headcode', 'headcode_save',
            'hreflang', 'hreflang_save', 'hreflang_delete',
            'settings', 'settings_save',
            'ajax_check_slug',
        ];

        if (!in_array($action, $allowedActions, true)) {
            $action = 'dashboard';
        }

        // Actions that return pure JSON - must NOT output any HTML
        $jsonActions = [
            'pages_scan', 'sitemap_generate', 'audit_run',
            'ajax_check_slug',
        ];
        $isJsonAction = in_array($action, $jsonActions, true);

        // Everything that changes data must be a POST with the token of this session
        $readOnly = [
            'dashboard', 'pages', 'pages_edit', 'redirects', 'sitemap', 'robots', 'schema',
            'audit', 'headcode', 'hreflang', 'settings', 'ajax_check_slug',
        ];
        $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        $sent   = $_POST['seo_token'] ?? '';
        if (($isPost || !in_array($action, $readOnly, true))
            && !($isPost && is_string($sent) && $this->security->verifyCsrfToken($sent))) {
            if ($isJsonAction) {
                $this->renderJson(['success' => false, 'error' => 'Invalid security token. Reload the page and try again.']);
            }
            $this->renderError('Invalid security token. Go back, reload the page and try again.');
            return;
        }

        // Only load HTML assets for non-JSON actions
        if (!$isJsonAction) {
            $this->loadAssets();
        }

        // Dispatch
        $method = 'action' . str_replace('_', '', ucwords($action, '_'));
        if (method_exists($this, $method)) {
            $this->$method();
        } else {
            $this->actionDashboard();
        }
    }

    // =========================================================
    // DASHBOARD
    // =========================================================
    private function actionDashboard(): void
    {
        $auditSvc   = new AuditService();
        $sitemapSvc = new SitemapService();
        $pageSvc    = new SeoPageService();

        $stats = [
            'total_pages'        => $pageSvc->getTotalPages(),
            'indexed_pages'      => $pageSvc->getIndexedCount(),
            'noindex_pages'      => $pageSvc->getNoindexCount(),
            'missing_meta'       => $auditSvc->countMissingMeta(),
            'missing_desc'       => $auditSvc->countMissingDesc(),
            'duplicate_titles'   => $auditSvc->countDuplicateTitles(),
            'duplicate_descs'    => $auditSvc->countDuplicateDescs(),
            'total_redirects'    => Capsule::table('seo_redirects')->where('is_active', 1)->count(),
            'sitemap_last_gen'   => $this->settings->get('sitemap_last_generated'),
            'sitemap_url_count'  => Capsule::table('seo_sitemaps')->count(),
            'seo_score'          => $auditSvc->calculateScore(),
        ];

        $topIssues  = $auditSvc->getTopIssues();

        $this->render('dashboard', compact('stats', 'topIssues'));
    }

    // =========================================================
    // SEO PAGES
    // =========================================================
    private function actionPages(): void
    {
        $svc        = new SeoPageService();
        $search     = $this->security->sanitize($_GET['search'] ?? '');
        $typeFilter = $this->security->sanitize($_GET['type'] ?? '');
        $page       = max(1, (int)($_GET['p'] ?? 1));
        $perPage    = 20;

        $pages      = $svc->getPaginated($page, $perPage, $search, $typeFilter);
        $total      = $svc->getPaginatedCount($search, $typeFilter);
        $pageTypes  = $svc->getPageTypes();
        $csrfToken  = $this->security->getCsrfToken();

        $this->render('pages', compact('pages', 'total', 'page', 'perPage', 'pageTypes', 'search', 'typeFilter', 'csrfToken'));
    }

    private function actionPagesedit(): void
    {
        $svc   = new SeoPageService();
        $id    = (int)($_GET['id'] ?? 0);

        if ($id) {
            $obj   = $svc->getById($id);
            $entry = $obj ? (array) $obj : $svc->getEmptyEntry();
        } else {
            $entry = $svc->getEmptyEntry();
        }

        $csrfToken   = $this->security->getCsrfToken();
        $schemaTypes = SchemaService::SCHEMA_TYPES;
        $pageTypes   = SeoPageService::PAGE_TYPES;

        $this->render('pages_edit', compact('entry', 'id', 'csrfToken', 'schemaTypes', 'pageTypes'));
    }

    private function actionPagessave(): void
    {
        $svc  = new SeoPageService();
        $data = $this->security->sanitizeArray($_POST);
        $id   = (int)($data['id'] ?? 0);

        // an unticked box is not sent at all
        foreach (['noindex', 'nofollow', 'noarchive', 'nosnippet', 'sitemap_include'] as $box) {
            $data[$box] = empty($data[$box]) ? 0 : 1;
        }

        $errors = $svc->validate($data);
        if (!empty($errors)) {
            $obj         = $id ? $svc->getById($id) : null;
            $entry       = $obj ? array_merge((array)$obj, $data) : array_merge($svc->getEmptyEntry(), $data);
            $csrfToken   = $this->security->getCsrfToken();
            $schemaTypes = SchemaService::SCHEMA_TYPES;
            $pageTypes   = SeoPageService::PAGE_TYPES;
            $this->render('pages_edit', compact('entry', 'id', 'csrfToken', 'errors', 'schemaTypes', 'pageTypes'));
            return;
        }

        $saved = $id ? $svc->update($id, $data) : $svc->create($data);
        header('Location: ' . $this->moduleLink . '&action=pages&saved=1');
        exit;
    }

    private function actionPagesdelete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            (new SeoPageService())->delete($id);
        }
        header('Location: ' . $this->moduleLink . '&action=pages&deleted=1');
        exit;
    }

    private function actionPagesbulk(): void
    {
        $action  = $this->security->sanitize($_POST['bulk_action'] ?? '');
        $ids     = array_map('intval', (array)($_POST['ids'] ?? []));
        $svc     = new SeoPageService();

        if (!empty($ids)) {
            switch ($action) {
                case 'noindex':
                    $svc->bulkSetRobots($ids, ['noindex' => 1]);
                    break;
                case 'index':
                    $svc->bulkSetRobots($ids, ['noindex' => 0]);
                    break;
                case 'sitemap_include':
                    $svc->bulkSetSitemap($ids, 1);
                    break;
                case 'sitemap_exclude':
                    $svc->bulkSetSitemap($ids, 0);
                    break;
                case 'delete':
                    $svc->bulkDelete($ids);
                    break;
            }
        }
        header('Location: ' . $this->moduleLink . '&action=pages&bulk=1');
        exit;
    }

    private function actionPagesscan(): void
    {
        // Allow GET for this safe read+write action (no sensitive data risk)
        try {
            $svc     = new SeoPageService();
            $scanned = $svc->scanAndImport();
            $this->renderJson(['success' => true, 'imported' => $scanned]);
        } catch (\Exception $e) {
            $this->renderJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // =========================================================
    // REDIRECTS
    // =========================================================
    private function actionRedirects(): void
    {
        $svc       = new RedirectService();
        $page      = max(1, (int)($_GET['p'] ?? 1));
        $search    = $this->security->sanitize($_GET['search'] ?? '');
        $redirects = $svc->getPaginated($page, 20, $search);
        $total     = $svc->getPaginatedCount($search);
        $csrfToken = $this->security->getCsrfToken();

        $this->render('redirects', compact('redirects', 'total', 'page', 'search', 'csrfToken'));
    }

    private function actionRedirectssave(): void
    {
        $svc  = new RedirectService();
        $data = $this->security->sanitizeArray($_POST);
        $id   = (int)($data['id'] ?? 0);

        $errors = $svc->validate($data);
        if (!empty($errors)) {
            $this->renderError(implode(' ', $errors));
            return;
        }

        $id ? $svc->update($id, $data) : $svc->create($data);
        header('Location: ' . $this->moduleLink . '&action=redirects&saved=1');
        exit;
    }

    private function actionRedirectsdelete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            (new RedirectService())->delete($id);
        }
        header('Location: ' . $this->moduleLink . '&action=redirects&deleted=1');
        exit;
    }

    private function actionRedirectsbulk(): void
    {
        $action = $this->security->sanitize($_POST['bulk_action'] ?? '');
        $ids    = array_map('intval', (array)($_POST['ids'] ?? []));
        $svc    = new RedirectService();

        if (!empty($ids)) {
            match ($action) {
                'delete'   => $svc->bulkDelete($ids),
                'activate' => $svc->bulkSetActive($ids, 1),
                'deactivate' => $svc->bulkSetActive($ids, 0),
                default    => null,
            };
        }
        header('Location: ' . $this->moduleLink . '&action=redirects&bulk=1');
        exit;
    }

    // =========================================================
    // SITEMAP
    // =========================================================
    private function actionSitemap(): void
    {
        $svc           = new SitemapService();
        $lastGen       = $this->settings->get('sitemap_last_generated');
        $urlCount      = Capsule::table('seo_sitemaps')->count();
        // Load ALL sitemap URLs for categorized display
        $sitemapUrls   = Capsule::table('seo_sitemaps')
            ->orderBy('page_type')
            ->orderBy('priority', 'desc')
            ->get()
            ->toArray();
        $csrfToken     = $this->security->getCsrfToken();
        $sitemapConfig = $svc->getConfig();

        $this->render('sitemap', compact('lastGen', 'urlCount', 'sitemapUrls', 'csrfToken', 'sitemapConfig'));
    }

    private function actionSitemapgenerate(): void
    {
        try {
            $count = (new SitemapService())->generate();
            $this->renderJson(['success' => true, 'count' => $count, 'message' => "Sitemap generated with {$count} URLs."]);
        } catch (\Throwable $e) {
            $this->renderJson(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    private function actionSitemapsettings(): void
    {
        $data = $this->security->sanitizeArray($_POST);
        (new SitemapService())->saveConfig($data);
        header('Location: ' . $this->moduleLink . '&action=sitemap&saved=1');
        exit;
    }

    // =========================================================
    // ROBOTS.TXT
    // =========================================================
    private function actionRobots(): void
    {
        $svc       = new RobotsService();
        $content   = $svc->getContent();
        $backup    = $svc->getBackup();
        $csrfToken = $this->security->getCsrfToken();

        $this->render('robots', compact('content', 'backup', 'csrfToken'));
    }

    private function actionRobotssave(): void
    {
        $content = is_string($_POST['robots_content'] ?? null) ? $_POST['robots_content'] : '';
        $svc     = new RobotsService();

        $errors = $svc->validate($content);
        if (!empty($errors)) {
            $backup    = $svc->getBackup();
            $csrfToken = $this->security->getCsrfToken();
            $this->render('robots', compact('content', 'backup', 'csrfToken', 'errors'));
            return;
        }

        if (!$svc->save($content)) {
            $this->renderError('robots.txt could not be written. Check that the WHMCS folder is writable.');
            return;
        }
        header('Location: ' . $this->moduleLink . '&action=robots&saved=1');
        exit;
    }

    // =========================================================
    // SCHEMA.ORG
    // =========================================================
    private function actionSchema(): void
    {
        $svc       = new SchemaService();
        $schemas   = $svc->getAll();
        $csrfToken = $this->security->getCsrfToken();

        $this->render('schema', compact('schemas', 'csrfToken'));
    }

    private function actionSchemasave(): void
    {
        $data      = $this->security->sanitizeArray($_POST);
        $id        = (int)($data['id'] ?? 0);
        $svc       = new SchemaService();

        $errors = $svc->validate($data);
        if (!empty($errors)) {
            $this->renderError(implode(' ', $errors));
            return;
        }

        $id ? $svc->update($id, $data) : $svc->create($data);
        header('Location: ' . $this->moduleLink . '&action=schema&saved=1');
        exit;
    }

    private function actionSchemadelete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            (new SchemaService())->delete($id);
        }
        header('Location: ' . $this->moduleLink . '&action=schema&deleted=1');
        exit;
    }

    // =========================================================
    // SEO AUDIT
    // =========================================================
    private function actionAudit(): void
    {
        $svc             = new AuditService();
        $report          = $svc->getLastReport();
        $score           = $svc->calculateScore();
        $csrfToken       = $this->security->getCsrfToken();
        $dupTitlePages   = $svc->getDuplicateTitlePages();
        $dupDescPages    = $svc->getDuplicateDescPages();
        $missingMetaPages= $svc->getMissingMetaPages(20);
        $missingDescPages= $svc->getMissingDescPages(20);

        $this->render('audit', compact(
            'report', 'score', 'csrfToken',
            'dupTitlePages', 'dupDescPages',
            'missingMetaPages', 'missingDescPages'
        ));
    }

    private function actionAuditrun(): void
    {
        $svc    = new AuditService();
        $report = $svc->runFullAudit();
        $this->renderJson(['success' => true, 'report' => $report]);
    }

    // =========================================================
    // HEAD CODE INJECTION
    // =========================================================
    private function actionHeadcode(): void
    {
        $globalCode = $this->settings->get('global_head_code');
        $csrfToken  = $this->security->getCsrfToken();

        $this->render('headcode', compact('globalCode', 'csrfToken'));
    }

    private function actionHeadcodesave(): void
    {
        $code = $_POST['global_head_code'] ?? '';
        $this->settings->set('global_head_code', $code);
        header('Location: ' . $this->moduleLink . '&action=headcode&saved=1');
        exit;
    }

    // =========================================================
    // HREFLANG
    // =========================================================
    private function actionHreflang(): void
    {
        $svc       = new HreflangService();
        $entries   = $svc->getAll();
        $csrfToken = $this->security->getCsrfToken();

        $this->render('hreflang', compact('entries', 'csrfToken'));
    }

    private function actionHreflangsave(): void
    {
        $data = $this->security->sanitizeArray($_POST);
        $id   = (int)($data['id'] ?? 0);
        $svc  = new HreflangService();

        $id ? $svc->update($id, $data) : $svc->create($data);
        header('Location: ' . $this->moduleLink . '&action=hreflang&saved=1');
        exit;
    }

    private function actionHreflangdelete(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            (new HreflangService())->delete($id);
        }
        header('Location: ' . $this->moduleLink . '&action=hreflang&deleted=1');
        exit;
    }

    // =========================================================
    // SETTINGS
    // =========================================================
    private function actionSettings(): void
    {
        $allSettings = $this->settings->getAll();
        $csrfToken   = $this->security->getCsrfToken();

        $this->render('settings', compact('allSettings', 'csrfToken'));
    }

    private function actionSettingssave(): void
    {
        $data    = $this->security->sanitizeArray($_POST);
        $allowed = [
            'canonical_domain', 'title_separator', 'default_meta_title', 'default_meta_desc', 'indexed_languages',
            'enable_sitemap', 'enable_schema', 'enable_og_tags', 'og_default_image',
        ];
        if (isset($_POST['title_separator']) && is_string($_POST['title_separator'])) {
            $data['title_separator'] = strip_tags($_POST['title_separator']); // its spaces matter
        }
        if (!empty($data['canonical_domain']) && !preg_match('#^https?://[^/\s]+#i', $data['canonical_domain'])) {
            $this->renderError('The canonical domain must start with http:// or https://.');
            return;
        }
        foreach ($allowed as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $this->settings->set($key, $data[$key]);
            }
        }
        header('Location: ' . $this->moduleLink . '&action=settings&saved=1');
        exit;
    }

    // =========================================================
    // AJAX ENDPOINTS
    // =========================================================
    private function actionAjaxcheckslug(): void
    {
        $slug      = $this->security->sanitize($_GET['slug'] ?? '');
        $excludeId = (int)($_GET['exclude'] ?? 0);
        $svc       = new SeoPageService();
        $exists    = $svc->slugExists($slug, $excludeId);

        $this->renderJson(['available' => !$exists]);
    }

    // =========================================================
    // HELPERS
    // =========================================================
    private function render(string $template, array $data = []): void
    {
        extract($data);
        $moduleLink = $this->moduleLink;
        $csrfToken  = $this->security->getCsrfToken();
        $tplFile    = SEO_SUITE_PATH . '/templates/admin/' . $template . '.php';

        if (!file_exists($tplFile)) {
            echo '<div class="alert alert-danger">Template not found: ' . htmlspecialchars($template) . '</div>';
            return;
        }

        echo '<script>window.seoSuiteToken = ' . json_encode($csrfToken) . ';</script>';
        echo '<div id="seo-suite-wrapper">';
        include $tplFile;
        echo '</div>';
    }

    private function renderJson(array $data): void
    {
        // Clear any buffered output (WHMCS may buffer HTML wrappers)
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function renderError(string $message): void
    {
        echo '<div class="alert alert-danger"><i class="fa fa-times-circle"></i> ' . htmlspecialchars($message) . '</div>';
    }

    private function loadAssets(): void
    {
        $assetUrl = SeoUrlHelper::baseUrl() . '/modules/addons/seo_suite/assets';
        echo '<link rel="stylesheet" href="' . $assetUrl . '/css/seo_suite.css?v=' . SEO_SUITE_VERSION . '">';
        echo '<script src="' . $assetUrl . '/js/seo_suite.js?v=' . SEO_SUITE_VERSION . '"></script>';
    }
}
