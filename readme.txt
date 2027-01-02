=== BizReview – Google Reviews Widget & Social Feeds ===
Contributors: ThemeAtelier, shshakib2001
Tags: google reviews, reviews, google places, testimonials, review slider
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show Google reviews and social feeds in grids, sliders and badges, and collect new reviews with a form. Block, shortcode and Elementor.

== Description ==

**BizReview** displays reviews from your Google Business Profile on your WordPress site. Add social proof to your homepage, service pages or sidebar so visitors can see what your customers say, without leaving your site.

Connect Google with your own API key and find your business by name. Then design a widget with a live preview and place it anywhere with a block, a shortcode or an Elementor widget. You can connect several places and make a widget for each of them.

You can also show reviews of your WooCommerce products, reviews of your plugin on WordPress.org and reviews you add yourself, collect new reviews with a form, and show your social media posts.

**🚀 [BizReview Pro](https://themeatelier.net/downloads/bizreview/) | 👩🏼‍💻 [Support](https://wordpress.org/support/plugin/bizreview/)**

= Modern layouts =

* **Grid** – responsive cards that adapt to the width of the area they are placed in.
* **Slider** – a touch-friendly carousel with options for autoplay, speed, loop, arrows, dots, keyboard and mouse wheel.
* **List** – a single readable column.
* **Masonry** – cards of different heights packed neatly together.
* **Rating badge** – a compact card with your average rating and review count, on a page or floating in the corner of every page.

Each review shows the reviewer's photo and name, their star rating, the review text and when it was posted. Long reviews are trimmed with an accessible "Read more" button. A summary header shows your business name, average rating, total review count and a **Write a review** button that opens Google.

The 14 classic layouts from earlier versions (grid styles 1–7, masonry style 8 and slider styles 9–14) are still included, and existing shortcodes, blocks and widgets keep working.

= Display options =

* **Minimum rating** – only show reviews with, for example, four stars or more.
* **Order** – Google's order, newest first, highest rating first or lowest rating first.
* **Hide reviews without text**, or reviews shorter than the length you choose.
* **Number of reviews** – up to five per place with a Google API key (Google's limit).
* **Columns for five screen sizes**, from large desktop to mobile.
* **Colours, light and dark scheme, card style, corner radius, text size and spacing.**
* **"Read more" button** – on, off, or a link to a page of your choice.
* **Original text or Google's translation.**
* **Google attribution**, as Google requires.

= Ways to add reviews =

* **Saved widgets** – design a widget under **BizReview → Widgets**, then show it with the "BizReview Widget" block, the "BizReview Widget" for Elementor or `[bizreview id="…"]`. A change to the widget appears everywhere it is used.
* **Google block** – "Google Reviews (BizReview)" with a live preview and every option in the sidebar.
* **Classic shortcode** – `[bizr_google_place]`. **BizReview → Widgets → Classic shortcodes** builds it for you with a live preview.
* **Classic widget** – "Google reviews [BizReview]", with a title, Place ID, place info, number of reviews, minimum rating and an optional "Write a review" link.
* **Elementor widget** – "Google reviews", with all layouts and options of the classic shortcode.

= More than Google =

* **Your own reviews** – add reviews and testimonials that customers sent you, with photo, rating, date and platform. They can be translated with WPML and Polylang.
* **WooCommerce** – show the reviews of all products, or of the product a visitor is looking at.
* **WordPress.org** – show the ten newest reviews of your plugin.

= Collect reviews =

* **Review form** – as the "BizReview Form" block or `[bizreview_form]`. New reviews wait for your approval.
* **Review links with QR codes** to print or share.
* **Email requests** – ask a customer for a review. Every email has a link to stop them.

= Social feeds =

Show your posts as well as your reviews. Open **BizReview → Platforms**, click the network and connect it. One more click creates the feed with a design that suits it, and its shortcode is ready to copy:

* **YouTube** – paste the link to a channel or playlist. No key needed for the 15 newest videos; with your own free key up to 50, with likes and subscribers.
* **Instagram** – photos, reels and albums of business and creator accounts, connected with Instagram, with the Facebook Page linked to it, or with your own access token.
* **Facebook** – posts of your Page.
* **TikTok** – your public videos.
* **X** – your newest posts, with the access token of your own X app. X charges your X account for each post that is read, so BizReview loads them once a day only.

Grid, masonry, slider and list layouts, four post designs (one looks like the network itself, with author, date, linked hashtags and "Read more"), the cover photo of your Facebook Page, light and dark colours. Players load only after a click. Use the "Social Feed" block, the Elementor widget or `[bizreview_feed id="…"]`.

= Fast, accessible and API-friendly =

* Supports Google's **Places API (New)** and keeps working with older keys that only have the legacy Places API.
* Styles and scripts load **only on pages that show reviews**. The modern layouts need no jQuery or icon fonts, and the carousel script loads only with a slider.
* Google results are cached (6 hours by default, adjustable from 1 to 24 hours), and a failing key is not retried on every visit.
* **Test connection** and **Clear review cache** buttons under **Settings → Google**.
* Administrators see why reviews are missing (for example, a disabled API); visitors never see errors.
* Screen-reader friendly star ratings, keyboard-friendly slider and "Read more" buttons, and support for reduced motion.

= Pro features =

[BizReview Pro](https://themeatelier.net/downloads/bizreview/) adds:

* **More platforms** – Facebook, Yelp, Trustpilot, Tripadvisor, Etsy, Judge.me, Feefo and the App Store. Most need an API key or access token of your own, and some platforms charge for it.
* **Import** – add reviews from Booking.com, Airbnb, G2 and many other platforms from a file or a pasted table.
* **Several platforms in one widget**, each with its own rating.
* **Spotlight and moving band layouts**, more card designs and carousel effects, and a "Load more" button.
* **Review popups and a bar across the page**, on the pages you choose.
* **Categories** for your own reviews, filters by words, and customer photos.
* **Review badges** and a badge slider that link to your review profiles.
* **WooCommerce review requests** after an order, with a reminder and a coupon, and a product review feed for Google Merchant Center.
* **Social feeds**: several accounts in one feed, a popup, a "Load more" button, filters by word or hashtag, public Instagram posts with a hashtag, events of your Facebook Page, and links from posts to your products.
* WPBakery Page Builder elements and more Elementor widgets.

== Source code ==

The admin pages are a React app. The compiled files are in `src/Admin/assets/app`; the readable source and the build script are in `bizreview-admin` and `tools` at [github.com/foysalimran/bizreview](https://github.com/foysalimran/bizreview).

Sliders use [Swiper](https://github.com/nolimits4web/swiper) 11.2.10 (MIT license). Its minified files are in `assets/js` and `assets/css`.

== Installation ==

1. In your WordPress dashboard, go to **Plugins → Add New Plugin** and search for "BizReview".
2. Click **Install Now**, then **Activate**.
3. Go to **BizReview → Platforms**, click **Google** and follow the steps: continue with Google, or enter your own API key and search for your business by name.
4. Click **Show them on your site**, set the layout and save the widget.
5. Add the **BizReview Widget** block to any page and choose it. The **Google Reviews (BizReview)** block, the shortcodes, the sidebar widget and the Elementor widget still work as before.

To install manually, upload the `bizreview` folder to `/wp-content/plugins/` and activate it on the **Plugins** screen.

== Frequently Asked Questions ==

= Why are only five reviews shown? =

The Google Places API returns at most five reviews for each place. That's a Google limit, not a plugin limit. Google also doesn't allow plugins to save its reviews to build a longer list. To show more, add reviews that customers sent you under **BizReview → Reviews → Your own reviews**, or collect new ones with the review form.

= Do I need a Google API key? =

Not if you own or manage the business and BizReview offers you **Continue with Google**. Otherwise yes. Create a key in the Google Cloud Console and enable **Places API (New)** for it. Google may charge for API usage beyond its free tier. BizReview caches results (six hours by default) to keep the number of requests low.

= My key worked before. Do I need to change anything? =

No. Keys that only have the legacy Places API enabled keep working: BizReview tries the Places API (New) and falls back to the legacy API automatically, then remembers which one works. Google no longer lets new projects enable the legacy API, so new keys should use Places API (New).

= Reviews are not showing. What should I check? =

Open the page while logged in as an administrator: BizReview shows the reason (for example "API key not valid" or "API not enabled") in place of the reviews. Visitors don't see it. You can also click **Test connection** under **BizReview → Settings → Google**.

= How do I find my Place ID? =

Use Google's [Place ID Finder](https://developers.google.com/maps/documentation/places/web-service/place-id), search for your business and copy the ID. Under **BizReview → Platforms** you don't need it: search for your business by name.

= Can I show reviews for more than one location? =

Yes. Connect each place under **BizReview → Platforms** and make a widget for it. With the classic shortcode, block and widgets, set a different Place ID in each of them.

= Can I hide low ratings? =

Yes. Set **Lowest rating to show** in the widget editor, or a minimum rating in the classic shortcode (`min_rating="4"`), the block, the classic widget or the Elementor widget.

= What shortcode attributes are available? =

A saved widget needs only its number: `[bizreview id="12"]`. Everything else is set in the widget editor. The classic shortcode has these attributes:

`[bizr_google_place style="grid" place_id="YOUR_PLACE_ID" place_info="show" max_rows="5" min_rating="4" sort="newest"]`

* `style` – `grid`, `slider`, `list`, `masonry`, `badge`, or a classic style `1` to `14`.
* `place_id` – leave out to use the default Place ID.
* `place_info` – `show` or `hide` the business summary.
* `max_rows` – up to 5. `min_rating` – 1 to 5.
* `sort` – `default`, `newest`, `highest` or `lowest`. `hide_empty` – `yes` hides reviews without text.
* `padding_top`, `padding_bottom` (pixels) and `bg_color`.
* Modern layouts only: `columns` (1–4), `lines` (lines of text before "Read more", `0` for the full text), `write_review` and `show_date` (`show`/`hide`), `autoplay` (`yes`/`no`), `accent_color`, `card_color`, `text_color` and `radius` (pixels).

**BizReview → Widgets → Classic shortcodes** writes the shortcode for you.

= Why don't new reviews appear right away? =

Results are cached (six hours by default). New Google reviews appear when the cache refreshes. You can shorten the period or click **Clear review cache** under **BizReview → Settings → Google**.

= Does BizReview add review rich snippets (schema)? =

No. Google doesn't show review stars for reviews of a business published on that business's own website ("self-serving" reviews), and the reviews shown here belong to Google. Adding the markup would not produce stars and could break Google's guidelines, so BizReview leaves it out.

= Does the plugin work with other page builders? =

Yes. There is a dedicated block for the block editor and a widget for Elementor, and the shortcode works in any builder that supports shortcodes. Styles and scripts are added automatically wherever reviews are shown.

= Is it translation ready? =

Yes. All text uses the `bizreview` text domain.

== External services ==

This plugin connects to the **Google Places API** (Place Details) to fetch your business information and reviews, if you connect Google with your own API key. A request is sent from your server to `places.googleapis.com` (Places API (New)) and, for keys that only have the legacy API, to `maps.googleapis.com` when reviews are displayed and the cached copy has expired, or when an administrator clicks **Test connection**. The request contains your API key, the Place ID, your site address and the review language. No visitor data is sent.

The **Write a review** button links to Google's review form (`search.google.com`) and opens only when a visitor clicks it.

Reviewer profile photos and the business icon are loaded from Google's servers in the visitor's browser.

* [Google Maps Platform Terms of Service](https://cloud.google.com/maps-platform/terms)
* [Google Privacy Policy](https://policies.google.com/privacy)

When you add a Google place by its name, the text you type and your API key are sent to the same Google addresses (Place Autocomplete) at the moment you click **Search**.

**Sign in with Google.** This is optional. It uses a connection service run by the plugin's author on `themeatelier.net`, because Google requires a secret that cannot be shipped inside a plugin.

* When an administrator opens the Google dialog under **Platforms**, your server asks the service whether the sign-in is available. The request contains the version of the plugin.
* When you click **Continue with Google**, a window opens the service, which receives the address of your admin area, and sends you to Google. After you agree, the service passes the access to your website and keeps no copy.
* About once an hour while reviews are being loaded, your server sends the service its renewal token and gets a new access token. The token is not stored there.
* Your server then reads your locations and reviews directly from Google (`mybusinessaccountmanagement.googleapis.com`, `mybusinessbusinessinformation.googleapis.com` and `mybusiness.googleapis.com`). Reviews never pass through the service. They are kept for up to 36 hours and loaded again twice a day.

You can end the access at any time under "Third-party connections" in your Google account.

* ThemeAtelier [Terms](https://themeatelier.net/terms-conditions/) and [Privacy Policy](https://themeatelier.net/privacy-policy/)
* [Google API Services Terms](https://developers.google.com/terms) and [Google Privacy Policy](https://policies.google.com/privacy)

**WordPress.org reviews.** If you connect a plugin of WordPress.org, your server asks `api.wordpress.org` for its rating and newest reviews. The request contains the short name of the plugin and, as with every request WordPress sends, your site address. The answer is kept for six hours. Pictures of the reviewers are loaded from the address WordPress.org gives (Gravatar) in the visitor's browser. [Privacy Policy](https://wordpress.org/about/privacy/)

**Social feeds.** Nothing is requested before you connect an account. Posts are then loaded once an hour (X: once a day) by your server, and your visitors' browsers do not contact the network until they click, except where noted.

* **YouTube**: your server reads `www.youtube.com` (the public list of videos of the channel) or, with your own API key, `www.googleapis.com`. Preview pictures come from YouTube's servers (`i.ytimg.com`) in the visitor's browser. After a click, the video plays from `www.youtube-nocookie.com`. [YouTube Terms of Service](https://www.youtube.com/t/terms), [Google Privacy Policy](https://policies.google.com/privacy)
* **Instagram**: your server reads your profile and posts from `graph.facebook.com`, or from `graph.instagram.com` if you enter an access token made with the older Instagram login. [Terms](https://help.instagram.com/581066165581870), [Privacy Policy](https://privacycenter.instagram.com/policy)
* **Facebook**: your server reads your Page and its posts from `graph.facebook.com` with your access token. [Terms](https://www.facebook.com/terms.php), [Privacy Policy](https://www.facebook.com/privacy/policy)
* **TikTok**: your server reads your profile and videos from `open.tiktokapis.com`. After a click, the video plays from `www.tiktok.com`. [Terms](https://www.tiktok.com/legal/terms-of-service), [Privacy Policy](https://www.tiktok.com/legal/privacy-policy)
* **X**: your server sends the username you enter and the access token of your own app to `api.x.com` and reads your profile and posts. [Terms](https://x.com/en/tos), [Privacy Policy](https://x.com/en/privacy)

Small copies of Instagram, Facebook, TikTok and X pictures are kept in `uploads/bizreview-feeds`, because the links of the networks expire. Until a copy is made, the picture comes from the network. Copies are deleted when the post is gone or you disconnect the account.

**Sign in with Instagram, Facebook or TikTok** is optional and uses the same connection service on `themeatelier.net` as the Google sign-in above, in the same way. For TikTok, your server sends the service its renewal token about once a day to get a new one. Posts never pass through the service.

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

= 2.0.0 – January 2, 2027 =
* New: Saved widgets. Design a widget once with a live preview, then show it with the "BizReview Widget" block, the Elementor widget or `[bizreview id="…"]`.
* New: Setup in two steps for the first widget, and a "Make this a widget" button that turns a classic shortcode into a saved widget.
* New: Show your WooCommerce product reviews, the WordPress.org reviews of your plugin, and reviews you type in yourself, next to Google reviews.
* New: Google places are found by name. If you manage the business, you can also connect with your Google account instead of an API key, where that sign-in is available.
* New: One list of your own, form and WooCommerce reviews: approve, hide or show single reviews first, and export them as a CSV file.
* New: Rating badge that floats in the corner of every page.
* New: Collect reviews with a form on your site, as a block or with `[bizreview_form]`. New reviews wait for your approval.
* New: Review links with QR codes, and emails that ask a customer for a review. Every email has a link to stop them.
* New: Social feeds from Instagram, Facebook, YouTube, TikTok and X, with a block, an Elementor widget or `[bizreview_feed id="…"]`. Small copies of the pictures are kept on your site.
* New: Carousel options for sliders in widgets and social feeds: slides per step, autoplay, speed, loop, direction, arrows, dots, keyboard, touch and mouse wheel.
* New: Number of columns for five screen sizes, from large desktop to mobile.
* New: Widget options for the "Read more" button (on, off or a link to a page of your choice) and for the shortest review to show.
* New: Your own reviews can be translated with WPML and Polylang.
* New: Option to delete all BizReview data together with the plugin. Off by default.
* New: Email addresses and reviews from the form are part of WordPress' tools to export and erase personal data.
* Changed: The admin pages are one new app with a dark mode. The shortcode builder is now under Widgets → Classic shortcodes.
* Changed: The credit in the modern layouts now reads "Google Maps".
* Changed: Google reviews are shown as the customer wrote them. Google's translation can be chosen under Settings → Google → Review text. Sites that already set a review language keep the translation.
* Changed: Without a review language, Google is asked in the language of your site instead of English.
* Changed: Sliders use Swiper instead of Owl Carousel. Custom CSS written for its classes needs an update. In the classic sliders the arrows are always visible at the top right, and cards in a row have the same height.
* Fixed: The styles of the classic layouts changed other parts of some themes, such as Bootstrap and WooCommerce pages.
* Fixed: Sliders did not start in themes that use the same script name as BizReview.
* Fixed: Sliders stopped at the last review, and did not work well on right-to-left sites.
* Fixed: In classic style 14, a click on a photo could open the wrong review.
* Fixed: A new cache period took effect only after the old copy had run out.
* Fixed: "Show more" and "Show less" can be translated.
* Improved: The blocks have a "BizReview" group of their own in the block editor, with a preview in the list of blocks. Choose or create a widget or feed inside the block, edit it from the toolbar, and see sliders move in the editor.
* Improved: In the "Google Reviews (BizReview)" block you pick the layout from small drawings, and colors and spacing are in the Styles tab.
* Improved: A Shortcode block with a BizReview widget, feed or form can be changed into the matching block.
* Changed: The plugin is now called "BizReview – Google Reviews Widget & Social Feeds".
* Unchanged: `[bizr_google_place]`, its block, the widgets, all 14 classic styles and your settings keep working.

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

= 2.0.0 =
Saved widgets with a live editor, a review form, social feeds and a new admin. Your existing shortcodes, blocks and settings keep working.

= 1.6.0 =
Security and performance release: removes the Appsero SDK, caches Google reviews and fixes a fatal error when the Google API fails. Update recommended.
