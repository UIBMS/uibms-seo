<?php
/**
 * Indexnow module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';
const INDEXNOW_QUEUE_LIMIT = 250;
const INDEXNOW_BATCH_LIMIT = 25;

/**
 * Indexnow key value.
 *
 * @param mixed $key Key.
 * @return string
 */
function indexnow_key_value( $key ): string {
    return is_string( $key ) && preg_match( '/^[A-Za-z0-9-]{8,128}$/D', $key ) ? $key : '';
}

/**
 * Indexnow key.
 *
 * @return string
 */
function indexnow_key(): string {
    return indexnow_key_value( settings()['indexnow_key'] ?? '' );
}

/**
 * Indexnow active.
 *
 * @return bool
 */
function indexnow_active(): bool {
    return !empty( settings()['indexnow_enabled'] ) && indexnow_key() !== '' && discovery_active();
}

/**
 * Indexnow state.
 *
 * @return array
 */
function indexnow_state(): array {
    $stored = get_option( INDEXNOW_STATE, array() );
    return array_replace(
        array(
            'queue' => array(),
            'recent' => array(),
            'last' => array(),
            'not_before' => 0,
            'dropped' => 0,
        ),
        is_array( $stored ) ? $stored : array()
    );
}

/**
 * Use a short, site-scoped database advisory mutex for the native option queue. No custom tables, filesystem locks or external dependency. MySQL/MariaDB release advisory locks when their connection closes, even after a fatal error.
 *
 * @param string   $scope    Scope.
 * @param callable $callback Callback.
 * @return bool
 */
function indexnow_lock( string $scope, callable $callback ): bool {
    global $wpdb;
    $name = 'uibms-seo-' . md5( DB_NAME . ':' . $wpdb->prefix . ':' . $scope );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- MySQL advisory lock cannot be cached.
    if ( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) !== '1' ) {
        return false;
    }
    try {
        $callback();
    } finally {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- MySQL advisory lock release.
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
    }
    return true;
}

/**
 * Indexnow refresh policy.
 */
function indexnow_refresh_policy(): void {
    // WordPress caches autoloaded options together. Refresh both cache paths
    // after a transport call or when taking the short queue mutex.
    foreach ( array(SETTINGS_KEY, 'blog_public', 'alloptions', 'notoptions') as $key ) {
        wp_cache_delete( $key, 'options' );
    }
}

/**
 * Indexnow change state.
 *
 * @param callable $change       Change.
 * @param string   $expected_key Expected key.
 * @return bool
 */
function indexnow_change_state( callable $change, string $expected_key ): bool {
    return indexnow_lock(
        'queue',
        static function () use ( $change, $expected_key ) {
            indexnow_refresh_policy();
            // Do not recreate state after a disable/privacy change or apply an
            // old worker's acknowledgement to a queue belonging to a rotated key.
            if ( !indexnow_active() || '' === $expected_key || !hash_equals( $expected_key, indexnow_key() ) ) {
                return;
            }
            // Refresh the small non-autoloaded option after obtaining the mutex.
            wp_cache_delete( INDEXNOW_STATE, 'options' );
            $state = indexnow_state();
            $change( $state );
            update_option( INDEXNOW_STATE, $state, false );
        }
    );
}

/**
 * Indexnow schedule.
 *
 * @param int $when When.
 */
function indexnow_schedule( int $when = 0 ): void {
    if ( !indexnow_active() || wp_next_scheduled( INDEXNOW_HOOK ) ) {
        return;
    }
    $state = indexnow_state();
    if ( empty( $state['queue'] ) ) {
        return;
    }
    wp_schedule_single_event( max( time() + 120, $when, (int) $state['not_before'] ), INDEXNOW_HOOK );
}

/**
 * Indexnow fingerprint.
 *
 * @param \WP_Post $post Post.
 * @param string   $url  Url.
 * @return string
 */
function indexnow_fingerprint( \WP_Post $post, string $url ): string {
    $meta = array();
    foreach ( fields() as $key => $kind ) {
        $meta[$key] = get_post_meta( $post->ID, $key, true );
    }
    $meta['_thumbnail_id'] = get_post_thumbnail_id( $post );
    return hash( 'sha256', wp_json_encode( array($url, $post->post_title, $post->post_excerpt, $post->post_content, $post->post_name, $post->post_parent, $post->post_author, $meta) ) );
}

