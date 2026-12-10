<?php
/**
 * Regressions: activation rule order, updates, authorless posts, news exclusions, editor control.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Admin\Exclude_Meta_Box;
use TitanWorks\SeoEnhancerPlus\Lifecycle;
use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Plugin;

/**
 * Review fixes.
 */
final class ReviewFixesTest extends Test_Case {

	public function test_activation_ranks_our_rule_above_generic_sitemap_rules(): void {
		$this->set_permalink_structure( '/%postname%/' );
		$router = Plugin::instance()->router();
		remove_filter( 'rewrite_rules_array', array( $router, 'prepend_rules' ), 999 );
		add_rewrite_rule( '([^/]+?)-sitemap([0-9]+)?\.xml$', 'index.php?sitemap=$matches[1]', 'top' );

		Lifecycle::activate();

		$this->assertSame( '^news-sitemap\.xml$', array_key_first( get_option( 'rewrite_rules' ) ) );
	}

	public function test_update_without_activation_flushes_once(): void {
		$this->set_permalink_structure( '/%postname%/' );
		delete_option( Lifecycle::VERSION_OPTION );
		update_option( 'rewrite_rules', array( 'stale' => 'index.php' ) );

		Lifecycle::maybe_flush();
		$this->assertArrayHasKey( '^news-sitemap\.xml$', get_option( 'rewrite_rules' ) );
		$this->assertSame( TWSEP_VERSION, get_option( Lifecycle::VERSION_OPTION ) );

		update_option( 'rewrite_rules', array( 'stale' => 'index.php' ) );
		Lifecycle::maybe_flush();
		$this->assertSame( array( 'stale' => 'index.php' ), get_option( 'rewrite_rules' ) );
	}

	public function test_post_without_author_uses_organization(): void {
		$id    = $this->post_aged( 60, array( 'post_author' => 0 ) );
		$piece = Plugin::instance()->registry()->get( 'news-article-schema' )->build( get_post( $id ) );
		$this->assertSame( 'Organization', $piece['author']['@type'] );
		$this->assertNotSame( '', $piece['author']['name'] );
	}

	public function test_post_with_author_uses_person(): void {
		$user  = self::factory()->user->create( array( 'display_name' => 'Ana Writer' ) );
		$id    = $this->post_aged( 60, array( 'post_author' => $user ) );
		$piece = Plugin::instance()->registry()->get( 'news-article-schema' )->build( get_post( $id ) );
		$this->assertSame( 'Person', $piece['author']['@type'] );
		$this->assertSame( 'Ana Writer', $piece['author']['name'] );
	}

	public function test_schema_skips_excluded_meta(): void {
		$this->set_settings( array( 'news_article_schema_enabled' => true ) );
		$id = $this->post_aged( 60 );
		$this->go_to( get_permalink( $id ) );
		$schema = Plugin::instance()->registry()->get( 'news-article-schema' );
		$this->assertTrue( $schema->applies() );
		update_post_meta( $id, News_Sitemap_Provider::EXCLUDE_META, 1 );
		$this->assertFalse( $schema->applies() );
	}

	public function test_schema_follows_category_filters(): void {
		$news  = self::factory()->category->create();
		$other = self::factory()->category->create();
		$id    = $this->post_aged( 60, array( 'post_category' => array( $news ) ) );
		$this->go_to( get_permalink( $id ) );
		$schema = Plugin::instance()->registry()->get( 'news-article-schema' );

		foreach (
			array(
				array( array( $news ), array(), true ),
				array( array( $other ), array(), false ),
				array( array(), array( $news ), false ),
				array( array(), array( $other ), true ),
			) as list( $include, $exclude, $expected )
		) {
			$this->set_settings(
				array(
					'news_article_schema_enabled' => true,
					'news_include_categories'     => $include,
					'news_exclude_categories'     => $exclude,
				)
			);
			$this->assertSame( $expected, $schema->applies() );
		}
	}

	public function test_meta_box_saves_only_with_valid_nonce(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id   = $this->post_aged( 60 );
		$box  = new Exclude_Meta_Box( Plugin::instance()->settings() );
		$post = get_post( $id );

		$_POST = array( 'twsep_news_exclude' => '1' );
		$box->save( $id, $post );
		$this->assertEmpty( get_post_meta( $id, News_Sitemap_Provider::EXCLUDE_META, true ) );

		$_POST['twsep_news_exclude_nonce'] = wp_create_nonce( 'twsep_news_exclude_nonce_' . $id );
		$box->save( $id, $post );
		$this->assertNotEmpty( get_post_meta( $id, News_Sitemap_Provider::EXCLUDE_META, true ) );

		unset( $_POST['twsep_news_exclude'] );
		$box->save( $id, $post );
		$this->assertEmpty( get_post_meta( $id, News_Sitemap_Provider::EXCLUDE_META, true ) );
		$_POST = array();
	}
}
