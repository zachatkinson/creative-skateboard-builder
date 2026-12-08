<?php
/**
 * The 3D view's trick and view buttons' words (COH-D-1, D-2351).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view's trick and view buttons' words.
 *
 * Each control by its button's value in `ViewControls`, said once for the shopper's button and the Build tab's switch,
 * which is named as the button is (D-1951).
 *
 * @since 1.9.0
 */
final class ControlWords {

	/**
	 * A trick's or a view button's name, by its button's value: one of `ViewControls::TRICKS`' or `::VIEWS`' keys.
	 * Empty for a value no control has.
	 *
	 * @since 1.9.0
	 *
	 * @param string $value The button's value, such as `kickflip` or `under`.
	 */
	public static function named( string $value ): string {
		return match ( $value ) {
			'ollie'        => _x( 'Ollie', 'a skateboard trick', 'creative-skateboard-builder' ),
			'kickflip'     => _x( 'Kickflip', 'a skateboard trick', 'creative-skateboard-builder' ),
			'heelflip'     => _x( 'Heelflip', 'a skateboard trick', 'creative-skateboard-builder' ),
			'pop-shove-it' => _x( 'Pop shove-it', 'a skateboard trick', 'creative-skateboard-builder' ),
			'360-flip'     => _x( '360 flip', 'a skateboard trick', 'creative-skateboard-builder' ),
			'top'          => _x( 'Top', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'under'        => _x( 'Underside', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'side'         => _x( 'Side', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'graphic'      => __( 'Close up', 'creative-skateboard-builder' ),
			default        => '',
		};
	}

	/**
	 * A trick's or a view button's name, by its key in `_cbuild_settings`, as the Build tab's switch says it. Empty for
	 * a key that is no trick's or view button's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $key The key, such as `trick_kickflip` or `view_under`.
	 */
	public static function keyed( string $key ): string {
		$value = array_search( $key, ViewControls::TRICKS + ViewControls::VIEWS, true );
		return false === $value ? '' : self::named( $value );
	}
}
