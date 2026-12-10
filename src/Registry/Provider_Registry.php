<?php
/**
 * Registry for dataset providers.
 *
 * @package TitanWorks\SeoEnhancerPlus
 */

namespace TitanWorks\SeoEnhancerPlus\Registry;

use TitanWorks\SeoEnhancerPlus\Contracts\Dataset_Provider;
use TitanWorks\SeoEnhancerPlus\Contracts\Schema_Provider;
use TitanWorks\SeoEnhancerPlus\Contracts\Sitemap_Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds every registered dataset provider. Core routing and rendering only talk to this registry.
 */
final class Provider_Registry {

	/**
	 * Providers keyed by id.
	 *
	 * @var array<string, Dataset_Provider>
	 */
	private array $providers = array();

	/**
	 * Register a provider. Later registrations with the same id replace earlier ones.
	 *
	 * @param Dataset_Provider $provider Provider.
	 */
	public function register( Dataset_Provider $provider ): void {
		$this->providers[ $provider->id() ] = $provider;
	}

	/**
	 * Remove a provider by id.
	 *
	 * @param string $id Provider id.
	 */
	public function unregister( string $id ): void {
		unset( $this->providers[ $id ] );
	}

	/**
	 * Let extensions add providers via action and filter.
	 */
	public function collect(): void {
		/**
		 * Register additional dataset providers.
		 *
		 * @param Provider_Registry $registry Registry instance.
		 */
		do_action( 'twsep_register_providers', $this );

		/**
		 * Filter the provider list.
		 *
		 * @param array<string, Dataset_Provider> $providers Providers keyed by id.
		 */
		$filtered = apply_filters( 'twsep_dataset_providers', $this->providers );

		$this->providers = array();
		if ( is_array( $filtered ) ) {
			foreach ( $filtered as $provider ) {
				if ( $provider instanceof Dataset_Provider ) {
					$this->register( $provider );
				}
			}
		}
	}

	/**
	 * Get a provider by id.
	 *
	 * @param string $id Provider id.
	 */
	public function get( string $id ): ?Dataset_Provider {
		return $this->providers[ $id ] ?? null;
	}

	/**
	 * All providers.
	 *
	 * @return array<string, Dataset_Provider>
	 */
	public function all(): array {
		return $this->providers;
	}

	/**
	 * Enabled and available sitemap providers keyed by slug.
	 *
	 * @return array<string, Sitemap_Provider>
	 */
	public function active_sitemaps(): array {
		$out = array();
		foreach ( $this->providers as $provider ) {
			if ( $provider instanceof Sitemap_Provider && $provider->is_available() && $provider->is_enabled() ) {
				$slug = $provider->slug();
				if ( 1 === preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
					$out[ $slug ] = $provider;
				}
			}
		}
		return $out;
	}

	/**
	 * Enabled and available schema providers.
	 *
	 * @return array<int, Schema_Provider>
	 */
	public function active_schemas(): array {
		$out = array();
		foreach ( $this->providers as $provider ) {
			if ( $provider instanceof Schema_Provider && $provider->is_available() && $provider->is_enabled() ) {
				$out[] = $provider;
			}
		}
		return $out;
	}
}
