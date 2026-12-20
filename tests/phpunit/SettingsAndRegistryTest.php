<?php
/**
 * Settings sanitization, registry extensibility, routing.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;

/**
 * @covers \TitanWorks\SeoEnhancerPlus\Settings\Settings
 * @covers \TitanWorks\SeoEnhancerPlus\Registry\Provider_Registry
 * @covers \TitanWorks\SeoEnhancerPlus\Sitemaps\Router
 */
class SettingsAndRegistryTest extends Test_Case {

	public function test_sanitize_rejects_garbage(): void {
		$clean = ( new Settings() )->sanitize(
			array(
				'news_sitemap_enabled'        => '1',
				'news_publication_name'       => '<b>Name</b>',
				'news_language'               => 'EN; DROP',
				'news_post_types'             => array( 'post', 'nav_menu_item', 'nope' ),
				'news_include_categories'     => array( '3', 'x', -2 ),
				'news_article_schema_enabled' => 'yes',
				'unknown'                     => 'x',
			)
		);
		$this->assertTrue( $clean['news_sitemap_enabled'] );
		$this->assertSame( 'Name', $clean['news_publication_name'] );
		$this->assertSame( '', $clean['news_language'] );
		$this->assertSame( array( 'post' ), $clean['news_post_types'] );
		$this->assertArrayNotHasKey( 'unknown', $clean );
		foreach ( $clean['news_include_categories'] as $term_id ) {
			$this->assertGreaterThan( 0, $term_id );
		}
		$this->assertSame( array_keys( Settings::defaults() ), array_keys( $clean ) );
	}

	public function test_sanitize_non_array_returns_defaults_shape(): void {
		$clean = ( new Settings() )->sanitize( 'nope' );
		$this->assertSame( array_keys( Settings::defaults() ), array_keys( $clean ) );
	}

	public function test_sanitize_normalizes_regional_language_codes(): void {
		$settings = new Settings();
		$this->assertSame( 'en', $settings->sanitize( array( 'news_language' => 'en-US' ) )['news_language'] );
		$this->assertSame( 'zh-tw', $settings->sanitize( array( 'news_language' => 'zh_HK' ) )['news_language'] );
		$this->assertSame( 'zh-cn', $settings->sanitize( array( 'news_language' => 'zh-hans' ) )['news_language'] );
	}

	public function test_publication_name_falls_back_to_site_name(): void {
		update_option( 'blogname', 'My Site' );
		$this->assertSame( 'My Site', ( new Settings() )->publication_name() );
	}

	public function test_third_party_provider_gets_route_without_core_changes(): void {
		$provider = new class() implements Sitemap_Provider {
			public function id(): string {
				return 'demo';
			}
			public function label(): string {
				return 'Demo';
			}
			public function is_available(): bool {
				return true;
			}
			public function is_enabled(): bool {
				return true;
			}
			public function slug(): string {
				return 'demo';
			}
			public function namespaces(): array {
				return array();
			}
			public function get_entries(): array {
				return array( array( 'loc' => 'https://example.org/a' ) );
			}
		};

		$registry = new Provider_Registry();
		add_action( 'twsep_register_providers', static fn ( Provider_Registry $r ) => $r->register( $provider ) );
		$registry->collect();

		$this->assertArrayHasKey( 'demo', $registry->active_sitemaps() );
		$router = new Router( $registry );
		$this->assertArrayHasKey( '^demo-sitemap\.xml$', $router->rules() );
		$this->assertStringContainsString( '<loc>https://example.org/a</loc>', $router->get_xml( $provider ) );
	}

	public function test_invalid_slug_is_ignored(): void {
		add_filter( 'twsep_news_sitemap_slug', static fn () => '../evil' );
		$news = Plugin::instance()->registry()->get( 'news-sitemap' );
		$this->assertInstanceOf( Sitemap_Provider::class, $news );
		$this->assertSame( 'news', $news->slug(), 'Invalid filtered slug falls back to the default.' );

		$evil = $this->createMock( Sitemap_Provider::class );
		$evil->method( 'id' )->willReturn( 'evil' );
		$evil->method( 'slug' )->willReturn( '../evil' );
		$evil->method( 'is_available' )->willReturn( true );
		$evil->method( 'is_enabled' )->willReturn( true );

		$registry = new Provider_Registry();
		$registry->register( $evil );
		$this->assertSame( array(), $registry->active_sitemaps(), 'Third-party providers with unsafe slugs are not routed.' );
	}

	public function test_news_rule_precedes_generic_seo_sitemap_rules(): void {
		$rules = Plugin::instance()->router()->prepend_rules(
			array(
				'([^/]+?)-sitemap([0-9]+)?\.xml$' => 'index.php?sitemap=$matches[1]',
				'^news-sitemap\.xml$'             => 'stale',
			)
		);
		$this->assertSame( '^news-sitemap\.xml$', array_key_first( $rules ) );
		$this->assertStringContainsString( Router::QUERY_VAR . '=news', $rules['^news-sitemap\.xml$'] );
	}

	public function test_rewrite_rule_resolves_query_var(): void {
		$this->set_permalink_structure( '/%postname%/' );
		Plugin::instance()->router()->add_rewrite_rules();
		flush_rewrite_rules( false );
		$this->go_to( home_url( '/news-sitemap.xml' ) );
		$this->assertSame( 'news', get_query_var( Router::QUERY_VAR ) );
	}

	public function test_robots_txt_lists_sitemap(): void {
		update_option( 'blog_public', '1' );
		$robots = apply_filters( 'robots_txt', '', true );
		$this->assertStringContainsString( 'Sitemap: ' . Router::url( 'news' ), $robots );
	}
}
