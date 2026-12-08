<?php
/**
 * Plugin Name: UIBMS SEO
 * Description: Lightweight, standards-first search engine optimization.
 * Version: 0.0.1
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: UIBMS
 * Text Domain: uibms-seo
 */
namespace UIBMS\SEO;

defined('ABSPATH') || exit;

const VERSION = '0.0.1';

// Foundation only: deliberately preserve native WordPress frontend output.
// Metadata ownership will be introduced in SEO-01 after conflict detection.
