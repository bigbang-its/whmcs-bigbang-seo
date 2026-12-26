/**
 * BIGBANG SEO - Admin JavaScript
 */
(function($) {
    'use strict';

    // =========================================================
    // DOCUMENT READY
    // =========================================================
    $(document).ready(function() {
        seoSuite.init();
    });

    // =========================================================
    // MAIN NAMESPACE
    // =========================================================
    window.seoSuite = {

        init: function() {
            this.initCharCounters();
            this.initSerpPreview();
            this.initFormValidation();
            this.initBulkSelectAll();
            this.initTooltips();
            this.initSlugAutoGenerate();
            this.initAlerts();
        },

        // Auto-dismiss alerts after 5s
        initAlerts: function() {
            setTimeout(function() {
                $('.alert-success, .alert-info').fadeOut(400);
            }, 5000);
        },

        // Character counters
        initCharCounters: function() {
            var fields = [
                { input: '#field-meta-title', counter: '#title-count', fill: '#title-fill', max: 60, ideal_min: 40 },
                { input: '#field-meta-desc',  counter: '#desc-count',  fill: '#desc-fill',  max: 160, ideal_min: 100 },
            ];
            fields.forEach(function(f) {
                var el = $(f.input);
                if (!el.length) return;
                el.on('input', function() {
                    var len  = $(this).val().length;
                    $(f.counter).text(len);
                    var pct = Math.min(100, (len / f.max) * 100);
                    var color = len > f.max ? '#e74c3c' : (len < f.ideal_min ? '#f39c12' : '#27ae60');
                    $(f.fill).css({ width: pct + '%', background: color });
                });
            });
        },

        // Live SERP preview
        initSerpPreview: function() {
            var titleEl = $('#field-meta-title');
            var descEl  = $('#field-meta-desc');
            var slugEl  = $('#field-slug');

            if (!titleEl.length) return;

            function update() {
                var title = titleEl.val() || 'Page Title';
                var desc  = descEl.val() || 'Your meta description will appear here in Google search results...';
                var slug  = slugEl.val() || '/page-url/';

                $('#serp-title-preview').text(title.length > 60 ? title.substring(0, 57) + '...' : title);
                $('#serp-desc-preview').text(desc.length > 160 ? desc.substring(0, 157) + '...' : desc);
                $('#serp-url-preview').text(slug);
            }

            titleEl.on('input', update);
            descEl.on('input', update);
            slugEl.on('input', update);
        },

        // Form validation
        initFormValidation: function() {
            $('#seo-page-form').on('submit', function(e) {
                var title = $('#field-meta-title').val();
                var slug  = $('#field-slug').val();

                if (title.length > 255) {
                    e.preventDefault();
                    seoSuite.showError('Meta title is too long (max 255 characters).');
                    return false;
                }

                if (slug && !/^\//.test(slug)) {
                    $('#field-slug').val('/' + slug);
                }
            });
        },

        // Bulk select all
        initBulkSelectAll: function() {
            $('#cb-all, #cb-r-all').on('change', function() {
                var checked = $(this).is(':checked');
                $('input[name="ids[]"]').prop('checked', checked);
            });
        },

        // Tooltips
        initTooltips: function() {
            $('[data-toggle="tooltip"]').tooltip();
        },

        // Slug auto-generate from title
        initSlugAutoGenerate: function() {
            $('#field-meta-title').on('blur', function() {
                var slugField = $('#field-slug');
                if (slugField.val() || !$(this).val()) return;
                var slug = $(this).val()
                    .toLowerCase()
                    .replace(/[^\w\s-]/g, '')
                    .replace(/[\s_-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                if (slug) {
                    slugField.val('/' + slug + '/');
                    $('#serp-url-preview').text('/' + slug + '/');
                }
            });
        },

        // Show error
        showError: function(msg) {
            var alert = $('<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fa fa-times-circle"></i> ' + msg + '</div>');
            $('#seo-page-form').prepend(alert);
            $('html, body').animate({ scrollTop: 0 }, 300);
        },

        // Show success
        showSuccess: function(msg) {
            var alert = $('<div class="alert alert-success"><i class="fa fa-check-circle"></i> ' + msg + '</div>');
            $('#seo-suite-wrapper').prepend(alert);
            setTimeout(function() { alert.fadeOut(); }, 4000);
        },

        // AJAX helper
        ajax: function(url, data, callback) {
            $.ajax({
                url: url,
                type: data ? 'POST' : 'GET',
                data: data || {},
                success: callback,
                error: function(xhr) {
                    console.error('SEO Suite AJAX error:', xhr.status, xhr.responseText);
                }
            });
        }
    };

    // =========================================================
    // GLOBAL HELPERS (called from templates)
    // =========================================================

    window.seoCheckSlug = function() {
        var slug      = $('#field-slug').val();
        var excludeId = $('input[name="id"]').val() || 0;
        var status    = $('#slug-status');

        if (!slug) { status.html(''); return; }

        status.html('<i class="fa fa-spinner fa-spin"></i>');
        $.get(window.location.href.split('&action')[0] + '&action=ajax_check_slug', { slug: slug, exclude: excludeId }, function(r) {
            if (r.available) {
                status.html('<span class="text-success"><i class="fa fa-check-circle"></i> Available</span>');
            } else {
                status.html('<span class="text-danger"><i class="fa fa-times-circle"></i> Already in use</span>');
            }
        });
    };

    // Links that change data are sent as a POST with the session token
    $('body').on('click', '[data-seo-post]', function(e) {
        if (e.isDefaultPrevented()) { return; } // the admin cancelled
        e.preventDefault();
        $('<form method="post">').attr('action', $(this).attr('data-seo-post'))
            .append($('<input type="hidden" name="seo_token">').val(window.seoSuiteToken))
            .append($('<input type="hidden" name="id">').val($(this).attr('data-seo-id')))
            .appendTo('body').trigger('submit');
    });

    // Confirm bulk delete
    $('body').on('submit', 'form', function(e) {
        var action = $(this).find('[name="bulk_action"]').val();
        if (action === 'delete') {
            var checked = $(this).find('input[name="ids[]"]:checked').length;
            if (checked > 0 && !confirm('Delete ' + checked + ' selected item(s)? This cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        }
    });

    // Toggle checkbox label styling
    $('body').on('change', '.seo-toggle-input', function() {
        $(this).siblings('.seo-toggle-switch').toggleClass('active', $(this).is(':checked'));
    });

    // JSON formatter shortcut (Ctrl+Shift+F in code fields)
    $('body').on('keydown', '.seo-code-field', function(e) {
        if (e.ctrlKey && e.shiftKey && e.key === 'F') {
            try {
                var val = JSON.parse($(this).val());
                $(this).val(JSON.stringify(val, null, 2));
            } catch(ex) { /* not JSON */ }
        }
    });

})(jQuery);
