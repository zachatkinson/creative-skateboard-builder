<?php
/**
 * The bushing colour spec's name, and its colours' names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `bushing_colour` and each of its colours are called on Part specs and in what it refuses (D-2011). A class of
 * its own, as the spec is, so `SpecWords`, which 1.7.0 shipped, gains no member.
 *
 * @since 1.8.0
 */
final class BushingWords {

	/**
	 * The spec's name.
	 *
	 * @since 1.8.0
	 */
	public static function name(): string {
		return __( 'Bushing colour', 'creative-skateboard-builder' );
	}

	/**
	 * Each colour's name, by its value, in the colours' order.
	 *
	 * @since 1.8.0
	 *
	 * @return array<string, string>
	 */
	public static function colours(): array {
		return array(
			BushingColour::Black->value  => _x( 'Black', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::White->value  => _x( 'White', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Grey->value   => _x( 'Grey', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Red->value    => _x( 'Red', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Orange->value => _x( 'Orange', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Yellow->value => _x( 'Yellow', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Green->value  => _x( 'Green', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Blue->value   => _x( 'Blue', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Purple->value => _x( 'Purple', 'a bushing colour', 'creative-skateboard-builder' ),
			BushingColour::Pink->value   => _x( 'Pink', 'a bushing colour', 'creative-skateboard-builder' ),
		);
	}
}
