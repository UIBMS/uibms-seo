<?php
/**
 * Migration module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

const MIGRATION_BATCH = 40;

/**
 * Migration empty counts.
 *
 * @return array
 */
function migration_empty_counts(): array {
    return array('objects' => 0, 'mapped' => array(), 'preserved' => array(), 'imported' => array(), 'unsupported' => array(), 'failed' => 0);
}

/**
 * Migration count.
 *
 * @param array  $counts Counts.
 * @param string $bucket Bucket.
 * @param string $key    Key.
 */
function migration_count( array &$counts, string $bucket, string $key ): void {
    // Limit report size even if another plugin has created arbitrary source keys.
    if ( !isset( $counts[$bucket][$key] ) && count( $counts[$bucket] ) >= 80 ) {
        $key = 'Other source fields';
    }
    $counts[$bucket][$key] = ( $counts[$bucket][$key] ?? 0 ) + 1;
}

/**
 * Migration source fields.
 *
 * @param string $kind Kind.
 * @return array
 */
function migration_source_fields( string $kind ): array {
    $map = array(
        'rank_math_title' => '_uibms_seo_title',
        'rank_math_description' => '_uibms_seo_description',
        'rank_math_canonical_url' => '_uibms_seo_canonical',
    );
    if ( 'post' === $kind ) {
        $map += array(
            'rank_math_facebook_title' => '_uibms_seo_social_title',
            'rank_math_facebook_description' => '_uibms_seo_social_description',
        );
    }
    return $map;
}

/**
 * Migration literal.
 *
 * @param mixed  $value Value.
 * @param string $kind  Kind.
 * @return string|null
 */
function migration_literal( $value, string $kind ): ?string {
    if ( !is_string( $value ) || trim( $value ) === '' ) {
        return null;
    }
    // Never import a Rank Math replacement variable as literal metadata.
    if ( preg_match( '/%[A-Za-z_][A-Za-z0-9_]*(?:\([^%]*\))?%/', $value ) ) {
        return null;
    }
    $clean = sanitize_value( $kind, $value );
    if ( !is_string( $clean ) || '' === $clean ) {
        return null;
    }
    // No silent loss of malformed URL or HTML-bearing values.
    if ( 'url' === $kind && trim( $value ) !== $clean ) {
        return null;
    }
    return $clean;
}

/**
 * Migration robot values.
 *
 * @param mixed $value Value.
 * @return array
 */
function migration_robot_values( $value ): array {
    $result = array('values' => array(), 'unsupported' => false);
    if ( !is_array( $value ) ) {
        if ( '' === $value || null === $value ) {
            return $result;
        }
        // Some installations store a comma-separated scalar.
        if ( !is_string( $value ) ) {
            $result['unsupported'] = true;
            return $result;
        }
        $value = explode( ',', $value );
    }
    foreach ( $value as $directive ) {
        if ( !is_string( $directive ) ) {
            $result['unsupported'] = true;
            continue;
        }
        $directive = strtolower( trim( $directive ) );
        if ( 'noindex' === $directive ) {
            $result['values']['_uibms_seo_index'] = 'noindex';
        } elseif ( 'nofollow' === $directive ) {
            $result['values']['_uibms_seo_follow'] = 'nofollow';
        } elseif ( '' !== $directive ) {
            // Explicit index/follow and other directives cannot be copied
            // safely into an inherit-or-restrict model.
            $result['unsupported'] = true;
        }
    }
    return $result;
}

/**
 * Migration nonempty.
 *
 * @param mixed $value Value.
 * @return bool
 */
function migration_nonempty( $value ): bool {
    return '' !== $value && null !== $value && false !== $value && array() !== $value && '0' !== $value && 0 !== $value;
}

/**
 * Migration plan.
 *
 * @param string $kind Kind.
 * @param int    $id   Id.
 * @return array
 */
