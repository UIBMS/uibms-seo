<?php
/**
 * Metadata module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

const SETTINGS_KEY = 'uibms_seo_settings';

/**
 * Defaults.
 *
 * @return array
 */
function defaults(): array {
    static $defaults = array(
        'output_enabled' => true,
        'title_template' => '{title} – {site}',
        'description_template' => '{excerpt}',
        'social_image' => 0,
        'sitemap_enabled' => true,
        'sitemap_images' => true,
        'sitemap_authors' => false,
        'sitemap_excluded_types' => array(),
        'sitemap_excluded_taxonomies' => array(),
        'schema_enabled' => true,
        'schema_defaults' => array(),
        'identity_type' => '',
        'identity_name' => '',
        'identity_image' => 0,
        'business' => array(),
        'verification' => array(),
        'crawler_categories' => array('traditional' => 'allow', 'ai_search' => 'allow', 'training' => 'inherit'),
        'crawler_overrides' => array(),
        'indexnow_enabled' => false,
        'indexnow_key' => '',
        'llms_enabled' => false,
    );
    return $defaults;
}

/**
 * Settings.
 *
 * @return array
 */
function settings(): array {
    $stored = get_option( SETTINGS_KEY, array() );
    return array_replace( defaults(), is_array( $stored ) ? $stored : array() );
}

/**
 * Base fields.
 *
 * @return array
 */
function base_fields(): array {
    static $fields = array(
        '_uibms_seo_title' => 'text',
        '_uibms_seo_description' => 'textarea',
        '_uibms_seo_canonical' => 'url',
        '_uibms_seo_index' => 'index',
        '_uibms_seo_follow' => 'follow',
        '_uibms_seo_social_title' => 'text',
        '_uibms_seo_social_description' => 'textarea',
        '_uibms_seo_social_image' => 'image',
        '_uibms_seo_sitemap_exclude' => 'exclude',
    );
    return $fields;
}

/**
 * Fields.
 *
 * @return array
 */
function fields(): array {
    static $fields = null;
    return $fields ??= array_merge( base_fields(), schema_fields() );
}

/**
 * Eligible type.
 *
 * @param string $type Type.
 * @return bool
 */
function eligible_type( string $type ): bool {
    $object = get_post_type_object( $type );
    return $object && 'attachment' !== $type && $object->public && is_post_type_viewable( $object );
}

/**
 * Rest meta supported.
 *
 * @param string $type Type.
 * @return bool
 */
function rest_meta_supported( string $type ): bool {
    $object = get_post_type_object( $type );
    return eligible_type( $type ) && $object->show_in_rest && post_type_supports( $type, 'custom-fields' );
}

/**
 * Absolute url.
 *
 * @param mixed $value Value.
 * @return string
 */
function absolute_url( $value ): string {
    if ( !is_string( $value ) || trim( $value ) === '' ) {
        return '';
    }
    // esc_url_raw may prepend a scheme; require an explicitly absolute URL first.
    $value = trim( $value );
    if ( !preg_match( '~^https?://~i', $value ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $value ) ) {
        return '';
    }
    $url = esc_url_raw( $value, array('http', 'https') );
    $parts = wp_parse_url( $url );
    if ( !is_array( $parts ) || empty( $parts['host'] ) || !in_array( strtolower( $parts['scheme'] ?? '' ), array('http', 'https'), true )
        || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] ) ) {
        return '';
    }
    return $url;
}

/**
 * Sanitize value.
 *
 * @param string $kind  Kind.
 * @param mixed  $value Value.
 */
function sanitize_value( string $kind, $value ) {
    if ( 'image' === $kind ) {
        return is_scalar( $value ) && (int) $value > 0 ? absint( $value ) : 0;
    }
    if ( !is_string( $value ) ) {
        return '';
    }
    switch ( $kind ) {
        case 'url':
            return absolute_url( $value );
        case 'index':
            return 'noindex' === $value ? 'noindex' : '';
        case 'follow':
            return 'nofollow' === $value ? 'nofollow' : '';
        case 'exclude':
            return '1' === $value ? '1' : '';
        case 'schema_type':
            return schema_type_value( $value );
        case 'schema_date':
            return schema_date( $value );
        case 'textarea':
            return sanitize_textarea_field( $value );
        default:
            return sanitize_text_field( $value );
    }
}

/**
 * Register metadata.
 */
