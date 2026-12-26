<?php
namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

// Only registered, implemented types can be selected. A new type requires
// a mapping, a contextual validator and a release fixture.
function schema_registry( bool $labels = true ): array {
    static $raw = null;
    if ( $raw === null ) {
        $pages = 'General pages';
        $editorial = 'Editorial';
        $business = 'Business & people';
        $commerce = 'Commerce';
        $technology = 'Technology & publications';
        $registry = [];
        foreach ( ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage'] as $type ) {
            $registry[$type] = ['group' => $pages, 'kind' => 'page', 'fields' => []];
        }
        foreach ( ['Article', 'BlogPosting', 'NewsArticle', 'TechArticle', 'ScholarlyArticle', 'Report'] as $type ) {
            $registry[$type] = ['group' => $editorial, 'kind' => 'article', 'fields' => []];
        }
        foreach ( [
            'Organization' => [$business, ['name', 'url']],
            'Person' => [$business, ['name', 'url', 'job_title']],
            'LocalBusiness' => [$business, ['name', 'url', 'telephone', 'address']],
            'Corporation' => [$business, ['name', 'url']],
            'Restaurant' => [$business, ['name', 'url', 'telephone', 'address']],
            'Hotel' => [$business, ['name', 'url', 'telephone', 'address']],
            'Store' => [$business, ['name', 'url', 'telephone', 'address']],
            'Event' => ['Events', ['name', 'start_date', 'end_date', 'venue', 'address']],
            'MusicEvent' => ['Events', ['name', 'start_date', 'end_date', 'venue', 'address']],
            'Service' => [$commerce, ['name', 'service_type', 'area_served']],
            'Product' => [$commerce, ['name', 'brand', 'sku']],
            'SoftwareApplication' => [$technology, ['name', 'operating_system', 'application_category']],
            'WebApplication' => [$technology, ['name', 'operating_system', 'application_category']],
            'MobileApplication' => [$technology, ['name', 'operating_system', 'application_category']],
            'Book' => [$technology, ['name', 'creator', 'isbn']],
        ] as $type => [$group, $fields] ) {
            $registry[$type] = ['group' => $group, 'kind' => 'entity', 'fields' => $fields];
        }
        $raw = $registry;
    }
    if ( !$labels ) {
        return $raw;
    }
    $registry = $raw;
    $groups = [
        'General pages' => __( 'General pages', 'uibms-seo' ),
        'Editorial' => __( 'Editorial', 'uibms-seo' ),
        'Business & people' => __( 'Business & people', 'uibms-seo' ),
        'Commerce' => __( 'Commerce', 'uibms-seo' ),
        'Technology & publications' => __( 'Technology & publications', 'uibms-seo' ),
        'Events' => __( 'Events', 'uibms-seo' ),
    ];
    foreach ( $registry as &$entry ) {
        $entry['group'] = $groups[$entry['group']] ?? $entry['group'];
    }
    unset( $entry );
    return $registry;
}

