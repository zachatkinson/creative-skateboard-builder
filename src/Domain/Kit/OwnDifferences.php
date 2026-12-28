<?php
/**
 * How a kit's own features differ from the shop's defaults.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function in_array;
use function is_string;

/**
 * #391 (D-4065): Settings' card "Kits that set their own features" lists only how each kit differs from the shop's
 * defaults, where 1.10.0's list named every feature a kit sets itself, eleven for each kit the update wrote (D-2492).
 * A feature the kit sets at the shop's own value is no difference, and a kit whose settings do not read has none. A
 * kit with no settings stored reads `KitSettings`' defaults, as the 1.10.0 update writes for it (D-4118).
 *
 * @since 1.14.0
 */
final class OwnDifferences {

	/**
	 * The kit's own features whose value is not the shop's default, each with the kit's value, in `ShopSwitches`'
	 * order.
	 *
	 * @since 1.14.0
	 *
	 * @param ShopSwitches      $shop     The shop's defaults.
	 * @param array<mixed>|null $document The kit's settings document, or null where it has none.
	 * @return array<string, bool|string>
	 */
	public static function of( ShopSwitches $shop, ?array $document ): array {
		try {
			$values = ShopSwitches::owned( $document );
		} catch ( InvalidDocument ) {
			return array();
		}
		$follows     = ShopSwitches::follows( $document ?? array() );
		$differences = array();
		foreach ( ShopSwitches::SWITCHES as $key ) {
			// `owned()` wrote each switch as its kind: the board's view a string, the rest a boolean.
			$value = is_string( $values[ $key ] ) ? $values[ $key ] : true === $values[ $key ];
			if ( ! in_array( $key, $follows, true ) && $shop->value( $key ) !== $value ) {
				$differences[ $key ] = $value;
			}
		}
		return $differences;
	}
}
