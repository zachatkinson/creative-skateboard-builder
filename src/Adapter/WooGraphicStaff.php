<?php
/**
 * Whether the user is staff who may see an order's graphic, as WooCommerce has it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicStaff;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesGraphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `StaffSeesGraphic::may()`, the one rule (the release audit's SEC-4, D-2832).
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
		return StaffSeesGraphic::may( $order );
	}
}
