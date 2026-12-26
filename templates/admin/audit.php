<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-audit">
    <div class="seo-page-header">
        <h2><i class="fa fa-search"></i> SEO Audit Dashboard</h2>
        <button class="btn btn-primary btn-sm" onclick="seoRunFullAudit(this)">
            <i class="fa fa-refresh"></i> Run Full Audit
        </button>
    </div>

    <div id="audit-progress" style="display:none;">
        <div class="alert alert-info"><i class="fa fa-spinner fa-spin"></i> Running SEO audit, please wait...</div>
    </div>

    <?php if ($report): ?>

    <div class="row seo-audit-stats">
        <div class="col-md-2">
            <div class="seo-score-widget text-center">
                <div class="seo-score-circle <?= $score >= 80 ? 'score-good' : ($score >= 50 ? 'score-medium' : 'score-poor') ?>">
                    <span class="score-number"><?= (int)$score ?></span>
                    <span class="score-label">/100</span>
                </div>
                <div class="score-title">SEO Score</div>
            </div>
        </div>
        <div class="col-md-10">
            <div class="row">
                <?php $auditStats = [
                    ['label'=>'Total Pages',    'val'=>$report['total_pages'],       'color'=>'blue',   'icon'=>'file-text'],
                    ['label'=>'Indexed',         'val'=>$report['indexed_pages'],      'color'=>'green',  'icon'=>'check-circle'],
                    ['label'=>'No-Index',        'val'=>$report['noindex_pages'],      'color'=>'orange', 'icon'=>'eye-slash'],
                    ['label'=>'Missing Titles',  'val'=>$report['missing_meta_title'], 'color'=>$report['missing_meta_title']>0?'red':'green', 'icon'=>'tag'],
                    ['label'=>'Missing Descs',   'val'=>$report['missing_meta_desc'],  'color'=>$report['missing_meta_desc']>0?'red':'green',  'icon'=>'align-left'],
                    ['label'=>'Dup. Titles',     'val'=>$report['duplicate_titles'],   'color'=>$report['duplicate_titles']>0?'orange':'green', 'icon'=>'copy'],
                ]; ?>
                <?php foreach ($auditStats as $st): ?>
                <div class="col-md-2">
                    <div class="seo-stat-card stat-<?= $st['color'] ?>">
                        <div class="stat-number"><?= (int)$st['val'] ?></div>
                        <div class="stat-label"><?= htmlspecialchars($st['label']) ?></div>
                        <i class="fa fa-<?= $st['icon'] ?> stat-icon"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-exclamation-circle text-warning"></i> Issues &amp; Warnings</h3></div>
                <div class="seo-panel-body">
                    <?php foreach ($report['issues'] ?? [] as $issue): ?>
                        <div class="alert alert-danger alert-sm"><i class="fa fa-times-circle"></i> <?= htmlspecialchars($issue) ?></div>
                    <?php endforeach; ?>
                    <?php foreach ($report['warnings'] ?? [] as $w): ?>
                        <div class="alert alert-warning alert-sm"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($w) ?></div>
                    <?php endforeach; ?>
                    <?php if (empty($report['issues']) && empty($report['warnings'])): ?>
                        <div class="text-success text-center" style="padding:10px;"><i class="fa fa-check-circle fa-2x"></i><p>No issues found!</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-check-square-o"></i> SEO Checklist</h3></div>
                <div class="seo-panel-body">
                    <table class="table table-condensed" style="margin:0;">
                        <?php $checks = [
                            ['label'=>'Sitemap exists',              'pass'=>$report['sitemap_exists']],
                            ['label'=>'Robots.txt exists',           'pass'=>$report['robots_exists']],
                            ['label'=>'No missing meta titles',      'pass'=>$report['missing_meta_title']==0],
                            ['label'=>'No missing meta descriptions','pass'=>$report['missing_meta_desc']==0],
                            ['label'=>'No duplicate titles',         'pass'=>$report['duplicate_titles']==0],
                            ['label'=>'No duplicate descriptions',   'pass'=>$report['duplicate_descs']==0],
                        ]; ?>
                        <?php foreach ($checks as $c): ?>
                        <tr>
                            <td width="28"><i class="fa fa-<?= $c['pass'] ? 'check-circle text-success' : 'times-circle text-danger' ?> fa-lg"></i></td>
                            <td><?= htmlspecialchars($c['label']) ?></td>
                            <td><span class="label label-<?= $c['pass'] ? 'success' : 'danger' ?>"><?= $c['pass'] ? 'Pass' : 'Fail' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($dupTitlePages)): ?>
    <div class="seo-panel">
        <div class="seo-panel-header">
            <h3><i class="fa fa-copy text-warning"></i> Duplicate Meta Titles <span class="badge"><?= count($dupTitlePages) ?> pages</span></h3>
            <button class="btn btn-xs btn-default pull-right" onclick="togglePanel('dup-titles')"><i class="fa fa-eye"></i> Show/Hide</button>
        </div>
        <div class="seo-panel-body" id="dup-titles">
            <p class="text-muted"><small>Each page needs a unique meta title. Click Fix to edit each one.</small></p>
            <table class="table table-condensed table-striped table-hover">
                <thead><tr><th>Meta Title</th><th>Slug / URL</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>
                    <?php $lastTitle = ''; ?>
                    <?php foreach ($dupTitlePages as $p): ?>
                    <tr class="<?= ($p->meta_title ?? '') !== $lastTitle ? 'warning' : '' ?>">
                        <td>
                            <?php if (($p->meta_title ?? '') !== $lastTitle): ?>
                                <strong><?= htmlspecialchars($p->meta_title ?? '') ?></strong>
                                <?php $lastTitle = $p->meta_title ?? ''; ?>
                            <?php else: ?>
                                <span class="text-muted"><i class="fa fa-arrow-up"></i> duplicate</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($p->slug ?? '') ?></code></td>
                        <td><span class="label label-default"><?= htmlspecialchars($p->page_type ?? '') ?></span></td>
                        <td><a href="<?= $moduleLink ?>&action=pages_edit&id=<?= (int)$p->id ?>" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Fix</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($dupDescPages)): ?>
    <div class="seo-panel">
        <div class="seo-panel-header">
            <h3><i class="fa fa-copy text-warning"></i> Duplicate Meta Descriptions <span class="badge"><?= count($dupDescPages) ?> pages</span></h3>
            <button class="btn btn-xs btn-default pull-right" onclick="togglePanel('dup-descs')"><i class="fa fa-eye"></i> Show/Hide</button>
        </div>
        <div class="seo-panel-body" id="dup-descs" style="display:none;">
            <table class="table table-condensed table-striped table-hover">
                <thead><tr><th>Meta Description</th><th>Slug / URL</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>
                    <?php $lastDesc = ''; ?>
                    <?php foreach ($dupDescPages as $p): ?>
                    <tr class="<?= ($p->meta_description ?? '') !== $lastDesc ? 'warning' : '' ?>">
                        <td>
                            <?php if (($p->meta_description ?? '') !== $lastDesc): ?>
                                <small><?= htmlspecialchars(substr($p->meta_description ?? '', 0, 80)) ?>...</small>
                                <?php $lastDesc = $p->meta_description ?? ''; ?>
                            <?php else: ?>
                                <span class="text-muted"><i class="fa fa-arrow-up"></i> duplicate</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($p->slug ?? '') ?></code></td>
                        <td><span class="label label-default"><?= htmlspecialchars($p->page_type ?? '') ?></span></td>
                        <td><a href="<?= $moduleLink ?>&action=pages_edit&id=<?= (int)$p->id ?>" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Fix</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($missingMetaPages)): ?>
    <div class="seo-panel">
        <div class="seo-panel-header">
            <h3><i class="fa fa-times-circle text-danger"></i> Pages Missing Meta Title <span class="badge"><?= count($missingMetaPages) ?></span></h3>
            <button class="btn btn-xs btn-default pull-right" onclick="togglePanel('missing-titles')"><i class="fa fa-eye"></i> Show/Hide</button>
        </div>
        <div class="seo-panel-body" id="missing-titles" style="display:none;">
            <table class="table table-condensed table-striped table-hover">
                <thead><tr><th>Slug / URL</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($missingMetaPages as $p): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($p->slug ?? '') ?></code></td>
                        <td><span class="label label-default"><?= htmlspecialchars($p->page_type ?? '') ?></span></td>
                        <td><a href="<?= $moduleLink ?>&action=pages_edit&id=<?= (int)$p->id ?>" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Add Title</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($missingDescPages)): ?>
    <div class="seo-panel">
        <div class="seo-panel-header">
            <h3><i class="fa fa-times-circle text-danger"></i> Pages Missing Meta Description <span class="badge"><?= count($missingDescPages) ?></span></h3>
            <button class="btn btn-xs btn-default pull-right" onclick="togglePanel('missing-descs')"><i class="fa fa-eye"></i> Show/Hide</button>
        </div>
        <div class="seo-panel-body" id="missing-descs" style="display:none;">
            <table class="table table-condensed table-striped table-hover">
                <thead><tr><th>Slug / URL</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($missingDescPages as $p): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($p->slug ?? '') ?></code></td>
                        <td><span class="label label-default"><?= htmlspecialchars($p->page_type ?? '') ?></span></td>
                        <td><a href="<?= $moduleLink ?>&action=pages_edit&id=<?= (int)$p->id ?>" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Add Description</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <p class="text-muted"><small><i class="fa fa-clock-o"></i> Last audit: <?= htmlspecialchars($report['run_at'] ?? 'Never') ?></small></p>

    <?php else: ?>
    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i> No audit has been run yet. Click <strong>Run Full Audit</strong> to generate your SEO report.
    </div>
    <?php endif; ?>
</div>

<script>
function seoRunFullAudit(btn) {
    document.getElementById('audit-progress').style.display = 'block';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Running...'; }
    $.ajax({
        url: '<?= $moduleLink ?>&action=audit_run',
        type: 'POST',
        data: { seo_token: '<?= htmlspecialchars($csrfToken) ?>' },
        dataType: 'json',
        success: function(r) { location.reload(); },
        error: function() {
            alert('Audit failed. Please try again.');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-refresh"></i> Run Full Audit'; }
            document.getElementById('audit-progress').style.display = 'none';
        }
    });
}
function togglePanel(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
