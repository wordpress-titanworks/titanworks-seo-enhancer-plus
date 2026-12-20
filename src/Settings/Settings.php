<?php
/**
 * Option storage and sanitization.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Settings;

use TitanWorks\SeoEnhancerPlus\Lifecycle;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single-array option with a strict whitelist sanitizer.
 *
 * @phpstan-type Settings_Array array{
 *   news_sitemap_enabled: bool,
 *   news_publication_name: string,
 *   news_language: string,
 *   news_post_types: array<int, string>,
 *   news_include_categories: array<int, int>,
 *   news_exclude_categories: array<int, int>,
 *   news_article_schema_enabled: bool
 * }
 */
final class Settings {

	public const OPTION = 'twsep_settings';
	public const GROUP  = 'twsep_settings_group';

	/**
	 * Default values.
	 *
	 * @return Settings_Array
	 */
	public static function defaults(): array {
		return array(
			'news_sitemap_enabled'        => true,
			'news_publication_name'       => '',
			'news_language'               => '',
			'news_post_types'             => array( 'post' ),
			'news_include_categories'     => array(),
			'news_exclude_categories'     => array(),
			'news_article_schema_enabled' => false,
		);
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register_setting' ) );
		add_action( 'update_option_' . self::OPTION, array( $this, 'on_update' ), 10, 2 );
		add_action( 'add_option_' . self::OPTION, array( $this, 'on_add' ), 10, 2 );
	}

