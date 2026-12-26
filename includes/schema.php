<?php
/**
 * Schema module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Only registered, implemented types can be selected. A new type requires a mapping, a contextual validator and a release fixture.
 *
 * @param bool $labels Labels.
 * @return array
 */
function schema_registry( bool $labels = true ): array {
    static $raw = null;
    if ( null === $raw ) {
        $pages = 'General pages';
        $editorial = 'Editorial';
        $business = 'Business & people';
        $commerce = 'Commerce';
        $technology = 'Technology & publications';
        $registry = array();
        foreach ( array('WebPage', 'AboutPage', 'ContactPage', 'CollectionPage') as $type ) {
            $registry[$type] = array('group' => $pages, 'kind' => 'page', 'fields' => array());
        }
        foreach ( array('Article', 'BlogPosting', 'NewsArticle', 'TechArticle', 'ScholarlyArticle', 'Report') as $type ) {
            $registry[$type] = array('group' => $editorial, 'kind' => 'article', 'fields' => array());
        }
        foreach ( array(
            'Organization' => array($business, array('name', 'url')),
            'Person' => array($business, array('name', 'url', 'job_title')),
            'LocalBusiness' => array($business, array('name', 'url', 'telephone', 'address')),
            'Corporation' => array($business, array('name', 'url')),
            'Restaurant' => array($business, array('name', 'url', 'telephone', 'address')),
            'Hotel' => array($business, array('name', 'url', 'telephone', 'address')),
            'Store' => array($business, array('name', 'url', 'telephone', 'address')),
            'Event' => array('Events', array('name', 'start_date', 'end_date', 'venue', 'address')),
            'MusicEvent' => array('Events', array('name', 'start_date', 'end_date', 'venue', 'address')),
            'Service' => array($commerce, array('name', 'service_type', 'area_served')),
            'Product' => array($commerce, array('name', 'brand', 'sku')),
            'SoftwareApplication' => array($technology, array('name', 'operating_system', 'application_category')),
            'WebApplication' => array($technology, array('name', 'operating_system', 'application_category')),
            'MobileApplication' => array($technology, array('name', 'operating_system', 'application_category')),
            'Book' => array($technology, array('name', 'creator', 'isbn')),
        ) as $type => list($group, $fields) ) {
            $registry[$type] = array('group' => $group, 'kind' => 'entity', 'fields' => $fields);
        }
        $raw = $registry;
    }
    if ( !$labels ) {
        return $raw;
    }
    $registry = $raw;
    $groups = array(
        'General pages' => __( 'General pages', 'uibms-seo' ),
        'Editorial' => __( 'Editorial', 'uibms-seo' ),
        'Business & people' => __( 'Business & people', 'uibms-seo' ),
        'Commerce' => __( 'Commerce', 'uibms-seo' ),
        'Technology & publications' => __( 'Technology & publications', 'uibms-seo' ),
        'Events' => __( 'Events', 'uibms-seo' ),
    );
    foreach ( $registry as &$entry ) {
        $entry['group'] = $groups[$entry['group']] ?? $entry['group'];
    }
    unset( $entry );
    return $registry;
}

/**
 * Schema properties.
 *
 * @param bool $labels Labels.
 * @return array
 */
function schema_properties( bool $labels = true ): array {
    static $raw = array(
        'name' => array('label' => 'Entity name', 'kind' => 'text', 'property' => 'name'),
        'url' => array('label' => 'Entity website', 'kind' => 'url', 'property' => 'url'),
        'job_title' => array('label' => 'Job title', 'kind' => 'text', 'property' => 'jobTitle'),
        'telephone' => array('label' => 'Public telephone', 'kind' => 'text', 'property' => 'telephone'),
        'address' => array('label' => 'Public address', 'kind' => 'text', 'property' => 'address'),
        'service_type' => array('label' => 'Service type', 'kind' => 'text', 'property' => 'serviceType'),
        'area_served' => array('label' => 'Service area', 'kind' => 'text', 'property' => 'areaServed'),
        'brand' => array('label' => 'Brand', 'kind' => 'text', 'property' => 'brand'),
        'sku' => array('label' => 'SKU', 'kind' => 'text', 'property' => 'sku'),
        'operating_system' => array('label' => 'Operating system', 'kind' => 'text', 'property' => 'operatingSystem'),
        'application_category' => array('label' => 'Application category', 'kind' => 'text', 'property' => 'applicationCategory'),
        'creator' => array('label' => 'Author (person) name', 'kind' => 'text', 'property' => 'author'),
        'start_date' => array('label' => 'Start date (YYYY-MM-DD or ISO 8601 with timezone)', 'kind' => 'schema_date', 'property' => 'startDate'),
        'end_date' => array('label' => 'End date (YYYY-MM-DD or ISO 8601 with timezone)', 'kind' => 'schema_date', 'property' => 'endDate'),
        'venue' => array('label' => 'Public venue name', 'kind' => 'text', 'property' => 'location'),
        'isbn' => array('label' => 'ISBN', 'kind' => 'text', 'property' => 'isbn'),
    );
    if ( !$labels ) {
        return $raw;
    }
    $properties = $raw;
    $translated = array(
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
    );
    foreach ( $properties as $key => &$property ) {
        $property['label'] = $translated[$key] ?? $property['label'];
    }
    unset( $property );
    return $properties;
}

