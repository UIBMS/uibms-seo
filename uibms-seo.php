<?php
/**
 * Plugin Name: UIBMS SEO
 * Description: Lightweight, standards-first search engine optimization.
 * Version: 0.1.0-rc.10
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: UIBMS
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: uibms-seo
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0-rc.10';
const FILE = __FILE__;
const INDEXNOW_HOOK = 'uibms_seo_indexnow_dispatch';
const INDEXNOW_STATE = 'uibms_seo_indexnow_state';

// Preserve native registration on REST, CLI and programmatic metadata writes.
require_once __DIR__ . '/includes/metadata.php';
require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/archives.php';
require_once __DIR__ . '/includes/sitemaps.php';

/**
 * Load crawler module.
 */
function load_crawler_module(): void {
    require_once __DIR__ . '/includes/crawlers.php';
}

/**
 * Load discovery modules.
 */
function load_discovery_modules(): void {
    load_crawler_module();
    require_once __DIR__ . '/includes/discovery.php';
    require_once __DIR__ . '/includes/indexnow.php';
}

/**
 * Load settings modules.
 */
function load_settings_modules(): void {
    require_once __DIR__ . '/includes/settings-seo02.php';
    require_once __DIR__ . '/includes/settings-seo03.php';
    load_discovery_modules();
}

/**
 * Lazy robots output.
 *
 * @param string $text      Text.
 * @param mixed  $is_public Is public.
 * @return string
 */
function lazy_robots_output( string $text, $is_public ): string {
    if ( !$is_public || !get_option( 'blog_public' ) || !output_enabled() ) {
        return $text;
    }
    load_crawler_module();
    return crawler_robots_output( $text, $is_public );
}

/**
 * Maybe discovery endpoint.
 */
function maybe_discovery_endpoint(): void {
    $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) )
        : '';
    $request_uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] )
        ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) )
        : '';
    if ( !is_404() || !in_array( $method, array( 'GET', 'HEAD' ), true )
        || !empty( $_SERVER['QUERY_STRING'] ) || null !== wp_parse_url( $request_uri, PHP_URL_QUERY ) ) {
        return;
    }
    $options = settings();
    if ( empty( $options['indexnow_enabled'] ) && empty( $options['llms_enabled'] ) ) {
        return;
    }
    load_discovery_modules();
    discovery_endpoint();
}

add_filter( 'robots_txt', __NAMESPACE__ . '\lazy_robots_output', PHP_INT_MAX, 2 );
add_action( 'template_redirect', __NAMESPACE__ . '\maybe_discovery_endpoint', 1 );
add_action(
    INDEXNOW_HOOK,
    static function () {
        if ( !wp_doing_cron() ) {
            return;
        }
        load_discovery_modules();
        indexnow_dispatch();
    }
);
add_action(
    'update_option_' . SETTINGS_KEY,
    static function ( $old, $new_value ) {
        if ( !empty( $old['indexnow_enabled'] ) || !empty( $new_value['indexnow_enabled'] ) ) {
            load_discovery_modules();
            indexnow_settings_changed( $old, $new_value );
        }
    },
    10,
    2
);
add_action(
    'update_option_blog_public',
    static function ( $old, $new_value ) {
        if ( !$new_value && ( !empty( settings()['indexnow_enabled'] ) || get_option( INDEXNOW_STATE, false ) !== false ) ) {
            load_discovery_modules();
            indexnow_privacy_changed( $old, $new_value );
        }
    },
    10,
    2
);
register_deactivation_hook(
    FILE,
    static function () {
        if ( !empty( settings()['indexnow_enabled'] ) || get_option( INDEXNOW_STATE, false ) !== false || wp_next_scheduled( INDEXNOW_HOOK ) ) {
            load_discovery_modules();
            indexnow_clear_pending();
        }
    }
);
add_action(
    'init',
    static function () {
        if ( !empty( settings()['indexnow_enabled'] ) ) {
            load_discovery_modules();
            register_indexnow_content_hooks();
        }
    },
    101
);

register_sitemap_hooks();
add_action( 'init', __NAMESPACE__ . '\register_term_editor', 99 );
add_action( 'init', __NAMESPACE__ . '\register_metadata', 99 );
add_action( 'init', __NAMESPACE__ . '\register_frontend', 100 );
add_action( 'rest_api_init', __NAMESPACE__ . '\register_preview_route' );
register_activation_hook( FILE, __NAMESPACE__ . '\pause_on_conflict' );
add_action( 'activated_plugin', __NAMESPACE__ . '\pause_on_conflict', 10, 0 );

// WP-CLI remains available for maintenance and integration tests.
if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    require_once __DIR__ . '/includes/admin.php';
    add_action( 'admin_init', __NAMESPACE__ . '\register_settings' );
    add_action( 'admin_init', __NAMESPACE__ . '\pause_on_conflict', 20 );
    add_action( 'admin_menu', __NAMESPACE__ . '\register_settings_page' );
    add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets' );
    add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor' );
    add_action( 'add_meta_boxes', __NAMESPACE__ . '\register_classic_box', 10, 2 );
    add_action( 'save_post', __NAMESPACE__ . '\save_classic_metadata', 10, 2 );
    add_action(
        'wp_ajax_uibms_seo_migration',
        static function () {
            require_once __DIR__ . '/includes/migration.php';
            migration_ajax();
        }
    );
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        load_settings_modules();
        require_once __DIR__ . '/includes/migration.php';
    }
}
