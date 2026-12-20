<?php
/**
 * Settings screen (Settings → SEO Enhancer Plus).
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Admin;

use TitanWorks\SeoEnhancerPlus\Compat\Seo_Plugin_Detector;
use TitanWorks\SeoEnhancerPlus\Modules\News\News_Sitemap_Provider;
use TitanWorks\SeoEnhancerPlus\Schema\Schema_Output;
use TitanWorks\SeoEnhancerPlus\Settings\Settings;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Page_Cache;
use TitanWorks\SeoEnhancerPlus\Sitemaps\Router;
use TitanWorks\SeoEnhancerPlus\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings API screen. Saving goes through options.php, which enforces the
 * `twsep_settings_group-options` nonce and the `manage_options` capability.
 */
final class Settings_Page {

	public const SLUG = 'twsep-settings';

	/**
	 * Maximum categories listed in the include/exclude pickers.
	 */
	private const MAX_TERMS = 300;

	/**
	 * Constructor.
	 *
	 * @param Settings            $settings Settings.
	 * @param Seo_Plugin_Detector $detector Detector.
	 */
	public function __construct( private Settings $settings, private Seo_Plugin_Detector $detector ) {
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_fields' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TWSEP_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add the options page.
	 */
	public function add_page(): void {
		add_options_page(
			__( 'SEO Enhancer Plus', 'titanworks-seo-enhancer-plus' ),
			__( 'SEO Enhancer Plus', 'titanworks-seo-enhancer-plus' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array<int|string, string> $links Links.
	 * @return array<int|string, string>
	 */
	public function action_links( $links ): array {
		$links = is_array( $links ) ? $links : array();
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ),
				esc_html__( 'Settings', 'titanworks-seo-enhancer-plus' )
			)
		);
		return $links;
	}

	/**
	 * Register sections and fields.
	 */
	public function register_fields(): void {
		add_settings_section( 'twsep_news', __( 'News sitemap', 'titanworks-seo-enhancer-plus' ), array( $this, 'render_news_intro' ), self::SLUG );
		add_settings_field( 'twsep_news_sitemap_enabled', __( 'Enable news sitemap', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_sitemap_enabled' ), self::SLUG, 'twsep_news', array( 'label_for' => 'twsep_news_sitemap_enabled' ) );
		add_settings_field( 'twsep_news_publication_name', __( 'Publication name', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_publication_name' ), self::SLUG, 'twsep_news', array( 'label_for' => 'twsep_news_publication_name' ) );
		add_settings_field( 'twsep_news_language', __( 'Publication language', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_language' ), self::SLUG, 'twsep_news', array( 'label_for' => 'twsep_news_language' ) );
		add_settings_field( 'twsep_news_post_types', __( 'Post types', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_post_types' ), self::SLUG, 'twsep_news' );
		add_settings_field( 'twsep_news_include_categories', __( 'Only these categories', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_include_categories' ), self::SLUG, 'twsep_news' );
		add_settings_field( 'twsep_news_exclude_categories', __( 'Exclude categories', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_exclude_categories' ), self::SLUG, 'twsep_news' );

		add_settings_section( 'twsep_schema', __( 'Structured data', 'titanworks-seo-enhancer-plus' ), array( $this, 'render_schema_intro' ), self::SLUG );
		add_settings_field( 'twsep_news_article_schema_enabled', __( 'NewsArticle JSON-LD', 'titanworks-seo-enhancer-plus' ), array( $this, 'field_schema_enabled' ), self::SLUG, 'twsep_schema', array( 'label_for' => 'twsep_news_article_schema_enabled' ) );
	}

	/**
	 * Render the page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'titanworks-seo-enhancer-plus' ), 403 );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php settings_errors( Settings::OPTION ); ?>
			<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
				<?php
				settings_fields( Settings::GROUP );
				do_settings_sections( self::SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * News section intro: sitemap URL and status.
	 */
	public function render_news_intro(): void {
		$sitemaps = Plugin::instance()->registry()->active_sitemaps();
		echo '<p>' . esc_html__( 'Lists articles published in the last 48 hours (max. 1,000) in the Google News sitemap format. Password-protected, non-public and noindex posts are always excluded.', 'titanworks-seo-enhancer-plus' ) . '</p>';
		if ( array() !== $sitemaps ) {
			foreach ( array_keys( $sitemaps ) as $slug ) {
				$url = Router::url( $slug );
				printf(
					'<p>%1$s <a href="%2$s" class="twsep-sitemap-url">%3$s</a></p>',
					esc_html__( 'Sitemap URL:', 'titanworks-seo-enhancer-plus' ),
					esc_url( $url ),
					esc_html( $url )
				);
			}
			echo '<p class="description">' . esc_html__( 'Submit this URL in Google Search Console. It is also listed in robots.txt and, when Rank Math or Yoast SEO is active, in their sitemap index.', 'titanworks-seo-enhancer-plus' ) . '</p>';
			$news_provider = Plugin::instance()->registry()->get( 'news-sitemap' );
			if ( $news_provider instanceof News_Sitemap_Provider && $news_provider->is_enabled() ) {
				$this->render_news_diagnostics( $news_provider );
			}
		}
	}

	/**
	 * Render a compact live diagnostics table for the news sitemap.
	 *
	 * @param News_Sitemap_Provider $provider News sitemap provider.
	 */
	private function render_news_diagnostics( News_Sitemap_Provider $provider ): void {
		$posts        = $provider->get_posts();
		$count        = count( $posts );
		$last_post    = $posts[0] ?? null;
		$last_ts      = $last_post instanceof \WP_Post ? get_post_time( 'U', true, $last_post ) : false;
		$format       = (string) get_option( 'date_format', 'Y-m-d' ) . ' ' . (string) get_option( 'time_format', 'H:i' );
		$last_label   = is_numeric( $last_ts ) ? wp_date( $format, (int) $last_ts ) : '';
		$cache_status = Cache::status( $provider->slug() );

		if ( 0 === $count ) {
			$count_text = __( '0 posts in last 48h — expected per Google News spec. Search Console may report "Missing XML tag: url" until a new article is published.', 'titanworks-seo-enhancer-plus' );
		} else {
			/* translators: %d: number of eligible posts in the last 48 hours. */
			$count_text = sprintf( _n( '%d post', '%d posts', $count, 'titanworks-seo-enhancer-plus' ), $count );
		}

		if ( $cache_status['hit'] ) {
			/* translators: %d: seconds remaining before the transient expires. */
			$cache_text = sprintf( __( 'Hit (expires in %d s)', 'titanworks-seo-enhancer-plus' ), $cache_status['ttl_remaining'] );
		} else {
			$cache_text = __( 'Miss (rebuilt on next request)', 'titanworks-seo-enhancer-plus' );
		}

		echo '<table class="widefat striped" style="max-width:680px;margin:12px 0;" aria-label="' . esc_attr__( 'News sitemap diagnostics', 'titanworks-seo-enhancer-plus' ) . '"><tbody>';
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Eligible posts (last 48h)', 'titanworks-seo-enhancer-plus' ),
			esc_html( $count_text )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Last eligible post', 'titanworks-seo-enhancer-plus' ),
			esc_html( '' !== (string) $last_label ? (string) $last_label : '—' )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s (%3$s)</td></tr>',
			esc_html__( 'Active publication & language', 'titanworks-seo-enhancer-plus' ),
			esc_html( $this->settings->publication_name() ),
			esc_html( $this->settings->publication_language() )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'XML cache status', 'titanworks-seo-enhancer-plus' ),
			esc_html( $cache_text )
		);
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Page-cache max TTL', 'titanworks-seo-enhancer-plus' ),
			/* translators: %d: maximum page cache TTL in seconds. */
			esc_html( sprintf( __( '%d s', 'titanworks-seo-enhancer-plus' ), Page_Cache::ttl() ) )
		);
		echo '</tbody></table>';
	}

	/**
	 * Schema section intro: detected SEO plugin.
	 */
	public function render_schema_intro(): void {
		$mode  = ( new Schema_Output( Plugin::instance()->registry(), $this->detector ) )->mode();
		$label = $this->detector->active_label();
		switch ( $mode ) {
			case Schema_Output::MODE_RANK_MATH:
			case Schema_Output::MODE_YOAST:
				/* translators: %s: SEO plugin name. */
				$message = sprintf( __( '%s is active. Its Article schema is upgraded to NewsArticle inside its own graph; no duplicate JSON-LD is printed.', 'titanworks-seo-enhancer-plus' ), $label );
				break;
			case Schema_Output::MODE_NONE:
				/* translators: %s: SEO plugin name. */
				$message = sprintf( __( '%s is active and manages structured data. NewsArticle output is paused to avoid duplicate graphs.', 'titanworks-seo-enhancer-plus' ), $label );
				break;
			default:
				$message = __( 'No SEO plugin detected. A standalone NewsArticle JSON-LD block is printed on single articles.', 'titanworks-seo-enhancer-plus' );
		}
		echo '<p>' . esc_html( $message ) . '</p>';
	}

	/**
	 * Field name helper.
	 *
	 * @param string $key Settings key.
	 */
	private function name( string $key ): string {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Checkbox: sitemap enabled.
	 */
	public function field_sitemap_enabled(): void {
		$this->checkbox( 'news_sitemap_enabled', __( 'Serve the news sitemap', 'titanworks-seo-enhancer-plus' ) );
	}

	/**
	 * Checkbox: schema enabled.
	 */
	public function field_schema_enabled(): void {
		$this->checkbox( 'news_article_schema_enabled', __( 'Mark single articles as NewsArticle', 'titanworks-seo-enhancer-plus' ) );
	}

	/**
	 * Render a checkbox.
	 *
	 * @param string $key   Settings key.
	 * @param string $label Label.
	 */
	private function checkbox( string $key, string $label ): void {
		printf(
			'<input type="hidden" name="%1$s" value="0" /><label><input type="checkbox" id="twsep_%2$s" name="%1$s" value="1" %3$s /> %4$s</label>',
			esc_attr( $this->name( $key ) ),
			esc_attr( $key ),
			checked( (bool) $this->settings->get( $key ), true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Text: publication name.
	 */
	public function field_publication_name(): void {
		printf(
			'<input type="text" class="regular-text" id="twsep_news_publication_name" name="%1$s" value="%2$s" placeholder="%3$s" aria-describedby="twsep_news_publication_name_desc" maxlength="200" /><p class="description" id="twsep_news_publication_name_desc">%4$s</p>',
			esc_attr( $this->name( 'news_publication_name' ) ),
			esc_attr( (string) $this->settings->get( 'news_publication_name' ) ),
			esc_attr( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ),
			esc_html__( 'Must match the publication name shown in Google News. Leave empty to use the site title.', 'titanworks-seo-enhancer-plus' )
		);
	}

	/**
	 * Text: language.
	 */
	public function field_language(): void {
		printf(
			'<input type="text" class="small-text" id="twsep_news_language" name="%1$s" value="%2$s" placeholder="%3$s" aria-describedby="twsep_news_language_desc" maxlength="8" pattern="[a-zA-Z]{2,3}([-_][a-zA-Z]{2,4})?" /><p class="description" id="twsep_news_language_desc">%4$s</p>',
			esc_attr( $this->name( 'news_language' ) ),
			esc_attr( (string) $this->settings->get( 'news_language' ) ),
			esc_attr( Settings::locale_to_news_language( get_locale() ) ),
			esc_html__( 'ISO 639 language code, e.g. en, hr, de, zh-cn. Leave empty to derive it from the site language.', 'titanworks-seo-enhancer-plus' )
		);
	}

	/**
	 * Checkbox list: post types.
	 */
	public function field_post_types(): void {
		$selected = (array) $this->settings->get( 'news_post_types' );
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Post types', 'titanworks-seo-enhancer-plus' ) . '</legend>';
		foreach ( Settings::eligible_post_types() as $type ) {
			printf(
				'<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label><br />',
				esc_attr( $this->name( 'news_post_types' ) ),
				esc_attr( $type->name ),
				checked( in_array( $type->name, $selected, true ), true, false ),
				esc_html( $type->labels->name )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Category include list.
	 */
	public function field_include_categories(): void {
		$this->category_list( 'news_include_categories', __( 'Only these categories', 'titanworks-seo-enhancer-plus' ), __( 'Leave all unchecked to include every category.', 'titanworks-seo-enhancer-plus' ) );
	}

	/**
	 * Category exclude list.
	 */
	public function field_exclude_categories(): void {
		$this->category_list( 'news_exclude_categories', __( 'Exclude categories', 'titanworks-seo-enhancer-plus' ), __( 'Posts in these categories are never listed.', 'titanworks-seo-enhancer-plus' ) );
	}

	/**
	 * Render a category checkbox list.
	 *
	 * @param string $key         Settings key.
	 * @param string $legend      Legend.
	 * @param string $description Description.
	 */
	private function category_list( string $key, string $legend, string $description ): void {
		$selected = array_map( 'intval', (array) $this->settings->get( $key ) );
		$terms    = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => self::MAX_TERMS,
				'orderby'    => 'name',
			)
		);
		$desc_id  = 'twsep_' . $key . '_desc';
		printf( '<fieldset aria-describedby="%1$s"><legend class="screen-reader-text">%2$s</legend>', esc_attr( $desc_id ), esc_html( $legend ) );
		echo '<div style="max-height:12em;overflow:auto;padding:4px 0;">';
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( ! $term instanceof \WP_Term ) {
					continue;
				}
				printf(
					'<label><input type="checkbox" name="%1$s[]" value="%2$d" %3$s /> %4$s</label><br />',
					esc_attr( $this->name( $key ) ),
					(int) $term->term_id,
					checked( in_array( (int) $term->term_id, $selected, true ), true, false ),
					esc_html( $term->name )
				);
			}
		}
		echo '</div>';
		printf( '<p class="description" id="%1$s">%2$s</p></fieldset>', esc_attr( $desc_id ), esc_html( $description ) );
	}
}
