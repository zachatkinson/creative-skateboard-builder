<?php
/**
 * A signed-in shopper's graphics, for WordPress's privacy tools.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter lists a signed-in shopper's graphics, and the eraser and a deleted account delete those no order holds
 * (spec: Your own graphic, Privacy tools). One an order holds is the order's, kept on its retention, as WooCommerce
 * keeps the order itself (D-2103). A guest's graphics have no account to find them by, and end on the retention.
 *
 * @since 1.9.0
 */
final class GraphicPrivacy {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicRemoval $removal Deletes one.
	 */
	public function __construct( private GraphicStore $store, private GraphicRemoval $removal ) {}

	/**
	 * A user's graphics, the oldest first.
	 *
	 * @since 1.9.0
	 *
	 * @param int $user The user's ID.
	 * @return list<Graphic>
	 */
	public function of( int $user ): array {
		return $user > 0 ? $this->store->ofOwner( GraphicOwner::signedIn( $user )->key ) : array();
	}

	/**
	 * Delete a user's graphics that no order holds.
	 *
	 * @since 1.9.0
	 *
	 * @param int $user The user's ID.
	 * @return array{removed: int, kept: int} How many were deleted, and how many an order holds.
	 */
	public function erase( int $user ): array {
		$removed = 0;
		$kept    = 0;
		foreach ( $this->of( $user ) as $graphic ) {
			if ( $graphic->ordered() ) {
				++$kept;
				continue;
			}
			$this->removal->remove( $graphic );
			++$removed;
		}
		return compact( 'removed', 'kept' );
	}
}
