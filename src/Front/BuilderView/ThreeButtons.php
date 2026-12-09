<?php
/**
 * The 3D view's view and trick buttons, with their words (COH-D-1, D-2351).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Words\ControlWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view's view and trick buttons, with their words.
 *
 * What `templates/builder/three.php` draws, so it holds no list of its own.
 *
 * @since 1.9.0
 */
final class ThreeButtons {

	/**
	 * The view buttons but Reset view, and the trick buttons, each with its value and its words, in the order they show:
	 * the template draws these, so a control `ViewControls` gains is drawn with no change to it.
	 *
	 * @since 1.9.0
	 *
	 * @param list<string> $views  The view buttons offered, by value.
	 * @param list<string> $tricks The tricks offered, by value.
	 * @return array{views: list<array{value: string, text: string}>, tricks: list<array{value: string, text: string}>}
	 */
	public static function of( array $views, array $tricks ): array {
		$named = static fn( string $value ): array => array(
			'value' => $value,
			'text'  => ControlWords::named( $value ),
		);
		return array(
			'views'  => array_map( $named, $views ),
			'tricks' => array_map( $named, $tricks ),
		);
	}
}
