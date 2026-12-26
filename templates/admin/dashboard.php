<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-dashboard">
    <?php if (!empty($_GET['saved'])): ?>
        <div class="alert alert-success"><i class="fa fa-check-circle"></i> Changes saved successfully.</div>
    <?php endif; ?>

    <!-- Header -->
    <div class="seo-page-header">
        <h2><i class="fa fa-tachometer"></i> SEO Dashboard</h2>
        <div class="seo-header-actions">
            <button class="btn btn-primary btn-sm" onclick="seoRunAudit()">
                <i class="fa fa-refresh"></i> Run Full Audit
            </button>
            <button class="btn btn-success btn-sm" onclick="seoScanPages()">
                <i class="fa fa-search"></i> Scan &amp; Import Pages
            </button>
        </div>
    </div>

    <!-- SEO Score -->
    <div class="row seo-score-row">
        <div class="col-md-3">
            <div class="seo-score-widget">
                <div class="seo-score-circle <?= $stats['seo_score'] >= 80 ? 'score-good' : ($stats['seo_score'] >= 50 ? 'score-medium' : 'score-poor') ?>">
                    <span class="score-number"><?= (int)$stats['seo_score'] ?></span>
                    <span class="score-label">/100</span>
                </div>
                <div class="score-title">SEO Health Score</div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="row">
                <div class="col-md-4">
                    <div class="seo-stat-card stat-blue">
                        <div class="stat-number"><?= (int)$stats['total_pages'] ?></div>
                        <div class="stat-label">Total Pages</div>
                        <i class="fa fa-file-text stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="seo-stat-card stat-green">
                        <div class="stat-number"><?= (int)$stats['indexed_pages'] ?></div>
                        <div class="stat-label">Indexed Pages</div>
                        <i class="fa fa-check-circle stat-icon"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="seo-stat-card stat-orange">
                        <div class="stat-number"><?= (int)$stats['noindex_pages'] ?></div>
                        <div class="stat-label">No-Index Pages</div>
                        <i class="fa fa-eye-slash stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Issues & Warnings Row -->
    <div class="row">
        <div class="col-md-8">
            <div class="seo-panel">
                <div class="seo-panel-header">
                    <h3><i class="fa fa-warning text-warning"></i> SEO Issues &amp; Warnings</h3>
                </div>
                <div class="seo-panel-body">
                    <?php if (empty($topIssues)): ?>
                        <div class="seo-no-issues">
                            <i class="fa fa-check-circle text-success fa-2x"></i>
                            <p>No major issues detected. Great job!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($topIssues as $issue): ?>
                            <div class="seo-issue-row alert alert-<?= htmlspecialchars($issue['type']) ?>">
                                <i class="fa fa-<?= $issue['type'] === 'danger' ? 'times-circle' : ($issue['type'] === 'warning' ? 'exclamation-circle' : 'info-circle') ?>"></i>
                                <?= htmlspecialchars($issue['message']) ?>
                                <a href="<?= $moduleLink ?>&action=<?= htmlspecialchars($issue['action']) ?>" class="btn btn-xs btn-default pull-right">Fix</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="seo-meta-issues">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="seo-issue-mini <?= $stats['missing_meta'] > 0 ? 'issue-bad' : 'issue-good' ?>">
                                    <i class="fa fa-<?= $stats['missing_meta'] > 0 ? 'times' : 'check' ?>"></i>
                                    <strong><?= (int)$stats['missing_meta'] ?></strong> missing meta titles
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="seo-issue-mini <?= $stats['missing_desc'] > 0 ? 'issue-bad' : 'issue-good' ?>">
                                    <i class="fa fa-<?= $stats['missing_desc'] > 0 ? 'times' : 'check' ?>"></i>
                                    <strong><?= (int)$stats['missing_desc'] ?></strong> missing descriptions
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="seo-issue-mini <?= $stats['duplicate_titles'] > 0 ? 'issue-warn' : 'issue-good' ?>">
                                    <i class="fa fa-<?= $stats['duplicate_titles'] > 0 ? 'copy' : 'check' ?>"></i>
                                    <strong><?= (int)$stats['duplicate_titles'] ?></strong> duplicate titles
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="seo-issue-mini <?= $stats['duplicate_descs'] > 0 ? 'issue-warn' : 'issue-good' ?>">
                                    <i class="fa fa-<?= $stats['duplicate_descs'] > 0 ? 'copy' : 'check' ?>"></i>
                                    <strong><?= (int)$stats['duplicate_descs'] ?></strong> duplicate descriptions
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Quick Status -->
            <div class="seo-panel">
                <div class="seo-panel-header">
                    <h3><i class="fa fa-info-circle"></i> SEO Status</h3>
                </div>
                <div class="seo-panel-body">
                    <ul class="seo-status-list">
                        <li>
                            <i class="fa fa-sitemap text-primary"></i> Sitemap
                            <?php if ($stats['sitemap_last_gen']): ?>
                                <span class="label label-success pull-right">Active</span>
                            <?php else: ?>
                                <span class="label label-warning pull-right">Not Generated</span>
                            <?php endif; ?>
                        </li>
                        <li>
                            <i class="fa fa-exchange text-info"></i> Redirects
                            <span class="label label-default pull-right"><?= (int)$stats['total_redirects'] ?></span>
                        </li>
                        <li>
                            <i class="fa fa-link text-success"></i> Sitemap URLs
                            <span class="label label-default pull-right"><?= (int)$stats['sitemap_url_count'] ?></span>
                        </li>
                    </ul>

                    <?php if ($stats['sitemap_last_gen']): ?>
                        <small class="text-muted">
                            <i class="fa fa-clock-o"></i> Last generated: <?= htmlspecialchars($stats['sitemap_last_gen']) ?>
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="seo-panel">
                <div class="seo-panel-header">
                    <h3><i class="fa fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="seo-panel-body">
                    <div class="seo-quick-actions">
                        <a href="<?= $moduleLink ?>&action=pages_edit" class="btn btn-block btn-default btn-sm">
                            <i class="fa fa-plus"></i> Add SEO Page
                        </a>
                        <a href="<?= $moduleLink ?>&action=redirects" class="btn btn-block btn-default btn-sm">
                            <i class="fa fa-exchange"></i> Manage Redirects
                        </a>
                        <button onclick="seoGenerateSitemap()" class="btn btn-block btn-primary btn-sm">
                            <i class="fa fa-sitemap"></i> Regenerate Sitemap
                        </button>
                        <a href="<?= $moduleLink ?>&action=robots" class="btn btn-block btn-default btn-sm">
                            <i class="fa fa-robot"></i> Edit Robots.txt
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<div id="seo-audit-modal" class="seo-modal" style="display:none;">
    <div class="seo-modal-inner">
        <h4><i class="fa fa-search"></i> Running SEO Audit...</h4>
        <div class="progress"><div class="progress-bar progress-bar-striped active" style="width:100%"></div></div>
        <div id="seo-audit-result"></div>
    </div>
