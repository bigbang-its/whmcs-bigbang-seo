<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-settings">
    <div class="seo-page-header">
        <h2><i class="fa fa-cog"></i> SEO Settings</h2>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Settings saved successfully.</div><?php endif; ?>

    <form method="post" action="<?= $moduleLink ?>&action=settings_save">
        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="row">
            <div class="col-md-8">

                <!-- General -->
                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-globe"></i> General Settings</h3></div>
                    <div class="seo-panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Canonical Domain</label>
                                    <input type="text" name="canonical_domain" class="form-control"
                                           value="<?= htmlspecialchars($allSettings['canonical_domain'] ?? '') ?>"
                                           placeholder="https://www.yourdomain.com">
                                    <small class="text-muted">No trailing slash. Leave empty to use the WHMCS System URL.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Title Separator</label>
                                    <input type="text" name="title_separator" class="form-control"
                                           value="<?= htmlspecialchars($allSettings['title_separator'] ?? ' | ') ?>"
                                           maxlength="10">
                                    <small class="text-muted">Between page title and company name.</small>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Default Meta Title Template</label>
                            <input type="text" name="default_meta_title" class="form-control"
                                   value="<?= htmlspecialchars($allSettings['default_meta_title'] ?? '{title}{separator}{company}') ?>">
                            <small class="text-muted">Placeholders: <code>{title}</code>, <code>{company}</code>, <code>{separator}</code></small>
                        </div>
                        <div class="form-group">
                            <label>Default Meta Description</label>
                            <textarea name="default_meta_desc" class="form-control" rows="2"
                                      placeholder="Global fallback description..."><?= htmlspecialchars($allSettings['default_meta_desc'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Languages to index</label>
                            <input type="text" name="indexed_languages" class="form-control"
                                   value="<?= htmlspecialchars($allSettings['indexed_languages'] ?? '') ?>"
                                   placeholder="english, arabic">
                            <small class="text-muted">WHMCS language names, separated by commas. Pages opened with <code>?language=</code> in any other language are set to noindex. Leave empty to index all.</small>
                        </div>
                    </div>
                </div>

                <!-- Features -->
                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-toggle-on"></i> Feature Toggles</h3></div>
                    <div class="seo-panel-body">
                        <div class="row">
                            <?php $features = [
                                'enable_sitemap'   => ['label'=>'XML Sitemap','desc'=>'Auto-generate sitemap.xml'],
                                'enable_schema'    => ['label'=>'Schema.org','desc'=>'Inject JSON-LD structured data'],
                                'enable_og_tags'   => ['label'=>'OpenGraph Tags','desc'=>'Social sharing meta tags'],
                            ]; ?>
                            <?php foreach ($features as $key => $feat): ?>
                            <div class="col-md-6">
                                <div class="seo-feature-toggle">
                                    <label class="seo-toggle-label">
                                        <div class="seo-toggle-info">
                                            <strong><?= htmlspecialchars($feat['label']) ?></strong>
                                            <small class="text-muted"><?= htmlspecialchars($feat['desc']) ?></small>
                                        </div>
                                        <input type="hidden" name="<?= $key ?>" value="no">
                                        <input type="checkbox" name="<?= $key ?>" value="yes" class="seo-toggle-input"
                                               <?= ($allSettings[$key] ?? 'yes') === 'yes' ? 'checked' : '' ?>>
                                        <span class="seo-toggle-switch"></span>
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Social / OG -->
                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-share-alt"></i> Social / OpenGraph Settings</h3></div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label>Default OG Image URL</label>
                            <input type="text" name="og_default_image" class="form-control"
                                   value="<?= htmlspecialchars($allSettings['og_default_image'] ?? '') ?>"
                                   placeholder="https://yourdomain.com/social-image.jpg">
                            <small class="text-muted">Recommended: 1200×630px. Used when no per-page OG image is set.</small>
                        </div>
                    </div>
                </div>

            </div>

            <div class="col-md-4">
                <div class="seo-panel">
                    <div class="seo-panel-body">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="fa fa-save"></i> Save All Settings
                        </button>
                    </div>
                </div>

                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-info-circle"></i> Info</h3></div>
                    <div class="seo-panel-body">
                        <ul class="seo-note-list text-muted">
                            <li>Addon version: <strong><?= SEO_SUITE_VERSION ?></strong></li>
                            <li>WHMCS: <strong><?= htmlspecialchars($GLOBALS['CONFIG']['Version'] ?? '?') ?></strong></li>
                            <li>PHP: <strong><?= PHP_VERSION ?></strong></li>
                        </ul>
                        <hr>
                        <p class="text-muted"><small>Additional settings (sitemap config, robots.txt, schema) are managed in their respective sections.</small></p>
                    </div>
                </div>

                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-tools text-danger"></i> Maintenance</h3></div>
                    <div class="seo-panel-body">
                        <button type="button" class="btn btn-warning btn-block btn-sm mb-1" onclick="seoRescanPages()">
                            <i class="fa fa-refresh"></i> Re-scan &amp; Import Pages
                        </button>
                        <button type="button" class="btn btn-default btn-block btn-sm" onclick="seoRegenerateSitemapBtn()">
                            <i class="fa fa-sitemap"></i> Regenerate Sitemap
                        </button>
                        <div id="maint-result" class="mt-2"></div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function seoRescanPages() {
    if (!confirm('Scan WHMCS content and import missing SEO pages?')) return;
    document.getElementById('maint-result').innerHTML = '<div class="alert alert-info"><i class="fa fa-spinner fa-spin"></i> Scanning...</div>';
    $.post('<?= $moduleLink ?>&action=pages_scan', {seo_token: window.seoSuiteToken}, function(r) {
        document.getElementById('maint-result').innerHTML = '<div class="alert alert-success"><i class="fa fa-check"></i> Imported ' + (r.imported||0) + ' pages.</div>';
    });
}
function seoRegenerateSitemapBtn() {
    document.getElementById('maint-result').innerHTML = '<div class="alert alert-info"><i class="fa fa-spinner fa-spin"></i> Generating...</div>';
    $.post('<?= $moduleLink ?>&action=sitemap_generate', {seo_token: window.seoSuiteToken}, function(r) {
        document.getElementById('maint-result').innerHTML = '<div class="alert alert-success"><i class="fa fa-check"></i> ' + (r.message||'Done!') + '</div>';
    });
}
</script>
