<?php
/**
 * Admin module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize settings.
 *
 * @param mixed $input Input.
 * @return array
 */
function sanitize_settings( $input ): array {
    load_settings_modules();
    $input = is_array( $input ) ? $input : array();
    $result = settings();
    $result['output_enabled'] = !empty( $input['output_enabled'] ) && !conflicts();
    foreach ( array('title_template', 'description_template') as $key ) {
        $value = isset( $input[$key] ) && is_string( $input[$key] ) ? sanitize_text_field( $input[$key] ) : '';
        $result[$key] = '' !== $value ? $value : defaults()[$key];
    }
    $result['social_image'] = sanitize_value( 'image', $input['social_image'] ?? 0 );
    return sanitize_seo03_settings( $input, sanitize_seo02_settings( $input, $result ) );
}

/**
 * Register settings.
 */
function register_settings(): void {
    register_setting(
        'uibms_seo',
        SETTINGS_KEY,
        array(
            'type' => 'array',
            'default' => defaults(),
            'sanitize_callback' => __NAMESPACE__ . '\sanitize_settings',
        )
    );
}

/**
 * Register settings page.
 */
function register_settings_page(): void {
    add_options_page( __( 'SEO Settings', 'uibms-seo' ), __( 'SEO', 'uibms-seo' ), 'manage_options', 'uibms-seo', __NAMESPACE__ . '\settings_page' );
}

/**
 * Conflict notice.
 */
function conflict_notice(): void {
    $names = conflicts();
    if ( $names ) {
        /* translators: %s: comma-separated list of active competing SEO plugin names. */
        echo '<p class="notice notice-warning inline">' . esc_html( sprintf( __( 'Metadata output is paused because another SEO plugin is active: %s. Your UIBMS SEO settings can still be edited. Do not switch ownership before reviewing existing metadata and redirects.', 'uibms-seo' ), implode( ', ', $names ) ) ) . '</p>';
    } elseif ( !output_enabled() ) {
            echo '<p class="notice notice-warning inline">' . esc_html__( 'Metadata output is paused. Review existing SEO settings and redirects before enabling it in Settings → SEO.', 'uibms-seo' ) . '</p>';
        }
}

/**
 * Settings page.
 */