/**
 * Schema fields.
 *
 * @return array
 */
function schema_fields(): array {
    $fields = array('_uibms_seo_schema_type' => 'schema_type');
    foreach ( schema_properties( false ) as $key => $property ) {
        $fields['_uibms_seo_schema_' . $key] = $property['kind'];
    }
    return $fields;
}

/**
 * Schema type value.
 *
 * @param mixed $value Value.
 * @return string
 */
function schema_type_value( $value ): string {
    return is_string( $value ) && ( 'none' === $value || isset( schema_registry( false )[$value] ) ) ? $value : '';
}

/**
 * Schema type for post.
 *
 * @param \WP_Post $post Post.
 * @param array    $meta Meta.
 * @return string
 */
function schema_type_for_post( \WP_Post $post, array $meta ): string {
    $value = schema_type_value( $meta['_uibms_seo_schema_type'] ?? '' );
    if ( '' !== $value ) {
        return $value;
    }
    $defaults = (array) settings()['schema_defaults'];
    $configured = schema_type_value( $defaults[$post->post_type] ?? '' );
    return '' !== $configured ? $configured : ( 'post' === $post->post_type ? 'BlogPosting' : 'WebPage' );
}

/**
 * Schema is article.
 *
 * @param \WP_Post $post Post.
 * @return bool
 */
function schema_is_article( \WP_Post $post ): bool {
    $type = schema_type_for_post( $post, array('_uibms_seo_schema_type' => get_post_meta( $post->ID, '_uibms_seo_schema_type', true )) );
    return ( schema_registry( false )[$type]['kind'] ?? '' ) === 'article';
}

/**
 * Schema ui config.
 *
 * @return array
 */
function schema_ui_config(): array {
    return array('types' => schema_registry(), 'properties' => schema_properties(), 'defaults' => (array) settings()['schema_defaults']);
}

/**
 * Schema site nodes.
 *
 * @param bool $business_details Business details.
 * @return array
 */
function schema_site_nodes( bool $business_details = false ): array {
    $base = home_url( '/' );
    if ( !absolute_url( $base ) ) {
        return array();
    }
    $site = array('@type' => 'WebSite', '@id' => $base . '#website', 'url' => $base);
    $name = plain( get_bloginfo( 'name', 'raw' ) );
    if ( '' !== $name ) {
        $site['name'] = $name;
    }
    $options = settings();
    $type = $options['identity_type'];
    $nodes = array();
    // Do not guess whether a website represents a person or organization.
    if ( in_array( $type, array('LocalBusiness', 'ServiceAreaBusiness'), true ) ) {
        require_once __DIR__ . '/business.php';
        $nodes = business_identity_nodes( $type, $options, $base, $name, $business_details );
        if ( $nodes ) {
            $site['publisher'] = array('@id' => $nodes[0]['@id']);
        }
    } elseif ( in_array( $type, array('Person', 'Organization'), true ) ) {
        $identity_name = plain( $options['identity_name'] );
        if ( '' === $identity_name ) {
            $identity_name = $name;
        }
        if ( '' !== $identity_name ) {
            $identity = array('@type' => $type, '@id' => $base . '#identity', 'name' => $identity_name, 'url' => $base);
            $image = public_image( (int) $options['identity_image'] );
            if ( !$image && 'Organization' === $type ) {
                $image = public_image( (int) get_theme_mod( 'custom_logo', 0 ) );
            }
            if ( $image ) {
                $identity['Organization' === $type ? 'logo' : 'image'] = $image['url'];
            }
            $site['publisher'] = array('@id' => $identity['@id']);
            $nodes[] = $identity;
        }
    }
    array_unshift( $nodes, $site );
    return $nodes;
}

