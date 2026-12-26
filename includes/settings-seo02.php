<?php
/**
 * Settings-seo02 module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize seo02 settings.
 *
 * @param array $input  Input.
 * @param array $result Result.
 * @return array
 */
function sanitize_seo02_settings( array $input, array $result ): array {
    foreach ( array('sitemap_enabled', 'sitemap_images', 'sitemap_authors', 'schema_enabled') as $key ) {
        if ( array_key_exists( $key, $input ) ) {
            $result[$key] = !empty( $input[$key] );
        }
    }
    foreach ( array('sitemap_excluded_types' => public_types(), 'sitemap_excluded_taxonomies' => public_taxonomies()) as $key => $registered ) {
        if ( array_key_exists( $key, $input ) ) {
            $items = array_filter( (array) $input[$key], 'is_string' );
            $result[$key] = array_values( array_intersect( array_unique( $items ), array_keys( $registered ) ) );
        }
    }
    if ( array_key_exists( 'schema_defaults', $input ) ) {
        $result['schema_defaults'] = array();
        foreach ( (array) $input['schema_defaults'] as $type => $schema ) {
            if ( is_string( $type ) && eligible_type( $type ) && schema_type_value( $schema ) !== '' ) {
                $result['schema_defaults'][$type] = schema_type_value( $schema );
            }
        }
    }
    if ( array_key_exists( 'identity_type', $input ) ) {
        $result['identity_type'] = in_array( $input['identity_type'], array('Organization', 'Person', 'LocalBusiness', 'ServiceAreaBusiness'), true ) ? $input['identity_type'] : '';
    }
    if ( array_key_exists( 'identity_name', $input ) ) {
        $result['identity_name'] = sanitize_value( 'text', $input['identity_name'] );
    }
    if ( array_key_exists( 'identity_image', $input ) ) {
        $result['identity_image'] = sanitize_value( 'image', $input['identity_image'] );
    }
    if ( in_array( $result['identity_type'], array('LocalBusiness', 'ServiceAreaBusiness'), true ) ) {
        require_once __DIR__ . '/business.php';
        $result['business'] = sanitize_business_settings( $input['business'] ?? $result['business'] ?? array(), $result['identity_type'] );
        if ( !business_ready( $result['identity_type'], $result['business'] ) ) {
            add_settings_error(
                SETTINGS_KEY,
                'uibms_business_incomplete',
                __( 'Business details saved but not published. Confirm the public information and complete the required address or service areas.', 'uibms-seo' ),
                'warning'
            );
        }
    }
    // When another identity mode is selected, keep previously configured
    // business settings dormant rather than deleting them on unrelated saves.
    if ( array_key_exists( 'verification', $input ) ) {
        $result['verification'] = array();
        foreach ( verification_providers() as $key => $name ) {
            $result['verification'][$key] = sanitize_verification( $input['verification'][$key] ?? '' );
        }
    }
    return $result;
}

/**
 * Setting checkbox.
 *
 * @param string $key     Key.
 * @param bool   $enabled Enabled.
 * @param string $label   Label.
 */
function setting_checkbox( string $key, bool $enabled, string $label ): void {
    ?>
    <input type="hidden" name="uibms_seo_settings[<?php echo esc_attr( $key ); ?>]" value="0">
    <label><input type="checkbox" name="uibms_seo_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $enabled ); ?>>
        <?php echo esc_html( $label ); ?></label>
    <?php
}

/**
 * Schema options.
 *
 * @param string $selected  Selected.
 * @param string $automatic Automatic.
 */
function schema_options( string $selected, string $automatic ): void {
    printf( '<option value="" %s>%s</option>', selected( $selected, '', false ), esc_html( $automatic ) );
    printf( '<option value="none" %s>%s</option>', selected( $selected, 'none', false ), esc_html__( 'None', 'uibms-seo' ) );
    $groups = array();
    foreach ( schema_registry() as $type => $definition ) {
        $groups[$definition['group']][] = $type;
    }
    foreach ( $groups as $group => $types ) {
        printf( '<optgroup label="%s">', esc_attr( $group ) );
        foreach ( $types as $type ) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr( $type ),
                selected( $selected, $type, false ),
                esc_html( preg_replace( '/([a-z])([A-Z])/', '$1 $2', $type ) )
            );
        }
        echo '</optgroup>';
    }
}

/**
 * Seo02 settings sections.
 *
 * @param array $options Options.
 */
