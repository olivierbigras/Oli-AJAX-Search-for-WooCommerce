=== Oli AJAX Search for WooCommerce ===
Contributors: bigrat95
Donate link: https://olivierbigras.com/
Tags: woocommerce ajax search, live product search, instant search, sku search, predictive search
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 9.0
WC tested up to: 11.2

WooCommerce AJAX search with instant, predictive product suggestions, SKU search, typo tolerance, and multilingual support.

== Description ==

**Oli AJAX Search for WooCommerce** adds a fast **WooCommerce AJAX search** bar to your store. As shoppers type, **live product search** suggestions appear instantly: products with image, price, SKU, and stock status, plus matching categories, tags, brands, posts, and pages.

Instead of running heavy database queries on every keystroke, the plugin builds its own inverted search index. **Instant search** stays quick on large catalogs, and results are ranked by relevance, with optional typo tolerance (fuzzy matching), synonyms, and stopwords.

= Why use a live product search? =

* Shoppers find products faster, without waiting for a full page reload.
* **Predictive search** suggestions guide visitors toward the right product, category, or brand.
* **SKU search** helps B2B buyers and returning customers who know the exact product code.
* Typo tolerance keeps results useful when a product name is misspelled.
* Search analytics (stored locally) show what people look for and which searches return no results.

= Live suggestions =

* Products with image, price, SKU, stock status, short description, and sale or featured badges
* Categories, tags, attributes, and brands
* Posts and pages
* Highlighted matching terms
* A "See all results" link that keeps the same relevance order on the WooCommerce search results page
* Optional details panel on hover, with add to cart
* Recent searches stored in the visitor's browser
* Full-screen overlay on mobile

= Search scope =

* Product title, content, and short description
* SKU, including variation SKUs
* GTIN / UPC / EAN / ISBN
* Attributes, categories, tags, brands, and custom fields
* Fuzzy matching with off, soft, normal, and hard levels
* Synonyms, stopwords, and include/exclude filters (product IDs, categories, on sale, featured)
* Option to hide out-of-stock products
* Adjustable relevance weights per field

= Fast custom index =

The plugin stores documents in its own database tables and builds them in background batches with Action Scheduler (when WooCommerce provides it) or WP-Cron. Product saves and stock changes update the index incrementally, and a scheduled rebuild (daily or weekly) keeps it fresh. A rebuild button with progress is available in WooCommerce → Oli AJAX Search. Repeated queries are served from a versioned cache.

= Place the search bar anywhere =

* Shortcode: `[oli_search]` or `[oli_ajax_search]`
* Widget: Oli AJAX Search bar
* Gutenberg blocks: search form and navigation item
* Navigation menu item
* Elementor widget
* Optional replacement of the default search forms of popular themes (Storefront, Astra, Kadence, GeneratePress, OceanWP, Blocksy, and more)

= Layouts and design =

* Four layouts: search bar, search icon, icon on mobile, icon on desktop
* Oval, oval compact, and rectangle styles
* Colors for the input, submit button, suggestions, hover, price, and highlighted terms
* Minimum characters, debounce delay, and number of suggestions

= Multilingual and multi-currency =

* TranslatePress, WPML, Polylang, and qTranslate-XT, with translated titles and descriptions indexed per language
* Prices are rendered with the WooCommerce price APIs, so currency plugins can filter them
* Compatible with WooCommerce High-Performance Order Storage (HPOS)

= Privacy and performance =

Search analytics are stored locally and can be exported as CSV. The plugin does not phone home, and scripts and styles load only on pages that display a search bar. The public suggestion endpoint is rate-limited per IP address, and private, draft, password-protected, and catalog-hidden products are never suggested.

== Installation ==

1. Upload the `oli-ajax-search-for-woocommerce` folder to `/wp-content/plugins/`, or install the plugin from Plugins → Add New.
2. Activate the plugin. WooCommerce 9.0 or newer is required.
3. Go to WooCommerce → Oli AJAX Search and click Rebuild index.
4. Add the shortcode, block, widget, or menu item, or enable theme form replacement.

== Frequently Asked Questions ==

= Does this plugin replace the default WooCommerce search? =

Yes, if you enable that option. You can replace the search forms of your theme, and submitting the form or clicking "See all results" opens the WooCommerce search results page with the same relevance order.

= Can shoppers search by SKU? =

Yes. Enable SKU search in WooCommerce → Oli AJAX Search → Search config. Variation SKUs are searched too, and GTIN / UPC / EAN / ISBN search is available as well.

= Does the live search tolerate typos? =

Yes. Fuzzy matching has four levels (off, soft, normal, hard), and you can add synonyms so that different words lead to the same products.

= Does it work with large catalogs? =

Yes. Suggestions come from a custom inverted index built in background batches, so each keystroke does not trigger a heavy product query.

= Is it compatible with multilingual plugins? =

Yes. TranslatePress, WPML, Polylang, and qTranslate-XT are supported, and the index stores translated product content per language.

= Is it compatible with HPOS? =

Yes. The plugin declares compatibility with WooCommerce High-Performance Order Storage (custom order tables).

= Is any data sent to remote servers? =

No, not by default. Analytics stay in your database. There are no tracking pixels and no plugin-initiated API calls. See **External services** below.

= What is the shortcode? =

`[oli_search layout="classic"]`

Layouts: `classic`, `icon`, `icon-flexible`, `icon-flexible-inv`.

== External services ==

This plugin does not phone home. Search suggestions, the product index, and analytics stay on your WordPress site. It does not call olivierbigras.com, PayPal, Google, Cloudflare Turnstile, Carto, Leaflet, Google Sheets, Google Fonts, or Adobe Typekit.

= Optional custom preloader image =

If you paste a preloader image URL in WooCommerce → Oli AJAX Search → Search bar, the visitor's browser requests that file from the host you entered. The plugin sends no other data to that host. Leave the field empty to use the built-in CSS spinner (no remote request).

= Author and donate links =

The plugin header and this readme link to https://olivierbigras.com/. Those links are documentation only. The plugin never requests that site.

== Changelog ==

= 0.2.3 =
* WordPress.org preparation: text domain aligned with the plugin slug (oli-ajax-search-for-woocommerce), bundled fr_CA and fr_FR translations renamed accordingly.
* Readme: Tested up to 7.2 and expanded description.
* Fixed accent stripping that depended on the server locale (iconv transliteration could split accented words such as "été").

= 0.2.2 =
* Exclude development files from the distributable ZIP (.distignore / export-ignore).

= 0.2.1 =
* Escaped remaining widget, admin, and Elementor output.
* Moved the Menus-screen script into an enqueued file.
* Documented external services (none by default; optional preloader URL is opt-in).
* Upgrade copies any remapped options to the current oli_as_ keys, then deletes the old keys.

= 0.2.0 =
* Settings tabs: Starting, Search bar, Autocomplete, Search config, Analytics, Indexer, Troubleshooting.
* Public search rate limit, catalog-visibility filtering, conditional assets, query cache, CSV export, scheduler, Elementor, qTranslate-XT, fr_CA.

= 0.1.1 =
* Stronger TranslatePress indexing, fuzzy levels, GTIN, brands, include/exclude, scheduled rebuild.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 0.2.3 =
WordPress.org preparation release. Settings and index data are unchanged.

= 0.2.2 =
Packaging-only release. Settings and index data are unchanged.

= 0.2.1 =
Settings and index data are kept. Rebuild the index only if suggestions look stale.

= 0.2.0 =
Rebuild the index after updating so visibility rules and new filter fields apply.
