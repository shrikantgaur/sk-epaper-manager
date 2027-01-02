=== SK ePaper Manager ===
Contributors: shrikantgaur
Tags: epaper, e-paper, newspaper, magazine, pdf
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish your newspaper or magazine online. Upload the pages and readers get a fast ePaper reader with zoom, archive and sharing.

== Description ==

**Put your printed paper on your own website.** Upload the pages of each edition as images or PDFs, set the date and publish. Readers open it on a phone or computer, zoom in to read, turn the pages and share them.

Made for daily and weekly newspapers, magazines, schools, colleges and societies.

**[Try the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/shrikantgaur/sk-epaper-manager/main/blueprints/blueprint-standalone.json)** - a temporary WordPress site in your browser with sample editions already loaded. No install and no signup.

= Publish an edition in 3 steps =

1. **Upload** all the pages together and drag them into order.
2. **Set** the date, and the city and language if you have more than one.
3. **Publish.** The edition appears in your archive at `/epapers/`.

= What your readers get =

* **Zoom that makes small print readable** - pinch or double tap on a phone, drag to move around the page, and a sharper image loads as they zoom in
* **Easy page turning** - swipe, arrow keys, or a strip of page thumbnails with names like Front Page, City and Sports
* **Full screen reading** - more of the page on a small phone
* **Previous and next day, and other cities** - one tap away, without going back to the archive
* **Every past edition** - a calendar that marks the days with a paper, filters for city, language and month, and search
* **Sharing of one exact page** - on WhatsApp, Facebook and X, or by copying a link that opens on that page
* **Print and download**, which you can switch off

= What you get =

* **One link that never changes** - `/epapers/latest/` always opens your newest edition. Put it in your menu, your WhatsApp group or a printed QR code once
* **Today's paper on your homepage** - add `[sk_epaper id="latest"]` once and it shows each new edition as you publish it
* **Several cities and languages** in one place, each with its own page
* **Headlines as text** - type the day's main headlines and they show below the reader, where Google and screen readers can read them, and in WhatsApp messages
* **Reader numbers** - see which editions are read most and which pages are shared most. Known bots and repeat visits are not counted
* **Your own look** - brand colour, width, thumbnails on the side or below, and templates your theme can override
* **Drafts made by AI, if you want** - ask the Claude app to make today's edition from the pages you uploaded. It reads the pages, fills in the headlines and saves a draft. You check it and publish it yourself. Off until you switch it on
* **Blocks and shortcodes** - for the block editor, Elementor, Divi and other page builders

= Yours, on your own site =

* Your pages stay in your own media library, on your own domain
* No account, no page limit and no watermark
* No tracking, and no scripts from other companies
* Pages load as the reader reaches them, so a long edition opens quickly
* Deleting the plugin never deletes your editions

= Shortcodes =

* `[sk_epaper id="latest"]` - the newest edition, always
* `[sk_epaper id="123"]` - one edition
* `[sk_epaper_latest_button text="Read today's ePaper"]` - a button to the newest edition
* `[sk_epaper_archive count="6" edition="delhi"]` - a grid of editions, for one city if you like

== Installation ==

1. In your dashboard go to **Plugins > Add New**, search for **SK ePaper Manager**, then install and activate it.
2. Open **ePapers > Getting Started**. One click adds sample editions, so you can see how everything looks. One more click removes them.
3. Go to **ePapers > Add New**, add your pages, set the date and publish.
4. Copy your permanent link from the edition screen and add it to your site menu.

== Frequently Asked Questions ==

= Is it really free? =

Yes. There is no page limit, no edition limit, no watermark and no account. A separate Pro add-on, now in early access, is for people who publish often; for example, it uploads a week of editions in one go. Nothing in this plugin stops working or waits for Pro.

= My paper is one PDF with many pages. What should I do? =

Turn it into one JPG image per page first, then add all the images together. Export JPG from the program you design the paper in, or use any PDF to JPG converter. About 2000 pixels wide keeps small text readable.

Each file you add becomes one page of the edition. If you add a PDF with several pages, the edit screen tells you so. **ePapers > Getting Started** has the steps.

= Does it support PDF files? =

Yes. Upload images, PDFs, or a mix of both in one edition. Each file counts as one page.

