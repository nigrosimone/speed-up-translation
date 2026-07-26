# Speed Up - Translation Cache

[![CI](https://github.com/nigrosimone/speed-up-translation/actions/workflows/ci.yml/badge.svg)](https://github.com/nigrosimone/speed-up-translation/actions/workflows/ci.yml)
[![WordPress plugin](https://img.shields.io/wordpress/plugin/v/speed-up-translation.svg)](https://wordpress.org/plugins/speed-up-translation/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/speed-up-translation.svg)](https://wordpress.org/plugins/speed-up-translation/)
[![Downloads](https://img.shields.io/wordpress/plugin/dt/speed-up-translation.svg)](https://wordpress.org/plugins/speed-up-translation/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

A WordPress plugin that caches parsed translation files, so a localised site stops
re-parsing the same `.mo` files on every single page view.

**No configuration.** Install it, activate it, done.

📦 [Get it on WordPress.org](https://wordpress.org/plugins/speed-up-translation/)

> [!WARNING]
> **This plugin is no longer needed on WordPress 6.5 or later.** Version 6.5 introduced performant translations: the core caches parsed translations itself, through `.l10n.php` files, without transients and faster than this plugin can.
>
> **You can safely deactivate it.** On WordPress 6.4 and earlier it still does useful work.

## What it does

On a localised site, WordPress reads every `.mo` translation file **on every request**,
unpacks it, and turns each string into a `Translation_Entry` object. Nothing about that
work changes between one page view and the next, yet it happens again every time.

This plugin hooks `override_load_textdomain` and takes over the job: the first request
parses the file and stores the result in a transient, and every request after that reads
the parsed entries straight from the object cache.

```
without:  request → read .mo → unpack → build objects → render
with:     request → read transient → render
```

The cache is keyed on the text domain plus a hash of the file path, and holds for a day.
If the `.mo` file is modified, its `mtime` no longer matches what was stored and the file
is re-read — so updating translations doesn't require clearing anything by hand.

The plugin adds an HTML comment at the end of the page reporting how many translation
files were served from cache:

```html
<!-- "Speed Up - Translation" has cached 4 of 5 translation files -->
```

## Things to know

- **It benefits localised sites.** A site running in English with no `.mo` files loaded
  has nothing to cache and won't see a difference.
- **It works best with a persistent object cache** (Redis, Memcached). Without one,
  transients live in the database, which is still much faster than parsing `.mo` files
  but not as fast as memory.
- If another plugin has already declared it loaded a text domain, this one steps aside
  rather than overwriting its work.
- The plugin does nothing in the WordPress admin: it checks `is_admin()` and registers no
  hooks there.

## Requirements

WordPress 6.0 or newer, PHP 7.0 or newer. No server-side requirements.

## Installation

From your dashboard: **Plugins → Add New**, search for *Speed Up - Translation Cache*,
install and activate.

Manually: upload the `speed-up-translation` folder to `/wp-content/plugins/` and activate
it from the **Plugins** menu.

## Development

```bash
composer install        # also activates the git pre-commit hook

composer test           # PHPUnit
composer phpcs          # WordPress Coding Standards
composer phpcbf         # auto-fix coding style
composer lint           # php -l across every shipped file
composer compat         # PHP 7.0+ compatibility
composer check-version  # plugin header, Stable tag and changelog agree
```

Every check above also runs in CI on each pull request, across PHP 7.2 → 8.4, and all of
them block a merge. The one exception is WordPress Plugin Check: it needs Docker and npm,
so an infrastructure hiccup there must not fail a release.

The CI workflows and the helper commands come from
[`nigrosimone/wp-plugin-ci`](https://github.com/nigrosimone/wp-plugin-ci), shared by every
`speed-up-*` plugin so there's one copy to maintain instead of eight.

The test suite substitutes WordPress's `MO` class and the transient functions, so the
whole cache-miss / cache-hit / stale-cache path is exercised in milliseconds without
installing WordPress.

### A note on tag 1.0.16

The version history here skips `1.0.16`. That tag exists on WordPress.org but contains a
**different plugin** — `speed-up-page-cache` was published into it by mistake on
2021-08-17. It was never part of this plugin's history, so it isn't part of this
repository's either.

### Releases

**GitHub is the source of truth. The WordPress.org SVN repository is a publishing target,
written only by CI — never edit it by hand.**

**Actions → Prepare release → Run workflow**, filling in the version, `Tested up to` and
the changelog. The workflow opens a pull request with the version bump; merging it tags
the release, publishes to WordPress.org and creates a GitHub Release.

A weekly job compares the published SVN trunk against `main` and opens an issue if they
diverge.

## License

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) — © Simone Nigro
