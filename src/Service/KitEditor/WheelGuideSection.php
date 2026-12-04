<?php
/**
 * The wheel guide from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\SentFields;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The wheel guide's section becomes the settings' wheel guide here (#134; S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class WheelGuideSection {

	/**
	 * The wheel guide from its section's fields (#134): a style's smallest and largest wheel, sent by style. A style left
	 * empty has the plugin's sizes and is stored as no row, so a later release's change of them reaches the kit; a
	 * largest left empty is the smallest alone. A style the question does not ask is not read.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent      The section's fields, by style.
	 * @param string       $separator The shop's decimal separator.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent, string $separator ): array {
		$rows = array();
		foreach ( RidingStyle::cases() as $style ) {
			$fields = SentFields::filled( SentFields::map( $sent[ $style->value ] ?? null ), array( 'from', 'to' ) );
			if ( array() === $fields ) {
				continue;
			}
			$rows[] = array( 'style' => $style->value ) + array_map( static fn( string $size ): string => SentFields::measure( $size, Unit::Millimetre, $separator ), $fields );
		}
		return array() === $rows ? array() : array( 'rows' => $rows );
	}
}
