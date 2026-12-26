<?php
/**
 * Crawlers module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Crawler registry.
 *
 * @return array
 */
function crawler_registry(): array {
    // Documented product tokens, not arbitrary HTTP user-agent strings.
    return array(
        'Googlebot' => array('traditional', __( 'Google Search, including its AI search features; Brave respects Googlebot restrictions.', 'uibms-seo' ), 'https://developers.google.com/search/docs/crawling-indexing/googlebot'),
        'bingbot' => array('traditional', __( 'Bing Search and shared Copilot search infrastructure.', 'uibms-seo' ), 'https://www.bing.com/webmasters/help/bing-webmaster-guidelines-30fba23a'),
        'DuckDuckBot' => array('traditional', __( 'DuckDuckGo search crawler.', 'uibms-seo' ), 'https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot'),
        'YandexBot' => array('traditional', __( 'Yandex main indexing crawler.', 'uibms-seo' ), 'https://www.yandex.com/support/webmaster/en/robot-workings/user-agent'),
        'OAI-SearchBot' => array('ai_search', __( 'ChatGPT Search, independent of GPTBot.', 'uibms-seo' ), 'https://developers.openai.com/api/docs/bots'),
        'PerplexityBot' => array('ai_search', __( 'Perplexity search; not foundation-model training.', 'uibms-seo' ), 'https://docs.perplexity.ai/docs/resources/perplexity-crawlers'),
        'Claude-SearchBot' => array('ai_search', __( 'Claude search indexing.', 'uibms-seo' ), 'https://privacy.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler'),
        'GPTBot' => array('training', __( 'OpenAI model training.', 'uibms-seo' ), 'https://developers.openai.com/api/docs/bots'),
        'ClaudeBot' => array('training', __( 'Anthropic model training.', 'uibms-seo' ), 'https://privacy.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler'),
        'Google-Extended' => array('training', __( 'Google AI training and non-Search grounding usage token; not a separate crawler and does not control Google Search AI features.', 'uibms-seo' ), 'https://developers.google.com/crawling/docs/google-extended'),
    );
}

/**
 * Crawler policy.
 *
 * @param mixed $value Value.
 * @return string
 */
function crawler_policy( $value ): string {
    return is_string( $value ) && in_array( $value, array('allow', 'block', 'inherit'), true ) ? $value : 'inherit';
}

/**
 * Crawler category defaults.
 *
 * @return array
 */
function crawler_category_defaults(): array {
    return array('traditional' => 'allow', 'ai_search' => 'allow', 'training' => 'inherit');
}

/**
 * Crawler effective policies.
 *
 * @param array $options Options.
 * @return array
 */
function crawler_effective_policies( array $options ): array {
    $categories = array_replace( crawler_category_defaults(), (array) ( $options['crawler_categories'] ?? array() ) );
    $overrides = (array) ( $options['crawler_overrides'] ?? array() );
    $result = array();
    foreach ( crawler_registry() as $agent => $entry ) {
        $override = crawler_policy( $overrides[$agent] ?? 'inherit' );
        $result[$agent] = 'inherit' === $override ? crawler_policy( $categories[$entry[0]] ) : $override;
    }
    return $result;
}

/**
 * Conservative REP parser. Blank lines and comments are not group boundaries.
 * Unknown extension directives remain untouched. Null means ambiguous input.
 *
 * @param string $text Robots.txt content to parse.
 * @return array|null
 */
