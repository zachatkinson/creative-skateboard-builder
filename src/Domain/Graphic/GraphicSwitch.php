<?php
/**
 * A kit's "Your own graphic" switch.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Whether a kit's builder offers a shopper's own graphic (spec: Your own graphic): only a kit whose settings hold `true`
 * offers it. In 1.9.0 it was off by default until A3 let the shop approve and print one (D-2076); from 1.10.0 a kit made
 * after the update has it on, as the shop-wide default does, and a kit saved before keeps it off (D-2495).
 *
 * @since 1.9.0
 */
final readonly class GraphicSwitch {

	/**
	 * The switch's key in a kit's settings document.
	 *
	 * @since 1.9.0
	 */
	public const string KEY = 'own_graphic';

	/**
	 * Whether the switch is on in a kit's settings.
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed> $settings The kit's settings document.
	 */
	public static function on( array $settings ): bool {
		return true === ( $settings[ self::KEY ] ?? false );
	}
}