function register_metadata(): void {
    $map = fields();
    foreach ( get_post_types( array('public' => true), 'names' ) as $type ) {
        if ( !eligible_type( $type ) ) {
            continue;
        }
        $rest = rest_meta_supported( $type );
        $revisions = post_type_supports( $type, 'revisions' );
        foreach ( $map as $key => $kind ) {
            $is_image = 'image' === $kind;
            register_post_meta(
                $type,
                $key,
                array(
                    'type' => $is_image ? 'integer' : 'string',
                    'single' => true,
                    'default' => $is_image ? 0 : '',
                    'show_in_rest' => $rest ? array(
                        'schema' => array(
                            'type' => $is_image ? 'integer' : 'string',
                            'context' => array('edit'),
                        ),
                    ) : false,
                    'sanitize_callback' => static function ( $value ) use ( $kind ) {
                        return sanitize_value( $kind, $value );
                    },
                    'auth_callback' => static function ( $allowed, $key, $id, $user_id ) {
                        $post = get_post( (int) $id );
                        return $post && eligible_type( $post->post_type ) && user_can( $user_id, 'edit_post', $id );
                    },
                    'revisions_enabled' => $revisions,
                )
            );
        }
    }
}

/**
 * Read meta.
 *
 * @param int        $id  Id.
 * @param array|null $map Map.
 * @return array
 */
function read_meta( int $id, ?array $map = null ): array {
    $result = array();
    foreach ( $map ?? fields() as $key => $kind ) {
        $result[$key] = sanitize_value( $kind, get_post_meta( $id, $key, true ) );
    }
    return $result;
}

/**
 * Conflicts.
 *
 * @return array
 */
function conflicts(): array {
    $active = (array) get_option( 'active_plugins', array() );
    if ( is_multisite() ) {
        $active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
    }
    static $known = array(
        'seo-by-rank-math/' => 'Rank Math',
        'seo-by-rank-math-pro/' => 'Rank Math PRO',
        'wordpress-seo/' => 'Yoast SEO',
        'wordpress-seo-premium/' => 'Yoast SEO Premium',
        'all-in-one-seo-pack/' => 'All in One SEO',
        'all-in-one-seo-pack-pro/' => 'All in One SEO Pro',
        'wp-seopress/' => 'SEOPress',
        'wp-seopress-pro/' => 'SEOPress PRO',
        'autodescription/' => 'The SEO Framework',
        'slim-seo/' => 'Slim SEO',
        'smartcrawl-seo/' => 'SmartCrawl',
        'wpmu-dev-seo/' => 'SmartCrawl',
        'squirrly-seo/' => 'Squirrly SEO',
        'premium-seo-pack/' => 'Premium SEO Pack',
        'seo-ultimate/' => 'SEO Ultimate',
    );
    $found = array();
    foreach ( $active as $plugin ) {
        if ( !is_string( $plugin ) ) {
            continue;
        }
        $slash = strpos( $plugin, '/' );
        if ( false !== $slash && isset( $known[substr( $plugin, 0, $slash + 1 )] ) ) {
            $found[] = $known[substr( $plugin, 0, $slash + 1 )];
        }
    }
    foreach ( array('RANK_MATH_VERSION' => 'Rank Math', 'WPSEO_VERSION' => 'Yoast SEO', 'AIOSEO_VERSION' => 'All in One SEO', 'SEOPRESS_VERSION' => 'SEOPress') as $constant => $name ) {
        if ( defined( $constant ) ) {
            $found[] = $name;
        }
    }
    $found = apply_filters( 'uibms_seo_conflicts', array_values( array_unique( $found ) ) );
    return is_array( $found ) ? array_values( array_filter( $found, 'is_string' ) ) : array();
}

/**
 * Never write options on a frontend request. Pause persistently on activation or admin requests so deactivating a detected competitor does not silently take over.
 */
function pause_on_conflict(): void {
    $options = settings();
    if ( $options['output_enabled'] && conflicts() ) {
        $options['output_enabled'] = false;
        update_option( SETTINGS_KEY, $options );
    }
}

/**
 * Output enabled.
 *
 * @return bool
 */
function output_enabled(): bool {
    return !empty( settings()['output_enabled'] ) && !conflicts()
        && (bool) apply_filters( 'uibms_seo_output_enabled', true );
}

/**
 * Public post.
 *
 * @param mixed $post Post.
 * @return bool
 */
function public_post( $post ): bool {
    return $post instanceof \WP_Post && eligible_type( $post->post_type )
        && 'publish' === $post->post_status && '' === $post->post_password;
}

/**
 * Plain.
 *
 * @param mixed $value Value.
 * @return string
 */
