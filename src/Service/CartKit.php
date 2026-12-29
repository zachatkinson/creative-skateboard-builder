<?php
/**
 * The kit a build in the cart is checked against.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit a shopper may still buy, read, or none: one that is no longer public checks no build. `CartWarnings` and
 * `BuildCheck` (twice) each wrote it (the 1.14.0 whole read's SRV-16); a class of its own, as `BuildCheck` is an
 * earlier release's (D-1351).
 *
 * @since 1.14.0
 */
final class CartKit {

	/**
	 * The kit, or null where it is not public or does not read.
	 *
	 * @since 1.14.0
	 *
	 * @param Kits $kits The kits.
	 * @param int  $kit  The kit product's ID.
	 */
	public static function of( Kits $kits, int $kit ): ?Kit {
		return $kits->isPublic( $kit ) ? $kits->kit( $kit ) : null;
	}
}
