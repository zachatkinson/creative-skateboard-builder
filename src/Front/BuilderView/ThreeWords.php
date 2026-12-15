<?php
/**
 * The 3D view's hint and the name of its moves' group, by the moves the kit leaves on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The words `templates/builder/three.php` prints for the moves the kit leaves on: the hint, which names only those moves
 * (L1-7, D-1859), and the name of the group of buttons that make them (WCAG 2.2's 2.5.7, D-2011). Turning is always
 * on. The template branched on zoom and pan itself; the words are decided here, where a unit test reads them (the
 * 1.11.0 audit's ALL-D-7, D-3409). A class of its own, since `ThreeButtons` is a shipped class (D-1351).
 *
 * @since 1.11.0
 */
final class ThreeWords {

	/**
	 * The hint: the keys' wording, for a fine pointer, and the gestures', for a touch screen (F49, D-589).
	 *
	 * @since 1.11.0
	 * @api Called by name from `templates/builder/three.php`, which the dead-code detector does not read (D-1196).
	 *
	 * @param bool $zoom Whether the kit leaves zoom on.
	 * @param bool $pan  Whether the kit leaves moving the board on.
	 * @return array{0: string, 1: string}
	 */
	public static function hint( bool $zoom, bool $pan ): array {
		if ( $zoom && $pan ) {
			return array(
				__( 'Drag or use the arrow keys to turn the board, + and − to zoom, and hold Shift while you do either to move it.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, pinch to zoom, and drag with two fingers to move it.', 'creative-skateboard-builder' ),
			);
		}
		if ( $zoom ) {
			return array(
				__( 'Drag or use the arrow keys to turn the board, and + and − to zoom.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, and pinch to zoom.', 'creative-skateboard-builder' ),
			);
		}
		if ( $pan ) {
			return array(
				__( 'Drag or use the arrow keys to turn the board, and hold Shift while you do either to move it.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, and drag with two fingers to move it.', 'creative-skateboard-builder' ),
			);
		}
		return array(
			__( 'Drag or use the arrow keys to turn the board.', 'creative-skateboard-builder' ),
			__( 'Swipe sideways to turn the board.', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The name of the group of buttons that make the moves, one whole name a case.
	 *
	 * @since 1.11.0
	 * @api Called by name from `templates/builder/three.php`, which the dead-code detector does not read (D-1196).
	 *
	 * @param bool $zoom Whether the kit leaves zoom on.
	 * @param bool $pan  Whether the kit leaves moving the board on.
	 */
	public static function moves( bool $zoom, bool $pan ): string {
		if ( $zoom && $pan ) {
			return __( 'Turn, zoom and move', 'creative-skateboard-builder' );
		}
		if ( $zoom ) {
			return __( 'Turn and zoom', 'creative-skateboard-builder' );
		}
		return $pan ? __( 'Turn and move', 'creative-skateboard-builder' ) : __( 'Turn the board', 'creative-skateboard-builder' );
	}
}