function plain( $value ): string {
    if ( !is_string( $value ) ) {
        return '';
    }
    // Do not execute shortcodes or dynamic blocks while producing metadata.
    $value = preg_replace( '~</(?:p|div|li|h[1-6]|section|article|blockquote|tr)>|<br\s*/?>~i', '$0 ', $value ) ?? $value;
    $value = wp_strip_all_tags( strip_shortcodes( $value ), true );
    $value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $normalized = preg_replace( '/[\s\p{Z}]+/u', ' ', $value );
    return trim( is_string( $normalized ) ? $normalized : $value );
}

/**
 * Limit only a generated content excerpt, never a manually supplied SEO description or native excerpt. Preserve complete words when practical, including languages that WordPress treats as character-based.
 *
 * @param string $content Content.
 * @return string
 */
function generated_excerpt( string $content ): string {
    $text = plain( $content );
    if ( '' === $text ) {
        return '';
    }
    $text = wp_trim_words( $text, 35, '…' );
    if ( !preg_match( '/^(.{180})./us', $text, $match ) ) {
        return $text;
    }
    $prefix = $match[1];
    if ( preg_match( '/^(.{120,179})\s+\S*$/us', $prefix, $word ) ) {
        $prefix = $word[1];
    }
    return rtrim( $prefix, " \t\n\r\0\x0B" ) . '…';
}

/**
 * Template.
 *
 * @param string $format Format.
 * @param array  $tokens Tokens.
 * @return string
 */
function template( string $format, array $tokens ): string {
    return plain( strtr( $format, $tokens ) );
}

/**
 * Metadata for post.
 *
 * @param \WP_Post   $post              Post.
 * @param array|null $meta              Meta.
 * @param array|null $draft             Draft.
 * @param bool       $include_automatic Include automatic.
 * @param bool       $resolve_images    Resolve images.
 * @return array
 */
function metadata_for_post( \WP_Post $post, ?array $meta = null, ?array $draft = null, bool $include_automatic = true, bool $resolve_images = true ): array {
    $meta = $meta ?? read_meta( $post->ID, base_fields() );
    $options = settings();
    $title = plain( $draft['title'] ?? $post->post_title );
    $site = plain( get_bloginfo( 'name', 'raw' ) );
    $tagline = plain( get_bloginfo( 'description', 'raw' ) );
    $custom_title = plain( $meta['_uibms_seo_title'] ?? '' );
    $custom_description = plain( $meta['_uibms_seo_description'] ?? '' );
    $need_excerpt = ( ( $include_automatic || '' === $custom_title ) && str_contains( $options['title_template'], '{excerpt}' ) )
        || ( ( $include_automatic || '' === $custom_description ) && str_contains( $options['description_template'], '{excerpt}' ) );
    $excerpt = '';
    if ( $need_excerpt ) {
        $excerpt = plain( $draft['excerpt'] ?? $post->post_excerpt );
        if ( '' === $excerpt ) {
            // Never scan content for an unused automatic description.
            $excerpt = generated_excerpt( $draft['content'] ?? $post->post_content );
        }
    }
    $tokens = array('{title}' => $title, '{site}' => $site, '{tagline}' => $tagline, '{excerpt}' => $excerpt);
    $automatic_title = template( (string) $options['title_template'], $tokens );
    if ( defaults()['title_template'] === $options['title_template'] ) {
        $automatic_title = '' === $title ? $site : ( ( '' === $site || $title === $site ) ? $title : $title . ' – ' . $site );
    }
    if ( '' === $automatic_title ) {
        $automatic_title = '' !== $title ? $title : $site;
    }
    $automatic_description = ( $include_automatic || '' === $custom_description ) ? template( (string) $options['description_template'], $tokens ) : '';
    $resolved_title = '' !== $custom_title ? $custom_title : $automatic_title;
    $resolved_description = '' !== $custom_description ? $custom_description : $automatic_description;
    $image = null;
    $article_image = null;
    $article_image_resolved = false;
    if ( $resolve_images ) {
        $image_id = (int) ( $meta['_uibms_seo_social_image'] ?? 0 );
        $image = public_image( $image_id );
        if ( !$image ) {
            $featured_id = isset( $draft['featured_media'] ) ? absint( $draft['featured_media'] ) : (int) get_post_thumbnail_id( $post );
            $article_image = native_post_image( $featured_id, $draft['content'] ?? $post->post_content );
            $article_image_resolved = true;
            $image = $article_image ? $article_image : public_image( (int) $options['social_image'] );
        }
    }
    $social_title = plain( $meta['_uibms_seo_social_title'] ?? '' );
    $social_description = plain( $meta['_uibms_seo_social_description'] ?? '' );
    return array(
        'title' => $resolved_title,
        'description' => $resolved_description,
        'automatic_title' => $automatic_title,
        'automatic_description' => $automatic_description,
        'canonical' => absolute_url( $meta['_uibms_seo_canonical'] ?? '' ),
        'social_title' => '' !== $social_title ? $social_title : $resolved_title,
        'social_description' => '' !== $social_description ? $social_description : $resolved_description,
        'image' => $image,
        'article_image' => $article_image,
        'article_image_resolved' => $article_image_resolved,
        'noindex' => 'noindex' === ( $meta['_uibms_seo_index'] ?? '' ),
        'nofollow' => 'nofollow' === ( $meta['_uibms_seo_follow'] ?? '' ),
    );
}