function settings_page(): void {
    if ( !current_user_can( 'manage_options' ) ) {
        return;
    }
    load_settings_modules();
    require_once __DIR__ . '/migration.php';
    $options = settings();
    $is_active = output_enabled();
    $tabs = array(
        'general' => __( 'General', 'uibms-seo' ),
        'metadata' => __( 'Metadata', 'uibms-seo' ),
        'social' => __( 'Social sharing', 'uibms-seo' ),
        'structured' => __( 'Structured data', 'uibms-seo' ),
        'sitemaps' => __( 'Sitemaps', 'uibms-seo' ),
        'verification' => __( 'Verification', 'uibms-seo' ),
        'visibility' => __( 'Search & AI visibility', 'uibms-seo' ),
        'migration' => __( 'Migration', 'uibms-seo' ),
    );
    ?>
    <div class="wrap uibms-seo-settings" data-uibms-tabs>
        <div class="uibms-seo-header">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'SEO Settings', 'uibms-seo' ); ?></h1>
            <span class="uibms-seo-version"><?php echo esc_html( VERSION ); ?></span>
            <span class="uibms-seo-status <?php echo $is_active ? 'is-active' : 'is-paused'; ?>">
                <span class="uibms-seo-status-dot" aria-hidden="true"></span>
                <?php echo esc_html( $is_active ? __( 'Output enabled', 'uibms-seo' ) : __( 'Output paused', 'uibms-seo' ) ); ?>
            </span>
        </div>
        <hr class="wp-header-end">
        <?php
        settings_errors();
        conflict_notice();
        ?>
        <div class="notice notice-warning inline uibms-seo-dirty-notice" data-uibms-dirty-notice hidden>
            <p><?php esc_html_e( 'You have unsaved changes. Switching tabs keeps them until you click Save Changes.', 'uibms-seo' ); ?></p>
        </div>
        <div class="uibms-seo-shell">
            <nav class="uibms-seo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'SEO settings sections', 'uibms-seo' ); ?>">
                <?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
                    <button
                        type="button"
                        role="tab"
                        id="uibms-tab-<?php echo esc_attr( $tab_id ); ?>"
                        class="uibms-seo-tab"
                        data-uibms-tab="<?php echo esc_attr( $tab_id ); ?>"
                        aria-controls="uibms-panel-<?php echo esc_attr( $tab_id ); ?>"
                        aria-selected="<?php echo 'general' === $tab_id ? 'true' : 'false'; ?>"
                        tabindex="<?php echo 'general' === $tab_id ? '0' : '-1'; ?>"
                    ><?php echo esc_html( $tab_label ); ?></button>
                <?php endforeach; ?>
            </nav>
            <div class="uibms-seo-panel">
                <form action="options.php" method="post" data-uibms-settings-form>
                    <?php settings_fields( 'uibms_seo' ); ?>
                    <section class="uibms-seo-section" id="uibms-panel-general" role="tabpanel" aria-labelledby="uibms-tab-general" data-uibms-tab-panel="general">
                        <div class="uibms-seo-section-head">
                            <h2><?php esc_html_e( 'General', 'uibms-seo' ); ?></h2>
                        </div>
                        <table class="form-table" role="presentation"><tr>
                            <th scope="row"><?php esc_html_e( 'Metadata output', 'uibms-seo' ); ?></th>
                            <td>
                                <input type="hidden" name="uibms_seo_settings[output_enabled]" value="0">
                                <label><input type="checkbox" name="uibms_seo_settings[output_enabled]" value="1" <?php checked( $options['output_enabled'] ); ?> <?php disabled( (bool) conflicts() ); ?>>
                                <?php esc_html_e( 'Enable UIBMS SEO metadata', 'uibms-seo' ); ?></label>
                                <p class="description"><?php esc_html_e( 'Known competing SEO plugins pause output automatically. Enabling after a conflict requires a deliberate save.', 'uibms-seo' ); ?></p>
                            </td>
                        </tr></table>
                    </section>
                    <section class="uibms-seo-section" id="uibms-panel-metadata" role="tabpanel" aria-labelledby="uibms-tab-metadata" data-uibms-tab-panel="metadata">
                        <div class="uibms-seo-section-head">
                            <h2><?php esc_html_e( 'Metadata', 'uibms-seo' ); ?></h2>
                        </div>
                        <table class="form-table" role="presentation">
                            <?php foreach ( array('title_template' => __( 'Title template', 'uibms-seo' ), 'description_template' => __( 'Description template', 'uibms-seo' )) as $key => $label ) : ?>
                                <tr><th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                                <td><input class="regular-text" type="text" id="<?php echo esc_attr( $key ); ?>" name="uibms_seo_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $options[$key] ); ?>" placeholder="<?php echo esc_attr( defaults()[$key] ); ?>"></td></tr>
                            <?php endforeach; ?>
                            <tr><th scope="row"><?php esc_html_e( 'Template variables', 'uibms-seo' ); ?></th>
                            <td><code>{title}</code> <code>{site}</code> <code>{tagline}</code> <code>{excerpt}</code>
                                <p class="description"><?php esc_html_e( 'Empty templates restore the defaults. Individual page overrides take precedence.', 'uibms-seo' ); ?></p></td></tr>
                        </table>
                    </section>
                    <section class="uibms-seo-section" id="uibms-panel-social" role="tabpanel" aria-labelledby="uibms-tab-social" data-uibms-tab-panel="social">
                        <div class="uibms-seo-section-head">
                            <h2><?php esc_html_e( 'Social sharing', 'uibms-seo' ); ?></h2>
                        </div>
                        <table class="form-table" role="presentation"><tr><th scope="row"><?php esc_html_e( 'Global fallback image', 'uibms-seo' ); ?></th><td>
                            <?php image_control( 'uibms_seo_settings[social_image]', (int) $options['social_image'] ); ?>
                            <p class="description"><?php esc_html_e( 'Used when no custom social image, eligible featured image or eligible native content image is available. Suggested dimensions: 1200 × 630 pixels.', 'uibms-seo' ); ?></p>
                        </td></tr></table>
                    </section>
                    <?php
                    seo02_settings_sections( $options );
                    seo03_settings_sections( $options );
                    ?>
                    <div class="uibms-seo-save-bar" data-uibms-save-bar>
                        <?php submit_button( null, 'primary', 'submit', false ); ?>
                        <span class="description"><?php esc_html_e( 'All settings tabs save together in one request.', 'uibms-seo' ); ?></span>
                    </div>
                </form>
                <?php migration_section(); ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Image control.
 *
 * @param string $name Name.
 * @param int    $id   Id.
 */
