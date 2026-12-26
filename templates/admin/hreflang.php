<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-hreflang">
    <div class="seo-page-header">
        <h2><i class="fa fa-language"></i> hreflang Manager</h2>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#hreflang-modal">
            <i class="fa fa-plus"></i> Add hreflang Entry
        </button>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> hreflang entry saved.</div><?php endif; ?>
    <?php if (!empty($_GET['deleted'])): ?><div class="alert alert-warning"><i class="fa fa-trash"></i> hreflang entry deleted.</div><?php endif; ?>

    <div class="seo-panel">
        <div class="seo-panel-header">
            <h3><i class="fa fa-list"></i> hreflang Entries</h3>
            <div class="pull-right">
                <a href="https://developers.google.com/search/docs/specialty/international/localization" target="_blank" class="btn btn-xs btn-default">
                    <i class="fa fa-question-circle"></i> Google Docs
                </a>
            </div>
        </div>
        <div class="seo-panel-body">
            <?php if (empty($entries)): ?>
                <div class="text-center text-muted" style="padding:30px;">
                    <i class="fa fa-language fa-3x mb-2"></i>
                    <p>No hreflang entries yet. Add entries to support multilingual SEO.</p>
                </div>
            <?php else: ?>
                <table class="table table-hover table-striped seo-table">
                    <thead>
                        <tr>
                            <th>Page Type</th>
                            <th>Page ID</th>
                            <th>Language</th>
                            <th>URL</th>
                            <th>x-default</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $e): ?>
                        <tr>
                            <td><span class="label label-default"><?= htmlspecialchars($e->page_type) ?></span></td>
                            <td><?= (int)$e->page_id ?></td>
                            <td><strong><?= htmlspecialchars($e->lang_code) ?></strong></td>
                            <td><code><?= htmlspecialchars($e->url) ?></code></td>
                            <td><?= $e->is_default ? '<i class="fa fa-check text-success"></i>' : '-' ?></td>
                            <td>
                                <button class="btn btn-xs btn-primary" onclick='seoEditHreflang(<?= json_encode($e) ?>)'>
                                    <i class="fa fa-edit"></i>
                                </button>
                                <a href="#" data-seo-post="<?= $moduleLink ?>&action=hreflang_delete" data-seo-id="<?= (int)$e->id ?>"
                                   class="btn btn-xs btn-danger" onclick="return confirm('Delete this entry?')">
                                    <i class="fa fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="seo-panel">
        <div class="seo-panel-header"><h3><i class="fa fa-info-circle"></i> About hreflang</h3></div>
        <div class="seo-panel-body">
            <div class="row">
                <div class="col-md-6">
                    <p>hreflang tags tell Google which language you are using on a specific page so it can serve the correct version to users searching in that language.</p>
                    <p><strong>Common language codes:</strong> <code>en</code>, <code>en-US</code>, <code>en-GB</code>, <code>ar</code>, <code>fr</code>, <code>de</code>, <code>es</code>, <code>zh</code></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Example output:</strong></p>
                    <pre class="seo-code-preview">&lt;link rel="alternate" hreflang="en" href="https://example.com/en/page/"&gt;
&lt;link rel="alternate" hreflang="ar" href="https://example.com/ar/page/"&gt;
&lt;link rel="alternate" hreflang="x-default" href="https://example.com/en/page/"&gt;</pre>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- hreflang Modal -->
<div class="modal fade" id="hreflang-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="hreflang-modal-title"><i class="fa fa-plus"></i> Add hreflang Entry</h4>
            </div>
            <form method="post" action="<?= $moduleLink ?>&action=hreflang_save">
                <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="id" id="hreflang-id" value="0">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Page Type <span class="text-danger">*</span></label>
                                <select name="page_type" id="hreflang-page-type" class="form-control">
                                    <?php foreach (SeoPageService::PAGE_TYPES as $k => $v): ?>
                                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Page ID <span class="text-danger">*</span></label>
                                <input type="number" name="page_id" id="hreflang-page-id" class="form-control" placeholder="e.g. 1" required>
                                <small class="text-muted">Use 0 for homepage</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Language Code <span class="text-danger">*</span></label>
                        <input type="text" name="lang_code" id="hreflang-lang" class="form-control" placeholder="e.g. en, en-US, ar, fr" required maxlength="10">
                        <small class="text-muted">BCP 47 language tag (e.g. <code>en</code>, <code>en-US</code>, <code>ar</code>)</small>
                    </div>
                    <div class="form-group">
                        <label>Full URL <span class="text-danger">*</span></label>
                        <input type="text" name="url" id="hreflang-url" class="form-control" placeholder="https://yourdomain.com/en/page/" required>
                    </div>
                    <div class="form-group">
                        <label class="seo-checkbox">
                            <input type="checkbox" name="is_default" id="hreflang-default" value="1">
                            Set as <code>x-default</code> (default language fallback)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function seoEditHreflang(e) {
    document.getElementById('hreflang-modal-title').innerHTML = '<i class="fa fa-edit"></i> Edit hreflang Entry';
    document.getElementById('hreflang-id').value        = e.id;
    document.getElementById('hreflang-page-type').value = e.page_type;
    document.getElementById('hreflang-page-id').value   = e.page_id;
    document.getElementById('hreflang-lang').value      = e.lang_code;
    document.getElementById('hreflang-url').value       = e.url;
    document.getElementById('hreflang-default').checked = e.is_default == 1;
    $('#hreflang-modal').modal('show');
}
$('#hreflang-modal').on('show.bs.modal', function(e) {
    if (!$(e.relatedTarget).length) return;
    document.getElementById('hreflang-id').value = '0';
    document.getElementById('hreflang-modal-title').innerHTML = '<i class="fa fa-plus"></i> Add hreflang Entry';
    ['hreflang-page-id','hreflang-lang','hreflang-url'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('hreflang-default').checked = false;
});
</script>