/**
 * Schema context url.
 *
 * @return string
 */
function schema_context_url(): string {
    $post = current_post();
    if ( $post && is_singular() ) {
        return absolute_url( (string) wp_get_canonical_url( $post ) );
    }
    return is_home() ? posts_listing_url() : archive_url();
}

/**
 * Schema entity node.
 *
 * @param string   $type Type.
 * @param string   $url  Url.
 * @param \WP_Post $post Post.
 * @param array    $meta Meta.
 * @param array    $data Data.
 * @return array|null
 */
function schema_entity_node( string $type, string $url, \WP_Post $post, array $meta, array $data ): ?array {
    $entry = schema_registry( false )[$type] ?? null;
    if ( !$entry || 'entity' !== $entry['kind'] ) {
        return null;
    }
    // WooCommerce owns its product entities. More specialized providers can opt out.
    if ( ( 'Product' === $type && 'product' === $post->post_type && class_exists( '\WooCommerce' ) )
        || !apply_filters( 'uibms_seo_schema_entity_enabled', true, $type, $post ) ) {
        return null;
    }
    $name = plain( $meta['_uibms_seo_schema_name'] ?? '' );
    if ( '' === $name ) {
        $name = plain( $post->post_title );
    }
    if ( '' === $name ) {
        return null;
    }
    $node = array('@type' => $type, '@id' => $url . '#entity', 'name' => $name);
    if ( '' !== $data['description'] ) {
        $node['description'] = $data['description'];
    }
    foreach ( $entry['fields'] as $field ) {
        if ( 'name' === $field ) {
            continue;
        }
        $definition = schema_properties( false )[$field];
        $value = sanitize_value( $definition['kind'], $meta['_uibms_seo_schema_' . $field] ?? '' );
        if ( '' === $value ) {
            continue;
        }
        // Avoid fabricating structured entities: a brand and author can be
        // represented by their supplied names, with no invented identifier.
        if ( 'brand' === $field ) {
            $value = array('@type' => 'Brand', 'name' => $value);
        } elseif ( 'creator' === $field ) {
            $value = array('@type' => 'Person', 'name' => $value);
        } elseif ( 'isbn' === $field ) {
            if ( !valid_isbn( $value ) ) {
                continue;
            }
        }
        $node[$definition['property']] = $value;
    }
    // Do not emit an incomplete local business or event claim.
    if ( in_array( $type, array('LocalBusiness', 'Restaurant', 'Hotel', 'Store'), true ) && empty( $node['address'] ) ) {
        return null;
    }
    if ( in_array( $type, array('Event', 'MusicEvent'), true ) ) {
        if ( empty( $node['startDate'] ) || empty( $node['location'] ) || empty( $node['address'] ) ) {
            return null;
        }
        if ( !empty( $node['endDate'] ) && strtotime( $node['endDate'] ) < strtotime( $node['startDate'] ) ) {
            return null;
        }
        $node['location'] = array('@type' => 'Place', 'name' => $node['location'], 'address' => $node['address']);
        unset( $node['address'] );
    }
    return $node;
}

/**
 * Schema date.
 *
 * @param string $value Value.
 * @return string
 */
function schema_date( string $value ): string {
    $value = trim( $value );
    if ( !preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d))?$/D', $value, $parts )
        || !checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
        return '';
    }
    return strtotime( $value ) !== false ? $value : '';
}

/**
 * Valid isbn.
 *
 * @param string $value Value.
 * @return bool
 */
function valid_isbn( string $value ): bool {
    $isbn = strtoupper( preg_replace( '/[\s-]+/', '', $value ) );
    if ( preg_match( '/^\d{13}$/', $isbn ) ) {
        $sum = 0;
        for ( $i = 0; $i < 13; $i++ ) {
            $sum += (int) $isbn[$i] * ( 0 === $i % 2 ? 1 : 3 );
        }
        return 0 === $sum % 10;
    }
    if ( preg_match( '/^\d{9}[\dX]$/', $isbn ) ) {
        $sum = 0;
        for ( $i = 0; $i < 10; $i++ ) {
            $sum += ( 'X' === $isbn[$i] ? 10 : (int) $isbn[$i] ) * ( 10 - $i );
        }
        return 0 === $sum % 11;
    }
    return false;
}

/**
 * Schema primary image node.
 *
 * @param string $url   Url.
 * @param array  $image Image.
 * @return array
 */
