# WordPress.org assets – source

The animated icon and banner in `../.wordpress-org/` are rendered from `scene.html`
with the content in `config.js`. The 10up asset-update action (or a manual SVN commit)
publishes `.wordpress-org/` to the plugin's `assets/` directory on WordPress.org.

| File | Size | Loop |
| --- | --- | --- |
| `banner-1544x500.gif` | 1544 × 500 (high DPI) | 10 s, 15 fps |
| `banner-772x250.gif` | 772 × 250 | 10 s, 15 fps |
| `icon-256x256.gif` | 256 × 256 (high DPI) | 9 s, 20 fps |
| `icon-128x128.gif` | 128 × 128 | 9 s, 20 fps |

`static/` holds still PNG versions of the same artwork for social posts, docs and
marketing pages. They are deliberately **not** in `.wordpress-org/`: when a PNG and a
GIF of the same size are both there, WordPress.org shows the PNG and the animation
never plays.

## Preview

Open `scene.html` in a browser:

- `scene.html?kind=banner&play=1` – play the banner loop
- `scene.html?kind=icon&play=1` – play the icon loop
- `scene.html?kind=banner&t=4.5` – freeze at 4.5 s

## Re-render

Needs Google Chrome and ffmpeg.

```sh
cd .wordpress-org-src
npm install --no-save puppeteer-core
node render.js            # writes ../.wordpress-org/*.gif and ./static/*.png
node render.js --preview 0,4.5,7   # quick PNG stills in ./preview
```

Edit the headline, features, badge, colours and demo-site content in `config.js`.
Keep the feature list to things the free plugin includes (WordPress.org guideline 9).

## Screenshots

`../.wordpress-org/screenshot-1.png` … `screenshot-10.png` match the captions in
`readme.txt`. They are captured from a local site with fictional data, so no real
business or reviewer appears:

1. Copy `screenshots/mock-places-api.php` to `wp-content/mu-plugins/`. It answers
   Places API (New) requests with a made-up restaurant and five reviews.
2. In **BizReview → Google Settings**, set the API key to anything (for example
   `DEMO`) and the Place ID to `ChIJdemo`, then click **Clear review cache**.
3. Create one page per layout with the shortcode in a wide Group block:

   | # | Shortcode |
   | --- | --- |
   | 1 | `[bizr_google_place style="grid" columns="2" max_rows="4" padding_top="0" padding_bottom="0"]` |
   | 2 | `[bizr_google_place style="slider" columns="3" padding_top="0" padding_bottom="0"]` |
   | 3 | `[bizr_google_place style="masonry" columns="3" accent_color="#0f766e" card_color="#f0fdf9" radius="6" place_info="hide" padding_top="0" padding_bottom="0"]` |
   | 4 | `[bizr_google_place style="list" max_rows="3" padding_top="0" padding_bottom="0"]` |
   | 5 | `[bizr_google_place style="badge"]` |
   | 6 | `[bizr_google_place style="1" max_rows="4" padding_top="20" padding_bottom="20"]` |
   | 7 | `[bizr_google_place style="9" padding_top="20" padding_bottom="20"]` |

4. Capture each one cropped to the reviews (`.bizr`, `.bizr-badge` at 2× for the badge,
   or `.review-section` for classic styles):

   ```sh
   HIDE='document.querySelectorAll(".wp-site-blocks > header, .wp-site-blocks > footer, .wp-block-post-title").forEach(e=>e.style.display="none")'
   node screenshots/crop.js "https://example.local/?page_id=123" ../.wordpress-org/screenshot-1.png ".bizr" 1440 40 1 - "$HIDE"
   ```

5. Screenshot 8 is the block editor at 1440 × 900 with a Modern Slider block
   (2 columns) selected and the Block sidebar open. Screenshots 9 and 10 are the
   **Google Settings** tab after **Test connection** and the **Shortcode Builder** tab,
   cropped to `.bizr-admin` (pass a logged-in cookie file as the 7th argument).
   Hide the admin bar's account menu so no username appears.
6. Delete the mu-plugin and the pages afterwards.