function schema_properties( bool $labels = true ): array {
    static $raw = [
        'name' => ['label' => 'Entity name', 'kind' => 'text', 'property' => 'name'],
        'url' => ['label' => 'Entity website', 'kind' => 'url', 'property' => 'url'],
        'job_title' => ['label' => 'Job title', 'kind' => 'text', 'property' => 'jobTitle'],
        'telephone' => ['label' => 'Public telephone', 'kind' => 'text', 'property' => 'telephone'],
        'address' => ['label' => 'Public address', 'kind' => 'text', 'property' => 'address'],
        'service_type' => ['label' => 'Service type', 'kind' => 'text', 'property' => 'serviceType'],
        'area_served' => ['label' => 'Service area', 'kind' => 'text', 'property' => 'areaServed'],
        'brand' => ['label' => 'Brand', 'kind' => 'text', 'property' => 'brand'],
        'sku' => ['label' => 'SKU', 'kind' => 'text', 'property' => 'sku'],
        'operating_system' => ['label' => 'Operating system', 'kind' => 'text', 'property' => 'operatingSystem'],
        'application_category' => ['label' => 'Application category', 'kind' => 'text', 'property' => 'applicationCategory'],
        'creator' => ['label' => 'Author (person) name', 'kind' => 'text', 'property' => 'author'],
        'start_date' => ['label' => 'Start date (YYYY-MM-DD or ISO 8601 with timezone)', 'kind' => 'schema_date', 'property' => 'startDate'],
        'end_date' => ['label' => 'End date (YYYY-MM-DD or ISO 8601 with timezone)', 'kind' => 'schema_date', 'property' => 'endDate'],
        'venue' => ['label' => 'Public venue name', 'kind' => 'text', 'property' => 'location'],
        'isbn' => ['label' => 'ISBN', 'kind' => 'text', 'property' => 'isbn'],
    ];
    if ( !$labels ) {
        return $raw;
    }
    $properties = $raw;
    $translated = [
        'name' => __( 'Entity name', 'uibms-seo' ),
        'url' => __( 'Entity website', 'uibms-seo' ),
        'job_title' => __( 'Job title', 'uibms-seo' ),
        'telephone' => __( 'Public telephone', 'uibms-seo' ),
        'address' => __( 'Public address', 'uibms-seo' ),
        'service_type' => __( 'Service type', 'uibms-seo' ),
        'area_served' => __( 'Service area', 'uibms-seo' ),
        'brand' => __( 'Brand', 'uibms-seo' ),
        'sku' => __( 'SKU', 'uibms-seo' ),
        'operating_system' => __( 'Operating system', 'uibms-seo' ),
        'application_category' => __( 'Application category', 'uibms-seo' ),
        'creator' => __( 'Author (person) name', 'uibms-seo' ),
        'start_date' => __( 'Start date (YYYY-MM-DD or ISO 8601 with timezone)', 'uibms-seo' ),
        'end_date' => __( 'End date (YYYY-MM-DD or ISO 8601 with timezone)', 'uibms-seo' ),
        'venue' => __( 'Public venue name', 'uibms-seo' ),
        'isbn' => __( 'ISBN', 'uibms-seo' ),
    ];
    foreach ( $properties as $key => &$property ) {
        $property['label'] = $translated[$key] ?? $property['label'];
    }
    unset( $property );
    return $properties;
}

function schema_fields(): array {
    $fields = ['_uibms_seo_schema_type' => 'schema_type'];
    foreach ( schema_properties( false ) as $key => $property ) {
        $fields['_uibms_seo_schema_' . $key] = $property['kind'];
    }
    return $fields;
}

function schema_type_value( $value ): string {
    return is_string( $value ) && ( $value === 'none' || isset( schema_registry( false )[$value] ) ) ? $value : '';
}

function schema_type_for_post( \WP_Post $post, array $meta ): string {
    $value = schema_type_value( $meta['_uibms_seo_schema_type'] ?? '' );
    if ( $value !== '' ) {
        return $value;
    }
    $defaults = (array) settings()['schema_defaults'];
    $configured = schema_type_value( $defaults[$post->post_type] ?? '' );
    return $configured !== '' ? $configured : ( $post->post_type === 'post' ? 'BlogPosting' : 'WebPage' );
}

function schema_is_article( \WP_Post $post ): bool {
    $type = schema_type_for_post( $post, ['_uibms_seo_schema_type' => get_post_meta( $post->ID, '_uibms_seo_schema_type', true )] );
    return ( schema_registry( false )[$type]['kind'] ?? '' ) === 'article';
}

function schema_ui_config(): array {
    return ['types' => schema_registry(), 'properties' => schema_properties(), 'defaults' => (array) settings()['schema_defaults']];
}

function schema_site_nodes( bool $business_details = false ): array {
    $base = home_url( '/' );
    if ( !absolute_url( $base ) ) {
        return [];
    }
    $site = ['@type' => 'WebSite', '@id' => $base . '#website', 'url' => $base];
    $name = plain( get_bloginfo( 'name', 'raw' ) );
    if ( $name !== '' ) {
        $site['name'] = $name;
    }
    $options = settings();
    $type = $options['identity_type'];
    $nodes = [];
    // Do not guess whether a website represents a person or organization.
    if ( in_array( $type, ['LocalBusiness', 'ServiceAreaBusiness'], true ) ) {
        require_once __DIR__ . '/business.php';
        $nodes = business_identity_nodes( $type, $options, $base, $name, $business_details );
        if ( $nodes ) {
            $site['publisher'] = ['@id' => $nodes[0]['@id']];
        }
    } elseif ( in_array( $type, ['Person', 'Organization'], true ) ) {
        $identity_name = plain( $options['identity_name'] ) ?: $name;
        if ( $identity_name !== '' ) {
            $identity = ['@type' => $type, '@id' => $base . '#identity', 'name' => $identity_name, 'url' => $base];
            $image = public_image( (int) $options['identity_image'] );
            if ( !$image && $type === 'Organization' ) {
                $image = public_image( (int) get_theme_mod( 'custom_logo', 0 ) );
            }
            if ( $image ) {
                $identity[$type === 'Organization' ? 'logo' : 'image'] = $image['url'];
            }
            $site['publisher'] = ['@id' => $identity['@id']];
            $nodes[] = $identity;
        }
    }
    array_unshift( $nodes, $site );
    return $nodes;
}

