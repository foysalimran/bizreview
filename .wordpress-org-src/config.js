// WordPress.org icon and banner content for bizreview. See README.md.
const config = {
  "name": "BizReview",
  "glyph": "review",
  "scene": "review",
  "colors": {
    "bg1": "#1c0d03",
    "bg2": "#4a1f06",
    "primary": "#e7711b",
    "primary2": "#f59331",
    "accent": "#ffc067",
    "chatbg": "#fff7ed"
  },
  "reviews": [
    {
      "n": "Hannah Moore",
      "d": "2 days ago",
      "i": "HM",
      "c": "#0ea5e9",
      "t": "Best pasta in town! Friendly staff and a lovely terrace."
    },
    {
      "n": "Carlos Diaz",
      "d": "1 week ago",
      "i": "CD",
      "c": "#8b5cf6",
      "t": "Booked for our anniversary – everything was perfect."
    },
    {
      "n": "Aisha Khan",
      "d": "2 weeks ago",
      "i": "AK",
      "c": "#10b981",
      "t": "Fresh ingredients, great wine list and fair prices."
    },
    {
      "n": "Tom Becker",
      "d": "3 weeks ago",
      "i": "TB",
      "c": "#f43f5e",
      "t": "The tiramisu alone is worth the trip. Highly recommend!"
    }
  ],
  "banner": {
    "tag": "Google reviews",
    "headline": [
      "Show Off Your Best",
      "Google Reviews"
    ],
    "features": [
      "14 Grid, Masonry & Slider Styles",
      "Minimum Rating Filter",
      "Shortcode Generator",
      "Classic & Elementor Widgets",
      "Cached for Fast Pages",
      "Custom Padding & Colors"
    ],
    "badge": "Free · No coding",
    "site": {
      "name": "Olive & Thyme",
      "url": "oliveandthyme.restaurant",
      "color": "#c2410c",
      "cta": "Reserve",
      "eyebrow": "Italian kitchen",
      "title": [
        "Loved by our guests"
      ],
      "b1": "Reserve",
      "art": "#7c2d12",
      "artSvg": "<svg viewBox=\"0 0 1000 118\" preserveAspectRatio=\"xMidYMid slice\" width=\"664\" height=\"118\"><defs><linearGradient id=\"rs\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"0\"><stop offset=\"0\" stop-color=\"#7c2d12\"/><stop offset=\"1\" stop-color=\"#c2410c\"/></linearGradient></defs><rect width=\"1000\" height=\"118\" fill=\"url(#rs)\"/><g opacity=\".25\" fill=\"#fed7aa\"><circle cx=\"560\" cy=\"30\" r=\"10\"/><circle cx=\"615\" cy=\"60\" r=\"15\"/><circle cx=\"670\" cy=\"90\" r=\"20\"/><circle cx=\"725\" cy=\"30\" r=\"25\"/><circle cx=\"780\" cy=\"60\" r=\"10\"/><circle cx=\"835\" cy=\"90\" r=\"15\"/><circle cx=\"890\" cy=\"30\" r=\"20\"/><circle cx=\"945\" cy=\"60\" r=\"25\"/><circle cx=\"1000\" cy=\"90\" r=\"10\"/></g></svg>"
    }
  }
};

if (typeof module !== 'undefined') module.exports = config;
else window.ASSET_CONFIG = config;
