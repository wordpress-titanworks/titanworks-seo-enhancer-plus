<?php
/**
 * Renders sitemap urlsets from provider entry trees.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Sitemaps;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimal, dependency-free XML renderer. Every text node passes through esc_xml() after
 * stripping characters that are illegal in XML 1.0.
 */
final class Xml_Renderer {

	public const SITEMAP_NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

	/**
	 * Render a complete `<urlset>` document.
	 *
	 * @param array<string, string>            $namespaces Extra namespaces keyed by prefix.
	 * @param array<int, array<string, mixed>> $entries    Entries (see Sitemap_Provider::get_entries()).
	 */
	public static function urlset( array $namespaces, array $entries ): string {
		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="' . esc_xml( self::SITEMAP_NS ) . '"';
		foreach ( $namespaces as $prefix => $uri ) {
			if ( 1 === preg_match( '/^[a-z][a-z0-9]*$/', (string) $prefix ) ) {
				$xml .= ' xmlns:' . $prefix . '="' . esc_xml( $uri ) . '"';
			}
		}
		$xml .= ">\n";

		foreach ( $entries as $entry ) {
			$loc = isset( $entry['loc'] ) ? (string) $entry['loc'] : '';
			if ( '' === $loc ) {
				continue;
			}
			$xml     .= "\t<url>\n\t\t<loc>" . self::text( esc_url_raw( $loc ) ) . "</loc>\n";
			$children = isset( $entry['children'] ) && is_array( $entry['children'] ) ? $entry['children'] : array();
			foreach ( $children as $child ) {
				if ( is_array( $child ) ) {
					$xml .= self::element( $child, 2 );
				}
			}
			$xml .= "\t</url>\n";
		}

		$xml .= "</urlset>\n";
		return $xml;
	}

	/**
	 * Render one element (recursive).
	 *
	 * @param array<string, mixed> $node  Node with `name`, optional `value` and `children`.
	 * @param int                  $depth Indentation depth.
	 */
	private static function element( array $node, int $depth ): string {
		$name = isset( $node['name'] ) ? (string) $node['name'] : '';
		if ( 1 !== preg_match( '/^[a-z][a-z0-9]*(:[a-z][a-z0-9_]*)?$/i', $name ) ) {
			return '';
		}
		$indent = str_repeat( "\t", $depth );

		if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
			$out = $indent . '<' . $name . ">\n";
			foreach ( $node['children'] as $child ) {
				if ( is_array( $child ) ) {
					$out .= self::element( $child, $depth + 1 );
				}
			}
			return $out . $indent . '</' . $name . ">\n";
		}

		$value = isset( $node['value'] ) && is_scalar( $node['value'] ) ? (string) $node['value'] : '';
		return $indent . '<' . $name . '>' . self::text( $value ) . '</' . $name . ">\n";
	}

	/**
	 * Escape a text node.
	 *
	 * @param string $value Raw text.
	 */
	public static function text( string $value ): string {
		$value = (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value );
		return esc_xml( $value );
	}
}
