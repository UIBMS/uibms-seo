<?php
/**
 * Archives module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Term fields.
 *
 * @return array
 */
function term_fields(): array {
    return array(
        '_uibms_seo_title' => 'text',
        '_uibms_seo_description' => 'textarea',
        '_uibms_seo_canonical' => 'url',
        '_uibms_seo_index' => 'index',
        '_uibms_seo_follow' => 'follow',
        '_uibms_seo_sitemap_exclude' => 'exclude',
    );
}

/**
 * Current term.
 *
 * @return \WP_Term|null
 */
function current_term(): ?\WP_Term {
    if ( !frontend_context() || !( is_category() || is_tag() || is_tax() ) ) {
        return null;
    }
    $term = get_queried_object();
    return $term instanceof \WP_Term && eligible_taxonomy( $term->taxonomy ) ? $term : null;
}

/**
 * Term metadata.
 *
 * @param \WP_Term $term Term.
 * @return array
 */
function term_metadata( \WP_Term $term ): array {
    $meta = array();
    foreach ( term_fields() as $key => $kind ) {
        $meta[$key] = sanitize_value( $kind, get_term_meta( $term->term_id, $key, true ) );
    }
    $name = plain( $term->name );
    $description = plain( $term->description );
    $tokens = array('{title}' => $name, '{site}' => plain( get_bloginfo( 'name', 'raw' ) ), '{tagline}' => plain( get_bloginfo( 'description', 'raw' ) ), '{excerpt}' => $description);
    $options = settings();
    $title = template( (string) $options['title_template'], $tokens );
    if ( defaults()['title_template'] === $options['title_template'] ) {
        $title = $name . ( $tokens['{site}'] && $tokens['{site}'] !== $name ? ' – ' . $tokens['{site}'] : '' );
    }
    $custom_title = plain( $meta['_uibms_seo_title'] );
    $title = '' !== $custom_title ? $custom_title : ( '' !== $title ? $title : $name );
    $custom_description = plain( $meta['_uibms_seo_description'] );
    $description = '' !== $custom_description ? $custom_description : template( (string) $options['description_template'], $tokens );
    return array(
        'title' => $title,
        'description' => $description,
        'canonical' => $meta['_uibms_seo_canonical'],
        'noindex' => 'noindex' === $meta['_uibms_seo_index'],
        'nofollow' => 'nofollow' === $meta['_uibms_seo_follow'],
        'social_title' => $title,
        'social_description' => $description,
        'image' => public_image( (int) $options['social_image'] ),
    );
}

/**
 * Build pagination only from a trusted native permalink. Do not copy the request URI, tracking parameters, preview tokens or arbitrary query args.
 *
 * @param string $base Base.
 * @param int    $page Page.
 * @return string
 */
function listing_page_url( string $base, int $page ): string {
    $base = absolute_url( $base );
    if ( !$base || $page <= 1 ) {
        return $base;
    }
    global $wp_rewrite;
    $parts = explode( '?', $base, 2 );
    $query = $parts[1] ?? '';
    $args = array();
    if ( '' !== $query ) {
        parse_str( $query, $args );
    }
    // Query-style native archive links retain their identifying parameters.
    // Language-only query links may still use the site's pretty pagination.
    if ( !$wp_rewrite->using_permalinks() || array_diff( array_keys( $args ), array('lang') ) ) {
        return absolute_url( add_query_arg( 'paged', $page, $base ) );
    }
    $path = untrailingslashit( $parts[0] );
    if ( $wp_rewrite->using_index_permalinks()
        && !preg_match( '~(?:^|/)' . preg_quote( $wp_rewrite->index, '~' ) . '(?:/|$)~', (string) wp_parse_url( $path, PHP_URL_PATH ) ) ) {
        $path .= '/' . $wp_rewrite->index;
    }
    $url = user_trailingslashit( $path . '/' . $wp_rewrite->pagination_base . '/' . $page, 'paged' );
    return absolute_url( $url . ( '' !== $query ? '?' . $query : '' ) );
}

/**
 * Current home url.
 *
 * @return string
 */