function image_control( string $name, int $id ): void {
    ?>
    <div data-uibms-image>
        <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $id ); ?>" data-uibms-image-id>
        <p data-uibms-image-preview><?php echo $id ? wp_get_attachment_image( $id, 'thumbnail' ) : ''; ?></p>
        <button type="button" class="button" data-uibms-image-select><?php esc_html_e( 'Select image', 'uibms-seo' ); ?></button>
        <button type="button" class="button-link" data-uibms-image-remove <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'Reset to automatic', 'uibms-seo' ); ?></button>
    </div>
    <?php
}

/**
 * Editor supports panel.
 *
 * @param mixed $post Post.
 * @return bool
 */
function editor_supports_panel( $post ): bool {
    return $post instanceof \WP_Post && rest_meta_supported( $post->post_type )
        && function_exists( 'use_block_editor_for_post' ) && use_block_editor_for_post( $post );
}

/**
 * Enqueue editor.
 */
function enqueue_editor(): void {
    $screen = get_current_screen();
    if ( !$screen || 'post' !== $screen->base || !rest_meta_supported( (string) $screen->post_type ) ) {
        return;
    }
    wp_enqueue_script(
        'uibms-seo-editor',
        plugins_url( 'assets/editor.js', FILE ),
        array('wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-block-editor', 'wp-api-fetch', 'wp-i18n'),
        VERSION,
        true
    );
    wp_localize_script( 'uibms-seo-editor', 'uibmsSEO', array('outputEnabled' => output_enabled() ? '1' : '0', 'schema' => schema_ui_config(), 'previewNeedsContent' => ( str_contains( settings()['title_template'], '{excerpt}' ) || str_contains( settings()['description_template'], '{excerpt}' ) ) ? '1' : '0') );
    wp_set_script_translations( 'uibms-seo-editor', 'uibms-seo' );
}

/**
 * Enqueue admin assets.
 *
 * @param string $hook Hook.
 */
function enqueue_admin_assets( string $hook ): void {
    $screen = get_current_screen();
    $post = $GLOBALS['post'] ?? null;
    $settings_screen = 'settings_page_uibms-seo' === $hook;
    $classic = $screen && 'post' === $screen->base && $post instanceof \WP_Post
        && eligible_type( $post->post_type ) && !editor_supports_panel( $post );
    if ( !$settings_screen && !$classic ) {
        return;
    }
    if ( $settings_screen ) {
        wp_enqueue_style( 'uibms-seo-settings', plugins_url( 'assets/settings.css', FILE ), array(), VERSION );
        wp_enqueue_script( 'uibms-seo-migration', plugins_url( 'assets/migration.js', FILE ), array('wp-i18n'), VERSION, true );
        wp_set_script_translations( 'uibms-seo-migration', 'uibms-seo' );
    }
    wp_enqueue_media();
    wp_enqueue_script( 'uibms-seo-admin', plugins_url( 'assets/admin.js', FILE ), array('wp-api-fetch', 'wp-i18n'), VERSION, true );
    wp_set_script_translations( 'uibms-seo-admin', 'uibms-seo' );
}

/**
 * Register classic box.
 *
 * @param string $type Type.
 * @param mixed  $post Post.
 */
function register_classic_box( string $type, $post ): void {
    if ( !eligible_type( $type ) || !$post instanceof \WP_Post || editor_supports_panel( $post ) ) {
        return;
    }
    add_meta_box( 'uibms-seo', __( 'SEO', 'uibms-seo' ), __NAMESPACE__ . '\classic_box', $type, 'normal', 'default' );
}