function seo02_settings_sections( array $options ): void {
    ?>
    <section class="uibms-seo-section uibms-seo-structured-data" id="uibms-panel-structured" role="tabpanel" aria-labelledby="uibms-tab-structured" data-uibms-tab-panel="structured">
        <div class="uibms-seo-section-head">
            <h2><?php esc_html_e( 'Structured data', 'uibms-seo' ); ?></h2>
        </div>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><?php esc_html_e( 'Schema output', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'schema_enabled', !empty( $options['schema_enabled'] ), __( 'Enable automatic structured data', 'uibms-seo' ) ); ?>
                <p class="description"><?php esc_html_e( 'Generate a single Schema.org JSON-LD graph. Only use types that describe the actual content.', 'uibms-seo' ); ?></p>
            </td></tr>
            <tr><th scope="row"><label for="uibms_identity_type"><?php esc_html_e( 'Website represents', 'uibms-seo' ); ?></label></th><td>
                <select id="uibms_identity_type" name="uibms_seo_settings[identity_type]">
                    <option value=""><?php esc_html_e( 'Website only (automatic)', 'uibms-seo' ); ?></option>
                    <?php
                    $identity_options = array(
                        'Organization' => __( 'Organization', 'uibms-seo' ),
                        'Person' => __( 'Person', 'uibms-seo' ),
                        'LocalBusiness' => __( 'Local business (public premises)', 'uibms-seo' ),
                        'ServiceAreaBusiness' => __( 'Service-area business (no public premises)', 'uibms-seo' ),
                    );
                    foreach ( $identity_options as $value => $label ) :
                        ?>
                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $options['identity_type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </td></tr>
            <tr><th scope="row"><label for="uibms_identity_name"><?php esc_html_e( 'Public name', 'uibms-seo' ); ?></label></th><td>
                <input class="regular-text" id="uibms_identity_name" name="uibms_seo_settings[identity_name]" value="<?php echo esc_attr( $options['identity_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'Logo or portrait', 'uibms-seo' ); ?></th><td>
                <?php image_control( 'uibms_seo_settings[identity_image]', (int) $options['identity_image'] ); ?>
            </td></tr>
            <?php
            require_once __DIR__ . '/settings-seo08.php';
            business_settings_rows( $options );
            ?>
            <?php foreach ( public_types() as $name => $type ) : ?>
                <tr><th scope="row"><label for="uibms_schema_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $type->labels->name ); ?></label></th>
                    <td><select id="uibms_schema_<?php echo esc_attr( $name ); ?>" name="uibms_seo_settings[schema_defaults][<?php echo esc_attr( $name ); ?>]">
                        <?php schema_options( (string) ( $options['schema_defaults'][$name] ?? '' ), 'post' === $name ? __( 'Automatic (Blog posting)', 'uibms-seo' ) : __( 'Automatic (Web page)', 'uibms-seo' ) ); ?>
                    </select></td></tr>
            <?php endforeach; ?>
        </table>
    </section>
    <section class="uibms-seo-section" id="uibms-panel-sitemaps" role="tabpanel" aria-labelledby="uibms-tab-sitemaps" data-uibms-tab-panel="sitemaps">
        <div class="uibms-seo-section-head">
            <h2><?php esc_html_e( 'Sitemaps', 'uibms-seo' ); ?></h2>
            <a class="button" href="<?php echo esc_url( wp_sitemaps_get_server()->index->get_index_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View XML sitemap', 'uibms-seo' ); ?></a>
        </div>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><?php esc_html_e( 'XML sitemap', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'sitemap_enabled', !empty( $options['sitemap_enabled'] ), __( 'Enable native WordPress XML sitemaps', 'uibms-seo' ) ); ?>
                <p class="description"><?php esc_html_e( 'Existing WordPress privacy and third-party restrictions are preserved.', 'uibms-seo' ); ?></p>
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'Exclude content types', 'uibms-seo' ); ?></th><td>
                <input type="hidden" name="uibms_seo_settings[sitemap_excluded_types][]" value="">
                <div class="uibms-seo-choice-grid">
                    <?php foreach ( public_types() as $name => $type ) : ?>
                        <label><input type="checkbox" name="uibms_seo_settings[sitemap_excluded_types][]" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, (array) $options['sitemap_excluded_types'], true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label>
                    <?php endforeach; ?>
                </div>
                <p class="description"><?php esc_html_e( 'Public custom post types are detected automatically. Private and attachment pages are not listed.', 'uibms-seo' ); ?></p>
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'Exclude taxonomies', 'uibms-seo' ); ?></th><td>
                <input type="hidden" name="uibms_seo_settings[sitemap_excluded_taxonomies][]" value="">
                <div class="uibms-seo-choice-grid">
                    <?php foreach ( public_taxonomies() as $name => $taxonomy ) : ?>
                        <label><input type="checkbox" name="uibms_seo_settings[sitemap_excluded_taxonomies][]" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, (array) $options['sitemap_excluded_taxonomies'], true ) ); ?>> <?php echo esc_html( $taxonomy->labels->name ); ?></label>
                    <?php endforeach; ?>
                </div>
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'Author archives', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'sitemap_authors', !empty( $options['sitemap_authors'] ), __( 'Include native author archive URLs', 'uibms-seo' ) ); ?>
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'Images', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'sitemap_images', !empty( $options['sitemap_images'] ), __( 'Include featured and stored content images', 'uibms-seo' ) ); ?>
                <p class="description"><?php esc_html_e( 'Image discovery is bounded and does not render dynamic blocks, contact other websites or index attachment pages.', 'uibms-seo' ); ?></p>
            </td></tr>
        </table>
    </section>
    <section class="uibms-seo-section" id="uibms-panel-verification" role="tabpanel" aria-labelledby="uibms-tab-verification" data-uibms-tab-panel="verification">
        <div class="uibms-seo-section-head">
            <h2><?php esc_html_e( 'Verification', 'uibms-seo' ); ?></h2>
        </div>
        <table class="form-table" role="presentation">
            <?php foreach ( array('google' => 'Google Search Console', 'bing' => 'Bing Webmaster Tools', 'yandex' => 'Yandex Webmaster', 'baidu' => 'Baidu Search Resource Platform') as $key => $label ) : ?>
                <tr><th scope="row"><label for="uibms_verify_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                    <td><input class="regular-text" id="uibms_verify_<?php echo esc_attr( $key ); ?>" name="uibms_seo_settings[verification][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $options['verification'][$key] ?? '' ); ?>">
                        <p class="description"><?php esc_html_e( 'Enter only the content token, not the complete HTML tag.', 'uibms-seo' ); ?></p>
                    </td></tr>
            <?php endforeach; ?>
        </table>
    </section>
    <?php
}