/**
 * Only eligible native Media Library references; never probe a remote URL or search the attachment table by an arbitrary URL during page rendering.
 *
 * @param int    $featured_id Featured id.
 * @param string $content     Content.
 * @return array|null
 */
function native_post_image( int $featured_id, string $content ): ?array {
    $image = public_image( $featured_id );
    if ( $image || stripos( $content, 'wp-image-' ) === false || stripos( $content, '<img' ) === false
        || !class_exists( '\WP_HTML_Tag_Processor' ) ) {
        return $image;
    }
    // Scan only a bounded prefix. Prefer the first relevant content image
    // with useful resolution (50K pixels), but preserve the first eligible
    // smaller image as fallback. Explicit and featured choices still win.
    $html = new \WP_HTML_Tag_Processor( substr( $content, 0, 262144 ) );
    $seen = array();
    $attempts = 0;
    $fallback = null;
    while ( $attempts < 8 && $html->next_tag( 'IMG' ) ) {
        if ( hidden_media_tag( $html )
            || $html->get_attribute( 'role' ) === 'presentation'
            || $html->get_attribute( 'role' ) === 'none' ) {
            continue;
        }
        $classes = $html->get_attribute( 'class' );
        $src = $html->get_attribute( 'src' );
        if ( !is_string( $classes ) || !is_string( $src ) || !preg_match( '/(?:^|\s)wp-image-(\d+)(?=\s|$)/', $classes, $match ) ) {
            continue;
        }
        $id = (int) $match[1];
        if ( $id <= 0 || $id === $featured_id || isset( $seen[$id][$src] ) ) {
            continue;
        }
        $seen[$id][$src] = true;
        ++$attempts;
        $candidate = public_image( $id );
        if ( !$candidate || !native_image_matches_src( $id, $candidate['url'], $src ) ) {
            continue;
        }
        // The actual in-content alt text takes precedence, including an
        // intentionally empty value. Never invent alt text from filenames.
        $alt = $html->get_attribute( 'alt' );
        if ( is_string( $alt ) ) {
            $candidate['alt'] = plain( $alt );
        }
        if ( $candidate['width'] > 0 && $candidate['height'] > 0
            && $candidate['width'] * $candidate['height'] >= 50000 ) {
            return $candidate;
        }
        $fallback ??= $candidate;
    }
    return $fallback;
}

/**
 * Recognize direct hidden/decorative flags on static media elements; this is not a CSS/visibility engine and does not render theme markup.
 *
 * @param \WP_HTML_Tag_Processor $html Html.
 * @return bool
 */
function hidden_media_tag( \WP_HTML_Tag_Processor $html ): bool {
    if ( $html->get_attribute( 'hidden' ) !== null || strtolower( (string) $html->get_attribute( 'aria-hidden' ) ) === 'true' ) {
        return true;
    }
    $style = $html->get_attribute( 'style' );
    return is_string( $style ) && preg_match( '/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*hidden)\s*(?:!important\s*)?(?:;|$)/i', $style );
}

/**
 * Resolved primary image.
 *
 * @param \WP_Post $post Post.
 * @param array    $data Data.
 * @return array|null
 */
function resolved_primary_image( \WP_Post $post, array $data ): ?array {
    return !empty( $data['article_image_resolved'] ) ? ( $data['article_image'] ?? null )
        : native_post_image( (int) get_post_thumbnail_id( $post ), $post->post_content );
}

/**
 * An unrelated wp-image-ID class alone is not evidence that the image is actually present. Recognize the original URL and documented native sizes.
 *
 * @param int    $id  Id.
 * @param string $url Url.
 * @param mixed  $src Src.
 * @return bool
 */
