<?php
/**
 * News sitemap selection rules.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Tests;

use TitanWorks\SeoEnhancerPlus\Modules\News\News_Query;
use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Plugin;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;

/**
 * @covers \TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider
 * @covers \TitanWorks\SeoEnhancerPlus\Modules\News\News_Query
 */
class NewsSitemapQueryTest extends Test_Case {

	public function test_48_hour_window_boundary(): void {
		$inside = $this->post_aged( 48 * HOUR_IN_SECONDS - 60 );
		$recent = $this->post_aged( 60 );
		$old    = $this->post_aged( 48 * HOUR_IN_SECONDS + 60 );

		$ids = $this->news_ids();
		$this->assertContains( $inside, $ids );
		$this->assertContains( $recent, $ids );
		$this->assertNotContains( $old, $ids );
	}

	public function test_window_filter_is_clamped_to_48_hours(): void {
		add_filter( 'twsep_news_window_hours', static fn () => 999 );
		$this->assertSame( 48, News_Query::window_hours() );
		add_filter( 'twsep_news_window_hours', static fn () => 6 );
		$this->assertSame( 6, News_Query::window_hours() );
	}

	public function test_max_urls_is_capped_at_1000(): void {
		add_filter( 'twsep_news_max_urls', static fn () => 5000 );
		$this->assertSame( 1000, News_Query::max_urls() );
		$args = ( new News_Query( new Settings() ) )->args();
		$this->assertSame( 1000, $args['posts_per_page'] );
	}

	public function test_max_urls_limits_results(): void {
		add_filter( 'twsep_news_max_urls', static fn () => 2 );
		$this->post_aged( 60 );
		$this->post_aged( 120 );
		$this->post_aged( 180 );
		$this->assertCount( 2, $this->news_ids() );
	}

	public function test_post_type_filtering(): void {
		$post = $this->post_aged( 60 );
		$page = $this->post_aged( 60, array( 'post_type' => 'page' ) );

		$this->assertSame( array( $post ), $this->news_ids() );

		$this->set_settings( array( 'news_post_types' => array( 'page' ) ) );
		$this->assertSame( array( $page ), $this->news_ids() );
	}

	public function test_category_include_and_exclude(): void {
		$sport    = self::factory()->category->create( array( 'name' => 'Sport' ) );
		$politics = self::factory()->category->create( array( 'name' => 'Politics' ) );
		$a        = $this->post_aged( 60, array( 'post_category' => array( $sport ) ) );
		$b        = $this->post_aged( 120, array( 'post_category' => array( $politics ) ) );

		$this->set_settings( array( 'news_include_categories' => array( $sport ) ) );
		$this->assertSame( array( $a ), $this->news_ids() );

		$this->set_settings( array( 'news_exclude_categories' => array( $sport ) ) );
		$ids = $this->news_ids();
		$this->assertContains( $b, $ids );
		$this->assertNotContains( $a, $ids );
	}

	public function test_excludes_password_private_draft_and_future(): void {
		$ok       = $this->post_aged( 60 );
		$password = $this->post_aged( 60, array( 'post_password' => 'secret' ) );
		$private  = $this->post_aged( 60, array( 'post_status' => 'private' ) );
		$draft    = self::factory()->post->create( array( 'post_status' => 'draft' ) );

		$ids = $this->news_ids();
		$this->assertSame( array( $ok ), $ids );
		$this->assertNotContains( $password, $ids );
		$this->assertNotContains( $private, $ids );
		$this->assertNotContains( $draft, $ids );
	}

	public function test_noindex_exclusion_rank_math_yoast_and_manual(): void {
		$ok     = $this->post_aged( 60 );
		$rm     = $this->post_aged( 60 );
		$yoast  = $this->post_aged( 60 );
		$manual = $this->post_aged( 60 );
		update_post_meta( $rm, 'rank_math_robots', array( 'noindex', 'nofollow' ) );
		update_post_meta( $yoast, '_yoast_wpseo_meta-robots-noindex', '1' );
		update_post_meta( $manual, News_Sitemap_Provider::EXCLUDE_META, true );

		$this->assertSame( array( $ok ), $this->news_ids() );
	}

	public function test_noindex_filter(): void {
		$id = $this->post_aged( 60 );
		add_filter( 'twsep_is_post_noindex', static fn ( $noindex, $post_id ) => $post_id === $id ? true : $noindex, 10, 2 );
		$this->assertSame( array(), $this->news_ids() );
	}

	public function test_disabled_sitemap_is_not_active(): void {
		$this->assertArrayHasKey( 'news', Plugin::instance()->registry()->active_sitemaps() );
		$this->set_settings( array( 'news_sitemap_enabled' => false ) );
		$this->assertArrayNotHasKey( 'news', Plugin::instance()->registry()->active_sitemaps() );
	}
}
