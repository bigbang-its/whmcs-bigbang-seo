<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-schema">
    <div class="seo-page-header">
        <h2><i class="fa fa-code"></i> Schema.org Manager</h2>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#schema-modal">
            <i class="fa fa-plus"></i> Add Schema
        </button>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Schema saved.</div><?php endif; ?>
    <?php if (!empty($_GET['deleted'])): ?><div class="alert alert-warning"><i class="fa fa-trash"></i> Schema deleted.</div><?php endif; ?>

    <div class="seo-panel">
        <div class="seo-panel-header"><h3><i class="fa fa-list"></i> Active Schemas</h3></div>
        <div class="seo-panel-body">
            <table class="table table-hover table-striped seo-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Scope</th><th>Type</th><th>Page Type</th><th>Page ID</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schemas)): ?>
                        <tr><td colspan="7" class="text-center text-muted"><i class="fa fa-info-circle"></i> No schemas defined. Add one to get started.</td></tr>
                    <?php else: ?>
                        <?php foreach ($schemas as $s): ?>
                        <tr>
                            <td><?= (int)$s->id ?></td>
                            <td><span class="label label-<?= $s->scope === 'global' ? 'primary' : 'info' ?>"><?= htmlspecialchars(ucfirst($s->scope)) ?></span></td>
                            <td><strong><?= htmlspecialchars($s->schema_type) ?></strong></td>
                            <td><?= htmlspecialchars($s->page_type ?? '-') ?></td>
                            <td><?= $s->page_id ? (int)$s->page_id : '-' ?></td>
                            <td><?= $s->is_active ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Inactive</span>' ?></td>
                            <td>
                                <button class="btn btn-xs btn-primary" onclick='seoEditSchema(<?= json_encode($s) ?>)'>
                                    <i class="fa fa-edit"></i>
                                </button>
                                <a href="#" data-seo-post="<?= $moduleLink ?>&action=schema_delete" data-seo-id="<?= (int)$s->id ?>"
                                   class="btn btn-xs btn-danger" onclick="return confirm('Delete this schema?')">
                                    <i class="fa fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Schema Modal -->
<div class="modal fade" id="schema-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="schema-modal-title"><i class="fa fa-plus"></i> Add Schema</h4>
            </div>
            <form method="post" action="<?= $moduleLink ?>&action=schema_save">
                <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="id" id="schema-id" value="0">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Scope</label>
                                <select name="scope" id="schema-scope" class="form-control" onchange="toggleSchemaPageFields()">
                                    <option value="global">Global (all pages)</option>
                                    <option value="page">Specific Page</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Schema Type</label>
                                <select name="schema_type" id="schema-type" class="form-control" onchange="seoLoadSchemaTemplate()">
                                    <?php foreach (SchemaService::SCHEMA_TYPES as $k => $v): ?>
                                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="is_active" id="schema-active" class="form-control">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row" id="schema-page-fields" style="display:none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Page Type</label>
                                <select name="page_type" id="schema-page-type" class="form-control">
                                    <option value="">Select...</option>
                                    <?php foreach (SeoPageService::PAGE_TYPES as $k => $v): ?>
                                        <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Page ID</label>
                                <input type="number" name="page_id" id="schema-page-id" class="form-control" placeholder="e.g. 42">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Schema JSON-LD <span class="text-danger">*</span>
                            <button type="button" class="btn btn-xs btn-default pull-right" onclick="seoFormatJson()">
                                <i class="fa fa-magic"></i> Format JSON
                            </button>
                        </label>
                        <textarea name="schema_json" id="schema-json" class="form-control seo-code-field" rows="12"
                                  placeholder='{"@context":"https://schema.org","@type":"Organization",...}'></textarea>
                        <div id="schema-json-error" class="text-danger" style="display:none;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" onclick="return validateSchemaJson()">
                        <i class="fa fa-save"></i> Save Schema
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var schemaTemplates = {
    Organization: '{\n  "@context": "https://schema.org",\n  "@type": "Organization",\n  "name": "Your Company",\n  "url": "https://yourdomain.com",\n  "logo": "https://yourdomain.com/logo.png",\n  "contactPoint": {\n    "@type": "ContactPoint",\n    "telephone": "+1-000-000-0000",\n    "contactType": "customer service"\n  }\n}',
    Product: '{\n  "@context": "https://schema.org",\n  "@type": "Product",\n  "name": "Product Name",\n  "description": "Product description",\n  "offers": {\n    "@type": "Offer",\n    "price": "9.99",\n    "priceCurrency": "USD"\n  }\n}',
    Article: '{\n  "@context": "https://schema.org",\n  "@type": "Article",\n  "headline": "Article Title",\n  "author": {\n    "@type": "Person",\n    "name": "Author Name"\n  },\n  "datePublished": "2025-01-01"\n}',
    FAQ: '{\n  "@context": "https://schema.org",\n  "@type": "FAQPage",\n  "mainEntity": [{\n    "@type": "Question",\n    "name": "What is your question?",\n    "acceptedAnswer": {\n      "@type": "Answer",\n      "text": "Your answer here."\n    }\n  }]\n}',
    WebSite: '{\n  "@context": "https://schema.org",\n  "@type": "WebSite",\n  "name": "Site Name",\n  "url": "https://yourdomain.com",\n  "potentialAction": {\n    "@type": "SearchAction",\n    "target": "https://yourdomain.com/search?q={search_term_string}",\n    "query-input": "required name=search_term_string"\n  }\n}',
    BreadcrumbList: '{\n  "@context": "https://schema.org",\n  "@type": "BreadcrumbList",\n  "itemListElement": [{\n    "@type": "ListItem",\n    "position": 1,\n    "name": "Home",\n    "item": "https://yourdomain.com"\n  }]\n}'
};

