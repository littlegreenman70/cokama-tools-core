# REPORT 15: Translation pass for the 11 Cokama Tools plugins, v1.2.21

## Plain English

All 11 Cokama Tools plugins and the shared core are now translation ready.
Every user-facing string in PHP and JavaScript has a literal text domain, and the core strings are bundled into each plugin's POT through the build rewrite.
German, French, Spanish, Italian and Dutch draft translations are included for every plugin at 100% translated.
Each plugin has a German translation proof test, a `check-i18n` script in CI, and readme changelog and translate.wordpress.org FAQ entries.
Version remains 1.2.21; no zip was built or replaced, nothing went to SVN or wordpress.org, and no live site was touched.

## Changes per repo

- `cokama-tools-core` (`cursor/size-scanner-extra-roots-b985`):
  - `src/Strings.php` now uses the literal `'cokama-tools-core'` domain; `set_text_domain()` removed from `src/Core.php`.
  - Core strings in `src/Report.php` and bundled JS strings in `assets/js/iwt-core.js` made translatable; `src/Assets.php` adds `wp-i18n` and calls `wp_set_script_translations()`.
  - Added `languages/GLOSSARY.md` with Tools-only terminology (shared glossary read only from `cokama-import-tools`).
  - Added `bin/check-i18n.sh`, `bin/build-i18n.sh`, `composer i18n` / `check:i18n`, and CI step; `phpcs.xml.dist` enables `WordPress.WP.I18n` for `cokama-tools-core`.
  - Added unit test coverage updates and `tests/bootstrap.php` gettext fallback; `DECISIONS.md`, `PROGRESS.md` updated.
- `iworksie-health-check` (`cursor/iworksie-health-check-1-2-19-f789`): `assets/js/admin.js` strings wrapped with `wp.i18n`; `src/Plugin.php` script translations; `DeadWeightWebRootCheck.php` and `ReportBuilder.php` strings localised; `bin/rewrite-core-domain.php`, `bin/build-i18n.sh`, `bin/check-i18n.sh`; build/POT regeneration + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php` (screen plus core-string proof).
- `iworksie-search-replace` (`claude/search-replace-1.0.0`): `src/Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-security-audit` (`feature/security-audit-1.0.0`): `assets/js/admin.js` wrapped; `src/Plugin.php` script translations; `ReportBuilder.php` localised check strings; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-migrate` (`claude/migrate-1.0.0`): `src/Cli/Command.php` and `src/Giver/Api.php` strings localised; `src/Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-smtp` (`claude/smtp-1.0.0`): `src/Cli/Command.php`, `Gmail.php`, `MicrosoftGraph.php` strings localised; `src/Plugin.php` script translations; stale `.pot` regenerated and committed; translation scripts/build/CI; 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-speed-monitor` (`claude/speed-monitor-1.0.0`): `assets/js/admin.js` wrapped; `src/Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-accessibility-checker` (`claude/accessibility-checker-1.0.0`): `assets/js/admin.js` wrapped; `Frontend.php` and `Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-link-checker` (`claude/iworksie-link-checker-1.0.0`): `src/Support/Checker.php` alert strings localised; `src/Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-security-headers` (`claude/iworksie-security-headers-1.0.0`): `src/Support/Report.php` explanation strings localised; `src/Plugin.php` script translations; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-database-cleaner` (`claude/iworksie-database-cleaner-1.0.0`): `src/Support/SqlExport.php` labels localised; `src/Plugin.php` script translations; stale `.pot` regenerated and committed; translation scripts/build/CI; 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.
- `iworksie-llms-txt` (`claude/iworksie-llms-txt-1.0.0`): `assets/js/admin.js` wrapped; `Crawlers.php`, `Settings.php`, `Plugin.php` localised; translation scripts/build/CI; POT + 5 language catalogs; readme changelog/FAQ; `tests/Integration/TranslationTest.php`.

All plugins: `Domain Path: /languages` kept, no `load_plugin_textdomain()` calls, literal plugin slug text domains, `/* translators: */` comments and numbered placeholders, `_n()` for counts, `wp_date()` / `number_format_i18n()` where needed, `wp_set_script_translations()` on script handles, `wp i18n make-json --no-purge`, `.po` headers with `X-Generator: Cokama draft` and the draft native-speaker review comment.

## POT string counts