function migration_plan( string $kind, int $id ): array {
    $source = get_metadata( $kind, $id );
    $fields = 'post' === $kind ? fields() : term_fields();
    $values = array();
    $unsupported = array();
    $handled = array();
    $read = static function ( string $key ) use ( $source, &$unsupported, &$handled ) {
        $handled[$key] = true;
        if ( !isset( $source[$key] ) || !is_array( $source[$key] ) ) {
            return null;
        }
        if ( count( $source[$key] ) !== 1 ) {
            $unsupported[$key] = true;
            return null;
        }
        return maybe_unserialize( $source[$key][0] );
    };
    foreach ( migration_source_fields( $kind ) as $from => $to ) {
        $value = $read( $from );
        if ( !migration_nonempty( $value ) ) {
            continue;
        }
        $clean = migration_literal( $value, $fields[$to] );
        if ( null === $clean ) {
            $unsupported[$from] = true;
        } else {
            $values[$to] = $clean;
        }
    }
    $robots = migration_robot_values( $read( 'rank_math_robots' ) );
    $values += $robots['values'];
    if ( $robots['unsupported'] ) {
        $unsupported['rank_math_robots (partially or not mapped)'] = true;
    }
    if ( 'post' === $kind ) {
        $image_id = $read( 'rank_math_facebook_image_id' );
        $image_url = $read( 'rank_math_facebook_image' );
        $id_value = is_scalar( $image_id ) && ctype_digit( (string) $image_id ) ? (int) $image_id : 0;
        if ( !$id_value && is_string( $image_url ) && absolute_url( $image_url ) ) {
            $id_value = (int) attachment_url_to_postid( $image_url );
        }
        if ( $id_value || migration_nonempty( $image_id ) || migration_nonempty( $image_url ) ) {
            $actual = $id_value ? wp_get_attachment_url( $id_value ) : false;
            if ( $id_value && wp_attachment_is_image( $id_value ) && $actual
                && ( !migration_nonempty( $image_url ) || $image_url === $actual ) ) {
                $values['_uibms_seo_social_image'] = $id_value;
            } else {
                $unsupported['rank_math_facebook_image (not a matching local attachment)'] = true;
            }
        }
        // There is one shared social configuration in UIBMS SEO.
        // Independent Twitter fields and card/overlay settings are reported.
    }
    foreach ( $source as $key => $raw ) {
        if ( !str_starts_with( $key, 'rank_math_' ) || isset( $handled[$key] ) ) {
            continue;
        }
        foreach ( (array) $raw as $value ) {
            if ( migration_nonempty( maybe_unserialize( $value ) ) ) {
                $unsupported[$key] = true;
                break;
            }
        }
    }
    return array('values' => $values, 'unsupported' => array_keys( $unsupported ));
}

/**
 * Migration eligible.
 *
 * @param string $kind Kind.
 * @param int    $id   Id.
 * @return bool
 */
function migration_eligible( string $kind, int $id ): bool {
    if ( 'post' === $kind ) {
        $post = get_post( $id );
        return $post instanceof \WP_Post && eligible_type( $post->post_type )
            && !in_array( $post->post_status, array('auto-draft', 'trash', 'inherit'), true )
            && current_user_can( 'edit_post', $id );
    }
    $term = get_term( $id );
    return $term instanceof \WP_Term && eligible_taxonomy( $term->taxonomy ) && current_user_can( 'edit_term', $id );
}

/**
 * Migration ids.
 *
 * @param string $kind   Kind.
 * @param int    $cursor Cursor.
 * @return array
 *
 * @throws \RuntimeException When migration state or query fails.
 */
function migration_ids( string $kind, int $cursor ): array {
    global $wpdb;
    // Cursor-based enumeration of only objects with Rank Math metadata.
    // The table and column names are selected exclusively from WP internals.
    $table = 'post' === $kind ? $wpdb->postmeta : $wpdb->termmeta;
    $column = 'post' === $kind ? 'post_id' : 'term_id';
    // Read live migration source data; caching could omit recent changes.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live cursor scan of Rank Math metadata.
    $ids = $wpdb->get_col(
        $wpdb->prepare(
            'SELECT DISTINCT %i FROM %i WHERE %i > %d AND meta_key LIKE %s ORDER BY %i ASC LIMIT %d',
            $column,
            $table,
            $column,
            $cursor,
            $wpdb->esc_like( 'rank_math_' ) . '%',
            $column,
            MIGRATION_BATCH
        )
    );
    if ( $wpdb->last_error ) {
        throw new \RuntimeException( 'Source metadata could not be enumerated.' );
    }
    return array_map( 'intval', $ids );
}

