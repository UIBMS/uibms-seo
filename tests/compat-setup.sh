#!/usr/bin/env bash
set -euo pipefail
export WP_PATH=/tmp/uibms-seo-compat
export COMPAT_FIXTURE=/tmp/uibms-seo-compat.json
test "$WP_PATH" = /tmp/uibms-seo-compat
install_wp() {
  local prefix=$1
  mkdir -p "$WP_PATH"
  wp core download --path="$WP_PATH"
  wp config create --path="$WP_PATH" --dbname=wordpress --dbuser=wordpress --dbpass=fixture-db-password --dbhost=127.0.0.1:3306 --dbprefix="$prefix" --skip-check
  wp config set WP_DEBUG true --raw --path="$WP_PATH"
  wp config set WP_DEBUG_LOG true --raw --path="$WP_PATH"
  wp config set WP_DEBUG_DISPLAY false --raw --path="$WP_PATH"
  wp config set DISABLE_WP_CRON true --raw --path="$WP_PATH"
  mkdir -p "$WP_PATH/wp-content/plugins/uibms-seo"
  cp uibms-seo.php "$WP_PATH/wp-content/plugins/uibms-seo/"
  cp -R includes assets "$WP_PATH/wp-content/plugins/uibms-seo/"
}
start_server() {
  php -d opcache.enable_cli=0 -S 127.0.0.1:8080 -t "$WP_PATH" "$GITHUB_WORKSPACE/tests/router.php" > "$RUNNER_TEMP/seo-compat-http.log" 2>&1 &
  server=$!
  for i in $(seq 1 30); do curl -fsS http://127.0.0.1:8080/ >/dev/null && return 0; sleep 1; done
  return 1
}
stop_server() {
  if [ -n "${server:-}" ]; then kill "$server" || true; wait "$server" || true; server=''; fi
}
trap stop_server EXIT
install_wp pll_
wp core install --path="$WP_PATH" --url=http://127.0.0.1:8080 --title="Translation fixture" --admin_user=seo_admin --admin_password=fixture-only-password-123 --admin_email=fixture@example.invalid --skip-email
wp theme install twentytwentyfour --activate --path="$WP_PATH"
wp rewrite structure '/%postname%/' --path="$WP_PATH"
wp plugin activate uibms-seo --path="$WP_PATH"
wp plugin install polylang --version=3.8.5 --activate --path="$WP_PATH"
wp eval-file tests/fixture-polylang.php --path="$WP_PATH" --user=seo_admin --context=admin
start_server
python3 tests/compat-http.py polylang
stop_server
if [ -f "$WP_PATH/wp-content/debug.log" ]; then
  ! grep -E 'PHP (Fatal error|Parse error|Warning|Deprecated|Notice).*uibms-seo' "$WP_PATH/wp-content/debug.log"
fi
rm -rf "$WP_PATH"
install_wp network_
wp core multisite-install --path="$WP_PATH" --url=http://127.0.0.1:8080 --title="Multisite fixture" --admin_user=seo_admin --admin_password=fixture-only-password-123 --admin_email=fixture@example.invalid --skip-email
wp theme install twentytwentyfour --path="$WP_PATH"
wp theme enable twentytwentyfour --network --path="$WP_PATH"
wp theme activate twentytwentyfour --path="$WP_PATH"
wp site create --slug=second --title="Second fixture site" --email=fixture@example.invalid --path="$WP_PATH"
wp theme activate twentytwentyfour --url=http://127.0.0.1:8080/second/ --path="$WP_PATH"
wp plugin activate uibms-seo --network --path="$WP_PATH"
wp eval-file tests/fixture-multisite.php --path="$WP_PATH" --user=seo_admin
start_server
python3 tests/compat-http.py multisite
if [ -f "$WP_PATH/wp-content/debug.log" ]; then
  ! grep -E 'PHP (Fatal error|Parse error|Warning|Deprecated|Notice).*uibms-seo' "$WP_PATH/wp-content/debug.log"
fi
