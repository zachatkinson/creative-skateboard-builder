<?php
/**
 * The print card's summary, shut.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the shut print card says it holds, which `PrintTermFields` wrote beside the terms it describes (the 1.14.0
 * audit's ADM-408).
 *
 * @since 1.14.0
 */
final class PrintSummary {

	/**
	 * What the shut card says it holds: the resolution and the days a one-off deck adds, or nothing where either is not
	 * a whole number, as a refused one may be.
	 *
	 * @since 1.14.0 From `PrintTermFields::summary()` (1.10.0).
	 *
	 * @param array<string, string> $terms The terms as shown.
	 */
	public static function of( array $terms ): string {
		$dpi  = $terms[ PrintSettings::DPI_KEY ] ?? '';
		$days = $terms[ PrintSettings::LEAD_KEY ] ?? '';
		if ( ! TypedWhole::is( $dpi ) || ! TypedWhole::is( $days ) ) {
			return '';
		}
		return sprintf(
			/* translators: 1: the print file's dots an inch, such as 300. 2: the days a one-off deck adds to the lead time, such as 21. */
			_n( 'Printed at %1$s DPI, %2$s day more', 'Printed at %1$s DPI, %2$s days more', (int) $days, 'creative-skateboard-builder' ),
			PlainNumber::of( (int) $dpi ),
			PlainNumber::of( (int) $days )
		);
	}
}