function native_image_matches_src( int $id, string $url, $src ): bool {
    if ( !is_string( $src ) || '' === $src ) {
        return false;
    }
    if ( $src === $url ) {
        return true;
    }
    $full = wp_parse_url( $url );
    if ( str_starts_with( $src, '/' ) && !str_starts_with( $src, '//' ) ) {
        $origin = wp_parse_url( home_url( '/' ) );
        if ( empty( $origin['scheme'] ) || empty( $origin['host'] ) ) {
            return false;
        }
        $src = $origin['scheme'] . '://' . $origin['host'] . ( isset( $origin['port'] ) ? ':' . $origin['port'] : '' ) . $src;
    }
    $visible = wp_parse_url( absolute_url( $src ) );
    if ( !is_array( $full ) || !is_array( $visible )
        || ( $full['scheme'] ?? '' ) !== ( $visible['scheme'] ?? '' )
        || strtolower( $full['host'] ?? '' ) !== strtolower( $visible['host'] ?? '' )
        || ( $full['port'] ?? null ) !== ( $visible['port'] ?? null )
        || empty( $full['path'] ) || empty( $visible['path'] )
        || dirname( $full['path'] ) !== dirname( $visible['path'] ) ) {
        return false;
    }
    $name = basename( $visible['path'] );
    if ( basename( $full['path'] ) === $name ) {
        return true;
    }
    $meta = wp_get_attachment_metadata( $id );
    foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
        if ( is_array( $size ) && ( $size['file'] ?? '' ) === $name ) {
            return true;
        }
    }
    return false;
}

/**
 * Public attachment.
 *
 * @param int $id Id.
 * @return \WP_Post|null
 */
function public_attachment( int $id ): ?\WP_Post {
    $attachment = $id > 0 ? get_post( $id ) : null;
    if ( !$attachment instanceof \WP_Post || 'attachment' !== $attachment->post_type
        || !in_array( $attachment->post_status, array('inherit', 'publish'), true ) || '' !== $attachment->post_password ) {
        return null;
    }
    if ( $attachment->post_parent && !public_post( get_post( $attachment->post_parent ) ) ) {
        return null;
    }
    return $attachment;
}

/**
 * Public image.
 *
 * @param int $id Id.
 * @return array|null
 */
