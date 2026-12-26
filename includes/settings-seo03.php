<?php
/**
 * Settings-seo03 module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize seo03 settings.
 *
 * @param array $input  Input.
 * @param array $result Result.
 * @return array
 */
function sanitize_seo03_settings( array $input, array $result ): array {
    if ( array_key_exists( 'crawler_categories', $input ) ) {
        $result['crawler_categories'] = crawler_category_defaults();
        foreach ( $result['crawler_categories'] as $name => $default ) {
            if ( isset( $input['crawler_categories'][$name] ) ) {
                $result['crawler_categories'][$name] = crawler_policy( $input['crawler_categories'][$name] );
            }
        }
    }
    if ( array_key_exists( 'crawler_overrides', $input ) ) {
        $result['crawler_overrides'] = array();
        foreach ( crawler_registry() as $agent => $entry ) {
            $policy = crawler_policy( $input['crawler_overrides'][$agent] ?? 'inherit' );
            if ( 'inherit' !== $policy ) {
                $result['crawler_overrides'][$agent] = $policy;
            }
        }
    }
    foreach ( array('indexnow_enabled', 'llms_enabled') as $key ) {
        if ( array_key_exists( $key, $input ) ) {
            $result[$key] = !empty( $input[$key] );
        }
    }
    // Never accept a key from the settings form; retain the site's own key.
    // Generate only after an administrator chooses the optional feature.
    if ( !empty( $result['indexnow_enabled'] ) && '' === indexnow_key_value( $result['indexnow_key'] ?? '' ) ) {
        $result['indexnow_key'] = wp_generate_password( 32, false, false );
    }
    return $result;
}

/**
 * Crawler policy select.
 *
 * @param string $id         Id.
 * @param string $name       Name.
 * @param string $value      Value.
 * @param bool   $individual Individual.
 */
function crawler_policy_select( string $id, string $name, string $value, bool $individual = false ): void {
    $labels = array(
        'allow' => __( 'Allow — respect existing restrictions', 'uibms-seo' ),
        'inherit' => $individual ? __( 'Inherit category preference', 'uibms-seo' ) : __( 'Inherit existing policy', 'uibms-seo' ),
        'block' => __( 'Disallow supported crawler', 'uibms-seo' ),
    );
    ?>
    <select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
        <?php foreach ( $labels as $key => $label ) : ?>
            <option value="<?php echo esc_attr( $key ); ?>" <?php selected( crawler_policy( $value ), $key ); ?>><?php echo esc_html( $label ); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}

/**
 * Indexnow status label.
 *
 * @param string $status Status.
 * @return string
 */
function indexnow_status_label( string $status ): string {
    return match ( $status ) {
        '200' => __( 'Received by IndexNow (not an indexing guarantee)', 'uibms-seo' ),
        '202' => __( 'Received; key validation pending', 'uibms-seo' ),
        '400' => __( 'Invalid request — review configuration', 'uibms-seo' ),
        '403' => __( 'Key rejected — verify the public key file', 'uibms-seo' ),
        '422' => __( 'URL or key scope rejected', 'uibms-seo' ),
        '429' => __( 'Rate limited — bounded retry', 'uibms-seo' ),
        'key_unreachable', 'key_unavailable' => __( 'Key file unavailable — check the public key URL and server routing', 'uibms-seo' ),
        'key_blocked' => __( 'The key URL matches an existing robots.txt restriction', 'uibms-seo' ),
        'robots_unavailable' => __( 'Could not verify the public robots.txt policy', 'uibms-seo' ),
        'no_eligible_urls' => __( 'No eligible URLs remained in this batch', 'uibms-seo' ),
        'network_error' => __( 'Network error — bounded retry', 'uibms-seo' ),
        'invalid_payload' => __( 'Invalid request payload', 'uibms-seo' ),
        /* translators: %s: HTTP status code or error status identifier. */
        default => '' !== $status ? sprintf( __( 'Response: %s', 'uibms-seo' ), $status ) : __( 'No submission attempted', 'uibms-seo' ),
    };
}

/**
 * Seo03 settings sections.
 *
 * @param array $options Options.
 */
