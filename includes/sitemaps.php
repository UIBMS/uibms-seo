<?php
/**
 * Sitemaps module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Public types.
 *
 * @return array
 */
function public_types(): array {
    return array_filter(
        get_post_types( array('public' => true), 'objects' ),
        static fn( $type ) => eligible_type( $type->name )
    );
}

/**
 * Public taxonomies.
 *
 * @return array
 */
function public_taxonomies(): array {
    $types = array_keys( public_types() );
    return array_filter(
        get_taxonomies( array('public' => true), 'objects' ),
        static function ( $tax ) use ( $types ) {
            return is_taxonomy_viewable( $tax ) && (bool) array_intersect( $tax->object_type, $types );
        }
    );
}

/**
 * Eligible taxonomy.
 *
 * @param string $name Name.
 * @return bool
 */
function eligible_taxonomy( string $name ): bool {
    return isset( public_taxonomies()[$name] );
}

/**
 * Sitemap enabled.
 *
 * @param mixed $enabled Enabled.
 * @return bool
 */
function sitemap_enabled( $enabled ): bool {
    return (bool) $enabled && ( !output_enabled() || ( !empty( settings()['sitemap_enabled'] ) && get_option( 'blog_public' ) ) );
}

/**
 * Sitemap provider.
 *
 * @param mixed  $provider Provider.
 * @param string $name     Name.
 */
function sitemap_provider( $provider, string $name ) {
    return output_enabled() && 'users' === $name && empty( settings()['sitemap_authors'] ) ? false : $provider;
}

/**
 * Sitemap types.
 *
 * @param array $types Types.
 * @return array
 */
function sitemap_types( array $types ): array {
    if ( !output_enabled() ) {
        return $types;
    }
    return array_diff_key( array_intersect_key( $types, public_types() ), array_flip( (array) settings()['sitemap_excluded_types'] ) );
}

/**
 * Sitemap taxonomies.
 *
 * @param array $taxonomies Taxonomies.
 * @return array
 */
function sitemap_taxonomies( array $taxonomies ): array {
    if ( !output_enabled() ) {
        return $taxonomies;
    }
    return array_diff_key( array_intersect_key( $taxonomies, public_taxonomies() ), array_flip( (array) settings()['sitemap_excluded_taxonomies'] ) );
}

/**
 * Native sitemap and discovery queries use an indexed anti-lookup, not multiple LEFT JOIN / OR groups against the metadata table. Preserve all existing query arguments, including other providers' meta_query.
 *
 * @param array $args Args.
 * @param array $keys Keys.
 * @return array
 */
function sitemap_exclude_meta( array $args, array $keys ): array {
    if ( array('_uibms_seo_index' => 'noindex', '_uibms_seo_sitemap_exclude' => '1') === $keys
        && empty( $args['suppress_filters'] ) ) {
        $args['_uibms_seo_eligible_only'] = true;
        return $args;
    }
    // Preserve the old API behavior for a caller deliberately suppressing filters.
    $clauses = array();
    if ( !empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
        $clauses[] = $args['meta_query'];
    }
    foreach ( $keys as $key => $value ) {
        $clauses[] = array_merge(
            array( 'relation' => 'OR' ),
            array(
                array(
                    'key' => $key,
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key' => $key,
                    'value' => $value,
                    'compare' => '!=',
                ),
            )
        );
    }
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Fallback only when caller sets suppress_filters => true.
    $args['meta_query'] = array_merge( array('relation' => 'AND'), $clauses );
    return $args;
}

/**
 * Sitemap exclusion sql.
 *
 * @param string $kind Kind.
 * @return string
 */
function sitemap_exclusion_sql( string $kind ): string {
    global $wpdb;
    $table = 'post' === $kind ? $wpdb->postmeta : $wpdb->termmeta;
    $id = 'post' === $kind ? 'post_id' : 'term_id';
    $outer_table = 'post' === $kind ? $wpdb->posts : 't';
    $outer_id = 'post' === $kind ? 'ID' : 'term_id';
    return $wpdb->prepare(
        'NOT EXISTS (SELECT 1 FROM %i AS uibms_excluded_meta WHERE uibms_excluded_meta.%i = %i.%i AND ((uibms_excluded_meta.meta_key = %s AND uibms_excluded_meta.meta_value = %s) OR (uibms_excluded_meta.meta_key = %s AND uibms_excluded_meta.meta_value = %s)))',
        $table,
        $id,
        $outer_table,
        $outer_id,
        '_uibms_seo_index',
        'noindex',
        '_uibms_seo_sitemap_exclude',
        '1'
    );
}