function schema_primary_image_node( string $url, array $image ): array {
    $node = array('@type' => 'ImageObject', '@id' => $url . '#primaryimage', 'url' => $image['url'], 'contentUrl' => $image['url']);
    if ( $image['width'] > 0 && $image['height'] > 0 ) {
        $node['width'] = $image['width'];
        $node['height'] = $image['height'];
    }
    if ( !empty( $image['mime'] ) ) {
        $node['encodingFormat'] = $image['mime'];
    }
    return $node;
}

/**
 * Schema article node.
 *
 * @param string   $type Type.
 * @param string   $url  Url.
 * @param \WP_Post $post Post.
 * @param array    $data Data.
 * @return array|null
 */
function schema_article_node( string $type, string $url, \WP_Post $post, array $data ): ?array {
    $headline = plain( $post->post_title );
    if ( '' === $headline ) {
        return null;
    }
    $node = array(
        '@type' => $type,
        '@id' => $url . '#article',
        'headline' => $headline,
        'mainEntityOfPage' => array('@id' => $url . '#webpage'),
    );
    if ( '' !== $data['description'] ) {
        $node['description'] = $data['description'];
    }
    foreach ( array('datePublished' => $post->post_date_gmt, 'dateModified' => $post->post_modified_gmt) as $property => $value ) {
        if ( $value && '0000-00-00 00:00:00' !== $value ) {
            $timestamp = strtotime( $value . ' UTC' );
            if ( false !== $timestamp ) {
                $node[$property] = gmdate( DATE_W3C, $timestamp );
            }
        }
    }
    $author = get_userdata( (int) $post->post_author );
    if ( $author && plain( $author->display_name ) !== '' ) {
        // Link the actual public author archive, never account email or
        // private user meta. Integrations can declare an archive restricted
        // or redirected through the existing indexing ownership hooks.
        $node['author'] = array('@type' => 'Person', 'name' => plain( $author->display_name ));
        $author_url = absolute_url( get_author_posts_url( $author->ID ) );
        if ( $author_url && indexable_object( $author, $author_url )
            && !apply_filters( 'uibms_seo_known_redirect', false, $author_url, $author ) ) {
            $node['author']['url'] = $author_url;
        }
    }
    $language = str_replace( '_', '-', content_locale() );
    if ( '' !== $language ) {
        $node['inLanguage'] = $language;
    }
    $image = $data['article_image'] ?? null;
    if ( $image ) {
        $node['image'] = $image['url'];
    }
    return $node;
}

/**
 * Schema breadcrumb node.
 *
 * @param string $url     Url.
 * @param mixed  $context Context.
 * @return array|null
 */