Under **Settings > PDF Rendering** you can choose how PDFs are shown:

* **Browser embed** - the browser's own PDF viewer.
* **Page images** (recommended) - WordPress generates a page image for each PDF, so zoom, printing, swiping and lazy loading behave exactly like an image edition.

Page images need Imagick with Ghostscript on the server. Most hosts have both. If yours does not, the browser embed still works.

= How do I show today's paper in my menu or on my homepage? =

For the menu, add a custom link to `/epapers/latest/` on your site. It always opens the newest edition, by the edition date you set. For one city use `/epapers/latest/your-city/`.

To show the paper itself, put `[sk_epaper id="latest"]` on your homepage, or add the **ePaper Viewer** block and choose *Always the newest edition*. If you use a page cache and the homepage shows an old edition, clear the cache after publishing.

= Can Google find the news inside my pages? =

Not from a picture of a page. Type the main headlines, and a short summary if you like, in the **Main Headlines** box when you add an edition. They show as text below the reader, and readers can find the edition by those words in your archive search. The first three also go into WhatsApp messages when someone shares the edition.

= Can readers share a single page? =

Yes. Sharing is on for new installs. If you updated from version 2.0 or older, turn it on under **ePapers > Settings > Sharing**. Readers can share the page they are on to WhatsApp, Facebook or X, copy the link, or use their phone's share menu. Choose whether the buttons appear in the reader toolbar, under the reader, or both. Edition cards in the archive get a share button too, for sharing a whole edition.

Every shared link opens the edition on that page: `/epapers/{edition}/p/5/` (or `?epage=5` on sites without pretty permalinks). As readers turn pages, the address bar follows along, so a bookmark or a copied URL also points to the right page.

= Can Claude or another AI app make my editions? =

Yes. It makes the draft; you check it and publish it. Open **ePapers > Connect AI** and follow the steps. You need:

* WordPress 6.9 or newer, and a site address with https://
* the free MCP Adapter plugin, from the WordPress team
* the Claude app on a Mac or Windows computer, with our free extension

Upload your pages to the Media Library, then ask in Claude: "Make a draft of today's Delhi ePaper from the pages I uploaded, and add the headlines."

The AI app can list editions, read pages, make drafts, correct drafts and tell you total views. It has no way to publish or delete an edition, or to change a published one. AI can misread small print, so read the headlines before you publish.

The Claude website and phone app, and ChatGPT, sign in with OAuth. WordPress needs one more plugin for that.

= Does the plugin send any data anywhere? =

Not on its own. If you switch on **Connect AI** and connect an app, that app receives the page pictures and edition details it needs to answer you, and its maker handles them under its own privacy policy. This is off until you switch it on.

View and share counts stay in your own database. To count a repeat visit only once, a scrambled visitor code is kept there for about two days and then deleted; the IP address itself is never stored.

Share buttons are ordinary links: nothing from WhatsApp, Facebook or X loads until a reader clicks one. The "Request a Feature", "Early Access" and "Tell us" links in the admin simply open a web page; the plugin itself never sends anything.

= I use Yoast SEO / Rank Math. Will I get duplicate Open Graph tags? =

No. The plugin skips its own Open Graph tags when Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework or Jetpack is adding them. You can also switch them off under Settings > Sharing.

= Can I try it before installing? =

Yes. [Open the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/shrikantgaur/sk-epaper-manager/main/blueprints/blueprint-standalone.json) (or use the *Live Preview* button on this page). It opens a temporary WordPress site with sample editions already loaded, and disappears when you close the tab.

Once installed, **ePapers > Getting Started** can create the same sample editions on your own site, and remove them again in one click.

= How are view counts calculated? =

A view is counted when a reader opens an edition, not when it appears in the archive list.

* The same reader opening the same edition again within 24 hours counts once, so refreshing does not inflate the number.
* Known search engine crawlers and bots are ignored.
* Counting happens through a small background request, so it keeps working on sites with full page caching.
* Views are counted per edition, not per page. Turning pages inside an edition adds nothing. Shares are counted per page.

= Does turning off the Download button stop people downloading pages? =

No. It only hides the button. A page has to load in the browser before anyone can read it, so a determined reader can always save it, and the files stay reachable at their direct addresses in your uploads folder.

Do not publish anything here that must stay private.

