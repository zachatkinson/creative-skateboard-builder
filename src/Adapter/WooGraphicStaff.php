<?php
/**
 * Whether the user is staff who may see an order's graphic, as WooCommerce has it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicStaff;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesOrder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `StaffSeesGraphic`'s one rule (the release audit's SEC-4, D-2832), asked with the order's own type
 * (`StaffSeesOrder`, the 1.11.0 audit's ALL-F-4, D-3414).
 *
 * @since 1.10.0
 */
final class WooGraphicStaff implements GraphicStaff {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function sees( int $order ): bool {
		return StaffSeesOrder::byId( $order );
	}
}