	/**
	 * Register the option with the Settings API.
	 */
	public function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'object',
				'description'       => __( 'TitanWorks SEO Enhancer Plus settings.', 'titanworks-seo-enhancer-plus' ),
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Full settings merged with defaults.
	 *
	 * @return Settings_Array
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		/**
		 * Stored values merged over defaults.
		 *
		 * @var Settings_Array $merged
		 */
		$merged = array_merge( self::defaults(), array_intersect_key( $stored, self::defaults() ) );
		return $merged;
	}

	/**
	 * Single value.
	 *
	 * @param string $key Settings key.
	 * @return mixed
	 */
	public function get( string $key ) {
		$all = $this->all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Publication name, falling back to the site title.
	 */
	public function publication_name(): string {
		$name = (string) $this->get( 'news_publication_name' );
		if ( '' === $name ) {
			$name = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		}
		return $name;
	}

	/**
	 * Publication language as ISO 639 code (Google News format), falling back to the site locale.
	 */
	public function publication_language(): string {
		$lang = (string) $this->get( 'news_language' );
		if ( '' !== $lang ) {
			return self::locale_to_news_language( $lang );
		}
		return self::locale_to_news_language( get_locale() );
	}

	/**
	 * Convert a WordPress locale (e.g. `hr`, `en_US`, `zh_TW`) to a Google News language code.
	 *
	 * Google News expects ISO 639-1/639-2 codes, except Chinese which uses `zh-cn` / `zh-tw`.
	 *
	 * @param string $locale WordPress locale or user-entered language code.
	 */
	public static function locale_to_news_language( string $locale ): string {
		$locale = strtolower( trim( str_replace( '_', '-', $locale ) ) );
		if ( str_starts_with( $locale, 'zh-' ) ) {
			return in_array( $locale, array( 'zh-tw', 'zh-hk', 'zh-hant' ), true ) ? 'zh-tw' : 'zh-cn';
		}
		$parts = explode( '-', $locale );
		$code  = $parts[0];
		return 1 === preg_match( '/^[a-z]{2,3}$/', $code ) ? $code : 'en';
	}

	/**
	 * Sanitize callback: whitelist keys, coerce types, validate against real post types/terms.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return Settings_Array
	 */
	public function sanitize( $input ): array {
		$clean = self::defaults();
		if ( ! is_array( $input ) ) {
			return $this->all();
		}

		$clean['news_sitemap_enabled']        = ! empty( $input['news_sitemap_enabled'] );
		$clean['news_article_schema_enabled'] = ! empty( $input['news_article_schema_enabled'] );

		$name                           = isset( $input['news_publication_name'] ) && is_scalar( $input['news_publication_name'] ) ? sanitize_text_field( (string) $input['news_publication_name'] ) : '';
		$clean['news_publication_name'] = mb_substr( $name, 0, 200 );

		$lang                   = isset( $input['news_language'] ) && is_scalar( $input['news_language'] ) ? strtolower( sanitize_text_field( (string) $input['news_language'] ) ) : '';
		$clean['news_language'] = 1 === preg_match( '/^[a-z]{2,3}([-_][a-z]{2,4})?$/', $lang ) ? self::locale_to_news_language( $lang ) : '';

		$allowed_types = array_keys( self::eligible_post_types() );
		$types         = isset( $input['news_post_types'] ) && is_array( $input['news_post_types'] ) ? array_map( 'sanitize_key', array_filter( $input['news_post_types'], 'is_string' ) ) : array();
		$types         = array_values( array_intersect( $types, $allowed_types ) );
		if ( array() === $types && $clean['news_sitemap_enabled'] ) {
			add_settings_error( self::OPTION, 'twsep_no_post_types', __( 'Select at least one post type for the news sitemap. The default (Posts) was restored.', 'titanworks-seo-enhancer-plus' ) );
			$types = array( 'post' );
		}
		$clean['news_post_types'] = $types;

		$clean['news_include_categories'] = self::sanitize_term_ids( $input['news_include_categories'] ?? array() );
		$clean['news_exclude_categories'] = array_values( array_diff( self::sanitize_term_ids( $input['news_exclude_categories'] ?? array() ), $clean['news_include_categories'] ) );

		return $clean;
	}

	/**
	 * Public, viewable post types eligible for the news sitemap.
	 *
	 * @return array<string, \WP_Post_Type>
	 */
	public static function eligible_post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		return array_filter( $types, 'is_post_type_viewable' );
	}

	/**
	 * Keep only ids of existing categories.
	 *
	 * @param mixed $ids Raw ids.
	 * @return array<int, int>
	 */
	private static function sanitize_term_ids( $ids ): array {
		if ( ! is_array( $ids ) ) {
			return array();
		}
		$ids = array_unique( array_filter( array_map( 'absint', $ids ) ) );
		$out = array();
		foreach ( $ids as $id ) {
			if ( term_exists( $id, 'category' ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * First save: `update_option()` falls through to `add_option()`, which skips the update hook.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Saved value.
	 */
	public function on_add( $option, $value ): void {
		unset( $option );
		$this->on_update( self::defaults(), $value );
	}

	/**
	 * After update: request a rewrite flush if the set of active sitemaps changed, and bust caches.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 */
	public function on_update( $old_value, $new_value ): void {
		$old_enabled = is_array( $old_value ) ? ! empty( $old_value['news_sitemap_enabled'] ) : true;
		$new_enabled = is_array( $new_value ) ? ! empty( $new_value['news_sitemap_enabled'] ) : true;
		if ( $old_enabled !== $new_enabled ) {
			update_option( Lifecycle::FLUSH_FLAG, 1, false );
		}
		\TitanWorks\SeoEnhancerPlus\Sitemaps\Cache::bump();
		if ( self::sitemap_values( $old_value ) !== self::sitemap_values( $new_value ) ) {
			\TitanWorks\SeoEnhancerPlus\Compat\Seo_Index_Cache::clear();
		}
	}

	/**
	 * Settings that change sitemap output or its listing in third-party indexes.
	 *
	 * @param mixed $value Option value.
	 * @return array<string, mixed>
	 */
	private static function sitemap_values( $value ): array {
		$value = array_merge( self::defaults(), is_array( $value ) ? $value : array() );
		unset( $value['news_article_schema_enabled'] );
		ksort( $value );
		return $value;
	}
}
