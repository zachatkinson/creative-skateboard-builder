<?php
/**
 * A graphic taken off its deck that nothing else holds, deleted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicsCarted;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;

use function in_array;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remove graphic deletes the upload where no saved build of the shopper's, line of their cart or order holds it, as the
 * shopper expects of Remove (#300, D-2737). One held is kept, on the shop's schedule, and the saved build, the line or
 * the order keeps it.
 *
 * @since 1.10.0
 */
final class RemovedGraphics {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param OwnGraphics     $own    Deletes the shopper's own graphic that no order holds.
	 * @param SavedBuildStore $saved  The shopper's saved builds.
	 * @param GraphicsCarted  $carted Whether the cart holds it.
	 * @param GraphicOwners   $owners Who is asking.
	 */
	public function __construct( private OwnGraphics $own, private SavedBuildStore $saved, private GraphicsCarted $carted, private GraphicOwners $owners ) {}

	/**
	 * Delete the graphic taken off a deck, unless a saved build, the cart or an order holds it. Whether it was deleted.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function letGo( string $token ): bool {
		return ! $this->carted->carts( $token ) && ! in_array( $token, SavedArtTokens::of( $this->saved, $this->owners->current( false ) ), true ) && $this->own->delete( $token );
	}
}
