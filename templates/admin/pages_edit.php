<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); }
$e = $entry;
$isNew = !$id;
?>

<div class="seo-page-edit">
    <div class="seo-page-header">
        <h2><i class="fa fa-<?= $isNew ? 'plus' : 'edit' ?>"></i> <?= $isNew ? 'Add SEO Page' : 'Edit SEO Page' ?></h2>
        <a href="<?= $moduleLink ?>&action=pages" class="btn btn-default btn-sm">
            <i class="fa fa-arrow-left"></i> Back to Pages
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- SERP Preview -->
    <div class="seo-serp-preview-box" id="serp-preview">
        <div class="serp-label"><i class="fa fa-google"></i> Google SERP Preview</div>
        <div class="serp-inner">
            <div class="serp-title" id="serp-title-preview"><?= htmlspecialchars($e['meta_title'] ?? 'Page Title') ?></div>
            <div class="serp-url" id="serp-url-preview"><?= htmlspecialchars(($e['slug'] ?? '/your-page/')) ?></div>
            <div class="serp-desc" id="serp-desc-preview"><?= htmlspecialchars($e['meta_description'] ?? 'Your meta description will appear here...') ?></div>
        </div>
    </div>

    <form method="post" action="<?= $moduleLink ?>&action=pages_save" id="seo-page-form">
        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="row">
            <!-- LEFT COLUMN -->
            <div class="col-md-8">

                <!-- Basic Info Panel -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-info-circle"></i> Page Information</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Page Type <span class="text-danger">*</span></label>
                                    <select name="page_type" class="form-control" required>
                                        <?php foreach (($pageTypes ?? SeoPageService::PAGE_TYPES) as $key => $label): ?>
                                            <option value="<?= htmlspecialchars($key) ?>" <?= ($e['page_type'] ?? '') === $key ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Page ID <small class="text-muted">(optional)</small></label>
                                    <input type="number" name="page_id" class="form-control"
                                           value="<?= (int)($e['page_id'] ?? 0) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="is_active" class="form-control">
                                        <option value="1" <?= ($e['is_active'] ?? 1) ? 'selected' : '' ?>>Active</option>
                                        <option value="0" <?= empty($e['is_active']) ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                Slug (URL Path)
                                <span id="slug-status" class="seo-slug-status"></span>
                            </label>
                            <div class="input-group">
                                <input type="text" name="slug" id="field-slug" class="form-control"
                                       value="<?= htmlspecialchars($e['slug'] ?? '') ?>"
                                       placeholder="/your-page-url/"
                                       <?= in_array($e['page_type'] ?? '', SeoPageService::WHMCS_TYPES, true) && !empty($id) ? 'readonly' : '' ?>
                                       oninput="seoUpdateFullUrl()">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-default" onclick="seoCheckSlug()">
                                        <i class="fa fa-check"></i> Check
                                    </button>
                                </span>
                            </div>
                            <div class="seo-full-url-preview" id="full-url-preview">
                                <?php
                                $fullUrl = SeoUrlHelper::url(SeoUrlHelper::baseUrl(), (string)($e['slug'] ?? ''), in_array($e['page_type'] ?? '', SitemapService::ROUTED_TYPES, true));
                                ?>
                                <i class="fa fa-link text-success"></i>
                                <a href="<?= htmlspecialchars($fullUrl) ?>" target="_blank" id="full-url-link" class="seo-url-preview-link">
                                    <?= htmlspecialchars($fullUrl) ?>
                                </a>
                            </div>
                            <small class="text-muted">Must start with / and match a page that exists. WHMCS sets the path of its own content.</small>
                        </div>
                    </div>
                </div>

                <!-- Meta Tags Panel -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-tags"></i> Meta Tags</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label>
                                Meta Title
                                <span class="seo-char-counter" id="title-counter">
                                    <span id="title-count"><?= strlen($e['meta_title'] ?? '') ?></span>/60
                                </span>
                            </label>
                            <input type="text" name="meta_title" id="field-meta-title" class="form-control seo-meta-input"
                                   value="<?= htmlspecialchars($e['meta_title'] ?? '') ?>"
                                   maxlength="255"
                                   placeholder="Enter page title for search engines..."
                                   oninput="seoUpdateCounters()">
                            <div class="seo-char-bar">
                                <div class="seo-char-fill" id="title-fill" style="width:<?= min(100, (strlen($e['meta_title'] ?? '')/60)*100) ?>%"></div>
                            </div>
                            <small class="text-muted">Optimal: 40-60 characters. Placeholders: {title}, {company}, {separator}</small>
                        </div>

                        <div class="form-group">
                            <label>
                                Meta Description
                                <span class="seo-char-counter" id="desc-counter">
                                    <span id="desc-count"><?= strlen($e['meta_description'] ?? '') ?></span>/160
                                </span>
                            </label>
                            <textarea name="meta_description" id="field-meta-desc" class="form-control seo-meta-input"
                                      rows="3" maxlength="500"
                                      placeholder="Describe this page for search engines..."
                                      oninput="seoUpdateCounters()"><?= htmlspecialchars($e['meta_description'] ?? '') ?></textarea>
                            <div class="seo-char-bar">
                                <div class="seo-char-fill" id="desc-fill" style="width:<?= min(100, (strlen($e['meta_description'] ?? '')/160)*100) ?>%"></div>
                            </div>
                            <small class="text-muted">Optimal: 120-160 characters.</small>
                        </div>

                        <div class="form-group">
                            <label>Meta Keywords <small class="text-muted">(optional)</small></label>
                            <input type="text" name="meta_keywords" class="form-control"
                                   value="<?= htmlspecialchars($e['meta_keywords'] ?? '') ?>"
                                   placeholder="keyword1, keyword2, keyword3">
                        </div>

                        <div class="form-group">
                            <label>Canonical URL <small class="text-muted">(leave empty to auto-generate)</small></label>
                            <input type="text" name="canonical_url" class="form-control"
                                   value="<?= htmlspecialchars($e['canonical_url'] ?? '') ?>"
                                   placeholder="https://yourdomain.com/page-url/">
                        </div>
                    </div>
                </div>

                <!-- Robots Panel -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-robot"></i> Robots Directives</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="seo-checkbox-group">
                                    <label class="seo-checkbox">
                                        <input type="checkbox" name="noindex" value="1" <?= !empty($e['noindex']) ? 'checked' : '' ?>>
                                        <span class="seo-checkbox-label">
                                            <strong>noindex</strong>
                                            <small>Prevent indexing in search engines</small>
                                        </span>
                                    </label>
                                    <label class="seo-checkbox">
                                        <input type="checkbox" name="nofollow" value="1" <?= !empty($e['nofollow']) ? 'checked' : '' ?>>
                                        <span class="seo-checkbox-label">
                                            <strong>nofollow</strong>
                                            <small>Don't follow links on this page</small>
                                        </span>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="seo-checkbox-group">
                                    <label class="seo-checkbox">
                                        <input type="checkbox" name="noarchive" value="1" <?= !empty($e['noarchive']) ? 'checked' : '' ?>>
                                        <span class="seo-checkbox-label">
                                            <strong>noarchive</strong>
                                            <small>No cached version in Google</small>
                                        </span>
                                    </label>
                                    <label class="seo-checkbox">
                                        <input type="checkbox" name="nosnippet" value="1" <?= !empty($e['nosnippet']) ? 'checked' : '' ?>>
                                        <span class="seo-checkbox-label">
                                            <strong>nosnippet</strong>
                                            <small>No description in results</small>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- OpenGraph Panel -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-share-alt"></i> Social / OpenGraph</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label>OG Title <small class="text-muted">(leave empty to use Meta Title)</small></label>
                            <input type="text" name="og_title" class="form-control"
                                   value="<?= htmlspecialchars($e['og_title'] ?? '') ?>"
                                   placeholder="Social sharing title...">
                        </div>
                        <div class="form-group">
                            <label>OG Description <small class="text-muted">(leave empty to use Meta Description)</small></label>
                            <textarea name="og_description" class="form-control" rows="2"
                                      placeholder="Social sharing description..."><?= htmlspecialchars($e['og_description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>OG Image URL</label>
                            <input type="text" name="og_image" class="form-control"
                                   value="<?= htmlspecialchars($e['og_image'] ?? '') ?>"
                                   placeholder="https://yourdomain.com/image.jpg">
                        </div>
                        <div class="form-group">
                            <label>Twitter Card Type</label>
                            <select name="twitter_card" class="form-control">
                                <option value="summary" <?= ($e['twitter_card'] ?? '') === 'summary' ? 'selected' : '' ?>>Summary</option>
                                <option value="summary_large_image" <?= (($e['twitter_card'] ?? 'summary_large_image') === 'summary_large_image') ? 'selected' : '' ?>>Summary Large Image</option>
                                <option value="app" <?= ($e['twitter_card'] ?? '') === 'app' ? 'selected' : '' ?>>App</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Schema Panel -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-code"></i> Schema.org JSON-LD</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label>Schema Type</label>
                            <select name="schema_type" class="form-control">
                                <option value="">None</option>
                                <?php foreach (($schemaTypes ?? SchemaService::SCHEMA_TYPES) as $k => $v): ?>
                                    <option value="<?= htmlspecialchars($k) ?>" <?= ($e['schema_type'] ?? '') === $k ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($v) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Custom Schema JSON <small class="text-muted">(optional, overrides auto-generated)</small></label>
                            <textarea name="schema_data" class="form-control seo-code-field" rows="6"
                                      placeholder='{"@context":"https://schema.org","@type":"Product","name":"..."}'><?= htmlspecialchars($e['schema_data'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Custom Head Code -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-code"></i> Custom Head Code</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label>Per-page head code injection <small class="text-muted">(HTML/scripts/meta tags)</small></label>
                            <textarea name="head_code" class="form-control seo-code-field" rows="4"
                                      placeholder="<!-- Your custom code here -->"><?= htmlspecialchars($e['head_code'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN -->
            <div class="col-md-4">

                <!-- Sitemap Settings -->
                <div class="seo-panel">
                    <div class="seo-panel-header">
                        <h3><i class="fa fa-sitemap"></i> Sitemap Settings</h3>
                    </div>
                    <div class="seo-panel-body">
                        <div class="form-group">
                            <label class="seo-checkbox">
                                <input type="checkbox" name="sitemap_include" value="1"
                                       <?= !empty($e['sitemap_include']) ? 'checked' : '' ?>>
                                Include in Sitemap
                            </label>
                        </div>
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="sitemap_priority" class="form-control">
                                <?php foreach (['1.0','0.9','0.8','0.7','0.6','0.5','0.4','0.3','0.2','0.1'] as $p): ?>
                                    <option value="<?= $p ?>" <?= number_format((float)($e['sitemap_priority'] ?? 0.5), 1) === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Change Frequency</label>
                            <select name="sitemap_changefreq" class="form-control">
                                <?php foreach (['always','hourly','daily','weekly','monthly','yearly','never'] as $f): ?>
                                    <option value="<?= $f ?>" <?= ($e['sitemap_changefreq'] ?? 'weekly') === $f ? 'selected' : '' ?>><?= ucfirst($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="seo-panel">
                    <div class="seo-panel-body">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="fa fa-save"></i> Save SEO Page
                        </button>
                        <a href="<?= $moduleLink ?>&action=pages" class="btn btn-default btn-block">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

<script>
var seoModuleLink = '<?= addslashes($moduleLink) ?>';

function seoUpdateCounters() {
    var title = document.getElementById('field-meta-title').value;
    var desc  = document.getElementById('field-meta-desc').value;

    // Title counter
    var tc = document.getElementById('title-count');
    if (tc) tc.textContent = title.length;
    var tf = document.getElementById('title-fill');
    if (tf) {
        var pct = Math.min(100, (title.length / 60) * 100);
        tf.style.width = pct + '%';
        tf.style.background = title.length > 60 ? '#e74c3c' : (title.length < 40 ? '#f39c12' : '#27ae60');
    }

    // Desc counter
    var dc = document.getElementById('desc-count');
    if (dc) dc.textContent = desc.length;
    var df = document.getElementById('desc-fill');
    if (df) {
        var dpct = Math.min(100, (desc.length / 160) * 100);
        df.style.width = dpct + '%';
        df.style.background = desc.length > 160 ? '#e74c3c' : (desc.length < 100 ? '#f39c12' : '#27ae60');
    }

    // SERP Preview
    document.getElementById('serp-title-preview').textContent = title || 'Page Title';
    document.getElementById('serp-desc-preview').textContent  = desc  || 'Meta description will appear here...';

    var slug = document.getElementById('field-slug').value;
    document.getElementById('serp-url-preview').textContent = slug || '/page-url/';
}

function seoCheckSlug() {
    var slug = document.getElementById('field-slug').value;
    if (!slug) return;
    var status = document.getElementById('slug-status');
    status.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
    $.get(seoModuleLink + '&action=ajax_check_slug', {slug: slug, exclude: '<?= (int)$id ?>'}, function(r) {
        if (r.available) {
            status.innerHTML = '<span class="text-success"><i class="fa fa-check"></i> Available</span>';
        } else {
            status.innerHTML = '<span class="text-danger"><i class="fa fa-times"></i> Already in use</span>';
        }
    });
}

var seoBaseUrl = '<?= htmlspecialchars(rtrim($GLOBALS["CONFIG"]["SystemURL"] ?? "", "/")) ?>';

function seoUpdateFullUrl() {
    var slug = document.getElementById('field-slug').value || '/';
    var fullUrl = seoBaseUrl + slug;
    var link = document.getElementById('full-url-link');
    if (link) { link.href = fullUrl; link.textContent = fullUrl; }
    document.getElementById('serp-url-preview').textContent = fullUrl;
}

// Auto-slug from title
document.getElementById('field-meta-title')?.addEventListener('blur', function() {
    var slugField = document.getElementById('field-slug');
    if (slugField && !slugField.value && this.value) {
        var slug = this.value.toLowerCase().replace(/[^a-z0-9\s]/g,'').replace(/\s+/g,'-');
        slugField.value = '/' + slug + '/';
        seoUpdateFullUrl();
    }
});
</script>