/**
 * Migration global warnings.
 *
 * @return array
 */
function migration_global_warnings(): array {
    global $wpdb;
    $warnings = array();
    foreach ( array('rank-math-options-titles', 'rank-math-options-general', 'rank-math-options-sitemap', 'rank_math_modules') as $name ) {
        if ( get_option( $name, false ) !== false ) {
            $warnings[$name] = __( 'Global settings present; not imported. Review templates, indexing defaults, sitemap exclusions, verification and identity before switching.', 'uibms-seo' );
        }
    }
    $table = $wpdb->prefix . 'rank_math_redirections';
    if ( preg_match( '/^[A-Za-z0-9_]+$/D', $table ) ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live table existence check for Rank Math redirects.
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
        if ( $exists === $table ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live count of Rank Math redirect records.
            $total = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
            $warnings['redirects'] = null === $total
                ? __( 'Rank Math redirect table detected; count unavailable. Verify all redirects separately.', 'uibms-seo' )
                /* translators: %d: total number of Rank Math redirect records detected. */
                : sprintf( __( '%d Rank Math redirect records detected (including inactive records). No redirects are imported. Preserve required redirects independently before switching.', 'uibms-seo' ), (int) $total );
        } elseif ( $wpdb->last_error ) {
            $warnings['redirects'] = __( 'Redirect table inspection failed. Verify redirects manually.', 'uibms-seo' );
        }
    }
    return $warnings;
}

/**
 * Migration step.
 *
 * @param array $state State.
 * @param bool  $write Write.
 * @return array
 *
 * @throws \RuntimeException When migration state or query fails.
 */
function migration_step( array $state, bool $write ): array {
    // A competing SEO plugin or an explicitly paused output state is required.
    // This also prevents optional IndexNow from notifying during an import.
    if ( $write && output_enabled() ) {
        throw new \RuntimeException( 'Pause UIBMS SEO output in Settings and save before importing.' );
    }
    $kind = $state['kind'];
    $ids = migration_ids( $kind, (int) $state['cursor'] );
    foreach ( $ids as $id ) {
        $state['cursor'] = $id;
        ++$state['counts']['objects'];
        if ( !migration_eligible( $kind, $id ) ) {
            migration_count( $state['counts'], 'unsupported', 'Ineligible or inaccessible object' );
            continue;
        }
        $plan = migration_plan( $kind, $id );
        foreach ( $plan['unsupported'] as $key ) {
            migration_count( $state['counts'], 'unsupported', $key );
        }
        foreach ( $plan['values'] as $key => $value ) {
            if ( metadata_exists( $kind, $id, $key ) ) {
                migration_count( $state['counts'], 'preserved', $key );
                continue;
            }
            migration_count( $state['counts'], 'mapped', $key );
            if ( !$write ) {
                continue;
            }
            // Never update or delete existing values, including explicit empty
            // values. Native unique-add prevents repeated sequential imports.
            if ( output_enabled() ) {
                throw new \RuntimeException( 'Output became active. Pause it before continuing.' );
            }
            $saved = add_metadata( $kind, $id, $key, is_string( $value ) ? wp_slash( $value ) : $value, true );
            if ( $saved ) {
                migration_count( $state['counts'], 'imported', $key );
            } elseif ( metadata_exists( $kind, $id, $key ) ) {
                migration_count( $state['counts'], 'preserved', $key );
            } else {
                ++$state['counts']['failed'];
            }
        }
    }
    if ( count( $ids ) < MIGRATION_BATCH ) {
        if ( 'post' === $kind ) {
            $state['kind'] = 'term';
            $state['cursor'] = 0;
        } else {
            $state['phase'] = $write ? 'imported' : 'scanned';
        }
    }
    return $state;
}

/**
 * Migration transient.
 *
 * @return string
 */
function migration_transient(): string {
    return 'uibms_seo_migration_' . get_current_user_id();
}

/**
 * Migration initial.
 *
 * @param string $phase Phase.
 * @return array
 */
