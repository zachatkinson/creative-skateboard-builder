<?php
/**
 * Why a wheel was not listed in a mixed pack.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Service\PackWheels;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says a `PackWheels` refusal, as the Part specs panel's notice and the specs import's results both say it, so the one
 * rule has one wording (M18, L2-3, D-1901).
 *
 * @since 1.8.0
 */
final class PackWords {

	/**
	 * The refusal as a sentence, or null for a code that is not a pack's.
	 *
	 * @since 1.8.0
	 *
	 * @param string $code One of `PackWheels`' codes.
	 * @param string $part How the wheel is named: its name on the product screen, its SKU in a sheet.
	 */
	public static function problem( string $code, string $part ): ?string {
		return match ( $code ) {
			/* translators: %s: a product's name or SKU. */
			PackWheels::NOT_WHEEL => sprintf( __( '%s is not listed in the pack: it is not a published product that a kit\'s wheels slot takes. Choose a published wheel.', 'creative-skateboard-builder' ), $part ),
			/* translators: %s: a product's name or SKU. */
			PackWheels::ITSELF => sprintf( __( '%s is not listed in the pack: a pack cannot list itself. Choose the wheels it holds.', 'creative-skateboard-builder' ), $part ),
			/* translators: 1: a product's name or SKU. 2: the most wheels a pack lists, 4. */
			PackWheels::TOO_MANY => sprintf( _n( '%1$s is not listed in the pack: a pack lists %2$s wheel at most. Remove one to list another.', '%1$s is not listed in the pack: a pack lists %2$s wheels at most. Remove one to list another.', PackWheels::MOST, 'creative-skateboard-builder' ), $part, number_format_i18n( PackWheels::MOST ) ),
			default => null,
		};
	}
}