/**
 * Indexnow enqueue.
 *
 * @param int    $id          Id.
 * @param string $url         Url.
 * @param string $kind        Kind.
 * @param string $fingerprint Fingerprint.
 */
function indexnow_enqueue( int $id, string $url, string $kind, string $fingerprint ): void {
    if ( !indexnow_active() || discovery_url( $url ) !== $url || !in_array( $kind, array('changed', 'retired'), true ) ) {
        return;
    }
    $key = indexnow_key();
    $hash = hash( 'sha256', $url );
    $now = time();
    $change = static function ( array &$state ) use ( $hash, $id, $url, $kind, $fingerprint, $now ) {
        $old = $state['queue'][$hash] ?? array();
        $recent = $state['recent'][$hash] ?? array();
        if ( ( $old['fingerprint'] ?? '' ) === $fingerprint && ( $old['kind'] ?? '' ) === $kind ) {
            return;
        }
        // Recent accepted identical content does not need another notification.
        if ( !$old && ( $recent['fingerprint'] ?? '' ) === $fingerprint && ( $recent['kind'] ?? '' ) === $kind
            && $now - (int) ( $recent['time'] ?? 0 ) < DAY_IN_SECONDS ) {
            return;
        }
        unset( $state['queue'][$hash] );
        $state['queue'][$hash] = array(
            'id' => $id, 'url' => $url, 'kind' => $kind, 'fingerprint' => $fingerprint,
            'token' => wp_generate_uuid4(), 'created' => $now, 'attempts' => 0,
        );
        $queue_count = count( $state['queue'] );
        while ( $queue_count > INDEXNOW_QUEUE_LIMIT ) {
            array_shift( $state['queue'] );
            ++$state['dropped'];
            --$queue_count;
        }
    };
    // Small bounded contention retry only on content mutations, never while
    // rendering HTML or discovery files. The queue is best-effort.
    for ( $i = 0; $i < 3; $i++ ) {
        if ( indexnow_change_state( $change, $key ) ) {
            indexnow_schedule();
            return;
        }
        usleep( 10000 );
    }
}

/**
 * Indexnow previous.
 *
 * @param int        $id    Id.
 * @param array|null $value Value.
 * @param bool       $take  Take.
 * @return array|null
 */
function indexnow_previous( int $id, ?array $value = null, bool $take = false ): ?array {
    static $previous = array();
    if ( null !== $value ) {
        $previous[$id] = $value;
        return $value;
    }
    $result = $previous[$id] ?? null;
    if ( $take ) {
        unset( $previous[$id] );
    }
    return $result;
}

/**
 * Indexnow capture before.
 *
 * @param int $id Id.
 */
function indexnow_capture_before( int $id ): void {
    if ( !indexnow_active() ) {
        return;
    }
    indexnow_previous( $id, null, true );
    $post = get_post( $id );
    $url = discovery_post_url( $post );
    if ( $url ) {
        indexnow_previous( $id, array('url' => $url, 'fingerprint' => indexnow_fingerprint( $post, $url )) );
    }
}

/**
 * Indexnow after post.
 *
 * @param int      $id   Id.
 * @param \WP_Post $post Post.
 */
function indexnow_after_post( int $id, \WP_Post $post ): void {
    if ( !indexnow_active() || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
        return;
    }
    $old = indexnow_previous( $id, null, true );
    $url = discovery_post_url( $post );
    if ( $url ) {
        $fingerprint = indexnow_fingerprint( $post, $url );
        if ( !$old || $old['url'] !== $url || $old['fingerprint'] !== $fingerprint ) {
            indexnow_enqueue( $id, $url, 'changed', $fingerprint );
        }
    }
    // Old public addresses only. Never queue a new private/protected URL or
    // a visibility downgrade to private/draft/password-protected content.
    if ( $old && $old['url'] !== $url && ( 'trash' === $post->post_status || '' !== $url ) ) {
        indexnow_enqueue( $id, $old['url'], 'retired', hash( 'sha256', 'retired:' . $old['url'] ) );
    }
}

