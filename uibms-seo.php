<?php
/**
 * Plugin Name: UIBMS SEO
 * Description: Lightweight, standards-first search engine optimization.
 * Version: 0.1.0-rc.1
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: UIBMS
 * Text Domain: uibms-seo
 */
namespace UIBMS\SEO;

defined('ABSPATH') || exit;

const VERSION = '0.1.0-rc.1';
const FILE = __FILE__;

require_once __DIR__ . '/includes/metadata.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/sitemaps.php';
require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/archives.php';
require_once __DIR__ . '/includes/settings-seo02.php';
require_once __DIR__ . '/includes/crawlers.php';
require_once __DIR__ . '/includes/discovery.php';
require_once __DIR__ . '/includes/indexnow.php';
require_once __DIR__ . '/includes/settings-seo03.php';
require_once __DIR__ . '/includes/migration.php';

register_migration_hooks();

register_crawler_hooks();
register_discovery_hooks();
register_indexnow_hooks();

register_sitemap_hooks();
add_action('init', __NAMESPACE__ . '\register_term_editor', 99);

add_action('init', __NAMESPACE__ . '\register_metadata', 99);
add_action('init', __NAMESPACE__ . '\register_frontend', 100);
add_action('rest_api_init', __NAMESPACE__ . '\register_preview_route');
add_action('admin_init', __NAMESPACE__ . '\register_settings');
add_action('admin_init', __NAMESPACE__ . '\pause_on_conflict', 20);
add_action('admin_menu', __NAMESPACE__ . '\register_settings_page');
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets');
add_action('enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor');
add_action('add_meta_boxes', __NAMESPACE__ . '\register_classic_box', 10, 2);
add_action('save_post', __NAMESPACE__ . '\save_classic_metadata', 10, 2);
register_activation_hook(FILE, __NAMESPACE__ . '\pause_on_conflict');
add_action('activated_plugin', __NAMESPACE__ . '\pause_on_conflict', 10, 0);