function current_home_url(): string {
    // Translation plugins own URL selection and hreflang relationships.
    if ( function_exists( 'pll_home_url' ) ) {
        $translated = absolute_url( (string) \pll_home_url() );
        if ( $translated ) {
            return $translated;
        }
    }
    return absolute_url( home_url( '/' ) );
}

/**
 * Posts listing url.
 *
 * @param bool $override Override.
 * @return string
 */
function posts_listing_url( bool $override = true ): string {
    if ( !frontend_context() || !is_home() ) {
        return '';
    }
    $page = max( 1, (int) get_query_var( 'paged' ) );
    if ( is_front_page() ) {
        $url = current_home_url();
    } else {
        $post = current_post();
        if ( !$post ) {
            return '';
        }
        $url = (string) get_permalink( $post );
        if ( $override && 1 === $page ) {
            $custom = absolute_url( get_post_meta( $post->ID, '_uibms_seo_canonical', true ) );
            if ( $custom ) {
                return $custom;
            }
        }
    }
    return listing_page_url( $url, $page );
}

/**
 * Archive url.
 *
 * @param bool $override Override.
 * @return string
 */
function archive_url( bool $override = true ): string {
    if ( !frontend_context() || !is_archive() ) {
        return '';
    }
    $page = max( 1, (int) get_query_var( 'paged' ) );
    $term = current_term();
    if ( $term ) {
        $url = get_term_link( $term );
        if ( is_wp_error( $url ) ) {
            return '';
        }
        if ( $override && 1 === $page ) {
            $custom = absolute_url( get_term_meta( $term->term_id, '_uibms_seo_canonical', true ) );
            if ( $custom ) {
                return $custom;
            }
        }
    } elseif ( is_author() ) {
        $author = get_queried_object();
        $url = $author instanceof \WP_User ? get_author_posts_url( $author->ID ) : '';
    } elseif ( is_post_type_archive() ) {
        $type = get_queried_object();
        $url = $type instanceof \WP_Post_Type && eligible_type( $type->name ) ? get_post_type_archive_link( $type->name ) : '';
    } elseif ( is_day() ) {
        $url = get_day_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ), (int) get_query_var( 'day' ) );
    } elseif ( is_month() ) {
        $url = get_month_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ) );
    } elseif ( is_year() ) {
        $url = get_year_link( (int) get_query_var( 'year' ) );
    } else {
        return '';
    }
    return listing_page_url( is_string( $url ) ? $url : '', $page );
}

/**
 * Archive metadata.
 *
 * @return array|null
 */
function archive_metadata(): ?array {
    if ( !archive_url() ) {
        return null;
    }
    $term = current_term();
    if ( $term ) {
        return term_metadata( $term );
    }
    $description = '';
    $object = get_queried_object();
    // Only the native public biography/registered archive description, never
    // account email, login, private user data or invented archive text.
    if ( is_author() && $object instanceof \WP_User ) {
        $description = plain( get_the_author_meta( 'description', $object->ID ) );
    } elseif ( is_post_type_archive() && $object instanceof \WP_Post_Type ) {
        $description = plain( $object->description );
    }
    return array(
        'title' => '',
        'description' => $description,
        'canonical' => '',
        'noindex' => false,
        'nofollow' => false,
        'social_title' => '',
        'social_description' => $description,
        'image' => public_image( (int) settings()['social_image'] ),
    );
}

/**
 * Register term editor.
 */
function register_term_editor(): void {
    foreach ( public_taxonomies() as $taxonomy => $object ) {
        foreach ( term_fields() as $key => $kind ) {
            register_term_meta(
                $taxonomy,
                $key,
                array(
                    'type' => 'string',
                    'single' => true,
                    'show_in_rest' => false,
                    'default' => '',
                    'sanitize_callback' => static fn( $value ) => sanitize_value( $kind, $value ),
                )
            );
        }
        if ( is_admin() ) {
            add_action( $taxonomy . '_edit_form_fields', __NAMESPACE__ . '\term_editor', 10, 2 );
            add_action( 'edited_' . $taxonomy, __NAMESPACE__ . '\save_term_editor', 10, 1 );
        }
    }
}