function seoLoadSchemaTemplate() {
    var type = document.getElementById('schema-type').value;
    var json = document.getElementById('schema-json');
    if (!json.value.trim() && schemaTemplates[type]) {
        json.value = schemaTemplates[type];
    }
}

function toggleSchemaPageFields() {
    var scope = document.getElementById('schema-scope').value;
    document.getElementById('schema-page-fields').style.display = scope === 'page' ? 'flex' : 'none';
}

function seoFormatJson() {
    var ta = document.getElementById('schema-json');
    try {
        ta.value = JSON.stringify(JSON.parse(ta.value), null, 2);
        document.getElementById('schema-json-error').style.display = 'none';
    } catch(e) {
        document.getElementById('schema-json-error').textContent = 'Invalid JSON: ' + e.message;
        document.getElementById('schema-json-error').style.display = 'block';
    }
}

function validateSchemaJson() {
    try {
        JSON.parse(document.getElementById('schema-json').value);
        return true;
    } catch(e) {
        document.getElementById('schema-json-error').textContent = 'Invalid JSON: ' + e.message;
        document.getElementById('schema-json-error').style.display = 'block';
        return false;
    }
}

function seoEditSchema(s) {
    document.getElementById('schema-modal-title').innerHTML = '<i class="fa fa-edit"></i> Edit Schema';
    document.getElementById('schema-id').value = s.id;
    document.getElementById('schema-scope').value = s.scope;
    document.getElementById('schema-type').value = s.schema_type;
    document.getElementById('schema-json').value = s.schema_json;
    document.getElementById('schema-active').value = s.is_active;
    if (s.page_type) document.getElementById('schema-page-type').value = s.page_type;
    if (s.page_id) document.getElementById('schema-page-id').value = s.page_id;
    toggleSchemaPageFields();
    $('#schema-modal').modal('show');
}

$('#schema-modal').on('show.bs.modal', function(e) {
    if (!$(e.relatedTarget).length) return;
    document.getElementById('schema-id').value = '0';
    document.getElementById('schema-json').value = schemaTemplates['Organization'] || '';
    document.getElementById('schema-modal-title').innerHTML = '<i class="fa fa-plus"></i> Add Schema';
    document.getElementById('schema-scope').value = 'global';
    toggleSchemaPageFields();
});
</script>