function seo03_settings_sections( array $options ): void {
    $categories = array_replace( crawler_category_defaults(), (array) $options['crawler_categories'] );
    $overrides = (array) $options['crawler_overrides'];
    $physical = physical_robots_path();
    $robots = native_robots_source( false );
    $plan = is_string( $robots ) ? robots_plan( $robots, crawler_effective_policies( $options ) ) : null;
    $registry = crawler_registry();
    $state = indexnow_state();
    $last = is_array( $state['last'] ) ? $state['last'] : array();
    ?>
    <section class="uibms-seo-section" id="uibms-panel-visibility" role="tabpanel" aria-labelledby="uibms-tab-visibility" data-uibms-tab-panel="visibility">
        <div class="uibms-seo-section-head">
            <h2><?php esc_html_e( 'Search & AI visibility', 'uibms-seo' ); ?></h2>
            <a class="button" href="<?php echo esc_url( indexnow_robots_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View live robots.txt', 'uibms-seo' ); ?></a>
        </div>
        <p class="description"><?php esc_html_e( 'Allow means no additional UIBMS SEO restriction. It never removes existing robots.txt rules or overrides site privacy. These are voluntary crawler instructions, not access control or an indexing guarantee.', 'uibms-seo' ); ?></p>
        <?php if ( !get_option( 'blog_public' ) ) : ?>
            <p class="notice notice-warning inline"><?php esc_html_e( 'WordPress search visibility is disabled. UIBMS SEO will not modify crawler policy or publish discovery files.', 'uibms-seo' ); ?></p>
        <?php elseif ( !output_enabled() ) : ?>
            <p class="notice notice-warning inline"><?php esc_html_e( 'UIBMS SEO output is paused. These preferences are saved but will not modify crawler output.', 'uibms-seo' ); ?></p>
        <?php elseif ( '' !== $physical ) : ?>
            <p class="notice notice-warning inline"><?php esc_html_e( 'A physical robots.txt file was detected. UIBMS SEO will not overwrite it. Manage that file or its external provider separately.', 'uibms-seo' ); ?></p>
        <?php elseif ( null === $robots ) : ?>
            <p class="notice notice-warning inline"><?php esc_html_e( 'The local robots.txt source could not be established. Check server, CDN or other plugin ownership; the plugin cannot guarantee that its virtual policy is served.', 'uibms-seo' ); ?></p>
        <?php elseif ( !empty( $plan['skipped'] ) ) : ?>
            <?php /* translators: %s: comma-separated list of crawler user-agent tokens. */ ?>
            <p class="notice notice-warning inline"><?php echo esc_html( sprintf( __( 'Existing or ambiguous rules retained for: %s. Review the live robots.txt file before relying on these preferences.', 'uibms-seo' ), implode( ', ', $plan['skipped'] ) ) ); ?></p>
        <?php endif; ?>
        <table class="form-table" role="presentation">
            <?php
            $crawler_groups = array(
                'traditional' => array(
                    __( 'Traditional and shared search crawlers', 'uibms-seo' ),
                    __( 'Googlebot and Bingbot also support AI search features. Brave follows Googlebot restrictions; not every engine has a separate crawler control.', 'uibms-seo' ),
                ),
                'ai_search' => array(
                    __( 'Dedicated AI search crawlers', 'uibms-seo' ),
                    __( 'ChatGPT Search, Perplexity and Claude Search have documented search crawler tokens.', 'uibms-seo' ),
                ),
                'training' => array(
                    __( 'AI model training and related usage', 'uibms-seo' ),
                    __( 'Google-Extended also controls certain non-Search grounding uses. User-initiated fetchers and other providers may use different rules.', 'uibms-seo' ),
                ),
            );
            foreach ( $crawler_groups as $key => list($label, $help) ) :
                ?>
                <tr><th scope="row"><label for="uibms_crawler_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                    <td><?php crawler_policy_select( 'uibms_crawler_' . $key, 'uibms_seo_settings[crawler_categories][' . $key . ']', $categories[$key] ); ?>
                        <p class="description"><?php echo esc_html( $help ); ?></p></td></tr>
            <?php endforeach; ?>
        </table>
        <details class="uibms-seo-subsection">
            <summary><strong><?php esc_html_e( 'Individual crawler preferences', 'uibms-seo' ); ?></strong></summary>
            <table class="form-table" role="presentation">
                <?php foreach ( $registry as $agent => $entry ) : ?>
                    <tr><th scope="row"><label for="uibms_agent_<?php echo esc_attr( $agent ); ?>"><?php echo esc_html( $agent ); ?></label></th>
                        <td><?php crawler_policy_select( 'uibms_agent_' . $agent, 'uibms_seo_settings[crawler_overrides][' . $agent . ']', (string) ( $overrides[$agent] ?? 'inherit' ), true ); ?>
                            <p class="description"><?php echo esc_html( $entry[1] ); ?>
                                <a href="<?php echo esc_url( $entry[2] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Provider documentation', 'uibms-seo' ); ?></a></p></td></tr>
                <?php endforeach; ?>
            </table>
        </details>
        <p class="description"><?php esc_html_e( 'Existing specific groups and ambiguous rules are not overwritten. Check the actual live robots.txt after saving; a server or CDN may serve different content. Shared infrastructure and user-requested fetchers cannot be independently controlled by all robots.txt tokens.', 'uibms-seo' ); ?></p>
        <?php if ( is_string( $robots ) && !$physical ) : ?>
            <details class="uibms-seo-subsection uibms-seo-robots-preview">
                <summary><?php esc_html_e( 'Local generated robots.txt preview', 'uibms-seo' ); ?></summary>
                <p class="description"><?php esc_html_e( 'Preview of the saved settings and local filters, not a live network test.', 'uibms-seo' ); ?></p>
                <?php
                $preview = get_option( 'blog_public' ) && output_enabled() && apply_filters( 'uibms_seo_robots_managed', true )
                    ? robots_append_blocks( $robots, crawler_effective_policies( $options ) ) : $robots;
                ?>
                <textarea class="large-text code" rows="8" readonly aria-label="<?php esc_attr_e( 'Local robots.txt preview', 'uibms-seo' ); ?>"><?php echo esc_textarea( substr( $preview, 0, 16384 ) ); ?></textarea>
                <?php if ( strlen( $preview ) > 16384 ) : ?>
                    <p class="description"><?php esc_html_e( 'Preview truncated; see the live file for the complete policy.', 'uibms-seo' ); ?></p>
                <?php endif; ?>
            </details>
        <?php endif; ?>
        <h3 class="uibms-seo-subheading"><?php esc_html_e( 'Additional discovery', 'uibms-seo' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><?php esc_html_e( 'IndexNow', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'indexnow_enabled', !empty( $options['indexnow_enabled'] ), __( 'Enable IndexNow notifications', 'uibms-seo' ) ); ?>
                <p class="description"><?php esc_html_e( 'Opt in to send eligible changed public post, page and custom post type URLs to participating search engines. Previously public removed or moved URLs may be reported after verification. No existing sitemap is bulk submitted.', 'uibms-seo' ); ?></p>
                <p class="description"><?php esc_html_e( 'Delivery uses the WordPress cron queue and a public ownership key file. Hosting may prevent verification. IndexNow does not guarantee indexing.', 'uibms-seo' ); ?></p>
                <?php if ( !empty( $options['indexnow_enabled'] ) ) : ?>
                    <?php if ( indexnow_key() ) : ?>
                        <p><a href="<?php echo esc_url( home_url( '/' . indexnow_key() . '.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View public IndexNow key file', 'uibms-seo' ); ?></a></p>
                    <?php endif; ?>
                    <p><?php echo esc_html( indexnow_active() ? __( 'Enabled', 'uibms-seo' ) : __( 'Paused — visibility or ownership restrictions apply', 'uibms-seo' ) ); ?>
                        <?php
                        /* translators: 1: number of queued URLs, 2: number of discarded URLs. */
                        echo esc_html( sprintf( __( ' — %1$d queued, %2$d discarded', 'uibms-seo' ), count( (array) $state['queue'] ), (int) $state['dropped'] ) );
                        ?>
                    </p>
                    <p><?php echo esc_html( indexnow_status_label( (string) ( $last['status'] ?? '' ) ) ); ?>
                        <?php if ( !empty( $last['time'] ) ) : ?>
                            <span class="description"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ) ); ?></span>
                        <?php endif; ?></p>
                <?php endif; ?>
            </td></tr>
            <tr><th scope="row"><?php esc_html_e( 'llms.txt (experimental)', 'uibms-seo' ); ?></th><td>
                <?php setting_checkbox( 'llms_enabled', !empty( $options['llms_enabled'] ), __( 'Generate llms.txt', 'uibms-seo' ) ); ?>
                <p class="description"><?php esc_html_e( 'Optional Markdown list of eligible public content links. No full post content or private metadata. Not a universally supported search standard and not a ranking guarantee.', 'uibms-seo' ); ?></p>
                <p class="description"><?php esc_html_e( 'Existing files and known crawler restrictions take priority. Server routing, subdirectory robots ownership or other policy restrictions may prevent generation.', 'uibms-seo' ); ?></p>
                <?php if ( !empty( $options['llms_enabled'] ) ) : ?>
                    <p><a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View llms.txt', 'uibms-seo' ); ?></a></p>
                <?php endif; ?>
            </td></tr>
        </table>
    </section>
    <?php
}
