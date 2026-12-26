<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-redirects">
    <div class="seo-page-header">
        <h2><i class="fa fa-exchange"></i> Redirect Manager</h2>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#add-redirect-modal">
            <i class="fa fa-plus"></i> Add Redirect
        </button>
    </div>

    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Redirect saved.</div><?php endif; ?>
    <?php if (!empty($_GET['deleted'])): ?><div class="alert alert-warning"><i class="fa fa-trash"></i> Redirect deleted.</div><?php endif; ?>

    <form method="get" action="<?= $moduleLink ?>" class="seo-filter-form">
        <input type="hidden" name="module" value="seo_suite">
        <input type="hidden" name="action" value="redirects">
        <div class="row">
            <div class="col-md-6">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search source or target URL...">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-default btn-block"><i class="fa fa-search"></i> Search</button></div>
            <div class="col-md-2"><a href="<?= $moduleLink ?>&action=redirects" class="btn btn-default btn-block"><i class="fa fa-times"></i> Clear</a></div>
        </div>
    </form>

    <form method="post" action="<?= $moduleLink ?>&action=redirects_bulk">
        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="seo-bulk-bar">
            <label><input type="checkbox" id="cb-all-redir"> Select All</label>
            <select name="bulk_action" class="form-control form-control-sm seo-bulk-select">
                <option value="">Bulk Action...</option>
                <option value="activate">Activate</option>
                <option value="deactivate">Deactivate</option>
                <option value="delete">Delete</option>
            </select>
            <button type="submit" class="btn btn-sm btn-default">Apply</button>
        </div>

        <table class="table table-hover table-striped seo-table">
            <thead>
                <tr>
                    <th width="30"><input type="checkbox" id="cb-all-redir2"></th>
                    <th>Source URL</th>
                    <th>Target URL</th>
                    <th>Type</th>
                    <th>Hits</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redirects)): ?>
                    <tr><td colspan="7" class="text-center text-muted"><i class="fa fa-info-circle"></i> No redirects configured yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($redirects as $r): ?>
                    <tr class="<?= $r->is_active ? '' : 'seo-row-inactive' ?>">
                        <td><input type="checkbox" name="ids[]" value="<?= (int)$r->id ?>"></td>
                        <td><code><?= htmlspecialchars($r->source_url) ?></code><?= $r->is_regex ? ' <span class="label label-warning">regex</span>' : '' ?></td>
                        <td><code><?= htmlspecialchars($r->target_url) ?></code></td>
                        <td><span class="label <?= $r->redirect_type == 301 ? 'label-success' : 'label-info' ?>"><?= (int)$r->redirect_type ?></span></td>
                        <td><span class="badge"><?= (int)$r->hits ?></span><?php if ($r->last_hit): ?><br><small class="text-muted"><?= htmlspecialchars(substr($r->last_hit, 0, 10)) ?></small><?php endif; ?></td>
                        <td><?= $r->is_active ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Inactive</span>' ?></td>
                        <td>
                            <button class="btn btn-xs btn-primary" onclick="seoEditRedirect(<?= htmlspecialchars(json_encode($r)) ?>)"><i class="fa fa-edit"></i></button>
                            <a href="#" data-seo-post="<?= $moduleLink ?>&action=redirects_delete" data-seo-id="<?= (int)$r->id ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this redirect?')"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </form>

    <?php if ($total > 20): ?>
    <div class="seo-pagination">
        <?php for ($i = 1; $i <= ceil($total / 20); $i++): ?>
            <a href="<?= $moduleLink ?>&action=redirects&p=<?= $i ?>&search=<?= urlencode($search) ?>" class="btn btn-xs <?= $page === $i ? 'btn-primary' : 'btn-default' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal -->
<div class="modal fade" id="add-redirect-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= $moduleLink ?>&action=redirects_save">
                <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="id" id="redirect-id" value="0">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="r-modal-title"><i class="fa fa-exchange"></i> Add Redirect</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Source URL <span class="text-danger">*</span></label>
                        <input type="text" name="source_url" id="r-source" class="form-control" placeholder="/old-page/" required>
                        <small class="text-muted">The path to redirect from, starting with /. It is checked on pages that WHMCS serves.</small>
                    </div>
                    <div class="form-group">
                        <label>Target URL <span class="text-danger">*</span></label>
                        <input type="text" name="target_url" id="r-target" class="form-control" placeholder="/new-page/" required>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Type</label>
                                <select name="redirect_type" id="r-type" class="form-control">
                                    <option value="301">301 Permanent</option>
                                    <option value="302">302 Temporary</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Regex?</label>
                                <select name="is_regex" id="r-regex" class="form-control">
                                    <option value="0">No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="is_active" id="r-active" class="form-control">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes <small class="text-muted">(optional)</small></label>
                        <input type="text" name="notes" id="r-notes" class="form-control" placeholder="Why was this redirect created?">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Redirect</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('cb-all-redir')?.addEventListener('change', function() {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
});
function seoEditRedirect(r) {
    document.getElementById('redirect-id').value = r.id;
    document.getElementById('r-source').value    = r.source_url;
    document.getElementById('r-target').value    = r.target_url;
    document.getElementById('r-type').value      = r.redirect_type;
    document.getElementById('r-regex').value     = r.is_regex;
    document.getElementById('r-active').value    = r.is_active;
    document.getElementById('r-notes').value     = r.notes || '';
    document.getElementById('r-modal-title').innerHTML = '<i class="fa fa-edit"></i> Edit Redirect';
    $('#add-redirect-modal').modal('show');
}
</script>
