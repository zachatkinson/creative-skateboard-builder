<?php
/**
 * Who is asking about a graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shopper behind a request, by their user ID when signed in or by a private token in their shop session, and
 * whether they are staff who may see any graphic (spec: Your own graphic, Who sees it).
 *
 * @since 1.9.0
 */
interface GraphicOwners {

	/**
	 * The shopper asking, or null where they have no session. With `$start`, a guest with none is given one.
	 *
	 * @since 1.9.0
	 *
	 * @param bool $start Whether to start a session and its token where there are none.
	 */
	public function current( bool $start ): ?GraphicOwner;

	/**
	 * Whether the user asking may manage the shop's orders.
	 *
	 * @since 1.9.0
	 */
	public function isStaff(): bool;
}
