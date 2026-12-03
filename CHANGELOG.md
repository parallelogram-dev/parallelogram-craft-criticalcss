# Changelog

## 1.0.0-rc1 - 2026-12-03

### Changed
- First release candidate, published publicly on Packagist. No code changes since the previous release.

## 0.1.0 - 2026-11-23

### Added

- `{% criticalcss 'asset/css/inline' %}` prints a stylesheet into the page's `<head>`, once per file per page. The syntax and paths match Style Inliner, so templates don't change when switching.
- `{% deferredcss 'asset/css/app' %}` loads the full stylesheet without blocking rendering, versioned by the file's modified time.
- `{% inlinecss %}…{% endinlinecss %}` moves CSS into `style` attributes for emails, without third-party libraries. Rules it can't apply stay in a `<style>` block.
- Critical files are read once per change, cached by path and modified time.
- A missing critical file is logged; in dev mode the page also gets an HTML comment naming it.
