# BIGBANG SEO for WHMCS

A free, open-source SEO addon for WHMCS. It gives your knowledgebase, announcements, product groups and homepage the tags that search engines read, and builds your sitemap every day. Built and maintained by [BIGBANG ITS](https://its.ae), UAE.

## Features

- **Titles and descriptions** for product groups, knowledgebase categories, announcements, the homepage and pages you add by path. If you leave a description empty, the module writes one from the content.
- **One canonical URL for each page**, without currency, template or tracking parameters
- **Noindex** for the cart, login and account pages, and for hidden, private or unpublished content
- **Language control**: choose which `?language=` copies search engines can index
- **XML sitemap**, rebuilt daily by the WHMCS cron
- **robots.txt editor** with a backup
- **301 and 302 redirects**, with regular expressions and loop checks
- **Structured data** (JSON-LD): Organization and WebSite by default, plus your own
- **Open Graph and Twitter tags**
- **hreflang** links that you define
- **SEO audit** that lists missing and duplicate titles and descriptions
- **Head code**, for all pages or a single page

It works with every WHMCS Friendly URLs mode, and when WHMCS is installed in a sub-folder.

## Requirements

- WHMCS 8.6 or later, or 9.x
- PHP 8.1 or later with mbstring

## Installation

1. Copy this folder to `modules/addons/seo_suite` in your WHMCS folder. The folder must be named `seo_suite`.
2. In the admin area, open the **Addon Modules** page, and activate **BIGBANG SEO**.
3. Click **Configure**, choose which admin roles may use it, and save.
4. Open **Addons > BIGBANG SEO** and click **Scan & Import Pages**.
5. Open **XML Sitemap** and click **Regenerate Sitemap**.

No `.htaccess` change is needed.

## Good to know

- The module writes `sitemap.xml` in your WHMCS folder. If another tool made the file, a copy is kept once as `sitemap.xml.seo_backup`.
- `robots.txt` changes only when you save it in the module. The previous version is kept as `robots.txt.seo_backup`.
- If WHMCS is in a sub-folder, search engines read `robots.txt` from the root of your domain, not from that folder.
- If your theme or another addon already prints a description or canonical tag, turn that one off so each page has only one.
- WHMCS themes print the title of a knowledgebase article themselves, so the browser title follows the article title.
- WHMCS has no public page for a single product, so products are not listed. Product groups are.
- Redirects run on pages that WHMCS serves. A path that your web server answers by itself never reaches the module.
- Head code is printed exactly as you type it. Give access only to admins you trust.

## Removing the module

Deactivating keeps your data. To remove everything, deactivate the module, delete the folder, and delete the tables `seo_pages`, `seo_redirects`, `seo_settings`, `seo_sitemaps`, `seo_hreflang` and `seo_schema`.

## Support

Open an issue on GitHub, or contact BIGBANG ITS at [its.ae/contact-us](https://its.ae/contact-us/). Help with installation is free.

## Licence

MIT. See [LICENSE](LICENSE). This is an independent module. It is not affiliated with or endorsed by WHMCS.