/**
 * Indexnow before delete.
 *
 * @param int $id Id.
 */
function indexnow_before_delete( int $id ): void {
    indexnow_capture_before( $id );
}

/**
 * Indexnow after delete.
 *
 * @param int $id Id.
 */
function indexnow_after_delete( int $id ): void {
    $old = indexnow_previous( $id, null, true );
    if ( $old && indexnow_active() ) {
        indexnow_enqueue( $id, $old['url'], 'retired', hash( 'sha256', 'retired:' . $old['url'] ) );
    }
}

/**
 * Indexnow meta changed.
 *
 * @param mixed  $meta_id Meta id.
 * @param int    $id      Id.
 * @param string $key     Key.
 */
function indexnow_meta_changed( $meta_id, int $id, string $key ): void {
    if ( ( !str_starts_with( $key, '_uibms_seo_' ) && '_thumbnail_id' !== $key ) || !indexnow_active()
        || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
        return;
    }
    $post = get_post( $id );
    $url = discovery_post_url( $post );
    if ( $url ) {
        indexnow_enqueue( $id, $url, 'changed', indexnow_fingerprint( $post, $url ) );
    }
}

/**
 * Indexnow robots url.
 *
 * @return string
 */
function indexnow_robots_url(): string {
    $home = wp_parse_url( home_url( '/' ) );
    if ( !is_array( $home ) || empty( $home['scheme'] ) || empty( $home['host'] ) ) {
        return '';
    }
    $host = $home['host'];
    return $home['scheme'] . '://' . $host . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . '/robots.txt';
}

/**
 * Indexnow fetch.
 *
 * @param string $url   Url.
 * @param int    $limit Limit.
 */
function indexnow_fetch( string $url, int $limit ) {
    return wp_safe_remote_get(
        $url,
        array(
            'timeout' => 5,
            'redirection' => 0,
            'limit_response_size' => $limit,
            'headers' => array( 'Accept' => 'text/plain, */*;q=0.1' ),
        )
    );
}

/**
 * Indexnow preflight.
 *
 * @return array
 */
function indexnow_preflight(): array {
    $key = indexnow_key();
    $location = home_url( '/' . $key . '.txt' );
    if ( !indexnow_active() || !$key || !discovery_url( $location ) ) {
        return array('error' => 'key_unavailable');
    }
    // Same-origin verification takes place only inside the opt-in worker.
    $response = indexnow_fetch( $location, 512 );
    if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200
        || wp_remote_retrieve_body( $response ) !== $key ) {
        return array('error' => 'key_unreachable');
    }
    $robots_url = indexnow_robots_url();
    if ( !$robots_url ) {
        return array('error' => 'robots_unavailable');
    }
    $response = indexnow_fetch( $robots_url, 500 * 1024 + 1 );
    if ( is_wp_error( $response ) ) {
        return array('error' => 'robots_unavailable');
    }
    $status = (int) wp_remote_retrieve_response_code( $response );
    $robots = in_array( $status, array(404, 410), true ) ? '' : wp_remote_retrieve_body( $response );
    if ( ( !in_array( $status, array(200, 404, 410), true ) ) || robots_groups( $robots ) === null ) {
        return array('error' => 'robots_unavailable');
    }
    $agents = array('bingbot', 'YandexBot');
    if ( robots_disallows_url( $robots, $location, $agents ) ) {
        return array('error' => 'key_blocked');
    }
    return array('key' => $key, 'location' => $location, 'robots' => $robots);
}

/**
 * Indexnow candidate.
 *
 * @param array $item Item.
 * @return bool
 */
