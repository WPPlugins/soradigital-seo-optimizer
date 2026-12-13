=== SoraDigital SEO Optimizer ===
Contributors: soradigital
Tags: seo, schema, sitemap, redirect, search console
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.17.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete SEO toolkit — meta, 18 schema types, smart redirects, multi-project Indexing API and Search Console stats. Every feature is free.

== Description ==

SoraDigital SEO Optimizer is a full-featured SEO plugin built around one simple idea: **every feature is free**. There is no pro tier, no feature lock, no account to create and no registration nag. The things comparable plugins reserve for paid plans — advanced schema types, a redirect manager, indexing tools, Search Console data inside wp-admin — are all included and fully working.

**Schema without the paywall**

* 18 schema types for the main content type, including Course, Book, Job Posting and Software Application, each labelled with its current rich-result status (active, conditional, or semantic only) so you know what Google actually does with it.
* A guided builder adds up to 5 extra schema nodes per post (15 form-based types) — no JSON writing required. A raw custom JSON-LD field remains available for anything else.
* **Global schema templates**: set a default schema type per post type; it applies automatically — with the same automatic fields as a manual choice — whenever a post has no schema type of its own. A per-post choice always wins.
* FAQ, HowTo and Recipe are written **once, inside the post content** (Gutenberg block recommended; the text shortcode pattern is also supported): the visible section and the schema come from the same single source, so they can never drift apart.
* **HowTo detection**: if a post has no HowTo shortcode or block, a HowTo is also detected from a plain steps section in the body — a heading that announces steps (for example "Langkah-langkah…", "Cara…", "How to…" or "Tutorial…") followed by an ordered list or a run of sub-headings with at least 3 steps. Detection only adds schema; the body itself is never modified, and an explicit shortcode or block always wins.

**Redirects and 404s**

* Redirect manager with exact rules and prefix wildcards, a 404 monitor, automatic redirects when a published slug changes, and redirect suggestions generated from your real 404 log.

**Indexing and Search Console**

* Google Indexing API with **multiple Google Cloud projects**: add several service account keys and the plugin rotates across them, multiplying your daily quota, with a persistent queue and per-URL log.
* Built-in Search Console statistics — clicks, impressions, CTR and average position for the whole site and per post, including the top queries for each URL — using the same service account keys.
* Per-URL **index status** from the URL Inspection API, shown in each post's editor panel and in a site-wide list, with a one-click hand-off to the Indexing API when a URL is not indexed yet.
* **Keyword position history**: weekly snapshots of your top keywords' average positions (plus a manual snapshot button), with previous-position and change columns and a biggest-movers list — a position tracker built entirely on your own Search Console data, free.
* **IndexNow**: optionally notify participating search engines (Bing, Yandex and others) automatically when a post is published or its slug changes. The API key is generated for you and its key file is served by the plugin itself — no physical file is created. Off by default; drafts and trashed posts are never sent; a manual "submit homepage & latest posts" button and a short submission log are included.

**Everyday SEO**