function robots_groups( string $text ): ?array {
    static $previous_text = null, $previous_groups = null;
    if ( $previous_text === $text ) {
        return $previous_groups;
    }
    if ( strlen( $text ) > 500 * 1024 || strpos( $text, "\0" ) !== false || !preg_match( '//u', $text ) ) {
        return null;
    }
    $original = $text;
    $text = preg_replace( '/^\xEF\xBB\xBF/', '', $text ) ?? $text;
    $groups = array();
    $current = null;
    foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $raw ) {
        $line = trim( explode( '#', $raw, 2 )[0] );
        if ( '' === $line ) {
            continue;
        }
        if ( !preg_match( '/^([a-zA-Z][a-zA-Z0-9_-]*)\s*:\s*(.*)$/D', $line, $parts ) ) {
            return null;
        }
        $field = strtolower( $parts[1] );
        $value = trim( $parts[2] );
        if ( 'user-agent' === $field ) {
            if ( '*' !== $value && !preg_match( '~^[A-Za-z0-9_-]+(?:\*|/[A-Za-z0-9._-]+)?$~D', $value ) ) {
                return null;
            }
            if ( null === $current || $groups[$current]['has_rules'] ) {
                $groups[] = array('agents' => array(), 'disallow' => array(), 'has_rules' => false);
                $current = count( $groups ) - 1;
            }
            $groups[$current]['agents'][] = '*' === $value ? '*' : strtolower( preg_replace( '~[/*].*$~', '', $value ) );
        } elseif ( 'allow' === $field || 'disallow' === $field ) {
            if ( null === $current || ( '' !== $value && !str_starts_with( $value, '/' ) ) ) {
                return null;
            }
            $groups[$current]['has_rules'] = true;
            if ( 'disallow' === $field && '' !== $value ) {
                $groups[$current]['disallow'][] = $value;
            }
        }
    }
    $previous_text = $original;
    $previous_groups = $groups;
    return $groups;
}

/**
 * Agents overlap.
 *
 * @param string $existing  Existing.
 * @param string $requested Requested.
 * @return bool
 */
function agents_overlap( string $existing, string $requested ): bool {
    if ( '*' === $existing ) {
        return false;
    }
    $existing = strtolower( $existing );
    $requested = strtolower( $requested );
    return str_contains( $requested, $existing ) || str_contains( $existing, $requested );
}

/**
 * Robots plan.
 *
 * @param string $text     Text.
 * @param array  $policies Policies.
 * @return array
 */
function robots_plan( string $text, array $policies ): array {
    $blocked = array();
    foreach ( crawler_registry() as $agent => $entry ) {
        if ( 'block' === ( $policies[$agent] ?? '' ) ) {
            $blocked[] = $agent;
        }
    }
    $plan = array('append' => array(), 'skipped' => array(), 'reason' => '');
    if ( !$blocked ) {
        return $plan;
    }
    $groups = robots_groups( $text );
    if ( null === $groups || ( $groups && !end( $groups )['has_rules'] ) ) {
        $plan['reason'] = 'ambiguous';
        $plan['skipped'] = $blocked;
        return $plan;
    }
    foreach ( $blocked as $agent ) {
        foreach ( $groups as $group ) {
            foreach ( $group['agents'] as $existing ) {
                if ( agents_overlap( $existing, $agent ) ) {
                    // More specific Allow rules can defeat Disallow: /.
                    // Never rewrite or claim ownership of existing groups.
                    $plan['skipped'][] = $agent;
                    continue 3;
                }
            }
        }
        $plan['append'][] = $agent;
    }
    $size = strlen( $text ) + strlen( "\n\n# UIBMS SEO: explicit crawler restrictions\nDisallow: /\n" );
    foreach ( $plan['append'] as $agent ) {
        $size += strlen( 'User-agent: ' . $agent . "\n" );
    }
    if ( $size > 500 * 1024 ) {
        $plan['skipped'] = $blocked;
        $plan['append'] = array();
        $plan['reason'] = 'size_limit';
    }
    return $plan;
}

/**
 * Robots append blocks.
 *
 * @param string $text     Text.
 * @param array  $policies Policies.
 * @return string
 */
function robots_append_blocks( string $text, array $policies ): string {
    $plan = robots_plan( $text, $policies );
    if ( !$plan['append'] ) {
        return $text;
    }
    $addition = "\n\n# UIBMS SEO: explicit crawler restrictions\n";
    foreach ( $plan['append'] as $agent ) {
        $addition .= 'User-agent: ' . $agent . "\n";
    }
    $addition .= "Disallow: /\n";
    return strlen( $text . $addition ) <= 500 * 1024 ? $text . $addition : $text;
}

/**
 * Physical robots path.
 *
 * @return string
 */
function physical_robots_path(): string {
    $roots = array();
    if ( !empty( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ) {
        $roots[] = sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) );
    }
    if ( function_exists( 'get_home_path' ) ) {
        $roots[] = get_home_path();
    }
    if ( rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ) === '' ) {
        $roots[] = ABSPATH;
    }
    foreach ( array_unique( $roots ) as $root ) {
        $file = rtrim( $root, '/\\' ) . '/robots.txt';
        if ( is_file( $file ) ) {
            return $file;
        }
    }
    return '';
}