/**
 * Classic schema controls.
 *
 * @param \WP_Post $post Post.
 * @param array    $meta Meta.
 */
function classic_schema_controls( \WP_Post $post, array $meta ): void {
    $selected = $meta['_uibms_seo_schema_type'];
    $inherited = schema_type_for_post( $post, array() );
    $current = '' !== $selected ? $selected : $inherited;
    ?>
    <details data-uibms-schema data-uibms-schema-default="<?php echo esc_attr( $inherited ); ?>">
        <summary><?php esc_html_e( 'Structured data', 'uibms-seo' ); ?></summary>
        <p><label for="uibms_schema_search"><?php esc_html_e( 'Search content types', 'uibms-seo' ); ?></label><br>
            <input id="uibms_schema_search" type="search" class="widefat" data-uibms-schema-search></p>
        <p><label for="uibms_schema_type"><?php esc_html_e( 'Content type', 'uibms-seo' ); ?></label><br>
            <select id="uibms_schema_type" name="uibms_meta[_uibms_seo_schema_type]" data-uibms-schema-type>
                <?php
                /* translators: %s: inherited Schema.org content type name. */
                schema_options( $selected, sprintf( __( 'Automatic (%s)', 'uibms-seo' ), $inherited ) );
                ?>
            </select></p>
        <p class="description"><?php esc_html_e( 'Choose only a type that accurately describes the visible content. Rich results are not guaranteed. Required entity data must be present for output.', 'uibms-seo' ); ?></p>
        <?php
        foreach ( schema_properties() as $property => $definition ) :
            $types = array();
            foreach ( schema_registry() as $type => $entry ) {
                if ( in_array( $property, $entry['fields'], true ) ) {
                    $types[] = $type;
                }
            }
            ?>
            <div data-uibms-schema-property="<?php echo esc_attr( implode( ',', $types ) ); ?>" <?php echo in_array( $current, $types, true ) ? '' : 'hidden'; ?>>
                <?php classic_text( $meta, '_uibms_seo_schema_' . $property, $definition['label'], 'name' === $property ? __( 'Inherit page title', 'uibms-seo' ) : '' ); ?>
            </div>
        <?php endforeach; ?>
    </details><hr>
    <?php
}