function schema_breadcrumb_node( string $url, $context ): ?array {
    // WordPress core does not render breadcrumbs. Integrators may provide the
    // actual visible breadcrumb trail, never an invented hierarchy.
    $trail = apply_filters( 'uibms_seo_visible_breadcrumbs', array(), $context );
    if ( !is_array( $trail ) || count( $trail ) < 2 ) {
        return null;
    }
    $items = array();
    foreach ( array_values( $trail ) as $position => $crumb ) {
        if ( !is_array( $crumb ) ) {
            return null;
        }
        $name = plain( $crumb['name'] ?? '' );
        $item = absolute_url( $crumb['url'] ?? '' );
        if ( !$name || !$item ) {
            return null;
        }
        $items[] = array('@type' => 'ListItem', 'position' => $position + 1, 'name' => $name, 'item' => $item);
    }
    return array('@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items);
}

/**
 * Schema graph.
 *
 * @return array
 */
function schema_graph(): array {
    if ( !output_enabled() || empty( settings()['schema_enabled'] ) || !frontend_context() || paginated()
        || response_noindex() || !current_indexable() || !apply_filters( 'uibms_seo_schema_enabled', true ) ) {
        return array();
    }
    $post = current_post();
    // Never use a protected singular/posts page as an archive fallback.
    if ( !$post && ( is_singular() || ( is_home() && !is_front_page() ) ) ) {
        return array();
    }
    $url = schema_context_url();
    if ( !$url || apply_filters( 'uibms_seo_known_redirect', false, $url, $post ? $post : get_queried_object() ) ) {
        return array();
    }
    $data = current_metadata();
    if ( !empty( $data['noindex'] ) ) {
        return array();
    }
    // Non-self canonicals describe another page. Avoid claiming its identity.
    $actual = is_home() ? posts_listing_url( false ) : ( $post ? absolute_url( (string) get_permalink( $post ) ) : archive_url( false ) );
    if ( $actual && $url !== $actual ) {
        return array();
    }
    $meta = $post ? read_meta( $post->ID, array('_uibms_seo_schema_type' => 'schema_type') ) : array();
    $selected = $post ? schema_type_for_post( $post, $meta ) : ( is_archive() || is_home() ? 'CollectionPage' : 'WebPage' );
    $registry = schema_registry( false );
    $entry = $registry[$selected] ?? $registry['WebPage'];
    // Avoid a competing automatic LocalBusiness on an explicitly selected
    // per-content entity page; its existing author-entered schema stays intact.
    $business_details = 'page' === $entry['kind'] && ( is_front_page()
        || ( $post && is_singular() && in_array( $selected, array('AboutPage', 'ContactPage'), true ) ) );
    $nodes = schema_site_nodes( $business_details );
    if ( !$nodes || 'none' === $selected ) {
        return $nodes;
    }
    $page = array(
        '@type' => 'page' === $entry['kind'] ? $selected : 'WebPage',
        '@id' => $url . '#webpage',
        'url' => $url,
        'isPartOf' => array('@id' => home_url( '/' ) . '#website'),
    );
    $name = $post ? plain( $post->post_title ) : plain( wp_get_document_title() );
    if ( '' !== $name ) {
        $page['name'] = $name;
    }
    if ( !empty( $data['description'] ) ) {
        $page['description'] = $data['description'];
    }
    if ( $business_details && in_array( settings()['identity_type'], array('LocalBusiness', 'ServiceAreaBusiness'), true )
        && isset( $nodes[0]['publisher'] ) ) {
        $page['about'] = $nodes[0]['publisher'];
    }
    $language = str_replace( '_', '-', content_locale() );
    if ( '' !== $language ) {
        $page['inLanguage'] = $language;
    }
    // A real page image is distinct from a generic social/publisher logo.
    // Resolve only on singular content; never use the posts-page thumbnail
    // as the representative image of an archive.
    if ( $post && is_singular() ) {
        $image = resolved_primary_image( $post, $data ?? array() );
        $data['article_image'] = $image;
        $data['article_image_resolved'] = true;
        if ( $image ) {
            $primary = schema_primary_image_node( $url, $image );
            $page['primaryImageOfPage'] = array('@id' => $primary['@id']);
            $nodes[] = $primary;
        }
    }
    if ( $post && 'page' !== $entry['kind'] ) {
        if ( 'entity' === $entry['kind'] ) {
            $map = array();
            $properties = schema_properties( false );
            foreach ( $entry['fields'] as $field ) {
                $map['_uibms_seo_schema_' . $field] = $properties[$field]['kind'];
            }
            $meta += read_meta( $post->ID, $map );
        }
        $entity = 'article' === $entry['kind']
            ? schema_article_node( $selected, $url, $post, $data )
            : schema_entity_node( $selected, $url, $post, $meta, $data );
        if ( $entity ) {
            if ( 'article' === $entry['kind'] && isset( $nodes[0]['publisher'] ) ) {
                $entity['publisher'] = $nodes[0]['publisher'];
            }
            $page['mainEntity'] = array('@id' => $entity['@id']);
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
            $page['video'] = array('@id' => $video['@id']);
            $nodes[] = $video;
        }
    }
    $breadcrumb = schema_breadcrumb_node( $url, $post ? $post : get_queried_object() );
    if ( $breadcrumb ) {
        $page['breadcrumb'] = array('@id' => $breadcrumb['@id']);
        $nodes[] = $breadcrumb;
    }
    $nodes[] = $page;
    return $nodes;
}

/**
 * Render schema.
 */
function render_schema(): void {
    $nodes = schema_graph();
    if ( !$nodes ) {
        return;
    }
    $json = wp_json_encode(
        array(
            '@context' => 'https://schema.org',
            '@graph' => $nodes,
        ),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    if ( is_string( $json ) ) {
        // JSON_HEX_TAG prevents a literal closing script tag in user-supplied values.
        wp_print_inline_script_tag(
            $json,
            array(
                'type' => 'application/ld+json',
            )
        );
    }
}

/**
 * Render verification.
 */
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

/**
 * Verification providers.
 *
 * @return array
 */
function verification_providers(): array {
    return array('google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification', 'baidu' => 'baidu-site-verification');
}

/**
 * Sanitize verification.
 *
 * @param mixed $value Value.
 * @return string
 */
function sanitize_verification( $value ): string {
    return is_string( $value ) && preg_match( '/^[A-Za-z0-9._=-]{1,256}$/D', trim( $value ) ) ? trim( $value ) : '';
}