= Where are my ePapers displayed? =

* Archive: `/epapers/`
* Newest edition: `/epapers/latest/`, or `/epapers/latest/{edition-slug}/` for one city
* Single edition: `/epapers/{edition-name}/`
* One page of an edition: `/epapers/{edition-name}/p/5/`
* By city or region: `/epaper-edition/{edition-slug}/`
* By language: `/epaper-language/{language-slug}/`

= Can I embed an edition in Elementor, Divi or a normal page? =

Yes. Use `[sk_epaper id="123"]` for the reader or `[sk_epaper_archive count="6"]` for a grid. In the block editor, search for **ePaper** to insert the same thing as a block.

= Can I change the layout? =

Copy a template into your theme and the plugin will use yours instead:

* `yourtheme/sk-epaper/single-epaper.php`
* `yourtheme/sk-epaper/archive-epaper.php`

Editing the plugin's own files works too, but those changes are lost on the next update.

= The reader does not line up with the rest of my theme. =

Set **Settings > Content Width** to your theme's content width, or to 0 to remove the limit and let your theme's own container decide.

= Will it slow my site down? =

The plugin's CSS and JavaScript load only on pages that actually show an ePaper. Inside an edition, pages load as the reader reaches them rather than all at once, and archives are paginated.

= What happens to my editions if I delete the plugin? =

Nothing is removed unless you opt in first, under **Settings > On Uninstall**. Even then, only plugin settings and stored ePaper data are deleted - your ePaper posts and uploaded media are always left alone.

== Screenshots ==

1. Reading an edition: zoom, print, download and page thumbnails with names.
2. The archive: readers find any edition by city, language, month or date.
3. Adding pages: upload them together, drag into order and name them.
4. A full page with the strip of pages and more editions below it.
5. Analytics: which editions are read most, by city, language and date.
6. More editions, shown under every paper.
7. Getting Started: a short guide and one-click sample editions.
8. Shortcodes: build one, copy it and paste it anywhere.
9. Adding an edition: title, city and language.
10. Settings: choose which controls readers see.
11. Settings: brand colour, width and what happens on uninstall.
12. Editions: one for each city or region.
13. Languages, for papers published in more than one.

== Changelog ==

= 2.5.1 =
* Connect AI page: clearer steps. It now says which password to use, to check that the extension is switched on in the Claude app, and what to do when Claude finds no ePaper tools or says "401" or "not allowed".

= 2.5.0 =
* New: Connect AI page. Let the Claude app list your editions, read the pages you uploaded, make a draft with headlines, correct a draft and tell you total views. Off until you switch it on. Needs WordPress 6.9 and the free MCP Adapter plugin.
* An AI app can only make and correct drafts. It has no way to publish or delete an edition, or to change a published one.
* Editions an AI app made are marked "Made with AI" in your list of ePapers, and counted on the Connect AI page. Only you see this.
* The ePapers menu has its own newspaper icon.

= 2.4.0 =
**New for readers** (on after the update; each has a switch in Settings)
* Full screen button in the reader, on phones too.
* A bar above the reader with the date and city, links to the previous and next edition, and links to other cities.
* A calendar on the archive page with every day that has an edition marked.

**New for publishers**
* Main Headlines box on the edition screen: headlines and a short summary, shown as text below the reader. The first three headlines go into WhatsApp messages, and archive search looks in them too.
* Share counts in Analytics: which pages readers share, and where. Counted from this update on, when sharing is on.
* Getting Started: how to use headlines, and a table of what is in Free and in Pro.

**Changes**
* Page titles, search results and share messages now include the city and date when your title does not already have them.
* More Editions shows papers from around the date being read, not only the newest.
* Archive search finds every word you type, in any order.

**For developers**
* New filters: sk_epaper_full_title, sk_epaper_show_edition_bar, sk_epaper_show_calendar and sk_epaper_count_shares. New action: sk_epaper_share_counted.
* A theme with its own copy of the archive template will not show the calendar, and one with its own single template will not show the headlines, until the copy is updated.

