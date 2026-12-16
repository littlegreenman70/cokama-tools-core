# Changelog

## 1.3.6 (2026-12-08)

- Stricter AJAX input sanitising and nonce checks; Markdown reports download via php://output.
- Tab links carry a nonce; forbidden PHPCS security suppressions removed.

## 1.3.5 (2026-12-01)

- **Footer:** listing link is `https://cokama.com/tools/`. UTM parameters are unchanged.

## 1.3.4 (2026-12-01)

- **SizeScanner:** when the stack drains, put missing outermost allowed roots back on it (skipping unreadable paths) so a custom content, plugins or uploads dir is still walked after `extras_enqueued` is set. Resolve symlink extra roots instead of dropping them.

## 1.3.3 (2026-12-01)

- **SizeScanner:** keep allowed roots that exist even when `realpath()` fails, use one canonical path as the node key, and put missing outermost roots back on the stack during `step()` so a moved content, plugins or uploads dir is still walked.

## 1.3.2 (2026-12-01)

- **SizeScanner:** when no `root` is requested, walk every allowed root that is not nested under another, so uploads, plugins and `WP_CONTENT_DIR` outside ABSPATH appear in the disk tree.

## 1.3.1 — 2026-12-01

- Expanded `UI::allowed_html()` so plugin screens can pass SVG, form controls and `code` through `wp_kses()`.

## 1.3.0 — 2026-12-01

- Renamed the library to Cokama Tools Core (`cokama/tools-core`, namespace `Cokama\Core`, hooks `cokama_tools_*`, menu `cokama-tools`).
- Disk helpers use `WP_CONTENT_DIR`, `WP_PLUGIN_DIR`, `WPMU_PLUGIN_DIR`, `get_theme_root()` and `wp_upload_dir()` instead of hardcoded `wp-content` folder names.
- Admin UI fragments are printed through `wp_kses()` with an explicit allowed list.

## 1.2.0 — 2026-11-29

- **Footer:** plain text action row with "More free plugins from iWorks →" (listing), optional `service_line` link via `site_page_url`, and "Rate this plugin". Both iWorks.ie links use `utm_source=wp-plugin&utm_medium=<slug>&utm_campaign=footer`.

## 1.1.2 — 2026-11-26

- **DeadWeight `backup_prefix`:** ignore WordPress core folders `wp-content/upgrade` and `wp-content/upgrade-temp-backup` (filter `iworks_tools_backup_ignore_paths`); skip empty (0-byte) backup-named folders.

## 1.1.1 — 2026-11-26

- **Admin notices:** output `<hr class="wp-header-end">` after the header band so WordPress relocates third-party notices below the title row, not between the `h1` and version pill.
- **Site Health badge:** use the plugin label prefix and a blue badge; status is already shown by the section.
- **Score ring:** colour by score (90+ green, 60-89 orange, under 60 red), not by whether any critical exists.
- **Result cards:** render optional match lists from result `data.matches` / `data.files`.
- **Disk bar chart:** distinct segment colours plus an `outside` segment class for non-`wp-content` remainder.
- **Tables:** cells may be `{ text, title }` so relative paths can keep the full path in `title`.

## 1.1.0 — 2026-11-26

- **Assets:** build URLs with `plugins_url()` so symlinked plugins load CSS/JS; register handles at `admin_enqueue_scripts` priority 5; show an admin notice (and `error_log` when `WP_DEBUG`) if assets cannot be resolved instead of failing silently.
- **Design:** Site Health inspired admin UI (header band, version pills, underline tabs, accordion results, score circle, filterable counts, empty state, progress %, overview cards).
- Unit test for `Assets::relative_to_plugin()`; integration test loading an example plugin through a symlink.

## 1.0.1 — 2026-11-26

- **SizeScanner:** store directory aggregates only (no per-file nodes); capped top-50 files, dead-weight files (500), and unreadable paths (100); drop working `nodes`/`stack` when finished.
- **Jobs Manager:** AJAX responses return a public view only (`job_id`, progress, message, done, cancelled, stale, exists, and `result` when done); unknown cancel ids return 404; start params pass through `map_deep( …, sanitize_text_field )`.
- **SizeScanner roots:** `root` must resolve inside `ABSPATH` / `WP_CONTENT_DIR` (filter `iworks_tools_scan_roots`); otherwise falls back to `ABSPATH`.
- **Report download:** only serves single-use, user-tied transients from `store_for_download()`; request body/query report text removed.
- **DeadWeight `backup_prefix`:** directories whose basename starts with `backup` only; never under `wp-content/plugins` or `wp-content/themes`.
- **i18n:** scan messages and die strings moved to `Strings` (plugin text domain).
- Example-two VERSION bump script now derives the next minor from `Core::VERSION`.

## 1.0.0 — 2026-11-26

Initial release.

- `Core::boot()` entry point with suite registration, menu election, checks, jobs, assets, and reports.
- Shared admin menu `iworks-tools` with Overview card grid.
- Checks runner (sync + AJAX), Site Health bridge helper.
- Chunked Jobs manager with resume/cancel.
- `Filesystem\SizeScanner` job and `DeadWeight` heuristics (read-only).
- Markdown `Report` builder and download handler.
- Example plugins demonstrating Strauss prefixes and version election.