function schema_context_url(): string {
    $post = current_post();
    if ( $post && is_singular() ) {
        return absolute_url( (string) wp_get_canonical_url( $post ) );
    }
    return is_home() ? posts_listing_url() : archive_url();
}

function schema_entity_node( string $type, string $url, \WP_Post $post, array $meta, array $data ): ?array {
    $entry = schema_registry( false )[$type] ?? null;
    if ( !$entry || $entry['kind'] !== 'entity' ) {
        return null;
    }
    // WooCommerce owns its product entities. More specialized providers can opt out.
    if ( ( $type === 'Product' && $post->post_type === 'product' && class_exists( '\WooCommerce' ) )
        || !apply_filters( 'uibms_seo_schema_entity_enabled', true, $type, $post ) ) {
        return null;
    }
    $name = plain( $meta['_uibms_seo_schema_name'] ?? '' );
    if ( $name === '' ) {
        $name = plain( $post->post_title );
    }
    if ( $name === '' ) {
        return null;
    }
    $node = ['@type' => $type, '@id' => $url . '#entity', 'name' => $name];
    if ( $data['description'] !== '' ) {
        $node['description'] = $data['description'];
    }
    foreach ( $entry['fields'] as $field ) {
        if ( $field === 'name' ) {
            continue;
        }
        $definition = schema_properties( false )[$field];
        $value = sanitize_value( $definition['kind'], $meta['_uibms_seo_schema_' . $field] ?? '' );
        if ( $value === '' ) {
            continue;
        }
        // Avoid fabricating structured entities: a brand and author can be
        // represented by their supplied names, with no invented identifier.
        if ( $field === 'brand' ) {
            $value = ['@type' => 'Brand', 'name' => $value];
        } elseif ( $field === 'creator' ) {
            $value = ['@type' => 'Person', 'name' => $value];
        } elseif ( $field === 'isbn' ) {
            if ( !valid_isbn( $value ) ) {
                continue;
            }
        }
        $node[$definition['property']] = $value;
    }
    // Do not emit an incomplete local business or event claim.
    if ( in_array( $type, ['LocalBusiness', 'Restaurant', 'Hotel', 'Store'], true ) && empty( $node['address'] ) ) {
        return null;
    }
    if ( in_array( $type, ['Event', 'MusicEvent'], true ) ) {
        if ( empty( $node['startDate'] ) || empty( $node['location'] ) || empty( $node['address'] ) ) {
            return null;
        }
        if ( !empty( $node['endDate'] ) && strtotime( $node['endDate'] ) < strtotime( $node['startDate'] ) ) {
            return null;
        }
        $node['location'] = ['@type' => 'Place', 'name' => $node['location'], 'address' => $node['address']];
        unset( $node['address'] );
    }
    return $node;
}

function schema_date( string $value ): string {
    $value = trim( $value );
    if ( !preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d))?$/D', $value, $parts )
        || !checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
        return '';
    }
    return strtotime( $value ) !== false ? $value : '';
}

function valid_isbn( string $value ): bool {
    $isbn = strtoupper( preg_replace( '/[\s-]+/', '', $value ) );
    if ( preg_match( '/^\d{13}$/', $isbn ) ) {
        $sum = 0;
        for ( $i = 0; $i < 13; $i++ ) {
            $sum += (int) $isbn[$i] * ( $i % 2 === 0 ? 1 : 3 );
        }
        return $sum % 10 === 0;
    }
    if ( preg_match( '/^\d{9}[\dX]$/', $isbn ) ) {
        $sum = 0;
        for ( $i = 0; $i < 10; $i++ ) {
            $sum += ( $isbn[$i] === 'X' ? 10 : (int) $isbn[$i] ) * ( 10 - $i );
        }
        return $sum % 11 === 0;
    }
    return false;
}

function schema_primary_image_node( string $url, array $image ): array {
    $node = ['@type' => 'ImageObject', '@id' => $url . '#primaryimage', 'url' => $image['url'], 'contentUrl' => $image['url']];
    if ( $image['width'] > 0 && $image['height'] > 0 ) {
        $node['width'] = $image['width'];
        $node['height'] = $image['height'];
    }
    if ( !empty( $image['mime'] ) ) {
        $node['encodingFormat'] = $image['mime'];
    }
    return $node;
}

