<?php
/**
 * The column a spec sheet's rows are matched to the shop's parts by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 1.14.0 audit's ADM-109: the import screen, its form's answer, WP-CLI and the reader each turned what was asked
 * into `sku` or `id` with the same test. A class of its own, as `SpecSheet` shipped in 1.13.0 takes no new method
 * (D-1351).
 *
 * @since 1.14.0
 */
final class MatchKey {

	/**
	 * `sku` where that was asked, else `id`, the default.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $asked What the form, the command or the caller asked for.
	 */
	public static function of( mixed $asked ): string {
		return SpecSheet::SKU === $asked ? SpecSheet::SKU : SpecSheet::ID;
	}
}