/**
 * Classic box.
 *
 * @param \WP_Post $post Post.
 */
function classic_box( \WP_Post $post ): void {
    require_once __DIR__ . '/settings-seo02.php';
    $meta = read_meta( $post->ID );
    $resolved = metadata_for_post( $post, $meta );
    wp_nonce_field( 'uibms_seo_save', 'uibms_seo_nonce' );
    conflict_notice();
    ?>
    <div data-uibms-classic="<?php echo esc_attr( (string) $post->ID ); ?>" data-uibms-preview-content="<?php echo ( str_contains( settings()['title_template'], '{excerpt}' ) || str_contains( settings()['description_template'], '{excerpt}' ) ) ? '1' : '0'; ?>">
        <?php classic_text( $meta, '_uibms_seo_title', __( 'SEO title', 'uibms-seo' ), $resolved['automatic_title'] ); ?>
        <?php classic_count( 'title', $resolved['title'] ); ?>
        <?php classic_text( $meta, '_uibms_seo_description', __( 'Meta description', 'uibms-seo' ), $resolved['automatic_description'], true ); ?>
        <?php classic_count( 'description', $resolved['description'] ); ?>
        <details><summary><?php esc_html_e( 'Search preview', 'uibms-seo' ); ?></summary>
            <p data-uibms-preview-url><?php echo esc_html( $resolved['canonical'] ? $resolved['canonical'] : get_permalink( $post ) ); ?></p>
            <p><strong data-uibms-preview-title><?php echo esc_html( $resolved['title'] ); ?></strong></p>
            <p data-uibms-preview-description><?php echo esc_html( $resolved['description'] ); ?></p>
            <p class="description"><?php esc_html_e( 'Illustrative preview. Actual search results may differ.', 'uibms-seo' ); ?></p>
        </details><hr>
        <details><summary><?php esc_html_e( 'Social sharing', 'uibms-seo' ); ?></summary>
            <?php classic_text( $meta, '_uibms_seo_social_title', __( 'Social title', 'uibms-seo' ), __( 'Inherit SEO title', 'uibms-seo' ) ); ?>
            <?php classic_text( $meta, '_uibms_seo_social_description', __( 'Social description', 'uibms-seo' ), __( 'Inherit meta description', 'uibms-seo' ), true ); ?>
            <p><strong><?php esc_html_e( 'Social image', 'uibms-seo' ); ?></strong></p>
            <?php image_control( 'uibms_meta[_uibms_seo_social_image]', $meta['_uibms_seo_social_image'] ); ?>
            <p class="description"><?php esc_html_e( 'Automatic: featured image, eligible native content image, then global fallback. Suggested dimensions: 1200 × 630 pixels.', 'uibms-seo' ); ?></p>
        </details><hr>
        <?php classic_schema_controls( $post, $meta ); ?>
        <details><summary><?php esc_html_e( 'Advanced', 'uibms-seo' ); ?></summary>
            <?php classic_text( $meta, '_uibms_seo_canonical', __( 'Canonical URL', 'uibms-seo' ), __( 'Automatic', 'uibms-seo' ) ); ?>
            <?php foreach ( array('_uibms_seo_index' => array(__( 'Indexing', 'uibms-seo' ), 'noindex', __( 'Do not index', 'uibms-seo' )), '_uibms_seo_follow' => array(__( 'Following links', 'uibms-seo' ), 'nofollow', __( 'Do not follow', 'uibms-seo' ))) as $key => $field ) : ?>
                <p><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label><br>
                    <select id="<?php echo esc_attr( $key ); ?>" name="uibms_meta[<?php echo esc_attr( $key ); ?>]">
                        <option value=""><?php esc_html_e( 'Inherit', 'uibms-seo' ); ?></option>
                        <option value="<?php echo esc_attr( $field[1] ); ?>" <?php selected( $meta[$key], $field[1] ); ?>><?php echo esc_html( $field[2] ); ?></option>
                    </select>
                </p>
            <?php endforeach; ?>
            <p><input type="hidden" name="uibms_meta[_uibms_seo_sitemap_exclude]" value="">
                <label><input type="checkbox" name="uibms_meta[_uibms_seo_sitemap_exclude]" value="1" <?php checked( $meta['_uibms_seo_sitemap_exclude'], '1' ); ?>>
                <?php esc_html_e( 'Exclude from sitemap', 'uibms-seo' ); ?></label></p>
            <p class="description"><?php esc_html_e( 'Sitemap exclusion is separate from indexing. Inherited privacy and indexing restrictions cannot be overridden here.', 'uibms-seo' ); ?></p>
        </details>
        <p data-uibms-preview-status class="description" role="status"></p>
    </div>
    <?php
}

