## Plugin Check & Site Internals remediation (`main`)

### Verified WPCS v4 batch (merged into `main`, no new release tagged yet)
- Verified on `btcy.eu` (`WordPress 7.2`, `PHP 8.4.29`, `Site Internals v0.0.145`, Model `3.7`):
  - **PHP syntax:** passed on installed PHP version (`16/16` PHP files)
  - **WordPress Plugin Check:** `Checks complete. No errors found.` (0 errors, 0 warnings)
  - **Site Internals observations:** `1,045` → **`230`** (−78%)
  - **Category scores:**
    - Security: `76/100` → **`90/100`** (+14; `6` → `2` `Requires Review` — only documented `$json` JSON-LD and `$text` plain-text outputs remain)
    - Coding Conventions: `40/100` → **`86/100`** (+46; `832` → `24`)
    - Performance: **`95/100`**
    - Maintainability: **`100/100`**
    - Compatibility: **`100/100`**
    - WordPress Compliance: `70/100` (`193` remaining formatting observations)
    - Unweighted category average: **`90.2/100`**
    - Displayed overall score / grade: `C` · `79/100` (*Provisional · Security review*)
- Changes included:
  - File & function/class PHPDoc docblocks with aligned `@param`, `@return`, and `@throws` tags.
  - Converted 391 short arrays to `array(...)` (preserving `foreach` `list(...)` destructuring).
  - Converted 146+ comparisons to Yoda conditions.
  - Replaced `serialize()` with `wp_json_encode()` in `includes/indexnow.php`.
  - Replaced raw `$_GET` checks in `uibms-seo.php` and `includes/discovery.php` with `wp_parse_url( $request_uri, PHP_URL_QUERY )`.
  - Switched `includes/admin.php` and `includes/archives.php` to per-field `sanitize_textarea_field( wp_unslash( $_POST[...][ $key ] ) )`.
  - Renamed reserved-keyword params (`$public`, `$new`, `$object`), split inline statements, renamed `sitemap-renderer.php` → `class-image-sitemap-renderer.php`.
- Verified ZIP: `uibms-seo-batch-v4.zip` (82,080 bytes, SHA-256 `897878e89732c24ef999b851b6baf2a25b6c5c19e639854c077b9502187ad053`).

### v0.1.0-rc.10 (WordPress Plugin Check: 0 errors, 0 warnings on `btcy.eu`)
- Resolved the final 2 errors and 2 warnings reported by WordPress Plugin Check (`readme.txt` `Tested up to: 7.2`, exact-line `translators:` and `phpcs:ignore` placement).
- Package: `uibms-seo-v0.1.0-rc.10.zip` (77,813 bytes, SHA-256 `169910d06fe97181eab24acb8659f3d0319d5daee4bfe562509305e2c91f4edc`).