/**
 * Sitemap posts where.
 *
 * @param string    $where Where.
 * @param \WP_Query $query Query.
 * @return string
 */
function sitemap_posts_where( string $where, \WP_Query $query ): string {
    return $query->get( '_uibms_seo_eligible_only' ) === true
        ? $where . ' AND ' . sitemap_exclusion_sql( 'post' ) : $where;
}

/**
 * Sitemap terms clauses.
 *
 * @param array $clauses    Clauses.
 * @param array $taxonomies Taxonomies.
 * @param array $args       Args.
 * @return array
 */
function sitemap_terms_clauses( array $clauses, array $taxonomies, array $args ): array {
    if ( true === ( $args['_uibms_seo_eligible_only'] ?? false ) ) {
        $clauses['where'] = ( '' !== $clauses['where'] ? $clauses['where'] . ' AND ' : '' ) . sitemap_exclusion_sql( 'term' );
    }
    return $clauses;
}

/**
 * Native query caches must not retain an obsolete sitemap membership after a direct metadata change, even if the post or term itself was not edited.
 *
 * @param mixed  $meta_id Meta id.
 * @param int    $id      Id.
 * @param string $key     Key.
 */
function sitemap_post_membership_changed( $meta_id, int $id, string $key ): void {
    if ( in_array( $key, array('_uibms_seo_index', '_uibms_seo_sitemap_exclude'), true ) ) {
        wp_cache_set_last_changed( 'posts' );
    }
}
/**
 * Sitemap term membership changed.
 *
 * @param mixed  $meta_id Meta id.
 * @param int    $id      Id.
 * @param string $key     Key.
 */
function sitemap_term_membership_changed( $meta_id, int $id, string $key ): void {
    if ( in_array( $key, array('_uibms_seo_index', '_uibms_seo_sitemap_exclude'), true ) ) {
        wp_cache_set_last_changed( 'terms' );
    }
}

/**
 * Sitemap post args.
 *
 * @param array $args Args.
 * @return array
 */
function sitemap_post_args( array $args ): array {
    if ( !output_enabled() ) {
        return $args;
    }
    $args['has_password'] = false;
    $args['post_status'] = array('publish');
    $args['update_post_meta_cache'] = true;
    $args = sitemap_exclude_meta( $args, array('_uibms_seo_index' => 'noindex', '_uibms_seo_sitemap_exclude' => '1') );
    return $args;
}

/**
 * Sitemap term args.
 *
 * @param array $args Args.
 * @return array
 */
function sitemap_term_args( array $args ): array {
    if ( !output_enabled() ) {
        return $args;
    }
    $args['update_term_meta_cache'] = true;
    return sitemap_exclude_meta( $args, array('_uibms_seo_index' => 'noindex', '_uibms_seo_sitemap_exclude' => '1') );
}

/**
 * Sitemap page size.
 *
 * @param mixed  $limit       Limit.
 * @param string $object_type Object type.
 * @return int
 */
function sitemap_page_size( $limit, string $object_type ): int {
    // Limit XML growth only when using the image extension; preserve smaller native limits.
    return output_enabled() && 'post' === $object_type && !empty( settings()['sitemap_images'] )
        ? max( 1, min( (int) $limit, 500 ) ) : max( 1, (int) $limit );
}

/**
 * Sitemap image urls.
 *
 * @param \WP_Post $post Post.
 * @return array
 */
