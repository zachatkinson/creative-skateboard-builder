<?php
/**
 * A board layer's key and classes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A board layer's key, its slot with how many of the slot came before it, and its classes, said once for the parts'
 * layers and the shopper's graphic over the deck's (FRT-307). The builder's script finds the deck's and the graphic's
 * layers by the same keys (`board-image.ts`).
 *
 * @since 1.14.0
 */
final class LayerKey {

	/**
	 * The key the shopper's graphic's layer is made under, as a slot's would be.
	 *
	 * @since 1.14.0
	 */
	public const string GRAPHIC = 'graphic';

	/**
	 * A layer's key.
	 *
	 * @since 1.14.0
	 *
	 * @param string $slot  The layer's slot, or the graphic.
	 * @param int    $times Which of the slot's layers it is, from 1.
	 */
	public static function of( string $slot, int $times ): string {
		return $slot . '-' . $times;
	}

	/**
	 * A layer's classes: the board's layer, and the layer of its slot.
	 *
	 * @since 1.14.0
	 *
	 * @param string $slot The layer's slot, or the graphic.
	 * @return list<string>
	 */
	public static function classes( string $slot ): array {
		return array( ThemeClasses::CLASS_LAYER, ThemeClasses::CLASS_LAYER . '--' . $slot );
	}
}