function schema_article_node( string $type, string $url, \WP_Post $post, array $data ): ?array {
    $headline = plain( $post->post_title );
    if ( $headline === '' ) {
        return null;
    }
    $node = ['@type' => $type, '@id' => $url . '#article', 'headline' => $headline,
        'mainEntityOfPage' => ['@id' => $url . '#webpage']];
    if ( $data['description'] !== '' ) {
        $node['description'] = $data['description'];
    }
    foreach ( ['datePublished' => $post->post_date_gmt, 'dateModified' => $post->post_modified_gmt] as $property => $value ) {
        if ( $value && $value !== '0000-00-00 00:00:00' ) {
            $timestamp = strtotime( $value . ' UTC' );
            if ( $timestamp !== false ) {
                $node[$property] = gmdate( DATE_W3C, $timestamp );
            }
        }
    }
    $author = get_userdata( (int) $post->post_author );
    if ( $author && plain( $author->display_name ) !== '' ) {
        // Link the actual public author archive, never account email or
        // private user meta. Integrations can declare an archive restricted
        // or redirected through the existing indexing ownership hooks.
        $node['author'] = ['@type' => 'Person', 'name' => plain( $author->display_name )];
        $author_url = absolute_url( get_author_posts_url( $author->ID ) );
        if ( $author_url && indexable_object( $author, $author_url )
            && !apply_filters( 'uibms_seo_known_redirect', false, $author_url, $author ) ) {
            $node['author']['url'] = $author_url;
        }
    }
    $language = str_replace( '_', '-', content_locale() );
    if ( $language !== '' ) {
        $node['inLanguage'] = $language;
    }
    $image = $data['article_image'] ?? null;
    if ( $image ) {
        $node['image'] = $image['url'];
    }
    return $node;
}

function schema_breadcrumb_node( string $url, $context ): ?array {
    // WordPress core does not render breadcrumbs. Integrators may provide the
    // actual visible breadcrumb trail, never an invented hierarchy.
    $trail = apply_filters( 'uibms_seo_visible_breadcrumbs', [], $context );
    if ( !is_array( $trail ) || count( $trail ) < 2 ) {
        return null;
    }
    $items = [];
    foreach ( array_values( $trail ) as $position => $crumb ) {
        if ( !is_array( $crumb ) ) {
            return null;
        }
        $name = plain( $crumb['name'] ?? '' );
        $item = absolute_url( $crumb['url'] ?? '' );
        if ( !$name || !$item ) {
            return null;
        }
        $items[] = ['@type' => 'ListItem', 'position' => $position + 1, 'name' => $name, 'item' => $item];
    }
    return ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items];
}