function public_image( int $id ): ?array {
    if ( $id <= 0 || !wp_attachment_is_image( $id ) ) {
        return null;
    }
    $attachment = public_attachment( $id );
    if ( !$attachment ) {
        return null;
    }
    $src = wp_get_attachment_image_src( $id, 'full' );
    if ( !$src || !absolute_url( $src[0] ) ) {
        return null;
    }
    return array(
        'id' => $id,
        'url' => $src[0],
        'width' => (int) $src[1],
        'height' => (int) $src[2],
        'alt' => plain( get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
        'mime' => preg_match( '~^image/[a-z0-9.+-]+$~iD', $attachment->post_mime_type ) ? $attachment->post_mime_type : '',
    );
}

/**
 * Register frontend.
 */
function register_frontend(): void {
    if ( is_admin() || !output_enabled() ) {
        return;
    }
    add_filter( 'document_title_parts', __NAMESPACE__ . '\title_parts', 20 );
    add_filter( 'get_canonical_url', __NAMESPACE__ . '\canonical_url', 20, 2 );
    add_filter( 'wp_robots', __NAMESPACE__ . '\robots', 20 );
    add_filter( 'wp_robots', __NAMESPACE__ . '\final_robots', PHP_INT_MAX );
    add_action( 'wp_head', __NAMESPACE__ . '\render_head', 5 );
    add_action( 'wp_head', __NAMESPACE__ . '\render_schema', 20 );
    add_action( 'wp_head', __NAMESPACE__ . '\render_verification', 5 );
}

/**
 * Frontend context.
 *
 * @return bool
 */
function frontend_context(): bool {
    return !( is_multisite() && ms_is_switched() ) && !is_admin() && !is_feed() && !is_preview() && !is_404() && !is_search()
        && !is_embed() && (bool) get_option( 'blog_public' );
}

/**
 * Current post.
 *
 * @return \WP_Post|null
 */
function current_post(): ?\WP_Post {
    if ( !frontend_context() || ( !is_singular() && !is_home() ) ) {
        return null;
    }
    if ( is_home() ) {
        $posts_page = (int) get_option( 'page_for_posts' );
        if ( is_front_page() || $posts_page <= 0 ) {
            return null;
        }
        $post = get_post( $posts_page );
    } else {
        $post = get_queried_object();
    }
    return public_post( $post ) ? $post : null;
}

/**
 * Current metadata.
 *
 * @return array|null
 */
function current_metadata(): ?array {
    static $cache = array();
    // WP object IDs are only unique within a site. Never reuse metadata
    // across a switched multisite context or a different main query.
    $site = get_current_blog_id();
    $post = current_post();
    if ( !$post ) {
        if ( is_singular() || is_home() ) {
            return null;
        }
        $term = current_term();
        if ( $term ) {
            $key = $site . ':term:' . $term->taxonomy . ':' . $term->term_id;
            if ( !isset( $cache[$key] ) ) {
                $cache[$key] = term_metadata( $term );
            }
            return $cache[$key];
        }
        $key = $site . ':archive:' . archive_url( false );
        if ( !array_key_exists( $key, $cache ) ) {
            $cache[$key] = archive_metadata();
        }
        return $cache[$key];
    }
    $key = $site . ':post:' . $post->ID;
    if ( !isset( $cache[$key] ) ) {
        $cache[$key] = metadata_for_post( $post, null, null, false );
    }
    return $cache[$key];
}

/**
 * Paginated.
 *
 * @return bool
 */
function paginated(): bool {
    return (int) get_query_var( 'paged' ) > 1 || (int) get_query_var( 'page' ) > 1 || (int) get_query_var( 'cpage' ) > 0;
}

/**
 * Title parts.
 *
 * @param array $parts Parts.
 * @return array
 */
function title_parts( array $parts ): array {
    $data = current_metadata();
    if ( !$data || '' === $data['title'] ) {
        return $parts;
    }
    // Core handles HTML escaping and pagination in wp_get_document_title().
    $result = array('title' => $data['title']);
    if ( !empty( $parts['page'] ) ) {
        $result['page'] = $parts['page'];
    }
    return $result;
}

/**
 * Canonical url.
 *
 * @param mixed $canonical Canonical.
 * @param mixed $post      Post.
 */
function canonical_url( $canonical, $post ) {
    if ( !is_singular() || !frontend_context() || !public_post( $post )
        || get_queried_object_id() !== $post->ID || paginated() ) {
        return $canonical;
    }
    $data = current_metadata();
    return !empty( $data['canonical'] ) ? $data['canonical'] : $canonical;
}

/**
 * Integrations with authoritative indexing rules may declare a restriction once for the public page, sitemap and optional discovery. No remote probes.
 *
 * @param mixed  $target Target.
 * @param string $url    Url.
 * @return bool
 */
function indexable_object( $target, string $url ): bool {
    if ( !get_option( 'blog_public' ) ) {
        return false;
    }
    if ( $target instanceof \WP_Post ) {
        if ( !public_post( $target ) || in_array( 'noindex', get_post_meta( $target->ID, '_uibms_seo_index', false ), true ) ) {
            return false;
        }
    } elseif ( $target instanceof \WP_Term ) {
        if ( !eligible_taxonomy( $target->taxonomy ) || in_array( 'noindex', get_term_meta( $target->term_id, '_uibms_seo_index', false ), true ) ) {
            return false;
        }
    }
    return (bool) apply_filters( 'uibms_seo_indexable', true, $target, $url );
}

/**
 * Discovery membership.
 *
 * @param mixed  $target Target.
 * @param string $url    Url.
 * @return bool
 */
function discovery_membership( $target, string $url ): bool {
    if ( !absolute_url( $url ) || !indexable_object( $target, $url ) ) {
        return false;
    }
    if ( $target instanceof \WP_Post ) {
        $kind = 'post';
        $id = $target->ID;
    } elseif ( $target instanceof \WP_Term ) {
        $kind = 'term';
        $id = $target->term_id;
    } else {
        return !apply_filters( 'uibms_seo_known_redirect', false, $url, $target );
    }
    if ( in_array( '1', get_metadata( $kind, $id, '_uibms_seo_sitemap_exclude', false ), true ) ) {
        return false;
    }
    $canonical = absolute_url( get_metadata( $kind, $id, '_uibms_seo_canonical', true ) );
    return ( !$canonical || $canonical === $url )
        && !apply_filters( 'uibms_seo_known_redirect', false, $url, $target );
}

/**
 * Current indexable.
 *
 * @return bool
 */
function current_indexable(): bool {
    if ( !frontend_context() ) {
        return false;
    }
    $post = current_post();
    if ( $post ) {
        $url = is_home() ? posts_listing_url( false ) : (string) get_permalink( $post );
        return indexable_object( $post, $url );
    }
    if ( is_singular() || ( is_home() && !is_front_page() ) ) {
        return false;
    }
    $url = is_home() ? posts_listing_url( false ) : archive_url( false );
    return !$url || indexable_object( get_queried_object(), $url );
}

/**
 * Robots.
 *
 * @param array $directives Directives.
 * @return array
 */
function robots( array $directives ): array {
    if ( is_admin() || is_feed() || is_embed() ) {
        return $directives;
    }
    if ( is_search() || is_preview() || is_attachment() || is_404()
        || !get_option( 'blog_public' ) || ( frontend_context() && !current_indexable() ) ) {
        unset( $directives['index'] );
        $directives['noindex'] = true;
    }
    $data = current_metadata();
    if ( !empty( $data['noindex'] ) ) {
        unset( $directives['index'] );
        $directives['noindex'] = true;
    }
    if ( !empty( $data['nofollow'] ) ) {
        unset( $directives['follow'] );
        $directives['nofollow'] = true;
    }
    return $directives;
}

/**
 * Record the final native robots array for schema rendering without executing arbitrary wp_robots filters a second time. Respect restrictions already present in HTTP response headers when PHP can observe them.
 *
 * @param array $directives Directives.
 * @return array
 */
function final_robots( array $directives ): array {
    if ( !empty( $directives['noindex'] ) || !empty( $directives['none'] ) ) {
        unset( $directives['index'] );
    }
    if ( !empty( $directives['nofollow'] ) || !empty( $directives['none'] ) ) {
        unset( $directives['follow'] );
    }
    $GLOBALS['uibms_seo_final_noindex'] = !empty( $directives['noindex'] ) || !empty( $directives['none'] );
    return $directives;
}

/**
 * Response noindex.
 *
 * @return bool
 */
function response_noindex(): bool {
    if ( !empty( $GLOBALS['uibms_seo_final_noindex'] ) ) {
        return true;
    }
    foreach ( headers_list() as $header ) {
        if ( stripos( $header, 'X-Robots-Tag:' ) === 0 && preg_match( '/(?:^|[\s,:])(?:noindex|none)(?:$|[\s,;])/i', substr( $header, 13 ) ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Use the active content locale. Polylang exposes the actual current language; WPML and other providers can filter native WordPress locale. Do not generate hreflang independently of the translation owner.
 *
 * @return string
 */
function content_locale(): string {
    $locale = function_exists( 'pll_current_language' ) ? \pll_current_language( 'locale' ) : false;
    $locale = is_string( $locale ) && '' !== $locale ? $locale : get_locale();
    $locale = apply_filters( 'uibms_seo_content_locale', $locale );
    return is_string( $locale ) && preg_match( '/^[a-zA-Z]{2,3}(?:[-_][a-zA-Z0-9]{2,8}){0,3}$/D', $locale ) ? $locale : '';
}

/**
 * Social locale.
 *
 * @return string
 */
function social_locale(): string {
    $locale = str_replace( '-', '_', content_locale() );
    // OG locale has language_TERRITORY syntax. Do not infer a country.
    return preg_match( '/^([a-z]{2,3})_([A-Z]{2})(?:_.*)?$/D', $locale, $m ) ? $m[1] . '_' . $m[2] : '';
}

/**
 * Meta tag.
 *
 * @param string $attribute Attribute.
 * @param string $key       Key.
 * @param string $value     Value.
 */
function meta_tag( string $attribute, string $key, string $value ): void {
    if ( '' !== $value ) {
        printf( "<meta %s=\"%s\" content=\"%s\" />\n", 'property' === $attribute ? 'property' : 'name', esc_attr( $key ), esc_attr( $value ) );
    }
}

/**
 * Render head.
 */
function render_head(): void {
    static $rendered = false;
    if ( $rendered || !frontend_context() ) {
        return;
    }
    $rendered = true;
    $post = current_post();
    $data = current_metadata();
    $url = '';
    if ( $post && $data && is_singular() ) {
        $url = (string) wp_get_canonical_url( $post );
        // WordPress owns singular canonicals including <!--nextpage-->.
    } elseif ( is_home() ) {
        $url = posts_listing_url();
        if ( !$url ) {
            return;
        }
        if ( !$data && is_front_page() ) {
            $description = plain( get_bloginfo( 'description', 'raw' ) );
            $title = plain( wp_get_document_title() );
            $data = array(
                'title' => $title,
                'description' => $description,
                'social_title' => $title,
                'social_description' => $description,
                'image' => public_image( (int) settings()['social_image'] ),
            );
        }
    } elseif ( is_archive() && $data ) {
        $url = archive_url();
        if ( '' === $data['social_title'] ) {
            $data['social_title'] = plain( wp_get_document_title() );
        }
    } else {
        return;
    }
    // Themes/integrators that own listing canonicals may opt out explicitly.
    // Never inspect or buffer arbitrary frontend HTML to guess ownership.
    if ( !is_singular() && absolute_url( $url )
        && apply_filters( 'uibms_seo_listing_canonical_enabled', true, $url, get_queried_object() ) ) {
        printf( "<link rel=\"canonical\" href=\"%s\" />\n", esc_url( $url ) );
    }
    if ( !$data || paginated() ) {
        // Canonical is still emitted for page 2+; do not copy social
        // snippets and first-page article metadata across paginated URLs.
        return;
    }
    meta_tag( 'name', 'description', $data['description'] );
    meta_tag( 'property', 'og:title', $data['social_title'] );
    meta_tag( 'property', 'og:description', $data['social_description'] );
    meta_tag( 'property', 'og:site_name', plain( get_bloginfo( 'name', 'raw' ) ) );
    // Respect an explicitly configured article type on a public custom post
    // type, and do not claim article semantics for a posts listing.
    $article = $post && is_singular() && schema_is_article( $post );
    meta_tag( 'property', 'og:type', $article ? 'article' : 'website' );
    meta_tag( 'property', 'og:url', absolute_url( $url ) );
    meta_tag( 'property', 'og:locale', social_locale() );
    meta_tag( 'name', 'twitter:card', !empty( $data['image'] ) ? 'summary_large_image' : 'summary' );
    meta_tag( 'name', 'twitter:title', $data['social_title'] );
    meta_tag( 'name', 'twitter:description', $data['social_description'] );
    if ( !empty( $data['image'] ) ) {
        $image = $data['image'];
        meta_tag( 'property', 'og:image', $image['url'] );
        meta_tag( 'property', 'og:image:type', $image['mime'] ?? '' );
        if ( $image['width'] > 0 && $image['height'] > 0 ) {
            meta_tag( 'property', 'og:image:width', (string) $image['width'] );
            meta_tag( 'property', 'og:image:height', (string) $image['height'] );
        }
        meta_tag( 'property', 'og:image:alt', $image['alt'] );
        meta_tag( 'name', 'twitter:image', $image['url'] );
        meta_tag( 'name', 'twitter:image:alt', $image['alt'] );
    }
}

/**
 * Register preview route.
 */
function register_preview_route(): void {
    register_rest_route(
        'uibms-seo/v1',
        '/preview/(?P<id>\d+)',
        array(
            'methods' => 'POST',
            'permission_callback' => static function ( \WP_REST_Request $request ) {
                $id = (int) $request['id'];
                $post = get_post( $id );
                return $post && eligible_type( $post->post_type ) && current_user_can( 'edit_post', $id );
            },
            'callback' => __NAMESPACE__ . '\preview',
        )
    );
}

/**
 * Preview.
 *
 * @param \WP_REST_Request $request Request.
 */
function preview( \WP_REST_Request $request ) {
    $post = get_post( (int) $request['id'] );
    if ( !$post instanceof \WP_Post || !eligible_type( $post->post_type ) || !current_user_can( 'edit_post', $post->ID ) ) {
        return new \WP_Error( 'uibms_seo_preview_unavailable', __( 'Preview unavailable.', 'uibms-seo' ), array('status' => 403) );
    }
    $body = $request->get_json_params();
    $body = is_array( $body ) ? $body : array();
    $draft = array();
    foreach ( array('title', 'excerpt', 'content') as $key ) {
        if ( isset( $body[$key] ) && is_string( $body[$key] ) ) {
            $draft[$key] = $body[$key];
        }
    }
    if ( isset( $body['featured_media'] ) && is_scalar( $body['featured_media'] ) ) {
        $draft['featured_media'] = absint( $body['featured_media'] );
    }
    $meta = read_meta( $post->ID, base_fields() );
    $incoming = isset( $body['meta'] ) && is_array( $body['meta'] ) ? $body['meta'] : array();
    foreach ( base_fields() as $key => $kind ) {
        if ( array_key_exists( $key, $incoming ) ) {
            $meta[$key] = sanitize_value( $kind, $incoming[$key] );
        }
    }
    $text_only = isset( $body['text_only'] ) && true === $body['text_only'];
    $result = metadata_for_post( $post, $meta, $draft, true, !$text_only );
    $result['url'] = '' !== $result['canonical'] ? $result['canonical'] : (string) get_permalink( $post );
    $result['protected'] = '' !== $post->post_password || 'private' === $post->post_status || !get_option( 'blog_public' );
    $response = rest_ensure_response( $result );
    $response->header( 'Cache-Control', 'private, no-store' );
    return $response;
}