/**
 * Classic count.
 *
 * @param string $field Field.
 * @param string $value Value.
 */
function classic_count( string $field, string $value ): void {
    $count = preg_match_all( '/./us', $value );
    $count = false === $count ? strlen( $value ) : $count;
    $description = 'description' === $field;
    $min = $description ? 70 : 30;
    $max = $description ? 160 : 60;
    $color = '#50575e';
    $message = __( 'Short, but may be sufficient', 'uibms-seo' );
    if ( 0 === $count ) {
        $message = $description ? __( 'No description', 'uibms-seo' ) : __( 'Missing resolved title', 'uibms-seo' );
        $color = $description ? '#50575e' : '#b32d2e';
    } elseif ( $count > $max ) {
        $color = '#8a4b08';
        $message = __( 'May be truncated', 'uibms-seo' );
    } elseif ( $count >= $min ) {
        $color = '#006b36';
        $message = __( 'Suggested length', 'uibms-seo' );
    }
    printf(
        '<p data-uibms-count="%s" aria-live="polite" style="color:%s">%s</p>',
        esc_attr( $field ),
        esc_attr( $color ),
        /* translators: 1: current character count, 2: suggested maximum character count, 3: advisory length status message. */
        esc_html( sprintf( __( '%1$d / %2$d suggested — %3$s', 'uibms-seo' ), $count, $max, $message ) )
    );
}

/**
 * Classic text.
 *
 * @param array  $meta        Meta.
 * @param string $key         Key.
 * @param string $label       Label.
 * @param string $placeholder Placeholder.
 * @param bool   $textarea    Textarea.
 */
function classic_text( array $meta, string $key, string $label, string $placeholder, bool $textarea = false ): void {
    ?>
    <p><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><br>
    <?php if ( $textarea ) : ?>
        <textarea class="widefat" rows="3" id="<?php echo esc_attr( $key ); ?>" name="uibms_meta[<?php echo esc_attr( $key ); ?>]" placeholder="<?php echo esc_attr( $placeholder ); ?>"><?php echo esc_textarea( $meta[$key] ); ?></textarea>
    <?php else : ?>
        <input class="widefat" type="text" id="<?php echo esc_attr( $key ); ?>" name="uibms_meta[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $meta[$key] ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
    <?php endif; ?>
    </p>
    <?php
}

/**
 * Save classic metadata.
 *
 * @param int      $id   Id.
 * @param \WP_Post $post Post.
 */
function save_classic_metadata( int $id, \WP_Post $post ): void {
    if ( !eligible_type( $post->post_type ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id )
        || !current_user_can( 'edit_post', $id ) || !isset( $_POST['uibms_seo_nonce'], $_POST['uibms_meta'] )
        || !is_string( $_POST['uibms_seo_nonce'] ) || !is_array( $_POST['uibms_meta'] )
        || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uibms_seo_nonce'] ) ), 'uibms_seo_save' ) ) {
        return;
    }
    foreach ( fields() as $key => $kind ) {
        if ( !isset( $_POST['uibms_meta'][ $key ] ) || !is_string( $_POST['uibms_meta'][ $key ] ) ) {
            continue;
        }
        $raw_value = sanitize_textarea_field( wp_unslash( $_POST['uibms_meta'][ $key ] ) );
        $value     = sanitize_value( $kind, $raw_value );
        if ( '' === $value || 0 === $value ) {
            delete_post_meta( $id, $key );
        } else {
            // Metadata API unslashes input; preserve literal backslashes in saved values.
            update_post_meta( $id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
        }
    }
}
