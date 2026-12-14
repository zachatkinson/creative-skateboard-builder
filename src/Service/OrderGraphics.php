<?php
/**
 * An order's graphics, for the staff who may see them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStaff;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic read on an order's behalf (the release audit's SEC-4, D-2832): staff who may see the order find the
 * graphic one of its lines holds, a refused line's among them, and no other. The order's lines are asked, not the
 * graphic's own list of orders, which a refusal takes the order off. A class of its own, since `OwnGraphics` is
 * 1.9.0's (D-1351).
 *
 * @since 1.10.0
 */
final class OrderGraphics {

	/**
	 * The route's argument that names the order whose line holds the graphic.
	 *
	 * @since 1.10.0
	 */
	public const string ORDER = 'order';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicFiles   $files   The private folder.
	 * @param GraphicStaff   $staff   The one rule for staff who may see an order's graphic.
	 * @param GraphicReviews $reviews The orders' graphic lines.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files, private GraphicStaff $staff, private GraphicReviews $reviews ) {}

	/**
	 * The graphic, where the asker is staff who may see the order and one of its lines holds it; else null.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 */
	public function find( string $token, int $order ): ?Graphic {
		if ( $order <= 0 || ! GraphicToken::is( $token ) || ! $this->staff->sees( $order ) ) {
			return null;
		}
		foreach ( $this->reviews->lines( $order ) as $line ) {
			if ( $line['line']->token === $token ) {
				return $this->store->find( $token );
			}
		}
		return null;
	}

	/**
	 * The graphic and the file to serve of it, as `OwnGraphics::served()` answers its owner.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 * @param bool   $view  Whether the display copy is asked for.
	 * @return array{graphic: Graphic, size: int, file: string, type: string}|null
	 */
	public function served( string $token, int $order, bool $view ): ?array {
		$graphic = $this->find( $token, $order );
		return null === $graphic ? null : GraphicServed::of( $graphic, $this->files, $view );
	}
}
