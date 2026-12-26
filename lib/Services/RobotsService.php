<?php
/**
 * Robots.txt Service - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

class RobotsService
{
    private string $robotsPath;
    private string $backupPath;
    private SettingsHelper $settings;

    public function __construct()
    {
        $this->robotsPath = ROOTDIR . '/robots.txt';
        $this->backupPath = ROOTDIR . '/robots.txt.seo_backup';
        if (!class_exists('SettingsHelper')) {
            require_once SEO_SUITE_PATH . '/lib/Helpers/SettingsHelper.php';
        }
        $this->settings = new SettingsHelper();
    }

    /**
     * Get current robots.txt content
     */
    public function getContent(): string
    {
        if (file_exists($this->robotsPath)) {
            return file_get_contents($this->robotsPath);
        }

        return $this->settings->get('robots_txt_content', $this->getDefault());
    }

    /**
     * Get backup content
     */
    public function getBackup(): ?string
    {
        if (file_exists($this->backupPath)) {
            return file_get_contents($this->backupPath);
        }
        return null;
    }

    /**
     * Save robots.txt
     */
    public function save(string $content): bool
    {
        // Create backup of existing file
        if (file_exists($this->robotsPath)) {
            copy($this->robotsPath, $this->backupPath);
        }

        // Save to settings as fallback
        $this->settings->set('robots_txt_content', $content);

        // Write to file
        $result = file_put_contents($this->robotsPath, $content);

        return $result !== false;
    }

    /**
     * Restore from backup
     */
    public function restore(): bool
    {
        if (!file_exists($this->backupPath)) {
            return false;
        }

        return copy($this->backupPath, $this->robotsPath);
    }

    /**
     * Validate robots.txt syntax
     */
    public function validate(string $content): array
    {
        $errors = [];
        $lines  = explode("\n", $content);
        $hasUserAgent = false;

        foreach ($lines as $lineNum => $line) {
            $line = trim($line);
            if (empty($line) || $line[0] === '#') {
                continue;
            }

            if (!preg_match('/^(User-agent|Allow|Disallow|Sitemap|Crawl-delay|Host):/i', $line)) {
                $errors[] = "Line " . ($lineNum + 1) . ": Unknown directive: " . htmlspecialchars($line);
            }

            if (stripos($line, 'User-agent:') !== false) {
                $hasUserAgent = true;
            }
        }

        if (!$hasUserAgent) {
            $errors[] = 'No User-agent directive found. A valid robots.txt should have at least one User-agent directive.';
        }

        return $errors;
    }

    /**
     * Get default robots.txt content
     */
    public function getDefault(): string
    {
        $sitemapUrl = isset($GLOBALS['CONFIG']['SystemURL'])
            ? rtrim($GLOBALS['CONFIG']['SystemURL'], '/') . '/sitemap.xml'
            : '/sitemap.xml';

        return "User-agent: *\n"
            . "Allow: /\n"
            . "Disallow: /clientarea.php\n"
            . "Disallow: /modules/\n"
            . "Disallow: /crons/\n"
            . "\n"
            . "# Sitemap\n"
            . "Sitemap: {$sitemapUrl}\n";
    }

    /**
     * Check if robots.txt file is writable
     */
    public function isWritable(): bool
    {
        if (file_exists($this->robotsPath)) {
            return is_writable($this->robotsPath);
        }
        return is_writable(ROOTDIR);
    }
}
