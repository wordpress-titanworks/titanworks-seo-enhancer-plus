<?php
/**
 * XML output validity.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Xml_Renderer;

/**
 * @covers \TitanWorks\SeoEnhancerPlus\Sitemaps\Xml_Renderer
 * @covers \TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider
 */
class NewsSitemapXmlTest extends Test_Case {

	private function render(): string {
		$provider = Plugin::instance()->registry()->active_sitemaps()['news'];
		return Plugin::instance()->router()->get_xml( $provider );
	}

	private function load( string $xml ): \DOMDocument {
		$doc      = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$ok       = $doc->loadXML( $xml );
		$errors   = libxml_get_errors();
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$this->assertTrue( $ok, 'Not well-formed: ' . print_r( $errors, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return $doc;
	}

	private function assert_schema_valid( \DOMDocument $doc ): void {
		$previous = libxml_use_internal_errors( true );
		$valid    = $doc->schemaValidate( __DIR__ . '/fixtures/combined.xsd' );
		$errors   = array_map( static fn ( $e ) => trim( $e->message ), libxml_get_errors() );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$this->assertTrue( $valid, 'XSD errors: ' . implode( '; ', $errors ) );
	}

	public function test_empty_sitemap_is_valid(): void {
		$doc = $this->load( $this->render() );
		$this->assertSame( 'urlset', $doc->documentElement->localName );
		$this->assertSame( Xml_Renderer::SITEMAP_NS, $doc->documentElement->namespaceURI );
		$this->assert_schema_valid( $doc );
	}

	public function test_entries_have_required_news_elements_and_escaping(): void {
		kses_remove_filters(); // Store the raw title so stripping/escaping is ours, not kses'.
		$this->set_settings(
			array(
				'news_publication_name' => 'Tom & Jerry <b>Daily</b>',
				'news_language'         => 'en',
			)
		);
		$id = $this->post_aged( 60, array( 'post_title' => 'Cats & "Dogs" <em>bold</em>' . "\x08" . ' 5 < 6 – ü' ) );

		$xml = $this->render();
		$this->assertStringContainsString( 'xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"', $xml );
		$this->assertStringNotContainsString( '<em>', $xml );
		$this->assertStringNotContainsString( "\x08", $xml );

		$doc = $this->load( $xml );
		$this->assert_schema_valid( $doc );

		$xpath = new \DOMXPath( $doc );
		$xpath->registerNamespace( 's', Xml_Renderer::SITEMAP_NS );
		$xpath->registerNamespace( 'n', 'http://www.google.com/schemas/sitemap-news/0.9' );

		$this->assertSame( get_permalink( $id ), $xpath->evaluate( 'string(/s:urlset/s:url[1]/s:loc)' ) );
		$this->assertSame( 'Tom & Jerry Daily', $xpath->evaluate( 'string(//n:publication/n:name)' ) );
		$this->assertSame( 'en', $xpath->evaluate( 'string(//n:publication/n:language)' ) );
		// get_the_title() applies wptexturize, matching the on-page title.
		$this->assertSame( "Cats & \u{201C}Dogs\u{201D} bold 5 < 6 \u{2013} \u{FC}", $xpath->evaluate( 'string(//n:title)' ) );

		$date = (string) $xpath->evaluate( 'string(//n:publication_date)' );
		$this->assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $date );
		$this->assertSame( get_post_time( DATE_W3C, true, $id ), $date );
	}

	public function test_language_derived_from_locale(): void {
		$this->assertSame( 'zh-cn', \TitanWorks\SeoEnhancerPlus\Settings\Settings::locale_to_news_language( 'zh_CN' ) );
		$this->assertSame( 'zh-tw', \TitanWorks\SeoEnhancerPlus\Settings\Settings::locale_to_news_language( 'zh_TW' ) );
		$this->assertSame( 'de', \TitanWorks\SeoEnhancerPlus\Settings\Settings::locale_to_news_language( 'de_DE_formal' ) );
		$this->assertSame( 'en', \TitanWorks\SeoEnhancerPlus\Settings\Settings::locale_to_news_language( 'en_US' ) );
	}
}
