<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-pages">
    <div class="seo-page-header">
        <h2><i class="fa fa-file-text"></i> SEO Pages</h2>
        <div class="seo-header-actions">
            <button class="btn btn-success btn-sm" onclick="seoScanPages()">
                <i class="fa fa-search"></i> Scan &amp; Import
            </button>
            <a href="<?= $moduleLink ?>&action=pages_edit" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> Add Page
            </a>
        </div>
    </div>

    <?php if (!empty($_GET['saved'])): ?>
        <div class="alert alert-success"><i class="fa fa-check-circle"></i> Page saved successfully.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['deleted'])): ?>
        <div class="alert alert-warning"><i class="fa fa-trash"></i> Page deleted.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['bulk'])): ?>
        <div class="alert alert-info"><i class="fa fa-check"></i> Bulk action completed.</div>
    <?php endif; ?>

    <!-- Search & Filter -->
    <form method="get" action="<?= $moduleLink ?>" class="seo-filter-form">
        <input type="hidden" name="module" value="seo_suite">
        <input type="hidden" name="action" value="pages">
        <div class="row">
            <div class="col-md-5">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search pages by slug, title, description...">
            </div>
            <div class="col-md-3">
                <select name="type" class="form-control">
                    <option value="">All Types</option>
                    <?php foreach ($pageTypes as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-default btn-block">
                    <i class="fa fa-search"></i> Filter
                </button>
            </div>
            <div class="col-md-2">
                <a href="<?= $moduleLink ?>&action=pages" class="btn btn-default btn-block">
                    <i class="fa fa-times"></i> Clear
                </a>
            </div>
        </div>
    </form>

    <!-- Bulk Actions Form -->
    <form method="post" action="<?= $moduleLink ?>&action=pages_bulk" id="pages-bulk-form">
        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="seo-bulk-bar">
            <label class="seo-select-all">
                <input type="checkbox" id="select-all"> Select All
            </label>
            <select name="bulk_action" class="form-control form-control-sm seo-bulk-select">
                <option value="">Bulk Action...</option>
                <option value="index">Set Indexed</option>
                <option value="noindex">Set No-Index</option>
                <option value="sitemap_include">Include in Sitemap</option>
                <option value="sitemap_exclude">Exclude from Sitemap</option>
                <option value="delete">Delete</option>
            </select>
            <button type="submit" class="btn btn-sm btn-default">Apply</button>
        </div>

        <!-- Pages Table -->
        <table class="table table-hover table-striped seo-table">
            <thead>
                <tr>
                    <th width="30"><input type="checkbox" id="cb-all"></th>
                    <th>Type</th>
                    <th>Slug / URL</th>
                    <th>Meta Title</th>
                    <th>Robots</th>
                    <th>Sitemap</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pages)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            <i class="fa fa-info-circle"></i> No SEO pages found.
                            <a href="#" onclick="seoScanPages()">Scan &amp; Import pages</a> to get started.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pages as $p): ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?= (int)$p->id ?>"></td>
                        <td>
                            <span class="label label-default"><?= htmlspecialchars($pageTypes[$p->page_type] ?? $p->page_type) ?></span>
                        </td>
                        <td>
                            <?php
                            $baseUrl = rtrim($GLOBALS['CONFIG']['SystemURL'] ?? '', '/');
                            $fullUrl = $baseUrl . ($p->slug ?? '');
                            ?>
                            <a href="<?= htmlspecialchars($fullUrl) ?>" target="_blank" class="seo-full-url" title="<?= htmlspecialchars($fullUrl) ?>">
                                <code><?= htmlspecialchars($fullUrl) ?></code>
                                <i class="fa fa-external-link fa-xs text-muted"></i>
                            </a>
                        </td>
                        <td>
                            <?php if ($p->meta_title): ?>
                                <span class="seo-meta-title"><?= htmlspecialchars($p->meta_title) ?></span>
                                <?php $len = strlen($p->meta_title); ?>
                                <small class="text-<?= $len > 60 ? 'danger' : ($len < 40 ? 'warning' : 'success') ?>">
                                    (<?= $len ?>)
                                </small>
                            <?php else: ?>
                                <span class="text-danger"><i class="fa fa-times"></i> Missing</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p->noindex): ?>
                                <span class="label label-warning">noindex</span>
                            <?php else: ?>
                                <span class="label label-success">index</span>
                            <?php endif; ?>
                            <?php if ($p->nofollow): ?>
                                <span class="label label-warning">nofollow</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p->sitemap_include): ?>
                                <i class="fa fa-check text-success"></i>
                                <small class="text-muted"><?= number_format((float)$p->sitemap_priority, 1) ?></small>
                            <?php else: ?>
                                <i class="fa fa-times text-muted"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= $moduleLink ?>&action=pages_edit&id=<?= (int)$p->id ?>" class="btn btn-xs btn-primary">
                                <i class="fa fa-edit"></i> Edit
                            </a>
                            <a href="#" data-seo-post="<?= $moduleLink ?>&action=pages_delete" data-seo-id="<?= (int)$p->id ?>"
                               class="btn btn-xs btn-danger"
                               onclick="return confirm('Delete this SEO page entry?')">
                                <i class="fa fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </form>

    <!-- Pagination -->
    <?php if ($total > $perPage): ?>
    <div class="seo-pagination">
        <?php $totalPages = ceil($total / $perPage); ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?= $moduleLink ?>&action=pages&p=<?= $i ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($typeFilter) ?>"
               class="btn btn-xs <?= $page === $i ? 'btn-primary' : 'btn-default' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
        <span class="text-muted">Showing <?= count($pages) ?> of <?= $total ?> pages</span>
    </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('cb-all')?.addEventListener('change', function() {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
});
function seoScanPages() {
    if (!confirm('Scan WHMCS content and import missing SEO pages? This will add missing pages only.')) return;
    var btn = event.target;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Scanning...';
    $.ajax({
        url: '<?= $moduleLink ?>&action=pages_scan',
        type: 'POST', data: {seo_token: window.seoSuiteToken},
        dataType: 'json',
        timeout: 60000,
        success: function(r) {
            if (r.success) {
                alert('Done! Imported ' + (r.imported || 0) + ' new pages successfully.');
            } else {
                alert('Error: ' + (r.error || 'Unknown error'));
            }
            location.reload();
        },
        error: function(xhr, status) {
            alert('Scan failed. Status: ' + status + '. Please check WHMCS module log.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-search"></i> Scan &amp; Import';
        }
    });
}
</script>
