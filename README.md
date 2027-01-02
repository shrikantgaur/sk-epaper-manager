# SK ePaper Manager

[![WordPress Plugin](https://img.shields.io/badge/WordPress-Plugin-5850ec.svg)](https://wordpress.org/plugins/sk-epaper-manager/)
[![Version](https://img.shields.io/wordpress/plugin/v/sk-epaper-manager?label=Version&color=blue)](https://wordpress.org/plugins/sk-epaper-manager/)
[![Tested Up To](https://img.shields.io/badge/WordPress-7.2-green.svg)](https://wordpress.org/plugins/sk-epaper-manager/)
[![PHP Requirement](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

Publish a digital newspaper, magazine or newsletter on WordPress. Upload each
day's pages as images or PDFs and readers get a proper ePaper reader: page rail,
zoom, print, download, keyboard and swipe navigation, and an archive they can
filter by edition, language and date.

---

## 🎬 Live Demo

Try it in your browser - no install, no signup. It opens a throwaway WordPress
site with sample editions already loaded.

**[▶ Open the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/shrikantgaur/sk-epaper-manager/main/blueprints/blueprint-standalone.json)**

The demo lands on the ePaper archive. Use the filters, open an edition to try the
reader, and look through the admin screens under **ePapers**. Nothing you do
affects anything - the site disappears when you close the tab.

The same demo is behind the **Live Preview** button on the
[WordPress.org plugin page](https://wordpress.org/plugins/sk-epaper-manager/).

---

## 🚀 Features

### For readers
* **Full screen reading**, and a bar with the previous and next edition and other cities.
* **Page reader** with sharp zoom, print (single page or all), download, keyboard arrows and touch swipe.
* **Page rail** of thumbnails - below the reader or as a side rail - with optional section names like Front Page, City, Sports.
* **Pages load on demand.** A 24 page edition no longer pushes every full size image on first paint.
* **Archive calendar** with every day that has an edition marked.
* **Archive filters:** search, Edition, Language, month and an exact edition date. The date picker only offers days that actually have an edition.
* **Sharing** of one exact page or a whole edition, without third-party scripts.
* **Related editions** under each reader, from around the date being read.
* **Accessible:** real buttons with labels, keyboard focus, a live region for the page counter, and reduced-motion support.

### For publishers
* **Custom post type** for editions, with **Editions** (city/regional) and **Languages** taxonomies.
* **One permanent link**, `/epapers/latest/`, that always opens the newest edition.
* **Main headlines as text** below the reader, in WhatsApp messages and in archive search.
* **Drag and drop** page ordering, a publication date, and a label per page.
* **Images or PDFs.** With Imagick and Ghostscript available, PDF pages can render as page images so zoom, print and lazy loading behave exactly like image editions.
* **Analytics** with reader engagement, top editions, share counts by page, live filtering and an edition date range.
* **Getting Started screen** with a step-by-step guide and one-click sample content.
* **Blocks and shortcodes** - `sk/epaper-viewer` and `sk/epaper-archive`, or the original shortcodes.

### Under the hood
* View counting runs through a REST beacon, so it **keeps working behind full page caching**. Repeat views from one visitor collapse over 24 hours and known bots are ignored.
* **Batched, resumable migrations**, so sites with thousands of editions upgrade without timing out.
* **Theme-overridable templates**, a configurable content width, and filters for developers.
* `uninstall.php` that **deletes nothing unless you opt in first**.

---

## 📸 Screenshots

| Add or edit an edition | Pages, order and labels |
| :---: | :---: |
| ![Add or edit an edition](assets/screenshots/screenshot-9.png) | ![Pages, order and labels](assets/screenshots/screenshot-3.png) |

| Archive with filters | The reader |
| :---: | :---: |
| ![Archive with filters](assets/screenshots/screenshot-2.png) | ![The reader](assets/screenshots/screenshot-1.png) |

| More editions | A full edition page |
| :---: | :---: |
| ![More editions](assets/screenshots/screenshot-6.png) | ![A full edition page](assets/screenshots/screenshot-4.png) |

| Editions taxonomy | Languages taxonomy |
| :---: | :---: |
| ![Editions](assets/screenshots/screenshot-12.png) | ![Languages](assets/screenshots/screenshot-13.png) |

| Getting Started | Analytics |
| :---: | :---: |
| ![Getting Started](assets/screenshots/screenshot-7.png) | ![Analytics](assets/screenshots/screenshot-5.png) |

| Shortcodes & Helper | Settings |
| :---: | :---: |
| ![Shortcodes and Helper](assets/screenshots/screenshot-8.png) | ![Settings](assets/screenshots/screenshot-10.png) |

---

## 🛠️ Installation

1. **Plugins → Add New**, search for *SK ePaper Manager*, install and activate.
   Or upload the `sk-epaper-manager` folder to `/wp-content/plugins/`.
2. Open **ePapers → Getting Started**. It walks through publishing your first
   edition, and can import sample content if you want to look around first.

**Requires:** WordPress 5.0+, PHP 7.4+.
For PDF page previews, the server needs Imagick with Ghostscript.

---

## 🧩 Shortcodes

### Single reader
```
[sk_epaper id="123"]
```

### Archive grid
```
[sk_epaper_archive count="6" edition="city-edition" language="english"]
```

| Attribute | Default | Notes |
| --- | --- | --- |
| `count` | `6` | How many editions to show |
| `edition` | – | Edition term slug |
| `language` | – | Language term slug |

In a PHP template:
```php
<?php echo do_shortcode( '[sk_epaper id="123"]' ); ?>
```

In the block editor, search for **ePaper** to insert the same thing as a block.

---

## 🧑‍💻 For developers

### Template overrides
Copy a template into your theme - the plugin looks there first:

```
yourtheme/sk-epaper/single-epaper.php
yourtheme/sk-epaper/archive-epaper.php
```

### Filters

| Filter | Purpose |
| --- | --- |
| `sk_epaper_content_max_width` | Width of the reader and archive, in pixels. `0` removes the limit. |
| `sk_epaper_archive_per_page` | Editions per archive page. |
| `sk_epaper_related_editions` | The related editions shown under the reader. |
| `sk_epaper_should_count_view` | Whether the current request counts as a view. |
| `sk_epaper_enable_view_beacon` | Turn view counting off entirely. |
| `sk_epaper_force_load_assets` | Load the viewer assets on a page the content scan cannot see. |

### Data
Stored on each edition as post meta: `sk_epaper_images` (attachment IDs),
`sk_epaper_edition_date`, `sk_epaper_page_labels`, `sk_epaper_views`.

Every global function from 1.2.x still exists and is still hooked under the same
name, so existing `remove_action()` and `remove_filter()` calls keep working.

---

## ⬆️ Upgrading from 1.x

Editions, settings, permalinks and shortcodes are unchanged and upgrade
automatically. Two things change visibly:

* **View counts grow more slowly.** Bots and repeat visits no longer count.
  Historical totals are preserved.
* **The archive is paginated** at 24 editions per page. Adjust it under
  **ePapers → Settings**.

---

## 📝 Changelog

### 2.5.1
* **Connect AI page:** clearer steps: which password to use, the switch of the extension in the Claude app, and what to do when Claude finds no ePaper tools or says "401" or "not allowed".

### 2.5.0
* **Connect AI page:** let the Claude app list your editions, read uploaded pages, make a draft with headlines, correct a draft and report total views. Off until you switch it on. Needs WordPress 6.9, the free MCP Adapter plugin and the [extension for Claude](https://github.com/shrikantgaur/sk-epaper-claude-extension).
* An AI app can only make and correct drafts. It has no way to publish or delete an edition, or to change a published one.
* Editions an AI app made are marked "Made with AI" in the list of ePapers. Only you see this.
* The ePapers menu has its own newspaper icon.
* Developers: action `sk_epaper_ai_draft_created`.

### 2.4.0
* **Readers:** full screen button, previous and next edition and other cities above the reader, and an archive calendar. Each has a switch in Settings.
* **Publishers:** Main Headlines box, share counts by page and network, headlines guide.
* City and date are added to page titles and share messages when the title lacks them.
* Developers: filters `sk_epaper_full_title`, `sk_epaper_show_edition_bar`, `sk_epaper_show_calendar`, `sk_epaper_count_shares`; action `sk_epaper_share_counted`.

### 2.3.0
* Better zoom, `/epapers/latest/`, `[sk_epaper id="latest"]`, `[sk_epaper_latest_button]`, and a warning when a multi-page PDF is added as one page.

### 2.2.0
* Header and footer fixed on block themes; view dedupe moved to its own small table. Details in [readme.txt](readme.txt).

### 2.1.0
**Sharing**
* Share buttons for WhatsApp, Facebook, X, copy link and the device share sheet, in the reader toolbar, under the reader and on archive cards.
* Plain links with inline SVG icons: no third-party scripts, SDKs or tracking.
* On for new installs; off on sites updating from 2.0 until an administrator enables it from a one-time notice or Settings.

**Page links**
* Every page has its own URL: `/epapers/{edition}/p/5/`, or `?epage=5` without pretty permalinks.
* The reader opens on the linked page and keeps the address bar in step with `history.replaceState`. Works behind full page caching.

**Link previews**
* Open Graph tags on single editions, using the shared page as the preview image. Skipped when Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework or Jetpack outputs its own.

**Admin**
* "Request a Feature" menu link and an "Early Access to Pro" card on Getting Started.
* A one-time, dismissible feedback prompt after a week of real use.

**Fixes**
* The reader toolbar now actually stays pinned while scrolling.

**Developers**
* Filters: `sk_epaper_show_review_notice`, `sk_epaper_feature_request_url`, `sk_epaper_early_access_url`, `sk_epaper_output_og_tags`.
* Constants: `SK_EPAPER_FEATURE_REQUEST_URL`, `SK_EPAPER_EARLY_ACCESS_URL`.

### 2.0.0
**Performance**
* Pages load on demand instead of all at once.
* Plugin CSS and JavaScript load only on pages that show an ePaper.
* The archive is paginated through the main query. It previously ran `posts_per_page = -1`, which could exhaust memory on sites with many editions.

**Reader**
* Added a page thumbnail rail, placeable below the reader or on either side.
* Added a related editions row under the reader.
* Added an optional PDF.js rendering mode, and a page-image mode for PDFs.
* Rebuilt navigation as real buttons with labels, focus states and a live page counter.

**Archive**
* Added search, Edition, Language, month and exact-date filters.
* Search now also matches taxonomy names and page labels.
* Taxonomy badges on a card link to their archive; the whole card is one link.

**Admin**
* Added a Getting Started screen and one-click sample content.
* Added per-page labels and an edition date range filter in Analytics.
* Analytics no longer drops editions that have never been viewed.
* Settings moved to the Settings API in a two column layout.

**Under the hood**
* Rebuilt around eight classes with a compatibility layer for every 1.2.x global.
* View counting moved to a REST beacon so it survives full page caching.
* Added batched, resumable migrations, `uninstall.php`, blocks, REST support and complete internationalisation.

### 1.2.0
* Drag-and-drop page reordering, Editions and Languages taxonomies, publication date picker, AJAX analytics dashboard, shortcode documentation and viewer settings.

### 1.1.6
* Fixed PDF upload visibility in the admin metabox and a frontend JavaScript error when displaying PDF attachments.

### 1.1.5
* Added direct file access protection in template files. Updated compatibility and PHP requirements.

Older entries are in [readme.txt](readme.txt).

---

## 📄 License

GPL v2 or later. See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html).
