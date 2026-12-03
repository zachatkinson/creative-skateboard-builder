<?php
/**
 * The plugin's section on Site Health's Info tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the plugin on Site Health's Info tab: its version and its database's, the shop's settings, the specs index and
 * the failed background jobs. Nothing here is about a person (the cohesion review's C-96, D-1234).
 *
 * @since 1.7.0 From `SiteHealth` (0.3.0).
 */
final class SiteInfo {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Health         $health     Builds the index's and the jobs' state.
	 * @param Closure(): ShopSettings   $settings   Builds the settings.
	 * @param Closure(): MigrationStore $migrations Builds the schema's version.
	 */
	public function __construct( private Closure $health, private Closure $settings, private Closure $migrations ) {}

	/**
	 * Add the plugin's section to the Info tab.
	 *
	 * @since 1.7.0 From `SiteHealth` (0.3.0).
	 *
	 * @param mixed $info The sections.
	 * @return mixed
	 */
	public function info( mixed $info ): mixed {
		if ( ! is_array( $info ) ) {
			return $info;
		}
		$info[ SiteHealth::SECTION ] = array(
			'label'  => __( 'Creative Skateboard Builder', 'creative-skateboard-builder' ),
			'fields' => array(
				'version' => array(
					'label' => __( 'Version', 'creative-skateboard-builder' ),
					'value' => CBUILD_VERSION,
				),
				'schema'  => array(
					'label' => __( 'Database version', 'creative-skateboard-builder' ),
					'value' => ( $this->migrations )()->schemaVersion(),
				),
			) + $this->settingsInfo() + $this->stateInfo(),
		);
		return $info;
	}

	/**
	 * The shop's settings, as the Info tab lists them.
	 *
	 * @return array<string, array{label: string, value: mixed, debug?: mixed}>
	 */
	private function settingsInfo(): array {
		$settings = ( $this->settings )();
		$order    = array();
		foreach ( $settings->sourceOrder()->origins as $origin ) {
			$order[] = Labels::source( $origin );
		}
		$terms   = $settings->terms();
		$written = $terms->toArray();
		$route   = RouteTerms::read( $written );
		return array(
			'order'    => array(
				'label' => __( 'Which source wins', 'creative-skateboard-builder' ),
				'value' => implode( ', ', $order ),
				'debug' => implode( ', ', array_column( $settings->sourceOrder()->origins, 'value' ) ),
			),
			'mapping'  => array(
				'label' => __( 'Attributes mapped to specs', 'creative-skateboard-builder' ),
				'value' => count( $settings->attributeMapping() ),
			),
			'discount' => array(
				'label' => __( 'Build discount (%)', 'creative-skateboard-builder' ),
				'value' => Cast::str( $written[ BuildTerms::DISCOUNT ] ),
			),
			'coupons'  => array(
				'label' => __( 'A fixed product discount coupon applies to', 'creative-skateboard-builder' ),
				'value' => BuildTerms::ON_PARTS === $terms->fixedCoupons ? __( 'The kit and every part', 'creative-skateboard-builder' ) : __( 'The kit alone', 'creative-skateboard-builder' ),
				'debug' => $terms->fixedCoupons,
			),
			'rate'     => array(
				'label' => __( 'Requests a minute from one address', 'creative-skateboard-builder' ),
				'value' => $route->rateLimit,
			),
			// A header's name, never an address.
			'proxy'    => array(
				'label' => __( 'Trusted proxy header', 'creative-skateboard-builder' ),
				'value' => '' === $route->proxyHeader ? __( 'None', 'creative-skateboard-builder' ) : $route->proxyHeader,
				'debug' => $route->proxyHeader,
			),
			'assembly' => array(
				'label' => __( 'A new kit starts with assembly chosen', 'creative-skateboard-builder' ),
				'value' => true === ( $terms->assembly['default_on'] ?? false ) ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' ),
				'debug' => true === ( $terms->assembly['default_on'] ?? false ),
			),
		);
	}

	/**
	 * The specs index and the background jobs, as the Info tab lists them.
	 *
	 * @return array<string, array{label: string, value: mixed, debug?: mixed}>
	 */
	private function stateInfo(): array {
		$index = ( $this->health )()->index();
		$jobs  = ( $this->health )()->jobs();
		return array(
			'index'      => array(
				'label' => __( 'Specs index', 'creative-skateboard-builder' ),
				'value' => Labels::index( $index['code'] ),
				'debug' => $index['code'],
			),
			'failedJobs' => array(
				'label' => __( 'Failed background jobs', 'creative-skateboard-builder' ),
				'value' => $jobs['failed'],
			),
		);
	}
}
