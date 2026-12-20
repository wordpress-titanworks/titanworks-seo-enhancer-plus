<?php
/**
 * NewsArticle JSON-LD: Rank Math, Yoast, standalone.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Schema\Schema_Output;

/**
 * @covers \TitanWorks\SeoEnhancerPlus\Schema\Schema_Output
 * @covers \TitanWorks\SeoEnhancerPlus\Modules\News\News_Article_Schema_Provider
 */
class SchemaOutputTest extends Test_Case {

	private int $post_id;

	public function set_up(): void {
		parent::set_up();
		kses_remove_filters(); // Keep the raw `</script>` in the title to prove output cannot break out.
		$this->set_settings( array( 'news_article_schema_enabled' => true ) );
		$this->post_id = $this->post_aged( 60, array( 'post_title' => 'Headline </script> here' ) );
		$this->go_to( get_permalink( $this->post_id ) );
	}

	private function output(): Schema_Output {
		return new Schema_Output( Plugin::instance()->registry(), Plugin::instance()->detector() );
	}

	public function test_standalone_mode_prints_single_valid_newsarticle(): void {
		add_filter( 'twsep_rank_math_active', '__return_false' );
		add_filter( 'twsep_yoast_active', '__return_false' );
		add_filter( 'twsep_other_seo_plugin', '__return_empty_string' );
		add_filter(
			'twsep_news_article_schema',
			static function ( array $piece ): array {
				$piece['alternativeHeadline'] = 'Breakout </script><script>alert(1)</script>';
				return $piece;
			}
		);
		$output = $this->output();
		$this->assertSame( Schema_Output::MODE_STANDALONE, $output->mode() );

		ob_start();
		$output->print_standalone();
		$html = (string) ob_get_clean();

		$this->assertSame( 1, substr_count( $html, 'application/ld+json' ) );
		$this->assertStringNotContainsString( '<script>alert', $html );
		$this->assertSame( 1, substr_count( $html, '</script>' ), 'Only the closing tag of our own script element.' );
		$this->assertSame( 1, preg_match( '#<script[^>]*>(.*)</script>#s', $html, $m ) );
		$data = json_decode( $m[1], true );
		$this->assertIsArray( $data );
		$this->assertSame( 'https://schema.org', $data['@context'] );
		$piece = $data['@graph'][0];
		$this->assertSame( 'NewsArticle', $piece['@type'] );
		$this->assertSame( 'Headline here', $piece['headline'] );
		$this->assertSame( 'Breakout </script><script>alert(1)</script>', $piece['alternativeHeadline'], 'Decoded JSON round-trips the raw value.' );
		$this->assertSame( get_post_time( DATE_W3C, true, $this->post_id ), $piece['datePublished'] );
		$this->assertTrue( $piece['isAccessibleForFree'] );
		$this->assertArrayHasKey( 'publisher', $piece );
		$this->assertArrayHasKey( 'author', $piece );
	}

	public function test_featured_image_uses_image_object_with_dimensions(): void {
		$thumb_id = self::factory()->attachment->create_object(
			array(
				'file'           => 'hero.jpg',
				'post_mime_type' => 'image/jpeg',
				'post_status'    => 'inherit',
				'post_parent'    => $this->post_id,
			)
		);
		update_post_meta(
			$thumb_id,
			'_wp_attachment_metadata',
			array(
				'width'  => 1400,
				'height' => 933,
				'file'   => 'hero.jpg',
			)
		);
		set_post_thumbnail( $this->post_id, $thumb_id );

		$piece = Plugin::instance()->registry()->get( 'news-article-schema' )->build( get_post( $this->post_id ) );
		$this->assertSame( 'ImageObject', $piece['image'][0]['@type'] );
		$this->assertStringContainsString( 'hero.jpg', $piece['image'][0]['url'] );
		$this->assertSame( 1400, $piece['image'][0]['width'] );
		$this->assertSame( 933, $piece['image'][0]['height'] );
	}

	public function test_disabled_toggle_outputs_nothing(): void {
		$this->set_settings( array( 'news_article_schema_enabled' => false ) );
		$this->assertSame( array(), Plugin::instance()->registry()->active_schemas() );
		$this->assertNull( $this->output()->standalone_document() );
	}

	public function test_not_singular_outputs_nothing(): void {
		$this->go_to( home_url( '/' ) );
		$this->assertNull( $this->output()->standalone_document() );
	}

	public function test_rank_math_mode_upgrades_article_without_standalone_output(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		$output = $this->output();
		$this->assertSame( Schema_Output::MODE_RANK_MATH, $output->mode() );

		remove_all_actions( 'wp_head' );
		remove_all_filters( 'rank_math/json_ld' );
		$output->register_hooks();
		$this->assertFalse( has_action( 'wp_head', array( $output, 'print_standalone' ) ) );
		$this->assertNotFalse( has_filter( 'rank_math/json_ld', array( $output, 'filter_rank_math' ) ) );

		$data = apply_filters(
			'rank_math/json_ld',
			array(
				'WebPage'     => array( '@type' => 'WebPage' ),
				'richSnippet' => array(
					'@type'    => 'BlogPosting',
					'headline' => 'RM',
				),
			),
			null
		);
		$this->assertSame( 'NewsArticle', $data['richSnippet']['@type'] );
		$this->assertSame( 'WebPage', $data['WebPage']['@type'] );
		$this->assertArrayNotHasKey( 'twsepNewsArticle', $data );
	}

	public function test_rank_math_without_article_gets_newsarticle_added(): void {
		add_filter( 'twsep_rank_math_active', '__return_true' );
		$data = $this->output()->filter_rank_math( array( 'WebPage' => array( '@type' => 'WebPage' ) ) );
		$this->assertSame( 'NewsArticle', $data['twsepNewsArticle']['@type'] );
	}

	public function test_yoast_mode_sets_type(): void {
		add_filter( 'twsep_rank_math_active', '__return_false' );
		add_filter( 'twsep_yoast_active', '__return_true' );
		$output = $this->output();
		$this->assertSame( Schema_Output::MODE_YOAST, $output->mode() );
		$this->assertSame( 'NewsArticle', $output->filter_yoast_article_type( 'Article' ) );
		$this->assertSame( array( 'NewsArticle' ), $output->filter_yoast_article_type( array( 'Article' ) ) );
	}

	public function test_other_seo_plugin_disables_output(): void {
		add_filter( 'twsep_rank_math_active', '__return_false' );
		add_filter( 'twsep_yoast_active', '__return_false' );
		add_filter( 'twsep_other_seo_plugin', static fn () => 'All in One SEO' );
		$this->assertSame( Schema_Output::MODE_NONE, $this->output()->mode() );
	}
}
