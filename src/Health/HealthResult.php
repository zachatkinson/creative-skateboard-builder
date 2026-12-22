<?php
/**
 * A Site Health test's result, as Site Health takes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one shape of the plugin's Site Health results: its badge, coloured by the status, its paragraph and its actions
 * (the DRY/SOLID audit's COH-B4-9, D-2283). Every test of the plugin's builds its result here, and names its shape as
 * `Result`, written once below (the 1.13.0 whole read's W6-14, D-3920).
 *
 * @phpstan-type Result array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
 *
 * @since 1.9.0
 */
final class HealthResult {

	/**
	 * A test's result.
	 *
	 * @since 1.9.0
	 *
	 * @param string $test    The test's identifier.
	 * @param string $status  good, recommended or critical.
	 * @param string $label   The heading.
	 * @param string $says    The paragraph under it, plain.
	 * @param string $actions The actions' paragraph, already escaped, or '' for none.
	 * @return Result
	 */
	public static function of( string $test, string $status, string $label, string $says, string $actions ): array {
		return array(
			'label'       => PlainNumber::plain( $label ),
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'Skateboard builder', 'creative-skateboard-builder' ),
				'color' => Health::GOOD === $status ? 'blue' : ( Health::CRITICAL === $status ? 'red' : 'orange' ),
			),
			'description' => '<p>' . esc_html( $says ) . '</p>',
			'actions'     => '' === $actions ? '' : '<p>' . $actions . '</p>',
			'test'        => $test,
		);
	}
}
