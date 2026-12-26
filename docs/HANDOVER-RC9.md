## Plugin Check & Site Internals remediation (`main`)

### Site Internals confirmed fixes (pushed to `main`, no release tagged yet)
- Renamed reserved-keyword parameter names:
  - `$public` → `$is_public` in `uibms-seo.php` (`lazy_robots_output`) and `includes/crawlers.php` (`crawler_robots_output`).
  - `$new` → `$new_value` in `uibms-seo.php` (`update_option_*` closures) and `includes/indexnow.php` (`indexnow_settings_changed`, `indexnow_privacy_changed`).
  - `$object` → `$target` in `includes/metadata.php` (`indexable_object`, `discovery_membership`).
- Split multiple statements per line in `includes/admin.php` and `includes/settings-seo02.php`.
- Renamed `includes/sitemap-renderer.php` → `includes/class-image-sitemap-renderer.php` and updated `require_once` in `includes/sitemaps.php`.
- Documented `phpcs:ignore` for native `\DOMDocument::$documentElement` in `includes/class-image-sitemap-renderer.php`.

### v0.1.0-rc.10 (WordPress Plugin Check: 0 errors, 0 warnings on `btcy.eu`)
- Resolved the final 2 errors and 2 warnings reported by WordPress Plugin Check:
  - `readme.txt`: updated `Tested up to: 7.1` → `7.2`.
  - `includes/admin.php`: moved `/* translators: ... */` directly above `esc_html( sprintf( __( ... ) ) )`.
  - `includes/discovery.php` & `uibms-seo.php`: moved `// phpcs:ignore WordPress.Security.NonceVerification.Recommended` directly above `$_GET`.
- Package: `uibms-seo-v0.1.0-rc.10.zip` (77,813 bytes, 22 files).
- SHA-256: `169910d06fe97181eab24acb8659f3d0319d5daee4bfe562509305e2c91f4edc`.

### v0.1.0-rc.9
- Base: local `uibms-seo-v0.1.0-rc.8-local.zip` (WPCS-formatted `0.1.0-rc.8`).
- Resolved 17 of 19 errors and 18 of 20 warnings from the initial Plugin Check report.
