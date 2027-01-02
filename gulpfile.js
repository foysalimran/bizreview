// Load plugins
const gulp = require("gulp");
const sass = require("gulp-sass")(require("sass"));
const rename = require("gulp-rename");
const notify = require("gulp-notify");
const clean = require("gulp-clean");
const zip = require("gulp-zip");
const fs = require("fs");
const package = require("./package.json");

// Plugin details
const SLUG = "bizreview";
const MAIN_FILE = "bizreview.php";

// Paths
const paths = {
  // Front-end styles. The .scss files are the source; the compiled .css files
  // next to them are what the plugin enqueues (unminified), so they are
  // written in place under the same names.
  sass: {
    entries: [
      { src: "assets/scss/main.scss", dest: "assets/css/", name: "main.css" },
      { src: "assets/scss/bootstrap-grid.scss", dest: "assets/css/", name: "bt-grid.css" },
    ],
    watch: "assets/scss/**/*.scss",
  },
};

// Error handler
const onError = function (err) {
  notify.onError({
    title: "Gulp",
    subtitle: "Failure!",
    message: "Error: <%= error.message %>",
    sound: "Basso",
  })(err);
  this.emit("end");
};

// The zip is named after package.json's version, so refuse to build when it
// has drifted from the version in the plugin header.
gulp.task("check-version", function (done) {
  const header = fs.readFileSync(MAIN_FILE, "utf8").match(/^\s*\*?\s*Version:\s*(\S+)/m);
  const version = header ? header[1] : null;

  if (version !== package.version) {
    done(
      new Error(
        `package.json version (${package.version}) does not match the ${MAIN_FILE} header (${version}).`,
      ),
    );
    return;
  }
  done();
});

// Build the admin app: bizreview-admin/ into src/Admin/assets/app/.
gulp.task("admin", function (done) {
  require("node:child_process").execFileSync("bash", ["tools/build-admin.sh"], { stdio: "inherit" });
  done();
});

// Generate the .pot file with `wp i18n make-pot` (WP-CLI), which reads PHP and
// JS alike, the same tool the WordPress.org translation system uses.
gulp.task("makepot", function (done) {
  const { execFileSync } = require("node:child_process");

  try {
    execFileSync(
      "wp",
      [
        "i18n",
        "make-pot",
        ".",
        `languages/${SLUG}.pot`,
        `--slug=${SLUG}`,
        `--domain=${SLUG}`,
        "--exclude=node_modules,build,vendor,tools,bizreview-admin,src/Admin/assets/app",
      ],
      { stdio: "inherit" },
    );
    // The admin app is minified, so its strings come from the sources.
    require("./tools/makepot-js.js")({
      pot: `languages/${SLUG}.pot`,
      domains: [SLUG],
      scripts: [{ ref: "src/Admin/assets/app/bizreview-admin-app.js", src: ["bizreview-admin/src"] }],
    });
    done();
  } catch (error) {
    onError.call({ emit: () => {} }, error);
    done(error);
  }
});

// Clean zip and build directories
gulp.task("clean-zip", function () {
  return gulp
    .src("./*.zip", {
      read: false,
      allowEmpty: true,
    })
    .pipe(clean());
});

gulp.task("clean-build", function () {
  return gulp
    .src("./build", {
      read: false,
      allowEmpty: true,
    })
    .pipe(clean());
});

// Copy files to build directory. Dotfiles and dot-folders (.git, .github,
// .wordpress-org, .gitignore) are never matched by these globs.
gulp.task("copy", function () {
  return gulp
    .src([
      "./**/*.*",
      "!./build/**",
      "!./node_modules/**",
      "!./bizreview-admin/**",
      "!./tools/**",
      "!./**/*.zip",
      "!./**/*.map",
      "!./**/.DS_Store",
      "!assets/scss/**",
      "!./gulpfile.js",
      "!./RELEASING.md",
      "!./package.json",
      "!./package-lock.json",
      "!./yarn.lock",
      "!./composer.json",
      "!./composer.lock",
      "!./phpcs.xml",
      "!./phpcs.xml.dist",
    ])
    .pipe(gulp.dest(`build/${SLUG}/`));
});

// Create a zip file
gulp.task("make-zip", function () {
  return gulp
    .src("./build/**/*.*")
    .pipe(zip(`${SLUG}-v${package.version}.zip`))
    .pipe(gulp.dest("./"));
});

// Compile Sass. Source maps are written next to the CSS for development and
// left out of the release zip.
gulp.task("sass", function () {
  return Promise.all(
    paths.sass.entries.map(
      (entry) =>
        new Promise((resolve, reject) => {
          gulp
            .src(entry.src, { sourcemaps: true })
            .pipe(sass({ outputStyle: "expanded" }).on("error", sass.logError))
            .pipe(rename(entry.name))
            .pipe(gulp.dest(entry.dest, { sourcemaps: "." }))
            .on("end", resolve)
            .on("error", reject);
        }),
    ),
  );
});

// Watch for changes
gulp.task("watch", function () {
  gulp.watch(paths.sass.watch, gulp.series("sass"));
});

// Export tasks
// Not "sass": assets/css/main.css and bt-grid.css are limited to BizReview's own
// sections by hand. Compiling the .scss files would undo that.
exports.default = gulp.series(
  "check-version",
  "clean-zip",
  "clean-build",
  "admin",
  "makepot",
  "copy",
  "make-zip",
);
exports.sass = gulp.series("sass");
exports.admin = gulp.series("admin");
exports.makepot = gulp.series("makepot");
exports.watch = gulp.series("watch");