= 2.3.0 =
**New**
* Better zoom: a sharper image loads as readers zoom in, the page can be dragged with a mouse or finger, and phones get pinch and double tap. On a computer, double click, trackpad pinch and the + - 0 keys work too.
* Latest edition link: /epapers/latest/ always opens your newest edition, and /epapers/latest/{city}/ the newest of one city. Copy it from the edition screen or Shortcodes & Helper.
* [sk_epaper id="latest"] shows the newest edition on any page, [sk_epaper_latest_button] adds a button to it, and the ePaper Viewer block has an "Always the newest edition" choice.
* The edit screen warns when a PDF with several pages is added, because it counts as one page of the edition, and explains how to fix it.
* Getting Started: how to use the latest edition link, and how to turn a PDF into page images.

**Changes**
* Scrolling past the reader on a phone no longer turns the page by accident.
* The Early Access card lists only what is ready or planned next.
* New editions can no longer take the address /epapers/latest/. An existing edition that has it keeps it.

**For developers**
* New filters sk_epaper_latest_id and sk_epaper_show_pro_line.
* Zoom now transforms .zoom-container instead of the image inside it.

= 2.2.0 =
**Fixes**
* Block themes (Twenty Twenty-Four, Twenty Twenty-Five and others): ePaper pages now keep the site header and footer. On WordPress 6.7+ the templates appear in the Site Editor and can be customised there; a single-epaper.html or archive-epaper.html in your theme always takes priority. WordPress 5.9 to 6.6 get the same layout through a fallback.
* View counting no longer writes per-visitor transients to wp_options. Repeat views are now collapsed through a small sk_epaper_stats table that keeps only the last two days. Existing view totals are untouched. If the table cannot be created, counting falls back to the old method.
* Faster reader, archive and analytics: page attachments, meta and featured images are loaded in a few queries instead of one per page.
* Admin CSS and JavaScript now load only on ePaper screens (and where an ePaper notice is shown), not on every admin page.
* Several readers on one page no longer share element ids. The first reader keeps the old ids (#zoom-in, #prev, ...) so existing custom CSS keeps working; every control also gets a class (.sk-epaper-zoom-in, .sk-epaper-prev, ...).
* [sk_epaper_archive count="-1"] is capped at 100 editions (filter sk_epaper_archive_shortcode_max).
* The edition date is validated on save; an invalid date no longer overwrites a good one.
* Sample (demo) editions no longer count towards the review notice.
* Analytics: "Total Pages" now shows the real number of pages across editions.

**For developers**
* New action sk_epaper_loaded, and filters sk_epaper_can_view, sk_epaper_restricted_html, sk_epaper_toolbar_buttons, sk_epaper_slide_html, sk_epaper_page_src, sk_epaper_page_file_url, sk_epaper_viewer_html, sk_epaper_settings_defaults, sk_epaper_load_admin_assets, sk_epaper_use_block_templates, sk_epaper_block_template_content, sk_epaper_stats_retention_days.
* New actions sk_epaper_viewer_start, sk_epaper_viewer_end, sk_epaper_register_settings, sk_epaper_settings_sections, sk_epaper_meta_box_after, sk_epaper_save_meta.
* Reader JavaScript events: sk-epaper:ready, sk-epaper:pagechange and sk-epaper:zoom, plus wrapper.skEpaper.goTo(page).
* Template bodies moved to templates/parts/ (overridable in yourtheme/sk-epaper/parts/). Existing theme overrides of single-epaper.php and archive-epaper.php keep working.

= 2.1.0 =
**Sharing**
* Added share buttons for WhatsApp, Facebook, X and copy link, plus the device share menu on phones. Readers share the exact page they are on.
* Added a Share button in the reader toolbar, alongside the bar under the reader. Choose toolbar, below, or both under Settings > Sharing.
* Added a share button on edition cards in the archive and the "More Editions" row, so readers can pass on a whole edition without opening it. Can be switched off under Settings > Sharing.
* Share buttons are plain links with inline icons. No third-party scripts, SDKs or tracking are loaded.
* New installs start with sharing on. Sites updating from 2.0 keep it off until an administrator turns it on, using a one-time notice or the setting.

**Page links**
* Every page of an edition has its own link: `/epapers/{edition}/p/5/`, or `?epage=5` without pretty permalinks.
* The reader opens on the linked page, and the address bar follows as pages are turned, without adding browser history entries.
* Out-of-range page numbers open the nearest valid page instead of breaking.
* Page links keep working on sites with full page caching.

**Link previews**
* Added Open Graph tags on single editions, so shared links show the shared page as the preview image. Skipped automatically when Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework or Jetpack adds its own. The canonical URL stays the edition's main permalink.

**Admin**
* Added a "Request a Feature" link in the ePapers menu and on the Getting Started screen.
* Added an "Early Access to Pro" card on the Getting Started screen.
* Added a one-time, dismissible prompt asking for feedback, shown only after the plugin has been in use for a week. It can be snoozed or dismissed for good.

**Fixes**
* The reader toolbar now stays at the top of the screen while scrolling through a long page, as intended in 2.0.

**Developers**
* New filters: `sk_epaper_show_review_notice`, `sk_epaper_feature_request_url`, `sk_epaper_early_access_url`, `sk_epaper_output_og_tags`.
* New constants: `SK_EPAPER_FEATURE_REQUEST_URL`, `SK_EPAPER_EARLY_ACCESS_URL`.

= 2.0.0 =
**Performance**
* Pages now load on demand instead of all at once. A 24 page edition no longer pushes every full size image (or every PDF iframe) on first paint.
* Embedded viewers below the fold wait until they are approaching the viewport before loading anything.
* Plugin CSS and JavaScript now load only on pages that actually show an ePaper, instead of on every page of the site.

**Reader**
* Added a page thumbnail strip below the reader for jumping straight to a page.
* Added an optional PDF.js rendering mode for real zoom and text selection on PDF editions (requires the PDF.js library in assets/vendor/pdfjs/; falls back to the browser embed otherwise).

**View counting**
* Rewritten to run through a REST beacon with a noscript pixel fallback, so counts keep working behind full page caching, where the old template based counter silently stopped.
* Repeat views from the same visitor now collapse over a 24 hour window and known bots are filtered out. Existing totals are preserved, but the counter will grow more slowly from now on because the numbers are closer to reality.
* Counting no longer writes to the database on every single page view.

**Archive**
* Added filters on the ePaper archive: search, Edition, Language, month and an exact edition date.
* The date picker only offers days that actually have an edition, and never a future date.
* Search now also matches Edition and Language names and page labels, not just the title and content.
* Editions and Languages on a card are clickable badges that filter the archive.
* Cards show the whole page at A4 proportions and the entire card is one link.

**Related editions**
* Added a "More Editions" row under the reader, matched first by Edition, then Language, then most recent.

**Admin**
* Added a Getting Started screen with a step-by-step guide, a shortcode reference and an explanation of how view counts work.
* Added one-click sample content: three demo editions with labelled pages, drawn on your own server, removable in one click.
* Added an edition date range filter to Analytics.
* Added per-page labels, so pages can be named Front Page, City, Sports and so on.
* Settings are laid out in two columns with a sticky save bar.
* Added a Content Width setting so the reader and archive line up with your theme, plus a `sk_epaper_content_max_width` filter.
* Added a Thumbnail Position setting: below the reader, or a rail on the left or right.

**Editor and blocks**
* Added "ePaper Viewer" and "ePaper Archive" blocks. Both render through the same code as the shortcodes, and both shortcodes continue to work unchanged.
* ePapers are now exposed through the REST API for blocks and headless use.
* Existing sites keep the classic editor for ePapers. New sites start on the block editor, and either can switch under ePapers > Settings.

**Accessibility**
* Navigation arrows are real buttons with labels and keyboard focus instead of decorative divs.
* Added a live region for the page counter, visible focus outlines, and reduced motion support.

**Admin**
* Settings now run through the WordPress Settings API with per field sanitisation.
* Added settings for archive page size, lazy loading, thumbnails, PDF mode, editor choice, and uninstall behaviour.

**Housekeeping**
* Restructured the plugin into classes under includes/. Every function that existed as a global in 1.2.x is still defined and still hooked under the same name, so existing remove_action() and remove_filter() calls keep working.
* Themes can now override the plugin templates by copying them to yourtheme/sk-epaper/.
* Added uninstall.php. It deletes nothing unless you opt in first, and never touches ePaper posts or uploaded media.
* Completed internationalisation: post type labels, the viewer chrome, and admin JavaScript strings are all translatable, with a Domain Path header.
* Added a batched, resumable data migration so sites with thousands of editions upgrade without timing out.
* Added phpcs configuration and a GitHub Actions workflow covering PHP 7.4/8.1/8.3.

= 1.2.1 =
* Fixed: ePaper archive and taxonomy pages loaded every edition in a single query (`posts_per_page = -1`), which could exhaust memory on sites with many editions. Archives are now paginated through the main query (default 24 per page, configurable in Settings).
* Fixed: Editions with no recorded views were missing from the Analytics table because the query required the views meta key to exist.
* Added: View counter meta is now initialised when an ePaper is published.
* Fixed: Arrow-key navigation affected every viewer on pages with multiple `[sk_epaper]` shortcodes, and fired while typing in form fields.
* Fixed: "Print All Pages" could silently do nothing or print blank pages; printing now waits for images to finish loading.
* Fixed: Print iframes were left in the DOM after every print.
* Fixed: The meta box save routine now runs only for the ePaper post type, skips revisions, and validates that submitted IDs are real attachments.
* Changed: Deactivation no longer unregisters the post type and taxonomies; it only flushes rewrite rules.
* Housekeeping: Added the `SK_EPAPER_VERSION` constant for asset versioning.

= 1.2.0 =
* Added Drag-and-Drop page reordering in Admin metabox via jQuery UI Sortable.
* Added "Editions" and "Languages" custom taxonomies for multi-city/language management.
* Added custom Edition Date picker meta field.
* Added shortcodes `[sk_epaper]` and `[sk_epaper_archive]` for page builder embedding.
* Added View Counter (`_sk_epaper_views`) and custom columns in Admin post list table.

= 1.1.6 =
* Fixed PDF upload visibility in admin edit screen metabox.
* Fixed frontend JavaScript error when displaying PDF attachments in ePaper viewer.

= 1.1.5 =
* Fixed direct file access protection in template files to prevent security issues.
* Updated "Tested up to" to 7.0 (current WordPress version).
* Updated PHP requirements to 7.4.

= 1.1.4 =
* Fixed Dashicons for zoom and print buttons on frontend.
* Updated template files for WordPress 6.9 compatibility.
* Minor UI improvements.

= 1.1.3 =
* Replaced all Font Awesome icons with WordPress Dashicons.
* Fixed minor UI issues for single ePaper template.
* Updated slider arrows to use Dashicons.
* General code and template improvements.

= 1.1.2 =
* Added sidebar to single ePaper template
* UI improvements and minor fixes

= 1.1.1 =
* Updated plugin header and readme stable tag for WordPress.org compliance
* Added local Font Awesome to replace CDN
* Fixed escaping output issues
* Prefixed global variables in templates
* Other minor code improvements

= 1.0 =
* Initial release — custom post type, image upload, archive and single templates.

== License ==

This plugin is licensed under the GPLv2 or later.  
See [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html)

== Upgrade Notice ==

= 2.5.1 =
Clearer steps on the Connect AI page. Nothing else changes.

= 2.5.0 =
Optional: let the Claude app make draft editions with headlines from the pages you upload. Off until you switch it on. Editions, settings, shortcodes and links are unchanged.

= 2.4.0 =
Readers get full screen reading, previous and next day links and an archive calendar, each with a switch in Settings. New Main Headlines box and share counts for you. Editions, settings, shortcodes and links are unchanged.

= 2.3.0 =
Better zoom on phones and computers, and one permanent link that always opens your newest edition. Editions, settings, shortcodes, links and view counts are unchanged.

= 2.2.0 =
Fixes missing header and footer on block themes and moves view dedupe out of wp_options into a small table. View counts, settings, shortcodes, blocks and URLs are unchanged.

= 2.1.0 =
Adds share buttons and links to individual pages. Sharing stays off on existing sites until you turn it on, so nothing changes on your public pages. Editions, settings, shortcodes and URLs are unchanged.

= 2.0.0 =
Major release: rebuilt internals, archive filters, blocks and a faster reader. Editions, settings, permalinks and shortcodes are unchanged and upgrade automatically. Expect two changes: view counts now exclude bots and repeats, and the archive is paginated.

= 1.2.1 =
Archive pages are now paginated (24 editions per page by default) instead of rendering every edition at once. Adjust the number under ePapers > Settings. No content, settings, or permalinks change.
