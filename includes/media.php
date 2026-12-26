<?php
/**
 * Media module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * A video upload timestamp alone is not proof of first public publication. The native default is limited to a directly attached video on an original, unmodified published page, or an explicitly published attachment. Providers with authoritative publication data may supply it without extra SEO UI.
 *
 * @param \WP_Post $video Video.
 * @param \WP_Post $page  Page.
 * @return string
 */
function native_video_publication( \WP_Post $video, \WP_Post $page ): string {
    $native = '';
    if ( 'publish' === $video->post_status ) {
        $native = $video->post_date_gmt;
    } elseif ( $video->post_parent === $page->ID && $page->post_date_gmt === $page->post_modified_gmt
        && '0000-00-00 00:00:00' !== $video->post_date_gmt
        && $video->post_date_gmt <= $page->post_date_gmt ) {
        $native = $page->post_date_gmt;
    }
    $date = '';
    if ( $native && '0000-00-00 00:00:00' !== $native ) {
        $time = strtotime( $native . ' UTC' );
        if ( false !== $time && $time > 0 && $time <= time() ) {
            $date = gmdate( DATE_W3C, $time );
        }
    }
    $value = apply_filters( 'uibms_seo_video_publication_date', $date, $video, $page );
    if ( !is_string( $value ) ) {
        return '';
    }
    $valid = schema_date( $value );
    return $valid && str_contains( $valid, 'T' ) && strtotime( $valid ) <= time() ? $valid : '';
}

/**
 * Media file references cannot contain access tokens, fragments or credentials. Do not fetch any URL or discover embeds by network.
 *
 * @param mixed $value Value.
 * @return string
 */
function stable_media_url( $value ): string {
    $url = absolute_url( $value );
    return $url && strlen( $url ) <= 2048 && wp_parse_url( $url, PHP_URL_QUERY ) === null ? $url : '';
}

/**
 * Native video node.
 *
 * @param \WP_Post $post Post.
 * @param string   $url  Url.
 * @return array|null
 */
function native_video_node( \WP_Post $post, string $url ): ?array {
    if ( !public_post( $post ) || strlen( $post->post_content ) > 262144
        || !class_exists( '\WP_HTML_Tag_Processor' )
        || !apply_filters( 'uibms_seo_native_video_enabled', true, $post ) ) {
        return null;
    }
    // Require one clearly playable, top-level core/video block before
    // substantial content. A decorative background, embeds, nested or
    // dynamic blocks cannot establish a primary watch-page video.
    $video = null;
    $intro = 0;
    foreach ( parse_blocks( $post->post_content ) as $block ) {
        $kind = $block['blockName'] ?? null;
        $html = (string) ( $block['innerHTML'] ?? '' );
        if ( null === $kind && trim( $html ) === '' ) {
            continue;
        }
        if ( 'core/video' === $kind ) {
            if ( $video || $intro > 180 ) {
                return null;
            }
            $video = $block;
        } elseif ( !$video ) {
            if ( !in_array( $kind, array('core/heading', 'core/paragraph'), true ) ) {
                return null;
            }
            $intro += strlen( plain( $html ) );
        } elseif ( stripos( $html, '<video' ) !== false || stripos( serialize_block( $block ), '<!-- wp:video' ) !== false ) {
            return null;
        }
    }
    if ( !$video || !empty( $video['innerBlocks'] ) ) {
        return null;
    }
    $id = (int) ( $video['attrs']['id'] ?? 0 );
    $attachment = public_attachment( $id );
    if ( !$attachment || !str_starts_with( $attachment->post_mime_type, 'video/' ) ) {
        return null;
    }
    $markup = new \WP_HTML_Tag_Processor( $video['innerHTML'] );
    // Reject directly hidden figure containers before reading the player.
    if ( !$markup->next_tag( 'FIGURE' ) || hidden_media_tag( $markup )
        || !$markup->next_tag( 'VIDEO' ) || hidden_media_tag( $markup )
        || $markup->get_attribute( 'controls' ) === null
        || $markup->get_attribute( 'autoplay' ) !== null || $markup->get_attribute( 'loop' ) !== null ) {
        return null;
    }
    $src = stable_media_url( $markup->get_attribute( 'src' ) );
    $poster = stable_media_url( $markup->get_attribute( 'poster' ) );
    $file = stable_media_url( wp_get_attachment_url( $id ) );
    if ( !$src || !$poster || $src !== $file ) {
        return null;
    }
    // Prefer the video's native assigned thumbnail; otherwise resolve the
    // actual local poster once through the Media Library API. Never query
    // arbitrary URLs on ordinary posts.
    $thumb_id = (int) get_post_thumbnail_id( $attachment );
    $thumb = public_image( $thumb_id );
    if ( !$thumb || !native_image_matches_src( $thumb_id, $thumb['url'], $poster ) ) {
        $thumb_id = (int) attachment_url_to_postid( $poster );
        $thumb = public_image( $thumb_id );
    }
    if ( !$thumb || !native_image_matches_src( $thumb_id, $thumb['url'], $poster )
        || $thumb['width'] <= 0 || $thumb['height'] <= 0 ) {
        return null;
    }
    $title = plain( $attachment->post_title );
    $date = native_video_publication( $attachment, $post );
    if ( '' === $title || '' === $date ) {
        return null;
    }
    $node = array(
        '@type' => 'VideoObject',
        '@id' => $url . '#video',
        'name' => $title,
        'contentUrl' => $src,
        'thumbnailUrl' => $poster,
        'uploadDate' => $date,
        'encodingFormat' => $attachment->post_mime_type,
        'isPartOf' => array('@id' => $url . '#webpage'),
    );
    // Duration and dimensions come only from the actual attachment metadata.
    $metadata = wp_get_attachment_metadata( $id );
    if ( is_array( $metadata ) ) {
        $length = $metadata['length'] ?? null;
        if ( is_numeric( $length ) && is_finite( (float) $length ) && $length > 0 && $length <= 604800 ) {
            $node['duration'] = 'PT' . (int) ceil( (float) $length ) . 'S';
        }
        foreach ( array('width', 'height') as $dimension ) {
            if ( isset( $metadata[$dimension] ) && is_numeric( $metadata[$dimension] ) && (int) $metadata[$dimension] > 0 ) {
                $node[$dimension] = (int) $metadata[$dimension];
            }
        }
    }
    return $node;
}