function migration_initial( string $phase ): array {
    return array(
        'phase' => $phase,
        'token' => wp_generate_uuid4(),
        'kind' => 'post',
        'cursor' => 0,
        'counts' => migration_empty_counts(),
        'warnings' => migration_global_warnings(),
    );
}

/**
 * Migration ajax.
 *
 * @throws \RuntimeException When migration state or query fails.
 */
function migration_ajax(): void {
    if ( !current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array('message' => __( 'Permission denied.', 'uibms-seo' )), 403 );
    }
    check_ajax_referer( 'uibms_seo_migration', 'nonce' );
    $command = isset( $_POST['command'] ) && is_string( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : '';
    $token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
    $state = get_transient( migration_transient() );
    try {
        if ( 'scan_start' === $command ) {
            $state = migration_initial( 'scanning' );
        } elseif ( !is_array( $state ) || !hash_equals( (string) ( $state['token'] ?? '' ), $token ) ) {
            throw new \RuntimeException( 'Scan expired or changed. Start a new scan.' );
        } elseif ( 'scan_next' === $command && 'scanning' === $state['phase'] ) {
            $state = migration_step( $state, false );
        } elseif ( 'import_start' === $command && 'scanned' === $state['phase'] ) {
            if ( output_enabled() || ( !isset( $_POST['confirmed'] ) || !is_string( $_POST['confirmed'] ) || sanitize_text_field( wp_unslash( $_POST['confirmed'] ) ) !== '1' ) ) {
                throw new \RuntimeException( 'Confirm the scan and pause UIBMS SEO output before importing.' );
            }
            $state = migration_initial( 'importing' );
        } elseif ( 'import_next' === $command && 'importing' === $state['phase'] ) {
            $state = migration_step( $state, true );
        } else {
            throw new \RuntimeException( 'Invalid migration step. Start a new scan.' );
        }
        // Only bounded report counters and cursor are stored, no source data.
        set_transient( migration_transient(), $state, HOUR_IN_SECONDS );
        wp_send_json_success( $state );
    } catch ( \RuntimeException $error ) {
        wp_send_json_error( array('message' => $error->getMessage()), 409 );
    }
}

/**
 * Migration section.
 */
function migration_section(): void {
    ?>
    <section class="uibms-seo-section uibms-seo-migration" id="uibms-panel-migration" role="tabpanel" aria-labelledby="uibms-tab-migration" data-uibms-tab-panel="migration" data-uibms-migration data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'uibms_seo_migration' ) ); ?>">
        <div class="uibms-seo-section-head">
            <h2><?php esc_html_e( 'Migration', 'uibms-seo' ); ?></h2>
        </div>
        <p><?php esc_html_e( 'Rank Math — essential metadata only. Scan existing data without changing it. Import missing UIBMS values only; original source data is preserved.', 'uibms-seo' ); ?></p>
        <p class="description"><?php esc_html_e( 'Global templates, complex schema, redirects, separate platform overrides and unsupported robots directives are not fully transferable. Review the report and preserve existing SEO behavior before switching. The importer never deactivates another plugin or enables UIBMS output.', 'uibms-seo' ); ?></p>
        <p><button type="button" class="button" data-uibms-scan><?php esc_html_e( 'Scan Rank Math data', 'uibms-seo' ); ?></button></p>
        <p role="status" aria-live="polite" data-uibms-migration-status></p>
        <div data-uibms-migration-report hidden></div>
        <div data-uibms-migration-confirm hidden>
            <p><label><input type="checkbox" data-uibms-confirm> <?php esc_html_e( 'I reviewed the report and understand unsupported settings and redirects must be verified separately.', 'uibms-seo' ); ?></label></p>
            <p><button type="button" class="button" data-uibms-import disabled><?php esc_html_e( 'Import missing metadata', 'uibms-seo' ); ?></button></p>
        </div>
    </section>
    <?php
}

/**
 * Register migration hooks.
 */
function register_migration_hooks(): void {
    if ( is_admin() ) {
        add_action( 'wp_ajax_uibms_seo_migration', __NAMESPACE__ . '\migration_ajax' );
    }
}
