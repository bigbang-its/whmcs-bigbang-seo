<?php
/**
 * BIGBANG SEO - Enterprise SEO Management Addon
 *
 * @author     BIGBANG ITS <https://its.ae>
 * @version    1.1.0
 * @license    MIT
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

defined('SEO_SUITE_VERSION') || define('SEO_SUITE_VERSION', '1.1.0');
defined('SEO_SUITE_PATH') || define('SEO_SUITE_PATH', __DIR__);

/**
 * Addon module configuration
 */
function seo_suite_config(): array
{
    return [
        'name'        => 'BIGBANG SEO',
        'description' => 'Titles, descriptions, canonical URLs, sitemap, redirects and structured data for WHMCS. Free and open source, by BIGBANG ITS. Settings are inside the module.',
        'version'     => SEO_SUITE_VERSION,
        'author'      => 'BIGBANG ITS',
        'fields'      => [],
    ];
}

/**
 * Addon activation - create database tables
 */
function seo_suite_activate(): array
{
    try {
        _seo_suite_create_tables();
        _seo_suite_seed_defaults();
        return ['status' => 'success', 'description' => 'BIGBANG SEO activated successfully.'];
    } catch (\Exception $e) {
        return ['status' => 'error', 'description' => 'Activation failed: ' . $e->getMessage()];
    }
}

/**
 * Addon deactivation
 */
function seo_suite_deactivate(): array
{
    return ['status' => 'success', 'description' => 'BIGBANG SEO deactivated. Database tables preserved.'];
}

/**
 * Addon upgrade
 */
function seo_suite_upgrade($vars): void
{
    _seo_suite_create_tables();
    _seo_suite_seed_defaults();
}

/**
 * Admin area output
 */
function seo_suite_output(array $vars): void
{
    require_once SEO_SUITE_PATH . '/admin/controller.php';
    $controller = new SeoSuiteAdminController($vars);
    $controller->dispatch();
}

/**
 * Admin sidebar
 */
function seo_suite_sidebar(array $vars): string
{
    $baseUrl = $vars['modulelink'];
    $currentAction = $_GET['action'] ?? 'dashboard';

    $navItems = [
        'dashboard'   => ['icon' => 'tachometer', 'label' => 'Dashboard'],
        'pages'       => ['icon' => 'file-text', 'label' => 'SEO Pages'],
        'redirects'   => ['icon' => 'exchange', 'label' => 'Redirects'],
        'sitemap'     => ['icon' => 'sitemap', 'label' => 'XML Sitemap'],
        'robots'      => ['icon' => 'robot', 'label' => 'Robots.txt'],
        'schema'      => ['icon' => 'code', 'label' => 'Schema.org'],
        'audit'       => ['icon' => 'search', 'label' => 'SEO Audit'],
        'headcode'    => ['icon' => 'tag', 'label' => 'Head Code'],
        'hreflang'    => ['icon' => 'language', 'label' => 'hreflang'],
        'settings'    => ['icon' => 'cog', 'label' => 'Settings'],
    ];

    $html = '<ul class="nav nav-pills nav-stacked">';
    foreach ($navItems as $action => $item) {
        $active = ($currentAction === $action) ? ' class="active"' : '';
        $html .= sprintf(
            '<li%s><a href="%s&action=%s"><i class="fa fa-%s fa-fw"></i> %s</a></li>',
            $active,
            $baseUrl,
            $action,
            $item['icon'],
            $item['label']
        );
    }
    $html .= '</ul>';

    return $html;
}

/**
 * Create all database tables
 */
function _seo_suite_create_tables(): void
{
    $pdo = Capsule::connection()->getPdo();

    $tables = [
        "CREATE TABLE IF NOT EXISTS `seo_pages` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `page_type` VARCHAR(50) NOT NULL,
            `page_id` INT UNSIGNED DEFAULT NULL,
            `slug` VARCHAR(500) NOT NULL DEFAULT '',
            `meta_title` VARCHAR(255) DEFAULT NULL,
            `meta_description` TEXT DEFAULT NULL,
            `meta_keywords` VARCHAR(500) DEFAULT NULL,
            `robots` VARCHAR(100) DEFAULT 'index,follow',
            `canonical_url` VARCHAR(500) DEFAULT NULL,
            `og_title` VARCHAR(255) DEFAULT NULL,
            `og_description` TEXT DEFAULT NULL,
            `og_image` VARCHAR(500) DEFAULT NULL,
            `twitter_card` VARCHAR(50) DEFAULT 'summary_large_image',
            `schema_type` VARCHAR(50) DEFAULT NULL,
            `schema_data` LONGTEXT DEFAULT NULL,
            `head_code` TEXT DEFAULT NULL,
            `noindex` TINYINT(1) DEFAULT 0,
            `nofollow` TINYINT(1) DEFAULT 0,
            `noarchive` TINYINT(1) DEFAULT 0,
            `nosnippet` TINYINT(1) DEFAULT 0,
            `sitemap_include` TINYINT(1) DEFAULT 1,
            `sitemap_priority` DECIMAL(2,1) DEFAULT 0.5,
            `sitemap_changefreq` VARCHAR(20) DEFAULT 'weekly',
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_slug` (`slug`(255)),
            KEY `idx_page_type` (`page_type`),
            KEY `idx_page_id` (`page_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `seo_redirects` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `source_url` VARCHAR(500) NOT NULL,
            `target_url` VARCHAR(500) NOT NULL,
            `redirect_type` SMALLINT UNSIGNED DEFAULT 301,
            `hits` INT UNSIGNED DEFAULT 0,
            `last_hit` TIMESTAMP NULL DEFAULT NULL,
            `is_regex` TINYINT(1) DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `notes` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_source` (`source_url`(255)),
            KEY `idx_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `seo_settings` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(100) NOT NULL UNIQUE,
            `setting_value` LONGTEXT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `seo_sitemaps` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `url` VARCHAR(1000) NOT NULL,
            `page_type` VARCHAR(50) DEFAULT NULL,
            `priority` DECIMAL(2,1) DEFAULT 0.5,
            `changefreq` VARCHAR(20) DEFAULT 'weekly',
            `last_modified` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_page_type` (`page_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `seo_hreflang` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `page_id` INT UNSIGNED NOT NULL,
            `page_type` VARCHAR(50) NOT NULL,
            `lang_code` VARCHAR(10) NOT NULL,
            `url` VARCHAR(500) NOT NULL,
            `is_default` TINYINT(1) DEFAULT 0,
            KEY `idx_page` (`page_id`, `page_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `seo_schema` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `scope` VARCHAR(20) DEFAULT 'global',
            `page_id` INT UNSIGNED DEFAULT NULL,
            `page_type` VARCHAR(50) DEFAULT NULL,
            `schema_type` VARCHAR(50) NOT NULL,
            `schema_json` LONGTEXT NOT NULL,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
}

/**
 * Seed default settings
 */
function _seo_suite_seed_defaults(): void
{
    // Only fill in what is missing: activating again must never reset saved settings.
    $defaults = [
        'enable_sitemap'     => 'yes',
        'enable_schema'      => 'yes',
        'enable_og_tags'     => 'yes',
        'title_separator'    => ' | ',
        'default_meta_title' => '{title}{separator}{company}',
        'indexed_languages'  => '',
        'global_head_code'   => '',
    ];

    foreach ($defaults as $key => $value) {
        if (!Capsule::table('seo_settings')->where('setting_key', $key)->exists()) {
            Capsule::table('seo_settings')->insert(['setting_key' => $key, 'setting_value' => $value]);
        }
    }
}
