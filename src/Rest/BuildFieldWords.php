<?php
/**
 * How the build's fields are described, for the state route and the build ability.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The descriptions of the kit, the picks and assembly, which the state route's arguments and the build ability's input
 * schema each wrote word for word (the 1.11.0 audit's ALL-F-7, D-3419). A class of its own, since `BuildArguments`
 * and `BuildAbility` are shipped classes (D-1351).
 *
 * @since 1.11.0
 */
final class BuildFieldWords {

	/**
	 * The kit's field.
	 *
	 * @since 1.11.0
	 */
	public static function kit(): string {
		return __( 'The kit product\'s ID.', 'creative-skateboard-builder' );
	}

	/**
	 * The picks' field.
	 *
	 * @since 1.11.0
	 */
	public static function picks(): string {
		return __( 'The picks: each of the kit\'s slot keys to a part\'s ID.', 'creative-skateboard-builder' );
	}

	/**
	 * Assembly's field.
	 *
	 * @since 1.11.0
	 */
	public static function assembly(): string {
		return __( 'Whether the shop assembles the build. Left out, the kit\'s own default.', 'creative-skateboard-builder' );
	}
}
