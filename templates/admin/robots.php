<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>
<div class="seo-robots">
    <div class="seo-page-header">
        <h2><i class="fa fa-robot"></i> Robots.txt Manager</h2>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> robots.txt saved successfully.</div><?php endif; ?>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="seo-panel">
                <div class="seo-panel-header">
                    <h3><i class="fa fa-edit"></i> Edit robots.txt</h3>
                    <div class="pull-right">
                        <button class="btn btn-xs btn-default" onclick="seoInsertSitemap()"><i class="fa fa-plus"></i> Insert Sitemap</button>
                        <?php if ($backup): ?>
                        <button class="btn btn-xs btn-warning" onclick="seoRestoreBackup()"><i class="fa fa-undo"></i> Restore Backup</button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="seo-panel-body">
                    <form method="post" action="<?= $moduleLink ?>&action=robots_save">
                        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <textarea name="robots_content" id="robots-editor" class="form-control seo-code-editor" rows="20"><?= htmlspecialchars($content) ?></textarea>
                        <div class="seo-editor-actions">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save robots.txt</button>
                            <button type="button" class="btn btn-default" onclick="seoValidateRobots()"><i class="fa fa-check"></i> Validate</button>
                        </div>
                    </form>
                    <div id="robots-validate-result"></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-info-circle"></i> Robots.txt Guide</h3></div>
                <div class="seo-panel-body">
                    <p class="text-muted small">Common directives:</p>
                    <table class="table table-condensed small">
                        <tr><td><code>User-agent: *</code></td><td>All bots</td></tr>
                        <tr><td><code>Disallow: /path/</code></td><td>Block path</td></tr>
                        <tr><td><code>Allow: /path/</code></td><td>Allow path</td></tr>
                        <tr><td><code>Sitemap: URL</code></td><td>Your sitemap</td></tr>
                        <tr><td><code>Crawl-delay: 5</code></td><td>Crawl delay</td></tr>
                    </table>
                    <hr>
                    <p class="text-muted small"><strong>Recommended blocks for WHMCS:</strong></p>
                    <ul class="small text-muted">
                        <li>/clientarea.php</li>
                        <li>/modules/</li>
                    </ul>
                    <?php $sitemapUrl = rtrim($GLOBALS['CONFIG']['SystemURL']??'','/').'/sitemap.xml'; ?>
                    <p class="text-muted small"><strong>Your sitemap URL:</strong><br><code><?= htmlspecialchars($sitemapUrl) ?></code></p>
                </div>
            </div>
            <?php if ($backup): ?>
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-history"></i> Backup</h3></div>
                <div class="seo-panel-body">
                    <textarea class="form-control seo-code-editor" rows="8" readonly><?= htmlspecialchars($backup) ?></textarea>
                    <button class="btn btn-warning btn-block btn-sm mt-2" onclick="seoRestoreBackup()"><i class="fa fa-undo"></i> Restore This Backup</button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
var seoSitemapUrl = '<?= addslashes($sitemapUrl ?? '') ?>';
function seoInsertSitemap() {
    var ta = document.getElementById('robots-editor');
    var line = '\nSitemap: ' + seoSitemapUrl + '\n';
    if (ta.value.indexOf('Sitemap:') === -1) { ta.value += line; }
    else { alert('Sitemap directive already exists.'); }
}
function seoValidateRobots() {
    var content = document.getElementById('robots-editor').value;
    var issues = [];
    if (content.indexOf('User-agent:') === -1) issues.push('No User-agent directive found.');
    var lines = content.split('\n');
    lines.forEach(function(line, i) {
        line = line.trim();
        if (!line || line[0] === '#') return;
        if (!/^(User-agent|Allow|Disallow|Sitemap|Crawl-delay|Host):/i.test(line)) {
            issues.push('Line '+(i+1)+': Unknown directive: '+line);
        }
    });
    var res = document.getElementById('robots-validate-result');
    if (issues.length === 0) {
        res.innerHTML = '<div class="alert alert-success mt-2"><i class="fa fa-check"></i> Validation passed! robots.txt looks good.</div>';
    } else {
        res.innerHTML = '<div class="alert alert-warning mt-2"><strong>Issues found:</strong><ul>'+issues.map(function(i){return $('<li>').text(i)[0].outerHTML;}).join('')+'</ul></div>';
    }
}
function seoRestoreBackup() {
    document.getElementById('robots-editor').value = <?= json_encode((string)($backup ?? ''), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    alert('The backup is in the editor. Click Save robots.txt to use it.');
}
</script>