/**
 * Crawler robots output.
 *
 * @param string $text      Text.
 * @param mixed  $is_public Is public.
 * @return string
 */
function crawler_robots_output( string $text, $is_public ): string {
    if ( !$is_public || !get_option( 'blog_public' ) || !output_enabled() || physical_robots_path()
        || !apply_filters( 'uibms_seo_robots_managed', true ) ) {
        return $text;
    }
    return robots_append_blocks( $text, crawler_effective_policies( settings() ) );
}

/**
 * Native robots source.
 *
 * @param bool $include_plugin Include plugin.
 * @return string|null
 */
function native_robots_source( bool $include_plugin = true ): ?string {
    // Local inspection only: never fetch a website on a frontend request.
    $physical = physical_robots_path();
    if ( '' !== $physical ) {
        if ( !is_readable( $physical ) || filesize( $physical ) > 500 * 1024 ) {
            return null;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded read of local robots.txt file.
        $text = file_get_contents( $physical, false, null, 0, 500 * 1024 + 1 );
        return is_string( $text ) ? $text : null;
    }
    if ( !apply_filters( 'uibms_seo_robots_managed', true ) ) {
        return null;
    }
    // A subdirectory site may be governed by another root site's robots.txt.
    if ( rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ) !== '' ) {
        return null;
    }
    $base = "User-agent: *\nDisallow: " . wp_parse_url( admin_url(), PHP_URL_PATH )
        . "\nAllow: " . wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH ) . "\n";
    if ( $include_plugin ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invoking WordPress core robots_txt filter.
        $text = apply_filters( 'robots_txt', $base, (bool) get_option( 'blog_public' ) );
    } else {
        // Settings preview: inspect the native/third-party source without
        // mistaking our appended groups for independently owned rules.
        remove_filter( 'robots_txt', __NAMESPACE__ . '\lazy_robots_output', PHP_INT_MAX );
        try {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invoking WordPress core robots_txt filter.
            $text = apply_filters( 'robots_txt', $base, (bool) get_option( 'blog_public' ) );
        } finally {
            add_filter( 'robots_txt', __NAMESPACE__ . '\lazy_robots_output', PHP_INT_MAX, 2 );
        }
    }
    return is_string( $text ) ? $text : null;
}

/**
 * Robots path matches.
 *
 * @param string $rule Rule.
 * @param string $path Path.
 * @return bool
 */
function robots_path_matches( string $rule, string $path ): bool {
    $end = str_ends_with( $rule, '$' );
    $rule = $end ? substr( $rule, 0, -1 ) : $rule;
    $pattern = '~^' . str_replace( '\*', '.*', preg_quote( $rule, '~' ) ) . ( $end ? '$' : '' ) . '~sD';
    $matched = preg_match( $pattern, $path );
    return 0 !== $matched;
}

/**
 * Robots disallows url.
 *
 * @param string $text   Text.
 * @param string $url    Url.
 * @param array  $agents Agents.
 * @return bool
 */
function robots_disallows_url( string $text, string $url, array $agents ): bool {
    $groups = robots_groups( $text );
    if ( null === $groups ) {
        return true;
    }
    $parts = wp_parse_url( $url );
    if ( !is_array( $parts ) ) {
        return true;
    }
    $path = !empty( $parts['path'] ) ? $parts['path'] : '/';
    if ( isset( $parts['query'] ) ) {
        $path .= '?' . $parts['query'];
    }
    foreach ( $groups as $group ) {
        $relevant = in_array( '*', $group['agents'], true );
        foreach ( $group['agents'] as $existing ) {
            foreach ( $agents as $agent ) {
                if ( agents_overlap( $existing, $agent ) ) {
                    $relevant = true;
                }
            }
        }
        if ( !$relevant ) {
            continue;
        }
        foreach ( $group['disallow'] as $rule ) {
            // Optional discovery deliberately over-excludes ambiguous paths.
            if ( robots_path_matches( $rule, $path ) || robots_path_matches( rawurldecode( $rule ), rawurldecode( $path ) ) ) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Register crawler hooks.
 */
function register_crawler_hooks(): void {
    add_filter( 'robots_txt', __NAMESPACE__ . '\lazy_robots_output', PHP_INT_MAX, 2 );
}