/**
 * Term editor.
 *
 * @param \WP_Term $term     Term.
 * @param string   $taxonomy Taxonomy.
 */
function term_editor( \WP_Term $term, string $taxonomy ): void {
    $object = get_taxonomy( $taxonomy );
    if ( !$object || !current_user_can( 'edit_term', $term->term_id ) ) {
        return;
    }
    ?>
    <tr class="form-field"><th scope="row"><?php esc_html_e( 'SEO', 'uibms-seo' ); ?></th><td>
        <?php wp_nonce_field( 'uibms_seo_term_' . $term->term_id, 'uibms_seo_term_nonce' ); ?>
        <?php foreach ( array('_uibms_seo_title' => __( 'SEO title', 'uibms-seo' ), '_uibms_seo_description' => __( 'Meta description', 'uibms-seo' ), '_uibms_seo_canonical' => __( 'Canonical URL', 'uibms-seo' )) as $key => $label ) : ?>
            <p><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
            <?php $value = (string) get_term_meta( $term->term_id, $key, true ); ?>
            <?php if ( '_uibms_seo_description' === $key ) : ?>
                <textarea id="<?php echo esc_attr( $key ); ?>" name="uibms_term_meta[<?php echo esc_attr( $key ); ?>]" rows="3" placeholder="<?php esc_attr_e( 'Automatic', 'uibms-seo' ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
            <?php else : ?>
                <input type="text" id="<?php echo esc_attr( $key ); ?>" name="uibms_term_meta[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php esc_attr_e( 'Automatic', 'uibms-seo' ); ?>">
            <?php endif; ?></p>
        <?php endforeach; ?>
        <details><summary><?php esc_html_e( 'Advanced', 'uibms-seo' ); ?></summary>
            <?php foreach ( array('_uibms_seo_index' => array('noindex', __( 'Do not index', 'uibms-seo' )), '_uibms_seo_follow' => array('nofollow', __( 'Do not follow links', 'uibms-seo' )), '_uibms_seo_sitemap_exclude' => array('1', __( 'Exclude from sitemap', 'uibms-seo' ))) as $key => list($value, $label) ) : ?>
                <p><input type="hidden" name="uibms_term_meta[<?php echo esc_attr( $key ); ?>]" value="">
                <label><input type="checkbox" name="uibms_term_meta[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php checked( get_term_meta( $term->term_id, $key, true ), $value ); ?>> <?php echo esc_html( $label ); ?></label></p>
            <?php endforeach; ?>
        </details>
        <p class="description"><?php esc_html_e( 'Empty values inherit automatically. Sitemap exclusion does not mean noindex.', 'uibms-seo' ); ?></p>
    </td></tr>
    <?php
}

/**
 * Save term editor.
 *
 * @param int $id Id.
 */
function save_term_editor( int $id ): void {
    $term = get_term( $id );
    if ( !$term instanceof \WP_Term || !eligible_taxonomy( $term->taxonomy ) || !current_user_can( 'edit_term', $id )
        || !isset( $_POST['uibms_seo_term_nonce'], $_POST['uibms_term_meta'] )
        || !is_string( $_POST['uibms_seo_term_nonce'] ) || !is_array( $_POST['uibms_term_meta'] )
        || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uibms_seo_term_nonce'] ) ), 'uibms_seo_term_' . $id ) ) {
        return;
    }
    foreach ( term_fields() as $key => $kind ) {
        if ( !isset( $_POST['uibms_term_meta'][ $key ] ) || !is_string( $_POST['uibms_term_meta'][ $key ] ) ) {
            continue;
        }
        $raw_value = sanitize_textarea_field( wp_unslash( $_POST['uibms_term_meta'][ $key ] ) );
        $value     = sanitize_value( $kind, $raw_value );
        if ( '' === $value ) {
            delete_term_meta( $id, $key );
        } else {
            update_term_meta( $id, $key, wp_slash( $value ) );
        }
    }
}
