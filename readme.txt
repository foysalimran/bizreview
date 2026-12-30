=== BizReview – Google Reviews Widget, Slider & Grid ===
Contributors: ThemeAtelier, shshakib2001
Tags: google reviews, reviews, google places, testimonials, review slider
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your Google Business reviews and rating in modern grid, slider, list, masonry and badge layouts with a block, shortcode, widget or Elementor.

== Description ==

**BizReview** displays reviews from your Google Business Profile on your WordPress site. Add social proof to your homepage, service pages or sidebar so visitors can see what your customers say, without leaving your site.

Enter a Google API key and your Place ID once. Then place reviews anywhere with the block, a shortcode, a sidebar widget or an Elementor widget. Each placement can use a different Place ID, so you can show reviews for several locations.

**🚀 [BizReview Pro](https://themeatelier.net/downloads/bizreview/) | 👩🏼‍💻 [Support](https://wordpress.org/support/plugin/bizreview/)**

= Modern layouts =

* **Grid** – responsive cards that adapt to the width of the area they are placed in.
* **Slider** – a lightweight, touch-friendly carousel with keyboard support and optional autoplay.
* **List** – a single readable column.
* **Masonry** – cards of different heights packed neatly together.
* **Rating badge** – a compact card with your average rating and review count.

Each review shows the reviewer's photo and name, their star rating, the review text and when it was posted. Long reviews are trimmed with an accessible "Read more" button. A summary header shows your business name, average rating, total review count and a **Write a review** button that opens Google.

The 14 classic layouts from earlier versions (grid styles 1–7, masonry style 8 and slider styles 9–14) are still included, so existing pages look exactly as before.

= Display options =

* **Minimum rating** – only show reviews with, for example, four stars or more.
* **Order** – Google's order, newest first, highest rating first or lowest rating first.
* **Hide reviews without text.**
* **Number of reviews** – up to five per place (Google's limit).
* **Colours, corner radius, columns, padding and background** for the modern layouts.
* **Place ID per placement** – use the default Place ID or set a different one in each block, shortcode or widget.
* **Google attribution**, as Google requires.

= Ways to add reviews =

* **Block** – "Google Reviews (BizReview)" with a live preview and every option in the sidebar.
* **Shortcode** – `[bizr_google_place]`. **BizReview → Shortcode Builder** builds it for you with a live preview.
* **Classic widget** – "Google Review [BizReview]", with a title, Place ID, place info, number of reviews, minimum rating and an optional "Write a review" link.
* **Elementor widget** – "Google Review", with all layouts and options.

= Fast, accessible and API-friendly =

* Supports Google's **Places API (New)** and keeps working with older keys that only have the legacy Places API.
* Styles and scripts load **only on pages that show reviews**. The modern layouts need no jQuery, icon fonts or carousel library.
* Google results are cached (6 hours by default, adjustable from 1 to 24 hours), and a failing key is not retried on every visit.
* **Test connection** and **Clear review cache** buttons on the settings page.
* Administrators see why reviews are missing (for example, a disabled API); visitors never see errors.
* Screen-reader friendly star ratings, keyboard-friendly slider and "Read more" buttons, and support for reduced motion.

= Pro features =

[BizReview Pro](https://themeatelier.net/downloads/bizreview/) adds:

* **Your own reviews** – add as many reviews and testimonials as you like, from any source, with categories, a minimum rating and the same modern layouts.
* **Rating badges** and a badge slider that link to your review profiles.
* **Facebook recommendations**, with your own Facebook Page access token.
* **Yelp review excerpts**, with your own Yelp API plan that includes reviews.
* WPBakery Page Builder elements and more Elementor widgets.

== Source code ==

The admin pages are a React app. The compiled files are in `src/Admin/assets/app`; the readable source and the build script are in `bizreview-admin` and `tools` at [github.com/foysalimran/bizreview](https://github.com/foysalimran/bizreview).

== Installation ==

1. In your WordPress dashboard, go to **Plugins → Add New Plugin** and search for "BizReview".
2. Click **Install Now**, then **Activate**.
3. In the [Google Cloud Console](https://console.cloud.google.com/), enable **Places API (New)** and create an API key.
4. Go to **BizReview → Settings → Google**, enter your API key and your [Google Place ID](https://developers.google.com/maps/documentation/places/web-service/place-id), save, and click **Test connection**.
5. Add the **Google Reviews (BizReview)** block to any page, or build a shortcode under **BizReview → Shortcode Builder**. You can also use the widget or the Elementor widget.

To install manually, upload the `bizreview` folder to `/wp-content/plugins/` and activate it on the **Plugins** screen.

== Frequently Asked Questions ==

= Why are only five reviews shown? =

The Google Places API returns at most five reviews for each place. That's a Google limit, not a plugin limit. Google also doesn't allow plugins to save its reviews to build a longer list. To show more, you can add reviews that customers sent you as your own with [BizReview Pro](https://themeatelier.net/downloads/bizreview/).

= Do I need a Google API key? =

Yes. Create a key in the Google Cloud Console and enable **Places API (New)** for it. Google may charge for API usage beyond its free tier. BizReview caches results (six hours by default) to keep the number of requests low.

= My key worked before. Do I need to change anything? =

No. Keys that only have the legacy Places API enabled keep working: BizReview tries the Places API (New) and falls back to the legacy API automatically, then remembers which one works. Google no longer lets new projects enable the legacy API, so new keys should use Places API (New).

= Reviews are not showing. What should I check? =

Open the page while logged in as an administrator: BizReview shows the reason (for example "API key not valid" or "API not enabled") in place of the reviews. Visitors don't see it. You can also click **Test connection** on the Google Settings tab.

= How do I find my Place ID? =

Use Google's [Place ID Finder](https://developers.google.com/maps/documentation/places/web-service/place-id), search for your business and copy the ID.

= Can I show reviews for more than one location? =

Yes. Set a different `place_id` in each shortcode, widget or Elementor widget.

= Can I hide low ratings? =

Yes. Set a minimum rating in the shortcode (`min_rating="4"`), the widget or the Elementor widget.

= What shortcode attributes are available? =

`[bizr_google_place style="grid" place_id="YOUR_PLACE_ID" place_info="show" max_rows="5" min_rating="4" sort="newest"]`

* `style` – `grid`, `slider`, `list`, `masonry`, `badge`, or a classic style `1` to `14`.
* `place_id` – leave out to use the default Place ID.
* `place_info` – `show` or `hide` the business summary.
* `max_rows` – up to 5. `min_rating` – 1 to 5.
* `sort` – `default`, `newest`, `highest` or `lowest`. `hide_empty` – `yes` hides reviews without text.
* `padding_top`, `padding_bottom` (pixels) and `bg_color`.
* Modern layouts only: `columns` (1–4), `lines` (lines of text before "Read more", `0` for the full text), `write_review` and `show_date` (`show`/`hide`), `autoplay` (`yes`/`no`), `accent_color`, `card_color`, `text_color` and `radius` (pixels).

**BizReview → Shortcode Builder** writes the shortcode for you.

= Why don't new reviews appear right away? =

Results are cached (six hours by default). New Google reviews appear when the cache refreshes. You can shorten the period or click **Clear review cache** under **BizReview → Settings → Google**.

= Does BizReview add review rich snippets (schema)? =

No. Google doesn't show review stars for reviews of a business published on that business's own website ("self-serving" reviews), and the reviews shown here belong to Google. Adding the markup would not produce stars and could break Google's guidelines, so BizReview leaves it out.

= Does the plugin work with other page builders? =

Yes. There is a dedicated block for the block editor and a widget for Elementor, and the shortcode works in any builder that supports shortcodes. Styles and scripts are added automatically wherever reviews are shown.

= Is it translation ready? =

Yes. All text uses the `bizreview` text domain.

== External services ==

This plugin connects to the **Google Places API** (Place Details) to fetch your business information and reviews. A request is sent from your server to `places.googleapis.com` (Places API (New)) and, for keys that only have the legacy API, to `maps.googleapis.com` when reviews are displayed and the cached copy has expired, or when an administrator clicks **Test connection**. The request contains your API key, the Place ID, your site address and, if set, the review language. No visitor data is sent.

The **Write a review** button links to Google's review form (`search.google.com`) and opens only when a visitor clicks it.

Reviewer profile photos and the business icon are loaded from Google's servers in the visitor's browser.

* [Google Maps Platform Terms of Service](https://cloud.google.com/maps-platform/terms)
* [Google Privacy Policy](https://policies.google.com/privacy)

== Screenshots ==

1. Modern Grid layout with the business summary, star rating and "Write a review" button.
2. Modern Slider layout. Works with the keyboard, swipe and optional autoplay.
3. Modern Masonry layout with custom accent, card colour and corner radius.
4. Modern List layout.
5. Rating Badge: your Google rating and review count in a compact card.
6. Classic Style 1. All 14 classic styles are still included.
7. Classic Style 9 carousel.
8. The Google Reviews block in the block editor, with a live preview and layout settings.
9. Google settings: API key, Place ID, API version, review language and cache, with a connection test.
10. Shortcode Builder with a live preview and a ready-to-copy shortcode.

== Changelog ==

= 1.6.1 – December 30, 2026 =
* Updated: The links to BizReview Pro open its new page on themeatelier.net.
* Updated: The description of BizReview Pro matches its current version. Pro no longer imports Google reviews, because Google doesn't allow storing them.
* Fixed: Links to a demo and documentation site that no longer exists.

= 1.6.0 – December 8, 2026 =
* New: Modern Grid, Slider, List, Masonry and Rating Badge layouts with a business summary, "Write a review" button and colour, radius and column options. The 14 classic styles are unchanged.
* New: "Google Reviews (BizReview)" block with a live preview.
* New: Support for Google's Places API (New), with automatic fallback to the legacy Places API for existing keys.
* New: Order reviews by newest, highest or lowest rating, and hide reviews without text (block, shortcode and Elementor).
* New: Review language and cache period settings.
* New: "Test connection" and "Clear review cache" buttons.
* New: Shortcode Builder with live preview, and a setup checklist on the redesigned settings page.
* New: Administrators see why reviews are missing; visitors never see errors.
* New: Optional "Write a review" link in the sidebar widget.
* Improved: Styles and scripts load only on pages that show reviews, and only the files the chosen layout needs. Removed an unused 5 MB icon font.
* Improved: Accessibility: star ratings are announced to screen readers, "Show more" links report their state, and slider arrows are labelled.
* Improved: Failed Google requests are cached for 10 minutes instead of being retried on every page view.
* Improved: Elementor widget options are grouped into Content and Style tabs, and the widget no longer prints its own copy of the slider script.
* Fixed: "Show more" could cut text in the middle of a character such as "&".
* Fixed: Several style-14 sliders on one page shared the same navigation dots.
* Fixed: The plugin removed Elementor's global stylesheet on every page.
* Fixed: The sidebar widget left an unclosed tag when a place had no reviews.
* Security: Shortcode colours and spacing are validated, and saving settings keeps the Facebook and Yelp keys used by BizReview Pro.
* Security: Removed the third-party Appsero usage-tracking SDK and its leftover data. This fixes a Missing Authorization issue in its opt-in handler.
* Security: Dismissing the offer banner now requires an administrator.
* Improved: Google results are now cached for six hours instead of being fetched on every page load.
* Fixed: A fatal error when the Google API returned an error or no reviews.
* Fixed: PHP warnings for missing widget and shortcode values.
* Fixed: Translations loading too early.
* Fixed: The free version now steps aside when BizReview Pro is active, so the two no longer conflict.
* Updated: The Elementor widget uses current Elementor APIs (requires Elementor 3.5+).
* Security: Plugin and widget settings are now sanitized when saved.
* Security: Ratings, profile images and admin notices are now escaped on output.
* Security: Blocked direct access to plugin PHP files.
* Improved: Translations now load automatically through WordPress, so the plugin no longer loads them itself.
* Improved: Code updated to WordPress coding standards after a full Plugin Check review (sanitized input, escaped output, safer database queries).
* Updated: Translation template (.pot).
* Tested: WordPress 7.2.

= 1.5.13 – January 2, 2026 =
* Updated: Plugin name, following WordPress.org naming guidelines.

= 1.5.12 – December 21, 2025 =
* Tested: WordPress 6.9 compatibility.

= 1.5.11 – October 25, 2025 =
* Tested: WordPress 6.8.3 compatibility.
* Improved: Codebase.

= 1.5.10 – April 22, 2025 =
* Fixed: Translation-related warning in WordPress 6.8.

= 1.5.9 – April 9, 2025 =
* Tested: WordPress 6.8 compatibility.
* Updated: Help page and readme content.

= 1.5.8 – February 20, 2025 =
* Fixed: PHP warnings related to the text domain.

= 1.5.7 – February 20, 2025 =
* Fixed: Stylesheet override issue.

= 1.5.6 – December 15, 2024 =
* Tested: WordPress 6.7.1 compatibility.

= 1.5.5 – November 19, 2024 =
* Tested: WordPress 6.7 compatibility.

= 1.5.4 – November 4, 2024 =
* Updated: Animation CSS for the review templates.

= 1.4.3 – September 23, 2024 =
* Updated: Dashboard menu, so the plugin options are easier to find.
* Updated: Plugin description and tags.
* Tested: WordPress 6.6.2 compatibility.

= 1.4.2 =
* Tested: WordPress 6.4.1 compatibility.

= 1.2 =
* Improved: Compatibility with the latest WordPress and PHP versions.
* Added: Elementor widget.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.6.0 =
Security and performance release: removes the Appsero SDK, caches Google reviews and fixes a fatal error when the Google API fails. Update recommended.