* Meta titles/descriptions with template variables, per-term overrides, Open Graph and Twitter Cards, canonical and robots control.
* XML sitemap with image sitemap, a **video sitemap** (YouTube, Vimeo and video files extracted from post content; listed in the sitemap index only when it has entries) and a **Google News sitemap** (posts from the last 48 hours; always listed in the index), per-post hreflang pairs, automatic table of contents (shortcode, editor buttons, Gutenberg block) that never duplicates a hardcoded TOC, keeps FAQ questions as a single TOC entry, and titles itself in the post's language on multilingual sites.
* On-page SEO score (11 checks) in the editor, plus content health scans that find orphaned posts, duplicate featured images, **duplicate SEO titles and meta descriptions** (comparing the effective title — SEO title with a WordPress title fallback — and showing which source each post uses), and **images without alt text** (body images with a missing or empty alt attribute plus featured images without alt, worst posts first, up to 20).
* A bulk meta editor for fixing SEO titles, descriptions and focus keywords across many posts at once, and settings export/import as JSON — configuration only; keys and data never travel.
* Webmaster verification for Google, Bing, Baidu, Yandex, Pinterest and Norton Safe Web (plus custom meta tags): paste the code or the full meta tag — the code is extracted automatically — and the tags are printed in the head while head output is active.
* A Status & Tools page: a copyable system status report (plugin, WordPress, theme, plugins, server, database, constants, filesystem permissions) with a read-only error log viewer, plus database maintenance tools — clear the plugin cache/transients, clear the 404 log, re-create missing plugin tables, and recalculate all SEO scores in batches.
* An **llms.txt generator** (llmstxt.org format): a Markdown site map at `/llms.txt` for AI crawlers and answer engines, generated dynamically and cached — pick the post types and taxonomies to include, cap the items per section, and optionally append a short excerpt to every link. Password-protected and noindex content is skipped. Off by default.
* An **.htaccess editor** next to the robots.txt editor (Apache/LiteSpeed, administrators only): view and edit the file with a writability check, a clear breakage warning, and a one-step backup stored before every save that can be restored with one click — restoring swaps the backup with the current content, so it can itself be undone. Nothing is ever changed without an explicit save.
* **RSS feed content**: optional content before and/or after every feed item (with `%title%`, `%url%` and `%site%` variables) — for example a link back to the original article, so scraped copies still point home. Empty by default; feeds are untouched until you write something.
* A **Validate with Google Rich Results Test** button in every post's Schema meta box (and a homepage test link in the Schema settings) that opens Google's tester for the live URL in a new tab — disabled with an explanation until the post is published.

**Switching is safe**

The migration tool imports post meta and Open Graph data, redirects, and a subset of schema from your previous SEO plugin. It previews counts before it runs, never overwrites data SoraDigital SEO Optimizer already has, and never deletes the source data — so rolling back is simply reactivating the old plugin. If another SEO plugin is active, SoraDigital SEO Optimizer automatically disables its own head output to prevent duplicate tags.

== External services ==

This plugin can connect to the external services below **only when an administrator enables the relevant module and configures their own credentials** in the plugin settings. Nothing is sent anywhere before that, and the plugin never contacts the author's servers — there are none.

