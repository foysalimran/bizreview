#!/usr/bin/env bash
# Copy the code shared with BizReview Pro from this plugin to Pro, changing
# the text domain and the namespace. Edit shared files here, never in Pro.
#
#   tools/sync-to-pro.sh [folder of bizreview-pro]
#
# Not shared: src/Edition, bizreview-admin/src/edition, src/Admin/Admin.php,
# the settings and builder lists, and everything outside the lists below.
set -euo pipefail
F="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
T="${1:-$F/../bizreview-pro}"
[ -f "$T/bizreview-pro.php" ] || { echo "sync-to-pro: BizReview Pro not found in $T" >&2; exit 2; }

mkdir -p "$T/src/Admin/assets/app" "$T/tools" "$T/view/blocks/feed" "$T/view/blocks/widget" "$T/view/blocks/form"
rsync -a --exclude node_modules --exclude src/edition "$F/bizreview-admin/" "$T/bizreview-admin/"
rsync -a --exclude sync-to-pro.sh "$F/tools/" "$T/tools/"

# JavaScript: only the literal text domain changes.
find "$T/bizreview-admin/src" -name '*.js*' -not -path '*/edition/*' -print0 | xargs -0 perl -pi -e 's/(["\x27])bizreview\1(\s*,?\s*\))/$1bizreview-pro$1$2/g; s/^(\s*)"bizreview",$/$1"bizreview-pro",/; s/"bizreview"/"bizreview-pro"/g'
perl -pi -e 's/bizreview\.pot/bizreview-pro.pot/; s/domains: \["bizreview"\]/domains: ["bizreview-pro"]/' "$T/tools/makepot-js.js"
for b in shared widget/index feed/index form/index google-reviews/index; do
  perl -pe 's/, \x27bizreview\x27\)/, \x27bizreview-pro\x27)/g' "$F/view/blocks/$b.js" > "$T/view/blocks/$b.js"
done
for b in widget feed form; do
  perl -pe 's/"textdomain": "bizreview"/"textdomain": "bizreview-pro"/' "$F/view/blocks/$b/block.json" > "$T/view/blocks/$b/block.json"
done
cp "$F/view/blocks/editor.css" "$T/view/blocks/editor.css"
cp "$F/view/blocks/google-reviews/editor.css" "$T/view/blocks/google-reviews/editor.css"
cp "$F/assets/css/feed.css" "$T/assets/css/feed.css"
cp "$F/assets/js/feed.js" "$T/assets/js/feed.js"
cp "$F/assets/css/form.css" "$T/assets/css/form.css"
cp "$F/assets/js/form.js" "$T/assets/js/form.js"
cp "$F/assets/css/widget.css" "$T/assets/css/widget.css"
cp "$F/assets/js/widget.js" "$T/assets/js/widget.js"
cp "$F"/assets/css/{carousel,swiper-bundle.min}.css "$T/assets/css/"
cp "$F"/assets/js/{carousel,swiper-bundle.min}.js "$T/assets/js/"

php_file() {
  mkdir -p "$T/$(dirname "$1")"
  perl -pe "s/ThemeAtelier\\\\BizReview\\\\/ThemeAtelier\\\\BizReviewPro\\\\/g; s/ThemeAtelier\\\\\\\\BizReview\\\\\\\\/ThemeAtelier\\\\\\\\BizReviewPro\\\\\\\\/g; s/, 'bizreview'( \)|,)/, 'bizreview-pro'\$1/g; s/\@package BizReview\$/\@package BizReview Pro/" "$F/$1" > "$T/$1"
}
cd "$F"
for f in src/autoload.php src/Core/*.php src/Sources/*.php src/Frontend/*.php src/Integrations/*.php src/Collect/*.php src/Connect/*.php src/Feeds/*.php \
  src/Admin/Assets.php src/Admin/Frame.php src/Admin/Schema/SchemaRegistry.php \
  src/Admin/Rest/{AbstractRestController,SettingsRest,ToolsRest,RecordsRest,WidgetsRest,ReviewsRest,SourcesRest,CollectRest,ConnectRest,InstagramRest,FeedsRest}.php \
  src/Admin/Views/Builder/Fields.php src/Admin/Views/Records/CustomReview.php src/Admin/Views/Settings/Data.php; do
  php_file "$f"
done