function sitemap_image_urls( \WP_Post $post ): array {
    if ( !public_post( $post ) || empty( settings()['sitemap_images'] ) ) {
        return array();
    }
    $urls = array();
    $featured = public_image( (int) get_post_thumbnail_id( $post ) );
    if ( $featured ) {
        $urls[] = $featured['url'];
    }
    if ( stripos( $post->post_content, '<img' ) !== false && class_exists( '\WP_HTML_Tag_Processor' ) ) {
        // Stored static content only: no shortcode execution, HTTP probes or rendering.
        $html = new \WP_HTML_Tag_Processor( substr( $post->post_content, 0, 262144 ) );
        $native_checks = 0;
        $url_count = count( $urls );
        while ( $url_count < 20 && $html->next_tag( 'IMG' ) ) {
            if ( hidden_media_tag( $html ) || in_array( $html->get_attribute( 'role' ), array('presentation', 'none'), true ) ) {
                continue;
            }
            $value = $html->get_attribute( 'src' );
            if ( !is_string( $value ) ) {
                continue;
            }
            if ( str_starts_with( $value, '/' ) && !str_starts_with( $value, '//' ) ) {
                // Root-relative images resolve against the public origin, not a subdirectory.
                $origin = wp_parse_url( home_url( '/' ) );
                if ( !empty( $origin['scheme'] ) && !empty( $origin['host'] ) ) {
                    $value = $origin['scheme'] . '://' . $origin['host'] . ( isset( $origin['port'] ) ? ':' . $origin['port'] : '' ) . $value;
                }
            }
            $url = absolute_url( $value );
            if ( !$url || strlen( $url ) > 2048 || in_array( $url, $urls, true ) ) {
                continue;
            }
            // Native IDs must refer to a public attachment actually matching
            // this visible source. Keep generic static image URLs supported;
            // never attempt to resolve arbitrary URLs to attachment IDs.
            $classes = $html->get_attribute( 'class' );
            if ( is_string( $classes ) && preg_match( '/(?:^|\s)wp-image-(\d+)(?=\s|$)/', $classes, $match ) ) {
                if ( ++$native_checks > 20 ) {
                    continue;
                }
                $id = (int) $match[1];
                $image = public_image( $id );
                if ( !$image || !native_image_matches_src( $id, $image['url'], $url ) ) {
                    continue;
                }
            }
            $urls[] = $url;
            ++$url_count;
        }
    }
    return array_slice( array_values( array_unique( array_filter( $urls, static fn( $url ) => strlen( $url ) <= 2048 ) ) ), 0, 20 );
}

/**
 * Sitemap entry.
 *
 * @param array    $entry Entry.
 * @param \WP_Post $post  Post.
 * @return array
 */
function sitemap_entry( array $entry, \WP_Post $post ): array {
    if ( !output_enabled() || !using_native_extension() ) {
        return $entry;
    }
    $loc = absolute_url( $entry['loc'] ?? '' );
    if ( !discovery_membership( $post, $loc ) ) {
        $entry['_uibms_exclude'] = true;
        return $entry;
    }
    if ( empty( $entry['lastmod'] ) && '0000-00-00 00:00:00' !== $post->post_modified_gmt ) {
        $lastmod = get_post_modified_time( DATE_W3C, true, $post );
        if ( is_string( $lastmod ) && '' !== $lastmod ) {
            $entry['lastmod'] = $lastmod;
        }
    }
    $entry['_uibms_images'] = sitemap_image_urls( $post );
    return $entry;
}

/**
 * Sitemap term entry.
 *
 * @param array    $entry    Entry.
 * @param int      $term_id  Term id.
 * @param string   $taxonomy Taxonomy.
 * @param \WP_Term $term     Term.
 * @return array
 */
function sitemap_term_entry( array $entry, int $term_id, string $taxonomy, \WP_Term $term ): array {
    if ( !output_enabled() || !using_native_extension() ) {
        return $entry;
    }
    $loc = absolute_url( $entry['loc'] ?? '' );
    if ( !discovery_membership( $term, $loc ) ) {
        $entry['_uibms_exclude'] = true;
    }
    return $entry;
}

/**
 * Sitemap home entry.
 *
 * @param array $entry Entry.
 * @return array
 */
function sitemap_home_entry( array $entry ): array {
    if ( output_enabled() && using_native_extension() && !discovery_membership( null, $entry['loc'] ?? '' ) ) {
        $entry['_uibms_exclude'] = true;
    }
    return $entry;
}

/**
 * Sitemap user entry.
 *
 * @param array    $entry Entry.
 * @param \WP_User $user  User.
 * @return array
 */
function sitemap_user_entry( array $entry, \WP_User $user ): array {
    if ( output_enabled() && using_native_extension() && !discovery_membership( $user, $entry['loc'] ?? '' ) ) {
        $entry['_uibms_exclude'] = true;
    }
    return $entry;
}

/**
 * Using native extension.
 *
 * @return bool
 */
function using_native_extension(): bool {
    return isset( $GLOBALS['wp_sitemaps']->renderer ) && $GLOBALS['wp_sitemaps']->renderer instanceof Image_Sitemap_Renderer;
}