* **Google Indexing API** (https://indexing.googleapis.com) — used by the Indexing API module to notify Google when URLs are published, updated or deleted. Data sent: the URL and the notification type (URL_UPDATED or URL_DELETED), sent when a post is published/updated/deleted or when an administrator runs the queue manually. Authentication uses OAuth2 with your own Google Cloud service account keys; the service account must be an owner of the site property in Google Search Console for Google to accept notifications. Terms of Service: https://developers.google.com/terms — Privacy Policy: https://policies.google.com/privacy
* **Google Search Console API** (https://searchconsole.googleapis.com) — used by the Search Console module with a read-only scope and your own service account keys. It retrieves clicks, impressions, CTR and average position statistics for the property you configure and displays them in wp-admin; no site content is sent. The module also calls the URL Inspection endpoint of the same API: when an administrator clicks a "Check index status" button (or the weekly keyword snapshot runs), the plugin sends the inspected post URL and the configured property identifier to Google and stores the returned index verdict in the post's metadata. Terms of Service: https://developers.google.com/terms — Privacy Policy: https://policies.google.com/privacy
* **IndexNow** (https://api.indexnow.org) — used **only when an administrator enables IndexNow** in the plugin settings. When a post is published or its slug changes (or the administrator clicks the manual submit button), the plugin sends the site host, the site's public IndexNow API key, the key file location and the list of affected public URLs to the IndexNow endpoint, which relays them to participating search engines. The API key is not a secret: it is published by the plugin itself at `/{key}.txt` on your own site, as the protocol requires. Protocol documentation: https://www.indexnow.org/documentation — Terms of Service and privacy information: https://www.indexnow.org/terms

Service account private keys are stored encrypted in your own WordPress database.

== Installation ==

1. Upload the `soradigital-seo-optimizer` folder to `/wp-content/plugins/`, or install the zip via Plugins → Add New → Upload Plugin.
2. Activate SoraDigital SEO Optimizer.
3. On a fresh install, a four-step **setup wizard** opens automatically: your site details and type, feature defaults matched to that type, a one-click import from a previous SEO plugin (when its data is detected), and a summary with the optional Search Console / Indexing API next steps. The wizard can be skipped at any point and re-run later from **SoraDigital SEO Optimizer → Settings**; on upgrades it never opens by itself and never changes existing settings.
4. Open **SoraDigital SEO Optimizer → Settings** to set your organization details, title separator and templates.
4. Coming from another SEO plugin? Run **SoraDigital SEO Optimizer → Migration** — preview first, then import.
5. Optional: add service account JSON keys under **SoraDigital SEO Optimizer → Indexing API**, then choose the Search Console property and project under **Settings → Search Console**.

== Frequently Asked Questions ==

= Is everything really free? =

Yes. There is no pro version and nothing is locked, greyed out or limited to push an upgrade. There is also no account, registration or tracking — the plugin works fully offline from the author's side because the author has no servers involved.

= Can I migrate from my current SEO plugin? =

Yes. The migration tool imports post meta (SEO title, description, focus keyword, canonical, robots) and Open Graph fields from Rank Math, Yoast SEO and All in One SEO (including the `aioseo_posts` table), imports redirects from the previous plugin's redirect table, and converts a subset of stored schema (FAQ and HowTo become content shortcodes; simple Article, BlogPosting, NewsArticle and Product data becomes the main schema type). Every section previews its counts first, never overwrites existing SoraDigital SEO Optimizer data, and leaves the source data untouched.

= What do I need for the Indexing API module? =

Your own Google Cloud project with the Indexing API enabled and a service account JSON key. Add the key in the plugin, then add the service account email as an owner of your property in Google Search Console. You can add keys from several different projects; the plugin rotates across them (each project has its own 200 notifications/day quota from Google) and queues whatever exceeds the quota.

= How do the Search Console statistics work? =

They reuse the same service account keys with a read-only scope. Set the property (URL-prefix or sc-domain format) and the project in the settings, and make sure the property grants that service account access. Google's data is delayed by roughly three days, and the plugin caches results for 12 hours. If access is missing you will get a clear 403 explanation in the admin instead of a blank page.

= Why are FAQ, HowTo and Recipe written in the content? =

Because copying the same questions into a meta box as a second source is error-prone. In SoraDigital SEO Optimizer you write them once, inside the content. The recommended path is the Gutenberg block (FAQ, HowTo and Recipe blocks with repeatable fields); the plain-text shortcode pattern — `[sora_faq]` with `Q:`/`A:` lines — remains fully supported for the classic editor and for migrated content, and its parser tolerates the markup WordPress auto-formatting (wpautop) produces around the lines. Either way, the rendered section your visitors see and the JSON-LD schema Google sees are generated from that one source. A HowTo can also come from a plain steps section written as normal article text (see the detection note in the Description); no shortcode is required for that.

= What are the honest limitations? =

HowTo detection only reads one steps section anchored by a heading that announces steps; a list or sub-headings elsewhere in the article are never turned into schema. The SEO score is a basic 11-point on-page heuristic — there is no readability analysis. There is no third-party rank tracker; keyword positions and their weekly history come from your real Search Console data instead, which only exists for sites you own and reflects average positions over the selected range, not a live SERP scrape. The schema builder is a guided form, not a free-form drag-and-drop builder. Hreflang pairs are entered manually per post. The interface is in English and fully translatable (text domain `soradigital-seo-optimizer`); translations are managed through translate.wordpress.org, where other languages can be contributed. Strings inside the Gutenberg block editor scripts are not yet translatable.

= Does the plugin phone home or track me? =

No. The only external requests are to Google's APIs — only after you add your own service account keys — and, if you explicitly enable IndexNow, to the IndexNow endpoint, as described in the External services section above.

== Screenshots ==

1. The settings dashboard — feature cards, a live site snapshot and the setup wizard entry point.
2. The post editor meta box with the SEO score and its checklist.
3. The four-step setup wizard (step 1: site identity and site type).
4. Indexing API — multiple Google Cloud project keys with live quota usage.
5. Site health scan results.
6. The redirect manager with wildcard rule support.

== Changelog ==

= 2.17.4 =
* Fix: sitemap index lastmod now uses the newest lastmod of each 1,000-URL sub-sitemap chunk instead of the oldest item — the index previously showed stale dates (2019/2021/2024) even though the sub-sitemaps were fresh, because the list is sorted newest-first and the last item was taken. Content changes now also purge the affected sitemap URLs (index + that group's sub-sitemaps + video/news for posts) from the page cache automatically on publish, update, delete/unpublish, term changes, and media changes, so the index and sub-sitemaps stay fresh without manual purging. Sitemap responses now also send no-cache headers (no-store, no-cache, must-revalidate, max-age=0) so proxies such as Cloudflare never serve a stale cached copy of the index or any sub-sitemap.

= 2.17.3 =
* Fix: sitemap responses no longer send an X-Robots-Tag: noindex header, which made Google Search Console refuse to fetch the sitemap ("couldn't fetch") even though the URL returned 200 with valid XML. The index, post/taxonomy sub-sitemaps, video sitemap, and news sitemap now carry no robots header at all.

= 2.17.2 =
* Fix: keyword matching now ignores apostrophes (e.g. Papa's matches papas) — the SEO score checks for the focus keyword in the title, meta description, slug, intro, and subheadings strip straight and curly apostrophes from both sides before comparing, so possessive forms no longer score as missing.

= 2.17.1 =
* Fix: robots checkbox alignment in taxonomy settings — each checkbox and its label now stay together as one unit, so the flag groups (Noindex, Nofollow, Noarchive, Nosnippet, Noimageindex) in the per-taxonomy and author archive settings, the post editor meta box, and the Indexing API post type picker wrap cleanly on narrow screens instead of scattering boxes and labels across lines. Single checkbox labels in settings (such as Archive Schema) also keep a clean hanging indent when their text wraps.

= 2.17.0 =
* New: Settings → Sitemap now lets you choose which taxonomy archives get their own sub-sitemap ("Taxonomies in Sitemap" checkboxes). Tag archives are thin auto-generated listings, so post_tag is excluded by default; categories and other taxonomies stay included unless you uncheck them.

= 2.16.5 =
* Fix: the scrollable table wrapper now has an explicit full width, so on sites where the admin layout makes the wrapper's automatic width collapse (observed on the Content Health tables), the table area spans the whole card and scrolls the full table width instead of clipping mid-card.

= 2.16.4 =
* Fix: Bulk Meta Editor form columns now keep usable widths inside the scrollable table on narrow screens (Title and SEO Title at least 220px, Meta Description 280px, Focus Keyword 180px), with inputs and textareas filling their column.

= 2.16.3 =
* Fix: all remaining admin data tables (Redirects & 404 Monitor, Content Health reports, Indexing API keys/queue/log, Bulk Meta Editor, IndexNow log, migration previews, and more) now use the same horizontally scrollable wrapper as the Search Console tables, so on narrow screens they keep their shape and scroll sideways instead of squeezing the first column into one word per line.

= 2.16.2 =
* Fix: the Settings link on the Search Console page now deep-links straight to the Search Console settings tab instead of landing on the settings page's first tab.

= 2.16.1 =
* Fix: Search Console page tables (Top Pages, Top Keywords, position history, index status) are now wrapped in a horizontally scrollable container with a minimum table width, so on narrow screens the URL/keyword column no longer squeezes into one character per line — the table keeps its shape and scrolls sideways instead. Desktop layout unchanged.

= 2.16.0 =
* New: **llms.txt generator** — an optional Markdown site map at `/llms.txt` (llmstxt.org format) for AI crawlers and answer engines. Settings → llms.txt & RSS: enable toggle, post type and taxonomy sections, max items per section, and optional excerpts after each link. Served dynamically with a one-hour cache that refreshes when content changes; password-protected and noindex content is skipped. Off by default.
* New: **.htaccess editor** on the Status & Tools page, next to the robots.txt editor. Apache/LiteSpeed only (other servers get a clear notice instead of an editor), administrators only, with a writability check and a prominent warning that invalid rules can break the site. Every save first stores the previous content as a backup; Restore swaps the backup with the current content, so a restore can itself be undone. The file is never modified without an explicit save.
* New: **RSS feed content** — optional content before and/or after every RSS feed item, with `%title%`, `%url%` and `%site%` variables and basic HTML allowed (plain text is wrapped in a paragraph). Empty by default, so feeds are unchanged until you write something.
* New: **Validate with Google Rich Results Test** button in the post Schema meta box — opens Google's tester for the post's live URL in a new tab; disabled with a tooltip until the post is published. The Schema settings tab links the same test for the homepage.

= 2.15.6 =
* New: migration now cleans stale `Sitemap:` lines out of robots.txt — a previous SEO plugin often leaves its own sitemap URL behind (for example `sitemap_index.xml` or `wp-sitemap.xml`), which keeps pointing search engines at a sitemap that no longer exists after switching. The new "robots.txt Cleanup" section on the Migration page shows exactly which lines will be removed before anything changes, keeps exactly one canonical `Sitemap:` line for this plugin's sitemap, and leaves the rest of robots.txt untouched; the setup wizard runs the same cleanup automatically as part of its import step.
* New: every sitemap file (the index and all child sitemaps) now carries a generator credit comment, so anyone viewing the sitemap source can see which plugin produced it.

= 2.15.5 =
* Fix: the automatic table of contents no longer renders on the front page, the blog posts index, or static pages — it is an article feature, so non-article views are skipped (the per-post "Always show" override still wins, and manually inserted TOC shortcodes/blocks are unaffected).
* New: hand-made table-of-contents lists are recognized automatically — a list of in-page links whose texts match the article headings is treated as an existing TOC (stored anchor slugs are honored when heading ids are added), so hand-built TOCs keep working without a second automatic TOC on top.

= 2.15.4 =
* Fix: legacy TOC links in any slug format now resolve — when a post already contains a table of contents, stored anchor links (e.g. camelCase splits or underscores from a previous plugin) are honored when heading ids are added at render time, so old TOC links keep working after switching plugins. The plugin's own TOC ids are unchanged.

= 2.15.3 =
* New: manual table-of-contents lists are migrated automatically at render time — a "Daftar isi" / "Table of Contents" heading followed by a plain list is recognized, its items become clickable links to the matching headings, and the automatic TOC is no longer added on top, so articles show a single working TOC with no content edits needed.
* Fix: the default TOC title is now localized at render time — sites storing the English default "Table of Contents" (or an empty title) show the translated title (e.g. "Daftar Isi" on Indonesian sites) with no settings change; custom titles are unchanged.
* Fix: cleaner TOC list without bullet markers — the TOC no longer draws its own bullets and suppresses theme list markers, so items show as a clean link list separated by hairlines.
* Change: the TOC now lists H2 headings only by default (depth default changed from H2 + H3 to H2 only); sites with an explicitly saved depth keep theirs.

= 2.15.2 =
* Fix: tables of contents left in content by another SEO plugin keep working after switching — heading anchor IDs are now added at render time even when an existing TOC is detected, so its stored links no longer point to missing anchors (our own TOC is still not added on those posts).

= 2.15.1 =
* Fix: meta box saving in the block editor — the Search Console panel no longer nests a form inside the editor form, which previously made the editor's save request carry the panel's action and nonce instead of the post save, so meta box fields were silently not saved.

= 2.15.0 =
* New: Breadcrumb display — show the breadcrumb trail with the [sseo_breadcrumb] shortcode or the new Breadcrumb block. It reuses the same trail as the BreadcrumbList schema (site name → ancestors/categories → current post), stays hidden on the homepage, and the separator and home label are configurable in Settings → Titles & Templates (shortcode attributes and block settings can override them per instance).
* New: robots.txt editor in Status & Tools → robots.txt — custom content replaces the virtual robots.txt, with a read-only preview of the current effective output and a warning when a physical robots.txt file in the site root makes the editor ineffective.
* New: Minimum Role setting (Settings → General) — choose the lowest role (Administrator, Editor, or Author) that can open and save the plugin's admin screens. Only administrators can change this option; per-post checks such as the meta box are unchanged.

= 2.14.0 =
* New: Auto Alt Text generator — fills missing image alt text from the attachment title or file name. Run it in bulk from Content Health → Images Without Alt Text (with a preview), or enable "Auto-generate alt text on upload" in Settings → General to fill new uploads automatically. Existing alt text is never overwritten, and camera-style or hash-like file names are skipped.
* Fix: schema migration batches now always move forward — posts that are already migrated no longer use up the per-run batch, so repeated runs reach the whole site instead of rescanning the first batch.

= 2.13.0 =
* Fix: redirect migration now reads the old plugin's real table columns (url_to / header_code) — previously every rule was skipped as "empty destination" and no redirects were imported.
* Fix: meta migration batches now always move forward — posts that are already filled no longer use up the per-run batch, so repeated runs reach the whole site instead of rescanning the first batch.
* Fix: the %currentyear% template variable (plus the %name% and %sitedesc% aliases) is now supported in titles and descriptions, so migrated templates no longer print it literally.
* Fix: when "Discourage search engines" (blog_public) is off, the robots meta tag now says noindex/nofollow and only one robots tag is printed (the core tag is suppressed on pages where SoraDigital SEO Optimizer prints its own).
* New: the setup wizard pre-fills organization name, logo and social profiles (sameAs) from the previous SEO plugin when those fields are still empty, marked "Imported from your previous SEO plugin — review and save." Nothing is saved until you save the step.
* New: Global Settings migration on the Migration page — maps the old plugin's site-wide settings (organization identity, title separator, homepage/search/404 and per-post-type templates, noindex switches, disabled date/author archives, advanced robots directives, per-taxonomy and author archive titles/descriptions/robots/schema switches, Local SEO business type, opening hours and email) into SoraDigital SEO Optimizer. Only settings still at their default are filled; anything already customized is left untouched, and a preview count is shown before running.

= 2.12.1 =
* Tweak: in the Bulk Meta Editor, the pagination now sits on the same row as the Save Changes button (button left, pagination right) instead of below it.

= 2.12.0 =
* New: Local SEO settings tab — a business profile (business name with fallback to the Organization Name, business type, postal address, phone, email, opening hours, price range, geo coordinates, map URL). When a name and address are filled in, a LocalBusiness schema node is added to the site-wide @graph next to the Organization node. All new settings are included in settings export/import.
* Tweak: the Settings page tabs are reorganized — the long General tab is split up: Homepage & Archives templates moved to Titles & Templates, and the noindex switches, disable-archive switches, advanced robots directives, per-taxonomy archive controls and author archive controls moved to a new Archives & Robots tab. No settings, field names or behaviour changed.

= 2.11.3 =
* Tweak: admin notices from other plugins are now hidden on SoraDigital SEO Optimizer screens, keeping those pages clean; this plugin's own notices (SEO conflict warning, Indexing API warning) still show. Nothing changes outside this plugin's pages.

= 2.11.2 =
* Tweak: wizard buttons now have breathing room below the form fields (added top margin inside the wizard panel).

= 2.11.1 =
* Tweak: the setup wizard now matches the premium admin look of the other SoraDigital SEO Optimizer pages — gradient header banner with a version pill, pill step indicator, card panel, clickable site-type cards and pill buttons. All wizard fields, steps and behaviour are unchanged.
* Tweak: Bulk Meta Editor pagination now uses the same pill style as the 404 log and Content Health, and the editor shows 10 posts per page (was 20).
* Tweak: the Head Output stat card on the Settings page now colours its status value — green when ACTIVE, red when INACTIVE because another SEO plugin is active.

= 2.11.0 =
* New: per-taxonomy archive settings in the Homepage & Archives section — a title template, a description template, robots flags (noindex, nofollow, noarchive, nosnippet, noimageindex) and a "disable archive schema" switch for each public taxonomy, plus the same title, description and robots controls for author archives. New %term_description% template variable. A per-term override on the term edit screen still wins over the per-taxonomy template.
* New: misc archive controls — 404 and search title templates, a noindex search results switch (on by default, as before), noindex paginated archive subpages, noindex password-protected posts (on by default), noindex paginated single posts, and switches to disable date and author archives (301 redirect to the homepage).
* New: advanced robots directives (max-snippet, max-video-preview, max-image-preview) as global settings, with per-post overrides in the SEO meta box.
* All new settings are included in settings export/import.

= 2.10.2 =
* Tweak: the default 404 log limit is now 100 rows (was 1000). Sites that already saved a limit keep their saved value.

= 2.10.1 =
* New: 404 monitor settings in the Redirect settings section — a log limit (default 1000 rows, 0 = unlimited; when exceeded, the rows with the fewest hits and the oldest last-seen time are pruned automatically, checked at most once per hour) and custom path exclusions (one pattern per line: a leading / matches that exact path, a trailing * matches a prefix, anything else matches paths containing it, case-insensitive). The 404 Log tab now shows the current row count and the active limit. Both settings are included in settings export/import.

= 2.10.0 =
* New: a Status & Tools page with three tabs. System Status shows a copyable report (plugin and database versions, WordPress, active theme, active plugins, server and PHP extensions, database, WordPress constants, filesystem permissions) and the last 100 lines of the debug error log (read-only). Database Tools can clear the plugin cache and transients, clear the 404 log, re-create any missing plugin tables, and recalculate all SEO scores in batches of 100 with a progress display. Import & Export renders the same settings transfer section as the Settings page.
* New: webmaster verification in a new Settings tab (Webmaster Tools) — Google, Bing, Baidu, Yandex, Pinterest and Norton Safe Web codes, plus custom meta tags (one per line). Paste the code or the full meta tag; the code is extracted and stored, and the tags are printed in the head while head output is active. The seven new settings are included in settings export/import.

For the full version history, see the [changelog on the plugin website](https://www.sora.ai.in/plugins/seo-optimizer/changelog/).

== Upgrade Notice ==

= 2.9.5 =
Admin UI restyle: tabbed pages now match the SoraDigital Internal Linker look (filled pill tabs, card panels, gradient header banner), and pagination uses pill buttons. No settings or data changes.

= 2.9.4 =
Content Health lists are now paginated (20 per page), and the active-tab accent is now the Sora logo blue. No settings or data changes.

= 2.9.3 =
Small fix: active tab label is now bright green instead of near-black dark green. No settings or data changes.

= 2.9.2 =
Admin UI polish: green active-tab accent, status cards in one row, paginated 404 log, and tabbed Content Health and Migration pages. No settings or data changes.

= 2.9.1 =
Small Settings-page fix: the main "Save Settings" button no longer shows on the IndexNow and Tools tabs, which have their own buttons. No settings or data changes.

= 2.9.0 =
The Settings page now uses vertical tabs instead of one long page. Presentation only: the same form, fields, and save behavior — no settings or data changes.

= 2.8.1 =
Cosmetic only: the plugin description on the Plugins screen is now one short sentence. No behavior, settings, or data changes.

= 2.8.0 =
The plugin has been renamed to SoraDigital SEO Optimizer (new slug and text domain `soradigital-seo-optimizer`). Settings and all stored data are unchanged, and exports from older versions still import. Security hardening from the wordpress.org review is included: custom JSON-LD is validated before storage, JSON-LD output cannot break out of its script tag, admin strings are escaped on output, and admin scripts are enqueued properly.

= 2.6.0 =
The text FAQ shortcode parser now handles every wpautop output form, so `[sora_faq]` text sections render exactly as their schema did. Posts without a HowTo shortcode/block may gain a detected HowTo schema node from a steps section (min. 3 steps). No settings or data are changed.

= 2.5.3 =
Code hygiene only — comments were cleaned up; the plugin behaves exactly as in 2.5.2. No settings or data are changed.

= 2.5.2 =
One fix: the version-upgrade routine (re-registering and soft-flushing rewrite rules on version change) now also triggers on front-end requests, not only in wp-admin, so file-overwrite updates get working routes without an admin visit. No settings or data are changed.

= 2.5.1 =
Fixes two silent issues: text-pattern FAQ shortcodes could render nothing on wpautop-processed content (schema unaffected), and file-overwrite updates never received newer rewrite rules. The upgrade routine now re-registers and soft-flushes the plugin's rewrite rules automatically.

= 2.5.0 =
Adds IndexNow notifications (off by default), global per-post-type schema templates, three new content health scans (duplicate titles, duplicate descriptions, images without alt text), a video sitemap and a Google News sitemap. No existing settings or data are changed.

= 2.4.0 =
Adds a hardcoded-TOC guard with language-aware TOC titles, settings export/import (configuration only), and a bulk meta editor. No settings or data are changed by the upgrade; posts that already contain a hardcoded TOC will simply stop receiving the automatic TOC.

= 2.3.0 =
Adds URL Inspection index status checks and weekly keyword position snapshots to the Search Console module. A new weekly WP-Cron event is scheduled automatically; index status results are cached in a new post meta key and snapshots in a new option. No settings change.

= 2.2.0 =
The interface is now in English with full translation support; the bundled Indonesian (id_ID) translation keeps the previous wording on Indonesian sites. No settings or data changes.

= 2.1.1 =
Public-package preparation only: migration keys are written as literals (same values as before) and the wordpress.org readme was added. No settings or data changes.
