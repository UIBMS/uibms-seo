<?php
/**
 * Class-image-sitemap-renderer module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Core still owns sitemap URLs, pagination, status handling and normal XML.
 */
final class Image_Sitemap_Renderer extends \WP_Sitemaps_Renderer {
    /**
     * Render sitemap.
     *
     * @param mixed $url_list Url list.
     */
    public function render_sitemap( $url_list ) {
        $url_list = array_values( array_filter( $url_list, static fn( $item ) => empty( $item['_uibms_exclude'] ) ) );
        if ( !$url_list ) {
            status_header( 404 );
        }
        parent::render_sitemap( $url_list );
    }

    /**
     * Get sitemap xml.
     *
     * @param mixed $url_list Url list.
     */
    public function get_sitemap_xml( $url_list ) {
        $entries = array();
        $images = array();
        foreach ( $url_list as $item ) {
            if ( !empty( $item['_uibms_exclude'] ) ) {
                continue;
            }
            $images[] = (array) ( $item['_uibms_images'] ?? array() );
            unset( $item['_uibms_exclude'], $item['_uibms_images'] );
            $entries[] = $item;
        }
        $xml = parent::get_sitemap_xml( $entries );
        if ( !$xml || !array_filter( $images ) || !class_exists( '\DOMDocument' ) ) {
            return $xml;
        }
        $document = new \DOMDocument();
        if ( !$document->loadXML( $xml, LIBXML_NONET ) ) {
            return $xml;
        }
        $ns = 'http://www.google.com/schemas/sitemap-image/1.1';
        $root = $document->getElementsByTagNameNS( 'http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset' )->item( 0 );
        if ( $root instanceof \DOMElement ) {
            $root->setAttributeNS( 'http://www.w3.org/2000/xmlns/', 'xmlns:image', $ns );
        }
        $nodes = $document->getElementsByTagNameNS( 'http://www.sitemaps.org/schemas/sitemap/0.9', 'url' );
        foreach ( $nodes as $index => $node ) {
            foreach ( $images[$index] ?? array() as $url ) {
                if ( !absolute_url( $url ) ) {
                    continue;
                }
                $image = $document->createElementNS( $ns, 'image:image' );
                $loc = $document->createElementNS( $ns, 'image:loc' );
                $loc->appendChild( $document->createTextNode( $url ) );
                $image->appendChild( $loc );
                $node->appendChild( $image );
            }
        }
        $saved = $document->saveXML();
        return false !== $saved && '' !== $saved ? $saved : $xml;
    }
}
