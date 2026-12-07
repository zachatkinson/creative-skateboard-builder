<?php
/**
 * A kit's "Your own graphic" switch.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Whether a kit's builder offers a shopper's own graphic (spec: Your own graphic). Off by default, unlike every other
 * shopper feature's switch, until A3 lets the shop approve and print one (D-2076): only a kit whose settings hold
 * `true` offers it.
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
