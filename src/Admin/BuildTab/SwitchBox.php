<?php
/**
 * A switch's box value.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A switch's value as its box holds it. A class of its own, as 1.6.0's `Switches::on()` was private, and a request that
 * began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class SwitchBox {

	/**
	 * Whether a switch is on, as a box's value: where the kit says nothing, it is. The Layout, Presets and Guides cards'
	 * switches read it too (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $settings The document the switch is in.
	 * @param string       $key      The switch's key in it.
	 */
	public static function value( array $settings, string $key ): string {
		return false === ( $settings[ $key ] ?? true ) ? '' : '1';
	}
}
