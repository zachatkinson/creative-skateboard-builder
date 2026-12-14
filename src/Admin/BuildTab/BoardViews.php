<?php
/**
 * The board's views, by name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The board's views as a kit's Build tab and the shop's defaults name them (1.5.0, #156, D-690; from 1.10.0 a class of
 * its own, so the settings screen names them as the Build tab does, D-2492).
 *
 * @since 1.10.0
 */
final class BoardViews {

	/**
	 * Each view's name, by the value `board_view` stores.
	 *
	 * @since 1.10.0
	 *
	 * @return array<string, string>
	 */
	public static function named(): array {
		return array(
			BoardView::Flat->value  => __( '2D picture', 'creative-skateboard-builder' ),
			BoardView::Solid->value => __( '3D view: the board opens in 3D', 'creative-skateboard-builder' ),
			BoardView::Both->value  => __( 'Both: the 2D picture with View in 3D', 'creative-skateboard-builder' ),
		);
	}
}