function schema_graph(): array {
    if ( !output_enabled() || empty( settings()['schema_enabled'] ) || !frontend_context() || paginated()
        || response_noindex() || !current_indexable() || !apply_filters( 'uibms_seo_schema_enabled', true ) ) {
        return [];
    }
    $post = current_post();
    // Never use a protected singular/posts page as an archive fallback.
    if ( !$post && ( is_singular() || ( is_home() && !is_front_page() ) ) ) {
        return [];
    }
    $url = schema_context_url();
    if ( !$url || apply_filters( 'uibms_seo_known_redirect', false, $url, $post ?: get_queried_object() ) ) {
        return [];
    }
    $data = current_metadata();
    if ( !empty( $data['noindex'] ) ) {
        return [];
    }
    // Non-self canonicals describe another page. Avoid claiming its identity.
    $actual = is_home() ? posts_listing_url( false ) : ( $post ? absolute_url( (string) get_permalink( $post ) ) : archive_url( false ) );
    if ( $actual && $url !== $actual ) {
        return [];
    }
    $meta = $post ? read_meta( $post->ID, ['_uibms_seo_schema_type' => 'schema_type'] ) : [];
    $selected = $post ? schema_type_for_post( $post, $meta ) : ( is_archive() || is_home() ? 'CollectionPage' : 'WebPage' );
    $registry = schema_registry( false );
    $entry = $registry[$selected] ?? $registry['WebPage'];
    // Avoid a competing automatic LocalBusiness on an explicitly selected
    // per-content entity page; its existing author-entered schema stays intact.
    $business_details = $entry['kind'] === 'page' && ( is_front_page()
        || ( $post && is_singular() && in_array( $selected, ['AboutPage', 'ContactPage'], true ) ) );
    $nodes = schema_site_nodes( $business_details );
    if ( !$nodes || $selected === 'none' ) {
        return $nodes;
    }
    $page = ['@type' => $entry['kind'] === 'page' ? $selected : 'WebPage',
        '@id' => $url . '#webpage', 'url' => $url,
        'isPartOf' => ['@id' => home_url( '/' ) . '#website']];
    $name = $post ? plain( $post->post_title ) : plain( wp_get_document_title() );
    if ( $name !== '' ) {
        $page['name'] = $name;
    }
    if ( !empty( $data['description'] ) ) {
        $page['description'] = $data['description'];
    }
    if ( $business_details && in_array( settings()['identity_type'], ['LocalBusiness', 'ServiceAreaBusiness'], true )
        && isset( $nodes[0]['publisher'] ) ) {
        $page['about'] = $nodes[0]['publisher'];
    }
    $language = str_replace( '_', '-', content_locale() );
    if ( $language !== '' ) {
        $page['inLanguage'] = $language;
    }
    // A real page image is distinct from a generic social/publisher logo.
    // Resolve only on singular content; never use the posts-page thumbnail
    // as the representative image of an archive.
    if ( $post && is_singular() ) {
        $image = resolved_primary_image( $post, $data ?? [] );
        $data['article_image'] = $image;
        $data['article_image_resolved'] = true;
        if ( $image ) {
            $primary = schema_primary_image_node( $url, $image );
            $page['primaryImageOfPage'] = ['@id' => $primary['@id']];
            $nodes[] = $primary;
        }
    }
    if ( $post && $entry['kind'] !== 'page' ) {
        if ( $entry['kind'] === 'entity' ) {
            $map = [];
            $properties = schema_properties( false );
            foreach ( $entry['fields'] as $field ) {
                $map['_uibms_seo_schema_' . $field] = $properties[$field]['kind'];
            }
            $meta += read_meta( $post->ID, $map );
        }
        $entity = $entry['kind'] === 'article'
            ? schema_article_node( $selected, $url, $post, $data )
            : schema_entity_node( $selected, $url, $post, $meta, $data );
        if ( $entity ) {
            if ( $entry['kind'] === 'article' && isset( $nodes[0]['publisher'] ) ) {
                $entity['publisher'] = $nodes[0]['publisher'];
            }
            $page['mainEntity'] = ['@id' => $entity['@id']];
            $nodes[] = $entity;
        }
    }
    // Load media-specific code only for eligible native video content.
    // No parsing of ordinary posts, no remote probes, no player execution.
    if ( $post && is_singular() && stripos( $post->post_content, '<!-- wp:video' ) !== false
        && stripos( $post->post_content, '<video' ) !== false ) {
        require_once __DIR__ . '/media.php';
        $video = native_video_node( $post, $url );
        if ( $video ) {
            $page['video'] = ['@id' => $video['@id']];
            $nodes[] = $video;
        }
    }
    $breadcrumb = schema_breadcrumb_node( $url, $post ?: get_queried_object() );
    if ( $breadcrumb ) {
        $page['breadcrumb'] = ['@id' => $breadcrumb['@id']];
        $nodes[] = $breadcrumb;
    }
    $nodes[] = $page;
    return $nodes;
}

function render_schema(): void {
    $nodes = schema_graph();
    if ( !$nodes ) {
        return;
    }
    $json = wp_json_encode( ['@context' => 'https://schema.org', '@graph' => $nodes],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    if ( is_string( $json ) ) {
        // JSON_HEX_TAG prevents a literal closing script tag in user-supplied values.
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with wp_json_encode() and JSON_HEX_TAG.
        echo "\n<script type=\"application/ld+json\">" . $json . "</script>\n";
    }
}

function render_verification(): void {
    // Verification is deliberately global, but never emitted on private sites.
    if ( !output_enabled() || !get_option( 'blog_public' ) || !frontend_context() || !is_front_page() ) {
        return;
    }
    foreach ( verification_providers() as $key => $name ) {
        $value = sanitize_verification( settings()['verification'][$key] ?? '' );
        meta_tag( 'name', $name, $value );
    }
}

function verification_providers(): array {
    return ['google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification', 'baidu' => 'baidu-site-verification'];
}

function sanitize_verification( $value ): string {
    return is_string( $value ) && preg_match( '/^[A-Za-z0-9._=-]{1,256}$/D', trim( $value ) ) ? trim( $value ) : '';
}
