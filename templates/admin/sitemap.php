<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-sitemap">
    <div class="seo-page-header">
        <h2><i class="fa fa-sitemap"></i> XML Sitemap</h2>
        <button class="btn btn-primary btn-sm" onclick="seoGenerateSitemap(this)">
            <i class="fa fa-refresh"></i> Regenerate Sitemap
        </button>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Settings saved.</div><?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-info-circle"></i> Sitemap Status</h3></div>
                <div class="seo-panel-body">
                    <ul class="seo-status-list">
                        <li>
                            <i class="fa fa-file-code-o text-primary"></i> Total URLs
                            <span class="badge pull-right"><?= (int)$urlCount ?></span>
                        </li>
                        <li>
                            <i class="fa fa-clock-o text-info"></i> Last Generated
                            <span class="pull-right text-muted small"><?= $lastGen ? htmlspecialchars(date('M d Y H:i', strtotime($lastGen))) : 'Never' ?></span>
                        </li>
                        <li>
                            <i class="fa fa-link text-success"></i> Sitemap URL
                            <a href="<?= htmlspecialchars(SeoUrlHelper::baseUrl()) ?>/sitemap.xml" target="_blank" class="pull-right btn btn-xs btn-default">
                                <i class="fa fa-external-link"></i> View
                            </a>
                        </li>
                    </ul>
                    <div id="sitemap-gen-result" class="mt-2"></div>
                </div>
            </div>

            <!-- Settings -->
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-cog"></i> Sitemap Settings</h3></div>
                <div class="seo-panel-body">
                    <form method="post" action="<?= $moduleLink ?>&action=sitemap_settings">
                        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <?php $inc = $sitemapConfig; ?>
                        <p><strong>Include in Sitemap:</strong></p>
                        <?php foreach ([
                            'include_products'      => 'Products',
                            'include_kb_articles'   => 'KB Articles',
                            'include_kb_categories' => 'KB Categories',
                            'include_announcements' => 'Announcements',
                            'include_static_pages'  => 'Static Pages',
                        ] as $k => $label): ?>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="<?= $k ?>" value="1" <?= !empty($inc[$k]) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                        <div class="form-group mt-2">
                            <label>Default Priority</label>
                            <select name="default_priority" class="form-control">
                                <?php foreach (['1.0','0.9','0.8','0.7','0.6','0.5','0.4','0.3','0.2','0.1'] as $p): ?>
                                    <option value="<?= $p ?>" <?= number_format((float)($inc['default_priority']??0.5),1)===$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Default Change Frequency</label>
                            <select name="default_changefreq" class="form-control">
                                <?php foreach (['always','hourly','daily','weekly','monthly','yearly','never'] as $f): ?>
                                    <option value="<?= $f ?>" <?= ($inc['default_changefreq']??'weekly')===$f?'selected':'' ?>><?= ucfirst($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-save"></i> Save Settings</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Categorized Sitemap URLs (FIX #1) -->
        <div class="col-md-8">
            <?php
            // Group sitemap URLs by page type
            $grouped = [];
            foreach ($sitemapUrls as $u) {
                $type = $u->page_type ?? 'other';
                $grouped[$type][] = $u;
            }
            $typeLabels = [
                'homepage'      => ['label'=>'Homepage',       'icon'=>'home',      'color'=>'primary'],
                'product'       => ['label'=>'Products',        'icon'=>'shopping-cart','color'=>'success'],
                'product_group' => ['label'=>'Product Groups',  'icon'=>'th-large',  'color'=>'info'],
                'kb_article'    => ['label'=>'KB Articles',     'icon'=>'book',      'color'=>'warning'],
                'kb_category'   => ['label'=>'KB Categories',   'icon'=>'folder',    'color'=>'warning'],
                'announcement'  => ['label'=>'Announcements',   'icon'=>'bullhorn',  'color'=>'danger'],
                'static'        => ['label'=>'Static Pages',    'icon'=>'file',      'color'=>'default'],
                'cart'          => ['label'=>'Cart Pages',      'icon'=>'shopping-bag','color'=>'default'],
                'custom'        => ['label'=>'Custom Pages',    'icon'=>'star',      'color'=>'default'],
                'other'         => ['label'=>'Other',           'icon'=>'globe',     'color'=>'default'],
            ];
            ?>

            <?php if (empty($grouped)): ?>
                <div class="seo-panel">
                    <div class="seo-panel-body">
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> No sitemap URLs yet. Click <strong>Regenerate Sitemap</strong> to build it.
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Summary badges -->
                <div class="seo-panel">
                    <div class="seo-panel-header"><h3><i class="fa fa-pie-chart"></i> Sitemap Overview</h3></div>
                    <div class="seo-panel-body">
                        <div class="seo-sitemap-summary">
                            <?php foreach ($grouped as $type => $urls): ?>
                                <?php $info = $typeLabels[$type] ?? $typeLabels['other']; ?>
                                <div class="seo-sitemap-category-badge">
                                    <span class="label label-<?= $info['color'] ?>">
                                        <i class="fa fa-<?= $info['icon'] ?>"></i>
                                        <?= htmlspecialchars($info['label']) ?>
                                        <strong><?= count($urls) ?></strong>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            <div class="seo-sitemap-category-badge">
                                <span class="label label-default">
                                    <i class="fa fa-list"></i> <strong>Total: <?= $urlCount ?></strong>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Categorized tables -->
                <?php foreach ($grouped as $type => $urls): ?>
                    <?php $info = $typeLabels[$type] ?? $typeLabels['other']; ?>
                    <div class="seo-panel">
                        <div class="seo-panel-header">
                            <h3>
                                <i class="fa fa-<?= $info['icon'] ?> text-<?= $info['color'] ?>"></i>
                                <?= htmlspecialchars($info['label']) ?>
                                <span class="badge"><?= count($urls) ?></span>
                            </h3>
                            <button class="btn btn-xs btn-default pull-right"
                                onclick="togglePanel('sitemap-<?= htmlspecialchars($type) ?>')">
                                <i class="fa fa-eye"></i> Show/Hide
                            </button>
                        </div>
                        <div class="seo-panel-body" id="sitemap-<?= htmlspecialchars($type) ?>" style="display:none;">
                            <table class="table table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th>URL</th>
                                        <th width="70">Priority</th>
                                        <th width="90">Frequency</th>
                                        <th width="110">Last Modified</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($urls as $u): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= htmlspecialchars($u->url) ?>" target="_blank" class="seo-sitemap-url">
                                                <?= htmlspecialchars($u->url) ?>
                                                <i class="fa fa-external-link fa-xs text-muted"></i>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge <?= $u->priority >= 0.8 ? 'badge-success' : '' ?>">
                                                <?= htmlspecialchars($u->priority) ?>
                                            </span>
                                        </td>
                                        <td><small><?= htmlspecialchars($u->changefreq) ?></small></td>
                                        <td><small><?= htmlspecialchars(date('M d Y', strtotime($u->last_modified))) ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function seoGenerateSitemap(btn) {
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generating...'; }
    $.ajax({
        url: '<?= $moduleLink ?>&action=sitemap_generate',
        type: 'POST', data: {seo_token: window.seoSuiteToken},
        dataType: 'json',
        success: function(r) {
            var el = document.getElementById('sitemap-gen-result');
            el.innerHTML = '<div class="alert alert-success"><i class="fa fa-check"></i> ' + (r.message || 'Done!') + '</div>';
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-refresh"></i> Regenerate Sitemap'; }
            setTimeout(function(){ location.reload(); }, 1500);
        },
        error: function() {
            alert('Sitemap generation failed. Please check WHMCS module log.');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-refresh"></i> Regenerate Sitemap'; }
        }
    });
}
function togglePanel(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
