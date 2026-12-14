<?php
/**
 * The view buttons that offer each place the 3D view may open on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "The 3D view opens on" offers a place while its button is on (#260, D-2173): the admin kit's list follows the
 * switches as they change, not only as they were saved, and the build, which Reset view always shows, is always
 * offered.
 *
 * @since 1.9.0
 */
final class PlaceButtons {

	/**
	 * Each place but the build, with the switch that offers it on, as `Field::choices()` takes it.
	 *
	 * @since 1.9.0
	 * @since 1.10.0 The close up's values that turn it on, `$graphic`: its switch is the shop's default or the kit's own
	 *              (D-2492).
	 *
	 * @param list<string> $graphic The close up's values that turn it on; a toggle's true where none is given.
	 * @return array<string, array<string, list<string>>>
	 */
	public static function when( array $graphic = array( 'true' ) ): array {
		$when = array();
		foreach ( ViewOpens::cases() as $place ) {
			$button = ViewControls::VIEWS[ $place->value ] ?? null;
			if ( null !== $button ) {
				$when[ $place->value ] = array( $button => ShopSwitches::CLOSE_UP === $button ? $graphic : array( 'true' ) );
			}
		}
		return $when;
	}
}
