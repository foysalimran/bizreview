# Releasing BizReview

Pushing a version tag deploys to WordPress.org through GitHub Actions. The repository needs two Actions secrets:
`SVN_USERNAME` and `SVN_PASSWORD` (the SVN password from the WordPress.org profile, not the login password).

## Every release

1. Set the new version in all of these. The deploy fails if the first three don't match the tag:
   - `Version:` in `bizreview.php`
   - `BIZREVIEW_VERSION` in `bizreview.php`
   - `Stable tag:` in `readme.txt`, plus a changelog entry
   - `version` in `package.json` (gulp names the zip from it)
2. Build with `npm install && npm run build` (needs WP-CLI for the `.pot`). The compiled CSS and the `.pot` are committed;
   Actions ships the committed files and builds nothing.
3. Commit as `Release X.Y.Z` on a branch, open a pull request into `main`, and merge it with a message that starts with
   `Release `:

   ```bash
   gh pr merge <number> --merge --subject "Release X.Y.Z"
   ```

4. Wait until `php74` is green on `main`, then tag that commit (no `v` prefix). Only the repository owner can push tags.
   Pushing the tag starts the release:

   ```bash
   git switch main && git pull
   git tag X.Y.Z && git push origin X.Y.Z
   ```

5. Watch the run in Actions, then publish the draft GitHub release.

## Rules

- The commit message must start with `Release `. That stops the readme and assets workflow from running on a release
  commit.
- `Stable tag` only changes in release commits.
- Readme or `.wordpress-org/` changes pushed to `main` go live on WordPress.org without a release.

## This repository is public

Never commit customer details, passwords, API keys, server names, internal plans or private email addresses. Commit with
GitHub's hidden `@users.noreply.github.com` address.
