<?php
/**
 * Editor control for excluding a post from news output.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Admin;

use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A meta box (works in both the block and classic editors) for the exclusion meta.
 */
final class Exclude_Meta_Box {

	private const FIELD = 'twsep_news_exclude';
	private const NONCE = 'twsep_news_exclude_nonce';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( private Settings $settings ) {
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Add the box to news post types.
	 *
	 * @param string $post_type Post type being edited.
	 */
	public function add( $post_type ): void {
		if ( ! in_array( $post_type, (array) $this->settings->get( 'news_post_types' ), true ) ) {
			return;
		}
		add_meta_box( 'twsep-news-exclude', __( 'Google News', 'titanworks-seo-enhancer-plus' ), array( $this, 'render' ), $post_type, 'side' );
	}

	/**
	 * Render the checkbox.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE . '_' . $post->ID, self::NONCE );
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( self::FIELD ),
			checked( (bool) get_post_meta( $post->ID, News_Sitemap_Provider::EXCLUDE_META, true ), true, false ),
			esc_html__( 'Exclude from news sitemap and NewsArticle markup', 'titanworks-seo-enhancer-plus' )
		);
	}

	/**
	 * Save the checkbox. Requests without our nonce (REST, quick edit, WP-CLI) leave the meta alone.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public function save( $post_id, $post ): void {
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE . '_' . $post_id )
			|| ! current_user_can( 'edit_post', $post_id )
			|| ! in_array( $post->post_type, (array) $this->settings->get( 'news_post_types' ), true ) ) {
			return;
		}
		if ( ! empty( $_POST[ self::FIELD ] ) ) {
			update_post_meta( $post_id, News_Sitemap_Provider::EXCLUDE_META, 1 );
		} else {
			delete_post_meta( $post_id, News_Sitemap_Provider::EXCLUDE_META );
		}
	}
}