</div>

<script>
function seoRunAudit() {
    $('#seo-audit-modal').show();
    $.post('<?= $moduleLink ?>&action=audit_run', {seo_token: '<?= htmlspecialchars($csrfToken ?? '') ?>'}, function(r) {
        if (r.success && r.report) {
            var h = '<div class="alert alert-' + (r.report.seo_score >= 70 ? 'success' : 'warning') + '">';
            h += '<strong>SEO Score: ' + r.report.seo_score + '/100</strong>';
            h += '</div>';
            if (r.report.issues && r.report.issues.length) {
                h += '<ul class="list-group">';
                r.report.issues.forEach(function(i) { h += '<li class="list-group-item list-group-item-danger">' + i + '</li>'; });
                h += '</ul>';
            }
            h += '<button class="btn btn-default btn-sm" onclick="$(\'#seo-audit-modal\').hide();location.reload()">Close &amp; Refresh</button>';
            $('#seo-audit-result').html(h);
        }
    });
}

function seoScanPages() {
    var btn = document.querySelector('[onclick="seoScanPages()"]');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Scanning...'; }
    $.ajax({
        url: '<?= $moduleLink ?>&action=pages_scan',
        type: 'POST', data: {seo_token: window.seoSuiteToken},
        dataType: 'json',
        timeout: 60000,
        success: function(r) {
            if (r.success) {
                alert('Done! Imported ' + (r.imported || 0) + ' new pages. The page will now reload.');
            } else {
                alert('Scan error: ' + (r.error || 'Unknown error'));
            }
            location.reload();
        },
        error: function(xhr, status, err) {
            alert('Scan failed. Status: ' + status + '. Check WHMCS module log for details.');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-search"></i> Scan &amp; Import Pages'; }
        }
    });
}

function seoGenerateSitemap() {
    $.ajax({url: '<?= $moduleLink ?>&action=sitemap_generate', type: 'POST', data: {seo_token: window.seoSuiteToken}, success: function(r) {
        alert(r.message || 'Sitemap generated!');
        location.reload();
    }});
}
</script>