| Repo / plugin | Strings |
|---|---:|
| iworksie-health-check (`cokama-health-check`) | 239 |
| iworksie-search-replace (`cokama-search-replace`) | 207 |
| iworksie-security-audit (`cokama-security-audit`) | 274 |
| iworksie-migrate (`cokama-migrate`) | 290 |
| iworksie-smtp (`cokama-smtp`) | 474 |
| iworksie-speed-monitor (`cokama-speed-monitor`) | 305 |
| iworksie-accessibility-checker (`cokama-accessibility-checker`) | 485 |
| iworksie-link-checker (`cokama-link-checker`) | 133 |
| iworksie-security-headers (`cokama-security-headers`) | 201 |
| iworksie-database-cleaner (`cokama-database-cleaner`) | 165 |
| iworksie-llms-txt (`cokama-llms-txt`) | 149 |
| **Total** | **2,922** |

## msgfmt --statistics per language

Every catalog has 0 untranslated, 0 fuzzy and 0 errors; `msgfmt --check --statistics` reports 100% translated messages.

| Repo / plugin | de_DE | fr_FR | es_ES | it_IT | nl_NL |
|---|---:|---:|---:|---:|---:|
| cokama-health-check | 239 | 239 | 239 | 239 | 239 |
| cokama-search-replace | 207 | 207 | 207 | 207 | 207 |
| cokama-security-audit | 274 | 274 | 274 | 274 | 274 |
| cokama-migrate | 290 | 290 | 290 | 290 | 290 |
| cokama-smtp | 474 | 474 | 474 | 474 | 474 |
| cokama-speed-monitor | 305 | 305 | 305 | 305 | 305 |
| cokama-accessibility-checker | 485 | 485 | 485 | 485 | 485 |
| cokama-link-checker | 133 | 133 | 133 | 133 | 133 |
| cokama-security-headers | 201 | 201 | 201 | 201 | 201 |
| cokama-database-cleaner | 165 | 165 | 165 | 165 | 165 |
| cokama-llms-txt | 149 | 149 | 149 | 149 | 149 |

Compiled `.mo` files were produced with `msgfmt --check` and JS `.json` files with `wp i18n make-json --no-purge --domain=<slug>` for all five locales.

## check-i18n results

`bash bin/check-i18n.sh` returned 0 for all 12 repos:

- `cokama-tools-core`: 0 errors, 0 unwrapped JS strings.
- All 11 plugins: 0 WordPress.WP.I18n errors, 0 unwrapped JS strings (accessibility-checker checked 2 JS files; all others checked 1 each).

Quick checks run: `php -l` on all changed PHP files (0 syntax errors), targeted `phpcs --standard=phpcs.xml.dist` on changed `src/` files (0 errors), `composer` changed-file checks per repo, and proof tests below.

## Proof test results

`TranslationTest` passed in all 11 plugins (German main screen with known German string present and English absent). `iworksie-health-check` also passed the extra test proving a bundled core string translates under `cokama-health-check`. Tests were run with a temporary integration bootstrap because local `tests/wordpress/wordpress-tests-lib/wp-tests-config.php` files in several repos still point ABSPATH at old `cokama-*` folder names (and the local `cokama-tools-core/examples/cokama-example-one` vendor copy is stale); the committed test files and plugin code themselves passed. The nightly review should run the normal per-repo integration test commands.

## What the nightly review must run for these 12 repos

For each of the 12 repos (all on their current branches):

1. `composer lint`, `composer compat` (PHP 7.4-), `composer stan` (PHPStan), `composer test` (unit + integration PHPUnit).
2. Playwright e2e suites for repos that have them.
3. Screenshots and contact sheets, then reviewer-eye read of screenshot output.
4. `bin/smoke-test.sh --local` on `www.cokama.new` (symlinked plugin).
5. Docker smoke on PHP 7.4 and 8.4: mark `CLOUD (Claude runs after push)`.
6. `bin/build-zip.sh` for all 11 plugins, then unzip and verify languages/ (`.po`, `.mo`, `.json`) included, vendor prefixed, no dev files, under 10 MB, SHA-256 printed; verify `check-suppressions = 0`.
7. WordPress Plugin Check: 0 errors, 0 warnings (confirm no `load_plugin_textdomain` and no strauss/dev leakage).
8. Readme reviewer-eye read for all 11 plugins (Stable tag 1.2.21 unchanged, changelog/FAQ additions present).
9. `gh pr checks` green for every touched repo; no CI watches were run in this prompt.
10. Fill the Done gate table in chat and nightly report; fix any failures and rerun only the failed check.

## Boundaries honoured

- No changes in `cokama-import-tools/` (including `cokama-site-assistant`).
- No version bump; Stable tag remains 1.2.21.
- No zips built/replaced in `~/Downloads` or Desktop; no SVN commits; nothing submitted to wordpress.org or translate.wordpress.org; no live sites touched.
