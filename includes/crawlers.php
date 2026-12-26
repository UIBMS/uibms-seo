<?php
namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

function crawler_registry(): array {
    // Documented product tokens, not arbitrary HTTP user-agent strings.
    return [
        'Googlebot' => ['traditional', __( 'Google Search, including its AI search features; Brave respects Googlebot restrictions.', 'uibms-seo' ), 'https://developers.google.com/search/docs/crawling-indexing/googlebot'],
        'bingbot' => ['traditional', __( 'Bing Search and shared Copilot search infrastructure.', 'uibms-seo' ), 'https://www.bing.com/webmasters/help/bing-webmaster-guidelines-30fba23a'],
        'DuckDuckBot' => ['traditional', __( 'DuckDuckGo search crawler.', 'uibms-seo' ), 'https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot'],
        'YandexBot' => ['traditional', __( 'Yandex main indexing crawler.', 'uibms-seo' ), 'https://www.yandex.com/support/webmaster/en/robot-workings/user-agent'],
        'OAI-SearchBot' => ['ai_search', __( 'ChatGPT Search, independent of GPTBot.', 'uibms-seo' ), 'https://developers.openai.com/api/docs/bots'],
        'PerplexityBot' => ['ai_search', __( 'Perplexity search; not foundation-model training.', 'uibms-seo' ), 'https://docs.perplexity.ai/docs/resources/perplexity-crawlers'],
        'Claude-SearchBot' => ['ai_search', __( 'Claude search indexing.', 'uibms-seo' ), 'https://privacy.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler'],
        'GPTBot' => ['training', __( 'OpenAI model training.', 'uibms-seo' ), 'https://developers.openai.com/api/docs/bots'],
        'ClaudeBot' => ['training', __( 'Anthropic model training.', 'uibms-seo' ), 'https://privacy.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler'],
        'Google-Extended' => ['training', __( 'Google AI training and non-Search grounding usage token; not a separate crawler and does not control Google Search AI features.', 'uibms-seo' ), 'https://developers.google.com/crawling/docs/google-extended'],
    ];
}

function crawler_policy( $value ): string {
    return is_string( $value ) && in_array( $value, ['allow', 'block', 'inherit'], true ) ? $value : 'inherit';
}

function crawler_category_defaults(): array {
    return ['traditional' => 'allow', 'ai_search' => 'allow', 'training' => 'inherit'];
}

function crawler_effective_policies( array $options ): array {
    $categories = array_replace( crawler_category_defaults(), (array) ( $options['crawler_categories'] ?? [] ) );
    $overrides = (array) ( $options['crawler_overrides'] ?? [] );
    $result = [];
    foreach ( crawler_registry() as $agent => $entry ) {
        $override = crawler_policy( $overrides[$agent] ?? 'inherit' );
        $result[$agent] = $override === 'inherit' ? crawler_policy( $categories[$entry[0]] ) : $override;
    }
    return $result;
}

/**
 * Conservative REP parser. Blank lines and comments are not group boundaries.
 * Unknown extension directives remain untouched. Null means ambiguous input.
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
    $groups = [];
    $current = null;
    foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $raw ) {
        $line = trim( explode( '#', $raw, 2 )[0] );
        if ( $line === '' ) {
            continue;
        }
        if ( !preg_match( '/^([a-zA-Z][a-zA-Z0-9_-]*)\s*:\s*(.*)$/D', $line, $parts ) ) {
            return null;
        }
        $field = strtolower( $parts[1] );
        $value = trim( $parts[2] );
        if ( $field === 'user-agent' ) {
            if ( $value !== '*' && !preg_match( '~^[A-Za-z0-9_-]+(?:\*|/[A-Za-z0-9._-]+)?$~D', $value ) ) {
                return null;
            }
            if ( $current === null || $groups[$current]['has_rules'] ) {
                $groups[] = ['agents' => [], 'disallow' => [], 'has_rules' => false];
                $current = count( $groups ) - 1;
            }
            $groups[$current]['agents'][] = $value === '*' ? '*' : strtolower( preg_replace( '~[/*].*$~', '', $value ) );
        } elseif ( $field === 'allow' || $field === 'disallow' ) {
            if ( $current === null || ( $value !== '' && !str_starts_with( $value, '/' ) ) ) {
                return null;
            }
            $groups[$current]['has_rules'] = true;
            if ( $field === 'disallow' && $value !== '' ) {
                $groups[$current]['disallow'][] = $value;
            }
        }
    }
    $previous_text = $original;
    $previous_groups = $groups;
    return $groups;
}

function agents_overlap( string $existing, string $requested ): bool {
    if ( $existing === '*' ) {
        return false;
    }
    $existing = strtolower( $existing );
    $requested = strtolower( $requested );
    return str_contains( $requested, $existing ) || str_contains( $existing, $requested );
}

function robots_plan( string $text, array $policies ): array {
    $blocked = [];
    foreach ( crawler_registry() as $agent => $entry ) {
        if ( ( $policies[$agent] ?? '' ) === 'block' ) {
            $blocked[] = $agent;
        }
    }
    $plan = ['append' => [], 'skipped' => [], 'reason' => ''];
    if ( !$blocked ) {
        return $plan;
    }
    $groups = robots_groups( $text );
    if ( $groups === null || ( $groups && !end( $groups )['has_rules'] ) ) {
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
        $plan['append'] = [];
        $plan['reason'] = 'size_limit';
    }
    return $plan;
}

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

function physical_robots_path(): string {
    $roots = [];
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

function crawler_robots_output( string $text, $is_public ): string {
    if ( !$is_public || !get_option( 'blog_public' ) || !output_enabled() || physical_robots_path()
        || !apply_filters( 'uibms_seo_robots_managed', true ) ) {
        return $text;
    }
    return robots_append_blocks( $text, crawler_effective_policies( settings() ) );
}

function native_robots_source( bool $include_plugin = true ): ?string {
    // Local inspection only: never fetch a website on a frontend request.
    $physical = physical_robots_path();
    if ( $physical !== '' ) {
        if ( !is_readable( $physical ) || filesize( $physical ) > 500 * 1024 ) {
            return null;
        }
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

function robots_path_matches( string $rule, string $path ): bool {
    $end = str_ends_with( $rule, '$' );
    $rule = $end ? substr( $rule, 0, -1 ) : $rule;
    $pattern = '~^' . str_replace( '\*', '.*', preg_quote( $rule, '~' ) ) . ( $end ? '$' : '' ) . '~sD';
    $matched = preg_match( $pattern, $path );
    return $matched !== 0;
}

function robots_disallows_url( string $text, string $url, array $agents ): bool {
    $groups = robots_groups( $text );
    if ( $groups === null ) {
        return true;
    }
    $parts = wp_parse_url( $url );
    if ( !is_array( $parts ) ) {
        return true;
    }
    $path = ( $parts['path'] ?? '/' ) ?: '/';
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

function register_crawler_hooks(): void {
    add_filter( 'robots_txt', __NAMESPACE__ . '\lazy_robots_output', PHP_INT_MAX, 2 );
}
