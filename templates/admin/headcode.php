<?php if (!defined('WHMCS')) { die('This file cannot be accessed directly'); } ?>

<div class="seo-headcode">
    <div class="seo-page-header">
        <h2><i class="fa fa-code"></i> Head Code Injection</h2>
    </div>
    <?php if (!empty($_GET['saved'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Head code saved.</div><?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-globe"></i> Global Head Code</h3></div>
                <div class="seo-panel-body">
                    <form method="post" action="<?= $moduleLink ?>&action=headcode_save">
                        <input type="hidden" name="seo_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <div class="form-group">
                            <label>Code injected into <code>&lt;head&gt;</code> on every page</label>
                            <textarea name="global_head_code" id="global-head-code" class="form-control seo-code-field" rows="18"
                                      placeholder="<!-- Google Analytics, Search Console, Facebook Pixel, etc. -->"><?= htmlspecialchars($globalCode ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fa fa-save"></i> Save Global Head Code
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-bolt"></i> Quick Insert Snippets</h3></div>
                <div class="seo-panel-body">
                    <p class="text-muted">Click to insert common tracking codes:</p>

                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('ga')">
                        <i class="fa fa-bar-chart"></i> Google Analytics 4
                    </button>
                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('gsc')">
                        <i class="fa fa-search"></i> Google Search Console
                    </button>
                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('gtm')">
                        <i class="fa fa-tag"></i> Google Tag Manager
                    </button>
                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('fb')">
                        <i class="fa fa-facebook"></i> Facebook Pixel
                    </button>
                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('hotjar')">
                        <i class="fa fa-fire"></i> Hotjar
                    </button>
                    <button class="btn btn-default btn-block btn-sm mb-1" onclick="seoInsertSnippet('clarity')">
                        <i class="fa fa-eye"></i> Microsoft Clarity
                    </button>

                    <hr>
                    <p class="text-muted"><small>
                        <i class="fa fa-info-circle"></i> For per-page code, edit the individual SEO page entry.
                    </small></p>
                </div>
            </div>

            <div class="seo-panel">
                <div class="seo-panel-header"><h3><i class="fa fa-warning text-warning"></i> Important Notes</h3></div>
                <div class="seo-panel-body">
                    <ul class="text-muted seo-note-list">
                        <li>Code is injected inside <code>&lt;head&gt;</code> on all client pages.</li>
                        <li>Supports HTML, <code>&lt;script&gt;</code>, and <code>&lt;meta&gt;</code> tags.</li>
                        <li>Invalid code can break your site. Test carefully.</li>
                        <li>Replace placeholder IDs with your real tracking IDs.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
var snippets = {
    ga: '<!-- Google Analytics 4 -->\n<script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"><\/script>\n<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag(\'js\', new Date());\n  gtag(\'config\', \'G-XXXXXXXXXX\');\n<\/script>',
    gsc: '<!-- Google Search Console Verification -->\n<meta name="google-site-verification" content="YOUR_VERIFICATION_CODE">',
    gtm: '<!-- Google Tag Manager -->\n<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({\'gtm.start\': new Date().getTime(),event:\'gtm.js\'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!=\'dataLayer\'?\'&l=\'+l:\'\';j.async=true;j.src=\'https://www.googletagmanager.com/gtm.js?id=\'+i+dl;f.parentNode.insertBefore(j,f);})(window,document,\'script\',\'dataLayer\',\'GTM-XXXXXXX\');<\/script>',
    fb: '<!-- Facebook Pixel -->\n<script>\n!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?\nn.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;\nn.push=n;n.loaded=!0;n.version=\'2.0\';n.queue=[];t=b.createElement(e);t.async=!0;\nt.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,\ndocument,\'script\',\'https://connect.facebook.net/en_US/fbevents.js\');\nfbq(\'init\', \'YOUR_PIXEL_ID\');\nfbq(\'track\', \'PageView\');\n<\/script>',
    hotjar: '<!-- Hotjar Tracking -->\n<script>\n(function(h,o,t,j,a,r){\n    h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};\n    h._hjSettings={hjid:YOUR_HJID,hjsv:6};\n    a=o.getElementsByTagName(\'head\')[0];\n    r=o.createElement(\'script\');r.async=1;\n    r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;\n    a.appendChild(r);\n})(window,document,\'https://static.hotjar.com/c/hotjar-\',\'.js?sv=\');\n<\/script>',
    clarity: '<!-- Microsoft Clarity -->\n<script type="text/javascript">\n(function(c,l,a,r,i,t,y){\n    c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};\n    t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;\n    y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);\n})(window, document, "clarity", "script", "YOUR_CLARITY_ID");\n<\/script>'
};

function seoInsertSnippet(key) {
    var ta = document.getElementById('global-head-code');
    ta.value = (ta.value ? ta.value + '\n\n' : '') + snippets[key];
    ta.scrollTop = ta.scrollHeight;
}
</script>