function indexnow_candidate( array $item ): bool {
    $url = discovery_url( $item['url'] ?? '' );
    if ( !$url || $url !== $item['url'] || time() - (int) ( $item['created'] ?? 0 ) > DAY_IN_SECONDS ) {
        return false;
    }
    $id = (int) ( $item['id'] ?? 0 );
    $post = $id > 0 ? get_post( $id ) : null;
    if ( 'changed' === ( $item['kind'] ?? '' ) ) {
        return discovery_post_url( $post ) === $url;
    }
    if ( 'retired' !== ( $item['kind'] ?? '' ) ) {
        return false;
    }
    if ( $post && ( '' !== $post->post_password || !in_array( $post->post_status, array('publish', 'trash'), true ) ) ) {
        return false;
    }
    $current = $post ? discovery_post_url( $post ) : '';
    if ( $post && 'publish' === $post->post_status && ( !$current || $current === $url ) ) {
        return false;
    }
    // Do not notify about a URL that has been reassigned to another post.
    $resolved = url_to_postid( $url );
    return !$resolved || $resolved === $id;
}

/**
 * Indexnow retired verified.
 *
 * @param array $item Item.
 * @return bool
 */
function indexnow_retired_verified( array $item ): bool {
    // Deletion and move notifications need an actual old public URL which
    // now returns 404/410 or redirects to that post's new eligible address.
    // Do not follow redirects or disclose unexpected/private destinations.
    $response = wp_safe_remote_head( $item['url'], array('timeout' => 3, 'redirection' => 0) );
    if ( is_wp_error( $response ) ) {
        return false;
    }
    $status = (int) wp_remote_retrieve_response_code( $response );
    if ( in_array( $status, array(404, 410), true ) ) {
        return true;
    }
    if ( !in_array( $status, array(301, 302, 307, 308), true ) ) {
        return false;
    }
    $destination = wp_remote_retrieve_header( $response, 'location' );
    $post = get_post( (int) $item['id'] );
    $current = discovery_post_url( $post );
    return '' !== $current && is_string( $destination ) && discovery_url( $destination ) === $current;
}

/**
 * Indexnow retry delay.
 *
 * @param int   $attempt  Attempt.
 * @param mixed $response Response.
 * @return int
 */
function indexnow_retry_delay( int $attempt, $response = null ): int {
    $delay = array(600, 1800, 3600)[min( 2, max( 0, $attempt ) )];
    if ( is_array( $response ) ) {
        $retry = wp_remote_retrieve_header( $response, 'retry-after' );
        if ( is_string( $retry ) && '' !== $retry ) {
            $seconds = ctype_digit( $retry ) ? (int) $retry : (int) strtotime( $retry ) - time();
            $delay = max( $delay, min( DAY_IN_SECONDS, max( 0, $seconds ) ) );
        }
    }
    return $delay;
}

/**
 * Reconcile a worker snapshot under the short queue mutex. A concurrent
 * edit replaces the token; never remove a newer queued edit by accident.
 *
 * @param array  $snapshot   Queued items snapshot processed by the worker.
 * @param array  $accepted   Items accepted by the IndexNow endpoint.
 * @param array  $skipped    Items skipped as ineligible.
 * @param array  $retry      Items eligible for retry.
 * @param string $status     Result status string.
 * @param int    $delay      Backoff delay in seconds.
 * @param string $worker_key Key generation active when the worker started.
 */
function indexnow_finish( array $snapshot, array $accepted, array $skipped, array $retry, string $status, int $delay, string $worker_key ): void {
    $change = static function ( array &$state ) use ( $snapshot, $accepted, $skipped, $retry, $status, $delay ) {
        $now = time();
        foreach ( $snapshot as $hash => $item ) {
            $current = $state['queue'][$hash] ?? array();
            if ( ( $current['token'] ?? '' ) !== ( $item['token'] ?? '' ) ) {
                continue;
            }
            if ( isset( $retry[$hash] ) && (int) $current['attempts'] < 2 && $now - (int) $current['created'] < DAY_IN_SECONDS ) {
                ++$state['queue'][$hash]['attempts'];
                continue;
            }
            unset( $state['queue'][$hash] );
            if ( isset( $accepted[$hash] ) ) {
                unset( $state['recent'][$hash] );
                $state['recent'][$hash] = array('fingerprint' => $item['fingerprint'], 'kind' => $item['kind'], 'time' => $now);
            } elseif ( !isset( $skipped[$hash] ) ) {
                ++$state['dropped'];
            }
        }
        $recent_count = count( $state['recent'] );
        while ( $recent_count > INDEXNOW_QUEUE_LIMIT ) {
            array_shift( $state['recent'] );
            --$recent_count;
        }
        $state['last'] = array('time' => $now, 'status' => $status, 'accepted' => count( $accepted ), 'skipped' => count( $skipped ));
        $state['not_before'] = $state['queue'] && $delay > 0 ? $now + $delay : 0;
    };
    for ( $i = 0; $i < 3; $i++ ) {
        if ( indexnow_change_state( $change, $worker_key ) ) {
            break;
        }
        usleep( 10000 );
    }
    indexnow_schedule( time() + $delay );
}

