## Plugin Check remediation (v0.1.0-rc.9 / v0.1.0-rc.10)

### v0.1.0-rc.10
- Resolved the final 2 errors and 2 warnings reported by WordPress Plugin Check on `btcy.eu`:
  - `readme.txt`: updated `Tested up to: 7.1` → `7.2` (`outdated_tested_upto_header`).
  - `includes/admin.php`: moved `/* translators: ... */` comment onto the exact line above `esc_html( sprintf( __( ... ) ) )`.
  - `includes/discovery.php` & `uibms-seo.php`: moved `// phpcs:ignore WordPress.Security.NonceVerification.Recommended` onto the exact line above `$_GET`.
- Package: `uibms-seo-v0.1.0-rc.10.zip` (77,813 bytes, 22 files).
- SHA-256: `169910d06fe97181eab24acb8659f3d0319d5daee4bfe562509305e2c91f4edc`.

### v0.1.0-rc.9
- Base: local `uibms-seo-v0.1.0-rc.8-local.zip` (WPCS-formatted `0.1.0-rc.8`).
- Resolved 17 of 19 errors and 18 of 20 warnings from the initial Plugin Check report (license header, `readme.txt`, i18n translator comments, ordered placeholders, static translatable strings, input sanitization and documented PHPCS ignores).
- Package: `uibms-seo-v0.1.0-rc.9.zip` (77,742 bytes, 22 files).
- SHA-256: `557b106db3e73539f585ccf70d253418177c0099b878d82e6fa65e53325b0313`.