/**
 * Install sitemap renderer.
 */
function install_sitemap_renderer(): void {
    // Replace only the exact core renderer, on sitemap requests only. Leave
    // third-party providers, rewrite rules, indexing and stylesheet handling intact.
    if ( !output_enabled() || !get_option( 'blog_public' ) || empty( settings()['sitemap_enabled'] )
        || !in_array( get_query_var( 'sitemap' ), array('posts', 'taxonomies', 'users'), true ) ) {
        return;
    }
    $server = wp_sitemaps_get_server();
    if ( !is_object( $server->renderer ) || get_class( $server->renderer ) !== 'WP_Sitemaps_Renderer' ) {
        return;
    }
    $provider = $server->registry->get_provider( get_query_var( 'sitemap' ) );
    if ( !$provider || !in_array( get_class( $provider ), array('WP_Sitemaps_Posts', 'WP_Sitemaps_Taxonomies', 'WP_Sitemaps_Users'), true ) ) {
        return;
    }
    require_once __DIR__ . '/class-image-sitemap-renderer.php';
    $server->renderer = new Image_Sitemap_Renderer();
}

/**
 * Legacy sitemap alias.
 */
function legacy_sitemap_alias(): void {
    if ( !output_enabled() || !get_option( 'blog_public' ) || !is_404() || !empty( $_SERVER['QUERY_STRING'] )
        || !in_array( $_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'HEAD'), true ) ) {
        return;
    }
    $expected = wp_parse_url( home_url( '/sitemap_index.xml' ), PHP_URL_PATH );
    $actual = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
    if ( $expected !== $actual || !wp_sitemaps_get_server()->sitemaps_enabled() ) {
        return;
    }
    // Preserve a previously submitted Rank Math/Yoast index URL without
    // intercepting an existing endpoint or redirect owned by another plugin.
    wp_safe_redirect( wp_sitemaps_get_server()->index->get_index_url(), 301, 'UIBMS SEO' );
    exit;
}

/**
 * Register sitemap hooks.
 */
function register_sitemap_hooks(): void {
    add_filter( 'posts_where', __NAMESPACE__ . '\sitemap_posts_where', 99, 2 );
    add_filter( 'terms_clauses', __NAMESPACE__ . '\sitemap_terms_clauses', 99, 3 );
    foreach ( array('added', 'updated', 'deleted') as $event ) {
        add_action( $event . '_post_meta', __NAMESPACE__ . '\sitemap_post_membership_changed', 10, 3 );
        add_action( $event . '_term_meta', __NAMESPACE__ . '\sitemap_term_membership_changed', 10, 3 );
    }
    add_filter( 'wp_sitemaps_enabled', __NAMESPACE__ . '\sitemap_enabled', 99 );
    add_filter( 'wp_sitemaps_add_provider', __NAMESPACE__ . '\sitemap_provider', 99, 2 );
    add_filter( 'wp_sitemaps_post_types', __NAMESPACE__ . '\sitemap_types', 99 );
    add_filter( 'wp_sitemaps_taxonomies', __NAMESPACE__ . '\sitemap_taxonomies', 99 );
    add_filter( 'wp_sitemaps_posts_query_args', __NAMESPACE__ . '\sitemap_post_args', 99, 1 );
    add_filter( 'wp_sitemaps_taxonomies_query_args', __NAMESPACE__ . '\sitemap_term_args', 99, 1 );
    add_filter( 'wp_sitemaps_max_urls', __NAMESPACE__ . '\sitemap_page_size', 99, 2 );
    add_filter( 'wp_sitemaps_posts_entry', __NAMESPACE__ . '\sitemap_entry', 99, 2 );
    add_filter( 'wp_sitemaps_taxonomies_entry', __NAMESPACE__ . '\sitemap_term_entry', 99, 4 );
    add_filter( 'wp_sitemaps_posts_show_on_front_entry', __NAMESPACE__ . '\sitemap_home_entry', 99 );
    add_filter( 'wp_sitemaps_users_entry', __NAMESPACE__ . '\sitemap_user_entry', 99, 2 );
    add_action( 'template_redirect', __NAMESPACE__ . '\install_sitemap_renderer', 9 );
    add_action( 'template_redirect', __NAMESPACE__ . '\legacy_sitemap_alias', 20 );
}
