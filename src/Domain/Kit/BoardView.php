<?php
/**
 * How a kit's builder shows the board: flat, in 3D, or flat with View in 3D.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The kit's Board view (1.5.0, `board_view`, #156, D-690): the 2D picture alone; the 3D view, which the board opens in;
 * or both, the 2D picture with View in 3D, as a kit with the 3D view on was before 1.5.0. Whichever it is, the server
 * draws the 2D picture, so a page without the script or without WebGL shows the board.
 *
 * @since 1.5.0
 */
enum BoardView: string {

	/**
	 * The 2D picture alone: no 3D view, as a kit with the 3D view off.
	 */
	case Flat = '2d';

	/**
	 * The board opens in 3D, once the page is idle, in the 2D picture's place.
	 */
	case Solid = '3d';

	/**
	 * The 2D picture with View in 3D beside it.
	 */
	case Both = 'both';

	/**
	 * The view a kit's `view_3d` switch stands for, as every kit saved before 1.5.0 has it: on is both, off the 2D
	 * picture alone.
	 *
	 * @since 1.5.0
	 *
	 * @param bool $view3d Whether the 3D view is on.
	 */
	private static function fromSwitch( bool $view3d ): self {
		return $view3d ? self::Both : self::Flat;
	}

	/**
	 * The view a kit has: the one it names, where it names one and its `view_3d`, if it has one, agrees; otherwise the
	 * one its `view_3d` stands for. A save writes both, so the two disagree only once a release before 1.5.0, which
	 * writes `view_3d` alone, has turned the 3D view off or on, and that is what the owner said last.
	 *
	 * @since 1.5.0
	 *
	 * @param BoardView|null $named The view the kit names, or null for none or one this release does not know.
	 * @param bool|null      $view3d The kit's `view_3d`, or null where it has none.
	 */
	public static function read( ?BoardView $named, ?bool $view3d ): self {
		if ( null !== $named && ( null === $view3d || $named->offers3d() === $view3d ) ) {
			return $named;
		}
		return self::fromSwitch( true === $view3d );
	}

	/**
	 * Whether the builder offers the 3D view at all, as `view_3d` says it: in 3D, or both.
	 *
	 * @since 1.5.0
	 */
	public function offers3d(): bool {
		return self::Flat !== $this;
	}
}