/**
 * Indexnow dispatch.
 */
function indexnow_dispatch(): void {
    // Even if a third party invokes the action manually during a page request,
    // the external transport cannot run outside a WordPress cron context.
    if ( !wp_doing_cron() ) {
        return;
    }
    if ( !indexnow_active() ) {
        indexnow_clear_pending();
        return;
    }
    $locked = indexnow_lock(
        'worker',
        static function () {
            indexnow_refresh_policy();
            if ( !indexnow_active() ) {
                return;
            }
            $worker_key = indexnow_key();
            wp_cache_delete( INDEXNOW_STATE, 'options' );
            $state = indexnow_state();
            if ( empty( $state['queue'] ) ) {
                return;
            }
            if ( (int) $state['not_before'] > time() ) {
                indexnow_schedule( (int) $state['not_before'] );
                return;
            }
            $snapshot = array_slice( $state['queue'], 0, INDEXNOW_BATCH_LIMIT, true );
            $candidates = array();
            $skipped = array();
            foreach ( $snapshot as $hash => $item ) {
                if ( indexnow_candidate( $item ) ) {
                    $candidates[$hash] = $item;
                } else {
                    $skipped[$hash] = $item;
                }
            }
            if ( !$candidates ) {
                indexnow_finish( $snapshot, array(), $skipped, array(), 'no_eligible_urls', 0, $worker_key );
                return;
            }
            $preflight = indexnow_preflight();
            if ( !empty( $preflight['error'] ) ) {
                $attempt = max( array_column( $candidates, 'attempts' ) );
                indexnow_finish( $snapshot, array(), $skipped, $candidates, $preflight['error'], indexnow_retry_delay( (int) $attempt ), $worker_key );
                return;
            }
            $send = array();
            $deferred = array();
            $retired_count = 0;
            foreach ( $candidates as $hash => $item ) {
                if ( !indexnow_candidate( $item ) || robots_disallows_url( $preflight['robots'], $item['url'], array('bingbot', 'YandexBot') ) ) {
                    $skipped[$hash] = $item;
                    continue;
                }
                if ( 'retired' === $item['kind'] ) {
                    if ( $retired_count >= 5 ) {
                        // Bound optional same-origin HEAD requests per worker.
                        $deferred[$hash] = $item;
                        continue;
                    }
                    ++$retired_count;
                    if ( !indexnow_retired_verified( $item ) ) {
                        $skipped[$hash] = $item;
                        continue;
                    }
                }
                $send[$hash] = $item;
            }
            foreach ( $deferred as $hash => $item ) {
                unset( $snapshot[$hash] );
            }
            if ( !$send ) {
                indexnow_finish( $snapshot, array(), $skipped, array(), 'no_eligible_urls', 0, $worker_key );
                return;
            }
            // A setting or privacy change while preflighting cancels submission.
            indexnow_refresh_policy();
            if ( !indexnow_active() || indexnow_key() !== $preflight['key'] || $worker_key !== $preflight['key'] ) {
                // The settings/visibility hook owns clearing old state. Never
                // discard a replacement queue from a new key generation here.
                return;
            }
            // Re-read post and metadata caches after potentially slow preflight
            // requests; avoid sending content that changed eligibility meanwhile.
            foreach ( $send as $hash => $item ) {
                wp_cache_delete( (int) $item['id'], 'posts' );
                wp_cache_delete( (int) $item['id'], 'post_meta' );
                if ( !indexnow_candidate( $item ) ) {
                    $skipped[$hash] = $item;
                    unset( $send[$hash] );
                }
            }
            if ( !$send ) {
                indexnow_finish( $snapshot, array(), $skipped, array(), 'no_eligible_urls', 0, $worker_key );
                return;
            }
            $host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
            $payload = wp_json_encode(
                array(
                    'host' => $host,
                    'key' => $preflight['key'],
                    'keyLocation' => $preflight['location'],
                    'urlList' => array_values( array_column( $send, 'url' ) ),
                )
            );
            if ( !is_string( $payload ) || !$host ) {
                indexnow_finish( $snapshot, array(), $skipped, array(), 'invalid_payload', 0, $worker_key );
                return;
            }
            $response = wp_safe_remote_post(
                INDEXNOW_ENDPOINT,
                array(
                    'timeout' => 8,
                    'redirection' => 0,
                    'limit_response_size' => 1024,
                    'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
                    'body' => $payload,
                )
            );
            $code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
            if ( in_array( $code, array(200, 202), true ) ) {
                indexnow_finish( $snapshot, $send, $skipped, array(), (string) $code, 0, $worker_key );
            } elseif ( 0 === $code || 429 === $code || $code >= 500 ) {
                $attempt = max( array_column( $send, 'attempts' ) );
                indexnow_finish(
                    $snapshot,
                    array(),
                    $skipped,
                    $send,
                    $code ? (string) $code : 'network_error',
                    indexnow_retry_delay( (int) $attempt, $response ),
                    $worker_key
                );
            } else {
                // Permanent protocol errors require owner review, not a retry loop.
                indexnow_finish( $snapshot, array(), $skipped, array(), (string) $code, 0, $worker_key );
            }
        }
    );
    if ( !$locked ) {
        indexnow_schedule( time() + 300 );
    }
}

