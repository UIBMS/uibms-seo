<?php
namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

function discovery_active(): bool {
    return (bool) get_option( 'blog_public' ) && output_enabled();
}

// Restrict discovery to the public site origin and the key-file directory.
// Never forward arbitrary query strings (tracking, preview or access tokens).
function discovery_url( $value ): string {
    $url = absolute_url( $value );
    if ( $url === '' || strlen( $url ) > 2048 ) {
        return '';
    }
    $parts = wp_parse_url( $url );
    $home = wp_parse_url( home_url( '/' ) );
    if ( !is_array( $parts ) || !is_array( $home ) || empty( $home['host'] )
        || strtolower( $parts['scheme'] ?? '' ) !== strtolower( $home['scheme'] ?? '' )
        || strtolower( $parts['host'] ?? '' ) !== strtolower( $home['host'] )
        || ( $parts['port'] ?? null ) !== ( $home['port'] ?? null ) ) {
        return '';
    }
    $prefix = trailingslashit( $home['path'] ?? '/' );
    $path = ( $parts['path'] ?? '/' ) ?: '/';
    if ( !str_starts_with( $path, $prefix ) || preg_match( '~(?:^|/)\.\.?(?:/|$)|%2f|%5c|%2e~i', $path ) ) {
        return '';
    }
    if ( isset( $parts['query'] ) && !preg_match( '/^(?:(?:p|page_id)=\d+|post_type=[a-z0-9_-]+|name=[a-zA-Z0-9_%.-]+)(?:&(?:(?:p|page_id)=\d+|post_type=[a-z0-9_-]+|name=[a-zA-Z0-9_%.-]+))*$/D', $parts['query'] ) ) {
        return '';
    }
    return $url;
}

function discovery_post_url( $post ): string {
    if ( !discovery_active() || !public_post( $post ) || in_array( $post->post_type, (array) settings()['sitemap_excluded_types'], true ) ) {
        return '';
    }
    $url = discovery_url( (string) get_permalink( $post ) );
    if ( !discovery_membership( $post, $url )
        || !apply_filters( 'uibms_seo_discovery_eligible', true, $post, $url ) ) {
        return '';
    }
    return $url;
}

function discovery_request_matches( string $filename ): bool {
    $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) )
        : '';
    if ( !in_array( $method, ['GET', 'HEAD'], true ) || !is_404()
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only discovery endpoint check; verifies no query args are present.
        || !empty( $_SERVER['QUERY_STRING'] ) || !empty( $_GET ) ) {
        return false;
    }
    $expected = wp_parse_url( home_url( '/' . $filename ), PHP_URL_PATH );
    $actual = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
    return is_string( $expected ) && $expected === $actual;
}

function serve_discovery_text( string $text, bool $key_file = false ): void {
    status_header( 200 );
    nocache_headers();
    header( 'Content-Type: text/plain; charset=UTF-8', true );
    header( 'X-Content-Type-Options: nosniff', true );
    if ( $key_file ) {
        header( 'X-Robots-Tag: noindex', true );
    }
    $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) )
        : '';
    if ( $method !== 'HEAD' ) {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text HTTP response (text/plain).
        echo $text;
    }
    exit;
}

function markdown_label( string $value ): string {
    $value = plain( $value );
    $value = preg_replace( '/[\x00-\x1f\x7f]/u', '', $value ) ?? '';
    return str_replace( ['\\', '[', ']', '*', '_', '<', '>', '#', chr( 96 ), '|', '!', '~'],
        ['\\\\', '\[', '\]', '\*', '\_', '\<', '\>', '\#', '\\' . chr( 96 ), '\|', '\!', '\~'], $value );
}

function llms_text(): ?string {
    if ( !discovery_active() || empty( settings()['llms_enabled'] ) ) {
        return null;
    }
    $robots = native_robots_source();
    if ( $robots === null || robots_groups( $robots ) === null ) {
        return null;
    }
    $agents = ['OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot', 'Googlebot', 'bingbot'];
    // A shared public list must not circumvent any of these search policies.
    if ( robots_disallows_url( $robots, home_url( '/llms.txt' ), $agents ) ) {
        return null;
    }
    $name = markdown_label( get_bloginfo( 'name', 'raw' ) );
    if ( $name === '' ) {
        $name = markdown_label( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
    }
    $output = '# ' . $name . "\n";
    $types = array_diff( array_keys( public_types() ), (array) settings()['sitemap_excluded_types'] );
    if ( !$types ) {
        return $output;
    }
    $query = new \WP_Query( sitemap_exclude_meta( [
        'post_type' => array_values( $types ),
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => 100,
        'orderby' => ['modified' => 'DESC', 'ID' => 'DESC'],
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
        'suppress_filters' => false,
    ], ['_uibms_seo_index' => 'noindex', '_uibms_seo_sitemap_exclude' => '1'] ) );
    $links = [];
    foreach ( $query->posts as $post ) {
        $url = discovery_post_url( $post );
        if ( !$url || robots_disallows_url( $robots, $url, $agents ) ) {
            continue;
        }
        $label = markdown_label( $post->post_title );
        if ( $label === '' ) {
            continue;
        }
        // Angle-bracket destinations handle parentheses safely. Omit
        // descriptions and full content to minimize unnecessary disclosure.
        $links[$url] = '- [' . $label . '](<' . str_replace( ['<', '>'], ['%3C', '%3E'], $url ) . '>)';
    }
    if ( $links ) {
        $output .= "\n## Public content\n\n" . implode( "\n", $links ) . "\n";
    }
    return $output;
}

function discovery_endpoint(): void {
    if ( !is_404() || !in_array( $_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true )
        || ( !indexnow_active() && empty( settings()['llms_enabled'] ) ) || !discovery_active() ) {
        return;
    }
    $key = indexnow_key();
    if ( indexnow_active() && $key && discovery_request_matches( $key . '.txt' ) ) {
        serve_discovery_text( $key, true );
    }
    if ( !empty( settings()['llms_enabled'] ) && discovery_request_matches( 'llms.txt' ) ) {
        $text = llms_text();
        if ( $text !== null ) {
            serve_discovery_text( $text );
        }
    }
}

function register_discovery_hooks(): void {
    add_action( 'template_redirect', __NAMESPACE__ . '\discovery_endpoint', 1 );
}