/**
 * Indexnow clear pending.
 */
function indexnow_clear_pending(): void {
    wp_clear_scheduled_hook( INDEXNOW_HOOK );
    for ( $i = 0; $i < 3; $i++ ) {
        $cleared = indexnow_lock(
            'queue',
            static function () {
                wp_cache_delete( INDEXNOW_STATE, 'options' );
                delete_option( INDEXNOW_STATE );
            }
        );
        if ( $cleared ) {
            break;
        }
        usleep( 10000 );
    }
}

/**
 * Indexnow settings changed.
 *
 * @param mixed $old       Old.
 * @param mixed $new_value New value.
 */
function indexnow_settings_changed( $old, $new_value ): void {
    $old = is_array( $old ) ? $old : array();
    $new_value = is_array( $new_value ) ? $new_value : array();
    $was_enabled = !empty( $old['indexnow_enabled'] );
    $is_enabled = !empty( $new_value['indexnow_enabled'] ) && !empty( $new_value['output_enabled'] );
    if ( ( $was_enabled && ( !$is_enabled || empty( $old['output_enabled'] ) || ( $old['indexnow_key'] ?? '' ) !== ( $new_value['indexnow_key'] ?? '' ) ) )
        || ( !$was_enabled && $is_enabled && get_option( INDEXNOW_STATE, false ) !== false ) ) {
        indexnow_clear_pending();
    }
}

/**
 * Indexnow privacy changed.
 *
 * @param mixed $old       Old.
 * @param mixed $new_value New value.
 */
function indexnow_privacy_changed( $old, $new_value ): void {
    if ( !$new_value && ( !empty( settings()['indexnow_enabled'] ) || get_option( INDEXNOW_STATE, false ) !== false ) ) {
        indexnow_clear_pending();
    }
}

/**
 * Register indexnow content hooks.
 */
function register_indexnow_content_hooks(): void {
    if ( !indexnow_active() ) {
        return;
    }
    add_action( 'pre_post_update', __NAMESPACE__ . '\indexnow_capture_before', 10, 1 );
    add_action( 'wp_after_insert_post', __NAMESPACE__ . '\indexnow_after_post', 99, 2 );
    add_action( 'before_delete_post', __NAMESPACE__ . '\indexnow_before_delete', 10, 1 );
    add_action( 'deleted_post', __NAMESPACE__ . '\indexnow_after_delete', 10, 1 );
    foreach ( array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook ) {
        add_action( $hook, __NAMESPACE__ . '\indexnow_meta_changed', 99, 3 );
    }
}
